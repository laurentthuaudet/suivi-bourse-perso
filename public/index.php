<?php

declare(strict_types=1);

use App\Kernel;

// Efface les avertissements de PHP écrits avant l'application (plus de 20 fichiers ou de 8 Mo envoyés, RG-55, RG-56).
$avertissements = ob_get_length();
if (is_int($avertissements) && $avertissements > 0) {
    ob_clean();
}

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context): Kernel {
    $environment = $context['APP_ENV'] ?? null;

    if (!is_string($environment) || '' === $environment) {
        throw new LogicException('La variable APP_ENV doit être une chaîne non vide.');
    }

    return new Kernel($environment, (bool) ($context['APP_DEBUG'] ?? false));
};
