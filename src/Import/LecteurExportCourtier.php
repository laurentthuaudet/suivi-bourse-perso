<?php

declare(strict_types=1);

namespace App\Import;

use App\Decimal\Decimal;
use App\Enum\FamilleOperation;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use BcMath\Number;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Lit un export Excel du courtier (RG-01) et valide chacune de ses opérations (RG-03, RG-21).
 */
final class LecteurExportCourtier
{
    /** 2 Mo (RG-20). */
    public const int TAILLE_MAX_OCTETS = 2_097_152;
    /** En-tête compris (RG-20). */
    public const int LIGNES_MAX = 10_000;

    /** Longueurs maximales des colonnes (RG-29). */
    private const int LONGUEUR_ISIN = 12;
    private const int LONGUEUR_ID = 32;
    private const int LONGUEUR_SYMBOLE = 32;
    private const int LONGUEUR_INSTRUMENT = 255;

    private const string ID = 'ID d\'opération';
    private const string DATE_OPERATION = 'Date d\'opération';
    private const string DATE_PAIEMENT = 'Date de paiement';
    private const string INSTRUMENT = 'Instrument';
    private const string SYMBOLE = 'Symbole';
    private const string ISIN = 'Code ISIN de l\'instrument';
    private const string DEVISE = 'Devise de l\'instrument';
    private const string ACHAT_VENTE = 'Achat/Vente';
    private const string QUANTITE = 'Quantité';
    private const string COURS = 'Cours';
    private const string MONTANT = 'Quantité (EUR)';
    /** Autre nom de la colonne du montant, dans les exports du PEA (RG-06). */
    private const string MONTANT_COMPTABILISE = 'Montant comptabilisé (EUR)';
    private const string EVENEMENT = 'Événement';

    private const array ENTETES = [
        TypeImport::Operations->value => [self::ID, self::DATE_OPERATION, self::INSTRUMENT, self::SYMBOLE, self::ISIN, self::DEVISE, self::ACHAT_VENTE, self::QUANTITE, self::COURS, self::MONTANT],
        TypeImport::OperationsSurTitres->value => [self::DATE_PAIEMENT, self::INSTRUMENT, self::SYMBOLE, self::ISIN, self::EVENEMENT, self::MONTANT],
    ];

    private const array TYPES_OPERATION = [
        'Acheter' => TypeOperation::Achat,
        'Vendre' => TypeOperation::Vente,
        'Transfert entrant' => TypeOperation::TransfertEntrant,
    ];

    private const array EVENEMENTS = [
        'Dividende en espèces' => TypeOperation::Dividende,
        'Réinvestissement de dividendes' => TypeOperation::ReinvestissementDividendes,
        'Dividende optionnel' => TypeOperation::DividendeOptionnel,
        'Dividende en espèces - Contre-passation' => TypeOperation::ContrePassationDividende,
        'Remboursement de prime d\'émission' => TypeOperation::RemboursementPrime,
        'Remboursement de capital' => TypeOperation::RemboursementCapital,
        'Division d\'actions' => TypeOperation::Division,
        'Fusion' => TypeOperation::Fusion,
        'Regroupement d\'actions' => TypeOperation::Regroupement,
        'Scission ou distribution de BSA' => TypeOperation::Scission,
        'Scission ou distribution de BSA - Contre-passation' => TypeOperation::ContrePassationScission,
        'Émission d\'actions gratuites' => TypeOperation::ActionsGratuites,
        'Change' => TypeOperation::Change,
        'Place boursière' => TypeOperation::PlaceBoursiere,
    ];

    public function __construct(private readonly IntegriteArchive $integrite = new IntegriteArchive())
    {
    }

