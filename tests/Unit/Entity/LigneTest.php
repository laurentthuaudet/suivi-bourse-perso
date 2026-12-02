<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Ligne;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class LigneTest extends TestCase
{
    #[TestDox('RG-36 — Une ligne neuve n\'est pas à remplacer ; après une suppression, elle l\'est')]
    public function testRG36InstrumentARemplacer(): void
    {
        $ligne = new Ligne('FR0000120578', 'Sanofi', 'SAN:xpar', new \DateTimeImmutable('2024-03-01'));
        self::assertFalse($ligne->instrumentARemplacer());

        $ligne->remplacerInstrumentAuProchainImport();

        self::assertTrue($ligne->instrumentARemplacer());
        self::assertSame(['Sanofi', 'SAN:xpar'], [$ligne->instrument, $ligne->symbole]);
    }

    #[TestDox('RG-36 — Suppressions successives : sans effet supplémentaire')]
    public function testRG36AppelsSuccessifs(): void
    {
        $ligne = new Ligne('FR0000120578', 'Sanofi', 'SAN:xpar', new \DateTimeImmutable('2024-03-01'));

        $ligne->remplacerInstrumentAuProchainImport();
        $ligne->remplacerInstrumentAuProchainImport();

        self::assertTrue($ligne->instrumentARemplacer());
        self::assertSame(['Sanofi', 'SAN:xpar'], [$ligne->instrument, $ligne->symbole]);
    }

    #[TestDox('RG-36 — Une opération, même très ancienne, remplace le nom et efface le marqueur')]
    public function testRG36PremiereOperationRemplace(): void
    {
        $ligne = new Ligne('FR0000120578', 'Sanofi X', 'SANX:xpar', new \DateTimeImmutable('2024-03-01'));
        $ligne->remplacerInstrumentAuProchainImport();

        $ligne->renseignerInstrument('Sanofi', 'SAN:xpar', new \DateTimeImmutable('1990-01-01'));

        self::assertFalse($ligne->instrumentARemplacer());
        self::assertSame(['Sanofi', 'SAN:xpar'], [$ligne->instrument, $ligne->symbole]);
    }

    /**
     * @param array{string, ?string} $attendu
     */
    #[TestDox('RG-40 — Opération plus ancienne : sans effet ; de même date ou plus récente : remplace le nom, et le symbole s\'il y en a un')]
    #[DataProvider('operationsSuivantes')]
    public function testRG40Comparaison(string $date, ?string $symbole, array $attendu): void
    {
        $ligne = new Ligne('FR0000120578', 'Nom', 'SYM', new \DateTimeImmutable('2022-01-01'));

        $ligne->renseignerInstrument('Nouveau', $symbole, new \DateTimeImmutable($date));

        self::assertSame($attendu, [$ligne->instrument, $ligne->symbole]);
    }

    /**
     * @return iterable<string, array{string, ?string, array{string, ?string}}>
     */
    public static function operationsSuivantes(): iterable
    {
        yield 'RG-40 — plus ancienne' => ['2021-12-31', 'NOUV', ['Nom', 'SYM']];
        yield 'RG-40 — même date' => ['2022-01-01', 'NOUV', ['Nouveau', 'NOUV']];
        yield 'RG-40 — plus récente' => ['2023-01-01', 'NOUV', ['Nouveau', 'NOUV']];
        yield 'RG-40 — plus récente sans symbole' => ['2023-01-01', null, ['Nouveau', 'SYM']];
    }
}
