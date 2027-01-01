<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\ActionsRecues;
use App\Entity\EffetTitres;
use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Tests\Support\Fabrique as F;
use App\Tests\Support\ServeurPannes;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverDimension;
use Facebook\WebDriver\WebDriverElement;
use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Panneau d'une ligne dans un vrai Chrome (RG-79 à RG-82) : ouverture par-dessus la liste, fermeture, adresse, historique,
 * page de secours, écran de 360 pixels et contrastes (RG-67, RG-68).
 *
 * Portefeuille : Sanofi soldée, LVMH détenue (moins d'un an, en gain), Perte SA détenue (en perte), et « Action à diviser » (division, ratio 10).
 */
final class PanneauLigneTest extends NavigateurTestCase
{
    private const string LVMH = 'FR0000121014';
    private const string SANOFI = 'FR0000120578';
    private const string PERTE = 'FR0000000003';
    private const string DIVISEE = 'FR0000000002';
    private const string MESSAGE_ABSENCE = 'L\'application ne répond pas. Rechargez la page.';
    private const string MESSAGE_ERREUR = 'L\'application a rencontré une erreur. Rechargez la page.';

    protected function tearDown(): void
    {
        $this->cdp('Emulation.clearDeviceMetricsOverride', []);
        $this->cdp('Emulation.setEmulatedMedia', ['features' => []]);
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => false]);
        parent::tearDown();
    }

    // RG-79 — Ouverture

    #[TestDox('RG-79 — Ouverture pendant un tri et une recherche : la liste derrière garde son tri, sa recherche et sa position ; le menu « Lignes » est signalé (RG-65, scénario)')]
    public function testRG79OuvertureAvecTriRechercheEtPosition(): void
    {
        $lvmh = $this->portefeuille();
        $this->navigateur->manage()->window()->setSize(new WebDriverDimension(1200, 400));
        $this->ouvrirLaListe('/?tri=gain.desc&q=fr00');
        $avant = $this->lignesVisibles();
        $this->script('document.querySelector("tr.ligne[data-isin=\\"'.self::LVMH.'\\"]").scrollIntoView({block: "center"})');
        $position = $this->script('return window.scrollY');
        self::assertGreaterThan(0, $position, 'La page défile : la position est vérifiable.');

        $this->cliquerNom(self::LVMH);
        $this->attendrePanneauOuvert('LVMH Moët Hennessy Louis Vuitton SE');

        self::assertSame('/ligne/'.$lvmh.'?tri=gain.desc&q=fr00', $this->adresse());
        self::assertSame($avant, $this->lignesVisibles());
        self::assertSame('fr00', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertSame('descending', $this->script('return document.querySelector("th[aria-sort]").getAttribute("aria-sort")'));
        self::assertSame($position, $this->script('return window.scrollY'));
        self::assertSame('page', $this->script('return document.getElementById("menu-lignes").getAttribute("aria-current")'));
        self::assertTrue((bool) $this->script('return document.querySelector("dialog.panneau").matches(":modal")'));
    }

    #[TestDox('RG-79 — Liste derrière le panneau : ni clic, ni sélection clavier possibles tant qu\'il est ouvert')]
    public function testRG79ListeInerte(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe('/');
        $this->cliquerNom(self::LVMH);
        $this->attendrePanneauOuvert('LVMH Moët Hennessy Louis Vuitton SE');

        $focus = $this->script('const c = document.getElementById("recherche-texte"); c.focus(); return document.activeElement === c');

        self::assertFalse($focus, 'Le champ de recherche de la liste ne peut pas recevoir la sélection.');
        self::assertSame('fermer-panneau', $this->elementActif());
    }

    #[TestDox('RG-79 — Message d\'action affiché sur la liste (RG-78) : il reste derrière le panneau et y est toujours à la fermeture')]
    public function testRG79MessageDerriere(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/ligne/999999');
        $this->attendreMessageDeLaPage('Cette ligne n\'existe plus. Consultez la liste des lignes.');
        $this->attendrePanneauPret();

        $this->cliquerNom(self::SANOFI);
        $this->attendrePanneauOuvert('Sanofi');
        self::assertSame(1, $this->script('return document.querySelectorAll("#messages .message").length'), 'Le message reste derrière le panneau.');

        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();

        self::assertSame(1, $this->script('return document.querySelectorAll("#messages .message").length'), 'Le message est toujours sur la liste à la fermeture.');
    }

    #[TestDox('RG-80 — Navigateur qui refuse sessionStorage : le panneau s\'ouvre et « × » le ferme, la liste retrouve son adresse')]
    public function testRG80FermetureSansStockage(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe('/?tri=gain.desc');
        $this->script('Object.defineProperty(window, "sessionStorage", {configurable: true, get() { throw new DOMException("refusé", "SecurityError"); }})');

        $this->cliquerNom(self::SANOFI);
        $this->attendrePanneauOuvert('Sanofi');
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();

        self::assertSame('/?tri=gain.desc', $this->adresse());
    }

    #[TestDox('RG-79 — Ouverture au clavier : touche Entrée sur le nom, la sélection passe sur « Fermer » et la touche Tab ne quitte pas le panneau ; le titre annoncé est le nom de l\'instrument')]
    public function testRG79Clavier(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe('/');
        $lien = $this->pilote()->findElement(WebDriverBy::cssSelector('tr.ligne[data-isin="'.self::SANOFI.'"] td.instrument a'));
        $this->script('document.querySelector("tr.ligne[data-isin=\"'.self::SANOFI.'\"] td.instrument a").focus()');
        $lien->sendKeys(WebDriverKeys::ENTER);
        $this->attendrePanneauOuvert('Sanofi');

        self::assertSame('fermer-panneau', $this->elementActif());
        for ($i = 0; $i < 8; ++$i) {
            $this->navigateur->getKeyboard()->pressKey(WebDriverKeys::TAB);
            self::assertTrue((bool) $this->script('return document.activeElement.closest("#page-liste, #menu-lateral") === null'), 'Tab ne rejoint pas la liste ni le menu (appui '.($i + 1).').');
        }
        self::assertSame('panneau-titre', $this->script('return document.querySelector("dialog.panneau").getAttribute("aria-labelledby")'));
        self::assertSame('Sanofi', $this->script('return document.getElementById("panneau-titre").textContent.trim()'));
    }

    #[TestDox('RG-79 — C8 : la liste derrière le panneau ne se décale pas à l\'ouverture ni à la fermeture (barre de défilement conservée)')]
    public function testRG79PageSansDecalage(): void
    {
        $this->portefeuille();
        $this->navigateur->manage()->window()->setSize(new WebDriverDimension(1200, 300));
        $this->ouvrirLaListe('/');
        $avant = $this->largeurDeLEntete();

        $this->cliquerNom(self::LVMH);
        $this->attendrePanneauOuvert('LVMH Moët Hennessy Louis Vuitton SE');
        self::assertSame($avant, $this->largeurDeLEntete(), 'La page ne se décale pas à l\'ouverture.');
        $this->assertPanneauJusquAuBord();

        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();
        self::assertSame($avant, $this->largeurDeLEntete(), 'La page ne se décale pas à la fermeture.');
    }

    #[TestDox('RG-79 — Contenu plus haut que l\'écran : il défile dans le panneau, l\'en-tête et « Fermer » restent visibles, la liste derrière ne défile pas')]
    public function testRG79ContenuPlusHautQueLEcran(): void
    {
        $this->portefeuille();
        $this->navigateur->manage()->window()->setSize(new WebDriverDimension(1200, 320));
        $this->ouvrirLaListe('/');
        $this->script('document.querySelector("tr.ligne[data-isin=\\"'.self::LVMH.'\\"]").scrollIntoView({block: "center"})');
        $page = $this->script('return window.scrollY');
        $this->cliquerNom(self::LVMH);
        $this->attendrePanneauOuvert('LVMH Moët Hennessy Louis Vuitton SE');
        self::assertTrue((bool) $this->script('const d = document.querySelector("dialog.panneau"); return d.scrollHeight > d.clientHeight'), 'Le contenu dépasse la hauteur du panneau.');

        self::assertTrue((bool) $this->script('return document.documentElement.scrollHeight > window.innerHeight'), 'Sans le blocage, la liste derrière pourrait défiler.');
        $this->cdp('Input.dispatchMouseEvent', ['type' => 'mouseWheel', 'x' => 20, 'y' => 150, 'deltaX' => 0, 'deltaY' => 600]);
        usleep(400_000);
        $this->script('const d = document.querySelector("dialog.panneau"); d.scrollTop = d.scrollHeight');
        $positions = $this->script(<<<'JS'
            const haut = (s) => document.querySelector(s).getBoundingClientRect().top;
            return {titre: haut('#panneau-titre'), fermer: haut('#fermer-panneau'), page: window.scrollY, panneau: document.querySelector('dialog.panneau').scrollTop};
            JS);

        self::assertIsArray($positions);
        self::assertGreaterThan(0, $positions['panneau'], 'Le panneau a défilé.');
        self::assertGreaterThanOrEqual(0, $positions['titre'], 'Le nom reste visible.');
        self::assertGreaterThanOrEqual(0, $positions['fermer'], '« Fermer » reste visible.');
        self::assertSame($page, $positions['page'], 'La liste derrière ne défile pas.');
    }

    #[TestDox('RG-79 / RG-67 — Écran de 360 pixels : le panneau occupe toute la largeur, sans défilement horizontal ; les tableaux défilent dans leur cadre')]
    public function testRG79Ecran360(): void
    {
        $this->portefeuille();
        $this->cdp('Emulation.setDeviceMetricsOverride', ['width' => 360, 'height' => 700, 'deviceScaleFactor' => 1, 'mobile' => false]);
        $this->ouvrirLaListe('/');
        $this->cliquerNom(self::LVMH);
        $this->attendrePanneauOuvert('LVMH Moët Hennessy Louis Vuitton SE');

        $mesures = $this->script(<<<'JS'
            const d = document.querySelector('dialog.panneau');
            return {
                largeur: d.getBoundingClientRect().width,
                pageDefile: document.documentElement.scrollWidth > document.documentElement.clientWidth,
                panneauDefile: d.scrollWidth > d.clientWidth,
                cadres: [...d.querySelectorAll('.tableau-defilant')].every((c) => c.getBoundingClientRect().right <= d.getBoundingClientRect().right + 1),
                colonnes: getComputedStyle(d.querySelector('#chiffres-ligne')).gridTemplateColumns.split(' ').length,
            };
            JS);

        self::assertIsArray($mesures);
        self::assertEqualsWithDelta(360, $mesures['largeur'], 1);
        self::assertFalse($mesures['pageDefile']);
        self::assertFalse($mesures['panneauDefile']);
        self::assertTrue($mesures['cadres']);
        self::assertSame(1, $mesures['colonnes'], 'Une colonne de chiffres clés sur téléphone.');
    }

    #[TestDox('RG-79 — Application injoignable à l\'ouverture : le panneau affiche « L\'application ne répond pas. Rechargez la page. », « Fermer » reste utilisable')]
    public function testRG79ApplicationInjoignable(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe('/');
        $this->rediriger(ServeurPannes::adresseInjoignable());

        $this->cliquerNom(self::LVMH);

        $this->attendre(fn (): bool => self::MESSAGE_ABSENCE === $this->messageDuPanneau(), 'Message d\'absence de réponse absent.');
        self::assertTrue($this->panneauOuvert());
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();
        self::assertSame('/', $this->adresse());
    }

    #[TestDox('RG-79 — Erreur interne à l\'ouverture : le panneau affiche « L\'application a rencontré une erreur. Rechargez la page. », « Fermer » reste utilisable')]
    public function testRG79ErreurInterne(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe('/');
        $this->pannes->demarrer();
        $this->rediriger(ServeurPannes::adresse('/erreur-500'));

        $this->cliquerNom(self::LVMH);

        $this->attendre(fn (): bool => self::MESSAGE_ERREUR === $this->messageDuPanneau(), 'Message d\'erreur interne absent.');
        self::assertTrue($this->panneauOuvert());
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();
    }

    #[TestDox('RG-79 / RG-37 — Clic sur une ligne supprimée depuis l\'affichage de la liste : la liste avec son message, sans panneau')]
    public function testRG79LigneSupprimee(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe('/');
        $em = $this->entityManager();
        $sanofi = $em->getRepository(Ligne::class)->findOneBy(['isin' => self::SANOFI]);
        self::assertNotNull($sanofi);
        foreach ($em->getRepository(Operation::class)->findBy(['ligne' => $sanofi]) as $operation) {
            $em->remove($operation);
        }
        $em->remove($sanofi);
        $em->flush();

        $this->cliquerNom(self::SANOFI);

        $this->attendreMessageDeLaPage('Cette ligne n\'existe plus. Consultez la liste des lignes.');
        self::assertFalse($this->panneauOuvert());
    }

    // RG-80 — Fermeture

    /**
     * @return iterable<string, array{string}>
     */
    public static function fermetures(): iterable
    {
        yield 'RG-80 — bouton « Fermer »' => ['fermer'];
        yield 'RG-80 — touche Échap' => ['echap'];
        yield 'RG-80 — clic sur la liste estompée' => ['exterieur'];
        yield 'RG-80 — page précédente du navigateur' => ['precedent'];
    }

    #[DataProvider('fermetures')]
    #[TestDox('RG-80 — Fermeture : même résultat par les quatre moyens (tri conservé, sélection sur le nom de l\'instrument), et « Précédent » ensuite va à la page qui précédait la liste (scénario)')]
    public function testRG80Fermeture(string $moyen): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/imports');
        $this->attendreBoitePrete();
        $this->cliquer('#menu-lignes');
        $this->attendrePanneauPret();
        $this->cliquer('th button[data-colonne=gain]');
        $this->attendre(fn (): bool => str_contains($this->adresse(), 'tri=gain'), 'Tri par gain.');
        $liste = $this->adresse();
        $this->cliquerNom(self::LVMH);
        $this->attendrePanneauOuvert('LVMH Moët Hennessy Louis Vuitton SE');

        $this->fermer($moyen);

        $this->attendrePanneauFerme();
        $this->attendre(fn (): bool => $this->adresse() === $liste, 'Retour à l\'adresse de la liste.');
        self::assertSame('descending', $this->script('return document.querySelector("th[aria-sort]").getAttribute("aria-sort")'));
        self::assertSame(self::LVMH, $this->script('return document.activeElement.closest("tr.ligne")?.dataset.isin'));
        $this->pilote()->navigate()->back();
        $this->attendre(fn (): bool => str_ends_with($this->adresse(), '/imports'), '« Précédent » ramène à la page avant la liste, pas au panneau.');
    }

    #[TestDox('RG-80 — Touche Échap avec la boîte du ratio ouverte : seule la boîte se ferme, le panneau reste ouvert ; un second Échap ferme le panneau')]
    public function testRG80EchapAvecLaBoiteDuRatio(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe('/');
        $this->cliquerNom(self::DIVISEE);
        $this->attendrePanneauOuvert('Action à diviser');
        $this->cliquerOuvreur('dialog.panneau button.ratio');
        $this->attendreBoiteOuverte();

        $this->echap();

        $this->attendreBoiteFermee();
        self::assertTrue($this->panneauOuvert());
        $this->echap();
        $this->attendrePanneauFerme();
    }

    #[TestDox('RG-80 / RG-47 — Ratio enregistré : le panneau à jour reste ouvert avec son message ; Échap et clic extérieur sont sans effet pendant le traitement (RG-49) ; à la fermeture la liste est à jour, sans le message')]
    public function testRG80RatioEnregistre(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/imports');
        $this->attendreBoitePrete();
        $this->cliquer('#menu-lignes');
        $this->attendrePanneauPret();
        $this->cliquerNom(self::DIVISEE);
        $this->attendrePanneauOuvert('Action à diviser');
        $this->cliquerOuvreur('dialog.panneau button.ratio');
        $this->attendreBoiteOuverte();
        $this->saisirLeRatio('20');
        $this->ralentirLeReseau(1500);

        $this->agir();
        $this->attendreMessageBoite('Traitement en cours.');
        $this->echap();
        $this->clicSurLaListe();
        self::assertTrue($this->boiteOuverte(), 'Échap et clic extérieur sont sans effet pendant le traitement.');
        self::assertTrue($this->panneauOuvert());

        $this->attendre(fn (): bool => str_contains($this->texteDuPanneau('#messages-panneau'), 'Ratio de division enregistré.'), 'Message du ratio dans le panneau.');
        $this->ralentirLeReseau(0);
        self::assertTrue($this->panneauOuvert(), 'Le panneau à jour reste ouvert.');
        self::assertFalse($this->boiteOuverte());
        self::assertStringContainsString('Division d\'actions (ratio 20)', $this->texteDuPanneau('#operations'));

        $this->cliquer('#fermer-panneau');

        $this->attendrePanneauFerme();
        self::assertSame(0, $this->script('return document.querySelectorAll("#messages .message").length'), 'Le message n\'est pas sur la liste.');
        self::assertSame('100 actions', $this->script('return document.querySelector("tr.ligne[data-isin=\"'.self::DIVISEE.'\"] td.statut").textContent.trim()'), 'La liste affiche la quantité à jour.');
        self::assertSame(self::DIVISEE, $this->script('return document.activeElement.closest("tr.ligne")?.dataset.isin'));
        $this->pilote()->navigate()->back();
        $this->attendre(fn (): bool => str_ends_with($this->adresse(), '/imports'), '« Précédent » ramène à la page avant la liste.');
    }

    #[TestDox('RG-80 — Page précédente après un ratio enregistré : le panneau se ferme sur la liste à jour, puis la page avant la liste')]
    public function testRG80PrecedentApresRatio(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/imports');
        $this->attendreBoitePrete();
        $this->cliquer('#menu-lignes');
        $this->attendrePanneauPret();
        $this->cliquerNom(self::DIVISEE);
        $this->attendrePanneauOuvert('Action à diviser');
        $this->cliquerOuvreur('dialog.panneau button.ratio');
        $this->attendreBoiteOuverte();
        $this->saisirLeRatio('20');
        $this->agir();
        $this->attendre(fn (): bool => str_contains($this->texteDuPanneau('#messages-panneau'), 'Ratio de division enregistré.'), 'Message du ratio dans le panneau.');

        $this->pilote()->navigate()->back();

        $this->attendrePanneauFerme();
        self::assertSame('100 actions', $this->script('return document.querySelector("tr.ligne[data-isin=\"'.self::DIVISEE.'\"] td.statut").textContent.trim()'));
        $this->pilote()->navigate()->back();
        $this->attendre(fn (): bool => str_ends_with($this->adresse(), '/imports'), 'Page avant la liste.');
    }

    #[TestDox('RG-80 / RG-81 — Panneau rechargé puis fermé par Échap : la sélection est sur le nom, et après « Imports », « Précédent » affiche la liste, pas un panneau de secours')]
    public function testRG80EchapApresRechargement(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/imports');
        $this->attendreBoitePrete();
        $this->cliquer('#menu-lignes');
        $this->attendrePanneauPret();
        $this->cliquerNom(self::LVMH);
        $this->attendrePanneauOuvert('LVMH Moët Hennessy Louis Vuitton SE');
        $this->script('window.__avantRechargement = true');
        $this->pilote()->navigate()->refresh();
        $this->attendre(fn (): bool => null === $this->script('return window.__avantRechargement ?? null'), 'Rechargement.');
        $this->attendrePanneauOuvert('LVMH Moët Hennessy Louis Vuitton SE');

        $this->echap();

        $this->attendrePanneauFerme();
        $this->attendre(fn (): bool => self::LVMH === $this->script('return document.activeElement.closest("tr.ligne")?.dataset.isin'), 'Sélection sur le nom de l\'instrument.');
        $this->cliquer('#menu-imports');
        $this->attendre(fn (): bool => str_ends_with($this->adresse(), '/imports'), 'Page « Imports ».');
        $this->attendreBoitePrete();
        $this->pilote()->navigate()->back();

        $this->attendrePanneauPret();
        $this->attendre(fn (): bool => !str_contains($this->adresse(), '/ligne/'), 'Adresse de la liste.');
        self::assertFalse($this->panneauOuvert());
        self::assertCount(4, $this->lignesVisibles());
    }

    #[TestDox('RG-80 / RG-37 — Ratio enregistré sur une ligne supprimée entre-temps : la liste avec son message remplace le panneau, et « Précédent » affiche la page avant la liste')]
    public function testRG80RatioSurLigneSupprimee(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/imports');
        $this->attendreBoitePrete();
        $this->cliquer('#menu-lignes');
        $this->attendrePanneauPret();
        $this->cliquerNom(self::DIVISEE);
        $this->attendrePanneauOuvert('Action à diviser');
        $this->cliquerOuvreur('dialog.panneau button.ratio');
        $this->attendreBoiteOuverte();
        $this->saisirLeRatio('20');
        $em = $this->entityManager();
        $ligne = $em->getRepository(Ligne::class)->findOneBy(['isin' => self::DIVISEE]);
        self::assertNotNull($ligne);
        foreach ($em->getRepository(Operation::class)->findBy(['ligne' => $ligne]) as $operation) {
            $em->remove($operation);
        }
        $em->remove($ligne);
        $em->flush();

        $this->agir();

        $this->attendreMessageDeLaPage('Cette ligne n\'existe plus');
        $this->attendrePanneauPret();
        self::assertFalse($this->panneauOuvert());
        // L'entrée du panneau est remplacée par la liste à jour : « Précédent » revient à la liste d'origine, puis à la page qui la précédait.
        $this->precedent();
        $this->attendrePanneauPret();
        self::assertFalse($this->panneauOuvert());
        self::assertCount(3, $this->lignesVisibles());
        $this->precedent();
        $this->attendre(fn (): bool => str_ends_with($this->adresse(), '/imports'), '« Précédent » ramène à la page avant la liste.');
        // Turbo écoute de nouveau « popstate » : le contenu affiché est celui de l'adresse, pas encore la liste.
        $this->attendre(fn (): bool => 'Imports' === $this->script('return document.querySelector("h1")?.textContent.trim()'), 'Le titre de la page « Imports » est affiché.');
        self::assertNull($this->script('return document.getElementById("liste-lignes")'), 'La liste n\'est plus affichée.');
        self::assertTrue($this->script('return document.querySelector("#menu-imports[aria-current=page]") !== null'));
    }

    // RG-81 — Adresse
    #[TestDox('RG-81 — Rechargement avec le panneau ouvert : tri et recherche conservés, panneau rouvert sur la même ligne, message d\'une action précédente absent (scénario)')]
    public function testRG81Rechargement(): void
    {
        $lvmh = $this->portefeuille();
        $this->navigateur->request('GET', '/ligne/999999');
        $this->attendreMessageDeLaPage('Cette ligne n\'existe plus');
        $this->attendrePanneauPret();
        $this->champ()->click();
        $this->champ()->sendKeys('fr00');
        $this->cliquer('th button[data-colonne=gain]');
        $this->attendre(fn (): bool => str_contains($this->adresse(), 'tri=gain'), 'Tri par gain.');
        $this->cliquerNom(self::LVMH);
        $this->attendrePanneauOuvert('LVMH Moët Hennessy Louis Vuitton SE');

        $this->script('window.__avantRechargement = true');
        $this->pilote()->navigate()->refresh();
        $this->attendre(fn (): bool => null === $this->script('return window.__avantRechargement ?? null'), 'Rechargement.');
        $this->attendrePanneauOuvert('LVMH Moët Hennessy Louis Vuitton SE');

        self::assertSame('/ligne/'.$lvmh.'?tri=gain.desc&q=fr00', $this->adresse());
        self::assertSame('fr00', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertSame('descending', $this->script('return document.querySelector("th[aria-sort]").getAttribute("aria-sort")'));
        self::assertSame(0, $this->script('return document.querySelectorAll(".message").length'), 'Aucun message de l\'action précédente.');
    }

    #[TestDox('RG-81 — Adresse du panneau ouverte depuis un favori : liste dans l\'ordre par défaut, sans recherche, panneau ouvert ; « Fermer » remplace l\'adresse par la liste sans ajouter d\'entrée')]
    public function testRG81AdresseDirecte(): void
    {
        $lvmh = $this->portefeuille();

        $this->navigateur->request('GET', '/ligne/'.$lvmh);
        $this->attendrePanneauOuvert('LVMH Moët Hennessy Louis Vuitton SE');

        self::assertSame('', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertSame(0, $this->script('return document.querySelectorAll("th[aria-sort]").length'));
        $entrees = $this->script('return history.length');
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();
        self::assertSame('/', $this->adresse());
        self::assertSame($entrees, $this->script('return history.length'), 'Aucune entrée d\'historique ajoutée.');
        self::assertSame(self::LVMH, $this->script('return document.activeElement.closest("tr.ligne")?.dataset.isin'));
    }

    #[TestDox('RG-81 — Adresse d\'une ligne inexistante : RG-37, la liste avec son message, sans panneau')]
    public function testRG81LigneInexistante(): void
    {
        $this->portefeuille();

        $this->navigateur->request('GET', '/ligne/999999');

        $this->attendreMessageDeLaPage('Cette ligne n\'existe plus. Consultez la liste des lignes.');
        self::assertFalse($this->panneauOuvert());
    }

    // RG-82 — Page de secours

    #[TestDox('RG-82 — Panneau impossible à afficher : le nom ouvre une page de même contenu, « Fermer » ramène à la liste avec son tri et sa recherche ; « Lignes » repart de l\'ordre par défaut (RG-81)')]
    public function testRG82PageDeSecours(): void
    {
        $lvmh = $this->portefeuille();
        $this->injecterAvantChargement('HTMLDialogElement.prototype.showModal = undefined;');
        $this->navigateur->request('GET', '/?tri=gain.desc&q=fr00');
        $this->attendre(fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined"'), 'Turbo prêt.');

        $this->cliquerNom(self::LVMH);

        $this->attendre(fn (): bool => str_contains($this->adresse(), '/ligne/'.$lvmh), 'Page de secours.');
        self::assertSame('/ligne/'.$lvmh.'?tri=gain.desc&q=fr00', $this->adresse());
        self::assertFalse($this->panneauOuvert());
        $mesures = $this->script(<<<'JS'
            const d = document.querySelector('dialog.panneau');
            return {
                affiche: getComputedStyle(d).display === 'block' && d.getBoundingClientRect().height > 0,
                listeMasquee: getComputedStyle(document.getElementById('page-liste')).display === 'none',
                titre: document.getElementById('panneau-titre').textContent.trim(),
                tuiles: d.querySelectorAll('#chiffres-ligne .chiffre').length,
                sections: ['periodes', 'flux-retenus', 'operations'].every((id) => d.querySelector('#' + id) !== null),
                menu: document.getElementById('menu-lignes').getAttribute('aria-current'),
            };
            JS);
        self::assertIsArray($mesures);
        self::assertTrue($mesures['affiche']);
        self::assertTrue($mesures['listeMasquee']);
        self::assertSame('LVMH Moët Hennessy Louis Vuitton SE', $mesures['titre']);
        self::assertSame(7, $mesures['tuiles']);
        self::assertTrue($mesures['sections']);
        self::assertSame('page', $mesures['menu']);

        $this->cliquer('#fermer-panneau');
        $this->attendre(fn (): bool => str_ends_with($this->adresse(), '/?tri=gain.desc&q=fr00'), 'Retour à la liste avec son tri et sa recherche.');
        self::assertSame('fr00', $this->script('return document.getElementById("recherche-texte").value'));

        $this->cliquerNom(self::LVMH);
        $this->attendre(fn (): bool => str_contains($this->adresse(), '/ligne/'), 'Page de secours.');
        $this->cliquer('#menu-lignes');
        $this->attendre(fn (): bool => str_ends_with($this->adresse(), '/'), 'Liste.');
        self::assertSame('', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertSame(0, $this->script('return document.querySelectorAll("th[aria-sort]").length'));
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
    #[TestDox('RG-68 / RG-79 — Panneau : contraste d\'au moins 4,5 pour 1 pour tout texte, vert et rouge compris, dans les deux thèmes')]
    public function testRG68ContrastesDuPanneau(string $theme): void
    {
        $this->portefeuille();
        $this->theme($theme);
        $this->ouvrirLaListe('/');
        $this->cliquerNom(self::LVMH);
        $this->attendrePanneauOuvert('LVMH Moët Hennessy Louis Vuitton SE');

        $selecteurs = [
            'dialog.panneau', '#panneau-titre', '.identifiants', '#resume', '#fermer-panneau', '.chiffre dt', '.chiffre .valeur', '.chiffre .sous-ligne',
            '.chiffre .valeur.positif', '.moins-d-un-an', 'dialog.panneau h3', '.periode .dates', '.periode .duree',
            '#flux td.date', '#flux td.libelle', '#flux td.montant.positif', '#flux td.montant.negatif',
            '#historique th', '#historique td', '#historique td.montant.negatif',
        ];
        $insuffisants = $this->contrastesInsuffisants($selecteurs);

        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();
        $this->cliquerNom(self::PERTE);
        $this->attendrePanneauOuvert('Perte SA');
        $insuffisants = [...$insuffisants, ...$this->contrastesInsuffisants(['.chiffre .valeur.negatif'])];

        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();
        $this->cliquerNom(self::DIVISEE);
        $this->attendrePanneauOuvert('Action à diviser');
        $insuffisants = [...$insuffisants, ...$this->contrastesInsuffisants(['button.ratio'])];

        self::assertSame([], $insuffisants, 'Contrastes inférieurs à 4,5 pour 1 (thème '.$theme.').');
    }

    // Aides

    #[TestDox('RG-219 / RG-220 — Exclure le seul événement de titres depuis le panneau retire l\'avertissement et la mention de la liste')]
    public function testRG220ExclusionRetireLeSignalement(): void
    {
        $this->portefeuille();
        $em = $this->entityManager();
        $import = new Import(TypeImport::OperationsSurTitres, 'titres.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $ligne = F::ligne('Alpha', 'FR0000000001');
        $fusion = F::operation($ligne, TypeOperation::Fusion, '2025-06-12', null, null, $import);
        foreach ([$import, $ligne, $fusion] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
        $this->ouvrirLaListe('/');
        self::assertSame(1, $this->script('return document.querySelectorAll(".evenements-titres").length'));
        $this->cliquerNom('FR0000000001');
        $this->attendrePanneauOuvert('Alpha');
        self::assertStringContainsString('Événement(s) de titres non pris en compte : 1.', $this->texteDuPanneau('#avertissement-titres'));

        $this->cliquer('button[aria-label="Exclure : Fusion du 12/06/2025"]');

        $this->attendre(fn (): bool => true === $this->script('return null === document.getElementById("avertissement-titres") && 0 === document.querySelectorAll(".evenements-titres").length'), 'Le signalement reste affiché.');
    }

    #[TestDox('RG-67 / RG-221 — Libellé le plus long : dans les panneaux d\'une ligne et d\'un import, dates, mots, montants et « Exclure » ne se coupent pas, sans défilement de la page')]
    #[TestWith([1280])]
    #[TestWith([360])]
    public function testRG221LibelleLongDansLesTableaux(int $largeur): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::OperationsSurTitres, 'titres.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $ligne = F::ligne('Alpha', 'FR0000000001');
        $operations = [
            F::achat($ligne, '2025-01-02', '1000', '-12345.00', $import),
            F::operation($ligne, TypeOperation::ContrePassationScission, '2025-03-03', null, '-3.20', $import),
        ];
        foreach ([$import, $ligne, ...$operations] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
        $this->redimensionner($largeur);

        foreach (['/ligne/'.$ligne->getId() => '#historique', '/imports/'.$import->getId() => '#importees'] as $adresse => $tableau) {
            $this->navigateur->request('GET', $adresse);
            $this->attendre(fn (): bool => true === $this->script('return document.querySelector("dialog.panneau")?.open === true'), 'Le panneau ne s\'est pas ouvert.');

            $coupes = $this->script(\sprintf(<<<'JS'
                const coupes = [];
                const marcheur = document.createTreeWalker(document.querySelector('%s tbody'), NodeFilter.SHOW_TEXT);
                for (let noeud = marcheur.nextNode(); noeud; noeud = marcheur.nextNode()) {
                    // Une date, un mot, un montant avec son unité (cellule numérique) ou le libellé d'un bouton tient sur une ligne.
                    const entier = noeud.parentElement.closest('.date, .nombre, button');
                    for (const morceau of noeud.textContent.matchAll(entier ? /\S(.*\S)?/g : /[^\s-]+/g)) {
                        const plage = document.createRange();
                        plage.setStart(noeud, morceau.index);
                        plage.setEnd(noeud, morceau.index + morceau[0].length);
                        if (plage.getClientRects().length > 1) { coupes.push(morceau[0]); }
                    }
                }
                return coupes;
                JS, $tableau));
            self::assertSame([], $coupes, $adresse.' : textes coupés.');
            self::assertStringContainsString('Scission ou distribution de BSA - Contre-passation', $this->texteDuPanneau($tableau));
            self::assertTrue((bool) $this->script('const p = document.querySelector("dialog.panneau"); return p.scrollWidth <= p.clientWidth && document.documentElement.scrollWidth <= document.documentElement.clientWidth'), $adresse.' : aucun défilement du panneau ni de la page.');
        }
    }

    #[TestDox('RG-67 / RG-228 — C16, C17 : à 1280 pixels, plus de 100 000 €, quantités à 6 décimales, « Ancien titre » et « Annuler les actions reçues » : le tableau des opérations tient dans son cadre, rien n\'est coupé, « Ancien titre » fait au moins 13 px et le tableau 14 px')]
    public function testRG67OperationsImporteesDansLeurCadre(): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'panneau.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $beta = F::ligne('Beta Industries Internationales', 'FR0000000002', '950', '2026-12-01');
        $alpha = F::ligne('Alpha', 'FR0000000001');
        $montant = new Operation($beta, $import, 900, TypeOperation::Achat, new \DateTimeImmutable('2025-01-02'), null, F::nombre('1234.567891'), F::nombre('1234.56'), 'USD', F::nombre('-345678.90'), null);
        $gamma = F::ligne('Gamma', 'FR0000000003');
        $scission = F::operation($beta, TypeOperation::Scission, '2025-09-01', null, null, $import);
        $operations = [
            $montant,
            $scission,
            F::achat($alpha, '2021-01-05', '1234.567891', '-123456.78', $import),
            F::operation($beta, TypeOperation::ContrePassationScission, '2025-03-03', null, '-3.20', $import),
            F::operation($beta, TypeOperation::Fusion, '2025-06-12', null, null, $import),
        ];
        $rattachement = EffetTitres::rattachement($alpha, $beta, new \DateTimeImmutable('2024-06-03'), F::nombre('1234.567891'), F::nombre('1234.567891'));
        $reception = new ActionsRecues($scission, $gamma, F::nombre('1234.567891'));
        foreach ([$import, $alpha, $beta, $gamma, ...$operations, $rattachement, $reception] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
        $this->redimensionner(1280);

        $this->navigateur->request('GET', '/ligne/'.$beta->getId());
        $this->attendre(fn (): bool => $this->panneauOuvert(), 'Le panneau ne s\'est pas ouvert.');

        $texte = $this->texteDuPanneau('#historique');
        foreach (['Ancien titre : Alpha · FR0000000001', "1\u{202F}234,567891", "345\u{202F}678,90", 'Annuler les actions reçues'] as $attendu) {
            self::assertStringContainsString(str_replace("\u{202F}", ' ', $attendu), (string) preg_replace('/[\x{00A0}\x{202F}]/u', ' ', $texte));
        }
        $mesures = $this->script(<<<'JS'
            const tableau = document.getElementById('historique');
            const cadre = tableau.parentElement;
            const coupes = [];
            const marcheur = document.createTreeWalker(tableau.tBodies[0], NodeFilter.SHOW_TEXT);
            for (let noeud = marcheur.nextNode(); noeud; noeud = marcheur.nextNode()) {
                const entier = noeud.parentElement.closest('.date, .nombre, button');
                for (const morceau of noeud.textContent.matchAll(entier ? /\S(.*\S)?/g : /[^\s-]+/g)) {
                    const plage = document.createRange();
                    plage.setStart(noeud, morceau.index);
                    plage.setEnd(noeud, morceau.index + morceau[0].length);
                    if (plage.getClientRects().length > 1) { coupes.push(morceau[0]); }
                }
            }
            return {
                debordement: cadre.scrollWidth - cadre.clientWidth,
                coupes,
                ancien: parseFloat(getComputedStyle(tableau.querySelector('td.type .ancien')).fontSize),
                tableau: parseFloat(getComputedStyle(tableau).fontSize),
            };
            JS);
        self::assertIsArray($mesures);
        self::assertSame(0, $mesures['debordement'], 'Débordement du cadre, en pixels.');
        self::assertSame([], $mesures['coupes'], 'Textes coupés.');
        self::assertGreaterThanOrEqual(13, $mesures['ancien']);
        self::assertEquals(14, $mesures['tableau']);
    }

    /**
     * @return int identifiant de la ligne LVMH
     */
    private function portefeuille(): int
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'panneau.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $sanofi = F::ligne('Sanofi', self::SANOFI, '95', '2026-11-30');
        $lvmh = F::ligne('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH, '396.75', '2026-12-01');
        $perte = F::ligne('Perte SA', self::PERTE, '50', '2026-12-01');
        $operations = [
            F::transfert($sanofi, '2021-01-05', '30', '-2400.00', $import),
            F::dividende($sanofi, '2022-05-10', '100.80', $import),
            F::vente($sanofi, '2024-03-01', '30', '2696.50', $import),
            F::achat($lvmh, '2026-06-01', '2', '-300.00', $import),
            F::dividende($lvmh, '2026-09-01', '4.00', $import),
            F::achat($perte, '2025-02-01', '4', '-800.00', $import),
        ];
        foreach ([$import, $sanofi, $lvmh, $perte, ...$operations] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
        $this->enregistrerDivision('10', '2024-06-10', self::DIVISEE);

        return (int) $lvmh->getId();
    }

    /**
     * Charge une page contenant la liste et attend que le contrôleur du panneau soit connecté (il retire « data-secours »).
     */
    private function ouvrirLaListe(string $adresse): void
    {
        $this->navigateur->request('GET', $adresse);
        $this->attendrePanneauPret();
    }

    private function attendrePanneauPret(): void
    {
        $this->attendre(
            // La page « Imports » porte aussi un panneau (RG-130) : on attend la liste des lignes, pas seulement un panneau connecté.
            fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined" && document.getElementById("liste-lignes") !== null && document.querySelector("dialog.panneau[data-controller=panneau]:not([data-secours])") !== null'),
            'Le panneau n\'est pas prêt : Turbo ou son contrôleur n\'est pas connecté.',
        );
    }

    private function cliquerNom(string $isin): void
    {
        $this->cliquer('tr.ligne[data-isin="'.$isin.'"] td.instrument a');
    }

    private function panneauOuvert(): bool
    {
        return true === $this->script('return document.querySelector("dialog.panneau")?.open === true');
    }

    private function attendrePanneauOuvert(string $nom): void
    {
        $this->attendre(fn (): bool => $this->panneauOuvert() && $nom === $this->texteDuPanneau('#panneau-titre'), \sprintf('Le panneau « %s » ne s\'est pas ouvert.', $nom));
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

    private function messageDuPanneau(): string
    {
        return $this->texteDuPanneau('.panneau-message');
    }

    /**
     * « Précédent », puis attente de l'arrivée sur l'entrée d'historique précédente.
     */
    private function precedent(): void
    {
        $index = $this->script('return navigation.currentEntry.index');
        self::assertIsInt($index);
        $this->pilote()->navigate()->back();
        $this->attendre(fn (): bool => $this->script('return navigation.currentEntry.index') === $index - 1, 'Retour à l\'entrée précédente.');
    }

    private function adresse(): string
    {
        $adresse = $this->script('return location.pathname + location.search');

        return \is_string($adresse) ? $adresse : '';
    }

    /**
     * @return list<string>
     */
    private function lignesVisibles(): array
    {
        $isins = $this->script('return [...document.querySelectorAll("tr.ligne:not([hidden])")].map((tr) => tr.dataset.isin)');

        return \is_array($isins) ? array_values(array_map(static fn (mixed $i): string => \is_string($i) ? $i : '', $isins)) : [];
    }

    private function champ(): WebDriverElement
    {
        return $this->pilote()->findElement(WebDriverBy::id('recherche-texte'));
    }

    private function fermer(string $moyen): void
    {
        match ($moyen) {
            'fermer' => $this->cliquer('#fermer-panneau'),
            'echap' => $this->echap(),
            'exterieur' => $this->clicSurLaListe(),
            default => $this->pilote()->navigate()->back(),
        };
    }

    /**
     * Clic de souris sur la liste estompée, à gauche du panneau.
     */
    private function clicSurLaListe(): void
    {
        foreach (['mousePressed', 'mouseReleased'] as $type) {
            $this->cdp('Input.dispatchMouseEvent', ['type' => $type, 'x' => 20, 'y' => 200, 'button' => 'left', 'clickCount' => 1]);
        }
    }
}
