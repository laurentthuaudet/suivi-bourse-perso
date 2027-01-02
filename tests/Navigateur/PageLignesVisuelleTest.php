<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Cours\EtatHistorique;
use App\Entity\Import;
use App\Enum\TypeImport;
use App\Repository\CoursCw8Repository;
use App\Repository\CoursLigneRepository;
use App\Repository\EtatHistoriqueLigneRepository;
use App\Tests\Support\Fabrique as F;
use Doctrine\ORM\EntityManagerInterface;
use Facebook\WebDriver\Interactions\WebDriverActions;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Page « Lignes » dans un vrai Chrome : bloc des chiffres clés, barres, pastilles, colonne des noms, dans les deux thèmes et à 1440, 1024 et
 * 360 pixels (RG-61, RG-68, RG-299 à RG-309), données fictives. Avec la variable CAPTURES, des captures d'écran y sont écrites.
 */
final class PageLignesVisuelleTest extends NavigateurTestCase
{
    private const string NOM_SANS_ESPACE = 'Supercalifragilisticexpialidocious';

    protected function tearDown(): void
    {
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => false]);
        $this->cdp('Emulation.clearDeviceMetricsOverride', []);
        $this->cdp('Emulation.setEmulatedMedia', ['media' => '', 'features' => []]);
        parent::tearDown();
    }

    #[TestDox('RG-61 / RG-299 / RG-307 — À 1440, 1024 et 360 pixels, clair et sombre : valeur plus grande que tout autre chiffre, chaque montant entier sur une ligne, page sans défilement horizontal')]
    #[DataProvider('ecrans')]
    public function testRG299MiseEnAvant(int $largeur, string $theme): void
    {
        $this->portefeuille();
        $this->theme($theme);
        $this->redimensionner($largeur, 900);
        $this->navigateur->request('GET', '/');

        self::assertFalse($this->pageDefile());
        self::assertTrue($this->script(<<<'JS'
            const taille = (e) => parseFloat(getComputedStyle(e).fontSize);
            const valeur = taille(document.querySelector('#chiffre-valeur-actuelle dd'));
            return [...document.querySelectorAll('#chiffres-cles dd:not(.piste), #chiffres-cles dt, #chiffres-cles .pastille-gain')]
                .filter((e) => !e.closest('#chiffre-valeur-actuelle dd'))
                .every((e) => taille(e) < valeur);
            JS), 'La valeur actuelle est le plus grand chiffre.');
        self::assertSame([], $this->nombresCoupes());
        $this->capturer(\sprintf('liste-%d-%s', $largeur, $theme));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function ecrans(): iterable
    {
        foreach ([1440, 1024, 360] as $largeur) {
            foreach (['light', 'dark'] as $theme) {
                yield \sprintf('RG-67 — %d px, %s', $largeur, $theme) => [$largeur, $theme];
            }
        }
    }

    #[TestDox('RG-61 / RG-299 — Deux parties côte à côte sur grand écran ; à 360 pixels une seule colonne, les trois totaux l\'un sous l\'autre')]
    public function testRG61Disposition(): void
    {
        $this->portefeuille();
        $this->redimensionner(1440, 900);
        $this->navigateur->request('GET', '/');
        $boites = <<<'JS'
            return ['#chiffre-valeur-actuelle', '#chiffre-performance', '#chiffre-total-investi', '#chiffre-total-percu', '#chiffre-argent-net-engage']
                .map((s) => { const r = document.querySelector(s).getBoundingClientRect(); return [Math.round(r.left), Math.round(r.top), Math.round(r.bottom)]; });
            JS;
        [$valeur, $performance, $investi, $percu, $net] = $this->rectangles($boites);
        self::assertGreaterThan($valeur[0], $performance[0], 'Performance à droite.');
        self::assertGreaterThanOrEqual($valeur[2], $investi[1], 'Totaux sous le reste.');
        self::assertSame([$investi[1], $investi[1]], [$percu[1], $net[1]], 'Totaux sur une ligne.');

        $this->redimensionner(360, 900);
        [$valeur, $performance, $investi, $percu, $net] = $this->rectangles($boites);
        self::assertSame($valeur[0], $performance[0], 'Une seule colonne.');
        self::assertGreaterThanOrEqual($valeur[2], $performance[1]);
        self::assertSame([$investi[0], $investi[0]], [$percu[0], $net[0]]);
        self::assertGreaterThanOrEqual($investi[2], $percu[1]);
        self::assertGreaterThanOrEqual($percu[2], $net[1]);
    }

    #[TestDox('RG-307 — À 360 pixels, valeur de 999 999 999,99 € et montants négatifs : entiers sur une ligne, sans débordement')]
    public function testRG307TresGrandsMontants(): void
    {
        $import = $this->import();
        $this->enregistrerLigne($import, 'Alpha', 'FR0000000001', '99999999.999', '-1000');
        $this->enregistrerLigne($import, 'Beta', 'FR0000000002', '0', '-999999999');
        $this->redimensionner(360, 900);

        $this->navigateur->request('GET', '/');

        self::assertFalse($this->pageDefile());
        self::assertStringContainsString('999 999 999,99 €', $this->texteDe('#chiffre-valeur-actuelle dd'));
        self::assertStringStartsWith('-', $this->texteDe('tr.ligne[data-isin="FR0000000002"] td.gain'));
        self::assertSame([], $this->nombresCoupes());
        self::assertTrue($this->script('return [...document.querySelectorAll("#chiffres-cles .chiffre")].every((c) => c.scrollWidth <= c.clientWidth)'));
        $this->capturer('grands-montants-360');
    }

    #[TestDox('RG-61 / RG-300 / RG-307 — Période choisie avec une perte : rendement et sa comparaison entiers sur leur ligne, barres de part et d\'autre du même zéro')]
    #[DataProvider('ecrans')]
    public function testRG307PeriodeChoisie(int $largeur, string $theme): void
    {
        self::getContainer()->get(CoursCw8Repository::class)->remplacer(array_map(F::nombre(...), ['2023-01-02' => '100', '2025-12-31' => '120', '2026-12-31' => '132']));
        $this->enregistrerLigne($this->import(), 'Alpha', 'FR0000000001', '90');
        $id = $this->connexion()->fetchOne('SELECT id FROM ligne');
        self::assertIsInt($id);
        self::getContainer()->get(CoursLigneRepository::class)->completer($id, ['2025-12-31' => F::nombre('110'), '2026-12-01' => F::nombre('90')], []);
        self::getContainer()->get(EtatHistoriqueLigneRepository::class)->ecrire($id, new EtatHistorique('EUR'));
        $this->theme($theme);
        $this->redimensionner($largeur, 900);

        $this->navigateur->request('GET', '/?debut=2025-12-31&fin=2026-12-31');

        self::assertFalse($this->pageDefile());
        self::assertSame([], $this->nombresCoupes());
        self::assertSame([], $this->contrastesInsuffisants(['.pastille-gain', '#chiffre-rendement-periode .insecable', '#chiffre-rendement-periode .ecart']));
        self::assertTrue($this->script(<<<'JS'
            const bord = (id) => document.querySelector(id + ' .barre').getBoundingClientRect();
            const performance = bord('#chiffre-performance');
            const cw8 = bord('#chiffre-cw8');
            return Math.abs(performance.right - cw8.left) <= 1;
            JS), 'La perte part vers la gauche du zéro dont le CW8 part vers la droite.');
        $this->capturer(\sprintf('periode-%d-%s', $largeur, $theme));
    }

    #[TestDox('RG-300 — Longueurs et zéro à l\'écran : barres en rapport des valeurs, barre négative vers la gauche du même zéro')]
    public function testRG300Barres(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');

        // Rapport des largeurs des deux barres, moins le rapport des valeurs affichées.
        $difference = $this->script(<<<'JS'
            const nombre = (id) => Math.abs(parseFloat(document.querySelector(id + ' dd').textContent.replace(/\s|%/g, '').replace(',', '.')));
            const largeur = (id) => document.querySelector(id + ' .barre').getBoundingClientRect().width;
            return largeur('#chiffre-performance') / largeur('#chiffre-cw8') - nombre('#chiffre-performance') / nombre('#chiffre-cw8');
            JS);
        self::assertIsNumeric($difference);
        self::assertEqualsWithDelta(0, $difference, 0.02);
    }

    #[TestDox('RG-300 — Signes opposés, une performance très petite : les deux barres restent visibles dans leur piste, du même zéro, sans déborder')]
    #[DataProvider('signesOpposes')]
    public function testRG300TresPetiteBarre(int $largeur, string $cours, string $coursCw8, string $petite): void
    {
        self::getContainer()->get(CoursCw8Repository::class)->remplacer(array_map(F::nombre(...), ['2023-01-02' => '100', '2026-12-01' => $coursCw8]));
        $this->enregistrerLigne($this->import(), 'Alpha', 'FR0000000001', $cours);
        $this->redimensionner($largeur, 900);
        $this->navigateur->request('GET', '/');

        self::assertMatchesRegularExpression('/^-?0,0[1-9] %$/', $this->texteDe($petite.' dd'));
        // Largeur réellement visible : ce que la piste ne rogne pas, moins la part couverte par le trait du zéro.
        $mesures = $this->script(<<<'JS'
            return ['#chiffre-performance', '#chiffre-cw8'].map((id) => {
                const piste = document.querySelector(id + ' .piste');
                const p = piste.getBoundingClientRect();
                const b = piste.querySelector('.barre').getBoundingClientRect();
                const trait = getComputedStyle(piste, '::before');
                const zero = p.left + parseFloat(trait.left);
                const [gauche, droite] = [Math.max(b.left, p.left), Math.min(b.right, p.right)];
                const couvert = trait.display === 'none' ? 0 : Math.max(0, Math.min(droite, zero + 1) - Math.max(gauche, zero - 1));
                return {
                    visible: droite - gauche - couvert,
                    debord: Math.max(0, p.left - b.left, b.right - p.right),
                    ecartAuTrait: Math.abs((piste.querySelector('.barre').classList.contains('vers-la-gauche') ? b.right : b.left) - zero),
                };
            });
            JS);
        self::assertIsArray($mesures);
        self::assertCount(2, $mesures);
        foreach ($mesures as $mesure) {
            self::assertIsArray($mesure);
            self::assertGreaterThanOrEqual(5, $mesure['visible']);
            self::assertLessThanOrEqual(0.5, $mesure['debord']);
            self::assertLessThanOrEqual(0.5, $mesure['ecartAuTrait'], 'Les deux barres partent du même zéro, marqué par le trait.');
        }
    }

    /**
     * @return iterable<string, array{int, string, string, string}>
     */
    public static function signesOpposes(): iterable
    {
        foreach ([1440, 360] as $largeur) {
            yield \sprintf('performance à peine négative, CW8 positif, %d px', $largeur) => [$largeur, '99.9', '160', '#chiffre-performance'];
            yield \sprintf('performance positive, CW8 à peine négatif, %d px', $largeur) => [$largeur, '182', '99.9', '#chiffre-cw8'];
        }
    }

    #[TestDox('RG-306 / RG-307 — À 1440 pixels, menu ouvert, montants à six chiffres, cours daté et longue durée : les neuf colonnes tiennent sans défilement, noms sur 256 pixels au moins')]
    public function testRG306NeufColonnesA1440(): void
    {
        $import = $this->import();
        $this->enregistrerLigne($import, 'Delta Technologies International', 'US0000000005', '25000', '-100000');
        $this->enregistrerLigne($import, self::NOM_SANS_ESPACE, 'FR0000000004', '15000', '-200000');
        $em = $this->entityManager();
        $ancien = F::ligne('*Delisted 20250101 (Gamma SA)', 'FR0000000003', '45000', '2026-11-02');
        $vendu = F::ligne('Zeta', 'NL0000000007');
        $vente = new Import(TypeImport::Operations, 'vendue.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        foreach ([$vente, $ancien, F::achat($ancien, '2022-01-10', '10', '-100000', $vente), $vendu, F::achat($vendu, '2020-01-06', '10', '-100000', $vente), F::vente($vendu, '2024-05-06', '10', '250000', $vente)] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
        self::getContainer()->get(CoursCw8Repository::class)->remplacer(array_map(F::nombre(...), ['2020-01-02' => '100', '2026-12-01' => '131']));
        $this->redimensionner(1440, 900);

        $this->navigateur->request('GET', '/');

        self::assertTrue($this->menuOuvert());
        $tableau = $this->texteDe('#lignes');
        foreach (['450 000,00', 'Cours du 02/11/2026', '4 ans et 4 mois'] as $attendu) {
            self::assertStringContainsString($attendu, str_replace(["\u{202F}", "\u{A0}"], ' ', $tableau));
        }
        $mesures = $this->script(<<<'JS'
            const cadre = document.querySelector('.tableau-defilant');
            return {demandee: cadre.scrollWidth, cadre: cadre.clientWidth, colonnes: document.querySelectorAll('#lignes thead th').length,
                noms: document.querySelector('#lignes th:first-child').getBoundingClientRect().width};
            JS);
        self::assertIsArray($mesures);
        self::assertSame(9, $mesures['colonnes']);
        self::assertLessThanOrEqual($mesures['cadre'], $mesures['demandee']);
        self::assertGreaterThanOrEqual(256, $mesures['noms']);
        self::assertSame([], $this->nombresCoupes());
        $this->capturer('neuf-colonnes-1440');
    }

    #[TestDox('RG-302 / RG-303 — Barres à l\'écran : du trait central, moitié entière pour le plus grand rendement, très petite barre visible du bon côté, trait seul à « 0,00 % »')]
    public function testRG302BarresDeRendement(): void
    {
        $import = $this->import();
        $this->enregistrerLigne($import, 'Alpha', 'FR0000000001', '2100');
        $this->enregistrerLigne($import, 'Beta', 'FR0000000002', '99.999');
        $this->enregistrerLigne($import, 'Gamma', 'FR0000000003', '100');
        $this->enregistrerLigne($import, 'Delta', 'FR0000000004', '0');
        $this->enregistrerLigne($import, 'Epsilon', 'FR0000000005', '100.5');
        $this->enregistrerLigne($import, 'Zeta', 'FR0000000006', '99.5');
        $this->navigateur->request('GET', '/');

        $alpha = $this->geometrie('FR0000000001');
        self::assertEqualsWithDelta($alpha['piste'] / 2, $alpha['barre'], 1);
        self::assertEqualsWithDelta($alpha['piste'] / 2, $alpha['debut'], 1, 'Du centre vers la droite.');
        self::assertSame($alpha['hauteurBarre'], $alpha['hauteurTrait'], 'Le trait ne dépasse pas la barre.');

        $epsilon = $this->geometrie('FR0000000005');
        self::assertGreaterThanOrEqual(4, $epsilon['barre'], 'Barre très courte mais visible, plus large que le trait.');
        self::assertEqualsWithDelta($epsilon['piste'] / 2, $epsilon['debut'], 1);

        // Le trait central de 2 pixels en couvre un : il en reste au moins trois, du côté de la perte.
        $zeta = $this->geometrie('FR0000000006');
        self::assertGreaterThanOrEqual(4, $zeta['barre'], 'Très petite perte visible à côté du trait.');
        self::assertLessThan($alpha['barre'] / 4, $zeta['barre'], 'Elle reste très courte.');
        self::assertEqualsWithDelta($zeta['piste'] / 2, $zeta['debut'] + $zeta['barre'], 1, 'Du centre vers la gauche.');
        self::assertSame(0, $this->script('return document.querySelectorAll("tr.ligne[data-isin=FR0000000002] .barre").length'), '« 0,00 % » : trait seul.');

        $delta = $this->geometrie('FR0000000004');
        self::assertEqualsWithDelta($delta['piste'] / 2, $delta['debut'] + $delta['barre'], 1, 'Du centre vers la gauche.');

        self::assertSame(0, $this->script('return document.querySelectorAll("tr.ligne[data-isin=FR0000000003] .barre").length'));
        self::assertSame(1, $this->script('return document.querySelectorAll("tr.ligne[data-isin=FR0000000003] .piste-rendement").length'));
    }

    #[TestDox('RG-302 / RG-69 / RG-73 — Tri et recherche dans le navigateur, avant et après rechargement : chaque barre suit sa ligne, longueur inchangée')]
    public function testRG302TriEtRechercheSansRechargement(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $longueurs = 'return Object.fromEntries([...document.querySelectorAll("tr.ligne")].map((tr) => [tr.dataset.isin, tr.querySelector("td.rendement .barre")?.getBoundingClientRect().width / tr.querySelector("td.rendement .piste")?.getBoundingClientRect().width]))';
        $avant = $this->script($longueurs);
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("#lignes tbody.cliquable") !== null'));

        $this->cliquer('#lignes th button[data-colonne="instrument"]');
        self::assertEqualsWithDelta($avant, $this->script($longueurs), 0.001);

        $this->pilote()->findElement(WebDriverBy::id('recherche-texte'))->sendKeys('beta');
        $this->attendre(fn (): bool => 1 === $this->script('return document.querySelectorAll("tr.ligne:not([hidden])").length'));
        $beta = 'const p = document.querySelector("tr.ligne:not([hidden]) td.rendement .piste"); return p.querySelector(".barre").getBoundingClientRect().width / p.getBoundingClientRect().width';
        $avantRechargement = $this->script($beta);
        $this->navigateur->request('GET', '/?q=beta');
        self::assertEqualsWithDelta($avantRechargement, $this->script($beta), 0.001);
    }

    #[TestDox('RG-306 / RG-162 — À 1024 pixels, menu ouvert : colonne « Instrument » d\'au moins 256 pixels, le tableau défile dans son cadre jusqu\'à la neuvième colonne, pas la page')]
    public function testRG306A1024Pixels(): void
    {
        $this->portefeuille();
        $this->redimensionner(1024, 900);
        $this->navigateur->request('GET', '/');
        self::assertTrue($this->menuOuvert());

        self::assertGreaterThanOrEqual(256, $this->script('return document.querySelector("#lignes td.instrument").getBoundingClientRect().width'));
        self::assertFalse($this->pageDefile());
        self::assertTrue($this->script(<<<'JS'
            const cadre = document.querySelector('.tableau-defilant');
            cadre.scrollLeft = cadre.scrollWidth;
            const derniere = document.querySelector('#lignes thead th:last-child').getBoundingClientRect();
            return derniere.right <= cadre.getBoundingClientRect().right + 1 && document.querySelectorAll('#lignes thead th').length === 9;
            JS));
    }

    #[TestDox('RG-305 / RG-109 — Pastille d\'initiales ronde, à gauche du nom ; celle du statut reste allongée, dans sa colonne')]
    public function testRG305PastilleRonde(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');

        self::assertTrue($this->script(<<<'JS'
            return [...document.querySelectorAll('tr.ligne')].every((tr) => {
                const pastille = tr.querySelector('.initiales');
                const p = pastille.getBoundingClientRect();
                const statut = tr.querySelector('td:nth-child(2) > *').getBoundingClientRect();
                return Math.abs(p.width - p.height) < 0.5
                    && getComputedStyle(pastille).borderRadius === '50%'
                    && p.right <= tr.querySelector('td.instrument a').getBoundingClientRect().left
                    && statut.width > statut.height;
            });
            JS));
    }

    #[TestDox('RG-306 / RG-67 / RG-114 — À 360 pixels : colonne de 55 % de l\'écran au plus, pastille gardée et nom visibles pendant le défilement, nom sans espace à la ligne, rien ne transparaît')]
    public function testRG306A360Pixels(): void
    {
        $this->portefeuille();
        $this->redimensionner(360, 900);
        $this->navigateur->request('GET', '/');

        $mesures = $this->script(<<<'JS'
            const cadre = document.querySelector('.tableau-defilant');
            cadre.scrollLeft = cadre.scrollWidth;
            return [...document.querySelectorAll('#lignes tbody tr')].map((tr) => {
                const cellule = tr.querySelector('td.instrument');
                // elementFromPoint ne voit que ce qui est dans la fenêtre.
                tr.scrollIntoView({block: 'center'});
                const bord = cadre.getBoundingClientRect();
                const c = cellule.getBoundingClientRect();
                const pastille = cellule.querySelector('.initiales').getBoundingClientRect();
                const nom = cellule.querySelector('a');
                const dessus = document.elementFromPoint(c.left + c.width - 2, c.top + 2);
                return {
                    largeur: c.width,
                    visible: pastille.left >= bord.left && nom.getBoundingClientRect().right <= c.right + 0.5,
                    deborde: cellule.scrollWidth > cellule.clientWidth,
                    opaque: dessus === cellule || cellule.contains(dessus),
                    tronque: getComputedStyle(nom).textOverflow !== 'clip',
                };
            });
            JS);
        self::assertIsArray($mesures);
        foreach ($mesures as $ligne) {
            self::assertIsArray($ligne);
            $message = (string) json_encode($ligne);
            self::assertLessThanOrEqual(198.5, $ligne['largeur'], $message);
            self::assertTrue($ligne['visible'], $message);
            self::assertFalse($ligne['deborde'], $message);
            self::assertTrue($ligne['opaque'], $message);
            self::assertFalse($ligne['tronque'], $message);
        }
        self::assertFalse($this->pageDefile());
        $this->script('document.querySelector(".tableau-defilant").scrollIntoView()');
        $this->capturer('tableau-defile-360');
    }

    #[TestDox('RG-68 — Initiales des six couleurs et pastille du gain : 4,5 pour 1 avec leur fond, dans les deux thèmes, survol compris')]
    #[DataProvider('themes')]
    public function testRG68Pastilles(string $theme): void
    {
        $import = $this->import();
        foreach ($this->isinsDesSixCouleurs() as $couleur => $isin) {
            $this->enregistrerLigne($import, 'Ligne '.$couleur, $isin, '120');
        }
        $this->theme($theme);
        $this->navigateur->request('GET', '/');

        $selecteurs = ['.pastille-gain'];
        foreach (range(1, 6) as $couleur) {
            $selecteurs[] = '.initiales-'.$couleur;
        }
        self::assertSame([], $this->contrastesInsuffisants($selecteurs));
        self::assertSame([], $this->contrastesInsuffisantsAuSurvol(['.initiales-1']));
        self::assertSame(6, $this->script('return new Set([...document.querySelectorAll(".initiales")].map((e) => getComputedStyle(e).backgroundColor)).size'));
    }

    #[TestDox('RG-68 — Pastille rouge et pastille neutre du gain : 4,5 pour 1 dans les deux thèmes')]
    #[DataProvider('gains')]
    public function testRG68PastilleDuGain(string $cours, string $theme): void
    {
        $this->enregistrerLigne($this->import(), 'Alpha', 'FR0000000001', $cours);
        $this->theme($theme);
        $this->navigateur->request('GET', '/');

        self::assertSame([], $this->contrastesInsuffisants(['.pastille-gain']));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function gains(): iterable
    {
        foreach (['light', 'dark'] as $theme) {
            yield 'RG-299 — perte, '.$theme => ['80', $theme];
            yield 'RG-299 — nul, '.$theme => ['100', $theme];
        }
    }

    #[TestDox('RG-309 — Barres vertes, rouges et du CW8 : 3 pour 1 avec leur fond dans les deux thèmes, ligne survolée comprise (scénario « Ligne survolée en thème sombre »)')]
    #[DataProvider('themes')]
    public function testRG309Barres(string $theme): void
    {
        $this->portefeuille();
        $this->theme($theme);
        $this->navigateur->request('GET', '/');

        self::assertSame([], $this->barresPeuContrastees());
        foreach (['barre-positive', 'barre-negative'] as $classe) {
            $ligne = $this->pilote()->findElement(WebDriverBy::xpath('//tr[.//span[contains(@class, "'.$classe.'")]]'));
            new WebDriverActions($this->pilote())->moveToElement($ligne)->perform();
            self::assertTrue($this->script('return document.querySelector("tr.ligne:hover .'.$classe.'") !== null'));
            self::assertSame([], $this->barresPeuContrastees(), $classe.' survolée.');
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function themes(): iterable
    {
        yield 'thème clair' => ['light'];
        yield 'thème sombre' => ['dark'];
    }

    #[TestDox('RG-308 / RG-165 — Aucune animation des barres ni des pastilles, quel que soit le réglage de l\'appareil')]
    #[DataProvider('animations')]
    public function testRG308SansAnimation(bool $reduites): void
    {
        $this->portefeuille();
        $this->reduireLesAnimations($reduites);
        $this->navigateur->request('GET', '/');

        self::assertTrue($this->script(<<<'JS'
            return [...document.querySelectorAll('.barre, .piste, .initiales, .pastille-gain')].every((e) => {
                const s = getComputedStyle(e);
                return s.animationName === 'none' && parseFloat(s.transitionDuration) === 0;
            });
            JS));
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function animations(): iterable
    {
        yield 'animations permises' => [false];
        yield 'animations réduites' => [true];
    }

    #[TestDox('RG-308 — JavaScript désactivé : bloc, barres et pastilles affichés, aux mêmes longueurs, tri et recherche par rechargement compris (scénario)')]
    public function testRG308SansJavaScript(): void
    {
        $this->portefeuille();
        $largeurs = 'return [...document.querySelectorAll(".barre, .initiales")].map((e) => Math.round(e.getBoundingClientRect().width)).sort()';
        $this->navigateur->request('GET', '/?tri=instrument.desc');
        $avec = $this->script($largeurs);

        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => true]);
        $this->pilote()->get(\sprintf('http://127.0.0.1:%d/?tri=instrument.desc', self::PORT));

        self::assertSame($avec, $this->script($largeurs));
    }

    #[TestDox('RG-308 — Couleurs remplacées par l\'appareil ou impression : tous les chiffres restent lisibles')]
    #[DataProvider('affichages')]
    public function testRG308CouleursRemplaceesOuImpression(string $media, string $couleursForcees): void
    {
        $this->portefeuille();
        $this->theme('light');
        $this->cdp('Emulation.setEmulatedMedia', ['media' => $media, 'features' => [['name' => 'forced-colors', 'value' => $couleursForcees]]]);
        $this->navigateur->request('GET', '/');

        self::assertSame([], $this->contrastesInsuffisants(['#chiffres-cles dd:not(.piste)', '.pastille-gain', 'td.nombre']));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function affichages(): iterable
    {
        yield 'contraste élevé' => ['', 'active'];
        yield 'impression' => ['print', 'none'];
    }

    #[TestDox('RG-304 / RG-302 / RG-113 — Un clic sur la pastille ou sur la barre ouvre le panneau ; la touche Tab ne s\'arrête que sur les noms')]
    #[DataProvider('reperesCliquables')]
    public function testRG304Clic(string $repere): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->attendre(fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined" && document.querySelector("#lignes tbody.cliquable") !== null && document.querySelector("dialog.panneau[data-controller=panneau]") !== null'));

        $this->cliquer('tr.ligne[data-isin="FR0000000001"] '.$repere);

        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("dialog.panneau").open'), 'Le panneau ne s\'ouvre pas.');
        self::assertTrue($this->script('return location.pathname.startsWith("/ligne/")'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function reperesCliquables(): iterable
    {
        yield 'pastille' => ['.initiales'];
        yield 'barre de rendement' => ['td.rendement .piste'];
    }

    #[TestDox('RG-304 / RG-113 — Aucun arrêt de plus avec la touche Tab : d\'un nom au nom suivant')]
    public function testRG304Tabulation(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->script('document.querySelector("#lignes td.instrument a").focus()');

        $this->pilote()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);

        self::assertTrue($this->script('return document.activeElement === document.querySelectorAll("#lignes td.instrument a")[1]'));
    }

    /**
     * Lignes aux noms et aux rendements variés, avec une division sans ratio et une ligne soldée ; le CW8 est connu depuis le premier flux.
     */
    private function portefeuille(): void
    {
        self::getContainer()->get(CoursCw8Repository::class)->remplacer(array_map(F::nombre(...), ['2023-01-02' => '100', '2026-12-01' => '131']));
        $import = $this->import();
        $this->enregistrerLigne($import, 'Alpha', 'FR0000000001', '182');
        $this->enregistrerLigne($import, 'Beta Industries', 'FR0000000002', '74');
        $this->enregistrerLigne($import, '*Delisted 20250101 (Gamma SA)', 'FR0000000003', '131.5');
        $this->enregistrerLigne($import, self::NOM_SANS_ESPACE, 'FR0000000004', '100');
        $this->enregistrerLigne($import, 'Delta Technologies International', 'US0000000005', '1234.56', '-12000');
        $em = $this->entityManager();
        $ligne = F::ligne('Zeta', 'NL0000000007');
        $vendue = new Import(TypeImport::Operations, 'vendue.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        foreach ([$vendue, $ligne, F::achat($ligne, '2023-01-10', '10', '-1000', $vendue), F::vente($ligne, '2024-03-01', '10', '1150', $vendue)] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
    }

    private function import(): Import
    {
        // Les identifiants repartent de 1 après l'effacement de la base : les entités déjà lues sont oubliées.
        $this->entityManager();

        return new Import(TypeImport::Operations, 'visuel.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
    }

    /**
     * Ligne de 10 actions achetées le 10/01/2023.
     */
    private function enregistrerLigne(Import $import, string $nom, string $isin, ?string $cours, string $achat = '-1000'): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $ligne = F::ligne($nom, $isin, $cours, null === $cours ? null : '2026-12-01');
        $em->persist($import);
        $em->persist($ligne);
        $em->persist(F::achat($ligne, '2023-01-10', '10', $achat, $import));
        $em->flush();
    }

    /**
     * @return array<int, string> un code ISIN fictif par couleur
     */
    private function isinsDesSixCouleurs(): array
    {
        $isins = [];
        for ($i = 1; \count($isins) < 6; ++$i) {
            $isin = \sprintf('FR%010d', $i);
            $isins[crc32($isin) % 6 + 1] ??= $isin;
        }

        return $isins;
    }

    private function pageDefile(): bool
    {
        return true === $this->script('return document.documentElement.scrollWidth > document.documentElement.clientWidth');
    }

    private function texteDe(string $selecteur): string
    {
        $texte = $this->script(\sprintf('return document.querySelector(%s).textContent.trim()', json_encode($selecteur, \JSON_THROW_ON_ERROR)));
        self::assertIsString($texte);

        return $texte;
    }

    /**
     * @return list<array{int, int, int}> bord gauche, haut et bas de chaque élément mesuré
     */
    private function rectangles(string $js): array
    {
        $mesures = $this->script($js);
        self::assertIsArray($mesures);
        $rectangles = [];
        foreach ($mesures as $mesure) {
            self::assertIsArray($mesure);
            [$gauche, $haut, $bas] = array_values($mesure);
            self::assertIsInt($gauche);
            self::assertIsInt($haut);
            self::assertIsInt($bas);
            $rectangles[] = [$gauche, $haut, $bas];
        }

        return $rectangles;
    }

    /**
     * Nombres (chiffres clés et cases chiffrées) dont le signe, les chiffres et l'unité ne sont pas sur la même ligne.
     *
     * @return array<mixed>
     */
    private function nombresCoupes(): array
    {
        $coupes = $this->script(<<<'JS'
            const coupes = [];
            const elements = document.querySelectorAll('#chiffres-cles dd:not(.sous-ligne, .piste), #chiffres-cles .insecable, #chiffres-cles .ecart, #lignes td.total-investi, #lignes td.valeur-actuelle, #lignes td.gain, #lignes td.rendement, #lignes td.performance, #lignes td.ecart');
            for (const element of elements) {
                const texte = [...(element.querySelector('.pastille-gain') ?? element).childNodes].find((n) => n.nodeType === 3 && n.textContent.trim() !== '');
                if (!texte) { continue; }
                const plage = document.createRange();
                plage.selectNodeContents(texte);
                const hauts = new Set([...plage.getClientRects()].filter((r) => r.width > 0).map((r) => Math.round(r.top)));
                if (hauts.size > 1) { coupes.push(texte.textContent.trim()); }
            }
            return coupes;
            JS);
        self::assertIsArray($coupes);

        return $coupes;
    }

    /**
     * @return array{piste: float, barre: float, debut: float, hauteurBarre: float, hauteurTrait: float}
     */
    private function geometrie(string $isin): array
    {
        $mesures = $this->script(\sprintf(<<<'JS'
            const piste = document.querySelector('tr.ligne[data-isin="%s"] td.rendement .piste');
            const p = piste.getBoundingClientRect();
            const b = piste.querySelector('.barre').getBoundingClientRect();
            return {piste: p.width, barre: b.width, debut: b.left - p.left, hauteurBarre: b.height, hauteurTrait: parseFloat(getComputedStyle(piste, '::before').height)};
            JS, $isin));
        self::assertIsArray($mesures);
        $geometrie = [];
        foreach (['piste', 'barre', 'debut', 'hauteurBarre', 'hauteurTrait'] as $cle) {
            self::assertIsNumeric($mesures[$cle]);
            $geometrie[$cle] = (float) $mesures[$cle];
        }

        return $geometrie;
    }

    /**
     * Barres dont le contraste avec leur fond (la piste, ou le premier fond opaque derrière elle) est inférieur à 3 pour 1.
     *
     * @return array<mixed>
     */
    private function barresPeuContrastees(): array
    {
        $faibles = $this->script(<<<'JS'
            const canaux = (css) => css.match(/[\d.]+/g).map(Number);
            const luminance = (css) => {
                const [r, g, b] = canaux(css).slice(0, 3).map((v) => { const c = v / 255; return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; });
                return 0.2126 * r + 0.7152 * g + 0.0722 * b;
            };
            const fond = (element) => {
                for (let e = element; e; e = e.parentElement) {
                    const css = getComputedStyle(e).backgroundColor;
                    const c = canaux(css);
                    if ((c.length < 4 ? 1 : c[3]) > 0.99) { return css; }
                }
                return 'rgb(255, 255, 255)';
            };
            const barres = [...document.querySelectorAll('.barre')];
            if (barres.length === 0) { return ['aucune barre']; }
            return barres.map((barre) => {
                const [a, b] = [luminance(getComputedStyle(barre).backgroundColor), luminance(fond(barre.parentElement))];
                const rapport = (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
                return rapport < 3 ? barre.className + ' : ' + rapport.toFixed(2) : null;
            }).filter((x) => x !== null);
            JS);
        self::assertIsArray($faibles);

        return $faibles;
    }

    private function capturer(string $nom): void
    {
        $dossier = getenv('CAPTURES');
        if (false !== $dossier) {
            // La fenêtre est allongée pour la capture : le bloc et toutes les lignes du tableau y figurent.
            $largeur = $this->script('return window.innerWidth');
            self::assertIsInt($largeur);
            $this->redimensionner($largeur, 1700);
            $this->navigateur->takeScreenshot($dossier.'/'.$nom.'.png');
        }
    }
}
