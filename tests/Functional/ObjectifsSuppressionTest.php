<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Portefeuille\EcritureOperations;
use App\Portefeuille\Portefeuille;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Lock\LockFactory;

/**
 * Objectifs et coche « N/A » supprimés quand la ligne n'est plus détenue (RG-153), après chacune des actions qui écrivent les opérations :
 * import, suppression d'import, exclusion et réintégration, ratio de division. Aucun test n'ouvre la page « Objectifs de cours » avant la fin.
 */
final class ObjectifsSuppressionTest extends TestObjectifs
{
    private const string IMPORTEE = '1 opération(s) importée(s), 0 déjà présente(s) ignorée(s).';

    // Import

    #[TestDox('RG-153 — Import d\'une vente de toutes les actions : objectifs et coche supprimés, sans message ; un rachat importé ensuite : ligne sans objectif (CA : Ligne soldée puis de nouveau détenue)')]
    public function testRG153ImportDUneVenteTotale(): void
    {
        $this->importer($this->classeur([$this->achat('2001', '05/01/2026', 5)]));
        $this->objectifs($this->ligne(self::LVMH), '90', '120', '150', true);

        $apresVente = $this->importer($this->classeur([$this->vente('2002', '05/02/2026', 5)]));

        self::assertSame([self::IMPORTEE], self::messages($apresVente));
        self::assertNull($this->enBase(self::LVMH));
        self::assertSame('Soldée', $apresVente->filter('tr.ligne[data-isin="'.self::LVMH.'"] .statut')->text());

        $this->importer($this->classeur([$this->achat('2003', '05/03/2026', 2)]));

        self::assertNull($this->enBase(self::LVMH));
        $page = $this->ouvrir();
        self::assertSame('', self::champ($page, self::LVMH, 'central'));
        self::assertCount(0, $page->filter('tr.non-applicable'));
        self::assertSame([], self::messages($page));
    }

    #[TestDox('RG-153 — Vente partielle : objectifs conservés')]
    public function testRG153VentePartielle(): void
    {
        $this->importer($this->classeur([$this->achat('2001', '05/01/2026', 5)]));
        $this->objectifs($this->ligne(self::LVMH), '90', '120', '150');

        $this->importer($this->classeur([$this->vente('2002', '05/02/2026', 3)]));

        self::assertSame(['bas' => '90.0000', 'central' => '120.0000', 'haut' => '150.0000', 'na' => false], $this->enBase(self::LVMH));
    }

    #[TestDox('RG-153 — Fichier importé avec une vente totale puis un rachat : statut apprécié une fois l\'action terminée, la ligne reste détenue, objectifs conservés')]
    public function testRG153VenteTotalePuisRachatDansLeMemeFichier(): void
    {
        $this->importer($this->classeur([$this->achat('2001', '05/01/2026', 5)]));
        $this->objectifs($this->ligne(self::LVMH), '90', '120', '150');

        $this->importer($this->classeur([$this->vente('2002', '05/02/2026', 5), $this->achat('2003', '05/03/2026', 3)]));

        self::assertSame(['bas' => '90.0000', 'central' => '120.0000', 'haut' => '150.0000', 'na' => false], $this->enBase(self::LVMH));
    }

    #[TestDox('RG-153 — Import d\'une autre ligne : les objectifs d\'une ligne détenue sans valeur actuelle (aucun cours) restent')]
    public function testRG153LigneDetenueSansCours(): void
    {
        $this->importer($this->classeur([$this->achat('2001', '05/01/2026', 5)]));
        $this->objectifs($this->ligne(self::LVMH), '90', '120', '150');

        $this->importer(Classeur::operations([Classeur::operation('3001', '05/01/2026', 'NVIDIA Corp.', 'NVDA:xnas', self::NVIDIA, 'USD', 'Acheter', 1, '10.00 USD', -9)]));

        self::assertNotNull($this->enBase(self::LVMH));
    }

