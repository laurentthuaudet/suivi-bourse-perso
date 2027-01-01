<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau\Frise;

use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\Jours;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\ParcoursQuantites;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Valorisation\ConcordanceDivisions;
use App\Portefeuille\Valorisation\CoursDeLaLigne;
use App\Portefeuille\Valorisation\ValorisationLigne;
use BcMath\Number;

/**
 * Valeur de la ligne jour après jour pendant chaque période de détention (RG-177, RG-191) : quantité détenue × cours coté, en euros (RG-184),
 * divisions et effets recalés (RG-187, RG-237) ou contrôlés (RG-188, RG-189) ; une période close finit sur la valeur avant les ventes du jour
 * (RG-192). Elle n'est pas tracée pour une ligne qui a un ancien titre (RG-236).
 * Les contrôles précèdent le tracé : le message de la liste (RG-249) les reprend sans tracer. Calcul pur : rien n'est stocké.
 */
final readonly class ValeurDeLaLigne
{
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
        if (array_any($operations->retenues, static fn (Operation $o): bool => TypeOperation::Division === $o->type && null === $o->ratioDivision())) {
            return CourbeLigneAbsente::ratioManquant();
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
        $concordance = ConcordanceDivisions::calculer(ValorisationLigne::changements($operations), $historique->divisions, $dernierConserve?->format('Y-m-d'));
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

        $valorisation = new ValorisationLigne($historique, $concordance);

        $jours = [];
        $centimes = [];
        foreach ($performance->periodes->periodes as $rang => $periode) {
            if ($rang > 0) {
                $jours[] = FriseLigne::apres($performance->periodes->periodes[$rang - 1]->fin ?? throw new \LogicException('Seule la dernière période est en cours.'));
                $centimes[] = null;
            }
            $enCours = null === $periode->fin;
            $fin = $periode->fin ?? self::finEnCours($performance, $historique, $dernierFlux, $periode->debut);
            $points = self::periode($periode->debut, $fin, $enCours ? null : $parcours->jours[$fin->format('Y-m-d')]->apresAchats, $quantites, $historique, $valorisation);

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
     * @param array<string, Number> $quantites
     *
     * @return array<string, Number> valeur en euros par jour « AAAA-MM-JJ », par ordre croissant
     */
    private static function periode(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?Number $quantiteDeFin, array $quantites, CoursDeLaLigne $historique, ValorisationLigne $valorisation): array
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
        foreach ($valorisation->intervalles as [$de, $a]) {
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
            $points[$jour] = $valorisation->valeur($quantite, $jour);
        }

        return $points;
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
