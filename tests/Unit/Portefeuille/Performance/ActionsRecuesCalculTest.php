<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Entity\ActionsRecues;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\ComparaisonCw8;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Titres\ChainesDeTitres;
use App\Tests\Support\Fabrique as F;
use BcMath\Number;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Chiffres des lignes et du portefeuille avec des actions reçues lors d'une scission, sans prix d'achat (RG-256), données fictives.
 */
final class ActionsRecuesCalculTest extends TestCase
{
    private Ligne $gamma;

    private Ligne $delta;

    private Operation $achatGamma;

    private Operation $scission;

    protected function setUp(): void
    {
        // 60 Gamma achetées 3 000 €, valant 2 900 € ; Delta cotée 27,50 €.
        $this->gamma = F::ligne('Gamma', 'FR0000000003', '48.333333', '2026-12-01');
        $this->delta = F::ligne('Delta', 'FR0000000004', '27.50', '2026-12-01');
        $this->achatGamma = F::achat($this->gamma, '2022-01-03', '60', '-3000');
        $this->scission = F::operation($this->gamma, TypeOperation::Scission, '2023-06-12', null, null);
    }

    #[TestDox('RG-256 — Actions vendues : total investi nul, gain de tout le produit, performance et rendement « — » (scénario)')]
    public function testRG256ActionsVendues(): void
    {
        $delta = $this->titreRecu([F::vente($this->delta, '2023-09-15', '12', '330')]);

        self::assertSame('0', self::montant($delta->totalInvesti));
        self::assertSame('330.00', self::montant($delta->totalPercu));
        self::assertNull($delta->valeurActuelle);
        self::assertSame('330.00', self::montant($delta->gain));
        self::assertSame('0', self::montant($delta->periodes->capitalMax));
        self::assertNull($delta->performance);
        self::assertNull($delta->rendementTotal());
        self::assertNull(ComparaisonCw8::ligne($delta, F::serieCw8(['2023-06-12' => '100']))->performance);
        self::assertNull(ComparaisonCw8::ligne($delta, F::serieCw8(['2023-06-12' => '100']))->ecart);
    }

    #[TestDox('RG-256 — Actions encore détenues : valeur et gain de 330,00 €, gain total de -100,00 € à +230,00 €, titre d\'origine inchangé (scénario)')]
    public function testRG256ActionsDetenues(): void
    {
        $avant = $this->origine([]);
        $apres = $this->origine([$this->recues('12')]);
        $delta = $this->titreRecu([]);

        self::assertSame('0', self::montant($delta->totalInvesti));
        self::assertSame('330.00', self::montant($delta->valeurActuelle));
        self::assertSame('330.00', self::montant($delta->gain));
        self::assertSame([], $delta->fluxOperations);
        self::assertNull($delta->performance);
        self::assertSame('-100.00', self::montant(CalculPerformance::portefeuille([$avant])->gainTotal));
        $total = CalculPerformance::portefeuille([$apres, $delta]);
        self::assertSame('230.00', self::montant($total->gainTotal));
        self::assertSame('3000.00', self::montant($total->totalInvesti));
        self::assertGreaterThan(CalculPerformance::portefeuille([$avant])->performance, $total->performance);

        self::assertEquals($avant->quantite, $apres->quantite);
        self::assertEquals([$avant->totalInvesti, $avant->totalPercu, $avant->gain, $avant->flux], [$apres->totalInvesti, $apres->totalPercu, $apres->gain, $apres->flux]);
        self::assertSame($avant->performance, $apres->performance);
    }

    #[TestDox('RG-256 — Dividende perçu ensuite par le titre reçu : flux positif et gain, performance toujours « — »')]
    public function testRG256Dividende(): void
    {
        $delta = $this->titreRecu([F::dividende($this->delta, '2024-05-02', '5')]);

        self::assertSame('335.00', self::montant($delta->gain));
        self::assertSame('5.00', self::montant($delta->fluxOperations[0]->montant));
        self::assertNull($delta->performance);
    }

    #[TestDox('RG-256 — Achats en plus des actions reçues : performance calculée sur ces achats, augmentée par les actions sans prix d\'achat')]
    public function testRG256AchatsEnPlus(): void
    {
        $achat = F::achat($this->delta, '2024-01-02', '10', '-250');

        $sans = CalculPerformance::ligne($this->delta, new ChainesDeTitres([])->operationsLigne($this->delta, [$achat]));
        $avec = $this->titreRecu([$achat]);

        self::assertSame('250.00', self::montant($avec->totalInvesti));
        self::assertSame('605.00', self::montant($avec->valeurActuelle));
        self::assertNotNull($sans->performance);
        self::assertGreaterThan($sans->performance, $avec->performance);
    }

    #[TestDox('RG-256 / RG-15 — Portefeuille sans aucun achat : performance « — »')]
    public function testRG256PortefeuilleSansAchat(): void
    {
        $total = CalculPerformance::portefeuille([$this->titreRecu([])]);

        self::assertSame('330.00', self::montant($total->gainTotal));
        self::assertNull($total->performance);
    }

    /**
     * @param list<Operation> $operations
     */
    private function titreRecu(array $operations): PerformanceLigne
    {
        return CalculPerformance::ligne($this->delta, new ChainesDeTitres([], [$this->recues('12')])->operationsLigne($this->delta, $operations));
    }

    /**
     * @param list<ActionsRecues> $receptions
     */
    private function origine(array $receptions): PerformanceLigne
    {
        return CalculPerformance::ligne($this->gamma, new ChainesDeTitres([], $receptions)->operationsLigne($this->gamma, [$this->achatGamma, $this->scission]));
    }

    private function recues(string $nombre): ActionsRecues
    {
        return new ActionsRecues($this->scission, $this->delta, F::nombre($nombre));
    }

    private static function montant(?Number $montant): ?string
    {
        return $montant?->value;
    }
}
