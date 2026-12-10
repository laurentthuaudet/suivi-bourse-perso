<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste\Frise;

use App\Enum\TypeOperation;
use App\Portefeuille\Commun\Jours;
use App\Portefeuille\Detention\PeriodeDetention;
use App\Portefeuille\Panneau\Frise\FriseLigne;
use App\Portefeuille\Panneau\Frise\TronconDeFrise;
use App\Portefeuille\Performance\Flux;
use App\Portefeuille\Performance\PerformancePortefeuille;
use App\Portefeuille\Performance\PlacementCw8;
use App\Portefeuille\Performance\SerieCw8;
use App\Twig\FormatExtension;

/**
 * Frise du portefeuille de la liste des lignes (RG-196 à RG-213) : axe, bandes des périodes de détention du portefeuille, points des
 * opérations de toutes les lignes, argent net engagé, valeur du portefeuille, placement CW8 unique et valeur actuelle.
 *
 * Elle reprend les briques de la frise d'une ligne (tronçons, escalier, courbe du CW8, légende) et la valeur de chaque ligne telle que sa
 * propre frise la calcule : une ligne dont la valeur n'est pas tracée sur sa frise est écartée des courbes (RG-204). Calcul pur : rien n'est stocké.
 *
 * @phpstan-import-type Donnees from FriseLigne
 */
