<?php

declare(strict_types=1);

use App\Tests\Support\EmpecheurDeVeille;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

new Dotenv()->bootEnv(dirname(__DIR__).'/.env');

if ($_SERVER['APP_DEBUG']) {
    umask(0o000);
}

// Suite navigateur (composer test:navigateur) : pas de veille de Windows pendant le passage.
if ('_navigateur' === ($_SERVER['TEST_TOKEN'] ?? getenv('TEST_TOKEN'))) {
    EmpecheurDeVeille::demarrer();
}
