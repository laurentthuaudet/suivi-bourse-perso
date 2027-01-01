<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Change\BceHistoriqueTaux;
use App\Cours\DivisionPubliee;
use App\Cours\EtatHistorique;
use App\Cours\IssueHistorique;
use App\Decimal\Decimal;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Repository\CoursLigneRepository;
use App\Repository\EtatHistoriqueLigneRepository;
use App\Repository\TauxChangeRepository;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Double\HistoriqueCw8EnMemoire;
use App\Tests\Double\HistoriqueLigneEnMemoire;
use App\Tests\Double\HistoriqueTauxEnMemoire;
use App\Tests\Double\TauxChangeEnMemoire;
use App\Tests\Support\Fabrique as F;
use BcMath\Number;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Historique des cours de chaque ligne et taux de change récupérés par « Actualiser les cours » (RG-180 à RG-186, RG-190).
 * Nous sommes le mardi 08/12/2026 (heure de Paris), sauf indication contraire ; les sources sont des doublures (aucun réseau).
 */
final class HistoriqueLigneTest extends TestFonctionnel
{
    private const string LVMH = 'FR0000121014';
    private const string SANOFI = 'FR0000120578';
    private const string NVIDIA = 'US67066G1040';
    private const string MESSAGE = 'Cours actualisés : 1 sur 1.';

    protected static function horlogeSimulee(): MockClock
    {
        return new MockClock('2026-12-08 10:00:00', 'UTC');
    }

    // RG-180 — Historique des cours d'une ligne

    #[TestDox('RG-180 — Première actualisation : historique demandé de la plus ancienne opération moins 14 jours au jour même, cours conservés dans leur devise, devise et date du rechargement retenues, aucun message de plus')]
    public function testRG180PremiereActualisation(): void
    {
        $ligne = $this->detenue();
        HistoriqueLigneEnMemoire::definir(self::LVMH, ['2025-01-17' => '590', '2025-01-31' => '600', '2025-02-03' => '610', '2026-12-08' => '650']);

        $crawler = $this->actualiserLesCours();

        self::assertSame([['2025-01-20', null]], HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
        self::assertSame(['2025-01-31' => '600', '2025-02-03' => '610', '2026-12-08' => '650'], $this->cours($ligne));
        $etat = $this->etat($ligne);
        self::assertSame('EUR', $etat->devise);
        self::assertSame('2026-12-08', $etat->dernierRechargementComplet?->format('Y-m-d'));
        self::assertSame('2026-12-07', $etat->couvertJusquAu?->format('Y-m-d'));
        self::assertNull($etat->sansResultatLe);
        self::assertSame([self::MESSAGE], self::messages($crawler));
    }

    #[TestDox('RG-180 — Actualisation suivante : seuls le dernier jour conservé (02/12/2026), remplacé, et les jours suivants sont demandés ; les cours antérieurs restent (scénario)')]
    public function testRG180ActualisationSuivante(): void
    {
        $ligne = $this->detenue();
        $this->conserver($ligne, ['2025-02-03' => '610', '2026-12-01' => '640', '2026-12-02' => '700']);
        HistoriqueLigneEnMemoire::definir(self::LVMH, ['2025-02-03' => '999', '2026-12-02' => '701', '2026-12-08' => '705']);

        $this->actualiserLesCours();

        self::assertSame([['2026-12-02', null]], HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
        self::assertSame(['2025-02-03' => '610', '2026-12-01' => '640', '2026-12-02' => '701', '2026-12-08' => '705'], $this->cours($ligne));
        self::assertSame('2026-12-07', $this->etat($ligne)->couvertJusquAu?->format('Y-m-d'));
        self::assertSame('2026-11-01', $this->etat($ligne)->dernierRechargementComplet?->format('Y-m-d'));
    }

    #[TestDox('RG-180 — Ligne soldée dont les cours sont conservés jusqu\'à sa dernière opération (scénario Sanofi) : aucune demande')]
    public function testRG180SoldeeDejaCouverte(): void
    {
        $sanofi = $this->sanofi();
        $this->conserver($sanofi, ['2021-01-05' => '80', '2024-03-01' => '90'], null, '2024-03-01');

        $crawler = $this->actualiserLesCours();

        self::assertSame([], HistoriqueLigneEnMemoire::demandesDe(self::SANOFI));
        self::assertSame(['Cours actualisés : 0 sur 0.'], self::messages($crawler));
    }

    #[TestDox('RG-180 — Dernière opération d\'une ligne soldée exclue : elle compte pour la fin de la période demandée')]
    public function testRG180DerniereOperationExclue(): void
    {
        $sanofi = F::ligne('Sanofi', self::SANOFI);
        $import = self::nouvelImport();
        $this->enregistrer($sanofi, [
            F::achat($sanofi, '2021-01-05', '30', '-2400', $import),
            F::vente($sanofi, '2024-03-01', '30', '2696.50', $import),
            F::exclue(F::dividende($sanofi, '2024-06-03', '10', $import)),
        ]);
        $this->conserver($sanofi, ['2021-01-05' => '80', '2024-03-01' => '90'], null, '2024-03-01');
        HistoriqueLigneEnMemoire::definir(self::SANOFI, ['2024-03-01' => '91', '2024-06-03' => '95']);

        $this->actualiserLesCours();

        self::assertSame([['2024-03-01', '2024-06-04']], HistoriqueLigneEnMemoire::demandesDe(self::SANOFI));
        self::assertSame(['2021-01-05' => '80', '2024-03-01' => '91', '2024-06-03' => '95'], $this->cours($sanofi));
        self::assertSame('2024-06-03', $this->etat($sanofi)->couvertJusquAu?->format('Y-m-d'));
    }

    #[TestDox('RG-180 — Ligne soldée dont la dernière opération tombe un samedi : couverte dès qu\'une demande a abouti jusqu\'à ce jour, sans cours ce jour-là ; plus redemandée')]
    public function testRG180SoldeeUnSamedi(): void
    {
        $sanofi = F::ligne('Sanofi', self::SANOFI);
        $import = self::nouvelImport();
        $this->enregistrer($sanofi, [F::achat($sanofi, '2024-01-05', '30', '-2400', $import), F::vente($sanofi, '2024-03-02', '30', '2696.50', $import)]);
        HistoriqueLigneEnMemoire::definir(self::SANOFI, ['2024-01-05' => '80', '2024-03-01' => '90']);

        $this->actualiserLesCours();
        $this->actualiserLesCours();

        self::assertCount(1, HistoriqueLigneEnMemoire::demandesDe(self::SANOFI));
        self::assertSame('2024-03-02', $this->etat($sanofi)->couvertJusquAu?->format('Y-m-d'));
        self::assertSame(['2024-01-05' => '80', '2024-03-01' => '90'], $this->cours($sanofi));
    }

    #[TestDox('RG-180 — Ligne soldée vendue le jour même, cours lu en pleine séance : redemandée une fois à l\'actualisation d\'un jour suivant, puis plus jamais')]
    public function testRG180SoldeeVendueLeJourMeme(): void
    {
        $sanofi = F::ligne('Sanofi', self::SANOFI);
        $import = self::nouvelImport();
        $this->enregistrer($sanofi, [F::achat($sanofi, '2026-11-02', '30', '-2400', $import), F::vente($sanofi, '2026-12-08', '30', '2696.50', $import)]);
        HistoriqueLigneEnMemoire::definir(self::SANOFI, ['2026-11-02' => '80', '2026-12-08' => '90']);

        $this->actualiserLesCours();
        self::assertSame('2026-12-07', $this->etat($sanofi)->couvertJusquAu?->format('Y-m-d'));
        $this->horloge('2026-12-09 10:00:00');
        $this->actualiserLesCours();
        $this->horloge('2026-12-10 10:00:00');
        $this->actualiserLesCours();

        self::assertSame([['2026-10-19', '2026-12-09'], ['2026-12-08', '2026-12-09']], HistoriqueLigneEnMemoire::demandesDe(self::SANOFI));
        self::assertSame('2026-12-08', $this->etat($sanofi)->couvertJusquAu?->format('Y-m-d'));
    }

    #[TestDox('RG-180 — Ligne soldée puis rachetée : redevient détenue, demandée jusqu\'au jour même')]
    public function testRG180SoldeePuisRachetee(): void
    {
        $sanofi = F::ligne('Sanofi', self::SANOFI, '95', '2026-12-08');
        $import = self::nouvelImport();
        $this->enregistrer($sanofi, [
            F::achat($sanofi, '2021-01-05', '30', '-2400', $import),
            F::vente($sanofi, '2024-03-01', '30', '2696.50', $import),
            F::achat($sanofi, '2026-06-01', '10', '-900', $import),
        ]);
        CoursEnMemoire::definir(self::SANOFI, '95', 'EUR', '2026-12-08');
        $this->conserver($sanofi, ['2021-01-05' => '80', '2024-03-01' => '90'], '2026-11-01', '2024-03-01');
        HistoriqueLigneEnMemoire::definir(self::SANOFI, ['2024-03-01' => '90', '2026-12-08' => '95']);

        $this->actualiserLesCours();

        self::assertSame([['2024-03-01', null]], HistoriqueLigneEnMemoire::demandesDe(self::SANOFI));
        self::assertArrayHasKey('2026-12-08', $this->cours($sanofi));
    }

    #[TestDox('RG-180 — Plus ancienne opération de la ligne exclue : elle compte pour la période demandée')]
    public function testRG180PlusAncienneOperationExclue(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH, '120', '2026-12-08');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::exclue(F::achat($ligne, '2020-01-02', '5', '-500', $import)), F::achat($ligne, '2024-01-02', '5', '-600', $import)]);
        CoursEnMemoire::definir(self::LVMH, '120', 'EUR', '2026-12-08');

