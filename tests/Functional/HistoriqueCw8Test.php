<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Repository\CoursCw8Repository;
use App\Repository\EtatHistoriqueCw8Repository;
use App\Repository\OperationRepository;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Double\HistoriqueCw8EnMemoire;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Historique des cours du CW8 récupéré par « Actualiser les cours » (RG-106, RG-158, RG-159, RG-160) et son indisponibilité (RG-107).
 * Nous sommes le mardi 08/12/2026 (heure de Paris), sauf indication contraire.
 */
final class HistoriqueCw8Test extends TestFonctionnel
{
    private const string LVMH = 'FR0000121014';
    private const string SANOFI = 'FR0000120578';
    private const string AVERTISSEMENT_AUCUN_COURS = 'Cours indisponible pour le CW8 : aucun cours connu.';
    private const string AVERTISSEMENT_DERNIER_COURS = 'Cours indisponible pour le CW8 : dernier cours connu du 02/12/2026 conservé.';
    private const string MESSAGE_LIGNES = 'Cours actualisés : 1 sur 1.';

    protected function setUp(): void
    {
        parent::setUp();
        Clock::set(new MockClock('2026-12-08 10:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Clock::set(new NativeClock());
        parent::tearDown();
    }

    // RG-106 — Historique des cours du CW8

    #[TestDox('RG-106 — Première actualisation, plus ancienne opération le samedi 01/02/2020 : historique demandé du vendredi précédent (marge) au jour même, cours du vendredi 31/01/2020 conservé, comparaison calculée (scénario)')]
    public function testRG106PremiereActualisation(): void
    {
        $ligne = $this->detenue('2020-02-01');
        HistoriqueCw8EnMemoire::reinitialiser();
        HistoriqueCw8EnMemoire::definir('2020-01-31', '100');
        HistoriqueCw8EnMemoire::definir('2026-12-01', '150');
        self::assertSame([], $this->coursCw8Conserves());

        $crawler = $this->actualiserLesCours();

        self::assertSame([['2020-01-18', null]], HistoriqueCw8EnMemoire::demandes());
        self::assertSame(['2020-01-31' => '100.0000', '2026-12-01' => '150.0000'], $this->coursCw8Conserves());
        self::assertSame([self::MESSAGE_LIGNES], self::messages($crawler));
        self::assertNotSame('—', $this->panneau($ligne)->filter('#ligne-cw8 .valeur')->text());
    }

    #[TestDox('RG-106 — Plus ancienne opération le lundi de Pâques 21/04/2025 : le cours du jeudi 17/04/2025, dernier jour coté avant, est conservé et la ligne reste comparable')]
    public function testRG106PlusAncienneOperationApresUnLongWeekEnd(): void
    {
        $ligne = $this->detenue('2025-04-21');
        HistoriqueCw8EnMemoire::reinitialiser();
        HistoriqueCw8EnMemoire::definir('2025-04-17', '100');
        HistoriqueCw8EnMemoire::definir('2026-12-01', '150');

        $this->actualiserLesCours();

        self::assertSame([['2025-04-07', null]], HistoriqueCw8EnMemoire::demandes());
        self::assertArrayHasKey('2025-04-17', $this->coursCw8Conserves());
        self::assertNotSame('—', $this->panneau($ligne)->filter('#ligne-cw8 .valeur')->text());
    }

    #[TestDox('RG-106 — Opérations exclues comprises : la date demandée est celle de la plus ancienne opération importée, exclue ou non')]
    public function testRG106ExcluesComprises(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::exclue(F::achat($ligne, '2020-01-02', '5', '-500', $import)), F::achat($ligne, '2024-01-02', '5', '-600', $import)]);
        CoursEnMemoire::definir(self::LVMH, '200', 'EUR', '2026-12-01');

        $this->actualiserLesCours();

        self::assertSame([['2019-12-19', null]], HistoriqueCw8EnMemoire::demandes());
        self::assertSame('2020-01-02', static::getContainer()->get(OperationRepository::class)->plusAncienneDate()?->format('Y-m-d'));
    }

    #[TestDox('RG-106 — Aucune ligne détenue : l\'historique du CW8 est quand même actualisé')]
    public function testRG106AucuneLigneDetenue(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);
        $this->enregistrer($ligne, [F::achat($ligne, '2021-01-05', '30', '-2400', self::nouvelImport()), F::vente($ligne, '2024-03-01', '30', '2696.50', self::nouvelImport())]);

        // La source ne rend que les cours de la période demandée : celui-ci est le seul dedans, celui de 2000 est hors période.
        HistoriqueCw8EnMemoire::definir('2021-01-05', '100');

        $crawler = $this->actualiserLesCours();

