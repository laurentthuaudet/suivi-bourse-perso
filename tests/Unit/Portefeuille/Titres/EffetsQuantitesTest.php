<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Titres;

use App\Decimal\Decimal;
use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\EffetApplique;
use App\Portefeuille\Titres\ChainesDeTitres;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Effets et rattachements sur les quantités (RG-225, RG-229, RG-231), données fictives.
 */
final class EffetsQuantitesTest extends TestCase
{
    private Ligne $ancien;

    private Ligne $nouveau;

    protected function setUp(): void
    {
        $this->ancien = F::ligne('Alpha', 'FR0000000001');
        $this->nouveau = F::ligne('Alpha NV', 'NL0000000002');
    }

    #[TestDox('RG-225 — Regroupement puis vente : ligne soldée, l\'effet n\'est pas un flux (scénario « Ligne soldée après un regroupement »)')]
    public function testRG225LigneSoldeeApresUnRegroupement(): void
    {
        $achat = F::achat($this->nouveau, '2025-01-02', '1000', '-5000');
        $regroupement = $this->evenement($this->nouveau, '2025-03-03');
        $argent = F::traite(F::operation($this->nouveau, TypeOperation::Regroupement, '2025-03-03', null, '4.20'));
        $vente = F::vente($this->nouveau, '2025-04-01', '142', '900');

        $operations = $this->ligne([$achat, $regroupement, $argent, $vente], [EffetTitres::deLEvenement($regroupement, null, F::nombre('1000'), F::nombre('142'))]);

        self::assertSame(['2025-01-02' => '1000', '2025-03-03' => '142', '2025-04-01' => '0'], self::quantites($operations));
        self::assertSame(0, $operations->nombreEvenementsDeTitres);
    }

    #[TestDox('RG-225 — Division et effet le même jour : la division d\'abord ; achat et vente du jour après l\'effet, sans conversion')]
    public function testRG225OrdreDUneJournee(): void
    {
        $effet = $this->evenement($this->nouveau, '2025-03-03');
        $operations = [
            F::achat($this->nouveau, '2025-01-02', '100', '-1000'),
            F::vente($this->nouveau, '2025-03-03', '5', '50'),
            F::achat($this->nouveau, '2025-03-03', '10', '-100'),
            F::transfert($this->nouveau, '2025-03-03', '1', '-10'),
            $effet,
            F::division($this->nouveau, '2025-03-03', '2'),
        ];

        $ligne = $this->ligne($operations, [EffetTitres::deLEvenement($effet, null, F::nombre('200'), F::nombre('30'))]);

        // 100 × 2 = 200, remplacées par 30, puis + 10 + 1, puis - 5.
        self::assertSame(['200', '30', false], self::applique($ligne->parcours->effets[0]));
        self::assertSame('41', Decimal::compact($ligne->parcours->jours['2025-03-03']->apresAchats));
        self::assertSame('36', self::quantites($ligne)['2025-03-03']);
    }

    #[TestDox('RG-224 / RG-225 — La quantité rappelée tient compte de la division et de l\'effet précédents du même jour, pas des achats ni des ventes')]
    public function testRG225QuantiteRappelee(): void
    {
        $premier = $this->evenement($this->nouveau, '2025-03-03');
        $second = $this->evenement($this->nouveau, '2025-03-03');
        $operations = [
            F::achat($this->nouveau, '2025-01-02', '100', '-1000'),
            F::division($this->nouveau, '2025-03-03', '3'),
            F::achat($this->nouveau, '2025-03-03', '7', '-70'),
            F::vente($this->nouveau, '2025-03-03', '2', '20'),
            $premier,
            $second,
        ];
        // Effet provisoire du second événement : seule sa quantité d'avant est lue.
        $provisoire = EffetTitres::deLEvenement($second, null, F::nombre('1'), F::nombre('1'));

        $ligne = $this->ligne($operations, [$provisoire, EffetTitres::deLEvenement($premier, null, F::nombre('300'), F::nombre('50'))]);

        self::assertSame($provisoire, $ligne->parcours->effets[1]->effet);
        self::assertSame('50', Decimal::compact($ligne->parcours->effets[1]->avant));
    }

