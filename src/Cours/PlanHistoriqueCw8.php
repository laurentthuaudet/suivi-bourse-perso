<?php

declare(strict_types=1);

namespace App\Cours;

/**
 * Décide quelles demandes d'historique du CW8 envoyer, à partir de l'état conservé et du jour même (RG-106, RG-158, RG-159).
 */
final readonly class PlanHistoriqueCw8
{
    /** Délai au-delà duquel l'historique est rechargé en entier (RG-159), en jours calendaires. */
    public const int DELAI_RECHARGEMENT = 90;

    /** Marge avant une opération : un jour non coté prend le cours du dernier jour coté avant (RG-101), qui peut précéder de plusieurs jours. */
    private const string MARGE = '14 days';

    public CasPlanCw8 $cas;

    /** Tout l'historique, de la plus ancienne opération (avec marge) au jour même ; nul sans opération. */
    public ?PeriodeCw8 $complet;

    /** Cours du dernier jour conservé, inclus, au jour même ; seulement pour le cas courant. */
    public ?PeriodeCw8 $present;

    /** Cours antérieurs au plus ancien jour conservé ; seulement pour le cas courant, quand une opération le précède. */
    public ?PeriodeCw8 $remontee;

    /**
     * @param \DateTimeImmutable|null $plusAncienneOperation exclues comprises
     */
    public function __construct(
        ?\DateTimeImmutable $plusAncienneOperation,
        ?\DateTimeImmutable $plusAncienCoursConserve,
        ?\DateTimeImmutable $dernierCoursConserve,
        ?\DateTimeImmutable $dernierRechargementComplet,
        \DateTimeImmutable $jourMeme,
    ) {
        if (null === $plusAncienneOperation) {
            $this->cas = CasPlanCw8::Rien;
            $this->complet = $this->present = $this->remontee = null;

            return;
        }

        $depuis = $plusAncienneOperation->modify('-'.self::MARGE);
        $this->complet = new PeriodeCw8($depuis);

        if (null === $plusAncienCoursConserve || null === $dernierCoursConserve || self::rechargementDu($dernierRechargementComplet, $jourMeme)) {
            $this->cas = CasPlanCw8::Complet;
            $this->present = $this->remontee = null;

            return;
        }

        $this->cas = CasPlanCw8::Courant;
        $this->present = new PeriodeCw8($dernierCoursConserve);
        $this->remontee = $plusAncienneOperation->format('Y-m-d') < $plusAncienCoursConserve->format('Y-m-d')
            ? new PeriodeCw8($depuis, $plusAncienCoursConserve)
            : null;
    }

    /**
     * RG-159 : jamais rechargé, ou rechargé il y a plus de 90 jours calendaires (90 jours exactement : pas de rechargement).
     */
    private static function rechargementDu(?\DateTimeImmutable $dernier, \DateTimeImmutable $jourMeme): bool
    {
        if (null === $dernier) {
            return true;
        }

        $utc = new \DateTimeZone('UTC');
        $ecart = new \DateTimeImmutable($dernier->format('Y-m-d'), $utc)->diff(new \DateTimeImmutable($jourMeme->format('Y-m-d'), $utc));

        return $ecart->days > self::DELAI_RECHARGEMENT;
    }
}
