<?php

declare(strict_types=1);

namespace App\Tests\Double;

use App\Cours\DivisionPubliee;
use App\Cours\FournisseurHistoriqueLigne;
use App\Cours\HistoriqueLigneAttendu;
use App\Cours\IssueHistorique;
use App\Cours\PeriodeHistorique;
use App\Cours\ReponseHistorique;
use App\Entity\Ligne;
use App\Tests\Support\Fabrique;
use BcMath\Number;

/**
 * Historique des cours des lignes, piloté par le test (RG-180 à RG-186, RG-190) ; une ligne sans cours défini est en échec (RG-183).
 *
 * Comme la source réelle, il ne rend que les jours de la période demandée et la division à partir de son début ; une réponse sans aucun cours
 * est « sans résultat » (RG-186). Un scénario donne, à la place, une réponse par demande d'une même ligne, dans l'ordre où l'actualisation
 * les lance : cours par jour, `null` (échec) ou une issue. L'état est statique pour survivre aux redémarrages du noyau entre deux requêtes ;
 * il est remis à zéro par chaque test.
 */
final class HistoriqueLigneEnMemoire implements FournisseurHistoriqueLigne
{
    /** @var array<string, array{string, array<string, Number>, list<DivisionPubliee>}> */
    private static array $definis = [];

    /** @var array<string, IssueHistorique> */
    private static array $issues = [];

    /** @var array<string, list<array{string, array<string, string>}|IssueHistorique|null>> */
    private static array $scenarios = [];

    /** @var array<string, int> */
    private static array $rangs = [];

    /** @var list<array{string, string, string|null}> */
    private static array $demandes = [];

    public static function reinitialiser(): void
    {
        self::$definis = [];
        self::$issues = [];
        self::$scenarios = [];
        self::$rangs = [];
        self::$demandes = [];
    }

    /**
     * @param array<string, string>               $cours     clôture cotée par jour « AAAA-MM-JJ »
     * @param list<array{string, string, string}> $divisions [jour, numérateur, dénominateur]
     */
    public static function definir(string $isin, array $cours, string $devise = 'EUR', array $divisions = []): void
    {
        self::$definis[$isin] = [
            $devise,
            array_map(Fabrique::nombre(...), $cours),
            array_map(static fn (array $d): DivisionPubliee => new DivisionPubliee($d[0], Fabrique::nombre($d[1]), Fabrique::nombre($d[2])), $divisions),
        ];
    }

    public static function rendreEnEchec(string $isin): void
    {
        self::$issues[$isin] = IssueHistorique::Echec;
    }

    public static function rendreInconnue(string $isin): void
    {
        self::$issues[$isin] = IssueHistorique::SansResultat;
    }

    /**
     * @param list<array{string, array<string, string>}|IssueHistorique|null> $reponses [devise, cours par jour], une issue, ou `null` (échec)
     */
    public static function scenario(string $isin, array $reponses): void
    {
        self::$scenarios[$isin] = $reponses;
        self::$rangs[$isin] = 0;
    }

    /**
     * Demandes reçues : code ISIN, jour de début (inclus) et jour de fin (exclu), `null` jusqu'au jour même.
     *
     * @return list<array{string, string, string|null}>
     */
    public static function demandes(): array
    {
        return self::$demandes;
    }

    /**
     * @return list<array{string, string|null}> périodes demandées pour une ligne
     */
    public static function demandesDe(string $isin): array
    {
        return array_values(array_map(
            static fn (array $d): array => [$d[1], $d[2]],
            array_filter(self::$demandes, static fn (array $d): bool => $d[0] === $isin),
        ));
    }

    public function demander(Ligne $ligne, PeriodeHistorique $periode): HistoriqueLigneAttendu
    {
        self::$demandes[] = [$ligne->isin, $periode->du->format('Y-m-d'), $periode->au?->format('Y-m-d')];
        $reponse = $this->reponse($ligne->isin, $periode);

        return new HistoriqueLigneAttendu(static fn (): ReponseHistorique => $reponse);
    }

    private function reponse(string $isin, PeriodeHistorique $periode): ReponseHistorique
    {
        if (isset(self::$scenarios[$isin])) {
            $rang = self::$rangs[$isin]++;
            if (\array_key_exists($rang, self::$scenarios[$isin])) {
                $prevue = self::$scenarios[$isin][$rang];
                if (null === $prevue || $prevue instanceof IssueHistorique) {
                    return self::issue($prevue ?? IssueHistorique::Echec);
                }

                return self::filtrer($prevue[0], array_map(Fabrique::nombre(...), $prevue[1]), [], $periode);
            }
        }
        if (isset(self::$issues[$isin])) {
            return self::issue(self::$issues[$isin]);
        }
        if (!isset(self::$definis[$isin])) {
            return ReponseHistorique::echec();
        }

        return self::filtrer(...[...self::$definis[$isin], $periode]);
    }

    private static function issue(IssueHistorique $issue): ReponseHistorique
    {
        return IssueHistorique::SansResultat === $issue ? ReponseHistorique::sansResultat() : ReponseHistorique::echec();
    }

    /**
     * @param array<string, Number> $cours
     * @param list<DivisionPubliee> $divisions
     */
    private static function filtrer(string $devise, array $cours, array $divisions, PeriodeHistorique $periode): ReponseHistorique
    {
        $debut = $periode->du->format('Y-m-d');
        $fin = $periode->au?->format('Y-m-d');
        $cours = array_filter($cours, static fn (Number $valeur, string $jour): bool => $jour >= $debut && (null === $fin || $jour < $fin), \ARRAY_FILTER_USE_BOTH);
        if ([] === $cours) {
            return ReponseHistorique::sansResultat();
        }

        return ReponseHistorique::obtenu($devise, $cours, array_values(array_filter($divisions, static fn (DivisionPubliee $d): bool => $d->jour >= $debut)));
    }
}
