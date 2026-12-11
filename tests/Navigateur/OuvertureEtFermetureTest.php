<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use Facebook\WebDriver\Interactions\WebDriverActions;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverDimension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Ouverture (RG-41) et fermeture sans effet (RG-42) des trois boîtes, dans Chrome.
 * « Cn » renvoie au n-ième cas limite de la proposition (confirmer-par-boite-de-dialogue).
 */
final class OuvertureEtFermetureTest extends NavigateurTestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function boites(): iterable
    {
        yield 'suppression d\'un import' => ['suppression'];
        yield 'import d\'un fichier' => ['import'];
        yield 'ratio d\'une division' => ['ratio'];
    }

    // RG-41

    #[DataProvider('boites')]
    #[TestDox('RG-41 — Même présentation partout : titre, contenu, bouton de l\'action et « Annuler » au-dessus de la page, qui reste visible (scénario)')]
    public function testRG41MemePresentationPartout(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        $this->ouvrir($b);

        self::assertSame($b['titre'], $this->elementBoite('h1')->getText());
        self::assertSame($b['action'], $this->elementBoite('[data-boite-action]')->getText());
        self::assertSame('Annuler', $this->elementBoite('#annuler')->getText());
        self::assertTrue((bool) $this->script('return document.querySelector("dialog[data-controller=boite]").matches(":modal")'));
        self::assertTrue((bool) $this->script('return document.querySelector("body > h1, body > .titre-page, body > .page-sous-panneau, body > #page-liste, body > .tableau-defilant, body > p") !== null'), 'La page en cours reste dans le document.');
    }

    #[DataProvider('boites')]
    #[TestDox('RG-41 — Double clic sur le bouton d\'ouverture : une seule boîte, une seule requête (C1)')]
    public function testRG41DoubleClicALOuverture(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        $this->navigateur->request('GET', $b['page']);
        $this->script('window.performance.clearResourceTimings()');
        $this->attendreBoitePrete();

        new WebDriverActions($this->pilote())->doubleClick($this->pilote()->findElement(WebDriverBy::cssSelector($b['ouvreur'])))->perform();
        $this->attendreBoiteOuverte();

        self::assertCount(1, $this->pilote()->findElements(WebDriverBy::cssSelector('dialog turbo-frame#boite')));
        self::assertCount(1, $this->pilote()->findElements(WebDriverBy::cssSelector('dialog h1#boite-titre')));
        $requetes = $this->script('return performance.getEntriesByType("resource").filter((e) => e.name.includes("/suppression") || e.name.includes("/import") || e.name.includes("/division/")).length');
        self::assertSame(1, $requetes);
    }

    #[TestDox('RG-41 — Ouverture pour un élément, annulation, ouverture pour un autre : seules les informations du second (C2)')]
    public function testRG41OuverturePourUnAutreElement(): void
    {
        $this->enregistrerImport('premier-export.xlsx', 'FR0000000011');
        $this->enregistrerImport('second-export.xlsx', 'FR0000000012');
        $this->navigateur->request('GET', '/imports');

        $this->cliquerOuvreur('tr.import:nth-child(1) button.supprimer');
        $this->attendreBoiteOuverte();
        $premier = $this->elementBoite('#confirmation')->getText();
        $this->elementBoite('#annuler')->click();
        $this->attendreBoiteFermee();
        $this->cliquerOuvreur('tr.import:nth-child(2) button.supprimer');
        $this->attendreBoiteOuverte();
        $second = $this->elementBoite('#confirmation')->getText();

        self::assertNotSame($premier, $second);
        self::assertStringContainsString('export.xlsx', $second);
        self::assertStringNotContainsString(str_contains($second, 'premier-export') ? 'second-export' : 'premier-export', $second);
        self::assertCount(1, $this->pilote()->findElements(WebDriverBy::cssSelector('dialog #confirmation')));
    }

    #[TestDox('RG-41 — Ouverture d\'une division, annulation, nouvelle ouverture : seules les informations de la division ouverte (C2)')]
    public function testRG41OuvertureDeLaDivisionApresAnnulation(): void
    {
        [$ligne] = $this->enregistrerDivision('10', '2024-06-10');
        $this->navigateur->request('GET', '/ligne/'.$ligne->getId());

        $this->cliquerOuvreur('tr.element button.ratio');
        $this->attendreBoiteOuverte();
        self::assertSame('Ratio de la division du 10/06/2024', $this->elementBoite('h1')->getText());
        $this->elementBoite('#annuler')->click();
        $this->attendreBoiteFermee();
        $this->cliquerOuvreur('tr.element button.ratio');
        $this->attendreBoiteOuverte();

        self::assertCount(1, $this->pilote()->findElements(WebDriverBy::cssSelector('dialog h1#boite-titre')));
        self::assertSame('10', $this->valeurDuChamp('input[type=text]'));
    }

    #[DataProvider('boites')]
    #[TestDox('RG-41 — Fenêtre très petite et contenu long : les boutons de l\'action et « Annuler » restent accessibles (C3)')]
    public function testRG41ContenuPlusHautQueLaFenetre(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        if ('suppression' === $boite) {
            $this->enregistrerImport(str_repeat('un-nom-de-fichier-tres-long-', 8).'.xlsx', 'FR0000000013');
        }
        $this->navigateur->manage()->window()->setSize(new WebDriverDimension(500, 380));
        $this->ouvrir($b);
        if ('suppression' === $boite) {
            self::assertStringContainsString('un-nom-de-fichier-tres-long', $this->elementBoite('#confirmation')->getText());
        }

        foreach (['[data-boite-action]', '#annuler'] as $selecteur) {
            $dans = $this->script(\sprintf('const r = document.querySelector("dialog[data-controller=boite][open] %s").getBoundingClientRect(); return r.top >= 0 && r.bottom <= window.innerHeight && r.left >= 0 && r.right <= window.innerWidth;', $selecteur));
            self::assertTrue((bool) $dans, $selecteur.' hors de la fenêtre.');
        }
        self::assertTrue((bool) $this->script('return document.querySelector("dialog[data-controller=boite][open]").scrollWidth <= document.querySelector("dialog[data-controller=boite][open]").clientWidth + 1'), 'Le nom de fichier déborde.');
    }

    // RG-42

    #[DataProvider('boites')]
    #[TestDox('RG-42 — « Annuler » : boîte fermée, rien n\'est enregistré ni supprimé (C4)')]
    public function testRG42Annuler(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        $avant = $this->etat();
        $this->ouvrir($b);

        $this->elementBoite('#annuler')->click();

        $this->attendreBoiteFermee();
        self::assertSame($avant, $this->etat());
    }

    #[DataProvider('boites')]
    #[TestDox('RG-42 — Touche Échap : boîte fermée, rien n\'est enregistré ni supprimé (scénario, C4)')]
    public function testRG42Echap(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        $avant = $this->etat();
        $this->ouvrir($b);

        $this->echap();

        $this->attendreBoiteFermee();
        self::assertSame($avant, $this->etat());
    }

    #[TestDox('RG-42 — Fichier choisi puis annulation : perdu, à la réouverture aucun fichier (C5)')]
    public function testRG42FichierPerduALAnnulation(): void
    {
        $b = $this->preparerBoite('import');
        $this->ouvrir($b);
        $this->choisirFichier($this->exportEuros());
        self::assertNotSame('', $this->valeurDuChamp('input[type=file]'));

        $this->elementBoite('#annuler')->click();
        $this->attendreBoiteFermee();
        $this->cliquerOuvreur($b['ouvreur']);
        $this->attendreBoiteOuverte();

        self::assertSame('', $this->valeurDuChamp('input[type=file]'));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-42 — Valeur saisie puis annulation : perdue, à la réouverture le ratio enregistré (C5)')]
    public function testRG42ValeurPerdueALAnnulation(): void
    {
        $b = $this->preparerBoite('ratio');
        $this->ouvrir($b);
        $this->saisirLeRatio('55');

        $this->elementBoite('#annuler')->click();
        $this->attendreBoiteFermee();
        $this->cliquerOuvreur($b['ouvreur']);
        $this->attendreBoiteOuverte();

        self::assertSame('10', $this->valeurDuChamp('input[type=text]'));
        self::assertSame('10.000000', $this->etat()[2]);
    }

    #[TestDox('RG-42 — Clic en dehors de la boîte : elle reste ouverte, la saisie est conservée (C6)')]
    public function testRG42ClicEnDehors(): void
    {
        $b = $this->preparerBoite('ratio');
        $this->ouvrir($b);
        $this->saisirLeRatio('55');

        new WebDriverActions($this->pilote())->moveByOffset(5, 5)->click()->perform();

        self::assertTrue($this->boiteOuverte());
        self::assertSame('55', $this->valeurDuChamp('input[type=text]'));
    }

    #[DataProvider('boites')]
    #[TestDox('RG-42 — Page rechargée, boîte ouverte, avant le clic sur l\'action : aucun effet, boîte fermée (C7)')]
    public function testRG42PageRechargee(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        $avant = $this->etat();
        $this->ouvrir($b);

        $this->navigateur->reload();

        self::assertFalse($this->boiteOuverte());
        self::assertSame($avant, $this->etat());
    }

    #[DataProvider('boites')]
    #[TestDox('RG-42 — Retour arrière du navigateur, boîte ouverte : aucun effet, boîte fermée quand la page est réaffichée (C7)')]
    public function testRG42RetourArriere(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        $avant = $this->etat();
        $this->ouvrir($b);
        $this->navigateur->request('GET', '/imports?autre');
        $this->navigateur->back();
        $this->attendre(fn (): bool => str_ends_with($this->navigateur->getCurrentURL(), $b['page']), 'Retour à la page.');

        self::assertFalse($this->boiteOuverte());
        self::assertSame($avant, $this->etat());
    }

    #[TestDox('RG-42 — Navigation Turbo (lien, retour arrière) boîte ouverte : la page réaffichée a une boîte fermée et vide (C7)')]
    public function testRG42NavigationTurboAvecLaBoiteOuverte(): void
    {
        $this->enregistrerImport();
        $this->navigateur->request('GET', '/');
        $this->cliquer('#menu-imports');
        $this->attendre(fn (): bool => str_ends_with($this->navigateur->getCurrentURL(), '/imports'), 'Page « Imports ».');
        $this->attendre(fn (): bool => [] !== $this->pilote()->findElements(WebDriverBy::cssSelector('button.supprimer')), 'Bouton de suppression de la page des imports absent.');
        $this->cliquerOuvreur('button.supprimer');
        $this->attendreBoiteOuverte();
        $this->script('document.querySelector("#menu-lignes").click()');
        $this->attendre(fn (): bool => !str_ends_with($this->navigateur->getCurrentURL(), '/imports'), 'Retour à la liste.');

        $this->navigateur->back();
        $this->attendre(fn (): bool => str_ends_with($this->navigateur->getCurrentURL(), '/imports'), 'Retour à la page « Imports ».');

        self::assertFalse($this->boiteOuverte());
        self::assertCount(0, $this->pilote()->findElements(WebDriverBy::cssSelector('dialog h1')));
        self::assertSame(1, $this->nombreImports());
    }

    #[TestDox('RG-42 — Fermeture : position de la page conservée et sélection rendue au bouton qui a ouvert la boîte')]
    public function testRG42PositionEtSelectionRendues(): void
    {
        foreach (range(1, 30) as $i) {
            $this->enregistrerImport(\sprintf('export-%02d.xlsx', $i), \sprintf('FR00000001%02d', $i));
        }
        $this->navigateur->request('GET', '/imports');
        $this->attendreBoitePrete();
        $this->script('document.querySelectorAll("button.supprimer")[24].scrollIntoView({block: "center"})');
        $position = $this->script('return Math.round(window.scrollY)');
        $this->script('document.querySelectorAll("button.supprimer")[24].click()');
        $this->attendreBoiteOuverte();

        $this->echap();

        $this->attendreBoiteFermee();
        self::assertSame($position, $this->script('return Math.round(window.scrollY)'));
        $this->attendre(fn (): bool => true === $this->script('return document.activeElement === document.querySelectorAll("button.supprimer")[24]'), 'Sélection non rendue au bouton.');
    }
}
