<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\EffetTitres;
use App\Entity\Import;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Suppression d'un import : effets, marques « traité » et rattachements qui partent avec lui ; données fictives.
 */
final class SuppressionImportEffetsTest extends TestEffets
{
    #[TestDox('RG-240 / RG-31 — Import portant une fusion rattachée : « 1 effet(s)… », les deux lignes sont de nouveau séparées (scénario)')]
    public function testRG240ImportDeLaFusion(): void
    {
        $alpha = $this->alpha('600');
        $nv = $this->creer('Alpha NV', self::NV, '10', '2024-01-02');
        $fusion = self::nouvelImport();
        $this->evenement($alpha, '2023-06-12', TypeOperation::Fusion, import: $fusion);
        $this->valider($this->boite($alpha, 'Saisir l\'effet : Fusion du 12/06/2023'), ['nombre' => '600', 'titre' => (string) $nv->getId()]);

        $this->supprimerEnAnnoncant($fusion, 1);

        self::assertSame(['Alpha', 'Alpha NV'], self::textes($this->liste(), '#lignes tr.ligne .instrument a'));
        self::assertSame('600', self::quantite($this->panneau($alpha)));
        self::assertSame('10', self::quantite($this->panneau($nv)));
        self::assertSame([], $this->saisies());
    }

    #[TestDox('RG-240 — Import de l\'événement : marque « traité » et effet comptés chacun une fois, puis partis ; réimport : l\'événement est à saisir de nouveau')]
    public function testRG240MarqueEtEffet(): void
    {
        $alpha = $this->alpha();
        $titres = self::nouvelImport();
        $this->evenement($alpha, '2022-02-02', TypeOperation::PlaceBoursiere, import: $titres);
        $this->evenement($alpha, '2025-03-03', import: $titres);
        $this->cliquer($this->panneau($alpha), 'Marquer comme traité : Place boursière du 02/02/2022');
        $this->valider($this->boite($alpha, 'Saisir l\'effet : Regroupement d\'actions du 03/03/2025'), ['nombre' => '100']);

        $this->supprimerEnAnnoncant($titres, 2);

        self::assertSame([], $this->saisies());
        self::assertSame('1 000', self::quantite($this->panneau($alpha)));
        $this->import = self::nouvelImport();
        $this->evenement($alpha, '2025-03-03');
        self::assertCount(1, $this->panneau($alpha)->filter('#avertissement-titres'));
        self::assertSame(['Saisir l\'effet', 'Marquer comme traité', 'Exclure'], self::boutons($this->panneau($alpha), 'Regroupement'));
    }

    #[TestDox('RG-240 — Tout le nouveau titre dans l\'import : sa ligne est supprimée, l\'ancien titre redevient une ligne, son événement de nouveau en attente')]
    public function testRG240NouveauTitreSupprime(): void
    {
        $alpha = $this->alpha('600');
        $autre = self::nouvelImport();
        $nv = $this->creer('Alpha NV', self::NV, '10', '2024-01-02', import: $autre);
        $this->evenement($alpha, '2023-06-12', TypeOperation::Fusion);
        $this->valider($this->boite($alpha, 'Saisir l\'effet : Fusion du 12/06/2023'), ['nombre' => '600', 'titre' => (string) $nv->getId()]);

        $this->supprimerEnAnnoncant($autre, 1);

        $liste = $this->liste();
        self::assertSame(['Alpha'], self::textes($liste, '#lignes tr.ligne .instrument a'));
        self::assertSame(['1 événement de titres non pris en compte'], self::textes($liste, '#lignes .evenements-titres'));
    }

