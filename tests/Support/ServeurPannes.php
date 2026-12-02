<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Symfony\Component\Process\Process;

/**
 * Petit serveur HTTP local (autre port que l'application) qui simule les pannes de RG-48 à RG-50 :
 * l'application n'a aucune route de test, c'est la page qui redirige sa requête vers ce serveur.
 */
final class ServeurPannes
{
    public const int PORT = 9081;
    public const int PORT_FERME = 9099;

    private ?Process $processus = null;

    public static function adresse(string $chemin): string
    {
        return \sprintf('http://127.0.0.1:%d%s', self::PORT, $chemin);
    }

    public static function adresseInjoignable(): string
    {
        return \sprintf('http://127.0.0.1:%d/', self::PORT_FERME);
    }

    public function demarrer(): void
    {
        if (null !== $this->processus) {
            return;
        }

        $this->processus = new Process([\PHP_BINARY, '-S', '127.0.0.1:'.self::PORT, __DIR__.'/ServeurPannes/routeur.php']);
        $this->processus->disableOutput();
        $this->processus->start();

        $fin = microtime(true) + 10;
        while (microtime(true) < $fin) {
            $connexion = @fsockopen('127.0.0.1', self::PORT);
            if (\is_resource($connexion)) {
                fclose($connexion);

                return;
            }
            usleep(50_000);
        }

        $this->arreter();
        throw new \RuntimeException('Le serveur de pannes ne démarre pas.');
    }

    public function arreter(): void
    {
        $this->processus?->stop(0);
        $this->processus = null;
    }
}
