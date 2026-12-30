<?php

declare(strict_types=1);

namespace App\Tests\Unit\Import;

use App\Import\ExportLu;
use App\Import\ImportRefuse;
use App\Import\LecteurExportCourtier;
use App\Tests\Support\ClasseurExport as Classeur;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Archive Excel abîmée (RG-02) : même résultat que le gestionnaire d'erreurs lève (mode debug) ou non (production).
 */
final class FichierAbimeTest extends TestCase
{
    private const string FEUILLE = 'xl/worksheets/sheet1.xml';

    protected function tearDown(): void
    {
        Classeur::nettoyer();
    }

    /**
     * @param \Closure(): string $fabriquer
     */
    #[TestDox('RG-02 — Fichier Excel abîmé : « Fichier non reconnu »')]
    #[DataProvider('fichiersAbimes')]
    public function testRG02FichierAbimeRefuse(bool $debug, \Closure $fabriquer): void
    {
        $chemin = $fabriquer();

        $resultat = self::lire($chemin, $debug);

        self::assertInstanceOf(ImportRefuse::class, $resultat, 'Le fichier abîmé a été accepté.');
        self::assertSame(ImportRefuse::FICHIER_NON_RECONNU, $resultat->getMessage());
        // Aucun descripteur laissé ouvert : sous Windows, le renommage échouerait. La cause chaînée d'OpenSpout retient le
        // lecteur par sa trace : elle est libérée d'abord.
        unset($resultat);
        gc_collect_cycles();
        self::assertTrue(rename($chemin, $chemin.'.libre'));
        rename($chemin.'.libre', $chemin);
    }

    /**
     * @return iterable<string, array{bool, \Closure(): string}>
     */
    public static function fichiersAbimes(): iterable
    {
        $cas = [
            'somme fausse sur la feuille, montant altéré' => static fn (): string => Classeur::montantAltere(self::valide(), '-1234.56', '-1274.56'),
            'somme fausse sur la feuille compressée' => static fn (): string => Classeur::sommeFaussee(self::valide(), self::FEUILLE),
            'du contenu suit les lignes de la feuille' => static fn (): string => Classeur::sommeFaussee(Classeur::avecEntree(self::valide(), self::FEUILLE, str_replace(
                '</worksheet>',
                str_repeat('<!-- fin de feuille -->', 20_000).'</worksheet>',
                Classeur::contenuEntree(self::valide(), self::FEUILLE),
            )), self::FEUILLE),
            'somme fausse sur les chaînes partagées' => static fn (): string => Classeur::sommeFaussee(self::valide(), 'xl/sharedStrings.xml'),
            'somme fausse sur le classeur' => static fn (): string => Classeur::sommeFaussee(self::valide(), 'xl/workbook.xml'),
            'somme fausse sur les styles' => static fn (): string => Classeur::sommeFaussee(self::valide(), 'xl/styles.xml'),
            'somme fausse sur les types de contenu' => static fn (): string => Classeur::sommeFaussee(self::valide(), '[Content_Types].xml'),
            'somme fausse sur une entrée non lue' => static fn (): string => Classeur::sommeFaussee(Classeur::avecEntree(self::valide(), 'xl/media/image1.png', random_bytes(5_000)), 'xl/media/image1.png'),
            'feuille compressée altérée' => static fn (): string => Classeur::compressionAlteree(self::valide(), self::FEUILLE),
            'chaînes partagées compressées altérées' => static fn (): string => Classeur::compressionAlteree(self::valide(), 'xl/sharedStrings.xml'),
            'entrée non lue, compressée, altérée' => static fn (): string => Classeur::compressionAlteree(self::valide(), 'docProps/app.xml', illisible: true),
            'archive coupée à la moitié' => static fn (): string => Classeur::tronque(self::valide(), 0.5),
            'archive coupée avant la fin' => static fn (): string => Classeur::tronque(self::valide(), 0.99),
            'opération invalide dans un fichier abîmé' => static fn (): string => Classeur::sommeFaussee(Classeur::operations([
                Classeur::operation('1', '05/01/2021', 'Air Liquide SA', 'AI:xpar', 'FR0000120073', 'EUR', 'Coupon', 1, '150.00 EUR', -151.0),
            ]), self::FEUILLE),
            // OpenSpout échoue ici hors de ses propres exceptions (colonnes dans le désordre).
            'référence de cellule altérée' => static fn (): string => Classeur::sommeFaussee(self::colonnesEnDesordre(), self::FEUILLE),
        ];
        foreach ($cas as $nom => $fabriquer) {
            yield $nom.' (debug)' => [true, $fabriquer];
            yield $nom.' (production)' => [false, $fabriquer];
        }
    }

