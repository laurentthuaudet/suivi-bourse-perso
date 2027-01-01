<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use App\Entity\Ligne;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\QuantiteDetenue;
use App\Portefeuille\Periode\Periode;
use App\Portefeuille\Valorisation\CoursDeLaLigne;
use App\Portefeuille\Valorisation\ValorisationLigne;
use BcMath\Number;

/**
 * Ce qu'une ligne détient et vaut au début et à la fin d'une période (RG-280 à RG-283). Calcul pur.
 */
final readonly class BornesLigne
{
    /**
     * @param Number|null      $valeurAuDebut `null` si la ligne n'est pas détenue au début ou si sa valeur est inconnue
     * @param Number|null      $valeurALaFin  à une fin passée seulement : quand la période finit aujourd'hui, c'est la valeur actuelle (RG-281)
     * @param CoursRetenu|null $coursALaFin   à une fin passée seulement, pour une ligne détenue de valeur connue
     */
    private function __construct(
        public Periode $periode,
        public Number $quantiteAuDebut,
        public ?Number $valeurAuDebut,
        public Number $quantiteALaFin,
        public ?Number $valeurALaFin,
        public ?CoursRetenu $coursALaFin,
    ) {
    }

    /**
     * Jours dont le cours conservé est nécessaire : les bornes passées auxquelles la ligne est détenue. Aujourd'hui, le cours est celui de la
     * ligne (RG-282) ; sans ratio, il n'y a rien à valoriser (RG-285).
     *
     * @return list<string> jours « AAAA-MM-JJ »
     */
    public static function joursAValoriser(Periode $periode, OperationsLigne $operations): array
    {
        $parcours = $operations->parcours;
        if ($parcours->divisionARenseigner) {
            return [];
        }

        $debut = $periode->debut->format('Y-m-d');
        $fin = $periode->fin->format('Y-m-d');
        $jours = [];
        if (!($periode->finitAujourdhui && $debut === $fin) && QuantiteDetenue::estStrictementPositive($parcours->quantiteAvantAchats($debut))) {
            $jours[] = $debut;
        }
        if (!$periode->finitAujourdhui && $fin !== ($jours[0] ?? null) && QuantiteDetenue::estStrictementPositive($parcours->quantiteAuSoir($fin))) {
            $jours[] = $fin;
        }

        return $jours;
    }

    /**
     * @param OperationsLigne $operations toutes les opérations de la ligne, jamais celles de la seule période
     * @param CoursDeLaLigne  $historique cours conservés aux bornes passées au moins ; inutile pour le cours d'aujourd'hui
     */
    public static function calculer(Periode $periode, Ligne $ligne, OperationsLigne $operations, CoursDeLaLigne $historique): self
    {
        $debut = $periode->debut->format('Y-m-d');
        $fin = $periode->fin->format('Y-m-d');
        $parcours = $operations->parcours;
        $quantiteAuDebut = $parcours->quantiteAvantAchats($debut);
        $quantiteALaFin = $parcours->quantiteAuSoir($periode->dernierJourCompte()?->format('Y-m-d'));

        // RG-285 : sans le ratio d'une division, la quantité n'est pas sûre : aucune valeur.
        $valorisable = !$parcours->divisionARenseigner;
        $valorisation = $valorisable ? ValorisationLigne::de($operations, $historique) : null;

        $valeurAuDebut = null;
        if (null !== $valorisation && QuantiteDetenue::estStrictementPositive($quantiteAuDebut)) {
            // RG-282 : pour aujourd'hui, c'est le dernier cours récupéré, jamais le cours conservé.
            $valeurAuDebut = $periode->finitAujourdhui && $debut === $fin
                ? ($ligne->coursEur()?->mul($quantiteAuDebut))
                : $valorisation->valeurConnueAu($quantiteAuDebut, $debut);
        }

        $valeurALaFin = null;
        $coursALaFin = null;
        if (null !== $valorisation && !$periode->finitAujourdhui && QuantiteDetenue::estStrictementPositive($quantiteALaFin)) {
            $valeurALaFin = $valorisation->valeurConnueAu($quantiteALaFin, $fin);
            if (null !== $valeurALaFin) {
                $coursALaFin = new CoursRetenu(
                    $valorisation->valeur(new Number(1), $fin),
                    $valorisation->jourDuCours($fin),
                    $historique->convertit() ? $valorisation->enDevise(new Number(1), $fin) : null,
                    $historique->convertit() ? $historique->devise : null,
                );
            }
        }

        return new self($periode, $quantiteAuDebut, $valeurAuDebut?->round(2), $quantiteALaFin, $valeurALaFin?->round(2), $coursALaFin);
    }

    public function detenueAuDebut(): bool
    {
        return QuantiteDetenue::estStrictementPositive($this->quantiteAuDebut);
    }
}
