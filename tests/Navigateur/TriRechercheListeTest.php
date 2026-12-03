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
 * Tri par colonne et recherche de la liste des lignes dans un vrai Chrome (RG-69 à RG-77) : saisie en direct, clavier,
 * Échap, « Précédent », 360 pixels et contrastes dans les deux thèmes.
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
        $this->attendreFinDesEnvois();
        self::assertSame('1 ligne sur 4', $this->texte('#compte-lignes'));
        $this->attendre(fn (): bool => '1 ligne sur 4' === $this->texte('#annonce-liste'), 'La zone annoncée par les lecteurs d\'écran est mise à jour.');
        self::assertSame('recherche-texte', $this->elementActif(), 'Le champ garde la sélection.');
        self::assertSame('moet', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertStringContainsString('q=moet', $this->navigateur->getCurrentURL());
        self::assertSame($chiffres, $this->chiffres(), 'RG-76 : les chiffres clés ne suivent pas la recherche.');
        self::assertSame($historique, $this->script('return history.length'), 'Une visite « replace » : pas d\'entrée d\'historique.');
        self::assertFalse($this->script('return document.getElementById("effacer-recherche").hidden'));

        $this->champ()->sendKeys(' zzz');

        $this->attendre(fn (): bool => 'Aucune ligne ne correspond à votre recherche.' === $this->texte('#aucun-resultat'), 'Message d\'absence de résultat.');
        $this->attendreFinDesEnvois();
        self::assertSame(0, $this->script('return document.querySelectorAll("#compte-lignes, #lignes").length'));
        $this->attendre(fn (): bool => 'Aucune ligne ne correspond à votre recherche.' === $this->texte('#annonce-liste'), 'Absence de résultat annoncée.');
        self::assertSame($chiffres, $this->chiffres());
        self::assertSame('moet zzz', $this->script('return document.getElementById("recherche-texte").value'));

        $this->cliquer('#effacer-recherche');

        $this->attendreLignes(self::PAR_DEFAUT);
        $this->attendreFinDesEnvois();
        self::assertSame('', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertSame('recherche-texte', $this->elementActif(), 'La sélection revient dans le champ.');
        self::assertSame(0, $this->script('return document.querySelectorAll("#compte-lignes").length'));
        $this->attendre(fn (): bool => '' === $this->texte('#annonce-liste'), 'Annonce effacée.');
    }

    #[TestDox('RG-73 — Texte tapé pendant que le serveur répond (réseau lent) : aucune frappe perdue, la liste finit filtrée sur la saisie complète')]
    public function testRG73FrappesPendantLaReponse(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->ralentirLeReseau(1500);
        $champ = $this->champ();
        $champ->click();

        $champ->sendKeys('fr');
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("[aria-busy=true]") !== null'), 'La requête est partie.');
        $this->champ()->sendKeys('0000 12057');

        $this->attendreLignes([self::SANOFI]);
        $this->attendreFinDesEnvois();
        self::assertSame('fr0000 12057', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertSame('recherche-texte', $this->elementActif());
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
        $this->attendreFinDesEnvois();

        $this->champ()->sendKeys(WebDriverKeys::ESCAPE);

        $this->attendreLignes([self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE]);
        $this->attendreFinDesEnvois();
        self::assertSame('', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertSame('descending', $this->script('return document.querySelector("th[aria-sort]")?.getAttribute("aria-sort")'), 'Le tri est conservé.');
        self::assertSame('recherche-texte', $this->elementActif());

        $this->champ()->sendKeys('sanofi');
        $this->attendreLignes([self::SANOFI]);
        $this->attendreFinDesEnvois();
        $this->champ()->sendKeys(str_repeat(WebDriverKeys::BACKSPACE, 6));

        $this->attendreLignes([self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE]);
        $this->attendreFinDesEnvois();
        self::assertSame(0, $this->script('return document.querySelectorAll("#compte-lignes").length'));
        self::assertTrue($this->script('return document.getElementById("effacer-recherche").hidden'));
    }

    #[TestDox('RG-72 — Au clavier : Tab atteint chaque en-tête, Entrée puis Espace trient, la sélection reste sur l\'en-tête et sa flèche est affichée')]
    public function testRG72Clavier(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->champ()->click();

        foreach (['instrument', 'quantite', 'investi', 'percu', 'valeur'] as $colonne) {
            $this->pilote()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);
            self::assertSame($colonne, $this->colonneActive(), 'Tab atteint l\'en-tête « '.$colonne.' ».');
        }

        $this->pilote()->switchTo()->activeElement()->sendKeys(WebDriverKeys::ENTER);

        $this->attendre(fn (): bool => 'descending' === $this->script('return document.querySelector("th[aria-sort]")?.getAttribute("aria-sort")'), 'Tri par Entrée.');
        $this->attendreFinDesEnvois();
        self::assertSame([self::LVMH, self::NVIDIA, self::AIR_LIQUIDE, self::SANOFI], $this->lignes());
        self::assertSame('valeur', $this->colonneActive(), 'La sélection clavier reste sur l\'en-tête.');
        self::assertSame('▼', $this->texte('th[aria-sort] .fleche'));

        $this->pilote()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);
        self::assertSame('gain', $this->colonneActive());
        $this->pilote()->switchTo()->activeElement()->sendKeys(WebDriverKeys::SPACE);

        $this->attendre(fn (): bool => 'Gain ▼' === $this->texte('th[aria-sort]'), 'Tri par Espace.');
        $this->attendreFinDesEnvois();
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
        $this->attendreFinDesEnvois();
        self::assertSame('Rétablir l\'ordre par défaut', $this->texte('#retablir-ordre'));

        $this->cliquer('#retablir-ordre');

        $this->attendreLignes([self::LVMH, self::AIR_LIQUIDE, self::SANOFI]);
        $this->attendreFinDesEnvois();
        self::assertSame(0, $this->script('return document.querySelectorAll("#retablir-ordre, th[aria-sort]").length'));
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
        $this->attendreFinDesEnvois();

        $this->pilote()->navigate()->refresh();
        $this->attendreLignes([self::SANOFI, self::LVMH, self::AIR_LIQUIDE]);
        $this->controlerEtat('fr00', 'descending', 'rechargement');

        $this->cliquer('tr.ligne[data-isin="'.self::LVMH.'"] td.instrument a');
        $this->attendre(fn (): bool => str_contains($this->navigateur->getCurrentURL(), '/ligne/'), 'Historique de la ligne.');
        $this->pilote()->navigate()->back();

        $this->attendreLignes([self::SANOFI, self::LVMH, self::AIR_LIQUIDE]);
        $this->attendreFinDesEnvois();
        $this->controlerEtat('fr00', 'descending', 'retour par « Précédent »');

        $this->cliquer('tr.ligne[data-isin="'.self::LVMH.'"] td.instrument a');
        $this->attendre(fn (): bool => str_contains($this->navigateur->getCurrentURL(), '/ligne/'), 'Historique de la ligne.');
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

        $this->cliquer('button.importer');
        $this->attendreBoiteOuverte();
        $action = $this->script('return document.querySelector("#formulaire-import").getAttribute("action")');
        self::assertIsString($action);
        self::assertStringContainsString('tri=gain.desc', $action);
        self::assertStringContainsString('q=fr00', $action);
        $this->echap();
        $this->attendreBoiteFermee();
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
        self::assertTrue($resultat['derniereVisible'], 'L\'en-tête « Performance annualisée » défile avec le tableau.');
        self::assertTrue($resultat['nomVisible'], 'Le nom de l\'instrument reste visible.');
        self::assertTrue($resultat['defile']);
        self::assertSame(0, $resultat['page']);
    }

    #[TestDox('RG-73 (C1) — Entrée dans le champ, JavaScript actif, pendant un tri : la liste est filtrée par Entrée (le délai de saisie est coupé), le tri est conservé, le focus reste dans le champ, aucun paramètre vide dans l\'adresse')]
    public function testRG73EntreeAvecJavaScript(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/?tri=gain.desc');
        $this->script('document.getElementById("liste-lignes").setAttribute("data-liste-delai-value", "600000")');
        $champ = $this->champ();
        $champ->click();
        $champ->sendKeys('fr00');
        self::assertSame(self::PAR_TRI_GAIN, $this->lignes(), 'Le délai est coupé : rien n\'est encore filtré.');

        $champ->sendKeys(WebDriverKeys::ENTER);

        $this->attendreLignes([self::SANOFI, self::LVMH, self::AIR_LIQUIDE]);
        $this->attendreFinDesEnvois();
        self::assertSame('Gain ▼', $this->texte('th[aria-sort]'), 'Le tri par « Gain » est conservé (et non « Instrument »).');
        self::assertSame('recherche-texte', $this->elementActif());
        self::assertSame('fr00', $this->script('return document.getElementById("recherche-texte").value'));
        self::assertStringEndsWith('/?q=fr00&tri=gain.desc', $this->navigateur->getCurrentURL());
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

    #[TestDox('RG-71 — Après « Rétablir l\'ordre par défaut » : sélection clavier sur l\'en-tête « Instrument » (non signalé comme trié), sur le champ de recherche si le tableau est masqué ; adresse sans paramètre vide')]
    public function testRG71FocusApresRetablir(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/?tri=gain.desc&q=fr00');

        $this->cliquer('#retablir-ordre');

        $this->attendreLignes([self::LVMH, self::AIR_LIQUIDE, self::SANOFI]);
        $this->attendreFinDesEnvois();
        self::assertSame('instrument', $this->colonneActive());
        self::assertSame(0, $this->script('return document.querySelectorAll("th[aria-sort]").length'));
        self::assertStringEndsWith('/?q=fr00', $this->navigateur->getCurrentURL());

        $this->navigateur->request('GET', '/?tri=gain.desc&q=airbus');
        $this->cliquer('#retablir-ordre');

        $this->attendre(fn (): bool => 0 === $this->script('return document.querySelectorAll("#retablir-ordre").length'), 'Rétablir a été utilisé.');
        $this->attendreFinDesEnvois();
        self::assertSame('recherche-texte', $this->elementActif(), 'Tableau masqué : la sélection passe sur le champ.');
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

        $this->champ()->click();
        $this->champ()->sendKeys('nv');
        $this->attendreLignes([self::NVIDIA]);
        $this->attendreFinDesEnvois();
        self::assertSame($messages, $this->messages(), 'Pendant la recherche.');

        $this->cliquer('th button[data-colonne=gain]');
        $this->attendre(fn (): bool => 1 === $this->script('return document.querySelectorAll("th[aria-sort]").length'));
        $this->attendreFinDesEnvois();
        self::assertSame($messages, $this->messages(), 'Pendant un tri.');

        $this->champ()->sendKeys('zzz');
        $this->attendre(fn (): bool => '' !== $this->texte('#aucun-resultat'), 'Aucun résultat.');
        $this->attendreFinDesEnvois();
        self::assertSame($messages, $this->messages(), 'Sans résultat.');
        self::assertTrue($this->script('return (document.getElementById("messages").compareDocumentPosition(document.getElementById("aucun-resultat")) & Node.DOCUMENT_POSITION_FOLLOWING) > 0'), 'Le message reste au-dessus de « Aucune ligne ne correspond à votre recherche. »');

        $this->cliquer('#effacer-recherche');
        $this->attendreLignes([self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE]);
        $this->attendreFinDesEnvois();
        self::assertSame($messages, $this->messages(), 'Après « Effacer la recherche ».');

        $this->cliquer('#retablir-ordre');
        $this->attendreLignes(self::PAR_DEFAUT);
        $this->attendreFinDesEnvois();
        self::assertSame($messages, $this->messages(), 'Après « Rétablir l\'ordre par défaut ».');
        $this->attendre(fn (): bool => !str_contains($this->texte('#annonce-liste'), 'Cours'), 'Le message n\'est pas annoncé de nouveau.');
    }

    #[TestDox('RG-78 — Le message disparaît au rechargement, par le lien « Lignes » et en ouvrant une ligne puis « Précédent »')]
    public function testRG78DisparitionDuMessage(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');

        $this->actualiser();
        $this->pilote()->navigate()->refresh();
        $this->attendre(fn (): bool => [] === $this->messages(), 'Rechargement : message encore affiché.');

        $this->actualiser();
        $this->champ()->click();
        $this->champ()->sendKeys('nv');
        $this->attendreLignes([self::NVIDIA]);
        $this->attendreFinDesEnvois();
        $this->cliquer('#menu-lignes');
        $this->attendreLignes(self::PAR_DEFAUT);
        $this->attendreFinDesEnvois();
        self::assertSame([], $this->messages(), 'Lien « Lignes » : le message a disparu.');

        $this->actualiser();
        $this->champ()->click();
        $this->champ()->sendKeys('nv');
        $this->attendreLignes([self::NVIDIA]);
        $this->attendreFinDesEnvois();
        $this->cliquer('tr.ligne td.instrument a');
        $this->attendre(fn (): bool => str_contains($this->navigateur->getCurrentURL(), '/ligne/'), 'Historique de la ligne.');
        $this->pilote()->navigate()->back();
        $this->attendreLignes([self::NVIDIA]);
        $this->attendreFinDesEnvois();
        self::assertSame([], $this->messages(), 'Ligne puis « Précédent » : le message a disparu.');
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
        $this->attendreFinDesEnvois();
        self::assertSame(['Cette ligne n\'existe plus. Consultez la liste des lignes.'], $this->messages());
    }

    #[TestDox('RG-78 — Compte rendu d\'import, y compris « déjà présente(s) ignorée(s) » : il reste affiché pendant la recherche')]
    public function testRG78CompteRenduDImport(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');

        foreach (['importée(s), 0 déjà', '0 opération(s) importée(s), 9 déjà présente(s) ignorée(s)'] as $attendu) {
            $this->cliquer('button.importer');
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
            $this->attendreFinDesEnvois();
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
     * Lignes affichées, lues dans le DOM (JavaScript de la page coupé).
     *
     * @return list<string>
     */
    private function lignesSansScript(): array
    {
        return array_values(array_map(
            static fn (WebDriverElement $tr): string => (string) $tr->getAttribute('data-isin'),
            $this->pilote()->findElements(WebDriverBy::cssSelector('tr.ligne')),
        ));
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
        $isins = $this->script('return [...document.querySelectorAll("tr.ligne")].map((tr) => tr.dataset.isin)');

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
