<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DeadlockException;
use Doctrine\DBAL\Exception\DriverException;

/**
 * Seul endroit des tests qui efface des données pour de bon (les tests navigateur n'ont pas de transaction annulée).
 * Le nom de la base est lu sur la connexion qui va effacer, avant toute écriture : aucune autre base n'est jamais touchée.
 */
final class EffaceurBaseNavigateur
{
    public const string BASE = 'app_test_navigateur';
    private const int DELAI_VERROU = 5;
    private const int ESSAIS = 6;
    /** Dépassement de lock_timeout : le convertisseur d'exceptions de DBAL pour PostgreSQL ne le reconnaît pas (DriverException générique). */
    private const string ETAT_VERROU_INDISPONIBLE = '55P03';

    public static function effacer(Connection $connexion): void
    {
        $nom = $connexion->fetchOne('SELECT current_database()');
        if (self::BASE !== $nom) {
            throw new \RuntimeException(\sprintf('Effacement refusé : la connexion pointe sur la base « %s », pas sur « %s ». Lancez « composer test:navigateur ».', \is_string($nom) ? $nom : 'inconnue', self::BASE));
        }

        // Le serveur de l'application peut encore tenir des verrous (action en cours d'un test précédent) : l'attente est bornée,
        // et un blocage ou un interblocage est suivi d'un nouvel essai au lieu de faire échouer le test.
        $connexion->executeStatement(\sprintf("SET lock_timeout = '%ds'", self::DELAI_VERROU));
        try {
            for ($essai = 1;; ++$essai) {
                try {
                    $connexion->executeStatement('TRUNCATE operation, import, ligne, cours_cw8 RESTART IDENTITY CASCADE');

                    return;
                } catch (DriverException $e) {
                    // Interblocage (DeadlockException) ou verrou indisponible : nouvel essai ; toute autre erreur de la base est rendue.
                    $retentable = $e instanceof DeadlockException || self::ETAT_VERROU_INDISPONIBLE === $e->getSQLState();
                    if (!$retentable || self::ESSAIS <= $essai) {
                        throw $e;
                    }
                    usleep(500_000);
                }
            }
        } finally {
            $connexion->executeStatement('RESET lock_timeout');
        }
    }
}
