<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Enum\TypeOperation;
use App\Tests\Support\ClasseurExport as Classeur;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Import d'une émission d'actions gratuites : deux rangées, apostrophe typographique du fichier du courtier (données inventées).
 */
final class ActionsGratuitesImportTest extends TestActionsGratuites
{
    #[TestDox('RG-216 / RG-04 / RG-05 — Émission en deux rangées de dates différentes : deux opérations, ligne créée ; réimport ignoré, saisie inchangée')]
    public function testRG216EmissionEnDeuxRangees(): void
    {
        $fichier = static fn (): string => Classeur::titres([
            Classeur::titre('12/06/2023', 'Gamma', 'GAM:xpar', self::GAMMA, 'Émission d’actions gratuites', '-'),
            Classeur::titre('14/06/2023', 'Gamma', 'GAM:xpar', self::GAMMA, 'Émission d’actions gratuites', 4.1),
        ]);

        $page = $this->importer($fichier());

        self::assertSame(['2 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($page));
        [$premiere, $seconde] = $this->operations(self::GAMMA);
        self::assertSame([TypeOperation::ActionsGratuites, null], [$premiere->type, $premiere->montantEur()?->value]);
        self::assertSame([TypeOperation::ActionsGratuites, '4.10'], [$seconde->type, $seconde->montantEur()?->value]);

        $this->envoyer($this->boite($this->ligne(self::GAMMA), self::SAISIR_GRATUITES), ['nombre' => '90']);
        $page = $this->importer($fichier());

        self::assertSame(['0 opération(s) importée(s), 2 déjà présente(s) ignorée(s).'], self::messages($page));
        self::assertSame([[self::GAMMA, '90.000000']], $this->recues());
    }
}
