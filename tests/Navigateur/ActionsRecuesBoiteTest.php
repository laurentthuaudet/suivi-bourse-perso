<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Boîte « Actions reçues le <date> » ouverte au-dessus du panneau (RG-252, RG-257), dans un vrai Chrome.
 */
final class ActionsRecuesBoiteTest extends TestActionsRecuesNavigateur
{
    #[TestDox('RG-252 / RG-257 — Ouverture avec la sélection dans la boîte, refus sans fermeture, puis enregistrement au clavier : panneau ouvert et à jour')]
    public function testRG252SaisieDepuisLePanneau(): void
    {
        $this->scission(saisies: false);
        $this->ouvrirLePanneau(self::GAMMA, 'Gamma');

        $this->cliquerOuvreur($this->bouton('Saisir les actions reçues : '.self::SCISSION));
        $this->attendreBoiteOuverte();

        self::assertSame('Actions reçues le 12/06/2023', $this->texte('#boite-titre'));
        $this->attendre(fn (): bool => 'actions_recues_titre' === $this->elementActif(), 'La sélection clavier n\'est pas sur le premier champ.');

        $this->elementBoite('#actions_recues_titre')->sendKeys('Delta');
        $this->elementBoite('#actions_recues_nombre')->sendKeys('0');
        $this->agir();

        $this->attendre(
            fn (): bool => 'Le nombre d\'actions doit être un nombre strictement positif.' === $this->texte('dialog[data-controller=boite] .champ-nombre .erreurs-champ'),
            'Refus absent de la boîte.',
        );
        self::assertTrue($this->boiteOuverte());

        $this->elementBoite('#actions_recues_nombre')->clear();
        $this->elementBoite('#actions_recues_nombre')->sendKeys('12'.WebDriverKeys::ENTER);

        $this->attendreMessageDuPanneau('Actions reçues enregistrées.');
        $this->attendreBoiteFermee();
        self::assertTrue($this->panneauOuvert());
        self::assertSame('', $this->texte('#avertissement-titres'));
        self::assertTrue($this->script('return document.querySelector("dialog.panneau").contains(document.activeElement)'), 'La sélection clavier a quitté le panneau.');
    }
}
