<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\Import;
use App\Enum\TypeImport;
use App\Tests\Support\Fabrique as F;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverDimension;
use Facebook\WebDriver\WebDriverKeys;
use Facebook\WebDriver\WebDriverSelect;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Choix du thème dans un vrai Chrome (RG-91, RG-92) et thème affiché (RG-68) : application sans rechargement, clavier, mémoire du navigateur,
 * absence d'éclair, stockage refusé, scripts désactivés, éléments natifs et boîtes de dialogue.
 *
 * Les contrastes dans les deux thèmes obtenus par choix sont rejoués dans PresentationTest (RG-68).
 * « Fermer le navigateur » : le choix est dans localStorage, qui survit à la fermeture ; le test le vérifie dans un nouvel onglet.
 */
final class ThemeTest extends NavigateurTestCase
{
    private const string SANOFI = 'FR0000120578';

    /** Journal des changements de l'attribut « data-theme » : le thème est-il posé avant la création du <body> ? */
    private const string JOURNAL_DU_THEME = <<<'JS'
        window.__journal = [];
        new MutationObserver(() => {
            window.__journal.push((document.documentElement.dataset.theme ?? '') + '|' + (document.body ? 'avec body' : 'sans body'));
        }).observe(document, {attributes: true, attributeFilter: ['data-theme'], subtree: true});
        JS;

