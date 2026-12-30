<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\Import;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Tests\Support\Fabrique as F;
use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Boîte « Actions gratuites reçues le <date> » ouverte au-dessus du panneau (RG-266, RG-268), dans un vrai Chrome, données inventées.
 */
final class ActionsGratuitesBoiteTest extends TestActionsRecuesNavigateur
{
    #[TestDox('RG-266 / RG-268 — Ouverture avec la sélection sur le nombre, enregistrement au clavier : panneau à jour')]
    public function testRG266SaisieDepuisLePanneau(): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'emission.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $gamma = F::ligne('Gamma', self::GAMMA, '18', '2026-12-01');
        $emission = F::operation($gamma, TypeOperation::ActionsGratuites, '2023-06-12', null, null, $import);
        foreach ([$import, $gamma, F::achat($gamma, '2022-01-03', '80', '-1600', $import), $emission] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
        $this->ouvrirLePanneau(self::GAMMA, 'Gamma');

        $this->cliquerOuvreur($this->bouton('Saisir les actions reçues : Émission d\'actions gratuites du 12/06/2023'));
        $this->attendreBoiteOuverte();

        self::assertSame('Actions gratuites reçues le 12/06/2023', $this->texte('#boite-titre'));
        $this->attendre(fn (): bool => 'actions_recues_nombre' === $this->elementActif(), 'La sélection clavier n\'est pas sur le nombre.');

        $this->elementBoite('#actions_recues_nombre')->sendKeys('90'.WebDriverKeys::ENTER);

        $this->attendreMessageDuPanneau('Actions reçues enregistrées.');
        $this->attendreBoiteFermee();
        self::assertSame('170', $this->texte('#resume .quantite'));
        self::assertSame('', $this->texte('#avertissement-titres'));
    }
}
