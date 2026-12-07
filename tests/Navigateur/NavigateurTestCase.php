<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Double\HistoriqueCw8EnMemoire;
use App\Tests\Double\TauxChangeEnMemoire;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\EffaceurBaseNavigateur;
use App\Tests\Support\Fabrique;
use App\Tests\Support\ServeurPannes;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Facebook\WebDriver\Interactions\WebDriverActions;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverDimension;
use Facebook\WebDriver\WebDriverElement;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverKeys;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;

/**
 * Base des tests dans un vrai Chrome (suite « navigateur », lancée par « composer test:navigateur »).
 *
 * Le serveur est un autre processus PHP : la transaction annulée par DAMA lui est invisible, les données sont
 * réellement enregistrées dans la base app_test_navigateur, effacée avant chaque test (garde-fous de D5).
 */
#[SkipDatabaseRollback]
abstract class NavigateurTestCase extends PantherTestCase
{
    public const string TOKEN = '_navigateur';
    public const int PORT = 9080;
    public const int DELAI = 30;

    private static bool $serveurControle = false;
    private static ?string $scriptAvantChargement = null;

    protected Client $navigateur;
    private string $themeEmule = '';
    private bool $animationsReduites = false;
    protected ServeurPannes $pannes;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        // Le pilote Chrome est cherché dans le PATH (le chemin relatif de Panther ne fonctionne pas sous Windows).
        putenv('PATH='.\dirname(__DIR__, 2).\DIRECTORY_SEPARATOR.'drivers'.\PATH_SEPARATOR.getenv('PATH'));

        // Garde-fou 4 : un serveur externe serait peut-être celui qui utilise la base « app ».
        foreach (['PANTHER_EXTERNAL_BASE_URI', 'SYMFONY_PROJECT_DEFAULT_ROUTE_URL'] as $nom) {
            if (isset($_SERVER[$nom]) || isset($_ENV[$nom]) || false !== getenv($nom)) {
                throw new \RuntimeException(\sprintf('Tests navigateur refusés : %s est défini, Panther utiliserait un serveur déjà lancé.', $nom));
            }
        }

        // Garde-fou 1 : environnement imposé.
        if (self::TOKEN !== ($_SERVER['TEST_TOKEN'] ?? null) || 'test' !== ($_SERVER['APP_ENV'] ?? null) || 'test' !== ($_SERVER['PANTHER_APP_ENV'] ?? null)) {
            throw new \RuntimeException('Tests navigateur refusés : lancez « composer test:navigateur » (TEST_TOKEN=_navigateur, APP_ENV=test).');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Garde-fou 2 : le nom de la base est contrôlé sur la connexion qui efface.
        self::bootKernel();
        EffaceurBaseNavigateur::effacer($this->connexion());
        CoursEnMemoire::reinitialiser();
        HistoriqueCw8EnMemoire::reinitialiser();
        TauxChangeEnMemoire::reinitialiser();

        $this->navigateur = self::createPantherClient([
            'browser' => self::CHROME,
            'hostname' => '127.0.0.1',
            'port' => self::PORT,
            'env' => ['APP_ENV' => 'test', 'TEST_TOKEN' => self::TOKEN],
        ]);

        $this->controlerLeServeur();
        $this->pannes = new ServeurPannes();
        $this->remettreLeNavigateurAZero();
    }

