<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Cours\DivisionPubliee;
use App\Cours\EtatHistorique;
use App\Entity\Ligne;
use App\Entity\ObjectifCours;
use App\Objectif\EnregistrementObjectifs;
use App\Objectif\SaisieLigne;
use App\Repository\CoursLigneRepository;
use App\Repository\EtatHistoriqueLigneRepository;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Double\HistoriqueCw8EnMemoire;
use App\Tests\Double\HistoriqueLigneEnMemoire;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Frises, cours, objectifs et vue d'ensemble d'une ligne qui a un ancien titre ou un effet saisi ; données fictives.
 */
final class FriseEtEnsembleTest extends TestEffets
{
    private const string REGROUPEMENT = 'Regroupement d\'actions du 03/03/2025';

    protected function setUp(): void
    {
        parent::setUp();
        Clock::set(new MockClock('2026-12-09 10:00:00', 'Europe/Paris'));
    }

    protected function tearDown(): void
    {
        Clock::set(new NativeClock());
        parent::tearDown();
    }

    #[TestDox('RG-236 / RG-204 / RG-167 — Ligne avec un ancien titre : valeur non tracée et écartée des courbes du portefeuille, points conservés, chiffres clés complets')]
    public function testRG236AncienTitre(): void
    {
        $alpha = $this->alpha('600');
        $nv = $this->creer('Alpha NV', self::NV, '10', '2024-01-02', '-2000');
        $this->tracer($nv, ['2021-01-04' => '10', '2026-12-08' => '12']);
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');

        $panneau = $this->panneau($nv);
        $liste = $this->liste();

        self::assertSame('Valeur de la ligne non tracée : Alpha a été remplacé par un autre titre le 12/06/2023.', $panneau->filter('#frise-valeur-ligne-absente')->text());
        self::assertArrayNotHasKey('j', (array) (self::donnees($panneau, '#frise')['ligne'] ?? []));
        // La frise commence à l'achat de l'ancien titre.
        self::assertSame(intdiv(new \DateTimeImmutable('2021-01-05', new \DateTimeZone('UTC'))->getTimestamp(), 86_400), self::donnees($panneau, '#frise')['debut']);
        // Les deux achats restent affichés ; le rattachement sans événement n'a pas de point.
        self::assertCount(2, (array) self::donnees($panneau, '#frise')['operations']);
        self::assertStringContainsString('Alpha NV', implode(' ', self::textes($liste, '#frise-portefeuille [id^="frise-portefeuille-ligne-ecartee"]')));
        self::assertCount(2, (array) self::donnees($liste, '#frise-portefeuille')['operations']);
        self::assertSame('3 000,00 €', $liste->filter('#chiffre-total-investi dd')->text());
        self::assertSame('6 100,00 €', $liste->filter('#chiffre-valeur-actuelle dd')->text());
    }

    #[TestDox('RG-236 / RG-194 — Ancien titre et flux sans période de détention : seul le message de RG-194, la ligne n\'est pas signalée comme écartée')]
    public function testRG236SansPeriode(): void
    {
        $nv = $this->creer('Alpha NV', self::NV);
        $this->ajouter($nv, F::dividende($this->ligne(self::NV), '2024-02-02', '10', $this->import));
        $alpha = $this->creer('Alpha', self::ALPHA);
        $this->ajouter($alpha, F::dividende($this->ligne(self::ALPHA), '2022-02-02', '10', $this->import));
        $this->rattacher($alpha, $nv, '2023-06-12', '1', '1');

        $panneau = $this->panneau($nv);

        self::assertCount(1, $panneau->filter('#frise-sans-periode'));
        self::assertCount(0, $panneau->filter('#frise-valeur-ligne-absente'));
        self::assertCount(0, $this->liste()->filter('#frise-portefeuille [id^="frise-portefeuille-ligne-ecartee"]'));
    }

