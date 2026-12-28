<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Cours\DivisionPubliee;
use App\Cours\EtatHistorique;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Repository\CoursLigneRepository;
use App\Repository\EtatHistoriqueLigneRepository;
use App\Repository\TauxChangeRepository;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Valeur de la ligne dans le panneau (RG-173, RG-176 à RG-179, RG-184, RG-187 à RG-189) : données transmises au dessin, messages et légende,
 * à partir de ce que l'actualisation a conservé. Le dessin lui-même est vérifié dans Chrome (tests/Navigateur/FriseLigneTest.php).
 * Nous sommes le mercredi 09/12/2026.
 */
final class ValeurLigneFriseTest extends TestFonctionnel
{
    private const string LVMH = 'FR0000121014';
    private const string NVIDIA = 'US67066G1040';

    protected function setUp(): void
    {
        parent::setUp();
        Clock::set(new MockClock('2026-12-09 10:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Clock::set(new NativeClock());
        parent::tearDown();
    }

    #[TestDox('RG-177 — Achat de 2 actions le 02/01/2025 (500,00 €), 550,00 € le 03/03/2025 : la clé « ligne » donne 1 000,00 € et 1 100,00 € (scénario « Achat puis hausse du cours »)')]
    public function testRG177AchatPuisHausse(): void
    {
        $ligne = $this->lvmh();
        $this->conserver($ligne, ['2025-01-02' => '500', '2025-03-03' => '550']);

        $panneau = $this->afficher($ligne);

        self::assertSame([[self::jour('2025-01-02'), 100000], [self::jour('2025-03-03'), 110000]], self::courbe($panneau));
        self::assertCount(0, $panneau->filter('#frise-valeur-ligne-absente'));
        self::assertSame('Valeur de la ligne', $panneau->filter('#frise-legende .legende-ligne')->text());
    }

    #[TestDox('RG-177 / RG-192 — Achat le 05/01/2021, vente totale le 01/03/2024, rachat le 01/06/2026 : fin à la valeur avant la vente, rien du 02/03/2024 au 31/05/2026, puis la valeur des actions rachetées (scénario « Vente totale puis rachat »)')]
    public function testRG177VenteTotalePuisRachat(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::achat($ligne, '2021-01-05', '5', '-2500', $import),
            F::vente($ligne, '2024-03-01', '5', '3000', $import),
            F::achat($ligne, '2026-06-01', '2', '-1400', $import),
        ]);
        $this->conserver($ligne, ['2021-01-05' => '500', '2024-03-01' => '610', '2026-06-01' => '700', '2026-07-01' => '710']);

        $courbe = self::courbe($this->afficher($ligne));

        self::assertContains([self::jour('2024-03-01'), 305000], $courbe);
        self::assertContains([self::jour('2024-03-02'), null], $courbe, 'Coupure au lendemain de la vente totale.');
        self::assertSame([], array_filter($courbe, static fn (array $point): bool => null !== $point[1] && $point[0] > self::jour('2024-03-01') && $point[0] < self::jour('2026-06-01')));
        self::assertContains([self::jour('2026-06-01'), 140000], $courbe);
        self::assertSame([self::jour('2021-01-05'), 250000], $courbe[0]);
    }

    #[TestDox('RG-178 — Cours jamais actualisés (LVMH achetée le 03/02/2025) : message avec la date du premier achat, aucune « Valeur de la ligne » dans la légende, reste de la frise tracé (scénario)')]
    public function testRG178CoursJamaisActualises(): void
    {
        $ligne = F::ligne('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH);
        $this->enregistrer($ligne, [F::achat($ligne, '2025-02-03', '2', '-1000', self::nouvelImport())]);

        $panneau = $this->afficher($ligne);

        self::assertSame('Cours de LVMH Moët Hennessy Louis Vuitton SE inconnu au 03/02/2025 : la valeur de la ligne n\'est pas tracée.', $panneau->filter('#frise-valeur-ligne-absente')->text());
        self::assertNull(self::donnees($panneau)['ligne']);
        self::assertCount(0, $panneau->filter('#frise-legende .legende-ligne'));
        self::assertCount(1, $panneau->filter('#frise-legende .legende-argent'));
    }

    #[TestDox('RG-178 / RG-184 — Action en dollars sans taux conservé : message de taux ; ordre des messages : celui du CW8 (RG-171) d\'abord')]
    public function testRG178TauxManquantEtOrdreDesMessages(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA);
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-02', '100', '-13333', self::nouvelImport())]);
        $this->conserver($ligne, ['2025-01-02' => '138'], 'USD');

        $panneau = $this->afficher($ligne);

        self::assertSame(
            ['Cours du CW8 inconnu au 02/01/2025 : le placement CW8 n\'est pas tracé.', 'Taux de change USD inconnu au 02/01/2025 : la valeur de la ligne n\'est pas tracée.'],
            $panneau->filter('#frise-cours-inconnu, #frise-valeur-ligne-absente')->each(static fn (Crawler $p): string => $p->text()),
        );
    }

