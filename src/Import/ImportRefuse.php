<?php

declare(strict_types=1);

namespace App\Import;

/**
 * Fichier refusé en entier : son message est affiché tel quel à l'utilisateur (RG-02, RG-03, RG-07, RG-20, RG-21, RG-214).
 */
final class ImportRefuse extends \RuntimeException
{
    public const string FICHIER_NON_RECONNU = 'Fichier non reconnu : seuls les exports « Opérations » et « Opérations sur titres » du courtier au format Excel sont acceptés.';
    public const string DEUX_COLONNES_DE_MONTANT = 'Import refusé : le fichier contient à la fois les colonnes « Quantité (EUR) » et « Montant comptabilisé (EUR) ». Gardez-en une seule. Aucune opération n\'a été importée.';
    public const string FICHIER_TROP_VOLUMINEUX = 'Import refusé : le fichier dépasse 2 Mo ou 10 000 lignes.';
    public const string FICHIER_MAL_RECU = 'Import refusé : le fichier n\'a pas pu être reçu. Recommencez l\'import. Aucune opération n\'a été importée.';
    public const string TROP_DE_FICHIERS = 'Import refusé : plus de 15 fichiers choisis. Choisissez 15 fichiers au maximum. Aucune opération n\'a été importée.';
    public const string ENVOI_TROP_VOLUMINEUX = 'Import refusé : l\'envoi dépasse 8 Mo au total. Choisissez moins de fichiers, de 2 Mo au maximum chacun. Aucune opération n\'a été importée.';

    /** Nombre maximal de fichiers d'un envoi (RG-55). */
    public const int FICHIERS_MAX = 15;

    /** Taille maximale d'un envoi entier, données de transmission comprises (RG-56). */
    public const int ENVOI_MAX_OCTETS = 8_388_608;

    public static function fichierNonReconnu(?\Throwable $cause = null): self
    {
        return new self(self::FICHIER_NON_RECONNU, 0, $cause);
    }

    public static function deuxColonnesDeMontant(): self
    {
        return new self(self::DEUX_COLONNES_DE_MONTANT);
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