    #[TestDox('RG-237 / RG-167 — Effet au nombre inchangé : aucune division attendue, courbe tracée, point de l\'événement inchangé')]
    public function testRG237NombreInchange(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');
        $this->tracer($alpha, ['2021-01-04' => '10', '2026-12-08' => '12']);
        $points = self::donnees($this->panneau($alpha), '#frise')['operations'];

        $page = $this->valider($this->boite($alpha, 'Saisir l\'effet : '.self::REGROUPEMENT), ['nombre' => '1000']);
        $panneau = $this->panneau($alpha);

        self::assertCount(0, $page->filter('#frise-valeur-ligne-absente'));
        self::assertArrayHasKey('j', (array) self::donnees($panneau, '#frise')['ligne']);
        self::assertCount(\count((array) $points), (array) self::donnees($panneau, '#frise')['operations']);
    }

    #[TestDox('RG-237 — Regroupement non publié par la source : « Regroupement d\'actions du 03/03/2025 introuvable… », aussi écartée de la frise du portefeuille')]
    public function testRG237Introuvable(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');
        $this->tracer($alpha, ['2021-01-04' => '10', '2026-12-08' => '12']);

        $this->valider($this->boite($alpha, 'Saisir l\'effet : '.self::REGROUPEMENT), ['nombre' => '100']);

        self::assertSame(
            'Regroupement d\'actions du 03/03/2025 introuvable dans les cours en ligne : la valeur de la ligne n\'est pas tracée.',
            $this->panneau($alpha)->filter('#frise-valeur-ligne-absente')->text(),
        );
        self::assertStringContainsString('Alpha', implode(' ', self::textes($this->liste(), '#frise-portefeuille [id^="frise-portefeuille-ligne-ecartee"]')));
    }

    #[TestDox('RG-189 / RG-237 — Regroupement en attente et publié par la source : message de RG-189, qui disparaît une fois l\'effet saisi, à un rompu près')]
    public function testRG237PublieParLaSource(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');
        // 1 000 actions au ratio 1/7 : 142,857 ; le courtier en a donné 142.
        $this->tracer($alpha, ['2021-01-04' => '10', '2026-12-08' => '12'], [new DivisionPubliee('2025-03-05', F::nombre('1'), F::nombre('7'))]);
        $message = 'Division d\'actions du 05/03/2025 présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n\'en tient pas compte.';
        self::assertSame($message, $this->panneau($alpha)->filter('#frise-division-non-suivie')->text());

        $this->valider($this->boite($alpha, 'Saisir l\'effet : '.self::REGROUPEMENT), ['nombre' => '142']);
        $panneau = $this->panneau($alpha);

        self::assertCount(0, $panneau->filter('#frise-division-non-suivie'));
        self::assertCount(0, $panneau->filter('#frise-valeur-ligne-absente'));
        self::assertArrayHasKey('j', (array) self::donnees($panneau, '#frise')['ligne']);
        self::assertCount(0, $this->liste()->filter('#frise-portefeuille [id^="frise-portefeuille-division-non-suivie"], #frise-portefeuille [id^="frise-portefeuille-ligne-ecartee"]'));
    }

