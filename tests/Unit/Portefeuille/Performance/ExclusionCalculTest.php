<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Decimal\Decimal;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\ParcoursQuantites;
use App\Portefeuille\Detention\PeriodesDetention;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Effet d'une exclusion sur les calculs d'une ligne (RG-95) : l'opération exclue est ignorée comme si elle n'avait pas été importée.
 */
final class ExclusionCalculTest extends TestCase
{
    #[TestDox('RG-95 — Achat exclu (scénario LVMH) : quantité 10, total investi 1 500, valeur actuelle 2 000, gain +500')]
    public function testRG95AchatExclu(): void
    {
        $ligne = F::ligne(coursEur: '200', coursDate: '2026-11-30');
        $ancien = F::exclue(F::achat($ligne, '2021-01-05', '10', '-1000.00'));
        $recent = F::achat($ligne, '2024-02-01', '10', '-1500.00');

        $performance = self::calculer($ligne, [$ancien, $recent]);

        self::assertSame('10', self::texte($performance->quantite));
        self::assertSame('1500', self::texte($performance->totalInvesti));
        self::assertSame('2000', self::texte($performance->valeurActuelle));
        self::assertSame('500', self::texte($performance->gain));
        self::assertSame(1, $performance->nombreExclues);
        self::assertCount(2, $performance->flux);
    }

    #[TestDox('RG-95 — Transfert entrant exclu : absent du total investi et des flux, quantité non détenue')]
    public function testRG95TransfertExclu(): void
    {
        $ligne = F::ligne(coursEur: '200', coursDate: '2026-11-30');

        $performance = self::calculer($ligne, [F::exclue(F::transfert($ligne, '2021-01-05', '30', '-2400.00'))]);

        self::assertSame('0', self::texte($performance->quantite));
        self::assertSame('0', self::texte($performance->totalInvesti));
        self::assertSame([], $performance->flux);
        self::assertFalse($performance->estDetenue());
    }

    #[TestDox('RG-95 — Vente exclue : absente du total perçu, quantité conservée, ligne soldée redevenue détenue et valorisée au dernier cours')]
    public function testRG95VenteExclueRedevientDetenue(): void
    {
        $ligne = F::ligne(coursEur: '200', coursDate: '2026-11-30');
        $operations = [F::achat($ligne, '2025-01-01', '10', '-1000'), F::exclue(F::vente($ligne, '2025-06-01', '10', '1100'))];

        $performance = self::calculer($ligne, $operations);

        self::assertTrue($performance->estDetenue());
        self::assertSame('10', self::texte($performance->quantite));
        self::assertSame('0', self::texte($performance->totalPercu));
        self::assertSame('2000', self::texte($performance->valeurActuelle));
        self::assertSame('1000', self::texte($performance->gain));
    }

    #[TestDox('RG-95 — Ligne redevenue détenue sans aucun cours connu : valeur actuelle, gain et performance à « — »')]
    public function testRG95VenteExclueSansCours(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-01', '10', '-1000'), F::exclue(F::vente($ligne, '2025-06-01', '10', '1100'))];

        $performance = self::calculer($ligne, $operations);

        self::assertTrue($performance->estDetenue());
        self::assertNull($performance->valeurActuelle);
        self::assertNull($performance->gain);
        self::assertNull($performance->performance);
    }

    #[TestDox('RG-95 — Ligne redevenue détenue avec un ancien cours : valorisée à ce cours, daté de ce cours')]
    public function testRG95VenteExclueAvecAncienCours(): void
    {
        $ligne = F::ligne(coursEur: '150', coursDate: '2026-06-01');
        $operations = [F::achat($ligne, '2025-01-01', '10', '-1000'), F::exclue(F::vente($ligne, '2025-03-01', '10', '1100'))];

        $performance = self::calculer($ligne, $operations);

        self::assertSame('1500', self::texte($performance->valeurActuelle));
        self::assertSame('2026-06-01', $performance->coursDu?->format('Y-m-d'));
    }

