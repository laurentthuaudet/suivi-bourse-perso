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
use App\Tests\Double\HistoriqueLigneEnMemoire;
use App\Tests\Double\HistoriqueTauxEnMemoire;
use App\Tests\Double\TauxChangeEnMemoire;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\EffaceurBaseNavigateur;
use App\Tests\Support\Fabrique;
use App\Tests\Support\JournalReseau;
use App\Tests\Support\ServeurPannes;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Facebook\WebDriver\Exception\TimeoutException;
use Facebook\WebDriver\Exception\WebDriverException;
use Facebook\WebDriver\Interactions\WebDriverActions;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverDimension;
use Facebook\WebDriver\WebDriverElement;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverKeys;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\Exception\RuntimeException as PantherRuntimeException;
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
    private const int REPRISES = 2;

    private static bool $serveurControle = false;
    private static ?string $scriptAvantChargement = null;
    private static bool $journalInstalle = false;

    protected Client $navigateur;
    private string $themeEmule = '';
    private bool $animationsReduites = false;
    protected ServeurPannes $pannes;
    private bool $journalJoint = false;
    private JournalReseau $reseau;
    /** Geste à refaire si la connexion à l'application est perdue avant que le résultat attendu soit là. */
    private ?\Closure $reprise = null;
    private bool $repriseEnvoi = false;
    private bool $repriseEnCours = false;
    private int $reprises = 0;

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
        HistoriqueLigneEnMemoire::reinitialiser();
        HistoriqueTauxEnMemoire::reinitialiser();

        $this->navigateur = $this->demarrerLeNavigateur();

        $this->controlerLeServeur();
        $this->pannes = new ServeurPannes();
        $this->remettreLeNavigateurAZero();
    }

    /**
     * Le pilote Chrome de la classe précédente peut mettre un moment à libérer son port, surtout quand la machine est chargée :
     * Panther refuse alors de démarrer (« The port 9515 is already in use »). Le démarrage est retenté, pendant DELAI secondes au plus.
     */
    private function demarrerLeNavigateur(): Client
    {
        $fin = microtime(true) + self::DELAI;
        while (true) {
            try {
                return self::createPantherClient([
                    'browser' => self::CHROME,
                    'hostname' => '127.0.0.1',
                    'port' => self::PORT,
                    'env' => ['APP_ENV' => 'test', 'TEST_TOKEN' => self::TOKEN],
                ], [], [
                    // Journal réseau de Chrome (erreurs « net::ERR_… » des requêtes), lu seulement pour être joint à un échec.
                    'capabilities' => ['goog:loggingPrefs' => ['performance' => 'ALL']],
                ]);
            } catch (PantherRuntimeException $e) {
                if (!str_contains($e->getMessage(), 'already in use') || microtime(true) > $fin) {
                    throw $e;
                }
                usleep(500_000);
            }
        }
    }

    protected function tearDown(): void
    {
        // Échec autre qu'une attente expirée (qui joint déjà le journal à son message) : le journal est écrit sur la sortie d'erreur.
        if (isset($this->reseau) && !$this->journalJoint && ($this->status()->isFailure() || $this->status()->isError())) {
            fwrite(\STDERR, \sprintf("\nJournal de la page (%s) :\n%s\n", $this->nameWithDataSet(), $this->journalDeLaPage()));
        }
        // Un setUp() interrompu (effacement de la base, démarrage de Chrome) laisse ces propriétés non initialisées : son erreur ne doit pas être masquée.
        if (isset($this->pannes)) {
            $this->pannes->arreter();
        }
        $this->laisserLeServeurAuRepos();
        Classeur::nettoyer();
        parent::tearDown();
    }

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();
        // Le serveur est relancé pour la classe suivante : il doit être contrôlé de nouveau (garde-fou 3).
        self::$serveurControle = false;
        self::$scriptAvantChargement = null;
        self::$journalInstalle = false;
    }

    /**
     * Un test qui échoue avant la fin d'une action laisse le serveur (un seul processus PHP) la poursuivre : l'effacement de la base du test
     * suivant se bloquerait sur ses verrous. La page est quittée (ses requêtes en cours sont abandonnées), puis on attend que le serveur
     * réponde de nouveau, donc qu'il ait fini ce qu'il traitait.
     */
    private function laisserLeServeurAuRepos(): void
    {
        try {
            $this->pilote()->get('about:blank');
            HttpClient::create()->request('GET', \sprintf('http://127.0.0.1:%d/imports', self::PORT), ['timeout' => self::DELAI, 'max_duration' => self::DELAI])->getStatusCode();
        } catch (\Throwable) {
            // Navigateur ou serveur déjà arrêté : le test suivant (ou la fin de la classe) le constatera avec son propre message.
        }
    }

    /**
     * Les événements notés par journal_turbo.js (clics, événements Turbo, chargements) et l'état de la boîte à chaque événement.
     */
    private function journalDeLaPage(): string
    {
        return $this->journalDesEvenements()."\n\nRequêtes de Chrome :\n".$this->reseau->texte();
    }

    private function journalDesEvenements(): string
    {
        try {
            $json = $this->script('return sessionStorage.getItem("journalTurbo")');
            $entrees = \is_string($json) ? json_decode($json, true, 512, \JSON_THROW_ON_ERROR) : [];
            $lignes = [];
            $debut = null;
            foreach (\is_array($entrees) ? $entrees : [] as $entree) {
                if (!\is_array($entree) || !\is_int($entree[0] ?? null)) {
                    continue;
                }
                $debut ??= $entree[0];
                $lignes[] = \sprintf('+%5d ms  %s  %s  %s  [%s]', $entree[0] - $debut, ...array_map(static fn (mixed $v): string => \is_string($v) ? $v : '?', \array_slice($entree, 1, 4)));
            }
            $adresse = $this->script('return location.pathname + location.search');
            $lignes[] = 'Adresse actuelle : '.(\is_string($adresse) ? $adresse : '?');

            return implode("\n", $lignes);
        } catch (\Throwable $e) {
            return 'Journal illisible : '.strtok($e->getMessage(), "\n");
        }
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
        // Le journal des événements de la page (joint au message d'un échec) est installé une fois par navigateur, avant chaque chargement.
        if (!self::$journalInstalle) {
            $source = file_get_contents(__DIR__.'/journal_turbo.js');
            if (false === $source) {
                throw new \RuntimeException('journal_turbo.js illisible.');
            }
            $this->cdp('Page.addScriptToEvaluateOnNewDocument', ['source' => $source]);
            self::$journalInstalle = true;
        }
        $this->navigateur->request('GET', '/imports');
        $this->navigateur->manage()->deleteAllCookies();
        // Le choix du thème (RG-92) est gardé par le navigateur, pas dans un cookie : il est effacé aussi.
        $this->script('localStorage.clear(); sessionStorage.removeItem("journalTurbo")');
        $this->reseau = JournalReseau::demarrer($this->pilote(), \sprintf('http://127.0.0.1:%d/', self::PORT));
        $this->reprise = null;
        $this->reprises = 0;
        $this->navigateur->manage()->window()->setSize(new WebDriverDimension(1200, 900));
        $this->cdp('Emulation.clearDeviceMetricsOverride', []);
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

    /**
     * Le menu latéral (RG-161) est dans l'état « ouvert » de l'attribut data-menu de <html>.
     */
    protected function menuOuvert(): bool
    {
        return 'ouvert' === $this->script('return document.documentElement.dataset.menu ?? null');
    }

    /**
     * Ouvre le menu latéral s'il est fermé, une fois le contrôleur « menu » connecté (le clic d'avant ne ferait rien), et attend la fin du glissement.
     */
    protected function ouvrirLeMenu(): void
    {
        $this->attendre(function (): bool {
            if (!$this->menuOuvert()) {
                $this->script('document.querySelector(".menu-bouton-page").click()');
            }

            return $this->menuOuvert();
        }, 'Le menu latéral ne s\'ouvre pas.');
        $this->attendreMenuStable();
    }

    protected function fermerLeMenu(): void
    {
        $this->attendre(function (): bool {
            if ($this->menuOuvert()) {
                $this->script('document.querySelector(".menu-bouton-menu").click()');
            }

            return !$this->menuOuvert();
        }, 'Le menu latéral ne se ferme pas.');
        $this->attendreMenuStable();
    }

    /**
     * Attend la fin du glissement : le menu est entièrement dans la fenêtre (ouvert) ou entièrement à gauche (fermé).
     */
    protected function attendreMenuStable(): void
    {
        $this->attendre(fn (): bool => true === $this->script(<<<'JS'
            const r = document.querySelector('#menu-lateral').getBoundingClientRect();
            return document.documentElement.dataset.menu === 'ouvert' ? r.left === 0 : r.right <= 0;
            JS), 'Le glissement du menu ne se termine pas.');
    }

    /**
     * Taille exacte de la zone d'affichage (largeur de fenêtre au sens des media queries, barre de défilement comprise).
     */
    protected function redimensionner(int $largeur, int $hauteur = 800): void
    {
        $this->cdp('Emulation.setDeviceMetricsOverride', ['width' => $largeur, 'height' => $hauteur, 'deviceScaleFactor' => 1, 'mobile' => false]);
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
        $dejaJoint = $this->journalJoint;
        try {
            $this->navigateur->wait(self::DELAI, 50)->until(function () use ($condition): mixed {
                $this->reprendreSiConnexionPerdue();

                return $condition() ?: false;
            }, $message);
            $this->reprise = null;
        } catch (TimeoutException $e) {
            // L'attente d'une reprise a expiré : son message porte déjà le journal.
            if (!$dejaJoint && $this->journalJoint) {
                throw $e;
            }
            // Le journal de la page explique l'attente expirée (clic perdu, page rechargée, requête en erreur…).
            $this->journalJoint = true;

            throw new TimeoutException(\sprintf("%s\n\nJournal de la page :\n%s", $e->getMessage(), $this->journalDeLaPage()));
        }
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

    /**
     * Largeur de la page (corps) : elle change si la page se décale quand la barre de défilement apparaît ou disparaît.
     */
    protected function largeurDeLEntete(): float
    {
        $largeur = $this->script('return document.body.getBoundingClientRect().width');
        self::assertIsNumeric($largeur);

        return (float) $largeur;
    }

    /**
     * Le panneau ouvert va jusqu'au bord droit de la fenêtre (la place de la barre de défilement est recouverte, pas laissée à nu).
     */
    protected function assertPanneauJusquAuBord(): void
    {
        self::assertTrue((bool) $this->script('return document.querySelector("dialog.panneau").getBoundingClientRect().right === window.innerWidth'), 'Le panneau va jusqu\'au bord droit de la fenêtre.');
    }

    /**
     * Le voile (::backdrop) de la boîte ouverte couvre toute la largeur de la fenêtre : la place de la barre de défilement, réservée par la
     * page, n'est pas laissée à nu.
     */
    protected function assertVoileJusquAuBord(): void
    {
        $gauche = $this->script("return parseFloat(getComputedStyle(document.querySelector('dialog[open]'), '::backdrop').left)");
        $largeur = $this->script("return parseFloat(getComputedStyle(document.querySelector('dialog[open]'), '::backdrop').width)");
        $fenetre = $this->script('return window.innerWidth');

        self::assertEquals(0, $gauche, 'Le voile part du bord gauche de la fenêtre.');
        self::assertEquals($fenetre, $largeur, 'Le voile va jusqu\'au bord droit de la fenêtre.');
    }

    protected function elementActif(): string
    {
        $id = $this->script('return document.activeElement.id || document.activeElement.className || document.activeElement.tagName');

        return \is_string($id) ? $id : '';
    }

    protected function cliquer(string $selecteur): void
    {
        $this->attendreLesFrises();
        $this->pilote()->findElement(WebDriverBy::cssSelector($selecteur))->click();
    }

    /**
     * Attend que chaque frise de la page ou du panneau soit dans son état final : graphique affiché, ou message d'indisponibilité. Le graphique
     * n'apparaît qu'une fois Chart.js chargé et décale alors ce qui suit : un clic dont la position a été calculée avant tomberait à côté.
     * Sans frise, rien à attendre. Scripts coupés (Turbo absent d'une page chargée), la frise reste telle quelle : rien à attendre non plus.
     * La reprise après connexion perdue est suspendue pendant cette attente : elle ne concerne que le résultat du clic, pas encore fait.
     */
    private function attendreLesFrises(): void
    {
        $reprise = $this->reprise;
        $this->reprise = null;
        $this->attendre(fn (): bool => true === $this->script(<<<'JS'
            if (document.readyState === 'complete' && typeof window.Turbo === 'undefined') {
                return true;
            }
            const affichee = (frise, cible) => frise.querySelector(`[data-frise-target~="${cible}"]`)?.hidden === false;
            return [...document.querySelectorAll('[data-controller~="frise"]')].every((frise) => affichee(frise, 'graphique') || affichee(frise, 'indisponible'));
            JS), 'Une frise de la page n\'est ni dessinée ni signalée indisponible.');
        $this->reprise = $reprise;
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
        $adresse = $this->navigateur->getCurrentURL();
        $this->attendreBoitePrete();
        $this->reseau->acquitter();
        $this->repriseEnvoi = false;
        // Connexion perdue pendant l'ouverture : la page est rechargée et le clic refait (voir reprendreSiConnexionPerdue()).
        $this->reprise = function () use ($adresse, $selecteur): void {
            $this->navigateur->request('GET', $adresse);
            $this->attendreBoitePrete();
            $this->cliquer($selecteur);
        };
        $this->cliquer($selecteur);
    }

    /**
     * Clique sur le bouton d'une action (envoi d'un formulaire de boîte ou de page de secours).
     */
    protected function cliquerAction(string $selecteur): void
    {
        $this->reseau->acquitter();
        // Un envoi n'est refait que si le serveur n'a rien reçu sur l'envoi lui-même (délai de connexion dépassé sur la requête d'envoi), jamais après une connexion réinitialisée ou fermée.
        $this->repriseEnvoi = true;
        // Connexion perdue pendant l'envoi : le formulaire est resté tel quel (Turbo rend la main), le clic est refait.
        $this->reprise = function () use ($selecteur): void {
            $this->attendre(function () use ($selecteur): bool {
                $bouton = $this->pilote()->findElement(WebDriverBy::cssSelector($selecteur));
                if (null !== $bouton->getAttribute('disabled')) {
                    return false;
                }
                try {
                    $bouton->click();
                } catch (WebDriverException) {
                    return false;
                }

                return true;
            }, 'Le bouton de l\'action ne peut pas être cliqué de nouveau.');
        };
        $this->cliquer($selecteur);
    }

    /**
     * Le serveur de l'application est le serveur PHP intégré (un seul processus, une connexion par requête) : sous Windows, Chrome perd
     * parfois une connexion (net::ERR_CONNECTION_TIMED_OUT ou net::ERR_CONNECTION_RESET) alors que le serveur est disponible, ce qui fait
     * charger la page de secours à l'ouverture d'une boîte ou afficher « L'application ne répond pas » à un envoi. Le geste en cours
     * (ouverture ou action) est alors refait, au plus REPRISES fois par test ; une erreur vers un autre serveur (pannes simulées) n'est pas concernée.
     * Une ouverture (GET) est refaite après toute connexion perdue ; un envoi (POST) seulement après net::ERR_CONNECTION_TIMED_OUT sur l'envoi lui-même (pas sur un GET qui le suit), la seule erreur
     * qui garantit que le serveur n'a rien reçu : après un RESET, un CLOSED ou une réponse vide il a pu traiter l'envoi, et le refaire créerait un doublon.
     */
    private function reprendreSiConnexionPerdue(): void
    {
        if (null === $this->reprise || $this->repriseEnCours || $this->reprises >= self::REPRISES) {
            return;
        }
        if (!($this->repriseEnvoi ? $this->reseau->delaiDeConnexionDepasse() : $this->reseau->connexionPerdue())) {
            return;
        }

        $reprise = $this->reprise;
        $this->reseau->acquitter();
        ++$this->reprises;
        fwrite(\STDERR, \sprintf("\nReprise %d dans %s : connexion à l'application perdue.\n", $this->reprises, $this->nameWithDataSet()));
        $this->repriseEnCours = true;
        try {
            $reprise();
        } finally {
            $this->repriseEnCours = false;
            $this->reprise = $reprise;
        }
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
        $this->cliquerOuvreur($boite['ouvreur']);
        $this->attendreBoiteOuverte();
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
        $this->cliquerAction('dialog[data-controller=boite][open] [data-boite-action]');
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
                    if ((c.length < 4 ? 1 : c[3]) > 0.99) { return { couleur: c.slice(0, 3), source: e }; }
                }
                return { couleur: [255, 255, 255], source: null };
            };
            // Propriété CSS « filter » : seuls les filtres simples sont pris en compte ; un autre fait échouer la mesure plutôt que d'être ignoré.
            const limiter = (v) => Math.min(255, Math.max(0, v));
            const valeurFiltre = (texte) => {
                const nombre = parseFloat(texte);
                if (Number.isNaN(nombre)) { throw new Error('Argument de filtre illisible : ' + texte); }
                return texte.trim().endsWith(String.fromCharCode(37)) ? nombre / 100 : nombre;
            };
            const filtres = (element) => {
                const css = getComputedStyle(element).filter;
                if (css === 'none' || css === '') { return []; }
                const liste = [...css.matchAll(/([a-z-]+)\(([^)]*)\)/g)];
                if (liste.map((m) => m[0]).join(' ') !== css.trim().replace(/\s+/g, ' ')) {
                    throw new Error('Filtre CSS non géré par la mesure du contraste : ' + css);
                }
                return liste.map((m) => {
                    if (!['brightness', 'contrast', 'invert', 'opacity', 'grayscale'].includes(m[1])) {
                        throw new Error('Filtre CSS non géré par la mesure du contraste : ' + m[0]);
                    }
                    return [m[1], m[2].trim() === '' ? 1 : valeurFiltre(m[2])];
                });
            };
            const appliquer = ([nom, x], [r, g, b]) => {
                if (nom === 'brightness') { return [r, g, b].map((c) => limiter(c * x)); }
                if (nom === 'contrast') { return [r, g, b].map((c) => limiter((c - 127.5) * x + 127.5)); }
                if (nom === 'invert') { const k = Math.min(1, x); return [r, g, b].map((c) => c * (1 - k) + (255 - c) * k); }
                if (nom === 'grayscale') {
                    const k = 1 - Math.min(1, x);
                    return [
                        (0.2126 + 0.7874 * k) * r + (0.7152 - 0.7152 * k) * g + (0.0722 - 0.0722 * k) * b,
                        (0.2126 - 0.2126 * k) * r + (0.7152 + 0.2848 * k) * g + (0.0722 - 0.0722 * k) * b,
                        (0.2126 - 0.2126 * k) * r + (0.7152 - 0.7152 * k) * g + (0.0722 + 0.9278 * k) * b,
                    ];
                }
                return [r, g, b];
            };
            const faibles = [];
            for (const selecteur of %s) {
                const elements = document.querySelectorAll(selecteur);
                if (elements.length === 0) { faibles.push(selecteur + ' : absent'); }
                for (const element of elements) {
                    // L'estompage (opacité de l'élément et de ses ancêtres) compte dans la mesure : le texte est mélangé au fond.
                    let opacite = 1;
                    for (let e = element; e; e = e.parentElement) { opacite *= Number(getComputedStyle(e).opacity); }
                    const reel = fondReel(element);
                    let fond = reel.couleur;
                    let brut = canaux(getComputedStyle(element).color).slice(0, 3);
                    // Un filtre s'applique au texte de l'élément qui le porte et de ses descendants, et au fond s'il est dans cet élément.
                    for (let e = element; e; e = e.parentElement) {
                        for (const filtre of filtres(e)) {
                            if (filtre[0] === 'opacity') { opacite *= Math.min(1, filtre[1]); continue; }
                            brut = appliquer(filtre, brut);
                            if (reel.source && e.contains(reel.source)) { fond = appliquer(filtre, fond); }
                        }
                    }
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
