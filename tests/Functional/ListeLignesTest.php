<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

final class ListeLignesTest extends TestFonctionnel
{
    private const string LVMH = 'FR0000121014';
    private const string NVIDIA = 'US67066G1040';
    private const string SANOFI = 'FR0000120578';

    #[TestDox('RG-08 — Aucune opération importée : message et bouton « Importer », ni chiffres clés, ni date des cours, ni tableau')]
    public function testRG08AucuneOperationImportee(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSame('Aucune ligne. Importez un export de votre courtier.', $crawler->filter('#aucune-ligne')->text());
        self::assertCount(1, $crawler->selectButton('Importer'));
        self::assertCount(0, $crawler->filter('#chiffres-cles'));
        self::assertCount(0, $crawler->filter('#derniers-cours'));
        self::assertCount(0, $crawler->filter('table'));
    }

    #[TestDox('RG-08 — Neuf colonnes dans l\'ordre, sans « Quantité détenue » ni « Total perçu » ; « FR0000120578 · SAN:xpar » sous « Sanofi » ; plus de « Total portefeuille » ni de colonne « Cours du » (scénario)')]
    public function testRG08Colonnes(): void
    {
        $this->sanofiSoldee();

        $crawler = $this->client->request('GET', '/');

        self::assertSame(
            ['Instrument', 'Statut', 'Total investi', 'Valeur actuelle', 'Gain', 'Rendement total', 'Durée de détention', 'Performance annualisée', 'Écart avec le CW8'],
            $crawler->filter('#lignes thead th')->each(static fn (Crawler $th): string => $th->text()),
        );
        self::assertCount(9, $crawler->filter('tr.ligne td'));
        self::assertSame('Sanofi', $crawler->filter('tr.ligne td.instrument a')->text());
        self::assertSame('FR0000120578 · SAN:xpar', $crawler->filter('tr.ligne td.instrument .details')->text());
        self::assertCount(0, $crawler->filter('tr.ligne td.instrument .statut, td.quantite, td.total-percu'));
        self::assertCount(0, $crawler->filter('#lignes tfoot, #total-portefeuille, td.cours-du'));
        self::assertStringNotContainsString('Total portefeuille', $crawler->text());
        self::assertStringNotContainsString('Cours du', $crawler->filter('#lignes thead')->text());
        self::assertCount(1, $crawler->selectButton('Actualiser les cours'));
    }

    #[TestDox('RG-08 — Alignement : « Instrument » et « Statut » à gauche, les sept autres colonnes à droite')]
    public function testRG08Alignement(): void
    {
        $this->sanofiSoldee();

        $crawler = $this->client->request('GET', '/');

        self::assertSame(
            ['', '', 'nombre', 'nombre', 'nombre', 'nombre', 'nombre', 'nombre', 'nombre'],
            $crawler->filter('#lignes thead th')->each(static fn (Crawler $th): string => (string) $th->attr('class')),
        );
        self::assertSame(
            ['instrument', 'statut', 'total-investi nombre', 'valeur-actuelle nombre', 'gain nombre', 'rendement nombre', 'duree nombre', 'performance nombre', 'ecart nombre'],
            array_map(static fn (string $classes): string => trim(str_replace(['positif', 'negatif'], '', $classes)), $crawler->filter('tr.ligne td')->each(static fn (Crawler $td): string => (string) $td->attr('class'))),
        );
    }

    #[TestDox('RG-08 — Ligne sans symbole : sous le nom, le code ISIN seul, sans « · »')]
    public function testRG08SansSymbole(): void
    {
        $ligne = F::ligne('Sans symbole', 'FR0000000043', symbole: null);
        $this->enregistrer($ligne, [F::achat($ligne, '2026-06-01', '1', '-100', self::nouvelImport())]);

        self::assertSame('FR0000000043', self::cellule($this->client->request('GET', '/'), 'FR0000000043', 'details'));
    }