final readonly class FrisePortefeuille
{
    public const string SANS_FLUX = FriseLigne::SANS_FLUX;
    public const string INDISPONIBLE = 'La frise ne peut pas s\'afficher. Les chiffres du portefeuille restent indiqués dans les chiffres clés et la liste des lignes.';
    public const string SANS_PERIODE = FriseLigne::SANS_PERIODE;
    public const string CW8_NON_TRACE = 'Cours du CW8 inconnu au %s : le placement CW8 n\'est pas tracé.';
    public const string LIGNE_NON_TRACEE = 'Valeur de %s non tracée : la ligne est écartée des courbes. Ouvrez sa frise pour en voir la raison.';
    public const string LIGNE_SANS_COURS_CW8 = 'Cours du CW8 inconnu au %s pour %s : la ligne est écartée des courbes.';
    public const string DIVISION_NON_SUIVIE = 'Division d\'actions du %s de %s présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n\'en tient pas compte.';
    public const string LEGENDE_VALEUR_PORTEFEUILLE = 'Valeur du portefeuille';

    /** Étendue minimale de l'axe, en jours (RG-196). */
    private const int AXE_MINIMUM = 30;

    /** Nombre d'opérations au plus dans l'infobulle d'un point (RG-199) : au-delà, 9 lignes puis « Et <n> autres opérations. ». */
    private const int OPERATIONS_PAR_INFOBULLE = 10;

    /**
     * @param Donnees               $donnees             nécessaires au dessin, au même format que la frise d'une ligne ; la clé `ligne` porte la valeur du portefeuille
     * @param array<string, string> $legende             libellé de chaque signe présent sur la frise (RG-212)
     * @param list<string>          $ecartees            messages des lignes écartées des courbes (RG-205), par instrument
     * @param list<string>          $divisionsNonSuivies messages des divisions des cours en ligne absentes des opérations (RG-213), par instrument
     */
    private function __construct(
        public bool $sansFlux,
        public bool $sansPeriode,
        public ?\DateTimeImmutable $jourSansCours,
        public array $ecartees,
        public array $divisionsNonSuivies,
        private array $donnees,
        public array $legende,
    ) {
    }

    /**
     * @param list<LigneDeFrise> $lignes toutes les lignes du portefeuille (RG-76), quelle que soit la recherche
     */
    public static function calculer(array $lignes, SerieCw8 $serie, \DateTimeImmutable $aujourdhui, PerformancePortefeuille $chiffres): self
    {
        // RG-204, RG-198 : une ligne sans flux retenu n'a ni point ni place sur l'axe, même si une division reste non exclue (comme sa propre frise, RG-174).
        $avecFlux = array_values(array_filter($lignes, static fn (LigneDeFrise $l): bool => null !== $l->valeur));
        if ([] === $avecFlux) {
            return new self(true, false, null, [], [], ['debut' => 0, 'fin' => 0, 'graduations' => 'mois', 'bandes' => [], 'operations' => [], 'escalier' => [], 'ligne' => null, 'cw8' => null, 'valeur' => null], []);
        }

        [$prises, $ecartees] = self::repartir($avecFlux, $serie);

        $dates = [];
        foreach ($avecFlux as $ligne) {
            foreach ($ligne->operations->retenues as $operation) {
                $dates[] = $operation->date;
            }
        }
        $premierPoint = self::plusAncien($dates);
        $finAxe = array_any($lignes, static fn (LigneDeFrise $l): bool => $l->performance->estDetenue()) ? $aujourdhui : self::plusRecent($dates);
        $fin = Jours::numero($finAxe);
        $debut = min(Jours::numero($premierPoint), $fin - self::AXE_MINIMUM);

        $periodes = self::periodes($prises);
        $bandes = array_map(static fn (PeriodeDetention $p): array => [Jours::numero($p->debut), null === $p->fin ? $fin : Jours::numero($p->fin)], $periodes);

        $paires = [];
        foreach ($prises as $ligne) {
            array_push($paires, ...TronconDeFrise::paires($ligne->operations->retenues));
        }
        $troncons = TronconDeFrise::pourPeriodes($periodes, $paires, $finAxe);

        $sansCours = null;
        $finEnCours = $finAxe;
        if ([] !== $troncons) {
            $sansCours = PlacementCw8::depuis(array_merge(...array_map(static fn (TronconDeFrise $t): array => $t->flux, $troncons)), $serie)->sansCours;
            foreach ($troncons as $troncon) {
                if (null === $serie->coursAu($troncon->debut)) {
                    $sansCours = null === $sansCours ? $troncon->debut : min($sansCours, $troncon->debut);
                }
            }
            $finEnCours = self::finEnCours($prises, $serie);
        }

        $cw8 = [] === $troncons || null !== $sansCours ? null : FriseLigne::courbe($troncons, $serie, $finEnCours);
        $valeurs = [] === $troncons ? null : self::valeurs($prises, $periodes, $finEnCours);
        $valeurActuelle = [] === $ecartees ? self::valeurActuelle($lignes, $chiffres, $cw8) : null;
        $operations = self::operationsParJour($avecFlux);

        $donnees = [
            'debut' => $debut,
            'fin' => $fin,
            'graduations' => $premierPoint->modify('+2 years')->format('Y-m-d') < $finAxe->format('Y-m-d') ? 'annee' : 'mois',
            'bandes' => $bandes,
            'operations' => $operations,
            'escalier' => FriseLigne::escalier($troncons),
            'ligne' => $valeurs,
            'cw8' => $cw8,
            'valeur' => $valeurActuelle,
        ];

        return new self(
            false,
            [] === $periodes && [] !== $prises,
            $sansCours,
            self::messagesEcartees($ecartees),
            self::messagesDivisions($prises),
            $donnees,
            FriseLigne::legende($bandes, $donnees['escalier'], $valeurs, $cw8, $valeurActuelle, $operations, self::LEGENDE_VALEUR_PORTEFEUILLE),
        );
    }

    /**
     * Données du dessin, au format de la frise d'une ligne (`FriseLigne::donnees()`) : la clé `ligne` est la valeur du portefeuille.
     *
     * @return Donnees
     */
    public function donnees(): array
    {
        return $this->donnees;
    }

    /**
     * RG-206 : message du placement CW8 non tracé, ou `null`.
     */
    public function texteCw8NonTrace(): ?string
    {
        return null === $this->jourSansCours ? null : \sprintf(self::CW8_NON_TRACE, $this->jourSansCours->format('d/m/Y'));
    }

    /**
     * RG-204 : lignes prises en compte dans les courbes, et lignes écartées avec la date du flux antérieur à l'historique du CW8 (`null` si
     * leur valeur n'est pas tracée sur leur frise, raison prioritaire).
     *
     * @param list<LigneDeFrise> $avecFlux
     *
     * @return array{list<LigneDeFrise>, list<array{LigneDeFrise, \DateTimeImmutable|null}>}
     */
    private static function repartir(array $avecFlux, SerieCw8 $serie): array
    {
        $sansHistorique = null === $serie->dernierJour();
        $prises = [];
        $ecartees = [];
        foreach ($avecFlux as $ligne) {
            if (null !== $ligne->valeur?->absente) {
                $ecartees[] = [$ligne, null];
                continue;
            }
            $premierFlux = self::plusAncien(array_map(static fn (Flux $f): \DateTimeImmutable => $f->date, $ligne->performance->fluxOperations));
            if (!$sansHistorique && null === $serie->coursAu($premierFlux)) {
                $ecartees[] = [$ligne, $premierFlux];
                continue;
            }
            $prises[] = $ligne;
        }

        return [$prises, $ecartees];
    }

    /**
     * RG-197 : union des périodes de détention des lignes prises en compte ; deux périodes qui se touchent ou se chevauchent n'en font
     * qu'une (un achat le jour d'une vente totale ne coupe pas), une période en cours absorbe celles qui la suivent.
     *
     * @param list<LigneDeFrise> $prises
     *
     * @return list<PeriodeDetention>
     */
    private static function periodes(array $prises): array
    {
        $toutes = [];
        foreach ($prises as $ligne) {
            array_push($toutes, ...$ligne->performance->periodes->periodes);
        }
        usort($toutes, static fn (PeriodeDetention $a, PeriodeDetention $b): int => $a->debut <=> $b->debut);

        $fusion = [];
        foreach ($toutes as $periode) {
            $precedente = array_pop($fusion);
            if (null === $precedente) {
                $fusion[] = $periode;
            } elseif (null === $precedente->fin || $periode->debut <= $precedente->fin) {
                $fusion[] = new PeriodeDetention($precedente->debut, null === $precedente->fin || null === $periode->fin ? null : max($precedente->fin, $periode->fin));
            } else {
                $fusion[] = $precedente;
                $fusion[] = $periode;
            }
        }

        return $fusion;
    }

    /**
     * RG-202 : la période en cours finit à la valeur actuelle la plus récente des lignes prises en compte ; sans elle, au plus récent cours du CW8
     * conservé ou au dernier flux retenu s'il est plus récent.
     *
     * @param list<LigneDeFrise> $prises
     */
    private static function finEnCours(array $prises, SerieCw8 $serie): \DateTimeImmutable
    {
        $fluxDates = [];
        $valeursActuelles = [];
        foreach ($prises as $ligne) {
            foreach ($ligne->performance->fluxOperations as $flux) {
                $fluxDates[] = $flux->date;
            }
            if ($ligne->performance->estDetenue() && null !== $ligne->performance->dateValeurActuelle) {
                $valeursActuelles[] = $ligne->performance->dateValeurActuelle;
            }
        }
        $dernierFlux = self::plusRecent($fluxDates);

        return max([] === $valeursActuelles ? ($serie->dernierJour() ?? $dernierFlux) : max($valeursActuelles), $dernierFlux);
    }

    /**
     * RG-201, RG-203 : valeur du portefeuille de chaque période, somme en centimes des valeurs des lignes prises en compte, telles que leur propre
     * frise les calcule. Une ligne compte jusqu'à la fin du jour de sa vente totale : ce jour-là, elle ne compte plus, sauf s'il clôt la période du
     * portefeuille (valeur avant les ventes) ; une ligne détenue garde sa dernière valeur jusqu'à la fin de la période en cours.
     *
     * @param list<LigneDeFrise>     $prises
     * @param list<PeriodeDetention> $periodes
     *
     * @return array{j: list<int>, c: list<int|null>}
     */
    private static function valeurs(array $prises, array $periodes, \DateTimeImmutable $finEnCours): array
    {
        $debuts = [];
        $fins = [];
        $clotures = [];
        foreach ($periodes as $periode) {
            $debut = Jours::numero($periode->debut);
            $fin = null === $periode->fin ? max(Jours::numero($finEnCours), $debut) : Jours::numero($periode->fin);
            $debuts[] = $debut;
            $fins[] = $fin;
            if (null !== $periode->fin) {
                $clotures[$fin] = true;
            }
        }
        $limite = array_last($fins) ?? throw new \LogicException('Le portefeuille a au moins une période.');

        // Variation de la valeur du portefeuille à chaque jour où la valeur d'une ligne change.
        $variations = [];
        foreach ($prises as $ligne) {
            $courbe = $ligne->valeur?->courbe;
            if (null === $courbe) {
                continue;
            }
            $detenue = $ligne->performance->estDetenue();
            $nombre = \count($courbe['j']);
            $courante = 0;
            for ($i = 0; $i < $nombre; ++$i) {
                $centimes = $courbe['c'][$i];
                if (null === $centimes) {
                    continue;
                }
                $jour = $courbe['j'][$i];
                $dernierDeLaPeriode = $i + 1 < $nombre ? null === $courbe['c'][$i + 1] : !$detenue;
                if ($dernierDeLaPeriode) {
                    if (isset($clotures[$jour])) {
                        self::poser($variations, $courante, $jour, $centimes);
                        self::poser($variations, $courante, $jour + 1, 0);
                    } else {
                        self::poser($variations, $courante, $jour, 0);
                    }
                } elseif ($jour <= $limite) {
                    self::poser($variations, $courante, $jour, $centimes);
                }
            }
        }

        $evenements = array_keys($variations + array_fill_keys($debuts, 0) + array_fill_keys($fins, 0));
        sort($evenements);

        $jours = [];
        $centimes = [];
        $cumul = 0;
        $rang = 0;
        $emise = -1;
        $nombre = \count($debuts);
        foreach ($evenements as $jour) {
            $cumul += $variations[$jour] ?? 0;
            while ($rang < $nombre && $jour > $fins[$rang]) {
                ++$rang;
            }
            if ($rang >= $nombre) {
                break;
            }
            if ($jour < $debuts[$rang]) {
                continue;
            }
            if ($rang !== $emise) {
                if ($rang > 0) {
                    $jours[] = $fins[$rang - 1] + 1;
                    $centimes[] = null;
                }
                $emise = $rang;
            }
            $jours[] = $jour;
            $centimes[] = $cumul;
        }

        return ['j' => $jours, 'c' => $centimes];
    }

    /**
     * Une ligne vaut `$valeur` à partir de `$jour` : la variation est ajoutée au total de ce jour.
     *
     * @param array<int, int> $variations
     */
    private static function poser(array &$variations, int &$courante, int $jour, int $valeur): void
    {
        $variations[$jour] = ($variations[$jour] ?? 0) + $valeur - $courante;
        $courante = $valeur;
    }

    /**
     * RG-207 : point de la valeur actuelle la plus récente des lignes, au montant du chiffre clé ; aucun si une ligne est écartée (appelant),
     * si aucune ligne n'est détenue ou si le chiffre clé n'a pas de valeur.
     *
     * @param list<LigneDeFrise>                          $lignes
     * @param array{j: list<int>, c: list<int|null>}|null $cw8
     *
     * @return array{j: int, c: int, cw8: int|null}|null
     */
    private static function valeurActuelle(array $lignes, PerformancePortefeuille $chiffres, ?array $cw8): ?array
    {
        $dates = [];
        foreach ($lignes as $ligne) {
            if ($ligne->performance->estDetenue() && null !== $ligne->performance->dateValeurActuelle) {
                $dates[] = $ligne->performance->dateValeurActuelle;
            }
        }
        if ([] === $dates || null === $chiffres->valeurActuelle) {
            return null;
        }
        $jour = Jours::numero(max($dates));

        return ['j' => $jour, 'c' => FriseLigne::centimes($chiffres->valeurActuelle), 'cw8' => null === $cw8 ? null : FriseLigne::valeurAu($cw8, $jour)];
    }

    /**
     * RG-198, RG-199 : un élément par jour d'opérations non exclues, toutes lignes confondues (écartées comprises) ; les opérations du jour sont
     * triées par nom d'instrument, puis code ISIN, puis ordre des opérations importées, et seules les 10 premières sont mises en texte
     * (9 puis « Et <n> autres opérations. » au-delà), ce qui borne le poids de la page.
     *
     * @param list<LigneDeFrise> $avecFlux
     *
     * @return list<array{j: int, d: string, t: list<string>, l: list<string>}>
     */
    private static function operationsParJour(array $avecFlux): array
    {
        $parJour = [];
        $ordre = 0;
        foreach ($avecFlux as $ligne) {
            $instrument = $ligne->performance->ligne->instrument;
            $isin = $ligne->performance->ligne->isin;
            foreach ($ligne->operations->retenues as $operation) {
                $cle = $operation->date->format('Y-m-d');
                $parJour[$cle] ??= ['date' => $operation->date, 'types' => [], 'entrees' => []];
                $type = match ($operation->type) {
                    TypeOperation::Achat, TypeOperation::TransfertEntrant => 'achat',
                    TypeOperation::Vente => 'vente',
                    TypeOperation::Dividende => 'dividende',
                    TypeOperation::Division => 'division',
                };
                if (!\in_array($type, $parJour[$cle]['types'], true)) {
                    $parJour[$cle]['types'][] = $type;
                }
                $parJour[$cle]['entrees'][] = [$operation, $instrument, $isin, $ordre++];
            }
        }
        ksort($parJour);

        $collator = new \Collator('fr_FR');
        $format = new FormatExtension();
        $jours = [];
        foreach ($parJour as $jour) {
            $entrees = $jour['entrees'];
            usort($entrees, static fn (array $a, array $b): int => ($collator->compare($a[1], $b[1]) ?: 0) ?: ($a[2] <=> $b[2]) ?: ($a[3] <=> $b[3]));
            $nombre = \count($entrees);
            $gardees = $nombre > self::OPERATIONS_PAR_INFOBULLE ? \array_slice($entrees, 0, self::OPERATIONS_PAR_INFOBULLE - 1) : $entrees;
            $textes = array_map(static fn (array $e): string => FriseLigne::texte($e[0], $format, $e[1]), $gardees);
            if ($nombre > self::OPERATIONS_PAR_INFOBULLE) {
                $textes[] = \sprintf('Et %d autres opérations.', $nombre - \count($gardees));
            }
            $jours[] = ['j' => Jours::numero($jour['date']), 'd' => $jour['date']->format('d/m/Y'), 't' => $jour['types'], 'l' => $textes];
        }

        return $jours;
    }

    /**
     * RG-205 : un message par ligne écartée, par nom d'instrument puis code ISIN.
     *
     * @param list<array{LigneDeFrise, \DateTimeImmutable|null}> $ecartees
     *
     * @return list<string>
     */
    private static function messagesEcartees(array $ecartees): array
    {
        $collator = new \Collator('fr_FR');
        usort($ecartees, static fn (array $a, array $b): int => self::comparer($collator, $a[0], $b[0]));

        return array_map(static function (array $e): string {
            $instrument = $e[0]->performance->ligne->instrument;

            return null === $e[1]
                ? \sprintf(self::LIGNE_NON_TRACEE, $instrument)
                : \sprintf(self::LIGNE_SANS_COURS_CW8, $e[1]->format('d/m/Y'), $instrument);
        }, $ecartees);
    }

    /**
     * RG-213 : un message par ligne prise en compte qui a une division des cours en ligne absente de ses opérations, par nom d'instrument.
     *
     * @param list<LigneDeFrise> $prises
     *
     * @return list<string>
     */
    private static function messagesDivisions(array $prises): array
    {
        $concernees = array_values(array_filter($prises, static fn (LigneDeFrise $l): bool => null !== $l->valeur?->divisionNonSuivie));
        $collator = new \Collator('fr_FR');
        usort($concernees, static fn (LigneDeFrise $a, LigneDeFrise $b): int => self::comparer($collator, $a, $b));

        return array_map(
            static fn (LigneDeFrise $l): string => \sprintf(self::DIVISION_NON_SUIVIE, $l->valeur?->divisionNonSuivie?->format('d/m/Y') ?? '', $l->performance->ligne->instrument),
            $concernees,
        );
    }

    /**
     * @param list<\DateTimeImmutable> $dates
     */
    private static function plusAncien(array $dates): \DateTimeImmutable
    {
        return min(array_first($dates) ?? throw new \LogicException('Une ligne avec flux a des opérations retenues.'), ...$dates);
    }

    /**
     * @param list<\DateTimeImmutable> $dates
     */
    private static function plusRecent(array $dates): \DateTimeImmutable
    {
        return max(array_first($dates) ?? throw new \LogicException('Une ligne avec flux a des opérations retenues.'), ...$dates);
    }

    private static function comparer(\Collator $collator, LigneDeFrise $a, LigneDeFrise $b): int
    {
        return ($collator->compare($a->performance->ligne->instrument, $b->performance->ligne->instrument) ?: 0) ?: ($a->performance->ligne->isin <=> $b->performance->ligne->isin);
    }
}