    #[TestDox('RG-225 — Deux effets le même jour : dans l\'ordre des opérations importées, puis les rattachements sans événement dans l\'ordre de leur saisie')]
    public function testRG225DeuxEffetsLeMemeJour(): void
    {
        $autre = F::ligne('Beta', 'FR0000000003');
        $achat = F::achat($this->nouveau, '2025-01-02', '100', '-1000');
        $premier = $this->evenement($this->nouveau, '2025-03-03');
        $second = $this->evenement($this->nouveau, '2025-03-03');
        $sansEvenement = EffetTitres::rattachement($this->nouveau, $autre, new \DateTimeImmutable('2025-03-03'), F::nombre('30'), F::nombre('4'));
        $effetDuSecond = EffetTitres::deLEvenement($second, null, F::nombre('60'), F::nombre('30'));
        $effetDuPremier = EffetTitres::deLEvenement($premier, null, F::nombre('100'), F::nombre('60'));

        // Saisis dans l'ordre inverse de leur application.
        $ligne = new ChainesDeTitres([$sansEvenement, $effetDuSecond, $effetDuPremier])->operationsLigne($autre, [$achat, $premier, $second]);

        self::assertSame([$effetDuPremier, $effetDuSecond, $sansEvenement], array_map(static fn (EffetApplique $e): EffetTitres => $e->effet, $ligne->parcours->effets));
        self::assertSame('4', self::quantites($ligne)['2025-03-03']);
    }

    #[TestDox('RG-225 / RG-230 — Deux effets le même jour : l\'événement de l\'ancien titre d\'abord, comme dans les opérations importées, quel que soit l\'ordre des fichiers')]
    public function testRG225EffetsDeLAncienTitreDAbord(): void
    {
        $achatAncien = F::achat($this->ancien, '2024-01-02', '100', '-1000');
        $achatNouveau = F::achat($this->nouveau, '2024-01-02', '10', '-100');
        // Le regroupement du nouveau titre précède la fusion dans le fichier.
        $regroupement = $this->evenement($this->nouveau, '2024-03-01');
        $fusion = $this->evenement($this->ancien, '2024-03-01');
        $chaines = new ChainesDeTitres([
            EffetTitres::deLEvenement($regroupement, null, F::nombre('60'), F::nombre('6')),
            EffetTitres::deLEvenement($fusion, $this->nouveau, F::nombre('100'), F::nombre('50')),
        ]);

        $ligne = $chaines->operationsLigne($this->nouveau, [$achatAncien, $achatNouveau, $regroupement, $fusion]);

        self::assertSame('6', self::quantites($ligne)['2024-03-01']);
        self::assertSame([$achatAncien, $achatNouveau, $fusion, $regroupement], $ligne->toutes);
        self::assertSame([$fusion, $regroupement], array_map(static fn (EffetApplique $e): ?Operation => $e->effet->operation, $ligne->parcours->effets));
        self::assertSame([], $ligne->saisiesAVerifier());
    }

    #[TestDox('RG-225 / RG-234 — Premier achat daté du jour de l\'événement : aucune action détenue avant')]
    public function testRG225AchatDuJourDeLEvenement(): void
    {
        $effet = $this->evenement($this->nouveau, '2025-03-03');

        $ligne = $this->ligne([F::achat($this->nouveau, '2025-03-03', '10', '-100'), $effet], [EffetTitres::deLEvenement($effet, null, F::nombre('1'), F::nombre('1'))]);

        self::assertSame('0', Decimal::compact($ligne->parcours->effets[0]->avant));
    }

    #[TestDox('RG-229 — Achats propres antérieurs au changement : 10 + 80 remplacées par 40 donnent 50 (scénario)')]
    public function testRG229AchatsPropresAnterieurs(): void
    {
        $operations = [F::achat($this->ancien, '2021-01-05', '80', '-800'), F::achat($this->nouveau, '2024-02-05', '10', '-100')];

        $ligne = $this->rattaches($operations, '2024-04-02', '80', '40');

        self::assertSame(['2021-01-05' => '80', '2024-02-05' => '90', '2024-04-02' => '50'], self::quantites($ligne));
    }

