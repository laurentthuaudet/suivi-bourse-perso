<?php

declare(strict_types=1);

namespace App\Portefeuille\Titres;

use App\Entity\ActionsRecues;
use App\Entity\Ligne;
use App\Entity\Operation;

/**
 * Ce sur quoi porte une saisie d'actions reçues, tel que la base le permet au moment de la lecture (RG-238).
 */
final readonly class ContexteReception
{
    /**
     * @param ActionsRecues|null $reception saisie modifiée, `null` pour une première saisie
     * @param list<Ligne>        $titres    tous les titres connus, proposés dans l'ordre de RG-253
     */
    public function __construct(
        public Operation $evenement,
        public ?ActionsRecues $reception,
        public array $titres,
        public ChainesDeTitres $chaines,
    ) {
    }

    public function titre(int $id): ?Ligne
    {
        return array_find($this->titres, static fn (Ligne $titre): bool => $titre->getId() === $id);
    }

    /**
     * Titre rattaché à un autre (RG-228).
     */
    public function estAncien(Ligne $titre): bool
    {
        return $this->chaines->racine($titre) !== $titre;
    }
}
