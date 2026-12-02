<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Tests\Support\ClasseurExport as Classeur;

/**
 * Portefeuille fictif : une ligne soldée (Sanofi, entrée par transfert), trois détenues dont une cotée en dollars
 * avec une division d'actions (NVIDIA Corp.).
 */
final class JeuDEssai
{
    public const string AIR_LIQUIDE = 'FR0000120073';
    public const string SANOFI = 'FR0000120578';
    public const string NVIDIA = 'US67066G1040';
    public const string LVMH = 'FR0000121014';

    /**
     * Export « Opérations » de 9 opérations.
     *
     * @return list<list<mixed>>
     */
    public static function operations(): array
    {
        return [
            Classeur::operation('1001', '05/01/2021', 'Sanofi', 'SAN:xpar', self::SANOFI, 'EUR', 'Transfert entrant', 30, '80.00 EUR', '-'),
            Classeur::operation('1002', '10/02/2021', 'Air Liquide SA', 'AI:xpar', self::AIR_LIQUIDE, 'EUR', 'Acheter', 5, '140.00 EUR', -702.5),
            Classeur::operation('1003', '15/03/2022', 'Air Liquide SA', 'AI:xpar', self::AIR_LIQUIDE, 'EUR', 'Acheter', 3, '150.00 EUR', -452.0),
            Classeur::operation('1004', '10/01/2023', 'NVIDIA Corp.', 'NVDA:xnas', self::NVIDIA, 'USD', 'Acheter', 5, '200.00 USD', -925.3),
            Classeur::operation('1005', '01/03/2024', 'Sanofi', 'SAN:xpar', self::SANOFI, 'EUR', 'Vendre', -30, '90.00 EUR', 2696.5),
            Classeur::operation('1006', '20/06/2025', 'NVIDIA Corp.', 'NVDA:xnas', self::NVIDIA, 'USD', 'Acheter', 2, '150.00 USD', -260.1),
            Classeur::operation('1007', '01/06/2026', 'LVMH Moët Hennessy Louis Vuitton SE', 'MC:xpar', self::LVMH, 'EUR', 'Acheter', 2, '650.00 EUR', -1302.0),
            Classeur::operation('1008', '01/06/2026', 'Air Liquide SA', 'AI:xpar', self::AIR_LIQUIDE, 'EUR', 'Vendre', -2, '170.00 EUR', 340.0),
            Classeur::operation('1009', '01/06/2026', 'Air Liquide SA', 'AI:xpar', self::AIR_LIQUIDE, 'EUR', 'Acheter', 1, '170.00 EUR', -171.0),
        ];
    }

    /**
     * Export « Opérations sur titres » : un dividende Sanofi, une division NVIDIA.
     *
     * @return list<list<mixed>>
     */
    public static function titres(): array
    {
        return [
            Classeur::titre('10/05/2022', 'Sanofi', 'SAN:xpar', self::SANOFI, 'Dividende en espèces', 100.8),
            Classeur::titre('10/06/2024', 'NVIDIA Corp.', 'NVDA:xnas', self::NVIDIA, 'Division d\'actions', 0),
        ];
    }
}
