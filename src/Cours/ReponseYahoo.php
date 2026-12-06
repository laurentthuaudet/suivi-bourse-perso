<?php

declare(strict_types=1);

namespace App\Cours;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Lecture commune des réponses de l'API de Yahoo Finance (D5, source non officielle acceptée par QT-5).
 */
final class ReponseYahoo
{
    /**
     * @return array<mixed>|null null si la source est injoignable, en erreur ou illisible (RG-17, RG-107)
     */
    public static function lire(ResponseInterface $reponse): ?array
    {
        try {
            return $reponse->toArray();
        } catch (ExceptionInterface) {
            return null;
        }
    }

    /**
     * @param array<mixed> $donnees
     */
    public static function chemin(array $donnees, string|int ...$cles): mixed
    {
        $courant = $donnees;
        foreach ($cles as $cle) {
            if (!\is_array($courant) || !\array_key_exists($cle, $courant)) {
                return null;
            }
            $courant = $courant[$cle];
        }

        return $courant;
    }
}
