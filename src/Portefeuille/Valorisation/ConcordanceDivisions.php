<?php

declare(strict_types=1);

namespace App\Portefeuille\Valorisation;

use App\Cours\DivisionPubliee;
use BcMath\Number;

/**
 * Concordance entre les changements du nombre d'actions connus des opérations (divisions, effets et actions gratuites) et les divisions
 * publiées par la source des cours (RG-187, RG-188, RG-189, RG-237, RG-269).
 *
 * Un changement et une division publiée qui concordent, datés à 7 jours près, sont associés un à un, le plus proche en date d'abord, le plus
 * ancien à écart égal. Calcul pur : rien n'est stocké.
 */
final readonly class ConcordanceDivisions
{
    /** Écart de dates toléré, en jours calendaires, bornes comprises (RG-187). */
    public const int ECART_MAX = 7;

    /**
     * @param list<array{courtier: string, source: string, ratio: Number}> $paires
     * @param list<string>                                                 $sourceSansPaire  jours « AAAA-MM-JJ »
     * @param list<ChangementAttendu>                                      $sansPaire        changements sans paire dont la publication est exigée, par date
     * @param ChangementAttendu|null                                       $premierSansPaire le plus ancien d'entre eux
     */
    private function __construct(
        public array $paires,
        public array $sourceSansPaire,
        public array $sansPaire,
        public ?ChangementAttendu $premierSansPaire,
    ) {
    }

    /**
     * @param list<ChangementAttendu> $courtier            divisions retenues et avec ratio, effets qui changent le nombre d'un même titre et
     *                                                     actions gratuites
     * @param list<DivisionPubliee>   $source              divisions publiées par la source
     * @param string|null             $dernierJourConserve dernier jour de cours conservé : une division ou un effet qui le suit n'a pas de paire
     *                                                     (RG-188)
     */
    public static function calculer(array $courtier, array $source, ?string $dernierJourConserve): self
    {
        usort($courtier, static fn (ChangementAttendu $a, ChangementAttendu $b): int => $a->jour <=> $b->jour);

        $candidates = [];
        foreach ($courtier as $rangCourtier => $changement) {
            if ($changement->publicationExigee && null !== $dernierJourConserve && $changement->jour > $dernierJourConserve) {
                continue;
            }
            foreach ($source as $rang => $division) {
                $ecart = abs(self::numero($changement->jour) - self::numero($division->jour));
                if ($ecart <= self::ECART_MAX && $changement->concorde($division->ratio())) {
                    $candidates[] = [$ecart, $division->jour, $changement->jour, $rang, $rangCourtier];
                }
            }
        }
        // Écart croissant, puis division de la source la plus ancienne, puis changement le plus ancien.
        usort($candidates, static fn (array $a, array $b): int => [$a[0], $a[1], $a[2]] <=> [$b[0], $b[1], $b[2]]);

        $paires = [];
        $courtierAppariees = [];
        $sourceAppariees = [];
        foreach ($candidates as [, $jourSource, $jourCourtier, $rang, $rangCourtier]) {
            if (isset($courtierAppariees[$rangCourtier]) || isset($sourceAppariees[$rang])) {
                continue;
            }
            $courtierAppariees[$rangCourtier] = true;
            $sourceAppariees[$rang] = true;
            $paires[] = ['courtier' => $jourCourtier, 'source' => $jourSource, 'ratio' => $source[$rang]->ratio()];
        }

        // RG-269 : des actions gratuites que la source n'a pas publiées ne manquent pas.
        $sansPaire = array_values(array_filter(array_diff_key($courtier, $courtierAppariees), static fn (ChangementAttendu $c): bool => $c->publicationExigee));

        $sourceSansPaire = [];
        foreach ($source as $rang => $division) {
            if (!isset($sourceAppariees[$rang])) {
                $sourceSansPaire[] = $division->jour;
            }
        }
        sort($sourceSansPaire);

        return new self($paires, $sourceSansPaire, $sansPaire, $sansPaire[0] ?? null);
    }

    private static function numero(string $jour): int
    {
        return intdiv(new \DateTimeImmutable($jour, new \DateTimeZone('UTC'))->getTimestamp(), 86_400);
    }
}
