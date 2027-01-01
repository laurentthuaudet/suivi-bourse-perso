<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Cours\DivisionPubliee;
use App\Cours\EtatHistorique;
use App\Entity\Ligne;
use App\Portefeuille\Periode\ChoixPeriode;
use App\Portefeuille\Periode\Raccourci;
use App\Portefeuille\Portefeuille;
use App\Repository\CoursLigneRepository;
use App\Repository\EtatHistoriqueLigneRepository;
use App\Repository\TauxChangeRepository;
use App\Tests\Support\Fabrique as F;
use BcMath\Number;
use PHPUnit\Framework\Attributes\TestDox;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;

/**
 * Lecture en base et assemblage des chiffres d'une période (D6), données fictives ; nous sommes le 09/12/2026.
 */
final class LecturePeriodeTest extends TestFonctionnel
{
    protected static function horlogeSimulee(): MockClock
    {
        return new MockClock('2026-12-09 10:00:00', 'UTC');
    }

    #[TestDox('RG-277 — « Depuis le début » : aucune requête de plus, historique des cours non lu')]
    public function testRG277AucuneLectureDeHistorique(): void
    {
        $this->alpha();
        $defaut = $this->requetesDeListe(new ChoixPeriode());
        $memesDates = $this->requetesDeListe(new ChoixPeriode(null, '2024-01-08', '2026-12-09'));

        self::assertCount(\count($defaut), $memesDates);
        self::assertSame([], preg_grep('/FROM cours_ligne\b/', [...$defaut, ...$memesDates]));
    }

    #[TestDox('RG-282 — Au plus trois requêtes de plus, le même nombre avec deux et vingt lignes en plusieurs devises')]
    public function testRG282NombreDeRequetes(): void
    {
        $periode = new ChoixPeriode(null, '2025-03-03', '2026-03-02');
        $this->lignesEnDevises(2);
        $sansPeriode = \count($this->requetesDeListe(new ChoixPeriode()));
        $avecDeux = \count($this->requetesDeListe($periode));

        $this->lignesEnDevises(18, 3);
        $avecVingt = $this->requetesDeListe($periode);

        self::assertCount($avecDeux, $avecVingt);
        self::assertLessThanOrEqual($sansPeriode + 3, $avecDeux);
        self::assertCount(1, preg_grep('/FROM cours_ligne\b/', $avecVingt) ?: []);
        self::assertCount(1, preg_grep('/FROM taux_change\b/', $avecVingt) ?: []);
    }

    #[TestDox('RG-281 — Période finissant aujourd\'hui : cours de la ligne, jamais le cours conservé du jour')]
    public function testRG281CoursDuJour(): void
    {
        $alpha = $this->alpha();
        $this->conserver($alpha, ['2026-12-09' => '999']);

        $liste = static::getContainer()->get(Portefeuille::class)->liste(new ChoixPeriode(Raccourci::UnAn));

        self::assertSame('1200.00', $liste->lignes[0]->valeurActuelle?->round(2)->value);
        self::assertSame('120.00', $liste->lignes[0]->dernierCours()?->round(2)->value);
    }

    #[TestDox('RG-282 — Division du courtier après la fin de la période : l\'historique ne s\'arrête pas aux seuls cours lus')]
    public function testRG282DivisionApresLaFin(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '60', '2026-12-08');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-08', '10', '-1000', $import), F::division($ligne, '2026-06-01', '2', $import)]);
        // La source cote après la division sans l'avoir publiée : les valeurs d'avant sont inconnues (RG-283).
        $this->conserver($ligne, ['2025-03-03' => '100', '2026-03-02' => '110', '2026-12-08' => '60']);

        $liste = static::getContainer()->get(Portefeuille::class)->liste(new ChoixPeriode(null, '2025-03-03', '2026-03-02'));

        self::assertSame('2025-03-03', $liste->lignes[0]->valeurInconnueAu?->format('Y-m-d'));
        self::assertSame(['Alpha'], $liste->nomsEcartes);

        // Une fois publiée à la même date, les valeurs d'avant sont connues : 10 actions × le cours du jour.
        $this->conserver($ligne, [], [new DivisionPubliee('2026-06-01', new Number('2'), new Number('1'))]);
        $recalee = static::getContainer()->get(Portefeuille::class)->liste(new ChoixPeriode(null, '2025-03-03', '2026-03-02'));

