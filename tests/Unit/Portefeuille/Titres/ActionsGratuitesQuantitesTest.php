<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Titres;

use App\Decimal\Decimal;
use App\Entity\ActionsRecues;
use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\PeriodeDetention;
use App\Portefeuille\Detention\PeriodesDetention;
use App\Portefeuille\Titres\ChainesDeTitres;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Quantité et périodes après une émission d'actions gratuites (RG-267), données inventées : 80 Gamma, puis 90 reçues le 12/06/2023.
 */
final class ActionsGratuitesQuantitesTest extends TestCase
{
    private const string JOUR = '2023-06-12';

    private Ligne $gamma;

    protected function setUp(): void
    {
        $this->gamma = F::ligne('Gamma', 'DE0000000003');
    }

    #[TestDox('RG-267 — Vente de toutes les actions puis rachat : 50 actions, période finie le 17/06/2024 (scénario)')]
    public function testRG267VentePuisRachat(): void
    {
        $ligne = $this->ligne([
            $this->achat('2022-01-03', '80'),
            F::vente($this->gamma, '2024-06-17', '170', '2550'),
            $this->achat('2024-09-16', '50'),
        ]);

        self::assertSame('50', array_last(self::quantites($ligne)));
        self::assertSame([['2022-01-03', '2024-06-17'], ['2024-09-16', null]], self::periodes($ligne));
    }

