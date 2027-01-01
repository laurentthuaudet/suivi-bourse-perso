<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\ActionsRecues;
use App\Entity\EffetTitres;
use App\Enum\TypeOperation;
use App\Tests\Support\ClasseurExport;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\DomCrawler\Form;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouterInterface;

/**
 * La période suit le tri et la recherche dans tous les liens, formulaires et redirections servis par le serveur (RG-298, RG-77), données
 * fictives : nous sommes le 09/12/2026.
 *
 * Les pages sont balayées entières : un lien ou un formulaire ajouté sans les paramètres fait échouer le test. Les exceptions sont nommées.
 */
final class TransportPeriodeTest extends TestFonctionnel
{
    private const array RACCOURCI = ['tri' => 'gain.desc', 'q' => 'a', 'periode' => '1an'];
    private const array DATES = ['tri' => 'gain.desc', 'q' => 'a', 'debut' => '2024-03-04', 'fin' => '2025-12-31'];

    /** Seul lien vers la liste qui revient à « Depuis le début » sans tri ni recherche (RG-77). */
    private const string MENU = 'menu-lignes';

    /** Liens dont le rôle est de retirer un des paramètres : la recherche, ou le tri. */
    private const array RETRAITS = ['effacer-recherche' => 'q', 'retablir-ordre' => 'tri'];

    /** Le choix de la période la change : ses raccourcis et son formulaire gardent tri et recherche, et portent leur propre période. */
    private const string FORMULAIRE_PERIODE = 'formulaire-periode';
    private const array PARAMETRES_DE_PERIODE = ['periode' => '', 'debut' => '', 'fin' => ''];

    protected static function horlogeSimulee(): MockClock
    {
        return new MockClock('2026-12-09 10:00:00', 'UTC');
    }

