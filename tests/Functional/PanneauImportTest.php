<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Entity\OperationIgnoree;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Repository\OperationIgnoreeRepository;
use App\Repository\OperationRepository;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use App\Tests\Support\JeuDEssai as Jeu;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Panneau d'un import, en consultation seule (RG-130 à RG-140). Le comportement dans un vrai navigateur (clic, clavier, historique,
 * écran de 360 pixels) est prouvé dans tests/Navigateur/PanneauImportTest.
 */
final class PanneauImportTest extends TestFonctionnel
{
    private const string INEXISTANT = 'Cet import n\'existe plus. Consultez la liste des imports.';

    // RG-130 — Ouverture et consultation seule

    #[TestDox('RG-130 — Page « Imports » : le nom du fichier est le lien du panneau de son import, « Supprimer » reste un bouton à part (scénarios)')]
    public function testRG130NomDuFichierEstUnLien(): void
    {
        $this->importerOperations(Jeu::operations());
        $import = $this->dernierImport();

        $crawler = $this->client->request('GET', '/imports');

        $lien = $crawler->filter('tr.import td.fichier a[data-panneau-lien]');
        self::assertSame(['/imports/'.$import->getId(), 'operations.xlsx', (string) $import->getId()], [$lien->attr('href'), $lien->text(), $lien->attr('data-panneau-id')]);
        self::assertSame('false', $lien->attr('data-turbo'));
        self::assertCount(1, $crawler->filter('tr.import button.supprimer'));
        self::assertSame('rangee-panneau', $crawler->filter('#imports tbody')->attr('data-controller'));
    }

    #[TestDox('RG-130 — Panneau en cadre seul : aucun formulaire ni bouton de modification, rien n\'est modifié en base')]
    public function testRG130ConsultationSeule(): void
    {
        $this->importerOperations(Jeu::operations());
        $this->importerTitres(Jeu::titres());
        $this->exclureEtSaisirUnRatio();
        $avant = $this->etatDeLaBase();
        $import = $this->importDeNom('titres.xlsx');

        $panneau = $this->panneau($import);

        self::assertCount(1, $panneau->filter('turbo-frame#panneau'));
        self::assertCount(0, $panneau->filter('form, button, input, [data-panneau-ecriture]'));
        $texte = $panneau->text();
        foreach (['Exclure', 'Réintégrer', 'Saisir le ratio', 'Modifier le ratio', 'Supprimer'] as $interdit) {
            self::assertStringNotContainsString($interdit, $texte, $interdit);
        }
        self::assertSame($avant, $this->etatDeLaBase(), 'Ouvrir le panneau ne modifie rien.');
        $this->client->request('GET', '/imports');
        self::assertSame($avant, $this->etatDeLaBase());
    }

    #[TestDox('RG-130 — Page « Imports » avec le panneau : <dialog> annoncé par le nom du fichier, titre de la page, « Fermer » vers la page « Imports »')]
    public function testRG130DialogueAnnonce(): void
    {
        $this->importerOperations(Jeu::operations());

        $page = $this->client->request('GET', '/imports/'.$this->dernierImport()->getId());

        self::assertResponseIsSuccessful();
        self::assertSame('panneau-titre', $page->filter('dialog.panneau')->attr('aria-labelledby'));
        self::assertSame('operations.xlsx', $page->filter('dialog.panneau h2#panneau-titre')->text());
        self::assertSame('operations.xlsx — Imports', $page->filter('title')->text());
        self::assertSame('/imports', $page->filter('#fermer-panneau')->attr('href'));
        self::assertSame('Fermer', $page->filter('#fermer-panneau')->attr('aria-label'));
        self::assertSame('^/imports/(\d+)$', $page->filter('dialog.panneau')->attr('data-panneau-adresse-value'));
    }

    // RG-131 — En-tête

    #[TestDox('RG-131 — En-tête : nom du fichier, export et date de Paris, résumé, opérations exclues (scénario)')]
    public function testRG131EnTete(): void
    {
        $ligne = F::ligne('Sanofi', Jeu::SANOFI);
        $import = new Import(TypeImport::Operations, 'operations.xlsx', new \DateTimeImmutable('2026-12-02 13:05:00', new \DateTimeZone('UTC')));
        $operations = [F::exclue(F::dividende($ligne, '2022-05-10', '100.80', $import))];
        for ($i = 1; $i <= 8; ++$i) {
            $operations[] = F::achat($ligne, '2024-01-0'.$i, '1', '-10', $import);
        }
        $import->consigner(9, 2);
        $this->enregistrer($ligne, $operations);

        $panneau = $this->panneau($import);

        self::assertSame('operations.xlsx', $panneau->filter('h2#panneau-titre')->text());
        self::assertSame('Opérations · Importé le 02/12/2026 14:05', $panneau->filter('#export-import')->text());
        self::assertSame('9 opération(s) importée(s), 2 déjà présente(s) ignorée(s).', $panneau->filter('#resume')->text());
        self::assertSame('Opération(s) exclue(s) du calcul : 1.', $panneau->filter('#exclues')->text());
    }

