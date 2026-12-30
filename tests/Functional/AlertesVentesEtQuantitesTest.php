<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Enum\TypeOperation;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Vente à 0,00 € sans achat équivalent (RG-270, RG-272) et quantité négative passée (RG-271) à l'accueil et dans le panneau, sur des données
 * fictives.
 */
final class AlertesVentesEtQuantitesTest extends TestEffets
{
    private const string MOTIF = 'Alpha : vente à 0,00 € du 12/06/2023 sans achat équivalent';
    private const string EXPLICATION = 'La vente à 0,00 € du 12/06/2023 n\'a pas d\'achat équivalent ce jour-là : elle compte comme une perte. Si vous avez transféré ces actions sur un autre de vos comptes, importez aussi ses opérations. Sinon, excluez la vente du calcul : ces actions compteront comme encore détenues.';
    private const string VENTE = 'Vente du 12/06/2023';

    #[TestDox('RG-270 / RG-272 — Transfert sortant : motif à l\'accueil, explication dans le panneau (scénario)')]
    public function testRG270TransfertSortant(): void
    {
        $alpha = $this->transferee();

        self::assertSame([self::MOTIF], self::entrees($this->liste()));
        self::assertSame([self::EXPLICATION], self::textes($this->panneau($alpha), '#vente-sans-achat'));
    }

    /**
     * @return iterable<string, array{bool, string, string}>
     */
    public static function autresComptes(): iterable
    {
        yield 'achat à 0,00 €, importé ensuite (scénario)' => [false, 'Acheter', '0.00 EUR'];
        yield 'achat à 0,00 €, importé d\'abord' => [true, 'Acheter', '0.00 EUR'];
        yield 'transfert entrant au cours de 0' => [false, 'Transfert entrant', '0.00 EUR'];
    }

    #[TestDox('RG-270 — Transfert entre deux comptes : le fichier de l\'autre compte retire l\'alerte, quel que soit l\'ordre d\'import')]
    #[DataProvider('autresComptes')]
    public function testRG270TransfertEntreComptes(bool $autreDAbord, string $type, string $cours): void
    {
        $compte = Classeur::operations([
            Classeur::operation('7001', '05/01/2021', 'Alpha', 'ALP:xpar', self::ALPHA, 'EUR', 'Acheter', 10, '100.00 EUR', -1000),
            Classeur::operation('7002', '12/06/2023', 'Alpha', 'ALP:xpar', self::ALPHA, 'EUR', 'Vendre', -10, '0.00 EUR', 0),
        ]);
        $autre = Classeur::operations([
            Classeur::operation('8001', '12/06/2023', 'Alpha', 'ALP:xpar', self::ALPHA, 'EUR', $type, 10, $cours, 'Acheter' === $type ? 0 : '-'),
        ]);

        foreach ($autreDAbord ? [$autre, $compte] : [$compte, $autre] as $fichier) {
            $this->importer($fichier);
        }

        $liste = $this->liste();
        self::assertSame(3, $this->nombreOperations());
        self::assertStringNotContainsString('sans achat équivalent', $liste->filter('#page-liste')->text());
        self::assertCount(0, $this->panneau($this->ligne(self::ALPHA))->filter('#vente-sans-achat'));
    }

    #[TestDox('RG-270 / RG-32 — Supprimer l\'import qui contient l\'achat équivalent : le motif revient')]
    public function testRG270SuppressionDImport(): void
    {
        $this->transferee();
        $this->importer(Classeur::operations([
            Classeur::operation('8001', '12/06/2023', 'Alpha', 'ALP:xpar', self::ALPHA, 'EUR', 'Acheter', 10, '0.00 EUR', 0),
        ]));
        self::assertStringNotContainsString('sans achat équivalent', $this->liste()->filter('#page-liste')->text());

        $this->supprimerImport($this->dernierImport());

        self::assertSame([self::MOTIF], self::entrees($this->liste()));
    }

    #[TestDox('RG-272 / RG-270 / RG-93 / RG-94 — Exclure la vente retire l\'alerte et garde les actions ; la réintégrer la ramène (scénario)')]
    public function testRG272ExclurePuisReintegrer(): void
    {
        $alpha = $this->transferee();

        $panneau = $this->cliquer($this->panneau($alpha), 'Exclure : '.self::VENTE);

        self::assertCount(0, $panneau->filter('#vente-sans-achat'));
        self::assertSame('Détenue', $panneau->filter('#resume .statut')->text());
        self::assertSame('10', self::quantite($panneau));
        self::assertStringNotContainsString('sans achat équivalent', $this->liste()->filter('#page-liste')->text());

        $panneau = $this->cliquer($this->panneau($alpha), 'Réintégrer : '.self::VENTE);

        self::assertSame([self::EXPLICATION], self::textes($panneau, '#vente-sans-achat'));
        self::assertSame([self::MOTIF], self::entrees($this->liste()));
    }

    #[TestDox('RG-272 — Sans le motif de RG-270 : aucun texte, même avec une quantité négative passée')]
    public function testRG272SansMotif(): void
    {
        $alpha = $this->venteAvantAchat();

        $panneau = $this->panneau($alpha);

        self::assertCount(0, $panneau->filter('#vente-sans-achat'));
        self::assertStringNotContainsString('achat équivalent', $panneau->text());
    }

