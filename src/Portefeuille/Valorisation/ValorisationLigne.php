<?php

declare(strict_types=1);

namespace App\Portefeuille\Valorisation;

use App\Enum\TypeOperation;
use App\Portefeuille\Commun\OperationsLigne;
use BcMath\Number;

/**
 * Valeur en euros d'une quantité d'une ligne un jour donné : cours coté ce jour-là ou avant, recalé sur les divisions, les effets et les
 * actions gratuites (RG-187, RG-237, RG-269), puis converti (RG-184). Ce qui doit être vrai pour que cette valeur soit juste est contrôlé
 * par l'appelant. Calcul pur : rien n'est stocké.
 */
final readonly class ValorisationLigne
{
    private const int ECHELLE = 12;

    /**
     * Intervalles de recalage (RG-187) : premier jour inclus, jour de fin exclu, ratio, et si la source des cours est datée avant le courtier.
     *
     * @var list<array{string, string, Number, bool}>
     */
    public array $intervalles;

    public function __construct(
        private CoursDeLaLigne $historique,
        ConcordanceDivisions $concordance,
    ) {
        // RG-187 : intervalles où le cours coté est ramené à l'unité de la quantité détenue ce jour-là.
        $intervalles = [];
        foreach ($concordance->paires as $paire) {
            if ($paire['courtier'] === $paire['source']) {
                continue;
            }
            $intervalles[] = [
                min($paire['courtier'], $paire['source']),
                max($paire['courtier'], $paire['source']),
                $paire['ratio'],
                $paire['source'] < $paire['courtier'],
            ];
        }
        $this->intervalles = $intervalles;
    }

    /**
     * Ce que la source des cours publie comme une division : les divisions du courtier, les effets qui changent le nombre d'actions du même
     * titre (RG-237) et les actions gratuites reçues un même jour, comparées à la quantité de la veille (RG-269). Un effet au nombre inchangé
     * n'attend aucune division. Une division sans ratio n'y figure pas.
     *
     * @param OperationsLigne $operations toutes les opérations de la ligne, jamais celles d'une partie de sa vie
     *
     * @return list<ChangementAttendu>
     */
    public static function changements(OperationsLigne $operations): array
    {
        $divisions = [];
        foreach ($operations->retenues as $operation) {
            $ratio = TypeOperation::Division === $operation->type ? $operation->ratioDivision() : null;
            if (null !== $ratio) {
                $jour = $operation->date->format('Y-m-d');
                $divisions[$jour] = isset($divisions[$jour]) ? $divisions[$jour]->mul($ratio) : $ratio;
            }
        }

        $parcours = $operations->parcours;
        $changements = [];
        foreach ($divisions as $jour => $ratio) {
            $changements[] = ChangementAttendu::division($jour, $ratio);
        }
        foreach ($parcours->effets as $applique) {
            $evenement = $applique->effet->operation;
            if (null !== $evenement && null === $applique->effet->ligneCible && 0 !== $applique->avant->round(6)->compare($applique->apres)) {
                $changements[] = ChangementAttendu::effet($evenement->date->format('Y-m-d'), $evenement->type->libelle(), $applique->avant, $applique->apres);
            }
        }
        $gratuites = [];
        foreach ($operations->distributions as $distribution) {
            if (TypeOperation::ActionsGratuites === $distribution->operation->type) {
                $jour = $distribution->operation->date->format('Y-m-d');
                $gratuites[$jour] = ($gratuites[$jour] ?? new Number(0))->add($distribution->quantite());
            }
        }
        foreach ($gratuites as $jour => $recues) {
            $veille = $parcours->quantiteLaVeille($jour);
            $changements[] = ChangementAttendu::actionsGratuites($jour, $veille, $veille->add($recues));
        }

        return $changements;
    }

    /**
     * Valeur en euros, non arrondie, au cours du dernier jour coté au plus tard le jour donné (« AAAA-MM-JJ »).
     */
    public function valeur(Number $quantite, string $jour): Number
    {
        $date = new \DateTimeImmutable($jour);
        $valeur = $quantite->mul($this->historique->cours->valeurAu($date) ?? throw new \LogicException('Un jour valorisé a un cours.'));
        foreach ($this->intervalles as [$de, $a, $ratio, $sourcePlusTot]) {
            if ($jour >= $de && $jour < $a) {
                $valeur = $sourcePlusTot ? $valeur->mul($ratio) : $valeur->div($ratio, self::ECHELLE);
            }
        }
        if ($this->historique->convertit()) {
            // RG-184 : le taux est celui du jour du cours retenu, pas du jour demandé.
            $jourCours = $this->historique->cours->jourAu($date) ?? throw new \LogicException('Un jour valorisé a un cours.');
            $valeur = $valeur->div($this->historique->taux?->valeurAu($jourCours) ?? throw new \LogicException('Un jour valorisé a un taux.'), self::ECHELLE);
        }

        return $valeur;
    }
}
