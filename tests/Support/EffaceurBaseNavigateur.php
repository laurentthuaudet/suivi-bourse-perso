<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Doctrine\DBAL\Connection;

/**
 * Seul endroit des tests qui efface des données pour de bon (les tests navigateur n'ont pas de transaction annulée).
 * Le nom de la base est lu sur la connexion qui va effacer, avant toute écriture : aucune autre base n'est jamais touchée.
 */
final class EffaceurBaseNavigateur
{
    public const string BASE = 'app_test_navigateur';

    public static function effacer(Connection $connexion): void
    {
        $nom = $connexion->fetchOne('SELECT current_database()');
        if (self::BASE !== $nom) {
            throw new \RuntimeException(\sprintf('Effacement refusé : la connexion pointe sur la base « %s », pas sur « %s ». Lancez « composer test:navigateur ».', \is_string($nom) ? $nom : 'inconnue', self::BASE));
        }

        $connexion->executeStatement('TRUNCATE operation, import, ligne, cours_cw8 RESTART IDENTITY CASCADE');
    }
}