    protected function tearDown(): void
    {
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => false]);
        $this->cdp('Emulation.clearDeviceMetricsOverride', []);
        $this->cdp('Emulation.setEmulatedMedia', ['features' => []]);
        parent::tearDown();
    }

    // RG-91 — Choix

    #[TestDox('RG-91 — Thème sombre pendant une recherche (scénario) : appareil clair, recherche « sanofi », choix « Sombre » : thème sombre, toujours filtrée sur Sanofi, même document, adresse inchangée, saisie conservée ; même choix repris : sans effet')]
    public function testRG91ThemeSombrePendantUneRecherche(): void
    {
        $this->portefeuille();
        $this->theme('light');
        $this->navigateur->request('GET', '/');
        $this->attendreChamp();
        self::assertFalse($this->fondSombre());
        $champ = $this->pilote()->findElement(WebDriverBy::id('recherche-texte'));
        $champ->click();
        $champ->sendKeys('sanofi');
        $this->attendre(fn (): bool => [self::SANOFI] === $this->lignes(), 'La liste est filtrée sur Sanofi.');
        $adresse = $this->navigateur->getCurrentURL();
        $this->script('window.__marque = "même document"');

        $this->choisir('sombre');

        $this->attendre($this->fondSombre(...), 'La liste ne passe pas en thème sombre.');
        self::assertSame([self::SANOFI], $this->lignes(), 'Toujours filtrée sur Sanofi.');
        self::assertSame('sanofi', $this->script('return document.getElementById("recherche-texte").value'), 'La saisie est conservée.');
        self::assertSame('même document', $this->script('return window.__marque'), 'La page n\'a pas été rechargée.');
        self::assertSame($adresse, $this->navigateur->getCurrentURL(), 'L\'adresse ne change pas.');
        self::assertSame('sombre', $this->script('return document.documentElement.dataset.theme'));

        // Reprendre le choix en cours : aucun effet.
        $this->script('window.__changements = 0; new MutationObserver(() => window.__changements++).observe(document.documentElement, {attributes: true});');
        $this->script('const champ = document.getElementById("theme"); champ.dispatchEvent(new Event("change", {bubbles: true}));');
        self::assertSame(0, $this->script('return window.__changements'));
        self::assertSame('sombre', $this->script('return localStorage.getItem("theme")'));
    }

    #[TestDox('RG-91 — Choix pendant un tri : le tri, la position de défilement et le message d\'action (RG-78) sont conservés ; la page n\'est pas rechargée')]
    public function testRG91ChoixPendantUnTriAvecUnMessage(): void
    {
        $this->portefeuille();
        $this->theme('light');
        $this->navigateur->request('GET', '/');
        $this->attendreChamp();
        $this->cliquer('#formulaire-actualisation button');
        $this->attendre(fn (): bool => [] !== $this->messages(), 'Aucun message après « Actualiser les cours ».');
        $this->attendreFinDesEnvois();
        $this->cliquer('th button[data-colonne=gain]');
        $this->attendre(fn (): bool => 1 === $this->script('return document.querySelectorAll("th[aria-sort]").length'), 'Tri par gain.');
        $this->navigateur->manage()->window()->setSize(new WebDriverDimension(1200, 300));
        $this->script('window.scrollTo(0, 40); window.__marque = "même document"');
        $messages = $this->messages();
        $position = $this->script('return Math.round(document.getElementById("messages").getBoundingClientRect().top)');
        $defilement = $this->script('return window.scrollY');
        $tri = $this->script('return document.querySelector("th[aria-sort]").getAttribute("aria-sort")');
        self::assertNotSame([], $messages);
        self::assertGreaterThan(0, $defilement, 'La page défile avant le choix.');

        // Un clic du pilote ramènerait le champ dans la fenêtre en faisant défiler la page : le choix est fait sans toucher à la position.
        $this->script('const champ = document.getElementById("theme"); champ.value = "sombre"; champ.dispatchEvent(new Event("change", {bubbles: true}));');

        $this->attendre($this->fondSombre(...), 'La liste ne passe pas en thème sombre.');
        self::assertSame($messages, $this->messages(), 'Le message reste affiché.');
        self::assertSame($position, $this->script('return Math.round(document.getElementById("messages").getBoundingClientRect().top)'), 'Il reste à la même place.');
        self::assertSame($defilement, $this->script('return window.scrollY'), 'La position de défilement est conservée.');
        self::assertSame($tri, $this->script('return document.querySelector("th[aria-sort]").getAttribute("aria-sort")'), 'Le tri est conservé.');
        self::assertSame('même document', $this->script('return window.__marque'));
    }

    #[TestDox('RG-91 — Clavier : la touche Tab atteint le champ après le menu, le choix se change au clavier, la sélection reste sur le champ ; nom accessible « Thème » et choix en cours')]
    public function testRG91Clavier(): void
    {
        $this->portefeuille();
        $this->theme('light');
        $this->navigateur->request('GET', '/imports');
        $this->attendreChamp();
        $this->script('document.getElementById("menu-imports").focus()');

        $this->pilote()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);

        self::assertSame('theme', $this->elementActif(), 'Tab atteint le champ.');
        $contour = $this->script('const s = getComputedStyle(document.activeElement); return [s.outlineStyle, parseFloat(s.outlineWidth)];');
        self::assertIsArray($contour);
        self::assertNotSame('none', $contour[0], 'La sélection au clavier est visible.');
        self::assertSame('Thème', $this->script('return document.getElementById("theme").labels[0].textContent.trim()'), 'Le nom accessible du champ est « Thème ».');
        self::assertSame('Comme l\'appareil', $this->script('return document.getElementById("theme").selectedOptions[0].textContent'), 'Le choix en cours est annoncé.');

        $this->pilote()->switchTo()->activeElement()->sendKeys(WebDriverKeys::ARROW_DOWN);

        $this->attendre(fn (): bool => 'clair' === $this->script('return document.documentElement.dataset.theme ?? ""'), 'Le choix « Clair » n\'est pas appliqué au clavier.');
        self::assertSame('theme', $this->elementActif(), 'La sélection clavier reste sur le champ.');
        self::assertSame('Clair', $this->script('return document.getElementById("theme").selectedOptions[0].textContent'));
    }

    #[TestDox('RG-91 — Le champ indique le choix, pas le thème obtenu : « Comme l\'appareil » sur un appareil réglé en sombre')]
    public function testRG91ChampSurAppareilSombre(): void
    {
        $this->theme('dark');
        $this->navigateur->request('GET', '/imports');
        $this->attendreChamp();

        self::assertTrue($this->fondSombre());
        self::assertSame('', $this->script('return document.getElementById("theme").value'));
        self::assertSame('Comme l\'appareil', $this->script('return document.getElementById("theme").selectedOptions[0].textContent'));
    }

    #[TestDox('RG-91 — Champ inutilisable tant qu\'une boîte de dialogue ou le panneau d\'une ligne est ouvert, comme le reste de la page derrière ; absent de la boîte et du panneau')]
    public function testRG91ChampInutilisableAvecBoiteOuPanneau(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->cliquerOuvreur('button.importer');
        $this->attendreBoiteOuverte();
        self::assertTrue($this->champInutilisable(), 'Boîte ouverte.');
        self::assertSame(0, $this->script('return document.querySelectorAll("dialog select, dialog .theme").length'), 'Pas de champ dans la boîte.');
        $this->echap();
        $this->attendreBoiteFermee();
        self::assertFalse($this->champInutilisable(), 'Boîte refermée.');

        $this->cliquer('td.instrument a');
        $this->attendre(fn (): bool => true === $this->script('return document.getElementById("dialogue-panneau").open'), 'Le panneau ne s\'est pas ouvert.');
        self::assertTrue($this->champInutilisable(), 'Panneau ouvert.');
        self::assertSame(0, $this->script('return document.querySelectorAll("#dialogue-panneau select, #dialogue-panneau .theme").length'), 'Pas de champ dans le panneau.');
    }

    #[TestDox('RG-91 — Écran de 360 px : « Portefeuille », le menu et le champ tiennent sans défilement horizontal (RG-67)')]
    #[DataProvider('pagesDuMenu')]
    public function testRG91Ecran360(string $page): void
    {
        $this->portefeuille();
        $this->cdp('Emulation.setDeviceMetricsOverride', ['width' => 360, 'height' => 800, 'deviceScaleFactor' => 1, 'mobile' => false]);
        $this->navigateur->request('GET', $page);
        $this->attendreChamp();
        $this->ouvrirLeMenu();

        self::assertFalse($this->script('return document.documentElement.scrollWidth > document.documentElement.clientWidth'), 'La page ne défile pas horizontalement.');
        $dedans = $this->script(<<<'JS'
            return ['.marque', '#menu-lateral nav', '.theme select', '.theme label'].every((s) => {
                const r = document.querySelector(s).getBoundingClientRect();
                return r.left >= 0 && r.right <= window.innerWidth;
            });
            JS);
        self::assertTrue($dedans, 'Tout tient dans la largeur.');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function pagesDuMenu(): iterable
    {
        yield 'RG-91 — liste des lignes' => ['/'];
        yield 'RG-91 — page « Imports »' => ['/imports'];
    }

    #[TestDox('RG-91 / RG-68 — Contour du champ au repos et contour de sélection au clavier : au moins 4,5 pour 1 avec le fond, dans les deux thèmes (par l\'appareil et par le choix)')]
    #[DataProvider('themesDuChamp')]
    public function testRG91ContrastesDuContourDuChamp(string $appareil, ?string $choix): void
    {
        $this->theme($appareil);
        if (null !== $choix) {
            $this->retenirLeChoix($choix);
        }
        $this->navigateur->request('GET', '/');
        $this->attendreChamp();

        $this->script('document.getElementById("menu-imports").focus()');
        $this->pilote()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);
        self::assertSame('theme', $this->elementActif());

        $rapports = $this->script(<<<'JS'
            const luminance = ([r, g, b]) => {
                const [lr, lg, lb] = [r, g, b].map((v) => { const c = v / 255; return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; });
                return 0.2126 * lr + 0.7152 * lg + 0.0722 * lb;
            };
            const canaux = (css) => css.match(/[\d.]+/g).map(Number).slice(0, 3);
            const rapport = (a, b) => { const [x, y] = [luminance(a), luminance(b)]; return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
            const champ = document.getElementById('theme');
            const style = getComputedStyle(champ);
            const fond = canaux(getComputedStyle(document.body).backgroundColor);
            return {
                bordure: rapport(canaux(style.borderTopColor), fond),
                epaisseur: parseFloat(style.borderTopWidth),
                contour: rapport(canaux(style.outlineColor), fond),
                trait: style.outlineStyle,
            };
            JS);

        self::assertIsArray($rapports);
        self::assertGreaterThan(0, $rapports['epaisseur'], 'Le champ a un contour.');
        self::assertGreaterThanOrEqual(4.5, $rapports['bordure'], 'Bordure du champ au repos.');
        self::assertNotSame('none', $rapports['trait'], 'La sélection au clavier est visible.');
        self::assertGreaterThanOrEqual(4.5, $rapports['contour'], 'Contour de la sélection au clavier.');
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function themesDuChamp(): iterable
    {
        yield 'RG-91 — appareil clair' => ['light', null];
        yield 'RG-91 — appareil sombre' => ['dark', null];
        yield 'RG-91 — « Sombre » choisi sur appareil clair' => ['light', 'sombre'];
        yield 'RG-91 — « Clair » choisi sur appareil sombre' => ['dark', 'clair'];
    }

    // RG-92 — Choix retenu

    #[TestDox('RG-92 — Visite suivante (scénario) : « Clair » choisi sur un appareil sombre, nouvel onglet : la liste est directement claire et le champ indique « Clair » ; première visite : « Comme l\'appareil »')]
    public function testRG92VisiteSuivante(): void
    {
        $this->theme('dark');
        $this->navigateur->request('GET', '/');
        $this->attendreChamp();
        self::assertSame('', $this->script('return document.getElementById("theme").value'), 'Première visite : « Comme l\'appareil ».');
        self::assertTrue($this->fondSombre());

        $this->choisir('clair');
        $this->attendre(fn (): bool => !$this->fondSombre(), 'La liste ne passe pas en thème clair.');
        self::assertSame('clair', $this->script('return localStorage.getItem("theme")'), 'Le choix est retenu par le navigateur, sans limite de durée.');

        // Autre visite : un nouvel onglet charge la liste (le choix est dans localStorage, qui survit à la fermeture du navigateur).
        $this->ouvrirUnOnglet('/');

        self::assertFalse($this->fondSombre(), 'Directement en thème clair.');
        self::assertSame('clair', $this->script('return document.getElementById("theme").value'), 'Le champ indique « Clair ».');
        self::assertSame('Clair', $this->script('return document.getElementById("theme").selectedOptions[0].textContent'));
    }

    #[TestDox('RG-92 — Retour à « Comme l\'appareil » : la clé est supprimée ; réglage de l\'appareil changé entre deux visites : la visite suivante le suit ; données du navigateur effacées : « Comme l\'appareil »')]
    public function testRG92RetourALAppareilEtDonneesEffacees(): void
    {
        $this->theme('light');
        $this->retenirLeChoix('sombre');
        $this->navigateur->request('GET', '/');
        $this->attendreChamp();
        self::assertTrue($this->fondSombre());
        self::assertSame('sombre', $this->script('return document.getElementById("theme").value'));

        $this->choisir('');

        $this->attendre(fn (): bool => !$this->fondSombre(), 'La page ne suit pas l\'appareil clair.');
        self::assertNull($this->script('return localStorage.getItem("theme")'), 'Rien n\'est retenu.');
        self::assertNull($this->script('return document.documentElement.dataset.theme ?? null'));

        // Réglage de l'appareil changé entre deux visites.
        $this->theme('dark');
        $this->navigateur->request('GET', '/imports');
        $this->attendreChamp();
        self::assertTrue($this->fondSombre(), 'La visite suivante suit le nouveau réglage.');

        // Données effacées.
        $this->choisir('clair');
        $this->attendre(fn (): bool => !$this->fondSombre());
        $this->script('localStorage.clear()');
        $this->navigateur->request('GET', '/');
        $this->attendreChamp();
        self::assertTrue($this->fondSombre(), 'Données effacées : l\'appareil, sombre.');
        self::assertSame('', $this->script('return document.getElementById("theme").value'));
    }

    #[TestDox('RG-92 — Aucun éclair de l\'autre thème : le thème est posé avant la création du <body> sur chaque type de page et au rechargement, et ne change plus ensuite')]
    #[DataProvider('pagesCompletes')]
    public function testRG92AucunEclairDeLAutreTheme(string $page): void
    {
        $this->theme('dark');
        $this->retenirLeChoix('clair');
        [$ligne, $division, $import] = $this->identifiants();
        $this->injecterAvantChargement(self::JOURNAL_DU_THEME);
        $adresse = str_replace(['{ligne}', '{division}', '{import}'], [$ligne, $division, $import], $page);

        $this->navigateur->request('GET', $adresse);
        $this->attendreChamp();

        self::assertSame(['clair|sans body'], $this->script('return window.__journal'), 'Thème « clair » posé avant le <body>, une seule fois.');
        self::assertFalse($this->fondSombre());

        $this->pilote()->navigate()->refresh();
        $this->attendreChamp();
        self::assertSame(['clair|sans body'], $this->script('return window.__journal'), 'Rechargement : même thème, avant le <body>.');
        self::assertFalse($this->fondSombre());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function pagesCompletes(): iterable
    {
        yield 'RG-92 — liste' => ['/'];
        yield 'RG-92 — « Imports »' => ['/imports'];
        yield 'RG-92 — panneau (page de secours, RG-82)' => ['/ligne/{ligne}'];
        yield 'RG-92 — page de secours de la suppression (RG-43)' => ['/imports/{import}/suppression'];
        yield 'RG-92 — page de secours de l\'import (RG-43)' => ['/import'];
        yield 'RG-92 — page de secours du ratio (RG-43)' => ['/ligne/{ligne}/division/{division}'];
    }

    #[TestDox('RG-92 — Passage d\'une page à l\'autre par Turbo, retour après « Actualiser les cours » et après « Importer », ouverture du panneau : chaque page garde le thème choisi sans jamais changer l\'attribut, et aucun <body> sombre n\'est posé')]
    public function testRG92PassageDUnePageALAutre(): void
    {
        $this->portefeuille();
        $this->theme('dark');
        $this->retenirLeChoix('clair');
        $this->injecterAvantChargement(self::JOURNAL_DU_THEME);
        $this->navigateur->request('GET', '/');
        $this->attendreChamp();
        $this->script(<<<'JS'
            window.__echantillons = [];
            new MutationObserver(() => {
                if (document.body) {
                    window.__echantillons.push(getComputedStyle(document.body).backgroundColor.match(/\d+/g).slice(0, 3).reduce((a, b) => a + Number(b), 0));
                }
            }).observe(document.documentElement, {childList: true});
            JS);

        $this->cliquer('#menu-imports');
        $this->attendre(fn (): bool => str_ends_with($this->navigateur->getCurrentURL(), '/imports'), 'Page « Imports ».');
        $this->attendreChamp();
        self::assertFalse($this->fondSombre());
        $this->cliquer('#menu-lignes');
        $this->attendre(fn (): bool => !str_ends_with($this->navigateur->getCurrentURL(), '/imports'), 'Retour à la liste.');
        $this->attendreChamp();
        $this->cliquer('#formulaire-actualisation button');
        $this->attendre(fn (): bool => [] !== $this->messages(), 'Aucun message après « Actualiser les cours ».');
        $this->attendreFinDesEnvois();
        // Retour après « Importer » : la boîte remplace la page par Turbo.visit (action « replace »).
        $this->cliquerOuvreur('button.importer');
        $this->attendreBoiteOuverte();
        $this->choisirFichier($this->exportEuros());
        $this->agir();
        $this->attendreMessageDeLaPage('9 opération(s) importée(s), 0 déjà présente(s) ignorée(s).');
        $this->attendreFinDesEnvois();
        self::assertFalse($this->fondSombre());
        $this->cliquer('td.instrument a');
        $this->attendre(fn (): bool => true === $this->script('return document.getElementById("dialogue-panneau").open'), 'Panneau ouvert.');

        self::assertFalse($this->fondSombre());
        self::assertSame(['clair|sans body'], $this->script('return window.__journal'), 'L\'attribut n\'a jamais changé pendant les visites.');
        $echantillons = $this->script('return window.__echantillons');
        self::assertIsArray($echantillons);
        self::assertNotSame([], $echantillons, 'Des pages ont bien été remplacées.');
        self::assertSame([], array_filter($echantillons, static fn (mixed $somme): bool => !\is_int($somme) || $somme < 300), 'Aucun <body> sombre.');
    }

    #[TestDox('RG-92 — Deux onglets : un choix fait dans l\'un s\'applique à l\'autre à son prochain affichage de page, pas immédiatement')]
    public function testRG92DeuxOnglets(): void
    {
        $this->portefeuille();
        $this->theme('light');
        $this->navigateur->request('GET', '/');
        $this->attendreChamp();
        $premier = $this->pilote()->getWindowHandle();
        $this->ouvrirUnOnglet('/imports');

        $this->choisir('sombre');
        $this->attendre($this->fondSombre(...), 'Le second onglet passe en thème sombre.');

        $this->pilote()->switchTo()->window($premier);
        self::assertFalse($this->fondSombre(), 'Le premier onglet ne change pas immédiatement.');
        $this->cliquer('#menu-imports');
        $this->attendre(fn (): bool => str_ends_with($this->navigateur->getCurrentURL(), '/imports'), 'Page « Imports ».');
        $this->attendre($this->fondSombre(...), 'Le premier onglet applique le choix à son prochain affichage de page.');
        $this->attendreChamp();
        self::assertSame('sombre', $this->script('return document.getElementById("theme").value'), 'Le champ est réaligné sur le choix.');
    }

    #[TestDox('RG-92 — Navigateur qui refuse de retenir le choix : le choix s\'applique à la page en cours, puis « Comme l\'appareil » à la page suivante, sans aucun message')]
    public function testRG92StockageRefuse(): void
    {
        $this->portefeuille();
        $this->theme('light');
        $this->injecterAvantChargement(<<<'JS'
            for (const methode of ['getItem', 'setItem', 'removeItem']) {
                Storage.prototype[methode] = function () { throw new DOMException('refusé', 'SecurityError'); };
            }
            JS);
        $this->navigateur->request('GET', '/');
        $this->attendreChamp();

        $this->choisir('sombre');

        $this->attendre($this->fondSombre(...), 'Le choix s\'applique à la page en cours.');
        self::assertSame([], $this->messages(), 'Aucun message.');

        $this->cliquer('#menu-imports');
        $this->attendre(fn (): bool => str_ends_with($this->navigateur->getCurrentURL(), '/imports'), 'Page « Imports ».');
        $this->attendreChamp();
        $this->attendre(fn (): bool => !$this->fondSombre(), '« Comme l\'appareil » à la page suivante.');
        self::assertSame('', $this->script('return document.getElementById("theme").value'));
        self::assertSame([], $this->messages(), 'Toujours aucun message.');
    }

    #[TestDox('RG-92 — Scripts désactivés : champ « Thème » non affiché, thème de l\'appareil (même avec un choix retenu)')]
    #[DataProvider('appareils')]
    public function testRG92ScriptsDesactives(string $appareil): void
    {
        $this->retenirLeChoix('dark' === $appareil ? 'clair' : 'sombre');
        $this->theme($appareil);
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => true]);

        $this->navigateur->request('GET', '/');

        self::assertFalse($this->pilote()->findElement(WebDriverBy::cssSelector('.theme'))->isDisplayed(), 'Champ non affiché.');
        $fond = $this->pilote()->findElement(WebDriverBy::cssSelector('body'))->getCssValue('background-color');
        preg_match_all('/\d+/', $fond, $canaux);
        self::assertSame('dark' === $appareil, array_sum(\array_slice(array_map(intval(...), $canaux[0]), 0, 3)) < 300, 'Thème de l\'appareil.');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function appareils(): iterable
    {
        yield 'RG-92 — appareil clair' => ['light'];
        yield 'RG-92 — appareil sombre' => ['dark'];
    }

    // RG-68 — Thème affiché

    #[TestDox('RG-68 — « Clair » choisi sur un appareil sombre et « Sombre » sur un appareil clair ; éléments natifs (color-scheme) dans le thème choisi')]
    #[DataProvider('choixOpposes')]
    public function testRG68ThemeChoisiContreAppareil(string $appareil, string $choix, bool $sombre): void
    {
        $this->theme($appareil);
        $this->retenirLeChoix($choix);
        $this->navigateur->request('GET', '/');
        $this->attendreChamp();

        self::assertSame($sombre, $this->fondSombre());
        self::assertSame($sombre ? 'dark' : 'light', $this->script('return getComputedStyle(document.documentElement).colorScheme'), 'Barres de défilement, listes déroulantes et champ fichier dans le thème choisi.');
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function choixOpposes(): iterable
    {
        yield 'RG-68 — « Clair » sur appareil sombre' => ['dark', 'clair', false];
        yield 'RG-68 — « Sombre » sur appareil clair' => ['light', 'sombre', true];
    }

    #[TestDox('RG-68 — Réglage de l\'appareil changé page ouverte : avec « Clair » ou « Sombre », la page ne change pas ; avec « Comme l\'appareil », elle suit sans rechargement')]
    public function testRG68ChangementDeLAppareilPageOuverte(): void
    {
        $this->theme('light');
        $this->retenirLeChoix('clair');
        $this->navigateur->request('GET', '/');
        $this->attendreChamp();
        $this->script('window.__marque = "page ouverte"');

        $this->theme('dark');
        $this->verifierApresUnDelai(fn (): bool => !$this->fondSombre(), 'Avec « Clair », la page ne change pas.');
        $this->choisir('sombre');
        $this->attendre($this->fondSombre(...));
        $this->theme('light');
        $this->verifierApresUnDelai($this->fondSombre(...), 'Avec « Sombre », la page ne change pas.');

        $this->choisir('');
        $this->attendre(fn (): bool => !$this->fondSombre(), 'Comme l\'appareil, clair.');
        $this->theme('dark');
        $this->attendre($this->fondSombre(...), 'Avec « Comme l\'appareil », la page suit l\'appareil.');
        self::assertSame('page ouverte', $this->script('return window.__marque'), 'Sans rechargement.');
    }

    #[TestDox('RG-68 — Boîte de dialogue ouverte après un changement de thème : dans le nouveau thème, y compris pendant « Traitement en cours. » (RG-49)')]
    public function testRG68BoiteDansLeThemeChoisi(): void
    {
        $this->portefeuille();
        $this->theme('light');
        $this->navigateur->request('GET', '/');
        $this->attendreChamp();
        $this->choisir('sombre');
        $this->attendre($this->fondSombre(...));

        $this->cliquerOuvreur('button.importer');
        $this->attendreBoiteOuverte();

        self::assertTrue($this->boiteSombre(), 'La boîte est en thème sombre.');
        $this->echap();
        $this->attendreBoiteFermee();

        $b = $this->preparerBoite('suppression');
        $this->ouvrir($b);
        self::assertTrue($this->boiteSombre(), 'La boîte de suppression, ouverte sur une autre page, est en thème sombre.');
        $this->ralentirLeReseau(3000);
        $this->agir();
        $this->attendreMessageBoite('Traitement en cours.');
        self::assertTrue($this->boiteSombre(), 'Pendant « Traitement en cours. », la boîte est en thème sombre.');
        $this->attendreBoiteFermee();
    }

    private function choisir(string $valeur): void
    {
        new WebDriverSelect($this->pilote()->findElement(WebDriverBy::id('theme')))->selectByValue($valeur);
    }

    private function attendreChamp(): void
    {
        $this->attendre(fn (): bool => true === $this->script('return document.getElementById("theme")?.checkVisibility() ?? false'), 'Le champ « Thème » n\'est pas affiché.');
    }

    /**
     * Ouvre une adresse dans un nouvel onglet et s'y place.
     */
    private function ouvrirUnOnglet(string $adresse): void
    {
        $avant = $this->pilote()->getWindowHandles();
        $this->script(\sprintf('window.open(%s, "_blank")', json_encode($adresse, \JSON_THROW_ON_ERROR)));
        $this->attendre(fn (): bool => \count($this->pilote()->getWindowHandles()) > \count($avant), 'Le nouvel onglet ne s\'est pas ouvert.');
        $nouveau = array_find($this->pilote()->getWindowHandles(), static fn (mixed $onglet): bool => \is_string($onglet) && !\in_array($onglet, $avant, true));
        self::assertIsString($nouveau);
        $this->pilote()->switchTo()->window($nouveau);
        $this->attendreChamp();
    }

    /**
     * Le fond de la page est sombre (somme des canaux de la couleur de fond du <body>).
     */
    private function fondSombre(): bool
    {
        return true === $this->script('return getComputedStyle(document.body).backgroundColor.match(/\d+/g).slice(0, 3).reduce((a, b) => a + Number(b), 0) < 300');
    }

    private function boiteSombre(): bool
    {
        return true === $this->script(<<<'JS'
            const boite = document.querySelector('dialog[data-controller=boite][open]');
            const style = getComputedStyle(boite);
            return style.backgroundColor.match(/\d+/g).slice(0, 3).reduce((a, b) => a + Number(b), 0) < 300 && style.colorScheme === 'dark';
            JS);
    }

    /**
     * Une boîte modale est ouverte et le champ ne peut pas recevoir la sélection.
     */
    private function champInutilisable(): bool
    {
        return true === $this->script(<<<'JS'
            const champ = document.getElementById('theme');
            champ.focus();
            return document.querySelector('dialog:modal') !== null && document.activeElement !== champ;
            JS);
    }

    /**
     * Laisse à la page le temps de réagir (changement de l'appareil), puis vérifie qu'elle n'a pas changé.
     *
     * @param callable(): bool $condition
     */
    private function verifierApresUnDelai(callable $condition, string $message): void
    {
        usleep(500_000);
        self::assertTrue($condition(), $message);
    }

    private function attendreFinDesEnvois(): void
    {
        $this->attendre(fn (): bool => false === $this->script('return document.querySelector("[aria-busy=true]") !== null'), 'Une requête est encore en cours.');
    }

    /**
     * @return list<string>
     */
    private function messages(): array
    {
        $messages = $this->script('return [...document.querySelectorAll("#messages .message")].map((m) => m.textContent.trim())');

        return \is_array($messages) ? array_values(array_map(static fn (mixed $m): string => \is_string($m) ? $m : '', $messages)) : [];
    }

    /**
     * @return list<string>
     */
    private function lignes(): array
    {
        $isins = $this->script('return [...document.querySelectorAll("tr.ligne:not([hidden])")].map((tr) => tr.dataset.isin)');

        return \is_array($isins) ? array_values(array_map(static fn (mixed $i): string => \is_string($i) ? $i : '', $isins)) : [];
    }

    /**
     * @return array{string, string, string} identifiants de la ligne à diviser, de sa division et de l'import à supprimer
     */
    private function identifiants(): array
    {
        [$ligne, $division] = $this->enregistrerDivision(null, '2024-06-10', 'FR0000000088');
        $import = $this->enregistrerImport('a-supprimer.xlsx', 'FR0000000099');

        return [(string) $ligne->getId(), (string) $division->getId(), (string) $import->getId()];
    }

    private function portefeuille(): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'theme.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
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
