<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeImport;
use App\Tests\Support\Fabrique as F;
use Facebook\WebDriver\Interactions\WebDriverActions;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverElement;
use Facebook\WebDriver\WebDriverSelect;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpClient\HttpClient;

/**
 * Page « Portefeuille actuel » dans un vrai Chrome : dessin, parts, masquage sans rechargement et mémoire du navigateur, infobulle, thème,
 * rendus de repli (RG-115 à RG-129). Le graphique est lu par l'API publique de Chart.js (jeu de données, infobulle), jamais par ses pixels.
 * Les animations sont réduites par défaut, pour des tests déterministes.
 */
final class PortefeuilleActuelTest extends NavigateurTestCase
{
    private const string LVMH = 'FR0000121014';
    private const string NVIDIA = 'US67066G1040';
    private const string AIR = 'FR0000120073';
    private const string MESSAGE_TOUTES_MASQUEES = 'Toutes les lignes sont masquées. Affichez-en une pour voir la répartition.';
    private const string MESSAGE_INDISPONIBLE = 'Le camembert ne peut pas s\'afficher. Les parts restent indiquées dans la répartition.';
    private const string PAGE_PRETE = 'return document.querySelector("#portefeuille") !== null && !document.querySelector("#portefeuille").classList.contains("portefeuille-attente")';
    private const string MASQUER_AIR = 'localStorage.setItem("portefeuille-masquees", JSON.stringify(["FR0000120073"]))';
    private const string VALEUR_REPRESENTEE = 'return document.querySelector("#valeur-representee strong").textContent';
    private const string BOUTONS_VISIBLES = 'return [...document.querySelectorAll("#repartition button")].filter((b) => !b.hidden).map((b) => b.textContent.trim())';