    /**
     * @throws ImportRefuse
     */
    public function lire(string $chemin): ExportLu
    {
        if (!is_file($chemin) || !is_readable($chemin)) {
            throw ImportRefuse::fichierNonReconnu();
        }
        if (filesize($chemin) > self::TAILLE_MAX_OCTETS) {
            throw ImportRefuse::fichierTropVolumineux();
        }

        $lecteur = new Reader(new Options(SHOULD_PRESERVE_EMPTY_ROWS: true));
        $erreurDeFlux = null;
        self::retenirErreursDeFluxZip($erreurDeFlux);
        try {
            try {
                $lecteur->open($chemin);
                $lignes = $this->lignesDuPremierOnglet($lecteur);
            } catch (OpenSpoutException|\ValueError $erreur) {
                throw $erreur;
            } catch (\Throwable $erreur) {
                // Une archive abîmée fait aussi échouer OpenSpout hors de ses exceptions : elle est jugée d'abord. Rien n'est
                // absorbé, l'erreur d'une archive intacte et lue sans incident est relancée telle quelle.
                $this->controlerLaLecture($chemin, $erreurDeFlux, $erreur);

                throw $erreur;
            }
            if (array_key_last($lignes) > self::LIGNES_MAX) {
                throw ImportRefuse::fichierTropVolumineux();
            }

            // La lecture n'est jugée qu'ici : un refus déjà acquis (RG-20, « Fichier non reconnu ») ne coûte pas la relecture
            // de l'archive, et aucun autre résultat n'est tiré d'un contenu peut-être altéré.
            try {
                $export = $this->analyser($lignes);
            } catch (ImportRefuse $refus) {
                if (ImportRefuse::FICHIER_NON_RECONNU !== $refus->getMessage()) {
                    $this->controlerLaLecture($chemin, $erreurDeFlux, $refus);
                }

                throw $refus;
            }
            $this->controlerLaLecture($chemin, $erreurDeFlux);

            return $export;
        } catch (OpenSpoutException|\ValueError $erreur) {
            throw ImportRefuse::fichierNonReconnu($erreur);
        } finally {
            try {
                $lecteur->close();
                // Une lecture interrompue (RG-20) laisse le flux de la feuille ouvert tant qu'OpenSpout n'est pas libéré,
                // ce qui bloque le fichier sous Windows : close() ne le ferme pas, il faut libérer le lecteur et ses cycles.
                unset($lecteur);
                gc_collect_cycles();
            } finally {
                restore_error_handler();
            }
        }
    }

    /**
     * Sur une entrée abîmée, PHP émet un avertissement « Zip stream error » au milieu de la lecture d'OpenSpout, que le
     * mode debug change en page d'erreur. La lecture se poursuit donc dans les deux modes et l'avertissement est retenu ;
     * toute autre erreur garde son gestionnaire.
     *
     * @param ?string $erreurDeFlux reçoit le dernier avertissement retenu
     */
    private static function retenirErreursDeFluxZip(?string &$erreurDeFlux): void
    {
        $precedent = null;
        $precedent = set_error_handler(static function (int $niveau, string $message, string $fichier, int $ligne) use (&$precedent, &$erreurDeFlux): bool {
            if (\E_WARNING === $niveau && str_contains($message, 'Zip stream error')) {
                $erreurDeFlux = $message;

                return true;
            }

            return \is_callable($precedent) && false !== $precedent($niveau, $message, $fichier, $ligne);
        });
    }

    /**
     * Refuse une archive abîmée, puis une lecture qu'une erreur de flux a pu écourter sans qu'OpenSpout le signale, même si
     * l'archive passe le contrôle. L'archive est contrôlée d'abord : la cause du refus nomme alors l'entrée abîmée.
     *
     * @throws ImportRefuse
     */
    private function controlerLaLecture(string $chemin, ?string $erreurDeFlux, ?\Throwable $echec = null): void
    {
        $this->integrite->controler($chemin, $echec);

        if (null !== $erreurDeFlux) {
            throw ImportRefuse::fichierNonReconnu(new \UnexpectedValueException('Fichier Excel : '.$erreurDeFlux.'.', 0, $echec));
        }
    }

    /**
     * Lignes du premier onglet indexées par leur numéro Excel ; la lecture s'arrête au-delà de la limite (RG-20).
     *
     * @return array<int, Row>
     */
    private function lignesDuPremierOnglet(Reader $lecteur): array
    {
        $lignes = [];
        foreach ($lecteur->getSheetIterator() as $onglet) {
            foreach ($onglet->getRowIterator() as $numero => $ligne) {
                if (!\is_int($numero)) {
                    continue;
                }
                $lignes[$numero] = $ligne;
                if ($numero > self::LIGNES_MAX) {
                    break;
                }
            }
            break;
        }

        return $lignes;
    }