    #[TestDox('RG-153 — Changement de nom ou de symbole par un import plus récent : objectifs conservés')]
    public function testRG153ChangementDeNom(): void
    {
        $this->importer($this->classeur([$this->achat('2001', '05/01/2026', 5)]));
        $this->objectifs($this->ligne(self::LVMH), '90', '120', '150');

        $this->importer(Classeur::operations([Classeur::operation('2002', '06/01/2026', 'LVMH Moët Hennessy', 'MC2:xpar', self::LVMH, 'EUR', 'Acheter', 1, '100.00 EUR', -100)]));

        self::assertSame('LVMH Moët Hennessy', $this->ligne(self::LVMH)->instrument);
        self::assertNotNull($this->enBase(self::LVMH));
    }

    #[TestDox('RG-153 — Division d\'actions importée : objectifs inchangés, l\'utilisateur les corrige lui-même')]
    public function testRG153DivisionImportee(): void
    {
        $this->importer($this->classeur([$this->achat('2001', '05/01/2026', 5)]));
        $this->objectifs($this->ligne(self::LVMH), '90', '120', '150');

        $this->importer(Classeur::titres([Classeur::titre('01/03/2026', 'LVMH', 'MC:xpar', self::LVMH, 'Division d\'actions', 0)]));

        self::assertSame(['bas' => '90.0000', 'central' => '120.0000', 'haut' => '150.0000', 'na' => false], $this->enBase(self::LVMH));
    }

    #[TestDox('RG-153 — Actualisation des cours : objectifs conservés, inchangés')]
    public function testRG153ActualisationDesCours(): void
    {
        $ligne = $this->detenue('LVMH', self::LVMH, '700');
        $this->objectifs($ligne, '90', '120', '150', true);
        CoursEnMemoire::definir(self::LVMH, '710', 'EUR', '2026-12-02');

        $this->actualiserLesCours();

        self::assertSame(['bas' => '90.0000', 'central' => '120.0000', 'haut' => '150.0000', 'na' => true], $this->enBase(self::LVMH));
    }

    // Suppression d'un import

    #[TestDox('RG-153 — Suppression de l\'import d\'une ligne supprimée avec lui (RG-33), puis réimport : ligne sans objectif (CA : Ligne réimportée)')]
    public function testRG153LigneReimportee(): void
    {
        $fichier = $this->classeur([$this->achat('2001', '05/01/2026', 5)]);
        $this->importer($fichier);
        $this->objectifs($this->ligne(self::LVMH), '90', '120', '150', true);

        $this->supprimerImport($this->dernierImport());

        self::assertNull($this->enBase(self::LVMH));
        $this->importer($fichier);
        $page = $this->ouvrir();
        self::assertSame('', self::champ($page, self::LVMH, 'central'));
        self::assertCount(0, $page->filter('tr.non-applicable'));
        self::assertNull($this->enBase(self::LVMH));
    }

    #[TestDox('RG-153 — Suppression d\'un import qui retire les achats d\'une ligne conservée par un autre import et la rend soldée : objectifs supprimés')]
    public function testRG153SuppressionQuiSoldeUneLigneConservee(): void
    {
        $this->importer($this->classeur([$this->vente('2002', '10/01/2026', 5)]));
        $this->importer($this->classeur([$this->achat('2001', '05/01/2026', 10)]));
        $this->objectifs($this->ligne(self::LVMH), '90', '120', '150');
        self::assertSame('5 actions', $this->client->request('GET', '/')->filter('tr.ligne[data-isin="'.self::LVMH.'"] .statut')->text());

        $this->supprimerImport($this->dernierImport());

        self::assertNotNull($this->entityManager()->getRepository(Ligne::class)->findOneBy(['isin' => self::LVMH]));
        self::assertNull($this->enBase(self::LVMH));
    }

