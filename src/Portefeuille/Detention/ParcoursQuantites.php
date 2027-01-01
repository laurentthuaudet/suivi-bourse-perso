<?php

declare(strict_types=1);

namespace App\Portefeuille\Detention;

use App\Decimal\Decimal;
use App\Entity\ActionsRecues;
use App\Entity\EffetTitres;
use App\Entity\Operation;
use App\Enum\FamilleOperation;
use App\Enum\TypeOperation;
use BcMath\Number;

/**
 * Seul parcours des quantités (RG-09, RG-87, RG-225, RG-229), jour par jour :
 * 1. les divisions avec ratio multiplient le solde de leur titre ; une division sans ratio est ignorée et signalée ;
 * 2. les effets et rattachements s'appliquent, dans l'ordre reçu : le solde du titre devient le nombre obtenu, ajouté au solde du nouveau
 *    titre s'il est rattaché, les deux n'en faisant plus qu'un ;
 * 3. les achats, les transferts entrants et les actions reçues (RG-255, RG-267) s'ajoutent au solde courant de leur titre, puis
 *    les ventes s'en retranchent.
 *
 * Seuls les titres rattachés ont un solde à part jusqu'à leur rattachement ; tous les autres partagent celui de la ligne. La quantité de la
 * ligne est la somme des soldes ; elle peut être négative ou nulle.
 */