    #[TestDox('RG-95 — Ligne devenue soldée par l\'exclusion de ses achats : statut Soldée, valeur actuelle vide, aucun cours retenu')]
    public function testRG95LigneDevenueSoldee(): void
    {
        $ligne = F::ligne(coursEur: '200', coursDate: '2026-11-30');
        $operations = [F::exclue(F::achat($ligne, '2025-01-01', '10', '-1000')), F::exclue(F::achat($ligne, '2025-02-01', '5', '-500'))];

        $performance = self::calculer($ligne, $operations);

        self::assertSame('Soldée', $performance->statut());
        self::assertNull($performance->valeurActuelle);
        self::assertNull($performance->dernierCours());
        self::assertNull($performance->coursDu);
    }

    #[TestDox('RG-95 — Achat exclu mais vente conservée : quantité négative affichée à sa valeur, statut Soldée')]
    public function testRG95AchatExcluVenteConservee(): void
    {
        $ligne = F::ligne(coursEur: '200', coursDate: '2026-11-30');

        $performance = self::calculer($ligne, [F::exclue(F::achat($ligne, '2025-01-01', '10', '-1000')), F::vente($ligne, '2025-06-01', '4', '440')]);

        self::assertSame('-4', self::texte($performance->quantite));
        self::assertSame('Soldée', $performance->statut());
    }

    #[TestDox('RG-95 — Dividende exclu : absent du total perçu, du gain et des flux ; quantité inchangée')]
    public function testRG95DividendeExclu(): void
    {
        $ligne = F::ligne(coursEur: '200', coursDate: '2026-11-30');
        $achat = F::achat($ligne, '2025-01-01', '10', '-1000');
        $dividende = F::dividende($ligne, '2025-05-01', '100.80');

        $avec = self::calculer($ligne, [$achat, $dividende]);
        $sans = self::calculer($ligne, [$achat, F::exclue($dividende)]);

        self::assertSame('100.8', self::texte($avec->totalPercu));
        self::assertSame('0', self::texte($sans->totalPercu));
        self::assertSame('1000', self::texte($sans->gain));
        self::assertCount(2, $sans->flux);
        self::assertSame(self::texte($avec->quantite), self::texte($sans->quantite));
        self::assertSame(1, $sans->nombreExclues);
    }

    #[TestDox('RG-95 — Division avec ratio exclue : quantité non multipliée ; ratio saisi sur une division exclue sans effet jusqu\'à la réintégration')]
    public function testRG95DivisionAvecRatioExclue(): void
    {
        $ligne = F::ligne(coursEur: '10', coursDate: '2026-11-30');
        $achat = F::achat($ligne, '2024-01-10', '5', '-500');
        $division = F::exclue(F::division($ligne, '2024-06-01', '10'));

        self::assertSame('5', self::texte(self::calculer($ligne, [$achat, $division])->quantite));
        self::assertSame('50', self::texte(self::calculer($ligne, [$achat, F::exclue($division, false)])->quantite));
    }

    #[TestDox('RG-95 — Division sans ratio exclue : plus « à renseigner », valeur actuelle, gain et performance calculés')]
    public function testRG95DivisionSansRatioExclue(): void
    {
        $ligne = F::ligne(coursEur: '150', coursDate: '2026-11-30');
        $achat = F::achat($ligne, '2024-01-10', '5', '-500');
        $division = F::division($ligne, '2024-06-01', null);

        $incluse = self::calculer($ligne, [$achat, $division]);
        $exclue = self::calculer($ligne, [$achat, F::exclue($division)]);

        self::assertTrue($incluse->divisionARenseigner);
        self::assertNull($incluse->performance);
        self::assertFalse($exclue->divisionARenseigner);
        self::assertSame('750', self::texte($exclue->valeurActuelle));
        self::assertSame('250', self::texte($exclue->gain));
        self::assertNotNull($exclue->performance);
    }