        $this->actualiserLesCours();

        self::assertSame([['2019-12-19', null]], HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
    }

    #[TestDox('RG-180 — Aucune opération importée : rien n\'est demandé')]
    public function testRG180AucuneOperation(): void
    {
        $crawler = $this->actualiserLesCours();

        self::assertSame([], HistoriqueLigneEnMemoire::demandes());
        self::assertSame(['Cours actualisés : 0 sur 0.'], self::messages($crawler));
    }

    #[TestDox('RG-180 / RG-183 — Réponse sans aucun cours : historique indisponible pour cette ligne, rien n\'est conservé')]
    public function testRG180ReponseSansAucunCours(): void
    {
        $ligne = $this->detenue();
        HistoriqueLigneEnMemoire::definir(self::LVMH, ['2020-01-02' => '500']);

        $this->actualiserLesCours();

        self::assertSame([], $this->cours($ligne));
        self::assertNull($this->etat($ligne)->dernierRechargementComplet);
    }

    // RG-181 — Remontée

    #[TestDox('RG-181 — Import d\'un achat du 15/05/2024 plus ancien que l\'historique conservé : remontée de 14 jours avant à la veille du plus ancien cours, avec le présent (scénario)')]
    public function testRG181Remontee(): void
    {
        $ligne = $this->detenue('2024-05-15');
        $this->conserver($ligne, ['2025-02-03' => '610', '2026-12-02' => '700']);
        HistoriqueLigneEnMemoire::definir(self::LVMH, ['2024-05-10' => '500', '2024-05-15' => '510', '2025-01-02' => '580', '2025-02-03' => '999', '2026-12-02' => '701', '2026-12-08' => '705']);

        $this->actualiserLesCours();

        self::assertSame([['2026-12-02', null], ['2024-05-01', '2025-02-03']], HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
        self::assertSame(['2024-05-10' => '500', '2024-05-15' => '510', '2025-01-02' => '580', '2025-02-03' => '610', '2026-12-02' => '701', '2026-12-08' => '705'], $this->cours($ligne));
    }

    #[TestDox('RG-181 — Remontée en échec : silencieuse, présent conservé, retentée à l\'actualisation suivante')]
    public function testRG181RemonteeEnEchec(): void
    {
        $ligne = $this->detenue('2024-05-15');
        $this->conserver($ligne, ['2025-02-03' => '610', '2026-12-02' => '700']);
        HistoriqueLigneEnMemoire::scenario(self::LVMH, [['EUR', ['2026-12-02' => '701', '2026-12-08' => '705']], null, ['EUR', ['2024-05-15' => '510']]]);

        $crawler = $this->actualiserLesCours();

        self::assertSame([self::MESSAGE], self::messages($crawler));
        self::assertSame(['2025-02-03' => '610', '2026-12-02' => '701', '2026-12-08' => '705'], $this->cours($ligne));

        HistoriqueLigneEnMemoire::scenario(self::LVMH, [['EUR', ['2026-12-08' => '706']], ['EUR', ['2024-05-15' => '510']]]);
        $this->actualiserLesCours();

        self::assertSame(['2024-05-15' => '510', '2025-02-03' => '610', '2026-12-02' => '701', '2026-12-08' => '706'], $this->cours($ligne));
    }

    // RG-182 — Rechargement périodique

    #[TestDox('RG-182 — Dernier rechargement complet du 05/09/2026 : tout l\'historique est récupéré et remplace les cours conservés (un jour absent de la réponse disparaît), prochain rechargement le 09/03/2027 (scénario)')]
    public function testRG182RechargementPeriodique(): void
    {
        $ligne = $this->detenue();
        $this->conserver($ligne, ['2025-02-03' => '610', '2025-06-02' => '620', '2026-12-02' => '700'], '2026-09-05');
        HistoriqueLigneEnMemoire::definir(self::LVMH, ['2025-02-03' => '611', '2026-12-02' => '701', '2026-12-08' => '705']);

        $this->actualiserLesCours();

        self::assertSame([['2025-01-20', null]], HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
        self::assertSame(['2025-02-03' => '611', '2026-12-02' => '701', '2026-12-08' => '705'], $this->cours($ligne));
        self::assertSame('2026-12-08', $this->etat($ligne)->dernierRechargementComplet?->format('Y-m-d'));
        $this->horloge('2027-03-08 10:00:00');
        $this->actualiserLesCours();
        self::assertCount(2, HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
        self::assertSame([['2025-01-20', null], ['2026-12-08', null]], HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
        $this->horloge('2027-03-09 10:00:00');
        $this->actualiserLesCours();
        self::assertSame(['2025-01-20', null], HistoriqueLigneEnMemoire::demandesDe(self::LVMH)[2]);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function delaisDeRechargement(): iterable
    {
        yield '90 jours exactement : pas de rechargement' => ['2026-09-09', false];
        yield '91 jours : rechargement' => ['2026-09-08', true];
    }

    #[DataProvider('delaisDeRechargement')]
    #[TestDox('RG-182 — Dernier rechargement complet il y a exactement 90 jours : pas de rechargement ; 91 jours : rechargement')]
    public function testRG182Delai(string $rechargement, bool $recharge): void
    {
        $ligne = $this->detenue();
        $this->conserver($ligne, ['2025-02-03' => '610', '2026-12-02' => '700'], $rechargement);
        HistoriqueLigneEnMemoire::definir(self::LVMH, ['2025-02-03' => '611', '2026-12-02' => '701']);

        $this->actualiserLesCours();

        self::assertSame($recharge ? [['2025-01-20', null]] : [['2026-12-02', null]], HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
    }

    #[TestDox('RG-182 — Rechargement en échec : historique conservé inchangé, date du rechargement inchangée, retenté au clic suivant, sans message')]
    public function testRG182RechargementEnEchec(): void
    {
        $ligne = $this->detenue();
        $this->conserver($ligne, ['2025-02-03' => '610', '2026-12-02' => '700'], '2026-09-05');
        HistoriqueLigneEnMemoire::rendreEnEchec(self::LVMH);

        $crawler = $this->actualiserLesCours();

        self::assertSame([self::MESSAGE], self::messages($crawler));
        self::assertSame(['2025-02-03' => '610', '2026-12-02' => '700'], $this->cours($ligne));
        self::assertSame('2026-09-05', $this->etat($ligne)->dernierRechargementComplet?->format('Y-m-d'));
        $this->actualiserLesCours();
        self::assertCount(2, HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
    }

    #[TestDox('RG-182 — Rechargement ne renvoyant qu\'une partie de l\'historique : il remplace tout et compte comme fait')]
    public function testRG182RechargementPartiel(): void
    {
        $ligne = $this->detenue();
        $this->conserver($ligne, ['2025-02-03' => '610', '2025-06-02' => '620', '2026-12-02' => '700'], '2026-09-05');
        HistoriqueLigneEnMemoire::definir(self::LVMH, ['2026-12-02' => '701']);

        $this->actualiserLesCours();

        self::assertSame(['2026-12-02' => '701'], $this->cours($ligne));
        self::assertSame('2026-12-08', $this->etat($ligne)->dernierRechargementComplet?->format('Y-m-d'));
    }

    #[TestDox('RG-182 — Ligne soldée : jamais rechargée périodiquement')]
    public function testRG182SoldeeJamaisRechargee(): void
    {
        $sanofi = $this->sanofi();
        $this->conserver($sanofi, ['2021-01-05' => '80', '2024-03-01' => '90'], '2020-01-01', '2024-03-01');

        $this->actualiserLesCours();

        self::assertSame([], HistoriqueLigneEnMemoire::demandesDe(self::SANOFI));
    }

    #[TestDox('RG-182 — Lignes chargées le même jour à la mise en service : leurs rechargements tombent le même jour, 91 jours plus tard')]
    public function testRG182LignesChargeesLeMemeJour(): void
    {
        $lvmh = $this->detenue();
        $autre = F::ligne('Air Liquide', 'FR0000120073', '170', '2026-12-08');
        $this->enregistrer($autre, [F::achat($autre, '2025-03-03', '5', '-800', self::nouvelImport())]);
        CoursEnMemoire::definir('FR0000120073', '170', 'EUR', '2026-12-08');
        HistoriqueLigneEnMemoire::definir(self::LVMH, ['2025-02-03' => '610', '2026-12-08' => '650']);
        HistoriqueLigneEnMemoire::definir('FR0000120073', ['2025-03-03' => '150', '2026-12-08' => '170']);

        $this->actualiserLesCours();

        self::assertSame($this->etat($lvmh)->dernierRechargementComplet?->format('Y-m-d'), $this->etat($autre)->dernierRechargementComplet?->format('Y-m-d'));
        $this->horloge('2027-03-09 10:00:00');
        $this->actualiserLesCours();
        self::assertSame([['2025-01-20', null], ['2025-01-20', null]], HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
        self::assertSame([['2025-02-17', null], ['2025-02-17', null]], HistoriqueLigneEnMemoire::demandesDe('FR0000120073'));
    }

    // RG-183 — Historique indisponible

    #[TestDox('RG-183 — Historique de LVMH en échec, cours actuel obtenu : « Cours actualisés : 3 sur 3. » sans autre message, cours historiques déjà conservés inchangés (scénario)')]
    public function testRG183HistoriqueEnEchec(): void
    {
        $lvmh = $this->detenue();
        foreach ([['Air Liquide', 'FR0000120073'], ['Sanofi', self::SANOFI]] as [$nom, $isin]) {
            $autre = F::ligne($nom, $isin, '100', '2026-12-08');
            $this->enregistrer($autre, [F::achat($autre, '2025-03-03', '5', '-500', self::nouvelImport())]);
            CoursEnMemoire::definir($isin, '100', 'EUR', '2026-12-08');
            HistoriqueLigneEnMemoire::definir($isin, ['2025-03-03' => '90', '2026-12-08' => '100']);
        }
        $this->conserver($lvmh, ['2025-02-03' => '610', '2026-12-02' => '700']);
        HistoriqueLigneEnMemoire::rendreEnEchec(self::LVMH);

        $crawler = $this->actualiserLesCours();

        self::assertSame(['Cours actualisés : 3 sur 3.'], self::messages($crawler));
        self::assertSame(['2025-02-03' => '610', '2026-12-02' => '700'], $this->cours($lvmh));
    }

    #[TestDox('RG-183 — Historique et cours actuel en échec : seul le message de RG-17')]
    public function testRG183HistoriqueEtCoursEnEchec(): void
    {
        $this->detenue();
        CoursEnMemoire::reinitialiser();
        HistoriqueLigneEnMemoire::rendreEnEchec(self::LVMH);

        $crawler = $this->actualiserLesCours();

        self::assertSame(['Cours actualisés : 0 sur 1.', 'Cours indisponible pour LVMH : dernier cours connu du 08/12/2026 conservé.'], self::messages($crawler));
    }

    #[TestDox('RG-183 — Historique d\'une ligne soldée en échec : aucun message')]
    public function testRG183SoldeeEnEchec(): void
    {
        $this->sanofi();
        HistoriqueLigneEnMemoire::rendreEnEchec(self::SANOFI);

        $crawler = $this->actualiserLesCours();

        self::assertSame(['Cours actualisés : 0 sur 0.'], self::messages($crawler));
    }

    // RG-184 — Taux de change

    #[TestDox('RG-184 — Action en dollars : taux de la devise demandés de la plus ancienne opération moins 14 jours à aujourd\'hui et conservés ; devise connue ensuite, complément depuis le dernier jour conservé')]
    public function testRG184TauxDeChange(): void
    {
        $nvidia = $this->nvidia();
        HistoriqueLigneEnMemoire::definir(self::NVIDIA, ['2024-01-02' => '48', '2026-12-08' => '180'], 'USD');
        HistoriqueTauxEnMemoire::publier('USD', '2023-12-20', '1.1000');
        HistoriqueTauxEnMemoire::publier('USD', '2026-12-05', '1.1650');

        $this->actualiserLesCours();

        self::assertSame([['USD', '2023-12-19', null]], HistoriqueTauxEnMemoire::demandes());
        self::assertSame(['2023-12-20' => '1.1', '2026-12-05' => '1.165'], $this->taux('USD'));
        HistoriqueTauxEnMemoire::publier('USD', '2026-12-08', '1.1700');
        $this->actualiserLesCours();
        self::assertSame([['USD', '2023-12-19', null], ['USD', '2026-12-05', null]], HistoriqueTauxEnMemoire::demandes());
        self::assertSame('1.17', $this->taux('USD')['2026-12-08'] ?? null);
        self::assertSame('USD', $this->etat($nvidia)->devise);
    }

    #[TestDox('RG-184 — Ligne soldée hors euro à sa première actualisation : la devise apparaît avec la réponse, ses taux sont demandés dans la même actualisation')]
    public function testRG184DeviseApparueAvecLaReponse(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA);
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-02', '5', '-250', $import), F::vente($ligne, '2024-03-01', '5', '400', $import)]);
        HistoriqueLigneEnMemoire::definir(self::NVIDIA, ['2024-01-02' => '48', '2024-03-01' => '80'], 'USD');
        HistoriqueTauxEnMemoire::publier('USD', '2024-01-02', '1.0950');

        $this->actualiserLesCours();

        self::assertSame([['USD', '2023-12-19', null]], HistoriqueTauxEnMemoire::demandes());
        self::assertSame(['2024-01-02' => '1.095'], $this->taux('USD'));
    }

    #[TestDox('RG-184 — Plusieurs lignes d\'une devise apparue avec les réponses, la plus récente lue en premier : taux demandés en une fois depuis la plus ancienne opération de toutes, moins 14 jours')]
    public function testRG184DeviseApparueSurPlusieursLignes(): void
    {
        $this->soldeeEnDollars('Alpha', self::LVMH, '2024-07-24');
        $this->soldeeEnDollars('Beta', self::SANOFI, '2024-03-11');
        HistoriqueTauxEnMemoire::publier('USD', '2024-03-11', '1.0900');

        $this->actualiserLesCours();

        self::assertSame([['USD', '2024-02-26', null]], HistoriqueTauxEnMemoire::demandes());
        self::assertSame(['2024-03-11' => '1.09'], $this->taux('USD'));
    }

    /**
     * @return iterable<string, array{array<string, string>, list<array{string, string, string|null}>}>
     */
    public static function complementsDeTaux(): iterable
    {
        yield 'aucun taux conservé' => [[], [['USD', '2023-12-19', null], ['USD', '2023-02-15', '2023-12-19']]];
        yield 'taux conservés couvrant la ligne connue' => [
            ['2023-12-20' => '1.1'],
            [['USD', '2023-12-20', null], ['USD', '2023-02-15', '2023-12-20']],
        ];
        yield 'remontée déjà demandée pour la ligne connue' => [
            ['2026-01-02' => '1.1'],
            [['USD', '2026-01-02', null], ['USD', '2023-12-19', '2026-01-02'], ['USD', '2023-02-15', '2023-12-19']],
        ];
        yield 'taux conservés couvrant déjà la ligne ancienne' => [['2023-02-16' => '1.1'], [['USD', '2023-02-16', null]]];
    }

    /**
     * @param array<string, string>                    $conserves
     * @param list<array{string, string, string|null}> $demandes
     */
    #[DataProvider('complementsDeTaux')]
    #[TestDox('RG-184 — Devise déjà demandée, une ligne plus ancienne la révèle dans sa réponse : seul le complément manquant est demandé dans la même actualisation')]
    public function testRG184ComplementPourUneLignePlusAncienne(array $conserves, array $demandes): void
    {
        $this->conserver($this->nvidia(), ['2024-01-02' => '48'], devise: 'USD');
        HistoriqueLigneEnMemoire::definir(self::NVIDIA, ['2026-12-08' => '180'], 'USD');
        $this->soldeeEnDollars('Ancienne', self::SANOFI, '2023-03-01');
        static::getContainer()->get(TauxChangeRepository::class)->remplacer('USD', array_map(F::nombre(...), $conserves));
        HistoriqueTauxEnMemoire::publier('USD', '2023-03-01', '1.0700');

        $this->actualiserLesCours();

        self::assertSame($demandes, HistoriqueTauxEnMemoire::demandes());
        if (!isset($conserves['2023-02-16'])) {
            self::assertSame('1.07', $this->taux('USD')['2023-03-01'] ?? null);
        }
    }

    #[TestDox('RG-184 — Remontée des taux en échec : le complément plus ancien n\'est pas conservé, pour ne pas laisser de trou ; tout est redemandé à l\'actualisation suivante')]
    public function testRG184ComplementSansRemontee(): void
    {
        $this->conserver($this->nvidia(), ['2024-01-02' => '48'], devise: 'USD');
        HistoriqueLigneEnMemoire::definir(self::NVIDIA, ['2026-12-08' => '180'], 'USD');
        $this->soldeeEnDollars('Ancienne', self::SANOFI, '2023-03-01');
        static::getContainer()->get(TauxChangeRepository::class)->remplacer('USD', ['2026-01-02' => F::nombre('1.1')]);
        HistoriqueTauxEnMemoire::publier('USD', '2023-03-01', '1.0700');
        HistoriqueTauxEnMemoire::rendreEnEchecDepuis('USD', '2023-12-19');

        $this->actualiserLesCours();

        self::assertSame(['2026-01-02' => '1.1'], $this->taux('USD'));

        HistoriqueTauxEnMemoire::retablir();
        $dejaDemandes = \count(HistoriqueTauxEnMemoire::demandes());
        $this->actualiserLesCours();

        self::assertSame([['USD', '2026-01-02', null], ['USD', '2023-02-15', '2026-01-02']], \array_slice(HistoriqueTauxEnMemoire::demandes(), $dejaDemandes));
        self::assertSame(['2023-03-01' => '1.07', '2026-01-02' => '1.1'], $this->taux('USD'));
    }

    #[TestDox('RG-183 / RG-184 — Remontée des taux répondue par la BCE en 200 illisible : un échec, le complément plus ancien n\'est pas conservé')]
    public function testRG183RemonteeIllisible(): void
    {
        $this->conserver($this->nvidia(), ['2024-01-02' => '48'], devise: 'USD');
        HistoriqueLigneEnMemoire::definir(self::NVIDIA, ['2026-12-08' => '180'], 'USD');
        $this->soldeeEnDollars('Ancienne', self::SANOFI, '2023-03-01');
        static::getContainer()->get(TauxChangeRepository::class)->remplacer('USD', ['2026-01-02' => F::nombre('1.1')]);
        $demandes = [];
        $bce = new MockHttpClient(static function (string $methode, string $url) use (&$demandes): MockResponse {
            parse_str((string) parse_url($url, \PHP_URL_QUERY), $parametres);
            $demandes[] = $parametres['startPeriod'] ?? null;

            // La remontée de la ligne connue est illisible ; le complément de la ligne ancienne, lui, serait lu.
            return new MockResponse(match ($parametres['startPeriod'] ?? null) {
                '2023-12-19' => '<html>Maintenance</html>',
                '2023-02-15' => "TIME_PERIOD,OBS_VALUE\n2023-03-01,1.0700",
                default => "TIME_PERIOD,OBS_VALUE\n",
            });
        }, 'https://bce.test');
        $this->client->disableReboot();
        static::getContainer()->set(HistoriqueTauxEnMemoire::class, new BceHistoriqueTaux($bce, Clock::get()));

        $this->actualiserLesCours();

        self::assertSame(['2026-01-02', '2023-12-19', '2023-02-15'], $demandes);
        self::assertSame(['2026-01-02' => '1.1'], $this->taux('USD'));
    }

    #[TestDox('RG-184 — Devise sans série de taux : rien n\'est conservé, redemandée à chaque actualisation ; taux en échec : silencieux')]
    public function testRG184DeviseSansSerie(): void
    {
        $this->nvidia();
        HistoriqueLigneEnMemoire::definir(self::NVIDIA, ['2024-01-02' => '48', '2026-12-08' => '180'], 'USD');

        $this->actualiserLesCours();
        HistoriqueTauxEnMemoire::rendreEnEchec('USD');
        $crawler = $this->actualiserLesCours();

        self::assertSame([], $this->taux('USD'));
        self::assertCount(2, HistoriqueTauxEnMemoire::demandes());
        self::assertSame([self::MESSAGE], self::messages($crawler));
    }

    // RG-185 — Rupture

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function ecarts(): iterable
    {
        yield 'écart de 20 % exactement à la baisse : pas de rechargement' => ['560', false];
        yield 'écart de 20 % exactement à la hausse : pas de rechargement' => ['840', false];
        yield 'écart de 20,01 % à la baisse : rechargement' => ['559.93', true];
        yield 'écart de 20,01 % à la hausse : rechargement' => ['840.07', true];
        yield 'historique réécrit : 700,00 devient 70,00 (scénario)' => ['70', true];
    }

    #[DataProvider('ecarts')]
    #[TestDox('RG-185 — Cours du dernier jour conservé obtenu de nouveau : rechargement complet dans la même actualisation au-delà de 20 %, à la hausse comme à la baisse ; date du rechargement du jour')]
    public function testRG185Rupture(string $obtenu, bool $rechargement): void
    {
        $ligne = $this->detenue();
        $this->conserver($ligne, ['2025-02-03' => '610', '2026-12-02' => '700']);
        HistoriqueLigneEnMemoire::scenario(self::LVMH, [['EUR', ['2026-12-02' => $obtenu]], ['EUR', ['2025-02-03' => '61', '2026-12-02' => $obtenu, '2026-12-08' => '71']]]);

        $this->actualiserLesCours();

        self::assertCount($rechargement ? 2 : 1, HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
        self::assertSame($rechargement ? [['2025-01-20', null]] : [], \array_slice(HistoriqueLigneEnMemoire::demandesDe(self::LVMH), 1));
        if ($rechargement) {
            self::assertSame(['2025-02-03' => '61', '2026-12-02' => $obtenu, '2026-12-08' => '71'], $this->cours($ligne));
            self::assertSame('2026-12-08', $this->etat($ligne)->dernierRechargementComplet?->format('Y-m-d'));
        } else {
            self::assertSame($obtenu, $this->cours($ligne)['2026-12-02']);
            self::assertSame('2026-11-01', $this->etat($ligne)->dernierRechargementComplet?->format('Y-m-d'));
        }
    }

    #[TestDox('RG-185 — Devise de cotation différente de celle conservée (changement de place) : rechargement complet dans la nouvelle devise')]
    public function testRG185ChangementDeDevise(): void
    {
        $ligne = $this->detenue();
        $this->conserver($ligne, ['2025-02-03' => '610', '2026-12-02' => '700']);
        HistoriqueLigneEnMemoire::scenario(self::LVMH, [['USD', ['2026-12-02' => '700']], ['USD', ['2025-02-03' => '650', '2026-12-02' => '700']]]);

        $this->actualiserLesCours();

        self::assertSame('USD', $this->etat($ligne)->devise);
        self::assertSame(['2025-02-03' => '650', '2026-12-02' => '700'], $this->cours($ligne));
    }

    #[TestDox('RG-185 — Rechargement déclenché puis en échec : aucun cours historique de cette ligne obtenu n\'est conservé, son dernier cours (RG-16) l\'est, la rupture est redétectée au clic suivant')]
    public function testRG185RechargementEnEchec(): void
    {
        $ligne = $this->detenue();
        $this->conserver($ligne, ['2025-02-03' => '610', '2026-12-02' => '700']);
        HistoriqueLigneEnMemoire::scenario(self::LVMH, [['EUR', ['2026-12-02' => '70', '2026-12-08' => '71']], null]);

        $crawler = $this->actualiserLesCours();

        self::assertSame(['2025-02-03' => '610', '2026-12-02' => '700'], $this->cours($ligne));
        self::assertSame('2026-11-01', $this->etat($ligne)->dernierRechargementComplet?->format('Y-m-d'));
        self::assertSame([self::MESSAGE], self::messages($crawler));
        self::assertSame('120', Decimal::compact($this->entityManager()->getRepository(Ligne::class)->find($ligne->getId())?->coursEur() ?? new Number(0)));

        HistoriqueLigneEnMemoire::scenario(self::LVMH, [['EUR', ['2026-12-02' => '70']], ['EUR', ['2025-02-03' => '61', '2026-12-02' => '70']]]);
        $this->actualiserLesCours();

        self::assertSame(['2025-02-03' => '61', '2026-12-02' => '70'], $this->cours($ligne));
    }

    #[TestDox('RG-185 — Réponse ne contenant pas le dernier jour conservé : pas de comparaison, pas de rechargement')]
    public function testRG185ReponseSansLeDernierJour(): void
    {
        $ligne = $this->detenue();
        $this->conserver($ligne, ['2025-02-03' => '610', '2026-12-02' => '700']);
        HistoriqueLigneEnMemoire::scenario(self::LVMH, [['EUR', ['2026-12-03' => '70', '2026-12-08' => '71']]]);

        $this->actualiserLesCours();

        self::assertCount(1, HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
        self::assertSame(['2025-02-03' => '610', '2026-12-02' => '700', '2026-12-03' => '70', '2026-12-08' => '71'], $this->cours($ligne));
    }

    #[TestDox('RG-185 — Division publiée depuis la dernière actualisation : le cours coté du dernier jour conservé est inchangé, pas de rupture')]
    public function testRG185DivisionPublieeDepuis(): void
    {
        $ligne = $this->detenue();
        $this->conserver($ligne, ['2025-02-03' => '610', '2026-12-02' => '700']);
        HistoriqueLigneEnMemoire::definir(self::LVMH, ['2026-12-02' => '700', '2026-12-08' => '71'], 'EUR', [['2026-12-08', '10', '1']]);

        $this->actualiserLesCours();

        self::assertCount(1, HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
        self::assertSame('2026-12-08', $this->divisions($ligne)[0]->jour);
    }

    #[TestDox('RG-185 — Ligne soldée : jamais de rupture, elle n\'est plus demandée')]
    public function testRG185SoldeeJamaisDeRupture(): void
    {
        $sanofi = $this->sanofi();
        $this->conserver($sanofi, ['2021-01-05' => '80', '2024-03-01' => '90'], null, '2024-03-01');
        HistoriqueLigneEnMemoire::definir(self::SANOFI, ['2024-03-01' => '9']);

        $this->actualiserLesCours();

        self::assertSame([], HistoriqueLigneEnMemoire::demandesDe(self::SANOFI));
        self::assertSame('90', $this->cours($sanofi)['2024-03-01']);
    }

    #[TestDox('RG-185 — Rechargement périodique déjà dû la même fois : un seul rechargement')]
    public function testRG185UnSeulRechargement(): void
    {
        $ligne = $this->detenue();
        $this->conserver($ligne, ['2025-02-03' => '610', '2026-12-02' => '700'], '2026-09-05');
        HistoriqueLigneEnMemoire::scenario(self::LVMH, [['EUR', ['2025-02-03' => '61', '2026-12-02' => '70']]]);

        $this->actualiserLesCours();

        self::assertCount(1, HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
        self::assertSame('70', $this->cours($ligne)['2026-12-02']);
    }

    // RG-186 — Demande sans résultat espacée

    #[TestDox('RG-186 — Action inconnue de la source : demande renouvelée au bout de 91 jours seulement, pas avant, aucun message, aucun cours conservé')]
    public function testRG186ActionInconnue(): void
    {
        $ligne = $this->detenue();
        HistoriqueLigneEnMemoire::rendreInconnue(self::LVMH);

        $crawler = $this->actualiserLesCours();
        self::assertSame([self::MESSAGE], self::messages($crawler));
        self::assertSame('2026-12-08', $this->etat($ligne)->sansResultatLe?->format('Y-m-d'));
        self::assertSame([], $this->cours($ligne));

        $this->horloge('2027-03-08 10:00:00');
        $this->actualiserLesCours();
        self::assertCount(1, HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
        $this->horloge('2027-03-09 10:00:00');
        $this->actualiserLesCours();
        self::assertCount(2, HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
    }

    #[TestDox('RG-186 — Opération antérieure au premier cours publié (scénario Sanofi, 05/01/2009) : remontée renouvelée au bout de 91 jours, présent conservé à chaque actualisation')]
    public function testRG186OperationAvantLePremierCours(): void
    {
        $sanofi = F::ligne('Sanofi', self::SANOFI, '95', '2026-12-08');
        $this->enregistrer($sanofi, [F::transfert($sanofi, '2009-01-05', '30', '-1000', self::nouvelImport())]);
        CoursEnMemoire::definir(self::SANOFI, '95', 'EUR', '2026-12-08');
        $this->conserver($sanofi, ['2009-03-02' => '50', '2026-12-02' => '90']);
        HistoriqueLigneEnMemoire::definir(self::SANOFI, ['2009-03-02' => '50', '2026-12-02' => '91', '2026-12-08' => '95']);

        $this->actualiserLesCours();

        self::assertSame([['2026-12-02', null], ['2008-12-22', '2009-03-02']], HistoriqueLigneEnMemoire::demandesDe(self::SANOFI));
        self::assertSame('2026-12-08', $this->etat($sanofi)->sansResultatLe?->format('Y-m-d'));
        self::assertSame('95', $this->cours($sanofi)['2026-12-08']);

        $this->horloge('2026-12-09 10:00:00');
        $this->actualiserLesCours();
        self::assertSame([['2026-12-02', null], ['2008-12-22', '2009-03-02'], ['2026-12-08', null]], HistoriqueLigneEnMemoire::demandesDe(self::SANOFI));
        // Le rechargement périodique est à jour : seule l'attente de 90 jours retient la remontée, renouvelée au bout de 91 jours.
        $this->conserver($sanofi, ['2009-03-02' => '50', '2026-12-08' => '95'], '2027-01-10', '2026-12-08', 'EUR', '2026-12-08');
        $this->horloge('2027-03-08 10:00:00');
        $this->actualiserLesCours();
        self::assertCount(4, HistoriqueLigneEnMemoire::demandesDe(self::SANOFI));
        $this->horloge('2027-03-09 10:00:00');
        $this->actualiserLesCours();
        self::assertSame([['2026-12-08', null], ['2008-12-22', '2009-03-02']], \array_slice(HistoriqueLigneEnMemoire::demandesDe(self::SANOFI), 4));
    }

    #[TestDox('RG-186 — Import d\'une opération encore plus ancienne pendant l\'attente : pas de nouvelle remontée avant la fin des 90 jours')]
    public function testRG186OperationEncorePlusAncienne(): void
    {
        $ligne = $this->detenue('2008-06-02');
        $this->conserver($ligne, ['2009-03-02' => '50', '2026-12-02' => '90'], '2026-11-01', '2026-12-07', 'EUR', '2026-12-01');
        HistoriqueLigneEnMemoire::definir(self::LVMH, ['2026-12-02' => '91']);

        $this->actualiserLesCours();

        self::assertSame([['2026-12-02', null]], HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
    }

    #[TestDox('RG-186 — Source injoignable, délai dépassé, limitation de débit ou réponse illisible : renouvelée au clic suivant, aucune attente')]
    public function testRG186EchecRenouvele(): void
    {
        $ligne = $this->detenue();
        HistoriqueLigneEnMemoire::rendreEnEchec(self::LVMH);

        $this->actualiserLesCours();
        $this->actualiserLesCours();

        self::assertCount(2, HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
        self::assertNull($this->etat($ligne)->sansResultatLe);
    }

    #[TestDox('RG-186 — Remontée sans résultat en attente et rechargement périodique dû (RG-182) : le rechargement a lieu ; sans cours assez ancien, l\'attente de 90 jours repart')]
    public function testRG186AttenteEtRechargementPeriodique(): void
    {
        $ligne = $this->detenue('2008-06-02');
        $this->conserver($ligne, ['2009-03-02' => '50', '2026-12-02' => '90'], '2026-09-05', '2026-12-07', 'EUR', '2026-12-01');
        HistoriqueLigneEnMemoire::definir(self::LVMH, ['2009-03-02' => '50', '2026-12-02' => '91']);

        $this->actualiserLesCours();

        self::assertSame([['2008-05-19', null]], HistoriqueLigneEnMemoire::demandesDe(self::LVMH));
        self::assertSame('2026-12-08', $this->etat($ligne)->sansResultatLe?->format('Y-m-d'));
        self::assertSame('2026-12-08', $this->etat($ligne)->dernierRechargementComplet?->format('Y-m-d'));
    }

    #[TestDox('RG-186 — Demande obtenant enfin un cours au plus tard le jour de la plus ancienne opération : l\'attente est levée')]
    public function testRG186AttenteLevee(): void
    {
        $ligne = $this->detenue('2009-04-01');
        $this->conserver($ligne, ['2009-05-04' => '50', '2026-12-02' => '90'], '2026-11-01', '2026-12-07', 'EUR', '2026-09-01');
        HistoriqueLigneEnMemoire::definir(self::LVMH, ['2009-03-30' => '49', '2009-05-04' => '50', '2026-12-02' => '91']);

        $this->actualiserLesCours();

        self::assertNull($this->etat($ligne)->sansResultatLe);
        self::assertArrayHasKey('2009-03-30', $this->cours($ligne));
    }

    #[TestDox('RG-186 — Réponse lisible ne contenant aucun cours assez ancien (complet commençant trop tard) : cours obtenus conservés, attente de 90 jours')]
    public function testRG186CompletCommencantTropTard(): void
    {
        $ligne = $this->detenue('2009-01-05');
        HistoriqueLigneEnMemoire::definir(self::LVMH, ['2009-03-02' => '50', '2026-12-08' => '95']);

        $this->actualiserLesCours();

        self::assertSame(['2009-03-02' => '50', '2026-12-08' => '95'], $this->cours($ligne));
        self::assertSame('2026-12-08', $this->etat($ligne)->sansResultatLe?->format('Y-m-d'));
    }

    // RG-190 — Divisions publiées par la source des cours

    #[TestDox('RG-190 — Historique de NVIDIA Corp. récupéré, la source publie une division de ratio 10 le 10/06/2024 : elle est conservée avec les cours (scénario)')]
    public function testRG190DivisionConservee(): void
    {
        $nvidia = $this->nvidia();
        HistoriqueLigneEnMemoire::definir(self::NVIDIA, ['2024-01-02' => '48', '2024-06-10' => '121', '2026-12-08' => '180'], 'USD', [['2024-06-10', '10', '1']]);

        $this->actualiserLesCours();

        $divisions = $this->divisions($nvidia);
        self::assertCount(1, $divisions);
        self::assertSame('2024-06-10', $divisions[0]->jour);
        self::assertSame('10', Decimal::compact($divisions[0]->ratio()));
    }

    #[TestDox('RG-190 — Division publiée depuis la dernière actualisation : obtenue avec le présent, conservée ; une division déjà conservée à la même date est remplacée')]
    public function testRG190DivisionDepuisLaDerniereActualisation(): void
    {
        $nvidia = $this->nvidia();
        $this->conserver($nvidia, ['2024-01-02' => '48', '2026-12-02' => '170'], '2026-11-01', '2026-12-07', 'USD', null, [new DivisionPubliee('2026-12-05', F::nombre('2'), F::nombre('1'))]);
        HistoriqueLigneEnMemoire::definir(self::NVIDIA, ['2026-12-02' => '170', '2026-12-08' => '85'], 'USD', [['2026-12-05', '4', '1']]);

        $this->actualiserLesCours();

        $divisions = $this->divisions($nvidia);
        self::assertCount(1, $divisions);
        self::assertSame('4', Decimal::compact($divisions[0]->numerateur));
    }

    #[TestDox('RG-190 — Rechargement complet : les divisions conservées sont remplacées par celles de la réponse, une division absente de la réponse disparaît')]
    public function testRG190RechargementRemplaceLesDivisions(): void
    {
        $nvidia = $this->nvidia();
        $this->conserver($nvidia, ['2024-01-02' => '48', '2026-12-02' => '170'], '2026-09-05', '2026-12-07', 'USD', null, [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1')), new DivisionPubliee('2025-05-05', F::nombre('2'), F::nombre('1'))]);
        HistoriqueLigneEnMemoire::definir(self::NVIDIA, ['2024-01-02' => '48', '2026-12-08' => '180'], 'USD', [['2024-06-10', '10', '1']]);

        $this->actualiserLesCours();

        self::assertSame(['2024-06-10'], array_map(static fn (DivisionPubliee $d): string => $d->jour, $this->divisions($nvidia)));
    }

    #[TestDox('RG-190 — Division publiée avant la période demandée (avant la plus ancienne opération moins la marge) : non conservée')]
    public function testRG190DivisionAvantLaPeriode(): void
    {
        $nvidia = $this->nvidia();
        HistoriqueLigneEnMemoire::definir(self::NVIDIA, ['2024-01-02' => '48', '2026-12-08' => '180'], 'USD', [['2021-07-20', '4', '1'], ['2024-06-10', '10', '1']]);

        $this->actualiserLesCours();

        self::assertSame(['2024-06-10'], array_map(static fn (DivisionPubliee $d): string => $d->jour, $this->divisions($nvidia)));
    }

    #[TestDox('RG-190 / RG-183 — Division illisible dans la réponse : toute la réponse compte comme un échec, rien n\'est conservé pour cette ligne, redemandée au clic suivant')]
    public function testRG190DivisionIllisible(): void
    {
        $nvidia = $this->nvidia();
        HistoriqueLigneEnMemoire::scenario(self::NVIDIA, [IssueHistorique::Echec, ['USD', ['2024-01-02' => '48']]]);

        $this->actualiserLesCours();
        self::assertSame([], $this->cours($nvidia));
        self::assertSame([], $this->divisions($nvidia));

        $this->actualiserLesCours();
        self::assertSame(['2024-01-02' => '48'], $this->cours($nvidia));
    }

    // RG-37, RG-32 — Suppression avec l'import

    #[TestDox('RG-37 / RG-32 / RG-190 — Ligne supprimée avec son import : cours, divisions et état disparaissent avec elle, ceux des autres lignes restent ; réimportée, rien n\'est conservé')]
    public function testRG37SuppressionAvecLImport(): void
    {
        $nvidia = $this->nvidia();
        $lvmh = $this->detenue();
        $this->conserver($nvidia, ['2024-01-02' => '48'], '2026-11-01', '2026-12-07', 'USD', null, [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1'))]);
        $this->conserver($lvmh, ['2025-02-03' => '610']);
        $idNvidia = $nvidia->getId();
        $import = $this->entityManager()->getRepository(Operation::class)->findOneBy(['ligne' => $nvidia]);
        self::assertNotNull($import);
        $import = $import->import;

        $this->supprimerImport($import);

        $connexion = static::getContainer()->get(Connection::class);
        self::assertEquals(0, $connexion->fetchOne('SELECT COUNT(*) FROM cours_ligne WHERE ligne_id = ?', [$idNvidia]));
        self::assertEquals(0, $connexion->fetchOne('SELECT COUNT(*) FROM division_cours_ligne WHERE ligne_id = ?', [$idNvidia]));
        self::assertEquals(0, $connexion->fetchOne('SELECT COUNT(*) FROM etat_historique_ligne WHERE ligne_id = ?', [$idNvidia]));
        self::assertEquals(1, $connexion->fetchOne('SELECT COUNT(*) FROM cours_ligne WHERE ligne_id = ?', [$lvmh->getId()]));
    }

    // Aides

    private function horloge(string $heure): void
    {
        Clock::set(new MockClock($heure, 'UTC'));
        // Le CW8 a un cours du jour même : sans cours sur la période demandée, la source ne répond pas (RG-107).
        HistoriqueCw8EnMemoire::definir(substr($heure, 0, 10), '100');
    }

    /**
     * LVMH détenue (10 actions) dont le dernier cours est obtenu en ligne.
     */
    private function detenue(string $dateAchat = '2025-02-03'): Ligne
    {
        $ligne = F::ligne('LVMH', self::LVMH, '120', '2026-12-08');
        $this->enregistrer($ligne, [F::achat($ligne, $dateAchat, '10', '-1000', self::nouvelImport())]);
        CoursEnMemoire::definir(self::LVMH, '120', 'EUR', '2026-12-08');

        return $ligne;
    }

    /**
     * Sanofi soldée : transfert entrant le 05/01/2021, vente totale le 01/03/2024.
     */
    private function sanofi(): Ligne
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::transfert($ligne, '2021-01-05', '30', '-2400', $import), F::vente($ligne, '2024-03-01', '30', '2696.50', $import)]);

        return $ligne;
    }

    /**
     * Ligne soldée cotée en dollars, sans devise connue avant la réponse de son historique.
     */
    private function soldeeEnDollars(string $instrument, string $isin, string $dateAchat): void
    {
        $ligne = F::ligne($instrument, $isin);
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, $dateAchat, '5', '-250', $import), F::vente($ligne, '2024-09-02', '5', '400', $import)]);
        HistoriqueLigneEnMemoire::definir($isin, [$dateAchat => '48', '2024-09-02' => '80'], 'USD');
    }

    /**
     * NVIDIA Corp. détenue, cotée en dollars (dernier cours converti au taux de la doublure).
     */
    private function nvidia(): Ligne
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA, '150', '2026-12-08');
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-02', '5', '-250', self::nouvelImport())]);
        CoursEnMemoire::definir(self::NVIDIA, '180', 'USD', '2026-12-08');
        TauxChangeEnMemoire::publier('USD', '2026-12-08', '1.2');

        return $ligne;
    }

    /**
     * État conservé de la ligne : cours déjà en base, jour du dernier rechargement complet, dernier jour couvert, devise, attente de RG-186 et divisions.
     *
     * @param array<string, string> $cours
     * @param list<DivisionPubliee> $divisions
     */
    private function conserver(Ligne $ligne, array $cours, ?string $rechargement = '2026-11-01', ?string $couvert = '2026-12-07', string $devise = 'EUR', ?string $sansResultat = null, array $divisions = []): void
    {
        $id = $ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.');
        static::getContainer()->get(CoursLigneRepository::class)->completer($id, array_map(F::nombre(...), $cours), $divisions);
        $jour = static fn (?string $j): ?\DateTimeImmutable => null === $j ? null : new \DateTimeImmutable($j);
        static::getContainer()->get(EtatHistoriqueLigneRepository::class)->ecrire($id, new EtatHistorique($devise, $jour($rechargement), $jour($couvert), $jour($sansResultat)));
    }

    /**
     * @return array<string, string>
     */
    private function cours(Ligne $ligne): array
    {
        $serie = static::getContainer()->get(CoursLigneRepository::class)->serie($ligne->getId() ?? 0);

        return array_map(Decimal::compact(...), $serie->cotationsEntre(new \DateTimeImmutable('1900-01-01'), new \DateTimeImmutable('2100-01-01')));
    }

    /**
     * @return array<string, string>
     */
    private function taux(string $devise): array
    {
        $serie = static::getContainer()->get(TauxChangeRepository::class)->serie($devise);

        return array_map(Decimal::compact(...), $serie->cotationsEntre(new \DateTimeImmutable('1900-01-01'), new \DateTimeImmutable('2100-01-01')));
    }

    /**
     * @return list<DivisionPubliee>
     */
    private function divisions(Ligne $ligne): array
    {
        return static::getContainer()->get(CoursLigneRepository::class)->divisions($ligne->getId() ?? 0);
    }

    private function etat(Ligne $ligne): EtatHistorique
    {
        return static::getContainer()->get(EtatHistoriqueLigneRepository::class)->deLaLigne($ligne->getId() ?? 0);
    }
}
