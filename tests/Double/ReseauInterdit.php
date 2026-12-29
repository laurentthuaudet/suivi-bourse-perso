<?php

declare(strict_types=1);

namespace App\Tests\Double;

use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Fabrique de réponses HTTP de l'environnement de test : tout appel réseau est une erreur (D7).
 */
final class ReseauInterdit
{
    /** @var array<mixed> options de la dernière demande refusée, telles que le transport les aurait reçues */
    public static array $dernieresOptions = [];

    /**
     * @param array<mixed> $options
     */
    public function __invoke(string $methode, string $url, array $options = []): ResponseInterface
    {
        self::$dernieresOptions = $options;

        throw new \LogicException(\sprintf('Appel réseau interdit en test : %s %s', $methode, $url));
    }
}