    #[TestDox('RG-153 — Suppression de l\'import qui contenait la vente d\'une ligne soldée : ligne de nouveau détenue, sans objectif')]
    public function testRG153SuppressionDeLaVenteDUneLigneSoldee(): void
    {
        $this->importer($this->classeur([$this->achat('2001', '05/01/2026', 5)]));
        $this->importer($this->classeur([$this->vente('2002', '05/02/2026', 5)]));
        self::assertSame(0, $this->nombreDeRangees());

        $this->supprimerImport($this->dernierImport());

        $page = $this->ouvrir();
        self::assertSame([self::LVMH], $page->filter('#objectifs tbody tr')->each(static fn (Crawler $tr): string => (string) $tr->attr('data-isin')));
        self::assertSame('', self::champ($page, self::LVMH, 'central'));
        self::assertSame(0, $this->nombreDeRangees());
    }

    #[TestDox('RG-153 — Suppression d\'un import qui laisse la ligne détenue : objectifs conservés ; la suppression est silencieuse')]
    public function testRG153SuppressionQuiLaisseLaLigneDetenue(): void
    {
        $this->importer($this->classeur([$this->achat('2001', '05/01/2026', 5)]));
        $this->importer($this->classeur([$this->achat('2002', '05/02/2026', 2)]));
        $this->objectifs($this->ligne(self::LVMH), '90', '120', '150');

        $this->supprimerImport($this->dernierImport());

        self::assertNotNull($this->enBase(self::LVMH));
    }

    // Exclusion et réintégration

    #[TestDox('RG-153 — Achat exclu puis réintégré : les objectifs sont supprimés à l\'exclusion, la réintégration ne les restaure pas (CA : Achat exclu puis réintégré)')]
    public function testRG153AchatExcluPuisReintegre(): void
    {
        $ligne = $this->detenue('NVIDIA Corp.', self::NVIDIA, '100', date: '2026-12-01');
        $this->objectifs($ligne, null, '200', null, true);

        $exclue = $this->cliquer($ligne, 'Exclure : Achat du 05/01/2026');

        self::assertSame(['Opération exclue du calcul.'], self::messages($exclue));
        self::assertNull($this->enBase(self::NVIDIA));

        $this->cliquer($this->ligne(self::NVIDIA), 'Réintégrer : Achat du 05/01/2026');

        $page = $this->ouvrir();
        self::assertSame([self::NVIDIA], $page->filter('#objectifs tbody tr')->each(static fn (Crawler $tr): string => (string) $tr->attr('data-isin')));
        self::assertSame('', self::champ($page, self::NVIDIA, 'central'));
        self::assertCount(0, $page->filter('tr.non-applicable'));
        self::assertNull($this->enBase(self::NVIDIA));
    }

    #[TestDox('RG-153 — Réintégration d\'une vente qui solde la ligne : objectifs supprimés')]
    public function testRG153ReintegrationDUneVenteQuiSolde(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH, '100', '2026-12-01');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2026-01-05', '1', '-100', $import), F::exclue(F::vente($ligne, '2026-02-05', '1', '120', $import))]);
        $this->objectifs($ligne, '90', '120', '150');

        $this->cliquer($this->ligne(self::LVMH), 'Réintégrer : Vente du 05/02/2026');

