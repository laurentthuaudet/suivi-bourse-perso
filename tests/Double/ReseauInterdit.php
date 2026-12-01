<?php

declare(strict_types=1);

namespace App\Tests\Double;

use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Fabrique de réponses HTTP de l'environnement de test : tout appel réseau est une erreur (D7).
 */
final class ReseauInterdit
{
    public function __invoke(string $methode, string $url): ResponseInterface
    {
        throw new \LogicException(\sprintf('Appel réseau interdit en test : %s %s', $methode, $url));
    }
}
