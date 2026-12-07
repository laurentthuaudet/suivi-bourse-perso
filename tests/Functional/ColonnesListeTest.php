<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Colonnes ajoutées à la liste des lignes (RG-85, RG-109 à RG-113) : statut, rendement total, durée de détention et écart avec le CW8.
 * Nous sommes le 05/12/2026 (heure de Paris).
 */
final class ColonnesListeTest extends TestFonctionnel
{
    protected function setUp(): void
    {
        parent::setUp();
        Clock::set(new MockClock('2026-12-05 10:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Clock::set(new NativeClock());
        parent::tearDown();
    }

    // RG-109 — Colonne « Statut »

    /**
     * @param list<array{string, string, ?string, ?string}> $operations type, date, quantité, montant (ratio dans la quantité pour une division)
     */
    #[DataProvider('statuts')]
    #[TestDox('RG-109 — Pastille de statut : « <quantité> actions » (« action » en dessous de 2), « Soldée » sans quantité, « (division à renseigner) » tant qu\'un ratio manque')]
    public function testRG109Pastille(array $operations, string $attendu, string $classe): void
    {
        $ligne = F::ligne('Pastille', 'FR0000000051');
        $this->enregistrer($ligne, self::construire($ligne, $operations));

        $page = $this->client->request('GET', '/');

        self::assertSame($attendu, self::cellule($page, 'FR0000000051', 'statut'));
        self::assertSame([$classe], $page->filter('tr.ligne td.statut .pastille')->each(static fn (Crawler $p): string => trim(str_replace('pastille', '', (string) $p->attr('class')))));
    }

    /**
     * @return iterable<string, array{list<array{string, string, ?string, ?string}>, string, string}>
     */
    public static function statuts(): iterable
    {
        yield 'RG-109 — 9 000 actions (scénario)' => [[['achat', '2026-06-01', '9000', '-9000']], '9 000 actions', 'detenue'];
        yield 'RG-109 — quantité 1 : « 1 action »' => [[['achat', '2026-06-01', '1', '-100']], '1 action', 'detenue'];
        yield 'RG-109 — quantité décimale 1,5 (ratio 0,5 sur 3 actions) : « 1,5 action »' => [[['achat', '2026-06-01', '3', '-300'], ['division', '2026-07-01', '0.5', null]], '1,5 action', 'detenue'];
        yield 'RG-109 — quantité 2,5 : « 2,5 actions »' => [[['achat', '2026-06-01', '5', '-500'], ['division', '2026-07-01', '0.5', null]], '2,5 actions', 'detenue'];
        yield 'RG-109 — quantité 2 : « 2 actions »' => [[['achat', '2026-06-01', '2', '-200']], '2 actions', 'detenue'];
        yield 'RG-109 — division sans ratio, ligne détenue : quantité sans la division (RG-09)' => [[['achat', '2026-06-01', '5', '-500'], ['division', '2026-07-01', null, null]], '5 actions (division à renseigner)', 'detenue'];
        yield 'RG-109 — division sans ratio, ligne soldée sans la division' => [
            [['achat', '2026-06-01', '2', '-200'], ['division', '2026-07-01', null, null], ['vente', '2026-08-01', '2', '250']],
            'Soldée (division à renseigner)',
            'soldee',
        ];
        yield 'RG-109 — ligne soldée : « Soldée », sans quantité' => [[['achat', '2026-06-01', '2', '-200'], ['vente', '2026-08-01', '2', '250']], 'Soldée', 'soldee'];
        yield 'RG-109 — vente supérieure à la quantité connue (quantité négative) : « Soldée »' => [[['vente', '2026-08-01', '2', '250']], 'Soldée', 'soldee'];
    }

    #[TestDox('RG-109 / RG-95 — Opération exclue qui solde la ligne ou la rend détenue : la pastille suit le statut recalculé')]
    public function testRG109PastilleSuitLesExclusions(): void
    {
        $soldeeParExclusion = F::ligne('Devient soldée', 'FR0000000052');
        $this->enregistrer($soldeeParExclusion, [F::exclue(F::achat($soldeeParExclusion, '2026-06-01', '2', '-200')), F::achat($soldeeParExclusion, '2026-06-02', '1', '-100'), F::vente($soldeeParExclusion, '2026-07-01', '1', '120')]);
        $detenueParExclusion = F::ligne('Devient détenue', 'FR0000000053');
        $this->enregistrer($detenueParExclusion, [F::achat($detenueParExclusion, '2026-06-01', '3', '-300'), F::exclue(F::vente($detenueParExclusion, '2026-07-01', '3', '330'))]);

        $page = $this->client->request('GET', '/');

        self::assertSame('Soldée', self::cellule($page, 'FR0000000052', 'statut'));
        self::assertSame('3 actions', self::cellule($page, 'FR0000000053', 'statut'));
    }

    #[TestDox('RG-110 — Premier clic sur « Statut » : NVIDIA Corp. (50 actions), LVMH (2 actions), Sanofi (soldée) ; second clic : l\'ordre inverse, soldées d\'abord (scénario)')]
    public function testRG110PremierClicSurStatut(): void
    {
        $sanofi = F::ligne('Sanofi', 'FR0000120578');
        $this->enregistrer($sanofi, [F::achat($sanofi, '2025-01-01', '30', '-2400', self::nouvelImport()), F::vente($sanofi, '2025-06-01', '30', '2700', self::nouvelImport())]);
        $lvmh = F::ligne('LVMH', 'FR0000121014', '700', '2026-12-01');
        $this->enregistrer($lvmh, [F::achat($lvmh, '2026-06-01', '2', '-1300', self::nouvelImport())]);
        $nvidia = F::ligne('NVIDIA Corp.', 'US67066G1040', '150', '2026-11-28');
        $this->enregistrer($nvidia, [F::achat($nvidia, '2023-01-10', '50', '-925.30', self::nouvelImport())]);
        $liste = $this->client->request('GET', '/');

        $premier = $this->client->submit($liste->filter('th button[data-colonne=statut]')->form());
        $second = $this->client->submit($premier->filter('th button[data-colonne=statut]')->form());

        self::assertSame(['NVIDIA Corp.', 'LVMH', 'Sanofi'], self::noms($premier));
        self::assertSame(['Sanofi', 'LVMH', 'NVIDIA Corp.'], self::noms($second));
        self::assertSame('descending', $premier->filter('th[aria-sort]')->attr('aria-sort'));
        self::assertSame('Statut ▼', $premier->filter('th[aria-sort]')->text());
    }

    // RG-111 — Colonne « Durée de détention »

    #[TestDox('RG-111 — Deux périodes : « 3 ans et 8 mois » suivi de « 2 périodes », durée égale au titre « Périodes de détention (… au total) » du panneau (scénario)')]
    public function testRG111DeuxPeriodes(): void
    {
        $ligne = F::ligne('Deux périodes', 'FR0000000054');
        $this->enregistrer($ligne, self::construire($ligne, [['achat', '2021-01-05', '10', '-1000'], ['vente', '2024-03-01', '10', '1500'], ['achat', '2026-06-01', '1', '-100']]));

        $liste = $this->client->request('GET', '/');
        $panneau = $this->client->request('GET', '/ligne/'.$ligne->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);

        self::assertSame('3 ans et 8 mois2 périodes', self::cellule($liste, 'FR0000000054', 'duree'));
        self::assertSame('2 périodes', self::cellule($liste, 'FR0000000054', 'nombre-periodes'));
        self::assertSame('Périodes de détention (3 ans et 8 mois au total)', $panneau->filter('#titre-periodes')->text());
    }

    /**
     * @param list<array{string, string, ?string, ?string}> $operations
     */
    #[DataProvider('durees')]
    #[TestDox('RG-111 — Durée affichée selon les périodes : une seule période sans sous-ligne, durées courtes et longues, case vide sans période, « — » division sans ratio, opérations exclues ignorées')]
    public function testRG111Durees(array $operations, string $attendu, bool $exclueLaPremiere = false): void
    {
        $ligne = F::ligne('Durée', 'FR0000000055');
        $enregistrees = self::construire($ligne, $operations);
        if ($exclueLaPremiere) {
            F::exclue($enregistrees[0]);
        }
        $this->enregistrer($ligne, $enregistrees);

        $page = $this->client->request('GET', '/');

        self::assertSame($attendu, self::cellule($page, 'FR0000000055', 'duree'));
        self::assertCount(0, $page->filter('tr.ligne .nombre-periodes'), 'Une seule période ou aucune : pas de sous-ligne.');
    }

    /**
     * @return iterable<string, array{list<array{string, string, ?string, ?string}>, string, 2?: bool}>
     */
    public static function durees(): iterable
    {
        yield 'RG-111 — une seule période, jamais vendue : « 6 mois » (scénario)' => [[['achat', '2026-06-01', '1', '-100']], '6 mois'];
        yield 'RG-111 — achat du jour : « moins d\'un jour »' => [[['achat', '2026-12-05', '1', '-100']], 'moins d\'un jour'];
        yield 'RG-111 — « 1 jour »' => [[['achat', '2026-12-04', '1', '-100']], '1 jour'];
        yield 'RG-111 — « 12 jours »' => [[['achat', '2026-11-23', '1', '-100']], '12 jours'];
        yield 'RG-111 — « 1 an »' => [[['achat', '2025-12-05', '1', '-100']], '1 an'];
        yield 'RG-111 — « 3 ans et 2 mois » (période fermée)' => [[['achat', '2021-12-05', '1', '-100'], ['vente', '2025-02-05', '1', '120']], '3 ans et 2 mois'];
        yield 'RG-111 — dividende et vente seuls : case vide' => [[['dividende', '2026-04-01', null, '10'], ['vente', '2026-05-01', '1', '100']], ''];
        yield 'RG-111 — toutes les opérations exclues : case vide' => [[['achat', '2026-06-01', '1', '-100']], '', true];
        yield 'RG-111 / RG-95 — achat ancien exclu : périodes recalculées sans lui' => [[['achat', '2021-01-05', '10', '-1000'], ['achat', '2026-06-01', '1', '-100']], '6 mois', true];
        yield 'RG-111 — division sans ratio : « — », sans nombre de périodes' => [[['achat', '2026-06-01', '5', '-500'], ['division', '2026-07-01', null, null]], '—'];
    }

    #[TestDox('RG-111 — Période en cours : la durée change d\'un jour à l\'autre (heure de Paris)')]
    public function testRG111LaDureeChangeAvecLeJour(): void
    {
        $ligne = F::ligne('Du jour', 'FR0000000056');
        $this->enregistrer($ligne, self::construire($ligne, [['achat', '2026-11-23', '1', '-100']]));
        self::assertSame('12 jours', self::cellule($this->client->request('GET', '/'), 'FR0000000056', 'duree'));

        Clock::set(new MockClock('2026-12-06 10:00:00', 'UTC'));

        self::assertSame('13 jours', self::cellule($this->client->request('GET', '/'), 'FR0000000056', 'duree'));
    }

    #[TestDox('RG-111 — Tri par durée : « 12 jours » avant « 1 mois », deux « 8 mois » (240 et 245 jours) à égalité départagés par nom, « — » puis cases vides en fin dans les deux sens')]
    public function testRG111Tri(): void
    {
        $aujourdhui = new \DateTimeImmutable('2026-12-05');
        $jours = static fn (int $n): string => $aujourdhui->modify('-'.$n.' days')->format('Y-m-d');
        $lignes = [
            'Zeta' => [['achat', $jours(12), '1', '-100']],
            'Alpha' => [['achat', $jours(25), '1', '-100']],
            'Mike' => [['achat', $jours(245), '1', '-100']],
            'Bravo' => [['achat', $jours(240), '1', '-100']],
            'Division' => [['achat', $jours(100), '5', '-500'], ['division', $jours(50), null, null]],
            'Vide' => [['dividende', $jours(50), null, '10']],
        ];
        $i = 60;
        foreach ($lignes as $nom => $operations) {
            $ligne = F::ligne($nom, 'FR00000000'.$i++);
            $this->enregistrer($ligne, self::construire($ligne, $operations));
        }

        $croissant = self::noms($this->client->request('GET', '/?tri=duree.asc'));
        $decroissant = self::noms($this->client->request('GET', '/?tri=duree.desc'));

        self::assertSame(['Zeta', 'Alpha', 'Bravo', 'Mike', 'Division', 'Vide'], $croissant);
        self::assertSame(['Bravo', 'Mike', 'Alpha', 'Zeta', 'Division', 'Vide'], $decroissant);
        self::assertSame('8 mois', self::cellule($this->client->request('GET', '/'), 'FR0000000063', 'duree'));
        self::assertSame('8 mois', self::cellule($this->client->getCrawler(), 'FR0000000062', 'duree'));
    }

    // RG-112 — Colonne « Écart avec le CW8 »

    /**
     * @param list<string>     $classes
     * @param non-empty-string $ecartDuPanneau
     */
    #[DataProvider('ecarts')]
    #[TestDox('RG-112 — Écart signé et coloré, nul sans signe ni couleur, même valeur que l\'écart du panneau')]
    public function testRG112Ecart(string $coursDeLaLigne, string $attendu, array $classes, string $ecartDuPanneau): void
    {
        $ligne = $this->lvmh($coursDeLaLigne);
        $this->conserverCoursCw8(['2025-01-01' => '100', '2026-01-01' => '110']);

        $liste = $this->client->request('GET', '/');
        $panneau = $this->client->request('GET', '/ligne/'.$ligne->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);

        self::assertSame($attendu, self::cellule($liste, 'FR0000121014', 'ecart'));
        self::assertSame($classes, array_values(array_diff(array_filter(explode(' ', (string) $liste->filter('tr.ligne td.ecart')->attr('class'))), ['ecart', 'nombre'])));
        self::assertSame('Écart : '.$ecartDuPanneau, $panneau->filter('#ligne-cw8 .ecart')->text());
        self::assertStringEndsWith($ecartDuPanneau, self::cellule($liste, 'FR0000121014', 'ecart'));
    }

    /**
     * @return iterable<string, array{string, string, list<string>, string}>
     */
    public static function ecarts(): iterable
    {
        yield 'RG-112 — ligne plus performante que le CW8 : « +10,0 pts » en vert' => ['120', '+10,0 pts', ['positif'], '+10,0 pts'];
        yield 'RG-112 — ligne moins performante : « -5,0 pts » en rouge' => ['105', '-5,0 pts', ['negatif'], '-5,0 pts'];
        yield 'RG-112 — écart nul une fois arrondi : « 0,0 pts » sans signe ni couleur' => ['110', '0,0 pts', [], '0,0 pts'];
    }

    #[TestDox('RG-112 — Ligne soldée : écart calculé à la date du dernier flux retenu (scénario)')]
    public function testRG112LigneSoldee(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $this->enregistrer($ligne, self::construire($ligne, [['achat', '2025-01-01', '10', '-1000'], ['vente', '2026-01-01', '10', '1500']]));
        $this->conserverCoursCw8(['2025-01-01' => '100', '2026-01-01' => '110']);

        self::assertSame('+40,0 pts', self::cellule($this->client->request('GET', '/'), 'FR0000120578', 'ecart'));
    }

    #[TestDox('RG-112 — Comparaison non calculable (cours du CW8 manquant, ligne jamais valorisée) : « — » sans couleur, sans « Cours du CW8 inconnu au <date> » dans la liste')]
    public function testRG112NonCalculable(): void
    {
        $this->lvmh('120');

        $sansCours = $this->client->request('GET', '/');

        self::assertSame('—', self::cellule($sansCours, 'FR0000121014', 'ecart'), 'Aucun cours du CW8 conservé.');
        self::assertStringNotContainsString('Cours du CW8 inconnu', $sansCours->filter('#lignes')->text());
        self::assertStringContainsString('Cours du CW8 inconnu', $sansCours->filter('#chiffre-cw8')->text(), 'Le détail reste dans le chiffre clé du portefeuille.');

        $jamaisValorisee = F::ligne('Jamais valorisée', 'FR0000000057');
        $this->enregistrer($jamaisValorisee, [F::achat($jamaisValorisee, '2025-01-01', '1', '-100', self::nouvelImport())]);
        $this->conserverCoursCw8(['2025-01-01' => '100', '2026-01-01' => '110']);
        $avecCours = $this->client->request('GET', '/');

        self::assertSame('—', self::cellule($avecCours, 'FR0000000057', 'ecart'), 'Ligne détenue jamais valorisée.');
        self::assertSame('ecart nombre', trim((string) $avecCours->filter('tr.ligne[data-isin="FR0000000057"] td.ecart')->attr('class')), 'Sans couleur.');
    }

    #[TestDox('RG-112 — Tri par écart : arrondi à 1 décimale, « — » en fin de liste dans les deux sens')]
    public function testRG112Tri(): void
    {
        $cas = ['Haut' => '120', 'Bas' => '105', 'Nul' => '110', 'Absent' => null];
        $numero = 70;
        foreach ($cas as $nom => $cours) {
            $ligne = F::ligne($nom, 'FR00000000'.$numero++, $cours, null === $cours ? null : '2026-01-01');
            $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000', self::nouvelImport())]);
        }
        $this->conserverCoursCw8(['2025-01-01' => '100', '2026-01-01' => '110']);

        self::assertSame(['Haut', 'Nul', 'Bas', 'Absent'], self::noms($this->client->request('GET', '/?tri=ecart.desc')));
        self::assertSame(['Bas', 'Nul', 'Haut', 'Absent'], self::noms($this->client->request('GET', '/?tri=ecart.asc')));
    }

    // RG-85 — Rendement total dans la liste

    #[TestDox('RG-85 — Rendement total seul dans la liste (« 18,83 % » en vert, sans « Total investi : »), même valeur que le panneau ; perte en rouge ; nul sans couleur')]
    public function testRG85RendementDansLaListe(): void
    {
        $gain = F::ligne('Gain', 'FR0000000058', '700', '2026-12-01');
        $this->enregistrer($gain, self::construire($gain, [['achat', '2025-02-03', '2', '-1200'], ['dividende', '2025-04-24', null, '26']]));
        $perte = F::ligne('Perte', 'FR0000000059', '500', '2026-12-01');
        $this->enregistrer($perte, self::construire($perte, [['achat', '2025-02-03', '2', '-1300']]));
        $nul = F::ligne('Nul', 'FR0000000060', '650', '2026-12-01');
        $this->enregistrer($nul, self::construire($nul, [['achat', '2025-02-03', '2', '-1300']]));

        $liste = $this->client->request('GET', '/');
        $panneau = $this->client->request('GET', '/ligne/'.$gain->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);

        self::assertSame('18,83 %', self::cellule($liste, 'FR0000000058', 'rendement'));
        self::assertSame($panneau->filter('#ligne-rendement .valeur')->text(), self::cellule($liste, 'FR0000000058', 'rendement'));
        self::assertStringNotContainsString('Total investi', $liste->filter('tr.ligne td.rendement')->text());
        self::assertSame('-23,08 %', self::cellule($liste, 'FR0000000059', 'rendement'));
        self::assertSame('0,00 %', self::cellule($liste, 'FR0000000060', 'rendement'));
        self::assertContains('positif', explode(' ', (string) $liste->filter('tr.ligne[data-isin="FR0000000058"] td.rendement')->attr('class')));
        self::assertContains('negatif', explode(' ', (string) $liste->filter('tr.ligne[data-isin="FR0000000059"] td.rendement')->attr('class')));
        self::assertSame('rendement nombre', trim((string) $liste->filter('tr.ligne[data-isin="FR0000000060"] td.rendement')->attr('class')));
    }

    #[TestDox('RG-85 — « — » dans la liste quand le gain est « — » (ligne détenue sans cours) ou quand le total investi est nul (dividende seul)')]
    public function testRG85RendementNonCalculable(): void
    {
        $sansCours = F::ligne('Sans cours', 'FR0000000061');
        $this->enregistrer($sansCours, [F::achat($sansCours, '2026-06-01', '1', '-100', self::nouvelImport())]);
        $dividendeSeul = F::ligne('Dividende seul', 'FR0000000062');
        $this->enregistrer($dividendeSeul, [F::dividende($dividendeSeul, '2026-06-01', '10', self::nouvelImport())]);

        $liste = $this->client->request('GET', '/');

        self::assertSame('—', self::cellule($liste, 'FR0000000061', 'rendement'));
        self::assertSame('—', self::cellule($liste, 'FR0000000062', 'rendement'));
    }

    // RG-113 — Ouverture du panneau par un clic sur la ligne (partie rendue par le serveur)

    #[TestDox('RG-113 — Un seul lien par ligne, le nom de l\'instrument, avec l\'adresse du panneau et le tri et la recherche en cours ; la ligne n\'est pas atteinte par Tab et n\'a aucun gestionnaire en ligne (sans JavaScript, seul le nom ouvre)')]
    public function testRG113UnSeulArretDeTabulation(): void
    {
        $this->lvmh('120');
        $sanofi = F::ligne('Sanofi', 'FR0000120578');
        $this->enregistrer($sanofi, [F::achat($sanofi, '2025-01-01', '1', '-100', self::nouvelImport())]);

        $page = $this->client->request('GET', '/?tri=gain.desc&q=sanofi');

        self::assertCount(2, $page->filter('tr.ligne'));
        self::assertCount(2, $page->filter('tr.ligne a'), 'Un seul lien par ligne.');
        self::assertCount(0, $page->filter('tr.ligne [tabindex], tr.ligne[tabindex], tr.ligne button, tr.ligne input, tr.ligne[onclick], tr.ligne [onclick], tr.ligne[role]'));
        self::assertSame('/ligne/'.$sanofi->getId().'?tri=gain.desc&q=sanofi', $page->filter('tr.ligne[data-isin="FR0000120578"] td.instrument a')->attr('href'));
        self::assertSame(['', ''], $page->filter('tr.ligne a')->each(static fn (Crawler $a): string => (string) $a->attr('tabindex')));
        self::assertSame('click->liste#ouvrir mousedown->liste#garderLeClicDuMilieu auxclick->liste#ouvrirAilleurs', $page->filter('#lignes tbody')->attr('data-action'));
    }

    #[TestDox('RG-113 — En-têtes de colonne : des boutons de tri en dehors du corps du tableau qui ouvre les panneaux')]
    public function testRG113EnTetesHorsDuCorps(): void
    {
        $this->lvmh('120');

        $page = $this->client->request('GET', '/');

        self::assertCount(0, $page->filter('#lignes thead [data-action*="ouvrir"]'));
        self::assertCount(9, $page->filter('#lignes thead button[data-action="click->liste#trier"]'));
    }

    private function lvmh(string $cours): Ligne
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', $cours, '2026-01-01');

        return $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000', self::nouvelImport())]);
    }

    /**
     * @param list<array{string, string, ?string, ?string}> $operations type, date, quantité, montant (ratio dans la quantité pour une division)
     *
     * @return list<Operation>
     */
    private static function construire(Ligne $ligne, array $operations): array
    {
        $import = self::nouvelImport();

        return array_map(static fn (array $o): Operation => match ($o[0]) {
            'achat' => F::achat($ligne, $o[1], (string) $o[2], (string) $o[3], $import),
            'vente' => F::vente($ligne, $o[1], (string) $o[2], (string) $o[3], $import),
            'dividende' => F::dividende($ligne, $o[1], (string) $o[3], $import),
            'division' => F::division($ligne, $o[1], $o[2], $import),
            default => throw new \InvalidArgumentException('Type inconnu : '.$o[0]),
        }, $operations);
    }

    /**
     * @return list<string>
     */
    private static function noms(Crawler $crawler): array
    {
        return $crawler->filter('tr.ligne:not([hidden]) td.instrument a')->each(static fn (Crawler $a): string => $a->text());
    }
}
