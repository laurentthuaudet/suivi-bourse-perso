<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeImport;
use App\Import\ResultatSuppression;
use App\Import\SuppressionImport;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Double\TauxChangeEnMemoire;
use App\Tests\Support\ClasseurExport;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Parcours de l'interface ; chaque test s'exécute dans une transaction annulée (DAMA).
 */
abstract class TestFonctionnel extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        CoursEnMemoire::reinitialiser();
        TauxChangeEnMemoire::reinitialiser();
    }

    protected function tearDown(): void
    {
        ClasseurExport::nettoyer();
        parent::tearDown();
    }

    protected function importer(string $chemin): Crawler
    {
        $crawler = $this->client->request('GET', '/import');
        $formulaire = $crawler->filter('#formulaire-import')->form();
        $champ = $formulaire['import[fichier]'];
        self::assertInstanceOf(\Symfony\Component\DomCrawler\Field\FileFormField::class, $champ);
        $champ->upload($chemin);
        $this->client->submit($formulaire);

        return $this->resultatDeLImport();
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
        return $crawler->filter('#messages p, #erreurs p')->each(static fn (Crawler $p): string => $p->text());
    }

    /**
     * Cellule d'une colonne (classe CSS) pour la ligne d'un code ISIN dans la liste.
     */
    protected static function cellule(Crawler $crawler, string $isin, string $colonne): string
    {
        return $crawler->filter(\sprintf('tr.ligne[data-isin="%s"] td.%s', $isin, $colonne))->text();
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
