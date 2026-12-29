<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Entity\OperationIgnoree;
use App\Repository\OperationRepository;
use App\Tests\Support\ClasseurExport as Classeur;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Import des événements en argent et de titres, dédoublonnage et nom des lignes (données fictives).
 */
final class ImportEvenementsTest extends TestFonctionnel
{
    private const string ALPHA = 'FR0000000001';

    private const array EVENEMENTS = [
        'Dividende en espèces', 'Réinvestissement de dividendes', 'Dividende optionnel', 'Dividende en espèces - Contre-passation',
        'Remboursement de prime d\'émission', 'Remboursement de capital', 'Fusion', 'Regroupement d\'actions', 'Scission ou distribution de BSA',
        'Scission ou distribution de BSA - Contre-passation', 'Change', 'Place boursière',
    ];

    #[TestDox('RG-216 — Dividende, fusion et actions gratuites : « 3 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » (scénario)')]
    public function testRG216FichierAvecUneFusion(): void
    {
        $crawler = $this->titres([self::titre('Dividende en espèces', 10), self::titre('Fusion', 0), self::titre('Émission d’actions gratuites', 0)]);

        self::assertSame(['3 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($crawler));
    }

    #[TestDox('RG-216 / RG-09 — Regroupement : la ligne affiche toujours 1 000 actions (scénario)')]
    public function testRG216RegroupementDUneLigneDetenue(): void
    {
        $this->achat(1000);

        $crawler = $this->titres([self::titre('Regroupement d\'actions', 0)]);

        self::assertSame('1 000 actions', self::cellule($crawler, self::ALPHA, 'statut'));
    }

    #[TestDox('RG-215 — Remboursement de capital et sa taxe : deux flux, quantité inchangée (scénario)')]
    public function testRG215RemboursementEtSaTaxe(): void
    {
        $this->achat(20);

        $this->titres([self::titre('Remboursement de capital', 50), self::titre('Remboursement de capital', -7.5)]);
        $panneau = $this->panneau();

        self::assertSame([['12/06/2025', 'Remboursement de capital', '50,00 €'], ['12/06/2025', 'Remboursement de capital', '-7,50 €']], \array_slice(self::flux($panneau), 1, 2));
        self::assertSame('20', $panneau->filter('#resume .quantite')->text());
    }

    #[TestDox('RG-215 — Réinvestissement de 23,70 € sur 20 actions : un flux, toujours 20 actions (scénario)')]
    public function testRG215Reinvestissement(): void
    {
        $this->achat(20);

        $this->titres([self::titre('Réinvestissement de dividendes', 23.7)]);
        $panneau = $this->panneau();

        self::assertContains(['12/06/2025', 'Réinvestissement de dividendes', '23,70 €'], self::flux($panneau));
        self::assertSame('20', $panneau->filter('#resume .quantite')->text());
    }

    #[TestDox('RG-217 — Scission corrigée : trois flux, total perçu augmenté de 3,45 € (scénario)')]
    public function testRG217ScissionCorrigee(): void
    {
        $this->titres([
            self::titre('Scission ou distribution de BSA', 3.2, '03/03/2025'),
            self::titre('Scission ou distribution de BSA - Contre-passation', -3.2, '03/03/2025'),
            self::titre('Scission ou distribution de BSA', 3.45, '03/03/2025'),
        ]);
        $panneau = $this->panneau();

        self::assertCount(3, self::flux($panneau));
        self::assertSame('3,45 €', $panneau->filter('#ligne-percu .valeur')->text());
    }

    #[TestDox('RG-217 — Scission au montant 0 : importée sans montant, aucun flux (scénario)')]
    public function testRG217ScissionSansPartEnArgent(): void
    {
        $this->titres([self::titre('Scission ou distribution de BSA', 0)]);

        self::assertNull($this->operations(self::ALPHA)[0]->montantEur());
        self::assertSame([], self::flux($this->panneau()));
    }

    #[TestDox('RG-215 / RG-216 — Chaque type d\'événement est enregistré sous son code, avec ou sans montant')]
    public function testRG216EnregistrementDeChaqueType(): void
    {
        $this->titres(array_map(static fn (string $e): array => self::titre($e, 1.5), self::EVENEMENTS));

        $enregistres = array_map(static fn (Operation $o): array => [$o->type->libelle(), $o->montantEur()?->value], $this->operations(self::ALPHA));

        self::assertCount(12, $enregistres);
        self::assertContains(['Scission ou distribution de BSA - Contre-passation', '1.50'], $enregistres);
    }

    #[TestDox('RG-21 — Événement « Coupon » à la ligne 5 : fichier refusé avec le message exact (scénario)')]
    public function testRG21EvenementInconnu(): void
    {
        $crawler = $this->titres([self::titre('Fusion', 0), self::titre('Change', 0), self::titre('Place boursière', 0), self::titre('Coupon', 1)]);

        self::assertContains('Import refusé : ligne 5 du fichier, événement « Coupon » inconnu. Aucune opération n\'a été importée.', self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-04 / RG-134 — Réimport de tous les événements : tous ignorés, listés sous leur libellé, montant vide s\'il n\'y en a pas')]
    public function testRG04ReimportIgnore(): void
    {
        $lignes = [...array_map(static fn (string $e): array => self::titre($e, 5), self::EVENEMENTS), self::titre('Fusion', 0)];
        $this->titres($lignes);

        $crawler = $this->titres($lignes);

        self::assertSame(['0 opération(s) importée(s), 13 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame(13, $this->entityManager()->getRepository(OperationIgnoree::class)->count([]));
        $panneau = $this->client->request('GET', '/imports/'.$this->dernierImport()->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        $ignorees = $panneau->filter('#ignorees tr.element')->each(static fn (Crawler $tr): array => [$tr->filter('td.type')->text(), $tr->filter('td.quantite')->text(), $tr->filter('td.montant')->text()]);
        self::assertContains(['Remboursement de capital', '', '5,00 €'], $ignorees);
        self::assertContains(['Fusion', '', ''], $ignorees);
    }

    #[TestDox('RG-04 — Nom différent, montant différent ou opposé : importé ; sans montant à 0 puis « - » : ignoré')]
    public function testRG04ReconnaissanceDesEvenements(): void
    {
        $this->titres([self::titre('Dividende en espèces', 100.8), self::titre('Fusion', 0)]);

        $crawler = $this->titres([
            self::titre('Dividende en espèces', 100.8),
            self::titre('Fusion', '-'),
            // Le même versement, retouché à la main sous un autre nom : non reconnu.
            self::titre('Dividende optionnel', 100.8),
            self::titre('Dividende en espèces', -100.8),
            self::titre('Change', 0),
        ]);

        self::assertSame(['3 opération(s) importée(s), 2 déjà présente(s) ignorée(s).'], self::messages($crawler));
    }

    #[TestDox('RG-04 / RG-95 — Événement exclu puis réimporté : ignoré, il reste exclu')]
    public function testRG04EvenementExclu(): void
    {
        $this->titres([self::titre('Remboursement de capital', 50)]);
        static::getContainer()->get(OperationRepository::class)->definirExclusion($this->operations(self::ALPHA)[0], true);
        $this->entityManager()->clear();

        $crawler = $this->titres([self::titre('Remboursement de capital', 50)]);

        self::assertSame(['0 opération(s) importée(s), 1 déjà présente(s) ignorée(s).'], self::messages($crawler));
        $this->entityManager()->clear();
        self::assertTrue($this->operations(self::ALPHA)[0]->exclueDuCalcul);
    }

    #[TestDox('RG-05 / RG-33 — Événement seul sur un ISIN : ligne « Soldée », quantité 0, supprimée avec son import')]
    public function testRG05LigneCreeeParUnEvenement(): void
    {
        $crawler = $this->titres([self::titre('Fusion', 0)]);

        self::assertSame('Soldée', self::cellule($crawler, self::ALPHA, 'statut'));
        self::assertSame('0', $this->panneau()->filter('#resume .quantite')->text());

        $this->supprimerImport($this->dernierImport());

        self::assertSame(0, $this->entityManager()->getRepository(Ligne::class)->count([]));
    }

    #[TestDox('RG-218 — Titre radié après la vente : la ligne s\'affiche toujours « Alpha » (scénario)')]
    public function testRG218TitreRadie(): void
    {
        $this->importer(Classeur::operations([
            Classeur::operation('1', '10/01/2024', 'Alpha', 'ALP:xpar', self::ALPHA, 'EUR', 'Vendre', -1, '10.00 EUR', 10),
        ]));

        $crawler = $this->titres([self::titre('Fusion', 0, nom: '*Delisted Alpha')]);

        self::assertSame(['Alpha', 'ALP:xpar'], $this->etat());
        self::assertSame('Alpha', $crawler->filter('tr.ligne td.instrument a')->text());
    }

    #[TestDox('RG-218 / RG-04 — Ligne créée avec un nom annoté : remplacé par un nom sans « * » plus ancien, puis par une opération ignorée')]
    public function testRG218NomAnnoteRemplace(): void
    {
        $this->titres([self::titre('Fusion', 0, nom: '*Delisted Alpha', symbole: '')]);
        $this->titres([self::titre('Change', 0, nom: '**See Alpha', symbole: '')]);
        self::assertSame(['**See Alpha', null], $this->etat(), 'RG-05 entre deux noms annotés de même date.');

        $this->titres([self::titre('Dividende en espèces', 1, '02/01/2020', 'Alpha', '')]);
        self::assertSame(['Alpha', null], $this->etat());

        $this->titres([self::titre('Change', 0, nom: '**See Alpha')]);
        self::assertSame(['Alpha', null], $this->etat(), 'Le symbole absent n\'est pas complété par un nom annoté.');
    }

    #[TestDox('RG-218 / RG-04 — Opération ignorée au nom sans « * » : remplace le nom annoté')]
    public function testRG218OperationIgnoree(): void
    {
        $this->titres([self::titre('Fusion', 0, nom: '*Delisted Alpha')]);

        $crawler = $this->titres([self::titre('Fusion', 0, nom: 'Alpha')]);

        self::assertSame(['0 opération(s) importée(s), 1 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame(['Alpha', 'ALP:xpar'], $this->etat());
    }

    #[TestDox('RG-218 / RG-36 — Après une suppression, des noms annotés ne remplacent pas « Alpha » ; le remplacement reste attendu')]
    public function testRG218RemplacementResteAttendu(): void
    {
        $this->titres([self::titre('Dividende en espèces', 1, nom: 'Alpha X')]);
        $this->titres([self::titre('Dividende en espèces', 2, nom: 'Alpha Y')]);
        $this->supprimerImport($this->dernierImport());

        $this->titres([self::titre('Fusion', 0, nom: '*Delisted Alpha', symbole: 'DEL:xpar')]);
        self::assertSame(['Alpha Y', 'ALP:xpar'], $this->etat());

        $this->titres([self::titre('Dividende en espèces', 3, '02/01/2020', 'Alpha')]);
        self::assertSame(['Alpha', 'ALP:xpar'], $this->etat());
    }

    #[TestDox('RG-218 / RG-36 — Après une suppression, un nom annoté est remplacé par le nom annoté le plus récent de l\'import')]
    public function testRG218RemplacementDUnNomAnnote(): void
    {
        $this->titres([self::titre('Fusion', 0, nom: '*Delisted Alpha')]);
        $this->titres([self::titre('Change', 0, '13/06/2025', '*Delisted Alpha Y')]);
        $this->supprimerImport($this->dernierImport());

        $this->titres([
            self::titre('Change', 0, '02/01/2020', '**See Alpha 2020', 'S20:xpar'),
            self::titre('Change', 0, '02/01/2019', '**See Alpha 2019', 'S19:xpar'),
        ]);

        self::assertSame(['**See Alpha 2020', 'S20:xpar'], $this->etat());
        self::assertFalse($this->ligne(self::ALPHA)->instrumentARemplacer());
    }

    /**
     * @param list<list<mixed>> $lignes
     */
    private function titres(array $lignes): Crawler
    {
        $crawler = $this->importer(Classeur::titres($lignes));
        $this->entityManager()->clear();

        return $crawler;
    }

    private function achat(int $quantite): void
    {
        $this->importer(Classeur::operations([
            Classeur::operation('1', '02/01/2025', 'Alpha', 'ALP:xpar', self::ALPHA, 'EUR', 'Acheter', $quantite, '5.00 EUR', -5 * $quantite),
        ]));
    }

    private function panneau(): Crawler
    {
        $crawler = $this->client->request('GET', '/ligne/'.$this->ligne(self::ALPHA)->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    /**
     * @return array{string, ?string}
     */
    private function etat(): array
    {
        $this->entityManager()->clear();
        $ligne = $this->ligne(self::ALPHA);

        return [$ligne->instrument, $ligne->symbole];
    }

    /**
     * @return list<list<string>>
     */
    private static function flux(Crawler $crawler): array
    {
        return $crawler->filter('#flux tr.flux')->each(static fn (Crawler $tr): array => [$tr->filter('td.date')->text(), $tr->filter('td.libelle')->text(), $tr->filter('td.montant')->text()]);
    }

    /**
     * @return list<mixed>
     */
    private static function titre(string $evenement, float|int|string $montant, string $date = '12/06/2025', string $nom = 'Alpha', string $symbole = 'ALP:xpar'): array
    {
        return Classeur::titre($date, $nom, $symbole, self::ALPHA, $evenement, $montant);
    }
}
