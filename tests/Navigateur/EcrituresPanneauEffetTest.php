<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use PHPUnit\Framework\Attributes\TestDox;

/**
 * Boutons d'écriture du panneau sur un événement (RG-232, RG-233), dans un vrai Chrome.
 */
final class EcrituresPanneauEffetTest extends TestPanneauEffets
{
    #[TestDox('RG-232 / RG-233 — Marquer, remettre à traiter, annuler l\'effet : panneau ouvert et à jour, sans rechargement de la page')]
    public function testRG232EcrituresSansRechargement(): void
    {
        $this->portefeuille();
        $this->ouvrirLePanneau(self::ALPHA, 'Alpha');
        $this->script('window.__memePage = true');

        $this->cliquer($this->bouton('Marquer comme traité : '.self::REGROUPEMENT));
        $this->attendreMessageDuPanneau('Événement marqué comme traité.');
        self::assertSame('', $this->texte('#avertissement-titres'));

        $this->cliquer($this->bouton('Remettre à traiter : '.self::REGROUPEMENT));
        $this->attendreMessageDuPanneau('Événement remis à traiter.');

        $this->cliquerOuvreur($this->bouton('Saisir l\'effet : '.self::REGROUPEMENT));
        $this->attendreBoiteOuverte();
        $this->saisirLeRatio('100');
        $this->agir();
        $this->attendreMessageDuPanneau('Effet enregistré.');
        $this->attendreBoiteFermee();

        $this->cliquer($this->bouton('Annuler l\'effet : '.self::REGROUPEMENT));
        $this->attendreMessageDuPanneau('Effet annulé.');

        self::assertTrue($this->panneauOuvert());
        self::assertSame('1 000', str_replace("\u{202F}", ' ', $this->texte('#resume .quantite')));
        self::assertTrue($this->script('return window.__memePage === true'), 'La page a été rechargée.');
    }
}
