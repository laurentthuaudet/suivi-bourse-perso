<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau\Frise;

use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\Jours;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\QuantiteDetenue;
use App\Portefeuille\Performance\PerformanceLigne;
use BcMath\Number;

/**
 * Valeur de la ligne jour après jour (RG-177) : quantité détenue × cours coté, en euros (RG-184), divisions recalées (RG-187) ou
 * contrôlées (RG-188, RG-189). Calcul pur : rien n'est stocké.
 */
final readonly class ValeurDeLaLigne
{
    private const int ECHELLE = 12;

    /**
     * @param array{j: list<int>, c: list<int>}|null $courbe
     */
    private function __construct(
        public ?array $courbe,
        public ?CourbeLigneAbsente $absente,
        public ?\DateTimeImmutable $divisionNonSuivie,
    ) {
    }

    /**
     * @param \DateTimeImmutable $finAxe      fin de l'axe de la frise : aujourd'hui pour une ligne détenue, dernière opération sinon
     * @param \DateTimeImmutable $dernierFlux dernier flux retenu
     */
    public static function calculer(PerformanceLigne $performance, OperationsLigne $operations, CoursDeLaLigne $historique, \DateTimeImmutable $finAxe, \DateTimeImmutable $dernierFlux): self
    {
        // RG-179 : une division sans ratio.
        $divisionsCourtier = [];
        foreach ($operations->retenues as $operation) {
            if (TypeOperation::Division !== $operation->type) {
                continue;
            }
            $ratio = $operation->ratioDivision();
            if (null === $ratio) {
                return new self(null, CourbeLigneAbsente::ratioManquant(), null);
            }
            $jour = $operation->date->format('Y-m-d');
            $divisionsCourtier[$jour] = isset($divisionsCourtier[$jour]) ? $divisionsCourtier[$jour]->mul($ratio) : $ratio;
        }

        $periodes = $performance->periodes->periodes;
        if ([] === $periodes) {
            return new self(null, null, null);
        }
        $debut = $periodes[0]->debut;

        // RG-178 : cours, puis taux de change, manquants au premier jour de détention.
        $jourCoursDebut = $historique->cours->jourAu($debut);
        if (null === $jourCoursDebut) {
            return new self(null, CourbeLigneAbsente::coursInconnu($debut), null);
        }
        // RG-184 : le taux est celui du jour du cours retenu ; ce contrôle garantit un taux à tous les points suivants.
        if ($historique->convertit() && null === $historique->taux?->valeurAu($jourCoursDebut)) {
            return new self(null, CourbeLigneAbsente::tauxInconnu($debut, $historique->devise ?? ''), null);
        }

        // RG-188 : une division du courtier sans équivalent chez la source des cours.
        $dernierConserve = $historique->cours->dernierJour();
        $concordance = ConcordanceDivisions::calculer($divisionsCourtier, $historique->divisions, $dernierConserve?->format('Y-m-d'));
        if ([] !== $concordance->courtierSansPaire) {
            return new self(null, CourbeLigneAbsente::divisionIntrouvable(new \DateTimeImmutable($concordance->courtierSansPaire[0])), null);
        }

        $fin = self::fin($performance, $historique, $finAxe, $dernierFlux, $debut);
        $courbe = self::courbe($performance, $operations->retenues, $historique, $concordance, $debut, $fin);

        // RG-189 : une division de la source des cours datée pendant une période de détention, absente des opérations.
        $finAxeJour = $finAxe->format('Y-m-d');
        foreach ($concordance->sourceSansPaire as $jour) {
            foreach ($periodes as $periode) {
                if ($jour >= $periode->debut->format('Y-m-d') && $jour <= ($periode->fin?->format('Y-m-d') ?? $finAxeJour)) {
                    return new self($courbe, null, new \DateTimeImmutable($jour));
                }
            }
        }

        return new self($courbe, null, null);
    }

    /**
     * Dernier jour de la courbe : date de la valeur actuelle d'une ligne détenue (RG-11), à défaut le plus tardif du dernier cours conservé
     * et du dernier flux retenu ; fin de l'axe d'une ligne soldée.
     */
    private static function fin(PerformanceLigne $performance, CoursDeLaLigne $historique, \DateTimeImmutable $finAxe, \DateTimeImmutable $dernierFlux, \DateTimeImmutable $debut): \DateTimeImmutable
    {
        if (!$performance->estDetenue()) {
            return $finAxe;
        }
        $fin = $performance->dateValeurActuelle ?? max($historique->cours->dernierJour() ?? $dernierFlux, $dernierFlux);

        return max($fin, $debut);
    }

    /**
     * @param list<Operation> $retenues
     *
     * @return array{j: list<int>, c: list<int>}
     */
    private static function courbe(PerformanceLigne $performance, array $retenues, CoursDeLaLigne $historique, ConcordanceDivisions $concordance, \DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        $premier = $debut->format('Y-m-d');
        $dernier = $fin->format('Y-m-d');
        $quantites = QuantiteDetenue::parJour($retenues);

        // RG-187 : intervalles où le cours coté est ramené à l'unité de la quantité détenue ce jour-là.
        $intervalles = [];
        foreach ($concordance->paires as $paire) {
            if ($paire['courtier'] === $paire['source']) {
                continue;
            }
            $sourcePlusTot = $paire['source'] < $paire['courtier'];
            $intervalles[] = [
                min($paire['courtier'], $paire['source']),
                max($paire['courtier'], $paire['source']),
                $paire['ratio'],
                $sourcePlusTot,
            ];
        }

        // Points : premier jour, jours cotés pendant une détention, jours où la quantité change, bornes de recalage, dernier jour.
        $jours = [$premier => true, $dernier => true];
        $precedente = new Number(0);
        foreach ($quantites as $jour => $quantite) {
            if ($jour >= $premier && $jour <= $dernier && 0 !== $quantite->compare($precedente)) {
                $jours[$jour] = true;
            }
            $precedente = $quantite;
        }
        foreach ($intervalles as [$de, $a]) {
            foreach ([$de, $a] as $borne) {
                if ($borne >= $premier && $borne <= $dernier) {
                    $jours[$borne] = true;
                }
            }
        }
        $cours = $historique->cours->cotationsEntre($debut, $fin);
        $joursCotes = array_keys($cours);
        ksort($jours);

        $quantiteDuJour = self::parcoursQuantites($quantites);
        $toutes = array_keys($jours + array_fill_keys($joursCotes, true));
        sort($toutes);

        $points = [];
        foreach ($toutes as $jour) {
            $quantite = $quantiteDuJour($jour);
            $coteSeulement = !isset($jours[$jour]);
            if ($coteSeulement && !QuantiteDetenue::estStrictementPositive($quantite)) {
                continue;
            }
            $points[$jour] = QuantiteDetenue::estStrictementPositive($quantite)
                ? self::valeur($quantite, $jour, $historique, $intervalles)
                : new Number(0);
        }

        // Un seul point à zéro entre deux périodes de détention (RG-177).
        $centimes = [];
        $dejaNul = false;
        foreach ($points as $jour => $valeur) {
            $nul = 0 === $valeur->compare(0);
            if ($nul && $dejaNul && $jour !== $dernier) {
                continue;
            }
            $dejaNul = $nul;
            $centimes[$jour] = FriseLigne::centimes($valeur);
        }

        // RG-177 : le dernier jour d'une ligne détenue vaut exactement sa valeur actuelle (RG-11).
        if ($performance->estDetenue() && null !== $performance->valeurActuelle && null !== $performance->dateValeurActuelle) {
            $centimes[$dernier] = FriseLigne::centimes($performance->valeurActuelle);
        }

        return [
            'j' => array_map(static fn (string $jour): int => Jours::numero(new \DateTimeImmutable($jour)), array_keys($centimes)),
            'c' => array_values($centimes),
        ];
    }

    /**
     * Valeur en euros d'une quantité un jour donné : cours du dernier jour coté au plus tard ce jour, recalé (RG-187), converti au taux (RG-184).
     *
     * @param list<array{string, string, Number, bool}> $intervalles
     */
    private static function valeur(Number $quantite, string $jour, CoursDeLaLigne $historique, array $intervalles): Number
    {
        $date = new \DateTimeImmutable($jour);
        $valeur = $quantite->mul($historique->cours->valeurAu($date) ?? throw new \LogicException('Le premier jour de détention a un cours.'));
        foreach ($intervalles as [$de, $a, $ratio, $sourcePlusTot]) {
            if ($jour >= $de && $jour < $a) {
                $valeur = $sourcePlusTot ? $valeur->mul($ratio) : $valeur->div($ratio, self::ECHELLE);
            }
        }
        if ($historique->convertit()) {
            // RG-184 : le taux est celui du jour du cours retenu, pas du jour du point.
            $jourCours = $historique->cours->jourAu($date) ?? throw new \LogicException('Le premier jour de détention a un cours.');
            $valeur = $valeur->div($historique->taux?->valeurAu($jourCours) ?? throw new \LogicException('Le premier jour de détention a un taux.'), self::ECHELLE);
        }

        return $valeur;
    }

    /**
     * Quantité détenue à la fin d'un jour quelconque : celle du dernier jour d'opération au plus tard ce jour, nulle avant la première.
     * Les jours sont demandés par ordre croissant.
     *
     * @param array<string, Number> $quantites
     *
     * @return \Closure(string): Number
     */
    private static function parcoursQuantites(array $quantites): \Closure
    {
        $cles = array_keys($quantites);
        $valeurs = array_values($quantites);
        $rang = -1;
        $nombre = \count($cles);

        return static function (string $jour) use ($cles, $valeurs, &$rang, $nombre): Number {
            while ($rang + 1 < $nombre && $cles[$rang + 1] <= $jour) {
                ++$rang;
            }

            return $rang < 0 ? new Number(0) : $valeurs[$rang];
        };
    }
}
