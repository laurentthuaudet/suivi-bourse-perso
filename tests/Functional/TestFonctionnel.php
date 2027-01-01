<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeImport;
use App\Import\ResultatSuppression;
use App\Import\SuppressionImport;
use App\Repository\CoursCw8Repository;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Double\HistoriqueCw8EnMemoire;
use App\Tests\Double\HistoriqueLigneEnMemoire;
use App\Tests\Double\HistoriqueTauxEnMemoire;
use App\Tests\Double\TauxChangeEnMemoire;
use App\Tests\Support\ClasseurExport;
use App\Tests\Support\Fabrique;
use Doctrine\Bundle\DoctrineBundle\DataCollector\DoctrineDataCollector;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Profiler\Profile;

/**
 * Parcours de l'interface ; chaque test s'exécute dans une transaction annulée (DAMA).
 */
abstract class TestFonctionnel extends WebTestCase
{
    private const string REPERE = 'debut_de_la_page';

    protected KernelBrowser $client;

    /**
     * Horloge d'un test daté ; `null` : l'horloge réelle. Elle est posée avant le cours du CW8 du jour, et retirée après le test.
     */
    protected static function horlogeSimulee(): ?MockClock
    {
        return null;
    }

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $horloge = static::horlogeSimulee();
        if (null !== $horloge) {
            Clock::set($horloge);
        }
        CoursEnMemoire::reinitialiser();
        HistoriqueCw8EnMemoire::reinitialiser();
        // Source disponible par défaut, avec un cours du jour même (sans cours sur la période demandée, elle ne répond pas, comme la vraie) :
        // un test de RG-107 la rend indisponible.
        HistoriqueCw8EnMemoire::definir('2000-01-03', '100');
        HistoriqueCw8EnMemoire::definir(Clock::get()->now()->format('Y-m-d'), '100');
        TauxChangeEnMemoire::reinitialiser();
        HistoriqueLigneEnMemoire::reinitialiser();
        HistoriqueTauxEnMemoire::reinitialiser();
    }

    protected function tearDown(): void
    {
        ClasseurExport::nettoyer();
        Clock::set(new NativeClock());
        parent::tearDown();
    }

    protected function importer(string $chemin): Crawler
    {
        return $this->importerPlusieurs([self::fichier($chemin)]);
    }

    /**
     * Envoi de plusieurs fichiers d'un coup (RG-51) : le formulaire de la boîte fournit le jeton, les fichiers sont joints à la requête.
     *
     * @param list<UploadedFile> $fichiers
     */
    protected function importerPlusieurs(array $fichiers): Crawler
    {
        $crawler = $this->client->request('GET', '/import');
        $formulaire = $crawler->filter('#formulaire-import')->form();
        $this->client->request('POST', '/import', $formulaire->getPhpValues(), ['import' => ['fichiers' => $fichiers]]);

        return $this->resultatDeLImport();
    }

    /**
     * Fichier reçu, sous le nom donné (celui du fichier par défaut) ; `$erreur` simule une erreur de réception de PHP.
     */
    protected static function fichier(string $chemin, ?string $nom = null, int $erreur = \UPLOAD_ERR_OK): UploadedFile
    {
        return new UploadedFile($chemin, $nom ?? basename($chemin), null, $erreur, true);
    }

    /**
     * Import accepté : redirection vers la liste des lignes, à jour. Import refusé : la boîte reste ouverte (422) avec ses messages.
     */
    protected function resultatDeLImport(): Crawler
    {
        if ($this->client->getResponse()->isRedirect()) {
            self::assertResponseRedirects('/');

            return $this->client->followRedirect();
        }
        self::assertResponseStatusCodeSame(422);

        return $this->client->getCrawler();
    }

    /**
     * Les requêtes suivantes sont déclarées venir d'un autre site : le jeton de sécurité est refusé, comme après expiration.
     */
    protected function expirerLaPage(): void
    {
        $this->client->setServerParameter('HTTP_SEC_FETCH_SITE', 'cross-site');
    }

    protected function actualiserLesCours(): Crawler
    {
        $crawler = $this->client->request('GET', '/');
        $this->client->submit($crawler->selectButton('Actualiser les cours')->form());
        self::assertResponseRedirects('/');

        return $this->client->followRedirect();
    }

    /**
     * @return list<string>
     */
    protected static function messages(Crawler $crawler): array
    {
        return $crawler->filter('#messages p, #messages-panneau p, #erreurs p')->each(static fn (Crawler $p): string => $p->text());
    }

    /**
     * Liens d'accessibilité d'un champ : « aria-describedby » puis « aria-invalid », `null` quand l'attribut est absent. Chaque
     * identifiant cité désigne un élément présent, et un seul.
     *
     * @return array{?string, ?string}
     */
    protected static function aria(Crawler $page, string $champ): array
    {
        $element = $page->filter($champ);
        self::assertCount(1, $element, $champ);
        $decrit = $element->attr('aria-describedby');
        foreach (null === $decrit ? [] : explode(' ', $decrit) as $id) {
            self::assertCount(1, $page->filter('#'.$id), 'Élément « '.$id.' » cité par '.$champ.'.');
        }

        return [$decrit, $element->attr('aria-invalid')];
    }

    /**
     * Cellule d'une colonne (classe CSS) pour la ligne d'un code ISIN dans la liste.
     */
    protected static function cellule(Crawler $crawler, string $isin, string $colonne): string
    {
        return $crawler->filter(\sprintf('tr.ligne[data-isin="%s"] .%s', $isin, $colonne))->text();
    }

    /**
     * Cours de clôture du CW8 déjà conservés en base (RG-106), jour « AAAA-MM-JJ » => clôture.
     *
     * @param array<string, string> $cours
     */
    protected function conserverCoursCw8(array $cours): void
    {
        static::getContainer()->get(CoursCw8Repository::class)->remplacer(array_map(Fabrique::nombre(...), $cours));
    }

    /**
     * Cours du CW8 conservés en base, jour => clôture.
     *
     * @return array<string, string>
     */
    protected function coursCw8Conserves(): array
    {
        $cours = [];
        foreach ($this->entityManager()->getConnection()->fetchAllKeyValue('SELECT jour, cloture FROM cours_cw8 ORDER BY jour') as $jour => $cloture) {
            if (!\is_string($jour) || !\is_string($cloture)) {
                throw new \UnexpectedValueException('Cours du CW8 illisible.');
            }
            $cours[$jour] = $cloture;
        }

        return $cours;
    }

    /**
     * Nombre de requêtes SQL exécutées par une page.
     */
    protected function nombreDeRequetes(string $adresse): int
    {
        return \count($this->requetesSql($adresse));
    }

    /**
     * Requêtes SQL exécutées par une page ; un panneau est demandé comme par Turbo.
     *
     * @return list<string>
     */
    protected function requetesSql(string $adresse): array
    {
        $this->client->enableProfiler();
        static::getContainer()->get(Connection::class)->executeQuery('SELECT 1 AS '.self::REPERE);
        $this->client->request('GET', $adresse, server: str_starts_with($adresse, '/ligne/') ? ['HTTP_TURBO_FRAME' => 'panneau'] : []);
        self::assertResponseIsSuccessful();
        $profil = $this->client->getProfile();
        self::assertInstanceOf(Profile::class, $profil);
        $collecteur = $profil->getCollector('db');
        self::assertInstanceOf(DoctrineDataCollector::class, $collecteur);

        // Seules les requêtes qui suivent le repère comptent : le collecteur contient parfois celles de la mise en place.
        $toutes = [];
        foreach ($collecteur->getQueries() as $requetes) {
            foreach (is_iterable($requetes) ? $requetes : [] as $requete) {
                $sql = \is_array($requete) ? ($requete['sql'] ?? '') : '';
                self::assertIsString($sql);
                $toutes[] = $sql;
            }
        }
        $reperes = array_keys(array_filter($toutes, static fn (string $sql): bool => str_contains($sql, self::REPERE)));

        return [] === $reperes ? $toutes : \array_slice($toutes, array_last($reperes) + 1);
    }

    protected function entityManager(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    /**
     * Enregistre une ligne et ses opérations construites avec la Fabrique (import passé en paramètre).
     *
     * @param list<Operation> $operations
     */
    protected function enregistrer(Ligne $ligne, array $operations): Ligne
    {
        $em = $this->entityManager();
        $em->persist($ligne);
        foreach ($operations as $operation) {
            $em->persist($operation->import);
            $em->persist($operation);
        }
        $em->flush();

        return $ligne;
    }

    protected static function nouvelImport(): Import
    {
        return new Import(TypeImport::Operations, 'test.xlsx', new \DateTimeImmutable('2026-01-01'));
    }

    /**
     * Import le plus récent enregistré.
     */
    protected function dernierImport(): Import
    {
        $import = $this->entityManager()->getRepository(Import::class)->findOneBy([], ['id' => 'DESC']);
        self::assertNotNull($import, 'Aucun import.');

        return $import;
    }

    /**
     * Supprime un import par le service, comme le ferait la confirmation (RG-32) ; l'entity manager du test est vidé.
     */
    protected function supprimerImport(Import $import): ?ResultatSuppression
    {
        $id = $import->getId();
        self::assertNotNull($id);
        $resultat = static::getContainer()->get(SuppressionImport::class)->supprimer($id);
        $this->entityManager()->clear();

        return $resultat;
    }

    protected function nombreOperations(): int
    {
        return $this->entityManager()->getRepository(Operation::class)->count([]);
    }

    protected function ligne(string $isin): Ligne
    {
        $ligne = $this->entityManager()->getRepository(Ligne::class)->findOneBy(['isin' => $isin]);
        self::assertNotNull($ligne, 'Ligne '.$isin.' introuvable.');

        return $ligne;
    }

    /**
     * @return list<Operation>
     */
    protected function operations(string $isin): array
    {
        return $this->entityManager()->getRepository(Operation::class)->findBy(['ligne' => $this->ligne($isin)], ['date' => 'ASC', 'id' => 'ASC']);
    }
}
