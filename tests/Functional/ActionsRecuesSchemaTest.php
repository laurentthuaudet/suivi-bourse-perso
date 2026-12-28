<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\ActionsRecues;
use App\Enum\TypeOperation;
use App\Portefeuille\Portefeuille;
use App\Tests\Support\Fabrique as F;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Table des actions reçues : contraintes en base, cascade et lecture par le portefeuille (RG-252, RG-255), données fictives.
 */
final class ActionsRecuesSchemaTest extends TestFonctionnel
{
    /**
     * Rangée ajoutée à côté des 12 Delta reçues de la première scission de Gamma : [événement, titre, nombre, contrainte].
     *
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function rangeesRefusees(): iterable
    {
        yield 'RG-252 — quantité nulle' => ['seconde', 'delta', '0', 'ck_actions_recues_quantite'];
        yield 'RG-252 — quantité négative' => ['seconde', 'delta', '-1', 'ck_actions_recues_quantite'];
        yield 'RG-252 — une seule saisie par événement' => ['premiere', 'gamma', '1', 'uniq_819da01d44ac3583'];
    }

    #[DataProvider('rangeesRefusees')]
    #[TestDox('RG-252 — Contraintes en base des actions reçues')]
    public function testRG252RangeeRefusee(string $evenement, string $titre, string $nombre, string $contrainte): void
    {
        [$ids, $connexion] = $this->scission();

        try {
            $connexion->insert('actions_recues', ['operation_id' => $ids[$evenement], 'ligne_id' => $ids[$titre], 'quantite' => $nombre]);
            self::fail('La rangée aurait dû être refusée.');
        } catch (DriverException $refus) {
            self::assertStringContainsString($contrainte, $refus->getMessage());
        }
    }

    #[TestDox('RG-252 — Scission inscrite sur le titre reçu lui-même : admise')]
    public function testRG252TitreDeLEvenement(): void
    {
        [$ids, $connexion] = $this->scission();

        self::assertSame(1, $connexion->insert('actions_recues', ['operation_id' => $ids['seconde'], 'ligne_id' => $ids['gamma'], 'quantite' => '1']));
    }

    #[TestDox('RG-252 — L\'événement supprimé emporte ses actions reçues')]
    public function testRG252CascadeDeLEvenement(): void
    {
        [$ids, $connexion] = $this->scission();

        $connexion->delete('operation', ['id' => $ids['premiere']]);

        self::assertSame(0, $connexion->fetchOne('SELECT COUNT(*) FROM actions_recues'));
    }

    #[TestDox('RG-33 — Un titre qui a des actions reçues ne peut pas être supprimé')]
    public function testRG33TitreConserve(): void
    {
        [$ids, $connexion] = $this->scission();

        try {
            $connexion->delete('ligne', ['id' => $ids['delta']]);
            self::fail('La suppression aurait dû être refusée.');
        } catch (DriverException $refus) {
            self::assertStringContainsString('fk_819da01d5a438e76', $refus->getMessage());
        }
    }

    #[TestDox('RG-255 — Le portefeuille lit les actions reçues : ligne détenue, scission plus en attente')]
    public function testRG255LuesParLePortefeuille(): void
    {
        [$ids] = $this->scission();
        $this->entityManager()->clear();
        $portefeuille = static::getContainer()->get(Portefeuille::class);

        $lignes = [];
        foreach ($portefeuille->lignes() as $performance) {
            $lignes[$performance->ligne->isin] = [(string) $performance->quantite->round(0), $performance->nombreEvenementsDeTitres];
        }

        self::assertEquals(['FR0000000003' => ['0', 1], 'FR0000000004' => ['12', 0]], $lignes);
        self::assertSame([$ids['delta'] => true], $portefeuille->detenues([$ids['delta']]));
    }

    /**
     * Gamma et ses deux scissions, la première avec 12 Delta reçues ; Delta n'a aucune opération.
     *
     * @return array{array{premiere: int, seconde: int, gamma: int, delta: int}, Connection} identifiants enregistrés
     */
    private function scission(): array
    {
        $gamma = F::ligne('Gamma', 'FR0000000003');
        $delta = F::ligne('Delta', 'FR0000000004');
        $import = self::nouvelImport();
        $premiere = F::operation($gamma, TypeOperation::Scission, '2023-06-12', null, null, $import);
        $seconde = F::operation($gamma, TypeOperation::Scission, '2023-06-12', null, null, $import);
        $this->enregistrer($gamma, [$premiere, $seconde]);
        $this->enregistrer($delta, []);
        $em = $this->entityManager();
        $em->persist(new ActionsRecues($premiere, $delta, F::nombre('12')));
        $em->flush();

        return [
            [
                'premiere' => $premiere->getId() ?? throw new \LogicException('Opération non enregistrée.'),
                'seconde' => $seconde->getId() ?? throw new \LogicException('Opération non enregistrée.'),
                'gamma' => $gamma->getId() ?? throw new \LogicException('Ligne non enregistrée.'),
                'delta' => $delta->getId() ?? throw new \LogicException('Ligne non enregistrée.'),
            ],
            static::getContainer()->get(Connection::class),
        ];
    }
}