    #[TestDox('RG-240 — Événement dans l\'import, opérations de l\'ancien titre dans un autre : l\'ancien titre redevient une ligne')]
    public function testRG240AncienTitreRedevientUneLigne(): void
    {
        $alpha = $this->alpha('600');
        $nv = $this->creer('Alpha NV', self::NV, '10', '2024-01-02');
        $autre = self::nouvelImport();
        $this->evenement($alpha, '2023-06-12', TypeOperation::Change, import: $autre);
        $this->valider($this->boite($alpha, 'Saisir l\'effet : Change du 12/06/2023'), ['nombre' => '600', 'titre' => (string) $nv->getId()]);

        $this->supprimerEnAnnoncant($autre, 1);

        self::assertCount(2, $this->liste()->filter('#lignes tr.ligne'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function maillons(): iterable
    {
        yield 'RG-240 — maillon intermédiaire' => ['B'];
        yield 'RG-240 — premier titre' => ['A'];
        yield 'RG-240 — dernier titre' => ['C'];
    }

    #[DataProvider('maillons')]
    #[TestDox('RG-240 — Chaîne A vers B vers C, un titre entièrement dans l\'import : ses rattachements partent, chacun compté une fois')]
    public function testRG240Chaine(string $maillon): void
    {
        $import = self::nouvelImport();
        $a = $this->creer('Alpha', self::ALPHA, '100', import: 'A' === $maillon ? $import : $this->import);
        $b = $this->creer('Beta', self::BETA, '10', import: 'B' === $maillon ? $import : $this->import);
        $c = $this->creer('Gamma', self::GAMMA, '1', import: 'C' === $maillon ? $import : $this->import);
        $this->rattacher($a, $b, '2022-01-03', '100', '50');
        $this->rattacher($b, $c, '2023-01-03', '60', '30');
        $attendu = 'B' === $maillon ? 2 : 1;

        $this->supprimerEnAnnoncant($import, $attendu);

        self::assertCount(2 - $attendu, $this->saisies());
        self::assertCount('B' === $maillon ? 2 : 1, $this->liste()->filter('#lignes tr.ligne'));
    }

    #[TestDox('RG-240 / RG-231 — Rattachement sans événement, les deux titres gardent des opérations : conservé, signalé si la quantité d\'avant a changé')]
    public function testRG240RattachementConserve(): void
    {
        $alpha = $this->alpha('600');
        $nv = $this->creer('Alpha NV', self::NV, '10', '2024-01-02');
        $autre = self::nouvelImport();
        $this->ajouter($alpha, F::achat($this->ligne(self::ALPHA), '2022-01-03', '100', '-100', $autre));
        $this->rattacher($alpha, $nv, '2023-06-12', '700', '700');

        $this->supprimerEnAnnoncant($autre, 0);

        self::assertCount(1, $this->saisies());
        self::assertCount(1, $this->panneau($nv)->filter('p.saisie-a-verifier'));
    }

    #[TestDox('RG-31 — Aucun effet concerné : « 0 effet(s) d\'événement de titres saisi(s) », même si d\'autres effets existent')]
    public function testRG31AucunEffet(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');
        $this->valider($this->boite($alpha, 'Saisir l\'effet : Regroupement d\'actions du 03/03/2025'), ['nombre' => '100']);
        $autre = self::nouvelImport();
        $this->creer('Beta', self::BETA, '1', import: $autre);

        $this->supprimerEnAnnoncant($autre, 0);

        self::assertCount(1, $this->saisies());
    }

    #[TestDox('RG-32 — Suppression puis réimport du seul fichier : mêmes messages qu\'avant, avec un effet saisi entre-temps')]
    public function testRG32SuppressionPuisReimport(): void
    {
        $fichier = Classeur::operations([Classeur::operation('1', '05/01/2021', 'Alpha', 'FIC:xpar', self::ALPHA, 'EUR', 'Acheter', 600, '10.00 EUR', -6000)]);
        $this->importer($fichier);
        $alpha = $this->ligne(self::ALPHA);
        $nv = $this->creer('Alpha NV', self::NV, '10', '2024-01-02');
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');
        $operations = $this->entityManager()->getRepository(Operation::class)->findBy(['ligne' => $this->ligne(self::ALPHA)]);
        $import = $operations[0]->import;

        $this->supprimerEnAnnoncant($import, 1);
        $this->importer($fichier);

        self::assertContains('1 opération(s) importée(s), 0 déjà présente(s) ignorée(s).', self::messages($this->client->getCrawler()));
        self::assertSame(0, $this->entityManager()->getRepository(EffetTitres::class)->count([]));
    }

    #[TestDox('RG-216 — Regroupement importé d\'une ligne détenue : toujours 1 000 actions tant qu\'aucun effet n\'est saisi (scénario)')]
    public function testRG216Regroupement(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');

        self::assertSame('1 000 actions', self::cellule($this->liste(), self::ALPHA, 'statut'));
    }

    private function supprimerEnAnnoncant(Import $import, int $effets): void
    {
        $confirmation = $this->client->request('GET', '/imports/'.$import->getId().'/suppression');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString(\sprintf(' %d effet(s) d\'événement de titres saisi(s) et ', $effets), $confirmation->filter('#confirmation')->text());
        $avant = $this->entityManager()->getRepository(EffetTitres::class)->count([]) + $this->marques();
        $this->client->submit($confirmation->selectButton('Confirmer la suppression')->form());
        $this->suivre();
        $this->entityManager()->clear();
        self::assertSame($effets, $avant - $this->entityManager()->getRepository(EffetTitres::class)->count([]) - $this->marques(), 'Le nombre annoncé est celui qui disparaît.');
    }

    private function marques(): int
    {
        $nombre = $this->entityManager()->getConnection()->fetchOne('SELECT COUNT(*) FROM operation WHERE evenement_traite');

        return is_numeric($nombre) ? (int) $nombre : throw new \UnexpectedValueException('Nombre illisible.');
    }
}