    #[TestDox('RG-02 — La cause chaînée nomme l\'entrée abîmée')]
    public function testRG02CauseChainee(): void
    {
        $resultat = self::lire(Classeur::sommeFaussee(self::valide(), self::FEUILLE), false);

        self::assertInstanceOf(ImportRefuse::class, $resultat);
        self::assertStringContainsString(self::FEUILLE, (string) $resultat->getPrevious()?->getMessage());
    }

    #[TestDox('RG-02 — Lecture interrompue qui ferait perdre la dernière opération, archive intacte au contrôle : refusé')]
    #[DataProvider('modes')]
    public function testRG02LectureInterrompue(bool $debug): void
    {
        $resultat = self::lire(self::lectureInterrompue('Acheter'), $debug);

        self::assertInstanceOf(ImportRefuse::class, $resultat, 'Le fichier abîmé a été accepté.');
        self::assertSame(ImportRefuse::FICHIER_NON_RECONNU, $resultat->getMessage());
        // L'archive passe le contrôle d'intégrité : seule l'erreur reçue pendant la lecture motive le refus.
        self::assertStringContainsString('Zip stream error', (string) $resultat->getPrevious()?->getMessage());
    }

    #[TestDox('RG-02 — Lecture interrompue et opération invalide : « Fichier non reconnu », pas le motif de la ligne')]
    #[DataProvider('modes')]
    public function testRG02LectureInterrompueEtOperationInvalide(bool $debug): void
    {
        $resultat = self::lire(self::lectureInterrompue('Achetez'), $debug);

        self::assertInstanceOf(ImportRefuse::class, $resultat);
        self::assertSame(ImportRefuse::FICHIER_NON_RECONNU, $resultat->getMessage());
    }

    #[TestDox('RG-02 — Tailles annoncées au-delà de ce que peut contenir un fichier de 2 Mo : refusé sans lire l\'entrée')]
    #[DataProvider('modes')]
    public function testRG02TaillesAnnonceesDemesurees(bool $debug): void
    {
        $resultat = self::lire(self::tailleAnnonceeDemesuree(), $debug);

        self::assertInstanceOf(ImportRefuse::class, $resultat);
        self::assertSame(ImportRefuse::FICHIER_NON_RECONNU, $resultat->getMessage());
        self::assertStringContainsString('démesurées', (string) $resultat->getPrevious()?->getMessage());
    }

    #[TestDox('RG-02 — Archive intacte : une erreur de lecture étrangère à l\'archive reste visible, sans être changée en refus')]
    public function testRG02ErreurDUneArchiveIntacteRestantVisible(): void
    {
        $chemin = self::colonnesEnDesordre();

        $this->expectException(\InvalidArgumentException::class);

        new LecteurExportCourtier()->lire($chemin);
    }

