<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Cours\DivisionPubliee;
use App\Cours\EtatHistorique;
use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Repository\CoursLigneRepository;
use App\Repository\EtatHistoriqueLigneRepository;
use App\Repository\TauxChangeRepository;
use App\Tests\Support\Fabrique as F;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Bridge\Doctrine\DataCollector\DoctrineDataCollector;
use Symfony\Component\HttpKernel\Profiler\Profile;

/**
 * Division des cours en ligne absente des opérations, signalée dans le message de la liste (RG-249, RG-190), et coût de sa recherche.
 */
final class DivisionNonSuivieTest extends TestEffets
{
    private const string MOTIF = 'Alpha : division du 10/06/2024 absente de vos opérations';
    private const string REPERE = 'debut_de_la_liste';

    #[TestDox('RG-249 / RG-190 — Division publiée pendant la détention et absente des opérations : motif à la date de la frise, quantité inchangée (scénario)')]
    public function testRG249DivisionManquante(): void
    {
        $alpha = $this->alpha('10');
        $this->tracer($alpha, [self::division('2024-06-10')]);

        $liste = $this->liste();

        self::assertSame([self::MOTIF], self::textes($liste, '#lignes-a-corriger li'));
        self::assertSame('10 actions', self::cellule($liste, self::ALPHA, 'statut'));
        self::assertStringContainsString('du 10/06/2024', $this->panneau($alpha)->filter('#frise-division-non-suivie')->text());
    }

    #[TestDox('RG-249 — Plusieurs divisions absentes : date de la plus ancienne, comme la frise')]
    public function testRG249PlusAncienne(): void
    {
        $alpha = $this->alpha('10');
        $this->tracer($alpha, [self::division('2025-03-03'), self::division('2024-06-10')]);

        self::assertSame([self::MOTIF], self::textes($this->liste(), '#lignes-a-corriger li'));
        self::assertStringContainsString('du 10/06/2024', $this->panneau($alpha)->filter('#frise-division-non-suivie')->text());
    }

    #[TestDox('RG-249 — Division publiée hors détention : pas de motif')]
    public function testRG249HorsDetention(): void
    {
        $alpha = $this->alpha('10');
        $this->tracer($alpha, [self::division('2020-06-10')]);

        self::assertCount(0, $this->liste()->filter('#lignes-a-corriger'));
    }

    #[TestDox('RG-249 — Ligne soldée : pas de motif')]
    public function testRG249LigneSoldee(): void
    {
        $alpha = $this->alpha('10');
        $this->ajouter($alpha, F::vente($this->ligne(self::ALPHA), '2025-09-01', '10', '1500', self::nouvelImport()));
        $this->tracer($alpha, [self::division('2024-06-10')]);

        self::assertCount(0, $this->liste()->filter('#lignes-a-corriger'));
    }

