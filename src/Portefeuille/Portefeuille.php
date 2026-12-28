<?php

declare(strict_types=1);

namespace App\Portefeuille;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\EffetApplique;
use App\Portefeuille\Detention\QuantiteDetenue;
use App\Portefeuille\Liste\Frise\FrisePortefeuille;
use App\Portefeuille\Liste\Frise\LigneDeFrise;
use App\Portefeuille\Liste\ListeDuPortefeuille;
use App\Portefeuille\Panneau\ComplementLibelle;
use App\Portefeuille\Panneau\ElementHistorique;
use App\Portefeuille\Panneau\Frise\CoursDeLaLigne;
use App\Portefeuille\Panneau\Frise\FriseLigne;
use App\Portefeuille\Panneau\PanneauLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\ComparaisonCw8;
use App\Portefeuille\Performance\FluxRetenu;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Performance\RendementTotal;
use App\Portefeuille\Performance\SerieJournaliere;
use App\Portefeuille\Titres\ChainesDeTitres;
use App\Repository\CoursCw8Repository;
use App\Repository\CoursLigneRepository;
use App\Repository\EffetTitresRepository;
use App\Repository\EtatHistoriqueLigneRepository;
use App\Repository\LigneRepository;
use App\Repository\OperationRepository;
use App\Repository\TauxChangeRepository;
use Symfony\Component\Clock\ClockInterface;

