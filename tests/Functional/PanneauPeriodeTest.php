<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Cours\DivisionPubliee;
use App\Enum\TypeOperation;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Le panneau d'une ligne sur une période choisie (RG-86, RG-286, RG-289, RG-292 à RG-295), données fictives.
 */
final class PanneauPeriodeTest extends TestEcranPeriode
{
    private const string MASQUEE = 'Ligne ni détenue, ni concernée par une opération du 01/12/2025 au 01/12/2026 : aucun chiffre pour cette période.';

    #[TestDox('RG-294 — Rappel au-dessus des chiffres clés, gain égal à celui de la liste (scénario)')]
    public function testRG294Rappel(): void
    {
        $ligne = $this->detenue('Alpha', 'FR0000000001', '120', ['2025-12-01' => '100']);

        $panneau = $this->panneau($ligne);

        self::assertSame(
            'Chiffres du 01/12/2025 au 01/12/2026. La frise, les périodes de détention et les opérations importées portent sur toute la durée.',
            $panneau->filter('#rappel-periode + #chiffres-ligne')->count() > 0 ? $panneau->filter('#rappel-periode')->text() : '',
        );
        self::assertSame(self::cellule($this->page('/'.self::UN_AN), 'FR0000000001', 'gain'), self::chiffre($panneau, 'ligne-gain'));
        self::assertSame('+200,00 €', self::chiffre($panneau, 'ligne-gain'));
        self::assertSame('Rendement de la période', $panneau->filter('#ligne-rendement dt')->text());
        self::assertSame('Total investi : 1 000,00 €', $panneau->filter('#ligne-rendement .total-investi')->text());
        // La période ne se modifie pas dans le panneau.
        self::assertCount(0, $panneau->filter('input[type="date"], #periode-calcul'));

        $toute = $this->panneau($ligne, '');
        self::assertCount(0, $toute->filter('#rappel-periode, .rendement-cw8'));
        self::assertSame('Rendement total', $toute->filter('#ligne-rendement dt')->text());
    }

    #[TestDox('RG-294 / RG-297 — Les chiffres clés du panneau sont ceux de la période, non ceux de toute la durée')]
    public function testRG294ChiffresDeLaPeriode(): void
    {
        $ligne = $this->detenue('Alpha', 'FR0000000001', '120', ['2026-09-01' => '100']);
        $import = self::nouvelImport();
        $this->ajouter($ligne, [
            F::achat($ligne, '2024-06-03', '5', '-500', $import),
            F::vente($ligne, '2024-09-02', '5', '600', $import),
            F::dividende($ligne, '2026-10-01', '10', $import),
        ]);
        $chiffres = static fn (Crawler $panneau): array => [
            self::chiffre($panneau, 'ligne-percu'),
            self::chiffre($panneau, 'ligne-performance'),
            $panneau->filter('#ligne-performance .moins-d-un-an')->count(),
            $panneau->filter('#ligne-rendement .total-investi')->text(),
            self::chiffre($panneau, 'ligne-capital'),
        ];

        self::assertSame(['610,00 €', '10,03 %', 0, 'Total investi : 1 500,00 €', '1 500,00 €'], $chiffres($this->panneau($ligne, '')));
        self::assertSame(['10,00 €', '115,79 %', 1, 'Total investi : 1 000,00 €', '1 000,00 €'], $chiffres($this->panneau($ligne, '?debut=2026-09-01&fin=2026-12-01')));
    }

    #[TestDox('RG-286 — Flux retenus : valeur au début, dividende, valeur actuelle (scénario)')]
    public function testRG286FluxRetenus(): void
    {
        $ligne = $this->detenue('Alpha', 'FR0000000001', '120', ['2025-12-01' => '100']);
        $this->ajouter($ligne, [F::dividende($ligne, '2026-05-15', '50', self::nouvelImport())]);

        $panneau = $this->panneau($ligne);

        self::assertSame(['Valeur au début de la période', 'Dividende', 'Valeur actuelle'], self::textes($panneau, '#flux .libelle'));
        self::assertSame(['-1 000,00 €', '50,00 €', '1 200,00 €'], self::textes($panneau, '#flux .montant'));
        self::assertSame('01/12/2025', $panneau->filter('#flux .date')->first()->text());
    }