    #[TestDox('RG-20 — Plus de 10 000 lignes ou plus de 2 Mo : ce message garde la priorité sur un fichier abîmé')]
    #[DataProvider('modes')]
    public function testRG20PrioriteSurFichierAbime(bool $debug): void
    {
        // Assez au-delà de la limite : OpenSpout perd les dernières lignes d'une entrée à la somme fausse.
        $lignes = array_fill(0, 10_500, self::ligne('1'));
        $tropLong = Classeur::sommeFaussee(Classeur::operations($lignes), self::FEUILLE);
        $tropGros = Classeur::sommeFaussee(Classeur::aLaTaille(self::valide(), 2_097_153), self::FEUILLE);

        foreach ([$tropLong, $tropGros] as $chemin) {
            $resultat = self::lire($chemin, $debug);

            self::assertInstanceOf(ImportRefuse::class, $resultat);
            self::assertSame(ImportRefuse::FICHIER_TROP_VOLUMINEUX, $resultat->getMessage());
        }
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function modes(): iterable
    {
        yield 'debug' => [true];
        yield 'production' => [false];
    }

    /**
     * @param \Closure(): string $fabriquer
     */
    #[TestDox('RG-02 — Fichier valide, quelle que soit la façon dont son archive est écrite : accepté')]
    #[DataProvider('fichiersValides')]
    public function testRG02FichierValideAccepte(\Closure $fabriquer): void
    {
        foreach ([true, false] as $debug) {
            $resultat = self::lire($fabriquer(), $debug);

            self::assertInstanceOf(ExportLu::class, $resultat);
            self::assertSame('-1234.56', $resultat->operations[0]->montantEur?->value);
        }
    }

    /**
     * @return iterable<string, array{\Closure(): string}>
     */
    public static function fichiersValides(): iterable
    {
        $ajouts = ['xl/media/' => '', 'xl/media/image1.png' => str_repeat('image', 100_000), 'docProps/vide.bin' => ''];

        yield 'tel qu\'écrit' => [static fn (): string => self::valide()];
        yield 'descripteur de données après chaque entrée' => [static fn (): string => Classeur::reecrire(self::valide(), descripteur: true)];
        yield 'entrées non compressées' => [static fn (): string => Classeur::reecrire(self::valide(), compresse: false)];
        yield 'dossier, entrée vide et image non lue' => [static fn (): string => Classeur::reecrire(self::valide(), ajouts: $ajouts)];
        yield 'ZIP64' => [static fn (): string => Classeur::reecrire(self::valide(), zip64: true)];
        yield 'ZIP64 avec descripteur de données' => [static fn (): string => Classeur::reecrire(self::valide(), descripteur: true, zip64: true)];
        yield 'entrée compressée en bzip2' => [static fn (): string => Classeur::avecEntree(self::valide(), 'docProps/b.bin', str_repeat('abc', 10_000), \ZipArchive::CM_BZIP2)];
    }

    /**
     * 50 opérations, la première du type donné ; la taille compressée annoncée pour la feuille est majorée : la lecture
     * d'OpenSpout s'arrête avant la dernière ligne.
     */
    private static function lectureInterrompue(string $type): string
    {
        $lignes = array_map(static fn (int $i): array => self::ligne((string) $i, 1 === $i ? $type : 'Acheter'), range(1, 50));

        return Classeur::tailleCompresseeFaussee(Classeur::operations($lignes), self::FEUILLE, 3_000);
    }

    /**
     * Deux cellules de la ligne 2 passent au-delà des colonnes annoncées, à rebours : archive intacte, mais OpenSpout ne
     * sait pas la lire.
     */
    private static function colonnesEnDesordre(): string
    {
        $valide = self::valide();

        return Classeur::avecEntree($valide, self::FEUILLE, str_replace(['r="A2"', 'r="B2"'], ['r="Z2"', 'r="Y2"'], Classeur::contenuEntree($valide, self::FEUILLE)));
    }

    /**
     * Lit le fichier sous un gestionnaire d'erreurs qui lève, comme celui de Symfony en mode debug, ou qui se tait.
     */
    private static function lire(string $chemin, bool $debug): ExportLu|ImportRefuse|\ErrorException
    {
        set_error_handler(static function (int $niveau, string $message, string $fichier, int $ligne) use ($debug): bool {
            // Les silences « @ » des bibliothèques restent silencieux, comme dans l'application.
            if ($debug && 0 !== (error_reporting() & $niveau)) {
                throw new \ErrorException($message, 0, $niveau, $fichier, $ligne);
            }

            return true;
        });
        // PHPUnit retire les avertissements de « error_reporting » pendant un test : sans les rétablir, rien ne lèverait.
        $niveaux = error_reporting(\E_ALL);
        try {
            return new LecteurExportCourtier()->lire($chemin);
        } catch (ImportRefuse|\ErrorException $exception) {
            return $exception;
        } finally {
            error_reporting($niveaux);
            restore_error_handler();
        }
    }

    private static function valide(): string
    {
        return Classeur::creer(Classeur::ENTETES_OPERATIONS, [self::ligne('1')], chainesPartagees: true);
    }

    /**
     * @return list<mixed>
     */
    private static function ligne(string $id, string $type = 'Acheter'): array
    {
        return Classeur::operation($id, '05/01/2021', 'Air Liquide SA', 'AI:xpar', 'FR0000120073', 'EUR', $type, 1, '150.00 EUR', -1234.56);
    }

    /**
     * Une entrée non lue annonce 3 Go décompressés.
     */
    private static function tailleAnnonceeDemesuree(): string
    {
        $contenu = str_repeat('x', 1_234);
        $chemin = Classeur::avecEntree(self::valide(), 'docProps/b.bin', $contenu);
        $octets = (string) file_get_contents($chemin);
        $position = strrpos($octets, pack('V', crc32($contenu)));
        \assert(false !== $position);
        // Dans le répertoire central, la taille décompressée suit la somme et la taille compressée.
        $octets = substr_replace($octets, pack('V', 3_000_000_000), $position + 8, 4);

        return Classeur::fichierBrut($octets, '.xlsx');
    }
}