    /**
     * Ancien titre : 100 actions, nouveau : 10 actions ; rattachement au 02/04/2024, 100 actions contre 50.
     *
     * @return iterable<string, array{list<array{string, string, string, string}>, string}>
     */
    public static function quantitesRattachees(): iterable
    {
        // [titre, type, date, quantité ou ratio] ; quantité finale attendue.
        yield 'RG-229 — vente du nouveau titre antérieure au rattachement, plus grande que son solde' => [[['nouveau', 'vente', '2024-03-01', '120']], '-60'];
        yield 'RG-229 — division du nouveau titre postérieure : appliquée aux actions venues de l\'ancien' => [[['nouveau', 'division', '2024-05-02', '2']], '120'];
        yield 'RG-229 — division du nouveau titre antérieure : ses seules actions' => [[['nouveau', 'division', '2024-03-01', '2']], '70'];
        yield 'RG-229 — division du nouveau titre datée du jour : ses seules actions' => [[['nouveau', 'division', '2024-04-02', '2']], '70'];
        yield 'RG-229 — division de l\'ancien titre datée du jour : appliquée avant le remplacement' => [[['ancien', 'division', '2024-04-02', '2']], '110'];
        yield 'RG-229 — achat et vente sous l\'ancien code le jour du rattachement : sans conversion' => [[['ancien', 'achat', '2024-04-02', '7'], ['ancien', 'vente', '2024-04-02', '2']], '65'];
        yield 'RG-229 — achat et dividende sous l\'ancien code après le rattachement : sans conversion' => [[['ancien', 'achat', '2024-05-02', '7'], ['ancien', 'dividende', '2024-06-02', '1']], '67'];
    }

    /**
     * @param list<array{string, string, string, string}> $definitions
     */
    #[TestDox('RG-229 — Quantité d\'une ligne avec un ancien titre')]
    #[DataProvider('quantitesRattachees')]
    public function testRG229Quantites(array $definitions, string $attendue): void
    {
        $operations = [F::achat($this->ancien, '2024-01-02', '100', '-1000'), F::achat($this->nouveau, '2024-01-03', '10', '-100')];
        foreach ($definitions as [$titre, $type, $date, $valeur]) {
            $ligne = 'ancien' === $titre ? $this->ancien : $this->nouveau;
            $operations[] = match ($type) {
                'achat' => F::achat($ligne, $date, $valeur, '-10'),
                'vente' => F::vente($ligne, $date, $valeur, '10'),
                'dividende' => F::dividende($ligne, $date, $valeur),
                default => F::division($ligne, $date, $valeur),
            };
        }

        $quantites = self::quantites($this->rattaches($operations, '2024-04-02', '100', '50'));

        self::assertSame($attendue, array_last($quantites));
    }

    #[TestDox('RG-229 — Effet « Même titre » du nouveau titre le jour du rattachement : sur les actions venues de l\'ancien seulement si le rattachement passe avant')]
    public function testRG229EffetDuNouveauTitreLeMemeJour(): void
    {
        $achatAncien = F::achat($this->ancien, '2024-01-02', '100', '-1000');
        $achatNouveau = F::achat($this->nouveau, '2024-01-02', '10', '-100');
        $fusion = $this->evenement($this->ancien, '2024-04-02');
        $regroupement = $this->evenement($this->nouveau, '2024-04-02');
        $rattachement = EffetTitres::deLEvenement($fusion, $this->nouveau, F::nombre('100'), F::nombre('50'));

        $avant = new ChainesDeTitres([$rattachement, EffetTitres::deLEvenement($regroupement, null, F::nombre('60'), F::nombre('6'))])
            ->operationsLigne($this->nouveau, [$achatAncien, $achatNouveau, $fusion, $regroupement]);
        // Un rattachement sans événement passe après les événements du jour.
        $sansEvenement = EffetTitres::rattachement($this->ancien, $this->nouveau, new \DateTimeImmutable('2024-04-02'), F::nombre('100'), F::nombre('50'));
        $apres = new ChainesDeTitres([$sansEvenement, EffetTitres::deLEvenement($regroupement, null, F::nombre('10'), F::nombre('1'))])
            ->operationsLigne($this->nouveau, [$achatAncien, $achatNouveau, $regroupement]);

        self::assertSame('6', self::quantites($avant)['2024-04-02']);
        self::assertSame('51', self::quantites($apres)['2024-04-02']);
    }

