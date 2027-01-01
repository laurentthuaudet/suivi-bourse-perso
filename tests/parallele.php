<?php

declare(strict_types=1);

/*
 * Suite par défaut répartie sur plusieurs processus, chacun avec sa base : app_test1, app_test2…
 *
 *   php tests/parallele.php [options de ParaTest]   prépare les bases, puis lance la suite (« composer test »)
 *   php tests/parallele.php --bases                 prépare les bases seulement (« composer test:bases »)
 *
 * La préparation crée les bases absentes et applique les migrations en attente. Elle ne supprime et ne recrée jamais rien.
 */

use App\Kernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

// Seul endroit où le nombre de processus est défini : il fixe aussi le nombre de bases.
const PROCESSUS = 8;

$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
new Dotenv()->bootEnv(dirname(__DIR__).'/.env');

$arguments = new ArgvInput()->getRawTokens();

// Refusé avant toute préparation : les autres options sont celles de ParaTest, que « --bases » ne lance pas.
if (in_array('--bases', $arguments, true) && ['--bases'] !== $arguments) {
    fwrite(\STDERR, sprintf("Option non reconnue : %s. « composer test:bases » n'accepte aucune option.\n", implode(' ', array_diff($arguments, ['--bases']))));
    exit(1);
}

for ($numero = 1; $numero <= PROCESSUS; ++$numero) {
    // Même variable que celle donnée par ParaTest à ses processus : elle choisit la base (config/packages/doctrine.yaml).
    $_SERVER['TEST_TOKEN'] = $_ENV['TEST_TOKEN'] = (string) $numero;

    $noyau = new Kernel('test', true);
    $console = new Application($noyau);
    $console->setAutoExit(false);

    $commandes = [
        ['command' => 'doctrine:database:create', '--if-not-exists' => true],
        ['command' => 'doctrine:migrations:migrate', '--allow-no-migration' => true],
        // Échoue si la base contient une migration absente du code (autre branche) : migrate seul la laisserait passer.
        ['command' => 'doctrine:migrations:up-to-date', '--fail-on-unregistered' => true],
    ];
    // Cache préparé une seule fois, avant les processus : ils ne le construisent pas tous en même temps.
    if (1 === $numero) {
        $commandes[] = ['command' => 'cache:warmup'];
    }

    foreach ($commandes as $commande) {
        $entree = new ArrayInput($commande);
        $entree->setInteractive(false);
        $sortie = new BufferedOutput();
        if (0 !== $console->run($entree, $sortie)) {
            fwrite(\STDERR, $sortie->fetch());
            fwrite(\STDERR, sprintf("Préparation de la base de test app_test%d impossible (%s).\n", $numero, $commande['command']));
            exit(1);
        }
    }

    $noyau->shutdown();
}

printf("Bases de test app_test1 à app_test%d prêtes.\n", PROCESSUS);

if (['--bases'] === $arguments) {
    exit(0);
}

// Sans variables d'environnement explicites : ParaTest ne reçoit pas le TEST_TOKEN posé ci-dessus.
$paratest = proc_open(
    [\PHP_BINARY, dirname(__DIR__).'/vendor/brianium/paratest/bin/paratest', '--processes='.PROCESSUS, ...$arguments],
    [\STDIN, \STDOUT, \STDERR],
    $tuyaux,
    dirname(__DIR__),
);

exit(false === $paratest ? 1 : proc_close($paratest));
