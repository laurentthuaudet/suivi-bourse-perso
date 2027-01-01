<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use App\Entity\ActionsRecues;
use App\Entity\Operation;
use App\Enum\FamilleOperation;
use App\Enum\TypeOperation;
use App\Portefeuille\Detention\EffetApplique;
use App\Portefeuille\Panneau\ComplementLibelle;
use BcMath\Number;

/**
 * Une ligne de « Flux retenus pour le calcul » (RG-90) ; la valeur actuelle, sans valeur, a un montant et une date vides.
 */
final readonly class FluxRetenu
{
    public const string VALEUR_ACTUELLE = 'Valeur actuelle';
    public const string VALEUR_AU_DEBUT = 'Valeur au début de la période';
    private const string VALEUR_A_UNE_FIN_PASSEE = 'Valeur au %s';

    public function __construct(
        public ?\DateTimeImmutable $date,
        public string $libelle,
        public ?Number $montant,
    ) {
    }

    /**
     * Flux des opérations qui ont un montant, par date, puis achats et transferts entrants, ventes, autres sommes ; à rang égal, ordre d'entrée ;
     * « Valeur actuelle » à la fin pour une ligne détenue. Avec les bornes d'une période (RG-286) : « Valeur au début de la période » d'abord,
     * les seules opérations de la période, et « Valeur au <fin> » à une fin passée.
     *
     * @param list<Operation>     $operations    opérations retenues pour le calcul (RG-95)
     * @param list<EffetApplique> $effets        effets saisis, qui complètent le libellé de leur événement (RG-242)
     * @param list<ActionsRecues> $distributions actions reçues saisies, qui complètent de même leur événement (RG-259)
     *
     * @return list<self>
     */
    public static function depuis(array $operations, bool $detenue, ?Number $valeurActuelle, ?\DateTimeImmutable $dateValeurActuelle, array $effets = [], array $distributions = [], ?BornesLigne $bornes = null): array
    {
        $periode = $bornes?->periode;
        $flux = [];
        foreach ($operations as $rang => $operation) {
            if (null === $operation->montantEur() || false === $periode?->contient($operation->date)) {
                continue;
            }
            $effet = array_find($effets, static fn (EffetApplique $e): bool => $e->effet->operation === $operation);
            $distribution = array_find($distributions, static fn (ActionsRecues $r): bool => $r->operation === $operation);
            $libelle = $operation->type->libelle().ComplementLibelle::de($operation, $effet, $distribution);
            $flux[] = [$operation->date->format('Y-m-d'), self::rang($operation->type), $rang, new self($operation->date, $libelle, $operation->montantEur())];
        }
        usort($flux, static fn (array $a, array $b): int => [$a[0], $a[1], $a[2]] <=> [$b[0], $b[1], $b[2]]);

        $retenus = array_map(static fn (array $f): self => $f[3], $flux);
        if (null !== $periode && $bornes->detenueAuDebut()) {
            $montant = null === $bornes->valeurAuDebut ? null : new Number(0)->sub($bornes->valeurAuDebut);
            array_unshift($retenus, new self($periode->debut, self::VALEUR_AU_DEBUT, $montant));
        }
        if ($detenue) {
            $libelle = null === $periode || $periode->finitAujourdhui ? self::VALEUR_ACTUELLE : \sprintf(self::VALEUR_A_UNE_FIN_PASSEE, $periode->fin->format('d/m/Y'));
            $retenus[] = new self(null === $valeurActuelle ? null : $dateValeurActuelle, $libelle, $valeurActuelle);
        }

        return $retenus;
    }

    private static function rang(TypeOperation $type): int
    {
        return match ($type->famille()) {
            FamilleOperation::Acquisition => 0,
            FamilleOperation::Vente => 1,
            FamilleOperation::SommePercue, FamilleOperation::Division, FamilleOperation::EvenementDeTitres => 2,
        };
    }
}