    /**
     * @param array<string, string> $parametres
     */
    #[DataProvider('adresses')]
    #[TestDox('RG-298 — Tous les liens et formulaires de la liste, des panneaux et des boîtes gardent tri, recherche et période')]
    public function testRG298LiensDesPages(array $parametres): void
    {
        $ids = $this->donnees();
        $requete = '?'.http_build_query($parametres);

        $pages = ['/'.$requete => []];
        // L'ancien titre n'a pas de panneau : son adresse redirige (CL-101).
        foreach (array_diff_key($ids, ['ancien' => 0]) as $id) {
            $pages['/ligne/'.$id.$requete] = [];
            $pages['cadre /ligne/'.$id.$requete] = ['HTTP_TURBO_FRAME' => 'panneau'];
        }

        $routes = [];
        $boites = [];
        foreach ($pages as $adresse => $serveur) {
            $adresse = str_replace('cadre ', '', $adresse);
            $page = $this->client->request('GET', $adresse, server: $serveur + ['HTTP_TURBO_FRAME' => '']);
            self::assertResponseIsSuccessful();
            foreach ($this->verifierLesCibles($page, $adresse, $parametres) as $cible) {
                $routes[$cible['route']] = true;
                if ($cible['boite']) {
                    $boites[$cible['adresse']] = true;
                }
            }
        }

        // Toutes les boîtes ouvertes par un bouton des pages, quelles qu'elles soient.
        self::assertNotSame([], $boites);
        foreach (array_keys($boites) as $adresse) {
            $page = $this->client->request('GET', $adresse);
            self::assertResponseIsSuccessful();
            foreach ($this->verifierLesCibles($page, $adresse, $parametres) as $cible) {
                $routes[$cible['route']] = true;
            }
        }

        // Le jeu de données montre un lien ou un bouton de chaque route : aucune n'échappe au balayage.
        self::assertSame([], array_values(array_diff(array_keys($this->routes()), array_keys($routes))));
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function adresses(): iterable
    {
        yield 'raccourci « 1 an »' => [self::RACCOURCI];
        yield 'deux dates' => [self::DATES];
    }

    #[TestDox('RG-298 — CL-99 : chaque route de ligne, d\'import et d\'actualisation est couverte par un cas de redirection')]
    public function testRG298RoutesCouvertes(): void
    {
        $couvertes = array_map(static fn (array $cas): string => $cas[0], array_values(iterator_to_array(self::actions())));
        $routes = array_keys($this->routes());
        sort($couvertes);
        sort($routes);

        self::assertSame($routes, $couvertes);
    }

    /**
     * @param array<string, string> $champs fin du nom d'un champ de la boîte => valeur
     */
    #[DataProvider('actions')]
    #[TestDox('RG-298 — CL-99 : action acceptée, refusée ou annulée, la liste ou le panneau gardent tri, recherche et période')]
    public function testRG298Redirections(string $route, string $nature, array $champs = []): void
    {
        $ids = $this->donnees();
        $panneau = '/ligne/'.$ids['alpha'].'?'.http_build_query(self::DATES);

        if ('consultation' === $nature) {
            $adresse = 'ligne_liste' === $route ? '/?'.http_build_query(self::DATES) : $panneau;
            $page = $this->client->request('GET', $adresse);
            self::assertResponseIsSuccessful();
            $this->verifierLesCibles($page, $adresse, self::DATES);

            return;
        }

        // Refusée : page expirée. Un bouton revient sur le panneau, une boîte reste ouverte avec son bouton « Annuler ».
        $formulaire = $this->formulaireDe($route, $nature, $panneau, $champs, $ids);
        $this->expirerLaPage();
        $page = $this->envoyer($nature, $formulaire);
        if ($this->client->getResponse()->isRedirect()) {
            $this->verifierLaRedirection();
        } else {
            self::assertResponseStatusCodeSame(422);
            self::assertGreaterThan(0, $page->filter('#formulaire-annulation input[type="hidden"]')->count());
            $this->verifierLesCibles($page, $panneau, self::DATES);
        }

        $this->client->setServerParameter('HTTP_SEC_FETCH_SITE', 'same-origin');
        $this->envoyer($nature, $this->formulaireDe($route, $nature, $panneau, $champs, $ids));
        $this->verifierLaRedirection();
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2?: array<string, string>}>
     */
    public static function actions(): iterable
    {
        yield 'liste' => ['ligne_liste', 'consultation'];
        yield 'panneau' => ['ligne_panneau', 'consultation'];
        yield 'Exclure' => ['ligne_operation_exclure', 'bouton'];
        yield 'Réintégrer' => ['ligne_operation_reintegrer', 'bouton'];
        yield 'Tout réintégrer' => ['ligne_reintegrer_tout', 'bouton'];
        yield 'Marquer comme traité' => ['ligne_operation_traiter', 'bouton'];
        yield 'Remettre à traiter' => ['ligne_operation_a_traiter', 'bouton'];
        yield 'Annuler l\'effet' => ['ligne_effet_annuler', 'bouton'];
        yield 'Annuler les actions reçues' => ['ligne_actions_recues_annuler', 'bouton'];
        yield 'Actualiser les cours' => ['cours_actualiser', 'liste'];
        yield 'Ratio' => ['ligne_ratio_division', 'boite', ['[ratio]' => '3']];
        yield 'Effet' => ['ligne_effet', 'boite', ['[nombre]' => '50']];
        yield 'Rattacher' => ['ligne_rattachement', 'boite', ['[titre]' => 'beta', '[date]' => '2026-01-05', '[nombre]' => '5']];
        yield 'Modifier le rattachement' => ['ligne_rattachement_modifier', 'boite', ['[nombre]' => '11']];
        yield 'Actions reçues' => ['ligne_actions_recues', 'boite', ['[nombre]' => '13']];
        yield 'Importer' => ['import', 'import'];
    }

    #[TestDox('RG-298 / RG-37 — CL-100 : ligne supprimée entre-temps, la liste s\'affiche avec la période')]
    public function testRG298LigneSupprimee(): void
    {
        foreach ($this->routes() as $nom => $route) {
            if (!str_starts_with($nom, 'ligne_') || 'ligne_liste' === $nom) {
                continue;
            }
            $chemin = preg_replace(['/\{id\}/', '/\{\w+\}/'], ['999999', '1'], $route->getPath());
            self::assertIsString($chemin);
            $this->client->request($route->getMethods()[0], $chemin.'?'.http_build_query(self::DATES));

            $this->verifierLaRedirection('/');
        }
    }

    #[TestDox('RG-298 / RG-228 — CL-101 : l\'adresse d\'un ancien titre ouvre le panneau de sa ligne, même période')]
    public function testRG298AncienTitre(): void
    {
        $ids = $this->donnees();
        $this->client->request('GET', '/ligne/'.$ids['ancien'].'?'.http_build_query(self::DATES));

        $this->verifierLaRedirection('/ligne/'.$ids['alpha']);
    }

    #[TestDox('RG-77 / RG-298 — CL-98 : période conservée au rechargement, après « Importer » et « Actualiser les cours »')]
    public function testRG77PeriodeConservee(): void
    {
        $this->donnees();
        $adresse = '/?'.http_build_query(self::DATES);
        $premiere = $this->client->request('GET', $adresse);
        $recharge = $this->client->request('GET', $adresse);
        self::assertSame($premiere->filter('#lignes tr.ligne .instrument a')->extract(['href']), $recharge->filter('#lignes tr.ligne .instrument a')->extract(['href']));

        $this->client->submit($recharge->selectButton('Actualiser les cours')->form());
        $this->verifierLaRedirection('/');

        $this->envoyer('import', $this->formulaireDe('import', 'import', $adresse, [], []));
        $this->verifierLaRedirection('/');
    }

    #[TestDox('RG-298 — Exclusion depuis le panneau puis fermeture : la liste est toujours sur « 3 ans », chiffres à jour (scénario)')]
    public function testRG298ExclusionDepuisLePanneau(): void
    {
        $ids = $this->donnees();
        $panneau = '/ligne/'.$ids['alpha'].'?periode=3ans';
        $avant = $this->client->request('GET', '/?periode=3ans');
        $percu = self::cellule($avant, 'FR0000000001', 'total-investi');

        $this->client->submit($this->formulaireDe('ligne_operation_exclure', 'bouton', $panneau, [], $ids));
        $this->client->followRedirect();
        $fermeture = $this->client->getCrawler()->filter('#fermer-panneau')->attr('href');
        self::assertSame('/?periode=3ans', $fermeture);
        $apres = $this->client->request('GET', $fermeture);

        // Le premier bouton « Exclure » est celui du premier achat : le total investi change.
        self::assertNotSame($percu, self::cellule($apres, 'FR0000000001', 'total-investi'));
    }

    #[TestDox('RG-298 / RG-77 — Retour par le menu « Lignes » : « Depuis le début » (scénario)')]
    public function testRG298RetourParLeMenu(): void
    {
        $this->donnees();
        $page = $this->client->request('GET', '/?periode=1an');

        self::assertSame('/', $page->filter('#'.self::MENU)->attr('href'));
    }

    /**
     * Alpha porte tous les boutons du panneau ; Beta est une autre ligne, Delta a reçu des actions d'Alpha, un ancien titre est rattaché à Alpha.
     *
     * @return array{alpha: int, beta: int, delta: int, ancien: int}
     */
    private function donnees(): array
    {
        $import = self::nouvelImport();
        $alpha = F::ligne('Alpha', 'FR0000000001', '12', '2026-12-08');
        $scission = F::operation($alpha, TypeOperation::Scission, '2025-09-08', null, null, $import);
        $avecEffet = F::operation($alpha, TypeOperation::Regroupement, '2025-07-07', null, null, $import);
        $this->enregistrer($alpha, [
            F::achat($alpha, '2024-01-08', '100', '-1000', $import),
            F::achat($alpha, '2024-02-05', '100', '-1100', $import),
            F::division($alpha, '2024-06-03', '2', $import),
            F::exclue(F::dividende($alpha, '2025-03-03', '10', $import)),
            F::exclue(F::dividende($alpha, '2025-04-01', '11', $import)),
            F::operation($alpha, TypeOperation::Regroupement, '2025-05-05', null, null, $import),
            F::traite(F::operation($alpha, TypeOperation::Change, '2025-06-02', null, null, $import)),
            $avecEffet,
            $scission,
            F::dividende($alpha, '2026-02-02', '20', $import),
        ]);
        $beta = F::ligne('Beta', 'FR0000000009', '50', '2026-12-08');
        $this->enregistrer($beta, [F::achat($beta, '2024-01-08', '10', '-400', $import)]);
        $ancien = F::ligne('Alpha ancienne', 'FR0000000006');
        $this->enregistrer($ancien, [F::achat($ancien, '2024-01-08', '20', '-600', $import)]);
        $delta = F::ligne('Delta', 'FR0000000027', '27.50', '2026-12-08');
        $this->enregistrer($delta, []);

        $em = $this->entityManager();
        $em->persist(EffetTitres::deLEvenement($avecEffet, null, F::nombre('410'), F::nombre('205')));
        $em->persist(EffetTitres::rattachement($ancien, $alpha, new \DateTimeImmutable('2025-01-06'), F::nombre('20'), F::nombre('10')));
        $em->persist(new ActionsRecues($scission, $delta, F::nombre('12')));
        $em->flush();

        $id = static fn (?int $id): int => $id ?? throw new \LogicException('Ligne non enregistrée.');
        $ids = ['alpha' => $id($alpha->getId()), 'beta' => $id($beta->getId()), 'delta' => $id($delta->getId()), 'ancien' => $id($ancien->getId())];
        $em->clear();

        return $ids;
    }

    /**
     * Routes concernées par la période : celles des lignes, l'import et l'actualisation des cours.
     *
     * @return array<string, Route>
     */
    private function routes(): array
    {
        $routeur = static::getContainer()->get(RouterInterface::class);

        return array_filter(
            $routeur->getRouteCollection()->all(),
            static fn (string $nom): bool => str_starts_with($nom, 'ligne_') || 'import' === $nom || 'cours_actualiser' === $nom,
            \ARRAY_FILTER_USE_KEY,
        );
    }

    private function route(string $methode, string $chemin): ?string
    {
        $routeur = static::getContainer()->get(RouterInterface::class);
        try {
            $route = new UrlMatcher($routeur->getRouteCollection(), new RequestContext(method: $methode))->match($chemin)['_route'] ?? null;
        } catch (ExceptionInterface) {
            return null;
        }

        return \is_string($route) && isset($this->routes()[$route]) ? $route : null;
    }

    /**
     * Liens et formulaires d'une page qui mènent à une route concernée, chacun vérifié.
     *
     * @param array<string, string> $attendus
     *
     * @return list<array{route: string, adresse: string, boite: bool}>
     */
    private function verifierLesCibles(Crawler $page, string $courante, array $attendus): array
    {
        $cibles = [];
        foreach ($page->filter('a[href], form') as $element) {
            \assert($element instanceof \DOMElement);
            $identifiant = $element->getAttribute('id');
            if (self::MENU === $identifiant) {
                continue;
            }
            $formulaire = 'form' === $element->tagName;
            $methode = $formulaire ? strtoupper($element->getAttribute('method') ?: 'GET') : 'GET';
            $adresse = $formulaire ? ($element->getAttribute('action') ?: $courante) : $element->getAttribute('href');
            $chemin = parse_url($adresse, \PHP_URL_PATH);
            $route = \is_string($chemin) && '' !== $chemin ? $this->route($methode, $chemin) : null;
            if (null === $route) {
                continue;
            }

            $parametres = [];
            if ($formulaire && 'GET' === $methode) {
                // Un formulaire GET ne garde pas les paramètres de son « action » : seuls ses champs partent, avec son premier bouton nommé.
                $champs = new Crawler($element);
                foreach ($champs->filter('input[name], button[name][type="submit"]') as $champ) {
                    \assert($champ instanceof \DOMElement);
                    $parametres[$champ->getAttribute('name')] ??= $champ->getAttribute('value');
                }
                $adresse = $chemin.'?'.http_build_query($parametres);
            } else {
                parse_str((string) parse_url($adresse, \PHP_URL_QUERY), $parametres);
            }

            $voulus = $attendus;
            if (isset(self::RETRAITS[$identifiant])) {
                unset($voulus[self::RETRAITS[$identifiant]]);
                self::assertArrayNotHasKey(self::RETRAITS[$identifiant], $parametres, $identifiant);
            }
            $obtenus = array_intersect_key($parametres, $attendus);
            $raccourci = !$formulaire && new Crawler($element)->closest('.raccourcis') instanceof Crawler;
            if ($raccourci || self::FORMULAIRE_PERIODE === $identifiant) {
                $periode = array_intersect_key($parametres, self::PARAMETRES_DE_PERIODE);
                if ($raccourci) {
                    self::assertContains($periode, [[], ['periode' => 'annee'], ['periode' => '1an'], ['periode' => '3ans']], $adresse);
                } else {
                    self::assertSame(['debut', 'fin'], array_keys($periode), $adresse);
                }
                $voulus = array_diff_key($voulus, self::PARAMETRES_DE_PERIODE);
                $obtenus = array_diff_key($obtenus, self::PARAMETRES_DE_PERIODE);
            }
            self::assertEquals($voulus, $obtenus, \sprintf('%s %s sur %s', $route, $adresse, $courante));
            $cibles[] = ['route' => $route, 'adresse' => $adresse, 'boite' => $formulaire && 'boite' === $element->getAttribute('data-turbo-frame')];
        }
        self::assertNotSame([], $cibles, $courante);

        return $cibles;
    }

    /**
     * Le formulaire qui envoie l'action d'une route, atteint comme par l'utilisateur : bouton du panneau ou de la liste, ou boîte ouverte
     * depuis le panneau puis remplie.
     *
     * @param array<string, string> $champs
     * @param array<string, int>    $ids
     */
    private function formulaireDe(string $route, string $nature, string $adresse, array $champs, array $ids): Form
    {
        $page = $this->client->request('GET', 'import' === $nature || 'liste' === $nature ? '/?'.parse_url($adresse, \PHP_URL_QUERY) : $adresse, server: ['HTTP_TURBO_FRAME' => 'liste' === $nature || 'import' === $nature ? '' : 'panneau']);
        self::assertResponseIsSuccessful();
        $noeud = $page->filter('form')->reduce(function (Crawler $f) use ($route): bool {
            $chemin = parse_url((string) $f->attr('action'), \PHP_URL_PATH);

            return \is_string($chemin) && $route === $this->route(strtoupper((string) ($f->attr('method') ?? 'GET')) ?: 'GET', $chemin);
        })->first();
        if ('import' === $nature) {
            $noeud = $page->filter('#ouvrir-import');
        }
        self::assertCount(1, $noeud, 'Aucun formulaire pour '.$route.'.');
        $formulaire = $noeud->filter('button')->form();
        if ('bouton' === $nature || 'liste' === $nature) {
            return $formulaire;
        }

        $boite = $this->client->submit($formulaire);
        self::assertResponseIsSuccessful();
        $formulaire = $boite->filter('form.boite-formulaire button[type="submit"]')->form();
        $formulaire->disableValidation();
        foreach ($formulaire->all() as $nom => $champ) {
            foreach ($champs as $fin => $valeur) {
                if (str_ends_with((string) $nom, $fin)) {
                    $champ->setValue(isset($ids[$valeur]) ? (string) $ids[$valeur] : $valeur);
                }
            }
        }

        return $formulaire;
    }

    /**
     * Envoie le formulaire ; celui de l'import est joint d'un export d'un achat, le choix d'un fichier n'étant pas simulable par le formulaire.
     */
    private function envoyer(string $nature, Form $formulaire): Crawler
    {
        if ('import' !== $nature) {
            return $this->client->submit($formulaire);
        }
        $fichier = ClasseurExport::operations([ClasseurExport::operation('T1', '02/03/2026', 'Beta', 'BET:xpar', 'FR0000000009', 'EUR', 'Acheter', 1, '50', -50)]);

        return $this->client->request('POST', $formulaire->getUri(), $formulaire->getPhpValues(), ['import' => ['fichiers' => [self::fichier($fichier)]]]);
    }

    private function verifierLaRedirection(?string $chemin = null): void
    {
        self::assertResponseRedirects();
        $cible = (string) $this->client->getResponse()->headers->get('Location');
        if (null !== $chemin) {
            self::assertSame($chemin, parse_url($cible, \PHP_URL_PATH));
        }
        $parametres = [];
        parse_str((string) parse_url($cible, \PHP_URL_QUERY), $parametres);

        self::assertEquals(self::DATES, array_intersect_key($parametres, self::DATES), $cible);
    }
}