    #[TestDox('RG-131 — En-tête d\'un export « Opérations sur titres » : « Opérations sur titres · Importé le 02/12/2026 14:05 »')]
    public function testRG131EnTeteOperationsSurTitres(): void
    {
        $import = new Import(TypeImport::OperationsSurTitres, 'titres.xlsx', new \DateTimeImmutable('2026-12-02 13:05:00', new \DateTimeZone('UTC')));
        $ligne = F::ligne('Sanofi', Jeu::SANOFI);
        $import->consigner(1, 0);
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-01', '1', '-10', $import)]);

        $panneau = $this->panneau($import);

        self::assertSame('Opérations sur titres · Importé le 02/12/2026 14:05', $panneau->filter('#export-import')->text());
    }

    #[TestDox('RG-131 — Aucune opération exclue : pas de ligne « Opération(s) exclue(s) du calcul » ; même résumé que les colonnes de la page « Imports »')]
    public function testRG131AucuneExclue(): void
    {
        $this->importerOperations(Jeu::operations());
        $this->importerOperations(Jeu::operations());
        $import = $this->dernierImport();

        $panneau = $this->panneau($import);

        self::assertCount(0, $panneau->filter('#exclues'));
        self::assertSame('0 opération(s) importée(s), 9 déjà présente(s) ignorée(s).', $panneau->filter('#resume')->text());
        $liste = $this->client->request('GET', '/imports');
        self::assertSame(['0', '9'], [$liste->filter('tr.import')->first()->filter('td.importees')->text(), $liste->filter('tr.import')->first()->filter('td.ignorees')->text()]);
    }

    #[TestDox('RG-131 — Nom de fichier de 255 caractères : affiché en entier, dans un titre qui se coupe n\'importe où')]
    public function testRG131NomLong(): void
    {
        $nom = str_repeat('a', 250).'.xlsx';
        $ligne = F::ligne();
        $import = new Import(TypeImport::Operations, $nom, new \DateTimeImmutable('2026-01-01'));
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-01', '1', '-10', $import)]);

        $panneau = $this->panneau($import);

        self::assertSame(255, \strlen($nom));
        self::assertSame($nom, $panneau->filter('h2#panneau-titre')->text());
        $css = file_get_contents(\dirname(__DIR__, 2).'/assets/styles/app.css');
        self::assertIsString($css);
        self::assertMatchesRegularExpression('/\.panneau-entete h2\.fichier\s*\{[^}]*overflow-wrap:\s*anywhere/', $css);
    }

