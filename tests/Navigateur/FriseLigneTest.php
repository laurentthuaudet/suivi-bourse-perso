<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Cours\EtatHistorique;
use App\Entity\Import;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Repository\CoursCw8Repository;
use App\Repository\CoursLigneRepository;
use App\Repository\EtatHistoriqueLigneRepository;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Frise des opérations d'une ligne dans un vrai Chrome (RG-166 à RG-176) : dessin, infobulles (survol et toucher), thème, panne de
 * Chart.js, page de secours et écran de 360 pixels. Le graphique est lu par l'API publique de Chart.js, l'infobulle par son texte HTML.
 *
 * Cours du CW8 : un cours chaque lundi du 04/01/2021 au 07/12/2026, à 100 € jusqu'au 31/12/2025 puis 130 € ; les autres jours ne sont pas cotés.
 * Lignes : Sanofi soldée, LVMH détenue (achat de -1 200 € le 03/02/2025), Récente (soldée en 12 jours), Ancienne (flux avant l'historique du CW8),
 * Jour (achat et vente le même jour), Double (achat et dividende le même jour), Deuxans (détenue depuis 23 mois, daté d'après le jour courant), Divisee (division sans ratio),
 * Rachat (soldée, axe fixe, deux périodes : achat le 06/01/2025, vente totale le 03/03/2025, dividende le 07/04/2025, rachat le 02/06/2025, vente totale le 01/09/2025), Sansperiode (achats exclus, dividende retenu).
 */
final class FriseLigneTest extends NavigateurTestCase
{
    private const string SANOFI = 'FR0000120578';
    private const string LVMH = 'FR0000121014';
    private const string RACHAT = 'FR0000000009';
    private const string MESSAGE_INDISPONIBLE = 'La frise ne peut pas s\'afficher. Les opérations restent indiquées dans les flux retenus et les opérations importées.';

    /** Pointeur placé sur un jour : événement envoyé à la toile, puis lignes de l'infobulle (null si fermée). */
    private const string POINTEUR = <<<'JS'
        const terminer = arguments[arguments.length - 1];
        import('chart.js').then(({ Chart }) => {
            const toile = document.querySelector('#frise canvas');
            const graphique = Chart.getChart(toile);
            const boite = toile.getBoundingClientRect();
            const x = graphique.scales.x.getPixelForValue(__JOUR__) + boite.left;
            const y = (__RANGEE__ === 'operations' ? graphique.scales.yOps.getPixelForValue(0) : graphique.chartArea.top + 8) + boite.top;
            toile.dispatchEvent(new PointerEvent('__EVENEMENT__', { clientX: x, clientY: y, pointerType: '__TYPE__', bubbles: true }));
            const infobulle = document.getElementById('frise-infobulle');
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
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => false]);
        $this->cdp('Emulation.clearDeviceMetricsOverride', []);
        $this->cdp('Emulation.setEmulatedMedia', ['features' => []]);
        $this->cdp('Network.setBlockedURLs', ['urls' => []]);
        $this->cdp('Network.setCacheDisabled', ['cacheDisabled' => false]);
        parent::tearDown();
    }

    // RG-166, RG-176 — Dessin et légende

    #[TestDox('RG-166 / RG-176 — Panneau de Sanofi : frise dessinée entre les chiffres clés et les périodes, axe du 05/01/2021 au 01/03/2024, une bande, légende dans l\'ordre, ni message ni <noscript> visibles (CA : Ligne soldée, Ligne soldée sans division)')]
    public function testRG166RG176Dessin(): void
    {
        $this->portefeuille();

        $this->ouvrirLaFrise(self::SANOFI);

        self::assertSame(['chiffres-ligne', 'frise', 'periodes'], $this->script('const ids = [...document.querySelectorAll("turbo-frame#panneau > *")].map((e) => e.id); const i = ids.indexOf("frise"); return ids.slice(i - 1, i + 2)'));
        self::assertSame(['Période de détention', 'Argent net engagé', 'CW8 à flux identiques', 'Achat ou transfert entrant', 'Vente', 'Dividende ou autre somme'], $this->script('return [...document.querySelectorAll("#frise-legende li")].map((li) => li.textContent.trim())'));
        self::assertSame([self::jour('2021-01-05'), self::jour('2024-03-01')], $this->graphique('[c.scales.x.min, c.scales.x.max]'));
        self::assertSame([[self::jour('2021-01-05'), self::jour('2024-03-01')]], $this->donnees()['bandes']);
        self::assertTrue((bool) $this->script('return document.getElementById("frise-indisponible").hidden'));
        self::assertSame(0, $this->script('return document.querySelector("#frise noscript").getClientRects().length'), 'Le <noscript> reste masqué quand JavaScript est actif.');
        self::assertSame('Frise des opérations de Sanofi', $this->script('return document.querySelector("#frise canvas").getAttribute("aria-label")'));
        self::assertSame('img', $this->script('return document.querySelector("#frise canvas").getAttribute("role")'));
        self::assertSame(['argent', 'cw8', 'achat', 'vente', 'dividende'], $this->graphique('c.data.datasets.map((d) => d.cle)'));
    }

    #[TestDox('RG-166 — Période de détention d\'un seul jour : la bande est visible, d\'au moins 2 pixels de large')]
    public function testRG166BandeDUnJour(): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise('FR0000000005');

        $largeur = $this->graphique(<<<'JS'
            (() => {
                const toile = c.canvas;
                const contexte = toile.getContext('2d');
                const y = Math.round((c.chartArea.top + 10) * (toile.width / toile.getBoundingClientRect().width));
                const ligne = contexte.getImageData(0, y, toile.width, 1).data;
                let colonnes = 0;
                for (let i = 3; i < ligne.length; i += 4) { if (ligne[i] > 0) { colonnes += 1; } }
                return colonnes;
            })()
            JS);
        self::assertGreaterThanOrEqual(2, $largeur);
        self::assertLessThan(12, $largeur, 'La bande est étroite : seules ses colonnes sont peintes à cette hauteur.');
    }

    #[TestDox('RG-166 — C7 : ligne sans achat, sans courbe de valeur ni CW8 : aucun libellé répété sur l\'axe des montants (« 0 € » et « 1 € »)')]
    public function testRG166AxeSansLibelleRepete(): void
    {
        $this->portefeuille();

        $this->ouvrirLaFrise('FR0000000010');

        self::assertSame(['0 €', '1 €'], $this->graphique('c.scales.y.ticks.map((t) => t.label)'));
    }

    #[TestDox('RG-166 — C7 : ligne ordinaire, les graduations de l\'axe des montants et leur format « 1 000 € » sont inchangés')]
    public function testRG166AxeOrdinaireInchange(): void
    {
        $this->portefeuille();

        $this->ouvrirLaFrise(self::SANOFI);

        self::assertSame(['0 €', '500 €', '1 000 €', '1 500 €', '2 000 €', '2 500 €'], $this->graphique('c.scales.y.ticks.map((t) => t.label)'));
    }

    // RG-168, RG-172 — Infobulles des points

    #[TestDox('RG-168 — Survol de la vente de 30 actions Sanofi du 01/03/2024 : « 01/03/2024 » puis « Vente de 30 actions : 2 696,50 € » ; le dividende du 10/05/2022 et le transfert entrant ont leur infobulle (CA : Survol d\'une vente)')]
    public function testRG168SurvolDUnPoint(): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise(self::SANOFI);

        self::assertSame(['01/03/2024', 'Vente de 30 actions : 2 696,50 €'], $this->pointer('2024-03-01', 'operations'));
        self::assertSame(['10/05/2022', 'Dividende : 100,80 €'], $this->pointer('2022-05-10', 'operations'));
        self::assertSame(['05/01/2021', 'Transfert entrant de 30 actions : -2 400,00 €'], $this->pointer('2021-01-05', 'operations'));
    }

    #[TestDox('RG-167 / RG-168 — Achat et dividende le même jour : deux points superposés, une seule infobulle listant les deux, dans l\'ordre importé')]
    public function testRG168DeuxOperationsLeMemeJour(): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise('FR0000000006');

        self::assertSame(['03/03/2025', 'Achat de 2 actions : -200,00 €', 'Dividende : 5,00 €'], $this->pointer('2025-03-03', 'operations'));
        self::assertSame(2, $this->graphique('c.data.datasets.filter((d) => ["achat", "dividende"].includes(d.cle) && d.data.some((p) => p.x === '.self::jour('2025-03-03').')).length'));
    }

    #[TestDox('RG-168 — Écran tactile : l\'infobulle s\'ouvre au toucher, reste après le relâchement et disparaît au toucher d\'un autre endroit')]
    public function testRG168Toucher(): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise(self::SANOFI);

        $lignes = $this->pointer('2024-03-01', 'operations', 'pointerdown', 'touch');
        $apresRelachement = $this->script('document.querySelector("#frise canvas").dispatchEvent(new PointerEvent("pointerleave", { pointerType: "touch", bubbles: true })); return document.getElementById("frise-infobulle").hidden');
        $this->script('document.body.dispatchEvent(new PointerEvent("pointerdown", { pointerType: "touch", bubbles: true }))');

        self::assertSame(['01/03/2024', 'Vente de 30 actions : 2 696,50 €'], $lignes);
        self::assertFalse($apresRelachement);
        self::assertTrue((bool) $this->script('return document.getElementById("frise-infobulle").hidden'));
    }

    #[TestDox('RG-172 — Point « Valeur actuelle » de LVMH : « Valeur actuelle : 1 400,00 € » et « CW8 à flux identiques : 1 560,00 € » ; la courbe CW8 s\'arrête à ce jour, l\'axe va jusqu\'à aujourd\'hui (CA : Comparaison au bout de la frise)')]
    public function testRG172ValeurActuelle(): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise(self::LVMH);
        $valeur = self::tableau($this->donnees()['valeur']);
        self::assertIsInt($valeur['j']);

        $lignes = $this->pilote()->executeAsyncScript(str_replace('__JOUR__', (string) $valeur['j'], <<<'JS'
            const terminer = arguments[arguments.length - 1];
            import('chart.js').then(({ Chart }) => {
                const toile = document.querySelector('#frise canvas');
                const c = Chart.getChart(toile);
                const boite = toile.getBoundingClientRect();
                const x = c.scales.x.getPixelForValue(__JOUR__) + boite.left;
                const y = c.scales.y.getPixelForValue(c.data.datasets.find((d) => d.cle === 'valeur').data[0].y) + boite.top;
                toile.dispatchEvent(new PointerEvent('pointermove', { clientX: x, clientY: y, pointerType: 'mouse', bubbles: true }));
                terminer([...document.getElementById('frise-infobulle').children].map((p) => p.textContent));
            });
            JS));

        self::assertSame(['30/11/2026', 'Valeur actuelle : 1 400,00 €', 'CW8 à flux identiques : 1 560,00 €'], $lignes);
        self::assertSame(self::jour('2026-11-30'), $this->graphique('c.data.datasets.find((d) => d.cle === "cw8").data.at(-1).x'));
        self::assertSame(self::jour($this->aujourdhui()->format('Y-m-d')), $this->graphique('c.scales.x.max'));
    }

    #[TestDox('RG-172 / RG-171 — Point « Valeur actuelle » d\'une ligne détenue dont la courbe CW8 n\'est pas tracée (flux antérieur à l\'historique) : « Valeur actuelle : 130,00 € » seule, sans « CW8 à flux identiques » (C4)')]
    public function testRG172ValeurActuelleSansCourbeCw8(): void
    {
        $this->portefeuille();
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'ancienne-detenue.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $ligne = F::ligne('Ancienne détenue', 'FR0000000011', '130', '2026-11-30');
        foreach ([$import, $ligne, F::achat($ligne, '2020-01-02', '1', '-100.00', $import)] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
        $this->ouvrirLaFrise('FR0000000011');
        self::assertNotNull($this->script('return document.getElementById("frise-cours-inconnu")'), 'Courbe CW8 non tracée.');
        $valeur = self::tableau($this->donnees()['valeur']);
        self::assertIsInt($valeur['j']);

        $lignes = $this->pilote()->executeAsyncScript(str_replace('__JOUR__', (string) $valeur['j'], <<<'JS'
            const terminer = arguments[arguments.length - 1];
            import('chart.js').then(({ Chart }) => {
                const toile = document.querySelector('#frise canvas');
                const c = Chart.getChart(toile);
                const boite = toile.getBoundingClientRect();
                const x = c.scales.x.getPixelForValue(__JOUR__) + boite.left;
                const y = c.scales.y.getPixelForValue(c.data.datasets.find((d) => d.cle === 'valeur').data[0].y) + boite.top;
                toile.dispatchEvent(new PointerEvent('pointermove', { clientX: x, clientY: y, pointerType: 'mouse', bubbles: true }));
                terminer([...document.getElementById('frise-infobulle').children].map((p) => p.textContent));
            });
            JS));

        self::assertSame(['30/11/2026', 'Valeur actuelle : 130,00 €'], $lignes);
        self::assertNotContains('cw8', self::tableau($this->graphique('c.data.datasets.map((d) => d.cle)')));
    }

    #[TestDox('RG-168 — Souris qui quitte la frise : l\'infobulle se ferme (C5)')]
    public function testRG168FermetureQuandLaSourisQuitteLaFrise(): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise(self::SANOFI);

        self::assertSame(['01/03/2024', 'Vente de 30 actions : 2 696,50 €'], $this->pointer('2024-03-01', 'operations'));
        self::assertFalse($this->script('return document.getElementById("frise-infobulle").hidden'), 'Infobulle ouverte.');

        $ferme = $this->script('document.querySelector("#frise canvas").dispatchEvent(new PointerEvent("pointerleave", { pointerType: "mouse", bubbles: true })); return document.getElementById("frise-infobulle").hidden');

        self::assertTrue($ferme, 'La souris quitte la frise : l\'infobulle disparaît.');
    }

    // RG-173 — Infobulle des courbes

    #[TestDox('RG-173 — LVMH : jour coté, jour non coté (cours du dernier jour coté), après la fin de la courbe (argent net seul), rangée des points hors d\'un point (CA : Survol d\'un jour entre deux opérations)')]
    public function testRG173InfobulleDesCourbes(): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise(self::LVMH);

        self::assertSame(['01/06/2026', 'Argent net engagé : 1 200,00 €', 'CW8 à flux identiques : 1 560,00 €'], $this->pointer('2026-06-01'));
        self::assertSame(['03/06/2026', 'Argent net engagé : 1 200,00 €', 'CW8 à flux identiques : 1 560,00 €'], $this->pointer('2026-06-03'));
        self::assertSame(['05/12/2026', 'Argent net engagé : 1 200,00 €'], $this->pointer('2026-12-05'));
        self::assertSame(['03/06/2026', 'Argent net engagé : 1 200,00 €', 'CW8 à flux identiques : 1 560,00 €'], $this->pointer('2026-06-03', 'operations'));
    }

    #[TestDox('RG-173 — Survol d\'un jour antérieur au premier flux (axe étendu à 30 jours) : pas d\'infobulle ; RG-166 : l\'axe de la ligne soldée en 12 jours couvre 30 jours')]
    public function testRG173AvantLePremierFlux(): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise('FR0000000004');

        self::assertSame(30, $this->graphique('c.scales.x.max - c.scales.x.min'));
        self::assertNull($this->pointer('2026-02-20'));
        self::assertSame(['03/03/2026', 'Argent net engagé : 100,00 €', 'CW8 à flux identiques : 100,00 €'], $this->pointer('2026-03-03'));
    }

    #[TestDox('RG-171 / RG-173 — Flux antérieur à l\'historique du CW8 : message avec la date, ni courbe ni « CW8 à flux identiques » dans la légende ni dans l\'infobulle (CA : Flux antérieur à l\'historique du CW8)')]
    public function testRG171CourbeNonTracee(): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise('FR0000000003');

        self::assertSame('Cours du CW8 inconnu au 02/01/2020 : le placement CW8 n\'est pas tracé.', $this->script('return document.getElementById("frise-cours-inconnu").textContent.trim()'));
        self::assertSame(['argent', 'achat', 'vente'], $this->graphique('c.data.datasets.map((d) => d.cle)'));
        self::assertNotContains('CW8 à flux identiques', self::tableau($this->script('return [...document.querySelectorAll("#frise-legende li")].map((li) => li.textContent.trim())')));
        self::assertSame(['02/03/2020', 'Argent net engagé : 100,00 €'], $this->pointer('2020-03-02'));
    }

    // RG-191, RG-173 — Courbes interrompues hors détention

    #[TestDox('RG-191 — Ligne soldée puis rachetée : les séries des courbes sont coupées entre les deux périodes (un point sans valeur que Chart.js ne relie pas), aucun trait entre le 03/03/2025 et le 02/06/2025 (scénario « Deux périodes de détention »)')]
    public function testRG191CoupureEntreDeuxPeriodes(): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise(self::RACHAT);

        self::assertSame(['argent', 'cw8', 'achat', 'vente', 'dividende'], $this->graphique('c.data.datasets.map((d) => d.cle)'));
        foreach (['argent' => 0, 'cw8' => 1] as $cle => $indice) {
            self::assertSame(
                [self::jour('2025-03-04')],
                $this->graphique('c.data.datasets.find((d) => d.cle === "'.$cle.'").data.filter((p) => Number.isNaN(p.y)).map((p) => p.x)'),
                'Coupure de « '.$cle.' » au lendemain de la vente totale.',
            );
            self::assertSame(1, $this->graphique('c.getDatasetMeta('.$indice.').data.filter((p) => p.skip).length'), 'Chart.js ne relie pas le point de coupure.');
            self::assertSame(
                [],
                $this->graphique('c.data.datasets.find((d) => d.cle === "'.$cle.'").data.filter((p) => !Number.isNaN(p.y) && p.x > '.self::jour('2025-03-03').' && p.x < '.self::jour('2025-06-02').')'),
                'Aucun point de « '.$cle.' » entre les deux périodes.',
            );
        }
        self::assertSame(110, $this->graphique('c.data.datasets.find((d) => d.cle === "argent").data.find((p) => p.x === '.self::jour('2025-06-02').').y'), 'L\'argent net engagé repart de zéro au rachat (RG-195).');
        self::assertSame(0, $this->script('return document.querySelectorAll("#frise-sans-periode").length'), 'Pas de message d\'absence de période.');
    }

    #[TestDox('RG-191 — Période d\'un seul jour (achat et vente le même jour) : le point unique de chaque courbe reçoit un rayon visible, les points d\'une période plus longue n\'en ont pas')]
    public function testRG191PointIsole(): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise('FR0000000005');

        self::assertSame([3, 3], $this->graphique('[0, 1].map((i) => c.getDatasetMeta(i).data[0].options.radius)'));

        $this->ouvrirLaFrise(self::SANOFI);

        self::assertSame(0, $this->graphique('Math.max(...c.getDatasetMeta(0).data.map((p) => p.options.radius))'));
    }

    #[TestDox('RG-173 — Survol d\'un jour de la ligne soldée puis rachetée : infobulle le jour de la vente totale (valeurs avant la vente) et le jour du rachat ; aucune le lendemain, entre les deux périodes, sur la rangée des points hors d\'un point, ni après la dernière vente d\'une ligne soldée (scénarios « Survol entre deux périodes », « Vente totale avec plus-value »)')]
    public function testRG173EntreDeuxPeriodes(): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise(self::RACHAT);

        self::assertSame(['03/03/2025', 'Argent net engagé : 100,00 €', 'CW8 à flux identiques : 100,00 €'], $this->pointer('2025-03-03'));
        self::assertNull($this->pointer('2025-03-04'));
        self::assertNull($this->pointer('2025-04-10'));
        self::assertNull($this->pointer('2025-04-28', 'operations'));
        self::assertSame(['02/06/2025', 'Argent net engagé : 110,00 €', 'CW8 à flux identiques : 110,00 €'], $this->pointer('2025-06-02'));

        $this->ouvrirLaFrise(self::SANOFI);

        self::assertNotNull($this->pointer('2024-03-01'));
        self::assertNull($this->pointer('2024-03-02'));
    }

    #[TestDox('RG-194 / RG-173 — Achats tous exclus, dividende retenu : la frise est dessinée sans courbe (axe et point du dividende), avec le message de RG-194 et sans message de RG-175 ; aucune infobulle hors du point du dividende (scénario « Achats tous exclus »)')]
    public function testRG194FriseSansPeriode(): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise('FR0000000010');

        self::assertSame(['dividende'], $this->graphique('c.data.datasets.map((d) => d.cle)'));
        self::assertSame('Aucune période de détention : les courbes ne sont pas tracées.', $this->script('return document.getElementById("frise-sans-periode").textContent.trim()'));
        self::assertTrue((bool) $this->script('return document.getElementById("frise-indisponible").hidden'));
        self::assertNull($this->pointer('2025-03-03'));
        self::assertNull($this->pointer('2025-03-03', 'operations'));
        self::assertSame(['07/04/2025', 'Dividende : 5,00 €'], $this->pointer('2025-04-07', 'operations'));
    }

    #[TestDox('RG-168 / RG-173 — Point d\'opération hors détention (dividende du 07/04/2025 entre deux périodes) : il garde son infobulle de RG-168')]
    public function testRG168PointHorsDetention(): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise(self::RACHAT);

        self::assertSame(['07/04/2025', 'Dividende : 5,00 €'], $this->pointer('2025-04-07', 'operations'));
    }
    // RG-177, RG-173, RG-176, RG-178 — Valeur de la ligne

    #[TestDox('RG-177 / RG-176 / RG-173 — LVMH avec historique conservé : courbe « Valeur de la ligne » dessinée entre « Argent net engagé » et le CW8, valeur de l\'infobulle du 01/06/2026, dernier point égal à la valeur actuelle (CA : Achat puis hausse du cours)')]
    public function testRG177CourbeValeurDeLaLigne(): void
    {
        $this->portefeuille();
        $this->conserverHistoriqueLvmh();
        $this->ouvrirLaFrise(self::LVMH);

        self::assertSame(['argent', 'ligne', 'cw8', 'valeur', 'achat'], $this->graphique('c.data.datasets.map((d) => d.cle)'));
        self::assertContains('Valeur de la ligne', self::tableau($this->script('return [...document.querySelectorAll("#frise-legende li")].map((li) => li.textContent.trim())')));
        self::assertContains('Valeur de la ligne : 1 300,00 €', self::tableau($this->pointer('2026-06-01')));
        self::assertSame(1400, $this->graphique('c.data.datasets.find((d) => d.cle === "ligne").data.at(-1).y'));
        self::assertSame(0, $this->script('return document.querySelectorAll("#frise-valeur-ligne-absente").length'));
    }

    #[TestDox('RG-178 — Ligne sans historique de cours conservé : message avec la date du premier flux, pas de courbe ni de légende « Valeur de la ligne », le reste de la frise tracé')]
    public function testRG178CourbeAbsente(): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise('FR0000000003');

        self::assertSame('Cours de Ancienne inconnu au 02/01/2020 : la valeur de la ligne n\'est pas tracée.', $this->script('return document.getElementById("frise-valeur-ligne-absente").textContent.trim()'));
        self::assertNotContains('ligne', self::tableau($this->graphique('c.data.datasets.map((d) => d.cle)')));
        self::assertNotContains('Valeur de la ligne', self::tableau($this->script('return [...document.querySelectorAll("#frise-legende li")].map((li) => li.textContent.trim())')));
        self::assertContains('argent', self::tableau($this->graphique('c.data.datasets.map((d) => d.cle)')));
    }

    #[TestDox('RG-173 — LVMH avec courbe : infobulle complète d\'un jour coté et d\'un jour non coté, dans l\'ordre Argent net engagé, Valeur de la ligne, CW8 ; après la valeur actuelle, plus de « Valeur de la ligne » (CA : Survol d\'un jour entre deux opérations)')]
    public function testRG173InfobulleAvecCourbe(): void
    {
        $this->portefeuille();
        $this->conserverHistoriqueLvmh();
        $this->ouvrirLaFrise(self::LVMH);

        self::assertSame(['01/06/2026', 'Argent net engagé : 1 200,00 €', 'Valeur de la ligne : 1 300,00 €', 'CW8 à flux identiques : 1 560,00 €'], $this->pointer('2026-06-01'));
        self::assertSame(['03/06/2026', 'Argent net engagé : 1 200,00 €', 'Valeur de la ligne : 1 300,00 €', 'CW8 à flux identiques : 1 560,00 €'], $this->pointer('2026-06-03'));
        self::assertSame(['05/12/2026', 'Argent net engagé : 1 200,00 €'], $this->pointer('2026-12-05'));
    }

    #[TestDox('RG-173 / RG-166 — Ligne soldée en 12 jours avec courbe : survol d\'un jour de l\'axe étendu avant le premier jour de détention sans infobulle, puis infobulle avec « Valeur de la ligne »')]
    public function testRG173AvantLePremierJourAvecCourbe(): void
    {
        $this->portefeuille();
        self::getContainer()->get(CoursLigneRepository::class)->completer($this->id('FR0000000004'), ['2026-03-02' => F::nombre('100'), '2026-03-13' => F::nombre('100')], []);
        self::getContainer()->get(EtatHistoriqueLigneRepository::class)->ecrire($this->id('FR0000000004'), new EtatHistorique('EUR'));
        $this->ouvrirLaFrise('FR0000000004');

        self::assertContains('ligne', self::tableau($this->graphique('c.data.datasets.map((d) => d.cle)')));
        self::assertNull($this->pointer('2026-02-20'));
        self::assertSame(['03/03/2026', 'Argent net engagé : 100,00 €', 'Valeur de la ligne : 100,00 €', 'CW8 à flux identiques : 100,00 €'], $this->pointer('2026-03-03'));
    }

    #[TestDox('RG-68 / RG-91 / RG-177 — Dans les deux thèmes, la couleur de la courbe diffère de celle du CW8 et des points d\'achat et contraste d\'au moins 3 pour 1 avec le fond ; elle change avec le thème sans rechargement ; légende d\'au moins 4,5 pour 1')]
    public function testRG177Theme(): void
    {
        $this->portefeuille();
        $this->conserverHistoriqueLvmh();
        $this->theme('light');
        $this->ouvrirLaFrise(self::LVMH);
        $couleurClair = $this->graphique('c.data.datasets.find((d) => d.cle === "ligne").borderColor');
        self::assertSame([], $this->contrastesInsuffisants(['#frise-legende li']));
        $this->verifierCouleurDeLaCourbe();

        $this->script('document.documentElement.dataset.theme = "sombre"');
        $this->attendre(fn (): bool => $couleurClair !== $this->graphique('c.data.datasets.find((d) => d.cle === "ligne").borderColor'), 'La courbe n\'a pas changé de couleur.');

        self::assertSame([], $this->contrastesInsuffisants(['#frise-legende li']));
        $this->verifierCouleurDeLaCourbe();
    }

    // RG-91, RG-68 — Thème

    #[TestDox('RG-91 / RG-68 — Changement de thème panneau ouvert : couleurs relues, frise redessinée sans rechargement, infobulle fermée ; graduations, légende et infobulle d\'au moins 4,5 pour 1 dans les deux thèmes')]
    public function testRG91RG68Theme(): void
    {
        $this->portefeuille();
        $this->theme('light');
        $this->ouvrirLaFrise(self::SANOFI);
        $couleurClair = $this->graphique('c.data.datasets[0].borderColor');
        self::assertNotNull($this->pointer('2024-03-01', 'operations'));
        self::assertSame([], $this->contrastesInsuffisants(['#frise-legende li', '#frise-infobulle p']));
        self::assertGreaterThanOrEqual(4.5, $this->contrasteDesGraduations());

        $this->script('document.documentElement.dataset.theme = "sombre"');
        $this->attendre(fn (): bool => $couleurClair !== $this->graphique('c.data.datasets[0].borderColor'), 'La frise n\'a pas changé de couleurs.');

        self::assertTrue((bool) $this->script('return document.getElementById("frise-infobulle").hidden'), 'L\'infobulle est fermée par le changement de thème.');
        self::assertSame(1, $this->script('return document.querySelectorAll("#frise canvas").length'));
        self::assertNotNull($this->pointer('2024-03-01', 'operations'));
        self::assertSame([], $this->contrastesInsuffisants(['#frise-legende li', '#frise-infobulle p']));
        self::assertGreaterThanOrEqual(4.5, $this->contrasteDesGraduations());
    }

    // RG-175 — Frise indisponible

    #[TestDox('RG-175 — Chart.js bloqué : message à la place de la frise, périodes et flux retenus affichés, boutons « Exclure », « Réintégrer » et « Saisir le ratio » utilisables (CA : JavaScript désactivé, échec du dessin)')]
    public function testRG175ChartJsBloque(): void
    {
        $this->portefeuille();
        $this->cdp('Network.enable', []);
        $this->cdp('Network.setCacheDisabled', ['cacheDisabled' => true]);
        $this->cdp('Network.setBlockedURLs', ['urls' => ['*chart.js*']]);

        $this->navigateur->request('GET', '/ligne/'.$this->id(self::SANOFI));
        $this->attendre(fn (): bool => true === $this->script('return document.getElementById("frise-indisponible") !== null && !document.getElementById("frise-indisponible").hidden'), 'Le message de RG-175 n\'est pas affiché.');

        self::assertSame(self::MESSAGE_INDISPONIBLE, $this->script('return document.getElementById("frise-indisponible").textContent.trim()'));
        self::assertTrue((bool) $this->script('return document.querySelector("#frise .frise-graphique").hidden'));
        self::assertSame(3, $this->script('return document.querySelectorAll("#historique tr.element").length'));
        self::assertTrue((bool) $this->script('return document.querySelector("#periodes .periode") !== null'));
        $this->attendrePanneauOuvert();
        $this->cliquer('button[aria-label="Exclure : Dividende du 10/05/2022"]');
        $this->attendre(fn (): bool => 'Opération exclue du calcul.' === $this->script('return document.getElementById("messages-panneau").textContent.trim()'), 'Message d\'exclusion absent.');
        self::assertSame(2, $this->script('return document.querySelectorAll("#flux tr.flux").length'));
        self::assertTrue((bool) $this->script('return !document.getElementById("frise-indisponible").hidden'));

        $this->cliquer('button[aria-label="Réintégrer : Dividende du 10/05/2022"]');
        $this->attendre(fn (): bool => 'Opération réintégrée dans le calcul.' === $this->script('return document.getElementById("messages-panneau").textContent.trim()'), 'Message de réintégration absent.');
        self::assertSame(3, $this->script('return document.querySelectorAll("#flux tr.flux").length'));

        $this->navigateur->request('GET', '/ligne/'.$this->id('FR0000000008'));
        $this->attendre(fn (): bool => true === $this->script('return document.getElementById("frise-indisponible") !== null && !document.getElementById("frise-indisponible").hidden'), 'Le message de RG-175 n\'est pas affiché.');
        $this->attendrePanneauOuvert();
        $this->cliquerOuvreur('dialog.panneau button.ratio');
        $this->attendreBoiteOuverte();
    }

    #[TestDox('RG-175 — Contexte de dessin indisponible : même message')]
    public function testRG175ContexteIndisponible(): void
    {
        $this->portefeuille();
        $this->injecterAvantChargement('HTMLCanvasElement.prototype.getContext = function () { return null; };');

        $this->navigateur->request('GET', '/ligne/'.$this->id(self::SANOFI));
        $this->attendre(fn (): bool => true === $this->script('return document.getElementById("frise-indisponible") !== null && !document.getElementById("frise-indisponible").hidden'), 'Le message de RG-175 n\'est pas affiché.');

        self::assertSame(self::MESSAGE_INDISPONIBLE, $this->script('return document.getElementById("frise-indisponible").textContent.trim()'));
    }

    #[TestDox('RG-175 — Page de secours (sans boîte de dialogue) avec JavaScript : la frise y est dessinée')]
    public function testRG175PageDeSecours(): void
    {
        $this->portefeuille();
        $this->injecterAvantChargement('HTMLDialogElement.prototype.showModal = undefined;');

        $this->ouvrirLaFrise(self::SANOFI, false);

        self::assertTrue((bool) $this->script('return document.getElementById("frise-indisponible").hidden'));
        self::assertSame(['argent', 'cw8', 'achat', 'vente', 'dividende'], $this->graphique('c.data.datasets.map((d) => d.cle)'));
    }

    // Outillage des tests : aucun clic tant que la frise peut encore décaler la page

    #[TestDox('Outillage — Un clic attend que la frise soit dans son état final : $etat')]
    #[TestWith(['graphique'])]
    #[TestWith(['indisponible'])]
    public function testClicApresLaFrise(string $etat): void
    {
        $this->portefeuille();
        $this->ouvrirLaFrise('FR0000000008');
        // La frise est remise dans son état d'attente, puis passe dans l'état final demandé un peu après le début du clic.
        $this->script(\sprintf(<<<'JS'
            const cible = (nom) => document.querySelector(`#frise [data-frise-target="${nom}"]`);
            cible('graphique').hidden = true;
            cible('indisponible').hidden = true;
            document.addEventListener('click', () => { window.__friseAuClic = !cible('%1$s').hidden; }, { once: true, capture: true });
            setTimeout(() => { cible('%1$s').hidden = false; }, 1500);
            JS, $etat));

        $this->cliquerOuvreur('dialog.panneau button.ratio');
        $this->attendreBoiteOuverte();

        self::assertTrue($this->script('return window.__friseAuClic'), 'Le clic est parti avant la fin de la frise.');
    }

    // Cycle de vie

    #[TestDox('RG-166 — Deux panneaux ouverts successivement : un seul graphique vivant à la fois, pas de fuite')]
    public function testRG166DeuxPanneauxSuccessifs(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->attendre(fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined" && document.querySelector("dialog.panneau[data-controller=panneau]:not([data-secours])") !== null'));

        foreach ([self::SANOFI, self::LVMH, self::SANOFI] as $isin) {
            $this->cliquer('tr.ligne[data-isin="'.$isin.'"] td.instrument a');
            $this->attendre(fn (): bool => null !== $this->graphique('c.data.datasets.length') && true === $this->script('return document.querySelector("dialog.panneau #resume")?.textContent.includes("'.(self::SANOFI === $isin ? 'Soldée' : 'Détenue').'") === true'), 'La frise de '.$isin.' n\'est pas dessinée.');
            $this->attendrePanneauOuvert();
            self::assertSame(1, $this->nombreDeGraphiques());
            $this->cliquer('#fermer-panneau');
            $this->attendre(fn (): bool => true === $this->script('return document.querySelector("dialog.panneau")?.open === false'));
        }
    }

    // RG-67, RG-166 — Écran de 360 pixels

    #[TestDox('RG-67 / RG-166 — 360 pixels de large : la frise occupe la largeur du panneau sans défilement horizontal, la légende passe à la ligne, des libellés de graduations mensuelles sont sautés sans chevauchement, graduations régulières')]
    public function testRG67RG166EcranEtroit(): void
    {
        $this->portefeuille();
        $this->redimensionner(360);

        $this->ouvrirLaFrise('FR0000000007');

        self::assertSame('mois', $this->donnees()['graduations']);
        self::assertTrue((bool) $this->script('const p = document.querySelector("dialog.panneau"); return p.scrollWidth <= p.clientWidth && document.documentElement.scrollWidth <= document.documentElement.clientWidth'));
        self::assertTrue((bool) $this->script('const t = document.querySelector("#frise canvas").getBoundingClientRect(); const p = document.querySelector("dialog.panneau").getBoundingClientRect(); return t.right <= p.right + 1 && t.width > 200'));
        self::assertGreaterThan(1, $this->script('return new Set([...document.querySelectorAll("#frise-legende li")].map((li) => li.offsetTop)).size'), 'La légende passe à la ligne.');
        $reglages = self::tableau($this->graphique(<<<'JS'
            (() => {
                const total = [];
                const debut = new Date(c.scales.x.min * 86400000);
                for (let a = debut.getUTCFullYear(), m = debut.getUTCMonth(); ; m += 1) {
                    const jour = Date.UTC(a, m, 1) / 86400000;
                    if (jour > c.scales.x.max) { break; }
                    if (jour >= c.scales.x.min) { total.push(jour); }
                }
                const ticks = c.scales.x.ticks.map((t) => t.value);
                const indices = ticks.map((v) => total.indexOf(v));
                const pas = new Set(indices.slice(1).map((v, i) => v - indices[i]));
                const ctx = c.ctx;
                ctx.font = '12px ' + Chart.defaults.font.family;
                let chevauchement = false;
                for (let i = 1; i < ticks.length; i += 1) {
                    const largeurs = [i - 1, i].map((k) => ctx.measureText(c.options.scales.x.ticks.callback(ticks[k])).width);
                    if (c.scales.x.getPixelForValue(ticks[i]) - c.scales.x.getPixelForValue(ticks[i - 1]) < (largeurs[0] + largeurs[1]) / 2) { chevauchement = true; }
                }
                return { total: total.length, affiches: ticks.length, pas: [...pas], chevauchement, horsListe: indices.includes(-1) };
            })()
            JS));
        self::assertGreaterThanOrEqual(22, $reglages['total']);
        self::assertLessThan($reglages['total'], $reglages['affiches'], 'Des libellés sont sautés.');
        self::assertCount(1, self::tableau($reglages['pas']), 'Les graduations affichées restent régulières.');
        self::assertFalse($reglages['chevauchement']);
        self::assertFalse($reglages['horsListe']);
    }

    #[TestDox('RG-167 / RG-176 / RG-220 / RG-221 — 360 pixels : libellé le plus long sans débordement du panneau ni de la page, infobulle dans la fenêtre')]
    public function testRG221LibelleLongSurTelephone(): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::OperationsSurTitres, 'titres.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $ligne = F::ligne('Alpha', 'FR0000000001');
        $operations = [
            F::achat($ligne, '2025-01-02', '1', '-100.00', $import),
            F::operation($ligne, TypeOperation::ContrePassationScission, '2025-03-03', null, '-3.20', $import),
            F::operation($ligne, TypeOperation::Fusion, '2025-06-02', null, null, $import),
        ];
        foreach ([$import, $ligne, ...$operations] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
        $this->redimensionner(360);

        $this->ouvrirLaFrise('FR0000000001');

        self::assertSame(['03/03/2025', 'Scission ou distribution de BSA - Contre-passation : -3,20 €'], $this->pointer('2025-03-03', 'operations'));
        self::assertTrue((bool) $this->script('const r = document.getElementById("frise-infobulle").getBoundingClientRect(); return r.left >= 0 && r.right <= window.innerWidth'), 'L\'infobulle reste dans la fenêtre.');
        self::assertSame(['02/06/2025', 'Fusion'], $this->pointer('2025-06-02', 'operations'));
        self::assertTrue((bool) $this->script('const p = document.querySelector("dialog.panneau"); return p.scrollWidth <= p.clientWidth && document.documentElement.scrollWidth <= document.documentElement.clientWidth'), 'Aucun défilement horizontal.');
        self::assertSame(['Dividende ou autre somme', 'Division ou autre événement de titres'], \array_slice(self::tableau($this->script('return [...document.querySelectorAll("#frise-legende li")].map((li) => li.textContent.trim())')), -2));
    }

    private function portefeuille(): void
    {
        $cours = [];
        for ($lundi = new \DateTimeImmutable('2021-01-04'); $lundi <= new \DateTimeImmutable('2026-12-07'); $lundi = $lundi->modify('+7 days')) {
            $cours[$lundi->format('Y-m-d')] = F::nombre($lundi->format('Y-m-d') <= '2025-12-31' ? '100' : '130');
        }
        self::getContainer()->get(CoursCw8Repository::class)->remplacer($cours);

        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'frise.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $em->persist($import);
        $sanofi = F::ligne('Sanofi', self::SANOFI, '95', '2026-11-30');
        $lvmh = F::ligne('LVMH', self::LVMH, '700', '2026-11-30');
        $recente = F::ligne('Récente', 'FR0000000004');
        $ancienne = F::ligne('Ancienne', 'FR0000000003');
        $jour = F::ligne('Jour', 'FR0000000005');
        $double = F::ligne('Double', 'FR0000000006');
        $deuxans = F::ligne('Deuxans', 'FR0000000007', '100', '2026-12-01');
        $divisee = F::ligne('Divisee', 'FR0000000008');
        $rachat = F::ligne('Rachat', self::RACHAT);
        $sansPeriode = F::ligne('Sansperiode', 'FR0000000010');
        $operations = [
            F::transfert($sanofi, '2021-01-05', '30', '-2400.00', $import),
            F::dividende($sanofi, '2022-05-10', '100.80', $import),
            F::vente($sanofi, '2024-03-01', '30', '2696.50', $import),
            F::achat($lvmh, '2025-02-03', '2', '-1200.00', $import),
            F::achat($recente, '2026-03-02', '1', '-100.00', $import),
            F::vente($recente, '2026-03-13', '1', '100.00', $import),
            F::achat($ancienne, '2020-01-02', '1', '-100.00', $import),
            F::vente($ancienne, '2020-06-01', '1', '120.00', $import),
            F::achat($jour, '2025-03-03', '1', '-100.00', $import),
            F::vente($jour, '2025-03-03', '1', '110.00', $import),
            F::achat($double, '2025-03-03', '2', '-200.00', $import),
            F::dividende($double, '2025-03-03', '5.00', $import),
            F::achat($deuxans, $this->aujourdhui()->modify('-23 months')->format('Y-m-d'), '1', '-100.00', $import),
            F::achat($divisee, '2025-01-02', '1', '-100.00', $import),
            F::division($divisee, '2025-06-01', null, $import),
            F::achat($rachat, '2025-01-06', '1', '-100.00', $import),
            F::vente($rachat, '2025-03-03', '1', '120.00', $import),
            F::dividende($rachat, '2025-04-07', '5.00', $import),
            F::achat($rachat, '2025-06-02', '1', '-110.00', $import),
            F::vente($rachat, '2025-09-01', '1', '130.00', $import),
            F::exclue(F::achat($sansPeriode, '2025-01-06', '1', '-100.00', $import)),
            F::exclue(F::vente($sansPeriode, '2025-03-03', '1', '120.00', $import)),
            F::dividende($sansPeriode, '2025-04-07', '5.00', $import),
        ];
        foreach ([$sanofi, $lvmh, $recente, $ancienne, $jour, $double, $deuxans, $divisee, $rachat, $sansPeriode, ...$operations] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
    }

    /**
     * Couleur de la courbe « Valeur de la ligne » dans le thème en cours : différente du CW8 et des points d'achat, contraste d'au moins 3 pour 1 avec le fond.
     */
    private function verifierCouleurDeLaCourbe(): void
    {
        $couleurs = $this->script(<<<'JS'
            const racine = getComputedStyle(document.querySelector('#frise'));
            const canaux = (hex) => { let h = hex.trim().replace('#', ''); if (h.length === 3) { h = [...h].map((x) => x + x).join(''); } return [0, 2, 4].map((i) => parseInt(h.slice(i, i + 2), 16)); };
            const luminance = (rgb) => { const [r, g, b] = rgb.map((v) => { const c = v / 255; return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; }); return 0.2126 * r + 0.7152 * g + 0.0722 * b; };
            const a = luminance(canaux(racine.getPropertyValue('--frise-ligne')));
            const b = luminance(canaux(racine.getPropertyValue('--surface')));
            return {
                ligne: racine.getPropertyValue('--frise-ligne').trim().toLowerCase(),
                cw8: racine.getPropertyValue('--frise-cw8').trim().toLowerCase(),
                achat: racine.getPropertyValue('--frise-achat').trim().toLowerCase(),
                rapport: (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05),
            };
            JS);
        self::assertIsArray($couleurs);
        self::assertNotSame('', $couleurs['ligne']);
        self::assertNotSame($couleurs['cw8'], $couleurs['ligne']);
        self::assertNotSame($couleurs['achat'], $couleurs['ligne']);
        self::assertIsNumeric($couleurs['rapport']);
        self::assertGreaterThanOrEqual(3, $couleurs['rapport']);
    }

    /**
     * Historique de cours conservé pour LVMH (RG-180) : 600 € le 03/02/2025, 650 € le 01/06/2026, 700 € le 30/11/2026 ; deux actions.
     */
    private function conserverHistoriqueLvmh(): void
    {
        $id = $this->id(self::LVMH);
        self::getContainer()->get(CoursLigneRepository::class)->completer($id, [
            '2025-02-03' => F::nombre('600'),
            '2026-06-01' => F::nombre('650'),
            '2026-11-30' => F::nombre('700'),
        ], []);
        self::getContainer()->get(EtatHistoriqueLigneRepository::class)->ecrire($id, new EtatHistorique('EUR'));
    }

    /**
     * Aujourd'hui à l'heure de Paris, comme l'application.
     */
    private function aujourdhui(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('today', new \DateTimeZone('Europe/Paris'));
    }

    private function id(string $isin): int
    {
        $id = $this->connexion()->fetchOne('SELECT id FROM ligne WHERE isin = ?', [$isin]);

        return \is_int($id) ? $id : throw new \LogicException('Ligne '.$isin.' introuvable.');
    }

    /**
     * Page de la ligne (panneau ouvert d'office) et attente de la frise dessinée.
     */
    private function ouvrirLaFrise(string $isin, bool $boite = true): void
    {
        $this->navigateur->request('GET', '/ligne/'.$this->id($isin));
        $this->attendre(fn (): bool => null !== $this->graphique('c.data.datasets.length'), 'La frise n\'a pas été dessinée.');
        if ($boite) {
            $this->attendrePanneauOuvert();
        }
    }

    /**
     * La frise est dessinée dès que le cadre est inséré, avant que le contrôleur du panneau ouvre la boîte (showModal) : tout geste
     * dans le panneau attend donc la boîte ouverte.
     */
    private function attendrePanneauOuvert(): void
    {
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("dialog.panneau")?.open === true'), 'Le panneau ne s\'est pas ouvert.');
    }

    /**
     * Valeur d'une expression sur le graphique « c » de la frise, par l'API publique de Chart.js ; null si le graphique n'existe pas encore.
     */
    private function graphique(string $expression): mixed
    {
        $json = $this->pilote()->executeAsyncScript(str_replace('__EXPRESSION__', $expression, <<<'JS'
            const terminer = arguments[arguments.length - 1];
            import('chart.js').then(({ Chart }) => {
                const toile = document.querySelector('#frise canvas');
                const c = toile ? Chart.getChart(toile) : undefined;
                terminer(JSON.stringify(c ? (__EXPRESSION__) : null));
            }).catch(() => terminer('null'));
            JS));

        return \is_string($json) ? json_decode($json, true, 512, \JSON_THROW_ON_ERROR) : null;
    }

    /**
     * Graphiques Chart.js de la page : celui de la frise d'une ligne.
     */
    private function nombreDeGraphiques(): int
    {
        $nombre = $this->pilote()->executeAsyncScript(<<<'JS'
            const terminer = arguments[arguments.length - 1];
            import('chart.js').then(({ Chart }) => terminer(Object.values(Chart.instances).length));
            JS);

        return \is_int($nombre) ? $nombre : -1;
    }

    /**
     * Données transmises au dessin par le serveur.
     *
     * @return array<string, mixed>
     */
    private function donnees(): array
    {
        $json = $this->script('return document.querySelector("#frise [data-controller=frise]").getAttribute("data-frise-donnees-value")');
        $donnees = \is_string($json) ? json_decode($json, true, 512, \JSON_THROW_ON_ERROR) : null;
        self::assertIsArray($donnees);
        $parCle = [];
        foreach ($donnees as $cle => $valeur) {
            $parCle[(string) $cle] = $valeur;
        }

        return $parCle;
    }

    /**
     * @return array<mixed>
     */
    private static function tableau(mixed $valeur): array
    {
        self::assertIsArray($valeur);

        return $valeur;
    }

    /**
     * Place le pointeur sur un jour (dans la rangée des montants ou des points d'opérations) et rend les lignes de l'infobulle, ou null si elle est fermée.
     *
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

    /**
     * Contraste entre la couleur des graduations et la surface du panneau, dans le thème en cours.
     */
    private function contrasteDesGraduations(): float
    {
        $rapport = $this->script(<<<'JS'
            const racine = getComputedStyle(document.querySelector('#frise'));
            const canaux = (hex) => { let h = hex.trim().replace('#', ''); if (h.length === 3) { h = [...h].map((x) => x + x).join(''); } return [0, 2, 4].map((i) => parseInt(h.slice(i, i + 2), 16)); };
            const luminance = (rgb) => { const [r, g, b] = rgb.map((v) => { const c = v / 255; return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; }); return 0.2126 * r + 0.7152 * g + 0.0722 * b; };
            const a = luminance(canaux(racine.getPropertyValue('--frise-texte')));
            const b = luminance(canaux(racine.getPropertyValue('--surface')));
            return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
            JS);

        return \is_float($rapport) || \is_int($rapport) ? (float) $rapport : 0.0;
    }

    private static function jour(string $date): int
    {
        return intdiv(new \DateTimeImmutable($date.' UTC')->getTimestamp(), 86400);
    }
}
