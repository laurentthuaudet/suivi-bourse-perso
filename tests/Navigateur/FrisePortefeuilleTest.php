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
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Frise du portefeuille de la liste des lignes dans un vrai Chrome (RG-196 à RG-213, RG-76, RG-79, RG-91) : dessin, infobulles (survol et toucher),
 * recherche, panneau ouvert par-dessus, thème, panne de Chart.js, écran étroit et menu latéral.
 *
 * Cours du CW8 : un cours chaque lundi du 04/01/2021 au 07/12/2026, à 100 € puis 130 € à partir de 2026. Lignes : Sanofi (soldée, transfert du 05/01/2021,
 * vente totale du 01/03/2024), LVMH et NVIDIA Corp. (achats le même jour, le 03/02/2025, détenues).
 * Variante « nom long » : portefeuille() accepte un autre nom pour NVIDIA (255 caractères sans espace dans testRG67RG199InfobulleNomLongSurTelephone).
 */
final class FrisePortefeuilleTest extends NavigateurTestCase
{
    private const string SANOFI = 'FR0000120578';
    private const string LVMH = 'FR0000121014';
    private const string NVIDIA = 'US67066G1040';
    private const string MESSAGE_INDISPONIBLE = 'La frise ne peut pas s\'afficher. Les chiffres du portefeuille restent indiqués dans les chiffres clés et la liste des lignes.';

