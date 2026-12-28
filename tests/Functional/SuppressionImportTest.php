<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeImport;
use App\Import\SuppressionImport;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use App\Tests\Support\JeuDEssai as Jeu;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\ORM\Events;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Page « Imports », confirmation et suppression d'un import (RG-30 à RG-35).
 */
final class SuppressionImportTest extends TestFonctionnel
{
    private const string DEJA_SUPPRIME = 'Cet import a déjà été supprimé.';

    // RG-30 — Liste des imports

    #[TestDox('RG-30 — Deux imports : « titres » avant « operations », chacun avec un bouton « Supprimer » (scénario)')]
    public function testRG30DeuxImports(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $this->importer(Classeur::titres(Jeu::titres()));

        $crawler = $this->client->request('GET', '/imports');

        self::assertResponseIsSuccessful();
        self::assertSame(['Importé le', 'Fichier', 'Export', 'Opérations importées', 'Opérations ignorées', ''], $crawler->filter('#imports thead th')->each(static fn (Crawler $th): string => $th->text()));
        self::assertSame(
            [['Opérations sur titres', '2', '0'], ['Opérations', '9', '0']],
            $crawler->filter('#imports tr.import')->each(static fn (Crawler $tr): array => [$tr->filter('td.export')->text(), $tr->filter('td.importees')->text(), $tr->filter('td.ignorees')->text()]),
        );
        self::assertCount(2, $crawler->filter('#imports button.supprimer'));
    }

