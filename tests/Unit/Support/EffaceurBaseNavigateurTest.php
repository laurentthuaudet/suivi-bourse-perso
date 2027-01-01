<?php

declare(strict_types=1);

namespace App\Tests\Unit\Support;

use App\Tests\Support\EffaceurBaseNavigateur;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver\Exception as DriverException;
use Doctrine\DBAL\Exception\DeadlockException;
use Doctrine\DBAL\Exception\DriverException as ExceptionDeLaBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Garde-fou 2 de D5 : un autre nom de base est refusé, sans aucune écriture.
 */
final class EffaceurBaseNavigateurTest extends TestCase
{
    /**
     * @return iterable<string, array{mixed}>
     */
    public static function autresBases(): iterable
    {
        yield 'base de développement' => ['app'];
        yield 'base de test' => ['app_test'];
        yield 'nom approchant' => ['app_test_navigateur2'];
        yield 'nom en majuscules' => ['APP_TEST_NAVIGATEUR'];
        yield 'nom illisible' => [false];
    }

    #[DataProvider('autresBases')]
    #[TestDox('Garde-fou 2 (D5) — effacement refusé sans écriture sur une autre base')]
    public function testGardeFou2AutreBaseRefusee(mixed $nom): void
    {
        $connexion = $this->createMock(Connection::class);
        $connexion->method('fetchOne')->willReturn($nom);
        $connexion->expects(self::never())->method('executeStatement');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('Effacement refusé');

        EffaceurBaseNavigateur::effacer($connexion);
    }

    #[TestDox('Garde-fou 2 (D5) — la base navigateur est effacée, l\'attente des verrous bornée puis rétablie')]
    public function testGardeFou2BaseNavigateurAcceptee(): void
    {
        $requetes = [];
        $connexion = $this->connexionNavigateur($requetes, []);

        EffaceurBaseNavigateur::effacer($connexion);

        self::assertCount(3, $requetes);
        self::assertStringStartsWith('SET lock_timeout', $requetes[0]);
        self::assertStringStartsWith('TRUNCATE', $requetes[1]);
        self::assertSame('RESET lock_timeout', $requetes[2]);
    }

    #[TestDox('C17 — interblocage ou verrou tenu par le serveur : l\'effacement est retenté')]
    public function testC17InterblocageRetente(): void
    {
        $requetes = [];
        $connexion = $this->connexionNavigateur($requetes, [$this->interblocage()]);

        EffaceurBaseNavigateur::effacer($connexion);

        self::assertSame(['SET', 'TRUNCATE', 'TRUNCATE', 'RESET'], array_map(static fn (string $requete): string => explode(' ', $requete)[0], $requetes));
    }

    #[TestDox('C17 — verrou jamais libéré : l\'erreur est rendue après les essais, l\'attente est rétablie')]
    public function testC17VerrouJamaisLibere(): void
    {
        $requetes = [];
        $connexion = $this->connexionNavigateur($requetes, array_fill(0, 6, $this->interblocage()));

        try {
            EffaceurBaseNavigateur::effacer($connexion);
            self::fail('L\'interblocage persistant devait être rendu.');
        } catch (DeadlockException) {
            self::assertCount(8, $requetes);
            self::assertSame('RESET lock_timeout', $requetes[7]);
        }
    }

    #[TestDox('C17 — lock_timeout dépassé (SQLSTATE 55P03, DriverException générique sous PostgreSQL) : l\'effacement est retenté, l\'attente est rétablie')]
    public function testC17LockTimeoutRetente(): void
    {
        $requetes = [];
        $connexion = $this->connexionNavigateur($requetes, [$this->erreurDeLaBase('55P03', 'canceling statement due to lock timeout')]);

        EffaceurBaseNavigateur::effacer($connexion);

        self::assertSame(['SET', 'TRUNCATE', 'TRUNCATE', 'RESET'], array_map(static fn (string $requete): string => explode(' ', $requete)[0], $requetes));
        self::assertSame('RESET lock_timeout', $requetes[3]);
    }

    #[TestDox('C17 — autre erreur de la base : rendue sans nouvel essai, l\'attente est rétablie')]
    public function testC17AutreErreurRelancee(): void
    {
        $requetes = [];
        $connexion = $this->connexionNavigateur($requetes, [$this->erreurDeLaBase('42P01', 'relation does not exist')]);

        try {
            EffaceurBaseNavigateur::effacer($connexion);
            self::fail('L\'erreur devait être rendue.');
        } catch (ExceptionDeLaBase $e) {
            self::assertSame('42P01', $e->getSQLState());
            self::assertSame(['SET', 'TRUNCATE', 'RESET'], array_map(static fn (string $requete): string => explode(' ', $requete)[0], $requetes));
        }
    }

    /**
     * @param list<string>                              $requetes enregistre les requêtes envoyées
     * @param list<DeadlockException|ExceptionDeLaBase> $pannes   erreurs rendues, dans l'ordre, par les premiers TRUNCATE
     */
    private function connexionNavigateur(array &$requetes, array $pannes): Connection
    {
        $connexion = $this->createStub(Connection::class);
        $connexion->method('fetchOne')->willReturn('app_test_navigateur');
        $connexion->method('executeStatement')->willReturnCallback(static function (string $requete) use (&$requetes, &$pannes): int {
            $requetes[] = $requete;
            if (str_starts_with($requete, 'TRUNCATE') && [] !== $pannes) {
                throw array_shift($pannes);
            }

            return 0;
        });

        return $connexion;
    }

    private function erreurDeLaBase(string $etat, string $message): ExceptionDeLaBase
    {
        return new ExceptionDeLaBase(new class($message, $etat) extends \Exception implements DriverException {
            public function __construct(string $message, private readonly string $etat)
            {
                parent::__construct($message);
            }

            public function getSQLState(): string
            {
                return $this->etat;
            }
        }, null);
    }

    private function interblocage(): DeadlockException
    {
        return new DeadlockException(new class('deadlock detected') extends \Exception implements DriverException {
            public function getSQLState(): string
            {
                return '40P01';
            }
        }, null);
    }
}