    #[TestDox('RG-08 / RG-73 — Recherche active : les lignes écartées restent dans la page avec leurs neuf cases, celles qui correspondent sont visibles')]
    public function testRG08RechercheActive(): void
    {
        $this->sanofiSoldee();
        $this->lvmh(coursEur: '700', coursDate: '2026-12-01');

        $crawler = $this->client->request('GET', '/?q=sanofi');

        self::assertCount(2, $crawler->filter('tr.ligne'));
        self::assertCount(1, $crawler->filter('tr.ligne:not([hidden])'));
        self::assertCount(18, $crawler->filter('tr.ligne td'));
        self::assertSame('Sanofi', $crawler->filter('tr.ligne:not([hidden]) td.instrument a')->text());
    }

    #[TestDox('RG-61 — Sept chiffres clés au-dessus du tableau, dans l\'ordre : valeur actuelle, gain total, performance, CW8 à flux identiques, investi, perçu, argent net engagé')]
    public function testRG61ChiffresCles(): void
    {
        $this->sanofiSoldee();
        $this->lvmh(coursEur: '700', coursDate: '2026-12-01');

        $crawler = $this->client->request('GET', '/');

        self::assertSame(
            ['Valeur actuelle', 'Gain total', 'Performance annualisée', 'CW8 à flux identiques', 'Total investi', 'Total perçu', 'Argent net engagé'],
            $crawler->filter('#chiffres-cles dt')->each(static fn (Crawler $dt): string => $dt->text()),
        );
        self::assertSame('3 700,00 €', self::chiffre($crawler, 'total-investi'));
        self::assertSame('2 797,30 €', self::chiffre($crawler, 'total-percu'));
        self::assertSame('902,70 €', self::chiffre($crawler, 'argent-net-engage'));
        self::assertSame('1 400,00 €', self::chiffre($crawler, 'valeur-actuelle'));
        self::assertSame('+497,30 €', self::chiffre($crawler, 'gain-total'));
        self::assertMatchesRegularExpression('/^-?\d+,\d{2} %$/', self::chiffre($crawler, 'performance'));
        $position = static fn (string $selecteur): int => (int) strpos($crawler->html(), $selecteur);
        self::assertLessThan($position('id="lignes"'), $position('id="chiffres-cles"'));
    }

    #[TestDox('RG-244 — Une ligne soldée et une ligne détenue : « 1 400,00 € », suivi de « Total investi moins total perçu » (scénario)')]
    public function testRG244LigneSoldeeEtLigneDetenue(): void
    {
        $alpha = F::ligne('Alpha', 'FR0000000001');
        $beta = F::ligne('Beta', 'FR0000000002');
        $import = self::nouvelImport();
        $this->enregistrer($alpha, [F::achat($alpha, '2025-01-02', '10', '-1000', $import), F::vente($alpha, '2025-06-02', '10', '1500', $import)]);
        $this->enregistrer($beta, [F::achat($beta, '2025-01-02', '10', '-2000', $import), F::dividende($beta, '2025-06-02', '100', $import)]);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('1 400,00 €', self::chiffre($crawler, 'argent-net-engage'));
        self::assertSame('Argent net engagé 1 400,00 € Total investi moins total perçu', $crawler->filter('#chiffre-argent-net-engage')->text());
        // C01 : Beta est détenue sans cours, la valeur actuelle manque, pas l'argent net engagé.
        self::assertSame('—', self::chiffre($crawler, 'valeur-actuelle'));
    }

    #[TestDox('RG-244 — Plus d\'argent revenu que sorti : « -500,00 € », sans couleur (scénario)')]
    public function testRG244MontantNegatifSansCouleur(): void
    {
        $alpha = F::ligne('Alpha', 'FR0000000001');
        $import = self::nouvelImport();
        $this->enregistrer($alpha, [F::achat($alpha, '2025-01-02', '10', '-1000', $import), F::vente($alpha, '2025-06-02', '10', '1500', $import)]);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('-500,00 €', self::chiffre($crawler, 'argent-net-engage'));
        self::assertNull($crawler->filter('#chiffre-argent-net-engage dd')->first()->attr('class'));
    }

    #[TestDox('RG-09 / RG-109 — Division d\'actions renseignée : pastille « 50 actions »')]
    public function testRG09DivisionRenseignee(): void
    {
        $this->nvidia(ratio: '10');

        self::assertSame('50 actions', self::cellule($this->client->request('GET', '/'), self::NVIDIA, 'statut'));
    }