    #[TestDox('RG-30 — Lien « Imports » depuis la liste des lignes')]
    public function testRG30LienDepuisLaListe(): void
    {
        $crawler = $this->client->request('GET', '/');

        $this->client->click($crawler->selectLink('Imports')->link());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'Imports');
    }

    #[TestDox('RG-30 — Aucun import : « Aucun import. Importez un export de votre courtier. »')]
    public function testRG30AucunImport(): void
    {
        $crawler = $this->client->request('GET', '/imports');

        self::assertSame('Aucun import. Importez un export de votre courtier.', $crawler->filter('#aucun-import')->text());
        self::assertCount(0, $crawler->filter('#imports'));
    }

    #[TestDox('RG-30 — Import n\'ayant créé aucune opération (fichier vide) : listé avec 0, supprimable')]
    public function testRG30ImportSansOperation(): void
    {
        $this->importer(Classeur::operations([]));

        $crawler = $this->client->request('GET', '/imports');

        self::assertSame(['0', '0'], [$crawler->filter('td.importees')->text(), $crawler->filter('td.ignorees')->text()]);
        self::assertCount(1, $crawler->filter('button.supprimer'));
    }

    #[TestDox('RG-30 — Import dont toutes les opérations sont ignorées : listé avec 0 importée')]
    public function testRG30ImportToutIgnore(): void
    {
        $fichier = Classeur::operations(Jeu::operations());
        $this->importer($fichier);
        $this->importer($fichier);

        $crawler = $this->client->request('GET', '/imports');

        self::assertSame(['0', '9'], [$crawler->filter('tr.import')->first()->filter('td.importees')->text(), $crawler->filter('tr.import')->first()->filter('td.ignorees')->text()]);
    }

    /**
     * @param \Closure(): string $fichier
     */
    #[TestDox('RG-30 — Fichier refusé (RG-02, RG-03, RG-20) : n\'apparaît pas dans la liste')]
    #[DataProvider('fichiersRefuses')]
    public function testRG30FichierRefuse(\Closure $fichier): void
    {
        $this->importer($fichier());

        $crawler = $this->client->request('GET', '/imports');

        self::assertCount(0, $crawler->filter('#imports'));
        self::assertCount(1, $crawler->filter('#aucun-import'));
    }

    /**
     * @return iterable<string, array{\Closure(): string}>
     */
    public static function fichiersRefuses(): iterable
    {
        yield 'RG-02 — fichier CSV' => [static fn (): string => Classeur::fichierBrut("ID;Date\n1;05/01/2021\n", '.csv')];
        yield 'RG-03 — type d\'opération « Coupon »' => [static fn (): string => Classeur::operations([Classeur::operation('1003', '15/03/2022', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Coupon', 3, '150.00 EUR', 10)])];
        yield 'RG-20 — fichier de 3 Mo' => [static fn (): string => Classeur::aLaTaille(Classeur::operations(Jeu::operations()), 3 * 1024 * 1024)];
    }

    #[TestDox('RG-30 — Deux imports du même fichier : deux entrées distinctes')]
    public function testRG30MemeFichierDeuxFois(): void
    {
        $fichier = Classeur::operations(Jeu::operations());
        $this->importer($fichier);
        $this->importer($fichier);

        $crawler = $this->client->request('GET', '/imports');

        self::assertCount(2, $crawler->filter('tr.import'));
    }

    #[TestDox('RG-30 — Tri du plus récent au plus ancien, à la même date et heure le dernier importé en premier')]
    public function testRG30Tri(): void
    {
        $meme = $this->utc('2026-12-01 10:00:00');
        $premier = new Import(TypeImport::Operations, 'premier.xlsx', $meme);
        $second = new Import(TypeImport::Operations, 'second.xlsx', $meme);
        $ancien = new Import(TypeImport::Operations, 'ancien.xlsx', $this->utc('2026-11-01 10:00:00'));
        $recent = new Import(TypeImport::Operations, 'recent.xlsx', $this->utc('2026-12-02 10:00:00'));
        foreach ([$ancien, $premier, $second, $recent] as $import) {
            $this->entityManager()->persist($import);
        }
        $this->entityManager()->flush();

        $crawler = $this->client->request('GET', '/imports');

        self::assertSame(['recent.xlsx', 'second.xlsx', 'premier.xlsx', 'ancien.xlsx'], $crawler->filter('td.fichier')->each(static fn (Crawler $td): string => $td->text()));
    }

    /**
     * @param string $utc date enregistrée (UTC)
     */
    #[TestDox('RG-30 / RG-31 — Date enregistrée en UTC affichée à l\'heure de Paris, imports passés compris')]
    #[DataProvider('datesDImport')]
    public function testRG30HeureDeParis(string $utc, string $paris): void
    {
        $import = new Import(TypeImport::Operations, 'passe.xlsx', $this->utc($utc));
        $this->entityManager()->persist($import);
        $this->entityManager()->flush();

        $liste = $this->client->request('GET', '/imports');
        self::assertSame($paris, $liste->filter('td.importe-le')->text());

        $confirmation = $this->confirmation($import);
        self::assertStringContainsString(\sprintf('du %s ?', $paris), $confirmation->filter('#confirmation')->text());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function datesDImport(): iterable
    {
        yield 'RG-30 — scénario Heure de Paris' => ['2026-12-02 13:05:00', '02/12/2026 14:05'];
        yield 'RG-30 — hiver, passage au jour suivant' => ['2026-12-01 23:30:00', '02/12/2026 00:30'];
        yield 'RG-30 — été' => ['2026-07-01 12:00:00', '01/07/2026 14:00'];
    }

    // RG-31 — Confirmation

    #[TestDox('RG-31 — Texte de confirmation avec les trois nombres ; la confirmation elle-même ne supprime rien')]
    public function testRG31Confirmation(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $import = $this->dernierImport();

        $crawler = $this->confirmation($import);

        self::assertSame(
            \sprintf('Supprimer l\'import « %s » du %s ? Seront supprimés : 9 opération(s), 0 ratio(s) de division saisi(s), 0 effet(s) d\'événement de titres saisi(s) et 4 ligne(s) sans autre opération. Cette suppression est définitive.', $import->nomFichier, self::heureDeParis($import)),
            $crawler->filter('#confirmation')->text(),
        );
        self::assertCount(1, $crawler->selectButton('Confirmer la suppression'));
        self::assertCount(1, $crawler->selectButton('Annuler'));
        self::assertSame(9, $this->nombreOperations());
    }

    #[TestDox('RG-31 — Ratio saisi compté, division sans ratio non comptée')]
    public function testRG31RatiosComptes(): void
    {
        $import = $this->importNvidia();

        self::assertStringContainsString('1 ratio(s) de division saisi(s)', $this->confirmation($import)->filter('#confirmation')->text());

        $this->entityManager()->createQuery('UPDATE '.Operation::class.' o SET o.ratioDivision = NULL')->execute();

        self::assertStringContainsString('0 ratio(s) de division saisi(s)', $this->confirmation($import)->filter('#confirmation')->text());
    }

    #[TestDox('RG-31 — Aucun ratio saisi ni ligne à supprimer : le nombre 0 est affiché')]
    public function testRG31ZeroAffiche(): void
    {
        $lvmh = F::ligne('LVMH', Jeu::LVMH);
        $import = self::nouvelImport();
        $this->enregistrer($lvmh, [F::achat($lvmh, '2024-01-10', '1', '-10', self::nouvelImport()), F::achat($lvmh, '2024-02-10', '1', '-10', $import)]);

        self::assertStringContainsString('Seront supprimés : 1 opération(s), 0 ratio(s) de division saisi(s), 0 effet(s) d\'événement de titres saisi(s) et 0 ligne(s) sans autre opération.', $this->confirmation($import)->filter('#confirmation')->text());
    }

    #[TestDox('RG-31 — Clic sur « Annuler » : rien n\'est supprimé, retour à la page « Imports » (scénario)')]
    public function testRG31Annuler(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $liste = $this->client->request('GET', '/imports');
        $confirmation = $this->client->submit($liste->selectButton('Supprimer')->form());

        $retour = $this->client->submit($confirmation->selectButton('Annuler')->form());

        self::assertSame('/imports', parse_url($this->client->getRequest()->getUri(), \PHP_URL_PATH));
        self::assertCount(1, $retour->filter('tr.import'));
        self::assertSame(9, $this->nombreOperations());
    }

    #[TestDox('RG-31 — Confirmation envoyée après expiration de la session : rien n\'est supprimé, « La page a expiré… »')]
    public function testRG31PageExpiree(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $confirmation = $this->confirmation($this->dernierImport());
        $this->expirerLaPage();

        $this->client->submit($confirmation->selectButton('Confirmer la suppression')->form());

        self::assertResponseRedirects('/imports');
        self::assertSame(['La page a expiré : rechargez-la puis recommencez.'], self::messages($this->client->followRedirect()));
        self::assertSame(9, $this->nombreOperations());
    }

    // RG-32 — Suppression

    #[TestDox('RG-32 — Suppression de l\'unique import de 9 opérations sur 4 lignes, puis réimport du même fichier (scénario)')]
    public function testRG32SuppressionPuisReimport(): void
    {
        $fichier = Classeur::operations(Jeu::operations());
        $this->importer($fichier);

        $crawler = $this->supprimerParLInterface($this->dernierImport());
        self::assertSame(['Import supprimé : 9 opération(s) et 4 ligne(s) supprimée(s).'], self::messages($crawler));
        self::assertCount(0, $crawler->filter('tr.import'));
        self::assertSame(0, $this->nombreOperations());

        self::assertSame(['9 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($this->importer($fichier)));
    }

    #[TestDox('RG-32 — Réimport d\'un export « Opérations sur titres » après suppression : opération importée (0 ignorée), division sans ratio')]
    public function testRG32ReimportDivisionSansRatio(): void
    {
        $import = $this->importNvidia();
        self::assertSame('10.000000', $this->operations(Jeu::NVIDIA)[0]->ratioDivision()?->value);

        $this->supprimerParLInterface($import);
        self::assertSame(0, $this->nombreOperations());

        $crawler = $this->importer(Classeur::titres([Jeu::titres()[1]]));

        self::assertSame(['1 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($crawler));
        $operations = $this->operations(Jeu::NVIDIA);
        self::assertCount(1, $operations);
        self::assertNull($operations[0]->ratioDivision());
    }

    #[TestDox('RG-32 — Opérations des autres imports sur la même ligne conservées avec leurs ratios ; ratios de l\'import supprimé supprimés')]
    public function testRG32AutresImportsConserves(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', Jeu::NVIDIA, '150', '2026-11-28');
        $importAchats = self::nouvelImport();
        $importDivisions = self::nouvelImport();
        $conservee = F::division($ligne, '2022-06-10', '4', $importAchats);
        $supprimee = F::division($ligne, '2024-06-10', '10', $importDivisions);
        $this->enregistrer($ligne, [F::achat($ligne, '2023-01-10', '5', '-925.30', $importAchats), $conservee, $supprimee]);

        $this->supprimerImport($importDivisions);

        $restantes = $this->operations(Jeu::NVIDIA);
        self::assertCount(2, $restantes);
        self::assertSame('4.000000', array_find($restantes, static fn (Operation $o): bool => $o->getId() === $conservee->getId())?->ratioDivision()?->value);
        self::assertNull($this->entityManager()->find(Operation::class, $supprimee->getId()));
    }

    #[TestDox('RG-32 — Import n\'ayant créé aucune opération : retiré de la liste, « 0 opération(s) et 0 ligne(s) supprimée(s). »')]
    public function testRG32ImportSansOperation(): void
    {
        $this->importer(Classeur::operations([]));

        $crawler = $this->supprimerParLInterface($this->dernierImport());

        self::assertSame(['Import supprimé : 0 opération(s) et 0 ligne(s) supprimée(s).'], self::messages($crawler));
        self::assertCount(0, $crawler->filter('tr.import'));
    }

    #[TestDox('RG-32 — Import dont toutes les opérations ont été ignorées : supprimé sans toucher aux opérations de l\'autre import')]
    public function testRG32ImportToutIgnore(): void
    {
        $fichier = Classeur::operations(Jeu::operations());
        $this->importer($fichier);
        $this->importer($fichier);

        $crawler = $this->supprimerParLInterface($this->dernierImport());

        self::assertSame(['Import supprimé : 0 opération(s) et 0 ligne(s) supprimée(s).'], self::messages($crawler));
        self::assertCount(1, $crawler->filter('tr.import'));
        self::assertSame(9, $this->nombreOperations());
    }

    #[TestDox('RG-32 — Incident pendant la suppression : tout est conservé, aucune suppression partielle')]
    public function testRG32Incident(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $id = $this->dernierImport()->getId();
        self::assertNotNull($id);
        $this->entityManager()->clear();
        $this->entityManager()->getEventManager()->addEventListener(Events::preRemove, new class {
            public function preRemove(PreRemoveEventArgs $args): void
            {
                if ($args->getObject() instanceof Import) {
                    throw new \RuntimeException('Incident simulé.');
                }
            }
        });

        try {
            static::getContainer()->get(SuppressionImport::class)->supprimer($id);
            self::fail('L\'incident devait remonter.');
        } catch (\RuntimeException $incident) {
            self::assertSame('Incident simulé.', $incident->getMessage());
        }

        static::getContainer()->get('doctrine')->resetManager();
        self::assertSame(9, $this->nombreOperations());
        self::assertSame(4, $this->entityManager()->getRepository(Ligne::class)->count([]));
        self::assertNotNull($this->entityManager()->find(Import::class, $id));
    }

    #[TestDox('RG-32 — Achats supprimés, ventes d\'un autre import conservées : quantité négative, « Soldée », performance sur les flux restants')]
    public function testRG32VentesSeules(): void
    {
        $ligne = F::ligne('Sanofi', Jeu::SANOFI);
        $importAchats = self::nouvelImport();
        $importVentes = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2021-01-10', '3', '-240', $importAchats), F::vente($ligne, '2022-01-10', '3', '300', $importVentes)]);
        $this->supprimerImport($importAchats);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('Soldée', self::cellule($crawler, Jeu::SANOFI, 'statut'));
        self::assertSame('—', self::cellule($crawler, Jeu::SANOFI, 'performance'));
    }

    #[TestDox('RG-32 — Achats supprimés, achat et vente d\'un autre import conservés : « Soldée », performance de 20,00 % sur les flux restants (RG-12)')]
    public function testRG32FluxRestantsAvecTaux(): void
    {
        $ligne = F::ligne('Sanofi', Jeu::SANOFI);
        $importSupprime = self::nouvelImport();
        $importConserve = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::achat($ligne, '2021-01-10', '1', '-240', $importSupprime),
            F::achat($ligne, '2022-01-10', '3', '-100', $importConserve),
            F::vente($ligne, '2023-01-10', '3', '120', $importConserve),
        ]);
        $this->supprimerImport($importSupprime);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('Soldée', self::cellule($crawler, Jeu::SANOFI, 'statut'));
        self::assertSame('20,00 %', self::cellule($crawler, Jeu::SANOFI, 'performance'));
    }

    // RG-33 — Lignes sans opération

    #[TestDox('RG-33 — Ligne alimentée par deux imports : conservée avec le seul achat de l\'autre import et son dernier cours (scénario)')]
    public function testRG33LigneAlimenteeParDeuxImports(): void
    {
        $ligne = F::ligne('LVMH', Jeu::LVMH, '700', '2026-11-28');
        $supprime = self::nouvelImport();
        $autre = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-10', '1', '-600', $autre), F::achat($ligne, '2025-01-10', '1', '-650', $supprime)]);

        $resultat = $this->supprimerImport($supprime);

        self::assertSame('Import supprimé : 1 opération(s) et 0 ligne(s) supprimée(s).', $resultat?->message());
        self::assertCount(1, $this->operations(Jeu::LVMH));
        self::assertSame('700.000000', $this->ligne(Jeu::LVMH)->coursEur()?->value);
    }

    #[TestDox('RG-33 — Ligne sans autre opération : supprimée avec son dernier cours ; plus aucune ligne : « Aucune ligne… »')]
    public function testRG33LigneVideSupprimee(): void
    {
        $ligne = F::ligne('LVMH', Jeu::LVMH, '700', '2026-11-28');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-10', '1', '-600', $import)]);

        $resultat = $this->supprimerImport($import);

        self::assertSame('Import supprimé : 1 opération(s) et 1 ligne(s) supprimée(s).', $resultat?->message());
        self::assertSame(0, $this->entityManager()->getRepository(Ligne::class)->count([]));
        self::assertSame('Aucune ligne. Importez un export de votre courtier.', $this->client->request('GET', '/')->filter('#aucune-ligne')->text());
    }

    #[TestDox('RG-33 — Ligne dont il ne reste qu\'un dividende : conservée, « Soldée »')]
    public function testRG33DividendeSeul(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $this->importer(Classeur::titres(Jeu::titres()));
        $importOperations = $this->entityManager()->getRepository(Import::class)->findOneBy(['type' => TypeImport::Operations]);
        self::assertNotNull($importOperations);

        $resultat = $this->supprimerImport($importOperations);

        self::assertSame('Import supprimé : 9 opération(s) et 2 ligne(s) supprimée(s).', $resultat?->message());
        $crawler = $this->client->request('GET', '/');
        self::assertSame('Soldée', self::cellule($crawler, Jeu::SANOFI, 'statut'));
        self::assertCount(1, $this->operations(Jeu::SANOFI));
    }

    #[TestDox('RG-33 — Ligne déjà sans opération et sans lien avec l\'import : non touchée, non comptée')]
    public function testRG33LigneSansOperationNonTouchee(): void
    {
        $orpheline = F::ligne('Orpheline', 'FR0000000009');
        $this->entityManager()->persist($orpheline);
        $this->entityManager()->flush();
        $this->importer(Classeur::operations(Jeu::operations()));

        $resultat = $this->supprimerImport($this->dernierImport());

        self::assertSame('Import supprimé : 9 opération(s) et 4 ligne(s) supprimée(s).', $resultat?->message());
        self::assertSame('Orpheline', $this->ligne('FR0000000009')->instrument);
    }

    // RG-34 — Avertissement

    /**
     * @param array{type: TypeImport, date: string, ignorees: int} $autre
     */
    #[TestDox('RG-34 — Avertissement sur les opérations ignorées par un import plus récent')]
    #[DataProvider('importsPlusRecents')]
    public function testRG34Avertissement(array $autre, bool $avertissementAttendu, bool $importAvecOperation = true): void
    {
        $import = $this->importAvecIgnorees(TypeImport::Operations, '2026-11-01 10:00:00', 0, $importAvecOperation);
        $this->importAvecIgnorees($autre['type'], $autre['date'], $autre['ignorees'], true);

        $crawler = $this->confirmation($import);

        self::assertCount($avertissementAttendu ? 1 : 0, $crawler->filter('#avertissement'));
        if ($avertissementAttendu) {
            self::assertSame('Des imports plus récents ont ignoré des opérations déjà présentes. Si elles viennent de cet import, elles seront aussi supprimées : réimportez ensuite les fichiers plus récents.', $crawler->filter('#avertissement')->text());
        }
    }

    /**
     * @return iterable<string, array{array{type: TypeImport, date: string, ignorees: int}, bool, 2?: bool}>
     */
    public static function importsPlusRecents(): iterable
    {
        yield 'RG-34 — scénario : plus récent, même export, 3 ignorées' => [['type' => TypeImport::Operations, 'date' => '2026-11-02 10:00:00', 'ignorees' => 3], true];
        yield 'RG-34 — même date et heure, importé après, même export, ignorées' => [['type' => TypeImport::Operations, 'date' => '2026-11-01 10:00:00', 'ignorees' => 3], true];
        yield 'RG-34 — plus récent, même export, 0 ignorée' => [['type' => TypeImport::Operations, 'date' => '2026-11-02 10:00:00', 'ignorees' => 0], false];
        yield 'RG-34 — plus récent, autre export, ignorées' => [['type' => TypeImport::OperationsSurTitres, 'date' => '2026-11-02 10:00:00', 'ignorees' => 3], false];
        yield 'RG-34 — plus ancien, même export, ignorées' => [['type' => TypeImport::Operations, 'date' => '2026-10-01 10:00:00', 'ignorees' => 3], false];
        yield 'RG-34 — import à supprimer sans opération' => [['type' => TypeImport::Operations, 'date' => '2026-11-02 10:00:00', 'ignorees' => 3], false, false];
    }

    // RG-35 — Import déjà supprimé

    #[TestDox('RG-35 — Suppression confirmée depuis un autre onglet : « Cet import a déjà été supprimé. », rien d\'autre supprimé (scénario)')]
    public function testRG35ConfirmationApresSuppression(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $this->importer(Classeur::titres(Jeu::titres()));
        $titres = $this->dernierImport();
        $confirmation = $this->confirmation($titres);
        $this->supprimerImport($titres);

        $this->client->submit($confirmation->selectButton('Confirmer la suppression')->form());

        self::assertResponseRedirects('/imports');
        self::assertSame([self::DEJA_SUPPRIME], self::messages($this->client->followRedirect()));
        self::assertSame(9, $this->nombreOperations());
    }

    #[TestDox('RG-35 — Import déjà supprimé à l\'ouverture de la confirmation : même message sur la page « Imports »')]
    public function testRG35OuvertureApresSuppression(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $import = $this->dernierImport();
        $id = $import->getId();
        $this->supprimerImport($import);

        $this->client->request('GET', '/imports/'.$id.'/suppression');

        self::assertResponseRedirects('/imports');
        self::assertSame([self::DEJA_SUPPRIME], self::messages($this->client->followRedirect()));
    }

    #[TestDox('RG-35 — Import qui n\'a jamais existé : service sans effet, résultat « déjà supprimé »')]
    public function testRG35ServiceImportInconnu(): void
    {
        self::assertNull(static::getContainer()->get(SuppressionImport::class)->supprimer(999999));
    }

    // Aides

    private function utc(string $date): \DateTimeImmutable
    {
        return new \DateTimeImmutable($date, new \DateTimeZone('UTC'));
    }

    private static function heureDeParis(Import $import): string
    {
        return $import->importeLe->setTimezone(new \DateTimeZone('Europe/Paris'))->format('d/m/Y H:i');
    }

    private function confirmation(Import $import): Crawler
    {
        $crawler = $this->client->request('GET', '/imports/'.$import->getId().'/suppression');
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    private function supprimerParLInterface(Import $import): Crawler
    {
        $confirmation = $this->confirmation($import);
        $this->client->submit($confirmation->selectButton('Confirmer la suppression')->form());
        self::assertResponseRedirects('/imports');

        return $this->client->followRedirect();
    }

    /**
     * Importe l'export « Opérations sur titres » de la division NVIDIA et y saisit le ratio 10.
     */
    private function importNvidia(): Import
    {
        $this->importer(Classeur::titres([Jeu::titres()[1]]));
        $division = $this->operations(Jeu::NVIDIA)[0];
        $division->definirRatio(F::nombre('10'));
        $this->entityManager()->flush();

        return $this->dernierImport();
    }

    private function importAvecIgnorees(TypeImport $type, string $dateUtc, int $nbIgnorees, bool $avecOperation): Import
    {
        $import = new Import($type, 'fichier.xlsx', $this->utc($dateUtc));
        $import->consigner($avecOperation ? 1 : 0, $nbIgnorees);
        $this->entityManager()->persist($import);
        if ($avecOperation) {
            $ligne = $this->entityManager()->getRepository(Ligne::class)->findOneBy(['isin' => Jeu::LVMH]) ?? F::ligne('LVMH', Jeu::LVMH);
            $this->entityManager()->persist($ligne);
            $this->entityManager()->persist(F::achat($ligne, '2024-01-10', '1', '-10', $import));
        }
        $this->entityManager()->flush();

        return $import;
    }
}
