<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Form\PageExpiree;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Double\TauxChangeEnMemoire;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;

final class CoursTest extends TestFonctionnel
{
    private const string AIR_LIQUIDE = 'FR0000120073';
    private const string LVMH = 'FR0000121014';
    private const string NVIDIA = 'US67066G1040';
    private const string SANOFI = 'FR0000120578';

    #[TestDox('RG-16 — 3 lignes détenues dont les 3 cours sont obtenus : « Cours actualisés : 3 sur 3. », la date sous le titre est celle du plus récent')]
    public function testRG16TousLesCoursObtenus(): void
    {
        $this->detenue('Air Liquide SA', self::AIR_LIQUIDE);
        $this->detenue('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH);
        $this->detenue('NVIDIA Corp.', self::NVIDIA);
        CoursEnMemoire::definir(self::AIR_LIQUIDE, '170.50', 'EUR', '2026-11-30');
        CoursEnMemoire::definir(self::LVMH, '700', 'EUR', '2026-12-01');
        CoursEnMemoire::definir(self::NVIDIA, '180', 'USD', '2026-11-30');
        TauxChangeEnMemoire::publier('USD', '2026-11-30', '1.11111111');

        $crawler = $this->actualiserLesCours();

        self::assertSame(['Cours actualisés : 3 sur 3.'], self::messages($crawler));
        self::assertSame('Derniers cours : 01/12/2026', $crawler->filter('#derniers-cours')->text());
        foreach ([self::AIR_LIQUIDE, self::NVIDIA] as $isin) {
            self::assertSame('Cours du 30/11/2026', $crawler->filter(\sprintf('tr.ligne[data-isin="%s"] .cours-ancien', $isin))->text());
        }
        self::assertCount(0, $crawler->filter(\sprintf('tr.ligne[data-isin="%s"] .cours-ancien', self::LVMH)));
        self::assertCount(2, $crawler->filter('.cours-ancien'));
    }

    #[TestDox('RG-17 — Échec pour NVIDIA Corp. dont le dernier cours connu date du 28/11/2026 : message, valeur actuelle conservée')]
    public function testRG17SourceInjoignableAvecUnCoursConnu(): void
    {
        $this->detenue('NVIDIA Corp.', self::NVIDIA, coursEur: '150', coursDate: '2026-11-28');

        $crawler = $this->actualiserLesCours();

        self::assertSame(['Cours actualisés : 0 sur 1.', 'Cours indisponible pour NVIDIA Corp. : dernier cours connu du 28/11/2026 conservé.'], self::messages($crawler));
        self::assertSame('750,00 €', self::cellule($crawler, self::NVIDIA, 'valeur-actuelle'));
        self::assertSame('Derniers cours : 28/11/2026', $crawler->filter('#derniers-cours')->text());
    }

    #[TestDox('RG-18 — NVIDIA Corp. à 180,00 USD, taux de 0,90 € pour 1 USD : cours retenu 162,00 €')]
    public function testRG18ActionCoteeEnDollars(): void
    {
        $this->detenue('NVIDIA Corp.', self::NVIDIA);
        CoursEnMemoire::definir(self::NVIDIA, '180.00', 'USD', '2026-11-30');
        TauxChangeEnMemoire::publier('USD', '2026-11-30', '1.11111111');

        $crawler = $this->actualiserLesCours();

        self::assertSame('162.00', $this->ligne(self::NVIDIA)->coursEur()?->round(2)->value);
        self::assertSame('810,00 €', self::cellule($crawler, self::NVIDIA, 'valeur-actuelle'));
    }

    #[TestDox('RG-16 — « Actualiser les cours » après expiration de la session : aucun cours récupéré, « La page a expiré… »')]
    public function testRG16PageExpiree(): void
    {
        $this->detenue('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH);
        CoursEnMemoire::definir(self::LVMH, '700', 'EUR', '2026-12-01');
        $this->expirerLaPage();

        $crawler = $this->actualiserLesCours();

        self::assertSame([PageExpiree::MESSAGE], self::messages($crawler));
        self::assertSame([], CoursEnMemoire::demandes());
        self::assertNull($this->ligne(self::LVMH)->coursEur());
    }

    #[TestDox('RG-16 — Aucune ligne détenue : « Cours actualisés : 0 sur 0. »')]
    public function testRG16AucuneLigneDetenue(): void
    {
        $this->soldee();

        self::assertSame(['Cours actualisés : 0 sur 0.'], self::messages($this->actualiserLesCours()));
    }

    #[TestDox('RG-16 — Actualisation répétée le même jour : le cours le plus récent remplace le précédent')]
    public function testRG16ActualisationRepetee(): void
    {
        $this->detenue('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH);
        CoursEnMemoire::definir(self::LVMH, '700', 'EUR', '2026-12-01');
        $this->actualiserLesCours();

        CoursEnMemoire::definir(self::LVMH, '710', 'EUR', '2026-12-01');
        $crawler = $this->actualiserLesCours();

        self::assertSame('710.000000', $this->ligne(self::LVMH)->coursEur()?->value);
        self::assertSame('3 550,00 €', self::cellule($crawler, self::LVMH, 'valeur-actuelle'));
    }

    #[TestDox('RG-16 — Les lignes soldées ne sont pas actualisées')]
    public function testRG16LignesSoldeesNonActualisees(): void
    {
        $this->soldee();
        $this->detenue('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH);
        CoursEnMemoire::definir(self::LVMH, '700', 'EUR', '2026-12-01');
        CoursEnMemoire::definir(self::SANOFI, '95', 'EUR', '2026-12-01');

        $crawler = $this->actualiserLesCours();

        self::assertSame(['Cours actualisés : 1 sur 1.'], self::messages($crawler));
        self::assertSame([self::LVMH], CoursEnMemoire::demandes());
    }

    #[TestDox('RG-17 — Source injoignable pour toutes les lignes : un message par ligne, derniers cours conservés')]
    public function testRG17SourceInjoignablePourToutes(): void
    {
        $this->detenue('Air Liquide SA', self::AIR_LIQUIDE, coursEur: '170', coursDate: '2026-11-27');
        $this->detenue('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH, coursEur: '700', coursDate: '2026-11-28');

        $crawler = $this->actualiserLesCours();

        self::assertEqualsCanonicalizing([
            'Cours actualisés : 0 sur 2.',
            'Cours indisponible pour Air Liquide SA : dernier cours connu du 27/11/2026 conservé.',
            'Cours indisponible pour LVMH Moët Hennessy Louis Vuitton SE : dernier cours connu du 28/11/2026 conservé.',
        ], self::messages($crawler));
        self::assertSame('170.000000', $this->ligne(self::AIR_LIQUIDE)->coursEur()?->value);
        self::assertSame('700.000000', $this->ligne(self::LVMH)->coursEur()?->value);
    }

    #[TestDox('RG-17 — Action introuvable auprès de la source : traitée comme cours indisponible')]
    public function testRG17ActionIntrouvable(): void
    {
        $this->detenue('Action inconnue', 'FR0000000077', coursEur: '12', coursDate: '2026-11-20');
        $this->detenue('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH);
        CoursEnMemoire::definir(self::LVMH, '700', 'EUR', '2026-12-01');

        $crawler = $this->actualiserLesCours();

        self::assertEqualsCanonicalizing(['Cours actualisés : 1 sur 2.', 'Cours indisponible pour Action inconnue : dernier cours connu du 20/11/2026 conservé.'], self::messages($crawler));
    }

    #[TestDox('RG-17 — Cours jamais obtenu : « Cours indisponible pour <Instrument> : aucun cours connu. » et « — »')]
    public function testRG17CoursJamaisObtenu(): void
    {
        $this->detenue('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH);

        $crawler = $this->actualiserLesCours();

        self::assertSame(['Cours actualisés : 0 sur 1.', 'Cours indisponible pour LVMH Moët Hennessy Louis Vuitton SE : aucun cours connu.'], self::messages($crawler));
        self::assertSame('—', self::cellule($crawler, self::LVMH, 'performance'));
    }

    #[TestDox('RG-18 — Action cotée en euros : aucune conversion')]
    public function testRG18CoursEnEuros(): void
    {
        $this->detenue('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH);
        CoursEnMemoire::definir(self::LVMH, '700.25', 'EUR', '2026-12-01');

        $this->actualiserLesCours();

        self::assertSame('700.250000', $this->ligne(self::LVMH)->coursEur()?->value);
        self::assertSame([], TauxChangeEnMemoire::demandes());
    }

    #[TestDox('RG-18 — Cours daté d\'un jour sans taux publié : dernier taux publié avant')]
    public function testRG18JourSansTauxPublie(): void
    {
        $this->detenue('NVIDIA Corp.', self::NVIDIA);
        CoursEnMemoire::definir(self::NVIDIA, '180', 'USD', '2026-11-28');
        TauxChangeEnMemoire::publier('USD', '2026-11-27', '1.2');

        $crawler = $this->actualiserLesCours();

        self::assertSame(['Cours actualisés : 1 sur 1.'], self::messages($crawler));
        self::assertSame('150.000000', $this->ligne(self::NVIDIA)->coursEur()?->value);
    }

    #[TestDox('RG-18 — Cours obtenu mais taux de change indisponible : traité comme cours indisponible')]
    public function testRG18TauxIndisponible(): void
    {
        $this->detenue('NVIDIA Corp.', self::NVIDIA, coursEur: '150', coursDate: '2026-11-28');
        CoursEnMemoire::definir(self::NVIDIA, '180', 'USD', '2026-11-30');

        $crawler = $this->actualiserLesCours();

        self::assertSame(['Cours actualisés : 0 sur 1.', 'Cours indisponible pour NVIDIA Corp. : dernier cours connu du 28/11/2026 conservé.'], self::messages($crawler));
        self::assertSame('150.000000', $this->ligne(self::NVIDIA)->coursEur()?->value);
    }

    #[TestDox('RG-16 — L\'actualisation n\'est pas coupée par la limite d\'exécution de PHP')]
    public function testRG16SansLimiteDExecution(): void
    {
        set_time_limit(30);

        $this->actualiserLesCours();

        self::assertSame('0', \ini_get('max_execution_time'));
    }

    private function detenue(string $instrument, string $isin, ?string $coursEur = null, ?string $coursDate = null): Ligne
    {
        $ligne = F::ligne($instrument, $isin, $coursEur, $coursDate);

        return $this->enregistrer($ligne, [F::achat($ligne, '2025-06-01', '5', '-500', self::nouvelImport())]);
    }

    private function soldee(): Ligne
    {
        $ligne = F::ligne('Sanofi', self::SANOFI, '95', '2026-11-30');
        $import = self::nouvelImport();

        return $this->enregistrer($ligne, [F::transfert($ligne, '2021-01-05', '30', '-2400', $import), F::vente($ligne, '2024-03-01', '30', '2696.50', $import)]);
    }
}