    #[TestDox('RG-09 / RG-109 / RG-11 / RG-59 — Division sans ratio : pastille « 5 actions (division à renseigner) », valeur actuelle et gain « — », performance « — »')]
    public function testRG09DivisionSansRatio(): void
    {
        $this->nvidia(ratio: null);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('5 actions (division à renseigner)', self::cellule($crawler, self::NVIDIA, 'statut'));
        self::assertSame('—', self::cellule($crawler, self::NVIDIA, 'valeur-actuelle'));
        self::assertSame('—', self::cellule($crawler, self::NVIDIA, 'gain'));
        self::assertSame('—', self::cellule($crawler, self::NVIDIA, 'performance'));
    }

    #[TestDox('RG-10 / RG-11 / RG-23 / RG-109 — Ligne Sanofi soldée : pastille « Soldée », investi 2 400,00 €, valeur actuelle : case vide')]
    public function testRG10RG23LigneSoldee(): void
    {
        $this->sanofiSoldee();

        $crawler = $this->client->request('GET', '/');

        self::assertSame('Soldée', self::cellule($crawler, self::SANOFI, 'statut'));
        self::assertSame('2 400,00 €', self::cellule($crawler, self::SANOFI, 'total-investi'));
        self::assertSame('', self::cellule($crawler, self::SANOFI, 'valeur-actuelle'));
    }

    #[TestDox('RG-11 / RG-59 — LVMH : 2 actions au dernier cours de 700,00 € le 01/12/2026 → 1 400,00 €, gain +100,00 €')]
    public function testRG11ValorisationAuDernierCours(): void
    {
        $this->lvmh(coursEur: '700', coursDate: '2026-12-01');

        $crawler = $this->client->request('GET', '/');

        self::assertSame('1 400,00 €', self::cellule($crawler, self::LVMH, 'valeur-actuelle'));
        self::assertSame('+100,00 €', self::cellule($crawler, self::LVMH, 'gain'));
    }

