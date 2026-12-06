<?php

declare(strict_types=1);

namespace App\Cours;

final readonly class ResultatActualisation
{
    /**
     * @param list<string> $indisponibles    un message par ligne dont le cours n'a pas été obtenu (RG-17)
     * @param string|null  $avertissementCw8 avertissement quand l'historique du CW8 n'a pas pu être obtenu (RG-107)
     */
    public function __construct(
        public int $obtenus,
        public int $total,
        public array $indisponibles,
        public ?string $avertissementCw8 = null,
    ) {
    }

    /**
     * Avertissements affichés après le message de RG-16 : lignes (RG-17), puis CW8 (RG-107).
     *
     * @return list<string>
     */
    public function avertissements(): array
    {
        return null === $this->avertissementCw8 ? $this->indisponibles : [...$this->indisponibles, $this->avertissementCw8];
    }

    /**
     * RG-16.
     */
    public function message(): string
    {
        return \sprintf('Cours actualisés : %d sur %d.', $this->obtenus, $this->total);
    }
}
