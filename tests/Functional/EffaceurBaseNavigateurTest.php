<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Import;
use App\Tests\Support\EffaceurBaseNavigateur;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Garde-fou 2 de D5 sur la vraie connexion de la suite par défaut (base app_test) : refus, aucune donnée effacée.
 */
final class EffaceurBaseNavigateurTest extends KernelTestCase
{
    public function testGardeFou2BaseDeLaSuiteParDefautRefusee(): void
    {
        self::bootKernel();
        // Une donnée est présente : « rien n'est effacé » est donc vérifiable.
        $em = self::getContainer()->get('doctrine')->getManager();
        $em->persist(new Import(\App\Enum\TypeImport::Operations, 'present.xlsx', new \DateTimeImmutable('2026-01-01')));
        $em->flush();
        $connexion = self::getContainer()->get(Connection::class);
        self::assertNotSame(EffaceurBaseNavigateur::BASE, $connexion->fetchOne('SELECT current_database()'));
        $avant = $em->getRepository(Import::class)->count([]);
        self::assertGreaterThan(0, $avant);

        try {
            EffaceurBaseNavigateur::effacer($connexion);
            self::fail('L\'effacement aurait dû être refusé.');
        } catch (\RuntimeException $refus) {
            self::assertStringContainsString('Effacement refusé', $refus->getMessage());
        }

        self::assertSame($avant, $em->getRepository(Import::class)->count([]));
    }
}
