<?php

declare(strict_types=1);

namespace App\Cours;

use App\Repository\CoursCw8Repository;
use App\Repository\EtatHistoriqueCw8Repository;
use App\Repository\OperationRepository;
use BcMath\Number;
use Doctrine\DBAL\Connection;
use Symfony\Component\Clock\ClockInterface;

/**
 * Historique du CW8 d'une actualisation des cours, en deux temps : les demandes partent avant celles des lignes (lancer),
 * puis sont lues et écrites une fois toutes les réponses connues (terminer) (RG-106, RG-107, RG-158, RG-159, RG-160).
 */
final readonly class ActualisationCw8
{
    public function __construct(
        private FournisseurHistoriqueCw8 $historique,
        private OperationRepository $operations,
        private CoursCw8Repository $cours,
        private EtatHistoriqueCw8Repository $etat,
        private ClockInterface $horloge,
        private Connection $connexion,
    ) {
    }

    public function lancer(): EnCoursCw8
    {
        $bornes = $this->cours->bornes();
        $plan = new PlanHistorique(
            $this->operations->plusAncienneDate(),
            $bornes?->plusAncienJour,
            $bornes?->dernierJour,
            $this->etat->dernierRechargementComplet(),
            $this->jourMeme(),
        );

        return new EnCoursCw8(
            $plan,
            $bornes,
            CasPlanHistorique::Complet === $plan->cas ? $this->demander($plan->complet) : null,
            $this->demander($plan->present),
            $this->demander($plan->remontee),
        );
    }

    /**
     * Lit les réponses, écrit les cours et rend l'avertissement de RG-107, ou `null`.
     */
    public function terminer(EnCoursCw8 $enCours): ?string
    {
        return match ($enCours->plan->cas) {
            CasPlanHistorique::Rien => null,
            CasPlanHistorique::Complet => $this->terminerComplet($enCours->complet?->cours()),
            CasPlanHistorique::Courant => $this->terminerCourant($enCours),
        };
    }

    /**
     * RG-159 : un rechargement complet qui obtient au moins un cours remplace les cours conservés et est daté.
     *
     * @param array<string, Number>|null $cours
     */
    private function terminerComplet(?array $cours): ?string
    {
        if (null === $cours) {
            return $this->avertissement();
        }

        $this->ecrire($cours, true);

        return null;
    }

    private function terminerCourant(EnCoursCw8 $enCours): ?string
    {
        $present = $this->presentConserve($enCours);

        if (null !== $present && $this->rupture($enCours->bornes, $present)) {
            // RG-160 : historique réécrit, tout est rechargé ; en cas d'échec, aucun cours du CW8 n'est conservé.
            return $this->terminerComplet($this->demander($enCours->plan->complet)?->cours());
        }

        // RG-158 : l'échec de la seule remontée est silencieux ; le cours du présent l'emporte sur celui de la remontée pour un même jour.
        $this->ecrire(($present ?? []) + ($enCours->remontee?->cours() ?? []), false);

        return null === $present ? $this->avertissement() : null;
    }

    /**
     * RG-106 : seuls les jours à partir du dernier jour conservé sont gardés, les cours antérieurs ne sont jamais modifiés ici. Une réponse
     * qui n'en contient aucun n'est pas une réponse jusqu'au jour même : elle vaut un échec du présent (RG-107). Une réponse sans aucun cours
     * n'est jamais rendue par la source (`null`) : la garde `[] !== $cours` ne sert qu'à la doublure des tests, qui rend `[]` hors de ses cours définis.
     *
     * @return array<string, Number>|null
     */
    private function presentConserve(EnCoursCw8 $enCours): ?array
    {
        $cours = $enCours->present?->cours();
        if (null === $cours || null === $enCours->bornes) {
            return $cours;
        }

        $dernier = $enCours->bornes->dernierJour->format('Y-m-d');

        $gardes = array_filter($cours, static fn (string $jour): bool => $jour >= $dernier, \ARRAY_FILTER_USE_KEY);

        return [] === $gardes && [] !== $cours ? null : $gardes;
    }

    /**
     * @param array<string, Number> $present
     */
    private function rupture(?BornesCours $bornes, array $present): bool
    {
        $obtenu = null === $bornes ? null : ($present[$bornes->dernierJour->format('Y-m-d')] ?? null);

        return null !== $obtenu && RuptureHistorique::existe($bornes->clotureDuDernierJour, $obtenu);
    }

    /**
     * Écriture unique, une fois toutes les réponses lues : les cours et la date du rechargement complet sont cohérents (RG-159, RG-160).
     *
     * @param array<string, Number> $cours
     */
    private function ecrire(array $cours, bool $rechargementComplet): void
    {
        if ([] === $cours) {
            return;
        }

        $this->connexion->transactional(function () use ($cours, $rechargementComplet): void {
            $this->cours->remplacer($cours);
            if ($rechargementComplet) {
                $this->etat->dater($this->jourMeme());
            }
        });
    }

    private function demander(?PeriodeHistorique $periode): ?HistoriqueCw8Attendu
    {
        return null === $periode ? null : $this->historique->demander($periode->du, $periode->au);
    }

    /**
     * Le jour même est celui de Paris, comme la date des cours du CW8 (RG-106).
     */
    private function jourMeme(): \DateTimeImmutable
    {
        return $this->horloge->now()->setTimezone(new \DateTimeZone('Europe/Paris'));
    }

    /**
     * RG-107 : les cours conservés restent.
     */
    private function avertissement(): string
    {
        $dernier = $this->cours->dernierJour();

        return null === $dernier
            ? 'Cours indisponible pour le CW8 : aucun cours connu.'
            : \sprintf('Cours indisponible pour le CW8 : dernier cours connu du %s conservé.', $dernier->format('d/m/Y'));
    }
}