    #[TestDox('RG-178 / RG-184 — Achat le 20/01/2025, cours du 06/01 et du 03/02, taux à partir du 13/01 : le panneau s\'ouvre avec le message de taux daté du 20/01/2025')]
    public function testRG178TauxAbsentAuJourDuCoursRetenu(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA);
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-20', '10', '-1000', self::nouvelImport())]);
        $this->conserver($ligne, ['2025-01-06' => '100', '2025-02-03' => '110'], 'USD');
        static::getContainer()->get(TauxChangeRepository::class)->remplacer('USD', ['2025-01-13' => F::nombre('1.03'), '2025-02-03' => F::nombre('1.04')]);

        $panneau = $this->afficher($ligne);

        self::assertSame('Taux de change USD inconnu au 20/01/2025 : la valeur de la ligne n\'est pas tracée.', $panneau->filter('#frise-valeur-ligne-absente')->text());
        self::assertNull(self::donnees($panneau)['ligne']);
    }

    #[TestDox('RG-184 — Cours de NVIDIA Corp. du 02/01/2025 à 138,00 USD, taux du jour 1,0350 : la courbe vaut le cours converti en euros (133,33 € l\'action)')]
    public function testRG184ConversionEnEuros(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA);
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-02', '100', '-13333', self::nouvelImport())]);
        $this->conserver($ligne, ['2025-01-02' => '138'], 'USD');
        static::getContainer()->get(TauxChangeRepository::class)->remplacer('USD', ['2025-01-02' => F::nombre('1.0350')]);

        self::assertSame([[self::jour('2025-01-02'), 1333333]], self::courbe($this->afficher($ligne)));
    }

    #[TestDox('RG-179 — Division de NVIDIA Corp. sans ratio : message de saisie du ratio, courbe non tracée ; ratio saisi (RG-24) puis panneau rouvert sans actualiser : contrôles refaits (scénario)')]
    public function testRG179DivisionSansRatio(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA);
        $division = F::division($ligne, '2024-06-10', null);
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-02', '5', '-3000', self::nouvelImport()), $division]);
        $this->conserver($ligne, ['2024-01-02' => '600', '2024-06-10' => '121'], 'EUR', [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1'))]);

        $sansRatio = $this->afficher($ligne);
        self::assertSame('Valeur de la ligne non tracée : saisissez le ratio de la division d\'actions.', $sansRatio->filter('#frise-valeur-ligne-absente')->text());
        self::assertNull(self::donnees($sansRatio)['ligne']);

        $this->saisirLeRatio($division->getId(), '10');
        $avecRatio = $this->afficher($ligne);
        self::assertCount(0, $avecRatio->filter('#frise-valeur-ligne-absente'));
        self::assertNotNull(self::donnees($avecRatio)['ligne']);

        // RG-187 / RG-188 : un ratio faux (2 contre 10:1 à la source) ne trouve pas de paire ; corrigé, la courbe est tracée de nouveau, sans actualiser les cours.
        $this->saisirLeRatio($division->getId(), '2');
        $faux = $this->afficher($ligne);
        self::assertSame('Division d\'actions du 10/06/2024 introuvable dans les cours en ligne : la valeur de la ligne n\'est pas tracée.', $faux->filter('#frise-valeur-ligne-absente')->text());
        self::assertNull(self::donnees($faux)['ligne']);

        $this->saisirLeRatio($division->getId(), '10');
        $corrige = $this->afficher($ligne);
        self::assertCount(0, $corrige->filter('#frise-valeur-ligne-absente'));
        self::assertNotNull(self::donnees($corrige)['ligne']);
    }

    #[TestDox('RG-171 / RG-189 — Ordre des messages : celui du CW8 (RG-171) d\'abord, puis la division absente de l\'export (RG-189)')]
    public function testRG189OrdreDesMessages(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA);
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-02', '5', '-3000', self::nouvelImport())]);
        $this->conserver($ligne, ['2024-01-02' => '600', '2024-06-10' => '121'], 'EUR', [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1'))]);

        $messages = $this->afficher($ligne)->filter('#frise-cours-inconnu, #frise-division-non-suivie')->each(static fn (Crawler $p): string => $p->text());

        self::assertSame(['Cours du CW8 inconnu au 02/01/2024 : le placement CW8 n\'est pas tracé.', 'Division d\'actions du 10/06/2024 présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n\'en tient pas compte.'], $messages);
    }

    #[TestDox('RG-187 — Division de ratio 2 le 12/03/2025 chez le courtier, le 10/03/2025 chez la source, LVMH à 350,00 € : la courbe vaut 7 000,00 € les 10, 11 et 12/03/2025 (scénario)')]
    public function testRG187DivisionRecalee(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-02', '10', '-7000', self::nouvelImport()), F::division($ligne, '2025-03-12', '2')]);
        $this->conserver($ligne, ['2025-01-02' => '700', '2025-03-07' => '700', '2025-03-10' => '350', '2025-03-11' => '350', '2025-03-12' => '350'], 'EUR', [new DivisionPubliee('2025-03-10', F::nombre('2'), F::nombre('1'))]);

        $panneau = $this->afficher($ligne);
        $courbe = self::courbe($panneau);

        foreach (['2025-03-10', '2025-03-11', '2025-03-12'] as $jour) {
            self::assertContains([self::jour($jour), 700000], $courbe);
        }
        self::assertCount(0, $panneau->filter('#frise-valeur-ligne-absente, #frise-division-non-suivie'));
    }

    #[TestDox('RG-188 — NVIDIA Corp. : division de ratio 10 le 10/06/2024, aucune division chez la source : message avec sa date, courbe non tracée, valeur actuelle et placement CW8 tracés (scénario)')]
    public function testRG188DivisionIntrouvable(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA, '120', '2026-12-08');
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-02', '5', '-3000', self::nouvelImport()), F::division($ligne, '2024-06-10', '10')]);
        $this->conserver($ligne, ['2024-01-02' => '600', '2024-06-10' => '121']);
        $this->conserverCoursCw8(['2024-01-02' => '100', '2026-12-08' => '150']);

        $panneau = $this->afficher($ligne);
        $donnees = self::donnees($panneau);

        self::assertSame('Division d\'actions du 10/06/2024 introuvable dans les cours en ligne : la valeur de la ligne n\'est pas tracée.', $panneau->filter('#frise-valeur-ligne-absente')->text());
        self::assertNull($donnees['ligne']);
        self::assertNotNull($donnees['cw8']);
        self::assertNotNull($donnees['valeur']);
        self::assertCount(0, $panneau->filter('#frise-legende .legende-ligne'));
    }

    #[TestDox('RG-189 — Division de ratio 10 publiée le 10/06/2024 pendant la détention, aucune division dans l\'export : courbe tracée, message d\'alerte sous la frise (scénario « Division manquante dans l\'export »)')]
    public function testRG189DivisionManquanteDansLExport(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA);
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-02', '5', '-3000', self::nouvelImport())]);
        $this->conserver($ligne, ['2024-01-02' => '600', '2024-06-10' => '121'], 'EUR', [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1'))]);

        $panneau = $this->afficher($ligne);

        self::assertNotNull(self::donnees($panneau)['ligne']);
        self::assertSame('Division d\'actions du 10/06/2024 présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n\'en tient pas compte.', $panneau->filter('#frise-division-non-suivie')->text());
        self::assertCount(0, $panneau->filter('#frise-valeur-ligne-absente'));
    }

    #[TestDox('RG-173 — Scénario du 03/03/2025 : LVMH clôture à 560,00 €, deux actions : la valeur de la ligne du jour est 1 120,00 € dans les données de l\'infobulle')]
    public function testRG173DonneesDeLInfobulle(): void
    {
        $ligne = $this->lvmh();
        $this->conserver($ligne, ['2025-01-02' => '500', '2025-03-03' => '560']);

        self::assertContains([self::jour('2025-03-03'), 112000], self::courbe($this->afficher($ligne)));
    }

    #[TestDox('RG-176 — Légende de Sanofi soldée (transfert entrant, dividende, vente, sans division) : « Valeur de la ligne » entre « Argent net engagé » et « CW8 à flux identiques », sans « Valeur actuelle » ni « Division d\'actions » (scénario)')]
    public function testRG176Legende(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::transfert($ligne, '2021-01-05', '30', '-2400', $import), F::dividende($ligne, '2022-05-10', '100.80', $import), F::vente($ligne, '2024-03-01', '30', '2696.50', $import)]);
        $this->conserver($ligne, ['2021-01-05' => '80', '2024-03-01' => '90']);
        $this->conserverCoursCw8(['2021-01-05' => '60', '2024-03-01' => '90']);

        $legende = $this->afficher($ligne)->filter('#frise-legende li')->each(static fn (Crawler $li): string => $li->text());

        self::assertSame(['Période de détention', 'Argent net engagé', 'Valeur de la ligne', 'CW8 à flux identiques', 'Achat ou transfert entrant', 'Vente', 'Dividende ou autre somme'], $legende);
    }

    #[TestDox('RG-16 / RG-11 — La valeur actuelle, la performance et la comparaison au CW8 du panneau sont les mêmes avec et sans historique conservé')]
    public function testAucunCalculExistantNeChange(): void
    {
        $ligne = $this->lvmh('120', '2026-12-08');
        $this->conserverCoursCw8(['2025-01-02' => '100', '2026-12-08' => '150']);
        $sans = $this->afficher($ligne)->filter('#chiffres-ligne')->text();

        $this->conserver($ligne, ['2025-01-02' => '500', '2026-12-08' => '120']);
        $avec = $this->afficher($ligne)->filter('#chiffres-ligne')->text();

        self::assertSame($sans, $avec);
    }

    /**
     * Saisit le ratio d'une division (RG-24) ; l'opération est relue, l'entity manager étant réinitialisé entre deux requêtes.
     */
    private function saisirLeRatio(?int $id, string $ratio): void
    {
        $division = $this->entityManager()->find(Operation::class, $id);
        self::assertNotNull($division);
        $division->definirRatio(F::nombre($ratio));
        $this->entityManager()->flush();
    }

    /**
     * LVMH : achat de 2 actions le 02/01/2025.
     */
    private function lvmh(?string $cours = null, ?string $date = null): Ligne
    {
        $ligne = F::ligne('LVMH', self::LVMH, $cours, $date);
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000', self::nouvelImport())]);

        return $ligne;
    }

    /**
     * @param array<string, string> $cours
     * @param list<DivisionPubliee> $divisions
     */
    private function conserver(Ligne $ligne, array $cours, string $devise = 'EUR', array $divisions = []): void
    {
        $id = $ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.');
        static::getContainer()->get(CoursLigneRepository::class)->completer($id, array_map(F::nombre(...), $cours), $divisions);
        static::getContainer()->get(EtatHistoriqueLigneRepository::class)->ecrire($id, new EtatHistorique($devise));
    }

    private function afficher(Ligne $ligne): Crawler
    {
        $crawler = $this->client->request('GET', '/ligne/'.$ligne->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    /**
     * @return array<string, mixed>
     */
    private static function donnees(Crawler $panneau): array
    {
        $donnees = json_decode($panneau->filter('#frise [data-controller="frise"]')->attr('data-frise-donnees-value') ?? '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);
        $parCle = [];
        foreach ($donnees as $cle => $valeur) {
            $parCle[(string) $cle] = $valeur;
        }

        return $parCle;
    }

    /**
     * Points de la valeur de la ligne : couples [numéro de jour, centimes].
     *
     * @return list<array{int, int|null}> `null` : coupure entre deux périodes de détention
     */
    private static function courbe(Crawler $panneau): array
    {
        $ligne = self::donnees($panneau)['ligne'];
        self::assertIsArray($ligne);
        $jours = $ligne['j'] ?? null;
        $centimes = $ligne['c'] ?? null;
        self::assertIsArray($jours);
        self::assertIsArray($centimes);

        $points = [];
        foreach ($jours as $indice => $jour) {
            self::assertIsInt($jour);
            $valeur = $centimes[$indice] ?? null;
            self::assertTrue(null === $valeur || \is_int($valeur));
            $points[] = [$jour, $valeur];
        }

        return $points;
    }

    private static function jour(string $date): int
    {
        return intdiv(new \DateTimeImmutable($date, new \DateTimeZone('UTC'))->getTimestamp(), 86_400);
    }
}
