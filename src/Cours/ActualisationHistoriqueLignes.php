<?php

declare(strict_types=1);

namespace App\Cours;

use App\Change\FournisseurHistoriqueTaux;
use App\Change\TauxAttendus;
use App\Portefeuille\Commun\Jours;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Repository\CoursLigneRepository;
use App\Repository\EtatHistoriqueLigneRepository;
use App\Repository\OperationRepository;
use App\Repository\TauxChangeRepository;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as ExceptionDbal;
use Symfony\Component\Clock\ClockInterface;

/**
 * Historique des cours de chaque ligne et taux de change d'une actualisation, en deux temps comme celui du CW8 : les demandes partent
 * avant celles des derniers cours (lancer), puis sont lues et écrites une fois toutes les réponses connues (terminer)
 * (RG-180 à RG-186, RG-190). Aucun message : un historique indisponible est silencieux (RG-183).
 */
final readonly class ActualisationHistoriqueLignes
{
    /** Marge avant la plus ancienne opération : un jour sans taux prend le dernier taux publié avant (RG-184), comme les 14 jours du plan. */
    private const string MARGE_TAUX = '14 days';

    /** Au-delà de cet écart entre le besoin et le premier taux conservé, les taux plus anciens sont demandés (week-ends et fériés exclus). */
    private const int ECART_TAUX = 7;

    public function __construct(
        private FournisseurHistoriqueLigne $historique,
        private FournisseurHistoriqueTaux $fournisseurTaux,
        private OperationRepository $operations,
        private CoursLigneRepository $cours,
        private EtatHistoriqueLigneRepository $etats,
        private TauxChangeRepository $taux,
        private ClockInterface $horloge,
        private Connection $connexion,
    ) {
    }

    /**
     * @param list<PerformanceLigne> $lignes détenues ou soldées
     */
    public function lancer(array $lignes): EnCoursLignes
    {
        $bornesOperations = $this->operations->bornesParLigne();
        $bornesCours = $this->cours->bornes();
        $etats = $this->etats->tous();
        $jourMeme = $this->jourMeme();

        $plans = [];
        foreach ($lignes as $performance) {
            $id = $performance->ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.');
            if (!isset($bornesOperations[$id])) {
                continue;
            }
            [$plusAncienne, $derniere] = $bornesOperations[$id];
            $etat = $etats[$id] ?? new EtatHistorique();
            $bornes = $bornesCours[$id] ?? null;
            $finDemandee = $performance->estDetenue() ? null : $derniere;
            $plans[$id] = [
                $performance,
                $etat,
                $bornes,
                $plusAncienne,
                $finDemandee,
                new PlanHistorique($plusAncienne, $bornes?->plusAncienJour, $bornes?->dernierJour, $etat->dernierRechargementComplet, $jourMeme, $finDemandee, null === $finDemandee, $etat->couvertJusquAu, $etat->sansResultatLe),
            ];
        }

        // Les petites demandes partent d'abord, les historiques complets en dernier (design D4).
        $presents = $remontees = $complets = [];
        foreach ([true, false] as $detenue) {
            foreach ($plans as $id => [$performance, , , , , $plan]) {
                if ($performance->estDetenue() === $detenue && null !== $plan->present) {
                    $presents[$id] = $this->historique->demander($performance->ligne, $plan->present);
                }
            }
        }
        foreach ($plans as $id => [$performance, , , , , $plan]) {
            if (null !== $plan->remontee) {
                $remontees[$id] = $this->historique->demander($performance->ligne, $plan->remontee);
            }
        }
        foreach ($plans as $id => [$performance, , , , , $plan]) {
            if (CasPlanHistorique::Complet === $plan->cas && null !== $plan->complet) {
                $complets[$id] = $this->historique->demander($performance->ligne, $plan->complet);
            }
        }

        $enCours = [];
        foreach ($plans as $id => [$performance, $etat, $bornes, $plusAncienne, $finDemandee, $plan]) {
            $enCours[] = new LigneEnCours($performance->ligne, $id, $plan, $bornes, $etat, $plusAncienne, $finDemandee, $complets[$id] ?? null, $presents[$id] ?? null, $remontees[$id] ?? null);
        }

        // Taux des devises déjà connues ; celles qui n'apparaissent qu'avec les réponses sont demandées dans terminer().
        $connues = [];
        foreach ($plans as [$performance, $etat, , $plusAncienne]) {
            $connues[] = [$etat->devise ?? $performance->ligne->coursDevise(), $plusAncienne];
        }
        $besoins = self::besoinsParDevise($connues);
        $bornesTaux = $this->taux->bornes();
        $demandesTaux = [];
        foreach ($besoins as $devise => $plusAncienne) {
            $demandesTaux[$devise] = $this->demanderTaux($devise, $plusAncienne, $bornesTaux[$devise] ?? null);
        }

        return new EnCoursLignes($enCours, $demandesTaux, $besoins);
    }

    public function terminer(EnCoursLignes $enCours): void
    {
        $jourMeme = $this->jourMeme();

        // 1. Lecture des réponses, décision par ligne ; les lignes en rupture demandent leur historique complet, toutes en parallèle (RG-185).
        $decisions = [];
        $ruptures = [];
        foreach ($enCours->lignes as $ligne) {
            if (CasPlanHistorique::Rien === $ligne->plan->cas) {
                continue;
            }
            if (CasPlanHistorique::Complet === $ligne->plan->cas) {
                $decisions[$ligne->id] = $this->decisionComplet($ligne, $ligne->complet?->reponse(), $jourMeme);
                continue;
            }

            $present = $ligne->present?->reponse();
            $remontee = $ligne->remontee?->reponse();
            if ($ligne->estDetenue() && null !== $present && $present->estObtenu() && self::rupture($ligne, $present)) {
                $ruptures[$ligne->id] = [$ligne, null === $ligne->plan->complet ? null : $this->historique->demander($ligne->ligne, $ligne->plan->complet)];
                continue;
            }
            $decisions[$ligne->id] = $this->decisionCourant($ligne, $present, $remontee, $jourMeme);
        }
        foreach ($ruptures as $id => [$ligne, $attendu]) {
            // Rupture suivie d'un échec : rien de cette ligne n'est conservé (RG-185).
            $decisions[$id] = $this->decisionComplet($ligne, $attendu?->reponse(), $jourMeme);
        }

        // 2. Taux des devises apparues dans les réponses : demandés si la devise ne l'est pas encore, complétés si une ligne plus ancienne la révèle.
        $revelees = [];
        foreach ($enCours->lignes as $ligne) {
            $revelees[] = [($decisions[$ligne->id] ?? null)?->etat->devise, $ligne->plusAncienneOperation];
        }
        $demandesTaux = $enCours->taux;
        $complements = [];
        $bornesTaux = $this->taux->bornes();
        foreach (self::besoinsParDevise($revelees) as $devise => $plusAncienne) {
            $dejaCouverte = $enCours->besoins[$devise] ?? null;
            if (null === $dejaCouverte) {
                $demandesTaux[$devise] = $this->demanderTaux($devise, $plusAncienne, $bornesTaux[$devise] ?? null);
            } elseif ($plusAncienne < $dejaCouverte) {
                $complements[$devise] = $this->demanderComplementTaux($devise, $plusAncienne, $dejaCouverte, $bornesTaux[$devise] ?? null);
            }
        }
        $taux = $echecs = [];
        foreach ($demandesTaux as $devise => $demandes) {
            foreach ($demandes as $attendus) {
                $recus = $attendus->taux();
                if (null === $recus) {
                    $echecs[$devise] = true;
                }
                $taux[$devise] = ($taux[$devise] ?? []) + ($recus ?? []);
            }
        }
        // Un complément précède les demandes de lancer() : conservé après l'échec de l'une d'elles, il laisserait un trou jamais redemandé.
        foreach (array_filter($complements) as $devise => $attendus) {
            if (!isset($echecs[$devise])) {
                $taux[$devise] += $attendus->taux() ?? [];
            }
        }

        // 3. Écriture, une fois tout lu : une transaction par ligne et par devise.
        foreach (array_filter($decisions) as $ecriture) {
            $this->ecrire($ecriture);
        }
        foreach ($taux as $devise => $parJour) {
            $this->taux->remplacer($devise, $parJour);
        }
    }

    /**
     * RG-185 : le cours du dernier jour conservé, obtenu de nouveau, s'écarte de plus de 20 % de celui conservé, ou la devise de cotation a changé.
     */
    private static function rupture(LigneEnCours $ligne, ReponseHistorique $present): bool
    {
        if (null !== $ligne->etat->devise && $ligne->etat->devise !== $present->devise) {
            return true;
        }
        $bornes = $ligne->bornes;
        $obtenu = null === $bornes ? null : ($present->cours[$bornes->dernierJour->format('Y-m-d')] ?? null);

        return null !== $bornes && null !== $obtenu && RuptureHistorique::existe($bornes->clotureDuDernierJour, $obtenu);
    }

    /**
     * RG-182, RG-186 : un rechargement complet qui obtient au moins un cours remplace tout l'historique et est daté ; sans résultat, il est
     * seulement noté (RG-186) ; en échec, rien ne change (RG-183).
     */
    private function decisionComplet(LigneEnCours $ligne, ?ReponseHistorique $reponse, \DateTimeImmutable $jourMeme): ?EcritureLigne
    {
        if (null === $reponse) {
            return null;
        }
        if (IssueHistorique::SansResultat === $reponse->issue) {
            return new EcritureLigne($ligne->id, false, [], [], $this->avecSansResultat($ligne->etat, $jourMeme));
        }
        if (!$reponse->estObtenu()) {
            return null;
        }

        $etat = new EtatHistorique(
            $reponse->devise,
            $jourMeme,
            $this->couvert($ligne, $jourMeme),
            self::sansCoursAssezAncien($reponse, $ligne) ? $jourMeme : null,
        );

        return new EcritureLigne($ligne->id, true, $reponse->cours, $reponse->divisions, $etat);
    }

    private function decisionCourant(LigneEnCours $ligne, ?ReponseHistorique $present, ?ReponseHistorique $remontee, \DateTimeImmutable $jourMeme): ?EcritureLigne
    {
        $presentObtenu = null !== $present && $present->estObtenu() ? $present : null;
        $remonteeObtenue = null !== $remontee && $remontee->estObtenu() ? $remontee : null;

        $etat = $ligne->etat;
        $devise = $presentObtenu->devise ?? $remonteeObtenue->devise ?? $etat->devise;
        $couvert = null === $presentObtenu ? $etat->couvertJusquAu : $this->couvert($ligne, $jourMeme);
        $sansResultat = $etat->sansResultatLe;
        // Remontée en échec : silencieuse, retentée au clic suivant (RG-181, RG-183) ; sans résultat ou sans cours assez ancien : attente (RG-186).
        if (null !== $remontee && IssueHistorique::Echec !== $remontee->issue) {
            $sansResultat = null !== $remonteeObtenue && !self::sansCoursAssezAncien($remonteeObtenue, $ligne) ? null : $jourMeme;
        }

        $nouvelEtat = new EtatHistorique($devise, $etat->dernierRechargementComplet, $couvert, $sansResultat);
        $cours = ($presentObtenu->cours ?? []) + ($remonteeObtenue->cours ?? []);
        $divisions = self::fusionner($presentObtenu->divisions ?? [], $remonteeObtenue->divisions ?? []);

        if ([] === $cours && [] === $divisions && self::memeEtat($etat, $nouvelEtat)) {
            return null;
        }

        return new EcritureLigne($ligne->id, false, $cours, $divisions, $nouvelEtat);
    }

    /**
     * RG-186 : aucun cours au plus tard le jour de la plus ancienne opération.
     */
    private static function sansCoursAssezAncien(ReponseHistorique $reponse, LigneEnCours $ligne): bool
    {
        $limite = $ligne->plusAncienneOperation->format('Y-m-d');
        foreach (array_keys($reponse->cours) as $jour) {
            if ($jour <= $limite) {
                return false;
            }
        }

        return true;
    }

    /**
     * RG-180 : dernier jour couvert, borné à la veille du jour même ; une ligne soldée l'est au plus à sa dernière opération.
     */
    private function couvert(LigneEnCours $ligne, \DateTimeImmutable $jourMeme): \DateTimeImmutable
    {
        $veille = $jourMeme->modify('-1 day');

        return null === $ligne->finDemandee ? $veille : min($ligne->finDemandee, $veille);
    }

    private function avecSansResultat(EtatHistorique $etat, \DateTimeImmutable $jourMeme): EtatHistorique
    {
        return new EtatHistorique($etat->devise, $etat->dernierRechargementComplet, $etat->couvertJusquAu, $jourMeme);
    }

    private static function memeEtat(EtatHistorique $a, EtatHistorique $b): bool
    {
        return $a->devise === $b->devise
            && $a->dernierRechargementComplet?->format('Y-m-d') === $b->dernierRechargementComplet?->format('Y-m-d')
            && $a->couvertJusquAu?->format('Y-m-d') === $b->couvertJusquAu?->format('Y-m-d')
            && $a->sansResultatLe?->format('Y-m-d') === $b->sansResultatLe?->format('Y-m-d');
    }

    /**
     * Divisions des deux réponses ; celle du présent l'emporte pour un même jour.
     *
     * @param list<DivisionPubliee> $present
     * @param list<DivisionPubliee> $remontee
     *
     * @return list<DivisionPubliee>
     */
    private static function fusionner(array $present, array $remontee): array
    {
        $parJour = [];
        foreach ([...$remontee, ...$present] as $division) {
            $parJour[$division->jour] = $division;
        }

        return array_values($parJour);
    }

    /**
     * Demandes de taux d'une devise (RG-184) : du dernier jour conservé, inclus, à aujourd'hui, et remontée jusqu'au besoin (plus ancienne
     * opération moins la marge) si les taux conservés commencent trop tard ; toute la période sans taux conservé.
     *
     * @param array{\DateTimeImmutable, \DateTimeImmutable}|null $bornes premier et dernier jour conservés
     *
     * @return list<TauxAttendus>
     */
    private function demanderTaux(string $devise, \DateTimeImmutable $plusAncienneOperation, ?array $bornes): array
    {
        $besoin = self::debutDesTaux($plusAncienneOperation);
        if (null === $bornes) {
            return [$this->fournisseurTaux->demander($devise, $besoin)];
        }

        $demandes = [$this->fournisseurTaux->demander($devise, $bornes[1])];
        if (self::commencentTropTard($bornes[0], $besoin)) {
            $demandes[] = $this->fournisseurTaux->demander($devise, $besoin, $bornes[0]);
        }

        return $demandes;
    }

    /**
     * Complément d'une devise demandée pour des opérations moins anciennes (RG-184) : du nouveau besoin à ce que couvrent déjà la demande et
     * les taux conservés, ou `null` s'il n'y manque rien.
     *
     * @param array{\DateTimeImmutable, \DateTimeImmutable}|null $bornes premier et dernier jour conservés
     */
    private function demanderComplementTaux(string $devise, \DateTimeImmutable $plusAncienneOperation, \DateTimeImmutable $dejaCouverte, ?array $bornes): ?TauxAttendus
    {
        $besoin = self::debutDesTaux($plusAncienneOperation);
        $couvert = self::debutDesTaux($dejaCouverte);
        // Sans remontée demandée par lancer(), la couverture commence au premier taux conservé.
        if (null !== $bornes && !self::commencentTropTard($bornes[0], $couvert)) {
            if (!self::commencentTropTard($bornes[0], $besoin)) {
                return null;
            }
            $couvert = $bornes[0];
        }

        return $this->fournisseurTaux->demander($devise, $besoin, $couvert);
    }

    /**
     * Plus ancienne opération de chaque devise étrangère connue.
     *
     * @param list<array{string|null, \DateTimeImmutable}> $lignes devise et plus ancienne opération de chaque ligne
     *
     * @return array<string, \DateTimeImmutable>
     */
    private static function besoinsParDevise(array $lignes): array
    {
        $besoins = [];
        foreach ($lignes as [$devise, $plusAncienne]) {
            if (null !== $devise && 'EUR' !== $devise) {
                $besoins[$devise] = isset($besoins[$devise]) ? min($besoins[$devise], $plusAncienne) : $plusAncienne;
            }
        }

        return $besoins;
    }

    private static function debutDesTaux(\DateTimeImmutable $plusAncienneOperation): \DateTimeImmutable
    {
        return $plusAncienneOperation->modify('-'.self::MARGE_TAUX);
    }

    private static function commencentTropTard(\DateTimeImmutable $premierTaux, \DateTimeImmutable $besoin): bool
    {
        return Jours::entre($besoin, $premierTaux) > self::ECART_TAUX;
    }

    /**
     * Une transaction par ligne : cours, divisions et état sont cohérents ; une ligne en erreur de base n'empêche pas l'écriture des autres
     * (elle est redemandée au clic suivant, RG-183).
     */
    private function ecrire(EcritureLigne $ecriture): void
    {
        try {
            $this->connexion->transactional(function () use ($ecriture): void {
                if ($ecriture->remplacerTout) {
                    $this->cours->remplacerTout($ecriture->ligneId, $ecriture->cours, $ecriture->divisions);
                } else {
                    $this->cours->completer($ecriture->ligneId, $ecriture->cours, $ecriture->divisions);
                }
                $this->etats->ecrire($ecriture->ligneId, $ecriture->etat);
            });
        } catch (ExceptionDbal) {
            // Redemandé au clic suivant.
        }
    }

    /**
     * Le jour même est celui de Paris, comme celui des cours du CW8 (RG-106).
     */
    private function jourMeme(): \DateTimeImmutable
    {
        return $this->horloge->now()->setTimezone(new \DateTimeZone('Europe/Paris'));
    }
}
