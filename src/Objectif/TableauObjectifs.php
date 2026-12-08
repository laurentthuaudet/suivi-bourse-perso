<?php

declare(strict_types=1);

namespace App\Objectif;

use App\Entity\ObjectifCours;
use App\Portefeuille\Commun\OrdreParValeur;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Twig\FormatExtension;
use BcMath\Number;

/**
 * Page « Objectifs de cours » : lignes détenues dans l'ordre RG-142, écart (RG-148), fourchette (RG-149) et chiffres clés (RG-150, RG-151, RG-156, RG-157),
 * calculés sur les objectifs et coches enregistrés (RG-152).
 */
final readonly class TableauObjectifs
{
    public const string MESSAGE_AUCUNE_LIGNE = 'Aucune ligne. Importez un export de votre courtier.';
    public const string MESSAGE_AUCUNE_DETENUE = 'Aucune ligne détenue.';

    /**
     * @param list<LigneObjectifs> $lignes
     */
    private function __construct(
        public array $lignes,
        public int $nombreDeLignes,
        public ?Number $potentielMoyen,
        public int $avecObjectifCentral,
        public int $totalRetenues,
        public ?Number $partValeurConcernee,
        public int $nonApplicables,
        public ?\DateTimeImmutable $dateDerniersCours,
    ) {
    }

    /**
     * @param list<PerformanceLigne>    $lignes    toutes les lignes, soldées comprises
     * @param array<int, ObjectifCours> $objectifs objectifs enregistrés, par identifiant de ligne
     */
    public static function composer(array $lignes, array $objectifs): self
    {
        $dateDerniersCours = CalculPerformance::portefeuille($lignes)->dateDerniersCours;
        $detenues = OrdreParValeur::trier(array_values(array_filter($lignes, static fn (PerformanceLigne $l): bool => $l->estDetenue())));

        $affichees = array_map(static function (PerformanceLigne $performance) use ($objectifs, $dateDerniersCours): LigneObjectifs {
            $objectif = $objectifs[$performance->ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.')] ?? null;
            $nonApplicable = $objectif?->nonApplicable() ?? false;
            $bas = $objectif?->bas();
            $central = $objectif?->central();
            $haut = $objectif?->haut();

            $coursExact = null === $performance->ligne->coursDevise() ? null : $performance->ligne->coursDeviseValeur();
            $cours = $coursExact?->round(2);
            $devise = null === $coursExact ? null : ('EUR' === $performance->ligne->coursDevise() ? '€' : $performance->ligne->coursDevise());

            return new LigneObjectifs(
                $performance,
                $bas,
                $central,
                $haut,
                $nonApplicable,
                $cours,
                $devise,
                $performance->coursPlusAncienQue($dateDerniersCours),
                $nonApplicable ? null : EcartObjectif::calculer($central, $coursExact),
                $nonApplicable ? null : EcartObjectif::exact($central, $coursExact),
                Fourchette::calculer($bas, $central, $haut, $coursExact, null === $cours ? null : self::coursAffiche($cours, $devise), $nonApplicable),
            );
        }, $detenues);

        $retenues = array_values(array_filter($affichees, static fn (LigneObjectifs $l): bool => !$l->nonApplicable));

        return new self(
            $affichees,
            \count($lignes),
            self::potentiel($retenues),
            \count(array_filter($retenues, static fn (LigneObjectifs $l): bool => null !== $l->central)),
            \count($retenues),
            self::partValeurConcernee($retenues),
            \count($affichees) - \count($retenues),
            $dateDerniersCours,
        );
    }

    public function aucuneLigne(): bool
    {
        return 0 === $this->nombreDeLignes;
    }

    public function aucuneDetenue(): bool
    {
        return $this->nombreDeLignes > 0 && [] === $this->lignes;
    }

    /**
     * RG-150 : moyenne des écarts pondérée par la valeur actuelle au centime, des lignes qui ont un écart et une valeur actuelle ;
     * écarts pris exacts, résultat arrondi à 2 décimales ; `null` sans ligne retenue ou si les poids sont nuls.
     *
     * @param list<LigneObjectifs> $retenues lignes non « N/A »
     */
    private static function potentiel(array $retenues): ?Number
    {
        $somme = new Number(0);
        $poids = 0;
        foreach ($retenues as $ligne) {
            if (null === $ligne->ecartExact || null === $ligne->performance->valeurActuelle) {
                continue;
            }
            $centimes = OrdreParValeur::centimes($ligne->performance->valeurActuelle);
            $somme = $somme->add($ligne->ecartExact->mul($centimes));
            $poids += $centimes;
        }

        return 0 === $poids ? null : $somme->div($poids, EcartObjectif::DECIMALES_POTENTIEL)->round(2, \RoundingMode::HalfAwayFromZero);
    }

    /**
     * RG-156 : valeur actuelle au centime des lignes avec un objectif central, en pourcentage de celle de toutes les lignes retenues,
     * arrondi à 2 décimales ; une ligne sans valeur actuelle ne pèse rien ; `null` si le total est nul.
     *
     * @param list<LigneObjectifs> $retenues lignes non « N/A »
     */
    private static function partValeurConcernee(array $retenues): ?Number
    {
        $total = 0;
        $concernee = 0;
        foreach ($retenues as $ligne) {
            $centimes = OrdreParValeur::centimes($ligne->performance->valeurActuelle);
            $total += $centimes;
            if (null !== $ligne->central) {
                $concernee += $centimes;
            }
        }

        return 0 === $total ? null : new Number($concernee)->mul(100)->div($total, 10)->round(2, \RoundingMode::HalfAwayFromZero);
    }

    private static function coursAffiche(Number $cours, ?string $devise): string
    {
        return new FormatExtension()->nombre($cours, 2).' '.$devise;
    }
}
