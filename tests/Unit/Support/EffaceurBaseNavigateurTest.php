<?php

declare(strict_types=1);

namespace App\Tests\Unit\Support;

use App\Tests\Support\EffaceurBaseNavigateur;
use Doctrine\DBAL\Connection;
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
        $this->expectExceptionMessage('Effacement refusé');

        EffaceurBaseNavigateur::effacer($connexion);
    }

    #[TestDox('Garde-fou 2 (D5) — la base navigateur est effacée')]
    public function testGardeFou2BaseNavigateurAcceptee(): void
    {
        $connexion = $this->createMock(Connection::class);
        $connexion->method('fetchOne')->willReturn('app_test_navigateur');
        $connexion->expects(self::once())->method('executeStatement')->with(self::stringContains('TRUNCATE'));

        EffaceurBaseNavigateur::effacer($connexion);
    }
}