final readonly class ParcoursQuantites
{
    private const int DECIMALES = 6;

    private const int ECHELLE = 12;

    /** Solde de la ligne elle-même, et des titres qui n'en ont pas de séparé. */
    private const int LIGNE = 0;

    /**
     * @param array<string, JourDeParcours> $jours  par jour « AAAA-MM-JJ », par ordre croissant
     * @param list<EffetApplique>           $effets effets et rattachements, dans l'ordre d'application
     */
    private function __construct(
        public array $jours,
        public array $effets,
        public bool $divisionARenseigner,
    ) {
    }

    /**
     * @param list<Operation>     $operations opérations retenues pour le calcul (RG-95)
     * @param list<EffetTitres>   $effets     effets et rattachements de la ligne ; ceux d'un même jour dans l'ordre d'application
     * @param list<ActionsRecues> $receptions actions reçues par les titres de la ligne, leurs événements retenus pour le calcul
     */
    public static function parcourir(array $operations, array $effets = [], array $receptions = []): self
    {
        $operationsParJour = [];
        foreach ($operations as $operation) {
            $operationsParJour[$operation->date->format('Y-m-d')][] = $operation;
        }

        $effetsParJour = [];
        $groupes = [];
        foreach ($effets as $effet) {
            $effetsParJour[$effet->date->format('Y-m-d')][] = $effet;
            if (null !== $effet->ligneCible) {
                $groupes[spl_object_id($effet->ligne)] = spl_object_id($effet->ligne);
            }
        }

        $receptionsParJour = [];
        foreach ($receptions as $reception) {
            $receptionsParJour[$reception->operation->date->format('Y-m-d')][] = $reception;
        }

        $dates = array_keys($operationsParJour + $effetsParJour + $receptionsParJour);
        sort($dates);

        $soldes = [self::LIGNE => new Number(0)];
        $divisionARenseigner = false;
        $jours = [];
        $appliques = [];
        foreach ($dates as $jour) {
            $operationsDuJour = $operationsParJour[$jour] ?? [];
            $effetsDuJour = $effetsParJour[$jour] ?? [];
            $receptionsDuJour = $receptionsParJour[$jour] ?? [];

            foreach ($operationsDuJour as $operation) {
                if (TypeOperation::Division !== $operation->type) {
                    continue;
                }
                $ratio = $operation->ratioDivision();
                if (null === $ratio) {
                    $divisionARenseigner = true;
                } else {
                    $groupe = $groupes[spl_object_id($operation->ligne)] ?? self::LIGNE;
                    $soldes[$groupe] = ($soldes[$groupe] ?? new Number(0))->mul($ratio);
                }
            }

            foreach ($effetsDuJour as $effet) {
                $groupe = $groupes[spl_object_id($effet->ligne)] ?? self::LIGNE;
                $applique = self::appliquer($effet, $soldes[$groupe] ?? new Number(0));
                $appliques[] = $applique;
                $soldes[$groupe] = $applique->apres;

                if (null === $effet->ligneCible) {
                    continue;
                }
                $cible = $groupes[spl_object_id($effet->ligneCible)] ?? self::LIGNE;
                if ($cible !== $groupe) {
                    $soldes[$cible] = ($soldes[$cible] ?? new Number(0))->add($soldes[$groupe]);
                    unset($soldes[$groupe]);
                    $groupes = array_map(static fn (int $g): int => $g === $groupe ? $cible : $g, $groupes);
                }
            }

            $avantAchats = self::somme($soldes);
            foreach ($operationsDuJour as $operation) {
                if (FamilleOperation::Acquisition === $operation->type->famille()) {
                    $groupe = $groupes[spl_object_id($operation->ligne)] ?? self::LIGNE;
                    $soldes[$groupe] = ($soldes[$groupe] ?? new Number(0))->add(self::quantite($operation));
                }
            }
            foreach ($receptionsDuJour as $reception) {
                $groupe = $groupes[spl_object_id($reception->ligne)] ?? self::LIGNE;
                $soldes[$groupe] = ($soldes[$groupe] ?? new Number(0))->add($reception->quantite());
            }
            $apresAchats = self::somme($soldes);
            foreach ($operationsDuJour as $operation) {
                if (FamilleOperation::Vente === $operation->type->famille()) {
                    $groupe = $groupes[spl_object_id($operation->ligne)] ?? self::LIGNE;
                    $soldes[$groupe] = ($soldes[$groupe] ?? new Number(0))->sub(self::quantite($operation));
                }
            }

            $date = $operationsDuJour[0]->date ?? $effetsDuJour[0]->date ?? $receptionsDuJour[0]->operation->date;
            $jours[$jour] = new JourDeParcours($date, $operationsDuJour, $avantAchats, $apresAchats, self::somme($soldes));
        }

        return new self($jours, $appliques, $divisionARenseigner);
    }

    /**
     * Quantité détenue à la fin de chaque jour du parcours (RG-09, RG-177). Elle peut être négative ou nulle ; l'appelant
     * la ramène à zéro hors période de détention (RG-87).
     *
     * @return array<string, Number> par jour « AAAA-MM-JJ », par ordre croissant
     */
    public function quantitesParJour(): array
    {
        return array_map(static fn (JourDeParcours $jour): Number => $jour->apresVentes, $this->jours);
    }

    /**
     * Les mêmes jours, restreints à ceux d'une période, sans recalcul : les quantités restent celles de toute la vie (RG-284). Sans fin, tous
     * les jours à partir du début.
     */
    public function entre(\DateTimeImmutable $debut, ?\DateTimeImmutable $fin): self
    {
        $premier = $debut->format('Y-m-d');
        $dernier = $fin?->format('Y-m-d');
        $jours = array_filter($this->jours, static fn (string $jour): bool => $jour >= $premier && (null === $dernier || $jour <= $dernier), \ARRAY_FILTER_USE_KEY);

        return new self($jours, $this->effets, $this->divisionARenseigner);
    }

    /**
     * Quantité détenue au début d'un jour de période « AAAA-MM-JJ », divisions et effets de ce jour compris, avant ses achats et ses ventes
     * (RG-280).
     */
    public function quantiteAvantAchats(string $jour): Number
    {
        return isset($this->jours[$jour]) ? $this->jours[$jour]->avantAchats : $this->quantiteLaVeille($jour);
    }

    /**
     * Quantité détenue à la fin d'un jour « AAAA-MM-JJ », après ses opérations (RG-281) ; `null` : après la dernière opération.
     */
    public function quantiteAuSoir(?string $jour): Number
    {
        $quantite = new Number(0);
        foreach ($this->jours as $parcouru => $unJour) {
            if (null !== $jour && $parcouru > $jour) {
                break;
            }
            $quantite = $unJour->apresVentes;
        }

        return $quantite;
    }

    /**
     * Quantité détenue à la fin de la veille d'un jour « AAAA-MM-JJ » ; nulle avant la première opération (RG-269).
     */
    public function quantiteLaVeille(string $jour): Number
    {
        $quantite = new Number(0);
        foreach ($this->jours as $parcouru => $unJour) {
            if ($parcouru >= $jour) {
                break;
            }
            $quantite = $unJour->apresVentes;
        }

        return $quantite;
    }

    /**
     * RG-231 : le nombre saisi, tel quel tant que la quantité d'avant est celle du jour de la saisie, sinon recalculé en proportion.
     */
    private static function appliquer(EffetTitres $effet, Number $avant): EffetApplique
    {
        $arrondi = $avant->round(self::DECIMALES);
        if (0 === $arrondi->compare($effet->quantiteAvant())) {
            return new EffetApplique($effet, $avant, $effet->quantiteApres(), false);
        }

        $apres = $effet->quantiteApres()->mul($arrondi)->div($effet->quantiteAvant(), self::ECHELLE)->round(self::DECIMALES);

        return new EffetApplique($effet, $avant, $apres, true);
    }

    /**
     * @param array<int, Number> $soldes
     */
    private static function somme(array $soldes): Number
    {
        return array_reduce($soldes, static fn (Number $somme, Number $solde): Number => $somme->add($solde), new Number(0));
    }

    private static function quantite(Operation $operation): Number
    {
        return Decimal::abs($operation->quantite() ?? new Number(0));
    }
}