    /**
     * @param array<int, Row> $lignes
     */
    private function analyser(array $lignes): ExportLu
    {
        $entete = $lignes[1] ?? throw ImportRefuse::fichierNonReconnu();
        [$type, $colonnes] = $this->reconnaitre($entete);

        $operations = [];
        foreach ($lignes as $numero => $ligne) {
            if (1 === $numero || $ligne->isEmpty()) {
                continue;
            }
            $cellules = new CellulesLigne($ligne, $colonnes);
            $operations[] = TypeImport::Operations === $type
                ? $this->lireOperation($numero, $cellules)
                : $this->lireOperationSurTitres($numero, $cellules);
        }

        return new ExportLu($type, $operations);
    }

    /**
     * Le type d'export est reconnu à ses en-têtes de colonnes, quel que soit le nom du fichier (RG-01, RG-02).
     *
     * @return array{TypeImport, array<string, int>}
     */
    private function reconnaitre(Row $entete): array
    {
        $colonnes = [];
        foreach ($entete->cells as $index => $cellule) {
            $valeur = $cellule->getValue();
            if (\is_string($valeur)) {
                $colonnes[self::normaliser($valeur)] ??= $index;
            }
        }

        $montant = self::normaliser(self::MONTANT);
        $montantComptabilise = self::normaliser(self::MONTANT_COMPTABILISE);
        $deuxMontants = isset($colonnes[$montant], $colonnes[$montantComptabilise]);
        if (isset($colonnes[$montantComptabilise])) {
            $colonnes[$montant] ??= $colonnes[$montantComptabilise];
        }

        foreach (self::ENTETES as $type => $attendues) {
            $attendues = array_map(self::normaliser(...), $attendues);
            if (array_all($attendues, static fn (string $nom): bool => isset($colonnes[$nom]))) {
                // Vérifié après les colonnes requises : un fichier non reconnu le reste (RG-02).
                return $deuxMontants ? throw ImportRefuse::deuxColonnesDeMontant() : [TypeImport::from($type), $colonnes];
            }
        }

        throw ImportRefuse::fichierNonReconnu();
    }

    private function lireOperation(int $numero, CellulesLigne $cellules): OperationLue
    {
        $libelle = $cellules->texte(self::normaliser(self::ACHAT_VENTE));
        $type = self::TYPES_OPERATION[$libelle]
            ?? throw ImportRefuse::operationInvalide($numero, \sprintf('type d\'opération « %s » inconnu', $libelle));
        $id = $cellules->texte(self::normaliser(self::ID));
        if ('' === $id) {
            throw ImportRefuse::operationInvalide($numero, 'ID d\'opération manquant');
        }
        self::limiter($numero, $id, self::LONGUEUR_ID, 'ID d\'opération');
        $isin = $this->isin($numero, $cellules);
        $instrument = $this->instrument($numero, $cellules);
        $symbole = $this->symbole($numero, $cellules);
        $date = $this->date($numero, $cellules, self::normaliser(self::DATE_OPERATION));
        $quantite = $this->quantite($numero, $cellules);
        [$cours, $devise] = $this->cours($cellules);

        $montant = null;
        if (TypeOperation::TransfertEntrant === $type) {
            if (null === $cours || null === $devise) {
                throw ImportRefuse::operationInvalide($numero, \sprintf('cours « %s » illisible', $cellules->texte(self::normaliser(self::COURS))));
            }
        } else {
            $montant = $this->montant($numero, $cellules);
        }

        return new OperationLue(
            ligneFichier: $numero,
            type: $type,
            date: $date,
            isin: $isin,
            instrument: $instrument,
            symbole: $symbole,
            idCourtier: $id,
            quantite: $quantite,
            cours: $cours,
            deviseCours: $devise,
            montantEur: $montant,
        );
    }

    private function lireOperationSurTitres(int $numero, CellulesLigne $cellules): OperationLue
    {
        $libelle = $cellules->texte(self::normaliser(self::EVENEMENT));
        $type = self::EVENEMENTS[self::normaliser($libelle)]
            ?? throw ImportRefuse::operationInvalide($numero, \sprintf('événement « %s » inconnu', $libelle));
        $isin = $this->isin($numero, $cellules);
        $instrument = $this->instrument($numero, $cellules);
        $symbole = $this->symbole($numero, $cellules);
        $date = $this->date($numero, $cellules, self::normaliser(self::DATE_PAIEMENT));
        $montant = match ($type->famille()) {
            FamilleOperation::SommePercue => $this->montant($numero, $cellules),
            FamilleOperation::EvenementDeTitres => $this->montantFacultatif($numero, $cellules),
            // RG-06 : le montant d'une division n'est pas lu.
            FamilleOperation::Division => null,
            FamilleOperation::Acquisition, FamilleOperation::Vente => throw new \LogicException('Ce type ne vient pas d\'un export « Opérations sur titres ».'),
        };

        return new OperationLue(
            ligneFichier: $numero,
            type: $type,
            date: $date,
            isin: $isin,
            instrument: $instrument,
            symbole: $symbole,
            idCourtier: null,
            quantite: null,
            cours: null,
            deviseCours: null,
            montantEur: $montant,
        );
    }

