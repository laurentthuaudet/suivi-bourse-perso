<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Cours\DivisionPubliee;
use App\Cours\EtatHistorique;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Repository\CoursLigneRepository;
use App\Repository\EtatHistoriqueLigneRepository;
use App\Tests\Support\Fabrique as F;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Base des tests d'écran d'une période choisie, données fictives : nous sommes le 01/12/2026. Une ligne « détenue » porte 10 actions achetées
 * le 08/01/2024, au cours d'aujourd'hui et aux clôtures données.
 */
abstract class TestEcranPeriode extends TestFonctionnel
{
    /** « 1 an » : du 01/12/2025 au 01/12/2026. */
    protected const string UN_AN = '?periode=1an';

    protected static function horlogeSimulee(): MockClock
    {
        return new MockClock('2026-12-01 10:00:00', 'UTC');
    }

    /**
     * @param array<string, string> $cours     clôtures conservées, jour => cours
     * @param string|null           $actuel    cours d'aujourd'hui
     * @param list<DivisionPubliee> $divisions
     */
    protected function detenue(string $nom, string $isin, ?string $actuel, array $cours = [], string $achat = '-1000', string $devise = 'EUR', array $divisions = []): Ligne
    {
        $ligne = F::ligne($nom, $isin, $actuel, null === $actuel ? null : '2026-12-01');
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-08', '10', $achat, self::nouvelImport())]);
        $this->conserver($ligne, $cours, $devise, $divisions);

        return $ligne;
    }

    /**
     * Ligne entièrement vendue le 01/03/2024 : « 1 an » la masque.
     */
    protected function soldee(string $nom, string $isin): Ligne
    {
        $ligne = F::ligne($nom, $isin);
        $import = self::nouvelImport();

        return $this->enregistrer($ligne, [F::achat($ligne, '2024-01-08', '10', '-1000', $import), F::vente($ligne, '2024-03-01', '10', '1100', $import)]);
    }

    /**
     * @param list<Operation> $operations
     */
    protected function ajouter(Ligne $ligne, array $operations): void
    {
        // La ligne a pu être détachée par une requête précédente.
        $this->enregistrer($this->entityManager()->getReference(Ligne::class, self::id($ligne)) ?? $ligne, $operations);
    }

    /**
     * @param array<string, string> $cours
     * @param list<DivisionPubliee> $divisions
     */
    protected function conserver(Ligne $ligne, array $cours, string $devise = 'EUR', array $divisions = []): void
    {
        static::getContainer()->get(CoursLigneRepository::class)->completer(self::id($ligne), array_map(F::nombre(...), $cours), $divisions);
        static::getContainer()->get(EtatHistoriqueLigneRepository::class)->ecrire(self::id($ligne), new EtatHistorique($devise));
    }

    protected static function id(Ligne $ligne): int
    {
        return $ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.');
    }

    protected function page(string $adresse): Crawler
    {
        $page = $this->client->request('GET', $adresse);
        self::assertResponseIsSuccessful();

        return $page;
    }

    /**
     * Cadre du panneau d'une ligne, comme demandé par la liste.
     */
    protected function panneau(Ligne $ligne, string $requete = self::UN_AN): Crawler
    {
        $page = $this->client->request('GET', '/ligne/'.self::id($ligne).$requete, server: ['HTTP_TURBO_FRAME' => 'panneau']);
        self::assertResponseIsSuccessful();

        return $page;
    }

    /**
     * Textes des éléments d'un sélecteur.
     *
     * @return list<string>
     */
    protected static function textes(Crawler $page, string $selecteur): array
    {
        return $page->filter($selecteur)->each(static fn (Crawler $element): string => $element->text());
    }

    /**
     * Valeur d'un chiffre clé de la liste ou d'un panneau.
     */
    protected static function chiffre(Crawler $page, string $id): string
    {
        return $page->filter('#'.$id.' dd')->first()->text();
    }
}
