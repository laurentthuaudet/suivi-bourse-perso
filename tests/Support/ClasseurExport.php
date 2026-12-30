<?php

declare(strict_types=1);

namespace App\Tests\Support;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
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
     * @param bool              $chainesPartagees textes rangés dans « xl/sharedStrings.xml », comme le fait Excel
     */
    public static function creer(array $entetes, array $lignes, bool $chainesPartagees = false): string
    {
        $chemin = self::cheminTemporaire('.xlsx');
        $writer = new Writer(new Options(SHOULD_USE_INLINE_STRINGS: !$chainesPartagees));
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

    /**
     * Copie du classeur dont une entrée est ajoutée ou remplacée, compressée ou non.
     */
    public static function avecEntree(string $chemin, string $entree, string $contenu, int $methode = \ZipArchive::CM_DEFLATE): string
    {
        $copie = self::cheminTemporaire('.xlsx');
        copy($chemin, $copie);
        $zip = new \ZipArchive();
        $zip->open($copie);
        $zip->addFromString($entree, $contenu);
        $zip->setCompressionName($entree, $methode);
        $zip->close();

        return $copie;
    }

    public static function contenuEntree(string $chemin, string $entree): string
    {
        $zip = new \ZipArchive();
        $zip->open($chemin);
        $contenu = $zip->getFromName($entree);
        $zip->close();

        return false !== $contenu ? $contenu : throw new \RuntimeException($entree.' absente.');
    }

    /**
     * Copie abîmée : la somme de contrôle annoncée par l'archive pour l'entrée ne correspond plus à son contenu.
     */
    public static function sommeFaussee(string $chemin, string $entree): string
    {
        $somme = crc32(self::contenuEntree($chemin, $entree));

        return self::remplacerOctets($chemin, pack('V', $somme), pack('V', $somme ^ 1));
    }

    /**
     * Copie abîmée : un montant change dans la feuille, sans que la somme de contrôle suive.
     */
    public static function montantAltere(string $chemin, string $avant, string $apres): string
    {
        $feuille = 'xl/worksheets/sheet1.xml';
        $stocke = self::avecEntree($chemin, $feuille, self::contenuEntree($chemin, $feuille), \ZipArchive::CM_STORE);

        return self::remplacerOctets($stocke, '>'.$avant.'<', '>'.$apres.'<');
    }

    /**
     * Copie abîmée : un octet inversé au milieu des données compressées de l'entrée.
     *
     * @param bool $illisible premier bloc d'un type réservé : la décompression échoue, au lieu de rendre un contenu faux
     */
    public static function compressionAlteree(string $chemin, string $entree, bool $illisible = false): string
    {
        $zip = new \ZipArchive();
        $zip->open($chemin);
        $infos = $zip->statName($entree) ?: throw new \RuntimeException($entree.' absente.');
        $zip->close();

        $octets = self::octets($chemin);
        // En-tête local : 30 octets, puis le nom et le champ supplémentaire, puis les données.
        $nom = strpos($octets, $entree);
        if (false === $nom) {
            throw new \RuntimeException($entree.' introuvable.');
        }
        $supplement = \ord($octets[$nom - 2]) + 256 * \ord($octets[$nom - 1]);
        $debut = $nom + \strlen($entree) + $supplement;
        if ($illisible) {
            $octets[$debut] = "\x07";
        } else {
            $position = $debut + intdiv($infos['comp_size'], 2);
            $octets[$position] = \chr(\ord($octets[$position]) ^ 0xFF);
        }

        return self::fichierBrut($octets, '.xlsx');
    }

    /**
     * Copie abîmée : le répertoire central annonce pour l'entrée plus de données compressées qu'elle n'en a.
     */
    public static function tailleCompresseeFaussee(string $chemin, string $entree, int $ajout): string
    {
        $octets = self::octets($chemin);
        // Fiche du répertoire central : 46 octets (taille compressée au 20e, longueur du nom au 28e), puis le nom.
        $suivante = 0;
        while (false !== $position = strpos($octets, "PK\x01\x02", $suivante)) {
            $suivante = $position + 4;
            if (substr($octets, $position + 46, \ord($octets[$position + 28]) + 256 * \ord($octets[$position + 29])) === $entree) {
                $taille = \ord($octets[$position + 20]) | \ord($octets[$position + 21]) << 8 | \ord($octets[$position + 22]) << 16 | \ord($octets[$position + 23]) << 24;

                return self::fichierBrut(substr_replace($octets, pack('V', $taille + $ajout), $position + 20, 4), '.xlsx');
            }
        }

        throw new \RuntimeException($entree.' absente.');
    }

    /**
     * Copie abîmée : archive coupée après la proportion donnée de ses octets.
     */
    public static function tronque(string $chemin, float $proportion): string
    {
        $octets = self::octets($chemin);

        return self::fichierBrut(substr($octets, 0, (int) (\strlen($octets) * $proportion)), '.xlsx');
    }

    /**
     * Réécrit une archive valide sous les formes que produisent d'autres logiciels que celui des tests.
     *
     * @param bool                  $descripteur tailles et somme de contrôle après les données (export web en flux)
     * @param bool                  $zip64       tailles et positions dans les champs ZIP64
     * @param bool                  $compresse   entrées compressées (« deflate ») ou stockées telles quelles
     * @param array<string, string> $ajouts      entrées supplémentaires ; un nom terminé par « / » est un dossier
     */
    public static function reecrire(string $chemin, bool $descripteur = false, bool $zip64 = false, bool $compresse = true, array $ajouts = []): string
    {
        $source = new \ZipArchive();
        $source->open($chemin);
        $entrees = [];
        for ($i = 0; $i < $source->numFiles; ++$i) {
            $entrees[(string) $source->getNameIndex($i)] = (string) $source->getFromIndex($i);
        }
        $source->close();

        $drapeaux = $descripteur ? 0x08 : 0;
        $version = $zip64 ? 45 : 20;
        $absent = 0xFFFFFFFF;
        $corps = '';
        $repertoire = '';
        foreach ($entrees + $ajouts as $nom => $contenu) {
            $methode = $compresse && '' !== $contenu ? 8 : 0;
            $donnees = 8 === $methode ? (string) gzdeflate($contenu) : $contenu;
            [$somme, $comprimee, $taille, $position] = [crc32($contenu), \strlen($donnees), \strlen($contenu), \strlen($corps)];
            $supplement = $zip64 ? pack('vvPP', 1, 16, $descripteur ? 0 : $taille, $descripteur ? 0 : $comprimee) : '';

            $corps .= "PK\x03\x04".pack(
                'vvvvvVVVvv',
                $version,
                $drapeaux,
                $methode,
                0,
                0x21,
                $descripteur ? 0 : $somme,
                $zip64 ? $absent : ($descripteur ? 0 : $comprimee),
                $zip64 ? $absent : ($descripteur ? 0 : $taille),
                \strlen($nom),
                \strlen($supplement)
            ).$nom.$supplement.$donnees;
            if ($descripteur) {
                $corps .= "PK\x07\x08".pack($zip64 ? 'VPP' : 'VVV', $somme, $comprimee, $taille);
            }

            $supplement = $zip64 ? pack('vvPPP', 1, 24, $taille, $comprimee, $position) : '';
            $repertoire .= "PK\x01\x02".pack(
                'vvvvvvVVVvvvvvVV',
                45,
                $version,
                $drapeaux,
                $methode,
                0,
                0x21,
                $somme,
                $zip64 ? $absent : $comprimee,
                $zip64 ? $absent : $taille,
                \strlen($nom),
                \strlen($supplement),
                0,
                0,
                0,
                0,
                $zip64 ? $absent : $position
            ).$nom.$supplement;
        }

        $nombre = \count($entrees + $ajouts);
        $fin = '';
        if ($zip64) {
            $debutFin = \strlen($corps) + \strlen($repertoire);
            $fin = "PK\x06\x06".pack('PvvVVPPPP', 44, 45, 45, 0, 0, $nombre, $nombre, \strlen($repertoire), \strlen($corps))
                ."PK\x06\x07".pack('VPV', 0, $debutFin, 1);
        }
        $fin .= "PK\x05\x06".pack(
            'vvvvVVv',
            0,
            0,
            $zip64 ? 0xFFFF : $nombre,
            $zip64 ? 0xFFFF : $nombre,
            $zip64 ? $absent : \strlen($repertoire),
            $zip64 ? $absent : \strlen($corps),
            0
        );

        return self::fichierBrut($corps.$repertoire.$fin, '.xlsx');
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

    private static function octets(string $chemin): string
    {
        return file_get_contents($chemin) ?: throw new \RuntimeException($chemin.' illisible.');
    }

    private static function remplacerOctets(string $chemin, string $avant, string $apres): string
    {
        $octets = str_replace($avant, $apres, self::octets($chemin), $nombre);
        if (0 === $nombre) {
            throw new \RuntimeException('Octets à altérer introuvables.');
        }

        return self::fichierBrut($octets, '.xlsx');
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