    #[TestDox('RG-131 — Deux imports du même nom de fichier : deux panneaux, distingués par leur date d\'import')]
    public function testRG131MemeNomDeFichier(): void
    {
        $fichier = Classeur::operations(Jeu::operations());
        $this->importerPlusieurs([self::fichier($fichier, 'operations.xlsx')]);
        $this->importerPlusieurs([self::fichier($fichier, 'operations.xlsx')]);
        $imports = $this->entityManager()->getRepository(Import::class)->findBy([], ['id' => 'ASC']);
        // Dates d'import distinctes (UTC) : le test ne dépend pas de l'horloge.
        $connexion = $this->entityManager()->getConnection();
        $connexion->executeStatement("UPDATE import SET importe_le = '2026-12-01 09:00:00' WHERE id = :id", ['id' => $imports[0]->getId()]);
        $connexion->executeStatement("UPDATE import SET importe_le = '2026-12-02 13:05:00' WHERE id = :id", ['id' => $imports[1]->getId()]);
        $this->entityManager()->clear();

        $liens = $this->client->request('GET', '/imports')->filter('td.fichier a')->each(static fn (Crawler $a): string => (string) $a->attr('href'));
        $premier = $this->client->request('GET', '/imports/'.$imports[0]->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        $second = $this->client->request('GET', '/imports/'.$imports[1]->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);

        self::assertCount(2, array_unique($liens));
        self::assertSame(['operations.xlsx', 'operations.xlsx'], [$premier->filter('h2')->text(), $second->filter('h2')->text()]);
        self::assertSame('Opérations · Importé le 01/12/2026 10:00', $premier->filter('#export-import')->text());
        self::assertSame('Opérations · Importé le 02/12/2026 14:05', $second->filter('#export-import')->text());
    }

    // RG-132 — Opérations importées

    #[TestDox('RG-132 — Import de deux lignes : l\'achat de LVMH puis la vente de Sanofi, avec instrument et code ISIN en dessous (scénario)')]
    public function testRG132DeuxLignes(): void
    {
        $lvmh = F::ligne('LVMH', Jeu::LVMH);
        $sanofi = F::ligne('Sanofi', Jeu::SANOFI);
        $import = self::nouvelImport();
        $this->enregistrer($lvmh, [F::achat($lvmh, '2021-01-05', '10', '-1000.00', $import)]);
        $this->enregistrer($sanofi, [F::vente($sanofi, '2024-03-01', '30', '2696.50', $import)]);

        $panneau = $this->panneau($import);

        self::assertSame([
            ['05/01/2021', 'LVMH', Jeu::LVMH, 'Achat', '10', '-1 000,00 €', ''],
            ['01/03/2024', 'Sanofi', Jeu::SANOFI, 'Vente', '-30', '2 696,50 €', ''],
        ], self::importees($panneau));
        self::assertSame(['Date', 'Instrument', 'Opération', 'Quantité', 'Montant', 'Calcul'], $panneau->filter('#importees thead th')->each(static fn (Crawler $th): string => $th->text()));
        $montants = $panneau->filter('#importees tr.element td.montant');
        self::assertStringContainsString('negatif', (string) $montants->eq(0)->attr('class'));
        self::assertStringContainsString('positif', (string) $montants->eq(1)->attr('class'));
    }

    #[TestDox('RG-132 — Tri par date croissante puis ordre du fichier, opérations de plusieurs lignes mêlées dans un même tableau')]
    public function testRG132TriEtLignesMelees(): void
    {
        $a = F::ligne('A', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002');
        $import = self::nouvelImport();
        $this->enregistrer($b, []);
        // Enregistrées dans le désordre : l'ordre du fichier est l'ordre de construction.
        $this->enregistrer($a, [
            F::achat($a, '2025-03-03', '1', '-10', $import),
            F::achat($b, '2025-03-03', '2', '-20', $import),
            F::achat($a, '2025-01-01', '3', '-30', $import),
            F::achat($b, '2025-03-03', '4', '-40', $import),
        ]);

        $panneau = $this->panneau($import);

        self::assertSame([['A', '3'], ['A', '1'], ['B', '2'], ['B', '4']], array_map(static fn (array $e): array => [$e[1], $e[4]], self::importees($panneau)));
    }

    /**
     * @param \Closure(Ligne, Import): Operation $operation
     * @param list<string>                       $attendu   date, opération, quantité, montant
     */
    #[DataProvider('operationsImportees')]
    #[TestDox('RG-132 — Libellés, quantité et montant comme dans le panneau d\'une ligne (RG-25)')]
    public function testRG132Libelles(\Closure $operation, array $attendu): void
    {
        $ligne = F::ligne('Sanofi', Jeu::SANOFI);
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [$operation($ligne, $import)]);

        $element = self::importees($this->panneau($import))[0];

        self::assertSame($attendu, [$element[0], $element[3], $element[4], $element[5]]);
    }

    /**
     * @return iterable<string, array{\Closure(Ligne, Import): Operation, list<string>}>
     */
    public static function operationsImportees(): iterable
    {
        yield 'RG-132 — achat' => [static fn (Ligne $l, Import $i): Operation => F::achat($l, '2021-01-05', '10', '-1000', $i), ['05/01/2021', 'Achat', '10', '-1 000,00 €']];
        yield 'RG-132 — vente de 30 actions : « -30 »' => [static fn (Ligne $l, Import $i): Operation => F::vente($l, '2024-03-01', '30', '2696.50', $i), ['01/03/2024', 'Vente', '-30', '2 696,50 €']];
        yield 'RG-132 — transfert entrant : montant calculé, signé, en euros' => [static fn (Ligne $l, Import $i): Operation => F::transfert($l, '2021-01-05', '30', '-2400', $i), ['05/01/2021', 'Transfert entrant', '30', '-2 400,00 €']];
        yield 'RG-132 — dividende sans quantité' => [static fn (Ligne $l, Import $i): Operation => F::dividende($l, '2022-05-10', '100.80', $i), ['10/05/2022', 'Dividende', '', '100,80 €']];
        yield 'RG-132 — division avec ratio, sans quantité ni montant' => [static fn (Ligne $l, Import $i): Operation => F::division($l, '2024-06-10', '10', $i), ['10/06/2024', 'Division d\'actions (ratio 10)', '', '']];
        yield 'RG-132 — division sans ratio' => [static fn (Ligne $l, Import $i): Operation => F::division($l, '2024-06-10', null, $i), ['10/06/2024', 'Division d\'actions (ratio à renseigner)', '', '']];
        yield 'RG-132 — quantité décimale, même format que le panneau d\'une ligne' => [static fn (Ligne $l, Import $i): Operation => F::achat($l, '2021-01-05', '2.5', '-25', $i), ['05/01/2021', 'Achat', '2,5', '-25,00 €']];
    }

    #[TestDox('RG-132 — Nom actuel de la ligne (RG-36, RG-40) et ratio saisi après l\'import : le panneau montre l\'état en cours')]
    public function testRG132NomActuelEtRatioEnCours(): void
    {
        $ligne = F::ligne('Ancien nom', Jeu::NVIDIA);
        $import = self::nouvelImport();
        $division = F::division($ligne, '2024-06-10', null, $import);
        $this->enregistrer($ligne, [$division]);
        $avant = self::importees($this->panneau($import));
        self::assertSame('Division d\'actions (ratio à renseigner)', $avant[0][3]);

        $ligne->renseignerInstrument('Nom actuel', 'NOM:xnas', new \DateTimeImmutable('2025-01-01'));
        $division->definirRatio(F::nombre('10'));
        $this->entityManager()->flush();
        $this->entityManager()->clear();

        $element = self::importees($this->panneau($import))[0];

        self::assertSame(['Nom actuel', 'Division d\'actions (ratio 10)'], [$element[1], $element[3]]);
    }

    // RG-133 — Opération exclue

    #[TestDox('RG-133 — Dividende exclu : « Exclue du calcul », montant sans couleur, aucun bouton ; opération non exclue : case « Calcul » vide (scénario)')]
    public function testRG133OperationExclue(): void
    {
        $ligne = F::ligne('Sanofi', Jeu::SANOFI);
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::exclue(F::dividende($ligne, '2022-05-10', '100.80', $import)),
            F::vente($ligne, '2024-03-01', '30', '2696.50', $import),
        ]);