    private function isin(int $numero, CellulesLigne $cellules): string
    {
        $isin = $cellules->texte(self::normaliser(self::ISIN));

        if ('' === $isin) {
            throw ImportRefuse::operationInvalide($numero, 'code ISIN manquant');
        }

        return self::limiter($numero, $isin, self::LONGUEUR_ISIN, 'code ISIN');
    }

    private function instrument(int $numero, CellulesLigne $cellules): string
    {
        return self::limiter($numero, $cellules->texte(self::normaliser(self::INSTRUMENT)), self::LONGUEUR_INSTRUMENT, 'nom d\'instrument');
    }

    /**
     * RG-29 : une valeur plus longue que sa colonne refuse le fichier ; longueur en caractères.
     */
    private static function limiter(int $numero, string $valeur, int $maximum, string $libelle): string
    {
        if (mb_strlen($valeur) > $maximum) {
            throw ImportRefuse::operationInvalide($numero, \sprintf('%s trop long (%d caractères au maximum)', $libelle, $maximum));
        }

        return $valeur;
    }

    private function date(int $numero, CellulesLigne $cellules, string $colonne): \DateTimeImmutable
    {
        $valeur = $cellules->valeur($colonne);
        if ($valeur instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($valeur)->setTime(0, 0);
        }
        if (\is_string($valeur)) {
            $date = \DateTimeImmutable::createFromFormat('!d/m/Y', trim($valeur));
            if (false !== $date && $date->format('d/m/Y') === trim($valeur)) {
                return $date;
            }
        }

        throw ImportRefuse::operationInvalide($numero, 'date manquante ou illisible');
    }

    private function quantite(int $numero, CellulesLigne $cellules): Number
    {
        $colonne = self::normaliser(self::QUANTITE);

        return $cellules->nombre($colonne)
            ?? throw ImportRefuse::operationInvalide($numero, \sprintf('quantité « %s » illisible', $cellules->texte($colonne)));
    }

    private function montant(int $numero, CellulesLigne $cellules): Number
    {
        $montant = $cellules->nombre(self::normaliser(self::MONTANT));

        return null !== $montant ? $montant->round(2) : throw ImportRefuse::operationInvalide($numero, 'montant en euros manquant');
    }

    /**
     * Montant d'un événement de titres (RG-217) : `null` s'il est vide, « - » ou arrondi à 0,00 € ; illisible, il refuse le fichier (RG-21).
     */
    private function montantFacultatif(int $numero, CellulesLigne $cellules): ?Number
    {
        if (\in_array(mb_trim($cellules->texte(self::normaliser(self::MONTANT))), ['', '-'], true)) {
            return null;
        }
        $montant = $this->montant($numero, $cellules);

        return 0 === $montant->compare(0) ? null : $montant;
    }

    /**
     * Cours au format « <nombre> <DEVISE> » (ex. « 200.00 USD »).
     *
     * @return array{?Number, ?string}
     */
    private function cours(CellulesLigne $cellules): array
    {
        $texte = $cellules->texte(self::normaliser(self::COURS));
        if (1 !== preg_match('/^(\S+)\s+([A-Z]{3})$/', $texte, $parties)) {
            return [null, null];
        }
        $cours = Decimal::depuisTexte($parties[1]);

        return null === $cours ? [null, null] : [$cours, $parties[2]];
    }

    private function symbole(int $numero, CellulesLigne $cellules): ?string
    {
        $symbole = self::limiter($numero, $cellules->texte(self::normaliser(self::SYMBOLE)), self::LONGUEUR_SYMBOLE, 'symbole');

        return '' === $symbole ? null : $symbole;
    }

    public static function normaliser(string $texte): string
    {
        $texte = str_replace('’', '\'', mb_trim($texte));

        $normalise = \Normalizer::normalize($texte, \Normalizer::FORM_C);

        return \is_string($normalise) ? $normalise : $texte;
    }
}
