<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Présentation commune (RG-65 à RG-68) : ce qui se vérifie dans le HTML. Le rendu (360 px, thème sombre, contrastes)
 * est prouvé dans un vrai Chrome (tests/Navigateur/PresentationTest).
 */
final class PresentationTest extends TestFonctionnel
{
    #[TestDox('RG-65 — Menu « Lignes » / « Portefeuille actuel » / « Objectifs de cours » / « Imports » sur la liste, le panneau, la page « Portefeuille actuel », la page « Objectifs de cours » et la page « Imports », avec la page en cours signalée (panneau : « Lignes »)')]
    #[DataProvider('pages')]
    public function testRG65MenuEtPageEnCours(string $page, ?string $courante): void
    {
        $ligne = $this->sanofi();
        $chemin = str_replace(['{ligne}', '{import}'], [(string) $ligne->getId(), (string) $this->dernierImport()->getId()], $page);

        $crawler = $this->client->request('GET', $chemin);

        self::assertResponseIsSuccessful();
        self::assertSame(['Lignes', 'Portefeuille actuel', 'Objectifs de cours', 'Imports'], $crawler->filter('#menu-lateral nav a')->each(static fn (Crawler $a): string => $a->text()));
        self::assertSame('/', $crawler->filter('#menu-lignes')->attr('href'));
        self::assertSame('/portefeuille', $crawler->filter('#menu-portefeuille')->attr('href'));
        self::assertSame('/objectifs', $crawler->filter('#menu-objectifs')->attr('href'));
        self::assertSame('/imports', $crawler->filter('#menu-imports')->attr('href'));
        self::assertSame(
            null === $courante ? [] : [$courante],
            $crawler->filter('#menu-lateral nav a[aria-current="page"]')->each(static fn (Crawler $a): string => $a->text()),
        );
        self::assertStringNotContainsString('Retour à la liste des lignes', $crawler->text());
        self::assertSame('Portefeuille', $crawler->filter('#menu-lateral .marque')->text());
    }

