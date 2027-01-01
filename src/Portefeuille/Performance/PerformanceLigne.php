<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use App\Entity\Ligne;
use App\Portefeuille\Detention\DureeDetention;
use App\Portefeuille\Detention\EffetApplique;
use App\Portefeuille\Detention\PeriodesDetention;
use App\Portefeuille\Detention\QuantiteDetenue;
use BcMath\Number;

/**
 * Tout ce qu'affiche la liste pour une ligne (RG-08 à RG-13, RG-19, RG-23, RG-59).
 */
final readonly class PerformanceLigne
{
    /**
     * @param list<Flux>              $flux                     flux de la ligne, valeur actuelle comprise
     * @param list<Flux>              $fluxOperations           flux des seules opérations retenues (RG-90), valeur actuelle exclue : ils alimentent le placement CW8 (RG-101)
     * @param IndicateursListe|null   $indicateursListe         durée de détention et écart avec le CW8, renseignés par le portefeuille (qui connaît la date du jour
     *                                                          et la série du CW8) pour les lignes de la liste uniquement ; `null` sinon
     * @param int                     $nombreEvenementsDeTitres événements de titres en attente (RG-223)
     * @param list<Ligne>             $anciensTitres            titres rattachés à la ligne (RG-228)
     * @param list<EffetApplique>     $saisiesAVerifier         effets et rattachements recalculés en proportion (RG-231)
     * @param \DateTimeImmutable|null $venteSansAchat           premier jour d'une vente à 0,00 € sans achat équivalent (RG-270)
     * @param \DateTimeImmutable|null $premierJourDeManque      premier jour à la fin duquel il manquait des actions (RG-271)
     * @param Number|null             $totalInvesti             `null` sur une période dont la valeur au début est inconnue (RG-285)
     * @param Number|null             $valeurAuDebut            sur une période, valeur de la ligne à son début (RG-280), si elle est connue
     * @param \DateTimeImmutable|null $valeurInconnueAu         sur une période, la date du début ou, à défaut, de la fin où la valeur est inconnue
     * @param bool                    $masquee                  ni détenue ni concernée par une opération de la période (RG-290)
     * @param CoursRetenu|null        $coursALaFin              cours retenu à une fin de période passée (RG-86)
     */
    public function __construct(
        public Ligne $ligne,
        public Number $quantite,
        public bool $divisionARenseigner,
        public ?Number $totalInvesti,
        public Number $totalPercu,
        public ?Number $valeurActuelle,
        public ?\DateTimeImmutable $dateValeurActuelle,
        public ?\DateTimeImmutable $coursDu,
        public ?float $performance,
        public bool $moinsDUnAn,
        public ?Number $gain,
        public array $flux,
        public int $nombreExclues,
        public int $nombreEvenementsDeTitres,
        public array $fluxOperations,
        public PeriodesDetention $periodes,
        public private(set) ?IndicateursListe $indicateursListe = null,
        public array $anciensTitres = [],
        public array $saisiesAVerifier = [],
        public ?\DateTimeImmutable $venteSansAchat = null,
        public ?\DateTimeImmutable $premierJourDeManque = null,
        public ?Number $valeurAuDebut = null,
        public ?\DateTimeImmutable $valeurInconnueAu = null,
        public bool $masquee = false,
        public ?CoursRetenu $coursALaFin = null,
    ) {
    }

    /**
     * RG-285 : ligne sans valeur connue sur la période, ou à division sans ratio ; elle ne compte pas dans le portefeuille (RG-288).
     */
    public function estEcarteeDeLaPeriode(): bool
    {
        return $this->divisionARenseigner || null !== $this->valeurInconnueAu;
    }

    /**
     * RG-84, RG-285 : `null` (« — ») si une division n'a pas de ratio ou si la valeur au début de la période est inconnue.
     */
    public function capitalMax(): ?Number
    {
        return $this->periodes->calculable && $this->periodes->capitalMaxConnu ? $this->periodes->capitalMax : null;
    }

    /**
     * Durée de détention et écart avec le CW8 de la liste (RG-111, RG-112), calculés avec la date du jour et la série du CW8.
     */
    public function avecIndicateursListe(int $joursDetention, ?float $ecartCw8): self
    {
        return clone($this, ['indicateursListe' => new IndicateursListe($joursDetention, $ecartCw8)]);
    }

    /**
     * RG-88 : jours de détention de la liste.
     *
     * @throws \LogicException si la ligne n'est pas passée par `avecIndicateursListe()`
     */
    public function joursDetention(): int
    {
        return $this->indicateurs()->joursDetention;
    }

    /**
     * RG-103 : écart avec le CW8 de la liste ; `null` s'il n'est pas calculable (RG-104).
     *
     * @throws \LogicException si la ligne n'est pas passée par `avecIndicateursListe()`
     */
    public function ecartCw8(): ?float
    {
        return $this->indicateurs()->ecartCw8;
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
        return DureeDetention::libelle($this->joursDetention());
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
        return QuantiteDetenue::estStrictementPositive($this->quantite);
    }

    /**
     * RG-28 : dernier cours en euros d'une ligne détenue, `null` sans cours connu ou pour une ligne soldée ; à une fin de période passée, le
     * cours retenu ce jour-là (RG-86).
     */
    public function dernierCours(): ?Number
    {
        return null === $this->coursDu ? null : ($this->coursALaFin->eur ?? $this->ligne->coursEur());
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

    private function indicateurs(): IndicateursListe
    {
        return $this->indicateursListe ?? throw new \LogicException('Les indicateurs de la liste (durée de détention, écart avec le CW8) ne sont pas renseignés : passer par avecIndicateursListe().');
    }
}
