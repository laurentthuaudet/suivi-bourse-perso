<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Double\CoursEnMemoire;
use App\Tests\Double\TauxChangeEnMemoire;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\JeuDEssai as Jeu;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

final class ParcoursCompletTest extends TestFonctionnel
{
    #[TestDox('RG-01 à RG-26 — Import des deux exports, saisie du ratio, actualisation des cours, liste et historique')]
    public function testParcoursComplet(): void
    {
        $crawler = $this->importer(Classeur::operations(Jeu::operations()));
        self::assertSame(['9 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($crawler));

        $crawler = $this->importer(Classeur::titres(Jeu::titres()));
        self::assertSame(['2 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame('7 (division à renseigner)', self::cellule($crawler, Jeu::NVIDIA, 'quantite'));
        self::assertSame('—', $crawler->filter('#chiffre-performance dd')->first()->text());

        $historique = $this->client->click($crawler->selectLink('NVIDIA Corp.')->link());
        $boite = $this->client->submit($historique->selectButton('Saisir le ratio')->form(), []);
        $formulaire = $boite->selectButton('Enregistrer')->form();
        $formulaire[$formulaire->getName().'[ratio]'] = '10';
        $this->client->submit($formulaire);
        $historique = $this->client->followRedirect();
        self::assertSame(['Ratio de division enregistré.'], self::messages($historique));
        self::assertSame('Division d\'actions (ratio 10)', $historique->filter('td.type .libelle')->eq(1)->text());

        CoursEnMemoire::definir(Jeu::AIR_LIQUIDE, '170', 'EUR', '2026-11-30');
        CoursEnMemoire::definir(Jeu::NVIDIA, '180', 'USD', '2026-11-30');
        CoursEnMemoire::definir(Jeu::LVMH, '700', 'EUR', '2026-11-30');
        TauxChangeEnMemoire::publier('USD', '2026-11-30', '1.11111111');
        $crawler = $this->actualiserLesCours();

        self::assertSame(['Cours actualisés : 3 sur 3.'], self::messages($crawler));
        self::assertSame('52', self::cellule($crawler, Jeu::NVIDIA, 'quantite'));
        self::assertSame('8 424,00 €', self::cellule($crawler, Jeu::NVIDIA, 'valeur-actuelle'));
        self::assertSame('Soldée', self::cellule($crawler, Jeu::SANOFI, 'statut'));
        self::assertSame('2 400,00 €', self::cellule($crawler, Jeu::SANOFI, 'total-investi'));
        self::assertSame('2 797,30 €', self::cellule($crawler, Jeu::SANOFI, 'total-percu'));
        self::assertSame('7', self::cellule($crawler, Jeu::AIR_LIQUIDE, 'quantite'));
        self::assertSame('1 190,00 €', self::cellule($crawler, Jeu::AIR_LIQUIDE, 'valeur-actuelle'));
        self::assertMatchesRegularExpression('/^-?[\d ]+,\d{2} %$/', $crawler->filter('#chiffre-performance dd')->first()->text());
        self::assertSame('11 014,00 €', $crawler->filter('#chiffre-valeur-actuelle dd')->text());

        $lignes = $crawler->filter('tr.ligne')->each(static fn (Crawler $tr): array => [$tr->filter('.statut')->text(), $tr->filter('td.performance')->text()]);
        $statuts = array_column($lignes, 0);
        $soldeesApres = $statuts;
        usort($soldeesApres, static fn (string $a, string $b): int => ('Soldée' === $a) <=> ('Soldée' === $b));
        self::assertSame($soldeesApres, $statuts, 'RG-26 : lignes détenues avant lignes soldées.');

        foreach (['Détenue', 'Soldée'] as $statut) {
            $performances = array_column(array_filter($lignes, static fn (array $l): bool => $statut === $l[0]), 1);
            $valeurs = array_map(static fn (string $p): float => (float) str_replace([' ', ',', '%'], ['', '.', ''], $p), $performances);
            $tries = $valeurs;
            rsort($tries);
            self::assertSame($tries, $valeurs, 'RG-26 : performances décroissantes dans le groupe '.$statut.'.');
        }
    }
}
