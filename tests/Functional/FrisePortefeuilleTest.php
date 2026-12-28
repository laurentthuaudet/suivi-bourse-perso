<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Cours\DivisionPubliee;
use App\Cours\EtatHistorique;
use App\Entity\Ligne;
use App\Enum\TypeOperation;
use App\Repository\CoursLigneRepository;
use App\Repository\EtatHistoriqueLigneRepository;
use App\Tests\Double\HistoriqueCw8EnMemoire;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use App\Tests\Support\JeuDEssai as Jeu;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Bridge\Doctrine\DataCollector\DoctrineDataCollector;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpKernel\Profiler\Profile;

/**
 * Frise du portefeuille dans la liste des lignes (RG-196 à RG-213, RG-76) : emplacement, données transmises au dessin, messages, légende,
 * mise à jour après une écriture et nombre de requêtes. Le dessin est vérifié dans Chrome (tests/Navigateur/FrisePortefeuilleTest.php) ; nous sommes le 10/12/2026.
 */
final class FrisePortefeuilleTest extends TestFonctionnel
{
    private const string SANOFI = 'FR0000120578';
    private const string LVMH = 'FR0000121014';
    private const string NVIDIA = 'US67066G1040';
    private const string REPERE = 'debut_de_la_liste';

    protected function setUp(): void
    {
        parent::setUp();
        Clock::set(new MockClock('2026-12-10 10:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Clock::set(new NativeClock());
        parent::tearDown();
    }

    #[TestDox('RG-196 — La section « Frise du portefeuille » est entre les chiffres clés et le champ de recherche ; axe, bandes et courbes décodés (scénario « Une ligne détenue et une ligne soldée »)')]
    public function testRG196Emplacement(): void
    {
        $this->sanofiEtLvmh();

        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        $ids = $crawler->filter('#page-liste > *')->each(static fn (Crawler $e): string => $e->attr('id') ?? '');
        $frise = array_search('frise-portefeuille', $ids, true);
        self::assertIsInt($frise);
        self::assertSame('chiffres-cles', $ids[$frise - 1]);
        self::assertSame('liste-lignes', $ids[$frise + 1]);
        self::assertCount(1, $crawler->filter('#liste-lignes #recherche'));
        self::assertSame('Frise du portefeuille', $crawler->filter('#titre-frise-portefeuille')->text());
        self::assertSame('Frise du portefeuille', $crawler->filter('#frise-portefeuille canvas')->attr('aria-label'));
        $donnees = self::donnees($crawler);
        self::assertSame(self::jour('2021-01-05'), $donnees['debut']);
        self::assertSame(self::jour('2026-12-10'), $donnees['fin']);
        self::assertSame([[self::jour('2021-01-05'), self::jour('2024-03-01')], [self::jour('2025-02-03'), self::jour('2026-12-10')]], $donnees['bandes']);
        self::assertNotNull($donnees['ligne']);
        self::assertNotNull($donnees['cw8']);
        self::assertSame('Valeur du portefeuille', $crawler->filter('#frise-portefeuille [data-controller="frise"]')->attr('data-frise-libelle-valeur-value'));
        self::assertSame(['Période de détention', 'Argent net engagé', 'Valeur du portefeuille', 'CW8 à flux identiques', 'Valeur actuelle', 'Achat ou transfert entrant', 'Vente', 'Dividende ou autre somme'], self::legende($crawler));
    }

    #[TestDox('RG-196 — Aucune ligne : pas de section, seul le message de RG-08')]
    public function testRG196AucuneLigne(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertCount(0, $crawler->filter('#frise-portefeuille'));
        self::assertSelectorTextContains('#aucune-ligne', 'Aucune ligne.');
    }

    #[TestDox('RG-76 — Recherche « sanofi » : la frise garde les mêmes données, courbes et légende que sans recherche (scénario « Frise pendant une recherche »)')]
    public function testRG76FriseIgnoreLaRecherche(): void
    {
        $this->sanofiEtLvmh();

        $sans = $this->client->request('GET', '/');
        $avant = $sans->filter('#frise-portefeuille')->html();
        $avec = $this->client->request('GET', '/?q=sanofi');

        self::assertSame($avant, $avec->filter('#frise-portefeuille')->html());
        self::assertCount(1, $avec->filter('tr.ligne:not([hidden])'));
    }

    #[TestDox('RG-196 — Exclusion d\'un dividende, ratio enregistré, suppression d\'un import : la liste affichée ensuite en tient compte')]
    public function testRG196MiseAJourApresEcriture(): void
    {
        [$sanofi] = $this->sanofiEtLvmh();

        $panneau = $this->client->request('GET', '/ligne/'.$sanofi->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        $bouton = $panneau->filter('button[aria-label="Exclure : Dividende du 10/05/2022"]');
        self::assertCount(1, $bouton);
        $this->client->submit($bouton->form());
        $apresExclusion = $this->client->request('GET', '/');
        self::assertNotContains('10/05/2022', array_column(self::tableau(self::donnees($apresExclusion)['operations']), 'd'));

        $panneau = $this->client->request('GET', '/ligne/'.$sanofi->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        $this->client->submit($panneau->filter('button[aria-label="Réintégrer : Dividende du 10/05/2022"]')->form());
        self::assertContains('10/05/2022', array_column(self::tableau(self::donnees($this->client->request('GET', '/'))['operations']), 'd'));

        $this->supprimerImport($this->dernierImport());
        self::assertCount(0, $this->client->request('GET', '/')->filter('#frise-portefeuille'));
    }

    #[TestDox('RG-196 — Import d\'un fichier par la route d\'import : la liste affichée en redirection a une frise recalculée, avec le dividende importé (cas limite « import », C3)')]
    public function testRG196MiseAJourApresImport(): void
    {
        $this->sanofiEtLvmh();
        $avant = $this->client->request('GET', '/');
        self::assertNotContains('15/06/2023', array_column(self::tableau(self::donnees($avant)['operations']), 'd'));
        $dividende = Classeur::titre('15/06/2023', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'Dividende en espèces', 50.5);

        $apres = $this->importer(Classeur::titres([$dividende]));

        self::assertSame(['1 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], $apres->filter('#messages .message')->each(static fn (Crawler $m): string => $m->text()));
        $donnees = self::donnees($apres);
        self::assertContains('15/06/2023', array_column(self::tableau($donnees['operations']), 'd'), 'Le dividende importé est sur la frise.');
        self::assertNotSame(self::donnees($avant)['operations'], $donnees['operations']);
        self::assertSame(self::jour('2021-01-05'), $donnees['debut']);
        self::assertSame(self::jour('2026-12-10'), $donnees['fin']);
    }

    #[TestDox('RG-205 — Division sans ratio : ligne écartée et nommée ; ratio enregistré : plus de message, ligne prise en compte')]
    public function testRG205RatioEnregistre(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA, '150', '2026-12-08');
        $import = self::nouvelImport();
        $division = F::division($ligne, '2024-06-10', null, $import);
        $this->enregistrer($ligne, [F::achat($ligne, '2023-01-10', '5', '-925.30', $import), $division]);
        $this->conserverCoursCw8(['2023-01-10' => '80', '2026-12-08' => '120']);
        $this->conserver($ligne, ['2023-01-10' => '185', '2026-12-08' => '150'], [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1'))]);

        $avant = $this->client->request('GET', '/');
        self::assertSame(['Valeur de NVIDIA Corp. non tracée : la ligne est écartée des courbes. Ouvrez sa frise pour en voir la raison.'], self::messagesDe($avant, 'ligne-ecartee'));

        $division->definirRatio(F::nombre('10'));
        $this->entityManager()->flush();
        $apres = $this->client->request('GET', '/');

        self::assertSame([], self::messagesDe($apres, 'ligne-ecartee'));
        self::assertNotNull(self::donnees($apres)['ligne']);
    }

    #[TestDox('RG-206 / RG-205 / RG-213 — Ordre des messages sous la frise : RG-206, RG-205, RG-213')]
    public function testOrdreDesMessages(): void
    {
        HistoriqueCw8EnMemoire::reinitialiser();
        $ecartee = F::ligne('Écartée', 'FR0000000001', '100', '2026-12-08');
        $nvidia = F::ligne('NVIDIA Corp.', self::NVIDIA, '150', '2026-12-08');
        $import = self::nouvelImport();
        $this->enregistrer($ecartee, [F::achat($ecartee, '2024-01-02', '1', '-100', $import)]);
        $this->enregistrer($nvidia, [F::achat($nvidia, '2024-01-02', '1', '-100', $import)]);
        $this->conserver($nvidia, ['2024-01-02' => '100', '2026-12-08' => '150'], [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1'))]);

        $crawler = $this->client->request('GET', '/');

        $ids = $crawler->filter('#frise-portefeuille .frise-graphique > p')->each(static fn (Crawler $p): string => preg_replace('/-\d+$/', '', $p->attr('id') ?? '') ?? '');
        self::assertSame(['frise-portefeuille-cours-inconnu', 'frise-portefeuille-ligne-ecartee', 'frise-portefeuille-division-non-suivie'], $ids);
    }

    #[TestDox('RG-209 — Toutes les opérations exclues : message à la place du graphique, sans toile, sans <noscript> ni légende')]
    public function testRG209SansFlux(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);
        $this->enregistrer($ligne, [F::exclue(F::achat($ligne, '2024-01-02', '1', '-100', self::nouvelImport()))]);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('Aucun flux retenu pour le calcul : la frise ne peut pas être tracée.', $crawler->filter('#frise-portefeuille-sans-flux')->text());
        self::assertCount(0, $crawler->filter('#frise-portefeuille canvas'));
        self::assertCount(0, $crawler->filter('#frise-portefeuille-sans-javascript'));
        self::assertCount(0, $crawler->filter('#frise-portefeuille-legende'));
        self::assertCount(0, $crawler->filter('#frise-portefeuille [data-controller="frise"]'));
        self::assertCount(0, $crawler->filter('#frise-portefeuille-indisponible'));
    }

    #[TestDox('RG-210 — Achats tous exclus, dividende retenu : points sans courbe, message « Aucune période de détention » seul')]
    public function testRG210SansPeriode(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);
        $this->enregistrer($ligne, [F::exclue(F::achat($ligne, '2024-01-02', '1', '-100', self::nouvelImport())), F::dividende($ligne, '2025-01-02', '5', self::nouvelImport())]);

        $crawler = $this->client->request('GET', '/');

        self::assertSame('Aucune période de détention : les courbes ne sont pas tracées.', $crawler->filter('#frise-portefeuille-sans-periode')->text());
        self::assertCount(1, $crawler->filter('#frise-portefeuille .frise-graphique > p'));
        self::assertNull(self::donnees($crawler)['ligne']);
    }

    #[TestDox('RG-211 — Message de la frise indisponible, caché tant que le dessin n\'a pas échoué, repris dans un <noscript> ; le tableau des lignes est présent')]
    public function testRG211Indisponible(): void
    {
        $this->sanofiEtLvmh();
        $message = 'La frise ne peut pas s\'afficher. Les chiffres du portefeuille restent indiqués dans les chiffres clés et la liste des lignes.';

        $crawler = $this->client->request('GET', '/');

        self::assertSame($message, $crawler->filter('#frise-portefeuille-indisponible')->text());
        self::assertNotNull($crawler->filter('#frise-portefeuille-indisponible')->attr('hidden'));
        self::assertSame($message, $crawler->filter('#frise-portefeuille-sans-javascript')->text());
        self::assertCount(2, $crawler->filter('#lignes tr.ligne'));
        self::assertCount(1, $crawler->filter('#chiffres-cles'));
    }

    #[TestDox('RG-196 — Page de secours d\'une ligne : les deux frises sont présentes, avec des identifiants distincts ; panneau ouvert par le cadre : pas de frise du portefeuille')]
    public function testPageDeSecoursEtCadre(): void
    {
        [$sanofi] = $this->sanofiEtLvmh();

        $secours = $this->client->request('GET', '/ligne/'.$sanofi->getId());
        $cadre = $this->client->request('GET', '/ligne/'.$sanofi->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);

        self::assertCount(1, $secours->filter('#frise-portefeuille'));
        self::assertCount(1, $secours->filter('#frise'));
        $ids = $secours->filter('[id]')->each(static fn (Crawler $e): string => $e->attr('id') ?? '');
        self::assertSame($ids, array_values(array_unique($ids)), 'Identifiants uniques.');
        self::assertCount(0, $cadre->filter('#frise-portefeuille'));
        self::assertCount(1, $cadre->filter('#frise'));
    }

    #[TestDox('RG-196 / RG-219 — Le nombre de requêtes de la liste ne dépend pas du nombre de lignes ayant des cours et un événement de titres signalé')]
    public function testNombreDeRequetesConstant(): void
    {
        $this->ligneAvecCours('Alpha', 'FR0000000001');
        $this->requeteDeLaListe();
        $unSeul = $this->nombreDeRequetes();

        $this->ligneAvecCours('Beta', 'FR0000000002');
        $this->ligneAvecCours('Gamma', 'FR0000000003');
        $this->requeteDeLaListe();

        self::assertSame($unSeul, $this->nombreDeRequetes());
        self::assertCount(3, $this->client->getCrawler()->filter('#lignes .evenements-titres'));
    }

    private function requeteDeLaListe(): void
    {
        $this->client->enableProfiler();
        static::getContainer()->get(Connection::class)->executeQuery('SELECT 1 AS '.self::REPERE);
        $this->client->request('GET', '/');
    }

    private function nombreDeRequetes(): int
    {
        $profil = $this->client->getProfile();
        self::assertInstanceOf(Profile::class, $profil);
        $collecteur = $profil->getCollector('db');
        self::assertInstanceOf(DoctrineDataCollector::class, $collecteur);

        // Selon que le noyau a été redémarré ou non, le collecteur contient ou non les requêtes de mise en place : on ne garde que celles qui
        // suivent le repère posé juste avant la requête. La page ne doit rien écrire : toute requête autre qu'un SELECT fait échouer le test.
        $toutes = [];
        foreach ($collecteur->getQueries() as $requetes) {
            foreach (is_iterable($requetes) ? $requetes : [] as $requete) {
                $sql = \is_array($requete) ? ($requete['sql'] ?? '') : '';
                self::assertIsString($sql);
                $toutes[] = ltrim($sql);
            }
        }
        $reperes = array_keys(array_filter($toutes, static fn (string $sql): bool => str_contains($sql, self::REPERE)));
        $demandees = [] === $reperes ? $toutes : \array_slice($toutes, array_last($reperes) + 1);
        foreach ($demandees as $sql) {
            self::assertStringStartsWith('SELECT', $sql, 'La liste ne doit rien écrire en base.');
        }
        $nombre = \count($demandees);
        self::assertGreaterThan(0, $nombre);

        return $nombre;
    }

    private function ligneAvecCours(string $nom, string $isin): void
    {
        $ligne = F::ligne($nom, $isin, '100', '2026-12-08');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::achat($ligne, '2025-01-02', '1', '-100', $import),
            F::operation($ligne, TypeOperation::Fusion, '2025-03-03', null, null, $import),
        ]);
        $this->conserver($ligne, ['2025-01-02' => '100', '2026-12-08' => '100']);
        $this->conserverCoursCw8(['2025-01-02' => '100', '2026-12-08' => '110']);
    }

    /**
     * Sanofi (transfert du 05/01/2021, dividende, vente totale du 01/03/2024) et LVMH (achat du 03/02/2025, détenue), cours conservés.
     *
     * @return array{Ligne, Ligne}
     */
    private function sanofiEtLvmh(): array
    {
        $sanofi = F::ligne('Sanofi', self::SANOFI);
        $lvmh = F::ligne('LVMH', self::LVMH, '700', '2026-12-08');
        $import = self::nouvelImport();
        $this->enregistrer($sanofi, [
            F::transfert($sanofi, '2021-01-05', '30', '-2400', $import),
            F::dividende($sanofi, '2022-05-10', '100.80', $import),
            F::vente($sanofi, '2024-03-01', '30', '2696.50', $import),
        ]);
        $this->enregistrer($lvmh, [F::achat($lvmh, '2025-02-03', '2', '-1200', $import)]);
        $this->conserverCoursCw8(['2021-01-05' => '60', '2024-03-01' => '90', '2025-02-03' => '100', '2026-12-08' => '120']);
        $this->conserver($sanofi, ['2021-01-05' => '80', '2024-03-01' => '90']);
        $this->conserver($lvmh, ['2025-02-03' => '600', '2026-12-08' => '700']);

        return [$sanofi, $lvmh];
    }

    /**
     * @param array<string, string> $cours
     * @param list<DivisionPubliee> $divisions
     */
    private function conserver(Ligne $ligne, array $cours, array $divisions = []): void
    {
        $id = $ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.');
        static::getContainer()->get(CoursLigneRepository::class)->completer($id, array_map(F::nombre(...), $cours), $divisions);
        static::getContainer()->get(EtatHistoriqueLigneRepository::class)->ecrire($id, new EtatHistorique('EUR'));
    }

    /**
     * @return list<string>
     */
    private static function messagesDe(Crawler $crawler, string $type): array
    {
        return $crawler->filter(\sprintf('#frise-portefeuille [id^="frise-portefeuille-%s"]', $type))->each(static fn (Crawler $p): string => $p->text());
    }

    /**
     * @return list<string>
     */
    private static function legende(Crawler $crawler): array
    {
        return $crawler->filter('#frise-portefeuille-legende li')->each(static fn (Crawler $li): string => trim($li->text()));
    }

    /**
     * @return array<string, mixed>
     */
    private static function donnees(Crawler $crawler): array
    {
        $donnees = json_decode($crawler->filter('#frise-portefeuille [data-controller="frise"]')->attr('data-frise-donnees-value') ?? '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);
        $parCle = [];
        foreach ($donnees as $cle => $valeur) {
            $parCle[(string) $cle] = $valeur;
        }

        return $parCle;
    }

    /**
     * @return list<array<mixed>>
     */
    private static function tableau(mixed $valeur): array
    {
        self::assertIsArray($valeur);

        return array_values(array_map(static fn (mixed $e): array => \is_array($e) ? $e : [], $valeur));
    }

    private static function jour(string $date): int
    {
        return intdiv(new \DateTimeImmutable($date, new \DateTimeZone('UTC'))->getTimestamp(), 86_400);
    }
}
