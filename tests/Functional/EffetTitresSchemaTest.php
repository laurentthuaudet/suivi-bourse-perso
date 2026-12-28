<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\EffetTitres;
use App\Enum\TypeOperation;
use App\Tests\Support\Fabrique as F;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Contraintes en base et cascades de la table des effets (RG-226, RG-227, RG-232), données fictives.
 */
final class EffetTitresSchemaTest extends TestFonctionnel
{
    /**
     * Rangée ajoutée à côté du rattachement d'Alpha à Beta par sa fusion : colonnes [opération, titre, cible, avant, après, contrainte].
     *
     * @return iterable<string, array{?string, string, ?string, string, string, string}>
     */
    public static function rangeesRefusees(): iterable
    {
        yield 'RG-224 — un seul effet par événement' => ['fusion', 'gamma', null, '1', '1', 'uniq_22f0599e44ac3583'];
        yield 'RG-226 — un seul successeur par titre' => ['autre', 'alpha', 'gamma', '1', '1', 'uniq_effet_titres_successeur'];
        yield 'RG-227 — quantité d\'avant nulle' => ['autre', 'gamma', null, '0', '1', 'ck_effet_titres_quantites'];
        yield 'RG-227 — nombre saisi négatif' => ['autre', 'gamma', null, '1', '-1', 'ck_effet_titres_quantites'];
        yield 'RG-226 — titre rattaché à lui-même' => [null, 'gamma', 'gamma', '1', '1', 'ck_effet_titres_cible'];
        yield 'RG-227 — ni événement ni nouveau titre' => [null, 'gamma', null, '1', '1', 'ck_effet_titres_objet'];
    }

    #[DataProvider('rangeesRefusees')]
    #[TestDox('RG-226 / RG-227 — Contraintes en base des effets et rattachements')]
    public function testRG226RangeeRefusee(?string $evenement, string $titre, ?string $cible, string $avant, string $apres, string $contrainte): void
    {
        [$ids] = $this->rattachement();

        try {
            static::getContainer()->get(Connection::class)->insert('effet_titres', [
                'operation_id' => null === $evenement ? null : $ids[$evenement],
                'ligne_id' => $ids[$titre],
                'ligne_cible_id' => null === $cible ? null : $ids[$cible],
                'date' => '2024-03-01',
                'quantite_avant' => $avant,
                'quantite_apres' => $apres,
            ]);
            self::fail('La rangée aurait dû être refusée.');
        } catch (DriverException $refus) {
            self::assertStringContainsString($contrainte, $refus->getMessage());
        }
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function suppressions(): iterable
    {
        yield 'RG-232 — l\'événement supprimé emporte son effet' => ['operation', 'fusion'];
        yield 'RG-226 — l\'ancien titre supprimé emporte son rattachement' => ['ligne', 'delta'];
        yield 'RG-226 — le nouveau titre supprimé emporte le rattachement' => ['ligne', 'epsilon'];
    }

    #[DataProvider('suppressions')]
    #[TestDox('RG-226 / RG-232 — Suppressions en cascade')]
    public function testRG226Cascade(string $table, string $cle): void
    {
        [$ids, $connexion] = $this->rattachement();
        // Un rattachement sans événement entre deux titres sans opération, que rien n'empêche de supprimer.
        $delta = F::ligne('Delta', 'FR0000000004');
        $epsilon = F::ligne('Epsilon', 'FR0000000005');
        $this->enregistrer($delta, []);
        $this->enregistrer($epsilon, []);
        $em = $this->entityManager();
        $em->persist(EffetTitres::rattachement($delta, $epsilon, new \DateTimeImmutable('2024-03-01'), F::nombre('1'), F::nombre('1')));
        $em->flush();
        $ids += ['delta' => $delta->getId(), 'epsilon' => $epsilon->getId()];

        $connexion->delete($table, ['id' => $ids[$cle]]);

        self::assertSame(1, $connexion->fetchOne('SELECT COUNT(*) FROM effet_titres'));
    }

    /**
     * @return array{array<string, ?int>, Connection} identifiants enregistrés
     */
    private function rattachement(): array
    {
        $alpha = F::ligne('Alpha', 'FR0000000001');
        $beta = F::ligne('Beta', 'FR0000000002');
        $gamma = F::ligne('Gamma', 'FR0000000003');
        $import = self::nouvelImport();
        $fusion = F::operation($alpha, TypeOperation::Fusion, '2024-03-01', null, null, $import);
        $autre = F::operation($alpha, TypeOperation::Change, '2024-03-01', null, null, $import);
        $this->enregistrer($alpha, [$fusion, $autre]);
        $this->enregistrer($beta, []);
        $this->enregistrer($gamma, []);
        $em = $this->entityManager();
        $em->persist(EffetTitres::deLEvenement($fusion, $beta, F::nombre('1'), F::nombre('1')));
        $em->flush();

        return [
            ['fusion' => $fusion->getId(), 'autre' => $autre->getId(), 'alpha' => $alpha->getId(), 'beta' => $beta->getId(), 'gamma' => $gamma->getId()],
            static::getContainer()->get(Connection::class),
        ];
    }
}
