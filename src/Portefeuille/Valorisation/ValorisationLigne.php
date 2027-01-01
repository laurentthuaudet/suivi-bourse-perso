<?php

declare(strict_types=1);

namespace App\Portefeuille\Valorisation;

use App\Enum\TypeOperation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\EffetApplique;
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

    /**
     * @param list<EffetApplique> $rattachements anciens titres de la ligne (RG-228)
     */
    public function __construct(
        private CoursDeLaLigne $historique,
        private ConcordanceDivisions $concordance,
        private array $rattachements = [],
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
     * @param OperationsLigne $operations toutes les opérations de la ligne, jamais celles d'une partie de sa vie
     */
    public static function de(OperationsLigne $operations, CoursDeLaLigne $historique): self
    {
        return new self($historique, self::concordance($operations, $historique), $operations->rattachements);
    }

    /**
     * Concordance des changements de toute la vie de la ligne avec les divisions publiées (RG-188, RG-237).
     */
    public static function concordance(OperationsLigne $operations, CoursDeLaLigne $historique): ConcordanceDivisions
    {
        return ConcordanceDivisions::calculer(self::changements($operations), $historique->divisions, $historique->dernierJourConserve?->format('Y-m-d'));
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
    private static function changements(OperationsLigne $operations): array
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
        $valeur = $this->enDevise($quantite, $jour);
        if ($this->historique->convertit()) {
            // RG-184 : le taux est celui du jour du cours retenu, pas du jour demandé.
            $valeur = $valeur->div($this->taux($this->jourDuCours($jour)) ?? throw new \LogicException('Un jour valorisé a un taux.'), self::ECHELLE);
        }

        return $valeur;
    }

    /**
     * La même valeur, ou `null` si elle est inconnue à ce jour (RG-283) : aucun cours ou aucun taux ce jour-là ou avant, ancien titre
     * rattaché après, ou division ou effet sans équivalent dans les cours en ligne, daté de ce jour, d'un jour ultérieur ou d'un jour
     * postérieur à celui du cours retenu (ce cours précède alors un changement du nombre d'actions que rien ne recale).
     */
    public function valeurConnueAu(Number $quantite, string $jour): ?Number
    {
        $jourCours = $this->historique->cours->jourAu(new \DateTimeImmutable($jour));
        if (null === $jourCours || ($this->historique->convertit() && null === $this->taux($jourCours))) {
            return null;
        }
        if (array_any($this->rattachements, static fn (EffetApplique $r): bool => $r->effet->date->format('Y-m-d') > $jour)
            || array_any($this->concordance->sansPaire, static fn (ChangementAttendu $c): bool => $c->jour >= $jour || $c->jour > $jourCours->format('Y-m-d'))) {
            return null;
        }

        return $this->valeur($quantite, $jour);
    }

    /**
     * Valeur recalée dans la devise de cotation, avant conversion (RG-86).
     */
    public function enDevise(Number $quantite, string $jour): Number
    {
        $valeur = $quantite->mul($this->historique->cours->valeurAu(new \DateTimeImmutable($jour)) ?? throw new \LogicException('Un jour valorisé a un cours.'));
        foreach ($this->intervalles as [$de, $a, $ratio, $sourcePlusTot]) {
            if ($jour >= $de && $jour < $a) {
                $valeur = $sourcePlusTot ? $valeur->mul($ratio) : $valeur->div($ratio, self::ECHELLE);
            }
        }

        return $valeur;
    }

    /**
     * Jour du cours retenu pour un jour donné.
     */
    public function jourDuCours(string $jour): \DateTimeImmutable
    {
        return $this->historique->cours->jourAu(new \DateTimeImmutable($jour)) ?? throw new \LogicException('Un jour valorisé a un cours.');
    }

    private function taux(\DateTimeImmutable $jourCours): ?Number
    {
        return $this->historique->taux?->valeurAu($jourCours);
    }
}