    #[TestDox('RG-249 / RG-178 / RG-179 / RG-188 / RG-236 — Frise sans courbe de la valeur : pas de motif, et pas de message de RG-189 sur la frise')]
    #[DataProvider('courbesAbsentes')]
    public function testRG249SansCourbe(string $cas): void
    {
        $alpha = $this->alpha('10');
        $divisions = [self::division('2024-06-10')];
        match ($cas) {
            'cours' => $this->tracer($alpha, $divisions, ['2022-01-03' => '10', '2026-12-08' => '12']),
            'taux' => $this->tracer($alpha, $divisions, devise: 'USD'),
            default => $this->tracer($alpha, $divisions),
        };
        if ('ratio' === $cas) {
            $this->ajouter($alpha, F::division($this->ligne(self::ALPHA), '2023-01-02', null, self::nouvelImport()));
        }
        if ('division introuvable' === $cas) {
            $this->ajouter($alpha, F::division($this->ligne(self::ALPHA), '2023-01-02', '3', self::nouvelImport()));
        }
        if ('ancien titre' === $cas) {
            $ancien = $this->creer('Alpha ancien', self::BETA, '10');
            $this->rattacher($ancien, $alpha, '2023-06-12', '10', '10');
        }

        $liste = $this->liste();

        self::assertStringNotContainsString('absente de vos opérations', $liste->filter('#page-liste')->text());
        $panneau = $this->panneau($alpha);
        self::assertCount(1, $panneau->filter('#frise-valeur-ligne-absente'));
        self::assertCount(0, $panneau->filter('#frise-division-non-suivie'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function courbesAbsentes(): iterable
    {
        yield 'cours inconnu au premier jour' => ['cours'];
        yield 'taux de change inconnu' => ['taux'];
        yield 'division sans ratio' => ['ratio'];
        yield 'division introuvable dans les cours' => ['division introuvable'];
        yield 'ancien titre' => ['ancien titre'];
    }

    #[TestDox('RG-249 — Action cotée en dollars dont le taux est connu : motif')]
    public function testRG249DeviseEtrangere(): void
    {
        $alpha = $this->alpha('10');
        $this->tracer($alpha, [self::division('2024-06-10')], devise: 'USD');
        static::getContainer()->get(TauxChangeRepository::class)->remplacer('USD', ['2021-01-04' => F::nombre('1.1')]);

        self::assertSame([self::MOTIF], self::textes($this->liste(), '#lignes-a-corriger li'));
    }

    #[TestDox('RG-249 / RG-237 — Événement en attente : son motif seul ; effet saisi qui concorde avec la division publiée : aucun motif')]
    public function testRG249Regroupement(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');
        $this->tracer($alpha, [new DivisionPubliee('2025-03-05', F::nombre('1'), F::nombre('7'))]);
        self::assertSame(['Alpha : 1 événement de titres non pris en compte'], self::textes($this->liste(), '#lignes-a-corriger li'));

        $this->poser(EffetTitres::deLEvenement($this->operations(self::ALPHA)[1], null, F::nombre('1000'), F::nombre('142')));

        self::assertCount(0, $this->liste()->filter('#lignes-a-corriger'));
    }

    #[TestDox('RG-249 — Le nombre de requêtes de la liste ne dépend pas du nombre de lignes candidates, devises comprises')]
    public function testRG249NombreDeRequetesConstant(): void
    {
        $this->candidate('Alpha', self::ALPHA);
        $this->candidate('Beta', self::BETA, 'USD');
        static::getContainer()->get(TauxChangeRepository::class)->remplacer('USD', ['2021-01-04' => F::nombre('1.1')]);
        $deux = \count($this->requetesDeLaListe());

        $this->candidate('Gamma', self::GAMMA);
        $this->candidate('Delta', self::NV, 'USD');

        self::assertCount($deux, $this->requetesDeLaListe());
        self::assertCount(4, $this->client->getCrawler()->filter('#lignes-a-corriger li'));
        // Plafond : 9 requêtes avec une division publiée et une devise étrangère, dont la lecture des actions reçues lors d'une scission.
        self::assertLessThanOrEqual(9, $deux);
    }

    #[TestDox('RG-249 — Sans division publiée : les cours des lignes ne sont pas lus')]
    public function testRG249SansDivisionAucunCoursLu(): void
    {
        $alpha = $this->alpha('10');
        $this->tracer($alpha, []);

        $requetes = $this->requetesDeLaListe();

        self::assertSame([], array_filter($requetes, static fn (string $sql): bool => 1 === preg_match('/FROM cours_ligne\b/', $sql)));
        self::assertNotSame([], array_filter($requetes, static fn (string $sql): bool => str_contains($sql, 'division_cours_ligne')));
    }

    private function candidate(string $instrument, string $isin, string $devise = 'EUR'): void
    {
        $this->tracer($this->creer($instrument, $isin, '10'), [self::division('2024-06-10')], devise: $devise);
    }

    /**
     * @return list<string>
     */
    private function requetesDeLaListe(): array
    {
        $this->client->enableProfiler();
        static::getContainer()->get(Connection::class)->executeQuery('SELECT 1 AS '.self::REPERE);
        $this->liste();
        $profil = $this->client->getProfile();
        self::assertInstanceOf(Profile::class, $profil);
        $collecteur = $profil->getCollector('db');
        self::assertInstanceOf(DoctrineDataCollector::class, $collecteur);
        $toutes = [];
        foreach ($collecteur->getQueries() as $requetes) {
            foreach (is_iterable($requetes) ? $requetes : [] as $requete) {
                $sql = \is_array($requete) ? ($requete['sql'] ?? '') : '';
                self::assertIsString($sql);
                $toutes[] = $sql;
            }
        }
        // Seules les requêtes qui suivent le repère comptent : le collecteur contient parfois celles de la mise en place.
        $reperes = array_keys(array_filter($toutes, static fn (string $sql): bool => str_contains($sql, self::REPERE)));

        return [] === $reperes ? $toutes : \array_slice($toutes, array_last($reperes) + 1);
    }

    private static function division(string $jour): DivisionPubliee
    {
        return new DivisionPubliee($jour, F::nombre('10'), F::nombre('1'));
    }

    /**
     * Cours conservés de la ligne (depuis le 04/01/2021 par défaut) et divisions publiées par la source.
     *
     * @param list<DivisionPubliee> $divisions
     * @param array<string, string> $cours
     */
    private function tracer(Ligne $ligne, array $divisions, array $cours = ['2021-01-04' => '10', '2026-12-08' => '12'], string $devise = 'EUR'): void
    {
        $id = $ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.');
        static::getContainer()->get(CoursLigneRepository::class)->completer($id, array_map(F::nombre(...), $cours), $divisions);
        static::getContainer()->get(EtatHistoriqueLigneRepository::class)->ecrire($id, new EtatHistorique($devise));
    }
}
