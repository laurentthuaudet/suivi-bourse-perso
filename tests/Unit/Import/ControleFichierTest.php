<?php

declare(strict_types=1);

namespace App\Tests\Unit\Import;

use App\Import\ControleFichier;
use App\Import\ImportRefuse;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\JeuDEssai as Jeu;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Validation;

final class ControleFichierTest extends TestCase
{
    protected function tearDown(): void
    {
        Classeur::nettoyer();
    }

    /**
     * @return iterable<string, array{int, ?string}>
     */
    public static function erreursDeReception(): iterable
    {
        yield 'RG-20 — INI_SIZE' => [\UPLOAD_ERR_INI_SIZE, ImportRefuse::FICHIER_TROP_VOLUMINEUX];
        yield 'RG-20 — FORM_SIZE' => [\UPLOAD_ERR_FORM_SIZE, ImportRefuse::FICHIER_TROP_VOLUMINEUX];
        yield 'RG-58 — PARTIAL' => [\UPLOAD_ERR_PARTIAL, ImportRefuse::FICHIER_MAL_RECU];
        yield 'RG-58 — NO_TMP_DIR' => [\UPLOAD_ERR_NO_TMP_DIR, ImportRefuse::FICHIER_MAL_RECU];
        yield 'RG-58 — CANT_WRITE' => [\UPLOAD_ERR_CANT_WRITE, ImportRefuse::FICHIER_MAL_RECU];
        yield 'RG-58 — EXTENSION' => [\UPLOAD_ERR_EXTENSION, ImportRefuse::FICHIER_MAL_RECU];
        yield 'RG-02 — aucune erreur, fichier valide' => [\UPLOAD_ERR_OK, null];
    }

    #[DataProvider('erreursDeReception')]
    #[TestDox('RG-20, RG-58 — Message selon l\'erreur de réception de PHP, sans texte anglais')]
    public function testRG58ErreurDeReception(int $erreur, ?string $attendu): void
    {
        $fichier = new UploadedFile(Classeur::operations(Jeu::operations()), 'export.xlsx', null, $erreur, true);

        self::assertSame($attendu, $this->controle()->refus($fichier));
    }

    #[TestDox('RG-02, RG-20 — Fichier non .xlsx, vide ou de plus de 2 Mo : premier défaut seul')]
    public function testRG02RG20Contenu(): void
    {
        $controle = $this->controle();

        self::assertSame(ImportRefuse::FICHIER_NON_RECONNU, $controle->refus(new UploadedFile(Classeur::fichierBrut("ID;Date\n", '.csv'), 'export.csv', null, \UPLOAD_ERR_OK, true)));
        self::assertSame(ImportRefuse::FICHIER_NON_RECONNU, $controle->refus(new UploadedFile(Classeur::fichierBrut('', '.xlsx'), 'vide.xlsx', null, \UPLOAD_ERR_OK, true)));
        self::assertSame(ImportRefuse::FICHIER_TROP_VOLUMINEUX, $controle->refus(new UploadedFile(Classeur::aLaTaille(Classeur::operations(Jeu::operations()), 3 * 1024 * 1024), 'gros.xlsx', null, \UPLOAD_ERR_OK, true)));
        self::assertSame(ImportRefuse::FICHIER_TROP_VOLUMINEUX, $controle->refus(new UploadedFile(Classeur::fichierBrut(str_repeat('x', 2_097_153), '.csv'), 'gros.csv', null, \UPLOAD_ERR_OK, true)), 'La taille passe avant le format.');
    }

    private function controle(): ControleFichier
    {
        return new ControleFichier(Validation::createValidator());
    }
}
