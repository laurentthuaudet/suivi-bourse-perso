<?php

declare(strict_types=1);

namespace App\Cours;

/**
 * Décide quelles demandes d'historique envoyer pour le CW8 ou pour une ligne, à partir de l'état conservé et du jour même
 * (RG-106, RG-158, RG-159, RG-180 à RG-182, RG-186).
 */
final readonly class PlanHistorique
{
    /** Délai au-delà duquel l'historique est rechargé en entier (RG-159, RG-182), en jours calendaires. */
    public const int DELAI_RECHARGEMENT = 90;

    /** Marge avant une opération : un jour non coté prend le cours du dernier jour coté avant (RG-101), qui peut précéder de plusieurs jours. */
    private const string MARGE = '14 days';

    public CasPlanHistorique $cas;

    /** Tout l'historique, de la plus ancienne opération (avec marge) à la fin demandée ; nul sans opération. */
    public ?PeriodeHistorique $complet;

    /** Cours du dernier jour conservé, inclus, à la fin demandée ; seulement pour le cas courant, et nul pour une ligne soldée déjà couverte. */
    public ?PeriodeHistorique $present;

    /** Cours antérieurs au plus ancien jour conservé ; seulement pour le cas courant, quand une opération le précède (et hors attente de RG-186). */
    public ?PeriodeHistorique $remontee;

    /**
     * @param \DateTimeImmutable|null $plusAncienneOperation  exclues comprises
     * @param \DateTimeImmutable|null $finDemandee            dernière opération d'une ligne soldée, exclues comprises ; nul : jusqu'au jour même
     * @param bool                    $rechargementPeriodique faux pour une ligne soldée (RG-182)
     * @param \DateTimeImmutable|null $couvertJusquAu         dernier jour pour lequel une demande a abouti (RG-180)
     * @param \DateTimeImmutable|null $sansResultatLe         jour de la dernière demande aboutie sans résultat utile (RG-186)
     */
    public function __construct(
        ?\DateTimeImmutable $plusAncienneOperation,
        ?\DateTimeImmutable $plusAncienCoursConserve,
        ?\DateTimeImmutable $dernierCoursConserve,
        ?\DateTimeImmutable $dernierRechargementComplet,
        \DateTimeImmutable $jourMeme,
        ?\DateTimeImmutable $finDemandee = null,
        bool $rechargementPeriodique = true,
        ?\DateTimeImmutable $couvertJusquAu = null,
        ?\DateTimeImmutable $sansResultatLe = null,
    ) {
        if (null === $plusAncienneOperation) {
            $this->cas = CasPlanHistorique::Rien;
            $this->complet = $this->present = $this->remontee = null;

            return;
        }

        $depuis = $plusAncienneOperation->modify('-'.self::MARGE);
        $au = $finDemandee?->modify('+1 day');
        $this->complet = new PeriodeHistorique($depuis, $au);
        $attente = null !== $sansResultatLe && !self::delaiDepasse($sansResultatLe, $jourMeme);

        if (null === $plusAncienCoursConserve || null === $dernierCoursConserve) {
            $this->cas = $attente ? CasPlanHistorique::Rien : CasPlanHistorique::Complet;
            $this->present = $this->remontee = null;

            return;
        }

        if ($rechargementPeriodique && self::delaiDepasse($dernierRechargementComplet, $jourMeme)) {
            $this->cas = CasPlanHistorique::Complet;
            $this->present = $this->remontee = null;

            return;
        }

        $remontee = !$attente && $plusAncienneOperation->format('Y-m-d') < $plusAncienCoursConserve->format('Y-m-d')
            ? new PeriodeHistorique($depuis, $plusAncienCoursConserve)
            : null;
        $couverte = null !== $finDemandee && null !== $couvertJusquAu && $couvertJusquAu->format('Y-m-d') >= $finDemandee->format('Y-m-d');
        $present = $couverte ? null : new PeriodeHistorique($dernierCoursConserve, $au);

        $this->cas = null === $present && null === $remontee ? CasPlanHistorique::Rien : CasPlanHistorique::Courant;
        $this->present = $present;
        $this->remontee = $remontee;
    }

    /**
     * RG-159, RG-182, RG-186 : jamais fait, ou fait il y a plus de 90 jours calendaires (90 jours exactement : pas encore).
     */
    private static function delaiDepasse(?\DateTimeImmutable $dernier, \DateTimeImmutable $jourMeme): bool
    {
        if (null === $dernier) {
            return true;
        }

        $utc = new \DateTimeZone('UTC');
        $ecart = new \DateTimeImmutable($dernier->format('Y-m-d'), $utc)->diff(new \DateTimeImmutable($jourMeme->format('Y-m-d'), $utc));

        return $ecart->days > self::DELAI_RECHARGEMENT;
    }
}
