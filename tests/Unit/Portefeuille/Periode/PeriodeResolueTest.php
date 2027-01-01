<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Periode;

use App\Portefeuille\Periode\ChoixPeriode;
use App\Portefeuille\Periode\PeriodeResolue;
use App\Portefeuille\Periode\Raccourci;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Résolution de la période (RG-275 à RG-279, RG-298) : première opération le 05/01/2021, aujourd'hui le 01/12/2026, sauf mention.
 */
final class PeriodeResolueTest extends TestCase
{
    private const string PREMIERE = '2021-01-05';
    private const string AUJOURD_HUI = '2026-12-01 12:00';

    #[TestDox('RG-275 — Deux dates saisies : période choisie et champs remplis avec elle (scénario)')]
    public function testRG275PeriodeChoisie(): void
    {
        $resolue = self::resoudre(['debut' => '2024-01-01', 'fin' => '2025-12-31']);

        self::assertSame(['2024-01-01', '2025-12-31', false], self::bornes($resolue));
        self::assertSame(['2024-01-01', '2025-12-31', null, null, null], self::champs($resolue));
    }

    /**
     * @param array<string, string>            $parametres
     * @param list<string>                     $proposes
     * @param array{string, string, bool}|null $bornes
     */
    #[DataProvider('raccourcis')]
    #[TestDox('RG-276 — Raccourcis')]
    public function testRG276Raccourcis(string $premiere, string $aujourdhui, array $parametres, array $proposes, ?array $bornes, ?Raccourci $signale): void
    {
        $resolue = self::resoudre($parametres, $premiere, $aujourdhui);

        self::assertSame($proposes, array_map(static fn (Raccourci $r): string => $r->value, $resolue->raccourcisProposes));
        self::assertSame($bornes, self::bornes($resolue));
        self::assertSame($signale, $resolue->raccourciSignale);
    }

    /**
     * @return iterable<string, array{string, string, array<string, string>, list<string>, array{string, string, bool}|null, Raccourci|null}>
     */
    public static function raccourcis(): iterable
    {
        $tous = ['annee', '1an', '3ans'];
        yield 'scénario : un an' => [self::PREMIERE, self::AUJOURD_HUI, ['periode' => '1an'], $tous, ['2025-12-01', '2026-12-01', true], Raccourci::UnAn];
        yield 'scénario : première opération récente' => ['2025-03-15', self::AUJOURD_HUI, [], ['annee', '1an'], null, null];
        yield 'CL-4 : le 1er janvier, période d\'un jour' => [self::PREMIERE, '2027-01-01 08:00', ['periode' => 'annee'], $tous, ['2027-01-01', '2027-01-01', true], Raccourci::CetteAnnee];
        yield 'CL-5 : 29 février, un an' => [self::PREMIERE, '2028-02-29 08:00', ['periode' => '1an'], $tous, ['2027-02-28', '2028-02-29', true], Raccourci::UnAn];
        yield 'CL-5 : 29 février, trois ans' => [self::PREMIERE, '2028-02-29 08:00', ['periode' => '3ans'], $tous, ['2025-02-28', '2028-02-29', true], Raccourci::TroisAns];
        yield 'CL-6 : début égal à la première opération, non proposé' => ['2025-12-01', self::AUJOURD_HUI, [], ['annee'], null, null];
        yield 'CL-6 : la veille du début, proposé' => ['2025-11-30', self::AUJOURD_HUI, [], ['annee', '1an'], null, null];
        yield 'CL-7 : première opération aujourd\'hui' => ['2026-12-01', self::AUJOURD_HUI, [], [], null, null];
        yield 'CL-8 : dates identiques à celles d\'un raccourci' => [self::PREMIERE, self::AUJOURD_HUI, ['debut' => '2023-12-01', 'fin' => '2026-12-01'], $tous, ['2023-12-01', '2026-12-01', true], Raccourci::TroisAns];
        yield 'dates qui ne sont pas celles d\'un raccourci' => [self::PREMIERE, self::AUJOURD_HUI, ['debut' => '2025-12-01', 'fin' => '2026-11-30'], $tous, ['2025-12-01', '2026-11-30', false], null];
    }

    /**
     * @param array{string, string, bool}|null $bornes
     */
    #[DataProvider('toutLHistorique')]
    #[TestDox('RG-277 — Dates de tout l\'historique : « Depuis le début »')]
    public function testRG277DatesDeToutLHistorique(string $debut, string $fin, ?array $bornes): void
    {
        $resolue = self::resoudre(['debut' => $debut, 'fin' => $fin]);

        self::assertSame($bornes, self::bornes($resolue));
        self::assertSame([null, null], [$resolue->erreurDebut, $resolue->erreurFin]);
    }

    /**
     * @return iterable<string, array{string, string, array{string, string, bool}|null}>
     */
    public static function toutLHistorique(): iterable
    {
        yield 'CL-9 : de la première opération à aujourd\'hui' => [self::PREMIERE, '2026-12-01', null];
        yield 'CL-11 : fin hier, période choisie' => [self::PREMIERE, '2026-11-30', [self::PREMIERE, '2026-11-30', false]];
    }