    #[TestDox('RG-65 — Liste des lignes : « Performance des lignes » une seule fois dans la page (le titre), « Portefeuille » en haut, titre de l\'onglet inchangé')]
    public function testRG65TitreUniqueDeLaListe(): void
    {
        $this->sanofi();

        $crawler = $this->client->request('GET', '/');

        self::assertSame(1, substr_count($crawler->filter('body')->text(), 'Performance des lignes'));
        self::assertSame('Performance des lignes', $crawler->filter('h1')->text());
        self::assertSame('Performance des lignes', $crawler->filter('title')->text());
        self::assertSame('Portefeuille', $crawler->filter('#menu-lateral .marque')->text());
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function pages(): iterable
    {
        yield 'RG-65 — liste des lignes' => ['/', 'Lignes'];
        yield 'RG-65 — panneau d\'une ligne' => ['/ligne/{ligne}', 'Lignes'];
        yield 'RG-65 — page « Portefeuille actuel »' => ['/portefeuille', 'Portefeuille actuel'];
        yield 'RG-65 — page « Objectifs de cours »' => ['/objectifs', 'Objectifs de cours'];
        yield 'RG-65 — page « Imports »' => ['/imports', 'Imports'];
        yield 'RG-65 — panneau d\'un import ouvert, ou sa page de secours (RG-139)' => ['/imports/{import}', 'Imports'];
        yield 'RG-65 — page de secours de l\'import : aucune entrée signalée' => ['/import', null];
        yield 'RG-65 — page de secours de la suppression : aucune entrée signalée' => ['/imports/{import}/suppression', null];
    }

    #[TestDox('RG-65 — Du panneau de Sanofi à la page « Imports » avec le menu : « Imports » est signalé')]
    public function testRG65PasserDUneLigneAuxImports(): void
    {
        $ligne = $this->sanofi();
        $historique = $this->client->request('GET', '/ligne/'.$ligne->getId());

        $imports = $this->client->click($historique->filter('#menu-imports')->link());

        self::assertSame('/imports', parse_url($this->client->getRequest()->getUri(), \PHP_URL_PATH));
        self::assertSame('Imports', $imports->filter('#menu-lateral nav a[aria-current="page"]')->text());
        self::assertSame('Imports', $imports->filter('h1')->text());
    }

    #[TestDox('RG-65 — Boîte de dialogue : pas de menu ni de « Portefeuille » dans le dialogue de la page, ni dans le contenu d\'une boîte (boîte non vide)')]
    public function testRG65PasDeMenuDansLaBoite(): void
    {
        $liste = $this->client->request('GET', '/');
        self::assertCount(0, $liste->filter('dialog nav, dialog header, dialog .marque, dialog #menu-lateral'));
        self::assertCount(1, $liste->filter('#menu-lateral nav'));

        $this->sanofi();
        foreach (['/import', '/imports/'.$this->dernierImport()->getId().'/suppression'] as $adresse) {
            $boite = $this->client->request('GET', $adresse)->filter('turbo-frame#boite');
            self::assertCount(1, $boite->filter('h1'), $adresse);
            self::assertCount(0, $boite->filter('nav, header, .marque'), $adresse);
        }
    }

    #[TestDox('RG-65 — « Importer » et « Actualiser les cours » restent sur la liste, pas sur les autres pages')]
    public function testRG65ActionsSurLaListe(): void
    {
        $liste = $this->client->request('GET', '/');
        $imports = $this->client->request('GET', '/imports');

        self::assertCount(1, $liste->selectButton('Importer'));
        self::assertCount(1, $liste->selectButton('Actualiser les cours'));
        self::assertCount(0, $imports->selectButton('Actualiser les cours'));
    }

    #[TestDox('RG-114 — Feuille de style : aucune bordure verticale (gauche, droite, ni pourtour) sur le tableau, ses lignes et ses cases ; seules des bordures basses séparent les lignes')]
    public function testRG114SansBordureVerticale(): void
    {
        $css = file_get_contents(__DIR__.'/../../assets/styles/app.css');
        self::assertIsString($css);
        preg_match_all('/([^{}]+)\{([^}]*)\}/', $css, $regles, \PREG_SET_ORDER);

        $concernees = array_filter($regles, static fn (array $regle): bool => 1 === preg_match('/#lignes|(^|,)\s*(table|th|td|tr|tbody|thead)/m', $regle[1]));

        self::assertNotEmpty($concernees);
        foreach ($concernees as $regle) {
            self::assertDoesNotMatchRegularExpression('/border(-left|-right|-inline[a-z-]*)?\s*:/', $regle[2], 'Bordure verticale dans : '.trim($regle[1]));
        }
        self::assertMatchesRegularExpression('/
th,\s*
td\s*\{[^}]*border-bottom:/', $css, 'Séparation horizontale entre les lignes.');
    }

    #[TestDox('RG-66 — « Importer » mis en avant, « Actualiser les cours » non')]
    public function testRG66BoutonsDeLaListe(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertSame('importer principal', $crawler->filter('.actions button.importer')->attr('class'));
        self::assertNull($crawler->filter('#formulaire-actualisation button')->attr('class'));
    }

    #[TestDox('RG-66 — Bouton de l\'action de chaque boîte mis en avant ; « Confirmer la suppression » en rouge ; « Annuler » sélectionné (RG-45)')]
    public function testRG66BoutonsDesBoites(): void
    {
        $this->sanofi();
        $import = $this->dernierImport();

        $suppression = $this->client->request('GET', '/imports/'.$import->getId().'/suppression');
        $importer = $this->client->request('GET', '/import');

        self::assertContains('danger', explode(' ', $suppression->filter('[data-boite-action]')->attr('class') ?? ''));
        self::assertNotContains('principal', explode(' ', $suppression->filter('[data-boite-action]')->attr('class') ?? ''));
        self::assertNotNull($suppression->filter('#annuler')->attr('autofocus'));
        self::assertContains('principal', explode(' ', $importer->filter('[data-boite-action]')->attr('class') ?? ''));
        self::assertNull($importer->filter('#annuler')->attr('autofocus'));
    }

    #[TestDox('RG-66 — Bouton « Enregistrer » de la boîte du ratio mis en avant')]
    public function testRG66BoutonDeLaBoiteDuRatio(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');
        $division = F::division($ligne, '2024-06-10', null, self::nouvelImport());
        $this->enregistrer($ligne, [F::achat($ligne, '2023-01-10', '5', '-925.30', $division->import), $division]);

        $crawler = $this->client->request('GET', \sprintf('/ligne/%d/division/%d', $ligne->getId(), $division->getId()));

        self::assertContains('principal', explode(' ', $crawler->filter('[data-boite-action]')->attr('class') ?? ''));
    }

    #[TestDox('RG-67 / RG-68 — Pages adaptées à l\'écran étroit et aux deux thèmes : viewport, thèmes clair et sombre, tableaux dans un cadre défilant')]
    #[DataProvider('pagesAvecTableau')]
    public function testRG67RG68EnTete(string $page, int $tableaux): void
    {
        $ligne = $this->sanofi();

        $crawler = $this->client->request('GET', str_replace('{ligne}', (string) $ligne->getId(), $page));

        self::assertSame('width=device-width, initial-scale=1', $crawler->filter('meta[name="viewport"]')->attr('content'));
        self::assertSame('light dark', $crawler->filter('meta[name="color-scheme"]')->attr('content'));
        self::assertCount($tableaux, $crawler->filter('.tableau-defilant > table'));
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function pagesAvecTableau(): iterable
    {
        yield 'RG-67 — liste des lignes' => ['/', 1];
        yield 'RG-67 — panneau d\'une ligne (la liste et ses deux tableaux)' => ['/ligne/{ligne}', 3];
        yield 'RG-67 — page « Imports »' => ['/imports', 1];
    }

    #[TestDox('RG-67 / RG-68 — Feuille de style : thème sombre selon l\'appareil, aucune police ni ressource externe ; pages sans lien externe')]
    public function testRG67RG68FeuilleDeStyleSansRessourceExterne(): void
    {
        $css = file_get_contents(\dirname(__DIR__, 2).'/assets/styles/app.css');
        self::assertIsString($css);
        self::assertStringContainsString('@media (prefers-color-scheme: dark)', $css);
        self::assertDoesNotMatchRegularExpression('/@import|@font-face|https?:\/\//i', $css);

        $ligne = $this->sanofi();
        foreach (['/', '/imports', '/ligne/'.$ligne->getId()] as $page) {
            $crawler = $this->client->request('GET', $page);
            self::assertCount(0, $crawler->filter('link[href^="http"], script[src^="http"], img[src^="http"], link[href^="//"], script[src^="//"]'), $page);
        }
    }

    private function sanofi(): Ligne
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578', '95', '2026-11-30');
        $import = self::nouvelImport();

        return $this->enregistrer($ligne, [
            F::transfert($ligne, '2021-01-05', '30', '-2400.00', $import),
            F::vente($ligne, '2024-03-01', '30', '2696.50', $import),
        ]);
    }
}