    #[TestDox('RG-267 — Vente le jour même : appliquée après la réception')]
    public function testRG267VenteLeJourMeme(): void
    {
        $ligne = $this->ligne([$this->achat('2022-01-03', '80'), F::vente($this->gamma, self::JOUR, '170', '2550')]);

        self::assertSame(['80', '0'], array_values(self::quantites($ligne)));
        self::assertSame([['2022-01-03', self::JOUR]], self::periodes($ligne));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function joursDuTransfert(): iterable
    {
        yield 'avant l\'émission' => ['2023-06-07'];
        yield 'le jour de l\'émission' => [self::JOUR];
        yield 'après l\'émission' => ['2023-06-19'];
    }

    #[DataProvider('joursDuTransfert')]
    #[TestDox('RG-267 — Vente et achat à 0,00 € de même quantité le même jour : quantité et période inchangées')]
    public function testRG267TransfertEntreComptes(string $jour): void
    {
        $ligne = $this->ligne([
            $this->achat('2022-01-03', '80'),
            F::vente($this->gamma, $jour, '80', '0'),
            F::achat($this->gamma, $jour, '80', '0'),
        ]);

        self::assertSame('170', array_last(self::quantites($ligne)));
        self::assertSame([['2022-01-03', null]], self::periodes($ligne));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function divisions(): iterable
    {
        yield 'postérieure : appliquée aux actions reçues' => ['2023-07-03', '340'];
        yield 'du même jour : non' => [self::JOUR, '250'];
        yield 'antérieure : non' => ['2023-03-01', '250'];
    }

    #[DataProvider('divisions')]
    #[TestDox('RG-267 — Division et actions reçues')]
    public function testRG267Division(string $jour, string $attendue): void
    {
        $operations = [$this->achat('2022-01-03', '80'), F::division($this->gamma, $jour, '2')];
        usort($operations, static fn (Operation $a, Operation $b): int => $a->date <=> $b->date);

        self::assertSame($attendue, array_last(self::quantites($this->ligne($operations))));
    }

    #[TestDox('RG-267 / RG-229 — Événement inscrit sur un ancien titre avant son rattachement : ajouté à l\'ancien titre ; après : à la ligne')]
    public function testRG267AncienTitre(): void
    {
        $nouveau = F::ligne('Gamma NV', 'NL0000000002');
        foreach (['2023-09-01' => '85', '2023-03-01' => '130'] as $rattachement => $attendue) {
            // L'ancien titre porte 80 actions ; 170 deviennent 85 après la réception, ou 80 deviennent 40 avant elle.
            $avant = '2023-09-01' === $rattachement ? '170' : '80';
            $apres = '2023-09-01' === $rattachement ? '85' : '40';
            $gratuites = $this->gratuites();
            $chaines = new ChainesDeTitres(
                [EffetTitres::rattachement($this->gamma, $nouveau, new \DateTimeImmutable($rattachement), F::nombre($avant), F::nombre($apres))],
                [$gratuites],
            );

            $ligne = $chaines->operationsLigne($nouveau, [$this->achat('2022-01-03', '80'), $gratuites->operation]);

            self::assertSame($attendue, array_last(self::quantites($ligne)), $rattachement);
            self::assertSame([], $ligne->saisiesAVerifier(), $rattachement);
            self::assertSame([], $ligne->receptions, 'L\'événement est déjà dans les opérations de la ligne.');
        }
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function saisiesPosterieures(): iterable
    {
        yield 'effet' => [false];
        yield 'rattachement' => [true];
    }

    #[DataProvider('saisiesPosterieures')]
    #[TestDox('RG-267 / RG-231 — Effet ou rattachement postérieur déjà saisi : nombre recalculé en proportion et signalé')]
    public function testRG267SaisiePosterieureRecalculee(bool $rattachement): void
    {
        $nouveau = F::ligne('Gamma NV', 'NL0000000002');
        $regroupement = F::operation($this->gamma, TypeOperation::Regroupement, '2024-03-01', null, null);
        $effet = $rattachement
            ? EffetTitres::rattachement($this->gamma, $nouveau, new \DateTimeImmutable('2024-03-01'), F::nombre('80'), F::nombre('40'))
            : EffetTitres::deLEvenement($regroupement, null, F::nombre('80'), F::nombre('40'));
        $chaines = new ChainesDeTitres([$effet], [$this->gratuites()]);

        $ligne = $chaines->operationsLigne($rattachement ? $nouveau : $this->gamma, [
            $this->achat('2022-01-03', '80'),
            ...($rattachement ? [] : [$regroupement]),
        ]);

        self::assertSame('85', array_last(self::quantites($ligne)));
        self::assertCount(1, $ligne->saisiesAVerifier());
    }

    #[TestDox('RG-267 / RG-95 — Événement exclu : ses actions reçues sont ignorées')]
    public function testRG267EvenementExclu(): void
    {
        $gratuites = $this->gratuites();
        F::exclue($gratuites->operation);

        $ligne = new ChainesDeTitres([], [$gratuites])->operationsLigne($this->gamma, [$this->achat('2022-01-03', '80'), $gratuites->operation]);

        self::assertSame('80', array_last(self::quantites($ligne)));
    }

    private function gratuites(): ActionsRecues
    {
        return new ActionsRecues(F::operation($this->gamma, TypeOperation::ActionsGratuites, self::JOUR, null, null), $this->gamma, F::nombre('90'));
    }

    /**
     * @param list<Operation> $operations auxquelles s'ajoute l'émission, à sa date
     */
    private function ligne(array $operations): OperationsLigne
    {
        $gratuites = $this->gratuites();
        $operations[] = $gratuites->operation;
        usort($operations, static fn (Operation $a, Operation $b): int => $a->date <=> $b->date);

        return new ChainesDeTitres([], [$gratuites])->operationsLigne($this->gamma, $operations);
    }

    private function achat(string $date, string $quantite): Operation
    {
        return F::achat($this->gamma, $date, $quantite, '-1600');
    }

    /**
     * @return array<string, string>
     */
    private static function quantites(OperationsLigne $ligne): array
    {
        return array_map(Decimal::compact(...), $ligne->parcours->quantitesParJour());
    }

    /**
     * @return list<array{string, ?string}>
     */
    private static function periodes(OperationsLigne $ligne): array
    {
        return array_map(
            static fn (PeriodeDetention $p): array => [$p->debut->format('Y-m-d'), $p->fin?->format('Y-m-d')],
            PeriodesDetention::depuis($ligne->parcours)->periodes,
        );
    }
}
