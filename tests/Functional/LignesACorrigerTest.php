<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Message des lignes à corriger sur la liste des lignes (RG-245 à RG-250, RG-76), sur des données fictives. L'ouverture du panneau, le dépliage et la
 * sélection clavier sont vérifiés dans Chrome (tests/Navigateur/LignesACorrigerTest.php).
 */
final class LignesACorrigerTest extends TestEffets
{
    private const string UNE_LIGNE = '1 ligne demande votre intervention. Ses chiffres et ceux du portefeuille peuvent être inexacts ou absents.';
    private const string DEUX_LIGNES = '2 lignes demandent votre intervention. Leurs chiffres et ceux du portefeuille peuvent être inexacts ou absents.';

    #[TestDox('RG-245 — Aucune ligne concernée : ni message, ni texte, ni bloc vide')]
    public function testRG245AucuneLigneConcernee(): void
    {
        $this->alpha();

        $liste = $this->liste();

        self::assertCount(0, $liste->filter('#lignes-a-corriger'));
        self::assertStringNotContainsString('intervention', $liste->filter('#page-liste')->text());
        self::assertSame('periode-calcul', $liste->filter('#page-liste > .titre-page + *')->attr('id'));
    }

    #[TestDox('RG-245 / RG-08 — Aucune ligne importée : seul le message de RG-08')]
    public function testRG245AucuneLigneImportee(): void
    {
        $liste = $this->liste();

        self::assertCount(1, $liste->filter('#aucune-ligne'));
        self::assertCount(0, $liste->filter('#lignes-a-corriger, #chiffres-cles'));
    }

    #[TestDox('RG-245 / RG-246 — Deux lignes concernées : la phrase au pluriel, au-dessus des chiffres clés (scénario)')]
    public function testRG245DeuxLignes(): void
    {
        $this->evenement($this->alpha(), '2025-03-03');
        $nvidia = $this->creer('NVIDIA Corp.', self::NV, '5');
        $this->ajouter($nvidia, F::division($this->ligne(self::NV), '2024-06-10', null, self::nouvelImport()));

        $liste = $this->liste();

        self::assertSame('lignes-a-corriger', $liste->filter('#page-liste > .titre-page + *')->attr('id'));
        self::assertSame('periode-calcul', $liste->filter('#lignes-a-corriger + *')->attr('id'));
        self::assertSame(self::DEUX_LIGNES, $liste->filter('#lignes-a-corriger p')->text());
        self::assertSame(['Alpha : 1 événement de titres non pris en compte', 'NVIDIA Corp. : division à renseigner'], self::entrees($liste));
    }

    #[TestDox('RG-245 / RG-246 — Ligne avec deux motifs : comptée une fois, au singulier (scénario)')]
    public function testRG245LigneADeuxMotifs(): void
    {
        $alpha = $this->sansCours('Alpha', self::ALPHA);
        $this->evenement($alpha, '2025-03-03');

        $liste = $this->liste();

        self::assertSame(self::UNE_LIGNE, $liste->filter('#lignes-a-corriger p')->text());
        self::assertSame(['Alpha : 1 événement de titres non pris en compte ; aucun cours connu'], self::entrees($liste));
    }

    #[TestDox('RG-246 — Opération exclue : la ligne ne figure pas dans le message (scénario)')]
    public function testRG246OperationExclue(): void
    {
        $sanofi = $this->creer('Sanofi', self::ALPHA, '10');
        $this->ajouter($sanofi, F::exclue(F::dividende($this->ligne(self::ALPHA), '2022-02-02', '30', self::nouvelImport())));

        self::assertCount(0, $this->liste()->filter('#lignes-a-corriger'));
    }

    #[TestDox('RG-247 — Achat jamais importé : « plus d\'actions vendues que détenues », la ligne reste « Soldée » (scénario)')]
    public function testRG247AchatJamaisImporte(): void
    {
        $alpha = $this->creer('Alpha', self::ALPHA);
        $this->ajouter($alpha, F::vente($this->ligne(self::ALPHA), '2025-09-01', '600', '720', self::nouvelImport()));

        $liste = $this->liste();

        self::assertSame(['Alpha : plus d\'actions vendues que détenues'], self::entrees($liste));
        self::assertSame('Soldée', self::cellule($liste, self::ALPHA, 'statut'));
    }

    #[TestDox('RG-246 / RG-63 — Premier import, aucun cours : chaque ligne détenue a son motif, en plus de la mention sous le titre')]
    public function testRG246PremierImport(): void
    {
        $this->sansCours('Alpha', self::ALPHA);
        $this->sansCours('Beta', self::BETA);

        $liste = $this->liste();

        self::assertSame(['Alpha : aucun cours connu', 'Beta : aucun cours connu'], self::entrees($liste));
        self::assertSame('Aucun cours connu. Actualisez les cours.', $liste->filter('#derniers-cours')->text());
    }

