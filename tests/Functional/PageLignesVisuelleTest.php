<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Enum\TypeOperation;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Présentation de la page « Lignes » : bloc des chiffres clés, barres et pastilles (RG-61, RG-299 à RG-310), données fictives ; nous sommes
 * le 01/12/2026. Une ligne « détenue » a coûté 1 000,00 € pour 10 actions : un cours de 140 lui donne un rendement de 40,00 %.
 */
final class PageLignesVisuelleTest extends TestEcranPeriode
{
    private const string ALPHA = 'FR0000000001';
    private const string BETA = 'FR0000000002';
    private const string GAMMA = 'FR0000000003';

    #[TestDox('RG-61 — Ordre de lecture : valeur, gain, performance, CW8, puis les trois totaux sous le reste (scénario « Ouverture de la liste »)')]
    public function testRG61OrdreDeLecture(): void
    {
        $this->detenue('Alpha', self::ALPHA, '120');

        $page = $this->page('/');

        self::assertSame(['Valeur actuelle', 'Gain total', 'Performance annualisée', 'CW8 à flux identiques', 'Total investi', 'Total perçu', 'Argent net engagé'], self::textes($page, '#chiffres-cles dt'));
        self::assertSame(['chiffre-valeur-actuelle', 'chiffre-gain-total'], $page->filter('#chiffres-cles .bilan-principal .chiffre')->extract(['id']));
        self::assertSame(['chiffre-performance', 'chiffre-cw8'], $page->filter('#chiffres-cles .bilan-performances .chiffre')->extract(['id']));
        self::assertSame(['chiffre-total-investi', 'chiffre-total-percu', 'chiffre-argent-net-engage'], $page->filter('#chiffres-cles .bilan-totaux .chiffre')->extract(['id']));
    }

    #[TestDox('RG-61 / RG-293 — Période choisie : le rendement suit le gain, à gauche (scénario) ; à une fin passée, « Valeur au » et « Gain de la période » prennent la même place')]
    public function testRG61PeriodeChoisie(): void
    {
        $this->detenue('Alpha', self::ALPHA, '120', ['2025-12-01' => '100', '2026-06-30' => '110']);

        $unAn = $this->page('/'.self::UN_AN);
        self::assertSame(['Valeur actuelle', 'Gain de la période', 'Rendement de la période', 'Performance annualisée', 'CW8 à flux identiques', 'Total investi', 'Total perçu', 'Argent net engagé'], self::textes($unAn, '#chiffres-cles dt'));
        self::assertSame(['chiffre-valeur-actuelle', 'chiffre-gain-total', 'chiffre-rendement-periode'], $unAn->filter('.bilan-principal .chiffre')->extract(['id']));

        $passee = $this->page('/?debut=2025-12-01&fin=2026-06-30');
        self::assertSame(['Valeur au 30/06/2026', 'Gain de la période'], \array_slice(self::textes($passee, '.bilan-principal dt'), 0, 2));
        self::assertCount(1, $passee->filter('.bilan-principal #chiffre-gain-total .pastille-gain'));
    }

    #[TestDox('RG-61 / RG-293 — « dont … au début de la période » reste sous « Total investi », y compris à « 0,00 € »')]
    public function testRG61TotalAuDebut(): void
    {
        $this->detenue('Alpha', self::ALPHA, '120', ['2025-12-01' => '100', '2026-03-02' => '0.0001']);
        self::assertSame(['1 000,00 €', 'dont 1 000,00 € au début de la période'], self::textes($this->page('/'.self::UN_AN), '#chiffre-total-investi dd'));

        // Détenue au début, à une valeur qui s'arrondit à zéro.
        self::assertSame(['0,00 €', 'dont 0,00 € au début de la période'], self::textes($this->page('/?debut=2026-03-02&fin=2026-12-01'), '#chiffre-total-investi dd'));
    }

    #[TestDox('RG-61 / RG-08 — Sans ligne : pas de bloc, le message seul')]
    public function testRG61SansLigne(): void
    {
        $page = $this->page('/');

        self::assertCount(0, $page->filter('#chiffres-cles, .piste, .initiales'));
        self::assertSame('Aucune ligne. Importez un export de votre courtier.', $page->filter('#aucune-ligne')->text());
    }

