<?php

declare(strict_types=1);

namespace App\Portefeuille;

use App\Cours\DivisionPubliee;
use App\Cours\EtatHistorique;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\FamilleOperation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\EffetApplique;
use App\Portefeuille\Detention\QuantiteDetenue;
use App\Portefeuille\Liste\Intervention\LignesACorriger;
use App\Portefeuille\Liste\ListeDuPortefeuille;
use App\Portefeuille\Panneau\ComplementLibelle;
use App\Portefeuille\Panneau\ElementHistorique;
use App\Portefeuille\Panneau\Frise\FriseLigne;
use App\Portefeuille\Panneau\Frise\ValeurDeLaLigne;
use App\Portefeuille\Panneau\PanneauLigne;
use App\Portefeuille\Performance\BornesLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\ComparaisonCw8;
use App\Portefeuille\Performance\FluxRetenu;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Performance\PortefeuillePeriode;
use App\Portefeuille\Performance\ResultatCw8;
use App\Portefeuille\Performance\SerieJournaliere;
use App\Portefeuille\Periode\ChoixPeriode;
use App\Portefeuille\Periode\Periode;
use App\Portefeuille\Periode\PeriodeResolue;
use App\Portefeuille\Titres\ChainesDeTitres;
use App\Portefeuille\Valorisation\CoursDeLaLigne;
use App\Repository\ActionsRecuesRepository;
use App\Repository\CoursCw8Repository;
use App\Repository\CoursLigneRepository;
use App\Repository\EffetTitresRepository;
use App\Repository\EtatHistoriqueLigneRepository;
use App\Repository\LigneRepository;
use App\Repository\OperationRepository;
use App\Repository\TauxChangeRepository;
use Symfony\Component\Clock\ClockInterface;

/**
 * Charge les lignes, leurs effets, leurs actions reçues et leurs opérations (quatre requêtes) et en déduit leur performance. Une ligne
 * affichée réunit un titre et ses anciens titres (RG-228), selon ChainesDeTitres.
 *
 * Seul point d'entrée des calculs : les opérations y passent par OperationsLigne, qui écarte les opérations exclues (RG-95).
 */