    #[TestDox('RG-12 — Ligne soldée sur un an : performance annualisée « 10,00 % », sans mention « moins d\'un an »')]
    public function testRG12LigneSoldeeSurUnAn(): void
    {
        $ligne = F::ligne('Soldée fictive', 'FR0000000009');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '1', '-1000', $import), F::vente($ligne, '2026-01-01', '1', '1100', $import)]);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('10,00 %', self::cellule($crawler, 'FR0000000009', 'performance'));
        self::assertFalse(self::aLaMention($crawler, 'FR0000000009'));
    }

    #[TestDox('RG-11 / RG-13 / RG-59 — LVMH détenue jamais valorisée : valeur actuelle, gain et performance « — », aucune mention « Cours du »')]
    public function testRG13LigneDetenueJamaisValorisee(): void
    {
        $this->lvmh(coursEur: null, coursDate: null);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('—', self::cellule($crawler, self::LVMH, 'performance'));
        self::assertSame('—', self::cellule($crawler, self::LVMH, 'valeur-actuelle'));
        self::assertSame('—', self::cellule($crawler, self::LVMH, 'gain'));
        self::assertFalse(self::aLaMention($crawler, self::LVMH), 'RG-19 : « — » sans mention.');
    }

    #[TestDox('RG-15 / RG-27 — Ligne détenue non valorisée : valeur actuelle, gain total et performance « — » ; investi et perçu affichés')]
    public function testRG15LigneDetenueNonValorisee(): void
    {
        $this->sanofiSoldee();
        $this->lvmh(coursEur: null, coursDate: null);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('—', self::chiffre($crawler, 'performance'));
        self::assertSame('—', self::chiffre($crawler, 'valeur-actuelle'));
        self::assertSame('—', self::chiffre($crawler, 'gain-total'));
        self::assertSame('3 700,00 €', self::chiffre($crawler, 'total-investi'));
        self::assertSame('2 797,30 €', self::chiffre($crawler, 'total-percu'));
        self::assertCount(0, $crawler->filter('#chiffre-performance .moins-d-un-an'), 'RG-19 : « — » sans mention.');
    }

    #[TestDox('RG-15 — NVIDIA Corp. détenue avec une division sans ratio : performance du portefeuille « — »')]
    public function testRG15DivisionSansRatio(): void
    {
        $this->sanofiSoldee();
        $this->nvidia(ratio: null);

        self::assertSame('—', self::chiffre($this->client->request('GET', '/'), 'performance'));
    }

    #[TestDox('RG-15 / RG-27 / RG-60 — Ligne soldée avec une division sans ratio : valeur actuelle, gain total et performance « — » ; investi et perçu affichés')]
    public function testRG15RG27RG60SoldeeAvecDivisionSansRatio(): void
    {
        $ligne = F::ligne('Soldée à ratio', 'FR0000000008');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::achat($ligne, '2025-01-01', '2', '-1000', $import),
            F::division($ligne, '2025-06-01', null, $import),
            F::vente($ligne, '2026-01-01', '2', '1200', $import),
        ]);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('—', self::chiffre($crawler, 'valeur-actuelle'));
        self::assertSame('—', self::chiffre($crawler, 'gain-total'));
        self::assertSame('—', self::chiffre($crawler, 'performance'));
        self::assertSame('1 000,00 €', self::chiffre($crawler, 'total-investi'));
        self::assertSame('1 200,00 €', self::chiffre($crawler, 'total-percu'));
        self::assertSame('—', self::cellule($crawler, 'FR0000000008', 'gain'));
    }

    #[TestDox('RG-27 / RG-60 / RG-15 — Chiffres clés : totaux de toutes les lignes, valeur actuelle des détenues, gain total, performance globale')]
    public function testRG27Totaux(): void
    {
        $this->sanofiSoldee();
        $this->lvmh(coursEur: '700', coursDate: '2026-12-01');

        $crawler = $this->client->request('GET', '/');

        self::assertSame('3 700,00 €', self::chiffre($crawler, 'total-investi'));
        self::assertSame('2 797,30 €', self::chiffre($crawler, 'total-percu'));
        self::assertSame('1 400,00 €', self::chiffre($crawler, 'valeur-actuelle'));
        self::assertSame('+497,30 €', self::chiffre($crawler, 'gain-total'));
        self::assertMatchesRegularExpression('/^-?\d+,\d{2} %$/', self::chiffre($crawler, 'performance'));
    }

    #[TestDox('RG-27 — Scénario « Toutes les lignes soldées » : « Valeur actuelle » à « 0,00 € », gain total = perçu − investi, totaux affichés')]
    public function testRG27ToutesLesLignesSoldees(): void
    {
        $this->sanofiSoldee();

        $crawler = $this->client->request('GET', '/');

        self::assertSame('0,00 €', self::chiffre($crawler, 'valeur-actuelle'));
        self::assertSame('2 400,00 €', self::chiffre($crawler, 'total-investi'));
        self::assertSame('2 797,30 €', self::chiffre($crawler, 'total-percu'));
        self::assertSame('+397,30 €', self::chiffre($crawler, 'gain-total'));
        self::assertSame('+397,30 €', self::cellule($crawler, self::SANOFI, 'gain'));
    }

    #[TestDox('RG-60 — Deux lignes de gains +226,00 € et -300,00 € : « Gain total » à « -74,00 € » ; une ligne sans gain : « — »')]
    public function testRG60GainTotalDeDeuxLignes(): void
    {
        $gagnante = F::ligne('Gagnante', 'FR0000000011', '700', '2026-12-01');
        $perdante = F::ligne('Perdante', 'FR0000000012', '500', '2026-12-01');
        $import = self::nouvelImport();
        $this->enregistrer($gagnante, [F::achat($gagnante, '2026-06-01', '2', '-1200', $import), F::dividende($gagnante, '2026-09-01', '26', $import)]);
        $this->enregistrer($perdante, [F::achat($perdante, '2026-06-01', '2', '-1300', $import)]);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('+226,00 €', self::cellule($crawler, 'FR0000000011', 'gain'));
        self::assertSame('-300,00 €', self::cellule($crawler, 'FR0000000012', 'gain'));
        self::assertSame('-74,00 €', self::chiffre($crawler, 'gain-total'));

        $this->nvidia(ratio: null);
        self::assertSame('—', self::chiffre($this->client->request('GET', '/'), 'gain-total'));
    }

    #[TestDox('RG-59 — Ligne soldée : gain +397,30 € ; ligne détenue sans cours : « — »')]
    public function testRG59GainSoldee(): void
    {
        $this->sanofiSoldee();
        $this->lvmh(coursEur: null, coursDate: null);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('+397,30 €', self::cellule($crawler, self::SANOFI, 'gain'));
        self::assertSame('—', self::cellule($crawler, self::LVMH, 'gain'));
    }

    #[TestDox('RG-62 — Ligne en perte : gain et performance en rouge ; ligne en gain : en vert ; « — » et zéro sans couleur')]
    public function testRG62Couleurs(): void
    {
        $this->lvmh(coursEur: '500', coursDate: '2026-12-01');
        $this->sanofiSoldee();
        $this->nvidia(ratio: null);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('-300,00 €', self::cellule($crawler, self::LVMH, 'gain'));
        self::assertContains('negatif', self::classes($crawler, self::LVMH, 'gain'));
        self::assertContains('negatif', self::classes($crawler, self::LVMH, 'performance'));
        self::assertContains('positif', self::classes($crawler, self::SANOFI, 'gain'));
        self::assertContains('positif', self::classes($crawler, self::SANOFI, 'performance'));
        self::assertNotContains('positif', self::classes($crawler, self::NVIDIA, 'gain'));
        self::assertNotContains('negatif', self::classes($crawler, self::NVIDIA, 'gain'));
        self::assertNotContains('positif', self::classes($crawler, self::NVIDIA, 'performance'));
        self::assertNotContains('negatif', self::classes($crawler, self::NVIDIA, 'performance'));
    }

    #[TestDox('RG-62 — Chiffres clés : gain total et performance colorés selon leur signe')]
    public function testRG62CouleursDesChiffresCles(): void
    {
        $this->lvmh(coursEur: '500', coursDate: '2026-12-01');

        $crawler = $this->client->request('GET', '/');

        self::assertSame('-300,00 €', self::chiffre($crawler, 'gain-total'));
        self::assertSame('negatif', $crawler->filter('#chiffre-gain-total dd')->attr('class'));
        self::assertSame('negatif', $crawler->filter('#chiffre-performance dd')->first()->attr('class'));
    }

    #[TestDox('RG-62 — Gain nul : « 0,00 € » sans signe ni couleur')]
    public function testRG62GainNul(): void
    {
        $this->lvmh(coursEur: '650', coursDate: '2026-12-01');

        $crawler = $this->client->request('GET', '/');

        self::assertSame('0,00 €', self::cellule($crawler, self::LVMH, 'gain'));
        self::assertNotContains('positif', self::classes($crawler, self::LVMH, 'gain'));
        self::assertNotContains('negatif', self::classes($crawler, self::LVMH, 'gain'));
        self::assertSame('0,00 €', self::chiffre($crawler, 'gain-total'));
        self::assertSame('', $crawler->filter('#chiffre-gain-total dd')->attr('class'));
    }

    #[TestDox('RG-19 — LVMH achetée le 01/06/2026, cours du 01/12/2026 : performance sans opacité réduite, mention « moins d\'un an », aussi sur les chiffres clés')]
    public function testRG19LigneAcheteeRecemment(): void
    {
        $this->lvmh(coursEur: '700', coursDate: '2026-12-01');

        $crawler = $this->client->request('GET', '/');
        $performance = $crawler->filter(\sprintf('tr.ligne[data-isin="%s"] td.performance', self::LVMH));

        self::assertMatchesRegularExpression('/^\d+,\d{2} %moins d\'un an$/', $performance->text());
        self::assertTrue(self::aLaMention($crawler, self::LVMH));
        self::assertNull($performance->attr('title'));
        self::assertCount(0, $crawler->filter('#lignes [title]'));
        self::assertCount(0, $crawler->filter('.attenuee'));
        self::assertSame('moins d\'un an', $crawler->filter('#chiffre-performance .moins-d-un-an')->text());
    }

    #[TestDox('RG-26 — Détenues avant soldées, « — » en fin de groupe, « LVMH… » avant « NVIDIA Corp. », sans intertitre')]
    public function testRG26DeuxLignesSansPerformance(): void
    {
        $this->nvidia(ratio: null);
        $this->lvmh(coursEur: null, coursDate: null);
        $this->sanofiSoldee();

        $crawler = $this->client->request('GET', '/');

        self::assertSame(
            ['LVMH Moët Hennessy Louis Vuitton SE', 'NVIDIA Corp.', 'Sanofi'],
            $crawler->filter('tr.ligne td.instrument a')->each(static fn (Crawler $a): string => $a->text()),
        );
        self::assertCount(3, $crawler->filter('#lignes tbody tr'));
    }

    #[TestDox('RG-63 — Cours de dates différentes : « Derniers cours : 01/12/2026 » sous le titre ; cours d\'une ligne soldée plus récent ignoré')]
    public function testRG63DateDesDerniersCours(): void
    {
        $this->lvmh(coursEur: '700', coursDate: '2026-12-01');
        $this->nvidia(ratio: '10');
        $soldee = F::ligne('Soldée récente', 'FR0000000007', '10', '2026-12-05');
        $this->enregistrer($soldee, [F::achat($soldee, '2025-01-01', '1', '-10', self::nouvelImport()), F::vente($soldee, '2025-06-01', '1', '12', self::nouvelImport())]);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('Derniers cours : 01/12/2026', $crawler->filter('#derniers-cours')->text());
    }

    #[TestDox('RG-63 — Détenues toutes sans cours : « Aucun cours connu. Actualisez les cours. » ; aucune ligne détenue : rien')]
    public function testRG63SansCoursOuSansDetenue(): void
    {
        $this->sanofiSoldee();
        $crawler = $this->client->request('GET', '/');
        self::assertCount(0, $crawler->filter('#derniers-cours'));

        $this->lvmh(coursEur: null, coursDate: null);
        $crawler = $this->client->request('GET', '/');
        self::assertSame('Aucun cours connu. Actualisez les cours.', $crawler->filter('#derniers-cours')->text());
    }

    #[TestDox('RG-63 — Cours d\'une ligne détenue avec une division sans ratio : pris en compte')]
    public function testRG63DivisionSansRatioPriseEnCompte(): void
    {
        $this->nvidia(ratio: null);

        self::assertSame('Derniers cours : 28/11/2026', $this->client->request('GET', '/')->filter('#derniers-cours')->text());
    }

    #[TestDox('RG-64 — Cours plus ancien : « Cours du 28/11/2026 » sous la valeur actuelle ; même date, sans cours, soldée : aucune mention')]
    public function testRG64CoursPlusAncien(): void
    {
        $this->lvmh(coursEur: '700', coursDate: '2026-12-01');
        $this->nvidia(ratio: '10');
        $this->sanofiSoldee();

        $crawler = $this->client->request('GET', '/');

        self::assertSame('Cours du 28/11/2026', $crawler->filter(\sprintf('tr.ligne[data-isin="%s"] .cours-ancien', self::NVIDIA))->text());
        self::assertSame('7 500,00 €Cours du 28/11/2026', self::cellule($crawler, self::NVIDIA, 'valeur-actuelle'));
        self::assertCount(0, $crawler->filter(\sprintf('tr.ligne[data-isin="%s"] .cours-ancien', self::LVMH)));
        self::assertCount(0, $crawler->filter(\sprintf('tr.ligne[data-isin="%s"] .cours-ancien', self::SANOFI)));
        self::assertCount(1, $crawler->filter('.cours-ancien'));
    }

    #[TestDox('RG-64 — Cours plus ancien et division sans ratio : « — » avec le signalement ; ligne sans cours : aucun signalement')]
    public function testRG64DivisionSansRatioEtSansCours(): void
    {
        $this->lvmh(coursEur: '700', coursDate: '2026-12-01');
        $this->nvidia(ratio: null);
        $sansCours = F::ligne('Sans cours', 'FR0000000006');
        $this->enregistrer($sansCours, [F::achat($sansCours, '2026-06-01', '1', '-10', self::nouvelImport())]);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('—Cours du 28/11/2026', self::cellule($crawler, self::NVIDIA, 'valeur-actuelle'));
        self::assertSame('—', self::cellule($crawler, 'FR0000000006', 'valeur-actuelle'));
    }

    #[TestDox('RG-15 — Performance globale sans solution : « — » ; valeur actuelle, gain total, investi et perçu ne sont pas touchés')]
    public function testRG15PerformanceGlobaleSansSolution(): void
    {
        $ligne = F::ligne('Sans solution', 'FR0000000005');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::dividende($ligne, '2023-01-01', '100', $import),
            F::achat($ligne, '2024-01-01', '1', '-300', $import),
            F::vente($ligne, '2025-01-01', '1', '250', $import),
        ]);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('—', self::chiffre($crawler, 'performance'));
        self::assertSame('—', self::cellule($crawler, 'FR0000000005', 'performance'));
        self::assertSame('300,00 €', self::chiffre($crawler, 'total-investi'));
        self::assertSame('350,00 €', self::chiffre($crawler, 'total-percu'));
        self::assertSame('0,00 €', self::chiffre($crawler, 'valeur-actuelle'));
        self::assertSame('+50,00 €', self::chiffre($crawler, 'gain-total'));
    }

    #[TestDox('RG-64 — Cours antérieur au dernier achat : la mention porte la date du cours (28/11/2026), pas celle de la valeur actuelle (01/12/2026)')]
    public function testRG64CoursAnterieurAuDernierFlux(): void
    {
        $this->lvmh(coursEur: '700', coursDate: '2026-12-01');
        $ligne = F::ligne('Achat du jour', 'FR0000000004', '150', '2026-11-28');
        $this->enregistrer($ligne, [F::achat($ligne, '2026-12-01', '2', '-290', self::nouvelImport())]);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('Cours du 28/11/2026', $crawler->filter('tr.ligne[data-isin="FR0000000004"] .cours-ancien')->text());
        self::assertSame('300,00 €Cours du 28/11/2026', self::cellule($crawler, 'FR0000000004', 'valeur-actuelle'));
    }

    private static function chiffre(Crawler $crawler, string $nom): string
    {
        return $crawler->filter(\sprintf('#chiffre-%s dd', $nom))->first()->text();
    }

    private static function aLaMention(Crawler $crawler, string $isin): bool
    {
        return \count($crawler->filter(\sprintf('tr.ligne[data-isin="%s"] td.performance .moins-d-un-an', $isin))) > 0;
    }

    /**
     * @return list<string>
     */
    private static function classes(Crawler $crawler, string $isin, string $colonne): array
    {
        return explode(' ', $crawler->filter(\sprintf('tr.ligne[data-isin="%s"] td.%s', $isin, $colonne))->attr('class') ?? '');
    }

    private function sanofiSoldee(): Ligne
    {
        $ligne = F::ligne('Sanofi', self::SANOFI, '95', '2026-11-30', 'SAN:xpar');
        $import = self::nouvelImport();

        return $this->enregistrer($ligne, [
            F::transfert($ligne, '2021-01-05', '30', '-2400.00', $import),
            F::dividende($ligne, '2022-05-10', '100.80', $import),
            F::vente($ligne, '2024-03-01', '30', '2696.50', $import),
        ]);
    }

    private function lvmh(?string $coursEur, ?string $coursDate): Ligne
    {
        $ligne = F::ligne('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH, $coursEur, $coursDate);

        return $this->enregistrer($ligne, [F::achat($ligne, '2026-06-01', '2', '-1300.00', self::nouvelImport())]);
    }

    private function nvidia(?string $ratio): Operation
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA, '150', '2026-11-28');
        $import = self::nouvelImport();
        $division = F::division($ligne, '2024-06-10', $ratio, $import);
        $this->enregistrer($ligne, [F::achat($ligne, '2023-01-10', '5', '-925.30', $import), $division]);

        return $division;
    }
}
