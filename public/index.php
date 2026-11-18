<?php

declare(strict_types=1);

use App\Kernel;

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context): Kernel {
    $environment = $context['APP_ENV'] ?? null;

    if (!is_string($environment) || '' === $environment) {
        throw new LogicException('La variable APP_ENV doit être une chaîne non vide.');
    }

    return new Kernel($environment, (bool) ($context['APP_DEBUG'] ?? false));
};