    #[TestDox('RG-237 — Regroupement à 7 pour 1 avec rompus, publié le même jour : courbe tracée, sans message (scénario)')]
    public function testRG237SeptPourUn(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');
        $this->tracer($alpha, ['2021-01-04' => '10', '2026-12-08' => '12'], [new DivisionPubliee('2025-03-03', F::nombre('1'), F::nombre('7'))]);

        $this->valider($this->boite($alpha, 'Saisir l\'effet : '.self::REGROUPEMENT), ['nombre' => '142']);
        $panneau = $this->panneau($alpha);

        self::assertCount(0, $panneau->filter('#frise-division-non-suivie, #frise-valeur-ligne-absente'));
        self::assertArrayHasKey('j', (array) self::donnees($panneau, '#frise')['ligne']);
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function detenueOuSoldee(): iterable
    {
        yield 'RG-239 — ligne détenue' => [true];
        yield 'RG-239 — ligne soldée' => [false];
    }

    #[DataProvider('detenueOuSoldee')]
    #[TestDox('RG-239 — Seul le titre de la ligne est demandé, depuis ses seules opérations ; annulation puis reprise de l\'ancien titre')]
    public function testRG239Demandes(bool $detenue): void
    {
        $alpha = $this->alpha('600');
        $nv = $this->creer('Alpha NV', self::NV, '10', '2024-02-05');
        if (!$detenue) {
            $this->ajouter($nv, F::vente($this->ligne(self::NV), '2024-03-01', '610', '7500', $this->import));
        }
        $this->tracer($alpha, ['2021-01-05' => '10', '2021-02-01' => '11']);
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');
        CoursEnMemoire::definir(self::NV, '20', 'EUR', '2026-12-08');
        HistoriqueLigneEnMemoire::definir(self::NV, ['2024-02-05' => '12', '2024-03-01' => '13', '2026-12-08' => '20']);

        $page = $this->actualiser();

        self::assertNotContains(self::ALPHA, CoursEnMemoire::demandes());
        self::assertSame($detenue ? [self::NV] : [], CoursEnMemoire::demandes());
        self::assertSame([], HistoriqueLigneEnMemoire::demandesDe(self::ALPHA));
        self::assertSame([['2024-01-22', $detenue ? null : '2024-03-02']], HistoriqueLigneEnMemoire::demandesDe(self::NV));
        self::assertSame(['2021-01-05', '2021-02-01'], $this->joursConserves($alpha), 'Les cours connus de l\'ancien titre sont gardés.');
        if ($detenue) {
            self::assertSame('12 200,00 €', self::cellule($page, self::NV, 'valeur-actuelle'));
        }
        // L'historique du CW8 remonte à la plus ancienne opération, ancien titre compris (RG-106).
        self::assertSame('2020-12-22', HistoriqueCw8EnMemoire::demandes()[0][0]);

        $this->cliquer($this->panneau($nv), 'Annuler le rattachement : Alpha, remplacé le 12/06/2023');
        HistoriqueLigneEnMemoire::reinitialiser();
        $this->actualiser();

        self::assertContains('2021-02-01', array_column(HistoriqueLigneEnMemoire::demandesDe(self::ALPHA), 0), 'L\'ancien titre redevenu une ligne reprend à son dernier jour conservé.');
    }

    #[TestDox('RG-239 — Ligne avec un ancien titre sans cours connu pour le nouveau : « — »')]
    public function testRG239SansCours(): void
    {
        $alpha = F::ligne('Alpha', self::ALPHA, '10', '2026-12-01');
        $this->enregistrer($alpha, [F::achat($alpha, '2021-01-05', '600', '-6000', $this->import)]);
        $nv = F::ligne('Alpha NV', self::NV);
        $this->enregistrer($nv, []);
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');

        self::assertSame('—', self::cellule($this->liste(), self::NV, 'valeur-actuelle'));
    }

    #[TestDox('RG-241 — Objectifs de l\'ancien titre gardés, non affichés ni comptés ; l\'annulation les rend (scénario)')]
    public function testRG241RattachementPuisAnnulation(): void
    {
        $beta = $this->creer('Beta', self::BETA, '10');
        $corp = $this->creer('Beta Corp.', self::NV, '5', '2024-01-02');
        $this->objectif($beta, '30');
        $this->objectif($corp, '40');
        $this->rattacher($beta, $corp, '2023-06-12', '10', '10');

        $page = $this->liste('/objectifs');

        self::assertSame(['Beta Corp.'], self::textes($page, '#objectifs tbody tr .nom'));
        self::assertSame(['40'], $this->centraux($page));
        self::assertStringNotContainsString('450,00', $page->filter('#chiffres-cles')->text(), 'Objectif de Beta non compté.');

        $this->cliquer($this->panneau($corp), 'Annuler le rattachement : Beta, remplacé le 12/06/2023');

        self::assertSame(['30', '40'], $this->centraux($this->liste('/objectifs')));
    }

    #[TestDox('RG-241 — Page « Objectifs de cours » restée ouverte depuis avant le rattachement : la saisie de l\'ancien titre est ignorée')]
    public function testRG241PageResteeOuverte(): void
    {
        $beta = $this->creer('Beta', self::BETA, '10');
        $corp = $this->creer('Beta Corp.', self::NV, '5', '2024-01-02');
        $this->objectif($beta, '30');
        $formulaire = $this->liste('/objectifs')->filter('#formulaire-objectifs')->form();
        $formulaire['objectifs[l'.$beta->getId().'][central]'] = '99';
        $formulaire['objectifs[l'.$corp->getId().'][central]'] = '44';
        $this->rattacher($beta, $corp, '2023-06-12', '10', '10');

        $this->client->submit($formulaire);
        $page = $this->suivre();

        self::assertSame(['44'], $this->centraux($page));
        self::assertSame(['30.0000', '44.0000'], $this->entityManager()->getConnection()->fetchFirstColumn('SELECT central FROM objectif_cours ORDER BY central'));
    }

    #[TestDox('RG-241 — Enregistrement direct d\'un ancien titre : rien ne change')]
    public function testRG241Enregistrement(): void
    {
        $beta = $this->creer('Beta', self::BETA, '10');
        $corp = $this->creer('Beta Corp.', self::NV, '5', '2024-01-02');
        $this->objectif($beta, '30');
        $this->rattacher($beta, $corp, '2023-06-12', '10', '10');
        $this->entityManager()->clear();

        static::getContainer()->get(EnregistrementObjectifs::class)->enregistrer([
            (int) $beta->getId() => new SaisieLigne(null, null, null, false),
        ]);

        self::assertSame(['30.0000'], $this->entityManager()->getConnection()->fetchFirstColumn('SELECT central FROM objectif_cours'));
    }

    #[TestDox('RG-241 / RG-153 — Ligne qui n\'est plus détenue après une saisie : ses objectifs sont supprimés')]
    public function testRG241NettoyageApresSaisie(): void
    {
        $alpha = $this->alpha();
        $this->ajouter($alpha, F::vente($this->ligne(self::ALPHA), '2025-06-12', '200', '3000', $this->import));
        $this->evenement($alpha, '2025-03-03');
        $this->objectif($alpha, '30');
        self::assertSame(['30.0000'], $this->entityManager()->getConnection()->fetchFirstColumn('SELECT central FROM objectif_cours'), 'Ligne détenue : son objectif existe avant la saisie.');

        // 100 actions après le regroupement pour 200 vendues : la ligne n'est plus détenue.
        $this->valider($this->boite($alpha, 'Saisir l\'effet : Regroupement d\'actions du 03/03/2025'), ['nombre' => '100']);

        self::assertSame([], $this->entityManager()->getConnection()->fetchFirstColumn('SELECT central FROM objectif_cours'));
    }

    #[TestDox('RG-228 / RG-236 — Chaîne de trois titres : liste, panneau (trois adresses), chiffres clés, portefeuille actuel, objectifs et frises montrent une seule ligne')]
    public function testRG228ChaineDeTroisTitres(): void
    {
        $a = $this->alpha('100');
        $b = $this->creer('Beta', self::BETA, '10', '2022-06-01', '-200');
        $c = $this->creer('Gamma', self::GAMMA, '1', '2024-01-02', '-300');
        $this->rattacher($a, $b, '2022-01-03', '100', '50');
        $this->rattacher($b, $c, '2023-01-03', '60', '30');

        $liste = $this->liste();
        self::assertSame(['Gamma'], self::textes($liste, '#lignes tr.ligne .instrument a'));
        self::assertSame('31 actions', self::cellule($liste, self::GAMMA, 'statut'));
        self::assertSame('1 500,00 €', $liste->filter('#chiffre-total-investi dd')->text());
        self::assertSame('310,00 €', $liste->filter('#chiffre-valeur-actuelle dd')->text());
        self::assertCount(3, (array) self::donnees($liste, '#frise-portefeuille')['operations']);
        self::assertStringContainsString('Gamma', implode(' ', self::textes($liste, '#frise-portefeuille [id^="frise-portefeuille-ligne-ecartee"]')));

        $panneaux = [];
        foreach ([$a, $b, $c] as $titre) {
            // Les adresses des anciens titres mènent au panneau de la ligne.
            $this->client->request('GET', '/ligne/'.$titre->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
            $panneau = $this->client->getResponse()->isRedirect() ? $this->suivre() : $this->client->getCrawler();
            $panneaux[] = self::textes($panneau, '#panneau-titre, #resume, #chiffres-ligne, #periodes, #anciens-titres, #flux, #historique tbody');
            self::assertSame('Valeur de la ligne non tracée : Alpha a été remplacé par un autre titre le 03/01/2022.', $panneau->filter('#frise-valeur-ligne-absente')->text());
        }
        self::assertSame($panneaux[0], $panneaux[1]);
        self::assertSame($panneaux[0], $panneaux[2]);
        self::assertSame('Gamma', $panneaux[0][0]);

        $actuel = $this->liste('/portefeuille');
        self::assertSame(['Gamma'], self::textes($actuel, '#repartition .nom'));
        self::assertStringContainsString('310,00', $actuel->filter('#valeur-representee')->text());

        $objectifs = $this->liste('/objectifs');
        self::assertSame(['Gamma'], self::textes($objectifs, '#objectifs tbody tr .nom'));
        self::assertSame('310,00 €', $objectifs->filter('#objectifs tbody td.valeur-actuelle')->text());
    }

    private function objectif(Ligne $ligne, string $central): void
    {
        $objectif = new ObjectifCours($this->ligne($ligne->isin));
        $objectif->definir(null, F::nombre($central), null, false);
        $this->entityManager()->persist($objectif);
        $this->entityManager()->flush();
    }

    /**
     * @return list<string> objectifs centraux du tableau, triés
     */
    private function centraux(Crawler $page): array
    {
        $valeurs = $page->filter('#objectifs td.objectif-central input')->each(static fn (Crawler $i): string => (string) $i->attr('value'));
        sort($valeurs);

        return $valeurs;
    }

    private function actualiser(): Crawler
    {
        $formulaire = $this->liste()->filter('#formulaire-actualisation')->form();
        $this->client->submit($formulaire);

        return $this->suivre();
    }

    /**
     * Cours conservés d'une ligne, en euros.
     *
     * @param array<string, string> $cours
     * @param list<DivisionPubliee> $divisions
     */
    private function tracer(Ligne $ligne, array $cours, array $divisions = []): void
    {
        $id = $ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.');
        static::getContainer()->get(CoursLigneRepository::class)->completer($id, array_map(F::nombre(...), $cours), $divisions);
        static::getContainer()->get(EtatHistoriqueLigneRepository::class)->ecrire($id, new EtatHistorique('EUR', dernierRechargementComplet: new \DateTimeImmutable('2026-11-01')));
    }

    /**
     * @return list<string>
     */
    private function joursConserves(Ligne $ligne): array
    {
        $serie = static::getContainer()->get(CoursLigneRepository::class)->serie($ligne->getId() ?? 0);

        return array_keys($serie->cotationsEntre(new \DateTimeImmutable('1900-01-01'), new \DateTimeImmutable('2100-01-01')));
    }

    /**
     * @return array<string, mixed>
     */
    private static function donnees(Crawler $crawler, string $section): array
    {
        $donnees = json_decode($crawler->filter($section.' [data-controller="frise"]')->attr('data-frise-donnees-value') ?? '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);
        $parCle = [];
        foreach ($donnees as $cle => $valeur) {
            $parCle[(string) $cle] = $valeur;
        }

        return $parCle;
    }
}
