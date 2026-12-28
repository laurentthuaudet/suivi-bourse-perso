<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use PHPUnit\Framework\Attributes\TestDox;

/**
 * Boîte de saisie de l'effet d'un événement, ouverte au-dessus du panneau (RG-224), dans un vrai Chrome.
 */
final class SaisieEffetBoiteTest extends TestPanneauEffets
{
    #[TestDox('RG-224 / RG-234 — Ouverture avec la sélection dans la boîte, refus sans fermeture, puis enregistrement au clavier : panneau ouvert et à jour')]
    public function testRG224SaisieDepuisLePanneau(): void
    {
        $this->portefeuille();
        $this->ouvrirLePanneau(self::ALPHA, 'Alpha');

        $this->cliquerOuvreur($this->bouton('Saisir l\'effet : '.self::REGROUPEMENT));
        $this->attendreBoiteOuverte();

        self::assertSame('Effet de l\'événement du 03/03/2025', $this->texte('#boite-titre'));
        $this->attendre(fn (): bool => 'effet_nombre' === $this->elementActif(), 'La sélection clavier n\'est pas sur le premier champ.');

        $this->saisirLeRatio('0');
        $this->agir();

        $this->attendre(
            fn (): bool => 'Le nombre d\'actions doit être un nombre strictement positif.' === $this->texte('dialog[data-controller=boite] .champ-nombre .erreurs-champ'),
            'Refus absent de la boîte.',
        );
        self::assertTrue($this->boiteOuverte());

        $this->saisirLeRatio('142');
        $this->elementBoite('#effet_nombre')->sendKeys(\Facebook\WebDriver\WebDriverKeys::ENTER);

        $this->attendreMessageDuPanneau('Effet enregistré.');
        $this->attendreBoiteFermee();
        self::assertTrue($this->panneauOuvert());
        self::assertSame('142', $this->texte('#resume .quantite'));
        self::assertTrue($this->script('return document.querySelector("dialog.panneau").contains(document.activeElement)'), 'La sélection clavier a quitté le panneau.');
    }
}