        $panneau = $this->panneau($import);

        $lignes = $panneau->filter('#importees tr.element');
        self::assertSame('Exclue du calcul', $lignes->eq(0)->filter('td.calcul')->text());
        self::assertSame('', $lignes->eq(1)->filter('td.calcul')->text());
        self::assertSame('montant nombre', trim((string) $lignes->eq(0)->filter('td.montant')->attr('class')));
        self::assertSame('montant nombre positif', trim((string) $lignes->eq(1)->filter('td.montant')->attr('class')));
        self::assertCount(0, $panneau->filter('button'));
    }

    #[TestDox('RG-133 — Division exclue sans ratio : « ratio à renseigner » et « Exclue du calcul »')]
    public function testRG133DivisionExclueSansRatio(): void
    {
        $ligne = F::ligne('NVIDIA', Jeu::NVIDIA);
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::exclue(F::division($ligne, '2024-06-10', null, $import))]);

        $element = self::importees($this->panneau($import))[0];

        self::assertSame(['Division d\'actions (ratio à renseigner)', 'Exclue du calcul'], [$element[3], $element[6]]);
    }

    #[TestDox('RG-133 — Opération exclue puis réintégrée dans un autre onglet : visible au rechargement du panneau')]
    public function testRG133ExclusionVisibleAuRechargement(): void
    {
        $ligne = F::ligne('Sanofi', Jeu::SANOFI);
        $import = self::nouvelImport();
        $dividende = F::dividende($ligne, '2022-05-10', '100.80', $import);
        $this->enregistrer($ligne, [$dividende]);
        $operations = static::getContainer()->get(OperationRepository::class);
        self::assertSame('', self::importees($this->panneau($import))[0][6]);

        $operations->definirExclusion($dividende, true);
        $this->entityManager()->clear();
        $exclue = $this->panneau($import);
        self::assertSame('Exclue du calcul', self::importees($exclue)[0][6]);
        self::assertSame('Opération(s) exclue(s) du calcul : 1.', $exclue->filter('#exclues')->text());

        $enBase = $this->entityManager()->getRepository(Operation::class)->findOneBy([]);
        self::assertNotNull($enBase);
        $operations->definirExclusion($enBase, false);
        $this->entityManager()->clear();
        self::assertSame('', self::importees($this->panneau($import))[0][6]);
    }

    // RG-134 — Opérations ignorées

    #[TestDox('RG-134 — Ré-import partiel : seul l\'achat déjà présent est ignoré, les deux autres opérations sont importées (scénario)')]
    public function testRG134ReimportPartiel(): void
    {
        $this->importerOperations(Jeu::operations());
        $lignes = [
            Jeu::operations()[1],
            Classeur::operation('2001', '10/02/2025', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Acheter', 1, '170.00 EUR', -170),
            Classeur::operation('2002', '11/02/2025', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Acheter', 2, '170.00 EUR', -340),
        ];
        $this->importerOperations($lignes);

        $panneau = $this->panneau($this->dernierImport());

        self::assertSame([
            ['10/02/2025', 'Air Liquide SA', Jeu::AIR_LIQUIDE, 'Achat', '1', '-170,00 €', ''],
            ['11/02/2025', 'Air Liquide SA', Jeu::AIR_LIQUIDE, 'Achat', '2', '-340,00 €', ''],
        ], self::importees($panneau));
        self::assertSame([['10/02/2021', 'Air Liquide SA', Jeu::AIR_LIQUIDE, 'Achat', '5', '-702,50 €']], self::ignorees($panneau));
        self::assertSame('Déjà présentes lors de cet import : elles n\'ont pas été ajoutées.', $panneau->filter('#operations-ignorees .explication')->text());
        self::assertSame(['Date', 'Instrument', 'Opération', 'Quantité', 'Montant'], $panneau->filter('#ignorees thead th')->each(static fn (Crawler $th): string => $th->text()));
    }

    #[TestDox('RG-134 — Nom et code ISIN du fichier même si la ligne porte un autre nom ; transfert entrant : montant calculé ; montants signés et sans couleur ; pas de colonne « Calcul » ; tri par date puis ordre du fichier')]
    public function testRG134NomDuFichierMontantsEtTri(): void
    {
        $this->importerOperations(Jeu::operations());
        $lignes = [
            Classeur::operation('1005', '01/03/2024', 'Sanofi (nom du fichier)', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Vendre', -30, '90.00 EUR', 2696.5),
            Classeur::operation('1001', '05/01/2021', 'Sanofi (nom du fichier)', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Transfert entrant', 30, '80.00 EUR', '-'),
        ];
        $this->importerOperations($lignes);

        $panneau = $this->panneau($this->dernierImport());

        self::assertSame([
            ['05/01/2021', 'Sanofi (nom du fichier)', Jeu::SANOFI, 'Transfert entrant', '30', '-2 400,00 €'],
            ['01/03/2024', 'Sanofi (nom du fichier)', Jeu::SANOFI, 'Vente', '-30', '2 696,50 €'],
        ], self::ignorees($panneau));
        self::assertSame(['montant nombre', 'montant nombre'], $panneau->filter('#ignorees td.montant')->each(static fn (Crawler $td): string => trim((string) $td->attr('class'))));
        self::assertCount(0, $panneau->filter('#ignorees td.calcul'));
        self::assertNotContains('Calcul', $panneau->filter('#ignorees thead th')->each(static fn (Crawler $th): string => $th->text()));
        self::assertSame('Aucune opération importée par ce fichier.', $panneau->filter('#operations-importees .vide-section')->text());
    }

    #[TestDox('RG-134 — Opérations sur titres ignorées : dividende avec son montant, division d\'actions seule, sans ratio, quantité ni montant')]
    public function testRG134DivisionEtDividendeIgnores(): void
    {
        $this->importerTitres(Jeu::titres());
        $this->importerTitres(Jeu::titres());

        $panneau = $this->panneau($this->dernierImport());

        self::assertSame([
            ['10/05/2022', 'Sanofi', Jeu::SANOFI, 'Dividende', '', '100,80 €'],
            ['10/06/2024', 'NVIDIA Corp.', Jeu::NVIDIA, 'Division d\'actions', '', ''],
        ], self::ignorees($panneau));
    }

    #[TestDox('RG-134 — Ligne supprimée depuis (RG-33) et opération déjà présente supprimée avec son import (RG-32, RG-34) : l\'opération reste listée, avec le nom et le code ISIN du fichier')]
    public function testRG134LigneEtImportSupprimesDepuis(): void
    {
        $fichier = Classeur::operations(Jeu::operations());
        $this->importer($fichier);
        $this->importer($fichier);
        $secondId = $this->dernierImport()->getId();
        $premier = $this->entityManager()->getRepository(Import::class)->findOneBy([], ['id' => 'ASC']);
        self::assertNotNull($premier);
        $this->supprimerImport($premier);
        self::assertSame(0, $this->entityManager()->getRepository(Ligne::class)->count([]));

        $panneau = $this->client->request('GET', '/imports/'.$secondId, server: ['HTTP_TURBO_FRAME' => 'panneau']);

        self::assertCount(9, self::ignorees($panneau));
        self::assertSame(['05/01/2021', 'Sanofi', Jeu::SANOFI, 'Transfert entrant', '30', '-2 400,00 €'], self::ignorees($panneau)[0]);
    }

    #[TestDox('RG-134 — Nombre d\'opérations listées égal au nombre « Opérations ignorées » de la page « Imports » (doublon dans le fichier, fichier précédent du même envoi, titres en partie présents)')]
    public function testRG134NombreEgalALaPageImports(): void
    {
        $achat = Classeur::operation('D1', '10/01/2021', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Acheter', 1, '10.00 EUR', -10);
        $dividende = Classeur::titre('10/05/2022', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'Dividende en espèces', 100.8);
        $this->importerPlusieurs([
            self::fichier(Classeur::operations([$achat, $achat]), 'a.xlsx'),
            self::fichier(Classeur::operations([$achat]), 'b.xlsx'),
        ]);
        $this->importerTitres([$dividende]);
        $this->importerTitres([$dividende, $dividende]);

        $liste = $this->client->request('GET', '/imports');

        $liens = $liste->filter('tr.import')->each(static fn (Crawler $tr): array => [(string) $tr->filter('td.fichier a')->attr('href'), (int) $tr->filter('td.ignorees')->text()]);
        self::assertCount(4, $liens);
        self::assertSame(3, array_sum(array_column($liens, 1)));
        foreach ($liens as [$adresse, $nombre]) {
            $panneau = $this->client->request('GET', $adresse, server: ['HTTP_TURBO_FRAME' => 'panneau']);
            self::assertCount($nombre, self::ignorees($panneau), $adresse);
        }
    }

    #[TestDox('RG-132, RG-134 — Import de 10 000 opérations : toutes affichées, sans pagination (importées, puis ignorées)')]
    public function testRG132RG134DixMilleOperations(): void
    {
        $ligne = F::ligne('Sanofi', Jeu::SANOFI);
        $importees = self::nouvelImport();
        $ignorees = new Import(TypeImport::Operations, 'ignorees.xlsx', new \DateTimeImmutable('2026-01-02'));
        $this->entityManager()->persist($ligne);
        $this->entityManager()->persist($importees);
        $this->entityManager()->persist($ignorees);
        $this->entityManager()->flush();
        $depot = static::getContainer()->get(OperationRepository::class);
        $depotIgnorees = static::getContainer()->get(OperationIgnoreeRepository::class);
        for ($lot = 0; $lot < 10; ++$lot) {
            $depot->inserer(array_map(static fn (int $i): Operation => F::achat($ligne, '2024-01-01', '1', '-10', $importees), range(1, OperationRepository::TAILLE_LOT)));
            $depotIgnorees->inserer(array_map(static fn (int $i): OperationIgnoree => new OperationIgnoree($ignorees, $lot * 1000 + $i, TypeOperation::Achat, new \DateTimeImmutable('2024-01-01'), Jeu::SANOFI, 'Sanofi', F::nombre('1'), F::nombre('-10')), range(1, OperationRepository::TAILLE_LOT)));
        }
        $importees->consigner(10000, 0);
        $ignorees->consigner(0, 10000);
        $this->entityManager()->flush();
        $this->entityManager()->clear();

        $panneauImportees = $this->panneau($this->importDeNom('test.xlsx'));
        $panneauIgnorees = $this->panneau($this->importDeNom('ignorees.xlsx'));

        self::assertCount(10000, $panneauImportees->filter('#importees tr.element'));
        self::assertCount(10000, $panneauIgnorees->filter('#ignorees tr.element'));
    }

    // RG-135 et RG-136 — Imports anciens, sections vides

    #[TestDox('RG-135 — Import antérieur à la conservation du détail, 9 ignorées : texte d\'explication à la place du tableau, nombre repris de l\'en-tête (scénario)')]
    public function testRG135ImportAncienAvecIgnorees(): void
    {
        $this->importerOperations(Jeu::operations());
        $this->importerOperations(Jeu::operations());
        $import = $this->dernierImport();
        $this->rendreAncien($import);

        $panneau = $this->panneau($import);

        self::assertSame('0 opération(s) importée(s), 9 déjà présente(s) ignorée(s).', $panneau->filter('#resume')->text());
        self::assertSame('Déjà présentes lors de cet import : elles n\'ont pas été ajoutées.', $panneau->filter('#operations-ignorees .explication')->text());
        $ordre = $panneau->filter('#operations-ignorees .explication, #operations-ignorees .vide-section')->each(static fn ($n): string => $n->attr('class') ?? '');
        self::assertSame(['explication', 'vide-section'], $ordre, 'L\'explication précède le texte de RG-135.');
        self::assertSame('Le détail des opérations ignorées n\'a pas été conservé pour cet import, antérieur à leur affichage.', $panneau->filter('#operations-ignorees .vide-section')->text());
        self::assertCount(0, $panneau->filter('#ignorees'));
        self::assertSame('Aucune opération importée par ce fichier.', $panneau->filter('#operations-importees .vide-section')->text());
    }

    #[TestDox('RG-135, RG-136 — Import antérieur sans opération ignorée : « Aucune opération ignorée. », pas le texte de RG-135')]
    public function testRG135ImportAncienSansIgnoree(): void
    {
        $this->importerOperations(Jeu::operations());
        $import = $this->dernierImport();
        $this->rendreAncien($import);

        $panneau = $this->panneau($import);

        self::assertSame('Aucune opération ignorée.', $panneau->filter('#operations-ignorees .vide-section')->text());
        self::assertStringNotContainsString('n\'a pas été conservé', $panneau->text());
        self::assertCount(9, self::importees($panneau));
    }

    #[TestDox('RG-136 — Fichier vide : « Aucune opération importée par ce fichier. » et « Aucune opération ignorée. », pas de tableau')]
    public function testRG136SectionsVides(): void
    {
        $this->importerOperations([]);

        $panneau = $this->panneau($this->dernierImport());

        self::assertSame('Aucune opération importée par ce fichier.', $panneau->filter('#operations-importees .vide-section')->text());
        self::assertSame('Aucune opération ignorée.', $panneau->filter('#operations-ignorees .vide-section')->text());
        self::assertCount(0, $panneau->filter('table'));
        self::assertCount(0, $panneau->filter('#operations-ignorees .explication'));
    }

    #[TestDox('RG-136 — Import récent sans opération ignorée : « Aucune opération ignorée. », les opérations importées sont listées')]
    public function testRG136SansIgnoree(): void
    {
        $this->importerOperations(Jeu::operations());

        $panneau = $this->panneau($this->dernierImport());

        self::assertSame('Aucune opération ignorée.', $panneau->filter('#operations-ignorees .vide-section')->text());
        self::assertCount(0, $panneau->filter('#ignorees'));
        self::assertCount(9, self::importees($panneau));
    }

    #[TestDox('RG-136 — Fichier entièrement déjà importé : « Aucune opération importée par ce fichier. » et les 9 opérations sous « Opérations ignorées » (scénario)')]
    public function testRG136FichierEntierementImporte(): void
    {
        $this->importerOperations(Jeu::operations());
        $this->importerOperations(Jeu::operations());

        $panneau = $this->panneau($this->dernierImport());

        self::assertSame('Aucune opération importée par ce fichier.', $panneau->filter('#operations-importees .vide-section')->text());
        self::assertCount(0, $panneau->filter('#importees'));
        self::assertCount(9, self::ignorees($panneau));
    }

    // RG-138 et RG-139 — Adresse et page de secours

    #[TestDox('RG-138 — Adresse ouverte hors cadre (rechargement, favori) : page « Imports » à jour avec le panneau de cet import ouvert par-dessus (scénario)')]
    public function testRG138AdresseHorsCadre(): void
    {
        $this->importerOperations(Jeu::operations());
        $this->importerTitres(Jeu::titres());
        $import = $this->importDeNom('operations.xlsx');

        $page = $this->client->request('GET', '/imports/'.$import->getId());

        self::assertResponseIsSuccessful();
        self::assertSame('Imports', $page->filter('h1')->text());
        self::assertCount(2, $page->filter('#imports tr.import'));
        self::assertSame('true', $page->filter('dialog.panneau')->attr('data-panneau-ouvert-value'));
        self::assertSame('operations.xlsx', $page->filter('dialog.panneau turbo-frame#panneau h2')->text());
        self::assertCount(9, $page->filter('dialog.panneau #importees tr.element'));
    }

    #[TestDox('RG-139, RG-65 — Page de secours : même contenu (en-tête, importées, ignorées), « Fermer » ramène à la page « Imports », « Imports » signalé dans le menu (scénario)')]
    public function testRG139PageDeSecours(): void
    {
        $this->importerOperations(Jeu::operations());
        $this->importerOperations(Jeu::operations());
        $import = $this->dernierImport();

        $page = $this->client->request('GET', '/imports/'.$import->getId());

        $secours = $page->filter('dialog.panneau[data-secours]');
        self::assertCount(1, $secours);
        self::assertSame('operations.xlsx', $secours->filter('h2')->text());
        self::assertSame('0 opération(s) importée(s), 9 déjà présente(s) ignorée(s).', $secours->filter('#resume')->text());
        self::assertSame(['Opérations importées', 'Opérations ignorées'], $secours->filter('h3')->each(static fn (Crawler $h): string => $h->text()));
        self::assertCount(9, $secours->filter('#ignorees tr.element'));
        self::assertSame('/imports', $secours->filter('a.fermer')->attr('href'));
        self::assertSame(['Imports'], $page->filter('#menu-lateral nav a[aria-current="page"]')->each(static fn (Crawler $a): string => $a->text()));
        $css = file_get_contents(\dirname(__DIR__, 2).'/assets/styles/app.css');
        self::assertIsString($css);
        self::assertStringContainsString('body:has(dialog.panneau[data-secours]) .page-sous-panneau', $css);
        $pageMasquee = $page->filter('body > .page-sous-panneau');
        self::assertCount(1, $pageMasquee, 'Le contenu de la page est dans un conteneur unique, masqué par la page de secours.');
        self::assertCount(1, $pageMasquee->filter('.titre-page h1'), 'Le titre est dans le conteneur masqué.');
        self::assertCount(1, $pageMasquee->filter('.tableau-defilant table#imports'), 'Le tableau est dans le conteneur masqué.');
    }

    // RG-140 — Import inexistant

    /**
     * @return iterable<string, array{bool}>
     */
    public static function requetes(): iterable
    {
        yield 'RG-140 — adresse ouverte hors cadre' => [false];
        yield 'RG-140 — requête du cadre depuis une page restée affichée' => [true];
    }

    #[DataProvider('requetes')]
    #[TestDox('RG-140 — Identifiant inconnu : page « Imports » sans panneau avec le message, rien n\'est modifié (scénario)')]
    public function testRG140IdentifiantInconnu(bool $enCadre): void
    {
        $this->importerOperations(Jeu::operations());
        $avant = $this->etatDeLaBase();

        $this->client->request('GET', '/imports/999999', server: $enCadre ? ['HTTP_TURBO_FRAME' => 'panneau'] : []);

        self::assertResponseRedirects('/imports');
        $page = $this->client->followRedirect();
        self::assertSame([self::INEXISTANT], self::messages($page));
        self::assertSame('Imports', $page->filter('h1')->text());
        self::assertCount(0, $page->filter('turbo-frame#panneau, dialog.panneau[data-panneau-ouvert-value]'));
        self::assertSame($avant, $this->etatDeLaBase());
    }

    #[DataProvider('requetes')]
    #[TestDox('RG-140 — Import supprimé (dans un autre onglet) : même résultat, rien n\'est modifié (scénario)')]
    public function testRG140ImportSupprime(bool $enCadre): void
    {
        $this->importerOperations(Jeu::operations());
        $this->importerTitres(Jeu::titres());
        $import = $this->importDeNom('operations.xlsx');
        $id = $import->getId();
        $this->panneau($import);
        $this->supprimerImport($import);
        $avant = $this->etatDeLaBase();

        $this->client->request('GET', '/imports/'.$id, server: $enCadre ? ['HTTP_TURBO_FRAME' => 'panneau'] : []);

        self::assertResponseRedirects('/imports');
        $page = $this->client->followRedirect();
        self::assertSame([self::INEXISTANT], self::messages($page));
        self::assertCount(1, $page->filter('#imports tr.import'));
        self::assertSame($avant, $this->etatDeLaBase());
    }

    // Aides

    /**
     * @param list<list<mixed>> $lignes
     */
    private function importerOperations(array $lignes): void
    {
        $this->importerPlusieurs([self::fichier(Classeur::operations($lignes), 'operations.xlsx')]);
    }

    /**
     * @param list<list<mixed>> $lignes
     */
    private function importerTitres(array $lignes): void
    {
        $this->importerPlusieurs([self::fichier(Classeur::titres($lignes), 'titres.xlsx')]);
    }

    private function panneau(Import $import): Crawler
    {
        $panneau = $this->client->request('GET', '/imports/'.$import->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        self::assertResponseIsSuccessful();

        return $panneau;
    }

    private function importDeNom(string $nom): Import
    {
        $this->entityManager()->clear();
        $import = $this->entityManager()->getRepository(Import::class)->findOneBy(['nomFichier' => $nom]);
        self::assertNotNull($import, $nom);

        return $import;
    }

    private function rendreAncien(Import $import): void
    {
        $this->entityManager()->getConnection()->executeStatement('UPDATE import SET detail_ignorees_conserve = false WHERE id = :id', ['id' => $import->getId()]);
        $this->entityManager()->clear();
    }

    /**
     * Exclut une opération et saisit un ratio, pour prouver que le panneau d'un import ne les modifie pas.
     */
    private function exclureEtSaisirUnRatio(): void
    {
        $this->entityManager()->clear();
        $operations = $this->entityManager()->getRepository(Operation::class);
        $premiere = $operations->findOneBy([], ['id' => 'ASC']);
        self::assertNotNull($premiere);
        static::getContainer()->get(OperationRepository::class)->definirExclusion($premiere, true);
        $division = $operations->findOneBy(['type' => TypeOperation::Division]);
        self::assertNotNull($division);
        $division->definirRatio(F::nombre('10'));
        $this->entityManager()->flush();
        $this->entityManager()->clear();
    }

    /**
     * Contenu des tables que le panneau pourrait modifier, en texte.
     */
    private function etatDeLaBase(): string
    {
        $connexion = $this->entityManager()->getConnection();

        return json_encode([
            $connexion->fetchAllAssociative('SELECT * FROM operation ORDER BY id'),
            $connexion->fetchAllAssociative('SELECT * FROM import ORDER BY id'),
            $connexion->fetchAllAssociative('SELECT * FROM ligne ORDER BY id'),
            $connexion->fetchAllAssociative('SELECT * FROM operation_ignoree ORDER BY id'),
        ], \JSON_THROW_ON_ERROR);
    }

    /**
     * @return list<list<string>> date, instrument, code ISIN, opération, quantité, montant, calcul
     */
    private static function importees(Crawler $crawler): array
    {
        return $crawler->filter('#importees tr.element')->each(static fn (Crawler $tr): array => [
            $tr->filter('td.date')->text(),
            $tr->filter('td.instrument .nom')->text(),
            $tr->filter('td.instrument .isin')->text(),
            $tr->filter('td.type')->text(),
            $tr->filter('td.quantite')->text(),
            $tr->filter('td.montant')->text(),
            $tr->filter('td.calcul')->text(),
        ]);
    }

    /**
     * @return list<list<string>> date, instrument, code ISIN, opération, quantité, montant
     */
    private static function ignorees(Crawler $crawler): array
    {
        return $crawler->filter('#ignorees tr.element')->each(static fn (Crawler $tr): array => [
            $tr->filter('td.date')->text(),
            $tr->filter('td.instrument .nom')->text(),
            $tr->filter('td.instrument .isin')->text(),
            $tr->filter('td.type')->text(),
            $tr->filter('td.quantite')->text(),
            $tr->filter('td.montant')->text(),
        ]);
    }
}