    #[DataProvider('datesAcceptees')]
    #[TestDox('RG-278 — Dates acceptées, « aujourd\'hui » à l\'heure de Paris')]
    public function testRG278DatesAcceptees(string $instantUtc, string $debut, string $fin, ?string $erreurDebut, ?string $erreurFin): void
    {
        $paris = new \DateTimeImmutable($instantUtc, new \DateTimeZone('UTC'))->setTimezone(new \DateTimeZone('Europe/Paris'));
        $resolue = PeriodeResolue::resoudre(ChoixPeriode::depuisParametres(['debut' => $debut, 'fin' => $fin]), $paris, new \DateTimeImmutable(self::PREMIERE));

        self::assertSame([$erreurDebut, $erreurFin], [$resolue->erreurDebut, $resolue->erreurFin]);
        self::assertSame(null === $erreurDebut && null === $erreurFin, null !== $resolue->periode);
    }

    /**
     * @return iterable<string, array{string, string, string, string|null, string|null}>
     */
    public static function datesAcceptees(): iterable
    {
        $future = 'La date de fin doit être au plus tard aujourd\'hui. Les chiffres sont affichés depuis le début.';
        $inversees = 'La date de début doit être au plus tard la date de fin. Les chiffres sont affichés depuis le début.';
        yield 'scénario : début le jour de la première opération' => ['2026-12-01 10:00', self::PREMIERE, '2025-12-31', null, null];
        yield 'CL-14 : fin aujourd\'hui' => ['2026-12-01 10:00', '2025-01-01', '2026-12-01', null, null];
        yield 'CL-14 : fin demain' => ['2026-12-01 10:00', '2025-01-01', '2026-12-02', null, $future];
        yield 'CL-14 : 00:30 à Paris l\'hiver, la veille en UTC' => ['2026-11-30 23:30', '2025-01-01', '2026-12-01', null, null];
        yield 'CL-14 : 00:30 à Paris l\'été, la veille en UTC' => ['2026-06-30 22:30', '2025-01-01', '2026-07-01', null, null];
        yield 'CL-15 : début égal à la fin' => ['2026-12-01 10:00', '2025-03-03', '2025-03-03', null, null];
        yield 'CL-15 : début le lendemain de la fin' => ['2026-12-01 10:00', '2025-03-04', '2025-03-03', $inversees, null];
    }

    /**
     * @param array{string, string} $champs
     */
    #[DataProvider('messages')]
    #[TestDox('RG-279 — Période refusée : messages et champs gardés')]
    public function testRG279Messages(string $debut, string $fin, ?string $erreurDebut, ?string $erreurFin, array $champs): void
    {
        $resolue = self::resoudre(['debut' => $debut, 'fin' => $fin]);

        self::assertNull($resolue->periode);
        self::assertNull($resolue->raccourciSignale);
        self::assertSame([...$champs, $erreurDebut, $erreurFin], [$resolue->champDebut, $resolue->champFin, $resolue->erreurDebut, $resolue->erreurFin]);
    }

    /**
     * @return iterable<string, array{string, string, string|null, string|null, array{string, string}}>
     */
    public static function messages(): iterable
    {
        $suite = ' Les chiffres sont affichés depuis le début.';
        $debut = 'Saisissez une date de début valide.';
        $fin = 'Saisissez une date de fin valide.';
        $ancien = 'La date de début doit être au plus tôt le 05/01/2021, date de votre première opération.';
        yield 'scénario : début trop ancien' => ['2020-01-01', '2025-12-31', $ancien.$suite, null, ['2020-01-01', '2025-12-31']];
        yield 'CL-16 : début vide' => ['', '2025-12-31', $debut.$suite, null, ['', '2025-12-31']];
        yield 'CL-16 : fin vide' => ['2025-01-01', '', null, $fin.$suite, ['2025-01-01', '']];
        yield 'CL-16 : 31 février' => ['2025-02-31', '2025-12-31', $debut.$suite, null, ['', '2025-12-31']];
        yield 'CL-16 : écrit à la française' => ['31/02/2025', '2025-12-31', $debut.$suite, null, ['', '2025-12-31']];
        yield 'CL-16 : texte quelconque' => ['2025-01-01', 'demain', null, $fin.$suite, ['2025-01-01', '']];
        yield 'CL-17 : deux dates fausses, la suite une seule fois' => ['x', 'y', $debut.$suite, $fin, ['', '']];
        yield 'CL-18 : trop ancien et après la fin' => ['2020-06-01', '2020-01-01', $ancien.$suite, null, ['2020-06-01', '2020-01-01']];
        yield 'fin future' => ['2025-01-01', '2027-01-01', null, 'La date de fin doit être au plus tard aujourd\'hui.'.$suite, ['2025-01-01', '2027-01-01']];
    }

