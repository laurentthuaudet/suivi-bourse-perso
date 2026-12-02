<?php

declare(strict_types=1);

namespace App\Tests\Unit\Import;

use App\Import\EnvoiRefuse;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class EnvoiRefuseTest extends TestCase
{
    #[TestDox('RG-51, RG-53 — Un seul fichier : son message, sans nom ni message final')]
    public function testRG53FichierSeul(): void
    {
        $refus = EnvoiRefuse::depuis([['nom' => 'a.xlsx', 'message' => 'Import refusé : ligne 4.']], 1);

        self::assertSame(['Import refusé : ligne 4.'], $refus->messages);
    }

    #[TestDox('RG-53 — Deux fichiers refusés sur trois : un message par fichier, dans l\'ordre reçu, puis le message final une seule fois')]
    public function testRG53PlusieursFichiers(): void
    {
        $refus = EnvoiRefuse::depuis([
            ['nom' => 'b.csv', 'message' => 'Fichier non reconnu.'],
            ['nom' => 'c.xlsx', 'message' => 'Import refusé : ligne 4.'],
        ], 3);

        self::assertSame([
            '« b.csv » — Fichier non reconnu.',
            '« c.xlsx » — Import refusé : ligne 4.',
            'Aucun des 3 fichiers choisis n\'a été importé.',
        ], $refus->messages);
    }

    #[TestDox('RG-53 — Un seul fichier refusé parmi plusieurs : message précédé de son nom, puis le message final')]
    public function testRG53UnRefusParmiPlusieurs(): void
    {
        $refus = EnvoiRefuse::depuis([['nom' => 'a.xlsx', 'message' => 'Fichier non reconnu.']], 2);

        self::assertSame(['« a.xlsx » — Fichier non reconnu.', 'Aucun des 2 fichiers choisis n\'a été importé.'], $refus->messages);
    }

    #[TestDox('RG-53 — Nom contenant « < », « & » ou une apostrophe : conservé tel quel (échappé à l\'affichage par Twig)')]
    public function testRG53NomAvecCaracteresSpeciaux(): void
    {
        $refus = EnvoiRefuse::depuis([['nom' => 'l\'<b>&.xlsx', 'message' => 'Refusé.']], 2);

        self::assertSame('« l\'<b>&.xlsx » — Refusé.', $refus->messages[0]);
    }
}
