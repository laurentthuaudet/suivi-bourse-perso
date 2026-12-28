<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau\Frise;

use App\Decimal\Decimal;
use App\Entity\Operation;
use App\Enum\FamilleOperation;
use App\Enum\TypeOperation;
use App\Format\FormatNombres;
use App\Portefeuille\Commun\Jours;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\EffetApplique;
use App\Portefeuille\Panneau\ComplementLibelle;
use App\Portefeuille\Panneau\ElementHistorique;
use App\Portefeuille\Performance\Flux;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Performance\PlacementCw8;
use App\Portefeuille\Performance\SerieCw8;
use BcMath\Number;

/**
 * Frise des opérations d'une ligne (RG-166 à RG-176, RG-191 à RG-195) : axe, bandes de détention, points d'opérations, argent net engagé,
 * valeur de la ligne et valeur quotidienne du placement CW8, chacun par période de détention, et valeur actuelle. Calcul pur : rien n'est stocké.
 *
 * Tout ce que l'utilisateur lit en chiffres est calculé ici, en décimal exact, puis transmis en centimes entiers et en numéros de jour
 * (jours depuis le 01/01/1970) : le navigateur ne fait que placer et retrouver des valeurs déjà arrondies.
 *
 * @phpstan-type Donnees array{
 *     debut: int,
 *     fin: int,
 *     graduations: string,
 *     bandes: list<array{int, int}>,
 *     operations: list<array{j: int, d: string, t: list<string>, l: list<string>}>,
 *     escalier: list<array{int, int|null}>,
 *     ligne: array{j: list<int>, c: list<int|null>}|null,
 *     cw8: array{j: list<int>, c: list<int|null>}|null,
 *     valeur: array{j: int, c: int, cw8: int|null}|null,
 * }
 */
