<?php

declare(strict_types=1);

namespace App\Import;

use App\Enum\TypeImport;

final readonly class ExportLu
{
    /**
     * @param list<OperationLue> $operations
     */
    public function __construct(
        public TypeImport $type,
        public array $operations,
    ) {
    }
}
