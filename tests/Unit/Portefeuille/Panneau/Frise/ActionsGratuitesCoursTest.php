<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Panneau\Frise;

use App\Cours\DivisionPubliee;
use App\Entity\ActionsRecues;
use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Panneau\Frise\FriseLigne;
use App\Portefeuille\Panneau\Frise\TypeCourbeAbsente;
use App\Portefeuille\Panneau\Frise\ValeurDeLaLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Titres\ChainesDeTitres;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Actions gratuites comparées aux divisions des cours en ligne (RG-269), données inventées : 80 Gamma achetées le 01/06/2023, cotées 10 €.
 * La frise et le message de l'accueil (RG-249) sont vérifiés ensemble : ils doivent donner le même résultat.
 */
final class ActionsGratuitesCoursTest extends TestCase
{
    private const string AUJOURDHUI = '2023-07-31';

    private Ligne $gamma;

    protected function setUp(): void
    {
        $this->gamma = F::ligne('Gamma', 'DE0000000003');
    }

    #[TestDox('RG-269 — Émission publiée comme une division : 1 704,00 € les 12 et 13/06, 1 700,00 € le 14/06, rien de signalé (scénario)')]
    public function testRG269EmissionPubliee(): void
    {
        [$frise, $accueil] = $this->tracer(['2023-06-14' => '90'], [self::division('2023-06-12', '2.13')]);

        $valeurs = self::valeurs($frise);
        self::assertSame([170400, 170400, 170000], [$valeurs['2023-06-12'], $valeurs['2023-06-13'], $valeurs['2023-06-14']]);
        self::assertNull($frise->texteDivisionNonSuivie());
        self::assertNull($accueil);
    }

    #[TestDox('RG-269 — Émission non publiée : courbe tracée, sans message sur une division (scénario)')]
    public function testRG269EmissionNonPubliee(): void
    {
        [$frise, $accueil] = $this->tracer(['2023-06-14' => '90'], []);

        self::assertSame(170000, self::valeurs($frise)['2023-06-14']);
        self::assertNull($frise->courbeLigneAbsente);
        self::assertNull($frise->texteDivisionNonSuivie());
        self::assertNull($accueil);
    }

    /**
     * Ratios publiés et dates autour d'une émission de 90 actions saisie le 12/06/2023 pour 80 détenues.
     *
     * @return iterable<string, array{string, string, bool}>
     */
    public static function concordances(): iterable
    {
        yield 'ratio exact à 4 décimales' => ['2023-06-12', '2.1250', true];
        yield 'ratio arrondi à 4 décimales' => ['2023-06-12', '2.1262', true];
        yield 'division datée 4 jours avant' => ['2023-06-08', '2.13', true];
        yield 'écart de 7 jours avant' => ['2023-06-05', '2.13', true];
        yield 'écart de 8 jours avant' => ['2023-06-04', '2.13', false];
        yield 'écart de 7 jours après' => ['2023-06-19', '2.13', true];
        yield 'écart de 8 jours après' => ['2023-06-20', '2.13', false];
        yield 'moins d\'une action de plus (rompus)' => ['2023-06-12', '2.137', true];
        yield 'une action de plus exactement' => ['2023-06-12', '2.1375', false];
        yield 'une action de moins exactement' => ['2023-06-12', '2.1125', false];
        yield 'erreur de saisie' => ['2023-06-12', '3', false];
    }

    #[DataProvider('concordances')]
    #[TestDox('RG-269 / RG-189 — Concordance à 7 jours près et à moins d\'une action ; sinon division signalée, courbe tracée')]
    public function testRG269Concordance(string $jour, string $ratio, bool $concorde): void
    {
        [$frise, $accueil] = $this->tracer(['2023-06-12' => '90'], [self::division($jour, $ratio)]);

        self::assertNull($frise->courbeLigneAbsente);
        self::assertSame($concorde ? null : $jour, $accueil?->format('Y-m-d'));
        self::assertEquals($accueil, $frise->divisionNonSuivie);
    }

