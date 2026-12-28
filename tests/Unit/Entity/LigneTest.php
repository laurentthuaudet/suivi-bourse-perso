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

    /**
     * @param array{string, ?string} $actuel
     * @param array{string, ?string} $recu
     * @param array{string, ?string} $attendu
     */
    #[TestDox('RG-218 / RG-05 — Nom annoté par le courtier : retenu seulement faute de mieux, et son symbole avec lui')]
    #[DataProvider('nomsAnnotes')]
    public function testRG218NomAnnote(array $actuel, array $recu, string $date, array $attendu): void
    {
        $ligne = new Ligne('FR0000000001', $actuel[0], $actuel[1], new \DateTimeImmutable('2024-01-01'));

        $ligne->renseignerInstrument($recu[0], $recu[1], new \DateTimeImmutable($date));

        self::assertSame($attendu, [$ligne->instrument, $ligne->symbole]);
    }

    /**
     * @return iterable<string, array{array{string, ?string}, array{string, ?string}, string, array{string, ?string}}>
     */
    public static function nomsAnnotes(): iterable
    {
        yield 'annoté plus récent ignoré' => [['Alpha', 'ALP'], ['*Delisted Alpha', 'DEL'], '2025-01-01', ['Alpha', 'ALP']];
        yield 'deux étoiles' => [['Alpha', 'ALP'], ['**See Alpha', 'SEE'], '2025-01-01', ['Alpha', 'ALP']];
        yield 'symbole absent non complété' => [['Alpha', null], ['*Delisted Alpha', 'DEL'], '2025-01-01', ['Alpha', null]];
        yield 'sans étoile plus ancien, avec symbole' => [['*Delisted Alpha', 'DEL'], ['Alpha', 'ALP'], '2020-01-01', ['Alpha', 'ALP']];
        yield 'sans étoile plus ancien, sans symbole' => [['*Delisted Alpha', 'DEL'], ['Alpha', null], '2020-01-01', ['Alpha', 'DEL']];
        yield 'deux noms annotés, le plus récent' => [['*Delisted Alpha', 'DEL'], ['**See Alpha', 'SEE'], '2025-01-01', ['**See Alpha', 'SEE']];
        yield 'deux noms annotés, plus ancien ignoré' => [['*Delisted Alpha', 'DEL'], ['**See Alpha', 'SEE'], '2020-01-01', ['*Delisted Alpha', 'DEL']];
        yield 'étoile ailleurs qu\'au début' => [['Alpha', 'ALP'], ['Alpha *', 'NOUV'], '2025-01-01', ['Alpha *', 'NOUV']];
    }

    #[TestDox('RG-218 / RG-36 — Remplacement attendu, nom sans « * » : un nom annoté ne change rien et le remplacement reste attendu')]
    public function testRG218RemplacementResteAttendu(): void
    {
        $ligne = new Ligne('FR0000000001', 'Alpha', 'ALP', new \DateTimeImmutable('2024-01-01'));
        $ligne->remplacerInstrumentAuProchainImport();

        $ligne->renseignerInstrument('*Delisted Alpha', 'DEL', new \DateTimeImmutable('2025-01-01'));

        self::assertSame(['Alpha', 'ALP'], [$ligne->instrument, $ligne->symbole]);
        self::assertTrue($ligne->instrumentARemplacer());
    }

    #[TestDox('RG-218 / RG-36 / RG-39 — Remplacement attendu, nom annoté : remplacé par un nom annoté, puis par un nom sans « * » plus ancien')]
    public function testRG218RemplacementDUnNomAnnote(): void
    {
        $ligne = new Ligne('FR0000000001', '*Delisted Alpha', 'DEL', new \DateTimeImmutable('2024-01-01'));
        $ligne->remplacerInstrumentAuProchainImport();

        $ligne->renseignerInstrument('**See Alpha', null, new \DateTimeImmutable('2020-01-01'));

        self::assertSame(['**See Alpha', 'DEL'], [$ligne->instrument, $ligne->symbole]);
        self::assertFalse($ligne->instrumentARemplacer());

        $ligne->renseignerInstrument('Alpha', 'ALP', new \DateTimeImmutable('2010-01-01'));

        self::assertSame(['Alpha', 'ALP'], [$ligne->instrument, $ligne->symbole]);
    }
}
