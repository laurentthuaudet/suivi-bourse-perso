<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Controller\LigneController;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Tri par colonne et recherche de la liste des lignes (RG-26, RG-61, RG-69 à RG-77), sans JavaScript :
 * l'état est dans l'adresse de la page, le serveur trie et filtre.
 *
 * Portefeuille : Sanofi soldée (+397,30 €), LVMH détenue (-506,50 €, cours du 01/12/2026), NVIDIA Corp. détenue
 * (cours du 28/11/2026, gain -175,30 €), Air Liquide SA détenue sans cours (« — »).
 */
final class TriFiltreListeTest extends TestFonctionnel
{
    private const string AIR_LIQUIDE = 'FR0000120073';
    private const string LVMH = 'FR0000121014';
    private const string NVIDIA = 'US67066G1040';
    private const string SANOFI = 'FR0000120578';

    private const array COLONNES = ['instrument', 'statut', 'investi', 'valeur', 'gain', 'rendement', 'duree', 'performance', 'ecart'];

    // RG-26 / RG-71 — Ordre par défaut et retour

    #[TestDox('RG-26 — Ordre par défaut : aucun en-tête signalé comme trié, ni « Rétablir l\'ordre par défaut », ni nombre de lignes')]
    public function testRG26OrdreParDefaut(): void
    {
        $this->portefeuille();

        $crawler = $this->client->request('GET', '/');

        self::assertSame([self::NVIDIA, self::LVMH, self::AIR_LIQUIDE, self::SANOFI], self::ordre($crawler));
        self::assertCount(0, $crawler->filter('th[aria-sort]'));
        self::assertCount(0, $crawler->filter('#retablir-ordre:not([hidden])'));
        self::assertCount(0, $crawler->filter('#compte-lignes:not([hidden])'));
    }

    #[TestDox('RG-71 — « Rétablir l\'ordre par défaut » affiché pendant un tri seulement ; il remet l\'ordre par défaut et conserve la recherche')]
    public function testRG71RetablirLOrdre(): void
    {
        $this->portefeuille();

        $trie = $this->client->request('GET', '/?tri=investi.desc&q=fr00');
        self::assertSame([self::SANOFI, self::LVMH, self::AIR_LIQUIDE], self::ordre($trie));
        self::assertCount(1, $trie->filter('#retablir-ordre:not([hidden])'));
        self::assertSame("Rétablir l'ordre par défaut", $trie->filter('#retablir-ordre')->text());

        $retabli = $this->client->click($trie->filter('#retablir-ordre')->link());

        self::assertSame([self::LVMH, self::AIR_LIQUIDE, self::SANOFI], self::ordre($retabli));
        self::assertCount(0, $retabli->filter('#retablir-ordre:not([hidden])'));
        self::assertSame('fr00', $retabli->filter('#recherche-texte')->attr('value'));
    }

    #[TestDox('RG-71 — Scénario « Rétablir l\'ordre » : après un tri par « Total investi », détenues avant soldées, par performance décroissante')]
    public function testRG71ScenarioRetablir(): void
    {
        $this->portefeuille();
        $trie = $this->client->request('GET', '/?tri=investi.desc');

        $retabli = $this->client->click($trie->filter('#retablir-ordre')->link());

        self::assertSame([self::NVIDIA, self::LVMH, self::AIR_LIQUIDE, self::SANOFI], self::ordre($retabli));
    }

    // RG-69 / RG-70 / RG-72 — Tri