    #[TestDox('RG-269 — Division publiée après l\'événement : cours divisé par le ratio entre les deux dates')]
    public function testRG269PublicationPosterieure(): void
    {
        [$frise] = $this->tracer(['2023-06-12' => '90'], [self::division('2023-06-16', '2.125')]);

        $valeurs = self::valeurs($frise);
        // 170 actions × 10 € ÷ 2,125 jusqu'au 15/06, puis 170 × 10 €.
        self::assertSame([80000, 170000], [$valeurs['2023-06-12'], $valeurs['2023-06-16']]);
    }

    #[TestDox('RG-269 — Saisies de deux lignes du même jour : additionnées avant la comparaison')]
    public function testRG269DeuxSaisiesLeMemeJour(): void
    {
        [$frise, $accueil] = $this->tracer(['2023-06-12' => '50', '2023-06-12#2' => '40'], [self::division('2023-06-12', '2.125')]);

        self::assertNull($frise->texteDivisionNonSuivie());
        self::assertNull($accueil);
    }

    #[TestDox('RG-269 — Plusieurs émissions : chacune comparée à la quantité de sa veille')]
    public function testRG269PlusieursEmissions(): void
    {
        // 80 puis 170, puis 204.
        [$frise, $accueil] = $this->tracer(['2023-06-12' => '90', '2023-07-03' => '34'], [self::division('2023-06-12', '2.125'), self::division('2023-07-03', '1.2')]);

        self::assertNull($frise->texteDivisionNonSuivie());
        self::assertNull($accueil);
    }

    #[TestDox('RG-269 — Achat ou vente le jour de l\'événement : sans effet sur la comparaison')]
    public function testRG269OperationsDuJour(): void
    {
        foreach (['achat', 'vente'] as $operation) {
            [, $accueil] = $this->tracer(['2023-06-12' => '90'], [self::division('2023-06-12', '2.125')], [
                'achat' === $operation
                    ? F::achat($this->gamma, '2023-06-12', '40', '-400')
                    : F::vente($this->gamma, '2023-06-12', '40', '400'),
            ]);

            self::assertNull($accueil, $operation);
        }
    }

    #[TestDox('RG-269 / RG-267 — Vente et achat à 0,00 € de même quantité quelques jours avant : même résultat')]
    public function testRG269TransfertEntreComptes(): void
    {
        [$frise, $accueil] = $this->tracer(['2023-06-12' => '90'], [self::division('2023-06-08', '2.13')], [
            F::vente($this->gamma, '2023-06-07', '80', '0'),
            F::achat($this->gamma, '2023-06-07', '80', '0'),
        ]);

        self::assertNull($frise->texteDivisionNonSuivie());
        self::assertNull($accueil);
    }

    /**
     * Division du courtier de ratio 2 le 08/06 (160 actions), puis 10 actions gratuites le 12/06 : ratio attendu 1,0625.
     *
     * @return iterable<string, array{list<array{string, string}>, ?string}>
     */
    public static function divisionDuCourtier(): iterable
    {
        yield 'deux divisions publiées, chacune sert une fois' => [[['2023-06-08', '2'], ['2023-06-12', '1.0625']], null];
        yield 'seule celle du courtier est publiée' => [[['2023-06-08', '2']], null];
        yield 'deux publications du même ratio : la seconde reste signalée' => [[['2023-06-08', '2'], ['2023-06-12', '2']], '2023-06-12'];
    }

    /**
     * @param list<array{string, string}> $publiees
     */
    #[DataProvider('divisionDuCourtier')]
    #[TestDox('RG-269 — Ligne ayant aussi une division du courtier à proximité')]
    public function testRG269AvecUneDivisionDuCourtier(array $publiees, ?string $signalee): void
    {
        [$frise, $accueil] = $this->tracer(
            ['2023-06-12' => '10'],
            array_map(static fn (array $d): DivisionPubliee => self::division($d[0], $d[1]), $publiees),
            [F::division($this->gamma, '2023-06-08', '2')],
        );

        self::assertNull($frise->courbeLigneAbsente);
        self::assertSame($signalee, $accueil?->format('Y-m-d'));
        self::assertSame(null === $signalee, null === $frise->divisionNonSuivie);
    }

