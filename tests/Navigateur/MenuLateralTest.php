<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\Import;
use App\Enum\TypeImport;
use App\Tests\Support\Fabrique as F;
use Facebook\WebDriver\Interactions\WebDriverActions;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverKeys;
use Facebook\WebDriver\WebDriverSelect;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Menu latéral dans un vrai Chrome (RG-161 à RG-165, RG-65, RG-68, RG-91) : glissement, fenêtre large (1024 pixels et plus) ou étroite,
 * état retenu par le navigateur, animations réduites, clavier, boîtes de dialogue.
 *
 * Les tailles passent par Emulation.setDeviceMetricsOverride : la largeur est celle des media queries, barre de défilement comprise.
 * « Fermer le navigateur » : l'état est dans localStorage, qui survit à la fermeture ; les tests le vérifient dans une nouvelle page.
 */
final class MenuLateralTest extends NavigateurTestCase
{
    private const string SANOFI = 'FR0000120578';

    /** Journal : valeurs successives de data-menu, et transitions du menu ou de la page : une page affichée dans son état n'en a aucune. */
    private const string JOURNAL = <<<'JS'
        window.__menu = {etats: [], transitions: 0};
        new MutationObserver(() => window.__menu.etats.push(document.documentElement.dataset.menu ?? null))
            .observe(document, {attributes: true, attributeFilter: ['data-menu'], subtree: true});
        document.addEventListener('transitionstart', (e) => {
            if (e.target === document.documentElement || e.target.matches('.menu-lateral')) { window.__menu.transitions++; }
        }, true);
        JS;

