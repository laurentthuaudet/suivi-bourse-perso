<?php

declare(strict_types=1);

namespace App\Portefeuille\Titres;

use App\Entity\ActionsRecues;
use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Portefeuille\Commun\OperationsLigne;

/**
 * Seul endroit qui décide quels titres (un par code ISIN) font une ligne affichée : un titre sans successeur, avec tous les titres qui lui
 * sont rattachés, directement ou par un autre (RG-228).
 */
final readonly class ChainesDeTitres
{
    /** @var array<int, EffetTitres> rattachement de chaque titre rattaché, par `spl_object_id` du titre */
    private array $rattachements;

    /**
     * @param list<EffetTitres>   $effets     tous les effets et rattachements, dans l'ordre de leur saisie
     * @param list<ActionsRecues> $receptions toutes les actions reçues lors de scissions (RG-252)
     */
    public function __construct(
        private array $effets,
        private array $receptions = [],
    ) {
        $rattachements = [];
        foreach ($effets as $effet) {
            if (null !== $effet->ligneCible) {
                $rattachements[spl_object_id($effet->ligne)] = $effet;
            }
        }
        $this->rattachements = $rattachements;
    }

    /**
     * Les mêmes chaînes avec une saisie de plus, ou à la place d'une autre, dont elle prend le rang.
     */
    public function avec(EffetTitres $saisie, ?EffetTitres $remplacee = null): self
    {
        $effets = $this->effets;
        $rang = null === $remplacee ? false : array_search($remplacee, $effets, true);
        if (false === $rang) {
            $effets[] = $saisie;
        } else {
            $effets[$rang] = $saisie;
        }

        return new self(array_values($effets), $this->receptions);
    }

    /**
     * Effet ou rattachement enregistré sous cet identifiant.
     */
    public function effet(int $id): ?EffetTitres
    {
        return array_find($this->effets, static fn (EffetTitres $e): bool => $e->getId() === $id);
    }

    /**
     * Effet saisi d'un événement.
     */
    public function effetDe(Operation $evenement): ?EffetTitres
    {
        return array_find($this->effets, static fn (EffetTitres $e): bool => $e->operation === $evenement);
    }

    /**
     * Actions reçues enregistrées sous cet identifiant.
     */
    public function reception(int $id): ?ActionsRecues
    {
        return array_find($this->receptions, static fn (ActionsRecues $r): bool => $r->getId() === $id);
    }

    /**
     * Actions reçues saisies sur un événement.
     */
    public function receptionDe(Operation $evenement): ?ActionsRecues
    {
        return array_find($this->receptions, static fn (ActionsRecues $r): bool => $r->operation === $evenement);
    }

    /**
     * Un événement pourvu d'un effet ou d'actions reçues ne s'exclut pas (RG-93) et ne se marque pas comme traité (RG-232).
     */
    public function estPourvu(Operation $evenement): bool
    {
        return null !== $this->effetDe($evenement) || null !== $this->receptionDe($evenement);
    }

    /**
     * Titres triés par nom d'instrument, puis code ISIN.
     *
     * @param list<Ligne> $titres
     *
     * @return list<Ligne>
     */
    public static function trierParNom(array $titres): array
    {
        $collator = new \Collator('fr_FR');
        usort($titres, static fn (Ligne $a, Ligne $b): int => ($collator->compare($a->instrument, $b->instrument) ?: 0) ?: ($a->isin <=> $b->isin));

        return $titres;
    }

    /**
     * Ligne affichée d'un titre.
     */
    public function racine(Ligne $titre): Ligne
    {
        while (null !== $cible = ($this->rattachements[spl_object_id($titre)] ?? null)?->ligneCible) {
            $titre = $cible;
        }

        return $titre;
    }

    /**
     * Anciens titres d'une ligne affichée, puis son propre titre.
     *
     * @return non-empty-list<Ligne>
     */
    public function titres(Ligne $racine): array
    {
        $titres = [];
        foreach ($this->rattachements as $rattachement) {
            if ($this->racine($rattachement->ligne) === $racine) {
                $titres[] = $rattachement->ligne;
            }
        }
        $titres[] = $racine;

        return $titres;
    }

    /**
     * Opérations, effets et actions reçues d'une ligne affichée. Les opérations sont triées par date, puis les anciens titres d'abord, le
     * plus ancien maillon de la chaîne en premier (RG-230). Les effets suivent l'ordre des opérations importées, puis les rattachements sans
     * événement celui de leur saisie (RG-225).
     *
     * @param list<Operation> $operations opérations de tous les titres de la ligne, dans l'ordre du dépôt
     */
    public function operationsLigne(Ligne $racine, array $operations): OperationsLigne
    {
        $titres = array_flip(array_map(spl_object_id(...), $this->titres($racine)));

        if (\count($titres) > 1) {
            usort($operations, fn (Operation $a, Operation $b): int => [$a->date->format('Y-m-d'), $this->distance($b->ligne)] <=> [$b->date->format('Y-m-d'), $this->distance($a->ligne)]);
        }

        // Rang de chaque opération dans les opérations importées, après le tri : c'est l'ordre des effets d'un même jour.
        $rangs = array_flip(array_map(spl_object_id(...), $operations));

        $effets = array_values(array_filter($this->effets, static fn (EffetTitres $e): bool => isset($titres[spl_object_id($e->ligne)])));
        usort($effets, static fn (EffetTitres $a, EffetTitres $b): int => (null === $a->operation ? \PHP_INT_MAX : $rangs[spl_object_id($a->operation)] ?? \PHP_INT_MAX)
            <=> (null === $b->operation ? \PHP_INT_MAX : $rangs[spl_object_id($b->operation)] ?? \PHP_INT_MAX));

        $receptions = array_values(array_filter($this->receptions, static fn (ActionsRecues $r): bool => isset($titres[spl_object_id($r->ligne)])));
        $distributions = array_values(array_filter($this->receptions, static fn (ActionsRecues $r): bool => isset($titres[spl_object_id($r->operation->ligne)])));

        return OperationsLigne::depuis($operations, $effets, $receptions, $distributions);
    }

    /**
     * Titres auxquels le titre donné peut être rattaché (RG-226, RG-243), triés par nom d'instrument puis code ISIN : ceux qui ne sont pas
     * déjà rattachés, hors lui-même ; aucun s'il est déjà rattaché. En modification, le rattachement modifié est ignoré et son titre actuel
     * reste proposé.
     *
     * @param list<Ligne> $titres tous les titres
     *
     * @return list<Ligne>
     */
    public function ciblesPossibles(Ligne $titre, array $titres, ?EffetTitres $modifie = null): array
    {
        $rattachement = $this->rattachements[spl_object_id($titre)] ?? null;
        if (null !== $rattachement && $rattachement !== $modifie) {
            return [];
        }

        $cibles = array_values(array_filter($titres, function (Ligne $candidat) use ($titre, $modifie): bool {
            $successeur = $this->rattachements[spl_object_id($candidat)] ?? null;

            return $candidat !== $titre && (null === $successeur || $successeur === $modifie || $candidat === $modifie?->ligneCible);
        }));

        return self::trierParNom($cibles);
    }

    /**
     * Nombre de rattachements entre un titre et sa ligne affichée.
     */
    private function distance(Ligne $titre): int
    {
        $distance = 0;
        while (null !== $cible = ($this->rattachements[spl_object_id($titre)] ?? null)?->ligneCible) {
            $titre = $cible;
            ++$distance;
        }

        return $distance;
    }
}