    #[TestDox('RG-95 — Date de la valeur actuelle : la plus tardive entre le cours et le dernier flux retenu ; une opération exclue ne compte pas')]
    public function testRG95DateDeLaValeurActuelle(): void
    {
        $ligne = F::ligne(coursEur: '200', coursDate: '2026-11-30');
        $achat = F::achat($ligne, '2025-01-01', '10', '-1000');
        $dividende = F::dividende($ligne, '2026-12-02', '10');

        self::assertSame('2026-12-02', self::calculer($ligne, [$achat, $dividende])->dateValeurActuelle?->format('Y-m-d'));
        self::assertSame('2026-11-30', self::calculer($ligne, [$achat, F::exclue($dividende)])->dateValeurActuelle?->format('Y-m-d'));
    }

    #[TestDox('RG-95 — Mention « moins d\'un an » calculée sur les seuls flux retenus')]
    public function testRG95MoinsDUnAn(): void
    {
        $ligne = F::ligne(coursEur: '200', coursDate: '2026-11-30');
        $ancien = F::achat($ligne, '2024-01-01', '5', '-500');
        $recent = F::achat($ligne, '2026-10-01', '5', '-500');

        self::assertFalse(self::calculer($ligne, [$ancien, $recent])->moinsDUnAn);
        self::assertTrue(self::calculer($ligne, [F::exclue($ancien), $recent])->moinsDUnAn);
    }

    #[TestDox('RG-95 — Périodes de détention recalculées sans les exclues : une vente totale exclue ne termine plus la période')]
    public function testRG95Periodes(): void
    {
        $ligne = F::ligne();
        $achat = F::achat($ligne, '2025-01-01', '10', '-1000');
        $vente = F::vente($ligne, '2025-06-01', '10', '1100');

        $avec = PeriodesDetention::depuis(ParcoursQuantites::parcourir(OperationsLigne::depuis([$achat, $vente])->retenues));
        $sans = PeriodesDetention::depuis(ParcoursQuantites::parcourir(OperationsLigne::depuis([$achat, F::exclue($vente)])->retenues));

        self::assertNotNull($avec->periodes[0]->fin);
        self::assertNull($sans->periodes[0]->fin);
    }

    #[TestDox('RG-95 — Toutes les opérations exclues : soldée, quantité 0, totaux 0, flux vides, gain 0, performance et rendement « — », périodes vides, capital max 0')]
    public function testRG95ToutesExclues(): void
    {
        $ligne = F::ligne(coursEur: '200', coursDate: '2026-11-30');
        $operations = [
            F::exclue(F::achat($ligne, '2025-01-01', '10', '-1000')),
            F::exclue(F::dividende($ligne, '2025-05-01', '10')),
            F::exclue(F::division($ligne, '2025-06-01', null)),
        ];

        $performance = self::calculer($ligne, $operations);
        $periodes = PeriodesDetention::depuis(ParcoursQuantites::parcourir(OperationsLigne::depuis($operations)->retenues));

        self::assertSame('Soldée', $performance->statut());
        self::assertSame('0', self::texte($performance->quantite));
        self::assertSame('0', self::texte($performance->totalInvesti));
        self::assertSame('0', self::texte($performance->totalPercu));
        self::assertNull($performance->valeurActuelle);
        self::assertSame([], $performance->flux);
        self::assertSame('0', self::texte($performance->gain?->round(2)));
        self::assertNull($performance->performance);
        self::assertFalse($performance->divisionARenseigner);
        self::assertSame(3, $performance->nombreExclues);
        self::assertSame([], $periodes->periodes);
        self::assertSame('0', self::texte($periodes->capitalMax));
    }

    #[TestDox('RG-95 — Toutes les opérations de toutes les lignes exclues : chiffres clés du portefeuille à 0,00 € et performance « — »')]
    public function testRG95PortefeuilleEntierementExclu(): void
    {
        $une = F::ligne('Une', 'FR0000000001', '200', '2026-11-30');
        $autre = F::ligne('Autre', 'FR0000000002');
        $lignes = [
            self::calculer($une, [F::exclue(F::achat($une, '2025-01-01', '10', '-1000'))]),
            self::calculer($autre, [F::exclue(F::dividende($autre, '2025-05-01', '10'))]),
        ];

        $chiffres = CalculPerformance::portefeuille($lignes);

        self::assertSame('0', self::texte($chiffres->totalInvesti));
        self::assertSame('0', self::texte($chiffres->totalPercu));
        self::assertSame('0', self::texte($chiffres->valeurActuelle));
        self::assertSame('0', self::texte($chiffres->gainTotal?->round(2)));
        self::assertNull($chiffres->performance);
        self::assertFalse($chiffres->aDesLignesDetenues);
    }