    /** Pointeur placé sur un jour de la frise du portefeuille : lignes de l'infobulle (null si fermée). */
    private const string POINTEUR = <<<'JS'
        const terminer = arguments[arguments.length - 1];
        import('chart.js').then(({ Chart }) => {
            const toile = document.querySelector('#frise-portefeuille canvas');
            const graphique = Chart.getChart(toile);
            const boite = toile.getBoundingClientRect();
            const x = graphique.scales.x.getPixelForValue(__JOUR__) + boite.left;
            const y = (__RANGEE__ === 'operations' ? graphique.scales.yOps.getPixelForValue(0) : graphique.chartArea.top + 8) + boite.top;
            toile.dispatchEvent(new PointerEvent('__EVENEMENT__', { clientX: x, clientY: y, pointerType: '__TYPE__', bubbles: true }));
            const infobulle = document.getElementById('frise-portefeuille-infobulle');
            terminer(infobulle.hidden ? null : [...infobulle.children].map((p) => p.textContent));
        }).catch((e) => terminer('erreur : ' + e));
        JS;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reduireLesAnimations();
    }

    protected function tearDown(): void
    {
        $this->cdp('Emulation.clearDeviceMetricsOverride', []);
        $this->cdp('Emulation.setEmulatedMedia', ['features' => []]);
        $this->cdp('Network.setBlockedURLs', ['urls' => []]);
        $this->cdp('Network.setCacheDisabled', ['cacheDisabled' => false]);
        parent::tearDown();
    }

    #[TestDox('RG-196 / RG-212 — Liste des lignes : frise du portefeuille dessinée entre les chiffres clés et la recherche, un seul graphique, légende dans l\'ordre, ni message ni <noscript> visibles')]
    public function testRG196Dessin(): void
    {
        $this->portefeuille();

        $this->ouvrirLaListe();

        self::assertSame(['chiffres-cles', 'frise-portefeuille', 'liste-lignes'], $this->script('const ids = [...document.querySelectorAll("#page-liste > *")].map((e) => e.id); const i = ids.indexOf("frise-portefeuille"); return ids.slice(i - 1, i + 2)'));
        self::assertSame(['Période de détention', 'Argent net engagé', 'Valeur du portefeuille', 'CW8 à flux identiques', 'Valeur actuelle', 'Achat ou transfert entrant', 'Vente'], $this->script('return [...document.querySelectorAll("#frise-portefeuille-legende li")].map((li) => li.textContent.trim())'));
        self::assertSame([self::jour('2021-01-05'), self::jour(date('Y-m-d'))], $this->graphique('[c.scales.x.min, c.scales.x.max]'));
        self::assertSame(['argent', 'ligne', 'cw8', 'valeur', 'achat', 'vente'], $this->graphique('c.data.datasets.map((d) => d.cle)'));
        self::assertSame(1, $this->nombreDeGraphiques());
        self::assertTrue((bool) $this->script('return document.getElementById("frise-portefeuille-indisponible").hidden'));
        self::assertSame(0, $this->script('return document.querySelector("#frise-portefeuille noscript").getClientRects().length'));
        self::assertSame('Frise du portefeuille', $this->script('return document.querySelector("#frise-portefeuille canvas").getAttribute("aria-label")'));
    }

    #[TestDox('RG-198 / RG-199 — Survol et toucher du point du 03/02/2025 : une infobulle listant l\'achat de LVMH puis celui de NVIDIA Corp. ; toucher ailleurs la ferme')]
    public function testRG199InfobulleDUnPoint(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe();
        $attendu = ['03/02/2025', 'Achat de 2 actions LVMH : -1 200,00 €', 'Achat de 10 actions NVIDIA Corp. : -1 380,00 €'];

        self::assertSame($attendu, $this->pointer('2025-02-03', 'operations'));
        self::assertSame($attendu, $this->pointer('2025-02-03', 'operations', 'pointerdown', 'touch'));
        $this->script('document.body.dispatchEvent(new PointerEvent("pointerdown", { bubbles: true, pointerType: "touch" }))');
        self::assertTrue((bool) $this->script('return document.getElementById("frise-portefeuille-infobulle").hidden'));
    }

    #[TestDox('RG-208 — Survol d\'un jour de détention : date, argent net engagé, valeur du portefeuille et CW8 ; entre deux périodes et avant la première : aucune infobulle')]
    public function testRG208InfobulleDesCourbes(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe();

        $lignes = $this->pointer('2025-06-02');
        self::assertNotNull($lignes);
        self::assertSame('02/06/2025', $lignes[0]);
        self::assertSame('Argent net engagé : 2 580,00 €', $lignes[1]);
        self::assertSame('Valeur du portefeuille : 2 580,00 €', $lignes[2]);
        self::assertStringStartsWith('CW8 à flux identiques : ', $lignes[3]);
        self::assertNull($this->pointer('2024-10-15'), 'Entre les deux périodes.');
        self::assertNull($this->pointer('2021-01-04'), 'Avant la première période.');
    }

    #[TestDox('RG-76 — Recherche puis effacement de la recherche : la frise reste la même, non redessinée')]
    public function testRG76RechercheNeRedessinePas(): void
    {
        $this->portefeuille();
        $this->ouvrirLaListe();
        $this->graphique('(window.__graphiquePortefeuille = c, 0)');

        $this->script('const champ = document.getElementById("recherche-texte"); champ.value = "sanofi"; champ.dispatchEvent(new Event("input", { bubbles: true }))');
        $this->attendre(fn (): bool => 1 === $this->script('return document.querySelectorAll("#lignes tr.ligne:not([hidden])").length'), 'La recherche n\'a pas filtré la liste.');
        self::assertTrue((bool) $this->graphique('window.__graphiquePortefeuille === c'));
        $this->script('document.getElementById("effacer-recherche").click()');
        $this->attendre(fn (): bool => 3 === $this->script('return document.querySelectorAll("#lignes tr.ligne:not([hidden])").length'), 'La recherche n\'est pas effacée.');

        self::assertTrue((bool) $this->graphique('window.__graphiquePortefeuille === c'));
        self::assertSame(1, $this->nombreDeGraphiques());
    }

    #[TestDox('RG-79 / RG-91 — Panneau d\'une ligne ouvert par-dessus la liste : deux graphiques, celui du panneau dessiné ; changement de thème : les deux redessinés, infobulles fermées')]
    public function testRG79RG91PanneauEtTheme(): void
    {
        $this->portefeuille();
        $this->theme('light');
        $this->navigateur->request('GET', '/ligne/'.$this->id(self::LVMH));
        $this->attendre(fn (): bool => 2 === $this->nombreDeGraphiques(), 'Les deux frises ne sont pas dessinées.');
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("dialog.panneau")?.open === true'), 'Le panneau ne s\'est pas ouvert.');
        $clair = $this->script('return getComputedStyle(document.documentElement).getPropertyValue("--frise-argent").trim()');

        $this->script('document.documentElement.dataset.theme = "sombre"');
        $this->attendre(fn (): bool => $clair !== $this->script('return getComputedStyle(document.documentElement).getPropertyValue("--frise-argent").trim()'));

        $this->attendre(fn (): bool => true === $this->script(<<<'JS'
            return [...document.querySelectorAll('canvas')].length === 2 && document.getElementById('frise-portefeuille-infobulle').hidden && document.getElementById('frise-infobulle').hidden;
            JS));
        $couleurs = $this->pilote()->executeAsyncScript(<<<'JS'
            const terminer = arguments[arguments.length - 1];
            import('chart.js').then(({ Chart }) => terminer(Object.values(Chart.instances).map((g) => g.data.datasets[0].borderColor + '|' + getComputedStyle(g.canvas.closest('.frise')).getPropertyValue('--frise-argent').trim())));
            JS);
        self::assertIsArray($couleurs);
        foreach ($couleurs as $paire) {
            self::assertIsString($paire);
            [$dessin, $css] = explode('|', $paire);
            self::assertSame($css, $dessin, 'Chaque frise est redessinée avec les couleurs du thème sombre.');
        }
        self::assertSame([], $this->contrastesInsuffisants(['#frise-portefeuille-legende li', '#frise-portefeuille h2']));
    }

    #[TestDox('RG-211 — Chart.js bloqué : message à la place de la frise du portefeuille, tableau et recherche utilisables')]
    public function testRG211ChartJsBloque(): void
    {
        $this->portefeuille();
        $this->cdp('Network.enable', []);
        $this->cdp('Network.setCacheDisabled', ['cacheDisabled' => true]);
        $this->cdp('Network.setBlockedURLs', ['urls' => ['*chart.js*']]);

        $this->navigateur->request('GET', '/');
        $this->attendre(fn (): bool => true === $this->script('return !document.getElementById("frise-portefeuille-indisponible").hidden'), 'Le message de RG-211 n\'est pas affiché.');

        self::assertSame(self::MESSAGE_INDISPONIBLE, $this->script('return document.getElementById("frise-portefeuille-indisponible").textContent.trim()'));
        self::assertTrue((bool) $this->script('return document.querySelector("#frise-portefeuille .frise-graphique").hidden'));
        self::assertSame(3, $this->script('return document.querySelectorAll("#lignes tr.ligne").length'));
        $this->script('const champ = document.getElementById("recherche-texte"); champ.value = "sanofi"; champ.dispatchEvent(new Event("input", { bubbles: true }))');
        $this->attendre(fn (): bool => 1 === $this->script('return document.querySelectorAll("#lignes tr.ligne:not([hidden])").length'), 'La recherche ne fonctionne plus.');
    }

    #[TestDox('RG-67 / RG-162 — 360 pixels : la frise occupe la largeur de la page sans défilement horizontal, légende passée à la ligne ; menu latéral ouvert : elle suit la largeur de la page')]
    public function testRG67RG162Largeur(): void
    {
        $this->portefeuille();
        $this->redimensionner(360);
        $this->ouvrirLaListe();

        self::assertTrue((bool) $this->script('return document.documentElement.scrollWidth <= window.innerWidth'));
        self::assertTrue((bool) $this->script('return document.getElementById("frise-portefeuille").getBoundingClientRect().right <= window.innerWidth'));
        self::assertGreaterThan(1, $this->script('return new Set([...document.querySelectorAll("#frise-portefeuille-legende li")].map((li) => li.getBoundingClientRect().top)).size'), 'La légende passe à la ligne.');

        $this->redimensionner(1280);
        $this->attendre(fn (): bool => true === $this->script('return document.getElementById("frise-portefeuille").getBoundingClientRect().width > 600'));
        $this->ouvrirLeMenu();
        $this->attendre(fn (): bool => true === $this->script('return Math.abs(document.getElementById("frise-portefeuille").getBoundingClientRect().width - document.getElementById("page-liste").getBoundingClientRect().width) < 2'), 'La frise ne suit pas la largeur de la page.');
        self::assertTrue((bool) $this->script('return document.getElementById("frise-portefeuille").getBoundingClientRect().right <= window.innerWidth'));
    }

    #[TestDox('RG-67 / RG-199 — 360 pixels, nom d\'instrument de 255 caractères sans espace : infobulle du point du 03/02/2025 ouverte, dans la fenêtre, sans défilement horizontal de la page')]
    public function testRG67RG199InfobulleNomLongSurTelephone(): void
    {
        $nom = str_repeat('N', 255);
        $this->portefeuille($nom);
        $this->redimensionner(360);
        $this->ouvrirLaListe();

        self::assertSame(['03/02/2025', 'Achat de 2 actions LVMH : -1 200,00 €', 'Achat de 10 actions '.$nom.' : -1 380,00 €'], $this->pointer('2025-02-03', 'operations'));
        $mesure = $this->script(<<<'JS'
            const infobulle = document.getElementById('frise-portefeuille-infobulle');
            const r = infobulle.getBoundingClientRect();
            return {
                ouverte: !infobulle.hidden,
                pageNeDefilePas: document.documentElement.scrollWidth <= document.documentElement.clientWidth,
                dansLaFenetre: r.left >= 0 && r.right <= window.innerWidth,
            };
            JS);
        self::assertIsArray($mesure);
        self::assertTrue($mesure['ouverte'], 'L\'infobulle est ouverte.');
        self::assertTrue($mesure['pageNeDefilePas'], 'La page ne défile pas horizontalement.');
        self::assertTrue($mesure['dansLaFenetre'], 'L\'infobulle ne dépasse pas la fenêtre.');
    }

    private function portefeuille(string $nomNvidia = 'NVIDIA Corp.'): void
    {
        $cours = [];
        for ($lundi = new \DateTimeImmutable('2021-01-04'); $lundi <= new \DateTimeImmutable('2026-12-07'); $lundi = $lundi->modify('+7 days')) {
            $cours[$lundi->format('Y-m-d')] = F::nombre($lundi->format('Y-m-d') <= '2025-12-31' ? '100' : '130');
        }
        self::getContainer()->get(CoursCw8Repository::class)->remplacer($cours);

        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'frise.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $em->persist($import);
        $sanofi = F::ligne('Sanofi', self::SANOFI);
        $lvmh = F::ligne('LVMH', self::LVMH, '600', '2026-12-07');
        $nvidia = F::ligne($nomNvidia, self::NVIDIA, '138', '2026-12-07');
        $operations = [
            F::transfert($sanofi, '2021-01-05', '30', '-2400.00', $import),
            F::vente($sanofi, '2024-03-01', '30', '2696.50', $import),
            F::achat($lvmh, '2025-02-03', '2', '-1200.00', $import),
            F::achat($nvidia, '2025-02-03', '10', '-1380.00', $import),
        ];
        foreach ([$sanofi, $lvmh, $nvidia, ...$operations] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
        foreach ([[$sanofi, ['2021-01-04' => '80', '2024-03-01' => '90']], [$lvmh, ['2025-02-03' => '600', '2026-12-07' => '600']], [$nvidia, ['2025-02-03' => '138', '2026-12-07' => '138']]] as [$ligne, $serie]) {
            $id = $ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.');
            self::getContainer()->get(CoursLigneRepository::class)->completer($id, array_map(F::nombre(...), $serie), []);
            self::getContainer()->get(EtatHistoriqueLigneRepository::class)->ecrire($id, new EtatHistorique('EUR'));
        }
    }

    private function id(string $isin): int
    {
        $id = $this->connexion()->fetchOne('SELECT id FROM ligne WHERE isin = ?', [$isin]);

        return \is_int($id) ? $id : throw new \LogicException('Ligne '.$isin.' introuvable.');
    }

    private function ouvrirLaListe(): void
    {
        $this->navigateur->request('GET', '/');
        $this->attendre(fn (): bool => null !== $this->graphique('c.data.datasets.length'), 'La frise du portefeuille n\'a pas été dessinée.');
    }

    /**
     * Valeur d'une expression sur le graphique « c » de la frise du portefeuille, par l'API publique de Chart.js ; null s'il n'existe pas encore.
     */
    private function graphique(string $expression): mixed
    {
        $json = $this->pilote()->executeAsyncScript(str_replace('__EXPRESSION__', $expression, <<<'JS'
            const terminer = arguments[arguments.length - 1];
            import('chart.js').then(({ Chart }) => {
                const toile = document.querySelector('#frise-portefeuille canvas');
                const c = toile ? Chart.getChart(toile) : undefined;
                terminer(JSON.stringify(c ? (__EXPRESSION__) : null));
            }).catch(() => terminer('null'));
            JS));

        return \is_string($json) ? json_decode($json, true, 512, \JSON_THROW_ON_ERROR) : null;
    }

    private function nombreDeGraphiques(): int
    {
        $nombre = $this->pilote()->executeAsyncScript(<<<'JS'
            const terminer = arguments[arguments.length - 1];
            import('chart.js').then(({ Chart }) => terminer(Object.keys(Chart.instances).length));
            JS);

        return \is_int($nombre) ? $nombre : -1;
    }

    /**
     * @return list<string>|null
     */
    private function pointer(string $jour, string $rangee = 'montants', string $evenement = 'pointermove', string $type = 'mouse'): ?array
    {
        $lignes = $this->pilote()->executeAsyncScript(str_replace(
            ['__JOUR__', '__RANGEE__', '__EVENEMENT__', '__TYPE__'],
            [(string) self::jour($jour), json_encode($rangee, \JSON_THROW_ON_ERROR), $evenement, $type],
            self::POINTEUR,
        ));
        self::assertTrue(null === $lignes || \is_array($lignes), 'Pointeur : '.var_export($lignes, true));

        return null === $lignes ? null : array_map(static fn (mixed $ligne): string => \is_string($ligne) ? $ligne : '', array_values($lignes));
    }

    private static function jour(string $date): int
    {
        return intdiv(new \DateTimeImmutable($date, new \DateTimeZone('UTC'))->getTimestamp(), 86_400);
    }
}