    #[TestDox('RG-279 — Début trop ancien après la suppression d\'un import : date de la nouvelle première opération (scénario)')]
    public function testRG279ImportSupprime(): void
    {
        $resolue = self::resoudre(['debut' => '2024-03-01', 'fin' => '2025-12-31'], '2024-06-15');

        self::assertSame('La date de début doit être au plus tôt le 15/06/2024, date de votre première opération. Les chiffres sont affichés depuis le début.', $resolue->erreurDebut);
        self::assertNull($resolue->periode);
    }

    /**
     * @param array<array-key, mixed>          $parametres
     * @param array<string, string>            $adresse    paramètres réécrits
     * @param array{string, string, bool}|null $bornes
     */
    #[DataProvider('adresses')]
    #[TestDox('RG-279 — Paramètres de l\'adresse')]
    public function testRG279ParametresDAdresse(array $parametres, array $adresse, ?array $bornes, bool $erreur): void
    {
        $choix = ChoixPeriode::depuisParametres($parametres);
        $resolue = self::resoudre($parametres, '2025-03-15');

        self::assertSame($adresse, $choix->parametres());
        self::assertSame($bornes, self::bornes($resolue));
        self::assertSame($erreur, null !== $resolue->erreurDebut || null !== $resolue->erreurFin);
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, array<string, string>, array{string, string, bool}|null, bool}>
     */
    public static function adresses(): iterable
    {
        yield 'sans paramètre' => [[], [], null, false];
        yield 'CL-20 : début seul' => [['debut' => '2025-06-01'], ['debut' => '2025-06-01', 'fin' => ''], null, true];
        yield 'CL-20 : fin seule' => [['fin' => '2025-06-01'], ['debut' => '', 'fin' => '2025-06-01'], null, true];
        yield 'CL-21 : raccourci inconnu' => [['periode' => '10ans'], [], null, false];
        yield 'CL-21 : raccourci inconnu et dates : abandonnés' => [['periode' => '10ans', 'debut' => '2025-06-01', 'fin' => '2025-07-01'], [], null, false];
        yield 'CL-21 : raccourci qui n\'est plus proposé' => [['periode' => '3ans'], ['periode' => '3ans'], null, false];
        yield 'CL-22 : le raccourci l\'emporte sur les dates' => [['periode' => '1an', 'debut' => '2025-06-01', 'fin' => 'x'], ['periode' => '1an'], ['2025-12-01', '2026-12-01', true], false];
        yield 'raccourci en tableau' => [['periode' => ['1an']], [], null, false];
        yield 'date en tableau : vide' => [['debut' => ['x'], 'fin' => '2025-07-01'], ['debut' => '', 'fin' => '2025-07-01'], null, true];
        yield 'date mal encodée : vide' => [['debut' => "\xff", 'fin' => '2025-07-01'], ['debut' => '', 'fin' => '2025-07-01'], null, true];
        yield 'date tronquée à 10 caractères' => [['debut' => '2025-06-01zzzz', 'fin' => '2025-07-01'], ['debut' => '2025-06-01', 'fin' => '2025-07-01'], ['2025-06-01', '2025-07-01', false], false];
    }

    #[TestDox('RG-298 — Un raccourci suit la date du jour, des dates saisies ne changent pas (CL-102)')]
    public function testRG298RaccourciSuitLeJour(): void
    {
        $raccourci = ['periode' => '1an'];
        $dates = ['debut' => '2025-12-01', 'fin' => '2026-12-01'];

        self::assertSame(['2025-12-02', '2026-12-02', true], self::bornes(self::resoudre($raccourci, self::PREMIERE, '2026-12-02 09:00')));
        self::assertSame(['2025-12-01', '2026-12-01', false], self::bornes(self::resoudre($dates, self::PREMIERE, '2026-12-02 09:00')));
    }

    /**
     * @param array<array-key, mixed> $parametres
     */
    private static function resoudre(array $parametres, string $premiere = self::PREMIERE, string $aujourdhui = self::AUJOURD_HUI): PeriodeResolue
    {
        return PeriodeResolue::resoudre(
            ChoixPeriode::depuisParametres($parametres),
            new \DateTimeImmutable($aujourdhui, new \DateTimeZone('Europe/Paris')),
            new \DateTimeImmutable($premiere),
        );
    }

    /**
     * @return array{string, string, bool}|null
     */
    private static function bornes(PeriodeResolue $resolue): ?array
    {
        $periode = $resolue->periode;

        return null === $periode ? null : [$periode->debut->format('Y-m-d'), $periode->fin->format('Y-m-d'), $periode->finitAujourdhui];
    }

    /**
     * @return array{string, string, string|null, string|null, Raccourci|null}
     */
    private static function champs(PeriodeResolue $resolue): array
    {
        return [$resolue->champDebut, $resolue->champFin, $resolue->erreurDebut, $resolue->erreurFin, $resolue->raccourciSignale];
    }
}