    protected function tearDown(): void
    {
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => false]);
        $this->cdp('Emulation.setTouchEmulationEnabled', ['enabled' => false]);
        $this->cdp('Emulation.clearDeviceMetricsOverride', []);
        $this->cdp('Emulation.setEmulatedMedia', ['features' => []]);
        parent::tearDown();
    }

    // RG-161 — Ouverture et fermeture

    #[TestDox('RG-161 — Fermeture pendant une recherche (scénario) : recherche « sanofi », clic sur « Masquer le menu » : le menu disparaît à gauche, la liste reste filtrée sur Sanofi, même document, adresse inchangée')]
    public function testRG161FermeturePendantUneRecherche(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe();
        $champ = $this->pilote()->findElement(WebDriverBy::id('recherche-texte'));
        $champ->click();
        $champ->sendKeys('sanofi');
        $this->attendre(fn (): bool => [self::SANOFI] === $this->lignes(), 'La liste est filtrée sur Sanofi.');
        $adresse = $this->navigateur->getCurrentURL();
        $this->script('window.__marque = "même document"');

        $this->fermerLeMenu();

        self::assertSame([self::SANOFI], $this->lignes());
        self::assertSame('même document', $this->script('return window.__marque'), 'Sans rechargement.');
        self::assertSame($adresse, $this->navigateur->getCurrentURL());
        self::assertSame('sanofi', $this->script('return document.getElementById("recherche-texte").value'), 'La saisie est conservée.');
        self::assertTrue($this->menuEstHorsDeLaFenetre(), 'Le menu a glissé hors de la fenêtre.');
    }

    #[TestDox('RG-161 — Ouverture et fermeture avec un tri, une saisie dans un objectif de cours et un message affiché : tout est conservé, l\'adresse ne change pas')]
    public function testRG161TriSaisieEtMessageConserves(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe();
        $this->cliquer('button[data-colonne="instrument"]');
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("th[aria-sort]") !== null'), 'Le tri n\'est pas appliqué.');
        $tri = $this->script('return document.querySelector("th[aria-sort]").getAttribute("aria-sort") + document.querySelector("th[aria-sort] button").dataset.colonne');
        $this->script('document.getElementById("messages").insertAdjacentHTML("beforeend", "<p class=\"message message-success\">Message de test.</p>"); window.__marque = 1');
        $adresse = $this->navigateur->getCurrentURL();

        $this->fermerLeMenu();
        $this->ouvrirLeMenu();

        self::assertSame($tri, $this->script('return document.querySelector("th[aria-sort]").getAttribute("aria-sort") + document.querySelector("th[aria-sort] button").dataset.colonne'), 'Le tri est conservé.');
        self::assertSame(['Message de test.'], $this->script('return [...document.querySelectorAll("#messages .message")].map((m) => m.textContent)'), 'Le message est conservé.');
        self::assertSame(1, $this->script('return window.__marque'), 'Sans rechargement.');
        self::assertSame($adresse, $this->navigateur->getCurrentURL());

        $this->navigateur->request('GET', '/objectifs');
        $this->attendrePage();
        $saisie = $this->pilote()->findElement(WebDriverBy::cssSelector('td.objectif-central input'));
        $saisie->click();
        $saisie->sendKeys('123');
        $valeur = $this->script('return document.activeElement.value');
        $this->script('window.__marque = 2');
        $this->fermerLeMenu();
        $this->ouvrirLeMenu();
        self::assertSame($valeur, $this->script('return document.querySelector("td.objectif-central input").value'), 'La saisie d\'un objectif est conservée.');
        self::assertSame(2, $this->script('return window.__marque'), 'Sans rechargement.');
        self::assertSame('/objectifs', parse_url($this->navigateur->getCurrentURL(), \PHP_URL_PATH));
    }

    #[TestDox('RG-161 — Nom du bouton « Afficher le menu » / « Masquer le menu » (aussi au survol) et état ouvert ou fermé annoncé (aria-expanded)')]
    public function testRG161NomsEtAnnonceDesBoutons(): void
    {
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();

        self::assertTrue($this->menuOuvert(), 'RG-164 — ouvert par défaut sur fenêtre large.');
        self::assertSame('Masquer le menu', $this->script('return document.querySelector(".menu-bouton-menu").getAttribute("aria-label")'));
        self::assertSame('Masquer le menu', $this->script('return document.querySelector(".menu-bouton-menu").title'));
        self::assertSame('true', $this->script('return document.querySelector(".menu-bouton-menu").getAttribute("aria-expanded")'));
        self::assertTrue($this->boutonVisible('.menu-bouton-menu'));
        self::assertFalse($this->boutonVisible('.menu-bouton-page'), 'Un seul bouton visible à la fois.');

        $this->fermerLeMenu();

        self::assertSame('Afficher le menu', $this->script('return document.querySelector(".menu-bouton-page").getAttribute("aria-label")'));
        self::assertSame('Afficher le menu', $this->script('return document.querySelector(".menu-bouton-page").title'));
        self::assertSame('false', $this->script('return document.querySelector(".menu-bouton-page").getAttribute("aria-expanded")'));
        self::assertTrue($this->boutonVisible('.menu-bouton-page'));
        self::assertFalse($this->boutonVisible('.menu-bouton-menu'));
        self::assertTrue((bool) $this->script('const r = document.querySelector(".menu-bouton-page").getBoundingClientRect(); return r.left < 100 && r.top < 100'), 'Bouton en haut à gauche de la page.');
    }

    #[TestDox('RG-161 — Menu fermé, le bouton défile avec la page ; menu ouvert, le bouton est en tête du menu, à côté de « Portefeuille »')]
    public function testRG161PositionDuBouton(): void
    {
        $this->portefeuille();
        $this->redimensionner(1280, 300);
        $this->ouvrirLaListe();
        self::assertTrue((bool) $this->script('const b = document.querySelector(".menu-bouton-menu").getBoundingClientRect(); const m = document.querySelector("#menu-lateral .marque").getBoundingClientRect(); return b.top < 60 && b.right <= m.left + 1 && b.left < 60'));

        $this->fermerLeMenu();
        $this->script('window.scrollTo(0, 400)');
        $this->attendre(fn (): bool => true === $this->script('return window.scrollY > 0'), 'La page ne défile pas.');

        self::assertTrue((bool) $this->script('return document.querySelector(".menu-bouton-page").getBoundingClientRect().bottom <= 0'), 'Le bouton défile avec la page.');
    }

    #[TestDox('RG-161 — Clics répétés pendant l\'animation : le menu finit dans l\'état demandé par le dernier clic, jamais à moitié ouvert')]
    public function testRG161ClicsRepetes(): void
    {
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $basculer = '{ const b = document.documentElement.dataset.menu === "ouvert" ? ".menu-bouton-menu" : ".menu-bouton-page"; document.querySelector(b).click(); }';

        $this->script($basculer.$basculer.$basculer); // ouvert → fermé → ouvert → fermé
        $this->attendre(fn (): bool => $this->menuEstHorsDeLaFenetre(), 'Le menu doit finir fermé.');
        self::assertFalse($this->menuOuvert());

        $this->script($basculer.$basculer); // fermé → ouvert → fermé
        $this->script($basculer);
        $this->attendreMenuStable();
        self::assertTrue($this->menuOuvert());
        self::assertSame(0, $this->script('return document.querySelector("#menu-lateral").getBoundingClientRect().left'), 'Le menu est entièrement ouvert.');
    }

    #[TestDox('RG-161 — Clavier : le bouton est atteint par Tab et actionné par Entrée ou Espace ; menu fermé, ses liens et le champ « Thème » ne sont pas atteints par Tab')]
    public function testRG161Clavier(): void
    {
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $this->script('document.activeElement.blur()');
        $clavier = $this->pilote()->getKeyboard();

        $clavier->sendKeys(WebDriverKeys::TAB);
        self::assertSame('Masquer le menu', $this->script('return document.activeElement.getAttribute("aria-label")'), 'Tab atteint le bouton.');
        $clavier->sendKeys(WebDriverKeys::ENTER);
        $this->attendre(fn (): bool => !$this->menuOuvert(), 'Entrée ferme le menu.');
        $this->attendreMenuStable();
        self::assertSame('Afficher le menu', $this->script('return document.activeElement.getAttribute("aria-label")'), 'La sélection reste sur un bouton, le bon.');
        $clavier->sendKeys(WebDriverKeys::SPACE);
        $this->attendre(fn (): bool => $this->menuOuvert(), 'Espace ouvre le menu.');
        $this->attendreMenuStable();

        $this->fermerLeMenu();
        $this->script('document.activeElement.blur()');
        for ($i = 0; $i < 12; ++$i) {
            $clavier->sendKeys(WebDriverKeys::TAB);
            self::assertFalse((bool) $this->script('return document.activeElement.closest("#menu-lateral") !== null'), 'Menu fermé : Tab n\'entre pas dans le menu (essai '.$i.').');
        }
    }

    #[TestDox('RG-161 — Boîte de dialogue ou panneau d\'une ligne ouvert : le bouton et le menu sont inutilisables ; à leur fermeture, le menu est dans l\'état où il était')]
    public function testRG161BoiteEtPanneauOuverts(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe();
        $this->fermerLeMenu();

        $this->cliquerOuvreur('#ouvrir-import');
        $this->attendreBoiteOuverte();
        self::assertTrue($this->menuInutilisable('.menu-bouton-page'), 'Boîte ouverte : le bouton est inutilisable.');
        $this->echap();
        $this->attendreBoiteFermee();
        self::assertFalse($this->menuOuvert(), 'Le menu reste fermé.');

        $this->ouvrirLeMenu();
        $this->cliquer('td.instrument a');
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("dialog.panneau[open]") !== null'), 'Le panneau ne s\'est pas ouvert.');
        self::assertTrue($this->menuInutilisable('.menu-bouton-menu'), 'Panneau ouvert : le menu est inutilisable.');
        self::assertTrue((bool) $this->script('return document.querySelector("#menu-lateral").closest(":modal") === null && !document.querySelector("dialog.panneau").contains(document.querySelector("#menu-lateral"))'));
        $this->echap();
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("dialog.panneau[open]") === null'), 'Le panneau ne se ferme pas.');
        self::assertTrue($this->menuOuvert(), 'Le menu reste ouvert.');
    }

    #[TestDox('RG-161 — Panneau d\'un import ouvert puis fermé : le menu est dans l\'état où il était, ouvert ou fermé (C3)')]
    #[DataProvider('etatsRetenus')]
    public function testRG161MenuApresLePanneauDUnImport(string $etat): void
    {
        $this->script('localStorage.setItem("menu", "'.$etat.'")');
        $this->enregistrerImport('menu.xlsx');
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $this->attendre(fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined" && document.querySelector("dialog.panneau[data-controller=panneau]:not([data-secours])") !== null && document.querySelector("#imports tbody.cliquable") !== null'), 'Le panneau n\'est pas prêt.');
        self::assertSame('ouvert' === $etat, $this->menuOuvert());

        $this->cliquer('tr.import td.export');
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("dialog.panneau[open]") !== null'), 'Le panneau de l\'import ne s\'est pas ouvert.');
        self::assertSame('ouvert' === $etat, $this->menuOuvert(), 'Panneau ouvert : le menu garde son état.');

        $this->cliquer('#fermer-panneau');
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("dialog.panneau[open]") === null'), 'Le panneau ne se ferme pas.');
        $this->attendreMenuStable();

        self::assertSame('ouvert' === $etat, $this->menuOuvert(), 'Panneau fermé : le menu est dans l\'état où il était.');
        self::assertSame('ouvert' === $etat, !$this->menuEstHorsDeLaFenetre());
        self::assertSame($etat, $this->script('return localStorage.getItem("menu")'), 'L\'état retenu n\'a pas changé.');
    }

    #[TestDox('RG-274 — Icône du bouton du menu, menu ouvert puis fermé (repos et survol), et contour de sélection des liens (clavier) : contraste d\'au moins 3 pour 1 avec leur fond, dans les deux thèmes (C6)')]
    #[DataProvider('themes')]
    public function testRG274ContrasteDeLIconeEtDuContourDeSelection(string $appareil): void
    {
        $this->theme($appareil);
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $this->exigerLeContrasteDeLIcone('.menu-bouton-menu', 'Menu ouvert (« Masquer le menu »)');

        // Sélection au clavier : Tab depuis le bouton atteint chaque lien, le contour est mesuré contre le fond du menu.
        $this->script('document.querySelector(".menu-bouton-menu").focus()');
        $clavier = $this->pilote()->getKeyboard();
        $rapports = [];
        for ($i = 0; $i < 4; ++$i) {
            $clavier->sendKeys(WebDriverKeys::TAB);
            $rapports[] = $this->script(<<<'JS'
                const luminance = ([r, g, b]) => [r, g, b].map((v) => { const c = v / 255; return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; })
                    .reduce((somme, c, i) => somme + [0.2126, 0.7152, 0.0722][i] * c, 0);
                const canaux = (css) => css.match(/[\d.]+/g).map(Number);
                const lien = document.activeElement;
                if (lien.tagName !== 'A' || !lien.closest('#menu-lateral') || !lien.matches(':focus-visible')) { return 'pas un lien du menu sélectionné au clavier : ' + lien.tagName + '#' + lien.id; }
                const style = getComputedStyle(lien);
                if (style.outlineStyle === 'none' || parseFloat(style.outlineWidth) < 2) { return 'contour absent : ' + style.outline; }
                const [x, y] = [luminance(canaux(style.outlineColor)), luminance(canaux(getComputedStyle(document.querySelector('#menu-lateral')).backgroundColor))];
                return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
                JS);
        }

        foreach ($rapports as $rang => $rapport) {
            self::assertIsNumeric($rapport, 'Lien '.$rang.' : '.(\is_string($rapport) ? $rapport : ''));
            self::assertGreaterThanOrEqual(3, $rapport, 'Contour de sélection du lien '.$rang);
        }

        $this->fermerLeMenu();
        $this->script('document.activeElement.blur()');
        $this->exigerLeContrasteDeLIcone('.menu-bouton-page', 'Menu fermé (« Afficher le menu »)');
    }

    #[TestDox('RG-161 — Scripts désactivés : bouton absent, menu affiché ouvert (à côté de la page sur fenêtre large, en tête de page sur fenêtre étroite), liens utilisables, champ « Thème » masqué')]
    #[DataProvider('largeurs')]
    public function testRG161SansScript(int $largeur, bool $enTete): void
    {
        $this->redimensionner($largeur, 800);
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => true]);
        $this->navigateur->request('GET', '/imports');

        self::assertFalse($this->boutonVisible('.menu-bouton-page'));
        self::assertFalse($this->boutonVisible('.menu-bouton-menu'));
        self::assertTrue((bool) $this->script('const r = document.querySelector("#menu-lateral").getBoundingClientRect(); return r.width > 100 && r.left >= 0 && r.right <= window.innerWidth'), 'Le menu est affiché.');
        self::assertSame($enTete, 'static' === $this->script('return getComputedStyle(document.querySelector("#menu-lateral")).position'), 'En tête de page sur fenêtre étroite, à côté sur fenêtre large.');
        self::assertFalse((bool) $this->script('const r = document.querySelector(".theme").getBoundingClientRect(); return r.width > 0'), 'Champ « Thème » masqué (RG-92).');
        $this->cliquer('#menu-portefeuille');
        $this->attendre(fn (): bool => '/portefeuille' === parse_url($this->navigateur->getCurrentURL(), \PHP_URL_PATH), 'Le lien n\'est pas suivi.');
    }

    /**
     * @return iterable<string, array{int, bool}>
     */
    public static function largeurs(): iterable
    {
        yield 'RG-161 — fenêtre large' => [1280, false];
        yield 'RG-161 — fenêtre étroite' => [360, true];
    }

    #[TestDox('RG-161 / RG-68 — Liens, lien signalé, « Portefeuille », champ « Thème » et leur survol : contraste d\'au moins 4,5 pour 1 dans les deux thèmes')]
    #[DataProvider('themes')]
    public function testRG161Contrastes(string $appareil): void
    {
        $this->theme($appareil);
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $selecteurs = ['#menu-lateral .marque', '#menu-lateral nav a:not([aria-current])', '#menu-lateral nav a[aria-current="page"]', '.theme label', '.theme select'];

        self::assertSame([], $this->contrastesInsuffisants($selecteurs));
        self::assertSame([], $this->contrastesInsuffisantsAuSurvol(['#menu-portefeuille', '.theme select']));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function themes(): iterable
    {
        yield 'RG-68 — appareil clair' => ['light'];
        yield 'RG-68 — appareil sombre' => ['dark'];
    }

    // RG-162 — Fenêtre large

    #[TestDox('RG-162 — Liste des lignes menu ouvert (scénario) : à 1280 pixels, le menu est à gauche de la liste, toutes les colonnes accessibles, sans défilement horizontal de la page')]
    public function testRG162ListeMenuOuvert(): void
    {
        $this->portefeuille();
        $this->redimensionner(1280, 800);
        $this->ouvrirLaListe();

        self::assertTrue($this->menuOuvert());
        self::assertFalse($this->defilementHorizontal(), 'Pas de défilement horizontal.');
        self::assertTrue((bool) $this->script('return document.querySelector("#menu-lateral").getBoundingClientRect().right <= document.querySelector("#lignes").getBoundingClientRect().left'), 'Le menu est à gauche de la liste.');
        self::assertTrue((bool) $this->script('const t = document.querySelector(".tableau-defilant"); const r = t.getBoundingClientRect(); return r.right <= window.innerWidth + 1 && t.scrollWidth >= t.clientWidth'), 'Les colonnes sont accessibles (dans la page ou en défilant dans leur cadre).');
    }

    #[TestDox('RG-162 — Exactement 1024 pixels : comportement de fenêtre large (menu à côté, état retenu) ; 1023 pixels : fenêtre étroite (menu fermé)')]
    public function testRG162SeuilDe1024Pixels(): void
    {
        $this->portefeuille();
        $this->redimensionner(1024, 800);
        $this->ouvrirLaListe();

        self::assertTrue($this->menuOuvert(), '1024 pixels : fenêtre large, ouvert par défaut.');
        self::assertSame('none', $this->script('return getComputedStyle(document.querySelector(".menu-voile")).display'), 'Pas de voile sur fenêtre large.');
        self::assertTrue((bool) $this->script('return document.querySelector("#lignes").getBoundingClientRect().left >= document.querySelector("#menu-lateral").getBoundingClientRect().right'), 'La page se resserre à côté du menu.');
        self::assertFalse($this->defilementHorizontal());

        $this->redimensionner(1023, 800);
        $this->attendre(fn (): bool => !$this->menuOuvert(), '1023 pixels : fenêtre étroite, menu fermé.');
    }

    #[TestDox('RG-162 — Menu ouvert à 1024 pixels : la page se resserre sans défilement horizontal, un tableau trop large défile dans son cadre (RG-67), le nom de l\'instrument reste visible')]
    public function testRG162TableauDefileDansSonCadre(): void
    {
        $this->portefeuille();
        $this->redimensionner(1024, 800);
        $this->ouvrirLaListe();

        self::assertFalse($this->defilementHorizontal());
        self::assertTrue((bool) $this->script('const c = document.querySelector(".tableau-defilant"); const r = c.getBoundingClientRect(); return r.right <= window.innerWidth + 1 && r.left >= document.querySelector("#menu-lateral").getBoundingClientRect().right - 1'), 'Le cadre du tableau tient à côté du menu.');
        self::assertTrue((bool) $this->script('const n = document.querySelector("td.instrument a").getBoundingClientRect(); return n.left >= document.querySelector("#menu-lateral").getBoundingClientRect().right && n.right <= window.innerWidth'), 'Le nom de l\'instrument est visible.');
    }

    #[TestDox('RG-162 — Page défilée vers le bas : le menu ouvert reste visible sur toute la hauteur de la fenêtre')]
    public function testRG162MenuVisibleSurToutePageDefilee(): void
    {
        $this->portefeuille();
        $this->redimensionner(1280, 250);
        $this->ouvrirLaListe();
        $this->script('window.scrollTo(0, document.documentElement.scrollHeight)');
        $this->attendre(fn (): bool => true === $this->script('return window.scrollY > 0'), 'La page ne défile pas.');

        self::assertTrue((bool) $this->script('const r = document.querySelector("#menu-lateral").getBoundingClientRect(); return r.top === 0 && r.bottom === window.innerHeight && r.left === 0'));
    }

    #[TestDox('RG-162 — Menu ouvert et panneau d\'une ligne ouvert à droite : les deux sont visibles, le menu est estompé avec la liste derrière le panneau')]
    public function testRG162MenuEtPanneauVisibles(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe();
        $this->cliquer('td.instrument a');
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("dialog.panneau[open]") !== null'), 'Le panneau ne s\'est pas ouvert.');

        self::assertTrue($this->menuOuvert());
        self::assertTrue((bool) $this->script('const m = document.querySelector("#menu-lateral").getBoundingClientRect(); const p = document.querySelector("dialog.panneau").getBoundingClientRect(); return m.left === 0 && m.right > 0 && p.right > 0 && p.left > m.right - 1'), 'Menu et panneau visibles.');
        self::assertTrue((bool) $this->script('const e = document.elementFromPoint(100, 100); return e !== null && !e.closest("#menu-lateral")'), 'Le menu est sous le voile du panneau.');
    }

    #[TestDox('RG-162 — Fenêtre large : la touche Échap et un clic dans la page sont sans effet sur le menu ouvert')]
    public function testRG162EchapEtClicSansEffet(): void
    {
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();

        $this->echap();
        $this->cliquer('h1');
        $this->script('document.querySelector("body").click()');

        self::assertTrue($this->menuOuvert());
        self::assertSame(0, $this->script('return document.querySelector("#menu-lateral").getBoundingClientRect().left'));
        $this->fermerLeMenu();
        $this->echap();
        $this->cliquer('h1');
        self::assertFalse($this->menuOuvert(), 'Fermé, il le reste.');
    }

    #[TestDox('RG-162 — Échap avec le panneau d\'une ligne ou une boîte de dialogue ouverts : ferme le panneau ou la boîte seulement (RG-42, RG-80), le menu reste ouvert')]
    public function testRG162EchapAvecPanneauOuBoite(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe();
        $this->cliquer('td.instrument a');
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("dialog.panneau[open]") !== null'), 'Le panneau ne s\'est pas ouvert.');
        $this->echap();
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("dialog.panneau[open]") === null'), 'Le panneau ne se ferme pas.');
        self::assertTrue($this->menuOuvert());

        $this->cliquerOuvreur('#ouvrir-import');
        $this->attendreBoiteOuverte();
        $this->echap();
        $this->attendreBoiteFermee();
        self::assertTrue($this->menuOuvert());
        self::assertSame(0, $this->script('return document.querySelector("#menu-lateral").getBoundingClientRect().left'));
    }

    // RG-163 — Fenêtre étroite

    #[TestDox('RG-163 — Clic en dehors du menu (scénario) : à 360 pixels, menu ouvert par-dessus la liste, un clic sur la page estompée, à droite du menu, à la hauteur de la ligne Sanofi, ferme le menu et n\'ouvre pas le panneau de Sanofi ; ni tri ni lien suivi')]
    public function testRG163ClicEnDehorsDuMenu(): void
    {
        $this->portefeuille();
        $this->redimensionner(360, 800);
        $this->ouvrirLaListe();
        $this->script('document.querySelector("tr.ligne[data-isin=\"'.self::SANOFI.'\"] td.instrument a").scrollIntoView({block: "center"})');
        $y = $this->script('const r = document.querySelector("tr.ligne[data-isin=\"'.self::SANOFI.'\"] td.instrument a").getBoundingClientRect(); return Math.round(r.top + r.height / 2)');
        self::assertIsInt($y);
        $tri = $this->script('return document.querySelectorAll("th[aria-sort]").length');
        $adresse = $this->navigateur->getCurrentURL();
        $this->ouvrirLeMenu();
        // Au pied de la lettre, le nom est sous le menu (240 pixels sur 360) : on clique dans la page, à droite du menu, sur la même ligne.
        self::assertTrue((bool) $this->script('return document.elementFromPoint(20, '.$y.').closest("#menu-lateral") !== null'), 'Le nom est sous le menu.');
        self::assertTrue((bool) $this->script('return document.elementFromPoint(320, '.$y.').classList.contains("menu-voile")'), 'À droite du menu, c\'est le voile.');

        $this->cliquerAuPoint(320, $y);

        $this->attendre(fn (): bool => !$this->menuOuvert(), 'Le menu se ferme.');
        $this->attendreMenuStable();
        self::assertSame(0, $this->script('return document.querySelectorAll("dialog.panneau[open]").length'), 'Le panneau de Sanofi ne s\'ouvre pas.');
        self::assertSame($adresse, $this->navigateur->getCurrentURL(), 'Aucun lien suivi.');
        self::assertSame($tri, $this->script('return document.querySelectorAll("th[aria-sort]").length'), 'Aucun tri.');
    }

    #[TestDox('RG-163 — Clic dans le menu, sur sa partie vide ou sur « Portefeuille » : le menu reste ouvert')]
    public function testRG163ClicDansLeMenuLeLaisseOuvert(): void
    {
        $this->redimensionner(360, 800);
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $this->ouvrirLeMenu();

        $x = $this->script('const r = document.querySelector("#menu-lateral .marque").getBoundingClientRect(); return Math.round(r.left + r.width / 2)');
        $y = $this->script('const r = document.querySelector("#menu-lateral .marque").getBoundingClientRect(); return Math.round(r.top + r.height / 2)');
        self::assertIsInt($x);
        self::assertIsInt($y);
        $this->cliquerAuPoint($x, $y);
        self::assertTrue($this->menuOuvert(), 'Clic sur « Portefeuille » : le menu reste ouvert.');

        self::assertTrue((bool) $this->script('return document.elementFromPoint(120, 600).id === "menu-lateral"'), 'Le point visé est la partie vide du menu.');
        $this->cliquerAuPoint(120, 600);
        self::assertTrue($this->menuOuvert(), 'Clic sur la partie vide : le menu reste ouvert.');
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("#menu-lateral").getBoundingClientRect().left === 0'), 'Le menu est toujours en place.');
    }

    #[TestDox('RG-163 — 360 pixels : menu ouvert sans défilement horizontal, ni de la page ni du menu (RG-67) ; chaque page est affichée menu fermé, pages de secours comprises')]
    #[DataProvider('pagesEtroites')]
    public function testRG163MenuOuvertSansDefilementHorizontal(string $page): void
    {
        $this->portefeuille();
        $this->redimensionner(360, 800);
        $this->navigateur->request('GET', $page);
        $this->attendrePage();
        self::assertFalse($this->menuOuvert(), 'Chaque page s\'affiche menu fermé.');
        self::assertTrue($this->menuEstHorsDeLaFenetre());

        $this->ouvrirLeMenu();

        self::assertFalse($this->defilementHorizontal());
        self::assertTrue((bool) $this->script('const m = document.querySelector("#menu-lateral"); return m.scrollWidth <= m.clientWidth && m.getBoundingClientRect().width <= 0.85 * window.innerWidth + 1'), 'Pas de défilement horizontal du menu, au plus 85 % de l\'écran.');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function pagesEtroites(): iterable
    {
        yield 'RG-163 — liste' => ['/'];
        yield 'RG-163 — imports' => ['/imports'];
        yield 'RG-163 — page de secours de l\'import (RG-43)' => ['/import'];
        yield 'RG-163 — page d\'un message (RG-37)' => ['/ligne/999999'];
    }

    #[TestDox('RG-163 — Clic sur un lien, y compris celui de la page en cours : le menu se ferme et la page demandée s\'affiche menu fermé')]
    public function testRG163ClicSurUnLien(): void
    {
        $this->redimensionner(360, 800);
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $this->ouvrirLeMenu();

        $this->cliquer('#menu-portefeuille');
        $this->attendre(fn (): bool => '/portefeuille' === parse_url($this->navigateur->getCurrentURL(), \PHP_URL_PATH), 'La page demandée ne s\'affiche pas.');
        $this->attendre(fn (): bool => !$this->menuOuvert() && $this->menuEstHorsDeLaFenetre(), 'La page demandée s\'affiche menu fermé.');

        $this->ouvrirLeMenu();
        $this->cliquer('#menu-portefeuille');
        $this->attendre(fn (): bool => !$this->menuOuvert() && $this->menuEstHorsDeLaFenetre(), 'Lien de la page en cours : le menu se ferme.');
        self::assertSame('/portefeuille', parse_url($this->navigateur->getCurrentURL(), \PHP_URL_PATH));
    }

    #[TestDox('RG-163 — Changement de thème menu ouvert : le menu reste ouvert, la page derrière change de thème ; RG-91 — le champ est atteint au clavier et la sélection y reste')]
    public function testRG163ChangementDeThemeMenuOuvert(): void
    {
        $this->theme('light');
        $this->redimensionner(360, 800);
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $this->ouvrirLeMenu();

        $this->pilote()->findElement(WebDriverBy::id('theme'))->click();
        new WebDriverSelect($this->pilote()->findElement(WebDriverBy::id('theme')))->selectByValue('sombre');

        $this->attendre(fn (): bool => 'sombre' === $this->script('return document.documentElement.dataset.theme ?? null'), 'Le thème ne change pas.');
        self::assertTrue($this->menuOuvert(), 'Le menu reste ouvert.');
        self::assertSame('theme', $this->script('return document.activeElement.id'), 'La sélection reste sur le champ (RG-91).');
    }

    #[TestDox('RG-163 — Menu ouvert : la page derrière ne défile pas à la molette et garde sa position à la fermeture')]
    public function testRG163PageDerriereNeDefilePas(): void
    {
        $this->portefeuille();
        $this->redimensionner(360, 300);
        $this->ouvrirLaListe();
        $this->script('window.scrollTo(0, 60)');
        $this->attendre(fn (): bool => 60 === $this->defilement(), 'La page n\'est pas défilée.');
        $this->ouvrirLeMenu();

        $this->cdp('Input.dispatchMouseEvent', ['type' => 'mouseWheel', 'x' => 320, 'y' => 150, 'deltaX' => 0, 'deltaY' => 200]);
        $this->cdp('Input.dispatchMouseEvent', ['type' => 'mouseWheel', 'x' => 320, 'y' => 150, 'deltaX' => 0, 'deltaY' => -200]);
        self::assertSame(60, $this->defilement(), 'La page ne défile pas, menu ouvert.');

        $this->fermerLeMenu();
        self::assertSame(60, $this->defilement(), 'Position conservée à la fermeture.');
    }

    #[TestDox('RG-163 — Menu ouvert : la page derrière ne défile pas au doigt (événements tactiles), sur le voile comme sur le menu ; sans menu, le même geste la fait défiler (C4)')]
    public function testRG163PageDerriereNeDefilePasAuDoigt(): void
    {
        $this->portefeuille();
        $this->redimensionner(360, 300);
        $this->cdp('Emulation.setTouchEmulationEnabled', ['enabled' => true, 'maxTouchPoints' => 1]);
        $this->ouvrirLaListe();
        $this->script('window.scrollTo(0, 60)');
        $this->attendre(fn (): bool => 60 === $this->defilement(), 'La page n\'est pas défilée.');

        // Témoin : menu fermé, le geste (doigt qui monte, page qui descend) fait défiler la page.
        $this->glisserAuDoigt(320, 250, -100);
        $this->attendre(fn (): bool => $this->defilement() > 60, 'Le témoin : le geste tactile ne fait pas défiler la page menu fermé.');
        $this->attendreFinDuDefilement(); // L'élan du geste (fling) se poursuit un moment après le relâchement.
        $this->script('window.scrollTo(0, 60)');
        $this->attendre(fn (): bool => 60 === $this->defilement(), 'La page n\'est pas revenue à sa position.');

        $this->ouvrirLeMenu();
        foreach ([[320, -100], [320, 100], [100, -100], [100, 100]] as [$x, $distance]) {
            $this->glisserAuDoigt($x, 150, $distance);
            self::assertSame(60, $this->defilement(), \sprintf('Menu ouvert, geste en x=%d de %d pixels : la page ne défile pas.', $x, $distance));
        }

        $this->fermerLeMenu();
        self::assertSame(60, $this->defilement(), 'Position conservée à la fermeture.');
    }

    #[TestDox('RG-163 / RG-164 — Retour depuis le cache du navigateur (événement « pageshow » persisté, simulé : bfcache non reproductible de façon fiable avec le pilote) : fenêtre étroite, menu fermé et page utilisable ; fenêtre large, état retenu ; événement non persisté sans effet (C7)')]
    public function testRG164RetourDepuisLeCacheDuNavigateur(): void
    {
        $this->redimensionner(360, 800);
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $this->ouvrirLeMenu();
        $evenement = static fn (bool $persiste): string => 'window.dispatchEvent(new PageTransitionEvent("pageshow", {persisted: '.($persiste ? 'true' : 'false').'}))';

        $this->script($evenement(false));
        self::assertTrue($this->menuOuvert(), 'Un affichage ordinaire (non restauré du cache) ne change rien.');

        // Page restaurée du cache avec le menu ouvert : fermé, sans animation, rien d'inerte.
        $this->script($evenement(true));
        $this->attendre(fn (): bool => $this->menuFerme() && $this->menuEstHorsDeLaFenetre(), 'Fenêtre étroite : la page restaurée s\'affiche menu fermé.');
        self::assertFalse((bool) $this->script('return [...document.body.children].some((e) => e.inert)'), 'Rien n\'est resté inerte.');
        self::assertSame('false', $this->script('return document.querySelector(".menu-bouton-page").getAttribute("aria-expanded")'));

        // Fenêtre large : l'état retenu par un autre onglet pendant que la page était en cache est appliqué.
        $this->redimensionner(1280, 800);
        $this->attendre(fn (): bool => $this->menuOuvert(), 'Fenêtre large : ouvert par défaut.');
        $this->script('localStorage.setItem("menu", "ferme")');
        self::assertTrue($this->menuOuvert(), 'Pas de changement avant l\'événement.');
        $this->script($evenement(true));
        $this->attendre(fn (): bool => $this->menuFerme(), 'Fenêtre large : la page restaurée applique l\'état retenu (fermé).');
    }

    #[TestDox('RG-163 — Menu ouvert : la touche Tab reste dans le menu et son bouton')]
    public function testRG163TabReste(): void
    {
        $this->portefeuille();
        $this->redimensionner(360, 800);
        $this->ouvrirLaListe();
        $this->ouvrirLeMenu();
        $visites = [];
        $clavier = $this->pilote()->getKeyboard();

        for ($i = 0; $i < 14; ++$i) {
            $clavier->sendKeys(WebDriverKeys::TAB);
            self::assertTrue((bool) $this->script('return document.activeElement === document.body || document.activeElement.closest("#menu-lateral") !== null'), 'Tab reste dans le menu, ou quitte la page (essai '.$i.').');
            $visites[] = $this->script('return document.activeElement.id');
        }
        foreach (['menu-lignes', 'menu-portefeuille', 'menu-objectifs', 'menu-imports', 'theme'] as $id) {
            self::assertContains($id, $visites, $id.' est atteint par Tab : le cycle se fait dans le menu.');
        }
    }

    #[TestDox('RG-163 — Ouverture : la sélection va au lien de la page en cours, ou au premier lien sans page en cours ; Échap, clic en dehors ou bouton : elle revient sur le bouton')]
    public function testRG163Selection(): void
    {
        $this->portefeuille();
        $this->redimensionner(360, 800);
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();

        $this->ouvrirLeMenu();
        self::assertSame('menu-imports', $this->script('return document.activeElement.id'), 'Lien de la page en cours.');
        $this->echap();
        $this->attendre(fn (): bool => !$this->menuOuvert(), 'Échap ferme le menu.');
        self::assertSame('Afficher le menu', $this->script('return document.activeElement.getAttribute("aria-label")'), 'Échap : retour sur le bouton.');

        $this->ouvrirLeMenu();
        $this->cliquerAuPoint(330, 400);
        $this->attendre(fn (): bool => !$this->menuOuvert(), 'Le clic en dehors ferme le menu.');
        self::assertSame('Afficher le menu', $this->script('return document.activeElement.getAttribute("aria-label")'), 'Clic en dehors : retour sur le bouton.');

        $this->ouvrirLeMenu();
        $this->script('document.querySelector(".menu-bouton-menu").click()');
        $this->attendre(fn (): bool => !$this->menuOuvert(), 'Le bouton ferme le menu.');
        self::assertSame('Afficher le menu', $this->script('return document.activeElement.getAttribute("aria-label")'), 'Bouton : retour sur le bouton.');

        $this->navigateur->request('GET', '/import');
        $this->attendrePage();
        $this->ouvrirLeMenu();
        self::assertSame('menu-lignes', $this->script('return document.activeElement.id'), 'Aucune page en cours : premier lien.');
    }

    #[TestDox('RG-163 — Retour par la page précédente du navigateur : la page s\'affiche menu fermé')]
    public function testRG163RetourParLaPagePrecedente(): void
    {
        $this->redimensionner(360, 800);
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $this->ouvrirLeMenu();
        $this->cliquer('#menu-portefeuille');
        $this->attendre(fn (): bool => '/portefeuille' === parse_url($this->navigateur->getCurrentURL(), \PHP_URL_PATH), 'La page demandée ne s\'affiche pas.');

        $this->navigateur->back();
        $this->attendre(fn (): bool => '/imports' === parse_url($this->navigateur->getCurrentURL(), \PHP_URL_PATH), 'Le retour ne se fait pas.');

        $this->attendre(fn (): bool => !$this->menuOuvert() && $this->menuEstHorsDeLaFenetre(), 'La page précédente s\'affiche menu fermé.');
        self::assertFalse((bool) $this->script('return [...document.body.children].some((e) => e.inert)'), 'Rien n\'est resté inerte.');
    }

    #[TestDox('RG-163 / RG-68 — Menu ouvert sur fenêtre étroite, dans les deux thèmes : le menu lui-même a un contraste d\'au moins 4,5 pour 1 (la page estompée derrière est exclue)')]
    #[DataProvider('themes')]
    public function testRG68MenuOuvertSurFenetreEtroite(string $appareil): void
    {
        $this->theme($appareil);
        $this->redimensionner(360, 800);
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $this->ouvrirLeMenu();

        self::assertSame([], $this->contrastesInsuffisants(['#menu-lateral .marque', '#menu-lateral nav a', '.theme label', '.theme select']));
        self::assertTrue((bool) $this->script('return getComputedStyle(document.querySelector(".menu-voile")).display === "block"'), 'La page est estompée derrière le menu.');
    }

    // RG-164 — État retenu

    #[TestDox('RG-164 — Menu fermé puis changement de page (scénario) : à 1280 pixels, fermeture sur la liste, nouvelle visite de « Imports » : directement fermé, sans animation, sans avoir montré l\'état ouvert')]
    public function testRG164MenuFermePuisChangementDePage(): void
    {
        $this->reduireLesAnimations(false); // Les animations sont actives : l'absence de transition prouve l'affichage direct.
        $this->portefeuille();
        $this->redimensionner(1280, 800);
        $this->ouvrirLaListe();
        $this->fermerLeMenu();
        self::assertSame('ferme', $this->script('return localStorage.getItem("menu")'), 'L\'état est retenu par le navigateur.');

        $this->injecterAvantChargement(self::JOURNAL);
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();

        self::assertFalse($this->menuOuvert());
        self::assertSame(['ferme'], $this->script('return window.__menu.etats'), 'L\'autre état n\'est jamais posé, même brièvement.');
        self::assertSame(0, $this->script('return window.__menu.transitions'), 'Sans animation.');
        self::assertTrue($this->menuEstHorsDeLaFenetre());
        self::assertSame(0, $this->script('return parseFloat(getComputedStyle(document.documentElement).paddingLeft)'), 'La page a toute sa largeur.');
    }

    #[TestDox('RG-164 — Première visite, ou aucun choix retenu : menu ouvert sur fenêtre large ; données du navigateur effacées : menu ouvert à la visite suivante')]
    public function testRG164OuvertParDefautEtDonneesEffacees(): void
    {
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        self::assertTrue($this->menuOuvert(), 'Première visite.');
        self::assertNull($this->script('return localStorage.getItem("menu")'), 'Rien n\'est retenu avant un choix.');

        $this->fermerLeMenu();
        $this->script('localStorage.clear()');
        $this->navigateur->request('GET', '/');
        $this->attendrePage();

        self::assertTrue($this->menuOuvert(), 'Données effacées : ouvert.');
    }

    #[TestDox('RG-164 — Passage d\'une page à l\'autre par Turbo, rechargement, page de secours : l\'état retenu est affiché directement, sans animation et sans autre état, dans les deux états')]
    #[DataProvider('etatsRetenus')]
    public function testRG164PagesDansLEtatRetenu(string $etat): void
    {
        $this->reduireLesAnimations(false); // Les animations sont actives : l'absence de transition prouve l'affichage direct.
        $this->script('localStorage.setItem("menu", "'.$etat.'")');
        $this->injecterAvantChargement(self::JOURNAL);
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $attendu = [$etat];

        $this->script('Turbo.visit("/portefeuille")');
        $this->attendre(fn (): bool => '/portefeuille' === parse_url($this->navigateur->getCurrentURL(), \PHP_URL_PATH), 'Turbo n\'a pas changé de page.');
        $this->attendrePage();
        self::assertSame($attendu, $this->script('return window.__menu.etats'), 'Passage par Turbo : jamais l\'autre état.');
        self::assertSame(0, $this->script('return window.__menu.transitions'), 'Passage par Turbo : sans animation.');
        self::assertSame('ouvert' === $etat, $this->menuOuvert());

        foreach (['/import', '/ligne/999999'] as $page) {
            $this->navigateur->request('GET', $page);
            $this->attendrePage();
            self::assertSame($attendu, $this->script('return window.__menu.etats'), $page.' : jamais l\'autre état.');
            self::assertSame(0, $this->script('return window.__menu.transitions'), $page.' : sans animation.');
            self::assertSame('ouvert' === $etat, $this->menuOuvert(), $page);
        }

        $this->pilote()->navigate()->refresh();
        $this->attendrePage();
        self::assertSame($attendu, $this->script('return window.__menu.etats'), 'Rechargement : jamais l\'autre état.');
        self::assertSame(0, $this->script('return window.__menu.transitions'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function etatsRetenus(): iterable
    {
        yield 'RG-164 — retenu fermé' => ['ferme'];
        yield 'RG-164 — retenu ouvert' => ['ouvert'];
    }

    #[TestDox('RG-164 — Retour après « Actualiser les cours » : la page revient dans l\'état retenu, sans animation')]
    public function testRG164RetourApresLesActions(): void
    {
        $this->reduireLesAnimations(false); // Les animations sont actives : l'absence de transition prouve l'affichage direct.
        $this->portefeuille();
        $this->ouvrirLaListe();
        $this->fermerLeMenu();
        $this->injecterAvantChargement(self::JOURNAL);
        $this->navigateur->request('GET', '/');
        $this->attendrePage();

        $this->script('document.querySelector("#formulaire-actualisation button").click()');
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("#messages .message") !== null'), 'Le message d\'actualisation n\'apparaît pas.');
        $this->attendrePage();

        self::assertFalse($this->menuOuvert());
        self::assertSame(['ferme'], $this->script('return window.__menu.etats'), 'Jamais l\'état ouvert.');
        self::assertSame(0, $this->script('return window.__menu.transitions'));
    }

    #[TestDox('RG-164 — Retour après « Importer » : la liste revient dans l\'état retenu (fermé), sans animation et sans avoir montré l\'état ouvert')]
    public function testRG164RetourApresImporter(): void
    {
        $this->reduireLesAnimations(false);
        $this->script('localStorage.setItem("menu", "ferme")');
        $this->injecterAvantChargement(self::JOURNAL);
        $this->navigateur->request('GET', '/');
        $this->attendrePage();
        $this->attendreBoitePrete();

        $this->cliquerOuvreur('button.importer');
        $this->attendreBoiteOuverte();
        $this->choisirFichier($this->exportEuros());
        $this->agir();
        $this->attendreMessageDeLaPage('9 opération(s) importée(s), 0 déjà présente(s) ignorée(s).');
        $this->attendrePage();

        self::assertFalse($this->menuOuvert());
        self::assertSame(['ferme'], $this->script('return window.__menu.etats'), 'Jamais l\'état ouvert.');
        self::assertSame(0, $this->script('return window.__menu.transitions'), 'Sans animation.');
    }

    #[TestDox('RG-164 — Menu ouvert sur fenêtre étroite puis fenêtre agrandie, état retenu « ouvert » : la page reste utilisable (rien d\'inerte), clic et Tab compris')]
    public function testRG164FenetreAgrandieMenuOuvertPageUtilisable(): void
    {
        $this->portefeuille();
        $this->redimensionner(800, 800);
        $this->ouvrirLaListe();
        $this->ouvrirLeMenu();
        self::assertTrue((bool) $this->script('return [...document.body.children].some((e) => e.inert)'), 'Fenêtre étroite, menu ouvert : la page est inerte.');

        $this->redimensionner(1280, 800);
        $this->attendre(fn (): bool => false === $this->script('return [...document.body.children].some((e) => e.inert)'), 'La page reste inerte après l\'agrandissement.');

        self::assertTrue($this->menuOuvert());
        $this->script('document.activeElement.blur()');
        $atteint = false;
        for ($i = 0; $i < 40 && !$atteint; ++$i) {
            $this->pilote()->getKeyboard()->sendKeys(WebDriverKeys::TAB);
            $atteint = true === $this->script('return document.activeElement.closest("#menu-lateral, .menu-racine") === null && document.activeElement !== document.body');
        }
        self::assertTrue($atteint, 'Tab atteint un élément de la page.');
        $this->cliquer('h1');
        $this->cliquer('#menu-portefeuille');
        $this->attendre(fn (): bool => '/portefeuille' === parse_url($this->navigateur->getCurrentURL(), \PHP_URL_PATH), 'Le clic est suivi : la page répond.');
    }

    #[TestDox('RG-164 — Fenêtre agrandie au-delà de 1024 pixels : l\'état retenu s\'applique sans animation ; fenêtre réduite sous 1024 pixels : menu fermé sans animation ; un menu ouvert sur fenêtre étroite ne change pas l\'état retenu')]
    public function testRG164Redimensionnement(): void
    {
        $this->reduireLesAnimations(false); // Les animations sont actives : l'absence de transition prouve l'affichage direct.
        $this->injecterAvantChargement(self::JOURNAL);
        $this->redimensionner(1280, 800);
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        self::assertTrue($this->menuOuvert());

        $this->redimensionner(800, 800);
        $this->attendre(fn (): bool => !$this->menuOuvert(), 'Fenêtre réduite : menu fermé.');
        self::assertSame(0, $this->script('return window.__menu.transitions'), 'Sans animation.');
        self::assertNull($this->script('return localStorage.getItem("menu")'), 'L\'état retenu ne change pas.');

        $this->ouvrirLeMenu();
        self::assertNull($this->script('return localStorage.getItem("menu")'), 'Un menu ouvert sur fenêtre étroite ne change pas l\'état retenu.');

        $this->redimensionner(1280, 800);
        $this->attendre(fn (): bool => $this->menuOuvert(), 'Fenêtre agrandie : état retenu (ouvert).');
        self::assertNull($this->script('return localStorage.getItem("menu")'));

        $this->fermerLeMenu();
        $this->redimensionner(800, 800);
        $this->redimensionner(1280, 800);
        $this->attendre(fn (): bool => !$this->menuOuvert(), 'Fenêtre agrandie : état retenu (fermé).');
        self::assertSame('ferme', $this->script('return localStorage.getItem("menu")'));
    }

    #[TestDox('RG-164 — Deux onglets : un choix fait dans l\'un s\'applique à l\'autre à son prochain affichage de page, pas avant')]
    public function testRG164DeuxOnglets(): void
    {
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $premier = $this->pilote()->getWindowHandle();

        $avant = $this->pilote()->getWindowHandles();
        $this->script('window.open("/imports", "_blank")');
        $this->attendre(fn (): bool => \count($this->pilote()->getWindowHandles()) > \count($avant), 'Le nouvel onglet ne s\'est pas ouvert.');
        $second = array_find($this->pilote()->getWindowHandles(), static fn (mixed $o): bool => \is_string($o) && !\in_array($o, $avant, true));
        self::assertIsString($second);
        $this->pilote()->switchTo()->window($second);
        $this->attendrePage();
        $this->fermerLeMenu();

        $this->pilote()->switchTo()->window($premier);
        self::assertTrue($this->menuOuvert(), 'L\'autre onglet ne change pas avant son prochain affichage.');
        $this->script('Turbo.visit("/portefeuille")');
        $this->attendre(fn (): bool => '/portefeuille' === parse_url($this->navigateur->getCurrentURL(), \PHP_URL_PATH), 'Turbo n\'a pas changé de page.');

        $this->attendre(fn (): bool => !$this->menuOuvert(), 'Le choix de l\'autre onglet s\'applique à la page suivante.');
    }

    #[TestDox('RG-164 — Navigateur qui refuse de retenir l\'état : le choix s\'applique à la page en cours, puis menu ouvert à la page suivante, sans aucun message')]
    public function testRG164StockageRefuse(): void
    {
        $this->injecterAvantChargement(<<<'JS'
            for (const methode of ['getItem', 'setItem', 'removeItem']) {
                Storage.prototype[methode] = function () { throw new DOMException('refusé', 'SecurityError'); };
            }
            JS);
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        self::assertTrue($this->menuOuvert());

        $this->fermerLeMenu();
        self::assertFalse($this->menuOuvert(), 'Le choix s\'applique à la page en cours.');
        $this->script('Turbo.visit("/portefeuille")');
        $this->attendre(fn (): bool => '/portefeuille' === parse_url($this->navigateur->getCurrentURL(), \PHP_URL_PATH), 'Turbo n\'a pas changé de page.');
        $this->attendrePage();

        $this->attendre(fn (): bool => $this->menuOuvert(), 'Menu ouvert à la page suivante.');
        self::assertSame(0, $this->script('return document.querySelectorAll("#messages .message").length'), 'Aucun message.');
    }

    #[TestDox('RG-164 — Autre navigateur ou autre appareil : l\'état n\'est dans aucun cookie ni envoyé au serveur, il est propre au navigateur')]
    public function testRG164EtatPropreAuNavigateur(): void
    {
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $this->fermerLeMenu();

        self::assertSame([], array_filter($this->navigateur->getCookieJar()->all(), static fn ($c): bool => str_contains(strtolower($c->getName()), 'menu')), 'Aucun cookie du menu.');
        self::assertSame('ferme', $this->script('return localStorage.getItem("menu")'));
    }

    // RG-165 — Animations réduites

    #[TestDox('RG-165 — Ouverture sans animation (scénario) : appareil réglé pour réduire les animations, clic sur « Afficher le menu » : le menu apparaît aussitôt, la page s\'élargit ou se resserre sans transition')]
    public function testRG165OuvertureSansAnimation(): void
    {
        $this->reduireLesAnimations();
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $this->fermerLeMenu();

        $resultat = $this->script(<<<'JS'
            document.querySelector('.menu-bouton-page').click();
            const m = document.querySelector('#menu-lateral').getBoundingClientRect();
            return {gauche: m.left, padding: parseFloat(getComputedStyle(document.documentElement).paddingLeft), visibilite: getComputedStyle(document.querySelector('#menu-lateral')).visibility};
            JS);

        self::assertIsArray($resultat);
        self::assertSame(0, $resultat['gauche'], 'Le menu est en place aussitôt.');
        self::assertSame(240, $resultat['padding'], 'La page est resserrée aussitôt.');
        self::assertSame('visible', $resultat['visibilite']);

        $fermeture = $this->script(<<<'JS'
            document.querySelector('.menu-bouton-menu').click();
            return {droite: document.querySelector('#menu-lateral').getBoundingClientRect().right, padding: parseFloat(getComputedStyle(document.documentElement).paddingLeft)};
            JS);
        self::assertIsArray($fermeture);
        self::assertSame(0, $fermeture['droite'], 'Fermeture immédiate.');
        self::assertSame(0, $fermeture['padding'], 'Page élargie aussitôt.');
    }

    #[TestDox('RG-165 — Sans réglage de réduction, le menu glisse (animation de 200 ms) ; réglage de l\'appareil changé page ouverte : la prochaine ouverture ou fermeture suit le nouveau réglage')]
    public function testRG165ReglageChangePageOuverte(): void
    {
        $this->reduireLesAnimations(false);
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $enCours = $this->script(<<<'JS'
            document.querySelector('.menu-bouton-menu').click();
            return document.querySelector('#menu-lateral').getBoundingClientRect().right > 0 && getComputedStyle(document.querySelector('#menu-lateral')).visibility === 'visible';
            JS);
        self::assertTrue($enCours, 'Sans réduction : le menu est encore visible juste après le clic (il glisse).');
        $this->attendreMenuStable();

        $this->reduireLesAnimations();
        $this->script('document.querySelector(".menu-bouton-page").click()');
        self::assertSame(0, $this->script('return document.querySelector("#menu-lateral").getBoundingClientRect().left'), 'Réduction demandée page ouverte : ouverture immédiate.');

        $this->reduireLesAnimations(false);
        $encore = $this->script(<<<'JS'
            document.querySelector('.menu-bouton-menu').click();
            return document.querySelector('#menu-lateral').getBoundingClientRect().right > 0;
            JS);
        self::assertTrue($encore, 'Réduction retirée page ouverte : la fermeture glisse de nouveau.');
        $this->attendreMenuStable();
    }

    // RG-91 — Thème

    #[TestDox('RG-91 — Champ « Thème » atteint seulement menu ouvert ; choisi au clavier, la sélection reste sur le champ')]
    public function testRG91ChampAtteintSeulementMenuOuvert(): void
    {
        $this->theme('light');
        $this->navigateur->request('GET', '/imports');
        $this->attendrePage();
        $clavier = $this->pilote()->getKeyboard();

        $this->script('document.getElementById("theme").focus()');
        $clavier->sendKeys('S');
        $this->attendre(fn (): bool => 'sombre' === $this->script('return document.documentElement.dataset.theme ?? null'), 'Le thème ne change pas au clavier.');
        self::assertSame('theme', $this->script('return document.activeElement.id'), 'La sélection reste sur le champ.');

        $this->fermerLeMenu();
        $this->script('document.activeElement.blur()');
        $atteint = false;
        for ($i = 0; $i < 12; ++$i) {
            $clavier->sendKeys(WebDriverKeys::TAB);
            $atteint = $atteint || 'theme' === $this->script('return document.activeElement.id');
        }
        self::assertFalse($atteint, 'Menu fermé : le champ n\'est pas atteint par Tab.');
        self::assertFalse((bool) $this->script('document.getElementById("theme").focus(); return document.activeElement.id === "theme"'), 'Menu fermé : le champ ne prend pas la sélection.');
    }

    // Aides

    /**
     * Icône du bouton contre son fond, au repos puis au survol (RG-274). La souris est d'abord écartée : le bouton peut être sous elle.
     */
    private function exigerLeContrasteDeLIcone(string $bouton, string $etat): void
    {
        $icone = \sprintf(<<<'JS'
            const luminance = ([r, g, b]) => [r, g, b].map((v) => { const c = v / 255; return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; })
                .reduce((somme, c, i) => somme + [0.2126, 0.7152, 0.0722][i] * c, 0);
            const rapport = (a, b) => { const [x, y] = [luminance(a), luminance(b)]; return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
            const canaux = (css) => css.match(/[\d.]+/g).map(Number);
            const bouton = document.querySelector(%s);
            const fond = canaux(getComputedStyle(bouton).backgroundColor);
            if (fond.length > 3 && fond[3] < 1) { throw new Error('Fond du bouton non opaque : ' + getComputedStyle(bouton).backgroundColor); }
            return rapport(canaux(getComputedStyle(bouton.querySelector('path')).stroke), fond.slice(0, 3));
            JS, json_encode($bouton, \JSON_THROW_ON_ERROR));
        $survole = \sprintf('return document.querySelector(%s).matches(":hover")', json_encode($bouton, \JSON_THROW_ON_ERROR));

        $this->cdp('Input.dispatchMouseEvent', ['type' => 'mouseMoved', 'x' => 900, 'y' => 700]);
        self::assertFalse((bool) $this->script($survole), $etat.' : le bouton est au repos.');
        self::assertGreaterThanOrEqual(3, $this->script($icone), $etat.' : icône au repos.');
        new WebDriverActions($this->pilote())->moveToElement($this->pilote()->findElement(WebDriverBy::cssSelector($bouton)))->perform();
        self::assertTrue((bool) $this->script($survole), $etat.' : le bouton est survolé.');
        self::assertGreaterThanOrEqual(3, $this->script($icone), $etat.' : icône au survol.');
    }

    private function attendrePage(): void
    {
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector(".theme") !== null && document.querySelector(".theme").hidden === false && !document.documentElement.hasAttribute("data-menu-instantane")'), 'La page n\'est pas prête (contrôleurs non connectés).');
    }

    private function ouvrirLaListe(): void
    {
        $this->navigateur->request('GET', '/');
        $this->attendrePage();
        $this->attendreBoitePrete();
    }

    private function defilement(): int
    {
        $position = $this->script('return Math.round(window.scrollY)');
        self::assertIsInt($position);

        return $position;
    }

    private function menuFerme(): bool
    {
        return 'ferme' === $this->script('return document.documentElement.dataset.menu ?? null');
    }

    private function menuEstHorsDeLaFenetre(): bool
    {
        return true === $this->script('return document.querySelector("#menu-lateral").getBoundingClientRect().right <= 0');
    }

    private function boutonVisible(string $selecteur): bool
    {
        return true === $this->script(\sprintf('const r = document.querySelector(%s).getBoundingClientRect(); return r.width > 0 && r.height > 0 && getComputedStyle(document.querySelector(%1$s)).visibility === "visible"', json_encode($selecteur, \JSON_THROW_ON_ERROR)));
    }

    private function defilementHorizontal(): bool
    {
        return true === $this->script('return document.documentElement.scrollWidth > document.documentElement.clientWidth');
    }

    /**
     * Le bouton reçoit-il un clic ? Non si un autre élément (la boîte, son voile) le recouvre ou si la page est inerte.
     */
    private function menuInutilisable(string $bouton): bool
    {
        return true === $this->script(\sprintf(<<<'JS'
            const b = document.querySelector(%s);
            const r = b.getBoundingClientRect();
            if (r.width === 0) { return true; }
            const e = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2);
            return e === null || !b.contains(e);
            JS, json_encode($bouton, \JSON_THROW_ON_ERROR)));
    }

    /**
     * Attend que la position de la page ne bouge plus (une demi-seconde d'immobilité).
     */
    private function attendreFinDuDefilement(): void
    {
        $derniere = null;
        $immobile = 0;
        $this->attendre(function () use (&$derniere, &$immobile): bool {
            $position = $this->defilement();
            $immobile = $position === $derniere ? $immobile + 1 : 0;
            $derniere = $position;

            return $immobile >= 10;
        }, 'La page défile encore.');
    }

    /**
     * Glissement d'un doigt (événements tactiles) : distance négative = le doigt monte, la page descend.
     */
    private function glisserAuDoigt(int $x, int $y, int $distance): void
    {
        // Le doigt se pose, glisse par petits pas (verticalement, de $distance pixels vers le haut si négatif) puis se relève.
        $point = static fn (int $position): array => [['x' => $x, 'y' => $position, 'id' => 1]];
        $this->cdp('Input.dispatchTouchEvent', ['type' => 'touchStart', 'touchPoints' => $point($y)]);
        $pas = 10;
        for ($i = 1; $i <= $pas; ++$i) {
            $this->cdp('Input.dispatchTouchEvent', ['type' => 'touchMove', 'touchPoints' => $point($y + (int) round($distance * $i / $pas))]);
        }
        $this->cdp('Input.dispatchTouchEvent', ['type' => 'touchEnd', 'touchPoints' => []]);
    }

    private function cliquerAuPoint(int $x, int $y): void
    {
        $this->cdp('Input.dispatchMouseEvent', ['type' => 'mousePressed', 'x' => $x, 'y' => $y, 'button' => 'left', 'clickCount' => 1]);
        $this->cdp('Input.dispatchMouseEvent', ['type' => 'mouseReleased', 'x' => $x, 'y' => $y, 'button' => 'left', 'clickCount' => 1]);
    }

    /**
     * @return list<string>
     */
    private function lignes(): array
    {
        $isins = $this->script('return [...document.querySelectorAll("tr.ligne:not([hidden])")].map((tr) => tr.dataset.isin)');

        return \is_array($isins) ? array_values(array_map(static fn (mixed $i): string => \is_string($i) ? $i : '', $isins)) : [];
    }

    private function portefeuille(): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'menu.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $sanofi = F::ligne('Sanofi', self::SANOFI, '95', '2026-11-30');
        $lvmh = F::ligne('LVMH Moët Hennessy Louis Vuitton SE', 'FR0000121014', '396.75', '2026-12-01');
        $air = F::ligne('Air Liquide SA', 'FR0000120073');
        $operations = [
            F::transfert($sanofi, '2021-01-05', '30', '-2400.00', $import),
            F::vente($sanofi, '2024-03-01', '30', '2696.50', $import),
            F::achat($lvmh, '2026-06-01', '2', '-1300.00', $import),
            F::achat($air, '2024-02-10', '8', '-1000.00', $import),
        ];
        foreach ([$import, $sanofi, $lvmh, $air, ...$operations] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
    }
}