final readonly class Portefeuille
{
    public function __construct(
        private LigneRepository $lignes,
        private OperationRepository $operations,
        private ClockInterface $horloge,
        private CoursCw8Repository $coursCw8,
        private CoursLigneRepository $coursLigne,
        private EtatHistoriqueLigneRepository $etatsLigne,
        private TauxChangeRepository $tauxChange,
        private EffetTitresRepository $effets,
        private ActionsRecuesRepository $actionsRecues,
    ) {
    }

    /**
     * Lignes triées (RG-08, RG-26).
     *
     * @return list<PerformanceLigne>
     */
    public function lignes(): array
    {
        return $this->analyser()[0];
    }

    /**
     * Tout ce que la page « Lignes » calcule sur toutes les lignes (RG-08, RG-61, RG-76, RG-105) : lignes avec la durée de détention (RG-111)
     * et l'écart avec le CW8 (RG-112) de chacune, chiffres clés, comparaison du portefeuille au CW8 et lignes à corriger (RG-245). Les
     * opérations et la série du CW8 ne sont lues qu'une fois pour l'ensemble, en un nombre de requêtes indépendant du nombre de lignes.
     * Une période choisie ajoute au plus trois lectures : états, cours et taux à ses bornes.
     */
    public function liste(ChoixPeriode $choix = new ChoixPeriode()): ListeDuPortefeuille
    {
        $aujourdhui = $this->aujourdhui();
        $serie = $this->coursCw8->serie();
        [$performances, $operations, $premiereOperation] = $this->analyser();
        $resolue = PeriodeResolue::resoudre($choix, $aujourdhui, $premiereOperation);

        $lignes = array_map(
            static fn (PerformanceLigne $p): PerformanceLigne => $p->avecIndicateursListe($p->periodes->joursTotal($aujourdhui), ComparaisonCw8::ligne($p, $serie)->ecart),
            $performances,
        );
        $chiffres = CalculPerformance::portefeuille($lignes);

        $publiees = $this->coursLigne->divisionsParLigne();
        $etats = null;
        $periode = $resolue->periode;
        $surPeriode = null;
        if (null !== $periode) {
            $surPeriode = PortefeuillePeriode::composer($this->lignesSurPeriode($periode, $performances, $operations, $publiees, $etats), $serie, $periode);
        }
        $aCorriger = LignesACorriger::composer($lignes, $this->divisionsNonSuivies($lignes, $operations, $publiees, $etats, $aujourdhui));

        if (null === $surPeriode) {
            return new ListeDuPortefeuille($lignes, $chiffres, ComparaisonCw8::portefeuille($lignes, $chiffres, $serie), $aCorriger, $chiffres, $resolue, $chiffres->dateDerniersCours);
        }

        return new ListeDuPortefeuille(
            $surPeriode->lignes,
            $surPeriode->chiffres,
            $surPeriode->cw8,
            $aCorriger,
            $chiffres,
            $resolue,
            $surPeriode->dateCoursRetenus,
            $surPeriode->nombreMasquees,
            $surPeriode->nomsEcartes,
            $surPeriode->totalAuDebut,
        );
    }

    /**
     * Toutes les lignes calculées sur la période, dans l'ordre par défaut de la date de fin (RG-26, RG-292). Les cours ne sont lus qu'aux
     * bornes passées des lignes détenues, quel que soit leur nombre.
     *
     * @param list<PerformanceLigne>            $performances
     * @param array<int, OperationsLigne>       $operations   par `spl_object_id` de la ligne
     * @param array<int, list<DivisionPubliee>> $publiees     par identifiant de ligne
     * @param array<int, EtatHistorique>|null   $etats        renseigné s'il a fallu les lire
     *
     * @return list<PerformanceLigne>
     */
    private function lignesSurPeriode(Periode $periode, array $performances, array $operations, array $publiees, ?array &$etats): array
    {
        $demandes = [];
        foreach ($performances as $performance) {
            $jours = BornesLigne::joursAValoriser($periode, $operations[spl_object_id($performance->ligne)]);
            if ([] !== $jours) {
                $demandes[self::id($performance->ligne)] = $jours;
            }
        }
        $cours = [];
        $taux = [];
        if ([] !== $demandes) {
            $etats = $this->etatsLigne->tous();
            $cours = $this->coursLigne->auxJours($demandes);
            $taux = $this->tauxAuxJours($cours, $demandes, $etats);
        }

        $lignes = [];
        foreach ($performances as $performance) {
            $ligne = $performance->ligne;
            $id = self::id($ligne);
            $devise = ($etats[$id] ?? null)?->devise;
            $historique = isset($cours[$id])
                ? new CoursDeLaLigne(
                    $cours[$id]['cours'],
                    $devise,
                    null === $devise || 'EUR' === $devise ? null : ($taux[$devise] ?? null),
                    $publiees[$id] ?? [],
                    $cours[$id]['dernier'],
                )
                : CoursDeLaLigne::aucun();
            $operationsDeLaLigne = $operations[spl_object_id($ligne)];
            $lignes[] = CalculPerformance::ligne($ligne, $operationsDeLaLigne, BornesLigne::calculer($periode, $ligne, $operationsDeLaLigne, $historique));
        }

        return CalculPerformance::trier($lignes);
    }

    /**
     * Taux des devises étrangères, au jour du cours retenu de chaque ligne (RG-184) ; aucune lecture si tout est en euros.
     *
     * @param array<int, array{cours: SerieJournaliere, dernier: \DateTimeImmutable}> $cours    par identifiant de ligne
     * @param array<int, non-empty-list<string>>                                      $demandes jours demandés par identifiant de ligne
     * @param array<int, EtatHistorique>                                              $etats
     *
     * @return array<string, SerieJournaliere> par devise
     */
    private function tauxAuxJours(array $cours, array $demandes, array $etats): array
    {
        $parDevise = [];
        foreach ($cours as $id => $conserve) {
            $devise = ($etats[$id] ?? null)?->devise;
            if (null === $devise || 'EUR' === $devise) {
                continue;
            }
            foreach ($demandes[$id] as $jour) {
                $jourCours = $conserve['cours']->jourAu(new \DateTimeImmutable($jour))?->format('Y-m-d');
                if (null !== $jourCours) {
                    $parDevise[$devise][$jourCours] = $jourCours;
                }
            }
        }

        return [] === $parDevise ? [] : $this->tauxChange->auxJours(array_map(array_values(...), $parDevise));
    }

    /**
     * Lignes triées avec leur performance et leurs opérations, une seule lecture des opérations.
     *
     * @return array{list<PerformanceLigne>, array<int, OperationsLigne>, \DateTimeImmutable|null} performances triées (RG-26), opérations de
     *                                                                                             chaque ligne, par `spl_object_id` de la
     *                                                                                             ligne, et date de la première opération
     */
    private function analyser(): array
    {
        // Les effets d'abord : leurs titres sont chargés avec eux, les opérations complètent ensuite leurs événements.
        $chaines = $this->chaines();
        $toutes = $this->operations->toutesTriees();
        $operationsParLigne = [];
        foreach ($toutes as $operation) {
            $operationsParLigne[spl_object_id($chaines->racine($operation->ligne))][] = $operation;
        }

        $operations = [];
        $performances = [];
        foreach ($this->lignes->toutes() as $ligne) {
            if ($chaines->racine($ligne) !== $ligne) {
                continue;
            }
            $operationsDeLaLigne = $chaines->operationsLigne($ligne, $operationsParLigne[spl_object_id($ligne)] ?? []);
            $operations[spl_object_id($ligne)] = $operationsDeLaLigne;
            $performances[] = CalculPerformance::ligne($ligne, $operationsDeLaLigne);
        }

        return [CalculPerformance::trier($performances), $operations, array_first($toutes)?->date];
    }

    /**
     * RG-249 : plus ancienne division publiée absente des opérations des lignes détenues. Les cours ne sont lus que pour les lignes détenues,
     * sans événement de titres en attente, pour lesquelles la source a publié une division ; sans elles, aucune lecture.
     *
     * @param list<PerformanceLigne>            $lignes
     * @param array<int, OperationsLigne>       $operations par `spl_object_id` de la ligne
     * @param array<int, list<DivisionPubliee>> $publiees   par identifiant de ligne
     * @param array<int, EtatHistorique>|null   $etats      déjà lus, le cas échéant
     *
     * @return array<int, \DateTimeImmutable> par `spl_object_id` de la ligne
     */
    private function divisionsNonSuivies(array $lignes, array $operations, array $publiees, ?array $etats, \DateTimeImmutable $aujourdhui): array
    {
        $candidates = [];
        foreach ($lignes as $performance) {
            $id = self::id($performance->ligne);
            if ($performance->estDetenue() && 0 === $performance->nombreEvenementsDeTitres && isset($publiees[$id])) {
                $candidates[$id] = $performance;
            }
        }
        if ([] === $candidates) {
            return [];
        }

        $series = $this->coursLigne->series(array_keys($candidates));
        $etats ??= $this->etatsLigne->tous();
        $taux = [];
        $dates = [];
        foreach ($candidates as $id => $performance) {
            $devise = ($etats[$id] ?? null)?->devise;
            $cle = spl_object_id($performance->ligne);
            $date = ValeurDeLaLigne::divisionNonSuivie(
                $performance,
                $operations[$cle],
                new CoursDeLaLigne(
                    $series[$id] ?? new SerieJournaliere([], []),
                    $devise,
                    null === $devise || 'EUR' === $devise ? null : ($taux[$devise] ??= $this->tauxChange->serie($devise)),
                    $publiees[$id],
                ),
                $aujourdhui,
            );
            unset($series[$id]);
            if (null !== $date) {
                $dates[$cle] = $date;
            }
        }

        return $dates;
    }

    /**
     * Lignes données qui sont détenues (RG-10, RG-153), calculées comme sur les pages (exclusions RG-95, divisions RG-09, anciens titres
     * RG-229, actions reçues RG-255) ; une ligne sans opération ni action reçue n'est pas détenue. Un titre rattaché n'est pas une ligne : il est absent du résultat, ses
     * objectifs sont donc conservés (RG-241). Lit les seules opérations de ces lignes, relues en base.
     *
     * @param list<int> $idsLignes
     *
     * @return array<int, bool> détenue ou non, par identifiant de ligne
     */
    public function detenues(array $idsLignes): array
    {
        $chaines = $this->chaines();
        $lignes = [];
        foreach ($this->lignes->parIds($idsLignes) as $ligne) {
            $lignes[self::id($ligne)] = $ligne;
        }

        $titres = array_map($chaines->titres(...), array_filter($lignes, static fn (Ligne $l): bool => $chaines->racine($l) === $l));

        $operationsParLigne = [];
        foreach ($this->operations->desLignes(array_map(self::id(...), array_merge(...array_values($titres)))) as $operation) {
            $operationsParLigne[self::id($chaines->racine($operation->ligne))][] = $operation;
        }

        $detenues = [];
        foreach ($idsLignes as $id) {
            $ligne = $lignes[$id] ?? null;
            if (null === $ligne) {
                $detenues[$id] = false;
            } elseif (isset($titres[$id])) {
                $detenues[$id] = QuantiteDetenue::depuis($chaines->operationsLigne($ligne, $operationsParLigne[$id] ?? [])->parcours)->estDetenue();
            }
        }

        return $detenues;
    }

    /**
     * Événement de titres retrouvé par son identifiant sur la ligne affichée d'une ligne, anciens titres compris (RG-228).
     */
    public function evenement(ChainesDeTitres $chaines, Ligne $ligne, int $id): ?Operation
    {
        return array_find(
            $this->operationsDeLaLigne($chaines, $chaines->racine($ligne)),
            static fn (Operation $o): bool => $o->getId() === $id && FamilleOperation::EvenementDeTitres === $o->type->famille(),
        );
    }

    /**
     * Opérations de tous les titres d'une ligne affichée, relues en base.
     *
     * @return list<Operation>
     */
    public function operationsDeLaLigne(ChainesDeTitres $chaines, Ligne $racine): array
    {
        return $this->operations->desLignes(array_map(self::id(...), $chaines->titres($racine)));
    }

    /**
     * Effets, rattachements et actions reçues de tous les titres, en deux requêtes.
     */
    public function chaines(): ChainesDeTitres
    {
        return new ChainesDeTitres($this->effets->tous(), $this->actionsRecues->toutes());
    }

    /**
     * Contenu du panneau d'une ligne affichée (RG-14, RG-28, RG-83 à RG-90, RG-228) : une seule lecture des opérations de ses titres. Avec une
     * période, ses chiffres sont calculés sur elle (RG-294) sans autre lecture de cours que celle de la frise ; seule la première opération
     * est cherchée en plus, quand la liste de la même page ne l'a pas déjà résolue.
     *
     * @param PeriodeResolue|null $dejaResolue période résolue par la liste affichée derrière le panneau : même jour pour les deux (D9)
     */
    public function panneau(Ligne $ligne, ChoixPeriode $choix = new ChoixPeriode(), ?PeriodeResolue $dejaResolue = null): PanneauLigne
    {
        $chaines = $this->chaines();
        $operations = $chaines->operationsLigne($ligne, $this->operations->deTitres($chaines->titres($ligne)));
        $performance = CalculPerformance::ligne($ligne, $operations);
        $resolue = $dejaResolue ?? PeriodeResolue::resoudre($choix, $this->aujourdhui(), $choix->estDemandee() ? $this->operations->plusAncienneDate() : null);
        $aujourdhui = $resolue->aujourdhui;
        $periode = $resolue->periode;
        $serie = $this->coursCw8->serie();
        $historique = $this->coursDeLaLigne($ligne);

        $bornes = null === $periode ? null : BornesLigne::calculer($periode, $ligne, $operations, $historique);
        $calculee = null === $bornes ? $performance : CalculPerformance::ligne($ligne, $operations, $bornes);
        // RG-295 : une ligne masquée par la période n'a aucun chiffre.
        $chiffres = $calculee->masquee ? null : $calculee;

        $devise = $ligne->coursDevise();
        $valeurDevise = null === $devise || 'EUR' === $devise ? null : $ligne->coursDeviseValeur();
        if (null !== $periode && !$periode->finitAujourdhui) {
            // RG-86 : à une fin passée, le cours en devise est celui retenu ce jour-là.
            $devise = $chiffres?->coursALaFin?->devise;
            $valeurDevise = $chiffres?->coursALaFin?->enDevise;
        }

        return new PanneauLigne(
            performance: $performance,
            chiffres: $chiffres,
            periodeChoisie: $periode,
            elements: array_map(
                static fn (Operation $o): ElementHistorique => ElementHistorique::depuisOperation(
                    $o,
                    $operations->effetDe($o),
                    $o->ligne === $ligne ? null : $o->ligne,
                    ComplementLibelle::de($o, $operations->effetDe($o), $operations->distributionDe($o)),
                    $operations->distributionDe($o),
                ),
                $operations->toutes,
            ),
            periodes: $performance->periodes,
            aujourdhui: $aujourdhui,
            flux: null === $chiffres ? [] : FluxRetenu::depuis($operations->retenues, $chiffres->estDetenue(), $chiffres->valeurActuelle, $chiffres->dateValeurActuelle, $operations->parcours->effets, $operations->distributions, $bornes),
            rendementTotal: $chiffres?->rendementTotal(),
            coursDevise: $valeurDevise?->round(2),
            devise: null === $valeurDevise ? null : $devise,
            cw8: null === $chiffres ? ResultatCw8::nonCalculable() : ComparaisonCw8::ligne($chiffres, $serie, $periode),
            frise: FriseLigne::calculer($performance, $operations, $serie, $aujourdhui, $historique),
            anciensTitres: $operations->rattachements,
            receptions: $operations->receptions,
            datesAVerifier: self::datesDistinctes($operations->saisiesAVerifier()),
            peutEtreRattachee: [] !== $chaines->ciblesPossibles($ligne, $this->lignes->toutes()),
        );
    }

    /**
     * Ce que l'actualisation a conservé pour la valeur de la ligne (RG-180, RG-184, RG-190) : trois lectures indexées, aucun appel réseau.
     */
    private function coursDeLaLigne(Ligne $ligne): CoursDeLaLigne
    {
        $id = self::id($ligne);
        $devise = $this->etatsLigne->deLaLigne($id)->devise;

        return new CoursDeLaLigne(
            $this->coursLigne->serie($id),
            $devise,
            null === $devise || 'EUR' === $devise ? null : $this->tauxChange->serie($devise),
            $this->coursLigne->divisions($id),
        );
    }

    /**
     * @param list<EffetApplique> $saisies
     *
     * @return list<\DateTimeImmutable> par ordre croissant
     */
    private static function datesDistinctes(array $saisies): array
    {
        $dates = [];
        foreach ($saisies as $saisie) {
            $dates[$saisie->effet->date->format('Y-m-d')] = $saisie->effet->date;
        }
        ksort($dates);

        return array_values($dates);
    }

    private static function id(Ligne $ligne): int
    {
        return $ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.');
    }

    private function aujourdhui(): \DateTimeImmutable
    {
        return $this->horloge->now()->setTimezone(new \DateTimeZone('Europe/Paris'));
    }
}