    #[TestDox('RG-269 — Une publication concordant avec la division du courtier et avec l\'émission : la plus proche en date d\'abord')]
    public function testRG269LaPlusProcheDAbord(): void
    {
        // 80 doublées le 05/06 (160), puis 160 reçues le 12/06 : la publication du 11/06 sert à l'émission, la division reste introuvable.
        [$frise] = $this->tracer(['2023-06-12' => '160'], [self::division('2023-06-11', '2')], [F::division($this->gamma, '2023-06-05', '2')]);

        self::assertSame(TypeCourbeAbsente::Division, $frise->courbeLigneAbsente?->type);
    }

    #[TestDox('RG-269 / RG-188 — Division du courtier introuvable : valeur non tracée, actions gratuites ou non')]
    public function testRG269DivisionDuCourtierIntrouvable(): void
    {
        foreach ([[], [self::division('2023-06-12', '1.0625')]] as $publiees) {
            [$frise, $accueil] = $this->tracer(['2023-06-12' => '10'], $publiees, [F::division($this->gamma, '2023-06-08', '2')]);

            self::assertSame(TypeCourbeAbsente::Division, $frise->courbeLigneAbsente?->type);
            self::assertNull($accueil);
        }
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function sansSaisie(): iterable
    {
        yield 'en attente' => [false];
        yield 'marqué comme traité' => [true];
    }

    #[DataProvider('sansSaisie')]
    #[TestDox('RG-269 / RG-189 — Événement sans saisie : la division publiée reste signalée sur la frise')]
    public function testRG269SansSaisie(bool $traite): void
    {
        $evenement = F::operation($this->gamma, TypeOperation::ActionsGratuites, '2023-06-12', null, null);
        F::traite($evenement, $traite);

        [$frise] = $this->tracer([], [self::division('2023-06-12', '2.125')], [$evenement]);

        self::assertSame('2023-06-12', $frise->divisionNonSuivie?->format('Y-m-d'));
    }

    #[TestDox('RG-269 / RG-188 — Événement postérieur au dernier cours conservé : la division publiée concorde quand même')]
    public function testRG269ApresLeDernierCours(): void
    {
        [$frise, $accueil] = $this->tracer(['2023-06-14' => '90'], [self::division('2023-06-12', '2.125')], dernierCours: '2023-06-13');

        self::assertNull($frise->courbeLigneAbsente);
        self::assertNull($frise->divisionNonSuivie);
        self::assertNull($accueil);
    }

    #[TestDox('RG-269 / RG-236 — Ligne avec un ancien titre : valeur non tracée, aucun message sur la division')]
    public function testRG269AncienTitre(): void
    {
        $ancien = F::ligne('Gamma ancien', 'FR0000000009');
        $gratuites = new ActionsRecues(F::operation($ancien, TypeOperation::ActionsGratuites, '2023-06-12', null, null), $ancien, F::nombre('90'));
        $chaines = new ChainesDeTitres(
            [EffetTitres::rattachement($ancien, $this->gamma, new \DateTimeImmutable('2023-07-03'), F::nombre('170'), F::nombre('170'))],
            [$gratuites],
        );
        $ligne = $chaines->operationsLigne($this->gamma, [F::achat($ancien, '2023-06-01', '80', '-800'), $gratuites->operation]);

        [$frise, $accueil] = $this->frise($ligne, [self::division('2023-06-12', '2.125')], '2023-07-28');

        self::assertSame(TypeCourbeAbsente::AncienTitre, $frise->courbeLigneAbsente?->type);
        self::assertNull($frise->divisionNonSuivie);
        self::assertNull($accueil);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function ratiosQuelconques(): iterable
    {
        yield 'ratio 10' => ['10'];
        yield 'ratio 0,5' => ['0.5'];
    }

    #[DataProvider('ratiosQuelconques')]
    #[TestDox('RG-269 — Aucune action détenue la veille et moins d\'une action reçue : concorde avec toute division publiée à 7 jours près')]
    public function testRG269RienLaVeilleEtMoinsDUneAction(string $ratio): void
    {
        [$frise, $accueil] = $this->tracer(['2023-06-12' => '0.5'], [self::division('2023-06-12', $ratio)], [
            F::vente($this->gamma, '2023-06-07', '80', '800'),
        ]);

        self::assertNull($frise->courbeLigneAbsente);
        self::assertNull($frise->divisionNonSuivie);
        self::assertNull($accueil);
    }

    /**
     * 80 détenues la veille, division du courtier de ratio 2 et 10 actions gratuites le 12/06 : 170 détenues au soir.
     *
     * @return iterable<string, array{string, ?string}>
     */
    public static function divisionLeJourDeLEmission(): iterable
    {
        yield 'ratio de la quantité de la veille (90 pour 80) : concorde' => ['1.125', null];
        yield 'ratio de la quantité après la division (170 pour 160) : signalée' => ['1.0625', '2023-06-13'];
    }

    #[DataProvider('divisionLeJourDeLEmission')]
    #[TestDox('RG-269 — Division du courtier le jour même de l\'émission : comparaison faite sur la quantité de la veille')]
    public function testRG269DivisionDuCourtierLeJourMeme(string $ratio, ?string $signalee): void
    {
        [$frise, $accueil] = $this->tracer(
            ['2023-06-12' => '10'],
            [self::division('2023-06-12', '2'), self::division('2023-06-13', $ratio)],
            [F::division($this->gamma, '2023-06-12', '2')],
        );

        self::assertNull($frise->courbeLigneAbsente);
        self::assertSame($signalee, $accueil?->format('Y-m-d'));
        self::assertEquals($accueil, $frise->divisionNonSuivie);
    }

    /**
     * @param array<string, string> $recues   nombre reçu par jour ; un suffixe « #2 » désigne une seconde ligne du même jour
     * @param list<DivisionPubliee> $publiees
     * @param list<Operation>       $autres
     *
     * @return array{FriseLigne, ?\DateTimeImmutable} la frise et la date du message de l'accueil
     */
    private function tracer(array $recues, array $publiees, array $autres = [], string $dernierCours = '2023-07-28'): array
    {
        $receptions = [];
        foreach ($recues as $jour => $nombre) {
            $evenement = F::operation($this->gamma, TypeOperation::ActionsGratuites, substr($jour, 0, 10), null, null);
            $receptions[] = new ActionsRecues($evenement, $this->gamma, F::nombre($nombre));
        }
        $operations = [
            F::achat($this->gamma, '2023-06-01', '80', '-800'),
            ...$autres,
            ...array_map(static fn (ActionsRecues $r): Operation => $r->operation, $receptions),
        ];
        usort($operations, static fn (Operation $a, Operation $b): int => $a->date <=> $b->date);

        return $this->frise(new ChainesDeTitres([], $receptions)->operationsLigne($this->gamma, $operations), $publiees, $dernierCours);
    }

    /**
     * @param list<DivisionPubliee> $publiees
     *
     * @return array{FriseLigne, ?\DateTimeImmutable}
     */
    private function frise(OperationsLigne $ligne, array $publiees, string $dernierCours): array
    {
        $cours = [];
        for ($jour = new \DateTimeImmutable('2023-06-01'); $jour->format('Y-m-d') <= $dernierCours; $jour = $jour->modify('+1 day')) {
            $cours[$jour->format('Y-m-d')] = '10';
        }
        $historique = F::coursDeLaLigne($cours, 'EUR', divisions: $publiees);
        $aujourdhui = new \DateTimeImmutable(self::AUJOURDHUI);
        $performance = CalculPerformance::ligne($this->gamma, $ligne);

        return [
            FriseLigne::calculer($performance, $ligne, F::serieCw8(['2000-01-03' => '100']), $aujourdhui, $historique),
            ValeurDeLaLigne::divisionNonSuivie($performance, $ligne, $historique, $aujourdhui),
        ];
    }

    private static function division(string $jour, string $ratio): DivisionPubliee
    {
        return new DivisionPubliee($jour, F::nombre($ratio), F::nombre('1'));
    }

    /**
     * @return array<string, int|null> valeur de la ligne en centimes par jour « AAAA-MM-JJ »
     */
    private static function valeurs(FriseLigne $frise): array
    {
        $courbe = $frise->donnees()['ligne'];
        self::assertNotNull($courbe);

        $valeurs = [];
        foreach ($courbe['j'] as $indice => $jour) {
            $valeurs[new \DateTimeImmutable('@'.($jour * 86_400))->format('Y-m-d')] = $courbe['c'][$indice];
        }

        return $valeurs;
    }
}