    #[TestDox('RG-289 — Un mois : « 3,00 % » suivi de « CW8 : 2,00 % · Écart : +1,0 pts » (scénario)')]
    public function testRG289Panneau(): void
    {
        $ligne = $this->detenue('Alpha', 'FR0000000001', '103', ['2026-11-01' => '100']);
        $this->conserverCoursCw8(['2024-01-08' => '400', '2026-11-01' => '500', '2026-12-01' => '510']);

        $panneau = $this->panneau($ligne, '?debut=2026-11-01&fin=2026-12-01');

        self::assertSame('3,00 %', self::chiffre($panneau, 'ligne-rendement'));
        self::assertSame('CW8 : 2,00 % · Écart : +1,0 pts', $panneau->filter('#ligne-rendement dd.valeur + .rendement-cw8')->text());
    }

    #[TestDox('RG-289 / RG-104 — CL-73 : période d\'un jour, « — » en « CW8 à flux identiques » et mention de l\'écart entre les rendements')]
    public function testRG289PanneauDUnJour(): void
    {
        $ligne = $this->detenue('Alpha', 'FR0000000001', '120', ['2026-03-02' => '100']);
        $this->ajouter($ligne, [F::dividende($ligne, '2026-03-02', '50', self::nouvelImport())]);
        $this->conserverCoursCw8(['2024-01-08' => '400', '2026-03-02' => '500']);

        $panneau = $this->panneau($ligne, '?debut=2026-03-02&fin=2026-03-02');

        self::assertSame('—', self::chiffre($panneau, 'ligne-cw8'));
        self::assertSame('CW8 : 0,00 % · Écart : +5,0 pts', $panneau->filter('.rendement-cw8')->text());
    }

    #[TestDox('RG-289 / RG-104 — CL-75 : premier cours du CW8 après le début, « Cours du CW8 inconnu au <date> » si la performance annualisée est calculable')]
    public function testRG289CoursDuCw8Inconnu(): void
    {
        $ligne = $this->detenue('Alpha', 'FR0000000001', '120', ['2025-12-01' => '100', '2026-03-02' => '100']);
        $this->conserverCoursCw8(['2026-01-05' => '500', '2026-12-01' => '525']);

        $panneau = $this->panneau($ligne);

        self::assertSame('Cours du CW8 inconnu au 01/12/2025', $panneau->filter('#ligne-cw8 .cours-cw8-inconnu')->text());
        self::assertCount(0, $panneau->filter('.rendement-cw8'));

        // Période d'un jour : la performance annualisée est « — », « — » seul.
        $jour = $this->panneau($ligne, '?debut=2025-12-01&fin=2025-12-01');
        self::assertSame('—', self::chiffre($jour, 'ligne-cw8'));
        self::assertCount(0, $jour->filter('.cours-cw8-inconnu, .rendement-cw8'));
    }

