<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Menu latéral (RG-161 à RG-165) : ce qui se vérifie dans le HTML (structure, boutons, scripts d'amorçage). Le comportement
 * (glissement, fenêtre large ou étroite, état retenu, animations) est prouvé dans un vrai Chrome (tests/Navigateur/MenuLateralTest).
 */
final class MenuLateralTest extends TestFonctionnel
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function pages(): iterable
    {
        yield 'liste des lignes' => ['/'];
        yield 'portefeuille actuel' => ['/portefeuille'];
        yield 'objectifs de cours' => ['/objectifs'];
        yield 'imports' => ['/imports'];
        yield 'page de secours de l\'import (RG-43)' => ['/import'];
        yield 'page d\'un message à la place de la page demandée (RG-37)' => ['/ligne/999999'];
    }

    #[TestDox('RG-65 / RG-161 — Menu latéral : « Portefeuille », bouton, quatre liens dans l\'ordre, champ « Thème » au bas, plus de bande en haut de page')]
    #[DataProvider('pages')]
    public function testRG161StructureDuMenuLateral(string $page): void
    {
        $crawler = $this->ouvrir($page);
        $menu = $crawler->filter('#menu-lateral');

        self::assertCount(1, $menu);
        self::assertCount(0, $crawler->filter('header.entete'));
        self::assertSame('Portefeuille', $menu->filter('.marque')->text());
        self::assertSame('Menu', $menu->filter('nav')->attr('aria-label'));
        self::assertSame(['Lignes', 'Portefeuille actuel', 'Objectifs de cours', 'Imports'], $menu->filter('nav a')->each(static fn ($a): string => $a->text()));
        self::assertCount(1, $menu->filter('nav ~ .theme'));
    }

    #[TestDox('RG-161 — Bouton « Afficher le menu » avant le contenu de la page, « Masquer le menu » en tête du menu, avec leur état ouvert ou fermé annoncé')]
    #[DataProvider('pages')]
    public function testRG161Boutons(string $page): void
    {
        $crawler = $this->ouvrir($page);

        $ouvreur = $crawler->filter('.menu-racine > button.menu-bouton-page');
        self::assertCount(1, $ouvreur);
        self::assertSame('Afficher le menu', $ouvreur->attr('aria-label'));
        self::assertSame('Afficher le menu', $ouvreur->attr('title'));
        self::assertSame('false', $ouvreur->attr('aria-expanded'));
        $fermeur = $crawler->filter('#menu-lateral .menu-tete button.menu-bouton-menu');
        self::assertCount(1, $fermeur);
        self::assertSame('Masquer le menu', $fermeur->attr('aria-label'));
        self::assertSame('true', $fermeur->attr('aria-expanded'));
        self::assertSame('', trim($ouvreur->text()), 'Aucun texte visible : trois traits.');
        // Le menu précède le contenu de la page : le bouton est le premier élément du corps.
        self::assertSame('menu-racine', $crawler->filter('body > *')->first()->attr('class'));
    }

    #[TestDox('RG-161 — Sans script : le menu est dans la page sans attribut d\'état ni bouton affiché (la feuille de style ne montre les boutons qu\'avec data-menu)')]
    public function testRG161SansScriptMenuAfficheSansBouton(): void
    {
        $crawler = $this->client->request('GET', '/');
        $css = (string) file_get_contents(\dirname(__DIR__, 2).'/assets/styles/app.css');

        self::assertNull($crawler->filter('html')->attr('data-menu'), 'L\'état est posé par un script, jamais par le serveur.');
        self::assertNull($crawler->filter('#menu-lateral')->attr('hidden'));
        self::assertMatchesRegularExpression('/\.menu-bouton\s*\{\s*display:\s*none;/', $css);
        self::assertStringContainsString('html[data-menu] .menu-bouton-menu', $css);
        self::assertNotNull($crawler->filter('.theme')->attr('hidden'), 'Champ « Thème » masqué sans script (RG-92).');
    }

    #[TestDox('RG-164 — Le script d\'amorçage précède la feuille de style et les scripts de l\'application, et ne stocke que localStorage (rien côté serveur)')]
    #[DataProvider('pages')]
    public function testRG164ScriptAvantLaFeuilleDeStyle(string $page): void
    {
        $this->ouvrir($page);
        $html = $this->client->getResponse()->getContent();
        self::assertIsString($html);
        $tete = substr($html, 0, (int) strpos($html, '</head>'));

        $script = strpos($tete, "localStorage.getItem('menu')");
        self::assertNotFalse($script);
        self::assertLessThan((int) strpos($tete, 'rel="stylesheet"'), $script);
        self::assertLessThan((int) strpos($tete, 'type="importmap"'), $script);
        self::assertStringContainsString('(min-width: 1024px)', $tete, 'Seuil de fenêtre large : 1024 pixels inclus (RG-162).');
        self::assertCount(0, $this->client->getCookieJar()->all(), 'Aucun cookie.');
    }

    private function ouvrir(string $page): Crawler
    {
        $crawler = $this->client->request('GET', $page);
        if ($this->client->getResponse()->isRedirect()) {
            $crawler = $this->client->followRedirect();
        }
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    #[TestDox('RG-165 — La feuille de style supprime transitions et glissement sous prefers-reduced-motion, et le menu glisse en 200 ms')]
    public function testRG165AnimationsReduites(): void
    {
        $css = (string) file_get_contents(\dirname(__DIR__, 2).'/assets/styles/app.css');

        self::assertMatchesRegularExpression('/@media \(prefers-reduced-motion: reduce\)\s*\{[^}]*html,[^}]*\.menu-lateral\s*\{\s*transition: none !important;/s', $css);
        self::assertStringContainsString('transition: transform .2s ease', $css);
    }
}