final readonly class FriseLigne
{
    public const string SANS_FLUX = 'Aucun flux retenu pour le calcul : la frise ne peut pas être tracée.';
    public const string RATIO_MANQUANT = 'Valeur de la ligne non tracée : saisissez le ratio de la division d\'actions.';
    public const string COURS_INCONNU = 'Cours de %s inconnu au %s : la valeur de la ligne n\'est pas tracée.';
    public const string TAUX_INCONNU = 'Taux de change %s inconnu au %s : la valeur de la ligne n\'est pas tracée.';
    public const string DIVISION_INTROUVABLE = 'Division d\'actions du %s introuvable dans les cours en ligne : la valeur de la ligne n\'est pas tracée.';
    public const string EFFET_INTROUVABLE = '%s du %s introuvable dans les cours en ligne : la valeur de la ligne n\'est pas tracée.';
    public const string ANCIEN_TITRE = 'Valeur de la ligne non tracée : %s a été remplacé par un autre titre le %s.';
    public const string DIVISION_NON_SUIVIE = 'Division d\'actions du %s présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n\'en tient pas compte.';
    public const string INDISPONIBLE = 'La frise ne peut pas s\'afficher. Les opérations restent indiquées dans les flux retenus et les opérations importées.';
    public const string SANS_PERIODE = 'Aucune période de détention : les courbes ne sont pas tracées.';
    public const string LEGENDE_PERIODE = 'Période de détention';
    public const string LEGENDE_ARGENT = 'Argent net engagé';
    public const string LEGENDE_LIGNE = 'Valeur de la ligne';
    public const string LEGENDE_CW8 = 'CW8 à flux identiques';
    public const string LEGENDE_VALEUR = 'Valeur actuelle';
    public const string LEGENDE_ACHAT = 'Achat ou transfert entrant';
    public const string LEGENDE_VENTE = 'Vente';
    public const string LEGENDE_DIVIDENDE = 'Dividende ou autre somme';
    public const string LEGENDE_DIVISION = 'Division ou autre événement de titres';

    /** Étendue minimale de l'axe, en jours (RG-166). */
    private const int AXE_MINIMUM = 30;

    /**
     * @param Donnees               $donnees nécessaires au dessin, au format compact (voir `donnees()`) ; vides sans flux retenu
     * @param array<string, string> $legende libellé de chaque signe présent sur la frise, par nom de signe, dans l'ordre de RG-176
     */
    private function __construct(
        public bool $sansFlux,
        public bool $sansPeriode,
        public ?\DateTimeImmutable $jourSansCours,
        public ?CourbeLigneAbsente $courbeLigneAbsente,
        public ?\DateTimeImmutable $divisionNonSuivie,
        private array $donnees,
        public array $legende,
    ) {
    }

    public static function calculer(PerformanceLigne $performance, OperationsLigne $operations, SerieCw8 $serie, \DateTimeImmutable $aujourdhui, ?CoursDeLaLigne $coursLigne = null): self
    {
        $flux = $performance->fluxOperations;
        $dates = array_map(static fn (Operation $o): \DateTimeImmutable => $o->date, $operations->retenues);
        if ([] === $flux || [] === $dates) {
            return new self(true, false, null, null, null, ['debut' => 0, 'fin' => 0, 'graduations' => 'mois', 'bandes' => [], 'operations' => [], 'escalier' => [], 'ligne' => null, 'cw8' => null, 'valeur' => null], []);
        }

        $premierPoint = min($dates);
        $dernierPoint = max($dates);
        $detenue = $performance->estDetenue();
        $finAxe = $detenue ? $aujourdhui : $dernierPoint;
        $fin = Jours::numero($finAxe);
        $debut = min(Jours::numero($premierPoint), $fin - self::AXE_MINIMUM);

        $bandes = [];
        if ($performance->periodes->calculable) {
            foreach ($performance->periodes->periodes as $periode) {
                $bandes[] = [Jours::numero($periode->debut), null === $periode->fin ? $fin : Jours::numero($periode->fin)];
            }
        }

        $operationsDuJour = self::operationsParJour($operations);
        $dernierFlux = max(array_map(static fn (Flux $f): \DateTimeImmutable => $f->date, $flux));
        $troncons = TronconDeFrise::decouper($performance, $operations, $finAxe);
        $sansPeriode = [] === $troncons;

        // RG-171 : seuls les flux pris en compte par la courbe (ceux des tronçons) ont besoin d'un cours du CW8.
        $sansCours = PlacementCw8::depuis(array_merge(...array_map(static fn (TronconDeFrise $t): array => $t->flux, $troncons)), $serie)->sansCours;
        foreach ($troncons as $troncon) {
            if (null === $serie->coursAu($troncon->debut)) {
                $sansCours = null === $sansCours ? $troncon->debut : min($sansCours, $troncon->debut);
            }
        }
        $finEnCours = max($detenue ? ($performance->dateValeurActuelle ?? $serie->dernierJour() ?? $dernierFlux) : $dernierFlux, $dernierFlux);
        $courbe = $sansPeriode || null !== $sansCours ? null : self::courbe($troncons, $serie, $finEnCours);

        $valeurLigne = self::valeurDeLaLigne($performance, $operations, $coursLigne ?? CoursDeLaLigne::aucun(), $aujourdhui) ?? throw new \LogicException('La ligne a des flux retenus.');

        $valeur = null;
        if ($detenue && null !== $performance->valeurActuelle && null !== $performance->dateValeurActuelle) {
            $jour = Jours::numero($performance->dateValeurActuelle);
            $valeur = ['j' => $jour, 'c' => self::centimes($performance->valeurActuelle), 'cw8' => null === $courbe ? null : self::valeurAu($courbe, $jour)];
        }

        $donnees = [
            'debut' => $debut,
            'fin' => $fin,
            'graduations' => $premierPoint->modify('+2 years')->format('Y-m-d') < $finAxe->format('Y-m-d') ? 'annee' : 'mois',
            'bandes' => $bandes,
            'operations' => $operationsDuJour,
            'escalier' => self::escalier($troncons),
            'ligne' => $valeurLigne->courbe,
            'cw8' => $courbe,
            'valeur' => $valeur,
        ];

        return new self(false, $sansPeriode, $sansCours, $valeurLigne->absente, $valeurLigne->divisionNonSuivie, $donnees, self::legende($bandes, $donnees['escalier'], $valeurLigne->courbe, $courbe, $valeur, $operationsDuJour));
    }

    /**
     * Valeur de la ligne jour après jour (RG-177), calculée comme pour la frise de la ligne : l'axe finit aujourd'hui pour une ligne détenue, à la dernière
     * opération sinon. Partagée avec la frise du portefeuille (RG-204), pour qu'une valeur « non tracée sur sa frise » le soit dans les deux.
     * `null` sans flux retenu (RG-174).
     */
    public static function valeurDeLaLigne(PerformanceLigne $performance, OperationsLigne $operations, CoursDeLaLigne $coursLigne, \DateTimeImmutable $aujourdhui): ?ValeurDeLaLigne
    {
        $dates = array_map(static fn (Operation $o): \DateTimeImmutable => $o->date, $operations->retenues);
        if ([] === $performance->fluxOperations || [] === $dates) {
            return null;
        }
        $finAxe = $performance->estDetenue() ? $aujourdhui : max($dates);
        $dernierFlux = max(array_map(static fn (Flux $f): \DateTimeImmutable => $f->date, $performance->fluxOperations));

        return ValeurDeLaLigne::calculer($performance, $operations, $coursLigne, $finAxe, $dernierFlux);
    }

    /**
     * Données du dessin, au format compact : numéros de jour entiers et montants en centimes entiers.
     *
     * - `debut`, `fin` : bornes de l'axe ; `graduations` : « annee » ou « mois » (RG-166) ;
     * - `bandes` : couples [début, fin] des périodes de détention ;
     * - `operations` : un élément par jour, avec sa date `d`, les types `t` de ses points (achat, vente, dividende, division) et les lignes `l` de son infobulle ;
     * - `escalier` : couples [jour, argent net engagé] à chaque marche et au dernier jour de chaque période (RG-169, RG-191), séparés par un
     *   couple [jour, null] de coupure ; vide sans période (RG-194) ;
     * - `ligne` : valeur de la ligne (RG-177), `j` (jours) et `c` (centimes) parallèles, `c` valant `null` à un jour de coupure entre deux périodes,
     *   ou `null` si la courbe n'est pas tracée (RG-178, RG-179, RG-188) ;
     * - `cw8` : `j` (jours) et `c` (centimes) parallèles, avec les mêmes coupures, ou `null` si la courbe n'est pas tracée ;
     * - `valeur` : `j`, `c` et `cw8` (valeur du placement CW8 ce jour-là, ou `null`), ou `null` sans point de valeur actuelle.
     *
     * @return Donnees
     */
    public function donnees(): array
    {
        return $this->donnees;
    }

    /**
     * Message d'une valeur de la ligne non tracée (RG-178, RG-179, RG-188, RG-236, RG-237), ou `null` si elle l'est ou si rien n'est à dire.
     */
    public function texteCourbeLigneAbsente(string $instrument): ?string
    {
        $absente = $this->courbeLigneAbsente;
        if (null === $absente) {
            return null;
        }
        $jour = $absente->jour?->format('d/m/Y') ?? '';

        return match ($absente->type) {
            TypeCourbeAbsente::Ratio => self::RATIO_MANQUANT,
            TypeCourbeAbsente::Cours => \sprintf(self::COURS_INCONNU, $instrument, $jour),
            TypeCourbeAbsente::Taux => \sprintf(self::TAUX_INCONNU, $absente->devise ?? '', $jour),
            TypeCourbeAbsente::Division => \sprintf(self::DIVISION_INTROUVABLE, $jour),
            TypeCourbeAbsente::Effet => \sprintf(self::EFFET_INTROUVABLE, $absente->nom ?? '', $jour),
            TypeCourbeAbsente::AncienTitre => \sprintf(self::ANCIEN_TITRE, $absente->nom ?? '', $jour),
        };
    }

    /**
     * Message d'alerte d'une division des cours en ligne absente des opérations (RG-189), ou `null`.
     */
    public function texteDivisionNonSuivie(): ?string
    {
        return null === $this->divisionNonSuivie ? null : \sprintf(self::DIVISION_NON_SUIVIE, $this->divisionNonSuivie->format('d/m/Y'));
    }

    /**
     * @return list<array{j: int, d: string, t: list<string>, l: list<string>}>
     */
    private static function operationsParJour(OperationsLigne $operations): array
    {
        $format = new FormatNombres();
        $parJour = [];
        foreach ($operations->retenues as $operation) {
            $cle = $operation->date->format('Y-m-d');
            $parJour[$cle] ??= ['j' => Jours::numero($operation->date), 'd' => $operation->date->format('d/m/Y'), 't' => [], 'l' => []];
            $type = self::typeDePoint($operation);
            if (!\in_array($type, $parJour[$cle]['t'], true)) {
                $parJour[$cle]['t'][] = $type;
            }
            $parJour[$cle]['l'][] = self::texte($operation, $format, effet: $operations->effetDe($operation));
        }
        ksort($parJour);

        return array_values($parJour);
    }

    /**
     * RG-167, RG-198 : type du point d'une opération, commun aux deux frises : `dividende` (petit point vert) pour une somme perçue ou un événement de
     * titres avec montant, `division` (point gris) pour une division ou un événement de titres sans montant.
     *
     * @return 'achat'|'vente'|'dividende'|'division'
     */
    public static function typeDePoint(Operation $operation): string
    {
        return match ($operation->type->famille()) {
            FamilleOperation::Acquisition => 'achat',
            FamilleOperation::Vente => 'vente',
            FamilleOperation::SommePercue => 'dividende',
            FamilleOperation::Division => 'division',
            FamilleOperation::EvenementDeTitres => null === $operation->montantEur() ? 'division' : 'dividende',
        };
    }

    /**
     * RG-168 : « <libellé> de <quantité> action(s) : <montant> », « <libellé> : <montant> » pour un événement, le libellé seul pour un événement sans
     * montant ou celui de la division ; avec `$instrument`, l'instrument est nommé (RG-199, RG-222) : « Achat de 2 actions Sanofi : <montant> »,
     * « Dividende de Sanofi : <montant> », « Fusion · Sanofi ». Le libellé d'un événement porte son complément (RG-242).
     */
    public static function texte(Operation $operation, FormatNombres $format, ?string $instrument = null, ?EffetApplique $effet = null): string
    {
        $famille = $operation->type->famille();
        if (FamilleOperation::Division === $famille) {
            return ElementHistorique::libelleDivision($operation->ratioDivision(), $instrument);
        }

        $libelle = $operation->type->libelle().ComplementLibelle::de($operation, $effet);
        $montant = $operation->montantEur();
        if (FamilleOperation::Acquisition === $famille || FamilleOperation::Vente === $famille) {
            $nomme = null === $instrument ? '' : ' '.$instrument;

            return \sprintf('%s de %s%s : %s', $libelle, $format->actions(Decimal::abs($operation->quantite() ?? new Number(0))), $nomme, $format->montant($montant));
        }

        $nomme = match (true) {
            null === $instrument => '',
            TypeOperation::Dividende === $operation->type => ' de '.$instrument,
            default => ' · '.$instrument,
        };

        return null === $montant ? $libelle.$nomme : \sprintf('%s%s : %s', $libelle, $nomme, $format->montant($montant));
    }

    /**
     * RG-169, RG-195 : opposé du cumul des flux retenus de chaque période, une marche par jour de flux, du premier jour de la période à son dernier ;
     * un marqueur de coupure `[jour, null]` au lendemain de la fin d'une période, avant la suivante (RG-191).
     *
     * @param list<TronconDeFrise> $troncons
     *
     * @return list<array{int, int|null}>
     */
    public static function escalier(array $troncons): array
    {
        $points = [];
        foreach ($troncons as $rang => $troncon) {
            if ($rang > 0) {
                $points[] = [self::apres($troncons[$rang - 1]->fin), null];
            }
            $cumul = new Number(0);
            $marches = [Jours::numero($troncon->debut) => 0];
            foreach (Flux::parJour($troncon->flux) as $unFlux) {
                $cumul = $cumul->sub($unFlux->montant);
                $marches[Jours::numero($unFlux->date)] = self::centimes($cumul);
            }
            $marches[Jours::numero($troncon->fin)] ??= self::centimes($cumul);
            foreach ($marches as $jour => $centimes) {
                $points[] = [$jour, $centimes];
            }
        }

        return $points;
    }

    /**
     * RG-170, RG-195 : valeur du placement CW8 de chaque période à la fin de chaque jour coté, de chaque jour de flux et du dernier jour,
     * du premier jour de la période à son dernier (`$finEnCours` pour une période non close) ; coupure `c = null` entre deux périodes (RG-191).
     *
     * @param list<TronconDeFrise> $troncons
     *
     * @return array{j: list<int>, c: list<int|null>}
     */
    public static function courbe(array $troncons, SerieCw8 $serie, \DateTimeImmutable $finEnCours): array
    {
        $jours = [];
        $centimes = [];
        foreach ($troncons as $rang => $troncon) {
            if ($rang > 0) {
                $jours[] = self::apres($troncons[$rang - 1]->fin);
                $centimes[] = null;
            }
            $fin = $troncon->clos ? $troncon->fin : max($finEnCours, $troncon->debut);
            $fluxParJour = [];
            foreach ($troncon->flux as $unFlux) {
                $fluxParJour[$unFlux->date->format('Y-m-d')][] = $unFlux;
            }
            ksort($fluxParJour);

            $cotations = $serie->cotationsEntre($troncon->debut, $fin);
            $agenda = array_keys($cotations + $fluxParJour + [$troncon->debut->format('Y-m-d') => true, $fin->format('Y-m-d') => true]);
            sort($agenda);

            $cours = $serie->coursAu($troncon->debut) ?? throw new \LogicException('Le premier jour de la période a un cours du CW8.');
            $parts = new Number(0);
            foreach ($agenda as $jour) {
                $cours = $cotations[$jour] ?? $cours;
                foreach ($fluxParJour[$jour] ?? [] as $unFlux) {
                    $parts = PlacementCw8::apres($parts, $unFlux, $cours);
                }
                $jours[] = Jours::numero(new \DateTimeImmutable($jour));
                $centimes[] = self::centimes($parts->mul($cours));
            }
        }

        return ['j' => $jours, 'c' => $centimes];
    }

    /**
     * Jour de coupure : le lendemain de la fin d'une période (RG-191).
     */
    public static function apres(\DateTimeImmutable $fin): int
    {
        return Jours::numero($fin) + 1;
    }

    /**
     * Valeur de la courbe un jour donné : celle de son plus récent point qui ne le dépasse pas (`null` pendant une coupure).
     *
     * @param array{j: list<int>, c: list<int|null>} $courbe
     */
    public static function valeurAu(array $courbe, int $jour): ?int
    {
        $trouve = null;
        foreach ($courbe['j'] as $indice => $unJour) {
            if ($unJour > $jour) {
                break;
            }
            $trouve = $courbe['c'][$indice];
        }

        return $trouve;
    }

    /**
     * RG-176 : signes présents sur la frise, dans l'ordre de la légende.
     *
     * @param list<array{int, int}>                                            $bandes
     * @param list<array{int, int|null}>                                       $escalier
     * @param array{j: list<int>, c: list<int|null>}|null                      $ligne
     * @param array{j: list<int>, c: list<int|null>}|null                      $courbe
     * @param array{j: int, c: int, cw8: int|null}|null                        $valeur
     * @param list<array{j: int, d: string, t: list<string>, l: list<string>}> $operations
     * @param string                                                           $libelleLigne libellé de la courbe de valeur : celui de la ligne, ou celui du portefeuille (RG-212)
     *
     * @return array<string, string>
     */
    public static function legende(array $bandes, array $escalier, ?array $ligne, ?array $courbe, ?array $valeur, array $operations, string $libelleLigne = self::LEGENDE_LIGNE): array
    {
        $types = array_merge(...array_map(static fn (array $o): array => $o['t'], $operations));
        $legende = [
            'periode' => [[] !== $bandes, self::LEGENDE_PERIODE],
            'argent' => [[] !== $escalier, self::LEGENDE_ARGENT],
            'ligne' => [null !== $ligne, $libelleLigne],
            'cw8' => [null !== $courbe, self::LEGENDE_CW8],
            'valeur' => [null !== $valeur, self::LEGENDE_VALEUR],
            'achat' => [\in_array('achat', $types, true), self::LEGENDE_ACHAT],
            'vente' => [\in_array('vente', $types, true), self::LEGENDE_VENTE],
            'dividende' => [\in_array('dividende', $types, true), self::LEGENDE_DIVIDENDE],
            'division' => [\in_array('division', $types, true), self::LEGENDE_DIVISION],
        ];

        $presents = [];
        foreach ($legende as $signe => [$present, $libelle]) {
            if ($present) {
                $presents[$signe] = $libelle;
            }
        }

        return $presents;
    }

    /**
     * Montant en centimes entiers, arrondi une seule fois.
     */
    public static function centimes(Number $montant): int
    {
        return (int) str_replace('.', '', $montant->round(2)->value);
    }
}
