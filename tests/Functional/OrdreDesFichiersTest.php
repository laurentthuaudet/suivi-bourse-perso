<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\JeuDEssai as Jeu;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Ordre de traitement des fichiers d'un envoi (RG-54) et équivalence avec des imports successifs (RG-04, RG-05, RG-36, RG-39, RG-40).
 */
final class OrdreDesFichiersTest extends TestFonctionnel
{
    // RG-54 — Scénarios

    #[DataProvider('ordresDEnvoi')]
    #[TestDox('RG-54 — Opération présente dans deux fichiers : enregistrée une seule fois, dans l\'import « 2024.xlsx », ignorée dans « 2025.xlsx » (scénario)')]
    public function testRG54OperationDansDeuxFichiers(bool $inverse): void
    {
        $f2024 = Classeur::operations([self::achat('X1', '01/06/2024', 10), self::achat('X2', '20/12/2024', 20)]);
        $f2025 = Classeur::operations([self::achat('X2', '20/12/2024', 20), self::achat('Y1', '15/12/2025', 30)]);

        $crawler = $this->envoyer(['2025.xlsx' => $f2025, '2024.xlsx' => $f2024], $inverse);

        self::assertSame(['2 fichiers importés : 3 opération(s) importée(s), 1 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame([['2024.xlsx', 2, 0], ['2025.xlsx', 1, 1]], $this->imports());
        self::assertSame('2024.xlsx', $this->importDe('X2'));
    }

    #[DataProvider('ordresDEnvoi')]
    #[TestDox('RG-54 — Même opération la plus récente : toutes les opérations dans « historique.xlsx », celles de « annee.xlsx » ignorées (scénario, Q3)')]
    public function testRG54MemeOperationLaPlusRecente(bool $inverse): void
    {
        $commun = [self::achat('A1', '10/01/2025', 10), self::achat('A2', '15/12/2025', 20)];
        $annee = Classeur::operations($commun);
        $historique = Classeur::operations([self::achat('H0', '05/01/2021', 5), ...$commun]);

        $this->envoyer(['annee.xlsx' => $annee, 'historique.xlsx' => $historique], $inverse);

        self::assertSame([['historique.xlsx', 3, 0], ['annee.xlsx', 0, 2]], $this->imports());
        self::assertSame('historique.xlsx', $this->importDe('A1'));
        self::assertSame('historique.xlsx', $this->importDe('A2'));
    }

    // RG-54 — Cas limites, chacun dans les deux ordres d'envoi

    /**
     * @return iterable<string, array{bool}>
     */
    public static function ordresDEnvoi(): iterable
    {
        yield 'envoi dans l\'ordre' => [false];
        yield 'envoi inversé' => [true];
    }

    #[DataProvider('ordresDEnvoi')]
    #[TestDox('RG-54 — Même fichier sous deux noms : le premier par nom crée les opérations, le second est un import à 0 opération importée')]
    public function testRG54MemeFichierSousDeuxNoms(bool $inverse): void
    {
        $fichier = Classeur::operations(Jeu::operations());

        $crawler = $this->envoyer(['b.xlsx' => $fichier, 'a.xlsx' => $fichier], $inverse);

        self::assertSame(['2 fichiers importés : 9 opération(s) importée(s), 9 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame([['a.xlsx', 9, 0], ['b.xlsx', 0, 9]], $this->imports());
    }

    #[DataProvider('ordresDEnvoi')]
    #[TestDox('RG-54 — Opération de même ID dans deux fichiers avec des montants différents : une seule enregistrée, avec les valeurs du premier fichier traité')]
    public function testRG54MemeIdMontantsDifferents(bool $inverse): void
    {
        $premier = Classeur::operations([self::achat('D1', '01/01/2024', 100)]);
        $second = Classeur::operations([self::achat('D1', '01/01/2024', 200), self::achat('Z1', '01/01/2025', 5)]);

        $this->envoyer(['p.xlsx' => $premier, 'q.xlsx' => $second], $inverse);

        self::assertSame(['-100.00'], $this->montants('D1'));
        self::assertSame('p.xlsx', $this->importDe('D1'));
    }

    /**
     * @return iterable<string, array{bool, bool}>
     */
    public static function dividendes(): iterable
    {
        foreach ([false, true] as $inverse) {
            $envoi = $inverse ? 'envoi inversé' : 'envoi dans l\'ordre';
            yield 'le fichier à un dividende traité en premier, '.$envoi => [true, $inverse];
            yield 'le fichier à deux dividendes traité en premier, '.$envoi => [false, $inverse];
        }
    }

    #[DataProvider('dividendes')]
    #[TestDox('RG-54, RG-04 — Dividende présent une fois dans un fichier et deux fois à l\'identique dans l\'autre, traités dans un ordre puis dans l\'autre : deux dividendes au total')]
    public function testRG54DividendeUneFoisPuisDeuxFois(bool $unEnPremier, bool $inverse): void
    {
        $dividende = Classeur::titre('10/05/2022', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'Dividende en espèces', 100.8);
        // Mêmes dates : l'ordre de traitement est celui des noms.
        $noms = $unEnPremier ? ['un' => 'a-un.xlsx', 'deux' => 'b-deux.xlsx'] : ['un' => 'b-un.xlsx', 'deux' => 'a-deux.xlsx'];

        $crawler = $this->envoyer([$noms['un'] => Classeur::titres([$dividende]), $noms['deux'] => Classeur::titres([$dividende, $dividende])], $inverse);

        self::assertSame(['2 fichiers importés : 2 opération(s) importée(s), 1 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame(2, $this->nombreOperations());
        self::assertSame(
            $unEnPremier ? [[$noms['un'], 1, 0], [$noms['deux'], 1, 1]] : [[$noms['deux'], 2, 0], [$noms['un'], 0, 1]],
            $this->imports(),
        );
    }

    #[DataProvider('ordresDEnvoi')]
    #[TestDox('RG-54 — Fichier sans opération (en-têtes seuls) : accepté, traité en premier')]
    public function testRG54FichierSansOperation(bool $inverse): void
    {
        $vide = Classeur::operations([]);
        $plein = Classeur::operations([self::achat('E1', '01/01/2020', 10)]);

        $crawler = $this->envoyer(['a-plein.xlsx' => $plein, 'z-vide.xlsx' => $vide], $inverse);

        self::assertSame(['2 fichiers importés : 1 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame([['z-vide.xlsx', 0, 0], ['a-plein.xlsx', 1, 0]], $this->imports());
    }

    #[DataProvider('ordresDEnvoi')]
    #[TestDox('RG-54 — Même date la plus récente : le fichier dont la première opération est la plus ancienne d\'abord')]
    public function testRG54MemeDateLaPlusRecente(bool $inverse): void
    {
        $court = Classeur::operations([self::achat('F1', '01/06/2024', 10), self::achat('F2', '15/12/2024', 10)]);
        $long = Classeur::operations([self::achat('F0', '01/01/2022', 10), self::achat('F3', '15/12/2024', 10)]);

        $this->envoyer(['a-court.xlsx' => $court, 'b-long.xlsx' => $long], $inverse);

        self::assertSame(['b-long.xlsx', 'a-court.xlsx'], array_column($this->imports(), 0));
    }

    #[DataProvider('ordresDEnvoi')]
    #[TestDox('RG-54 — Mêmes dates la plus récente et la plus ancienne : ordre alphabétique des noms, sans tenir compte des majuscules')]
    public function testRG54MemesDatesOrdreAlphabetique(bool $inverse): void
    {
        $this->envoyer([
            'b.xlsx' => Classeur::operations([self::achat('G1', '01/01/2024', 10)]),
            'A.xlsx' => Classeur::operations([self::achat('G2', '01/01/2024', 10)]),
            'c.xlsx' => Classeur::operations([self::achat('G3', '01/01/2024', 10)]),
        ], $inverse);

        self::assertSame(['A.xlsx', 'b.xlsx', 'c.xlsx'], array_column($this->imports(), 0));
    }

    #[TestDox('RG-54 — Mêmes dates et même nom, contenus différents : ordre tiré du contenu, jamais de l\'ordre reçu, même résultat dans les deux ordres d\'envoi')]
    public function testRG54MemesDatesMemeNom(): void
    {
        $premier = Classeur::operations([self::achat('H1', '01/01/2024', 10)]);
        $second = Classeur::operations([self::achat('H1', '01/01/2024', 20)]);

        $this->envoyerSousLeNom([['meme.xlsx', $premier], ['meme.xlsx', $second]]);
        $etat = $this->etat();
        $this->vider();
        $this->envoyerSousLeNom([['meme.xlsx', $second], ['meme.xlsx', $premier]]);

        self::assertSame($etat, $this->etat());
    }

    #[DataProvider('ordresDEnvoi')]
    #[TestDox('RG-54, RG-36, RG-40 — Ligne dont le nom est à remplacer, présente dans deux fichiers : le premier traité remplace nom et symbole, le second suit RG-40')]
    public function testRG54NomAUnRemplacerDansDeuxFichiers(bool $inverse): void
    {
        $this->ligneConservee();

        $this->envoyer([
            'plus-recent.xlsx' => Classeur::operations([self::achatNomme('c2', '10/01/2022', 'N22', 'S22')]),
            'plus-ancien.xlsx' => Classeur::operations([self::achatNomme('c1', '10/01/2020', 'N20', 'S20')]),
        ], $inverse);

        self::assertSame(['N22', 'S22'], $this->nomEtSymbole());
    }

    #[DataProvider('ordresDEnvoi')]
    #[TestDox('RG-54, RG-36, RG-39, RG-40 — Premier fichier traité de 2022 sans symbole, second de 2020 avec « S20 » : nom de 2022, ancien symbole conservé')]
    public function testRG54PremierSansSymboleSecondPlusAncien(bool $inverse): void
    {
        $this->ligneConservee();

        // Le second est traité après le premier parce qu'il contient aussi une opération de 2026 sur un autre titre.
        $this->envoyer([
            'premier.xlsx' => Classeur::operations([self::achatNomme('c2', '10/01/2022', 'N22', '')]),
            'second.xlsx' => Classeur::operations([self::achatNomme('c1', '10/01/2020', 'N20', 'S20'), Classeur::operation('c3', '10/01/2026', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Acheter', 1, '10.00 EUR', -10)]),
        ], $inverse);

        self::assertSame(['premier.xlsx', 'second.xlsx'], \array_slice(array_column($this->imports(), 0), -2));
        self::assertSame(['N22', 'SYMA'], $this->nomEtSymbole());
    }

    #[DataProvider('ordresDEnvoi')]
    #[TestDox('RG-54, RG-36, RG-39, RG-40 — Premier fichier traité de 2020 avec « S20 », second de 2022 sans symbole : nom de 2022, symbole « S20 »')]
    public function testRG54PremierAvecSymboleSecondPlusRecent(bool $inverse): void
    {
        $this->ligneConservee();

        $this->envoyer([
            'premier.xlsx' => Classeur::operations([self::achatNomme('c1', '10/01/2020', 'N20', 'S20')]),
            'second.xlsx' => Classeur::operations([self::achatNomme('c2', '10/01/2022', 'N22', '')]),
        ], $inverse);

        self::assertSame(['premier.xlsx', 'second.xlsx'], \array_slice(array_column($this->imports(), 0), -2));
        self::assertSame(['N22', 'S20'], $this->nomEtSymbole());
    }

    #[DataProvider('ordresDEnvoi')]
    #[TestDox('RG-54, RG-30, RG-34 — Page « Imports » : le dernier fichier traité est affiché en premier et compte comme le plus récent, même à la même seconde')]
    public function testRG54PageImports(bool $inverse): void
    {
        $f2024 = Classeur::operations([self::achat('X1', '01/06/2024', 10), self::achat('X2', '20/12/2024', 20)]);
        $f2025 = Classeur::operations([self::achat('X2', '20/12/2024', 20), self::achat('Y1', '15/12/2025', 30)]);
        $this->envoyer(['2025.xlsx' => $f2025, '2024.xlsx' => $f2024], $inverse);

        $liste = $this->client->request('GET', '/imports')->filter('tr.import td.fichier')->each(static fn (Crawler $c): string => $c->text());
        self::assertSame(['2025.xlsx', '2024.xlsx'], $liste);
        $instants = $this->entityManager()->getConnection()->fetchFirstColumn('SELECT DISTINCT importe_le FROM import');
        self::assertCount(1, $instants, 'Un seul instant pour tout l\'envoi.');

        $premier = $this->client->request('GET', '/imports/'.$this->idImport('2024.xlsx').'/suppression');
        self::assertCount(1, $premier->filter('#avertissement'), '« 2025.xlsx » est le plus récent et a ignoré une opération : avertissement pour « 2024.xlsx ».');
        $dernier = $this->client->request('GET', '/imports/'.$this->idImport('2025.xlsx').'/suppression');
        self::assertCount(0, $dernier->filter('#avertissement'));
    }

    // RG-04, RG-05, RG-36, RG-39, RG-40 — équivalence avec des imports successifs

    /**
     * Le dernier fichier traité fixe seul le nom et le symbole finaux de la ligne : comparer le seul état final masquerait RG-39 et RG-40.
     * Chaque préfixe de la liste (dans l'ordre de traitement) est donc envoyé en une fois, puis comparé aux mêmes fichiers importés un à un.
     *
     * @return iterable<string, array{int, array{string, string}}>
     */
    public static function prefixes(): iterable
    {
        yield '1 fichier : RG-36 et RG-39 (opération la plus récente sans symbole)' => [1, ['Sanofi début', 'S20:xpar']];
        yield '2 fichiers : RG-40 (opération plus récente, avec symbole)' => [2, ['Sanofi', 'SAN:xpar']];
        yield '3 fichiers : RG-40 (même date, dividendes)' => [3, ['Sanofi', 'SAN:xpar']];
        yield '4 fichiers : RG-40 (opération plus ancienne ou de même nom ignorée)' => [4, ['Sanofi', 'SAN:xpar']];
        yield '5 fichiers : RG-40 (opération plus récente, nom et symbole)' => [5, ['Sanofi renommé', 'SANR:xpar']];
    }

    /**
     * @param array{string, string} $nomEtSymbole
     */
    #[DataProvider('prefixes')]
    #[TestDox('RG-04, RG-05, RG-36, RG-39, RG-40 — Envoi groupé et imports successifs dans le même ordre : mêmes opérations, lignes et nombres')]
    public function testEquivalenceAvecDesImportsSuccessifs(int $nombre, array $nomEtSymbole): void
    {
        $dividende = Classeur::titre('10/05/2022', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'Dividende en espèces', 100.8);
        // Dans l'ordre de traitement (RG-54) : dates les plus récentes 2021, 2022, 2024, 2026, 2027.
        $fichiers = [
            '0-debut.xlsx' => Classeur::operations([self::achatNomme('S3', '01/06/2021', 'Sanofi début', ''), self::achatNomme('S4', '01/06/2020', 'Sanofi 2020', 'S20:xpar')]),
            '3-titres-bis.xlsx' => Classeur::titres([$dividende, $dividende]),
            '2-titres.xlsx' => Classeur::titres([...Jeu::titres(), $dividende]),
            '1-operations.xlsx' => Classeur::operations([...Jeu::operations(), self::achatNomme('S1', '01/02/2022', 'Sanofi ancien', '')]),
            '4-operations-bis.xlsx' => Classeur::operations([...\array_slice(Jeu::operations(), 4), self::achatNomme('S2', '01/02/2027', 'Sanofi renommé', 'SANR:xpar')]),
        ];
        $fichiers = \array_slice($fichiers, 0, $nombre, true);

        // Une ligne dont le nom est à remplacer (RG-36) avant l'envoi : RG-36, RG-39 et RG-40 sont exercées.
        $this->ligneConservee();
        $this->envoyer($fichiers, true);
        $groupe = $this->etat();
        self::assertSame($nomEtSymbole, $this->nomEtSymbole());
        $this->vider();
        $this->ligneConservee();
        foreach ($fichiers as $nom => $chemin) {
            $this->importerPlusieurs([self::fichier($chemin, $nom)]);
        }

        self::assertSame($groupe, $this->etat());
        self::assertSame($nomEtSymbole, $this->nomEtSymbole());
    }

    // Aides

    /**
     * Ligne Sanofi conservée par l'import A (2024, « Nom A », « SYMA ») après la suppression de l'import B (2023) : nom et symbole à remplacer (RG-36).
     */
    private function ligneConservee(): void
    {
        $this->importerPlusieurs([self::fichier(Classeur::operations([self::achatNomme('a1', '10/01/2024', 'Nom A', 'SYMA')]), 'base-a.xlsx')]);
        $this->importerPlusieurs([self::fichier(Classeur::operations([self::achatNomme('b1', '10/01/2023', 'Nom B', 'SYMB')]), 'base-b.xlsx')]);
        $this->supprimerImport($this->dernierImport());
        self::assertSame(['Nom A', 'SYMA'], $this->nomEtSymbole());
    }

    /**
     * @return array{string, ?string} nom et symbole de la ligne Sanofi, relus en base
     */
    private function nomEtSymbole(): array
    {
        $this->entityManager()->clear();
        $ligne = $this->ligne(Jeu::SANOFI);

        return [$ligne->instrument, $ligne->symbole];
    }

    /**
     * @param array<string, string> $fichiers chemins indexés par nom de fichier
     */
    private function envoyer(array $fichiers, bool $inverse): Crawler
    {
        $liste = [];
        foreach ($fichiers as $nom => $chemin) {
            $liste[] = self::fichier($chemin, $nom);
        }

        return $this->importerPlusieurs($inverse ? array_reverse($liste) : $liste);
    }

    /**
     * @param list<array{string, string}> $fichiers nom et chemin, dans l'ordre d'envoi
     */
    private function envoyerSousLeNom(array $fichiers): Crawler
    {
        return $this->importerPlusieurs(array_map(static fn (array $f): UploadedFile => self::fichier($f[1], $f[0]), $fichiers));
    }

    /**
     * @return list<array{string, int, int}> imports dans l'ordre de traitement : nom, opérations importées, ignorées
     */
    private function imports(): array
    {
        $imports = [];
        foreach ($this->entityManager()->getConnection()->fetchAllAssociative('SELECT nom_fichier, nb_importees, nb_ignorees FROM import ORDER BY id') as $ligne) {
            $nom = $ligne['nom_fichier'] ?? null;
            $importees = $ligne['nb_importees'] ?? null;
            $ignorees = $ligne['nb_ignorees'] ?? null;
            if (!\is_string($nom) || !\is_int($importees) || !\is_int($ignorees)) {
                throw new \LogicException('Import illisible.');
            }
            $imports[] = [$nom, $importees, $ignorees];
        }

        return $imports;
    }

    private function idImport(string $nom): int
    {
        $id = $this->entityManager()->getConnection()->fetchOne('SELECT id FROM import WHERE nom_fichier = :nom', ['nom' => $nom]);

        return \is_int($id) ? $id : throw new \LogicException('Import '.$nom.' introuvable.');
    }

    private function importDe(string $idCourtier): string
    {
        $nom = $this->entityManager()->getConnection()->fetchOne('SELECT i.nom_fichier FROM operation o JOIN import i ON i.id = o.import_id WHERE o.id_courtier = :id', ['id' => $idCourtier]);

        return \is_string($nom) ? $nom : throw new \LogicException('Opération '.$idCourtier.' introuvable.');
    }

    /**
     * @return list<string>
     */
    private function montants(string $idCourtier): array
    {
        $montants = [];
        foreach ($this->entityManager()->getConnection()->fetchFirstColumn('SELECT montant_eur FROM operation WHERE id_courtier = :id', ['id' => $idCourtier]) as $montant) {
            $montants[] = \is_string($montant) ? $montant : throw new \LogicException('Montant illisible.');
        }

        return $montants;
    }

    /**
     * @return array<string, list<array<string, mixed>>> imports, opérations et lignes, sans identifiants
     */
    private function etat(): array
    {
        $connexion = $this->entityManager()->getConnection();

        return [
            'imports' => $connexion->fetchAllAssociative('SELECT nom_fichier, type, nb_importees, nb_ignorees FROM import ORDER BY id'),
            'operations' => $connexion->fetchAllAssociative('SELECT o.id_courtier, o.type, o.date, o.quantite, o.cours, o.devise_cours, o.montant_eur, o.taux_change, o.ligne_fichier, i.nom_fichier, l.isin FROM operation o JOIN import i ON i.id = o.import_id JOIN ligne l ON l.id = o.ligne_id ORDER BY i.id, o.ligne_fichier, o.date, o.type'),
            'lignes' => $connexion->fetchAllAssociative('SELECT isin, instrument, symbole FROM ligne ORDER BY isin'),
        ];
    }

    private function vider(): void
    {
        $connexion = $this->entityManager()->getConnection();
        $connexion->executeStatement('DELETE FROM operation');
        $connexion->executeStatement('DELETE FROM import');
        $connexion->executeStatement('DELETE FROM ligne');
        $this->entityManager()->clear();
    }

    /**
     * @return list<mixed>
     */
    private static function achat(string $id, string $date, int $montant): array
    {
        return Classeur::operation($id, $date, 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Acheter', 1, '10.00 EUR', -$montant);
    }

    /**
     * @return list<mixed>
     */
    private static function achatNomme(string $id, string $date, string $nom, string $symbole): array
    {
        return Classeur::operation($id, $date, $nom, $symbole, Jeu::SANOFI, 'EUR', 'Acheter', 1, '10.00 EUR', -10);
    }
}
