<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Page « Portefeuille actuel » : ce que rend le serveur (état sans masquage, RG-128) et le contrat transmis au navigateur.
 * Le masquage, le dessin et les rendus de repli sont prouvés dans un vrai Chrome (tests/Navigateur/PortefeuilleActuelTest).
 */
final class PortefeuilleActuelTest extends TestFonctionnel
{
    private const string LVMH = 'FR0000121014';
    private const string NVIDIA = 'US67066G1040';
    private const string AIR_LIQUIDE = 'FR0000120073';
    private const string SANOFI = 'FR0000120578';

    #[TestDox('RG-65 — La page répond, son titre d\'onglet et son titre sont « Portefeuille actuel », « Portefeuille actuel » est signalé dans le menu (CA : Ouvrir le portefeuille actuel)')]
    public function testRG65PageEtMenu(): void
    {
        $this->detenue('LVMH', self::LVMH, '1400');
        $liste = $this->client->request('GET', '/');

        $crawler = $this->client->click($liste->filter('#menu-portefeuille')->link());

        self::assertResponseIsSuccessful();
        self::assertSame('/portefeuille', $this->client->getRequest()->getPathInfo());
        self::assertSame('Portefeuille actuel', $crawler->filter('title')->text());
        self::assertSame('Portefeuille actuel', $crawler->filter('h1')->text());
        self::assertSame(['Portefeuille actuel'], $crawler->filter('#menu-lateral nav a[aria-current="page"]')->each(static fn (Crawler $a): string => $a->text()));
        self::assertSame('no-cache', $crawler->filter('meta[name="turbo-cache-control"]')->attr('content'));
    }

    #[TestDox('RG-115 / RG-116 / RG-117 — Deux lignes détenues et une soldée : deux lignes dans la répartition, « 70,0 % » et « 30,0 % », Sanofi absente (CA : Deux lignes détenues et une ligne soldée, Deux lignes représentées)')]
    public function testRG115RG116Repartition(): void
    {
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '600');
        $this->detenue('LVMH', self::LVMH, '1400');
        $this->soldee('Sanofi', self::SANOFI);

        $crawler = $this->client->request('GET', '/portefeuille');

