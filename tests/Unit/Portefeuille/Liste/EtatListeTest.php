<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Liste;

use App\Portefeuille\Liste\ColonneTri;
use App\Portefeuille\Liste\EtatListe;
use App\Portefeuille\Liste\SensTri;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class EtatListeTest extends TestCase
{
    /**
     * @param array<string, mixed>  $query
     * @param array<string, string> $parametres
     */
    #[DataProvider('adresses')]
    #[TestDox('RG-77 — Tri et recherche de l\'adresse : valeurs inconnues ou invalides ignorées sans message, recherche coupée à 100 caractères')]
    public function testRG77Adresse(array $query, ?ColonneTri $colonne, SensTri $sens, string $recherche, array $parametres): void
    {
        $etat = EtatListe::depuisRequete(new Request($query));

        self::assertSame($colonne, $etat->colonne);
        self::assertSame($sens, $etat->sens);
        self::assertSame($recherche, $etat->recherche);
        self::assertSame($parametres, $etat->parametres());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, ?ColonneTri, SensTri, string, array<string, string>}>
     */
    public static function adresses(): iterable
    {
        yield 'RG-77 — adresse sans paramètre : ordre par défaut' => [[], null, SensTri::Croissant, '', []];
        yield 'RG-77 — tri valide' => [['tri' => 'gain.desc'], ColonneTri::Gain, SensTri::Decroissant, '', ['tri' => 'gain.desc']];
        yield 'RG-77 — tri et recherche' => [['tri' => 'instrument.asc', 'q' => 'lvmh'], ColonneTri::Instrument, SensTri::Croissant, 'lvmh', ['tri' => 'instrument.asc', 'q' => 'lvmh']];
        yield 'RG-77 — colonne « Statut » (RG-110)' => [['tri' => 'statut.desc'], ColonneTri::Statut, SensTri::Decroissant, '', ['tri' => 'statut.desc']];
        yield 'RG-77 — colonnes ajoutées : rendement, durée, écart' => [['tri' => 'ecart.asc'], ColonneTri::EcartCw8, SensTri::Croissant, '', ['tri' => 'ecart.asc']];
        yield 'RG-77 — tri par « quantite », colonne disparue : ordre par défaut, sans message' => [['tri' => 'quantite.desc'], null, SensTri::Croissant, '', []];
        yield 'RG-77 — tri par « percu », colonne disparue : ordre par défaut, recherche conservée' => [['tri' => 'percu.asc', 'q' => 'lvmh'], null, SensTri::Croissant, 'lvmh', ['q' => 'lvmh']];
        yield 'RG-77 — colonne inexistante' => [['tri' => 'couleur.asc'], null, SensTri::Croissant, '', []];
        yield 'RG-77 — sens inconnu' => [['tri' => 'gain.haut'], null, SensTri::Croissant, '', []];
        yield 'RG-77 — sens absent' => [['tri' => 'gain'], null, SensTri::Croissant, '', []];
        yield 'RG-77 — trop de morceaux' => [['tri' => 'gain.asc.desc'], null, SensTri::Croissant, '', []];
        yield 'RG-77 — tri vide' => [['tri' => ''], null, SensTri::Croissant, '', []];
        yield 'RG-77 — tri en tableau' => [['tri' => ['gain.asc']], null, SensTri::Croissant, '', []];
        yield 'RG-77 — recherche en tableau' => [['q' => ['lvmh']], null, SensTri::Croissant, '', []];
        yield 'RG-77 — recherche de 101 caractères coupée à 100' => [['q' => str_repeat('é', 101)], null, SensTri::Croissant, str_repeat('é', 100), ['q' => str_repeat('é', 100)]];
        yield 'RG-77 — recherche en octets invalides ignorée' => [['q' => "\xff\xfe"], null, SensTri::Croissant, '', []];
        yield 'RG-77 — tri invalide, recherche conservée' => [['tri' => 'x', 'q' => 'sanofi'], null, SensTri::Croissant, 'sanofi', ['q' => 'sanofi']];
    }

    /**
     * @param array<string, string> $query
     */
    #[DataProvider('adressesAvecPeriode')]
    #[TestDox('RG-298 — La période suit le tri et la recherche, et reste quand on les retire')]
    public function testRG298Adresse(array $query): void
    {
        $etat = EtatListe::depuisRequete(new Request($query));
        $periode = array_diff_key($query, ['tri' => 0, 'q' => 0]);

        self::assertSame($query, $etat->parametres());
        self::assertSame(array_diff_key($query, ['tri' => 0]), $etat->sansTri()->parametres());
        self::assertSame(array_diff_key($query, ['q' => 0]), $etat->sansRecherche()->parametres());
        self::assertSame($periode, $etat->sansTri()->sansRecherche()->parametres());
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function adressesAvecPeriode(): iterable
    {
        yield 'RG-298 — raccourci' => [['tri' => 'gain.desc', 'q' => 'lvmh', 'periode' => '1an']];
        yield 'RG-298 — deux dates' => [['tri' => 'gain.desc', 'q' => 'lvmh', 'debut' => '2024-01-01', 'fin' => '2025-12-31']];
        yield 'RG-298 — saisie refusée gardée' => [['tri' => 'gain.desc', 'q' => 'lvmh', 'debut' => '2024-01-01', 'fin' => '']];
    }

    #[TestDox('RG-69 — Ordre suivant d\'un en-tête : premier sens, puis inverse sur la même colonne, premier sens sur une autre')]
    public function testRG69OrdreSuivant(): void
    {
        $defaut = new EtatListe();
        self::assertSame('instrument.asc', $defaut->ordreSuivant(ColonneTri::Instrument));
        self::assertSame('gain.desc', $defaut->ordreSuivant(ColonneTri::Gain));

        $parGain = new EtatListe(ColonneTri::Gain, SensTri::Decroissant);
        self::assertSame('gain.asc', $parGain->ordreSuivant(ColonneTri::Gain));
        self::assertSame('instrument.asc', $parGain->ordreSuivant(ColonneTri::Instrument));
        self::assertSame('valeur.desc', $parGain->ordreSuivant(ColonneTri::ValeurActuelle));
        self::assertSame('gain.desc', new EtatListe(ColonneTri::Gain, SensTri::Croissant)->ordreSuivant(ColonneTri::Gain));
    }

    #[TestDox('RG-72 — Sens de la colonne triée seulement ; aucun en-tête signalé dans l\'ordre par défaut')]
    public function testRG72SensDeLaColonne(): void
    {
        $defaut = new EtatListe();
        foreach (ColonneTri::cases() as $colonne) {
            self::assertNull($defaut->sensDe($colonne));
        }

        $parGain = new EtatListe(ColonneTri::Gain, SensTri::Decroissant);
        self::assertSame(SensTri::Decroissant, $parGain->sensDe(ColonneTri::Gain));
        self::assertNull($parGain->sensDe(ColonneTri::Instrument));
        self::assertSame('descending', SensTri::Decroissant->ariaSort());
        self::assertSame('ascending', SensTri::Croissant->ariaSort());
    }

    #[TestDox('RG-71 — Rétablir l\'ordre par défaut conserve la recherche ; effacer la recherche conserve le tri')]
    public function testRG71SansTriSansRecherche(): void
    {
        $etat = new EtatListe(ColonneTri::Gain, SensTri::Decroissant, 'lvmh');

        self::assertSame(['q' => 'lvmh'], $etat->sansTri()->parametres());
        self::assertSame(['tri' => 'gain.desc'], $etat->sansRecherche()->parametres());
    }
}
