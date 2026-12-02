<?php

declare(strict_types=1);

namespace App\Import;

/**
 * Ordre de traitement des fichiers d'un envoi (RG-54), indépendant de l'ordre reçu : date de l'opération la plus récente,
 * puis de la plus ancienne (le plus long historique d'abord), puis nom sans tenir compte des majuscules, puis contenu.
 */
final readonly class OrdreDeTraitement
{
    /**
     * @param list<FichierLu> $fichiers
     *
     * @return list<FichierLu>
     */
    public function ordonner(array $fichiers): array
    {
        $collator = new \Collator('fr_FR');
        $collator->setStrength(\Collator::SECONDARY);

        // Un fichier sans opération (date nulle) passe en premier.
        usort($fichiers, static fn (FichierLu $a, FichierLu $b): int => ($a->plusRecente?->format('Y-m-d') <=> $b->plusRecente?->format('Y-m-d'))
            ?: ($a->plusAncienne?->format('Y-m-d') <=> $b->plusAncienne?->format('Y-m-d'))
            ?: ($collator->compare($a->nom, $b->nom) ?: 0)
            ?: strcmp(self::empreinte($a), self::empreinte($b))
            ?: strcmp($a->nom, $b->nom));

        return $fichiers;
    }

    private static function empreinte(FichierLu $fichier): string
    {
        return hash_file('sha256', $fichier->chemin) ?: throw new \RuntimeException('Fichier illisible : '.$fichier->nom);
    }
}
