<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\ActionsRecues;
use App\Entity\EffetTitres;
use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Tests\Support\ClasseurExport as Classeur;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Suppression d'un import quand des actions reçues sont saisies (RG-31, RG-33, RG-240), données fictives : les nombres annoncés par la
 * confirmation sont ceux des saisies et des lignes qui disparaissent.
 */
final class SuppressionImportActionsRecuesTest extends TestActionsRecues
{
    #[TestDox('RG-33 — Actions reçues d\'une scission d\'un autre import : Delta conservée sans opération, 12 actions (scénario)')]
    public function testRG33ActionsDUnAutreImport(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->recevoir($this->scission($gamma), $delta);
        $import = self::nouvelImport();
        $this->vente($delta, import: $import);

        $this->supprimerEnComparant($import, saisies: 0, lignes: 0);

        $liste = $this->liste();
        self::assertSame('12 actions', self::cellule($liste, self::DELTA, 'statut'));
        self::assertSame('330,00 €', self::cellule($liste, self::DELTA, 'valeur-actuelle'));
        self::assertSame('Delta', $this->ligne(self::DELTA)->instrument);
        self::assertSame([], $this->operations(self::DELTA));
    }

    #[TestDox('RG-240 / RG-33 — Import qui n\'a créé que la scission : 1 saisie et 1 ligne annoncées, Delta supprimée (scénario)')]
    public function testRG240ImportPortantUneScission(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $import = self::nouvelImport();
        $this->recevoir($this->scission($gamma, import: $import), $delta);

        $this->supprimerEnComparant($import, saisies: 1, lignes: 1);

        self::assertSame(['Gamma'], $this->noms());
    }

    #[TestDox('RG-33 — Titre reçu avec toutes ses opérations et la scission dans l\'import : supprimé')]
    public function testRG33ToutDansLImport(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $import = self::nouvelImport();
        $this->recevoir($this->scission($gamma, import: $import), $delta);
        $this->vente($delta, import: $import);

        $this->supprimerEnComparant($import, saisies: 1, lignes: 1);

        self::assertSame(['Gamma'], $this->noms());
    }

    #[TestDox('RG-33 — Titre reçu qui a une opération d\'un autre import : conservé quand la scission est supprimée')]
    public function testRG33OperationDUnAutreImport(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $import = self::nouvelImport();
        $this->recevoir($this->scission($gamma, import: $import), $delta);
        $this->vente($delta);

        $this->supprimerEnComparant($import, saisies: 1, lignes: 0);

        self::assertSame(['Delta', 'Gamma'], $this->noms());
    }

    #[TestDox('RG-33 — Actions reçues de deux imports : la ligne reste tant qu\'il en reste une')]
    public function testRG33DeuxScissions(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $import = self::nouvelImport();
        $this->recevoir($this->scission($gamma, '2022-06-12', import: $import), $delta, '5');
        $this->recevoir($this->scission($gamma), $delta);

        $this->supprimerEnComparant($import, saisies: 1, lignes: 0);

        self::assertSame([[self::DELTA, '12.000000']], $this->recues());
    }

    #[TestDox('RG-33 — Scission inscrite sur le titre reçu : une seule ligne comptée')]
    public function testRG33ScissionSurLeTitreRecu(): void
    {
        $delta = $this->delta();
        $import = self::nouvelImport();
        $this->recevoir($this->scission($delta, import: $import), $delta);

        $this->supprimerEnComparant($import, saisies: 1, lignes: 1);
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function sensDuRattachement(): iterable
    {
        yield 'la ligne sans opération est l\'ancien titre' => [true];
        yield 'la ligne sans opération est le nouveau titre' => [false];
    }

    #[DataProvider('sensDuRattachement')]
    #[TestDox('RG-240 — Rattachement d\'une ligne sans opération : non annoncé ni supprimé avec un import qui ne la concerne pas')]
    public function testRG240RattachementDUneLigneSansOperation(bool $ancienSansOperation): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $echo = $this->creer('Echo', self::BETA, '10');
        $this->recevoir($this->scission($gamma), $delta);
        $ancienSansOperation
            ? $this->rattacher($delta, $echo, '2024-01-02', '12', '12')
            : $this->rattacher($echo, $delta, '2024-01-02', '10', '10');
        $import = self::nouvelImport();
        $this->creer('Zeta', self::ALPHA, '1', import: $import);

        $this->supprimerEnComparant($import, saisies: 0, lignes: 1);

        self::assertCount(1, $this->saisies());
    }

    #[TestDox('RG-240 — Scission dont le titre reçu est rattaché : actions et rattachement comptés une fois chacun')]
    public function testRG240ScissionEtRattachement(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $echo = $this->creer('Echo', self::BETA, '10');
        $import = self::nouvelImport();
        $this->recevoir($this->scission($gamma, import: $import), $delta);
        $this->rattacher($delta, $echo, '2024-01-02', '12', '12');

        $this->supprimerEnComparant($import, saisies: 2, lignes: 1);

        self::assertSame([], $this->saisies());
    }

    #[TestDox('RG-240 / RG-31 — Import d\'opérations sur titres portant la scission : supprimé puis réimporté, la scission est de nouveau en attente')]
    public function testRG240Reimport(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->vente($delta);
        $fichier = static fn (): string => Classeur::titres([Classeur::titre('12/06/2023', 'Gamma', 'GAM:xpar', self::GAMMA, 'Scission ou distribution de BSA', 0)]);
        $this->importer($fichier());
        $import = $this->dernierImport();
        $this->recevoir($this->operations(self::GAMMA)[1], $delta);

        // Réimport sans suppression : doublon ignoré, la saisie reste.
        $this->importer($fichier());
        self::assertSame([[self::DELTA, '12.000000']], $this->recues());

        $this->supprimerEnComparant($import, saisies: 1, lignes: 0);
        $this->importer($fichier());

        self::assertSame([], $this->recues());
        self::assertSame(['Saisir les actions reçues', 'Marquer comme traité', 'Exclure'], self::boutons($this->panneau($gamma), 'Scission'));
    }

    private function supprimerEnComparant(Import $import, int $saisies, int $lignes): void
    {
        $import = $this->entityManager()->find(Import::class, $import->getId()) ?? throw new \LogicException('Import absent.');
        $avant = [$this->nombreDeSaisies(), $this->nombreDeLignes()];
        $confirmation = $this->liste('/imports/'.$import->getId().'/suppression');
        self::assertStringContainsString(
            \sprintf('%d effet(s) d\'événement de titres saisi(s) et %d ligne(s) sans autre opération.', $saisies, $lignes),
            $confirmation->filter('#confirmation')->text(),
        );

        $this->client->submit($confirmation->selectButton('Confirmer la suppression')->form());
        $this->suivre();
        $this->entityManager()->clear();

        self::assertSame([$saisies, $lignes], [$avant[0] - $this->nombreDeSaisies(), $avant[1] - $this->nombreDeLignes()]);
    }

    private function nombreDeSaisies(): int
    {
        $em = $this->entityManager();

        return $em->getRepository(ActionsRecues::class)->count([])
            + $em->getRepository(EffetTitres::class)->count([])
            + $em->getRepository(Operation::class)->count(['evenementTraite' => true]);
    }

    private function nombreDeLignes(): int
    {
        return $this->entityManager()->getRepository(Ligne::class)->count([]);
    }
}
