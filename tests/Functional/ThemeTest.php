<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Choix du thème (RG-91, RG-92) : ce qui se vérifie dans le HTML. Le comportement (application du choix, mémoire du navigateur,
 * absence d'éclair, contrastes) est prouvé dans un vrai Chrome (tests/Navigateur/ThemeTest).
 */
final class ThemeTest extends TestFonctionnel
{
    #[TestDox('RG-91 — Champ « Thème » (libellé, « Comme l\'appareil », « Clair », « Sombre » dans cet ordre, masqué sans script) sur la liste, « Imports », le panneau, les trois pages de secours de boîte et la page d\'un message (RG-37)')]
    #[DataProvider('pages')]
    public function testRG91ChampThemeDansEnTete(string $page): void
    {
        $crawler = $this->ouvrir($page);

        self::assertCount(1, $crawler->filter('#menu-lateral .theme'), 'Le champ est dans le menu latéral.');
        self::assertSame('Thème', $crawler->filter('label[for="theme"]')->text());
        self::assertCount(1, $crawler->filter('select#theme'));
        self::assertSame(
            ['Comme l\'appareil', 'Clair', 'Sombre'],
            $crawler->filter('select#theme option')->each(static fn (Crawler $o): string => $o->text()),
        );
        self::assertSame(['', 'clair', 'sombre'], $crawler->filter('select#theme option')->each(static fn (Crawler $o): ?string => $o->attr('value')));
        self::assertNotNull($crawler->filter('.theme')->attr('hidden'), 'Masqué tant qu\'aucun script ne le révèle (RG-92).');
        self::assertCount(1, $crawler->filter('#menu-lateral nav ~ .theme'), 'Au bas du menu latéral, sous le menu commun.');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function pages(): iterable
    {
        yield 'RG-91 — liste des lignes' => ['/'];
        yield 'RG-91 — page « Imports »' => ['/imports'];
        yield 'RG-91 — panneau d\'une ligne (page de secours, RG-82)' => ['/ligne/{ligne}'];
        yield 'RG-91 — page de secours de la suppression (RG-43)' => ['/imports/{import}/suppression'];
        yield 'RG-91 — page de secours de l\'import (RG-43)' => ['/import'];
        yield 'RG-91 — page de secours du ratio (RG-43)' => ['/ligne/{ligne}/division/{division}'];
        yield 'RG-91 — page d\'un message à la place de la page demandée (RG-37)' => ['/ligne/999999'];
    }

    #[TestDox('RG-91 — Champ « Thème » absent de la boîte de dialogue commune, du panneau d\'une ligne et du contenu d\'une boîte')]
    #[DataProvider('pages')]
    public function testRG91ChampAbsentDesBoitesEtDuPanneau(string $page): void
    {
        $crawler = $this->ouvrir($page);

        self::assertCount(1, $crawler->filter('select#theme'), 'Un seul champ « Thème » par page, dans le menu latéral.');
        self::assertCount(1, $crawler->filter('.theme'));
        self::assertCount(0, $crawler->filter('dialog select, dialog .theme, dialog label[for="theme"], turbo-frame select, turbo-frame .theme'));
    }

    #[TestDox('RG-92 — Aucune donnée enregistrée par l\'application pour le thème : ni cookie, ni champ de formulaire, ni lien ajouté')]
    #[DataProvider('pages')]
    public function testRG92AucuneDonneeEnregistree(string $page): void
    {
        $crawler = $this->ouvrir($page);

        foreach ($this->client->getCookieJar()->all() as $cookie) {
            self::assertStringNotContainsStringIgnoringCase('theme', $cookie->getName(), 'Aucun cookie du thème.');
        }
        self::assertStringNotContainsStringIgnoringCase('theme', (string) $this->client->getResponse()->headers->get('Set-Cookie'));
        self::assertCount(0, $crawler->filter('form select#theme, form [name="theme"]'), 'Le champ n\'est dans aucun formulaire : rien n\'est envoyé au serveur.');
    }

    #[TestDox('RG-92 — Le script du thème précède la feuille de style et le chargement des scripts de l\'application dans le <head> de chaque type de page')]
    #[DataProvider('pages')]
    public function testRG92ScriptAntiEclairAvantLaFeuilleDeStyle(string $page): void
    {
        $this->ouvrir($page);
        $html = $this->client->getResponse()->getContent();
        self::assertIsString($html);
        $tete = substr($html, 0, (int) strpos($html, '</head>'));

        $script = strpos($tete, "localStorage.getItem('theme')");
        $feuille = strpos($tete, 'rel="stylesheet"');
        $importmap = strpos($tete, 'type="importmap"');
        self::assertNotFalse($script, 'Le script est dans le <head>.');
        self::assertNotFalse($feuille);
        self::assertNotFalse($importmap);
        self::assertLessThan($feuille, $script, 'Avant la feuille de style.');
        self::assertLessThan($importmap, $script, 'Avant les scripts de l\'application.');
        self::assertStringNotContainsString('defer', substr($tete, $script - 20, 20), 'Script synchrone.');
    }

    private function ouvrir(string $page): Crawler
    {
        $import = null;
        $ligne = $this->ligneAvecDivision($import);
        $chemin = str_replace(['{ligne}', '{import}', '{division}'], [(string) $ligne->getId(), (string) $import, (string) $this->identifiantDeLaDivision()], $page);

        $crawler = $this->client->request('GET', $chemin);
        if ($this->client->getResponse()->isRedirect()) {
            $crawler = $this->client->followRedirect();
        }
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    private function ligneAvecDivision(?int &$import): Ligne
    {
        $ligne = F::ligne('Action à diviser', 'FR0000000002', '95', '2026-11-30');
        $nouvelImport = self::nouvelImport();
        $enregistree = $this->enregistrer($ligne, [
            F::achat($ligne, '2023-01-10', '5', '-500', $nouvelImport),
            F::division($ligne, '2024-06-10', null, $nouvelImport),
        ]);
        $import = $nouvelImport->getId();

        return $enregistree;
    }

    private function identifiantDeLaDivision(): int
    {
        $id = $this->entityManager()->getConnection()->fetchOne("SELECT id FROM operation WHERE type = 'division' LIMIT 1");
        self::assertIsInt($id);

        return $id;
    }
}
