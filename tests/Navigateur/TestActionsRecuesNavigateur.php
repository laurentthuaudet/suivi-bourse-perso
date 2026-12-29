<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\ActionsRecues;
use App\Entity\Import;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Tests\Support\Fabrique as F;

/**
 * Données fictives des tests navigateur des actions reçues : une scission de Gamma, et Delta qui les reçoit.
 */
abstract class TestActionsRecuesNavigateur extends TestPanneauEffets
{
    protected const string GAMMA = 'FR0000000010';
    protected const string DELTA = 'FR0000000028';
    protected const string SCISSION = 'Scission ou distribution de BSA du 12/06/2023';

    /**
     * @param bool $saisies 12 actions Delta déjà reçues
     * @param bool $vendues Delta les a vendues le 15/09/2023 ; sinon sa ligne n'a aucune opération
     */
    protected function scission(bool $saisies, bool $vendues = false): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'scission.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $gamma = F::ligne('Gamma', self::GAMMA, '48', '2026-12-01');
        $delta = F::ligne('Delta', self::DELTA, '27.50', '2026-12-01');
        $scission = F::operation($gamma, TypeOperation::Scission, '2023-06-12', null, null, $import);
        $entites = [$import, $gamma, $delta, F::achat($gamma, '2022-01-03', '60', '-3000', $import), $scission];
        if ($saisies) {
            $entites[] = new ActionsRecues($scission, $delta, F::nombre('12'));
        }
        if ($vendues) {
            $entites[] = F::vente($delta, '2023-09-15', '12', '330', $import);
        }
        foreach ($entites as $entite) {
            $em->persist($entite);
        }
        $em->flush();
    }
}
