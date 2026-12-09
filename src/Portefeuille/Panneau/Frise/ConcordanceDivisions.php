<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau\Frise;

use App\Cours\DivisionPubliee;
use BcMath\Number;

/**
 * Concordance entre les divisions d'actions du courtier et celles publiées par la source des cours (RG-187, RG-188, RG-189).
 *
 * Une division du courtier et une division publiée de même ratio, datées à 7 jours près, sont associées une à une, la plus proche en date
 * d'abord, la plus ancienne à écart égal. Calcul pur : rien n'est stocké.
 */
final readonly class ConcordanceDivisions
{
    /** Écart de dates toléré, en jours calendaires, bornes comprises (RG-187). */
    public const int ECART_MAX = 7;

    /** Écart de ratio toléré : même ratio au millionième près (RG-187). */
    private const string TOLERANCE = '0.000001';

    /**
     * @param list<array{courtier: string, source: string, ratio: Number}> $paires
     * @param list<string>                                                 $courtierSansPaire jours « AAAA-MM-JJ »
     * @param list<string>                                                 $sourceSansPaire   jours « AAAA-MM-JJ »
     */
    private function __construct(
        public array $paires,
        public array $courtierSansPaire,
        public array $sourceSansPaire,
    ) {
    }

    /**
     * @param array<string, Number> $courtier            ratio de chaque division du courtier retenue et avec ratio, par jour « AAAA-MM-JJ »
     * @param list<DivisionPubliee> $source              divisions publiées par la source
     * @param string|null           $dernierJourConserve dernier jour de cours conservé : une division du courtier qui le suit n'a pas de paire (RG-188)
     */
    public static function calculer(array $courtier, array $source, ?string $dernierJourConserve): self
    {
        $candidates = [];
        $courtierSansPaire = [];
        foreach ($courtier as $jourCourtier => $ratioCourtier) {
            if (null !== $dernierJourConserve && $jourCourtier > $dernierJourConserve) {
                $courtierSansPaire[] = $jourCourtier;
                continue;
            }
            foreach ($source as $rang => $division) {
                $ecart = abs(self::numero($jourCourtier) - self::numero($division->jour));
                if ($ecart <= self::ECART_MAX && self::memeRatio($ratioCourtier, $division->ratio())) {
                    $candidates[] = [$ecart, $division->jour, $jourCourtier, $rang];
                }
            }
        }
        // Écart croissant, puis division de la source la plus ancienne, puis division du courtier la plus ancienne.
        usort($candidates, static fn (array $a, array $b): int => [$a[0], $a[1], $a[2]] <=> [$b[0], $b[1], $b[2]]);

        $paires = [];
        $courtierAppariees = [];
        $sourceAppariees = [];
        foreach ($candidates as [, $jourSource, $jourCourtier, $rang]) {
            if (isset($courtierAppariees[$jourCourtier]) || isset($sourceAppariees[$rang])) {
                continue;
            }
            $courtierAppariees[$jourCourtier] = true;
            $sourceAppariees[$rang] = true;
            $paires[] = ['courtier' => $jourCourtier, 'source' => $jourSource, 'ratio' => $source[$rang]->ratio()];
        }

        foreach (array_keys($courtier) as $jourCourtier) {
            if (!isset($courtierAppariees[$jourCourtier]) && !\in_array($jourCourtier, $courtierSansPaire, true)) {
                $courtierSansPaire[] = $jourCourtier;
            }
        }
        sort($courtierSansPaire);

        $sourceSansPaire = [];
        foreach ($source as $rang => $division) {
            if (!isset($sourceAppariees[$rang])) {
                $sourceSansPaire[] = $division->jour;
            }
        }
        sort($sourceSansPaire);

        return new self($paires, $courtierSansPaire, $sourceSansPaire);
    }

    private static function memeRatio(Number $a, Number $b): bool
    {
        $ecart = $a->sub($b);
        if ($ecart->compare(0) < 0) {
            $ecart = new Number(0)->sub($ecart);
        }

        return $ecart->compare(self::TOLERANCE) <= 0;
    }

    private static function numero(string $jour): int
    {
        return intdiv(new \DateTimeImmutable($jour, new \DateTimeZone('UTC'))->getTimestamp(), 86_400);
    }
}
