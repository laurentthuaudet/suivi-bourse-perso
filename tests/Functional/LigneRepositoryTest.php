<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\LigneRepository;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Recherche des lignes par code ISIN pour un import, qui rattache chaque opération à sa ligne (RG-05) : par paquets, sous la limite de paramètres de PostgreSQL.
 */
final class LigneRepositoryTest extends TestFonctionnel
{
    #[TestDox('RG-05 — Plus de codes ISIN que la taille d\'un paquet : toutes les lignes existantes sont rendues, les codes inconnus ignorés')]
    public function testRG05ParIsinParPaquets(): void
    {
        $isins = ['FR0000000001', 'FR0000000002', 'FR0000000003', 'FR0000000004', 'FR0000000005'];
        foreach ($isins as $isin) {
            $this->enregistrer(F::ligne('Ligne '.$isin, $isin), []);
        }
        $lignes = static::getContainer()->get(LigneRepository::class);

        $trouvees = $lignes->parIsin([...$isins, 'FR0000000009'], 2);

        self::assertEqualsCanonicalizing($isins, array_keys($trouvees));
        self::assertSame([], $lignes->parIsin([], 2));
    }

    #[TestDox('RG-05 — Plus de 65 535 codes ISIN en une demande : la ligne existante est trouvée, sans dépasser la limite de PostgreSQL')]
    public function testRG05ParIsinAuDelaDeLaLimiteDePostgreSql(): void
    {
        $this->enregistrer(F::ligne('Dernière', 'FR9999999999'), []);
        $codes = array_map(static fn (int $i): string => \sprintf('XX%010d', $i), range(1, 70_000));
        $codes[] = 'FR9999999999';

        $trouvees = static::getContainer()->get(LigneRepository::class)->parIsin($codes);

        self::assertSame(['FR9999999999'], array_keys($trouvees));
    }
}