    #[TestDox('RG-246 / RG-104 — CW8 non calculable faute de cours du CW8 : pas de motif')]
    public function testRG246SansCoursDuCw8(): void
    {
        $this->creer('Alpha', self::ALPHA, '10', '2008-01-07');
        $this->conserverCoursCw8(['2020-01-06' => '100', '2026-12-01' => '120']);

        $liste = $this->liste();

        self::assertSame('CW8 à flux identiques — Cours du CW8 inconnu au 07/01/2008', $liste->filter('#chiffre-cw8')->text());
        self::assertCount(0, $liste->filter('#lignes-a-corriger'));
    }

    #[TestDox('RG-245 / RG-78 — « Actualiser les cours » : le message de l\'action est à sa place, le message des lignes à corriger est à jour')]
    public function testRG245CoursActualises(): void
    {
        $this->sansCours('Alpha', self::ALPHA);
        CoursEnMemoire::definir(self::ALPHA, '12', 'EUR', '2026-12-01');
        self::assertSame(['Alpha : aucun cours connu'], self::entrees($this->liste()));

        $liste = $this->actualiserLesCours();

        self::assertNotSame([], self::messages($liste));
        self::assertStringStartsWith('Cours actualisés', self::messages($liste)[0]);
        self::assertCount(0, $liste->filter('#lignes-a-corriger'));
    }

    #[TestDox('RG-245 / RG-81 — Panneau ouvert par son adresse : le message reste derrière, avec la liste')]
    public function testRG245PanneauOuvertParSonAdresse(): void
    {
        $alpha = $this->sansCours('Alpha', self::ALPHA);

        $page = $this->liste('/ligne/'.$alpha->getId());

        self::assertCount(1, $page->filter('dialog #panneau'));
        self::assertSame(['Alpha : aucun cours connu'], self::entrees($page));
    }