    protected function tearDown(): void
    {
        $this->pannes->arreter();
        Classeur::nettoyer();
        parent::tearDown();
    }

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();
        // Le serveur est relancé pour la classe suivante : il doit être contrôlé de nouveau (garde-fou 3).
        self::$serveurControle = false;
        self::$scriptAvantChargement = null;
    }

    /**
     * Le navigateur est partagé par les tests d'une classe : session, réseau, taille de fenêtre et scripts injectés sont remis à zéro.
     */
    private function remettreLeNavigateurAZero(): void
    {
        // Avant la première page : un script injecté par un test précédent ne doit pas agir sur elle.
        if (null !== self::$scriptAvantChargement) {
            $this->cdp('Page.removeScriptToEvaluateOnNewDocument', ['identifier' => self::$scriptAvantChargement]);
            self::$scriptAvantChargement = null;
        }
        $this->navigateur->request('GET', '/imports');
        $this->navigateur->manage()->deleteAllCookies();
        // Le choix du thème (RG-92) est gardé par le navigateur, pas dans un cookie : il est effacé aussi.
        $this->script('localStorage.clear()');
        $this->navigateur->manage()->window()->setSize(new WebDriverDimension(1200, 900));
        $this->conditionsReseau(0);
    }

    /**
     * Garde-fou 3 : le serveur lit bien la base qui vient d'être contrôlée (un import au nom unique doit y apparaître).
     */
    private function controlerLeServeur(): void
    {
        if (self::$serveurControle) {
            return;
        }

        $nom = 'controle-serveur-'.bin2hex(random_bytes(6)).'.xlsx';
        $em = $this->entityManager();
        $em->persist(new Import(TypeImport::Operations, $nom, new \DateTimeImmutable()));
        $em->flush();

        $this->navigateur->request('GET', '/imports');
        if (!str_contains($this->navigateur->getPageSource(), $nom)) {
            throw new \RuntimeException('Arrêt de la suite : le serveur ne lit pas la base app_test_navigateur.');
        }

        EffaceurBaseNavigateur::effacer($this->connexion());
        self::$serveurControle = true;
    }

    protected function pilote(): RemoteWebDriver
    {
        $pilote = $this->navigateur->getWebDriver();
        if (!$pilote instanceof RemoteWebDriver) {
            throw new \LogicException('Le pilote de Chrome attendu est un RemoteWebDriver.');
        }

        return $pilote;
    }

    protected function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }

    protected function entityManager(): EntityManagerInterface
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->clear();

        return $em;
    }

    protected function script(string $js): mixed
    {
        return $this->pilote()->executeScript($js);
    }

    /**
     * Attend (au plus DELAI secondes, sans pause fixe) qu'une condition soit vraie.
     *
     * @param callable(): mixed $condition
     */
    protected function attendre(callable $condition, string $message = 'Condition non atteinte.'): void
    {
        $this->navigateur->wait(self::DELAI, 50)->until(static fn (): mixed => $condition() ?: false, $message);
    }

    protected function boiteOuverte(): bool
    {
        return true === $this->script('return document.querySelector("dialog[data-controller=boite]").open');
    }

    protected function attendreBoiteOuverte(): void
    {
        $this->attendre($this->boiteOuverte(...), 'La boîte de dialogue ne s\'est pas ouverte.');
        $this->attendre(fn (): bool => [] !== $this->pilote()->findElements(WebDriverBy::cssSelector('dialog[data-controller=boite][open] turbo-frame#boite form')), 'Contenu de la boîte absent.');
    }

    protected function attendreBoiteFermee(): void
    {
        $this->attendre(fn (): bool => !$this->boiteOuverte(), 'La boîte de dialogue ne s\'est pas fermée.');
    }

    protected function attendreMessageBoite(string $texte): void
    {
        $this->attendre(fn (): bool => str_contains($this->texteMessageBoite(), $texte), \sprintf('Message « %s » absent de la boîte.', $texte));
    }

    protected function texteMessageBoite(): string
    {
        $texte = $this->script('return document.querySelector("dialog[data-controller=boite] [role=status]").textContent');

        return \is_string($texte) ? trim($texte) : '';
    }

    protected function elementBoite(string $selecteur): WebDriverElement
    {
        return $this->pilote()->findElement(WebDriverBy::cssSelector('dialog[data-controller=boite][open] '.$selecteur));
    }

    /**
     * Provoque une panne sans route de test dans l'application : les envois des formulaires de la boîte partent vers l'adresse donnée.
     */
    protected function rediriger(string $adresse): void
    {
        $this->script(\sprintf(<<<'JS'
            window.__redirection = %s;
            if (!window.__redirectionInstallee) {
                window.__redirectionInstallee = true;
                document.addEventListener('turbo:before-fetch-request', (event) => {
                    if (window.__redirection && event.target instanceof Element && event.target.closest('dialog')) {
                        event.detail.url = new URL(window.__redirection);
                    }
                });
            }
            JS, json_encode($adresse, \JSON_THROW_ON_ERROR)));
    }

    /**
     * Les envois suivants de la boîte vont de nouveau à l'application.
     */
    protected function supprimerLaRedirection(): void
    {
        $this->script('window.__redirection = null');
    }

    /**
     * Ajoute un délai à chaque requête (émulation réseau de Chrome) : le traitement semble durer plus longtemps que $millisecondes.
     */
    protected function ralentirLeReseau(int $millisecondes): void
    {
        $this->conditionsReseau($millisecondes);
    }

    /**
     * Émulation réseau de Chrome par le pilote : latence minimale de chaque requête, débit non limité.
     */
    private function conditionsReseau(int $latenceMs): void
    {
        $session = $this->pilote()->getSessionID();
        HttpClient::create()->request('POST', \sprintf('http://127.0.0.1:9515/session/%s/chromium/network_conditions', $session), ['json' => [
            'network_conditions' => ['offline' => false, 'latency' => $latenceMs, 'download_throughput' => 1_000_000_000, 'upload_throughput' => 1_000_000_000],
        ]])->getContent();
    }

    /**
     * Commande du protocole de débogage de Chrome, par le pilote.
     *
     * @param array<string, mixed> $parametres
     *
     * @return array<mixed>
     */
    protected function cdp(string $commande, array $parametres): array
    {
        $session = $this->pilote()->getSessionID();
        $reponse = HttpClient::create()->request('POST', \sprintf('http://127.0.0.1:9515/session/%s/goog/cdp/execute', $session), ['json' => ['cmd' => $commande, 'params' => (object) $parametres]])->toArray();
        $valeur = $reponse['value'] ?? [];

        return \is_array($valeur) ? $valeur : [];
    }

    /**
     * Script exécuté au début de chaque chargement de page : simule par exemple un navigateur sans boîte de dialogue.
     */
    protected function injecterAvantChargement(string $js): void
    {
        $resultat = $this->cdp('Page.addScriptToEvaluateOnNewDocument', ['source' => $js]);
        $identifiant = $resultat['identifier'] ?? null;
        self::$scriptAvantChargement = \is_string($identifiant) ? $identifiant : null;
    }

    protected function boutonActionActif(): bool
    {
        return !$this->elementBoite('[data-boite-action]')->getAttribute('disabled');
    }

    protected function boutonAnnulerActif(): bool
    {
        return null === $this->elementBoite('#annuler')->getAttribute('disabled') && !$this->cadreInerte();
    }

    protected function cadreInerte(): bool
    {
        return true === $this->script('return document.querySelector("dialog[data-controller=boite][open] turbo-frame#boite").inert');
    }

    protected function elementActif(): string
    {
        $id = $this->script('return document.activeElement.id || document.activeElement.className || document.activeElement.tagName');

        return \is_string($id) ? $id : '';
    }

    protected function cliquer(string $selecteur): void
    {
        $this->pilote()->findElement(WebDriverBy::cssSelector($selecteur))->click();
    }

    /**
     * Attend que la page soit prête à ouvrir une boîte : Turbo a démarré et le contrôleur « boite » est connecté (il crée le cadre).
     * Un clic plus tôt donne soit un envoi classique du formulaire (Turbo n'est pas démarré), soit le chargement de la page entière
     * par Turbo Drive (le cadre n'existe pas) : dans les deux cas on arrive sur la page de secours (RG-43).
     */
    protected function attendreBoitePrete(): void
    {
        $this->attendre(
            fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined" && document.querySelector("dialog[data-controller=boite] > turbo-frame#boite") !== null'),
            "La page n'est pas prête à ouvrir une boîte : Turbo ou le contrôleur « boite » (cadre « boite ») n'est pas prêt.",
        );
    }

    /**
     * Clique sur un bouton qui ouvre une boîte, une fois la page prête.
     */
    protected function cliquerOuvreur(string $selecteur): void
    {
        $this->attendreBoitePrete();
        $this->cliquer($selecteur);
    }

    protected function echap(): void
    {
        $this->navigateur->getKeyboard()->pressKey(WebDriverKeys::ESCAPE);
    }

    protected function attendreTexte(string $texte): void
    {
        $this->navigateur->wait(self::DELAI, 50)->until(WebDriverExpectedCondition::elementTextContains(WebDriverBy::cssSelector('body'), $texte));
    }

    /**
     * Import de deux achats sur une ligne fictive (sa suppression supprime la ligne : RG-31).
     */
    protected function enregistrerImport(string $nomFichier = 'export-a-supprimer.xlsx', string $isin = 'FR0000000001'): Import
    {
        $import = new Import(TypeImport::Operations, $nomFichier, new \DateTimeImmutable('2026-01-01 10:00:00'));
        $ligne = Fabrique::ligne('Action fictive '.$isin, $isin);
        $em = $this->entityManager();
        $em->persist($ligne);
        $em->persist($import);
        $em->persist(Fabrique::achat($ligne, '2024-01-10', '5', '-500', $import));
        $em->persist(Fabrique::achat($ligne, '2024-02-10', '3', '-330', $import));
        $em->flush();

        return $import;
    }

    /**
     * Ligne avec une division d'actions (ratio « 10 » par défaut, aucun si null).
     *
     * @return array{Ligne, Operation}
     */
    protected function enregistrerDivision(?string $ratio = '10', string $date = '2024-06-10', string $isin = 'FR0000000002'): array
    {
        $import = new Import(TypeImport::Operations, 'division.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $ligne = Fabrique::ligne('Action à diviser', $isin);
        $division = Fabrique::division($ligne, $date, $ratio, $import);
        $em = $this->entityManager();
        $em->persist($ligne);
        $em->persist($import);
        $em->persist(Fabrique::achat($ligne, '2023-01-10', '5', '-500', $import));
        $em->persist($division);
        $em->flush();

        return [$ligne, $division];
    }

    protected function nombreImports(): int
    {
        return $this->entityManager()->getRepository(Import::class)->count([]);
    }

    protected function nombreOperations(): int
    {
        return $this->entityManager()->getRepository(Operation::class)->count([]);
    }

    /**
     * Données et sélecteurs d'une des trois boîtes : « suppression », « import » ou « ratio ».
     *
     * @return array{page: string, ouvreur: string, titre: string, action: string, champ: ?string}
     */
    protected function preparerBoite(string $boite): array
    {
        if ('suppression' === $boite) {
            $this->enregistrerImport();

            return ['page' => '/imports', 'ouvreur' => 'button.supprimer', 'titre' => 'Supprimer un import', 'action' => 'Confirmer la suppression', 'champ' => null];
        }

        if ('import' === $boite) {
            return ['page' => '/', 'ouvreur' => 'button.importer', 'titre' => 'Importer des exports', 'action' => 'Importer', 'champ' => 'input[type=file]'];
        }

        [$ligne] = $this->enregistrerDivision();

        return ['page' => '/ligne/'.$ligne->getId(), 'ouvreur' => 'button.ratio', 'titre' => 'Ratio de la division du 10/06/2024', 'action' => 'Enregistrer', 'champ' => 'input[type=text]'];
    }

    /**
     * @param array{page: string, ouvreur: string, titre: string, action: string, champ: ?string} $boite
     */
    protected function ouvrir(array $boite): void
    {
        $this->navigateur->request('GET', $boite['page']);
        $this->attendreBoitePrete();
        // Journal des événements du clic à l'ouverture : joint au message si la boîte ne s'ouvre pas, pour distinguer un clic perdu,
        // une page rechargée en entier et une réponse du serveur qui n'arrive pas.
        $this->script('sessionStorage.setItem("journal", "[]"); const noter = (texte) => sessionStorage.setItem("journal", JSON.stringify([...JSON.parse(sessionStorage.getItem("journal")), texte + " " + Math.round(performance.now())])); for (const type of ["click", "submit", "turbo:before-fetch-request", "turbo:before-fetch-response", "turbo:frame-render", "turbo:frame-missing", "turbo:fetch-request-error", "turbo:before-visit", "turbo:visit"]) { document.addEventListener(type, (e) => noter(type + " " + (e.target.tagName ?? "") + (e.target.id ? "#" + e.target.id : "") + (e.defaultPrevented ? " [annulé]" : "")), true); } window.addEventListener("beforeunload", () => noter("beforeunload")); noter("prêt, formMode=" + window.Turbo?.session?.formMode + ", frame=" + (document.getElementById("boite")?.constructor.name))');
        $this->cliquer($boite['ouvreur']);
        try {
            $this->attendreBoiteOuverte();
        } catch (\Throwable $e) {
            $etat = $this->script('return JSON.stringify({journal: JSON.parse(sessionStorage.getItem("journal") ?? "[]"), adresse: location.pathname + location.search, maintenant: Math.round(performance.now()), cadre: document.querySelector("dialog[data-controller=boite] turbo-frame")?.outerHTML.slice(0, 300)})');

            throw new \RuntimeException(\sprintf('%s État : %s', $e->getMessage(), \is_string($etat) ? $etat : '?'), 0, $e);
        }
    }

    /**
     * Ce qui est enregistré : nombre d'imports, nombre d'opérations, ratio de la division s'il y en a une.
     *
     * @return array{int, int, ?string}
     */
    protected function etat(): array
    {
        $division = $this->entityManager()->getRepository(Operation::class)->findOneBy(['type' => TypeOperation::Division]);

        return [$this->nombreImports(), $this->nombreOperations(), $division?->ratioDivision()?->value];
    }

    /**
     * Export « Opérations » de neuf achats en euros (les doublures de taux de change sont vides) : 9 opérations, 2 lignes.
     */
    protected function exportEuros(): string
    {
        $lignes = [];
        foreach (range(1, 9) as $i) {
            $lignes[] = Classeur::operation((string) (4000 + $i), \sprintf('%02d/01/2024', $i), 'Total Energies', 'TTE:xpar', 'FR0000120271', 'EUR', 'Acheter', 1, '50.00 EUR', -50);
        }

        return Classeur::operations($lignes);
    }

    protected function choisirFichier(string $chemin): void
    {
        $this->elementBoite('input[type=file]')->sendKeys($chemin);
    }

    protected function saisirLeRatio(string $valeur): void
    {
        $champ = $this->elementBoite('input[type=text]');
        $champ->clear();
        $champ->sendKeys($valeur);
    }

    protected function valeurDuChamp(string $selecteur): string
    {
        return (string) $this->elementBoite($selecteur)->getAttribute('value');
    }

    /**
     * Clique sur le bouton de l'action de la boîte ouverte.
     */
    protected function agir(): void
    {
        $this->elementBoite('[data-boite-action]')->click();
    }

    protected function messagesDeLaPage(): string
    {
        $texte = $this->script('return [...document.querySelectorAll("#messages, #messages-panneau")].map((m) => m.textContent).join(" ")');

        return \is_string($texte) ? trim($texte) : '';
    }

    protected function attendreMessageDeLaPage(string $texte): void
    {
        $this->attendre(fn (): bool => str_contains($this->messagesDeLaPage(), $texte), \sprintf('Bandeau « %s » absent de la page.', $texte));
    }

    /**
     * Choix du thème retenu par le navigateur (RG-92), pris en compte à la prochaine page chargée : « clair » ou « sombre ».
     */
    protected function retenirLeChoix(string $choix): void
    {
        $this->script(\sprintf('localStorage.setItem("theme", %s)', json_encode($choix, \JSON_THROW_ON_ERROR)));
    }

    /**
     * Thème de l'appareil émulé (« light » ou « dark »). Émuler une préférence remplace toute la liste des préférences émulées :
     * le thème et la réduction des animations sont donc toujours envoyés ensemble.
     */
    protected function theme(string $theme): void
    {
        $this->themeEmule = $theme;
        $this->emulerLesPreferences();
    }

    /**
     * L'appareil demande de réduire les animations (prefers-reduced-motion), pour des tests déterministes ; la réduction dure jusqu'à la remise à zéro.
     */
    protected function reduireLesAnimations(bool $reduire = true): void
    {
        $this->animationsReduites = $reduire;
        $this->emulerLesPreferences();
    }

    private function emulerLesPreferences(): void
    {
        $preferences = [];
        if ('' !== $this->themeEmule) {
            $preferences[] = ['name' => 'prefers-color-scheme', 'value' => $this->themeEmule];
        }
        $preferences[] = ['name' => 'prefers-reduced-motion', 'value' => $this->animationsReduites ? 'reduce' : 'no-preference'];
        $this->cdp('Emulation.setEmulatedMedia', ['features' => $preferences]);
    }

    /**
     * Éléments dont le contraste entre la couleur du texte et le fond réel est inférieur à 4,5 pour 1.
     *
     * @param list<string> $selecteurs
     *
     * @return list<string>
     */
    protected function contrastesInsuffisants(array $selecteurs): array
    {
        $resultat = $this->script(\sprintf(<<<'JS'
            const luminance = ([r, g, b]) => {
                const [lr, lg, lb] = [r, g, b].map((v) => {
                    const c = v / 255;
                    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
                });
                return 0.2126 * lr + 0.7152 * lg + 0.0722 * lb;
            };
            const canaux = (css) => css.match(/[\d.]+/g).map(Number);
            const fondReel = (element) => {
                for (let e = element; e; e = e.parentElement) {
                    const c = canaux(getComputedStyle(e).backgroundColor);
                    if ((c.length < 4 ? 1 : c[3]) > 0.99) { return c.slice(0, 3); }
                }
                return [255, 255, 255];
            };
            const faibles = [];
            for (const selecteur of %s) {
                const elements = document.querySelectorAll(selecteur);
                if (elements.length === 0) { faibles.push(selecteur + ' : absent'); }
                for (const element of elements) {
                    // L'estompage (opacité de l'élément et de ses ancêtres) compte dans la mesure : le texte est mélangé au fond.
                    let opacite = 1;
                    for (let e = element; e; e = e.parentElement) { opacite *= Number(getComputedStyle(e).opacity); }
                    const fond = fondReel(element);
                    const brut = canaux(getComputedStyle(element).color).slice(0, 3);
                    const texte = brut.map((v, i) => opacite * v + (1 - opacite) * fond[i]);
                    const [a, b] = [luminance(texte), luminance(fond)];
                    const rapport = (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
                    if (rapport < 4.5) { faibles.push(selecteur + ' : ' + rapport.toFixed(2)); }
                }
            }
            return faibles;
            JS, json_encode($selecteurs, \JSON_THROW_ON_ERROR)));
        self::assertIsArray($resultat);

        return array_values(array_map(static fn (mixed $ligne): string => \is_string($ligne) ? $ligne : '', $resultat));
    }

    /**
     * Contraste d'au moins 4,5 pour 1 de chaque élément désigné, une fois survolé par la souris (RG-68).
     *
     * @param list<string> $selecteurs
     *
     * @return list<string>
     */
    protected function contrastesInsuffisantsAuSurvol(array $selecteurs): array
    {
        $insuffisants = [];
        foreach ($selecteurs as $selecteur) {
            $element = $this->pilote()->findElement(WebDriverBy::cssSelector($selecteur));
            new WebDriverActions($this->pilote())->moveToElement($element)->perform();
            self::assertTrue((bool) $this->script(\sprintf('return document.querySelector(%s).matches(":hover")', json_encode($selecteur, \JSON_THROW_ON_ERROR))), $selecteur.' est survolé.');
            foreach ($this->contrastesInsuffisants([$selecteur]) as $ligne) {
                $insuffisants[] = $ligne.' (survol)';
            }
        }

        return $insuffisants;
    }
}
