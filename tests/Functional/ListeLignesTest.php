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

    #[TestDox('RG-08 — Aucune opération importée : « Aucune ligne. Importez un export de votre courtier. » et bouton « Importer »')]
    public function testRG08AucuneOperationImportee(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSame('Aucune ligne. Importez un export de votre courtier.', $crawler->filter('#aucune-ligne')->text());
        self::assertCount(1, $crawler->selectButton('Importer'));
    }

    #[TestDox('RG-08 — Colonnes de la liste des lignes')]
    public function testRG08Colonnes(): void
    {
        $this->sanofiSoldee();

        $crawler = $this->client->request('GET', '/');

        self::assertSame(
            ['Instrument', 'Code ISIN', 'Statut', 'Quantité détenue', 'Total investi', 'Total perçu', 'Valeur actuelle', 'Cours du', 'Performance annualisée'],
            $crawler->filter('#lignes thead th')->each(static fn (Crawler $th): string => $th->text()),
        );
        self::assertCount(1, $crawler->selectButton('Actualiser les cours'));
    }

    #[TestDox('RG-09 — Division d\'actions renseignée : quantité détenue affichée 50')]
    public function testRG09DivisionRenseignee(): void
    {
        $this->nvidia(ratio: '10');

        self::assertSame('50', self::cellule($this->client->request('GET', '/'), self::NVIDIA, 'quantite'));
    }

    #[TestDox('RG-09 — Division sans ratio : quantité « 5 (division à renseigner) », valeur actuelle vide, « — »')]
    public function testRG09DivisionSansRatio(): void
    {
        $this->nvidia(ratio: null);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('5 (division à renseigner)', self::cellule($crawler, self::NVIDIA, 'quantite'));
        self::assertSame('', self::cellule($crawler, self::NVIDIA, 'valeur-actuelle'));
        self::assertSame('28/11/2026', self::cellule($crawler, self::NVIDIA, 'cours-du'));
        self::assertSame('—', self::cellule($crawler, self::NVIDIA, 'performance'));
    }

    #[TestDox('RG-10 / RG-23 — Ligne Sanofi soldée : « Soldée », investi 2 400,00 €, perçu 2 797,30 €, « Cours du » vide')]
    public function testRG10RG23LigneSoldee(): void
    {
        $this->sanofiSoldee();

        $crawler = $this->client->request('GET', '/');

        self::assertSame('Soldée', self::cellule($crawler, self::SANOFI, 'statut'));
        self::assertSame('2 400,00 €', self::cellule($crawler, self::SANOFI, 'total-investi'));
        self::assertSame('2 797,30 €', self::cellule($crawler, self::SANOFI, 'total-percu'));
        self::assertSame('', self::cellule($crawler, self::SANOFI, 'valeur-actuelle'));
        self::assertSame('', self::cellule($crawler, self::SANOFI, 'cours-du'));
    }

    #[TestDox('RG-11 — LVMH : 2 actions au dernier cours de 700,00 € le 01/12/2026 → 1 400,00 €, « Cours du » 01/12/2026')]
    public function testRG11ValorisationAuDernierCours(): void
    {
        $this->lvmh(coursEur: '700', coursDate: '2026-12-01');

        $crawler = $this->client->request('GET', '/');

        self::assertSame('1 400,00 €', self::cellule($crawler, self::LVMH, 'valeur-actuelle'));
        self::assertSame('01/12/2026', self::cellule($crawler, self::LVMH, 'cours-du'));
        self::assertSame('0,00 €', self::cellule($crawler, self::LVMH, 'total-percu'));
    }

    #[TestDox('RG-12 — Ligne soldée sur un an : performance annualisée « 10,00 % »')]
    public function testRG12LigneSoldeeSurUnAn(): void
    {
        $ligne = F::ligne('Soldée fictive', 'FR0000000009');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '1', '-1000', $import), F::vente($ligne, '2026-01-01', '1', '1100', $import)]);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('10,00 %', self::cellule($crawler, 'FR0000000009', 'performance'));
        self::assertFalse(self::estAttenuee($crawler, 'FR0000000009'));
    }

    #[TestDox('RG-13 — Ligne LVMH détenue jamais valorisée : « — »')]
    public function testRG13LigneDetenueJamaisValorisee(): void
    {
        $this->lvmh(coursEur: null, coursDate: null);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('—', self::cellule($crawler, self::LVMH, 'performance'));
        self::assertSame('', self::cellule($crawler, self::LVMH, 'valeur-actuelle'));
        self::assertSame('', self::cellule($crawler, self::LVMH, 'cours-du'));
        self::assertFalse(self::estAttenuee($crawler, self::LVMH), 'RG-19 : « — » jamais atténuée.');
    }

    #[TestDox('RG-15 / RG-27 — Ligne détenue non valorisée : « Total portefeuille » à « — », valeur actuelle vide')]
    public function testRG15LigneDetenueNonValorisee(): void
    {
        $this->sanofiSoldee();
        $this->lvmh(coursEur: null, coursDate: null);

        $total = $this->client->request('GET', '/')->filter('#total-portefeuille');

        self::assertSame('—', $total->filter('td.performance')->text());
        self::assertSame('', $total->filter('td.valeur-actuelle')->text());
    }

    #[TestDox('RG-15 — NVIDIA Corp. détenue avec une division sans ratio : « Total portefeuille » à « — »')]
    public function testRG15DivisionSansRatio(): void
    {
        $this->sanofiSoldee();
        $this->nvidia(ratio: null);

        self::assertSame('—', $this->client->request('GET', '/')->filter('#total-portefeuille td.performance')->text());
    }

    #[TestDox('RG-27 / RG-15 — « Total portefeuille » : totaux de toutes les lignes, valeur actuelle des lignes détenues, performance globale')]
    public function testRG27Totaux(): void
    {
        $this->sanofiSoldee();
        $this->lvmh(coursEur: '700', coursDate: '2026-12-01');

        $total = $this->client->request('GET', '/')->filter('#total-portefeuille');

        self::assertSame('Total portefeuille', $total->filter('td.instrument')->text());
        self::assertSame('3 700,00 €', $total->filter('td.total-investi')->text());
        self::assertSame('2 797,30 €', $total->filter('td.total-percu')->text());
        self::assertSame('1 400,00 €', $total->filter('td.valeur-actuelle')->text());
        self::assertMatchesRegularExpression('/^-?\d+,\d{2} %$/', $total->filter('td.performance')->text());
    }

    #[TestDox('RG-27 — Scénario « Toutes les lignes soldées » : « Valeur actuelle » vide, totaux affichés')]
    public function testRG27ToutesLesLignesSoldees(): void
    {
        $this->sanofiSoldee();

        $total = $this->client->request('GET', '/')->filter('#total-portefeuille');

        self::assertSame('', $total->filter('td.valeur-actuelle')->text());
        self::assertSame('2 400,00 €', $total->filter('td.total-investi')->text());
        self::assertSame('2 797,30 €', $total->filter('td.total-percu')->text());
    }

    #[TestDox('RG-19 — LVMH achetée le 01/06/2026, cours du 01/12/2026 : performance telle quelle, atténuée, sans texte au survol')]
    public function testRG19LigneAcheteeRecemment(): void
    {
        $this->lvmh(coursEur: '700', coursDate: '2026-12-01');

        $crawler = $this->client->request('GET', '/');
        $performance = $crawler->filter(\sprintf('tr.ligne[data-isin="%s"] td.performance', self::LVMH));

        self::assertMatchesRegularExpression('/^\d+,\d{2} %$/', $performance->text());
        self::assertTrue(self::estAttenuee($crawler, self::LVMH));
        self::assertNull($performance->attr('title'));
        self::assertCount(0, $crawler->filter('#lignes [title]'));
        self::assertStringContainsString('attenuee', $crawler->filter('#total-portefeuille td.performance')->attr('class') ?? '');
    }

    #[TestDox('RG-26 — « LVMH… » et « NVIDIA Corp. » à « — » : en fin de liste, LVMH avant NVIDIA')]
    public function testRG26DeuxLignesSansPerformance(): void
    {
        $this->nvidia(ratio: null);
        $this->lvmh(coursEur: null, coursDate: null);
        $this->sanofiSoldee();

        $crawler = $this->client->request('GET', '/');

        self::assertSame(
            ['Sanofi', 'LVMH Moët Hennessy Louis Vuitton SE', 'NVIDIA Corp.'],
            $crawler->filter('tr.ligne td.instrument')->each(static fn (Crawler $td): string => $td->text()),
        );
    }

    private static function estAttenuee(Crawler $crawler, string $isin): bool
    {
        $classe = $crawler->filter(\sprintf('tr.ligne[data-isin="%s"] td.performance', $isin))->attr('class') ?? '';

        return \in_array('attenuee', explode(' ', $classe), true);
    }

    private function sanofiSoldee(): Ligne
    {
        $ligne = F::ligne('Sanofi', self::SANOFI, '95', '2026-11-30');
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