/**
 * Charge les lignes, leurs effets et leurs opérations (trois requêtes, D9) et en déduit leur performance. Une ligne affichée réunit un titre
 * et ses anciens titres (RG-228), selon ChainesDeTitres.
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
     * Tout ce que la page « Lignes » calcule sur toutes les lignes (RG-08, RG-61, RG-76, RG-105, RG-196) : lignes avec la durée de détention (RG-111)
     * et l'écart avec le CW8 (RG-112) de chacune, chiffres clés, comparaison du portefeuille au CW8 et frise du portefeuille. Les opérations et
     * la série du CW8 ne sont lues qu'une fois pour l'ensemble ; la frise lit les cours de toutes les lignes en un nombre constant de requêtes.
     */
    public function liste(): ListeDuPortefeuille
    {
        $aujourdhui = $this->aujourdhui();
        $serie = $this->coursCw8->serie();
        [$performances, $operations] = $this->analyser();

        $lignes = array_map(
            static fn (PerformanceLigne $p): PerformanceLigne => $p->avecIndicateursListe($p->periodes->joursTotal($aujourdhui), ComparaisonCw8::ligne($p, $serie)->ecart),
            $performances,
        );
        $chiffres = CalculPerformance::portefeuille($lignes);

        return new ListeDuPortefeuille(
            $lignes,
            $chiffres,
            ComparaisonCw8::portefeuille($lignes, $chiffres, $serie),
            [] === $lignes ? null : FrisePortefeuille::calculer($this->lignesDeFrise($lignes, $operations, $aujourdhui), $serie, $aujourdhui, $chiffres),
        );
    }

    /**
     * Lignes triées avec leur performance et leurs opérations, une seule lecture des opérations.
     *
     * @return array{list<PerformanceLigne>, array<int, OperationsLigne>} performances triées (RG-26) et opérations de chaque ligne, par `spl_object_id` de la ligne
     */
    private function analyser(): array
    {
        // Les effets d'abord : leurs titres sont chargés avec eux, les opérations complètent ensuite leurs événements.
        $chaines = $this->chaines();
        $operationsParLigne = [];
        foreach ($this->operations->toutesTriees() as $operation) {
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

        return [CalculPerformance::trier($performances), $operations];
    }

    /**
     * Valeur de chaque ligne jour après jour, comme sur sa frise (RG-204) : les cours, taux et divisions de toutes les lignes sont lus en une requête
     * chacun (un taux par devise), et la série de chaque ligne est libérée dès sa valeur calculée.
     *
     * @param list<PerformanceLigne>      $lignes
     * @param array<int, OperationsLigne> $operations par `spl_object_id` de la ligne
     *
     * @return list<LigneDeFrise>
     */
    private function lignesDeFrise(array $lignes, array $operations, \DateTimeImmutable $aujourdhui): array
    {
        $series = $this->coursLigne->series();
        $divisions = $this->coursLigne->divisionsParLigne();
        $etats = $this->etatsLigne->tous();
        $taux = [];

        $lignesDeFrise = [];
        foreach ($lignes as $performance) {
            $operationsDeLaLigne = $operations[spl_object_id($performance->ligne)];
            $id = self::id($performance->ligne);
            $devise = ($etats[$id] ?? null)?->devise;
            $conversion = null === $devise || 'EUR' === $devise;
            $valeur = FriseLigne::valeurDeLaLigne(
                $performance,
                $operationsDeLaLigne,
                new CoursDeLaLigne(
                    $series[$id] ?? new SerieJournaliere([], []),
                    $devise,
                    $conversion ? null : ($taux[$devise] ??= $this->tauxChange->serie($devise)),
                    $divisions[$id] ?? [],
                ),
                $aujourdhui,
            );
            unset($series[$id]);
            $lignesDeFrise[] = new LigneDeFrise($performance, $operationsDeLaLigne, $valeur);
        }

        return $lignesDeFrise;
    }

    /**
     * @return list<Ligne>
     */
    public function lignesDetenues(): array
    {
        return array_values(array_map(
            static fn (PerformanceLigne $p): Ligne => $p->ligne,
            array_filter($this->lignes(), static fn (PerformanceLigne $p): bool => $p->estDetenue()),
        ));
    }

    /**
     * Lignes données qui sont détenues (RG-10, RG-153), calculées comme sur les pages (exclusions RG-95, divisions RG-09, anciens titres
     * RG-229) ; une ligne sans aucune opération n'est pas détenue. Un titre rattaché n'est pas une ligne : il est absent du résultat, ses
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
     * Effets et rattachements de tous les titres, en une requête.
     */
    public function chaines(): ChainesDeTitres
    {
        return new ChainesDeTitres($this->effets->tous());
    }

    /**
     * Contenu du panneau d'une ligne affichée (RG-14, RG-28, RG-83 à RG-90, RG-228) : une seule lecture des opérations de ses titres.
     */
    public function panneau(Ligne $ligne): PanneauLigne
    {
        $chaines = $this->chaines();
        $operations = $chaines->operationsLigne($ligne, $this->operations->deTitres($chaines->titres($ligne)));
        $performance = CalculPerformance::ligne($ligne, $operations);
        $devise = $ligne->coursDevise();
        $valeurDevise = null === $devise || 'EUR' === $devise ? null : $ligne->coursDeviseValeur();
        $aujourdhui = $this->aujourdhui();
        $serie = $this->coursCw8->serie();

        return new PanneauLigne(
            performance: $performance,
            elements: array_map(
                static fn (Operation $o): ElementHistorique => ElementHistorique::depuisOperation(
                    $o,
                    $operations->effetDe($o),
                    $o->ligne === $ligne ? null : $o->ligne,
                    ComplementLibelle::de($o, $operations->effetDe($o)),
                ),
                $operations->toutes,
            ),
            periodes: $performance->periodes,
            aujourdhui: $aujourdhui,
            flux: FluxRetenu::depuis($operations->retenues, $performance->estDetenue(), $performance->valeurActuelle, $performance->dateValeurActuelle, $operations->parcours->effets),
            rendementTotal: RendementTotal::calculer($performance->gain, $performance->totalInvesti),
            coursDevise: $valeurDevise?->round(2),
            devise: null === $valeurDevise ? null : $devise,
            cw8: ComparaisonCw8::ligne($performance, $serie),
            frise: FriseLigne::calculer($performance, $operations, $serie, $aujourdhui, $this->coursDeLaLigne($ligne)),
            anciensTitres: $operations->rattachements,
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