        self::assertSame([self::LVMH, self::NVIDIA], $this->isin($crawler));
        self::assertSame(['70,0 %', '30,0 %'], $crawler->filter('.repartition-ligne .part')->each(static fn (Crawler $p): string => $p->text()));
        self::assertSame(['1 400,00 €', '600,00 €'], $crawler->filter('.repartition-ligne .valeur')->each(static fn (Crawler $p): string => $p->text()));
        self::assertStringNotContainsString('Sanofi', $crawler->filter('#page-portefeuille')->text());
        self::assertSame('Valeur représentée : 2 000,00 €', $crawler->filter('#valeur-representee')->text());
        self::assertCount(1, $crawler->filter('canvas[aria-hidden="true"]'));
    }

    #[TestDox('RG-117 — Contrat des attributs data-* : code ISIN, centimes, rang, couleur, libellé de la valeur ; nom, « ISIN · symbole » ; sans symbole : l\'ISIN seul sans « · » ; nom non cliquable')]
    public function testRG117ContratDesAttributs(): void
    {
        $this->detenue('LVMH', self::LVMH, '1400.5');
        $this->detenue('Sans symbole', self::NVIDIA, '600', symbole: null);

        $crawler = $this->client->request('GET', '/portefeuille');

        $lvmh = $crawler->filter('li[data-isin="'.self::LVMH.'"]');
        self::assertSame('140050', $lvmh->attr('data-centimes'));
        self::assertSame('1', $lvmh->attr('data-couleur'));
        self::assertSame('0', $lvmh->attr('data-rang'));
        self::assertSame('1 400,50 €', $lvmh->attr('data-valeur'));
        self::assertSame('LVMH', $lvmh->filter('.nom')->text());
        self::assertSame(self::LVMH.' · LVMH:xpar', $lvmh->filter('.details')->text());
        self::assertSame('2', $crawler->filter('li[data-isin="'.self::NVIDIA.'"]')->attr('data-couleur'));
        self::assertSame(self::NVIDIA, $crawler->filter('li[data-isin="'.self::NVIDIA.'"] .details')->text());
        self::assertCount(0, $crawler->filter('#repartition a'));
    }

    #[TestDox('RG-119 — Cours de dates différentes : « Derniers cours : 01/12/2026 » sous le titre et « Cours du 28/11/2026 » sous la valeur de NVIDIA Corp. seulement (CA : Un cours non actualisé)')]
    public function testRG119DatesDesCours(): void
    {
        $this->detenue('LVMH', self::LVMH, '1400', '2026-12-01');
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '600', '2026-11-28');

        $crawler = $this->client->request('GET', '/portefeuille');

        self::assertSame('Derniers cours : 01/12/2026', $crawler->filter('#derniers-cours')->text());
        self::assertCount(0, $crawler->filter('li[data-isin="'.self::LVMH.'"] .cours-ancien'));
        self::assertSame('Cours du 28/11/2026', $crawler->filter('li[data-isin="'.self::NVIDIA.'"] .cours-ancien')->text());
    }

    #[TestDox('RG-119 — Aucune ligne détenue n\'a de cours : « Aucun cours connu. Actualisez les cours. » sous le titre')]
    public function testRG119AucunCoursConnu(): void
    {
        $this->detenue('LVMH', self::LVMH, null);

        $crawler = $this->client->request('GET', '/portefeuille');

        self::assertSame('Aucun cours connu. Actualisez les cours.', $crawler->filter('#derniers-cours')->text());
    }

    #[TestDox('RG-120 — Ligne sans cours : « — » en valeur et en part, « Non représentée : aucun cours connu. », sans portion ; division sans ratio : sa mention (CA : Ligne sans cours)')]
    public function testRG120LignesNonRepresentees(): void
    {
        $this->detenue('LVMH', self::LVMH, '1400');
        $this->detenue('Air Liquide', self::AIR_LIQUIDE, null);
        $this->detenue('Division', self::NVIDIA, '50', division: true);

        $crawler = $this->client->request('GET', '/portefeuille');

        $sansCours = $crawler->filter('li[data-isin="'.self::AIR_LIQUIDE.'"]');
        self::assertSame('—', $sansCours->filter('.valeur')->text());
        self::assertSame('—', $sansCours->filter('.part')->text());
        self::assertSame('Non représentée : aucun cours connu.', $sansCours->filter('.non-representee')->text());
        self::assertNull($sansCours->attr('data-centimes'));
        self::assertSame('Non représentée : division d\'actions à renseigner.', $crawler->filter('li[data-isin="'.self::NVIDIA.'"] .non-representee')->text());
        self::assertSame([self::LVMH, self::AIR_LIQUIDE, self::NVIDIA], $this->isin($crawler));
    }

    #[TestDox('RG-125 — Aucune ligne : seulement « Aucune ligne. Importez un export de votre courtier. », ni camembert, ni répartition, ni date des cours')]
    public function testRG125AucuneLigne(): void
    {
        $crawler = $this->client->request('GET', '/portefeuille');

        self::assertSame('Aucune ligne. Importez un export de votre courtier.', $crawler->filter('#aucune-ligne')->text());
        self::assertCount(0, $crawler->filter('canvas, #repartition, #derniers-cours, #valeur-representee'));
    }

    #[TestDox('RG-125 — Lignes toutes soldées : seulement « Aucune ligne détenue. », ni camembert, ni répartition, ni date des cours (CA : Lignes toutes soldées)')]
    public function testRG125LignesToutesSoldees(): void
    {
        $this->soldee('Sanofi', self::SANOFI);

        $crawler = $this->client->request('GET', '/portefeuille');

        self::assertSame('Aucune ligne détenue.', $crawler->filter('#aucune-ligne-detenue')->text());
        self::assertCount(0, $crawler->filter('canvas, #repartition, #derniers-cours, #valeur-representee'));
    }

    #[TestDox('RG-126 — Rendu serveur : message « Aucune ligne détenue n\'a de valeur actuelle. » à la place du camembert, répartition affichée')]
    public function testRG126MessageAucuneValeur(): void
    {
        $this->detenue('Air Liquide', self::AIR_LIQUIDE, null);

        $crawler = $this->client->request('GET', '/portefeuille');

        self::assertSame('Aucune ligne détenue n\'a de valeur actuelle.', $crawler->filter('#message-camembert')->text());
        self::assertNull($crawler->filter('#message-camembert')->attr('hidden'));
        self::assertCount(1, $crawler->filter('#repartition li'));
        self::assertCount(0, $crawler->filter('#camembert-sans-javascript'));
    }

    #[TestDox('RG-126 — Lignes représentées valant ensemble 0,00 € : message dédié, parts « — », valeur représentée « 0,00 € »')]
    public function testRG126SommeNulle(): void
    {
        $this->detenue('LVMH', self::LVMH, '0');

        $crawler = $this->client->request('GET', '/portefeuille');

        self::assertSame('Les lignes représentées valent 0,00 € : la répartition ne peut pas être calculée.', $crawler->filter('#message-camembert')->text());
        self::assertSame('—', $crawler->filter('.repartition-ligne .part')->text());
        self::assertSame('Valeur représentée : 0,00 €', $crawler->filter('#valeur-representee')->text());
    }

    #[TestDox('RG-127 / RG-128 — Rendu serveur : message « Le camembert ne peut pas s\'afficher… » dans <noscript>, même message caché prêt pour le contrôleur, boutons cachés, parts sur toutes les lignes (CA : JavaScript désactivé avec une ligne masquée, Dessin impossible)')]
    public function testRG127RG128RenduSansJavascript(): void
    {
        $this->detenue('LVMH', self::LVMH, '1400');
        $this->detenue('Air Liquide', self::AIR_LIQUIDE, '2000');
        $message = 'Le camembert ne peut pas s\'afficher. Les parts restent indiquées dans la répartition.';

        $crawler = $this->client->request('GET', '/portefeuille');

        self::assertSame($message, $crawler->filter('#camembert-indisponible')->text());
        self::assertNotNull($crawler->filter('#camembert-indisponible')->attr('hidden'));
        self::assertCount(1, $crawler->filter('noscript p#camembert-sans-javascript'));
        self::assertNotNull($crawler->filter('#message-camembert')->attr('hidden'));
        self::assertSame('', $crawler->filter('#message-camembert')->text());
        self::assertSame(['58,8 %', '41,2 %'], $crawler->filter('.repartition-ligne .part')->each(static fn (Crawler $p): string => $p->text()));
        $boutons = $crawler->filter('#repartition button');
        self::assertCount(2, $boutons);
        self::assertSame([true, true], $boutons->each(static fn (Crawler $b): bool => null !== $b->attr('hidden')));
        self::assertCount(1, $crawler->filter('#portefeuille.portefeuille-attente'));
        self::assertStringContainsString('.portefeuille-attente { visibility: visible; animation: none; }', $this->client->getResponse()->getContent() ?: '');
    }

    #[TestDox('RG-124 — Le masquage n\'est enregistré nulle part : la liste des lignes est identique avant et après la page, ligne et chiffre clé « Valeur actuelle » compris (CA : Chiffres clés après un masquage)')]
    public function testRG124ListeInchangee(): void
    {
        $this->detenue('LVMH', self::LVMH, '1400');
        $this->detenue('Air Liquide', self::AIR_LIQUIDE, '2000');
        $avant = $this->client->request('GET', '/')->filter('#page-liste')->html();

        $this->client->request('GET', '/portefeuille');
        $apres = $this->client->request('GET', '/');

        self::assertSame($avant, $apres->filter('#page-liste')->html());
        self::assertSame('3 400,00 €', $apres->filter('#chiffre-valeur-actuelle dd')->text());
        self::assertCount(1, $apres->filter('tr.ligne[data-isin="'.self::AIR_LIQUIDE.'"]'));
    }

    private function detenue(string $nom, string $isin, ?string $cours, string $date = '2026-12-01', ?string $symbole = 'LVMH:xpar', bool $division = false): Ligne
    {
        $ligne = F::ligne($nom, $isin, $cours, null === $cours ? null : $date, $symbole);
        $import = self::nouvelImport();
        $operations = [F::achat($ligne, '2026-01-05', '1', '-100', $import)];
        if ($division) {
            $operations[] = F::division($ligne, '2026-02-01', null, $import);
        }

        return $this->enregistrer($ligne, $operations);
    }

    private function soldee(string $nom, string $isin): Ligne
    {
        $ligne = F::ligne($nom, $isin);
        $import = self::nouvelImport();

        return $this->enregistrer($ligne, [F::achat($ligne, '2026-01-05', '1', '-100', $import), F::vente($ligne, '2026-02-05', '1', '120', $import)]);
    }

    /**
     * @return list<string>
     */
    private function isin(Crawler $crawler): array
    {
        return $crawler->filter('#repartition li')->each(static fn (Crawler $li): string => (string) $li->attr('data-isin'));
    }
}