        self::assertNull($this->enBase(self::LVMH));
    }

    #[TestDox('RG-153 — Exclusion d\'une vente (la ligne reste détenue) ou d\'un achat qui laisse de la quantité : objectifs conservés')]
    public function testRG153ExclusionQuiLaisseLaLigneDetenue(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH, '100', '2026-12-01');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2026-01-05', '2', '-200', $import), F::achat($ligne, '2026-02-05', '3', '-300', $import), F::vente($ligne, '2026-03-05', '1', '120', $import)]);
        $this->objectifs($ligne, '90', '120', '150');

        $this->cliquer($this->ligne(self::LVMH), 'Exclure : Vente du 05/03/2026');
        $this->cliquer($this->ligne(self::LVMH), 'Exclure : Achat du 05/02/2026');

        self::assertSame(['bas' => '90.0000', 'central' => '120.0000', 'haut' => '150.0000', 'na' => false], $this->enBase(self::LVMH));
    }

    // Ratio de division

    #[TestDox('RG-153 — Ratio saisi qui fait passer la quantité détenue à 0 (opérations du jour même de la division, RG-09) : objectifs supprimés')]
    public function testRG153RatioSaisi(): void
    {
        [$ligne, $division] = $this->ligneAvecDivision(null, '10', '1');
        $this->objectifs($ligne, '90', '120', '150');

        $this->saisirRatio($ligne, $division, '0,1');

        self::assertNull($this->enBase(self::LVMH));
    }

    #[TestDox('RG-153 — Ratio modifié qui fait passer la quantité détenue à 0 : objectifs supprimés')]
    public function testRG153RatioModifie(): void
    {
        [$ligne, $division] = $this->ligneAvecDivision('2', '10', '1');
        $this->objectifs($ligne, '90', '120', '150', true);

        $this->saisirRatio($ligne, $division, '0,1');

        self::assertNull($this->enBase(self::LVMH));
    }

    #[TestDox('RG-153 — Ratio effacé qui fait passer la quantité détenue en dessous de 0 : objectifs supprimés')]
    public function testRG153RatioEfface(): void
    {
        [$ligne, $division] = $this->ligneAvecDivision('2', '10', '15');
        $this->objectifs($ligne, '90', '120', '150');

        $this->saisirRatio($ligne, $division, '');

        self::assertNull($this->enBase(self::LVMH));
    }

    #[TestDox('RG-153 — Ratio qui laisse la ligne détenue : objectifs conservés')]
    public function testRG153RatioQuiLaisseDetenue(): void
    {
        [$ligne, $division] = $this->ligneAvecDivision(null, '10', '1');
        $this->objectifs($ligne, '90', '120', '150');

        $this->saisirRatio($ligne, $division, '2');

        self::assertSame(['bas' => '90.0000', 'central' => '120.0000', 'haut' => '150.0000', 'na' => false], $this->enBase(self::LVMH));
    }

    // Définition commune de « détenue »

    #[TestDox('RG-153 — Portefeuille::detenues : exclusions (RG-95) et divisions du jour même (RG-09) comme sur les pages ; ligne sans opération non détenue ; opérations relues en base')]
    public function testRG153PortefeuilleDetenues(): void
    {
        $soldee = $this->soldee('Soldée', self::SANOFI);
        $detenue = $this->detenue('LVMH', self::LVMH, '100');
        $excluee = F::ligne('Exclue', self::NVIDIA);
        $import = self::nouvelImport();
        $this->enregistrer($excluee, [F::exclue(F::achat($excluee, '2026-01-05', '1', '-100', $import))]);
        $sansOperation = F::ligne('Vide', self::AIR_LIQUIDE);
        $this->entityManager()->persist($sansOperation);
        $this->entityManager()->flush();
        $ids = array_map(static fn (Ligne $l): int => $l->getId() ?? 0, [$soldee, $detenue, $excluee, $sansOperation]);

        $detenues = static::getContainer()->get(Portefeuille::class)->detenues($ids);

        self::assertSame([$ids[0] => false, $ids[1] => true, $ids[2] => false, $ids[3] => false], $detenues);

        // Relecture fraîche : un UPDATE en base, sans passer par l'ORM, est vu malgré l'opération déjà chargée.
        $this->entityManager()->getConnection()->executeStatement('UPDATE operation SET exclue_du_calcul = true WHERE ligne_id = :id', ['id' => $ids[1]]);
        self::assertFalse(static::getContainer()->get(Portefeuille::class)->detenues([$ids[1]])[$ids[1]]);
    }

    #[TestDox('RG-153 — Écriture en échec : rien n\'est modifié, ni les opérations ni les objectifs, et le verrou est libéré')]
    public function testRG153EcritureEnEchec(): void
    {
        $ligne = $this->detenue('LVMH', self::LVMH, '100');
        $this->objectifs($ligne, '90', '120', '150');
        $ecriture = static::getContainer()->get(EcritureOperations::class);
        $operations = $this->entityManager()->getConnection();

        try {
            $ecriture->executer(static function () use ($operations): never {
                $operations->executeStatement('DELETE FROM operation');
                throw new \RuntimeException('Incident simulé.');
            });
        } catch (\RuntimeException $e) {
            $incident = $e;
        }

        self::assertSame('Incident simulé.', $incident->getMessage());
        self::assertSame(1, $this->nombreOperations());
        self::assertNotNull($this->enBase(self::LVMH));
        $autre = static::getContainer()->get(LockFactory::class)->createLock(EcritureOperations::VERROU);
        self::assertTrue($autre->acquire(false), 'Le verrou est libéré.');
        $autre->release();
    }

    // Outils

    /**
     * @param list<list<mixed>> $lignes
     */
    private function classeur(array $lignes): string
    {
        return Classeur::operations($lignes);
    }

    /**
     * @return list<mixed>
     */
    private function achat(string $id, string $date, int $quantite): array
    {
        return Classeur::operation($id, $date, 'LVMH', 'MC:xpar', self::LVMH, 'EUR', 'Acheter', $quantite, '100.00 EUR', -100 * $quantite);
    }

    /**
     * @return list<mixed>
     */
    private function vente(string $id, string $date, int $quantite): array
    {
        return Classeur::operation($id, $date, 'LVMH', 'MC:xpar', self::LVMH, 'EUR', 'Vendre', -$quantite, '100.00 EUR', 100 * $quantite);
    }

    /**
     * Clic sur un bouton du panneau de la ligne (exclusion ou réintégration d'une opération), puis page à jour.
     */
    private function cliquer(Ligne $ligne, string $nomAccessible): Crawler
    {
        $panneau = $this->client->request('GET', '/ligne/'.$ligne->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        $bouton = $panneau->filter(\sprintf('button[aria-label="%s"]', $nomAccessible));
        self::assertCount(1, $bouton, $nomAccessible);
        $this->client->submit($bouton->form());
        self::assertResponseRedirects();

        return $this->client->followRedirect();
    }

    /**
     * Ligne détenue avec une division le 01/03/2026 : achat de `$achetees` actions le 05/01/2026, vente de `$vendues` actions le jour même de la division.
     *
     * @return array{Ligne, Operation}
     */
    private function ligneAvecDivision(?string $ratio, string $achetees, string $vendues): array
    {
        $ligne = F::ligne('LVMH', self::LVMH, '100', '2026-12-01');
        $import = self::nouvelImport();
        $division = F::division($ligne, '2026-03-01', $ratio, $import);
        $this->enregistrer($ligne, [F::achat($ligne, '2026-01-05', $achetees, '-100', $import), $division, F::vente($ligne, '2026-03-01', $vendues, '120', $import)]);

        return [$ligne, $division];
    }

    /**
     * Saisie du ratio dans la boîte de dialogue de la division (RG-24) ; une saisie vide efface le ratio.
     */
    private function saisirRatio(Ligne $ligne, Operation $division, string $saisie): void
    {
        $boite = $this->client->request('GET', \sprintf('/ligne/%d/division/%d', $ligne->getId(), $division->getId()));
        $formulaire = $boite->filter(\sprintf('form[name="ratio_%d"]', $division->getId()))->form();
        $formulaire[\sprintf('ratio_%d[ratio]', $division->getId())] = $saisie;
        $this->client->submit($formulaire);
        self::assertResponseRedirects();
        self::assertSame(['Ratio de division enregistré.'], self::messages($this->client->followRedirect()));
    }
}
