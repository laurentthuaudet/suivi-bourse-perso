<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Un numéro trop grand pour exister est traité comme celui d'un élément qui n'existe plus (RG-273) : dans le chemin et dans les paramètres
 * `effet` et `reception`, il est remplacé par 0, qu'aucun élément ne porte (la numérotation commence à 1). Chaque action répond alors comme
 * pour un élément supprimé, avec ses contrôles dans leur ordre ; sans cela, la base refuse le nombre (erreur interne).
 * Une valeur qui n'est pas un nombre reste telle quelle.
 */
#[AsEventListener(priority: self::APRES_LE_ROUTAGE)]
final class NumeroDemesureListener
{
    /** Le routeur, de priorité 32, doit avoir posé les paramètres du chemin. */
    private const int APRES_LE_ROUTAGE = 16;

    /** Plus grande valeur d'un identifiant (type « integer » de PostgreSQL). */
    private const string PLUS_GRAND_NUMERO = '2147483647';

    private const string AUCUN_ELEMENT = '0';

    private const array PARAMETRES_D_ADRESSE = ['effet', 'reception'];

    public function __invoke(RequestEvent $event): void
    {
        $requete = $event->getRequest();

        foreach (array_keys($requete->attributes->all('_route_params')) as $nom) {
            if (self::estDemesure($requete->attributes->get((string) $nom))) {
                $requete->attributes->set((string) $nom, self::AUCUN_ELEMENT);
            }
        }

        foreach (self::PARAMETRES_D_ADRESSE as $nom) {
            if (self::estDemesure($requete->query->all()[$nom] ?? null)) {
                $requete->query->set($nom, self::AUCUN_ELEMENT);
            }
        }
    }

    private static function estDemesure(mixed $valeur): bool
    {
        return \is_string($valeur) && ctype_digit($valeur) && bccomp($valeur, self::PLUS_GRAND_NUMERO) > 0;
    }
}
