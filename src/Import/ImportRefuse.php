<?php

declare(strict_types=1);

namespace App\Import;

/**
 * Fichier refusé en entier : son message est affiché tel quel à l'utilisateur (RG-02, RG-03, RG-07, RG-20, RG-21).
 */
final class ImportRefuse extends \RuntimeException
{
    public const string FICHIER_NON_RECONNU = 'Fichier non reconnu : seuls les exports « Opérations » et « Opérations sur titres » du courtier au format Excel sont acceptés.';
    public const string FICHIER_TROP_VOLUMINEUX = 'Import refusé : le fichier dépasse 2 Mo ou 10 000 lignes.';

    public static function fichierNonReconnu(?\Throwable $cause = null): self
    {
        return new self(self::FICHIER_NON_RECONNU, 0, $cause);
    }

    public static function fichierTropVolumineux(): self
    {
        return new self(self::FICHIER_TROP_VOLUMINEUX);
    }

    /**
     * @param int $ligne numéro de ligne affiché dans Excel, en-tête = ligne 1 (RG-03)
     */
    public static function operationInvalide(int $ligne, string $motif): self
    {
        return new self(\sprintf('Import refusé : ligne %d du fichier, %s. Aucune opération n\'a été importée.', $ligne, $motif));
    }

    public static function tauxIndisponible(int $ligne, string $devise, \DateTimeImmutable $jour): self
    {
        return self::operationInvalide($ligne, \sprintf('taux de change %s du %s indisponible', $devise, $jour->format('d/m/Y')));
    }
}
