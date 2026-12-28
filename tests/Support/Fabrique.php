<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Cours\DivisionPubliee;
use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Portefeuille\Panneau\Frise\CoursDeLaLigne;
use App\Portefeuille\Performance\SerieCw8;
use App\Portefeuille\Performance\SerieJournaliere;
use BcMath\Number;

/**
 * Entités de test construites en mémoire (données fictives).
 */
final class Fabrique
{
    private static ?Import $import = null;
    private static int $ligneFichier = 1;

    /**
     * Décimal exact depuis un texte numérique écrit dans le test.
     */
    public static function nombre(string $texte): Number
    {
        if (!is_numeric($texte)) {
            throw new \InvalidArgumentException(\sprintf('« %s » n\x27est pas un nombre.', $texte));
        }

        return new Number($texte);
    }

    /**
     * Cours de clôture du CW8 écrits dans le test, jour « AAAA-MM-JJ » => clôture.
     *
     * @param array<string, string> $cours
     */
    public static function serieCw8(array $cours): SerieCw8
    {
        ksort($cours);

        return new SerieCw8(array_keys($cours), array_values(array_map(self::nombre(...), $cours)));
    }

    /**
     * Cours conservés d'une ligne, jour « AAAA-MM-JJ » => clôture ; devise étrangère, taux et divisions publiées facultatifs.
     *
     * @param array<string, string> $cours
     * @param array<string, string> $taux
     * @param list<DivisionPubliee> $divisions
     */
    public static function coursDeLaLigne(array $cours, ?string $devise = null, array $taux = [], array $divisions = []): CoursDeLaLigne
    {
        return new CoursDeLaLigne(self::serie($cours), $devise, [] === $taux ? null : self::serie($taux), $divisions);
    }

    /**
     * @param array<string, string> $valeurs jour « AAAA-MM-JJ » => valeur
     */
    public static function serie(array $valeurs): SerieJournaliere
    {
        ksort($valeurs);

        return new SerieJournaliere(array_keys($valeurs), array_values(array_map(self::nombre(...), $valeurs)));
    }

    public static function ligne(string $instrument = 'Action fictive', string $isin = 'FR0000000001', ?string $coursEur = null, ?string $coursDate = null, ?string $symbole = 'FIC:xpar'): Ligne
    {
        $ligne = new Ligne($isin, $instrument, $symbole, new \DateTimeImmutable('2000-01-01'));
        if (null !== $coursEur && null !== $coursDate) {
            $ligne->enregistrerCours(self::nombre($coursEur), new \DateTimeImmutable($coursDate), self::nombre($coursEur), 'EUR', new Number(1));
        }

        return $ligne;
    }

    public static function import(): Import
    {
        return self::$import ??= new Import(TypeImport::Operations, 'test.xlsx', new \DateTimeImmutable('2026-01-01'));
    }

    /**
     * Import fait avant la conservation du détail des opérations ignorées (RG-135) ; en base, la migration donne `false` aux imports existants.
     */
    public static function importAncien(Import $import): Import
    {
        new \ReflectionProperty(Import::class, 'detailIgnoreesConserve')->setValue($import, false);

        return $import;
    }

    public static function achat(Ligne $ligne, string $date, string $quantite, string $montant, ?Import $import = null): Operation
    {
        return self::operation($ligne, TypeOperation::Achat, $date, $quantite, $montant, $import);
    }

    public static function vente(Ligne $ligne, string $date, string $quantite, string $montant, ?Import $import = null): Operation
    {
        return self::operation($ligne, TypeOperation::Vente, $date, '-'.ltrim($quantite, '-'), $montant, $import);
    }

    public static function transfert(Ligne $ligne, string $date, string $quantite, string $montant, ?Import $import = null): Operation
    {
        return self::operation($ligne, TypeOperation::TransfertEntrant, $date, $quantite, $montant, $import);
    }

    public static function dividende(Ligne $ligne, string $date, string $montant, ?Import $import = null): Operation
    {
        return self::operation($ligne, TypeOperation::Dividende, $date, null, $montant, $import);
    }

    public static function division(Ligne $ligne, string $date, ?string $ratio, ?Import $import = null): Operation
    {
        $division = self::operation($ligne, TypeOperation::Division, $date, null, null, $import);
        $division->definirRatio(null === $ratio ? null : self::nombre($ratio));

        return $division;
    }

    /**
     * Marque l'opération exclue du calcul (RG-93) ; en base, seule OperationRepository::definirExclusion() écrit cet état.
     */
    public static function exclue(Operation $operation, bool $exclue = true): Operation
    {
        new \ReflectionProperty(Operation::class, 'exclueDuCalcul')->setValue($operation, $exclue);

        return $operation;
    }

    /**
     * Marque l'événement de titres comme traité (RG-232) ; en base, seule une requête du dépôt écrit cet état.
     */
    public static function traite(Operation $operation, bool $traite = true): Operation
    {
        new \ReflectionProperty(Operation::class, 'evenementTraite')->setValue($operation, $traite);

        return $operation;
    }

    public static function operation(Ligne $ligne, TypeOperation $type, string $date, ?string $quantite, ?string $montant, ?Import $import = null): Operation
    {
        return new Operation(
            ligne: $ligne,
            import: $import ?? self::import(),
            ligneFichier: ++self::$ligneFichier,
            type: $type,
            date: new \DateTimeImmutable($date),
            idCourtier: null,
            quantite: null === $quantite ? null : self::nombre($quantite),
            cours: null === $quantite ? null : new Number('10'),
            deviseCours: null === $quantite ? null : 'EUR',
            montantEur: null === $montant ? null : self::nombre($montant),
            tauxChange: null,
        );
    }
}