    /**
     * @param array<string, string> $parametres
     */
    #[TestDox('RG-245 / RG-76 — Recherche, même sans résultat, ou tri : message inchangé ; la ligne écartée par la recherche y reste (scénario)')]
    #[DataProvider('adresses')]
    public function testRG76MessagePendantUneRecherche(array $parametres): void
    {
        $this->sansCours('Alpha', self::ALPHA);
        $this->creer('Sanofi', self::BETA, '10');
        $sans = $this->liste()->filter('#lignes-a-corriger p, #lignes-a-corriger li')->each(static fn (Crawler $e): string => $e->text());

        $avec = $this->client->request('GET', '/', $parametres);

        self::assertSame($sans, $avec->filter('#lignes-a-corriger p, #lignes-a-corriger li')->each(static fn (Crawler $e): string => $e->text()));
        self::assertSame(['Alpha : aucun cours connu'], self::entrees($avec));
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function adresses(): iterable
    {
        yield 'recherche « sanofi »' => [['q' => 'sanofi']];
        yield 'recherche sans résultat' => [['q' => 'airbus']];
        yield 'tri' => [['tri' => 'gain.desc']];
    }

    #[TestDox('RG-245 — La liste affichée après une exclusion, un ratio enregistré, un import et une suppression d\'import est à jour')]
    public function testRG245MiseAJour(): void
    {
        $alpha = $this->creer('Alpha', self::ALPHA, '10');
        $this->ajouter($alpha, F::vente($this->ligne(self::ALPHA), '2025-09-01', '12', '150', self::nouvelImport()));
        self::assertSame(['Alpha : plus d\'actions vendues que détenues'], self::entrees($this->liste()));

        $this->cliquer($this->panneau($alpha), 'Exclure : Vente du 01/09/2025');
        self::assertCount(0, $this->liste()->filter('#lignes-a-corriger'), 'Après exclusion.');

        $division = $this->ajouter($alpha, F::division($this->ligne(self::ALPHA), '2024-06-10', null, self::nouvelImport()));
        self::assertSame(['Alpha : division à renseigner'], self::entrees($this->liste()));
        $boite = $this->client->request('GET', \sprintf('/ligne/%d/division/%d', $alpha->getId(), $division->getId()));
        $this->client->submit($boite->selectButton('Enregistrer')->form(['ratio_'.$division->getId().'[ratio]' => '2']));
        $this->suivre();
        self::assertCount(0, $this->liste()->filter('#lignes-a-corriger'), 'Après le ratio (scénario « Dernière ligne corrigée »).');

        $apres = $this->importer(Classeur::operations([Classeur::operation('5001', '02/06/2025', 'Gamma', 'GAM:xpar', self::GAMMA, 'EUR', 'Vendre', -5, '10.00 EUR', 50)]));
        self::assertSame(['Gamma : plus d\'actions vendues que détenues'], self::entrees($apres), 'Après import.');

        $this->supprimerImport($this->dernierImport());
        self::assertCount(0, $this->liste()->filter('#lignes-a-corriger'), 'Après suppression de l\'import.');
    }

    #[TestDox('RG-248 / RG-82 — Sans panneau : le nom est un lien vers la page de secours, avec tri et recherche, aux identifiants uniques')]
    public function testRG248PageDeSecours(): void
    {
        $alpha = $this->sansCours('Alpha', self::ALPHA);

        $liste = $this->liste('/?q=alpha&tri=gain.desc');
        $lien = $liste->filter('#lignes-a-corriger a');

        self::assertSame('/ligne/'.$alpha->getId().'?tri=gain.desc&q=alpha', $lien->attr('href'));
        self::assertSame((string) $alpha->getId(), $lien->attr('data-panneau-id'));
        self::assertNotNull($lien->attr('data-panneau-lien'));
        $secours = $this->client->click($lien->link());
        self::assertCount(1, $secours->filter('#panneau'));
        $ids = $secours->filter('[id]')->each(static fn (Crawler $e): string => $e->attr('id') ?? '');
        self::assertSame($ids, array_values(array_unique($ids)));
    }

    #[TestDox('RG-248 / RG-37 — Ligne supprimée entre-temps : la liste et son message de ligne disparue')]
    public function testRG248LigneSupprimee(): void
    {
        $this->sansCours('Alpha', self::ALPHA);
        $href = $this->liste()->filter('#lignes-a-corriger a')->attr('href') ?? '';
        $this->supprimerImport($this->dernierImport());

        $this->client->request('GET', $href, server: ['HTTP_TURBO_FRAME' => 'panneau']);

        self::assertResponseRedirects('/');
        self::assertSame(['Cette ligne n\'existe plus. Consultez la liste des lignes.'], self::messages($this->suivre()));
    }

    #[TestDox('RG-250 — 5 lignes : toutes, sans bouton ; 6 : « Afficher l\'autre ligne » ; 7 et 12 : « Afficher les <k> autres lignes » ; toutes sont dans la page')]
    #[DataProvider('nombresDeLignes')]
    public function testRG250Bouton(int $nombre, ?string $bouton): void
    {
        for ($i = 1; $i <= $nombre; ++$i) {
            $this->sansCours(\sprintf('Action %02d', $i), \sprintf('FR%010d', 100 + $i));
        }

        $liste = $this->liste();

        self::assertStringStartsWith($nombre.' lignes demandent votre intervention.', $liste->filter('#lignes-a-corriger p')->text());
        self::assertSame($bouton, $liste->filter('#lignes-a-corriger button')->each(static fn (Crawler $b): string => $b->text())[0] ?? null);
        // Sans JavaScript, rien n'est retiré de la page : les lignes et leurs liens y sont, sans attribut « hidden ».
        self::assertCount($nombre, $liste->filter('#lignes-a-corriger li a[href]'));
        self::assertCount(0, $liste->filter('#lignes-a-corriger [hidden]'));
    }

    /**
     * @return iterable<string, array{int, ?string}>
     */
    public static function nombresDeLignes(): iterable
    {
        yield '5 lignes' => [5, null];
        yield '6 lignes' => [6, 'Afficher l\'autre ligne'];
        yield '7 lignes' => [7, 'Afficher les 2 autres lignes'];
        yield '12 lignes (scénario)' => [12, 'Afficher les 7 autres lignes'];
    }

    #[TestDox('RG-250 — Lignes détenues avant les soldées, puis par nom d\'instrument')]
    public function testRG250Ordre(): void
    {
        $soldee = $this->creer('Alpha', self::ALPHA);
        $this->ajouter($soldee, F::vente($this->ligne(self::ALPHA), '2025-09-01', '1', '10', self::nouvelImport()));
        $this->sansCours('Zeta', self::BETA);
        $this->sansCours('Beta', self::GAMMA);

        self::assertSame(
            ['Beta : aucun cours connu', 'Zeta : aucun cours connu', 'Alpha : plus d\'actions vendues que détenues'],
            self::entrees($this->liste()),
        );
    }

    /**
     * Ligne détenue dont aucun cours n'est connu.
     */
    private function sansCours(string $instrument, string $isin): Ligne
    {
        $ligne = F::ligne($instrument, $isin);

        return $this->enregistrer($ligne, [F::achat($ligne, '2025-01-02', '10', '-100', self::nouvelImport())]);
    }

    /**
     * @return list<string>
     */
    private static function entrees(Crawler $liste): array
    {
        return self::textes($liste, '#lignes-a-corriger li');
    }
}
