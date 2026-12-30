<?php

declare(strict_types=1);

namespace App\Import;

/**
 * Vérifie que chaque entrée de l'archive d'un .xlsx se relit en entier, à la taille et à la somme de contrôle annoncées
 * (RG-02) : OpenSpout accepte une entrée abîmée et peut alors lire un montant faux.
 */
final readonly class IntegriteArchive
{
    /**
     * « Deflate », la compression d'Excel, ne multiplie pas une taille par plus de 1 032 : un fichier accepté (RG-20) ne
     * peut honnêtement annoncer davantage. Ce plafond borne la durée de la vérification.
     */
    private const int OCTETS_DECOMPRESSES_MAX = 1032 * LecteurExportCourtier::TAILLE_MAX_OCTETS;

    private const int TAILLE_BLOC = 65_536;

    /**
     * @param ?\Throwable $echec échec de la lecture qui a précédé, conservé dans la cause du refus
     *
     * @throws ImportRefuse
     */
    public function controler(string $chemin, ?\Throwable $echec = null): void
    {
        $archive = new \ZipArchive();
        if (true !== $archive->open($chemin)) {
            throw self::refus('archive illisible', $echec);
        }

        try {
            $annonces = 0;
            for ($index = 0; $index < $archive->numFiles; ++$index) {
                $entree = $archive->statIndex($index) ?: throw self::refus(\sprintf('entrée n° %d illisible', $index), $echec);
                $annonces += $entree['size'];
                if ($annonces > self::OCTETS_DECOMPRESSES_MAX) {
                    throw self::refus('tailles annoncées démesurées', $echec);
                }
                if (!self::intacte($archive, $index, $entree['size'], $entree['crc'])) {
                    throw self::refus(\sprintf('entrée « %s » abîmée', $entree['name']), $echec);
                }
            }
        } finally {
            $archive->close();
        }
    }

    /**
     * Relit l'entrée par blocs et calcule sa somme : PHP ne signale pas toujours une somme fausse à la lecture.
     */
    private static function intacte(\ZipArchive $archive, int $index, int $taille, int $somme): bool
    {
        $flux = $archive->getStreamIndex($index);
        if (false === $flux) {
            return false;
        }

        try {
            $calcul = hash_init('crc32b');
            $lus = 0;
            while ($lus <= $taille && !feof($flux)) {
                $bloc = fread($flux, self::TAILLE_BLOC);
                if (false === $bloc || '' === $bloc) {
                    break;
                }
                $lus += \strlen($bloc);
                hash_update($calcul, $bloc);
            }

            return $lus === $taille && hash_final($calcul) === \sprintf('%08x', $somme);
        } finally {
            fclose($flux);
        }
    }

    private static function refus(string $motif, ?\Throwable $echec): ImportRefuse
    {
        return ImportRefuse::fichierNonReconnu(new \UnexpectedValueException('Fichier Excel : '.$motif.'.', 0, $echec));
    }
}