    #[TestDox('RG-229 — Division sans ratio de l\'ancien titre : la ligne est « division à renseigner »')]
    public function testRG229DivisionSansRatio(): void
    {
        $ligne = $this->rattaches([F::achat($this->ancien, '2024-01-02', '100', '-1000'), F::division($this->ancien, '2024-02-02', null)], '2024-04-02', '100', '50');

        self::assertTrue($ligne->parcours->divisionARenseigner);
    }

    #[TestDox('RG-229 — Chaîne de trois titres dont les dates ne sont pas dans l\'ordre')]
    public function testRG229ChaineDansLeDesordre(): void
    {
        $dernier = F::ligne('Alpha SE', 'DE0000000003');
        $operations = [
            F::achat($this->ancien, '2023-01-02', '100', '-1000'),
            F::achat($this->nouveau, '2023-01-03', '20', '-200'),
            F::achat($dernier, '2023-01-04', '1', '-10'),
        ];
        // B vers C le 01/03 (20 → 5), puis A vers B le 01/06 : les 6 actions réunies et les 100 d'Alpha donnent 40.
        $chaines = new ChainesDeTitres([
            EffetTitres::rattachement($this->ancien, $this->nouveau, new \DateTimeImmutable('2023-06-01'), F::nombre('100'), F::nombre('40')),
            EffetTitres::rattachement($this->nouveau, $dernier, new \DateTimeImmutable('2023-03-01'), F::nombre('20'), F::nombre('5')),
        ]);

        $ligne = $chaines->operationsLigne($dernier, $operations);

        self::assertSame(['2023-01-02' => '100', '2023-01-03' => '120', '2023-01-04' => '121', '2023-03-01' => '106', '2023-06-01' => '46'], self::quantites($ligne));
        self::assertSame([false, false], array_map(static fn (EffetApplique $e): bool => $e->aVerifier, $ligne->parcours->effets));
    }

    /**
     * Regroupement saisi à 100 pour 1 000 actions.
     *
     * @return iterable<string, array{list<array{string, string, string, string}>, array{string, string, bool}}>
     */
    public static function quantitesDAvant(): iterable
    {
        // Opérations antérieures [type, date, quantité ou ratio, état] ; [quantité d'avant, nombre à jour, à vérifier].
        yield 'RG-231 — opérations inchangées' => [[['achat', '2024-01-02', '1000', '']], ['1000', '100', false]];
        yield 'RG-231 — achat plus ancien importé (scénario : 150 actions)' => [[['achat', '2024-01-02', '1000', ''], ['achat', '2023-01-02', '500', '']], ['1500', '150', true]];
        yield 'RG-231 — opération antérieure exclue' => [[['achat', '2024-01-02', '1000', ''], ['achat', '2024-01-03', '500', 'exclue']], ['1000', '100', false]];
        yield 'RG-231 — opération antérieure supprimée' => [[['achat', '2024-01-02', '400', '']], ['400', '40', true]];
        yield 'RG-231 — ratio d\'une division antérieure saisi après coup' => [[['achat', '2024-01-02', '1000', ''], ['division', '2024-02-02', '3', '']], ['3000', '300', true]];
        yield 'RG-231 — division antérieure sans ratio : quantité d\'avant inchangée' => [[['achat', '2024-01-02', '1000', ''], ['division', '2024-02-02', '', '']], ['1000', '100', false]];
        yield 'RG-231 — nombre recalculé arrondi à 6 décimales' => [[['achat', '2024-01-02', '1000.000003', '']], ['1000.000003', '100', true]];
        yield 'RG-231 — quantité d\'avant revenue à celle de la saisie, à 6 décimales près : nombre saisi exact' => [[['achat', '2024-01-02', '3', ''], ['division', '2024-02-02', '333.333333', ''], ['achat', '2024-02-03', '0.000001', '']], ['1000', '100', false]];
        yield 'RG-231 — quantité d\'avant devenue nulle : nombre nul' => [[['achat', '2024-01-02', '10', ''], ['vente', '2024-01-03', '10', '']], ['0', '0', true]];
        yield 'RG-231 — quantité d\'avant devenue négative : nombre négatif' => [[['achat', '2024-01-02', '10', ''], ['vente', '2024-01-03', '30', '']], ['-20', '-2', true]];
        yield 'RG-231 — dividende antérieur : rien à vérifier' => [[['achat', '2024-01-02', '1000', ''], ['dividende', '2024-02-02', '12', '']], ['1000', '100', false]];
    }

