<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau\Frise;

use App\Decimal\Decimal;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\Jours;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Panneau\ElementHistorique;
use App\Portefeuille\Performance\Flux;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Performance\PlacementCw8;
use App\Portefeuille\Performance\SerieCw8;
use App\Twig\FormatExtension;
use BcMath\Number;

/**
 * Frise des opérations d'une ligne (RG-166 à RG-176) : axe, bandes de détention, points d'opérations, argent net engagé,
 * valeur quotidienne du placement CW8 et valeur actuelle. Calcul pur : rien n'est stocké.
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
 *     escalier: list<array{int, int}>,
 *     cw8: array{j: list<int>, c: list<int>}|null,
 *     valeur: array{j: int, c: int, cw8: int|null}|null,
 * }
 */
final readonly class FriseLigne
{
    public const string SANS_FLUX = 'Aucun flux retenu pour le calcul : la frise ne peut pas être tracée.';
    public const string INDISPONIBLE = 'La frise ne peut pas s\'afficher. Les opérations restent indiquées dans les flux retenus et les opérations importées.';
    public const string LEGENDE_PERIODE = 'Période de détention';
    public const string LEGENDE_ARGENT = 'Argent net engagé';
    public const string LEGENDE_CW8 = 'CW8 à flux identiques';
    public const string LEGENDE_VALEUR = 'Valeur actuelle';
    public const string LEGENDE_ACHAT = 'Achat ou transfert entrant';
    public const string LEGENDE_VENTE = 'Vente';
    public const string LEGENDE_DIVIDENDE = 'Dividende';
    public const string LEGENDE_DIVISION = 'Division d\'actions';

    /** Étendue minimale de l'axe, en jours (RG-166). */
    private const int AXE_MINIMUM = 30;

    /**
     * @param Donnees               $donnees nécessaires au dessin, au format compact (voir `donnees()`) ; vides sans flux retenu
     * @param array<string, string> $legende libellé de chaque signe présent sur la frise, par nom de signe, dans l'ordre de RG-176
     */
    private function __construct(
        public bool $sansFlux,
        public ?\DateTimeImmutable $jourSansCours,
        private array $donnees,
        public array $legende,
    ) {
    }

    public static function calculer(PerformanceLigne $performance, OperationsLigne $operations, SerieCw8 $serie, \DateTimeImmutable $aujourdhui): self
    {
        $flux = $performance->fluxOperations;
        $dates = array_map(static fn (Operation $o): \DateTimeImmutable => $o->date, $operations->retenues);
        if ([] === $flux || [] === $dates) {
            return new self(true, null, ['debut' => 0, 'fin' => 0, 'graduations' => 'mois', 'bandes' => [], 'operations' => [], 'escalier' => [], 'cw8' => null, 'valeur' => null], []);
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

        $operationsDuJour = self::operationsParJour($operations->retenues);
        $dernierFlux = max(array_map(static fn (Flux $f): \DateTimeImmutable => $f->date, $flux));
        $placement = PlacementCw8::depuis($flux, $serie);
        $courbe = null === $placement->sansCours
            ? self::courbe($flux, $serie, max($detenue ? ($performance->dateValeurActuelle ?? $serie->dernierJour() ?? $dernierFlux) : $dernierFlux, $dernierFlux))
            : null;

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
            'escalier' => self::escalier($flux),
            'cw8' => $courbe,
            'valeur' => $valeur,
        ];

        return new self(false, $placement->sansCours, $donnees, self::legende($bandes, $courbe, $valeur, $operationsDuJour));
    }

    /**
     * Données du dessin, au format compact : numéros de jour entiers et montants en centimes entiers.
     *
     * - `debut`, `fin` : bornes de l'axe ; `graduations` : « annee » ou « mois » (RG-166) ;
     * - `bandes` : couples [début, fin] des périodes de détention ;
     * - `operations` : un élément par jour, avec sa date `d`, les types `t` de ses points (achat, vente, dividende, division) et les lignes `l` de son infobulle ;
     * - `escalier` : couples [jour, argent net engagé] à chaque marche ;
     * - `cw8` : `j` (jours) et `c` (centimes) parallèles, ou `null` si la courbe n'est pas tracée ;
     * - `valeur` : `j`, `c` et `cw8` (valeur du placement CW8 ce jour-là, ou `null`), ou `null` sans point de valeur actuelle.
     *
     * @return Donnees
     */
    public function donnees(): array
    {
        return $this->donnees;
    }

    /**
     * @param list<Operation> $retenues
     *
     * @return list<array{j: int, d: string, t: list<string>, l: list<string>}>
     */
    private static function operationsParJour(array $retenues): array
    {
        $format = new FormatExtension();
        $parJour = [];
        foreach ($retenues as $operation) {
            $cle = $operation->date->format('Y-m-d');
            $parJour[$cle] ??= ['j' => Jours::numero($operation->date), 'd' => $operation->date->format('d/m/Y'), 't' => [], 'l' => []];
            $type = match ($operation->type) {
                TypeOperation::Achat, TypeOperation::TransfertEntrant => 'achat',
                TypeOperation::Vente => 'vente',
                TypeOperation::Dividende => 'dividende',
                TypeOperation::Division => 'division',
            };
            if (!\in_array($type, $parJour[$cle]['t'], true)) {
                $parJour[$cle]['t'][] = $type;
            }
            $parJour[$cle]['l'][] = self::texte($operation, $format);
        }
        ksort($parJour);

        return array_values($parJour);
    }

    /**
     * RG-168 : « <libellé> de <quantité> action(s) : <montant> », « Dividende : <montant> » ou le libellé de la division.
     */
    private static function texte(Operation $operation, FormatExtension $format): string
    {
        $montant = $format->montant($operation->montantEur());

        return match ($operation->type) {
            TypeOperation::Division => ElementHistorique::libelleDivision($operation->ratioDivision()),
            TypeOperation::Dividende => \sprintf('%s : %s', $operation->type->libelle(), $montant),
            default => \sprintf('%s de %s : %s', $operation->type->libelle(), $format->actions(Decimal::abs($operation->quantite() ?? new Number(0))), $montant),
        };
    }

    /**
     * RG-169 : opposé du cumul des flux retenus, une marche par jour de flux.
     *
     * @param list<Flux> $flux
     *
     * @return list<array{int, int}>
     */
    private static function escalier(array $flux): array
    {
        $cumul = new Number(0);
        $marches = [];
        foreach (Flux::parJour($flux) as $unFlux) {
            $cumul = $cumul->sub($unFlux->montant);
            $marches[] = [Jours::numero($unFlux->date), self::centimes($cumul)];
        }

        return $marches;
    }

    /**
     * RG-170 : valeur du placement CW8 à la fin de chaque jour coté, de chaque jour de flux et du dernier jour, du premier flux à `$fin`.
     *
     * @param list<Flux> $flux
     *
     * @return array{j: list<int>, c: list<int>}
     */
    private static function courbe(array $flux, SerieCw8 $serie, \DateTimeImmutable $fin): array
    {
        $fluxParJour = [];
        foreach ($flux as $unFlux) {
            $fluxParJour[$unFlux->date->format('Y-m-d')][] = $unFlux;
        }
        ksort($fluxParJour);
        $premier = new \DateTimeImmutable(array_key_first($fluxParJour) ?? throw new \LogicException('Aucun flux.'));

        $cotations = $serie->cotationsEntre($premier, $fin);
        $agenda = array_keys($cotations + $fluxParJour + [$fin->format('Y-m-d') => true]);
        sort($agenda);

        $cours = $serie->coursAu($premier) ?? throw new \LogicException('Le premier flux a un cours du CW8.');
        $parts = new Number(0);
        $jours = [];
        $centimes = [];
        foreach ($agenda as $jour) {
            $cours = $cotations[$jour] ?? $cours;
            foreach ($fluxParJour[$jour] ?? [] as $unFlux) {
                $parts = PlacementCw8::apres($parts, $unFlux, $cours);
            }
            $jours[] = Jours::numero(new \DateTimeImmutable($jour));
            $centimes[] = self::centimes($parts->mul($cours));
        }

        return ['j' => $jours, 'c' => $centimes];
    }

    /**
     * Valeur de la courbe un jour donné : celle de son plus récent point qui ne le dépasse pas.
     *
     * @param array{j: list<int>, c: list<int>} $courbe
     */
    private static function valeurAu(array $courbe, int $jour): ?int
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
     * @param array{j: list<int>, c: list<int>}|null                           $courbe
     * @param array{j: int, c: int, cw8: int|null}|null                        $valeur
     * @param list<array{j: int, d: string, t: list<string>, l: list<string>}> $operations
     *
     * @return array<string, string>
     */
    private static function legende(array $bandes, ?array $courbe, ?array $valeur, array $operations): array
    {
        $types = array_merge(...array_map(static fn (array $o): array => $o['t'], $operations));
        $legende = [
            'periode' => [[] !== $bandes, self::LEGENDE_PERIODE],
            'argent' => [true, self::LEGENDE_ARGENT],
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

    private static function centimes(Number $montant): int
    {
        return (int) str_replace('.', '', $montant->round(2)->value);
    }
}