    #[TestDox('RG-272 / RG-270 — Plusieurs jours : la date du plus ancien, à l\'accueil et dans le panneau')]
    public function testRG272PlusieursJours(): void
    {
        $alpha = $this->creer('Alpha', self::ALPHA, '20');
        $this->ajouter($alpha, F::vente($this->ligne(self::ALPHA), '2024-02-01', '5', '0', self::nouvelImport()));
        $this->ajouter($alpha, F::vente($this->ligne(self::ALPHA), '2023-06-12', '5', '0', self::nouvelImport()));

        self::assertSame([self::MOTIF], self::entrees($this->liste()));
        self::assertSame([self::EXPLICATION], self::textes($this->panneau($alpha), '#vente-sans-achat'));
    }

    #[TestDox('RG-272 / RG-82 — Page de secours du panneau : même texte')]
    public function testRG272PageDeSecours(): void
    {
        $alpha = $this->transferee();

        $page = $this->liste('/ligne/'.$alpha->getId());

        self::assertSame([self::EXPLICATION], self::textes($page, '#panneau #vente-sans-achat'));
    }

    #[TestDox('RG-272 / RG-220 / RG-231 — Les autres mentions restent affichées, avant l\'explication')]
    public function testRG272ApresLesAutresMentions(): void
    {
        $alpha = $this->transferee();
        $this->evenement($alpha, '2022-03-03');
        // Rattachement saisi sur 500 actions, la quantité d'avant est de 10 : à vérifier.
        $ancien = $this->creer('Alpha ancien', self::BETA, '10');
        $this->rattacher($ancien, $alpha, '2022-04-04', '500', '10');

        $panneau = $this->panneau($alpha);

        self::assertSame(
            ['avertissement-titres', 'saisie-a-verifier', 'vente-sans-achat'],
            $panneau->filter('header.panneau-entete ~ p.message')->each(static fn (Crawler $p): string => $p->attr('id') ?? 'saisie-a-verifier'),
        );
    }

    #[TestDox('RG-271 — Vente puis rachat : motif daté, la ligne reste « Détenue » (scénario)')]
    public function testRG271VentePuisRachat(): void
    {
        $alpha = $this->venteAvantAchat();

        $liste = $this->liste();

        self::assertSame(['Alpha : plus d\'actions vendues que détenues le 01/03/2024'], self::entrees($liste));
        self::assertSame('Détenue', $this->panneau($alpha)->filter('#resume .statut')->text());
    }

    #[TestDox('RG-271 / RG-232 — Événement en attente : sa mention seule ; marqué comme traité, le motif daté apparaît')]
    public function testRG271EvenementTraite(): void
    {
        $alpha = $this->venteAvantAchat();
        $this->evenement($alpha, '2025-01-06', TypeOperation::PlaceBoursiere);
        self::assertSame(['Alpha : 1 événement de titres non pris en compte'], self::entrees($this->liste()));

        $this->cliquer($this->panneau($alpha), 'Marquer comme traité : Place boursière du 06/01/2025');

        self::assertSame(['Alpha : plus d\'actions vendues que détenues le 01/03/2024'], self::entrees($this->liste()));
    }

    #[TestDox('RG-246 / RG-245 — Les deux nouveaux motifs : une ligne, motifs séparés par « ; »')]
    public function testRG246DeuxNouveauxMotifs(): void
    {
        $alpha = $this->creer('Alpha', self::ALPHA);
        $this->ajouter($alpha, F::vente($this->ligne(self::ALPHA), '2023-06-12', '10', '0', self::nouvelImport()));
        $this->ajouter($alpha, F::achat($this->ligne(self::ALPHA), '2023-07-03', '25', '-100', self::nouvelImport()));

        $liste = $this->liste();

        self::assertStringStartsWith('1 ligne demande votre intervention.', $liste->filter('#lignes-a-corriger p')->text());
        self::assertSame([self::MOTIF.' ; plus d\'actions vendues que détenues le 12/06/2023'], self::entrees($liste));
    }

    /**
     * Alpha : 10 actions achetées, puis transférées hors du portefeuille (vente à 0,00 €).
     */
    private function transferee(): Ligne
    {
        $alpha = $this->creer('Alpha', self::ALPHA, '10');
        $this->ajouter($alpha, F::vente($this->ligne(self::ALPHA), '2023-06-12', '10', '0', self::nouvelImport()));

        return $alpha;
    }

    private function venteAvantAchat(): Ligne
    {
        $alpha = $this->creer('Alpha', self::ALPHA);
        $this->ajouter($alpha, F::vente($this->ligne(self::ALPHA), '2024-03-01', '10', '120', self::nouvelImport()));
        $this->ajouter($alpha, F::achat($this->ligne(self::ALPHA), '2024-06-03', '25', '-300', self::nouvelImport()));

        return $alpha;
    }

    /**
     * @return list<string>
     */
    private static function entrees(Crawler $liste): array
    {
        return self::textes($liste, '#lignes-a-corriger li');
    }
}