        self::assertSame(['Cours actualisés : 0 sur 0.'], self::messages($crawler));
        self::assertSame([['2020-12-22', null]], HistoriqueCw8EnMemoire::demandes());
        self::assertSame(['2021-01-05' => '100.0000'], $this->coursCw8Conserves());
    }

    #[TestDox('RG-106 — Aucune opération importée, cours du CW8 déjà conservés : rien n\'est récupéré, les cours conservés restent, aucun message')]
    public function testRG106AucuneOperationImportee(): void
    {
        $this->conserverCoursCw8(['2025-01-02' => '100']);

        $crawler = $this->actualiserLesCours();

        self::assertSame([], HistoriqueCw8EnMemoire::demandes());
        self::assertSame(['2025-01-02' => '100.0000'], $this->coursCw8Conserves());
        self::assertSame(['Cours actualisés : 0 sur 0.'], self::messages($crawler));
    }

    #[TestDox('RG-106 — Actualisation suivante : seuls les cours du 02/12/2026 (lu en pleine séance) au 08/12/2026 sont demandés, celui du 02/12 est remplacé par sa clôture, les antérieurs restent (scénario)')]
    public function testRG106ActualisationSuivante(): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2026-12-02' => '150']);
        HistoriqueCw8EnMemoire::scenario([['2026-12-02' => '151', '2026-12-08' => '152']]);

        $crawler = $this->actualiserLesCours();

        self::assertSame([['2026-12-02', null]], HistoriqueCw8EnMemoire::demandes());
        self::assertSame(['2020-01-31' => '100.0000', '2026-12-02' => '151.0000', '2026-12-08' => '152.0000'], $this->coursCw8Conserves());
        self::assertSame([self::MESSAGE_LIGNES], self::messages($crawler));
    }

    #[TestDox('RG-106 — Dernier cours conservé daté du jour même : seul ce jour est demandé, son cours est remplacé')]
    public function testRG106DernierCoursDuJourMeme(): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2026-12-08' => '150']);
        HistoriqueCw8EnMemoire::scenario([['2026-12-08' => '152']]);

        $this->actualiserLesCours();

        self::assertSame([['2026-12-08', null]], HistoriqueCw8EnMemoire::demandes());
        self::assertSame(['2020-01-31' => '100.0000', '2026-12-08' => '152.0000'], $this->coursCw8Conserves());
    }

    #[TestDox('RG-106 — Dernier cours conservé le vendredi 04/12/2026, actualisation le dimanche 06/12 : seul le vendredi est obtenu et remplacé, aucun message du CW8')]
    public function testRG106VendrediPuisDimanche(): void
    {
        Clock::set(new MockClock('2026-12-06 10:00:00', 'UTC'));
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2026-12-04' => '150']);
        HistoriqueCw8EnMemoire::scenario([['2026-12-04' => '151']]);

        $crawler = $this->actualiserLesCours();

        self::assertSame([['2026-12-04', null]], HistoriqueCw8EnMemoire::demandes());
        self::assertSame(['2020-01-31' => '100.0000', '2026-12-04' => '151.0000'], $this->coursCw8Conserves());
        self::assertSame([self::MESSAGE_LIGNES], self::messages($crawler));
    }

    #[TestDox('RG-106 — Réponse sans le dernier jour conservé mais avec des jours suivants : jours obtenus conservés, cours du dernier jour inchangé, aucun message')]
    public function testRG106ReponseSansLeDernierJour(): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2026-12-02' => '150']);
        HistoriqueCw8EnMemoire::scenario([['2026-12-07' => '152']]);

        $crawler = $this->actualiserLesCours();

        self::assertSame(['2020-01-31' => '100.0000', '2026-12-02' => '150.0000', '2026-12-07' => '152.0000'], $this->coursCw8Conserves());
        self::assertSame([self::MESSAGE_LIGNES], self::messages($crawler));
    }

    #[TestDox('RG-106 — Réponse sans aucun cours : l\'actualisation du CW8 est indisponible (RG-107), cours conservés inchangés')]
    public function testRG106ReponseSansAucunCours(): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2026-12-02' => '150']);
        HistoriqueCw8EnMemoire::scenario([null]);

        $crawler = $this->actualiserLesCours();

        self::assertSame([self::MESSAGE_LIGNES, self::AVERTISSEMENT_DERNIER_COURS], self::messages($crawler));
        self::assertSame(['2020-01-31' => '100.0000', '2026-12-02' => '150.0000'], $this->coursCw8Conserves());
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function coursAnterieursAuDernierJour(): iterable
    {
        yield 'cours ancien corrigé par la source' => [['2025-06-02' => '999', '2026-12-02' => '150']];
        yield 'jour manquant au milieu de l\'historique' => [['2026-11-20' => '140', '2026-12-02' => '150']];
    }

    /**
     * @param array<string, string> $reponse
     */
    #[DataProvider('coursAnterieursAuDernierJour')]
    #[TestDox('RG-106 — Cours antérieurs au dernier jour conservé : jamais modifiés (même corrigés par la source), un jour manquant au milieu n\'est pas comblé hors rechargement complet')]
    public function testRG106CoursAnterieursJamaisModifies(array $reponse): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2025-06-02' => '120', '2026-12-02' => '150']);
        HistoriqueCw8EnMemoire::scenario([$reponse]);

        $this->actualiserLesCours();

        self::assertSame(['2020-01-31' => '100.0000', '2025-06-02' => '120.0000', '2026-12-02' => '150.0000'], $this->coursCw8Conserves());
    }

    #[TestDox('RG-107 — Réponse du présent ne contenant que des jours antérieurs au dernier jour conservé : cours conservés inchangés et message de RG-107 (les cours n\'ont pas été obtenus jusqu\'au jour même)')]
    public function testRG107ReponseDuPresentSeulementAnterieure(): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2025-06-02' => '120', '2026-12-02' => '150']);
        HistoriqueCw8EnMemoire::scenario([['2026-11-20' => '140']]);

        $crawler = $this->actualiserLesCours();

        self::assertSame([self::MESSAGE_LIGNES, self::AVERTISSEMENT_DERNIER_COURS], self::messages($crawler));
        self::assertSame(['2020-01-31' => '100.0000', '2025-06-02' => '120.0000', '2026-12-02' => '150.0000'], $this->coursCw8Conserves());
    }

    #[TestDox('RG-106 — Cours déjà conservé pour un jour et de nouveau obtenu : remplacé par le nouveau, sans doublon')]
    public function testRG106CoursRemplace(): void
    {
        $this->detenue('2025-01-02');
        $this->conserverCoursCw8(['2025-01-02' => '100', '2025-01-03' => '101']);
        HistoriqueCw8EnMemoire::reinitialiser();
        HistoriqueCw8EnMemoire::definir('2025-01-02', '105.5');

        $this->actualiserLesCours();

        self::assertSame(['2025-01-02' => '105.5000', '2025-01-03' => '101.0000'], $this->coursCw8Conserves());
    }

    #[TestDox('RG-106 — Cours remplacés par une requête unique : jour absent ajouté, jour présent remplacé, clôture arrondie à 4 décimales, série triée')]
    public function testRG106Depot(): void
    {
        $depot = static::getContainer()->get(CoursCw8Repository::class);
        $this->conserverCoursCw8(['2025-01-03' => '101', '2025-01-02' => '100']);

        $this->conserverCoursCw8(['2025-01-03' => '83.919998168945', '2025-01-06' => '102']);

        self::assertSame(['2025-01-02' => '100.0000', '2025-01-03' => '83.9200', '2025-01-06' => '102.0000'], $this->coursCw8Conserves());
        self::assertSame('2025-01-06', $depot->dernierJour()?->format('Y-m-d'));
        self::assertSame('83.9200', $depot->serie()->coursAu(new \DateTimeImmutable('2025-01-05'))?->value);
        $depot->remplacer([]);
        self::assertCount(3, $this->coursCw8Conserves());
    }

    #[TestDox('RG-106 — Sans cours conservé : pas de dernier jour ni de bornes')]
    public function testRG106DepotVide(): void
    {
        self::assertNull(static::getContainer()->get(CoursCw8Repository::class)->dernierJour());
        self::assertNull(static::getContainer()->get(CoursCw8Repository::class)->bornes());
        self::assertNull(static::getContainer()->get(CoursCw8Repository::class)->serie()->coursAu(new \DateTimeImmutable('2025-01-05')));
    }

    #[TestDox('RG-106 — Bornes des cours conservés : plus ancien jour, dernier jour et cours du dernier jour')]
    public function testRG106Bornes(): void
    {
        $this->conserverCoursCw8(['2025-01-03' => '101', '2025-01-02' => '100', '2025-01-06' => '102.5']);

        $bornes = static::getContainer()->get(CoursCw8Repository::class)->bornes();

        self::assertNotNull($bornes);
        self::assertSame('2025-01-02', $bornes->plusAncienJour->format('Y-m-d'));
        self::assertSame('2025-01-06', $bornes->dernierJour->format('Y-m-d'));
        self::assertSame('102.5', $bornes->clotureDuDernierJour->round(1)->value);
    }

    // RG-158 — Remontée de l'historique vers le passé

    #[TestDox('RG-158 — Import d\'un achat du mercredi 15/05/2019, cours conservés depuis le 31/01/2020 : les cours du 15/05/2019 (avec marge) au 30/01/2020 sont aussi demandés et conservés, comparaison calculée (scénario)')]
    public function testRG158ImportPlusAncienQueLHistorique(): void
    {
        $ligne = $this->detenue('2019-05-15');
        $this->etat(['2020-01-31' => '100', '2026-12-01' => '150']);
        HistoriqueCw8EnMemoire::scenario([['2026-12-01' => '150', '2026-12-08' => '151'], ['2019-05-14' => '80', '2019-05-15' => '81', '2020-01-30' => '99']]);

        $crawler = $this->actualiserLesCours();

        self::assertSame([['2026-12-01', null], ['2019-05-01', '2020-01-31']], HistoriqueCw8EnMemoire::demandes());
        self::assertSame(['2019-05-14' => '80.0000', '2019-05-15' => '81.0000', '2020-01-30' => '99.0000', '2020-01-31' => '100.0000', '2026-12-01' => '150.0000', '2026-12-08' => '151.0000'], $this->coursCw8Conserves());
        self::assertSame([self::MESSAGE_LIGNES], self::messages($crawler));
        self::assertNotSame('—', $this->panneau($ligne)->filter('#ligne-cw8 .valeur')->text());
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function remonteeDue(): iterable
    {
        yield 'opération le jour même du plus ancien cours : aucune remontée' => ['2020-01-31', '2020-01-31', false];
        yield 'opération postérieure au plus ancien cours : aucune remontée' => ['2020-02-05', '2020-01-31', false];
        yield 'opération le samedi, plus ancien cours le lundi suivant : remontée' => ['2020-02-01', '2020-02-03', true];
        yield 'opération la veille du plus ancien cours : remontée' => ['2020-01-30', '2020-01-31', true];
    }

    #[DataProvider('remonteeDue')]
    #[TestDox('RG-158 — La remontée n\'a lieu que si la plus ancienne opération précède le plus ancien cours conservé')]
    public function testRG158RemonteeDueOuNon(string $operation, string $plusAncienCours, bool $due): void
    {
        $this->detenue($operation);
        $this->etat([$plusAncienCours => '100', '2026-12-01' => '150']);
        HistoriqueCw8EnMemoire::scenario([['2026-12-01' => '150'], ['2020-01-31' => '99']]);

        $this->actualiserLesCours();

        self::assertCount($due ? 2 : 1, HistoriqueCw8EnMemoire::demandes());
    }

    #[TestDox('RG-158 — Plus ancienne opération le samedi 01/02/2020, plus ancien cours conservé le lundi 03/02/2020 : remontée jusqu\'au lundi exclu, le cours du vendredi 31/01/2020 est conservé')]
    public function testRG158SamediPuisLundi(): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-02-03' => '100', '2026-12-01' => '150']);
        HistoriqueCw8EnMemoire::scenario([['2026-12-01' => '150'], ['2020-01-31' => '99']]);

        $this->actualiserLesCours();

        self::assertSame([['2026-12-01', null], ['2020-01-18', '2020-02-03']], HistoriqueCw8EnMemoire::demandes());
        self::assertSame('99.0000', $this->coursCw8Conserves()['2020-01-31']);
    }

    #[TestDox('RG-158 — Plus ancienne opération exclue du calcul : elle compte pour la remontée')]
    public function testRG158OperationExclueCompte(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::exclue(F::achat($ligne, '2019-01-02', '5', '-500', $import)), F::achat($ligne, '2024-01-02', '5', '-600', $import)]);
        CoursEnMemoire::definir(self::LVMH, '200', 'EUR', '2026-12-01');
        $this->etat(['2020-01-02' => '100', '2026-12-01' => '150']);
        HistoriqueCw8EnMemoire::scenario([['2026-12-01' => '150'], ['2019-01-02' => '70']]);

        $this->actualiserLesCours();

        self::assertSame([['2026-12-01', null], ['2018-12-19', '2020-01-02']], HistoriqueCw8EnMemoire::demandes());
        self::assertSame('70.0000', $this->coursCw8Conserves()['2019-01-02']);
    }

    #[TestDox('RG-158 — Plus ancienne opération antérieure à la cotation (05/01/2009, premier cours le 16/06/2009) : remontée demandée à chaque actualisation, rien obtenu, aucun message, « Cours du CW8 inconnu au 05/01/2009 » (RG-104)')]
    public function testRG158OperationAvantLaCotation(): void
    {
        $ligne = $this->detenue('2009-01-05');
        $this->etat(['2009-06-16' => '50', '2026-12-01' => '150']);
        HistoriqueCw8EnMemoire::scenario([['2026-12-01' => '150'], null]);

        $premier = $this->actualiserLesCours();
        HistoriqueCw8EnMemoire::scenario([['2026-12-01' => '150'], null]);
        $second = $this->actualiserLesCours();

        self::assertSame([['2026-12-01', null], ['2008-12-22', '2009-06-16'], ['2026-12-01', null], ['2008-12-22', '2009-06-16']], HistoriqueCw8EnMemoire::demandes());
        self::assertSame([self::MESSAGE_LIGNES], self::messages($premier));
        self::assertSame([self::MESSAGE_LIGNES], self::messages($second));
        self::assertSame('— Cours du CW8 inconnu au 05/01/2009', $this->tuileCw8($this->panneau($ligne)));
    }

    #[TestDox('RG-158 — La réponse de la remontée contient aussi un jour déjà conservé : son cours est remplacé par celui obtenu')]
    public function testRG158ReponseContientUnJourConserve(): void
    {
        $this->detenue('2019-05-15');
        $this->etat(['2020-01-31' => '100', '2026-12-01' => '150']);
        HistoriqueCw8EnMemoire::scenario([['2026-12-01' => '150'], ['2019-05-15' => '81', '2020-01-31' => '101']]);

        $this->actualiserLesCours();

        self::assertSame('101.0000', $this->coursCw8Conserves()['2020-01-31']);
    }

    #[TestDox('RG-158 — Remontée en échec, présent obtenu : cours du présent conservés, aucun message, remontée retentée à l\'actualisation suivante')]
    public function testRG158RemonteeEnEchec(): void
    {
        $this->detenue('2019-05-15');
        $this->etat(['2020-01-31' => '100', '2026-12-01' => '150']);
        HistoriqueCw8EnMemoire::scenario([['2026-12-01' => '150', '2026-12-08' => '151'], null]);

        $premier = $this->actualiserLesCours();

        self::assertSame([self::MESSAGE_LIGNES], self::messages($premier));
        self::assertSame(['2020-01-31' => '100.0000', '2026-12-01' => '150.0000', '2026-12-08' => '151.0000'], $this->coursCw8Conserves());

        HistoriqueCw8EnMemoire::scenario([['2026-12-08' => '151'], ['2019-05-15' => '81']]);
        $this->actualiserLesCours();

        self::assertSame([['2026-12-01', null], ['2019-05-01', '2020-01-31'], ['2026-12-08', null], ['2019-05-01', '2020-01-31']], HistoriqueCw8EnMemoire::demandes());
        self::assertSame('81.0000', $this->coursCw8Conserves()['2019-05-15']);
    }

    #[TestDox('RG-158 — Remontée obtenue, présent en échec : cours de la remontée conservés et message de RG-107')]
    public function testRG158RemonteeObtenuePresentEnEchec(): void
    {
        $this->detenue('2019-05-15');
        $this->etat(['2020-01-31' => '100', '2026-12-02' => '150']);
        HistoriqueCw8EnMemoire::scenario([null, ['2019-05-15' => '81']]);

        $crawler = $this->actualiserLesCours();

        self::assertSame([self::MESSAGE_LIGNES, self::AVERTISSEMENT_DERNIER_COURS], self::messages($crawler));
        self::assertSame(['2019-05-15' => '81.0000', '2020-01-31' => '100.0000', '2026-12-02' => '150.0000'], $this->coursCw8Conserves());
    }

    #[TestDox('RG-158 — Remontée due la même fois qu\'un rechargement complet : le rechargement complet la couvre, une seule demande')]
    public function testRG158RemonteeCouverteParLeRechargementComplet(): void
    {
        $this->detenue('2019-05-15');
        $this->etat(['2020-01-31' => '100', '2026-12-01' => '150'], null);
        HistoriqueCw8EnMemoire::scenario([['2019-05-15' => '81', '2026-12-01' => '150']]);

        $this->actualiserLesCours();

        self::assertSame([['2019-05-01', null]], HistoriqueCw8EnMemoire::demandes());
    }

    // RG-159 — Rechargement complet périodique

    #[TestDox('RG-159 — Aucun rechargement complet jamais daté, cours déjà conservés : rechargement complet de la plus ancienne opération (avec marge) au jour même, daté du jour')]
    public function testRG159JamaisDate(): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2026-12-02' => '150'], null);
        HistoriqueCw8EnMemoire::scenario([['2020-01-31' => '100', '2026-12-02' => '150']]);

        $crawler = $this->actualiserLesCours();

        self::assertSame([['2020-01-18', null]], HistoriqueCw8EnMemoire::demandes());
        self::assertSame('2026-12-08', $this->dateRechargement());
        self::assertSame([self::MESSAGE_LIGNES], self::messages($crawler));
    }

    /**
     * @return iterable<string, array{string, string, bool, string}>
     */
    public static function delaiDuRechargement(): iterable
    {
        yield 'il y a 90 jours exactement : pas de rechargement' => ['2026-12-08 10:00:00', '2026-09-09', false, '2026-12-08'];
        yield 'il y a 91 jours : rechargement' => ['2026-12-08 10:00:00', '2026-09-08', true, '2026-12-08'];
        yield 'jour de Paris : 00h30 le 08/12 à Paris, 90 jours' => ['2026-12-07 23:30:00', '2026-09-09', false, '2026-12-08'];
        yield 'jour de Paris : 00h30 le 09/12 à Paris, 91 jours' => ['2026-12-08 23:30:00', '2026-09-09', true, '2026-12-09'];
    }

    #[DataProvider('delaiDuRechargement')]
    #[TestDox('RG-159 — Le rechargement complet a lieu à partir de 91 jours calendaires de Paris, pas à 90')]
    public function testRG159Delai(string $maintenant, string $dernierRechargement, bool $rechargement, string $jourDeParis): void
    {
        Clock::set(new MockClock($maintenant, 'UTC'));
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2026-12-02' => '150'], $dernierRechargement);
        HistoriqueCw8EnMemoire::scenario([['2026-12-02' => '150']]);

        $this->actualiserLesCours();

        self::assertSame([$rechargement ? ['2020-01-18', null] : ['2026-12-02', null]], HistoriqueCw8EnMemoire::demandes());
        self::assertSame($rechargement ? $jourDeParis : $dernierRechargement, $this->dateRechargement());
    }

    #[TestDox('RG-159 — Cours ancien corrigé par la source : tout l\'historique est rechargé le 08/12/2026, le cours du 10/03/2021 est remplacé, pas de rechargement le 08/03/2027, rechargement le 09/03/2027 (scénario)')]
    public function testRG159CoursAncienCorrige(): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2021-03-10' => '110', '2026-12-02' => '150'], '2026-09-05');
        HistoriqueCw8EnMemoire::scenario([['2020-01-31' => '100', '2021-03-10' => '105', '2026-12-02' => '150']]);

        $this->actualiserLesCours();

        self::assertSame('105.0000', $this->coursCw8Conserves()['2021-03-10']);
        self::assertSame('2026-12-08', $this->dateRechargement());

        Clock::set(new MockClock('2027-03-08 10:00:00', 'UTC'));
        HistoriqueCw8EnMemoire::scenario([['2026-12-02' => '150']]);
        $this->actualiserLesCours();
        self::assertSame('2026-12-08', $this->dateRechargement());
        self::assertSame(['2026-12-02', null], HistoriqueCw8EnMemoire::demandes()[1]);

        Clock::set(new MockClock('2027-03-09 10:00:00', 'UTC'));
        HistoriqueCw8EnMemoire::scenario([['2026-12-02' => '150']]);
        $this->actualiserLesCours();
        self::assertSame('2027-03-09', $this->dateRechargement());
        self::assertSame(['2020-01-18', null], HistoriqueCw8EnMemoire::demandes()[2]);
    }

    #[TestDox('RG-159 — Rechargement complet en échec : cours conservés inchangés, message de RG-107, date inchangée, retenté à l\'actualisation suivante')]
    public function testRG159RechargementEnEchec(): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2026-12-02' => '150'], '2026-09-05');
        HistoriqueCw8EnMemoire::scenario([null]);

        $crawler = $this->actualiserLesCours();

        self::assertSame([self::MESSAGE_LIGNES, self::AVERTISSEMENT_DERNIER_COURS], self::messages($crawler));
        self::assertSame(['2020-01-31' => '100.0000', '2026-12-02' => '150.0000'], $this->coursCw8Conserves());
        self::assertSame('2026-09-05', $this->dateRechargement());

        HistoriqueCw8EnMemoire::scenario([['2020-01-31' => '100', '2026-12-02' => '150']]);
        $this->actualiserLesCours();

        self::assertSame([['2020-01-18', null], ['2020-01-18', null]], HistoriqueCw8EnMemoire::demandes());
        self::assertSame('2026-12-08', $this->dateRechargement());
    }

    #[TestDox('RG-159 — Rechargement complet ne renvoyant qu\'une partie de l\'historique : cours obtenus conservés, rechargement compté comme fait, aucun avertissement')]
    public function testRG159RechargementPartiel(): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2026-12-02' => '150'], '2026-09-05');
        HistoriqueCw8EnMemoire::scenario([['2024-01-02' => '120']]);

        $crawler = $this->actualiserLesCours();

        self::assertSame([self::MESSAGE_LIGNES], self::messages($crawler));
        self::assertSame('120.0000', $this->coursCw8Conserves()['2024-01-02']);
        self::assertSame('2026-12-08', $this->dateRechargement());
    }

    #[TestDox('RG-159 — Cours conservé pour un jour absent de la réponse du rechargement : conservé, jamais supprimé')]
    public function testRG159CoursAbsentDuRechargementConserve(): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2021-03-10' => '110', '2026-12-02' => '150'], '2026-09-05');
        HistoriqueCw8EnMemoire::scenario([['2020-01-31' => '100', '2026-12-02' => '150']]);

        $this->actualiserLesCours();

        self::assertSame(['2020-01-31' => '100.0000', '2021-03-10' => '110.0000', '2026-12-02' => '150.0000'], $this->coursCw8Conserves());
    }

    #[TestDox('RG-159 — Aucun cours du CW8 conservé alors qu\'un rechargement complet récent est daté : récupération de tout l\'historique, traitée comme un rechargement complet, date mise à jour')]
    public function testRG159AucunCoursConserveMaisRechargementDate(): void
    {
        $this->detenue('2020-02-01');
        $this->etat([], '2026-12-05');
        HistoriqueCw8EnMemoire::scenario([['2020-01-31' => '100', '2026-12-02' => '150']]);

        $this->actualiserLesCours();

        self::assertSame([['2020-01-18', null]], HistoriqueCw8EnMemoire::demandes());
        self::assertSame(['2020-01-31' => '100.0000', '2026-12-02' => '150.0000'], $this->coursCw8Conserves());
        self::assertSame('2026-12-08', $this->dateRechargement());
    }

    #[TestDox('RG-159 — Première actualisation : l\'historique complet obtenu date le rechargement du jour')]
    public function testRG159PremiereActualisationDate(): void
    {
        $this->detenue('2020-02-01');
        HistoriqueCw8EnMemoire::definir('2020-01-31', '100');
        self::assertNull($this->dateRechargement());

        $this->actualiserLesCours();

        self::assertSame('2026-12-08', $this->dateRechargement());
    }

    #[TestDox('RG-159 — Aucune opération importée : aucun rechargement, la date du dernier rechargement est inchangée')]
    public function testRG159AucuneOperation(): void
    {
        $this->etat(['2020-01-31' => '100'], '2026-01-05');

        $this->actualiserLesCours();

        self::assertSame([], HistoriqueCw8EnMemoire::demandes());
        self::assertSame('2026-01-05', $this->dateRechargement());
    }

    // RG-160 — Rechargement sur rupture de l'historique

    #[TestDox('RG-160 — Cours du 02/12/2026 conservé à 600,00 € et renvoyé à 60,00 € après une division des parts : tout l\'historique est rechargé dans la même actualisation, la date devient celle du jour, aucun message (scénario)')]
    public function testRG160HistoriqueReecrit(): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '800', '2026-12-02' => '600']);
        HistoriqueCw8EnMemoire::scenario([['2026-12-02' => '60'], ['2020-01-31' => '80', '2026-12-02' => '60', '2026-12-08' => '61']]);

        $crawler = $this->actualiserLesCours();

        self::assertSame([['2026-12-02', null], ['2020-01-18', null]], HistoriqueCw8EnMemoire::demandes());
        self::assertSame(['2020-01-31' => '80.0000', '2026-12-02' => '60.0000', '2026-12-08' => '61.0000'], $this->coursCw8Conserves());
        self::assertSame('2026-12-08', $this->dateRechargement());
        self::assertSame([self::MESSAGE_LIGNES], self::messages($crawler));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function ecarts(): iterable
    {
        yield 'baisse de 25 %' => ['450', true];
        yield 'hausse de 25 %' => ['750', true];
        yield 'baisse de 20 % exactement' => ['480', false];
        yield 'hausse de 20 % exactement' => ['720', false];
        yield 'baisse de 20,01 %' => ['479.94', true];
        yield 'hausse de 20,01 %' => ['720.06', true];
    }

    #[DataProvider('ecarts')]
    #[TestDox('RG-160 — Écart de plus de 20 % (à la hausse comme à la baisse) : rechargement complet ; 20 % exactement : aucun rechargement')]
    public function testRG160Seuil(string $obtenu, bool $rechargement): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2026-12-02' => '600']);
        HistoriqueCw8EnMemoire::scenario([['2026-12-02' => $obtenu], ['2020-01-31' => '100', '2026-12-02' => $obtenu]]);

        $this->actualiserLesCours();

        self::assertCount($rechargement ? 2 : 1, HistoriqueCw8EnMemoire::demandes());
        self::assertSame($rechargement ? '2026-12-08' : '2026-11-01', $this->dateRechargement());
    }

    #[TestDox('RG-160 — Réponse ne contenant pas le dernier jour conservé : pas de comparaison, pas de rechargement')]
    public function testRG160ReponseSansLeDernierJour(): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2026-12-02' => '600']);
        HistoriqueCw8EnMemoire::scenario([['2026-12-07' => '60']]);

        $this->actualiserLesCours();

        self::assertCount(1, HistoriqueCw8EnMemoire::demandes());
        self::assertSame('60.0000', $this->coursCw8Conserves()['2026-12-07']);
        self::assertSame('2026-11-01', $this->dateRechargement());
    }

    #[TestDox('RG-160 — Rechargement complet déjà dû (RG-159) la même fois : un seul rechargement, sans comparaison')]
    public function testRG160RechargementDejaDu(): void
    {
        $this->detenue('2020-02-01');
        $this->etat(['2020-01-31' => '100', '2026-12-02' => '600'], '2026-09-05');
        HistoriqueCw8EnMemoire::scenario([['2020-01-31' => '10', '2026-12-02' => '60']]);

        $this->actualiserLesCours();

        self::assertSame([['2020-01-18', null]], HistoriqueCw8EnMemoire::demandes());
        self::assertSame('2026-12-08', $this->dateRechargement());
    }

    #[TestDox('RG-160 — Rechargement déclenché puis en échec : aucun cours du CW8 (présent, remontée) conservé, cours des lignes conservés, message de RG-107, date inchangée, rupture redétectée à l\'actualisation suivante')]
    public function testRG160RechargementEnEchec(): void
    {
        $ligne = $this->detenue('2019-05-15');
        CoursEnMemoire::definir(self::LVMH, '130', 'EUR', '2026-12-07');
        $this->etat(['2020-01-31' => '100', '2026-12-02' => '600']);
        HistoriqueCw8EnMemoire::scenario([['2026-12-02' => '60', '2026-12-08' => '61'], ['2019-05-15' => '8'], null]);

        $crawler = $this->actualiserLesCours();

        self::assertSame([self::MESSAGE_LIGNES, self::AVERTISSEMENT_DERNIER_COURS], self::messages($crawler));
        self::assertSame(['2020-01-31' => '100.0000', '2026-12-02' => '600.0000'], $this->coursCw8Conserves());
        self::assertSame('2026-11-01', $this->dateRechargement());
        $enBase = $this->entityManager()->getRepository(Ligne::class)->find($ligne->getId());
        self::assertSame(0, $enBase?->coursEur()?->compare(130));
        self::assertSame('2026-12-07', $enBase->coursDate()?->format('Y-m-d'));

        HistoriqueCw8EnMemoire::scenario([['2026-12-02' => '60'], ['2019-05-15' => '8'], ['2019-05-01' => '8', '2026-12-02' => '60']]);
        $this->actualiserLesCours();

        self::assertCount(6, HistoriqueCw8EnMemoire::demandes());
        self::assertSame('2026-12-08', $this->dateRechargement());
        self::assertSame('60.0000', $this->coursCw8Conserves()['2026-12-02']);
    }

    // RG-107 — Cours du CW8 indisponibles

    #[TestDox('RG-107 — Source injoignable, dernier cours du CW8 conservé au 28/11/2026 : avertissement après le message RG-16, comparaison calculée avec les cours conservés (scénario)')]
    public function testRG107SourceInjoignableAvecHistorique(): void
    {
        $ligne = $this->detenue('2025-01-02', '2026-11-28');
        $this->conserverCoursCw8(['2025-01-02' => '100', '2026-11-28' => '110']);
        HistoriqueCw8EnMemoire::rendreIndisponible();

        $crawler = $this->actualiserLesCours();

        self::assertSame(['Cours actualisés : 1 sur 1.', 'Cours indisponible pour le CW8 : dernier cours connu du 28/11/2026 conservé.'], self::messages($crawler));
        self::assertSame(['2025-01-02' => '100.0000', '2026-11-28' => '110.0000'], $this->coursCw8Conserves());
        self::assertNotSame('—', $this->panneau($ligne)->filter('#ligne-cw8 .valeur')->text());
    }

    #[TestDox('RG-107 — Aucun cours du CW8 jamais obtenu : « Cours indisponible pour le CW8 : aucun cours connu. »')]
    public function testRG107AucunCoursConnu(): void
    {
        $this->detenue('2025-01-02');
        HistoriqueCw8EnMemoire::rendreIndisponible();

        $crawler = $this->actualiserLesCours();

        self::assertSame(['Cours actualisés : 1 sur 1.', self::AVERTISSEMENT_AUCUN_COURS], self::messages($crawler));
        self::assertSame([], $this->coursCw8Conserves());
    }

    #[TestDox('RG-107 — Historique partiel (ne remonte pas jusqu\'à la plus ancienne opération) : cours obtenus conservés, sans avertissement ; la ligne suit RG-104')]
    public function testRG107HistoriquePartiel(): void
    {
        $ligne = $this->detenue('2020-01-02');
        HistoriqueCw8EnMemoire::reinitialiser();
        HistoriqueCw8EnMemoire::definir('2024-01-02', '100');
        HistoriqueCw8EnMemoire::definir('2026-12-01', '150');

        $crawler = $this->actualiserLesCours();

        self::assertSame([self::MESSAGE_LIGNES], self::messages($crawler));
        self::assertSame(['2024-01-02' => '100.0000', '2026-12-01' => '150.0000'], $this->coursCw8Conserves());
        self::assertSame('— Cours du CW8 inconnu au 02/01/2020', $this->tuileCw8($this->panneau($ligne)));
    }

    #[TestDox('RG-107 — Cours d\'une ligne indisponible et CW8 indisponible : l\'avertissement du CW8 vient après celui de la ligne')]
    public function testRG107AvertissementApresceluiDesLignes(): void
    {
        $this->detenue('2025-01-02');
        CoursEnMemoire::reinitialiser();
        HistoriqueCw8EnMemoire::rendreIndisponible();

        $crawler = $this->actualiserLesCours();

        self::assertSame([
            'Cours actualisés : 0 sur 1.',
            'Cours indisponible pour LVMH : dernier cours connu du 01/12/2026 conservé.',
            self::AVERTISSEMENT_AUCUN_COURS,
        ], self::messages($crawler));
    }

    /**
     * Ligne LVMH détenue (achat de 10 actions pour 1 000 €), déjà valorisée, dont le cours est aussi obtenu par l'actualisation des cours.
     */
    private function detenue(string $dateAchat, string $dateCours = '2026-12-01'): Ligne
    {
        $ligne = F::ligne('LVMH', self::LVMH, '120', $dateCours);
        $this->enregistrer($ligne, [F::achat($ligne, $dateAchat, '10', '-1000', self::nouvelImport())]);
        CoursEnMemoire::definir(self::LVMH, '120', 'EUR', $dateCours);

        return $ligne;
    }

    /**
     * État conservé du CW8 : cours déjà en base et jour du dernier rechargement complet (`null` : jamais rechargé).
     *
     * @param array<string, string> $cours
     */
    private function etat(array $cours, ?string $dernierRechargement = '2026-11-01'): void
    {
        if ([] !== $cours) {
            $this->conserverCoursCw8($cours);
        }
        if (null !== $dernierRechargement) {
            static::getContainer()->get(EtatHistoriqueCw8Repository::class)->dater(new \DateTimeImmutable($dernierRechargement));
        }
    }

    private function dateRechargement(): ?string
    {
        return static::getContainer()->get(EtatHistoriqueCw8Repository::class)->dernierRechargementComplet()?->format('Y-m-d');
    }

    private function panneau(Ligne $ligne): Crawler
    {
        $crawler = $this->client->request('GET', '/ligne/'.$ligne->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    private function tuileCw8(Crawler $panneau): string
    {
        return implode(' ', $panneau->filter('#ligne-cw8 dd')->each(static fn (Crawler $dd): string => $dd->text()));
    }
}