        self::assertSame('1000.00', $recalee->lignes[0]->valeurAuDebut?->round(2)->value);
        self::assertSame('1100.00', $recalee->lignes[0]->valeurActuelle?->round(2)->value);
    }

    #[TestDox('RG-282 / RG-184 — Liste et panneau lus en base pour une action en dollars : les chiffres du calcul à la main')]
    public function testRG282MemesChiffresQueLeCalculPur(): void
    {
        $ligne = $this->lignesEnDevises(1)[0];
        $portefeuille = static::getContainer()->get(Portefeuille::class);
        $choix = new ChoixPeriode(null, '2025-03-03', '2026-03-02');

        $liste = $portefeuille->liste($choix);
        $panneau = $portefeuille->panneau($ligne, $choix);

        // 10 × 110 USD / 1,10 = 1 000,00 € au début ; 10 × 132 USD / 1,20 = 1 100,00 € à la fin.
        $chiffres = $panneau->chiffres;
        self::assertNotNull($chiffres);
        foreach ([$liste->lignes[0], $chiffres] as $calculee) {
            self::assertSame(['1000.00', '1100.00', '100.00'], [$calculee->valeurAuDebut?->round(2)->value, $calculee->valeurActuelle?->round(2)->value, $calculee->gain?->round(2)->value]);
            self::assertSame('110.00', $calculee->dernierCours()?->round(2)->value);
        }
        self::assertSame(['132.00', 'USD'], [$panneau->coursDevise?->value, $panneau->devise]);
        self::assertSame('10.00', $panneau->rendementTotal?->value);
        self::assertSame(['Valeur au début de la période', 'Valeur au 02/03/2026'], array_column($panneau->flux, 'libelle'));
        self::assertSame('1000.00', $liste->totalAuDebut?->value);
    }

    #[TestDox('RG-295 — Ligne masquée par la période : panneau sans chiffres ni flux')]
    public function testRG295LigneMasquee(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-08', '10', '-1000', $import), F::vente($ligne, '2024-03-01', '10', '1100', $import)]);

        $panneau = static::getContainer()->get(Portefeuille::class)->panneau($ligne, new ChoixPeriode(Raccourci::UnAn));

        self::assertNull($panneau->chiffres);
        self::assertSame([], $panneau->flux);
        self::assertNull($panneau->rendementTotal);
        self::assertNull($panneau->cw8->rendement);
    }

    #[TestDox('RG-294 — Cadre du panneau avec une période : une requête de plus au plus, sans autre lecture des cours')]
    public function testRG294RequeteDuCadre(): void
    {
        $ligne = $this->lignesEnDevises(1)[0];
        $adresse = '/ligne/'.$ligne->getId();

        $this->entityManager()->clear();
        $sansPeriode = $this->requetesSql($adresse);
        $this->entityManager()->clear();
        $avecPeriode = $this->requetesSql($adresse.'?debut=2025-03-03&fin=2026-03-02');

        self::assertCount(\count($sansPeriode) + 1, $avecPeriode);
    }

    #[TestDox('RG-278 — Page de secours : la liste et le panneau portent sur le même jour, même à minuit')]
    public function testRG278UneSeuleHorloge(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '120', '2026-12-08');
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-08', '10', '-600', self::nouvelImport())]);
        // Un cours différent chaque jour : « 1 an » lu à deux jours différents donnerait deux valeurs au début.
        $cours = [];
        for ($jour = 9; $jour <= 25; ++$jour) {
            $cours[\sprintf('2025-12-%02d', $jour)] = (string) (100 + $jour);
        }
        $this->conserver($ligne, $cours);
        $adresse = '/ligne/'.$ligne->getId().'?periode=1an';
        // Chaque lecture de l'horloge tombe le lendemain de la précédente.
        Clock::set(new class implements ClockInterface {
            private int $lectures = 0;

            public function now(): \DateTimeImmutable
            {
                return new \DateTimeImmutable('2026-12-09 10:00:00', new \DateTimeZone('UTC'))->modify('+'.$this->lectures++.' days');
            }
        });

        $page = $this->client->request('GET', $adresse);

        self::assertResponseIsSuccessful();
        $deLaListe = self::cellule($page, 'FR0000000001', 'total-investi');
        // Premier flux retenu du panneau : la valeur au début, qui est tout le total investi de la liste.
        self::assertSame('-'.$deLaListe, $page->filter('#dialogue-panneau #flux tr.flux .montant')->first()->text());
    }

    /**
     * 10 actions à 120,00 €, achetées 600,00 € le 08/01/2024.
     */
    private function alpha(): Ligne
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '120', '2026-12-08');
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-08', '10', '-600', self::nouvelImport())]);
        $this->conserver($ligne, ['2025-03-03' => '80', '2025-12-09' => '100']);

        return $ligne;
    }

    /**
     * Lignes détenues de 10 actions, en dollars et en livres à tour de rôle, avec leurs cours et leurs taux.
     *
     * @return list<Ligne>
     */
    private function lignesEnDevises(int $nombre, int $premier = 1): array
    {
        $taux = static::getContainer()->get(TauxChangeRepository::class);
        foreach (['USD', 'GBP'] as $devise) {
            $taux->remplacer($devise, ['2025-03-03' => new Number('1.10'), '2026-03-02' => new Number('1.20')]);
        }
        $import = self::nouvelImport();
        $lignes = [];
        for ($rang = $premier; $rang < $premier + $nombre; ++$rang) {
            $ligne = F::ligne('Ligne '.$rang, \sprintf('US%010d', $rang), '130', '2026-12-08');
            $this->enregistrer($ligne, [F::achat($ligne, '2024-01-08', '10', '-600', $import)]);
            $this->conserver($ligne, ['2025-03-03' => '110', '2026-03-02' => '132'], devise: 1 === $rang % 2 ? 'USD' : 'GBP');
            $lignes[] = $ligne;
        }

        return $lignes;
    }

    /**
     * @param array<string, string> $cours
     * @param list<DivisionPubliee> $divisions
     */
    private function conserver(Ligne $ligne, array $cours, array $divisions = [], string $devise = 'EUR'): void
    {
        $id = $ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.');
        static::getContainer()->get(CoursLigneRepository::class)->completer($id, array_map(F::nombre(...), $cours), $divisions);
        static::getContainer()->get(EtatHistoriqueLigneRepository::class)->ecrire($id, new EtatHistorique($devise));
    }

    /**
     * Requêtes SQL de `Portefeuille::liste()`, sans rien garder en mémoire des lectures précédentes.
     *
     * @return list<string>
     */
    private function requetesDeListe(ChoixPeriode $choix): array
    {
        $this->entityManager()->clear();
        $portefeuille = static::getContainer()->get(Portefeuille::class);
        $releve = static::getContainer()->get('doctrine.debug_data_holder');
        $releve->reset();
        $portefeuille->liste($choix);

        $requetes = [];
        foreach ($releve->getData() as $connexion) {
            foreach ($connexion as $requete) {
                $sql = $requete['sql'] ?? '';
                self::assertIsString($sql);
                $requetes[] = $sql;
            }
        }
        self::assertNotSame([], $requetes);

        return $requetes;
    }
}