    /** Valeur relevée sur le graphique « c » de la page par l'API publique de Chart.js. */
    private const string GRAPHIQUE = <<<'JS'
        const terminer = arguments[arguments.length - 1];
        import('chart.js').then(({ Chart }) => {
            const c = Chart.getChart(document.getElementById('camembert'));
            terminer(JSON.stringify(c ? (__EXPRESSION__) : null));
        }).catch(() => terminer('null'));
        JS;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reduireLesAnimations();
    }

    protected function tearDown(): void
    {
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => false]);
        $this->cdp('Emulation.clearDeviceMetricsOverride', []);
        $this->cdp('Emulation.setEmulatedMedia', ['features' => []]);
        $this->cdp('Emulation.setTouchEmulationEnabled', ['enabled' => false]);
        $this->cdp('Network.setBlockedURLs', ['urls' => []]);
        $this->cdp('Network.setCacheDisabled', ['cacheDisabled' => false]);
        parent::tearDown();
    }

    // RG-115, RG-116 — Camembert et parts

    #[TestDox('RG-115 / RG-116 / RG-117 — Trois lignes : une portion par ligne dans l\'ordre de la répartition, la première en haut dans le sens horaire, parts, valeur représentée, couleurs distinctes (CA : Deux lignes représentées)')]
    public function testRG115RG116Camembert(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['NVIDIA Corp.', self::NVIDIA, '600'], ['Air Liquide', self::AIR, '2000']]);

        $this->ouvrirAvecGraphique();

        self::assertSame([200000, 140000, 60000], $this->valeursDuGraphique());
        self::assertSame(['Air Liquide', 'LVMH', 'NVIDIA Corp.'], $this->textesDuGraphique('c.data.labels'));
        self::assertSame([self::AIR, self::LVMH, self::NVIDIA], $this->ordre());
        self::assertSame(['50,0 %', '35,0 %', '15,0 %'], $this->parts());
        self::assertSame('4 000,00 €', $this->texte(self::VALEUR_REPRESENTEE));
        self::assertCount(3, array_unique($this->fonds()));
        $angles = $this->listeGraphique('[c.getDatasetMeta(0).data[0].startAngle, c.getDatasetMeta(0).data[0].endAngle]');
        self::assertEqualsWithDelta(-\M_PI / 2, self::nombre($angles[0]), 0.001, 'La première portion commence en haut.');
        self::assertGreaterThan(self::nombre($angles[0]), self::nombre($angles[1]), 'Sens des aiguilles d\'une montre.');
        self::assertTrue($this->vrai('return document.getElementById("camembert").getAttribute("aria-hidden") === "true"'), 'Le camembert est décrit par la répartition.');
        self::assertSame(['Air Liquide', 'LVMH', 'NVIDIA Corp.'], $this->textes('return [...document.querySelectorAll("#repartition .nom")].map((n) => n.textContent.trim())'));
    }

    /**
     * @param list<string> $valeurs
     */
    #[TestDox('RG-116 — Les parts recalculées dans le navigateur sont celles du serveur (12,25 %, tiers, moins de 0,1 %, 0,00 €, seuil de 5,0 %) : mêmes lignes dans le même ordre, mêmes parts et valeurs')]
    #[DataProvider('jeuxPiegeux')]
    public function testRG116ParitéServeurEtNavigateur(array $valeurs): void
    {
        $lignes = [];
        foreach ($valeurs as $i => $valeur) {
            $lignes[] = ['Ligne '.\sprintf('%02d', $i), \sprintf('FR%010d', $i), $valeur];
        }
        $this->lignes($lignes);

        $this->ouvrirAvecGraphique();

        self::assertSame($this->repartitionDuServeur(), $this->repartitionDuNavigateur());
    }

    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function jeuxPiegeux(): iterable
    {
        yield 'RG-116 — 12,25 % exactement' => [['8775', '1225']];
        yield 'RG-116 — trois lignes égales' => [['100', '100', '100']];
        yield 'RG-116 — moins de 0,1 % et valeur nulle' => [['1000000', '0.01', '0']];
        yield 'RG-116 — seuil d\'écriture sur la portion : 4,96 %' => [['9504', '496']];
        yield 'RG-116 — seuil d\'écriture sur la portion : 4,94 %' => [['9506', '494']];
        yield 'RG-116 — 12,34 % et 12,31 % affichés pareil' => [['1231', '1234', '7535']];
    }

    #[TestDox('RG-116 — Une seule ligne représentée : « 100,0 % » ; valeur nulle avec d\'autres lignes : portion nulle sans infobulle ni bord, ligne présente avec « Masquer »')]
    public function testRG116DisquePleinEtValeurNulle(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400']]);
        $this->ouvrirAvecGraphique();
        self::assertSame(['100,0 %'], $this->parts());

        $this->lignes([['Rien', self::AIR, '0']]);
        $this->ouvrirAvecGraphique();

        self::assertSame(['100,0 %', '0,0 %'], $this->parts());
        self::assertSame([140000, 0], $this->valeursDuGraphique());
        self::assertSame(['Masquer', 'Masquer'], $this->textes(self::BOUTONS_VISIBLES));
        self::assertFalse($this->graphique('c.options.plugins.tooltip.filter({raw: 0})'), 'Aucune infobulle pour une portion nulle.');
        self::assertTrue($this->graphique('c.options.plugins.tooltip.filter({raw: 10})'));
        self::assertSame(0, $this->graphique('c.data.datasets[0].borderWidth({raw: 0})'), 'Pas de bord pour une portion nulle.');
    }

    /**
     * @param list<string> $valeurs
     * @param list<string> $ecrites    parts écrites sur les portions
     * @param list<string> $nonEcrites parts affichées dans la répartition mais pas sur les portions
     */
    #[DataProvider('partsSurLesPortions')]
    #[TestDox('RG-115 / RG-116 — Parts écrites sur les portions : seulement à partir de 5,0 % affiché, « 100,0 % » sur le disque plein (CA : Deux lignes représentées)')]
    public function testRG116PartsEcritesSurLesPortions(array $valeurs, array $ecrites, array $nonEcrites): void
    {
        $lignes = [];
        foreach ($valeurs as $i => $valeur) {
            $lignes[] = ['Ligne '.\sprintf('%02d', $i), \sprintf('FR%010d', $i), $valeur];
        }
        $this->lignes($lignes);
        $this->espionnerLesEtiquettes();

        $this->ouvrirAvecGraphique();

        $ecrits = $this->etiquettesEcrites();
        foreach ($ecrites as $part) {
            self::assertContains($part, $ecrits, $part.' est écrit sur sa portion.');
        }
        foreach ($nonEcrites as $part) {
            self::assertContains($part, $this->parts(), $part.' est dans la répartition.');
            self::assertNotContains($part, $ecrits, $part.' n\'est pas écrit sur sa portion.');
        }
    }

    /**
     * @return iterable<string, array{list<string>, list<string>, list<string>}>
     */
    public static function partsSurLesPortions(): iterable
    {
        yield 'RG-116 — 1 400 € et 600 € : « 70,0 % » et « 30,0 % »' => [['1400', '600'], ['70,0 %', '30,0 %'], []];
        yield 'RG-116 — 4,96 % affiché « 5,0 % » : écrit' => [['9504', '496'], ['5,0 %', '95,0 %'], []];
        yield 'RG-116 — 4,94 % affiché « 4,9 % » : non écrit' => [['9506', '494'], ['95,1 %'], ['4,9 %']];
        yield 'RG-116 — part inférieure à 5,0 % : seulement dans la répartition' => [['9000', '500', '300', '200'], ['90,0 %', '5,0 %'], ['3,0 %', '2,0 %']];
        yield 'RG-115 — une seule ligne : « 100,0 % » écrit sur le disque plein' => [['1400'], ['100,0 %'], []];
    }

    #[TestDox('RG-116 / RG-121 — Après masquage, la part de la ligne masquée n\'est plus écrite et les parts recalculées le sont')]
    public function testRG121EtiquetteDeLaLigneMasqueeDisparait(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['NVIDIA Corp.', self::NVIDIA, '600']]);
        $this->espionnerLesEtiquettes();
        $this->ouvrirAvecGraphique();
        self::assertContains('30,0 %', $this->etiquettesEcrites());

        $this->masquer(self::NVIDIA);
        $this->attendre(fn (): bool => \in_array('100,0 %', $this->etiquettesEcrites(), true), 'La part recalculée n\'est pas écrite.');
        $this->script('window.__etiquettes = []');
        $this->graphique('(c.draw(), 1)');

        self::assertNotContains('30,0 %', $this->etiquettesEcrites());
        self::assertNotContains('70,0 %', $this->etiquettesEcrites());
    }

    // RG-117 — Répartition : couleurs et ordre

    #[TestDox('RG-117 — Onze lignes : la onzième a une couleur différente de la dixième et de la première ; masquer les neuf du milieu ne change aucune couleur ; les lignes masquées vont en bas, par nom puis code ISIN')]
    public function testRG117CouleursStablesEtOrdre(): void
    {
        $lignes = [];
        for ($i = 0; $i < 11; ++$i) {
            $lignes[] = ['Ligne '.\sprintf('%02d', $i), \sprintf('FR%010d', $i), (string) (1000 - $i * 10)];
        }
        $this->lignes($lignes);
        $this->ouvrirAvecGraphique();
        $fonds = $this->fonds();
        self::assertNotSame($fonds[10], $fonds[9]);
        self::assertNotSame($fonds[10], $fonds[0]);

        for ($i = 9; $i >= 1; --$i) {
            $this->masquer(\sprintf('FR%010d', $i));
        }

        self::assertSame($fonds, $this->fonds(), 'Les couleurs sont stables quand on masque d\'autres lignes.');
        self::assertSame(
            ['FR0000000000', 'FR0000000010', 'FR0000000001', 'FR0000000002', 'FR0000000003', 'FR0000000004', 'FR0000000005', 'FR0000000006', 'FR0000000007', 'FR0000000008', 'FR0000000009'],
            $this->ordre(),
        );
    }

    #[TestDox('RG-117 — Douze lignes, de la 2e à la 10e masquées : la 1re et la 11e, toutes deux de la première couleur, deviennent voisines ; aucune couleur ne change')]
    public function testRG117VoisinesDeMemeCouleurApresMasquage(): void
    {
        $lignes = [];
        for ($i = 0; $i < 12; ++$i) {
            $lignes[] = ['Ligne '.\sprintf('%02d', $i), \sprintf('FR%010d', $i), (string) (1000 - $i * 10)];
        }
        $this->lignes($lignes);
        $this->ouvrirAvecGraphique();
        $fonds = $this->fonds();
        self::assertSame($fonds[0], $fonds[10], 'La 1re et la 11e portions ont la première couleur.');

        for ($i = 1; $i <= 9; ++$i) {
            $this->masquer(\sprintf('FR%010d', $i));
        }

        self::assertSame($fonds, $this->fonds(), 'Les couleurs sont inchangées.');
        self::assertSame(['FR0000000000', 'FR0000000010', 'FR0000000011'], \array_slice($this->ordre(), 0, 3), 'La 1re et la 11e sont voisines.');
    }

    // RG-118, RG-121, RG-122 — Masquer et afficher

    #[TestDox('RG-118 / RG-121 / RG-122 — Masquer la plus grosse ligne puis l\'afficher, sans rechargement ni message : parts, valeur représentée et portions recalculées, ligne estompée, bouton « Afficher » (CA : Masquer la plus grosse ligne, Réafficher une ligne)')]
    public function testRG121RG122MasquerEtAfficher(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['NVIDIA Corp.', self::NVIDIA, '600'], ['Air Liquide', self::AIR, '2000']]);
        $this->ouvrirAvecGraphique();
        $this->script('window.__document = "même document"');

        $this->masquer(self::AIR);

        self::assertSame([self::LVMH, self::NVIDIA, self::AIR], $this->ordre());
        self::assertSame(['70,0 %', '30,0 %', ''], $this->parts());
        self::assertSame('2 000,00 €', $this->texte(self::VALEUR_REPRESENTEE));
        self::assertSame([0, 140000, 60000], $this->valeursDuGraphique());
        self::assertSame(['Afficher'], $this->textes('return [...document.querySelectorAll("#repartition li.masquee button")].map((b) => b.textContent.trim())'));
        self::assertSame('2 000,00 €', $this->texte('return document.querySelector("#repartition li.masquee .valeur").textContent'));
        self::assertSame('même document', $this->script('return window.__document'));
        self::assertSame('', $this->messagesDeLaPage());
        self::assertFalse($this->vrai('return document.querySelector("dialog[open]") !== null'));

        $this->afficher(self::AIR);

        self::assertSame([self::AIR, self::LVMH, self::NVIDIA], $this->ordre());
        self::assertSame(['50,0 %', '35,0 %', '15,0 %'], $this->parts());
        self::assertSame([200000, 140000, 60000], $this->valeursDuGraphique());
        self::assertSame('4 000,00 €', $this->texte(self::VALEUR_REPRESENTEE));
    }

    #[TestDox('RG-121 — Masquer l\'avant-dernière ligne : la dernière passe à « 100,0 % » ; masquer la dernière : message de RG-126 à la place du camembert, répartition affichée, valeur « 0,00 € » (CA : Masquer la dernière ligne représentée)')]
    public function testRG121AvantDerniereEtDerniereLigne(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['NVIDIA Corp.', self::NVIDIA, '600']]);
        $this->ouvrirAvecGraphique();

        $this->masquer(self::NVIDIA);
        self::assertSame(['100,0 %', ''], $this->parts());

        $this->masquer(self::LVMH);
        self::assertSame(self::MESSAGE_TOUTES_MASQUEES, $this->texte('return document.querySelector("#message-camembert").textContent'));
        self::assertTrue($this->vrai('return !document.querySelector("#message-camembert").hidden && document.querySelector(".camembert-toile").hidden'));
        self::assertSame(['Afficher', 'Afficher'], $this->textes('return [...document.querySelectorAll("#repartition button")].map((b) => b.textContent.trim())'));
        self::assertSame('0,00 €', $this->texte(self::VALEUR_REPRESENTEE));

        $this->afficher(self::NVIDIA);
        self::assertSame(['100,0 %', ''], $this->parts());
        self::assertTrue($this->vrai('return document.querySelector("#message-camembert").hidden && !document.querySelector(".camembert-toile").hidden'));
        self::assertSame([0, 60000], $this->valeursDuGraphique());
    }

    #[TestDox('RG-119 — Ligne masquée au cours plus ancien : « Cours du <date> » reste sous sa valeur actuelle')]
    public function testRG119CoursDuDUneLigneMasquee(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400', '2026-12-01'], ['NVIDIA Corp.', self::NVIDIA, '600', '2026-11-28']]);
        $this->ouvrirAvecGraphique();
        self::assertSame(['Cours du 28/11/2026'], $this->textes('return [...document.querySelectorAll("#repartition .cours-ancien")].map((c) => c.textContent.trim())'));

        $this->masquer(self::NVIDIA);

        self::assertSame(['Cours du 28/11/2026'], $this->textes('return [...document.querySelectorAll("#repartition li.masquee .cours-ancien")].map((c) => c.textContent.trim())'));
        self::assertSame('600,00 €', $this->texte('return document.querySelector("#repartition li.masquee .valeur").textContent'));
    }

    #[DataProvider('themes')]
    #[TestDox('RG-121 — Ligne masquée : nom et valeur estompés (couleur « discret »), pastille grise ; une ligne non masquée garde le texte normal et la couleur de sa portion')]
    public function testRG121LigneMasqueeEstompee(string $appareil, string $choix): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['NVIDIA Corp.', self::NVIDIA, '600']]);
        $this->theme($appareil);
        if ('' !== $choix) {
            $this->retenirLeChoix($choix);
        }
        $this->ouvrirAvecGraphique();
        $this->masquer(self::NVIDIA);

        $styles = $this->liste(<<<'JS'
            const rgb = (css) => {
                const sonde = document.createElement('span');
                sonde.style.color = css;
                document.body.append(sonde);
                const couleur = getComputedStyle(sonde).color;
                sonde.remove();
                return couleur;
            };
            const racine = getComputedStyle(document.querySelector('#portefeuille'));
            const variable = (nom) => rgb(racine.getPropertyValue(nom).trim());
            const normale = document.querySelector('#repartition li:not(.masquee)');
            const masquee = document.querySelector('#repartition li.masquee');
            const couleur = (li, classe) => getComputedStyle(li.querySelector(classe)).color;
            return [
                couleur(masquee, '.nom') === variable('--discret'),
                couleur(masquee, '.valeur') === variable('--discret'),
                couleur(normale, '.nom') !== variable('--discret'),
                couleur(normale, '.valeur') !== variable('--discret'),
                getComputedStyle(masquee.querySelector('.pastille-couleur')).backgroundColor === variable('--camembert-masquee'),
                getComputedStyle(normale.querySelector('.pastille-couleur')).backgroundColor === variable('--camembert-1'),
            ];
            JS);

        self::assertSame([true, true, true, true, true, true], $styles);
    }

    #[TestDox('RG-121 — Le focus suit le bouton qui change de place et la page garde sa position')]
    public function testRG121FocusEtPositionConserves(): void
    {
        $lignes = [];
        for ($i = 0; $i < 12; ++$i) {
            $lignes[] = ['Ligne '.\sprintf('%02d', $i), \sprintf('FR%010d', $i), (string) (1000 - $i * 10)];
        }
        $this->lignes($lignes);
        $this->cdp('Emulation.setDeviceMetricsOverride', ['width' => 1000, 'height' => 300, 'deviceScaleFactor' => 1, 'mobile' => false]);
        $this->ouvrirAvecGraphique();
        $this->script('window.scrollTo(0, 400)');
        $position = $this->script('return window.scrollY');
        self::assertGreaterThan(0, $position);
        $isin = $this->texte('return [...document.querySelectorAll("#repartition li")].find((li) => { const r = li.querySelector("button").getBoundingClientRect(); return r.top > 0 && r.bottom < innerHeight; }).dataset.isin');

        $this->cliquer(\sprintf('#repartition li[data-isin="%s"] button', $isin));
        $this->attendre(fn (): bool => $this->vrai(\sprintf('return document.querySelector(\'#repartition li[data-isin="%s"]\').classList.contains("masquee")', $isin)));

        self::assertSame($position, $this->script('return window.scrollY'), 'La page garde sa position.');
        self::assertSame($isin, $this->texte('return document.activeElement.closest("li")?.dataset.isin ?? ""'));
        self::assertSame('Afficher', $this->texte('return document.activeElement.textContent.trim()'));
    }

    #[TestDox('RG-121 — Double clic rapide sur « Masquer » : la ligne est masquée une fois, sans erreur, et la ligne qui prend sa place n\'est pas masquée')]
    public function testRG121DoubleClic(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['NVIDIA Corp.', self::NVIDIA, '600'], ['Air Liquide', self::AIR, '2000']]);
        $this->ouvrirAvecGraphique();
        $this->script('window.__erreurs = []; window.addEventListener("error", (e) => window.__erreurs.push(e.message))');

        new WebDriverActions($this->pilote())->doubleClick($this->pilote()->findElement(WebDriverBy::cssSelector('#repartition li[data-isin="'.self::AIR.'"] button')))->perform();
        $this->attendre(fn (): bool => $this->vrai('return document.querySelectorAll("#repartition li.masquee").length > 0'));

        self::assertSame('["'.self::AIR.'"]', $this->texte('return localStorage.getItem("portefeuille-masquees")'));
        self::assertSame(['70,0 %', '30,0 %', ''], $this->parts());
        self::assertSame([], $this->textes('return window.__erreurs'));
    }

    #[DataProvider('preferencesDAnimation')]
    #[TestDox('RG-121 — Passage animé du camembert au masquage ; sans animation si l\'appareil demande de réduire les animations')]
    public function testRG121Animation(bool $reduite, bool $animee): void
    {
        $this->reduireLesAnimations($reduite);
        $this->lignes([['LVMH', self::LVMH, '1400'], ['NVIDIA Corp.', self::NVIDIA, '600']]);
        $this->ouvrirAvecGraphique();
        self::assertSame($animee, $this->graphique('c.options.animation !== false'));

        $this->masquer(self::NVIDIA);

        self::assertSame($animee, $this->graphique('c.options.animation !== false'));
    }

    /**
     * @return iterable<string, array{bool, bool}>
     */
    public static function preferencesDAnimation(): iterable
    {
        yield 'RG-121 — animations réduites : aucune animation' => [true, false];
        yield 'RG-121 — sans préférence : animation active' => [false, true];
    }

    // RG-126 — Aucune ligne représentée

    #[TestDox('RG-126 — Masquer une ligne laisse les lignes à 0,00 € : message dédié, parts « — », valeur « 0,00 € », boutons présents, pas le message des lignes masquées')]
    public function testRG126SommeNulleApresMasquage(): void
    {
        $this->lignes([['Rien', self::LVMH, '0'], ['LVMH', self::NVIDIA, '100']]);
        $this->ouvrirAvecGraphique();

        $this->masquer(self::NVIDIA);

        self::assertSame('Les lignes représentées valent 0,00 € : la répartition ne peut pas être calculée.', $this->texte('return document.querySelector("#message-camembert").textContent'));
        self::assertSame(['—', ''], $this->parts());
        self::assertSame('0,00 €', $this->texte(self::VALEUR_REPRESENTEE));
        self::assertSame(['Masquer', 'Afficher'], $this->textes(self::BOUTONS_VISIBLES));
    }

    #[TestDox('RG-126 — Aucune ligne masquée et aucune valeur actuelle : « Aucune ligne détenue n\'a de valeur actuelle. » ; mélange de lignes masquées et de lignes sans valeur : message des lignes masquées')]
    public function testRG126AucuneValeurEtMelange(): void
    {
        $this->lignes([['LVMH', self::LVMH, null], ['Air Liquide', self::AIR, null]]);
        $this->ouvrirLaPage();
        self::assertSame('Aucune ligne détenue n\'a de valeur actuelle.', $this->texte('return document.querySelector("#message-camembert").textContent'));
        self::assertSame(['—', '—'], $this->parts());

        $this->script(self::MASQUER_AIR);
        $this->ouvrirLaPage();

        self::assertSame(self::MESSAGE_TOUTES_MASQUEES, $this->texte('return document.querySelector("#message-camembert").textContent'));
    }

    // RG-120 — Ligne sans valeur actuelle

    #[TestDox('RG-120 — Ligne sans valeur actuelle masquée auparavant : reste masquée, dans le groupe des masquées, « — », sa mention et « Afficher » ; un clic la rend non masquée, toujours sans portion ni bouton')]
    public function testRG120LigneSansValeurMasquee(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['Air Liquide', self::AIR, null]]);
        $this->ouvrirLaPage();
        self::assertSame(['Masquer'], $this->textes(self::BOUTONS_VISIBLES), 'Pas de bouton sur une ligne sans valeur actuelle.');
        $this->script(self::MASQUER_AIR);
        $this->ouvrirAvecGraphique();

        self::assertSame(['Masquer', 'Afficher'], $this->textes(self::BOUTONS_VISIBLES));
        self::assertSame('—', $this->texte('return document.querySelector("#repartition li.masquee .valeur").textContent'));
        self::assertSame('Non représentée : aucun cours connu.', $this->texte('return document.querySelector("#repartition li.masquee .non-representee").textContent'));

        $this->afficher(self::AIR);

        self::assertSame([self::LVMH, self::AIR], $this->ordre());
        self::assertSame(['100,0 %', '—'], $this->parts());
        self::assertSame([140000], $this->valeursDuGraphique());
        self::assertSame(['Masquer'], $this->textes(self::BOUTONS_VISIBLES), 'Toujours pas de bouton sur la ligne sans valeur actuelle.');
    }

    #[TestDox('RG-120 — La ligne retrouve un cours après « Actualiser les cours » : elle est représentée, sauf si elle est masquée')]
    public function testRG120LigneQuiRetrouveUnCours(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['Air Liquide', self::AIR, null]]);
        $this->ouvrirAvecGraphique();
        self::assertSame(['100,0 %', '—'], $this->parts());
        $this->script(self::MASQUER_AIR);

        $this->donnerUnCours(self::AIR, '600');
        $this->ouvrirAvecGraphique();
        self::assertSame(['100,0 %', ''], $this->parts(), 'Masquée : retrouve son cours mais reste hors du camembert.');
        self::assertSame([140000, 0], $this->valeursDuGraphique());

        $this->script('localStorage.clear()');
        $this->ouvrirAvecGraphique();
        self::assertSame(['70,0 %', '30,0 %'], $this->parts());
    }

    // RG-123 — Masquage retenu

    #[TestDox('RG-123 — Rechargement : mêmes lignes masquées, et la ligne masquée n\'est jamais dessinée dans le camembert, même brièvement (CA : Visite suivante)')]
    public function testRG123MasquagePersistantSansDessin(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['NVIDIA Corp.', self::NVIDIA, '600'], ['Air Liquide', self::AIR, '2000']]);
        $this->ouvrirAvecGraphique();
        $this->masquer(self::AIR);

        // Chaque arc dessiné est noté : Air Liquide (50 % avant masquage, un demi-cercle) ne doit jamais apparaître.
        $this->injecterAvantChargement('window.__arcs = []; const arc = CanvasRenderingContext2D.prototype.arc; CanvasRenderingContext2D.prototype.arc = function (x, y, r, debut, fin, ...suite) { window.__arcs.push(Math.abs(fin - debut)); return arc.call(this, x, y, r, debut, fin, ...suite); };');
        $this->ouvrirAvecGraphique();

        self::assertSame([self::LVMH, self::NVIDIA, self::AIR], $this->ordre());
        self::assertSame(['70,0 %', '30,0 %', ''], $this->parts());
        self::assertSame([0, 140000, 60000], $this->valeursDuGraphique());
        $arcs = $this->liste('return window.__arcs');
        self::assertNotEmpty($arcs, 'Le camembert a été dessiné.');
        foreach (array_filter($arcs, is_numeric(...)) as $angle) {
            self::assertGreaterThan(0.01, abs(self::nombre($angle) - \M_PI), 'Air Liquide n\'a jamais été dessinée.');
        }
    }

    #[TestDox('RG-123 — Autre navigateur, données effacées : aucune ligne masquée par défaut ; un masquage fait dans un autre onglet apparaît au rechargement (CA : Autre appareil)')]
    public function testRG123AutreAppareilEtDeuxOnglets(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['Air Liquide', self::AIR, '2000']]);
        $this->ouvrirAvecGraphique();
        self::assertSame(['58,8 %', '41,2 %'], $this->parts(), 'Rien n\'est masqué par défaut.');
        $premier = $this->pilote()->getWindowHandle();

        $this->script('window.open(location.href)');
        $this->attendre(fn (): bool => 2 === \count($this->pilote()->getWindowHandles()));
        $this->pilote()->switchTo()->window($this->autreFenetre($premier));
        $this->attendre(fn (): bool => $this->vrai(self::PAGE_PRETE));
        $this->masquer(self::AIR);

        $this->pilote()->switchTo()->window($premier);
        self::assertSame(['58,8 %', '41,2 %'], $this->parts(), 'L\'autre onglet n\'est pas modifié avant son rechargement.');
        $this->ouvrirAvecGraphique();
        self::assertSame(['100,0 %', ''], $this->parts());

        $this->script('localStorage.clear()');
        $this->ouvrirAvecGraphique();
        self::assertSame(['58,8 %', '41,2 %'], $this->parts(), 'Données du navigateur effacées : toutes les lignes réapparaissent.');
    }

    #[TestDox('RG-123 — Stockage refusé : le masquage fonctionne pendant la visite, est oublié au rechargement, sans message')]
    public function testRG123StockageRefuse(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['Air Liquide', self::AIR, '2000']]);
        $this->injecterAvantChargement('Storage.prototype.getItem = function () { throw new DOMException("refusé", "SecurityError"); }; Storage.prototype.setItem = function () { throw new DOMException("refusé", "SecurityError"); };');
        $this->ouvrirAvecGraphique();

        $this->masquer(self::AIR);

        self::assertSame(['100,0 %', ''], $this->parts());
        self::assertSame('', $this->messagesDeLaPage());
        $this->ouvrirAvecGraphique();
        self::assertSame(['58,8 %', '41,2 %'], $this->parts());
    }

    #[TestDox('RG-123 — Ligne masquée puis soldée (vente totale), puis de nouveau détenue (rachat) : elle réapparaît masquée')]
    public function testRG123LigneSoldeeEtDeNouveauDetenue(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['Air Liquide', self::AIR, '2000']]);
        $this->ouvrirAvecGraphique();
        $this->masquer(self::AIR);

        $this->operationSurLaLigne(self::AIR, 'vente');
        $this->ouvrirAvecGraphique();
        self::assertSame([self::LVMH], $this->ordre(), 'Soldée, la ligne n\'est plus sur la page.');
        self::assertSame(['100,0 %'], $this->parts());

        $this->operationSurLaLigne(self::AIR, 'achat');
        $this->ouvrirAvecGraphique();

        self::assertSame([self::LVMH, self::AIR], $this->ordre());
        self::assertSame(['100,0 %', ''], $this->parts());
        self::assertSame([0, 140000], $this->valeursDuGraphique());
        self::assertSame(['Afficher'], $this->textes('return [...document.querySelectorAll("#repartition li.masquee button")].map((b) => b.textContent.trim())'));
    }

    #[TestDox('RG-123 — Code ISIN masqué sans ligne : sans effet et conservé ; ligne supprimée puis réimportée : elle reste masquée')]
    public function testRG123IsinOrphelinEtLigneRevenue(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['Air Liquide', self::AIR, '2000']]);
        $this->ouvrirAvecGraphique();
        $this->masquer(self::AIR);

        // Supprimée avec son dernier import : la page ne la montre plus, le navigateur garde son code ISIN.
        $this->supprimerLigne(self::AIR);
        $this->ouvrirAvecGraphique();
        self::assertSame([self::LVMH], $this->ordre());
        self::assertSame(['100,0 %'], $this->parts());
        $this->masquer(self::LVMH);
        $this->afficher(self::LVMH);
        self::assertSame('["'.self::AIR.'"]', $this->texte('return localStorage.getItem("portefeuille-masquees")'));

        // Réimportée : même code ISIN, elle reste masquée.
        $this->lignes([['Air Liquide', self::AIR, '2000']]);
        $this->ouvrirAvecGraphique();
        self::assertSame([self::LVMH, self::AIR], $this->ordre());
        self::assertSame(['100,0 %', ''], $this->parts());
    }

    // RG-124 — Masquage limité à la page

    #[TestDox('RG-124 — Après un masquage, la liste des lignes garde la ligne et le chiffre clé « Valeur actuelle » inclut sa valeur (CA : Chiffres clés après un masquage)')]
    public function testRG124ListeInchangee(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['Air Liquide', self::AIR, '2000']]);
        $this->ouvrirAvecGraphique();
        $this->masquer(self::AIR);

        $this->navigateur->request('GET', '/');

        self::assertSame('3 400,00 €', $this->texte('return document.querySelector("#chiffre-valeur-actuelle dd").textContent'));
        self::assertSame(2, $this->script('return document.querySelectorAll("tr.ligne").length'));
        self::assertTrue($this->vrai('return document.querySelector("tr.ligne[data-isin=\"'.self::AIR.'\"]") !== null'));
    }

    // RG-127 — Camembert indisponible, RG-128 — Sans JavaScript

    #[DataProvider('pannesDeDessin')]
    #[TestDox('RG-127 — Chart.js bloqué, ou contexte de dessin indisponible : le message remplace le camembert, la répartition, la valeur représentée et les boutons fonctionnent (CA : Dessin impossible)')]
    public function testRG127CamembertIndisponible(string $panne): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['NVIDIA Corp.', self::NVIDIA, '600'], ['Air Liquide', self::AIR, '2000']]);
        if ('bloque' === $panne) {
            $this->cdp('Network.enable', []);
            $this->cdp('Network.setCacheDisabled', ['cacheDisabled' => true]);
            $this->cdp('Network.setBlockedURLs', ['urls' => ['*chart.js*']]);
        } else {
            $this->injecterAvantChargement('HTMLCanvasElement.prototype.getContext = function () { return null; };');
        }

        $this->ouvrirLaPage();
        $this->attendre(fn (): bool => $this->vrai('return !document.querySelector("#camembert-indisponible").hidden'), 'Le message de RG-127 n\'est pas affiché.');

        self::assertSame(self::MESSAGE_INDISPONIBLE, $this->texte('return document.querySelector("#camembert-indisponible").textContent'));
        self::assertTrue($this->vrai('return document.querySelector(".camembert-toile").hidden && document.querySelector("#message-camembert").hidden'));
        self::assertSame(['50,0 %', '35,0 %', '15,0 %'], $this->parts());

        $this->masquer(self::AIR);

        self::assertSame(['70,0 %', '30,0 %', ''], $this->parts());
        self::assertSame('2 000,00 €', $this->texte(self::VALEUR_REPRESENTEE));
        self::assertTrue($this->vrai('return !document.querySelector("#camembert-indisponible").hidden'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function pannesDeDessin(): iterable
    {
        yield 'RG-127 — bibliothèque de graphiques non chargée' => ['bloque'];
        yield 'RG-127 — contexte de dessin indisponible' => ['contexte'];
    }

    #[TestDox('RG-127 — Camembert indisponible et aucune ligne représentée : message de RG-126, pas celui de RG-127')]
    public function testRG127PuisRG126(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400']]);
        $this->injecterAvantChargement('HTMLCanvasElement.prototype.getContext = function () { return null; };');
        $this->script('localStorage.setItem("portefeuille-masquees", JSON.stringify(["'.self::LVMH.'"]))');

        $this->ouvrirLaPage();
        $this->attendre(fn (): bool => $this->vrai('return !document.querySelector("#message-camembert").hidden'));

        self::assertSame(self::MESSAGE_TOUTES_MASQUEES, $this->texte('return document.querySelector("#message-camembert").textContent'));
        self::assertTrue($this->vrai('return document.querySelector("#camembert-indisponible").hidden'));

        $this->afficher(self::LVMH);
        self::assertTrue($this->vrai('return !document.querySelector("#camembert-indisponible").hidden && document.querySelector("#message-camembert").hidden'));
    }

    /**
     * Chrome pilotant les tests exécute `<noscript>` comme avec JavaScript actif, même scripts coupés : le message de `<noscript>` est vérifié
     * dans le HTML (tests/Functional) et par la recette manuelle ; ici, ce qui ne dépend pas de `<noscript>`.
     */
    #[TestDox('RG-128 — Scripts coupés avec une ligne masquée : toutes les lignes avec leur part (masquage ignoré), sans bouton, la zone se révèle d\'elle-même après 2 s ; le message de RG-127 est dans <noscript> (CA : JavaScript désactivé avec une ligne masquée)')]
    public function testRG128SansJavascript(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['Air Liquide', self::AIR, '2000']]);
        $this->navigateur->request('GET', '/portefeuille');
        $this->script(self::MASQUER_AIR);
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => true]);

        $this->navigateur->request('GET', '/portefeuille');

        $this->attendre(fn (): bool => 'visible' === $this->pilote()->findElement(WebDriverBy::id('portefeuille'))->getCssValue('visibility'), 'La zone n\'est jamais révélée sans le contrôleur.');
        self::assertSame(['58,8 %', '41,2 %'], array_map(static fn (WebDriverElement $e): string => $e->getText(), $this->pilote()->findElements(WebDriverBy::cssSelector('#repartition .part'))));
        self::assertCount(2, $this->pilote()->findElements(WebDriverBy::cssSelector('#repartition li')));
        foreach ($this->pilote()->findElements(WebDriverBy::cssSelector('#repartition button')) as $bouton) {
            self::assertFalse($bouton->isDisplayed(), 'Aucun bouton sans JavaScript.');
        }
        self::assertStringContainsString('id="camembert-sans-javascript"', $this->navigateur->getPageSource());
        self::assertStringContainsString('<noscript>', $this->navigateur->getPageSource());
    }

    #[TestDox('RG-128 — Scripts coupés et aucune valeur actuelle : « Aucune ligne détenue n\'a de valeur actuelle. » à la place du message de RG-127')]
    public function testRG128SansJavascriptEtSansValeur(): void
    {
        $this->lignes([['LVMH', self::LVMH, null]]);
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => true]);

        $this->navigateur->request('GET', '/portefeuille');

        $message = $this->pilote()->findElement(WebDriverBy::id('message-camembert'));
        $this->attendre(static fn (): bool => $message->isDisplayed(), 'Le message n\'est jamais affiché.');
        self::assertSame('Aucune ligne détenue n\'a de valeur actuelle.', $message->getText());
        self::assertCount(0, $this->pilote()->findElements(WebDriverBy::id('camembert-sans-javascript')));
    }

    // RG-129 — Infobulle

    #[TestDox('RG-129 — Survol d\'une portion : « LVMH : 1 400,00 € · 70,0 % », nom long et ligne sans symbole sans code ISIN ; l\'infobulle disparaît quand le pointeur quitte la portion ; un clic sur une portion ne masque rien (CA : Survol de la portion LVMH)')]
    public function testRG129SurvolEtClic(): void
    {
        $nom = 'Une ligne sans symbole au nom très long pour la mise en page';
        $this->lignes([['LVMH', self::LVMH, '1400'], [$nom, self::NVIDIA, '600', null]]);
        $this->ouvrirAvecGraphique();

        $this->pointer('mouseMoved', $this->centreDePortion(0));
        $this->attendre(fn (): bool => $this->infobulle() === ['LVMH : 1 400,00 € · 70,0 %'], 'Infobulle de LVMH.');
        $this->pointer('mouseMoved', $this->centreDePortion(1));
        $this->attendre(fn (): bool => $this->infobulle() === [$nom.' : 600,00 € · 30,0 %'], 'Infobulle du nom long, sans code ISIN.');

        $this->pointer('mousePressed', $this->centreDePortion(1), ['button' => 'left', 'clickCount' => 1]);
        $this->pointer('mouseReleased', $this->centreDePortion(1), ['button' => 'left', 'clickCount' => 1]);
        self::assertSame(['70,0 %', '30,0 %'], $this->parts());
        self::assertNull($this->script('return localStorage.getItem("portefeuille-masquees")'));

        $this->pointer('mouseMoved', ['x' => 2, 'y' => 2]);
        $this->attendre(fn (): bool => [] === $this->infobulle(), 'L\'infobulle disparaît quand le pointeur quitte la portion.');
    }

    #[TestDox('RG-129 — Part arrondie à 0 : « <nom> : <valeur> · moins de 0,1 % »')]
    public function testRG129MoinsDeUnDixiemeDePourcent(): void
    {
        $this->lignes([['Grosse', self::LVMH, '1000000'], ['Petite', self::NVIDIA, '0.01']]);
        $this->ouvrirAvecGraphique();

        self::assertSame('Petite : 0,01 € · moins de 0,1 %', $this->graphique('c.options.plugins.tooltip.callbacks.label({dataIndex: 1})'));
        self::assertSame('Grosse : 1 000 000,00 € · 100,0 %', $this->graphique('c.options.plugins.tooltip.callbacks.label({dataIndex: 0})'));
    }

    #[TestDox('RG-129 — Écran tactile : toucher une portion affiche son infobulle sans rien masquer ; toucher ailleurs la ferme')]
    public function testRG129Toucher(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['NVIDIA Corp.', self::NVIDIA, '600']]);
        $this->cdp('Emulation.setTouchEmulationEnabled', ['enabled' => true, 'maxTouchPoints' => 1]);
        $this->ouvrirAvecGraphique();
        $centre = $this->centreDePortion(0);

        $this->cdp('Input.dispatchTouchEvent', ['type' => 'touchStart', 'touchPoints' => [['x' => $centre['x'], 'y' => $centre['y']]]]);
        $this->cdp('Input.dispatchTouchEvent', ['type' => 'touchEnd', 'touchPoints' => []]);
        $this->attendre(fn (): bool => $this->infobulle() === ['LVMH : 1 400,00 € · 70,0 %'], 'Infobulle au toucher.');
        self::assertSame(['70,0 %', '30,0 %'], $this->parts());
        self::assertNull($this->script('return localStorage.getItem("portefeuille-masquees")'));

        $this->cdp('Input.dispatchTouchEvent', ['type' => 'touchStart', 'touchPoints' => [['x' => 2, 'y' => 2]]]);
        $this->cdp('Input.dispatchTouchEvent', ['type' => 'touchEnd', 'touchPoints' => []]);
        $this->attendre(fn (): bool => [] === $this->infobulle(), 'Toucher ailleurs ferme l\'infobulle.');
    }

    #[TestDox('RG-129 — Thème changé pendant la visite (champ « Thème » puis réglage de l\'appareil) : portions et infobulle redessinées, masquages conservés')]
    public function testRG129ThemeALChaud(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['NVIDIA Corp.', self::NVIDIA, '600'], ['Air Liquide', self::AIR, '2000']]);
        $this->theme('light');
        $this->ouvrirAvecGraphique();
        $this->masquer(self::AIR);
        $clair = $this->fonds();
        self::assertSame('#1d4ed8', $clair[0]);
        self::assertSame('#fff', $this->graphique('c.options.plugins.tooltip.backgroundColor'));

        new WebDriverSelect($this->pilote()->findElement(WebDriverBy::id('theme')))->selectByValue('sombre');
        $this->attendre(fn (): bool => $this->fonds() !== $clair, 'Couleurs du thème sombre.');
        $sombre = $this->fonds();
        self::assertSame('#8db0ff', $sombre[0]);
        self::assertSame('#1a212b', $this->graphique('c.options.plugins.tooltip.backgroundColor'));
        self::assertSame(['70,0 %', '30,0 %', ''], $this->parts());
        self::assertSame([0, 140000, 60000], $this->valeursDuGraphique());

        new WebDriverSelect($this->pilote()->findElement(WebDriverBy::id('theme')))->selectByValue('');
        $this->attendre(fn (): bool => $this->fonds() === $clair, 'Retour au thème clair de l\'appareil.');
        $this->theme('dark');
        $this->attendre(fn (): bool => $this->fonds() === $sombre, 'Thème sombre de l\'appareil.');
        self::assertSame([0, 140000, 60000], $this->valeursDuGraphique());
        self::assertSame(['70,0 %', '30,0 %', ''], $this->parts());
    }

    // RG-65, RG-67, RG-68 — Présentation

    #[TestDox('RG-65 — Page « Portefeuille actuel » depuis le menu, par Turbo (même document) : lien signalé, titre de l\'onglet, camembert dessiné, y compris à la seconde visite (CA : Ouvrir le portefeuille actuel)')]
    public function testRG65MenuEtTurbo(): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400'], ['NVIDIA Corp.', self::NVIDIA, '600']]);
        $this->navigateur->request('GET', '/');
        $this->attendreBoitePrete();
        $this->script('window.__document = "même document"');

        $this->cliquer('#menu-portefeuille');
        $this->attendre(fn (): bool => $this->vrai('return location.pathname === "/portefeuille" && document.querySelector("#portefeuille") !== null'));
        $this->attendre(fn (): bool => null !== $this->graphique('c.data.labels'), 'Camembert dessiné après la visite Turbo.');

        self::assertSame('même document', $this->script('return window.__document'));
        self::assertSame('Portefeuille actuel', $this->script('return document.title'));
        self::assertSame(['Portefeuille actuel'], $this->textes('return [...document.querySelectorAll("#menu-lateral nav a[aria-current=page]")].map((a) => a.textContent.trim())'));
        self::assertSame(['70,0 %', '30,0 %'], $this->parts());

        $this->cliquer('#menu-lignes');
        $this->attendre(fn (): bool => $this->vrai('return location.pathname === "/"'));
        $this->cliquer('#menu-portefeuille');
        $this->attendre(fn (): bool => null !== $this->graphique('c.data.labels'), 'Camembert dessiné à la seconde visite.');
        self::assertSame(['70,0 %', '30,0 %'], $this->parts());
    }

    #[TestDox('RG-67 / RG-115 — Écran de 360 pixels : camembert au-dessus de la répartition, la page ne défile pas horizontalement, les quatre liens du menu sont accessibles')]
    public function testRG67Telephone(): void
    {
        $lignes = [];
        for ($i = 0; $i < 11; ++$i) {
            $lignes[] = [str_repeat('Instrument très long ', 5).$i, \sprintf('FR%010d', $i), (string) (1000 - $i * 10)];
        }
        $this->lignes($lignes);
        $this->cdp('Emulation.setDeviceMetricsOverride', ['width' => 360, 'height' => 800, 'deviceScaleFactor' => 1, 'mobile' => false]);

        $this->ouvrirAvecGraphique();

        self::assertFalse($this->vrai('return document.documentElement.scrollWidth > document.documentElement.clientWidth'), 'La page ne défile pas horizontalement.');
        self::assertTrue($this->vrai('return document.getElementById("camembert").getBoundingClientRect().bottom <= document.getElementById("repartition").getBoundingClientRect().top'), 'Le camembert est au-dessus de la répartition.');
        $this->ouvrirLeMenu();
        self::assertTrue($this->vrai('const liens = [...document.querySelectorAll("#menu-lateral nav a")]; return liens.length === 4 && liens.every((a) => { const r = a.getBoundingClientRect(); return r.left >= 0 && r.right <= document.documentElement.clientWidth; })'), 'Les quatre liens du menu restent accessibles.');
    }

    #[DataProvider('themes')]
    #[TestDox('RG-68 / RG-115 — Contraste d\'au moins 4,5 pour 1 des textes de la répartition (ligne masquée, ligne non représentée, « Cours du ») et des pourcentages sur les portions, 3 pour 1 des portions contre le fond, portions distinctes entre elles, dans les deux thèmes')]
    public function testRG68Contrastes(string $appareil, string $choix): void
    {
        $this->lignes([['LVMH', self::LVMH, '1400', '2026-11-28'], ['NVIDIA Corp.', self::NVIDIA, '600', '2026-12-01'], ['Air Liquide', self::AIR, null], ['Autre', 'FR0000000009', '10', '2026-12-01']]);
        $this->theme($appareil);
        if ('' !== $choix) {
            $this->retenirLeChoix($choix);
        }
        $this->ouvrirAvecGraphique();
        $this->masquer('FR0000000009');

        self::assertSame([], $this->contrastesInsuffisants([
            '#repartition .nom', '#repartition .details', '#repartition .valeur', '#repartition .part', '#repartition .cours-ancien',
            '#repartition .non-representee', '#repartition li.masquee .nom', '#repartition li.masquee .valeur', '#repartition li.masquee .part',
            '#repartition li.masquee .details', '.valeur-representee', '.bouton-repartition',
        ]));
        $palette = $this->liste(<<<'JS'
            const luminance = (css) => {
                const sonde = document.createElement('span');
                sonde.style.color = css;
                document.body.append(sonde);
                const [r, g, b] = getComputedStyle(sonde).color.match(/[\d.]+/g).slice(0, 3).map((v) => {
                    const c = Number(v) / 255;
                    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
                });
                sonde.remove();
                return 0.2126 * r + 0.7152 * g + 0.0722 * b;
            };
            const rapport = (a, b) => (Math.max(luminance(a), luminance(b)) + 0.05) / (Math.min(luminance(a), luminance(b)) + 0.05);
            const style = getComputedStyle(document.querySelector('#portefeuille'));
            const valeur = (nom) => style.getPropertyValue(nom).trim();
            const faibles = [];
            for (let n = 1; n <= 10; n++) {
                if (rapport(valeur('--camembert-' + n), valeur('--surface')) < 3) { faibles.push('portion ' + n + ' contre le fond'); }
                if (rapport(valeur('--camembert-' + n), valeur('--camembert-' + n + '-texte')) < 4.5) { faibles.push('pourcentage sur la portion ' + n); }
                for (let m = n + 1; m <= 10; m++) {
                    if (valeur('--camembert-' + n) === valeur('--camembert-' + m)) { faibles.push('portions ' + n + ' et ' + m + ' identiques'); }
                }
            }
            if (rapport(valeur('--camembert-masquee'), valeur('--surface')) < 3) { faibles.push('pastille grise contre le fond'); }
            return faibles;
            JS);
        self::assertSame([], $palette);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function themes(): iterable
    {
        yield 'RG-68 — appareil clair' => ['light', ''];
        yield 'RG-68 — appareil sombre' => ['dark', ''];
        yield 'RG-68 — choix « Sombre » sur appareil clair' => ['light', 'sombre'];
        yield 'RG-68 — choix « Clair » sur appareil sombre' => ['dark', 'clair'];
    }

    // Aides

    /**
     * Enregistre des lignes détenues (un achat d'une action) ; le cours est la valeur actuelle, `null` : aucun cours connu.
     *
     * @param list<array{0: string, 1: string, 2: ?string, 3?: string|null}> $lignes nom, code ISIN, cours, date du cours (ou null : ligne sans symbole)
     */
    private function lignes(array $lignes): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'portefeuille-'.bin2hex(random_bytes(4)).'.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $em->persist($import);
        foreach ($lignes as $spec) {
            [$nom, $isin, $cours] = $spec;
            $date = $spec[3] ?? '2026-12-01';
            $symbole = \array_key_exists(3, $spec) && null === $spec[3] ? null : 'SYM:xpar';
            $ligne = new Ligne($isin, $nom, $symbole, new \DateTimeImmutable('2000-01-01'));
            if (null !== $cours) {
                $ligne->enregistrerCours(F::nombre($cours), new \DateTimeImmutable($date), F::nombre($cours), 'EUR', F::nombre('1'));
            }
            $em->persist($ligne);
            $em->persist(F::achat($ligne, '2026-01-05', '1', '-100', $import));
        }
        $em->flush();
    }

    private function autreFenetre(string $courante): string
    {
        foreach ($this->pilote()->getWindowHandles() as $fenetre) {
            if (\is_string($fenetre) && $fenetre !== $courante) {
                return $fenetre;
            }
        }

        throw new \LogicException('Aucun autre onglet.');
    }

    private function donnerUnCours(string $isin, string $cours): void
    {
        $em = $this->entityManager();
        $ligne = $em->getRepository(Ligne::class)->findOneBy(['isin' => $isin]);
        self::assertNotNull($ligne);
        $ligne->enregistrerCours(F::nombre($cours), new \DateTimeImmutable('2026-12-01'), F::nombre($cours), 'EUR', F::nombre('1'));
        $em->flush();
    }

    /**
     * Vente de l'unique action de la ligne (elle est soldée) ou rachat d'une action (elle est de nouveau détenue).
     */
    private function operationSurLaLigne(string $isin, string $type): void
    {
        $em = $this->entityManager();
        $ligne = $em->getRepository(Ligne::class)->findOneBy(['isin' => $isin]);
        self::assertNotNull($ligne);
        $import = new Import(TypeImport::Operations, 'suite-'.bin2hex(random_bytes(4)).'.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $em->persist($import);
        $em->persist('vente' === $type ? F::vente($ligne, '2026-02-05', '1', '120', $import) : F::achat($ligne, '2026-03-05', '1', '-100', $import));
        $em->flush();
    }

    /**
     * Note chaque texte écrit sur le camembert (`fillText`) dès avant le chargement de la page : les parts écrites sur les portions.
     */
    private function espionnerLesEtiquettes(): void
    {
        $this->injecterAvantChargement('window.__etiquettes = []; const ecrire = CanvasRenderingContext2D.prototype.fillText; CanvasRenderingContext2D.prototype.fillText = function (texte, ...suite) { window.__etiquettes.push(String(texte)); return ecrire.call(this, texte, ...suite); };');
    }

    /**
     * @return list<string> textes distincts écrits sur le camembert
     */
    private function etiquettesEcrites(): array
    {
        return array_values(array_unique($this->textes('return window.__etiquettes ?? []')));
    }

    private function supprimerLigne(string $isin): void
    {
        $em = $this->entityManager();
        $ligne = $em->getRepository(Ligne::class)->findOneBy(['isin' => $isin]);
        self::assertNotNull($ligne);
        foreach ($em->getRepository(Operation::class)->findBy(['ligne' => $ligne]) as $operation) {
            $em->remove($operation);
        }
        $em->remove($ligne);
        $em->flush();
    }

    private function ouvrirLaPage(): void
    {
        $this->navigateur->request('GET', '/portefeuille');
        $this->attendre(fn (): bool => $this->vrai(self::PAGE_PRETE), 'La page est restée en attente du contrôleur.');
    }

    private function ouvrirAvecGraphique(): void
    {
        $this->ouvrirLaPage();
        $this->attendre(fn (): bool => null !== $this->graphique('c.data.labels'), 'Le camembert n\'a pas été dessiné.');
    }

    private function masquer(string $isin): void
    {
        $this->cliquerLeBouton($isin, 'Masquer', 'Afficher');
    }

    private function afficher(string $isin): void
    {
        $this->cliquerLeBouton($isin, 'Afficher', 'Masquer');
    }

    private function cliquerLeBouton(string $isin, string $avant, string $apres): void
    {
        $selecteur = json_encode(\sprintf('#repartition li[data-isin="%s"] button', $isin), \JSON_THROW_ON_ERROR);
        $texte = \sprintf('return document.querySelector(%s).textContent.trim()', $selecteur);
        self::assertSame($avant, $this->texte($texte));

        $this->pilote()->findElement(WebDriverBy::cssSelector(\sprintf('#repartition li[data-isin="%s"] button', $isin)))->click();

        $this->attendre(fn (): bool => $apres === $this->texte($texte), 'Le bouton n\'a pas changé.');
    }

    /**
     * @return list<int|float>
     */
    private function valeursDuGraphique(): array
    {
        return array_map(static fn (mixed $v): int|float => \is_int($v) || \is_float($v) ? $v : throw new \UnexpectedValueException('Valeur illisible.'), $this->listeGraphique('c.data.datasets[0].data'));
    }

    /**
     * @return list<string>
     */
    private function fonds(): array
    {
        return $this->textesDuGraphique('c.data.datasets[0].backgroundColor');
    }

    /**
     * Code ISIN de chaque ligne de la répartition affichée, dans l'ordre.
     *
     * @return list<string>
     */
    private function ordre(): array
    {
        return $this->textes('return [...document.querySelectorAll("#repartition li")].map((li) => li.dataset.isin)');
    }

    /**
     * Part affichée de chaque ligne de la répartition, dans l'ordre.
     *
     * @return list<string>
     */
    private function parts(): array
    {
        return $this->textes('return [...document.querySelectorAll("#repartition li .part")].map((p) => p.textContent.trim())');
    }

    /**
     * @return list<array{string, string, string}> code ISIN, part et valeur de chaque ligne de la répartition du navigateur
     */
    private function repartitionDuNavigateur(): array
    {
        return array_map(
            static fn (mixed $ligne): array => \is_array($ligne) && 3 === \count($ligne) ? [self::chaine($ligne[0]), self::chaine($ligne[1]), self::chaine($ligne[2])] : throw new \UnexpectedValueException('Ligne illisible.'),
            $this->liste('return [...document.querySelectorAll("#repartition li")].map((li) => [li.dataset.isin, li.querySelector(".part").textContent.trim(), li.querySelector(".valeur").textContent.trim()])'),
        );
    }

    /**
     * Répartition telle que le serveur la rend, lue dans le HTML reçu (avant tout script).
     *
     * @return list<array{string, string, string}>
     */
    private function repartitionDuServeur(): array
    {
        $html = HttpClient::create()->request('GET', \sprintf('http://127.0.0.1:%d/portefeuille', self::PORT))->getContent();
        $lignes = [];
        foreach (new Crawler($html)->filter('#repartition li') as $noeud) {
            $li = new Crawler($noeud);
            $lignes[] = [(string) $li->attr('data-isin'), $li->filter('.part')->text(), $li->filter('.valeur')->text()];
        }

        return $lignes;
    }

    /**
     * Infobulle ouverte du graphique : ses lignes de texte, aucune si elle est fermée.
     *
     * @return list<string>
     */
    private function infobulle(): array
    {
        return $this->textesDuGraphique('c.tooltip.getActiveElements().length === 0 ? [] : c.tooltip.body.map((b) => b.lines.join(" "))');
    }

    /**
     * Point central d'une portion, en coordonnées de la fenêtre.
     *
     * @return array{x: float, y: float}
     */
    private function centreDePortion(int $indice): array
    {
        $point = $this->listeGraphique(\sprintf('(() => { const p = c.getDatasetMeta(0).data[%d].tooltipPosition(); const r = c.canvas.getBoundingClientRect(); return [r.left + p.x, r.top + p.y]; })()', $indice));

        return ['x' => self::nombre($point[0]), 'y' => self::nombre($point[1])];
    }

    /**
     * @param array{x: float|int, y: float|int} $point
     * @param array<string, mixed>              $complement
     */
    private function pointer(string $type, array $point, array $complement = []): void
    {
        $this->cdp('Input.dispatchMouseEvent', ['type' => $type, 'x' => $point['x'], 'y' => $point['y']] + $complement);
    }

    /**
     * Valeur d'une expression calculée sur le graphique « c » de la page (API publique de Chart.js) ; `null` sans graphique.
     */
    private function graphique(string $expression): mixed
    {
        $json = $this->pilote()->executeAsyncScript(str_replace('__EXPRESSION__', $expression, self::GRAPHIQUE));
        self::assertIsString($json);

        return json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
    }

    /**
     * @return list<mixed>
     */
    private function listeGraphique(string $expression): array
    {
        $valeur = $this->graphique($expression);

        return \is_array($valeur) ? array_values($valeur) : [];
    }

    /**
     * @return list<string>
     */
    private function textesDuGraphique(string $expression): array
    {
        return array_map(self::chaine(...), $this->listeGraphique($expression));
    }

    /**
     * @return list<string>
     */
    private function textes(string $js): array
    {
        return array_map(self::chaine(...), $this->liste($js));
    }

    /**
     * @return list<mixed>
     */
    private function liste(string $js): array
    {
        $valeur = $this->script($js);

        return \is_array($valeur) ? array_values($valeur) : [];
    }

    private function texte(string $js): string
    {
        $valeur = $this->script($js);
        self::assertIsString($valeur);

        return $valeur;
    }

    private function vrai(string $js): bool
    {
        return true === $this->script($js);
    }

    private static function chaine(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Texte attendu.');
    }

    private static function nombre(mixed $valeur): float
    {
        return \is_int($valeur) || \is_float($valeur) ? (float) $valeur : throw new \UnexpectedValueException('Nombre attendu.');
    }
}
