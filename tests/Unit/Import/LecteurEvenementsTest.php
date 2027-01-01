<?php

declare(strict_types=1);

namespace App\Tests\Unit\Import;

use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Import\ImportRefuse;
use App\Import\LecteurExportCourtier;
use App\Import\OperationLue;
use App\Tests\Support\ClasseurExport as Classeur;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Lecture des événements en argent et de titres des exports « Opérations sur titres » (données fictives).
 */
final class LecteurEvenementsTest extends TestCase
{
    private const string ISIN = 'FR0000000001';

    private const array EN_ARGENT = [
        'Dividende en espèces' => TypeOperation::Dividende,
        'Réinvestissement de dividendes' => TypeOperation::ReinvestissementDividendes,
        'Dividende optionnel' => TypeOperation::DividendeOptionnel,
        'Dividende en espèces - Contre-passation' => TypeOperation::ContrePassationDividende,
        'Remboursement de prime d\'émission' => TypeOperation::RemboursementPrime,
        'Remboursement de capital' => TypeOperation::RemboursementCapital,
    ];

    private const array DE_TITRES = [
        'Fusion' => TypeOperation::Fusion,
        'Regroupement d\'actions' => TypeOperation::Regroupement,
        'Scission ou distribution de BSA' => TypeOperation::Scission,
        'Scission ou distribution de BSA - Contre-passation' => TypeOperation::ContrePassationScission,
        'Émission d\'actions gratuites' => TypeOperation::ActionsGratuites,
        'Change' => TypeOperation::Change,
        'Place boursière' => TypeOperation::PlaceBoursiere,
    ];

    protected function tearDown(): void
    {
        Classeur::nettoyer();
    }

    #[TestDox('RG-01 — Événements en argent, de titres et division dans un même export, reconnu à ses en-têtes')]
    public function testRG01LesTroisListesDansUnMemeExport(): void
    {
        $evenements = [...array_keys(self::EN_ARGENT), 'Division d\'actions', ...array_keys(self::DE_TITRES)];
        $chemin = Classeur::titres(array_map(static fn (string $e): array => self::ligne($e, 5), $evenements));

        $export = new LecteurExportCourtier()->lire($chemin);

        self::assertSame(TypeImport::OperationsSurTitres, $export->type);
        self::assertSame(
            [...array_values(self::EN_ARGENT), TypeOperation::Division, ...array_values(self::DE_TITRES)],
            array_map(static fn (OperationLue $o): TypeOperation => $o->type, $export->operations),
        );
    }

    #[TestDox('RG-215 — Nom d\'un événement en argent : espaces, insécables, apostrophes droite ou courbe')]
    #[DataProvider('nomsEnArgent')]
    public function testRG215NomReconnu(string $nom, TypeOperation $type): void
    {
        self::assertSame($type, self::lire(self::ligne($nom, 5))->type);
    }

    /**
     * @return iterable<string, array{string, TypeOperation}>
     */
    public static function nomsEnArgent(): iterable
    {
        yield from self::variantes(self::EN_ARGENT);
    }

    #[TestDox('RG-216 — Nom d\'un événement de titres : espaces, insécables, apostrophes droite ou courbe')]
    #[DataProvider('nomsDeTitres')]
    public function testRG216NomReconnu(string $nom, TypeOperation $type): void
    {
        self::assertSame($type, self::lire(self::ligne($nom, 0))->type);
    }

    /**
     * @return iterable<string, array{string, TypeOperation}>
     */
    public static function nomsDeTitres(): iterable
    {
        yield from self::variantes(self::DE_TITRES);
    }

    #[TestDox('RG-215 — Brut vide et montant net renseigné (taxe rendue) : importé au montant net')]
    public function testRG215BrutVide(): void
    {
        $chemin = Classeur::creer([...Classeur::ENTETES_TITRES, 'Montant brut (EUR)'], [[...self::ligne('Remboursement de capital', 7.5), '']]);

        self::assertSame('7.50', new LecteurExportCourtier()->lire($chemin)->operations[0]->montantEur?->value);
    }