    /**
     * @param list<string> $attendu
     */
    #[DataProvider('triParAdresse')]
    #[TestDox('RG-69 / RG-70 — Tri par adresse : valeurs réelles, « — » et cases vides en fin')]
    public function testRG69TriParAdresse(string $tri, array $attendu): void
    {
        $this->portefeuille();

        self::assertSame($attendu, self::ordre($this->client->request('GET', '/?tri='.$tri)));
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function triParAdresse(): iterable
    {
        yield 'RG-69 — Instrument de A à Z' => ['instrument.asc', [self::AIR_LIQUIDE, self::LVMH, self::NVIDIA, self::SANOFI]];
        yield 'RG-69 — Instrument de Z à A' => ['instrument.desc', [self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE]];
        yield 'RG-110 — Statut décroissant : détenues par quantité (8, 5, 2), puis la soldée' => ['statut.desc', [self::AIR_LIQUIDE, self::NVIDIA, self::LVMH, self::SANOFI]];
        yield 'RG-110 — Statut croissant : la soldée d\'abord, puis détenues de la plus petite quantité à la plus grande' => ['statut.asc', [self::SANOFI, self::LVMH, self::NVIDIA, self::AIR_LIQUIDE]];
        yield 'RG-69 — Total investi décroissant : 2 400 avant 925,30 (valeurs, pas texte)' => ['investi.desc', [self::SANOFI, self::LVMH, self::AIR_LIQUIDE, self::NVIDIA]];
        yield 'RG-69 — Total investi croissant' => ['investi.asc', [self::NVIDIA, self::AIR_LIQUIDE, self::LVMH, self::SANOFI]];
        yield 'RG-70 — Valeur actuelle décroissante : « — » puis case vide en dernier' => ['valeur.desc', [self::LVMH, self::NVIDIA, self::AIR_LIQUIDE, self::SANOFI]];
        yield 'RG-70 — Valeur actuelle croissante : « — » puis case vide en dernier' => ['valeur.asc', [self::NVIDIA, self::LVMH, self::AIR_LIQUIDE, self::SANOFI]];
        yield 'RG-69 — Gain décroissant : Sanofi (soldée) avant LVMH (détenue)' => ['gain.desc', [self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE]];
        yield 'RG-69 — Gain croissant : « — » en dernier' => ['gain.asc', [self::LVMH, self::NVIDIA, self::SANOFI, self::AIR_LIQUIDE]];
        yield 'RG-85 — Rendement total décroissant : « — » (Air Liquide) en dernier' => ['rendement.desc', [self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE]];
        yield 'RG-85 — Rendement total croissant : « — » en dernier aussi' => ['rendement.asc', [self::LVMH, self::NVIDIA, self::SANOFI, self::AIR_LIQUIDE]];
    }

    #[TestDox('RG-69 — Tri par « Performance annualisée » dans les deux sens : « — » toujours en fin de liste')]
    public function testRG69PerformanceEtAbsents(): void
    {
        $this->portefeuille();

        $decroissant = self::ordre($this->client->request('GET', '/?tri=performance.desc'));
        $croissant = self::ordre($this->client->request('GET', '/?tri=performance.asc'));

        self::assertSame(self::AIR_LIQUIDE, array_last($decroissant));
        self::assertSame(self::AIR_LIQUIDE, array_last($croissant));
        self::assertSame(array_reverse(\array_slice($decroissant, 0, 3)), \array_slice($croissant, 0, 3));
    }

    #[TestDox('RG-69 — Les neuf en-têtes sont des boutons ; clic : premier sens, nouveau clic : sens inverse, autre colonne : son premier sens')]
    public function testRG69ClicSurLesEntetes(): void
    {
        $this->portefeuille();
        $crawler = $this->client->request('GET', '/');

        self::assertSame(self::COLONNES, $crawler->filter('#lignes thead th button[type=submit]')->each(static fn (Crawler $b): ?string => $b->attr('data-colonne')));

        $premier = $this->client->submit($crawler->filter('th button[data-colonne=gain]')->form());
        self::assertSame([self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE], self::ordre($premier), 'Premier clic : du plus grand au plus petit.');

        $second = $this->client->submit($premier->filter('th button[data-colonne=gain]')->form());
        self::assertSame([self::LVMH, self::NVIDIA, self::SANOFI, self::AIR_LIQUIDE], self::ordre($second), 'Deuxième clic : sens inverse (RG-69, scénario « Inversion du sens »).');

        $autre = $this->client->submit($second->filter('th button[data-colonne=instrument]')->form());
        self::assertSame([self::AIR_LIQUIDE, self::LVMH, self::NVIDIA, self::SANOFI], self::ordre($autre), 'Autre colonne : « Instrument » de A à Z.');
    }

    #[TestDox('RG-72 — Seule la colonne triée porte aria-sort (annoncé) et la flèche du sens ; ordre par défaut : aucune')]
    public function testRG72Signalement(): void
    {
        $this->portefeuille();

        $decroissant = $this->client->request('GET', '/?tri=valeur.desc');
        self::assertCount(1, $decroissant->filter('th[aria-sort]'));
        self::assertSame('descending', $decroissant->filter('th[aria-sort]')->attr('aria-sort'));
        self::assertStringContainsString('Valeur actuelle', $decroissant->filter('th[aria-sort]')->text());
        self::assertSame('▼', $decroissant->filter('th[aria-sort] .fleche')->text());
        self::assertSame('true', $decroissant->filter('th[aria-sort] .fleche')->attr('aria-hidden'));

        $croissant = $this->client->request('GET', '/?tri=valeur.asc');
        self::assertSame('ascending', $croissant->filter('th[aria-sort]')->attr('aria-sort'));
        self::assertSame('▲', $croissant->filter('th[aria-sort] .fleche')->text());

        self::assertCount(0, $this->client->request('GET', '/')->filter('.fleche'));
    }

    #[TestDox('RG-72 — Tri au clavier : « Valeur actuelle » est un vrai bouton (Tab, Entrée, Espace) qui envoie le tri décroissant')]
    public function testRG72TriAuClavier(): void
    {
        $this->portefeuille();
        $crawler = $this->client->request('GET', '/');

        $bouton = $crawler->filter('th button[data-colonne=valeur]');
        self::assertSame('button', $bouton->nodeName());
        self::assertSame('valeur.desc', $bouton->attr('value'));

        $apres = $this->client->submit($bouton->form());

        self::assertSame('descending', $apres->filter('th[aria-sort]')->attr('aria-sort'));
        self::assertSame([self::LVMH, self::NVIDIA, self::AIR_LIQUIDE, self::SANOFI], self::ordre($apres));
    }

    #[TestDox('RG-73 — Un tri choisi pendant une recherche conserve la recherche')]
    public function testRG73TriPendantUneRecherche(): void
    {
        $this->portefeuille();
        $crawler = $this->client->request('GET', '/?q=fr00');

        $apres = $this->client->submit($crawler->filter('th button[data-colonne=gain]')->form());

        self::assertSame('fr00', $apres->filter('#recherche-texte')->attr('value'));
        self::assertSame([self::SANOFI, self::LVMH, self::AIR_LIQUIDE], self::ordre($apres));
    }

    // RG-73 / RG-74 / RG-75 — Recherche

    /**
     * @param list<string> $attendu
     */
    #[DataProvider('recherches')]
    #[TestDox('RG-73 — Recherche par adresse : nom ou ISIN, sans casse ni accents, plusieurs mots')]
    public function testRG73Recherche(string $recherche, array $attendu): void
    {
        $this->portefeuille();

        self::assertSame($attendu, self::ordre($this->client->request('GET', '/', ['q' => $recherche])));
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function recherches(): iterable
    {
        yield 'RG-73 — « moet » (scénario « Recherche sans accent »)' => ['moet', [self::LVMH]];
        yield 'RG-73 — « MOËT »' => ['MOËT', [self::LVMH]];
        yield 'RG-73 — « 120578 » (scénario « Recherche par partie de code ISIN »)' => ['120578', [self::SANOFI]];
        yield 'RG-73 — « vuitton lvmh »' => ['vuitton lvmh', [self::LVMH]];
        yield 'RG-73 — « sanofi FR00 »' => ['sanofi FR00', [self::SANOFI]];
        yield 'RG-73 — « sanofi lvmh » ne trouve rien' => ['sanofi lvmh', []];
        yield 'RG-73 — ISIN avec espaces « FR00 0012 0578 »' => ['FR00 0012 0578', [self::SANOFI]];
        yield 'RG-73 — espaces superflus' => ['   vuitton     lvmh  ', [self::LVMH]];
        yield 'RG-73 — « corp. » avec ponctuation' => ['corp.', [self::NVIDIA]];
        yield 'RG-73 — « % »' => ['%', []];
        yield 'RG-73 — « * »' => ['*', []];
        yield 'RG-73 — « soldée » : le statut n\'est pas cherché' => ['soldée', []];
        yield 'RG-73 — « détenue » : le statut n\'est pas cherché' => ['détenue', []];
        yield 'RG-73 — champ vide : toutes les lignes' => ['', [self::NVIDIA, self::LVMH, self::AIR_LIQUIDE, self::SANOFI]];
        yield 'RG-73 — que des espaces : toutes les lignes' => ['    ', [self::NVIDIA, self::LVMH, self::AIR_LIQUIDE, self::SANOFI]];
    }

    #[TestDox('RG-73 — Le champ « Rechercher une ligne » : texte d\'exemple « Nom ou code ISIN », 100 caractères au plus, envoi par Entrée (formulaire GET)')]
    public function testRG73Champ(): void
    {
        $this->portefeuille();

        $crawler = $this->client->request('GET', '/');

        self::assertSame('Rechercher une ligne', $crawler->filter('label[for=recherche-texte]')->text());
        $champ = $crawler->filter('#recherche-texte');
        self::assertSame('Nom ou code ISIN', $champ->attr('placeholder'));
        self::assertSame('100', $champ->attr('maxlength'));
        self::assertSame('q', $champ->attr('name'));
        self::assertSame('get', strtolower((string) $crawler->filter('#recherche')->attr('method')));
        self::assertSame('', $champ->attr('value'));
    }

    #[TestDox('RG-73 — Tri actif : les lignes filtrées restent dans l\'ordre du tri')]
    public function testRG73FiltreDansLOrdreDuTri(): void
    {
        $this->portefeuille();

        $crawler = $this->client->request('GET', '/?tri=instrument.desc&q=fr00');

        self::assertSame([self::SANOFI, self::LVMH, self::AIR_LIQUIDE], self::ordre($crawler));
    }

    #[TestDox('RG-26 / RG-69 / RG-70 / RG-73 — Pour trier et filtrer dans le navigateur : toutes les lignes sont rendues dans l\'ordre de l\'adresse, celles que la recherche écarte masquées, avec leur rang par défaut, leur texte de recherche et leur position dans les dix-huit tris')]
    public function testRG73LignesRenduesPourLeNavigateur(): void
    {
        $this->portefeuille();

        $crawler = $this->client->request('GET', '/?tri=gain.desc&q=moet');

        $lignes = $crawler->filter('tr.ligne');
        self::assertSame([self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE], $lignes->each(static fn (Crawler $tr): string => (string) $tr->attr('data-isin')), 'Toutes les lignes, dans l\'ordre du tri.');
        self::assertSame([true, true, false, true], $lignes->each(static fn (Crawler $tr): bool => null !== $tr->attr('hidden')), 'Seule LVMH reste affichée.');
        self::assertSame(['3', '0', '1', '2'], $lignes->each(static fn (Crawler $tr): string => (string) $tr->attr('data-rang')), 'Rang dans l\'ordre par défaut (RG-26).');
        self::assertSame('lvmh moet hennessy louis vuitton se fr0000121014', $crawler->filter('tr.ligne[data-isin="'.self::LVMH.'"]')->attr('data-recherche'));

        foreach (self::COLONNES as $colonne) {
            foreach (['asc', 'desc'] as $sens) {
                $triees = self::positions($lignes, $colonne.'-'.$sens);
                sort($triees);
                self::assertSame(['0', '1', '2', '3'], $triees, $colonne.'-'.$sens);
            }
        }
        self::assertSame(['0', '1', '2', '3'], self::positions($lignes, 'gain-desc'), 'Gain décroissant : l\'ordre de la page.');
        self::assertSame('3', self::positions($lignes, 'performance-asc')[3], 'RG-70 : Air Liquide, à « — », reste en dernier dans les deux sens.');
        self::assertSame('3', self::positions($lignes, 'performance-desc')[3]);
        self::assertSame('instrument', $crawler->filter('th button[data-premier-sens=asc]')->attr('data-colonne'), 'Premier sens de « Instrument » : de A à Z.');
        self::assertCount(8, $crawler->filter('th button[data-premier-sens=desc]'));
        self::assertSame('Lignes triées par « Instrument », dans l\'ordre alphabétique.', $crawler->filter('th button[data-colonne=instrument]')->attr('data-annonce-asc'), 'RG-72');
        self::assertSame('Lignes triées par « Instrument », dans l\'ordre alphabétique inverse.', $crawler->filter('th button[data-colonne=instrument]')->attr('data-annonce-desc'));
        self::assertSame('Lignes triées par « Gain », de la plus grande valeur à la plus petite.', $crawler->filter('th button[data-colonne=gain]')->attr('data-annonce-desc'));
        self::assertSame('Lignes triées par « Gain », de la plus petite valeur à la plus grande.', $crawler->filter('th button[data-colonne=gain]')->attr('data-annonce-asc'));
        self::assertSame('Ordre par défaut rétabli.', $crawler->filter('#liste-lignes')->attr('data-liste-defaut-value'));
        self::assertSame('1 ligne sur 4', $crawler->filter('#liste-lignes')->attr('data-liste-compte-un-value'), 'RG-74 : modèle du nombre de lignes, repris par le navigateur.');
        self::assertSame('{n} lignes sur 4', $crawler->filter('#liste-lignes')->attr('data-liste-compte-plusieurs-value'));
    }

    #[TestDox('RG-74 — « 1 ligne sur 4 », « 2 lignes sur 4 », « 3 lignes sur 4 » ; rien pour un champ vide')]
    public function testRG74NombreDeLignes(): void
    {
        $this->portefeuille();

        self::assertSame('1 ligne sur 4', $this->client->request('GET', '/?q=moet')->filter('#compte-lignes')->text());
        self::assertSame('2 lignes sur 4', $this->client->request('GET', '/?q=SA')->filter('#compte-lignes')->text());
        self::assertSame('3 lignes sur 4', $this->client->request('GET', '/?q=fr00')->filter('#compte-lignes')->text());
        self::assertCount(0, $this->client->request('GET', '/')->filter('#compte-lignes:not([hidden])'));
        self::assertCount(0, $this->client->request('GET', '/?q=+++')->filter('#compte-lignes:not([hidden])'));
    }

    #[TestDox('RG-74 — Toutes les lignes trouvées : « 4 lignes sur 4 »')]
    public function testRG74ToutesLesLignesTrouvees(): void
    {
        $this->portefeuille();

        self::assertSame('4 lignes sur 4', $this->client->request('GET', '/?q=i')->filter('#compte-lignes')->text());
    }

    #[TestDox('RG-74 — Le nombre de lignes est remis à la zone annoncée par les lecteurs d\'écran (valeur lue par le contrôleur)')]
    public function testRG74Annonce(): void
    {
        $this->portefeuille();

        $crawler = $this->client->request('GET', '/?q=SA');

        self::assertSame('2 lignes sur 4', $crawler->filter('#liste-lignes')->attr('data-liste-annonce-value'));
        self::assertSame('status', $crawler->filter('#annonce-liste')->attr('role'));
    }

    #[TestDox('RG-75 — Aucune ligne trouvée : message à la place du tableau, « Effacer la recherche » affiché, ni nombre de lignes, chiffres clés et date conservés')]
    public function testRG75AucuneLigneTrouvee(): void
    {
        $this->portefeuille();

        $crawler = $this->client->request('GET', '/?q=airbus');

        self::assertSame('Aucune ligne ne correspond à votre recherche.', $crawler->filter('#aucun-resultat:not([hidden])')->text());
        self::assertCount(0, $crawler->filter('.tableau-defilant:not([hidden])'));
        self::assertCount(0, $crawler->filter('tr.ligne:not([hidden])'));
        self::assertCount(0, $crawler->filter('#compte-lignes:not([hidden])'));
        self::assertCount(1, $crawler->filter('#effacer-recherche:not([hidden])'));
        self::assertCount(7, $crawler->filter('#chiffres-cles .chiffre'));
        self::assertSame('Derniers cours : 01/12/2026', $crawler->filter('#derniers-cours')->text());
        self::assertSame('Aucune ligne ne correspond à votre recherche.', $crawler->filter('#liste-lignes')->attr('data-liste-annonce-value'));
    }

    #[TestDox('RG-75 — Sans aucune ligne : seulement « Aucune ligne. Importez un export de votre courtier. », ni champ de recherche ni tri, même avec une recherche dans l\'adresse')]
    public function testRG75SansAucuneLigne(): void
    {
        $crawler = $this->client->request('GET', '/?q=sanofi&tri=gain.desc');

        self::assertSame('Aucune ligne. Importez un export de votre courtier.', $crawler->filter('#aucune-ligne')->text());
        self::assertCount(0, $crawler->filter('#recherche, #recherche-texte, #aucun-resultat, table, #retablir-ordre'));
    }

    #[TestDox('RG-75 — « Effacer la recherche » : caché champ vide, affiché dès qu\'il y a du texte ; il vide la recherche et garde le tri')]
    public function testRG75EffacerLaRecherche(): void
    {
        $this->portefeuille();

        $vide = $this->client->request('GET', '/?tri=gain.desc');
        self::assertCount(1, $vide->filter('#effacer-recherche[hidden]'));

        $recherche = $this->client->request('GET', '/?tri=gain.desc&q=moet');
        self::assertCount(1, $recherche->filter('#effacer-recherche:not([hidden])'));
        self::assertSame('Effacer la recherche', $recherche->filter('#effacer-recherche')->text());

        $efface = $this->client->click($recherche->filter('#effacer-recherche')->link());

        self::assertSame('', $efface->filter('#recherche-texte')->attr('value'));
        self::assertSame([self::SANOFI, self::NVIDIA, self::LVMH, self::AIR_LIQUIDE], self::ordre($efface));
        self::assertCount(1, $efface->filter('#retablir-ordre:not([hidden])'), 'Le tri est conservé.');
    }

    // RG-76 — Chiffres clés indépendants de la recherche

    #[DataProvider('recherchesDesChiffres')]
    #[TestDox('RG-76 — Recherche sur une ligne ou sur aucune : les sept chiffres clés sont ceux de tout le portefeuille')]
    public function testRG76ChiffresClesInchanges(string $recherche): void
    {
        $this->portefeuille();
        $sans = self::chiffres($this->client->request('GET', '/'));

        $avec = $this->client->request('GET', '/', ['q' => $recherche]);

        self::assertSame($sans, self::chiffres($avec));
        self::assertSame(['Valeur actuelle', 'Gain total', 'Performance annualisée', 'CW8 à flux identiques', 'Total investi', 'Total perçu', 'Argent net engagé'], $avec->filter('#chiffres-cles dt')->each(static fn (Crawler $dt): string => $dt->text()));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function recherchesDesChiffres(): iterable
    {
        yield 'RG-76 — « sanofi » (une ligne soldée)' => ['sanofi'];
        yield 'RG-76 — « lvmh »' => ['lvmh'];
        yield 'RG-76 — « airbus » (aucune ligne)' => ['airbus'];
    }

    #[TestDox('RG-76 — Gain total « — » avec ou sans la ligne au gain « — » dans le filtre')]
    public function testRG76GainTotalNonCalculable(): void
    {
        $this->portefeuille();

        self::assertSame('—', self::chiffres($this->client->request('GET', '/?q=air'))['gain-total']);
        self::assertSame('—', self::chiffres($this->client->request('GET', '/?q=sanofi'))['gain-total']);
    }

    #[TestDox('RG-76 — Filtre excluant toutes les lignes détenues ou celle au cours le plus récent : date sous le titre et « Cours du » inchangés')]
    public function testRG76DateEtCoursDu(): void
    {
        $this->portefeuille();
        $sans = $this->client->request('GET', '/');

        $sanofi = $this->client->request('GET', '/?q=sanofi');
        self::assertSame($sans->filter('#derniers-cours')->text(), $sanofi->filter('#derniers-cours')->text());
        self::assertSame('Derniers cours : 01/12/2026', $sanofi->filter('#derniers-cours')->text());

        $nvidia = $this->client->request('GET', '/?q=nvidia');
        self::assertSame('Derniers cours : 01/12/2026', $nvidia->filter('#derniers-cours')->text());
        self::assertSame('Cours du 28/11/2026', $nvidia->filter('tr.ligne .cours-ancien')->text());
    }

    // RG-61 — Chiffres clés inchangés par le tri

    #[TestDox('RG-61 — Chiffres clés inchangés par le tri, dans les deux sens')]
    public function testRG61ChiffresClesInchangesParLeTri(): void
    {
        $this->portefeuille();
        $sans = self::chiffres($this->client->request('GET', '/'));

        foreach (self::COLONNES as $colonne) {
            self::assertSame($sans, self::chiffres($this->client->request('GET', '/?tri='.$colonne.'.asc')), $colonne);
            self::assertSame($sans, self::chiffres($this->client->request('GET', '/?tri='.$colonne.'.desc')), $colonne);
        }
    }

    // RG-77 — Tri et recherche conservés

    #[TestDox('RG-77 — Le tri et la recherche sont dans l\'adresse : le formulaire et le rechargement les reprennent ; le lien « Lignes » du menu les retire')]
    public function testRG77AdresseEtMenu(): void
    {
        $this->portefeuille();

        $crawler = $this->client->request('GET', '/?tri=gain.desc&q=lvmh');

        self::assertSame('lvmh', $crawler->filter('#recherche-texte')->attr('value'));
        self::assertSame('gain.desc', $crawler->filter('#recherche button[hidden]')->attr('value'), 'La touche Entrée garde le tri.');
        self::assertSame('/', $crawler->filter('#menu-lignes')->attr('href'));
        self::assertSame([self::LVMH], self::ordre($crawler));
        self::assertSame([self::LVMH], self::ordre($this->client->request('GET', '/?tri=gain.desc&q=lvmh')));
    }

    #[TestDox('RG-77 — Adresse ou favori trié par une colonne disparue (« Quantité détenue », « Total perçu ») : tri ignoré, ordre par défaut, sans message, recherche conservée')]
    public function testRG77ColonnesDisparues(): void
    {
        $this->portefeuille();

        foreach (['quantite.desc', 'percu.asc'] as $tri) {
            $crawler = $this->client->request('GET', '/?tri='.$tri.'&q=fr00');

            self::assertSame([self::LVMH, self::AIR_LIQUIDE, self::SANOFI], self::ordre($crawler), $tri);
            self::assertCount(0, $crawler->filter('th[aria-sort]'), $tri);
            self::assertCount(0, $crawler->filter('#retablir-ordre:not([hidden])'), $tri);
            self::assertSame([], self::messages($crawler), $tri);
        }
    }

    #[TestDox('RG-77 — Tri, colonne, sens ou recherche invalides dans l\'adresse : ignorés sans message ; recherche coupée à 100 caractères')]
    public function testRG77ParametresInvalides(): void
    {
        $this->portefeuille();

        foreach (['/?tri=couleur.asc', '/?tri=gain.haut', '/?tri=gain', '/?tri[]=gain.asc', '/?q[]=lvmh'] as $adresse) {
            $crawler = $this->client->request('GET', $adresse);
            self::assertResponseIsSuccessful();
            self::assertSame([self::NVIDIA, self::LVMH, self::AIR_LIQUIDE, self::SANOFI], self::ordre($crawler), $adresse);
            self::assertSame([], self::messages($crawler), $adresse);
            self::assertCount(0, $crawler->filter('th[aria-sort]'), $adresse);
        }

        $long = $this->client->request('GET', '/', ['q' => str_repeat('a', 150)]);
        self::assertResponseIsSuccessful();
        self::assertSame(str_repeat('a', 100), $long->filter('#recherche-texte')->attr('value'));
        self::assertSame([], self::messages($long));
    }

    #[TestDox('RG-77 — « Actualiser les cours » pendant un tri par « Gain » et la recherche « lvmh » : message de RG-16, liste toujours triée et filtrée')]
    public function testRG77ActualisationConserveLEtat(): void
    {
        $this->portefeuille();
        CoursEnMemoire::definir(self::LVMH, '700', 'EUR', '2026-12-01');
        CoursEnMemoire::definir(self::NVIDIA, '180', 'EUR', '2026-12-01');
        CoursEnMemoire::definir(self::AIR_LIQUIDE, '150', 'EUR', '2026-12-01');
        $crawler = $this->client->request('GET', '/?tri=gain.desc&q=lvmh');

        $this->client->submit($crawler->selectButton('Actualiser les cours')->form());

        self::assertResponseRedirects('/?tri=gain.desc&q=lvmh');
        $apres = $this->client->followRedirect();
        self::assertSame(['Cours actualisés : 3 sur 3.'], self::messages($apres));
        self::assertSame([self::LVMH], self::ordre($apres));
        self::assertSame('descending', $apres->filter('th[aria-sort]')->attr('aria-sort'));
        self::assertSame('lvmh', $apres->filter('#recherche-texte')->attr('value'));
    }

    #[TestDox('RG-77 — « Actualiser les cours » sans tri ni recherche : retour sur « / », sans paramètre')]
    public function testRG77ActualisationSansEtat(): void
    {
        $this->portefeuille();

        self::assertCount(1, $this->actualiserLesCours()->filter('#liste-lignes'));
    }

    #[TestDox('RG-77 — « Importer » : la boîte et la page de secours reçoivent le tri et la recherche ; l\'import redirige vers la liste dans le même état, nouvelles lignes non correspondantes masquées avec le nombre de lignes')]
    public function testRG77ImportConserveLEtat(): void
    {
        $this->portefeuille();
        $liste = $this->client->request('GET', '/?tri=gain.desc&q=sanofi');

        $ouvreur = $liste->filter('button.importer')->form();
        self::assertSame(['tri' => 'gain.desc', 'q' => 'sanofi'], array_intersect_key($ouvreur->getValues(), ['tri' => 1, 'q' => 1]));

        $boite = $this->client->submit($ouvreur);
        self::assertStringContainsString('tri=gain.desc&q=sanofi', (string) $boite->filter('#formulaire-import')->attr('action'));
        $annuler = $boite->filter('#formulaire-annulation input[type=hidden]')->each(static fn (Crawler $i): array => [$i->attr('name'), $i->attr('value')]);
        self::assertSame([['tri', 'gain.desc'], ['q', 'sanofi']], $annuler, 'L\'« Annuler » de la page de secours revient à la liste dans le même état.');

        $export = Classeur::operations([
            Classeur::operation('9001', '05/01/2024', 'TotalEnergies SE', 'TTE:xpar', 'FR0000120271', 'EUR', 'Acheter', 1, '50.00 EUR', -50),
        ]);
        $formulaire = $boite->filter('#formulaire-import')->form();
        $this->client->request('POST', $formulaire->getUri(), $formulaire->getPhpValues(), ['import' => ['fichiers' => [new UploadedFile($export, 'export.xlsx', null, \UPLOAD_ERR_OK, true)]]]);

        self::assertResponseRedirects('/?tri=gain.desc&q=sanofi');
        $apres = $this->client->followRedirect();
        self::assertSame([self::SANOFI], self::ordre($apres));
        self::assertSame('1 ligne sur 5', $apres->filter('#compte-lignes:not([hidden])')->text());
        self::assertCount(1, self::messages($apres));
    }

    #[TestDox('RG-77 — Retour à la liste après « Cette ligne n\'existe plus » (RG-37) : ordre par défaut, sans recherche')]
    public function testRG77LigneInexistante(): void
    {
        $this->portefeuille();

        $this->client->request('GET', '/ligne/999999');

        self::assertResponseRedirects('/');
    }

    #[TestDox('RG-71 / C4 — « Rétablir l’ordre par défaut » est un lien vers la liste sans tri (recherche conservée, aucun paramètre vide) ; le bouton par défaut de Entrée n’envoie pas « tri » en ordre par défaut')]
    public function testRG71RG77AdressesPropres(): void
    {
        $this->portefeuille();

        $trie = $this->client->request('GET', '/?tri=gain.desc&q=fr00');
        self::assertSame('/?q=fr00', $trie->filter('#retablir-ordre')->attr('href'));

        $defaut = $this->client->request('GET', '/?q=fr00');
        self::assertNull($defaut->filter('#recherche button[hidden]')->attr('name'), 'Sans tri, le bouton par défaut n’envoie aucun paramètre « tri ».');
        self::assertSame('/', $this->client->request('GET', '/?tri=gain.desc')->filter('#retablir-ordre')->attr('href'));
    }

    // RG-78 — Message d'une action (côté serveur : affiché une fois, jamais rejoué par une recherche ou un tri)

    #[TestDox('RG-78 — Recherche après une actualisation : le message s’affiche une seule fois ; la page de recherche suivante n’en porte plus (sans JavaScript, il disparaît au premier rechargement)')]
    public function testRG78MessageUneSeuleFois(): void
    {
        $this->portefeuille();
        $liste = $this->client->request('GET', '/');
        $this->client->submit($liste->selectButton('Actualiser les cours')->form());
        $apres = $this->client->followRedirect();
        self::assertStringContainsString('Cours actualisés', self::messages($apres)[0], 'Message de succès, suivi des avertissements « Cours indisponible ».');

        foreach (['/?q=nv', '/?tri=gain.desc', '/?q=nv&tri=gain.desc', '/?q=airbus'] as $adresse) {
            self::assertSame([], self::messages($this->client->request('GET', $adresse)), $adresse);
        }
    }

    #[TestDox('RG-78 — Message « Cette ligne n’existe plus » (RG-37) : affiché une fois sur la liste, absent des recherches et tris suivants')]
    public function testRG78MessageLigneInexistante(): void
    {
        $this->portefeuille();
        $this->client->request('GET', '/ligne/999999');

        $liste = $this->client->followRedirect();

        self::assertSame([LigneController::LIGNE_SUPPRIMEE], self::messages($liste));
        self::assertSame([], self::messages($this->client->request('GET', '/?q=sanofi')));
    }

    // Jeu de données

    private function portefeuille(): void
    {
        $import = self::nouvelImport();

        $sanofi = F::ligne('Sanofi', self::SANOFI, '95', '2026-11-30');
        $this->enregistrer($sanofi, [
            F::transfert($sanofi, '2021-01-05', '30', '-2400.00', $import),
            F::dividende($sanofi, '2022-05-10', '100.80', $import),
            F::vente($sanofi, '2024-03-01', '30', '2696.50', $import),
        ]);

        $lvmh = F::ligne('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH, '396.75', '2026-12-01');
        $this->enregistrer($lvmh, [F::achat($lvmh, '2026-06-01', '2', '-1300.00', $import)]);

        $nvidia = F::ligne('NVIDIA Corp.', self::NVIDIA, '150', '2026-11-28');
        $this->enregistrer($nvidia, [F::achat($nvidia, '2023-01-10', '5', '-925.30', $import)]);

        $air = F::ligne('Air Liquide SA', self::AIR_LIQUIDE);
        $this->enregistrer($air, [F::achat($air, '2024-02-10', '8', '-1000.00', $import)]);
    }

    /**
     * Position de chaque ligne rendue dans un des tris (attribut « data-tri-… »).
     *
     * @return list<string>
     */
    private static function positions(Crawler $lignes, string $tri): array
    {
        return $lignes->each(static fn (Crawler $tr): string => (string) $tr->attr('data-tri-'.$tri));
    }

    /**
     * Codes ISIN des lignes affichées, dans l'ordre.
     *
     * @return list<string>
     */
    private static function ordre(Crawler $crawler): array
    {
        return $crawler->filter('tr.ligne:not([hidden])')->each(static fn (Crawler $tr): string => (string) $tr->attr('data-isin'));
    }

    /**
     * @return array<string, string>
     */
    private static function chiffres(Crawler $crawler): array
    {
        $chiffres = [];
        foreach (['total-investi', 'total-percu', 'argent-net-engage', 'valeur-actuelle', 'gain-total', 'performance', 'cw8'] as $nom) {
            $chiffres[$nom] = $crawler->filter('#chiffre-'.$nom.' dd')->first()->text();
        }

        return $chiffres;
    }
}
