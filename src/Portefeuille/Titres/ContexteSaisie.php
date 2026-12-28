<?php

declare(strict_types=1);

namespace App\Portefeuille\Titres;

use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Entity\Operation;

/**
 * Ce sur quoi porte une saisie d'effet ou de rattachement, tel que la base le permet au moment de la lecture (RG-238).
 */
final readonly class ContexteSaisie
{
    /**
     * @param Ligne            $titre     titre dont les actions sont remplacées
     * @param Operation|null   $evenement `null` pour un rattachement sans événement
     * @param EffetTitres|null $saisie    saisie modifiée, `null` pour une première saisie
     * @param list<Ligne>      $cibles    titres proposés (RG-226, RG-243)
     */
    public function __construct(
        public Ligne $titre,
        public ?Operation $evenement,
        public ?EffetTitres $saisie,
        public array $cibles,
        public ChainesDeTitres $chaines,
    ) {
    }

    public function cible(?int $id): ?Ligne
    {
        return null === $id ? null : array_find($this->cibles, static fn (Ligne $cible): bool => $cible->getId() === $id);
    }
}