    /**
     * @param list<array{string, string, string, string}> $definitions
     * @param array{string, string, bool}                 $attendu
     */
    #[TestDox('RG-231 — Nombre saisi appliqué tel quel, ou recalculé en proportion et à vérifier')]
    #[DataProvider('quantitesDAvant')]
    public function testRG231Proportion(array $definitions, array $attendu): void
    {
        $evenement = $this->evenement($this->nouveau, '2025-03-03');
        $operations = [$evenement];
        foreach ($definitions as [$type, $date, $valeur, $etat]) {
            $operation = match ($type) {
                'achat' => F::achat($this->nouveau, $date, $valeur, '-10'),
                'vente' => F::vente($this->nouveau, $date, $valeur, '10'),
                'dividende' => F::dividende($this->nouveau, $date, $valeur),
                default => F::division($this->nouveau, $date, '' === $valeur ? null : $valeur),
            };
            $operations[] = 'exclue' === $etat ? F::exclue($operation) : $operation;
        }

        $ligne = $this->ligne($operations, [EffetTitres::deLEvenement($evenement, null, F::nombre('1000'), F::nombre('100'))]);

        self::assertSame($attendu, self::applique($ligne->parcours->effets[0]));
        self::assertCount($attendu[2] ? 1 : 0, $ligne->saisiesAVerifier());
    }

    #[TestDox('RG-95 — L\'effet d\'un événement exclu est ignoré comme lui')]
    public function testRG95EffetDUnEvenementExclu(): void
    {
        $evenement = F::exclue($this->evenement($this->nouveau, '2025-03-03'));

        $ligne = $this->ligne([F::achat($this->nouveau, '2025-01-02', '10', '-100'), $evenement], [EffetTitres::deLEvenement($evenement, null, F::nombre('10'), F::nombre('1'))]);

        self::assertSame([], $ligne->parcours->effets);
        self::assertSame(['2025-01-02' => '10'], self::quantites($ligne));
    }

    private function evenement(Ligne $titre, string $date): Operation
    {
        return F::operation($titre, TypeOperation::Fusion, $date, null, null);
    }

    /**
     * @param list<Operation>   $operations
     * @param list<EffetTitres> $effets
     */
    private function ligne(array $operations, array $effets): OperationsLigne
    {
        return new ChainesDeTitres($effets)->operationsLigne($this->nouveau, $operations);
    }

    /**
     * L'ancien titre rattaché au nouveau, sans événement.
     *
     * @param list<Operation> $operations
     */
    private function rattaches(array $operations, string $date, string $avant, string $apres): OperationsLigne
    {
        return $this->ligne($operations, [EffetTitres::rattachement($this->ancien, $this->nouveau, new \DateTimeImmutable($date), F::nombre($avant), F::nombre($apres))]);
    }

    /**
     * @return array<string, string>
     */
    private static function quantites(OperationsLigne $ligne): array
    {
        return array_map(Decimal::compact(...), $ligne->parcours->quantitesParJour());
    }

    /**
     * @return array{string, string, bool}
     */
    private static function applique(EffetApplique $effet): array
    {
        return [Decimal::compact($effet->avant), Decimal::compact($effet->apres), $effet->aVerifier];
    }
}
