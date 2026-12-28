<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Rattachement d'un titre depuis le panneau, recherche d'un ancien titre et « Tout réintégrer » (RG-228, RG-73, RG-235), dans un vrai Chrome.
 */
final class RattachementNavigationTest extends TestPanneauEffets
{
    #[TestDox('RG-228 — Après un rattachement : panneau de la ligne d\'arrivée, sélection dans le panneau, fermeture sur la liste à une seule ligne, rechargement')]
    public function testRG228ApresUnRattachement(): void
    {
        $this->portefeuille();
        $this->ouvrirLePanneau(self::ALPHA, 'Alpha');
        $arrivee = $this->idDeLaLigne(self::NV);

        $this->cliquerOuvreur('dialog.panneau button.rattacher');
        $this->attendreBoiteOuverte();
        $this->script(\sprintf('document.getElementById("effet_titre").value = "%d"; document.getElementById("effet_date").value = "2023-06-12"', $arrivee));
        $this->saisirLeRatio('1000');
        $this->agir();

        $this->attendreMessageDuPanneau('Titre rattaché à Alpha NV.');
        $this->attendreBoiteFermee();
        self::assertTrue($this->panneauOuvert());
        self::assertSame('Alpha NV', $this->texte('#panneau-titre'));
        self::assertSame('/ligne/'.$arrivee, $this->script('return location.pathname'));
        self::assertTrue($this->script('return document.querySelector("dialog.panneau").contains(document.activeElement)'), 'La sélection clavier a quitté le panneau.');

        $this->cliquer('#fermer-panneau');
        $this->attendre(fn (): bool => !$this->panneauOuvert(), 'Le panneau ne s\'est pas fermé.');
        self::assertSame('/', $this->script('return location.pathname'));
        self::assertSame(1, $this->script('return document.querySelectorAll("tr.ligne").length'));
        self::assertNotSame('BODY', $this->elementActif(), 'La sélection clavier est perdue.');

        $this->navigateur->request('GET', '/ligne/'.$arrivee);
        $this->attendre(fn (): bool => 'Alpha NV' === $this->texte('#panneau-titre'), 'Le panneau rechargé n\'est pas celui de la ligne d\'arrivée.');
    }

    #[TestDox('RG-73 — La recherche du nom ou du code ISIN d\'un ancien titre trouve la ligne')]
    public function testRG73RechercheDeLAncienTitre(): void
    {
        $this->portefeuille();
        $idAlpha = $this->idDeLaLigne(self::ALPHA);
        $idNv = $this->idDeLaLigne(self::NV);
        $em = $this->entityManager();
        $alpha = $em->find(\App\Entity\Ligne::class, $idAlpha);
        $nv = $em->find(\App\Entity\Ligne::class, $idNv);
        self::assertNotNull($alpha);
        self::assertNotNull($nv);
        $em->persist(\App\Entity\EffetTitres::rattachement($alpha, $nv, new \DateTimeImmutable('2023-06-12'), F::nombre('1000'), F::nombre('1000')));
        $em->flush();
        $this->navigateur->request('GET', '/');
        $this->attendre(fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined" && document.querySelector("#recherche-texte") !== null'), 'Champ de recherche absent.');

        $this->pilote()->findElement(\Facebook\WebDriver\WebDriverBy::cssSelector('#recherche-texte'))->sendKeys(self::ALPHA);

        $this->attendre(fn (): bool => 1 === $this->script('return [...document.querySelectorAll("tr.ligne")].filter((tr) => !tr.hidden).length'), 'La ligne n\'est pas trouvée.');
        self::assertStringContainsString('Alpha NV', $this->texte('tr.ligne:not([hidden]) td.instrument'));
    }

    #[TestDox('RG-235 — « Tout réintégrer » : message dans le panneau resté ouvert, plus aucune opération exclue')]
    public function testRG235ToutReintegrer(): void
    {
        $this->portefeuille();
        $this->connexion()->executeStatement('UPDATE operation SET exclue_du_calcul = true');
        $this->ouvrirLePanneau(self::ALPHA, 'Alpha');

        $this->cliquer('dialog.panneau button.tout-reintegrer');

        $this->attendreMessageDuPanneau('Opérations réintégrées dans le calcul : 2.');
        self::assertTrue($this->panneauOuvert());
        self::assertSame(0, $this->script('return document.querySelectorAll("dialog.panneau .mention-exclue").length'));
    }
}
