<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use App\Entity\Ligne;
use App\Portefeuille\Detention\DureeDetention;
use App\Portefeuille\Detention\PeriodesDetention;
use BcMath\Number;

/**
 * Tout ce qu'affiche la liste pour une ligne (RG-08 à RG-13, RG-19, RG-23, RG-59).
 */
final readonly class PerformanceLigne
{
    /**
     * @param list<Flux> $flux           flux de la ligne, valeur actuelle comprise
     * @param list<Flux> $fluxOperations flux des seules opérations retenues (RG-90), valeur actuelle exclue : ils alimentent le placement CW8 (RG-101)
     * @param int        $joursDetention somme des jours des périodes de détention, la période en cours comptant jusqu'à aujourd'hui (RG-88) ; renseigné par
     *                                   le portefeuille, qui connaît la date du jour
     * @param float|null $ecartCw8       écart avec le CW8 en points, non arrondi (RG-103) ; `null` quand la comparaison n'est pas calculable (RG-104)
     */
    public function __construct(
        public Ligne $ligne,
        public Number $quantite,
        public bool $divisionARenseigner,
        public Number $totalInvesti,
        public Number $totalPercu,
        public ?Number $valeurActuelle,
        public ?\DateTimeImmutable $dateValeurActuelle,
        public ?\DateTimeImmutable $coursDu,
        public ?float $performance,
        public bool $moinsDUnAn,
        public ?Number $gain,
        public array $flux,
        public int $nombreExclues,
        public array $fluxOperations,
        public PeriodesDetention $periodes,
        public int $joursDetention = 0,
        public ?float $ecartCw8 = null,
    ) {
    }

    /**
     * Durée de détention et écart avec le CW8 de la liste (RG-111, RG-112), calculés avec la date du jour et la série du CW8.
     */
    public function avecIndicateursListe(int $joursDetention, ?float $ecartCw8): self
    {
        return clone($this, ['joursDetention' => $joursDetention, 'ecartCw8' => $ecartCw8]);
    }

    /**
     * RG-85 : `null` (« — ») si le gain n'est pas calculable ou si rien n'a été investi.
     */
    public function rendementTotal(): ?Number
    {
        return RendementTotal::calculer($this->gain, $this->totalInvesti);
    }

    /**
     * RG-88, RG-111 : durée totale des périodes de détention, calculée sur la somme de leurs jours.
     */
    public function dureeTotale(): string
    {
        return DureeDetention::libelle($this->joursDetention);
    }

    public function nombrePeriodes(): int
    {
        return \count($this->periodes->periodes);
    }

    /**
     * RG-10 : « Détenue » si la quantité détenue est strictement positive.
     */
    public function estDetenue(): bool
    {
        return $this->quantite->compare(0) > 0;
    }

    /**
     * RG-28 : dernier cours en euros d'une ligne détenue, `null` sans cours connu ou pour une ligne soldée.
     */
    public function dernierCours(): ?Number
    {
        return null === $this->coursDu ? null : $this->ligne->coursEur();
    }

    /**
     * RG-64 : le cours de cette ligne détenue est antérieur à la date des derniers cours du portefeuille (RG-63).
     */
    public function coursPlusAncienQue(?\DateTimeImmutable $dateDerniersCours): bool
    {
        return null !== $this->coursDu && null !== $dateDerniersCours && $this->coursDu < $dateDerniersCours;
    }

    public function statut(): string
    {
        return $this->estDetenue() ? 'Détenue' : 'Soldée';
    }
}
