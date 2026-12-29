<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Panneau\Frise;

use App\Entity\ActionsRecues;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\Jours;
use App\Portefeuille\Panneau\ComplementLibelle;
use App\Portefeuille\Panneau\Frise\CoursDeLaLigne;
use App\Portefeuille\Panneau\Frise\FriseLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Titres\ChainesDeTitres;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Actions reçues sur la frise du titre reçu (RG-261) et libellés qui les nomment (RG-259, RG-260), données fictives.
 */
final class FriseActionsRecuesTest extends TestCase
{
    private const string JOUR = '2023-06-12';

    private Ligne $gamma;

    private Ligne $delta;

    protected function setUp(): void
    {
        $this->gamma = F::ligne('Gamma', 'FR0000000003');
        $this->delta = F::ligne('Delta', 'FR0000000004', '27.50', '2023-12-29');
    }

    #[TestDox('RG-261 — Frise du titre reçu : de la scission à la vente, point gris et infobulle « 12 actions reçues de Gamma » (scénario)')]
    public function testRG261Frise(): void
    {
        $frise = $this->frise([F::vente($this->delta, '2023-09-15', '12', '330')], [$this->recues($this->gamma)]);

        $points = $frise->donnees()['operations'];
        self::assertSame(['12/06/2023', ['division'], ['12 actions reçues de Gamma']], [$points[0]['d'], $points[0]['t'], $points[0]['l']]);
        self::assertSame([self::jour(self::JOUR), ['vente']], [$points[0]['j'], $points[1]['t']]);
        self::assertSame(self::jour('2023-09-15'), $frise->donnees()['fin']);
        self::assertArrayHasKey('division', $frise->legende);
    }

    #[TestDox('RG-261 — Réception le jour d\'une autre opération : un point par type, une seule infobulle, la réception en dernier')]
    public function testRG261MemeJourQuUneOperation(): void
    {
        $points = $this->frise([F::achat($this->delta, self::JOUR, '1', '-20')], [$this->recues($this->gamma)])->donnees()['operations'];

        self::assertCount(1, $points);
        self::assertSame(['achat', 'division'], $points[0]['t']);
        self::assertSame('12 actions reçues de Gamma', array_last($points[0]['l']));
        self::assertCount(2, $points[0]['l']);
    }

    #[TestDox('RG-261 / RG-260 — Plusieurs réceptions le même jour : un point, une ligne par réception, par nom puis code ISIN du titre d\'origine')]
    public function testRG261PlusieursReceptionsLeMemeJour(): void
    {
        $points = $this->frise([], [
            $this->recues(F::ligne('Zeta', 'FR0000000006'), '3'),
            $this->recues(F::ligne('Beta', 'FR0000000008'), '2'),
            $this->recues(F::ligne('Beta', 'FR0000000007'), '1'),
            $this->recues(F::ligne('Écho', 'FR0000000009'), '4'),
        ], [F::achat($this->delta, '2023-09-15', '1', '-20')])->donnees()['operations'];

        self::assertSame(['division'], $points[0]['t']);
        self::assertSame(['1 action reçue de Beta', '2 actions reçues de Beta', '4 actions reçues de Écho', '3 actions reçues de Zeta'], $points[0]['l']);
    }

    #[TestDox('RG-261 / RG-169 / RG-170 — Entre la réception et le premier flux : argent net engagé et placement CW8 à 0,00 €')]
    public function testRG261AvantLePremierFlux(): void
    {
        $donnees = $this->frise([F::achat($this->delta, '2023-09-15', '1', '-20')], [$this->recues($this->gamma)])->donnees();

        self::assertSame([self::jour(self::JOUR), 0], $donnees['escalier'][0]);
        self::assertNotNull($donnees['cw8']);
        self::assertSame(0, FriseLigne::valeurAu($donnees['cw8'], self::jour('2023-09-14')));
        self::assertSame([[self::jour(self::JOUR), $donnees['fin']]], $donnees['bandes']);
    }

    #[TestDox('RG-261 / RG-177 — Valeur de la ligne tracée depuis la réception')]
    public function testRG261ValeurDeLaLigne(): void
    {
        $courbe = $this->frise(
            [F::vente($this->delta, '2023-09-15', '12', '330')],
            [$this->recues($this->gamma)],
            cours: F::coursDeLaLigne([self::JOUR => '27', '2023-09-15' => '28']),
        )->donnees()['ligne'];

        self::assertNotNull($courbe);
        self::assertSame([self::jour(self::JOUR), 32400], [$courbe['j'][0], $courbe['c'][0]]);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function nombres(): iterable
    {
        yield 'pluriel, autre titre' => ['12', 'Scission ou distribution de BSA (12 actions Delta reçues)', '12 actions reçues de Gamma'];
        yield 'une seule action' => ['1', 'Scission ou distribution de BSA (1 action Delta reçue)', '1 action reçue de Gamma'];
        yield 'nombre décimal' => ['1.5', 'Scission ou distribution de BSA (1,5 action Delta reçue)', '1,5 action reçue de Gamma'];
    }

    #[DataProvider('nombres')]
    #[TestDox('RG-259 / RG-260 / RG-109 — Libellés avec le nombre et le nom du titre')]
    public function testRG259Libelles(string $nombre, string $libelle, string $reception): void
    {
        $recues = $this->recues($this->gamma, $nombre);

        self::assertSame($libelle, $recues->operation->type->libelle().ComplementLibelle::de($recues->operation, null, $recues));
        self::assertSame($reception, ComplementLibelle::reception($recues));
    }

    #[TestDox('RG-259 — Titre reçu égal à celui de l\'événement : « (12 actions reçues) », sans son nom')]
    public function testRG259MemeTitre(): void
    {
        $recues = new ActionsRecues($this->scission($this->delta), $this->delta, F::nombre('12'));

        self::assertSame(' (12 actions reçues)', ComplementLibelle::de($recues->operation, null, $recues));
    }

    /**
     * @param list<Operation>     $operations
     * @param list<ActionsRecues> $receptions
     * @param list<Operation>     $autres
     */
    private function frise(array $operations, array $receptions, array $autres = [], ?CoursDeLaLigne $cours = null): FriseLigne
    {
        $retenues = new ChainesDeTitres([], $receptions)->operationsLigne($this->delta, [...$operations, ...$autres]);

        return FriseLigne::calculer(CalculPerformance::ligne($this->delta, $retenues), $retenues, F::serieCw8(['2000-01-03' => '100']), new \DateTimeImmutable('2024-01-02'), $cours);
    }

    private function scission(Ligne $titre): Operation
    {
        return F::operation($titre, TypeOperation::Scission, self::JOUR, null, null);
    }

    private function recues(Ligne $origine, string $nombre = '12'): ActionsRecues
    {
        return new ActionsRecues($this->scission($origine), $this->delta, F::nombre($nombre));
    }

    private static function jour(string $date): int
    {
        return Jours::numero(new \DateTimeImmutable($date));
    }
}
