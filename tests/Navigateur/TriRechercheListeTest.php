<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\Import;
use App\Enum\TypeImport;
use App\Tests\Support\Fabrique as F;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverElement;
use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Tri par colonne et recherche de la liste des lignes dans un vrai Chrome (RG-69 à RG-78) : saisie en direct sans requête, clavier,
 * Échap, adresse mise à jour sans rechargement, même affichage qu'après rechargement, « Précédent », 360 pixels et contrastes dans les deux thèmes.
 *
 * Portefeuille : Sanofi soldée, LVMH, NVIDIA Corp. et Air Liquide SA détenues (ordre par défaut : NVIDIA, LVMH, Air Liquide, Sanofi).
 */
final class TriRechercheListeTest extends NavigateurTestCase
{
    private const string AIR_LIQUIDE = 'FR0000120073';
    private const string LVMH = 'FR0000121014';
    private const string NVIDIA = 'US67066G1040';
    private const string SANOFI = 'FR0000120578';

    private const array PAR_TRI_GAIN = [self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE];
    private const array PAR_DEFAUT = [self::NVIDIA, self::LVMH, self::AIR_LIQUIDE, self::SANOFI];

    protected function tearDown(): void
    {
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => false]);
        $this->cdp('Emulation.clearDeviceMetricsOverride', []);
        $this->cdp('Emulation.setEmulatedMedia', ['features' => []]);
        parent::tearDown();
    }

    #[TestDox('RG-73 / RG-74 — Saisie en direct : la liste se filtre sans toucher au bouton, le champ garde la sélection et sa saisie, le nombre de lignes est affiché et annoncé, les chiffres clés ne bougent pas, aucune entrée d\'historique par frappe')]
    public function testRG73RG74SaisieEnDirect(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $chiffres = $this->chiffres();
        $historique = $this->script('return history.length');
        $champ = $this->champ();
        $champ->click();

        $champ->sendKeys('moet');

        $this->attendreLignes([self::LVMH]);
        self::assertSame('1 ligne sur 4', $this->texte('#compte-lignes'));
        $this->attendre(fn (): bool => '1 ligne sur 4' === $this->texte('#annonce-liste'), 'La zone annoncée par les lecteurs d\'écran est mise à jour.');
        self::assertSame('recherche-texte', $this->elementActif(), 'Le champ garde la sélection.');
        self::assertSame('moet', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertStringEndsWith('/?q=moet', $this->navigateur->getCurrentURL());
        self::assertSame($chiffres, $this->chiffres(), 'RG-76 : les chiffres clés ne suivent pas la recherche.');
        self::assertSame($historique, $this->script('return history.length'), 'Aucune entrée d\'historique par frappe.');
        self::assertFalse($this->script('return document.getElementById("effacer-recherche").hidden'));

        $this->champ()->sendKeys(' zzz');

        $this->attendre(fn (): bool => $this->visible('#aucun-resultat'), 'Message d\'absence de résultat.');
        self::assertSame('Aucune ligne ne correspond à votre recherche.', $this->texte('#aucun-resultat'));
        self::assertFalse($this->visible('#lignes'), 'Le tableau est remplacé par le message.');
        self::assertFalse($this->visible('#compte-lignes'));
        $this->attendre(fn (): bool => 'Aucune ligne ne correspond à votre recherche.' === $this->texte('#annonce-liste'), 'Absence de résultat annoncée.');
        self::assertSame($chiffres, $this->chiffres());
        self::assertSame('moet zzz', $this->script('return document.getElementById("recherche-texte").value'));

        $this->cliquer('#effacer-recherche');

        $this->attendreLignes(self::PAR_DEFAUT);
        self::assertSame('', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertSame('recherche-texte', $this->elementActif(), 'La sélection revient dans le champ.');
        self::assertFalse($this->visible('#compte-lignes'));
        self::assertFalse($this->visible('#aucun-resultat'));
        self::assertStringEndsWith('/', $this->navigateur->getCurrentURL());
        $this->attendre(fn (): bool => '' === $this->texte('#annonce-liste'), 'Annonce effacée.');
    }

    #[TestDox('RG-73 — Réseau lent : la liste est filtrée tout de suite, aucune requête n\'attend le serveur, aucune frappe n\'est perdue')]
    public function testRG73ReseauLent(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->ralentirLeReseau(1500);
        $champ = $this->champ();
        $champ->click();

        $champ->sendKeys('fr');
        $champ->sendKeys('0000 12057');

        self::assertSame([self::SANOFI], $this->lignes(), 'Filtrée sans attendre le réseau.');
        self::assertSame('fr0000 12057', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertSame('recherche-texte', $this->elementActif());
    }

    #[TestDox('RG-69 à RG-75 — Aucune requête ni rechargement pendant le tri, l\'inversion, « Rétablir l\'ordre par défaut », la recherche et « Effacer la recherche » ; l\'adresse suit, sans paramètre vide, au format « tri » puis « q »')]
    public function testAucuneRequeteEtAdresseMiseAJour(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->script('window.__marqueur = "intact"');
        $requetes = $this->requetes();
        $historique = $this->script('return history.length');

        $this->cliquer('th button[data-colonne=gain]');
        $this->attendreLignes(self::PAR_TRI_GAIN);
        self::assertStringEndsWith('/?tri=gain.desc', $this->navigateur->getCurrentURL());

        $this->cliquer('th button[data-colonne=gain]');
        $this->attendreLignes([self::LVMH, self::NVIDIA, self::SANOFI, self::AIR_LIQUIDE]);
        self::assertStringEndsWith('/?tri=gain.asc', $this->navigateur->getCurrentURL(), 'Inversion du sens.');

        $this->champ()->click();
        $this->champ()->sendKeys('fr00');
        $this->attendreLignes([self::LVMH, self::SANOFI, self::AIR_LIQUIDE]);
        self::assertStringEndsWith('/?tri=gain.asc&q=fr00', $this->navigateur->getCurrentURL());

        $this->cliquer('#retablir-ordre');
        $this->attendreLignes([self::LVMH, self::AIR_LIQUIDE, self::SANOFI]);
        self::assertStringEndsWith('/?q=fr00', $this->navigateur->getCurrentURL());

        $this->cliquer('th button[data-colonne=instrument]');
        $this->attendreLignes([self::AIR_LIQUIDE, self::LVMH, self::SANOFI]);
        $this->cliquer('#effacer-recherche');
        $this->attendreLignes([self::AIR_LIQUIDE, self::LVMH, self::NVIDIA, self::SANOFI]);
        self::assertStringEndsWith('/?tri=instrument.asc', $this->navigateur->getCurrentURL());

        $this->cliquer('#retablir-ordre');
        $this->attendreLignes(self::PAR_DEFAUT);
        self::assertStringEndsWith('/', $this->navigateur->getCurrentURL());

        self::assertSame('intact', $this->script('return window.__marqueur ?? null'), 'La page n\'a jamais été rechargée ni remplacée.');
        self::assertSame($requetes, $this->requetes(), 'Aucune requête réseau (page, visite Turbo, fetch).');
        self::assertSame(1, $this->script('return performance.getEntriesByType("navigation").length'));
        self::assertSame($historique, $this->script('return history.length'), 'Aucune entrée d\'historique.');
        self::assertSame([], $this->messages());
    }

    #[TestDox('RG-67 — Pendant une recherche, la dernière ligne affichée (et non la dernière du tableau) n\'a pas de trait bas contre le cadre : au chargement par le serveur comme après une saisie')]
    public function testRG67TraitBasDeLaDerniereLigneAffichee(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/?q=moet');
        self::assertSame([self::LVMH], $this->lignes());
        self::assertSame('0px', $this->traitBasDeLaDerniereLigne(), 'Chargement par le serveur.');

        $this->navigateur->request('GET', '/');
        self::assertNotSame('0px', $this->script('return getComputedStyle(document.querySelector("tr.ligne:nth-child(2) td")).borderBottomWidth'), 'Une ligne qui n\'est pas la dernière a son trait.');
        $this->champ()->click();
        $this->champ()->sendKeys('moet');
        $this->attendreLignes([self::LVMH]);
        self::assertSame('0px', $this->traitBasDeLaDerniereLigne(), 'Après une saisie.');

        $this->champ()->sendKeys(WebDriverKeys::ESCAPE);
        $this->attendreLignes(self::PAR_DEFAUT);
        self::assertSame('0px', $this->traitBasDeLaDerniereLigne(), 'Après « Effacer la recherche ».');
    }

    #[TestDox('RG-72 — Le tri est annoncé dans la zone « status » : phrase de chaque sens (« Instrument » et une colonne chiffrée), de « Rétablir l\'ordre par défaut », et phrase répétée annoncée de nouveau (Gain, Rétablir, Gain)')]
    public function testRG72AnnonceDuTri(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');

        $this->cliquer('th button[data-colonne=instrument]');
        $this->attendreAnnonce('Lignes triées par « Instrument », dans l\'ordre alphabétique.');
        $this->cliquer('th button[data-colonne=instrument]');
        $this->attendreAnnonce('Lignes triées par « Instrument », dans l\'ordre alphabétique inverse.');
        $this->cliquer('th button[data-colonne=investi]');
        $this->attendreAnnonce('Lignes triées par « Total investi », de la plus grande valeur à la plus petite.');
        $this->cliquer('th button[data-colonne=investi]');
        $this->attendreAnnonce('Lignes triées par « Total investi », de la plus petite valeur à la plus grande.');

        $this->cliquer('#retablir-ordre');
        $this->attendreAnnonce('Ordre par défaut rétabli.');

        // Même phrase deux fois : la zone est vidée avant d'être remplie, le lecteur d'écran la lit à chaque fois.
        $this->script('window.__annonces = []; new MutationObserver(() => window.__annonces.push(document.getElementById("annonce-liste").textContent)).observe(document.getElementById("annonce-liste"), {childList: true, characterData: true, subtree: true});');
        $phrase = 'Lignes triées par « Gain », de la plus grande valeur à la plus petite.';
        $this->cliquer('th button[data-colonne=gain]');
        $this->attendreAnnonce($phrase);
        $this->cliquer('#retablir-ordre');
        $this->attendreAnnonce('Ordre par défaut rétabli.');
        $this->cliquer('th button[data-colonne=gain]');
        $this->attendreAnnonce($phrase);
        $annonces = $this->script('return window.__annonces');
        self::assertIsArray($annonces);
        self::assertCount(2, array_filter($annonces, static fn (mixed $a): bool => $phrase === $a), 'La phrase est écrite deux fois, la zone ayant été vidée entre les deux.');
        $this->assertChaqueEcriturePrecedeeDUnVidage($annonces);

        // Exactement la même phrase deux fois de suite (Entrée dans le champ) : sans vidage, le texte ne changerait pas.
        $this->champ()->click();
        $this->champ()->sendKeys('fr00');
        $this->attendreAnnonce('3 lignes sur 4');
        $this->script('window.__annonces = []');
        $this->champ()->sendKeys(WebDriverKeys::ENTER);
        $this->attendre(fn (): bool => ['', '3 lignes sur 4'] === $this->script('return window.__annonces'), 'Entrée : la zone est vidée puis la même phrase est écrite de nouveau.');
        $this->champ()->sendKeys(WebDriverKeys::ENTER);
        $this->attendre(fn (): bool => ['', '3 lignes sur 4', '', '3 lignes sur 4'] === $this->script('return window.__annonces'), 'Deuxième Entrée : la même phrase est annoncée de nouveau après un vidage.');
    }

    /**
     * Chaque texte écrit dans la zone annoncée (observé par MutationObserver) est précédé d'une écriture vide : la phrase est lue à chaque fois.
     */
    private function assertChaqueEcriturePrecedeeDUnVidage(mixed $annonces): void
    {
        self::assertIsArray($annonces);
        foreach ($annonces as $i => $texte) {
            if ('' !== $texte) {
                self::assertSame('', $annonces[$i - 1] ?? null, 'La zone est vidée avant l\'écriture de « '.(\is_string($texte) ? $texte : '').' ».');
            }
        }
    }

    #[TestDox('RG-73 — Le navigateur normalise la saisie comme le serveur (casse, accents, ligatures, « ß », « İ », sigma final) : mêmes lignes affichées en tapant et en chargeant l\'adresse')]
    public function testRG73NormalisationIdentiqueAuServeur(): void
    {
        $this->portefeuilleAccentue();
        $this->navigateur->request('GET', '/');
        $champ = $this->champ();

        $saisies = ['MOËT', 'moet', 'É', 'e', 'é e', 'œuvre', 'oeuvre', 'ŒUVRE', 'Æon', 'æon', 'straße', 'STRASSE', 'STRAßE', 'istanbul', 'İSTANBUL', 'ıstanbul', 'οδυσσευς', 'ΟΔΥΣΣΕΥΣ', 'οδυσσευσ', 'ǅ', 'fr0000000003', ' l\'oréal ', 'zzz', ''];
        foreach ($saisies as $saisie) {
            $champ->click();
            $this->script(\sprintf('const c = document.getElementById("recherche-texte"); c.value = %s; c.dispatchEvent(new Event("input", {bubbles: true}));', json_encode($saisie, \JSON_THROW_ON_ERROR)));
            $dansLeNavigateur = $this->lignes();

            $this->navigateur->request('GET', '/?q='.rawurlencode($saisie));
            self::assertSame($this->lignes(), $dansLeNavigateur, 'Recherche « '.$saisie.' » : le navigateur et le serveur affichent les mêmes lignes.');
            $champ = $this->champ();
        }

        $this->navigateur->request('GET', '/');
        $this->script('const c = document.getElementById("recherche-texte"); c.value = "moët"; c.dispatchEvent(new Event("input", {bubbles: true}));');
        self::assertSame([self::LVMH], $this->lignes(), 'Le scénario de RG-73 : « moët » trouve LVMH Moët Hennessy.');
    }

    #[TestDox('RG-69 / RG-70 / RG-71 / RG-72 / RG-73 / RG-74 / RG-75 / RG-77 — Après chaque tri, inversion et recherche faits dans le navigateur, recharger l\'adresse obtenue donne le même affichage (ordre, lignes, flèche, nombre, boutons, liens, adresses des actions), « — », cases vides, égalités et accents compris')]
    public function testRechargementDonneLeMemeAffichage(): void
    {
        $this->portefeuilleAccentue();

        foreach (['', 'moët'] as $recherche) {
            $this->navigateur->request('GET', '/');
            if ('' !== $recherche) {
                $this->champ()->click();
                $this->champ()->sendKeys($recherche);
                $this->controlerMemeAffichage('recherche « '.$recherche.' »');
            }
            foreach (['instrument', 'statut', 'investi', 'valeur', 'gain', 'rendement', 'duree', 'performance', 'ecart'] as $colonne) {
                foreach (['premier clic', 'second clic'] as $clic) {
                    $this->cliquer('th button[data-colonne='.$colonne.']');
                    $this->controlerMemeAffichage('« '.$recherche.' », '.$colonne.', '.$clic);
                }
            }
            $this->cliquer('#retablir-ordre');
            $this->controlerMemeAffichage('« '.$recherche.' », ordre rétabli');
        }

        // RG-75 : aucune ligne trouvée pendant un tri, puis « Effacer la recherche ».
        $this->navigateur->request('GET', '/');
        $this->cliquer('th button[data-colonne=gain]');
        $this->champ()->click();
        $this->champ()->sendKeys('zzz');
        $this->controlerMemeAffichage('recherche sans résultat pendant un tri');
        $this->cliquer('#effacer-recherche');
        $this->controlerMemeAffichage('recherche effacée pendant un tri');
    }

    #[TestDox('RG-75 — Échap dans le champ : même effet que « Effacer la recherche », le tri est conservé ; champ vidé à la main : même résultat')]
    public function testRG75EchapEtChampVide(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->cliquer('th button[data-colonne=gain]');
        $this->attendre(fn (): bool => 'descending' === $this->script('return document.querySelector("th[aria-sort]")?.getAttribute("aria-sort")'));
        $champ = $this->champ();
        $champ->click();
        $champ->sendKeys('fr00');
        $this->attendreLignes([self::SANOFI, self::LVMH, self::AIR_LIQUIDE]);

        $this->champ()->sendKeys(WebDriverKeys::ESCAPE);

        $this->attendreLignes([self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE]);
        self::assertSame('', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertSame('descending', $this->script('return document.querySelector("th[aria-sort]")?.getAttribute("aria-sort")'), 'Le tri est conservé.');
        self::assertSame('recherche-texte', $this->elementActif());

        $this->champ()->sendKeys('sanofi');
        $this->attendreLignes([self::SANOFI]);
        $this->champ()->sendKeys(str_repeat(WebDriverKeys::BACKSPACE, 6));

        $this->attendreLignes([self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE]);
        self::assertFalse($this->visible('#compte-lignes'));
        self::assertTrue($this->script('return document.getElementById("effacer-recherche").hidden'));
    }

    #[TestDox('RG-72 — Au clavier : Tab atteint chaque en-tête, Entrée puis Espace trient, la sélection reste sur l\'en-tête et sa flèche est affichée')]
    public function testRG72Clavier(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->champ()->click();

        foreach (['instrument', 'statut', 'investi', 'valeur'] as $colonne) {
            $this->pilote()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);
            self::assertSame($colonne, $this->colonneActive(), 'Tab atteint l\'en-tête « '.$colonne.' ».');
        }

        $this->pilote()->switchTo()->activeElement()->sendKeys(WebDriverKeys::ENTER);

        $this->attendre(fn (): bool => 'descending' === $this->script('return document.querySelector("th[aria-sort]")?.getAttribute("aria-sort")'), 'Tri par Entrée.');
        self::assertSame([self::LVMH, self::NVIDIA, self::AIR_LIQUIDE, self::SANOFI], $this->lignes());
        self::assertSame('valeur', $this->colonneActive(), 'La sélection clavier reste sur l\'en-tête.');
        self::assertSame('▼', $this->texte('th[aria-sort] .fleche'));

        $this->pilote()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);
        self::assertSame('gain', $this->colonneActive());
        $this->pilote()->switchTo()->activeElement()->sendKeys(WebDriverKeys::SPACE);

        $this->attendre(fn (): bool => 'Gain ▼' === $this->texte('th[aria-sort]'), 'Tri par Espace.');
        self::assertSame([self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE], $this->lignes());
        self::assertSame('gain', $this->colonneActive());
        self::assertSame(1, $this->script('return document.querySelectorAll("th[aria-sort]").length'));
        self::assertStringEndsWith('/?tri=gain.desc', $this->navigateur->getCurrentURL(), 'Aucun paramètre vide dans l’adresse.');
    }

    #[TestDox('RG-69 / RG-71 — Clic sur un en-tête puis sur le même : sens inverse ; « Rétablir l\'ordre par défaut » remet l\'ordre et disparaît, la recherche est conservée')]
    public function testRG69RG71ClicEtRetablir(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/?q=fr00');

        $this->cliquer('th button[data-colonne=gain]');
        $this->attendreLignes([self::SANOFI, self::LVMH, self::AIR_LIQUIDE]);
        $this->cliquer('th button[data-colonne=gain]');
        $this->attendreLignes([self::LVMH, self::SANOFI, self::AIR_LIQUIDE]);
        self::assertSame('Rétablir l\'ordre par défaut', $this->texte('#retablir-ordre'));

        $this->cliquer('#retablir-ordre');

        $this->attendreLignes([self::LVMH, self::AIR_LIQUIDE, self::SANOFI]);
        self::assertFalse($this->visible('#retablir-ordre'));
        self::assertSame(0, $this->script('return document.querySelectorAll("th[aria-sort]").length'));
        self::assertSame('fr00', $this->script('return document.getElementById("recherche-texte").value'));
    }

    #[TestDox('RG-77 — Rechargement, clic sur une ligne puis « Précédent » : tri, sens et recherche conservés ; lien « Lignes » du menu : ordre par défaut, sans recherche')]
    public function testRG77RechargementPrecedentEtMenu(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->cliquer('th button[data-colonne=gain]');
        $this->attendre(fn (): bool => 1 === $this->script('return document.querySelectorAll("th[aria-sort]").length'));
        $champ = $this->champ();
        $champ->click();
        $champ->sendKeys('fr00');
        $this->attendreLignes([self::SANOFI, self::LVMH, self::AIR_LIQUIDE]);

        $this->recharger();
        $this->attendreLignes([self::SANOFI, self::LVMH, self::AIR_LIQUIDE]);
        $this->controlerEtat('fr00', 'descending', 'rechargement');

        $this->cliquer('tr.ligne[data-isin="'.self::LVMH.'"] td.instrument a');
        $this->attendre(fn (): bool => str_contains($this->navigateur->getCurrentURL(), '/ligne/'), 'Panneau de la ligne.');
        $this->pilote()->navigate()->back();

        $this->attendreLignes([self::SANOFI, self::LVMH, self::AIR_LIQUIDE]);
        $this->attendreFinDesEnvois();
        $this->controlerEtat('fr00', 'descending', 'retour par « Précédent »');

        $this->cliquer('tr.ligne[data-isin="'.self::LVMH.'"] td.instrument a');
        $this->attendre(fn (): bool => str_contains($this->navigateur->getCurrentURL(), '/ligne/'), 'Panneau de la ligne.');
        $this->cliquer('#fermer-panneau');
        $this->attendre(fn (): bool => false === $this->script('return document.querySelector("dialog.panneau").open'), 'Panneau fermé.');
        $this->cliquer('#menu-lignes');

        $this->attendreLignes(self::PAR_DEFAUT);
        $this->attendreFinDesEnvois();
        self::assertSame('', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertSame(0, $this->script('return document.querySelectorAll("th[aria-sort]").length'));
        self::assertStringEndsNotWith('fr00', $this->navigateur->getCurrentURL());
    }

    #[TestDox('RG-77 — « Actualiser les cours » pendant un tri et une recherche : message de l\'action, tri et recherche conservés ; la boîte « Importer » les reçoit aussi')]
    public function testRG77ActualisationEtImport(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/?tri=gain.desc&q=fr00');

        $this->cliquer('#formulaire-actualisation button');

        $this->attendreMessageDeLaPage('Cours actualisés : 0 sur 3.');
        $this->attendreFinDesEnvois();
        $this->controlerEtat('fr00', 'descending', 'actualisation des cours');
        self::assertSame([self::SANOFI, self::LVMH, self::AIR_LIQUIDE], $this->lignes());

        $this->cliquerOuvreur('button.importer');
        $this->attendreBoiteOuverte();
        $action = $this->script('return document.querySelector("#formulaire-import").getAttribute("action")');
        self::assertIsString($action);
        self::assertStringContainsString('tri=gain.desc', $action);
        self::assertStringContainsString('q=fr00', $action);
        $this->echap();
        $this->attendreBoiteFermee();
    }

    #[TestDox('RG-77 — Tri et recherche faits dans le navigateur, sans rechargement, puis « Actualiser les cours » ou « Importer » : le serveur les reçoit, la liste garde le même affichage')]
    public function testRG77ActualisationEtImportApresTriDansLeNavigateur(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->cliquer('th button[data-colonne=gain]');
        $this->champ()->click();
        $this->champ()->sendKeys('fr00');
        $this->attendreLignes([self::SANOFI, self::LVMH, self::AIR_LIQUIDE]);

        $this->cliquerOuvreur('button.importer');
        $this->attendreBoiteOuverte();
        $action = $this->script('return document.querySelector("#formulaire-import").getAttribute("action")');
        self::assertIsString($action);
        self::assertStringContainsString('tri=gain.desc', $action);
        self::assertStringContainsString('q=fr00', $action);
        $this->echap();
        $this->attendreBoiteFermee();

        $this->cliquer('#formulaire-actualisation button');

        $this->attendreMessageDeLaPage('Cours actualisés : 0 sur 3.');
        $this->attendreFinDesEnvois();
        self::assertStringEndsWith('/?tri=gain.desc&q=fr00', $this->navigateur->getCurrentURL());
        $this->controlerEtat('fr00', 'descending', 'actualisation des cours après un tri dans le navigateur');
        self::assertSame([self::SANOFI, self::LVMH, self::AIR_LIQUIDE], $this->lignes());

        $this->cliquer('#effacer-recherche');
        $this->cliquer('#retablir-ordre');
        $this->attendreLignes(self::PAR_DEFAUT);
        $this->cliquer('#formulaire-actualisation button');
        $this->attendre(fn (): bool => str_ends_with($this->navigateur->getCurrentURL(), '/') && 'Cours actualisés : 0 sur 3.' === ($this->messages()[0] ?? null), 'Actualisation sans tri ni recherche.');
        self::assertSame(self::PAR_DEFAUT, $this->lignes());
    }

    #[TestDox('RG-67 — À 360 px, tri et recherche actifs : champ, « Effacer la recherche », nombre de lignes et « Rétablir l\'ordre par défaut » tiennent dans la largeur, la page ne défile pas, les en-têtes défilent avec le tableau, le nom reste visible')]
    public function testRG67SurTelephone(): void
    {
        $this->portefeuille();
        $this->ecran(360);

        foreach (['/?tri=gain.desc&q=fr00', '/?q=airbus&tri=gain.desc'] as $adresse) {
            $this->navigateur->request('GET', $adresse);
            self::assertFalse($this->pageDefile(), 'La page ne défile pas horizontalement ('.$adresse.').');
            $dehors = $this->script(<<<'JS'
                return ['#recherche-texte', '#effacer-recherche', '#compte-lignes', '#retablir-ordre', '#aucun-resultat']
                    .map((s) => [s, document.querySelector(s)])
                    .filter(([, e]) => e !== null)
                    .filter(([, e]) => { const r = e.getBoundingClientRect(); return r.left < 0 || r.right > window.innerWidth + 0.5; })
                    .map(([s]) => s);
                JS);
            self::assertSame([], $dehors, 'Éléments qui dépassent la largeur de l\'écran.');
        }

        $this->navigateur->request('GET', '/?tri=gain.desc&q=fr00');
        $this->script('const c = document.querySelector(".tableau-defilant"); c.scrollLeft = c.scrollWidth;');
        $resultat = $this->script(<<<'JS'
            const cadre = document.querySelector('.tableau-defilant').getBoundingClientRect();
            const derniere = document.querySelector('#lignes thead th:last-child button').getBoundingClientRect();
            const nom = document.querySelector('#lignes td.instrument a').getBoundingClientRect();
            return {
                derniereVisible: derniere.left >= cadre.left && derniere.right <= cadre.right + 1,
                nomVisible: nom.left >= cadre.left && nom.right <= cadre.right,
                defile: document.querySelector('.tableau-defilant').scrollLeft > 0,
                page: window.scrollX,
            };
            JS);
        self::assertIsArray($resultat);
        self::assertTrue($resultat['derniereVisible'], 'L\'en-tête « Écart avec le CW8 » défile avec le tableau.');
        self::assertTrue($resultat['nomVisible'], 'Le nom de l\'instrument reste visible.');
        self::assertTrue($resultat['defile']);
        self::assertSame(0, $resultat['page']);
    }

    #[TestDox('RG-73 (C1) — Entrée dans le champ, JavaScript actif, pendant un tri : la page n\'est pas rechargée, le nombre de lignes est annoncé tout de suite (le délai de saisie est coupé), le tri est conservé, le focus reste dans le champ, aucun paramètre vide dans l\'adresse')]
    public function testRG73EntreeAvecJavaScript(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/?tri=gain.desc');
        $this->script('window.__marqueur = "intact"; document.getElementById("liste-lignes").setAttribute("data-liste-delai-value", "600000")');
        $champ = $this->champ();
        $champ->click();
        $champ->sendKeys('fr00');
        self::assertSame([self::SANOFI, self::LVMH, self::AIR_LIQUIDE], $this->lignes(), 'La liste est filtrée dès la saisie.');
        self::assertNotSame('3 lignes sur 4', $this->texte('#annonce-liste'), 'Le délai est long : rien n\'est encore annoncé.');

        $champ->sendKeys(WebDriverKeys::ENTER);

        $this->attendre(fn (): bool => '3 lignes sur 4' === $this->texte('#annonce-liste'), 'Annonce par la touche Entrée.');
        self::assertSame('intact', $this->script('return window.__marqueur ?? null'), 'Le formulaire n\'est pas envoyé.');
        self::assertSame('Gain ▼', $this->texte('th[aria-sort]'), 'Le tri par « Gain » est conservé (et non « Instrument »).');
        self::assertSame('recherche-texte', $this->elementActif());
        self::assertSame('fr00', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertStringEndsWith('/?tri=gain.desc&q=fr00', $this->navigateur->getCurrentURL());
    }

    #[TestDox('RG-73 (C11) — Saisie avant la connexion du contrôleur : à la connexion, le filtre s\'applique (lignes, nombre, annonce, « Effacer la recherche », adresse) et le tri présent dans l\'adresse est conservé')]
    public function testRG73SaisieAvantLaConnexion(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/?tri=gain.desc');
        $this->script('document.getElementById("liste-lignes").removeAttribute("data-controller")');
        $champ = $this->champ();
        $champ->click();

        $champ->sendKeys('fr00');

        self::assertSame([self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE], $this->lignes(), 'Le contrôleur n\'est pas connecté : rien n\'est encore filtré.');
        $this->script('document.getElementById("liste-lignes").setAttribute("data-controller", "liste")');

        $this->attendreLignes([self::SANOFI, self::LVMH, self::AIR_LIQUIDE]);
        self::assertSame('3 lignes sur 4', $this->texte('#compte-lignes'));
        $this->attendreAnnonce('3 lignes sur 4');
        self::assertFalse($this->script('return document.getElementById("effacer-recherche").hidden'));
        self::assertSame('Gain ▼', $this->texte('th[aria-sort]'), 'Le tri de l\'adresse est conservé.');
        self::assertSame('fr00', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertStringEndsWith('/?tri=gain.desc&q=fr00', $this->navigateur->getCurrentURL());
    }

    #[TestDox('RG-73 / RG-74 — Saisie avant la première annonce (100 ms après la connexion) : le nombre de lignes n\'est pas annoncé avant la fin du délai de saisie, bien que la liste soit déjà filtrée')]
    public function testRG73SaisiePendantLaPremiereAnnonce(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->script('const liste = document.getElementById("liste-lignes"); liste.removeAttribute("data-controller"); liste.setAttribute("data-liste-delai-value", "600000")');

        // Connexion, puis saisie dans le même script : la première annonce (100 ms) est encore en attente.
        $this->pilote()->executeAsyncScript(<<<'JS'
            const termine = arguments[arguments.length - 1];
            document.getElementById("liste-lignes").setAttribute("data-controller", "liste");
            setTimeout(() => {
                const champ = document.getElementById("recherche-texte");
                champ.value = "fr00";
                champ.dispatchEvent(new Event("input", { bubbles: true }));
                termine(true);
            }, 0);
            JS);
        self::assertSame([self::LVMH, self::AIR_LIQUIDE, self::SANOFI], $this->lignes(), 'La liste est filtrée dès la saisie.');

        usleep(400_000);

        self::assertNotSame('3 lignes sur 4', $this->texte('#annonce-liste'), 'Le délai de saisie est long : rien n\'est annoncé.');
    }

    #[TestDox('RG-73 / RG-75 (R2) — Recherche venue de l\'adresse, effacée avant la connexion du contrôleur : à la connexion, toutes les lignes sont affichées, « Effacer la recherche » est masqué et « q » disparaît de l\'adresse')]
    public function testRG73RechercheDeLAdresseEffaceeAvantLaConnexion(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/?q=fr00');
        $this->script('document.getElementById("liste-lignes").removeAttribute("data-controller")');
        $champ = $this->champ();
        $champ->click();

        $champ->sendKeys(str_repeat(WebDriverKeys::BACKSPACE, 4));

        self::assertSame('', $this->script('return document.getElementById("recherche-texte").value'));
        $this->script('document.getElementById("liste-lignes").setAttribute("data-controller", "liste")');

        $this->attendreLignes(self::PAR_DEFAUT);
        $this->attendre(fn (): bool => true === $this->script('return document.getElementById("effacer-recherche").hidden'), '« Effacer la recherche » est encore affiché.');
        self::assertFalse($this->visible('#compte-lignes'));
        self::assertStringEndsWith('/', $this->navigateur->getCurrentURL());
        self::assertStringNotContainsString('q=', $this->navigateur->getCurrentURL());
    }

    #[DataProvider('boutonsDeLaListe')]
    #[TestDox('RG-71 / RG-75 (C9) — « Rétablir l\'ordre par défaut » et « Effacer la recherche » se comportent comme des boutons : Tab les atteint, Entrée et Espace les activent, sans faire défiler la page')]
    public function testRG71RG75BoutonsAuClavier(string $adresse, string $bouton, string $touche, string $attendu): void
    {
        $this->portefeuille();
        $this->ecran(900, 250);
        $this->navigateur->request('GET', $adresse);
        $this->attendreFrisePortefeuille();
        $this->champ()->click();
        $this->pilote()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);
        self::assertSame(substr($bouton, 1), $this->elementActif(), 'Tab atteint le bouton.');
        $defilement = $this->script('return window.scrollY');

        $this->pilote()->switchTo()->activeElement()->sendKeys('Space' === $touche ? WebDriverKeys::SPACE : WebDriverKeys::ENTER);

        if ('#retablir-ordre' === $bouton) {
            $this->attendreLignes(self::PAR_DEFAUT);
            self::assertSame('instrument', $this->colonneActive(), 'RG-71 : la sélection passe sur l\'en-tête « Instrument ».');
            self::assertSame($attendu, $this->script('return window.location.pathname + window.location.search'));
        } else {
            $this->attendreLignes([self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE]);
            self::assertSame('recherche-texte', $this->elementActif());
            self::assertSame('', $this->script('return document.getElementById("recherche-texte").value'));
            self::assertSame($attendu, $this->script('return window.location.pathname + window.location.search'));
        }
        self::assertSame($defilement, $this->script('return window.scrollY'), 'La page ne défile pas.');
        self::assertSame('button', $this->script('return document.getElementById("'.substr($bouton, 1).'").getAttribute("role")'), 'Annoncé comme un bouton.');
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function boutonsDeLaListe(): iterable
    {
        yield 'Rétablir, Entrée' => ['/?tri=gain.desc', '#retablir-ordre', 'Enter', '/'];
        yield 'Rétablir, Espace' => ['/?tri=gain.desc', '#retablir-ordre', 'Space', '/'];
        yield 'Effacer, Entrée' => ['/?tri=gain.desc&q=fr00', '#effacer-recherche', 'Enter', '/?tri=gain.desc'];
        yield 'Effacer, Espace' => ['/?tri=gain.desc&q=fr00', '#effacer-recherche', 'Space', '/?tri=gain.desc'];
    }

    #[TestDox('RG-71 / RG-75 (R-c) — Sans JavaScript, « Rétablir » et « Effacer la recherche » restent des liens : pas annoncés comme des boutons (Espace ne les activerait pas)')]
    public function testRG71RG75SansJavaScriptPasDeRoleBouton(): void
    {
        $this->portefeuille();
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => true]);
        $this->navigateur->request('GET', '/?tri=gain.desc&q=fr00');

        self::assertNull($this->script('return document.getElementById("retablir-ordre").getAttribute("role")'));
        self::assertNull($this->script('return document.getElementById("effacer-recherche").getAttribute("role")'));
    }

    #[TestDox('RG-71 / RG-75 (R-d) — Espace enfoncé sur une autre cible puis relâché sur « Rétablir » ou « Effacer » : rien ne s\'active ; enfoncé et relâché sur la même cible : un seul clic')]
    public function testRG71RG75EspaceRelacheSurUneAutreCible(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/?tri=gain.desc&q=fr00');
        $this->attendreLignes([self::SANOFI, self::LVMH, self::AIR_LIQUIDE]);
        $this->script('window.__clics = 0; document.addEventListener("click", () => { window.__clics++; }, true);');

        $touche = static fn (string $type, string $id): string => 'document.getElementById("'.$id.'").dispatchEvent(new KeyboardEvent("'.$type.'", {key: " ", bubbles: true, cancelable: true}));';
        $this->script($touche('keyup', 'retablir-ordre'));
        $this->script($touche('keydown', 'effacer-recherche').$touche('keyup', 'retablir-ordre'));
        usleep(300_000);
        self::assertSame(0, $this->script('return window.__clics'), 'Le relâchement sur une autre cible n\'active rien.');

        $this->script($touche('keydown', 'retablir-ordre').$touche('keyup', 'retablir-ordre'));
        $this->attendre(fn (): bool => true === $this->script('return window.__clics === 1'), 'Espace enfoncé puis relâché sur « Rétablir » ne l\'a pas activé.');
        self::assertSame('/?q=fr00', $this->script('return location.pathname + location.search'));
    }

    #[TestDox('RG-71 / RG-75 (R-d) — Espace enfoncé sur « Rétablir », focus perdu pendant l\'appui (Tab), relâchement plus tard sur « Rétablir » : rien ne s\'active')]
    public function testRG71RG75EspaceOublieAvecLeFocus(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/?tri=gain.desc&q=fr00');
        $this->attendreLignes([self::SANOFI, self::LVMH, self::AIR_LIQUIDE]);
        $this->script('window.__clics = 0; document.addEventListener("click", () => { window.__clics++; }, true);');

        // Vraies touches : Espace enfoncé sur « Rétablir », Tab (le focus part), retour par Maj+Tab, puis Espace relâché.
        $this->script('document.getElementById("retablir-ordre").focus();');
        $clavier = $this->pilote()->getKeyboard();
        $clavier->pressKey(WebDriverKeys::SPACE);
        $clavier->sendKeys(WebDriverKeys::TAB);
        self::assertNotSame('retablir-ordre', $this->script('return document.activeElement.id'), 'Tab a fait perdre le focus à « Rétablir ».');
        $clavier->pressKey(WebDriverKeys::SHIFT);
        $clavier->sendKeys(WebDriverKeys::TAB);
        $clavier->releaseKey(WebDriverKeys::SHIFT);
        self::assertSame('retablir-ordre', $this->script('return document.activeElement.id'), 'Maj+Tab a rendu le focus à « Rétablir ».');
        $clavier->releaseKey(WebDriverKeys::SPACE);
        usleep(300_000);

        self::assertSame(0, $this->script('return window.__clics'), 'Le relâchement après la perte du focus n\'active rien.');
    }

    #[TestDox('RG-73 (C1) — Entrée dans le champ sans JavaScript : le formulaire est soumis par le bouton par défaut, adresse « tri=… & q=… », lignes filtrées, tri conservé')]
    public function testRG73EntreeSansJavaScript(): void
    {
        $this->portefeuille();
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => true]);
        $this->navigateur->request('GET', '/?tri=gain.desc');
        $champ = $this->champ();
        $champ->click();
        $champ->sendKeys('fr00');

        $champ->sendKeys(WebDriverKeys::ENTER);

        $this->attendre(fn (): bool => str_contains($this->navigateur->getCurrentURL(), 'q=fr00'), 'La page n\'a pas été rechargée.');
        self::assertStringContainsString('tri=gain.desc', $this->navigateur->getCurrentURL());
        self::assertSame([self::SANOFI, self::LVMH, self::AIR_LIQUIDE], $this->lignesSansScript());
        self::assertSame('descending', $this->pilote()->findElement(WebDriverBy::cssSelector('th[aria-sort]'))->getAttribute('aria-sort'));
        self::assertSame('fr00', $this->champ()->getAttribute('value'));
    }

    #[TestDox('RG-69 / RG-72 — Sans JavaScript : un clic sur un en-tête envoie le formulaire, le serveur trie et signale le tri ; lignes écartées par la recherche masquées')]
    public function testRG69TriSansJavaScript(): void
    {
        $this->portefeuille();
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => true]);
        $this->navigateur->request('GET', '/?q=fr00');
        self::assertSame([self::LVMH, self::AIR_LIQUIDE, self::SANOFI], $this->lignesSansScript());

        $this->cliquer('th button[data-colonne=gain]');

        $this->attendre(fn (): bool => str_contains($this->navigateur->getCurrentURL(), 'tri=gain.desc'), 'La page n\'a pas été rechargée.');
        self::assertStringContainsString('q=fr00', $this->navigateur->getCurrentURL());
        self::assertSame([self::SANOFI, self::LVMH, self::AIR_LIQUIDE], $this->lignesSansScript());
        self::assertSame('descending', $this->pilote()->findElement(WebDriverBy::cssSelector('th[aria-sort]'))->getAttribute('aria-sort'));
    }

    #[TestDox('RG-71 — Après « Rétablir l\'ordre par défaut » : sélection clavier sur l\'en-tête « Instrument » (non signalé comme trié), sur le champ de recherche si le tableau est masqué ; adresse sans paramètre vide')]
    public function testRG71FocusApresRetablir(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/?tri=gain.desc&q=fr00');

        $this->cliquer('#retablir-ordre');

        $this->attendreLignes([self::LVMH, self::AIR_LIQUIDE, self::SANOFI]);
        self::assertSame('instrument', $this->colonneActive());
        self::assertSame(0, $this->script('return document.querySelectorAll("th[aria-sort]").length'));
        self::assertStringEndsWith('/?q=fr00', $this->navigateur->getCurrentURL());

        $this->navigateur->request('GET', '/?tri=gain.desc&q=airbus');
        $this->cliquer('#retablir-ordre');

        $this->attendre(fn (): bool => !$this->visible('#retablir-ordre'), 'Rétablir a été utilisé.');
        self::assertSame('recherche-texte', $this->elementActif(), 'Tableau masqué : la sélection passe sur le champ.');
        self::assertTrue($this->visible('#aucun-resultat'));
        self::assertSame('Aucune ligne ne correspond à votre recherche.', $this->texte('#aucun-resultat'));
    }

    #[TestDox('RG-78 — Recherche après une actualisation : le message et les avertissements restent affichés, à l\'identique, sans doublon ni réannonce, pendant la recherche, un tri, l\'absence de résultat, l\'effacement et « Rétablir »')]
    public function testRG78MessagePendantRechercheEtTris(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $messages = $this->actualiser();
        self::assertStringContainsString('Cours indisponible pour NVIDIA Corp. : dernier cours connu du 28/11/2026 conservé.', implode(' ', $messages));
        self::assertSame(0, $this->script('return document.querySelectorAll("#messages [aria-live], #messages [role], #messages[aria-live], #messages[role]").length'), 'Le message n\'est pas une zone annoncée de nouveau.');

        $requetes = $this->requetes();
        $this->champ()->click();
        $this->champ()->sendKeys('nv');
        $this->attendreLignes([self::NVIDIA]);
        self::assertSame($messages, $this->messages(), 'Pendant la recherche.');

        $this->cliquer('th button[data-colonne=gain]');
        $this->attendre(fn (): bool => 1 === $this->script('return document.querySelectorAll("th[aria-sort]").length'));
        self::assertSame($messages, $this->messages(), 'Pendant un tri.');

        $this->champ()->sendKeys('zzz');
        $this->attendre(fn (): bool => $this->visible('#aucun-resultat'), 'Aucun résultat.');
        self::assertSame($messages, $this->messages(), 'Sans résultat.');
        self::assertTrue($this->script('return (document.getElementById("messages").compareDocumentPosition(document.getElementById("aucun-resultat")) & Node.DOCUMENT_POSITION_FOLLOWING) > 0'), 'Le message reste au-dessus de « Aucune ligne ne correspond à votre recherche. »');

        $this->cliquer('#effacer-recherche');
        $this->attendreLignes([self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE]);
        self::assertSame($messages, $this->messages(), 'Après « Effacer la recherche ».');

        $this->cliquer('#retablir-ordre');
        $this->attendreLignes(self::PAR_DEFAUT);
        self::assertSame($messages, $this->messages(), 'Après « Rétablir l\'ordre par défaut ».');
        $this->attendre(fn (): bool => !str_contains($this->texte('#annonce-liste'), 'Cours'), 'Le message n\'est pas annoncé de nouveau.');
        self::assertSame($requetes, $this->requetes(), "Aucune requête pendant ces actions : le message n'a jamais été remplacé par le serveur.");
    }

    #[TestDox('RG-78 / RG-79 — Le message disparaît au rechargement et par le lien « Lignes » ; il reste si une ligne est ouverte (panneau par-dessus la liste) puis refermée par « Précédent »')]
    public function testRG78DisparitionDuMessage(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');

        $this->actualiser();
        $this->recharger();
        $this->attendre(fn (): bool => [] === $this->messages(), 'Rechargement : message encore affiché.');

        $this->actualiser();
        $this->champ()->click();
        $this->champ()->sendKeys('nv');
        $this->attendreLignes([self::NVIDIA]);
        $this->cliquer('#menu-lignes');
        $this->attendreLignes(self::PAR_DEFAUT);
        $this->attendreFinDesEnvois();
        self::assertSame([], $this->messages(), 'Lien « Lignes » : le message a disparu.');

        $this->actualiser();
        $this->champ()->click();
        $this->champ()->sendKeys('nv');
        $this->attendreLignes([self::NVIDIA]);
        $this->cliquer('tr.ligne td.instrument a');
        $this->attendre(fn (): bool => str_contains($this->navigateur->getCurrentURL(), '/ligne/'), 'Panneau de la ligne.');
        $this->pilote()->navigate()->back();
        $this->attendreLignes([self::NVIDIA]);
        $this->attendreFinDesEnvois();
        self::assertNotSame([], $this->messages(), 'Ligne puis « Précédent » : la liste n\'a pas été quittée, le message est toujours là (RG-79).');
        self::assertSame('nv', $this->script('return document.getElementById("recherche-texte").value'));
    }

    #[TestDox('RG-78 — Message « Cette ligne n\'existe plus » (RG-37) : même comportement que le message d\'une action')]
    public function testRG78MessageLigneInexistante(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/ligne/999999');
        $this->attendre(fn (): bool => ['Cette ligne n\'existe plus. Consultez la liste des lignes.'] === $this->messages(), 'Message RG-37 absent.');

        $this->champ()->click();
        $this->champ()->sendKeys('sanofi');

        $this->attendreLignes([self::SANOFI]);
        self::assertSame(['Cette ligne n\'existe plus. Consultez la liste des lignes.'], $this->messages());
    }

    #[TestDox('RG-78 — Compte rendu d\'import, y compris « déjà présente(s) ignorée(s) » : il reste affiché pendant la recherche')]
    public function testRG78CompteRenduDImport(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');

        foreach (['importée(s), 0 déjà', '0 opération(s) importée(s), 9 déjà présente(s) ignorée(s)'] as $attendu) {
            $this->cliquerOuvreur('button.importer');
            $this->attendreBoiteOuverte();
            $this->choisirFichier($this->exportEuros());
            $this->agir();
            $this->attendre(fn (): bool => str_contains(implode(' ', $this->messages()), $attendu), 'Compte rendu « '.$attendu.' » absent.');
            $this->attendreBoiteFermee();
            $this->attendreFinDesEnvois();
            $messages = $this->messages();

            $this->champ()->click();
            $this->champ()->sendKeys('moet');
            $this->attendreLignes([self::LVMH]);
            $this->attendreFinDesEnvois();
            self::assertSame($messages, $this->messages(), 'Pendant la recherche, après l\'import.');
            $this->champ()->sendKeys(WebDriverKeys::ESCAPE);
            $this->attendre(fn (): bool => \count($this->lignes()) > 1, 'La recherche n’est pas effacée.');
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function themes(): iterable
    {
        yield 'RG-68 — thème clair' => ['light'];
        yield 'RG-68 — thème sombre' => ['dark'];
    }

    #[DataProvider('themes')]
    #[TestDox('RG-68 — Champ, texte d\'exemple, flèche et en-têtes triables, nombre de lignes, boutons et message d\'absence de résultat : 4,5 pour 1 dans les deux thèmes')]
    public function testRG68Contrastes(string $theme): void
    {
        $this->portefeuille();
        $this->theme($theme);

        $this->navigateur->request('GET', '/?tri=gain.desc&q=fr00');
        $insuffisants = $this->contrastesInsuffisants([
            '#recherche label', '#recherche-texte', '#effacer-recherche', '#compte-lignes', '#retablir-ordre',
            'th button', 'th[aria-sort] button', 'th[aria-sort] .fleche',
        ]);
        $this->navigateur->request('GET', '/?q=airbus');
        $insuffisants = [...$insuffisants, ...$this->contrastesInsuffisants(['#aucun-resultat', '#effacer-recherche'])];

        $this->navigateur->request('GET', '/');
        $placeholder = $this->script(<<<'JS'
            const luminance = (css) => {
                const [r, g, b] = css.match(/[\d.]+/g).slice(0, 3).map((v) => {
                    const c = Number(v) / 255;
                    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
                });
                return 0.2126 * r + 0.7152 * g + 0.0722 * b;
            };
            const champ = document.getElementById('recherche-texte');
            const [a, b] = [luminance(getComputedStyle(champ, '::placeholder').color), luminance(getComputedStyle(champ).backgroundColor)];
            return {rapport: (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05), opacite: Number(getComputedStyle(champ, '::placeholder').opacity)};
            JS);
        self::assertIsArray($placeholder);
        self::assertEqualsWithDelta(1.0, $placeholder['opacite'], 0.001, 'Le texte d\'exemple n\'est pas estompé.');
        self::assertGreaterThanOrEqual(4.5, $placeholder['rapport'], 'Texte d\'exemple du champ (thème '.$theme.').');

        $this->navigateur->request('GET', '/?tri=gain.desc&q=fr00');
        $insuffisants = [...$insuffisants, ...$this->contrastesInsuffisantsAuSurvol(['th button[data-colonne=instrument]', '#retablir-ordre', '#effacer-recherche'])];

        self::assertSame([], $insuffisants, 'Contrastes inférieurs à 4,5 pour 1 (thème '.$theme.').');
    }

    private function portefeuille(): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'tri-recherche.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $sanofi = F::ligne('Sanofi', self::SANOFI, '95', '2026-11-30');
        $lvmh = F::ligne('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH, '396.75', '2026-12-01');
        $nvidia = F::ligne('NVIDIA Corp.', self::NVIDIA, '150', '2026-11-28');
        $air = F::ligne('Air Liquide SA', self::AIR_LIQUIDE);
        $operations = [
            F::transfert($sanofi, '2021-01-05', '30', '-2400.00', $import),
            F::dividende($sanofi, '2022-05-10', '100.80', $import),
            F::vente($sanofi, '2024-03-01', '30', '2696.50', $import),
            F::achat($lvmh, '2026-06-01', '2', '-1300.00', $import),
            F::achat($nvidia, '2023-01-10', '5', '-925.30', $import),
            F::achat($air, '2024-02-10', '8', '-1000.00', $import),
        ];
        foreach ([$import, $sanofi, $lvmh, $nvidia, $air, ...$operations] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
    }

    /**
     * Textes des messages affichés au-dessus de la liste.
     *
     * @return list<string>
     */
    private function messages(): array
    {
        $messages = $this->script('return [...document.querySelectorAll("#messages .message")].map((m) => m.textContent.trim())');

        return \is_array($messages) ? array_values(array_map(static fn (mixed $m): string => \is_string($m) ? $m : '', $messages)) : [];
    }

    /**
     * « Actualiser les cours » : attend le message de l'action et la fin de la visite ; renvoie les messages affichés.
     *
     * @return list<string>
     */
    private function actualiser(): array
    {
        $this->cliquer('#formulaire-actualisation button');
        $this->attendre(fn (): bool => [] !== $this->messages(), 'Aucun message après « Actualiser les cours ».');
        $this->attendreFinDesEnvois();

        return $this->messages();
    }

    /**
     * Lignes affichées (celles que la recherche écarte sont masquées), JavaScript de la page coupé.
     *
     * @return list<string>
     */
    private function lignesSansScript(): array
    {
        return array_values(array_map(
            static fn (WebDriverElement $tr): string => (string) $tr->getAttribute('data-isin'),
            array_filter($this->pilote()->findElements(WebDriverBy::cssSelector('tr.ligne')), static fn (WebDriverElement $tr): bool => $tr->isDisplayed()),
        ));
    }

    /**
     * Tout ce que la page a demandé au réseau depuis son chargement (documents, fetch de Turbo, scripts…).
     */
    private function requetes(): mixed
    {
        return $this->script('return performance.getEntriesByType("resource").length + performance.getEntriesByType("navigation").length');
    }

    /**
     * Rechargement complet de la page : attend que la page remplacée ait disparu.
     */
    private function recharger(): void
    {
        $this->script('window.__avantRechargement = true');
        $this->pilote()->navigate()->refresh();
        $this->attendre(fn (): bool => null === $this->script('return window.__avantRechargement ?? null'), 'La page n\'a pas été rechargée.');
    }

    /**
     * L'élément est affiché (ni « hidden », ni masqué par un parent).
     */
    private function visible(string $selecteur): bool
    {
        return true === $this->script(\sprintf('return document.querySelector(%s)?.checkVisibility() ?? false', json_encode($selecteur, \JSON_THROW_ON_ERROR)));
    }

    /**
     * Ce que montre la liste : lignes (toutes, dans l'ordre de la page, avec leur masquage), en-têtes, nombre, boutons, liens et adresses des actions.
     *
     * @return array<mixed>
     */
    private function affichage(): array
    {
        $affichage = $this->script(<<<'JS'
            const adresse = new URL(window.location.href);
            const etat = (selecteur) => { const e = document.querySelector(selecteur); return e ? { masque: e.hidden, visible: e.checkVisibility(), texte: e.textContent.replace(/\s+/g, ' ').trim() } : null; };
            return {
                adresse: adresse.pathname + adresse.search,
                lignes: [...document.querySelectorAll('tr.ligne')].map((tr) => tr.dataset.isin + (tr.hidden ? ' (masquée)' : '')),
                entetes: [...document.querySelectorAll('#lignes thead th')].map((th) => [th.getAttribute('aria-sort'), th.textContent.replace(/\s+/g, ' ').trim(), th.querySelector('button').value, th.querySelector('.fleche')?.getAttribute('aria-hidden') ?? null]),
                champ: document.getElementById('recherche-texte').value,
                defaut: [document.querySelector('#recherche button[hidden]').getAttribute('name'), document.querySelector('#recherche button[hidden]').getAttribute('value')],
                compte: etat('#compte-lignes'),
                retablir: etat('#retablir-ordre'),
                retablirLien: document.getElementById('retablir-ordre').getAttribute('href'),
                effacer: etat('#effacer-recherche'),
                effacerLien: document.getElementById('effacer-recherche').getAttribute('href'),
                aucun: etat('#aucun-resultat'),
                tableau: etat('.tableau-defilant'),
                etat: etat('.recherche-etat') === null ? null : etat('.recherche-etat').visible,
                actualisation: document.getElementById('formulaire-actualisation').getAttribute('action'),
                importer: [...document.querySelectorAll('#ouvrir-import input')].map((i) => i.name + '=' + i.value),
            };
            JS);
        self::assertIsArray($affichage);

        return $affichage;
    }

    /**
     * Recharge l'adresse obtenue par le navigateur : le serveur doit afficher exactement la même liste.
     */
    private function controlerMemeAffichage(string $contexte): void
    {
        $dansLeNavigateur = $this->affichage();
        $this->recharger();

        self::assertSame($dansLeNavigateur, $this->affichage(), 'Après rechargement, même affichage que dans le navigateur : '.$contexte);
    }

    /**
     * Portefeuille de portefeuille() avec trois lignes de plus : noms égaux à la casse et à l'accent près, ligature, tous sans cours (« — »).
     */
    private function portefeuilleAccentue(): void
    {
        $this->portefeuille();
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'accents.xlsx', new \DateTimeImmutable('2026-01-02 10:00:00'));
        $em->persist($import);
        foreach ([['Éco', 'FR0000000001'], ['eco', 'FR0000000002'], ['Œuvre Plus', 'FR0000000003'], ['Straße AG', 'DE0000000004'], ['İstanbul Holding', 'TR0000000005'], ['ΟΔΥΣΣΕΥΣ', 'GR0000000006'], ['L\'Oréal', 'FR0000000007'], ['Æon', 'JP0000000008']] as [$nom, $isin]) {
            $ligne = F::ligne($nom, $isin);
            $em->persist($ligne);
            $em->persist(F::achat($ligne, '2024-02-10', '1', '-100.00', $import));
        }
        $em->flush();
    }

    private function traitBasDeLaDerniereLigne(): mixed
    {
        return $this->script('const lignes = [...document.querySelectorAll("tr.ligne:not([hidden])")]; return getComputedStyle(lignes[lignes.length - 1].querySelector("td")).borderBottomWidth');
    }

    private function attendreAnnonce(string $texte): void
    {
        $this->attendre(fn (): bool => $texte === $this->texte('#annonce-liste'), 'Annonce attendue : '.$texte);
    }

    private function champ(): WebDriverElement
    {
        return $this->pilote()->findElement(WebDriverBy::id('recherche-texte'));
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
     * @param list<string> $isins
     */
    private function attendreLignes(array $isins): void
    {
        $this->attendre(fn (): bool => $this->lignes() === $isins, 'Lignes attendues : '.implode(', ', $isins));
    }

    /**
     * Toute visite et tout envoi de Turbo sont terminés (« aria-busy » retiré de la page) : aucune action du serveur ne court plus.
     */
    private function attendreFinDesEnvois(): void
    {
        $this->attendre(fn (): bool => false === $this->script('return document.querySelector("[aria-busy=true]") !== null'), 'Une requête est encore en cours.');
    }

    private function texte(string $selecteur): string
    {
        $texte = $this->script(\sprintf('return document.querySelector(%s)?.textContent ?? null', json_encode($selecteur, \JSON_THROW_ON_ERROR)));

        return \is_string($texte) ? trim((string) preg_replace('/\s+/u', ' ', $texte)) : '';
    }

    private function colonneActive(): string
    {
        $colonne = $this->script('return document.activeElement.dataset.colonne ?? ""');

        return \is_string($colonne) ? $colonne : '';
    }

    /**
     * @return list<string>
     */
    private function chiffres(): array
    {
        $chiffres = $this->script('return [...document.querySelectorAll("#chiffres-cles .chiffre"), document.getElementById("derniers-cours")].map((e) => e.textContent.replace(/\s+/g, " ").trim())');

        return \is_array($chiffres) ? array_values(array_map(static fn (mixed $c): string => \is_string($c) ? $c : '', $chiffres)) : [];
    }

    private function controlerEtat(string $recherche, string $sens, string $contexte): void
    {
        self::assertSame($recherche, $this->script('return document.getElementById("recherche-texte").value'), 'Recherche conservée : '.$contexte);
        self::assertSame($sens, $this->script('return document.querySelector("th[aria-sort]")?.getAttribute("aria-sort")'), 'Tri conservé : '.$contexte);
    }

    private function ecran(int $largeur, int $hauteur = 800): void
    {
        $this->cdp('Emulation.setDeviceMetricsOverride', ['width' => $largeur, 'height' => $hauteur, 'deviceScaleFactor' => 1, 'mobile' => false]);
    }

    private function pageDefile(): bool
    {
        return true === $this->script('return document.documentElement.scrollWidth > document.documentElement.clientWidth');
    }
}
