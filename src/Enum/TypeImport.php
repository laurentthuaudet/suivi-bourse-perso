<?php

declare(strict_types=1);

namespace App\Enum;

enum TypeImport: string
{
    case Operations = 'operations';
    case OperationsSurTitres = 'operations_sur_titres';

    /**
     * Nom de l'export du courtier, affiché sur la page « Imports » (RG-30).
     */
    public function libelle(): string
    {
        return match ($this) {
            self::Operations => 'Opérations',
            self::OperationsSurTitres => 'Opérations sur titres',
        };
    }
}
