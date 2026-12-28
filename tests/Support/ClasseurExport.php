<?php

declare(strict_types=1);

namespace App\Tests\Support;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Fabrique de fichiers Excel synthétiques au format des exports du courtier (données fictives, D7).
 */
final class ClasseurExport
{
    public const array ENTETES_OPERATIONS = ['ID d\'opération', 'Date d\'opération', 'Instrument', 'Symbole', 'Code ISIN de l\'instrument', 'Devise de l\'instrument', 'Achat/Vente', 'Quantité', 'Cours', 'Quantité (EUR)'];
    public const array ENTETES_TITRES = ['Date de paiement', 'Instrument', 'Symbole', 'Code ISIN de l\'instrument', 'Événement', 'Quantité (EUR)'];

    /** Mêmes en-têtes, montant sous son nom des exports du PEA (RG-06). */
    public const array ENTETES_OPERATIONS_PEA = ['ID d\'opération', 'Date d\'opération', 'Instrument', 'Symbole', 'Code ISIN de l\'instrument', 'Devise de l\'instrument', 'Achat/Vente', 'Quantité', 'Cours', 'Montant comptabilisé (EUR)'];
    public const array ENTETES_TITRES_PEA = ['Date de paiement', 'Instrument', 'Symbole', 'Code ISIN de l\'instrument', 'Événement', 'Montant comptabilisé (EUR)'];

    /** Ligne vide, conservée dans la numérotation Excel. */
    public const array LIGNE_VIDE = [];

    /** @var list<string> */
    private static array $fichiers = [];

    /**
     * Ligne d'export « Opérations » ; une date « JJ/MM/AAAA » devient une vraie date Excel.
     *
     * @return list<mixed>
     */
    public static function operation(string $id, string $date, string $instrument, string $symbole, string $isin, string $devise, string $type, int|float|string $quantite, string $cours, int|float|string $montant): array
    {
        return [$id, self::date($date), $instrument, $symbole, $isin, $devise, $type, $quantite, $cours, $montant];
    }

    /**
     * Ligne d'export « Opérations sur titres ».
     *
     * @return list<mixed>
     */
    public static function titre(string $date, string $instrument, string $symbole, string $isin, string $evenement, int|float|string $montant): array
    {
        return [self::date($date), $instrument, $symbole, $isin, $evenement, $montant];
    }

    /**
     * @param list<list<mixed>> $lignes
     */
    public static function operations(array $lignes): string
    {
        return self::creer(self::ENTETES_OPERATIONS, $lignes);
    }

    /**
     * @param list<list<mixed>> $lignes
     */
    public static function titres(array $lignes): string
    {
        return self::creer(self::ENTETES_TITRES, $lignes);
    }

    /**
     * @param list<string>      $entetes
     * @param list<list<mixed>> $lignes
     */
    public static function creer(array $entetes, array $lignes): string
    {
        $chemin = self::cheminTemporaire('.xlsx');
        $writer = new Writer();
        $writer->openToFile($chemin);
        $writer->addRow(Row::fromValues($entetes));
        $styleDate = new Style()->withFormat('dd/mm/yyyy');
        foreach ($lignes as $valeurs) {
            $cellules = [];
            foreach ($valeurs as $valeur) {
                $cellules[] = match (true) {
                    $valeur instanceof \DateTimeInterface => Cell::fromValue($valeur, $styleDate),
                    \is_string($valeur), \is_int($valeur), \is_float($valeur), \is_bool($valeur), null === $valeur => Cell::fromValue($valeur),
                    default => throw new \InvalidArgumentException('Valeur de cellule non gérée.'),
                };
            }
            $writer->addRow(new Row($cellules));
        }
        $writer->close();

        return $chemin;
    }

    /**
     * Complète un classeur valide par une entrée non compressée jusqu'à la taille exacte demandée (RG-20).
     */
    public static function aLaTaille(string $chemin, int $octets): string
    {
        $remplissage = max(0, $octets - self::taille($chemin) - 200);
        for ($essai = 0; $essai < 5; ++$essai) {
            $copie = self::cheminTemporaire('.xlsx');
            copy($chemin, $copie);
            $zip = new \ZipArchive();
            $zip->open($copie);
            $zip->addFromString('docProps/remplissage.bin', str_repeat('x', $remplissage));
            $zip->setCompressionName('docProps/remplissage.bin', \ZipArchive::CM_STORE);
            $zip->close();
            $taille = self::taille($copie);
            if ($taille === $octets) {
                return $copie;
            }
            $remplissage += $octets - $taille;
        }

        throw new \RuntimeException('Taille exacte non atteinte.');
    }

    /**
     * Fichier quelconque (non Excel) de contenu donné, avec l'extension voulue.
     */
    public static function fichierBrut(string $contenu, string $extension): string
    {
        $chemin = self::cheminTemporaire($extension);
        file_put_contents($chemin, $contenu);

        return $chemin;
    }

    public static function nettoyer(): void
    {
        // Un classeur lu en partie (refus RG-20 en cours de lecture) reste ouvert par openspout jusqu'au passage
        // du ramasse-miettes : sous Windows, le fichier ne peut pas être supprimé avant.
        gc_collect_cycles();
        foreach (self::$fichiers as $fichier) {
            if (is_file($fichier)) {
                unlink($fichier);
            }
        }
        self::$fichiers = [];
    }

    private static function taille(string $chemin): int
    {
        clearstatcache();

        return filesize($chemin) ?: throw new \RuntimeException($chemin.' illisible.');
    }

    private static function date(string $date): \DateTimeImmutable|string
    {
        $jour = \DateTimeImmutable::createFromFormat('!d/m/Y', $date);

        return false !== $jour && $jour->format('d/m/Y') === $date ? $jour : $date;
    }

    private static function cheminTemporaire(string $extension): string
    {
        $chemin = sys_get_temp_dir().\DIRECTORY_SEPARATOR.uniqid('export_', true).$extension;
        self::$fichiers[] = $chemin;

        return $chemin;
    }
}
