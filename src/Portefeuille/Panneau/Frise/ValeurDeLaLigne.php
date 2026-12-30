<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau\Frise;

use App\Enum\TypeOperation;
use App\Portefeuille\Commun\Jours;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\ParcoursQuantites;
use App\Portefeuille\Performance\PerformanceLigne;
use BcMath\Number;

/**
 * Valeur de la ligne jour après jour pendant chaque période de détention (RG-177, RG-191) : quantité détenue × cours coté, en euros (RG-184),
 * divisions et effets recalés (RG-187, RG-237) ou contrôlés (RG-188, RG-189) ; une période close finit sur la valeur avant les ventes du jour
 * (RG-192). Elle n'est pas tracée pour une ligne qui a un ancien titre (RG-236).
 * Les contrôles précèdent le tracé : le message de la liste (RG-249) les reprend sans tracer. Calcul pur : rien n'est stocké.
 */
final readonly class ValeurDeLaLigne
{
    private const int ECHELLE = 12;

    /**
     * @param array{j: list<int>, c: list<int|null>}|null $courbe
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
        $controle = self::controler($performance, $operations, $historique);
        if (!$controle instanceof ConcordanceDivisions) {
            return new self(null, $controle, null);
        }
        $courbe = self::courbe($performance, $operations->parcours, $historique, $controle, $dernierFlux);

        return new self($courbe, null, self::premiereDivisionNonSuivie($performance, $controle, $finAxe));
    }

    /**
     * RG-189, RG-249 : plus ancienne division publiée absente des opérations, ou `null` ; `null` aussi quand la courbe n'est pas tracée,
     * le message n'est alors pas donné. La courbe n'est pas calculée.
     *
     * @param \DateTimeImmutable $finAxe fin de la période en cours : aujourd'hui pour une ligne détenue
     */
    public static function divisionNonSuivie(PerformanceLigne $performance, OperationsLigne $operations, CoursDeLaLigne $historique, \DateTimeImmutable $finAxe): ?\DateTimeImmutable
    {
        $controle = self::controler($performance, $operations, $historique);

        return $controle instanceof ConcordanceDivisions ? self::premiereDivisionNonSuivie($performance, $controle, $finAxe) : null;
    }

    /**
     * Ce qui doit être vrai pour tracer la courbe : la concordance des divisions si elle l'est, sinon la raison de son absence ;
     * `null` sans période de détention, il n'y a alors rien à dire.
     */
    private static function controler(PerformanceLigne $performance, OperationsLigne $operations, CoursDeLaLigne $historique): ConcordanceDivisions|CourbeLigneAbsente|null
    {
        // RG-179 : une division sans ratio.
        $divisionsCourtier = [];
        foreach ($operations->retenues as $operation) {
            if (TypeOperation::Division !== $operation->type) {
                continue;
            }
            $ratio = $operation->ratioDivision();
            if (null === $ratio) {
                return CourbeLigneAbsente::ratioManquant();
            }
            $jour = $operation->date->format('Y-m-d');
            $divisionsCourtier[$jour] = isset($divisionsCourtier[$jour]) ? $divisionsCourtier[$jour]->mul($ratio) : $ratio;
        }

        $periodes = $performance->periodes->periodes;
        if ([] === $periodes) {
            return null;
        }
        $debut = $periodes[0]->debut;

        // RG-236 : le plus ancien rattachement, les rattachements étant dans l'ordre de RG-230.
        $rattachement = array_first($operations->rattachements);
        if (null !== $rattachement) {
            return CourbeLigneAbsente::ancienTitre($rattachement->effet->ligne->instrument, $rattachement->effet->date);
        }

        // RG-178 : cours, puis taux de change, manquants au premier jour de détention.
        $jourCoursDebut = $historique->cours->jourAu($debut);
        if (null === $jourCoursDebut) {
            return CourbeLigneAbsente::coursInconnu($debut);
        }
        // RG-184 : le taux est celui du jour du cours retenu ; ce contrôle garantit un taux à tous les points suivants.
        if ($historique->convertit() && null === $historique->taux?->valeurAu($jourCoursDebut)) {
            return CourbeLigneAbsente::tauxInconnu($debut, $historique->devise ?? '');
        }

        // RG-188, RG-237 : une division ou un effet sans équivalent chez la source des cours.
        $dernierConserve = $historique->cours->dernierJour();
        $concordance = ConcordanceDivisions::calculer(self::changements($divisionsCourtier, $operations), $historique->divisions, $dernierConserve?->format('Y-m-d'));
        $sansPaire = $concordance->premierSansPaire;
        if (null !== $sansPaire) {
            $jour = new \DateTimeImmutable($sansPaire->jour);

            return null === $sansPaire->evenement
                ? CourbeLigneAbsente::divisionIntrouvable($jour)
                : CourbeLigneAbsente::effetIntrouvable($sansPaire->evenement, $jour);
        }

        return $concordance;
    }

    /**
     * RG-189 : une division de la source des cours datée pendant une période de détention, absente des opérations.
     */
    private static function premiereDivisionNonSuivie(PerformanceLigne $performance, ConcordanceDivisions $concordance, \DateTimeImmutable $finAxe): ?\DateTimeImmutable
    {
        $finAxeJour = $finAxe->format('Y-m-d');
        foreach ($concordance->sourceSansPaire as $jour) {
            foreach ($performance->periodes->periodes as $periode) {
                if ($jour >= $periode->debut->format('Y-m-d') && $jour <= ($periode->fin?->format('Y-m-d') ?? $finAxeJour)) {
                    return new \DateTimeImmutable($jour);
                }
            }
        }

        return null;
    }

    /**
     * Ce que la source des cours publie comme une division : les divisions du courtier, les effets qui changent le nombre d'actions du même
     * titre (RG-237) et les actions gratuites reçues un même jour, comparées à la quantité de la veille (RG-269). Un effet au nombre inchangé
     * n'attend aucune division.
     *
     * @param array<string, Number> $divisions ratio par jour « AAAA-MM-JJ »
     *
     * @return list<ChangementAttendu>
     */
    private static function changements(array $divisions, OperationsLigne $operations): array
    {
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
     * Dernier jour de la période en cours : date de la valeur actuelle de la ligne (RG-11), à défaut le plus tardif du dernier cours conservé
     * et du dernier flux retenu.
     */
    private static function finEnCours(PerformanceLigne $performance, CoursDeLaLigne $historique, \DateTimeImmutable $dernierFlux, \DateTimeImmutable $debut): \DateTimeImmutable
    {
        $fin = $performance->dateValeurActuelle ?? max($historique->cours->dernierJour() ?? $dernierFlux, $dernierFlux);

        return max($fin, $debut);
    }

    /**
     * RG-191 : un tronçon par période de détention, séparés par un marqueur de coupure (`c = null`, au lendemain de la fin du tronçon précédent).
     *
     * @return array{j: list<int>, c: list<int|null>}
     */
    private static function courbe(PerformanceLigne $performance, ParcoursQuantites $parcours, CoursDeLaLigne $historique, ConcordanceDivisions $concordance, \DateTimeImmutable $dernierFlux): array
    {
        $quantites = $parcours->quantitesParJour();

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

        $jours = [];
        $centimes = [];
        foreach ($performance->periodes->periodes as $rang => $periode) {
            if ($rang > 0) {
                $jours[] = FriseLigne::apres($performance->periodes->periodes[$rang - 1]->fin ?? throw new \LogicException('Seule la dernière période est en cours.'));
                $centimes[] = null;
            }
            $enCours = null === $periode->fin;
            $fin = $periode->fin ?? self::finEnCours($performance, $historique, $dernierFlux, $periode->debut);
            $points = self::periode($periode->debut, $fin, $enCours ? null : $parcours->jours[$fin->format('Y-m-d')]->apresAchats, $quantites, $historique, $intervalles);

            // RG-177 : le dernier jour d'une ligne détenue vaut exactement sa valeur actuelle (RG-11).
            if ($enCours && null !== $performance->valeurActuelle && null !== $performance->dateValeurActuelle) {
                $points[$fin->format('Y-m-d')] = $performance->valeurActuelle;
            }
            foreach ($points as $jour => $valeur) {
                $jours[] = Jours::numero(new \DateTimeImmutable($jour));
                $centimes[] = FriseLigne::centimes($valeur);
            }
        }

        return ['j' => $jours, 'c' => $centimes];
    }

    /**
     * Points d'une période : premier jour, jours cotés, jours où la quantité change, bornes de recalage, dernier jour. Le dernier jour d'une
     * période close vaut la quantité détenue avant les ventes de ce jour × le cours de clôture (RG-192).
     *
     * @param array<string, Number>                     $quantites
     * @param list<array{string, string, Number, bool}> $intervalles
     *
     * @return array<string, Number> valeur en euros par jour « AAAA-MM-JJ », par ordre croissant
     */
    private static function periode(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?Number $quantiteDeFin, array $quantites, CoursDeLaLigne $historique, array $intervalles): array
    {
        $premier = $debut->format('Y-m-d');
        $dernier = $fin->format('Y-m-d');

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
        $toutes = array_keys($jours + array_fill_keys(array_keys($historique->cours->cotationsEntre($debut, $fin)), true));
        sort($toutes);

        $quantiteDuJour = self::parcoursQuantites($quantites);
        $points = [];
        foreach ($toutes as $jour) {
            $quantite = null !== $quantiteDeFin && $jour === $dernier ? $quantiteDeFin : $quantiteDuJour($jour);
            $points[$jour] = self::valeur($quantite, $jour, $historique, $intervalles);
        }

        return $points;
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