    #[TestDox('RG-215 — Un remboursement et sa taxe restent deux opérations, de signes opposés')]
    public function testRG215LignesDistinctes(): void
    {
        $export = new LecteurExportCourtier()->lire(Classeur::titres([
            self::ligne('Remboursement de capital', 50),
            self::ligne('Remboursement de capital', -7.5),
        ]));

        self::assertSame(['50.00', '-7.50'], array_map(static fn (OperationLue $o): ?string => $o->montantEur?->value, $export->operations));
    }

    #[TestDox('RG-06 — Montant signé arrondi au centime, sous les deux noms de la colonne ; 0 reste un flux de 0,00 €')]
    #[DataProvider('montantsEnArgent')]
    public function testRG06MontantEnArgent(float|int|string $montant, string $attendu): void
    {
        foreach ([Classeur::ENTETES_TITRES, Classeur::ENTETES_TITRES_PEA] as $entetes) {
            foreach (array_keys(self::EN_ARGENT) as $evenement) {
                $lue = new LecteurExportCourtier()->lire(Classeur::creer($entetes, [self::ligne($evenement, $montant)]))->operations[0];

                self::assertSame($attendu, $lue->montantEur?->value, $evenement);
            }
        }
    }

    /**
     * @return iterable<string, array{float|int|string, string}>
     */
    public static function montantsEnArgent(): iterable
    {
        yield 'RG-06 — queue binaire 23,699999999999999' => [23.699999999999999, '23.70'];
        yield 'RG-06 — somme à queue binaire' => [0.1 + 0.2, '0.30'];
        yield 'RG-06 — négatif' => [-3.2, '-3.20'];
        yield 'RG-06 — zéro' => [0, '0.00'];
        yield 'RG-06 — texte à virgule' => ['12,345', '12.35'];
    }