    #[TestDox('RG-292 — CL-86 : détenue aujourd\'hui mais pas à la fin, l\'en-tête garde la situation d\'aujourd\'hui, sans « Cours au <fin> »')]
    public function testRG292EnTeteDAujourdhui(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '120', '2026-12-01');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::achat($ligne, '2024-01-08', '10', '-1000', $import),
            F::vente($ligne, '2026-03-02', '10', '1100', $import),
            F::achat($ligne, '2026-10-01', '4', '-400', $import),
        ]);
        $this->conserver($ligne, ['2025-12-01' => '100']);

        $panneau = $this->panneau($ligne, '?debut=2025-12-01&fin=2026-06-30');

        self::assertSame('Détenue · Quantité détenue : 4', $panneau->filter('#resume')->text());
        self::assertCount(0, $panneau->filter('#ligne-dernier-cours'));
        self::assertSame('+100,00 €', self::chiffre($panneau, 'ligne-gain'));
    }

    #[TestDox('RG-86 — CL-90 : « Cours au <fin> » inconnu, « — » sans date')]
    public function testRG86CoursALaFinInconnu(): void
    {
        $ligne = $this->detenue('Alpha', 'FR0000000001', '120', ['2026-09-01' => '100']);

        $panneau = $this->panneau($ligne, '?debut=2025-12-01&fin=2026-06-30');

        self::assertSame('Cours au 30/06/2026', $panneau->filter('#ligne-dernier-cours dt')->text());
        self::assertSame(['—'], self::textes($panneau, '#ligne-dernier-cours dd'));
        self::assertSame(['Valeur au début de la période', 'Valeur au 30/06/2026'], self::textes($panneau, '#flux .libelle'));
    }

    #[TestDox('RG-86 / RG-282 — CL-91 : à une fin passée, le cours en devise est recalé comme le cours en euros')]
    public function testRG86CoursALaFin(): void
    {
        static::getContainer()->get(\App\Repository\TauxChangeRepository::class)->remplacer('USD', ['2025-12-01' => F::nombre('1.10'), '2026-07-02' => F::nombre('1.20')]);
        // Divisée par 2 le 01/07 chez le courtier, le 03/07 en ligne : le cours du 02/07 est encore celui d'avant la division.
        $ligne = $this->detenue('Alpha', 'FR0000000001', '60', ['2025-12-01' => '55', '2026-07-02' => '132'], devise: 'USD', divisions: [new DivisionPubliee('2026-07-03', F::nombre('2'), F::nombre('1'))]);
        $this->ajouter($ligne, [F::division($ligne, '2026-07-01', '2', self::nouvelImport())]);

        $panneau = $this->panneau($ligne, '?debut=2025-12-01&fin=2026-07-02');

        self::assertSame(['55,00 €', '66,00 USD · 02/07/2026'], self::textes($panneau, '#ligne-dernier-cours dd'));
    }

    #[TestDox('RG-295 — Ligne masquée ouverte depuis le message ou par son adresse : le texte remplace chiffres et rappel, le reste est là (scénario ; CL-92 à CL-94)')]
    public function testRG295LigneMasquee(): void
    {
        $this->detenue('Alpha', 'FR0000000001', '120', ['2025-12-01' => '100']);
        $sanofi = $this->soldee('Sanofi', 'FR0000000002');
        $this->ajouter($sanofi, [F::operation($sanofi, TypeOperation::Change, '2024-02-01', null, null, self::nouvelImport())]);

        $lien = $this->page('/'.self::UN_AN)->filter('#lignes-a-corriger a[data-panneau-lien]')->attr('href');
        self::assertSame('/ligne/'.self::id($sanofi).self::UN_AN, $lien);

        foreach ([$this->panneau($sanofi), $this->page((string) $lien)->filter('#dialogue-panneau')] as $panneau) {
            self::assertSame(self::MASQUEE, $panneau->filter('#ligne-masquee')->text());
            self::assertCount(0, $panneau->filter('#chiffres-ligne, #rappel-periode'));
            self::assertSame('Aucun flux retenu pour le calcul.', $panneau->filter('#flux-retenus .vide-section')->text());
            self::assertCount(1, $panneau->filter('#frise canvas'));
            self::assertCount(3, $panneau->filter('#historique tr.element'));
        }
    }

    #[TestDox('RG-295 — CL-95 : toutes les opérations de la période exclues depuis le panneau, la ligne devient masquée')]
    public function testRG295ToutExcluDepuisLePanneau(): void
    {
        $ligne = $this->soldee('Sanofi', 'FR0000000002');
        $this->ajouter($ligne, [F::dividende($ligne, '2026-02-02', '25', self::nouvelImport())]);
        $panneau = $this->panneau($ligne);
        self::assertCount(1, $panneau->filter('#chiffres-ligne'));

        // Le dividende est la dernière opération de l'historique, ou la première selon son ordre : son bouton porte sa date.
        $bouton = $panneau->filter('#historique tr.element')->reduce(static fn ($ligne): bool => str_contains($ligne->text(), '02/02/2026'))->selectButton('Exclure');
        $this->client->submit($bouton->form());
        $this->client->followRedirect();

        self::assertSame(self::MASQUEE, $this->client->getCrawler()->filter('#ligne-masquee')->text());
    }
}
