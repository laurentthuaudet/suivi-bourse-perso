<?php

declare(strict_types=1);

namespace App\Portefeuille;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\QuantiteDetenue;
use App\Portefeuille\Liste\Frise\FrisePortefeuille;
use App\Portefeuille\Liste\Frise\LigneDeFrise;
use App\Portefeuille\Liste\ListeDuPortefeuille;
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
use App\Repository\CoursCw8Repository;
use App\Repository\CoursLigneRepository;
use App\Repository\EtatHistoriqueLigneRepository;
use App\Repository\LigneRepository;
use App\Repository\OperationRepository;
use App\Repository\TauxChangeRepository;
use Symfony\Component\Clock\ClockInterface;

/**
 * Charge les lignes et leurs opérations (deux requêtes, D9) et en déduit leur performance.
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
        $operationsParLigne = [];
        foreach ($this->operations->toutesTriees() as $operation) {
            $operationsParLigne[spl_object_id($operation->ligne)][] = $operation;
        }

        $operations = [];
        $performances = [];
        foreach ($this->lignes->toutes() as $ligne) {
            $operationsDeLaLigne = OperationsLigne::depuis($operationsParLigne[spl_object_id($ligne)] ?? []);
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
            $id = $performance->ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.');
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
     * Lignes données qui sont détenues (RG-10, RG-153), calculées comme sur les pages (exclusions RG-95, divisions RG-09) ;
     * une ligne sans aucune opération n'est pas détenue. Lit les seules opérations de ces lignes, relues en base.
     *
     * @param list<int> $idsLignes
     *
     * @return array<int, bool> détenue ou non, par identifiant de ligne
     */
    public function detenues(array $idsLignes): array
    {
        $parLigne = [];
        foreach ($this->operations->desLignes($idsLignes) as $operation) {
            $parLigne[$operation->ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.')][] = $operation;
        }

        $detenues = [];
        foreach ($idsLignes as $id) {
            $detenues[$id] = QuantiteDetenue::calculer(OperationsLigne::depuis($parLigne[$id] ?? [])->retenues)->estDetenue();
        }

        return $detenues;
    }

    /**
     * Contenu du panneau d'une ligne (RG-14, RG-28, RG-83 à RG-90) : une seule lecture des opérations de la ligne.
     */
    public function panneau(Ligne $ligne): PanneauLigne
    {
        $operations = OperationsLigne::depuis($this->operations->deLaLigne($ligne));
        $performance = CalculPerformance::ligne($ligne, $operations);
        $devise = $ligne->coursDevise();
        $valeurDevise = null === $devise || 'EUR' === $devise ? null : $ligne->coursDeviseValeur();
        $aujourdhui = $this->aujourdhui();
        $serie = $this->coursCw8->serie();

        return new PanneauLigne(
            performance: $performance,
            elements: array_map(static fn (Operation $o): ElementHistorique => ElementHistorique::depuisOperation($o), $operations->toutes),
            periodes: $performance->periodes,
            aujourdhui: $aujourdhui,
            flux: FluxRetenu::depuis($operations->retenues, $performance->estDetenue(), $performance->valeurActuelle, $performance->dateValeurActuelle),
            rendementTotal: RendementTotal::calculer($performance->gain, $performance->totalInvesti),
            coursDevise: $valeurDevise?->round(2),
            devise: null === $valeurDevise ? null : $devise,
            cw8: ComparaisonCw8::ligne($performance, $serie),
            frise: FriseLigne::calculer($performance, $operations, $serie, $aujourdhui, $this->coursDeLaLigne($ligne)),
        );
    }

    /**
     * Ce que l'actualisation a conservé pour la valeur de la ligne (RG-180, RG-184, RG-190) : trois lectures indexées, aucun appel réseau.
     */
    private function coursDeLaLigne(Ligne $ligne): CoursDeLaLigne
    {
        $id = $ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.');
        $devise = $this->etatsLigne->deLaLigne($id)->devise;

        return new CoursDeLaLigne(
            $this->coursLigne->serie($id),
            $devise,
            null === $devise || 'EUR' === $devise ? null : $this->tauxChange->serie($devise),
            $this->coursLigne->divisions($id),
        );
    }

    private function aujourdhui(): \DateTimeImmutable
    {
        return $this->horloge->now()->setTimezone(new \DateTimeZone('Europe/Paris'));
    }
}