    #[TestDox('RG-06 / RG-07 / RG-21 — Division et transfert entrant : montant absent ou illisible, jamais lu')]
    #[DataProvider('montantsNonLus')]
    public function testRG06MontantNonLu(string $montant): void
    {
        self::assertNull(self::lire(self::ligne('Division d\'actions', $montant))->montantEur);

        $transfert = new LecteurExportCourtier()->lire(Classeur::operations([
            Classeur::operation('1', '05/01/2021', 'Alpha', 'ALP:xpar', self::ISIN, 'EUR', 'Transfert entrant', 3, '10.00 EUR', $montant),
        ]))->operations[0];
        self::assertNull($transfert->montantEur);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function montantsNonLus(): iterable
    {
        yield 'RG-06 — vide' => [''];
        yield 'RG-06 — « - »' => ['-'];
        yield 'RG-06 — « abc »' => ['abc'];
    }

    #[TestDox('RG-217 — Événement de titres à 0, vide, « - » ou arrondi nul : sans montant')]
    #[DataProvider('montantsNuls')]
    public function testRG217SansMontant(float|int|string $montant): void
    {
        foreach ([Classeur::ENTETES_TITRES, Classeur::ENTETES_TITRES_PEA] as $entetes) {
            foreach (array_keys(self::DE_TITRES) as $evenement) {
                $lue = new LecteurExportCourtier()->lire(Classeur::creer($entetes, [self::ligne($evenement, $montant)]))->operations[0];

                self::assertNull($lue->montantEur, $evenement);
            }
        }
    }

    /**
     * @return iterable<string, array{float|int|string}>
     */
    public static function montantsNuls(): iterable
    {
        yield 'RG-217 — 0' => [0];
        yield 'RG-217 — 0,00 en texte' => ['0,00'];
        yield 'RG-217 — vide' => [''];
        yield 'RG-217 — « - »' => ['-'];
        yield 'RG-217 — « - » entouré d\'espaces insécables' => ["\u{00A0}-\u{00A0}"];
        yield 'RG-217 — arrondi à 0,00' => [0.004];
        yield 'RG-217 — arrondi à 0,00, négatif' => [-0.004];
    }

    #[TestDox('RG-217 — Événement de titres au montant non nul : montant signé, sous les deux noms de la colonne')]
    #[DataProvider('montantsDeTitres')]
    public function testRG217AvecMontant(float $montant, string $attendu): void
    {
        foreach ([Classeur::ENTETES_TITRES, Classeur::ENTETES_TITRES_PEA] as $entetes) {
            foreach (array_keys(self::DE_TITRES) as $evenement) {
                $lue = new LecteurExportCourtier()->lire(Classeur::creer($entetes, [self::ligne($evenement, $montant)]))->operations[0];

                self::assertSame($attendu, $lue->montantEur?->value, $evenement);
            }
        }
    }

    /**
     * @return iterable<string, array{float, string}>
     */
    public static function montantsDeTitres(): iterable
    {
        yield 'RG-217 — positif' => [4.2, '4.20'];
        yield 'RG-217 — négatif' => [-3.2, '-3.20'];
        yield 'RG-217 — queue binaire' => [23.699999999999999, '23.70'];
    }

    #[TestDox('RG-21 — Événement inconnu ou d\'une autre casse, montant absent ou illisible : fichier refusé avec le motif exact')]
    #[DataProvider('refus')]
    public function testRG21Refus(string $evenement, string $montant, string $motif): void
    {
        $chemin = Classeur::titres([self::ligne('Dividende en espèces', 10), self::ligne($evenement, $montant)]);

        $this->expectException(ImportRefuse::class);
        $this->expectExceptionMessageIs(\sprintf('Import refusé : ligne 3 du fichier, %s. Aucune opération n\'a été importée.', $motif));

        new LecteurExportCourtier()->lire($chemin);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function refus(): iterable
    {
        yield 'RG-21 — « Coupon »' => ['Coupon', '10', 'événement « Coupon » inconnu'];
        yield 'RG-21 — autre casse' => ['fusion', '0', 'événement « fusion » inconnu'];
        yield 'RG-216 / RG-21 — contre-passation d\'actions gratuites, jamais observée' => ['Émission d\'actions gratuites - Contre-passation', '0', 'événement « Émission d\'actions gratuites - Contre-passation » inconnu'];
        yield 'RG-21 — majuscules' => ['DIVIDENDE OPTIONNEL', '1', 'événement « DIVIDENDE OPTIONNEL » inconnu'];

        foreach (array_keys(self::EN_ARGENT) as $evenement) {
            foreach (['vide' => '', '« - »' => '-', '« abc »' => 'abc'] as $cas => $montant) {
                yield \sprintf('RG-21 — %s au montant %s', $evenement, $cas) => [$evenement, $montant, 'montant en euros manquant'];
            }
        }
        foreach (array_keys(self::DE_TITRES) as $evenement) {
            yield \sprintf('RG-21 — %s au montant « abc »', $evenement) => [$evenement, 'abc', 'montant en euros manquant'];
        }
    }

    /**
     * @param array<string, TypeOperation> $noms
     *
     * @return iterable<string, array{string, TypeOperation}>
     */
    private static function variantes(array $noms): iterable
    {
        foreach ($noms as $nom => $type) {
            yield $nom => [$nom, $type];
            yield $nom.' — espaces' => ['  '.$nom.' ', $type];
            yield $nom.' — insécables' => ["\u{00A0}".$nom."\u{202F}", $type];
            if (str_contains($nom, '\'')) {
                yield $nom.' — apostrophe courbe' => [str_replace('\'', '’', $nom), $type];
            }
        }
    }

    /**
     * @return list<mixed>
     */
    private static function ligne(string $evenement, float|int|string $montant): array
    {
        return Classeur::titre('12/06/2025', 'Alpha', 'ALP:xpar', self::ISIN, $evenement, $montant);
    }

    /**
     * @param list<mixed> $ligne
     */
    private static function lire(array $ligne): OperationLue
    {
        return new LecteurExportCourtier()->lire(Classeur::titres([$ligne]))->operations[0];
    }
}