    #[TestDox('RG-61 / RG-76 — Recherche, même sans résultat : bloc et barres inchangés')]
    public function testRG61Recherche(): void
    {
        $this->portefeuilleComparable('140');

        $sans = $this->page('/')->filter('#chiffres-cles')->outerHtml();

        self::assertStringContainsString('barre', $sans);
        self::assertSame($sans, $this->page('/?q=alpha')->filter('#chiffres-cles')->outerHtml());
        self::assertSame($sans, $this->page('/?q=introuvable')->filter('#chiffres-cles')->outerHtml());
    }

    #[TestDox('RG-61 / RG-288 — Lignes écartées : message sous le bloc ; toutes écartées : les huit chiffres à « — », pastille neutre, sans barre')]
    public function testRG61ToutesEcartees(): void
    {
        $this->detenue('Alpha', self::ALPHA, '120');

        $page = $this->page('/'.self::UN_AN);

        self::assertCount(1, $page->filter('#chiffres-cles + #lignes-ecartees'));
        self::assertSame(array_fill(0, 8, '—'), $page->filter('#chiffres-cles .chiffre')->each(static fn (Crawler $c): string => $c->filter('dd')->first()->text()));
        self::assertSame('', $page->filter('#chiffre-gain-total dd')->attr('class'));
        self::assertCount(0, $page->filter('#chiffres-cles .piste, #chiffres-cles .barre'));
    }

    #[TestDox('RG-61 / RG-291 — Période sans ligne concernée : bloc affiché, montants à « 0,00 € », rendement et performances à « — », sans barre')]
    public function testRG61PeriodeSansLigne(): void
    {
        $this->soldee('Alpha', self::ALPHA);

        $page = $this->page('/'.self::UN_AN);

        self::assertCount(1, $page->filter('#aucune-ligne-periode'));
        self::assertSame('0,00 €', self::chiffre($page, 'chiffre-valeur-actuelle'));
        self::assertSame('0,00 €', self::chiffre($page, 'chiffre-total-investi'));
        self::assertSame(['—', '—', '—'], [self::chiffre($page, 'chiffre-rendement-periode'), self::chiffre($page, 'chiffre-performance'), self::chiffre($page, 'chiffre-cw8')]);
        self::assertCount(0, $page->filter('#chiffres-cles .barre'));
    }

