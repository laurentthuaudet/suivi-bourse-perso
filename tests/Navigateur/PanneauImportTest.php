<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\Import;
use App\Entity\OperationIgnoree;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Tests\Support\Fabrique as F;
use App\Tests\Support\ServeurPannes;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Panneau d'un import dans un vrai Chrome (RG-130, RG-137 à RG-140) : ouverture par un clic sur la rangée, clavier, fermeture, adresse,
 * page de secours, écran de 360 pixels et contrastes (RG-67, RG-68).
 *
 * Imports : « operations.xlsx » (3 opérations importées dont une exclue, 1 ignorée, le plus récent) et « titres.xlsx » (un dividende, aucune ignorée).
 */
final class PanneauImportTest extends NavigateurTestCase
{
    private const string SANOFI = 'FR0000120578';
    private const string LVMH = 'FR0000121014';
    private const string MESSAGE_ABSENCE = 'L\'application ne répond pas. Rechargez la page.';
    private const string MESSAGE_ERREUR = 'L\'application a rencontré une erreur. Rechargez la page.';
    private const string INEXISTANT = 'Cet import n\'existe plus. Consultez la liste des imports.';

    protected function tearDown(): void
    {
        $this->cdp('Emulation.clearDeviceMetricsOverride', []);
        $this->cdp('Emulation.setEmulatedMedia', ['features' => []]);
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => false]);
        parent::tearDown();
    }

    // RG-130 — Ouverture

    /**
     * @return iterable<string, array{string}>
     */
    public static function casesDeLaRangee(): iterable
    {
        yield 'RG-130 — nom du fichier' => ['td.fichier a'];
        yield 'RG-130 — case « Importé le »' => ['td.importe-le'];
        yield 'RG-130 — case « Export »' => ['td.export'];
        yield 'RG-130 — nombre d\'opérations importées' => ['td.importees'];
        yield 'RG-130 — nombre d\'opérations ignorées' => ['td.ignorees'];
    }

    #[DataProvider('casesDeLaRangee')]
    #[TestDox('RG-130 — Clic sur le nom du fichier ou sur une autre case de la ligne : le panneau de l\'import s\'ouvre par-dessus la page « Imports », avec « Imports » signalé dans le menu (RG-65, scénario)')]
    public function testRG130ClicSurLaRangee(string $selecteur): void
    {
        $ids = $this->imports();
        $this->ouvrirLaPage('/imports');

        $this->clic('tr.import[data-id="'.$ids['operations'].'"] '.$selecteur);

        $this->attendrePanneauOuvert('operations.xlsx');
        self::assertSame('/imports/'.$ids['operations'], $this->adresse());
        self::assertTrue((bool) $this->script('return document.querySelector("dialog.panneau").matches(":modal")'));
        self::assertSame('page', $this->script('return document.getElementById("menu-imports").getAttribute("aria-current")'));
        self::assertSame(3, $this->script('return document.querySelectorAll("#imports tr.import").length'), 'La page « Imports » reste derrière.');
        self::assertSame(0, $this->script('return document.querySelectorAll("dialog.panneau button, dialog.panneau form").length'), 'Consultation seule : ni bouton, ni formulaire.');
    }

    #[TestDox('RG-130 — Sélection de texte à la souris dans la ligne de l\'import : n\'ouvre rien')]
    public function testRG130SelectionDeTexte(): void
    {
        $ids = $this->imports();
        $this->ouvrirLaPage('/imports');
        $export = 'tr.import[data-id="'.$ids['operations'].'"] td.export';
        [$x1, $y] = $this->point($export, 'coin');
        [$x2] = $this->point($export, 'bord-droit');

        $this->cdp('Input.dispatchMouseEvent', ['type' => 'mousePressed', 'x' => $x1, 'y' => $y, 'button' => 'left', 'clickCount' => 1]);
        $this->cdp('Input.dispatchMouseEvent', ['type' => 'mouseMoved', 'x' => $x2, 'y' => $y, 'button' => 'left', 'buttons' => 1]);
        $this->cdp('Input.dispatchMouseEvent', ['type' => 'mouseReleased', 'x' => $x2, 'y' => $y, 'button' => 'left', 'clickCount' => 1]);

        self::assertSame('Opérations', $this->script('return window.getSelection().toString()'), 'Le texte de la case est sélectionné.');
        usleep(500_000);
        self::assertFalse($this->panneauOuvert());
        self::assertSame('/imports', $this->adresse());
    }

    #[TestDox('RG-130 — Clic du milieu sur la ligne : l\'adresse du panneau s\'ouvre dans un nouvel onglet, la page « Imports » reste telle quelle')]
    public function testRG130NouvelOnglet(): void
    {
        $ids = $this->imports();
        $this->ouvrirLaPage('/imports');
        $this->script('window.__ouvertures = []; window.open = (...arguments_) => { window.__ouvertures.push(arguments_[0]); return null; };');

        $this->clic('tr.import[data-id="'.$ids['operations'].'"] td.export', 'middle');

        $this->attendre(fn (): bool => 0 < $this->script('return window.__ouvertures.length'), 'Un nouvel onglet est demandé.');
        $origine = $this->script('return location.origin');
        self::assertIsString($origine);
        self::assertSame([$origine.'/imports/'.$ids['operations']], $this->script('return window.__ouvertures'));
        usleep(300_000);
        self::assertFalse($this->panneauOuvert());
        self::assertSame('/imports', $this->adresse());
    }

    #[TestDox('RG-130 / RG-45 — Clic sur « Supprimer » : la boîte « Supprimer un import » s\'ouvre, le panneau ne s\'ouvre pas (scénario)')]
    public function testRG130ClicSurSupprimer(): void
    {
        $ids = $this->imports();
        $this->ouvrirLaPage('/imports');

        $this->cliquerOuvreur('tr.import[data-id="'.$ids['operations'].'"] button.supprimer');

        $this->attendreBoiteOuverte();
        self::assertSame('Supprimer un import', $this->script('return document.querySelector("dialog[data-controller=boite] #boite-titre")?.textContent.trim()'));
        usleep(300_000);
        self::assertFalse($this->panneauOuvert());
        self::assertSame('/imports', $this->adresse());
    }

    #[TestDox('RG-130 — Clavier : Tab n\'atteint que le nom du fichier et « Supprimer » de chaque ligne ; Entrée sur le nom ouvre, la sélection passe sur « Fermer », Tab ne quitte pas le panneau et la page derrière est inerte')]
    public function testRG130Clavier(): void
    {
        $ids = $this->imports();
        $this->ouvrirLaPage('/imports');

        $focalisables = $this->script('return [...document.querySelectorAll("#imports tr.import")].map((tr) => [tr.tabIndex, ...[...tr.querySelectorAll("a[href], button, input, select, textarea, [tabindex], [contenteditable]")].map((e) => e.tagName + "." + e.closest("td").className)])');
        self::assertIsArray($focalisables);
        foreach ($focalisables as $rangee) {
            self::assertSame([-1, 'A.fichier', 'BUTTON.'], $rangee, 'Seuls le nom et « Supprimer » sont focalisables ; la ligne ne l\'est pas.');
        }
        self::assertSame('pointer', $this->script('return getComputedStyle(document.querySelector("tr.import")).cursor'), 'Le pointeur indique un lien.');

        $this->script('document.querySelector("tr.import[data-id=\"'.$ids['operations'].'\"] td.fichier a").focus()');
        $atteints = [];
        for ($i = 0; $i < 2; ++$i) {
            $this->navigateur->getKeyboard()->pressKey(WebDriverKeys::TAB);
            $atteints[] = $this->script('return document.activeElement.tagName + ":" + document.activeElement.className');
        }
        self::assertSame(['BUTTON:supprimer', 'A:'], $atteints, 'Tab : « Supprimer » de la ligne, puis le nom de la ligne suivante.');

        $nom = 'tr.import[data-id="'.$ids['operations'].'"] td.fichier a';
        $this->script('document.querySelector('.json_encode($nom, \JSON_THROW_ON_ERROR).').focus()');
        $this->pilote()->findElement(WebDriverBy::cssSelector($nom))->sendKeys(WebDriverKeys::ENTER);
        $this->attendrePanneauOuvert('operations.xlsx');

        self::assertSame('fermer-panneau', $this->elementActif());
        for ($i = 0; $i < 8; ++$i) {
            $this->navigateur->getKeyboard()->pressKey(WebDriverKeys::TAB);
            self::assertTrue((bool) $this->script('return document.activeElement.closest(".page-sous-panneau, #menu-lateral") === null'), 'Tab ne rejoint pas la page ni le menu (appui '.($i + 1).').');
        }
        $focus = $this->script('const b = document.querySelector("#imports button.supprimer"); b.focus(); return document.activeElement === b');
        self::assertFalse($focus, '« Supprimer » de la page derrière ne peut pas recevoir la sélection.');
        self::assertSame('panneau-titre', $this->script('return document.querySelector("dialog.panneau").getAttribute("aria-labelledby")'));
        self::assertSame('operations.xlsx', $this->script('return document.getElementById("panneau-titre").textContent.trim()'));
    }

    // RG-137 — Fermeture

    /**
     * @return iterable<string, array{string}>
     */
    public static function fermetures(): iterable
    {
        yield 'RG-137 — bouton « Fermer »' => ['fermer'];
        yield 'RG-137 — touche Échap' => ['echap'];
        yield 'RG-137 — clic sur la page estompée' => ['exterieur'];
        yield 'RG-137 — page précédente du navigateur' => ['precedent'];
    }

    #[DataProvider('fermetures')]
    #[TestDox('RG-137 — Fermeture : même résultat par les quatre moyens (page « Imports » à la même position, sélection sur le nom du fichier), et « Précédent » ensuite va à la page qui précédait « Imports » (scénario)')]
    public function testRG137Fermeture(string $moyen): void
    {
        $ids = $this->imports();
        $this->navigateur->manage()->window()->setSize(new \Facebook\WebDriver\WebDriverDimension(1200, 300));
        $this->navigateur->request('GET', '/');
        $this->attendreBoitePrete();
        $this->cliquer('#menu-imports');
        $this->attendre(fn (): bool => '/imports' === $this->adresse(), 'Page « Imports ».');
        $this->attendrePanneauPret();
        $this->script('document.querySelector("tr.import[data-id=\\"'.$ids['titres'].'\\"]").scrollIntoView({block: "center"})');
        $position = $this->script('return window.scrollY');
        self::assertGreaterThan(0, $position, 'La page défile : la position est vérifiable.');

        $this->clic('tr.import[data-id="'.$ids['titres'].'"] td.export');
        $this->attendrePanneauOuvert('titres.xlsx');
        self::assertSame($position, $this->script('return window.scrollY'), 'La page ne bouge pas à l\'ouverture.');

        $this->fermer($moyen);

        $this->attendrePanneauFerme();
        $this->attendre(fn (): bool => '/imports' === $this->adresse(), 'Retour à l\'adresse de la page « Imports ».');
        self::assertSame($position, $this->script('return window.scrollY'), 'Même position de la page.');
        self::assertSame([(string) $ids['titres'], 'A'], $this->script('return [document.activeElement.closest("tr.import")?.dataset.id, document.activeElement.tagName]'), 'La sélection clavier est sur le nom du fichier.');
        $this->pilote()->navigate()->back();
        $this->attendre(fn (): bool => '/' === $this->adresse(), '« Précédent » ramène à la page avant « Imports », pas au panneau rouvert.');
    }

    #[TestDox('RG-137 — Import supprimé dans un autre onglet pendant que le panneau est ouvert, puis fermeture : la page « Imports » telle qu\'elle était, à jour au rechargement')]
    public function testRG137ImportSupprimePendantLOuverture(): void
    {
        $ids = $this->imports();
        $this->ouvrirLaPage('/imports');
        $this->clic('tr.import[data-id="'.$ids['titres'].'"] td.export');
        $this->attendrePanneauOuvert('titres.xlsx');
        $this->supprimerEnBase($ids['titres']);

        $this->cliquer('#fermer-panneau');

        $this->attendrePanneauFerme();
        self::assertSame('/imports', $this->adresse());
        self::assertSame(3, $this->script('return document.querySelectorAll("#imports tr.import").length'), 'La page est telle qu\'elle était.');
        $this->pilote()->navigate()->refresh();
        $this->attendre(fn (): bool => true === $this->script('return document.querySelectorAll("#imports tr.import").length === 2'), 'À jour au rechargement.');
    }

    // RG-138 et RG-140 — Adresse et import inexistant

    #[TestDox('RG-138 — Rechargement avec le panneau ouvert : page « Imports » à jour avec le panneau du même import par-dessus (scénario) ; « Fermer » remplace l\'adresse sans ajouter d\'entrée')]
    public function testRG138Rechargement(): void
    {
        $ids = $this->imports();
        $this->ouvrirLaPage('/imports');
        $this->clic('tr.import[data-id="'.$ids['operations'].'"] td.export');
        $this->attendrePanneauOuvert('operations.xlsx');
        $this->script('window.__avantRechargement = true');

        $this->pilote()->navigate()->refresh();
        $this->attendre(fn (): bool => null === $this->script('return window.__avantRechargement ?? null'), 'Rechargement.');
        $this->attendrePanneauOuvert('operations.xlsx');

        self::assertSame('/imports/'.$ids['operations'], $this->adresse());
        self::assertSame(3, $this->script('return document.querySelectorAll("#imports tr.import").length'));
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();
        self::assertSame('/imports', $this->adresse());
        self::assertSame([(string) $ids['operations'], 'A'], $this->script('return [document.activeElement.closest("tr.import")?.dataset.id, document.activeElement.tagName]'));
    }

    #[TestDox('RG-138 — Adresse ouverte depuis un favori ou un autre onglet : page « Imports » avec le panneau ouvert')]
    public function testRG138AdresseDirecte(): void
    {
        $ids = $this->imports();

        $this->navigateur->request('GET', '/imports/'.$ids['titres']);
        $this->attendrePanneauOuvert('titres.xlsx');

        self::assertSame(3, $this->script('return document.querySelectorAll("#imports tr.import").length'));
        self::assertSame('Aucune opération ignorée.', $this->texteDuPanneau('#operations-ignorees .vide-section'));
    }

    #[TestDox('RG-140 — Adresse d\'un import supprimé : page « Imports » sans panneau, avec le message')]
    public function testRG140AdresseDUnImportSupprime(): void
    {
        $ids = $this->imports();
        $this->supprimerEnBase($ids['titres']);

        $this->navigateur->request('GET', '/imports/'.$ids['titres']);

        $this->attendreMessageDeLaPage(self::INEXISTANT);
        $this->attendrePanneauPret();
        self::assertFalse($this->panneauOuvert());
        self::assertSame('/imports', $this->adresse());
    }

    #[TestDox('RG-140 — Clic sur un import supprimé dans un autre onglet, depuis une page « Imports » restée affichée : la page « Imports » à jour avec le message, sans panneau')]
    public function testRG140ClicSurUnImportSupprime(): void
    {
        $ids = $this->imports();
        $this->ouvrirLaPage('/imports');
        $this->supprimerEnBase($ids['titres']);

        $this->clic('tr.import[data-id="'.$ids['titres'].'"] td.export');

        $this->attendreMessageDeLaPage(self::INEXISTANT);
        self::assertFalse($this->panneauOuvert());
        self::assertSame(2, $this->script('return document.querySelectorAll("#imports tr.import").length'));
    }

    // RG-139 — Page de secours

    #[TestDox('RG-139 — Panneau impossible à afficher : le nom ouvre une page de même contenu, la page « Imports » est masquée, « Imports » signalé, « Fermer » ramène à la page « Imports » (scénario)')]
    public function testRG139PageDeSecours(): void
    {
        $ids = $this->imports();
        $this->injecterAvantChargement('HTMLDialogElement.prototype.showModal = undefined;');
        $this->navigateur->request('GET', '/imports');
        $this->attendre(fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined"'), 'Turbo prêt.');

        $this->cliquer('tr.import[data-id="'.$ids['operations'].'"] td.fichier a');

        $this->attendre(fn (): bool => str_contains($this->adresse(), '/imports/'.$ids['operations']), 'Page de secours.');
        self::assertFalse($this->panneauOuvert());
        $mesures = $this->script(<<<'JS'
            const d = document.querySelector('dialog.panneau');
            return {
                affiche: getComputedStyle(d).display === 'block' && d.getBoundingClientRect().height > 0,
                pageMasquee: [...document.querySelectorAll('.page-sous-panneau')].length > 0 && [...document.querySelectorAll('.page-sous-panneau')].every((e) => getComputedStyle(e).display === 'none'),
                titre: document.getElementById('panneau-titre').textContent.trim(),
                sections: ['operations-importees', 'operations-ignorees'].every((id) => d.querySelector('#' + id) !== null),
                menu: document.getElementById('menu-imports').getAttribute('aria-current'),
            };
            JS);
        self::assertIsArray($mesures);
        self::assertTrue($mesures['affiche']);
        self::assertTrue($mesures['pageMasquee']);
        self::assertSame('operations.xlsx', $mesures['titre']);
        self::assertTrue($mesures['sections']);
        self::assertSame('page', $mesures['menu']);

        $this->cliquer('#fermer-panneau');
        $this->attendre(fn (): bool => '/imports' === $this->adresse(), 'Retour à la page « Imports ».');
        self::assertNotNull($this->script('return document.getElementById("imports")'));
    }

    // RG-130 — Pannes à l'ouverture

    #[TestDox('RG-130 — Application injoignable à l\'ouverture : le panneau affiche « L\'application ne répond pas. Rechargez la page. », « Fermer » reste utilisable')]
    public function testRG130ApplicationInjoignable(): void
    {
        $ids = $this->imports();
        $this->ouvrirLaPage('/imports');
        $this->rediriger(ServeurPannes::adresseInjoignable());

        $this->clic('tr.import[data-id="'.$ids['operations'].'"] td.export');

        $this->attendre(fn (): bool => self::MESSAGE_ABSENCE === $this->texteDuPanneau('.panneau-message'), 'Message d\'absence de réponse absent.');
        self::assertTrue($this->panneauOuvert());
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();
        self::assertSame('/imports', $this->adresse());
    }

    #[TestDox('RG-130 — Erreur interne à l\'ouverture : le panneau affiche « L\'application a rencontré une erreur. Rechargez la page. », « Fermer » reste utilisable')]
    public function testRG130ErreurInterne(): void
    {
        $ids = $this->imports();
        $this->ouvrirLaPage('/imports');
        $this->pannes->demarrer();
        $this->rediriger(ServeurPannes::adresse('/erreur-500'));

        $this->clic('tr.import[data-id="'.$ids['operations'].'"] td.export');

        $this->attendre(fn (): bool => self::MESSAGE_ERREUR === $this->texteDuPanneau('.panneau-message'), 'Message d\'erreur interne absent.');
        self::assertTrue($this->panneauOuvert());
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();
    }

    // RG-130 et RG-67 — Écran de 360 pixels, contenu plus haut que l'écran

    #[TestDox('RG-130 / RG-67 — Écran de 360 pixels : le panneau occupe toute la largeur, sans défilement horizontal, même avec un nom de fichier de 255 caractères ; les tableaux défilent dans leur cadre')]
    public function testRG130Ecran360(): void
    {
        $ids = $this->imports();
        $this->cdp('Emulation.setDeviceMetricsOverride', ['width' => 360, 'height' => 700, 'deviceScaleFactor' => 1, 'mobile' => false]);
        $this->ouvrirLaPage('/imports');
        $this->clic('tr.import[data-id="'.$ids['long'].'"] td.export');
        $this->attendrePanneauOuvert(str_repeat('n', 250).'.xlsx');

        $mesures = $this->script(<<<'JS'
            const d = document.querySelector('dialog.panneau');
            return {
                largeur: d.getBoundingClientRect().width,
                pageDefile: document.documentElement.scrollWidth > document.documentElement.clientWidth,
                panneauDefile: d.scrollWidth > d.clientWidth,
                cadres: [...d.querySelectorAll('.tableau-defilant')].every((c) => c.getBoundingClientRect().right <= d.getBoundingClientRect().right + 1),
                titre: d.querySelector('#panneau-titre').getBoundingClientRect().right <= d.getBoundingClientRect().right + 1,
            };
            JS);

        self::assertIsArray($mesures);
        self::assertEqualsWithDelta(360, $mesures['largeur'], 1);
        self::assertFalse($mesures['pageDefile']);
        self::assertFalse($mesures['panneauDefile']);
        self::assertTrue($mesures['cadres']);
        self::assertTrue($mesures['titre'], 'Le nom du fichier est renvoyé à la ligne.');
    }

    #[TestDox('RG-130 — Contenu plus haut que l\'écran : il défile dans le panneau, l\'en-tête et « Fermer » restent visibles, la page derrière ne défile pas')]
    public function testRG130ContenuPlusHautQueLEcran(): void
    {
        $ids = $this->imports();
        $this->navigateur->manage()->window()->setSize(new \Facebook\WebDriver\WebDriverDimension(1200, 320));
        $this->ouvrirLaPage('/imports');
        $this->clic('tr.import[data-id="'.$ids['operations'].'"] td.export');
        $this->attendrePanneauOuvert('operations.xlsx');
        $page = $this->script('return window.scrollY');
        self::assertTrue((bool) $this->script('const d = document.querySelector("dialog.panneau"); return d.scrollHeight > d.clientHeight'), 'Le contenu dépasse la hauteur du panneau.');

        self::assertTrue((bool) $this->script('return document.documentElement.scrollHeight > window.innerHeight'), 'Sans le blocage, la page derrière pourrait défiler.');
        $this->cdp('Input.dispatchMouseEvent', ['type' => 'mouseWheel', 'x' => 20, 'y' => 150, 'deltaX' => 0, 'deltaY' => 600]);
        usleep(400_000);
        $this->script('const d = document.querySelector("dialog.panneau"); d.scrollTop = d.scrollHeight');
        $positions = $this->script(<<<'JS'
            const haut = (s) => document.querySelector(s).getBoundingClientRect().top;
            return {titre: haut('#panneau-titre'), fermer: haut('#fermer-panneau'), page: window.scrollY, panneau: document.querySelector('dialog.panneau').scrollTop};
            JS);

        self::assertIsArray($positions);
        self::assertGreaterThan(0, $positions['panneau'], 'Le panneau a défilé.');
        self::assertGreaterThanOrEqual(0, $positions['titre'], 'Le nom du fichier reste visible.');
        self::assertGreaterThanOrEqual(0, $positions['fermer'], '« Fermer » reste visible.');
        self::assertSame($page, $positions['page'], 'La page derrière ne défile pas.');
    }

    #[TestDox('RG-130 / RG-79 — C8 : la page « Imports » derrière le panneau ne se décale pas à l\'ouverture ni à la fermeture (barre de défilement conservée)')]
    public function testRG130PageSansDecalage(): void
    {
        $ids = $this->imports();
        $this->navigateur->manage()->window()->setSize(new \Facebook\WebDriver\WebDriverDimension(1200, 300));
        $this->ouvrirLaPage('/imports');
        $avant = $this->largeurDeLEntete();

        $this->clic('tr.import[data-id="'.$ids['operations'].'"] td.export');
        $this->attendrePanneauOuvert('operations.xlsx');
        self::assertSame($avant, $this->largeurDeLEntete(), 'La page ne se décale pas à l\'ouverture.');
        $this->assertPanneauJusquAuBord();

        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();
        self::assertSame($avant, $this->largeurDeLEntete(), 'La page ne se décale pas à la fermeture.');
    }

    #[TestDox('RG-41 / RG-130 — C10 : le voile de la boîte « Supprimer un import » couvre toute la largeur de la fenêtre, place de la barre de défilement comprise')]
    public function testRG41VoileDeLaBoiteJusquAuBord(): void
    {
        $ids = $this->imports();
        $this->navigateur->manage()->window()->setSize(new \Facebook\WebDriver\WebDriverDimension(1200, 300));
        $this->ouvrirLaPage('/imports');

        $this->cliquerOuvreur('tr.import[data-id="'.$ids['operations'].'"] button.supprimer');
        $this->attendreBoiteOuverte();

        $this->assertVoileJusquAuBord();
    }

    // RG-68 — Contrastes

    /**
     * @return iterable<string, array{string}>
     */
    public static function themes(): iterable
    {
        yield 'RG-68 — thème clair' => ['light'];
        yield 'RG-68 — thème sombre' => ['dark'];
    }

    #[DataProvider('themes')]
    #[TestDox('RG-130 / RG-68 — Panneau d\'un import : contraste d\'au moins 4,5 pour 1 pour tout texte, vert, rouge et mention « Exclue du calcul » compris, dans les deux thèmes')]
    public function testRG68ContrastesDuPanneau(string $theme): void
    {
        $ids = $this->imports();
        $this->theme($theme);
        $this->ouvrirLaPage('/imports');
        $this->clic('tr.import[data-id="'.$ids['operations'].'"] td.export');
        $this->attendrePanneauOuvert('operations.xlsx');

        $insuffisants = $this->contrastesInsuffisants([
            'dialog.panneau', '#panneau-titre', '#export-import', '#resume', '#exclues', '#fermer-panneau', 'dialog.panneau h3', '.explication',
            '#importees th', '#importees td', '#importees td.montant.positif', '#importees td.montant.negatif', '#importees .mention-exclue', '#importees .isin',
            '#ignorees th', '#ignorees td', '#ignorees .isin',
        ]);

        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();
        $this->clic('tr.import[data-id="'.$ids['titres'].'"] td.export');
        $this->attendrePanneauOuvert('titres.xlsx');
        $insuffisants = [...$insuffisants, ...$this->contrastesInsuffisants(['.vide-section'])];

        self::assertSame([], $insuffisants, 'Contrastes inférieurs à 4,5 pour 1 (thème '.$theme.').');
    }

    // Aides

    /**
     * Trois imports (le plus récent en premier) : « operations.xlsx », « titres.xlsx » et un import au nom de 255 caractères.
     *
     * @return array{operations: int, titres: int, long: int}
     */
    private function imports(): array
    {
        $em = $this->entityManager();
        $operations = new Import(TypeImport::Operations, 'operations.xlsx', new \DateTimeImmutable('2026-12-02 13:05:00', new \DateTimeZone('UTC')));
        $titres = new Import(TypeImport::OperationsSurTitres, 'titres.xlsx', new \DateTimeImmutable('2026-12-01 09:00:00', new \DateTimeZone('UTC')));
        $long = new Import(TypeImport::Operations, str_repeat('n', 250).'.xlsx', new \DateTimeImmutable('2026-11-01 09:00:00', new \DateTimeZone('UTC')));
        $sanofi = F::ligne('Sanofi', self::SANOFI);
        $lvmh = F::ligne('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH);
        $entites = [
            $operations, $titres, $long, $sanofi, $lvmh,
            F::transfert($sanofi, '2021-01-05', '30', '-2400.00', $operations),
            F::vente($sanofi, '2024-03-01', '30', '2696.50', $operations),
            F::exclue(F::achat($lvmh, '2026-06-01', '2', '-300.00', $operations)),
            F::dividende($sanofi, '2022-05-10', '100.80', $titres),
            F::achat($lvmh, '2026-07-01', '1', '-150.00', $long),
            new OperationIgnoree($operations, 5, TypeOperation::Achat, new \DateTimeImmutable('2021-02-10'), self::LVMH, 'LVMH (nom du fichier)', F::nombre('5'), F::nombre('-702.50')),
        ];
        foreach ($entites as $entite) {
            $em->persist($entite);
        }
        $operations->consigner(3, 1);
        $titres->consigner(1, 0);
        $long->consigner(1, 0);
        $em->flush();

        return ['operations' => (int) $operations->getId(), 'titres' => (int) $titres->getId(), 'long' => (int) $long->getId()];
    }

    /**
     * Import supprimé « dans un autre onglet » : ses opérations, puis lui (les lignes restent, sans effet sur ces tests).
     */
    private function supprimerEnBase(int $idImport): void
    {
        $connexion = $this->connexion();
        $connexion->executeStatement('DELETE FROM operation WHERE import_id = :id', ['id' => $idImport]);
        $connexion->executeStatement('DELETE FROM import WHERE id = :id', ['id' => $idImport]);
    }

    /**
     * Charge la page « Imports » et attend que le contrôleur du panneau soit connecté (il retire « data-secours »).
     */
    private function ouvrirLaPage(string $adresse): void
    {
        $this->navigateur->request('GET', $adresse);
        $this->attendrePanneauPret();
    }

    private function attendrePanneauPret(): void
    {
        $this->attendre(
            fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined" && document.querySelector("dialog.panneau[data-controller=panneau]:not([data-secours])") !== null && document.querySelector("#imports tbody.cliquable") !== null || document.querySelector("#aucun-import") !== null'),
            'Le panneau n\'est pas prêt : Turbo ou ses contrôleurs ne sont pas connectés.',
        );
    }

    private function panneauOuvert(): bool
    {
        return true === $this->script('return document.querySelector("dialog.panneau")?.open === true');
    }

    private function attendrePanneauOuvert(string $nom): void
    {
        $this->attendre(fn (): bool => $this->panneauOuvert() && $nom === $this->texteDuPanneau('#panneau-titre'), \sprintf('Le panneau « %s » ne s\'est pas ouvert.', substr($nom, 0, 40)));
    }

    private function attendrePanneauFerme(): void
    {
        $this->attendre(fn (): bool => !$this->panneauOuvert(), 'Le panneau ne s\'est pas fermé.');
    }

    private function texteDuPanneau(string $selecteur): string
    {
        $texte = $this->script(\sprintf('return document.querySelector("dialog.panneau %s")?.textContent ?? ""', $selecteur));

        return \is_string($texte) ? trim((string) preg_replace('/\s+/u', ' ', $texte)) : '';
    }

    private function adresse(): string
    {
        $adresse = $this->script('return location.pathname + location.search');

        return \is_string($adresse) ? $adresse : '';
    }

    /**
     * @return array{float, float}
     */
    private function point(string $selecteur, string $point): array
    {
        $coordonnees = $this->script(\sprintf(<<<'JS'
            const e = document.querySelector(%s);
            e.scrollIntoView({block: 'center', inline: 'nearest'});
            const r = e.getBoundingClientRect();
            return {centre: [r.left + r.width / 2, r.top + r.height / 2], coin: [r.left + 2, r.top + 2], 'bord-droit': [r.right - 1, r.top + r.height / 2]}[%s];
            JS, json_encode($selecteur, \JSON_THROW_ON_ERROR), json_encode($point, \JSON_THROW_ON_ERROR)));
        self::assertIsArray($coordonnees);
        self::assertCount(2, $coordonnees);
        [$x, $y] = array_values($coordonnees);
        self::assertTrue(is_numeric($x) && is_numeric($y));

        return [(float) $x, (float) $y];
    }

    /**
     * Clic de souris au centre d'un élément (événements de la souris, pas de l'élément) ; « middle » : clic du milieu.
     */
    private function clic(string $selecteur, string $bouton = 'left'): void
    {
        [$x, $y] = $this->point($selecteur, 'centre');
        $this->cdp('Input.dispatchMouseEvent', ['type' => 'mouseMoved', 'x' => $x, 'y' => $y]);
        foreach (['mousePressed', 'mouseReleased'] as $type) {
            $enfonce = 'mousePressed' === $type ? ('middle' === $bouton ? 4 : 1) : 0;
            $this->cdp('Input.dispatchMouseEvent', ['type' => $type, 'x' => $x, 'y' => $y, 'button' => $bouton, 'buttons' => $enfonce, 'clickCount' => 1]);
        }
    }

    private function fermer(string $moyen): void
    {
        match ($moyen) {
            'fermer' => $this->cliquer('#fermer-panneau'),
            'echap' => $this->echap(),
            'exterieur' => $this->clicSurLaPage(),
            default => $this->pilote()->navigate()->back(),
        };
    }

    /**
     * Clic de souris sur la page estompée, à gauche du panneau.
     */
    private function clicSurLaPage(): void
    {
        foreach (['mousePressed', 'mouseReleased'] as $type) {
            $this->cdp('Input.dispatchMouseEvent', ['type' => $type, 'x' => 20, 'y' => 200, 'button' => 'left', 'clickCount' => 1]);
        }
    }
}
