<?php

declare(strict_types=1);

namespace App\Portefeuille;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\QuantiteDetenue;
use App\Portefeuille\Panneau\ElementHistorique;
use App\Portefeuille\Panneau\Frise\CoursDeLaLigne;
use App\Portefeuille\Panneau\Frise\FriseLigne;
use App\Portefeuille\Panneau\PanneauLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\ComparaisonCw8;
use App\Portefeuille\Performance\FluxRetenu;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Performance\PerformancePortefeuille;
use App\Portefeuille\Performance\RendementTotal;
use App\Portefeuille\Performance\ResultatCw8;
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
        $operationsParLigne = [];
        foreach ($this->operations->toutesTriees() as $operation) {
            $operationsParLigne[spl_object_id($operation->ligne)][] = $operation;
        }

        $performances = array_map(
            static fn (Ligne $ligne): PerformanceLigne => CalculPerformance::ligne($ligne, OperationsLigne::depuis($operationsParLigne[spl_object_id($ligne)] ?? [])),
            $this->lignes->toutes(),
        );

        return CalculPerformance::trier($performances);
    }

    /**
     * Lignes de la page « Lignes » (RG-08) : comme `lignes()`, avec la durée de détention (RG-111) et l'écart avec le CW8 (RG-112) de chacune,
     * la série du CW8 n'étant lue qu'une fois pour l'ensemble des lignes. Afficher la liste la lit deux fois en tout (ici, puis dans `comparaisonCw8()`),
     * trois avec un panneau ouvert (`panneau()`) : chaque lecture charge la table entière.
     *
     * @return list<PerformanceLigne>
     */
    public function lignesDeLaListe(): array
    {
        $aujourdhui = $this->aujourdhui();
        $serie = $this->coursCw8->serie();

        return array_map(
            static fn (PerformanceLigne $p): PerformanceLigne => $p->avecIndicateursListe($p->periodes->joursTotal($aujourdhui), ComparaisonCw8::ligne($p, $serie)->ecart),
            $this->lignes(),
        );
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
     * Comparaison du portefeuille au CW8 (RG-105, RG-108), sur toutes les lignes quelle que soit la recherche (RG-76).
     *
     * @param list<PerformanceLigne> $lignes
     */
    public function comparaisonCw8(array $lignes, PerformancePortefeuille $total): ResultatCw8
    {
        return ComparaisonCw8::portefeuille($lignes, $total, $this->coursCw8->serie());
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