    #[TestDox('RG-299 / RG-62 — Pastille du gain : verte avec « + », rouge, neutre à « 0,00 € » même pour 0,004 € de gain')]
    #[DataProvider('gains')]
    public function testRG299PastilleDuGain(string $cours, string $gain, string $classe): void
    {
        $this->detenue('Alpha', self::ALPHA, $cours);

        $page = $this->page('/');

        self::assertSame($classe, $page->filter('#chiffre-gain-total dd')->attr('class'));
        self::assertSame($gain, $page->filter('#chiffre-gain-total dd .pastille-gain')->text());
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function gains(): iterable
    {
        yield 'RG-299 — en gain (scénario)' => ['250', '+1 500,00 €', 'positif'];
        yield 'RG-299 — en perte' => ['90', '-100,00 €', 'negatif'];
        yield 'RG-299 — gain nul' => ['100', '0,00 €', ''];
        yield 'RG-299 — 0,004 € de gain' => ['100.0004', '0,00 €', ''];
    }

    #[TestDox('RG-299 — « Valeur actuelle » à « — » : même place, même case ; « Argent net engagé » négatif sans couleur')]
    public function testRG299ValeurInconnueEtArgentNegatif(): void
    {
        $this->detenue('Alpha', self::ALPHA, null);
        $sans = $this->page('/');
        self::assertSame('—', $sans->filter('.bilan-principal #chiffre-valeur-actuelle dd')->text());
        self::assertSame('—', $sans->filter('#chiffre-gain-total .pastille-gain')->text());

        $beta = $this->soldee('Beta', self::BETA);
        $this->ajouter($beta, [F::dividende($beta, '2025-01-02', '2000', self::nouvelImport())]);
        $negatif = $this->page('/');
        self::assertStringStartsWith('-', self::chiffre($negatif, 'chiffre-argent-net-engage'));
        self::assertNull($negatif->filter('#chiffre-argent-net-engage dd')->first()->attr('class'));
    }

    #[TestDox('RG-300 — Barres sous les deux performances, à l\'échelle des valeurs affichées, vers la gauche pour une perte (scénarios)')]
    #[DataProvider('coursDeLaLigne')]
    public function testRG300BarresDePerformance(string $cours): void
    {
        $this->portefeuilleComparable($cours);

        $page = $this->page('/');

        $performance = self::valeur(self::chiffre($page, 'chiffre-performance'));
        $cw8 = self::valeur(self::chiffre($page, 'chiffre-cw8'));
        $minimum = min(0.0, $performance, $cw8);
        $etendue = max(0.0, $performance, $cw8) - $minimum;
        foreach (['chiffre-performance' => $performance, 'chiffre-cw8' => $cw8] as $id => $valeur) {
            $piste = $page->filter('#'.$id.' dd.piste');
            self::assertSame('true', $piste->attr('aria-hidden'));
            self::assertEqualsWithDelta(-$minimum / $etendue * 100, self::variable($piste, '--zero'), 0.01, $id);
            self::assertEqualsWithDelta(abs($valeur) / $etendue * 100, self::variable($piste->filter('.barre'), '--longueur'), 0.01, $id);
            self::assertCount($valeur < 0 ? 1 : 0, $piste->filter('.barre.vers-la-gauche'), $id);
        }
        self::assertCount(1, $page->filter('#chiffre-cw8 .barre-cw8'));
        self::assertCount(1, $page->filter('#chiffre-performance .barre-'.($performance < 0 ? 'negative' : 'positive')));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function coursDeLaLigne(): iterable
    {
        yield 'RG-300 — portefeuille plus performant que le CW8' => ['180'];
        yield 'RG-300 — portefeuille en perte' => ['80'];
    }

    #[TestDox('RG-300 / RG-19 — « moins d\'un an » : barre affichée et mention gardée')]
    public function testRG300MoinsDUnAn(): void
    {
        $this->conserverCoursCw8(['2026-06-01' => '100', '2026-12-01' => '105']);
        $ligne = F::ligne('Alpha', self::ALPHA, '110', '2026-12-01');
        $this->enregistrer($ligne, [F::achat($ligne, '2026-06-01', '10', '-1000', self::nouvelImport())]);

        $page = $this->page('/');

        self::assertSame('moins d\'un an', $page->filter('#chiffre-performance .moins-d-un-an')->text());
        self::assertCount(1, $page->filter('#chiffre-performance .barre'));
    }

    #[TestDox('RG-300 / RG-103 — Écart nul : « Écart : 0,0 pts » sans couleur, barres de même longueur affichées')]
    public function testRG300EcartNul(): void
    {
        $this->conserverCoursCw8(['2024-01-08' => '100', '2026-12-01' => '120']);
        $this->detenue('Alpha', self::ALPHA, '120');

        $page = $this->page('/');

        self::assertSame('Écart : 0,0 pts', $page->filter('#chiffre-cw8 .ecart')->text());
        self::assertSame('sous-ligne ecart ', $page->filter('#chiffre-cw8 .ecart')->attr('class'));
        self::assertSame([100.0, 100.0], $page->filter('#chiffres-cles .barre')->each(static fn (Crawler $b): float => self::variable($b, '--longueur')));
    }

    #[TestDox('RG-300 / RG-289 — Période choisie : barres sous les deux performances annualisées, aucune sous « Rendement de la période »')]
    public function testRG300PeriodeChoisie(): void
    {
        $this->conserverCoursCw8(['2024-01-08' => '100', '2025-12-01' => '100', '2026-12-01' => '110']);
        $this->detenue('Alpha', self::ALPHA, '120', ['2025-12-01' => '100']);

        $page = $this->page('/'.self::UN_AN);

        self::assertCount(2, $page->filter('#chiffres-cles .barre'));
        self::assertCount(0, $page->filter('#chiffre-rendement-periode .piste'));
    }

    #[TestDox('RG-301 / RG-108 — Cours du CW8 inconnu : textes et mention affichés, aucune barre (scénario)')]
    public function testRG301CoursDuCw8Inconnu(): void
    {
        $this->detenue('Alpha', self::ALPHA, '120');

        $page = $this->page('/');

        self::assertNotSame('—', self::chiffre($page, 'chiffre-performance'));
        self::assertSame('—', self::chiffre($page, 'chiffre-cw8'));
        self::assertStringStartsWith('Cours du CW8 inconnu au ', $page->filter('.cours-cw8-inconnu')->text());
        self::assertCount(0, $page->filter('#chiffres-cles .piste, #chiffres-cles .barre'));
    }

    #[TestDox('RG-301 / RG-15 — Performance « — » : CW8 à « — » aussi, aucune barre')]
    public function testRG301PerformanceInconnue(): void
    {
        $this->conserverCoursCw8(['2024-01-08' => '100', '2026-12-01' => '120']);
        $this->detenue('Alpha', self::ALPHA, null);

        $page = $this->page('/');

        self::assertSame(['—', '—'], [self::chiffre($page, 'chiffre-performance'), self::chiffre($page, 'chiffre-cw8')]);
        self::assertCount(0, $page->filter('#chiffres-cles .piste'));
    }

    #[TestDox('RG-302 — Un gain de 40 % et une perte de 20 % : barres verte et rouge, du trait central (scénario « Un gain et une perte »)')]
    public function testRG302UnGainEtUnePerte(): void
    {
        $this->detenue('Alpha', self::ALPHA, '140');
        $this->detenue('Beta', self::BETA, '80');

        $page = $this->page('/');

        self::assertSame(['barre barre-positive', 50.0], self::barre($page, self::ALPHA));
        self::assertSame(['barre barre-negative vers-la-gauche', 25.0], self::barre($page, self::BETA));
        self::assertSame('40,00 %', self::cellule($page, self::ALPHA, 'rendement'));
        self::assertSame(50.0, self::variable($page->filter('tr.ligne[data-isin="'.self::ALPHA.'"] .piste-rendement'), '--zero'));
        self::assertCount(0, $page->filter('#lignes td.gain .piste'), 'La colonne « Gain » reste un chiffre seul.');
    }

    #[TestDox('RG-302 / RG-69 / RG-73 — Tri, ordre par défaut et recherche qui masque le plus grand rendement : chaque barre suit sa ligne, longueur inchangée (scénario « Recherche »)')]
    #[DataProvider('adresses')]
    public function testRG302TriEtRecherche(string $adresse): void
    {
        $this->detenue('Alpha', self::ALPHA, '140');
        $this->detenue('Beta', self::BETA, '80');

        $page = $this->page($adresse);

        self::assertSame(['barre barre-positive', 50.0], self::barre($page, self::ALPHA));
        self::assertSame(['barre barre-negative vers-la-gauche', 25.0], self::barre($page, self::BETA));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function adresses(): iterable
    {
        yield 'RG-302 — ordre par défaut' => ['/'];
        yield 'RG-302 — tri par nom' => ['/?tri=instrument.desc'];
        yield 'RG-302 — tri par rendement' => ['/?tri=rendement.asc'];
        yield 'RG-302 — recherche qui masque la plus grande' => ['/?q=beta'];
    }

    #[TestDox('RG-302 / RG-290 / RG-293 — Période choisie : échelle des rendements de la période, une ligne masquée ne compte pas')]
    public function testRG302Periode(): void
    {
        $this->detenue('Alpha', self::ALPHA, '120', ['2025-12-01' => '100']);
        $this->detenue('Beta', self::BETA, '90', ['2025-12-01' => '100']);
        // Vendue avant la période : +10 % depuis le début, qui ne compterait pas même s'il était le plus grand.
        $gamma = $this->soldee('Gamma', self::GAMMA);
        $this->ajouter($gamma, [F::dividende($gamma, '2024-03-02', '5000', self::nouvelImport())]);

        $depuisLeDebut = $this->page('/');
        self::assertSame(50.0, self::barre($depuisLeDebut, self::GAMMA)[1]);

        $page = $this->page('/'.self::UN_AN);
        self::assertCount(0, $page->filter('tr.ligne[data-isin="'.self::GAMMA.'"]'));
        self::assertSame('Rendement de la période', trim($page->filter('#lignes th button[data-colonne="rendement"]')->text()));
        self::assertSame(['20,00 %', '-10,00 %'], [self::cellule($page, self::ALPHA, 'rendement'), self::cellule($page, self::BETA, 'rendement')]);
        self::assertSame([50.0, 25.0], [self::barre($page, self::ALPHA)[1], self::barre($page, self::BETA)[1]]);
    }

    #[TestDox('RG-302 / RG-95 — Cours actualisés, puis opération exclue et réintégrée : les barres sont recalculées avec les rendements')]
    public function testRG302Recalcul(): void
    {
        $alpha = $this->detenue('Alpha', self::ALPHA, '140');
        $this->detenue('Beta', self::BETA, '80');
        $this->ajouter($alpha, [F::dividende($alpha, '2025-01-02', '200', self::nouvelImport())]);
        // Alpha : 60 % ; Beta : -20 %, le tiers de sa moitié de gauche.
        self::assertEqualsWithDelta(16.6667, self::barre($this->page('/'), self::BETA)[1], 0.001);

        CoursEnMemoire::definir(self::ALPHA, '180', 'EUR', '2026-12-01');
        CoursEnMemoire::definir(self::BETA, '80', 'EUR', '2026-12-01');
        $this->actualiserLesCours();
        // Alpha : 100 %.
        self::assertSame(10.0, self::barre($this->page('/'), self::BETA)[1]);

        $this->cliquerDansLePanneau($alpha, 'Exclure : Dividende du 02/01/2025');
        self::assertSame(12.5, self::barre($this->page('/'), self::BETA)[1]);

        $this->cliquerDansLePanneau($alpha, 'Réintégrer : Dividende du 02/01/2025');
        self::assertSame(10.0, self::barre($this->page('/'), self::BETA)[1]);
    }

    private function cliquerDansLePanneau(Ligne $ligne, string $nomAccessible): void
    {
        $panneau = $this->client->request('GET', '/ligne/'.self::id($ligne), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        $this->client->submit($panneau->filter(\sprintf('button[aria-label="%s"]', $nomAccessible))->form());
        self::assertResponseRedirects();
    }

    #[TestDox('RG-303 — Ligne sans rendement connu : « — » seul, ni trait ni barre, et hors de l\'échelle (scénario)')]
    public function testRG303SansRendement(): void
    {
        $this->detenue('Alpha', self::ALPHA, '140');
        $this->detenue('Gamma', self::GAMMA, null);

        $page = $this->page('/');

        self::assertSame('—', self::cellule($page, self::GAMMA, 'rendement'));
        self::assertCount(0, $page->filter('tr.ligne[data-isin="'.self::GAMMA.'"] td.rendement *'));
        self::assertSame(50.0, self::barre($page, self::ALPHA)[1]);
    }

    #[TestDox('RG-303 / RG-85 / RG-256 — Rien d\'investi mais un gain connu, ou ratio de division manquant : « — » sans trait ni barre')]
    public function testRG303SansInvestissementOuSansRatio(): void
    {
        $offerte = F::ligne('Delta', 'FR0000000004');
        $this->enregistrer($offerte, [F::dividende($offerte, '2024-01-08', '50', self::nouvelImport())]);
        $divisee = $this->detenue('Gamma', self::GAMMA, '120');
        $this->ajouter($divisee, [F::division($divisee, '2025-03-03', null, self::nouvelImport())]);

        $page = $this->page('/');

        foreach (['FR0000000004', self::GAMMA] as $isin) {
            self::assertSame('—', self::cellule($page, $isin, 'rendement'), $isin);
            self::assertCount(0, $page->filter('tr.ligne[data-isin="'.$isin.'"] td.rendement .piste'), $isin);
        }
        self::assertSame('+50,00 €', self::cellule($page, 'FR0000000004', 'gain'));
    }

    #[TestDox('RG-303 — Rendement « 0,00 % » : trait central seul, même pour 0,004 % ; tous nuls : aucune barre')]
    public function testRG303RendementNul(): void
    {
        $this->detenue('Alpha', self::ALPHA, '100');
        $this->detenue('Beta', self::BETA, '100.004');

        $page = $this->page('/');

        self::assertSame(['0,00 %', '0,00 %'], [self::cellule($page, self::ALPHA, 'rendement'), self::cellule($page, self::BETA, 'rendement')]);
        self::assertCount(2, $page->filter('#lignes .piste-rendement'));
        self::assertCount(0, $page->filter('#lignes .barre'));
    }

    #[TestDox('RG-303 — Ligne écrasée par une autre : 0,50 % face à 2 000,00 % garde une barre (scénario)')]
    public function testRG303LigneEcrasee(): void
    {
        $this->detenue('Alpha', self::ALPHA, '2100');
        $this->detenue('Beta', self::BETA, '100.5');

        $page = $this->page('/');

        self::assertSame(['barre barre-positive', 0.0125], self::barre($page, self::BETA));
    }

    #[TestDox('RG-304 / RG-310 — Pastille devant le nom, hors du lien ; le nom affiché ne change pas (scénarios)')]
    #[DataProvider('noms')]
    public function testRG304Pastille(string $nom, string $initiales): void
    {
        $this->detenue($nom, self::ALPHA, '120');

        $page = $this->page('/');

        self::assertSame($initiales, $page->filter('tr.ligne td.instrument .identite > .initiales:first-child')->text());
        self::assertSame($nom, $page->filter('tr.ligne td.instrument a')->text());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function noms(): iterable
    {
        yield 'RG-304 — nom courant' => ['Alpha', 'AL'];
        yield 'RG-304 — signe au début' => ['*3 Beta', '3B'];
        yield 'RG-310 — action retirée de la cote' => ['*Delisted 20250101 (Alpha SA)', 'AL'];
        yield 'RG-310 — parenthèses d\'un nom ordinaire' => ['Alpha (Class A)', 'AL'];
    }

    #[TestDox('RG-304 / RG-73 — Les lettres de la pastille ne comptent pas dans la recherche')]
    public function testRG304HorsDeLaRecherche(): void
    {
        $this->detenue('A Beta', self::ALPHA, '120');

        $page = $this->page('/?q=ab');

        self::assertCount(0, $page->filter('tr.ligne:not([hidden])'));
        self::assertSame('AB', $page->filter('tr.ligne .initiales')->text());
    }

    #[TestDox('RG-305 — Même couleur après tri, recherche, période, renommage et suppression puis réimport ; couleur du code ISIN de la ligne, ancien titre ignoré')]
    public function testRG305Couleur(): void
    {
        $alpha = $this->detenue('Alpha', self::ALPHA, '120', ['2025-12-01' => '100']);
        $attendue = self::couleur($this->page('/'), self::ALPHA);
        self::assertMatchesRegularExpression('/^initiales initiales-[1-6]$/', $attendue);
        foreach (['/?tri=gain.desc', '/?q=alpha', '/'.self::UN_AN] as $adresse) {
            self::assertSame($attendue, self::couleur($this->page($adresse), self::ALPHA), $adresse);
        }

        $connexion = $this->entityManager()->getConnection();
        $connexion->executeStatement('DELETE FROM operation');
        $connexion->executeStatement('DELETE FROM cours_ligne');
        $connexion->executeStatement('DELETE FROM etat_historique_ligne');
        $connexion->executeStatement('DELETE FROM ligne WHERE id = ?', [self::id($alpha)]);
        $this->entityManager()->clear();
        $renommee = $this->detenue('Zeta renommée', self::ALPHA, '130');
        self::assertSame($attendue, self::couleur($this->page('/'), self::ALPHA));

        // Rattachement : l'ancien titre disparaît de la liste, la ligne garde la couleur de son propre code.
        $ancien = F::ligne('Ancien titre', self::BETA);
        $this->enregistrer($ancien, [F::achat($ancien, '2023-04-03', '5', '-200', self::nouvelImport())]);
        $this->entityManager()->persist(EffetTitres::rattachement($ancien, $this->ligne($renommee->isin), new \DateTimeImmutable('2023-09-01'), F::nombre('5'), F::nombre('5')));
        $this->entityManager()->flush();
        $this->entityManager()->clear();
        $page = $this->page('/');
        self::assertCount(1, $page->filter('tr.ligne'));
        self::assertSame($attendue, self::couleur($page, self::ALPHA));
    }

    #[TestDox('RG-304 / RG-305 — Deux lignes aux mêmes lettres et de même couleur, voisines : admis, le nom reste à côté de chacune')]
    public function testRG304MemesLettresEtMemeCouleur(): void
    {
        $premier = self::ALPHA;
        // Un second code ISIN fictif de la même couleur que le premier.
        for ($i = 2; crc32($second = \sprintf('FR%010d', $i)) % 6 !== crc32($premier) % 6; ++$i) {
        }
        $this->detenue('Alpha', $premier, '120');
        $this->detenue('Alto', $second, '120');

        $page = $this->page('/');

        self::assertSame(['AL', 'AL'], self::textes($page, 'tr.ligne .initiales'));
        self::assertSame(['Alpha', 'Alto'], self::textes($page, 'tr.ligne td.instrument a'));
        self::assertSame(self::couleur($page, $premier), self::couleur($page, $second));
    }

    #[TestDox('RG-306 / RG-97 / RG-219 / RG-285 — Les mentions restent sous le nom, dans le même ordre, à côté de la pastille')]
    public function testRG306Mentions(): void
    {
        $alpha = $this->detenue('Alpha', self::ALPHA, '120', ['2026-03-01' => '100']);
        $import = self::nouvelImport();
        $this->ajouter($alpha, [
            F::exclue(F::achat($alpha, '2025-01-06', '1', '-100', $import)),
            F::operation($alpha, TypeOperation::Change, '2025-04-01', null, null, $import),
        ]);

        $page = $this->page('/?debut=2024-03-01&fin=2026-12-01');

        self::assertSame(
            'FR0000000001 · FIC:xpar · 1 opération exclue · 1 événement de titres non pris en compte · valeur inconnue au 01/03/2024',
            $page->filter('td.instrument .identite-texte > a + .details')->text(),
        );
    }

    #[TestDox('RG-308 — Barres et pastilles ignorées des lecteurs d\'écran, rendues par le serveur, sans infobulle ; le lien garde le seul nom (scénarios)')]
    public function testRG308SansInformationPropre(): void
    {
        $this->portefeuilleComparable('88');

        $page = $this->page('/');

        $reperes = $page->filter('#chiffres-cles .piste, #lignes .piste, #lignes .initiales');
        self::assertCount(4, $reperes);
        self::assertSame(array_fill(0, 4, 'true'), $reperes->each(static fn (Crawler $e): ?string => $e->attr('aria-hidden')));
        self::assertSame('', implode('', $page->filter('.piste')->each(static fn (Crawler $e): string => $e->text())));
        self::assertSame('Alpha', $page->filter('tr.ligne td.instrument a')->text());
        self::assertSame('-12,00 %', self::cellule($page, self::ALPHA, 'rendement'));
        self::assertCount(0, $page->filter('.piste [title], .piste[title], .initiales[title], .piste [tabindex], .initiales[tabindex], .identite > a'));
    }

    private function portefeuilleComparable(string $cours): void
    {
        $this->conserverCoursCw8(['2024-01-08' => '100', '2026-12-01' => '120']);
        $this->detenue('Alpha', self::ALPHA, $cours);
    }

    /**
     * @return array{string|null, float} classes et longueur de la barre de rendement d'une ligne
     */
    private static function barre(Crawler $page, string $isin): array
    {
        $barre = $page->filter('tr.ligne[data-isin="'.$isin.'"] td.rendement .piste-rendement > .barre');

        return [$barre->attr('class'), self::variable($barre, '--longueur')];
    }

    private static function couleur(Crawler $page, string $isin): string
    {
        return (string) $page->filter('tr.ligne[data-isin="'.$isin.'"] .initiales')->attr('class');
    }

    private static function variable(Crawler $element, string $nom): float
    {
        self::assertSame(1, preg_match('/'.$nom.': ([\d.E-]+)%/', (string) $element->attr('style'), $trouve));

        return (float) $trouve[1];
    }

    private static function valeur(string $pourcentage): float
    {
        return (float) str_replace([',', ' ', '%'], ['.', '', ''], $pourcentage);
    }
}
