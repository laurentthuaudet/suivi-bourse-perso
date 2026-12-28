<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\Import;
use App\Enum\TypeImport;
use App\Tests\Support\Fabrique as F;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Tableau de la liste des lignes dans un vrai Chrome : un clic n'importe où sur la ligne ouvre le panneau (RG-113) et le tableau n'a
 * aucune bordure verticale (RG-114).
 *
 * Portefeuille : Sanofi soldée, LVMH et Air Liquide SA détenues.
 */
final class ClicSurLaLigneTest extends NavigateurTestCase
{
    private const string AIR_LIQUIDE = 'FR0000120073';
    private const string LVMH = 'FR0000121014';
    private const string SANOFI = 'FR0000120578';
    private const int CTRL = 2;
    private const int META = 4;
    private const int ALT = 1;
    private const int MAJ = 8;

    protected function tearDown(): void
    {
        $this->cdp('Emulation.clearDeviceMetricsOverride', []);
        $this->cdp('Emulation.setEmulatedMedia', ['features' => []]);
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => false]);
        parent::tearDown();
    }

    // RG-113 — Ouverture du panneau par un clic sur la ligne

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function endroitsDeLaLigne(): iterable
    {
        yield 'RG-113 — case chiffrée (gain)' => ['td.gain', 'centre'];
        yield 'RG-113 — pastille de statut' => ['td.statut .pastille', 'centre'];
        yield 'RG-113 — sous-ligne de l\'instrument' => ['td.instrument .details', 'centre'];
        yield 'RG-113 — espace vide d\'une case (marge de la colonne « Statut »)' => ['td.statut', 'coin'];
        yield 'RG-113 — espace vide d\'une case (marge de « Écart avec le CW8 »)' => ['td.ecart', 'coin'];
    }

    #[DataProvider('endroitsDeLaLigne')]
    #[TestDox('RG-113 — Clic n\'importe où sur la ligne (recherche « sanofi » active) : le panneau de Sanofi s\'ouvre par-dessus la liste, qui reste filtrée ; l\'adresse est celle du nom ; à la fermeture la sélection est sur le nom (scénario)')]
    public function testRG113ClicSurLaLigne(string $selecteur, string $point): void
    {
        $ids = $this->portefeuille();
        $this->ouvrirLaListe('/?q=sanofi');

        $this->clic('tr.ligne[data-isin="'.self::SANOFI.'"] '.$selecteur, $point);

        $this->attendrePanneauOuvert('Sanofi');
        self::assertSame('/ligne/'.$ids[self::SANOFI].'?q=sanofi', $this->adresse());
        self::assertSame([self::SANOFI], $this->lignesVisibles());
        self::assertTrue((bool) $this->script('return document.querySelector("dialog.panneau").matches(":modal")'));

        $this->cliquer('#fermer-panneau');

        $this->attendrePanneauFerme();
        self::assertSame('/?q=sanofi', $this->adresse());
        self::assertSame(self::SANOFI, $this->script('return document.activeElement.closest("tr.ligne")?.dataset.isin'), 'La sélection clavier est sur le nom de l\'instrument (RG-80).');
        self::assertSame('A', $this->script('return document.activeElement.tagName'));
    }

    #[TestDox('RG-113 — Historique : un clic sur la ligne pousse la même adresse qu\'un clic sur le nom, « Précédent » ferme le panneau et ramène à la liste (RG-80, RG-81)')]
    public function testRG113Historique(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe('/');
        $entrees = $this->script('return history.length');
        $this->cliquer('tr.ligne[data-isin="'.self::LVMH.'"] td.instrument a');
        $this->attendrePanneauOuvert('LVMH Moët Hennessy Louis Vuitton SE');
        $adresseDuNom = $this->adresse();
        $entreesDuNom = $this->script('return history.length');
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();
        $this->attendre(fn (): bool => '/' === $this->adresse(), 'Retour à la liste.');
        $this->script('window.__marque = true');

        $this->clic('tr.ligne[data-isin="'.self::LVMH.'"] td.valeur-actuelle');

        $this->attendrePanneauOuvert('LVMH Moët Hennessy Louis Vuitton SE');
        self::assertSame($adresseDuNom, $this->adresse());
        self::assertSame($entreesDuNom, $this->script('return history.length'), 'Autant d\'entrées d\'historique qu\'avec le nom.');
        self::assertGreaterThan($entrees, $entreesDuNom);
        self::assertTrue((bool) $this->script('return window.__marque === true'), 'La page n\'est pas rechargée.');

        $this->pilote()->navigate()->back();

        $this->attendrePanneauFerme();
        $this->attendre(fn (): bool => '/' === $this->adresse(), '« Précédent » ramène à la liste.');
        self::assertTrue((bool) $this->script('return window.__marque === true'));
    }

    #[TestDox('RG-113 — Sélection de texte à la souris dans la ligne (copier un code ISIN) : n\'ouvre pas le panneau')]
    public function testRG113SelectionDeTexte(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe('/');
        $isin = 'tr.ligne[data-isin="'.self::LVMH.'"] td.instrument .isin';
        [$x1, $y] = $this->point($isin, 'coin');
        [$x2] = $this->point($isin, 'bord-droit');

        $this->cdp('Input.dispatchMouseEvent', ['type' => 'mousePressed', 'x' => $x1, 'y' => $y, 'button' => 'left', 'clickCount' => 1]);
        $this->cdp('Input.dispatchMouseEvent', ['type' => 'mouseMoved', 'x' => $x2, 'y' => $y, 'button' => 'left', 'buttons' => 1]);
        $this->cdp('Input.dispatchMouseEvent', ['type' => 'mouseReleased', 'x' => $x2, 'y' => $y, 'button' => 'left', 'clickCount' => 1]);

        self::assertSame(self::LVMH, $this->script('return window.getSelection().toString()'), 'Le code ISIN est sélectionné.');
        usleep(500_000);
        self::assertFalse($this->panneauOuvert());
        self::assertSame('/', $this->adresse());
    }

    #[TestDox('RG-113 — Clic sur un en-tête de colonne : trie (RG-69), n\'ouvre aucun panneau')]
    public function testRG113EnTeteTrieSansOuvrir(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe('/');

        $this->cliquer('th button[data-colonne=gain]');

        $this->attendre(fn (): bool => str_contains($this->adresse(), 'tri=gain.desc'), 'Tri par gain.');
        usleep(500_000);
        self::assertFalse($this->panneauOuvert());
        self::assertSame('descending', $this->script('return document.querySelector("th[aria-sort]").getAttribute("aria-sort")'));
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function clicsHorsDuNom(): iterable
    {
        yield 'RG-113 — Ctrl + clic' => ['left', self::CTRL];
        yield 'RG-113 — Cmd + clic' => ['left', self::META];
        yield 'RG-113 — Maj + clic' => ['left', self::MAJ];
        yield 'RG-113 — clic du milieu' => ['middle', 0];
    }

    #[DataProvider('clicsHorsDuNom')]
    #[TestDox('RG-113 — Ctrl + clic, Cmd + clic, Maj + clic ou clic du milieu ailleurs que sur le nom : l\'adresse du panneau s\'ouvre dans un nouvel onglet, la liste reste telle quelle')]
    public function testRG113NouvelOnglet(string $bouton, int $modificateurs): void
    {
        $ids = $this->portefeuille();
        $this->ouvrirLaListe('/?tri=gain.desc');
        $this->script('window.__ouvertures = []; window.open = (...arguments_) => { window.__ouvertures.push(arguments_[0]); return null; };');

        $this->clic('tr.ligne[data-isin="'.self::LVMH.'"] td.gain', 'centre', $bouton, $modificateurs);

        $this->attendre(fn (): bool => 0 < $this->script('return window.__ouvertures.length'), 'Un nouvel onglet est demandé.');
        $origine = $this->script('return location.origin');
        self::assertIsString($origine);
        self::assertSame([$origine.'/ligne/'.$ids[self::LVMH].'?tri=gain.desc'], $this->script('return window.__ouvertures'));
        usleep(300_000);
        self::assertFalse($this->panneauOuvert());
        self::assertSame('/?tri=gain.desc', $this->adresse());
    }

    #[TestDox('RG-113 (C4) — Alt + clic ailleurs que sur le nom : aucun nouvel onglet, aucun panneau (sur le nom, le navigateur télécharge le lien)')]
    public function testRG113AltClicNeFaitRien(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe('/?tri=gain.desc');
        $this->script('window.__ouvertures = []; window.open = (...arguments_) => { window.__ouvertures.push(arguments_[0]); return null; };');

        $this->clic('tr.ligne[data-isin="'.self::LVMH.'"] td.gain', 'centre', 'left', self::ALT);

        usleep(500_000);
        self::assertSame([], $this->script('return window.__ouvertures'));
        self::assertFalse($this->panneauOuvert());
        self::assertSame('/?tri=gain.desc', $this->adresse());
    }

    #[TestDox('RG-113 — Clavier : un seul arrêt de tabulation par ligne, le nom de l\'instrument ; la ligne elle-même n\'est pas atteinte par Tab')]
    public function testRG113UnSeulArretDeTabulation(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe('/');

        $focalisables = $this->script('return [...document.querySelectorAll("tr.ligne")].map((tr) => [tr.tabIndex, ...[...tr.querySelectorAll("a[href], button, input, select, textarea, [tabindex], [contenteditable]")].map((e) => e.tagName + "." + e.closest("td").className)])');
        self::assertSame([[-1, 'A.instrument'], [-1, 'A.instrument'], [-1, 'A.instrument']], $focalisables, 'Seul le nom est focalisable ; la ligne ne l\'est pas.');
        self::assertSame('pointer', $this->script('return getComputedStyle(document.querySelector("tr.ligne")).cursor'), 'Le pointeur indique un lien.');

        $this->script('document.querySelector("#lignes thead th:last-child button").focus()');
        $atteints = [];
        for ($i = 0; $i < 3; ++$i) {
            $this->navigateur->getKeyboard()->pressKey(WebDriverKeys::TAB);
            $atteints[] = $this->script('return document.activeElement.tagName + ":" + (document.activeElement.closest("tr.ligne")?.dataset.isin ?? "")');
        }

        self::assertSame(
            array_map(static fn (string $isin): string => 'A:'.$isin, $this->lignesVisibles()),
            $atteints,
            'Trois appuis sur Tab : un nom par ligne, dans l\'ordre de la liste.',
        );
    }

    #[TestDox('RG-113 — Ouverture au clavier : Entrée sur le nom ouvre le panneau ; à sa fermeture la sélection revient sur le nom (scénario)')]
    public function testRG113OuvertureAuClavier(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe('/?q=sanofi');
        $nom = 'tr.ligne[data-isin="'.self::SANOFI.'"] td.instrument a';
        $this->script('document.querySelector('.json_encode($nom, \JSON_THROW_ON_ERROR).').focus()');

        $this->pilote()->findElement(WebDriverBy::cssSelector($nom))->sendKeys(WebDriverKeys::ENTER);

        $this->attendrePanneauOuvert('Sanofi');
        $this->echap();
        $this->attendrePanneauFerme();
        self::assertSame(self::SANOFI, $this->script('return document.activeElement.closest("tr.ligne")?.dataset.isin'));
        self::assertSame('A', $this->script('return document.activeElement.tagName'));
    }

    #[TestDox('RG-113 — Panneau indisponible (RG-82) : un clic sur la ligne ouvre la page de secours comme le nom')]
    public function testRG113PanneauIndisponible(): void
    {
        $ids = $this->portefeuille();
        $this->injecterAvantChargement('HTMLDialogElement.prototype.showModal = undefined;');
        $this->navigateur->request('GET', '/?tri=gain.desc');
        $this->attendre(fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined" && document.querySelector("dialog.panneau[data-controller=panneau]") !== null'), 'Page prête.');

        $this->clic('tr.ligne[data-isin="'.self::LVMH.'"] td.gain');

        $this->attendre(fn (): bool => str_ends_with($this->navigateur->getCurrentURL(), '/ligne/'.$ids[self::LVMH].'?tri=gain.desc'), 'Page de secours du panneau.');
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("dialog.panneau[data-secours]") !== null || document.getElementById("panneau-titre") !== null'), 'Page de secours affichée.');
        self::assertSame('LVMH Moët Hennessy Louis Vuitton SE', $this->script('return document.getElementById("panneau-titre").textContent.trim()'));
    }

    #[TestDox('RG-113 — Sans JavaScript, seul le nom ouvre le panneau : un clic ailleurs sur la ligne ne fait rien, le pointeur n\'indique pas un lien')]
    public function testRG113SansJavaScript(): void
    {
        $ids = $this->portefeuille();
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => true]);
        $this->navigateur->request('GET', '/?tri=gain.desc');

        $this->clic('tr.ligne[data-isin="'.self::LVMH.'"] td.gain');
        usleep(500_000);

        self::assertSame('/?tri=gain.desc', $this->adresse());
        self::assertNotSame('pointer', $this->script('return getComputedStyle(document.querySelector("tr.ligne")).cursor'));

        $this->cliquer('tr.ligne[data-isin="'.self::LVMH.'"] td.instrument a');

        $this->attendre(fn (): bool => '/ligne/'.$ids[self::LVMH].'?tri=gain.desc' === $this->adresse(), 'Le nom ouvre la page de secours.');
    }

    // RG-114 — Séparations du tableau

    /**
     * @return iterable<string, array{string}>
     */
    public static function themes(): iterable
    {
        yield 'RG-114 — thème clair' => ['light'];
        yield 'RG-114 — thème sombre' => ['dark'];
    }

    #[DataProvider('themes')]
    #[TestDox('RG-114 — Aucune bordure verticale sur les cases du tableau, séparations horizontales visibles entre les lignes (thèmes clair et sombre)')]
    public function testRG114SansBordureVerticale(string $theme): void
    {
        $this->portefeuille();
        $this->theme($theme);
        $this->navigateur->request('GET', '/');

        $mesures = $this->script(<<<'JS'
            const cases = [...document.querySelectorAll('#lignes th, #lignes td')];
            const lignes = [...document.querySelectorAll('#lignes tbody tr.ligne')];
            const traits = lignes.slice(0, -1).map((tr) => [...tr.cells].map((td) => {
                const s = getComputedStyle(td);
                return {largeur: s.borderBottomWidth, style: s.borderBottomStyle, trait: s.borderBottomColor, fond: s.backgroundColor};
            }));
            return {
                cases: cases.length,
                verticales: cases.filter((c) => { const s = getComputedStyle(c); return s.borderLeftWidth !== '0px' || s.borderRightWidth !== '0px'; }).map((c) => c.tagName + '.' + c.className),
                tableau: [getComputedStyle(document.querySelector('#lignes')).borderLeftWidth, getComputedStyle(document.querySelector('#lignes')).borderRightWidth],
                traitsVisibles: traits.flat().every((t) => t.largeur !== '0px' && t.style === 'solid' && t.trait !== t.fond),
                lignes: traits.length,
            };
            JS);

        self::assertIsArray($mesures);
        self::assertGreaterThan(20, $mesures['cases']);
        self::assertSame([], $mesures['verticales'], 'Aucune case n\'a de bordure gauche ou droite (thème '.$theme.').');
        self::assertSame(['0px', '0px'], $mesures['tableau']);
        self::assertSame(2, $mesures['lignes']);
        self::assertTrue($mesures['traitsVisibles'], 'Un trait horizontal visible sépare les lignes (thème '.$theme.').');
    }

    #[DataProvider('themes')]
    #[TestDox('RG-114 — Écran de 360 px, tableau défilé jusqu\'à « Écart avec le CW8 » : la colonne « Instrument » reste visible, sans trait vertical, et son fond masque les cases qui passent dessous')]
    public function testRG114ColonneFigeeSurTelephone(string $theme): void
    {
        $this->portefeuille();
        $this->theme($theme);
        $this->cdp('Emulation.setDeviceMetricsOverride', ['width' => 360, 'height' => 800, 'deviceScaleFactor' => 1, 'mobile' => false]);
        $this->navigateur->request('GET', '/');
        $this->script('const c = document.querySelector(".tableau-defilant"); c.scrollLeft = c.scrollWidth;');

        $mesures = $this->script(<<<'JS'
            const cadre = document.querySelector('.tableau-defilant').getBoundingClientRect();
            const premiere = document.querySelector('#lignes tbody tr.ligne td.instrument');
            premiere.scrollIntoView({block: 'center', inline: 'nearest'});
            const r = premiere.getBoundingClientRect();
            const dessus = document.elementFromPoint(r.left + 6, r.top + r.height / 2);
            const noms = [...document.querySelectorAll('#lignes td.instrument a')].map((a) => { const b = a.getBoundingClientRect(); return b.left >= cadre.left && b.right <= cadre.right; });
            const derniere = document.querySelector('#lignes thead th:last-child').getBoundingClientRect();
            return {
                defile: document.querySelector('.tableau-defilant').scrollLeft > 0,
                derniereVisible: derniere.right <= cadre.right + 1,
                position: getComputedStyle(premiere).position,
                bordures: [getComputedStyle(premiere).borderLeftWidth, getComputedStyle(premiere).borderRightWidth],
                nomsVisibles: noms.every(Boolean),
                masque: dessus?.closest('td, th') === premiere,
            };
            JS);

        self::assertIsArray($mesures);
        self::assertTrue($mesures['defile']);
        self::assertTrue($mesures['derniereVisible'], '« Écart avec le CW8 » est accessible.');
        self::assertSame('sticky', $mesures['position']);
        self::assertSame(['0px', '0px'], $mesures['bordures'], 'Aucun trait vertical à droite de la colonne « Instrument » (thème '.$theme.').');
        self::assertTrue($mesures['nomsVisibles'], 'Le nom de chaque instrument reste visible.');
        self::assertTrue($mesures['masque'], 'Le fond de la colonne masque les cases qui passent dessous.');
    }

    // Aides

    /**
     * @return array<string, int> identifiant de chaque ligne, par code ISIN
     */
    private function portefeuille(): array
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'clic.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $sanofi = F::ligne('Sanofi', self::SANOFI, '95', '2026-11-30');
        $lvmh = F::ligne('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH, '396.75', '2026-12-01');
        $air = F::ligne('Air Liquide SA', self::AIR_LIQUIDE);
        $operations = [
            F::transfert($sanofi, '2021-01-05', '30', '-2400.00', $import),
            F::dividende($sanofi, '2022-05-10', '100.80', $import),
            F::vente($sanofi, '2024-03-01', '30', '2696.50', $import),
            F::achat($lvmh, '2026-06-01', '2', '-1300.00', $import),
            F::achat($air, '2024-02-10', '8', '-1000.00', $import),
        ];
        foreach ([$import, $sanofi, $lvmh, $air, ...$operations] as $entite) {
            $em->persist($entite);
        }
        $em->flush();

        return [self::SANOFI => (int) $sanofi->getId(), self::LVMH => (int) $lvmh->getId(), self::AIR_LIQUIDE => (int) $air->getId()];
    }

    /**
     * Charge la liste et attend que le contrôleur du panneau soit connecté (il retire « data-secours »).
     */
    private function ouvrirLaListe(string $adresse): void
    {
        $this->navigateur->request('GET', $adresse);
        $this->attendre(
            fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined" && document.querySelector("dialog.panneau[data-controller=panneau]:not([data-secours])") !== null && document.querySelector("#lignes tbody.cliquable") !== null'),
            'La liste n\'est pas prête : Turbo, le contrôleur du panneau ou celui de la liste n\'est pas connecté.',
        );
        // La frise, au-dessus du tableau, déplace les lignes en se dessinant : les points de clic ne sont relevés qu'ensuite.
        $this->attendreFrisePortefeuille();
    }

    /**
     * Point (x, y) de la fenêtre d'un élément, amené à l'écran : son centre, son coin haut gauche (marge de la case) ou le milieu de son bord droit.
     *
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
     * Clic de souris à un endroit précis (événements de la souris, pas de l'élément), avec les touches Ctrl ou Cmd si demandé.
     */
    private function clic(string $selecteur, string $point = 'centre', string $bouton = 'left', int $modificateurs = 0): void
    {
        [$x, $y] = $this->point($selecteur, $point);
        $this->cdp('Input.dispatchMouseEvent', ['type' => 'mouseMoved', 'x' => $x, 'y' => $y]);
        foreach (['mousePressed', 'mouseReleased'] as $type) {
            $enfonce = 'mousePressed' === $type ? ('middle' === $bouton ? 4 : 1) : 0;
            $this->cdp('Input.dispatchMouseEvent', ['type' => $type, 'x' => $x, 'y' => $y, 'button' => $bouton, 'buttons' => $enfonce, 'clickCount' => 1, 'modifiers' => $modificateurs]);
        }
    }

    private function panneauOuvert(): bool
    {
        return true === $this->script('return document.querySelector("dialog.panneau")?.open === true');
    }

    private function attendrePanneauOuvert(string $nom): void
    {
        $this->attendre(
            fn (): bool => $this->panneauOuvert() && $nom === $this->titreDuPanneau(),
            \sprintf('Le panneau « %s » ne s\'est pas ouvert.', $nom),
        );
    }

    private function titreDuPanneau(): string
    {
        $titre = $this->script('return document.getElementById("panneau-titre")?.textContent ?? ""');

        return \is_string($titre) ? trim($titre) : '';
    }

    private function attendrePanneauFerme(): void
    {
        $this->attendre(fn (): bool => !$this->panneauOuvert(), 'Le panneau ne s\'est pas fermé.');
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
}
