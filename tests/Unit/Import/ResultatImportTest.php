<?php

declare(strict_types=1);

namespace App\Tests\Unit\Import;

use App\Import\ResultatImport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ResultatImportTest extends TestCase
{
    /**
     * @return iterable<string, array{ResultatImport, string}>
     */
    public static function cas(): iterable
    {
        yield 'RG-01 — un fichier : message de toujours' => [new ResultatImport(9, 0), '9 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'];
        yield 'RG-57 — deux fichiers jamais importés' => [new ResultatImport(12, 0, 2), '2 fichiers importés : 12 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'];
        yield 'RG-57 — toutes les opérations déjà présentes' => [new ResultatImport(0, 18, 2), '2 fichiers importés : 0 opération(s) importée(s), 18 déjà présente(s) ignorée(s).'];
        yield 'RG-57 — quinze fichiers' => [new ResultatImport(3, 7, 15), '15 fichiers importés : 3 opération(s) importée(s), 7 déjà présente(s) ignorée(s).'];
    }

    #[DataProvider('cas')]
    #[TestDox('RG-01, RG-57 — Message de succès d\'un envoi')]
    public function testMessage(ResultatImport $resultat, string $attendu): void
    {
        self::assertSame($attendu, $resultat->message());
    }
}
