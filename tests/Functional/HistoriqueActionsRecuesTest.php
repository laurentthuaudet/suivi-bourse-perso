<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Decimal\Decimal;
use App\Entity\Ligne;
use App\Repository\CoursLigneRepository;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Double\HistoriqueCw8EnMemoire;
use App\Tests\Double\HistoriqueLigneEnMemoire;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;

/**
 * Historique des cours d'un titre qui a reçu des actions lors d'une scission (RG-262), données fictives. Nous sommes le 08/12/2026 ;
 * les sources sont des doublures (aucun réseau).
 */
final class HistoriqueActionsRecuesTest extends TestActionsRecues
{
    protected function setUp(): void
    {
        parent::setUp();
        Clock::set(new MockClock('2026-12-08 10:00:00', 'UTC'));
        HistoriqueCw8EnMemoire::definir('2026-12-08', '100');
    }

    protected function tearDown(): void
    {
        Clock::set(new NativeClock());
        parent::tearDown();
    }

    #[TestDox('RG-262 — Titre reçu puis vendu, cours conservés depuis la vente : récupérés à partir de la scission, valeur tracée depuis elle (scénario)')]
    public function testRG262TitreRecuPuisVendu(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->scission($gamma);
        $this->vente($delta);
        HistoriqueLigneEnMemoire::definir(self::DELTA, ['2023-06-12' => '27', '2023-07-03' => '26', '2023-09-15' => '28']);
        $this->actualiserLesCours();
        self::assertSame(['2023-09-15' => '28'], $this->conserves($delta));

        $this->envoyer($this->boite($gamma, self::SAISIR), ['titre' => $this->idDe($delta), 'nombre' => '12']);
        $this->actualiserLesCours();

        self::assertSame(['2023-06-12' => '27', '2023-07-03' => '26', '2023-09-15' => '28'], $this->conserves($delta));
        $panneau = $this->panneau($delta);
        self::assertCount(0, $panneau->filter('#frise-valeur-ligne-absente'));
        /** @var array{ligne: array{j: list<int>, c: list<?int>}} $donnees */
        $donnees = json_decode((string) $panneau->filter('.frise')->attr('data-frise-donnees-value'), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(32400, $donnees['ligne']['c'][0]);
    }

    #[TestDox('RG-262 / RG-180 — Ligne sans aucune opération : historique demandé à partir de la scission, moins 14 jours, jusqu\'au jour même')]
    public function testRG262SansAucuneOperation(): void
    {
        $gamma = $this->gamma();
        $this->recevoir($this->scission($gamma), $this->delta());
        CoursEnMemoire::definir(self::DELTA, '27.50', 'EUR', '2026-12-08');
        HistoriqueLigneEnMemoire::definir(self::DELTA, ['2023-06-12' => '27', '2026-12-08' => '27.50']);

        $this->actualiserLesCours();

        self::assertSame([['2023-05-29', null]], HistoriqueLigneEnMemoire::demandesDe(self::DELTA));
    }

    #[TestDox('RG-262 / RG-239 — Actions reçues par un ancien titre de la ligne : mêmes cours demandés')]
    public function testRG262AncienTitre(): void
    {
        $gamma = $this->gamma();
        $ancien = $this->delta(instrument: 'Delta ancien', isin: self::BETA);
        $delta = $this->creer('Delta', self::DELTA, '10', '2024-01-05');
        $this->rattacher($ancien, $delta, '2024-04-02', '1', '1');
        CoursEnMemoire::definir(self::DELTA, '27.50', 'EUR', '2026-12-08');
        HistoriqueLigneEnMemoire::definir(self::DELTA, ['2024-01-05' => '27', '2026-12-08' => '27.50']);
        $scission = $this->scission($gamma);
        $this->actualiserLesCours();
        $avant = HistoriqueLigneEnMemoire::demandesDe(self::DELTA);
        $this->entityManager()->getConnection()->executeStatement('DELETE FROM etat_historique_ligne');
        $this->entityManager()->getConnection()->executeStatement('DELETE FROM cours_ligne');
        HistoriqueLigneEnMemoire::reinitialiser();
        HistoriqueLigneEnMemoire::definir(self::DELTA, ['2024-01-05' => '27', '2026-12-08' => '27.50']);

        $this->recevoir($scission, $ancien);
        $this->actualiserLesCours();

        self::assertNotSame([], $avant);
        self::assertSame($avant, HistoriqueLigneEnMemoire::demandesDe(self::DELTA));
    }

    /**
     * @return array<string, string>
     */
    private function conserves(Ligne $ligne): array
    {
        $serie = static::getContainer()->get(CoursLigneRepository::class)->serie((int) $this->ligne($ligne->isin)->getId());

        return array_map(Decimal::compact(...), $serie->cotationsEntre(new \DateTimeImmutable('1900-01-01'), new \DateTimeImmutable('2100-01-01')));
    }
}
