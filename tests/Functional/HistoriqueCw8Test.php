<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Repository\CoursCw8Repository;
use App\Repository\OperationRepository;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Double\HistoriqueCw8EnMemoire;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Historique des cours du CW8 récupéré par « Actualiser les cours » (RG-106) et son indisponibilité (RG-107).
 */
final class HistoriqueCw8Test extends TestFonctionnel
{
    private const string LVMH = 'FR0000121014';
    private const string SANOFI = 'FR0000120578';
    private const string AVERTISSEMENT_AUCUN_COURS = 'Cours indisponible pour le CW8 : aucun cours connu.';

    // RG-106 — Historique des cours du CW8

    #[TestDox('RG-106 — Première actualisation, plus ancienne opération le samedi 01/02/2020 : historique demandé depuis cette date, cours du vendredi 31/01/2020 conservé, comparaison calculée (scénario)')]
    public function testRG106PremiereActualisation(): void
    {
        $ligne = $this->detenue('2020-02-01');
        HistoriqueCw8EnMemoire::reinitialiser();
        HistoriqueCw8EnMemoire::definir('2020-01-31', '100');
        HistoriqueCw8EnMemoire::definir('2026-12-01', '150');
        self::assertSame([], $this->coursCw8Conserves());

        $crawler = $this->actualiserLesCours();

        self::assertSame(['2020-02-01'], HistoriqueCw8EnMemoire::demandes());
        self::assertSame(['2020-01-31' => '100.0000', '2026-12-01' => '150.0000'], $this->coursCw8Conserves());
        self::assertSame(['Cours actualisés : 1 sur 1.'], self::messages($crawler));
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

        self::assertSame(['2025-04-21'], HistoriqueCw8EnMemoire::demandes());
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

        self::assertSame(['2020-01-02'], HistoriqueCw8EnMemoire::demandes());
        self::assertSame('2020-01-02', static::getContainer()->get(OperationRepository::class)->plusAncienneDate()?->format('Y-m-d'));
    }

    #[TestDox('RG-106 — Aucune ligne détenue : l\'historique du CW8 est quand même actualisé')]
    public function testRG106AucuneLigneDetenue(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);
        $this->enregistrer($ligne, [F::achat($ligne, '2021-01-05', '30', '-2400', self::nouvelImport()), F::vente($ligne, '2024-03-01', '30', '2696.50', self::nouvelImport())]);

        $crawler = $this->actualiserLesCours();

        self::assertSame(['Cours actualisés : 0 sur 0.'], self::messages($crawler));
        self::assertSame(['2021-01-05'], HistoriqueCw8EnMemoire::demandes());
        self::assertSame(['2000-01-03' => '100.0000'], $this->coursCw8Conserves());
    }

    #[TestDox('RG-106 — Aucune opération importée : rien n\'est récupéré pour le CW8, aucun message')]
    public function testRG106AucuneOperationImportee(): void
    {
        $crawler = $this->actualiserLesCours();

        self::assertSame([], HistoriqueCw8EnMemoire::demandes());
        self::assertSame([], $this->coursCw8Conserves());
        self::assertSame(['Cours actualisés : 0 sur 0.'], self::messages($crawler));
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

    #[TestDox('RG-106 — Sans cours conservé : pas de dernier jour')]
    public function testRG106DepotVide(): void
    {
        self::assertNull(static::getContainer()->get(CoursCw8Repository::class)->dernierJour());
        self::assertNull(static::getContainer()->get(CoursCw8Repository::class)->serie()->coursAu(new \DateTimeImmutable('2025-01-05')));
    }

    #[TestDox('RG-106 — Import d\'opérations plus anciennes que l\'historique conservé : « — » et « Cours du CW8 inconnu au <date> » jusqu\'à la prochaine actualisation, qui complète l\'historique')]
    public function testRG106OperationsPlusAnciennesQueLHistorique(): void
    {
        $ligne = $this->detenue('2020-01-02');
        $this->conserverCoursCw8(['2024-01-02' => '100', '2026-12-01' => '150']);

        self::assertSame('— Cours du CW8 inconnu au 02/01/2020', $this->tuileCw8($this->panneau($ligne)));

        HistoriqueCw8EnMemoire::reinitialiser();
        HistoriqueCw8EnMemoire::definir('2019-12-31', '80');
        HistoriqueCw8EnMemoire::definir('2026-12-01', '150');
        $this->actualiserLesCours();

        self::assertNotSame('—', $this->panneau($ligne)->filter('#ligne-cw8 .valeur')->text());
        self::assertCount(0, $this->panneau($ligne)->filter('#ligne-cw8 .cours-cw8-inconnu'));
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

        self::assertSame(['Cours actualisés : 1 sur 1.'], self::messages($crawler));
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
