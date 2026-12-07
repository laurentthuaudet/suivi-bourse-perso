<?php

declare(strict_types=1);

namespace App\Portefeuille\Repartition;

use BcMath\Number;

/**
 * Répartition des lignes détenues dans l'état sans masquage (RG-115 à RG-120, RG-125, RG-126, RG-128) : celui de la page sans JavaScript
 * et la référence que le navigateur recalcule en tenant compte des lignes masquées (RG-121).
 */
final readonly class Repartition
{
    public const string MESSAGE_AUCUNE_LIGNE = 'Aucune ligne. Importez un export de votre courtier.';
    public const string MESSAGE_AUCUNE_DETENUE = 'Aucune ligne détenue.';
    public const string MESSAGE_AUCUNE_VALEUR = 'Aucune ligne détenue n\'a de valeur actuelle.';
    public const string MESSAGE_TOUTES_MASQUEES = 'Toutes les lignes sont masquées. Affichez-en une pour voir la répartition.';
    public const string MESSAGE_SOMME_NULLE = 'Les lignes représentées valent 0,00 € : la répartition ne peut pas être calculée.';
    public const string MESSAGE_INDISPONIBLE = 'Le camembert ne peut pas s\'afficher. Les parts restent indiquées dans la répartition.';

    /**
     * @param list<LigneRepartie> $lignes lignes représentées par valeur décroissante, puis lignes sans valeur actuelle (RG-117)
     */
    public function __construct(
        public array $lignes,
        public int $nombreDeLignes,
        public Number $valeurRepresentee,
        public ?\DateTimeImmutable $dateDerniersCours,
    ) {
    }

    public function aucuneLigne(): bool
    {
        return 0 === $this->nombreDeLignes;
    }

    public function aucuneDetenue(): bool
    {
        return $this->nombreDeLignes > 0 && [] === $this->lignes;
    }

    /**
     * RG-126 : message qui remplace le camembert dans l'état sans masquage ; `null` s'il y a un camembert à dessiner.
     */
    public function message(): ?string
    {
        return match (true) {
            [] === $this->lignes => null,
            !array_any($this->lignes, static fn (LigneRepartie $l): bool => null !== $l->centimes) => self::MESSAGE_AUCUNE_VALEUR,
            0 === $this->valeurRepresentee->compare(0) => self::MESSAGE_SOMME_NULLE,
            default => null,
        };
    }
}