    #[TestDox('RG-95 — Vente exclue sans cours connu : chiffres clés « Valeur actuelle », « Gain total » et « Performance annualisée » du portefeuille à « — »')]
    public function testRG95ChiffresClesSansCours(): void
    {
        $ligne = F::ligne();
        $performance = self::calculer($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000'), F::exclue(F::vente($ligne, '2025-06-01', '10', '1100'))]);

        $chiffres = CalculPerformance::portefeuille([$performance]);

        self::assertNull($chiffres->valeurActuelle);
        self::assertNull($chiffres->gainTotal);
        self::assertNull($chiffres->performance);
    }

    /**
     * @param \Closure(Ligne): list<Operation> $fabriquer
     */
    #[TestDox('RG-94 / RG-95 — Exclure puis réintégrer redonne exactement les chiffres d\'avant, pour chaque type d\'opération')]
    #[DataProvider('operationsAExclure')]
    public function testRG94ExclurePuisReintegrer(\Closure $fabriquer): void
    {
        $ligne = F::ligne(coursEur: '200', coursDate: '2026-11-30');
        $operations = $fabriquer($ligne);
        $avant = self::resume(self::calculer($ligne, $operations));

        foreach ($operations as $operation) {
            F::exclue($operation);
        }
        self::assertNotSame($avant, self::resume(self::calculer($ligne, $operations)));

        foreach ($operations as $operation) {
            F::exclue($operation, false);
        }
        self::assertSame($avant, self::resume(self::calculer($ligne, $operations)));
    }

    /**
     * @return iterable<string, array{\Closure(Ligne): list<Operation>}>
     */
    public static function operationsAExclure(): iterable
    {
        yield 'RG-94 — achat' => [static fn (Ligne $l): array => [F::achat($l, '2025-01-01', '10', '-1000')]];
        yield 'RG-94 — transfert entrant' => [static fn (Ligne $l): array => [F::transfert($l, '2025-01-01', '10', '-1000')]];
        yield 'RG-94 — vente' => [static fn (Ligne $l): array => [F::achat($l, '2025-01-01', '10', '-1000'), F::vente($l, '2025-06-01', '4', '440')]];
        yield 'RG-94 — dividende' => [static fn (Ligne $l): array => [F::achat($l, '2025-01-01', '10', '-1000'), F::dividende($l, '2025-05-01', '50')]];
        yield 'RG-94 — division avec ratio' => [static fn (Ligne $l): array => [F::achat($l, '2025-01-01', '10', '-1000'), F::division($l, '2025-05-01', '2')]];
        yield 'RG-94 — division sans ratio' => [static fn (Ligne $l): array => [F::achat($l, '2025-01-01', '10', '-1000'), F::division($l, '2025-05-01', null)]];
    }

    /**
     * @return list<string|null>
     */
    private static function resume(PerformanceLigne $performance): array
    {
        return [
            self::texte($performance->quantite),
            self::texte($performance->totalInvesti),
            self::texte($performance->totalPercu),
            self::texte($performance->valeurActuelle),
            self::texte($performance->gain),
            null === $performance->performance ? null : (string) $performance->performance,
            $performance->divisionARenseigner ? 'division' : 'ok',
            (string) \count($performance->flux),
            (string) $performance->nombreExclues,
        ];
    }

    /**
     * @param list<Operation> $operations
     */
    private static function calculer(Ligne $ligne, array $operations): PerformanceLigne
    {
        return CalculPerformance::ligne($ligne, OperationsLigne::depuis($operations));
    }

    private static function texte(?\BcMath\Number $nombre): ?string
    {
        return null === $nombre ? null : Decimal::compact($nombre);
    }
}
