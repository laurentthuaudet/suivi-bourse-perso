<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Garde de RG-153 : toute écriture d'opérations passe par `EcritureOperations::executer()`, qui supprime ensuite les objectifs des lignes
 * devenues non détenues. Un nouvel appelant des méthodes d'écriture fait échouer ce test : il faut alors le brancher sur `EcritureOperations`
 * (puis l'ajouter à la liste blanche) ou se demander pourquoi il écrit les opérations sans nettoyer les objectifs.
 */
final class EcritureOperationsGardeTest extends TestCase
{
    /** Méthodes qui créent, modifient ou suppriment des opérations ou des lignes. */
    private const array METHODES = ['inserer', 'definirExclusion', 'supprimerDeLImport', 'supprimerVides', 'definirRatio'];

    /** Classes de `src/` autorisées à les appeler, chacune par `EcritureOperations`. */
    private const array LISTE_BLANCHE = [
        'Controller/LigneController.php',
        'Import/ImportOperations.php',
        'Import/SuppressionImport.php',
        'Portefeuille/Titres/SaisieActionsRecues.php',
    ];

    #[TestDox('RG-153 — Seuls les fichiers de la liste blanche appellent une méthode d\'écriture d\'opérations, et chacun passe par EcritureOperations')]
    public function testRG153AppelantsDesEcrituresDOperations(): void
    {
        $appelants = [];
        $racine = \dirname(__DIR__, 3).'/src';
        $iterateur = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($racine, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterateur as $fichier) {
            if (!$fichier instanceof \SplFileInfo || 'php' !== $fichier->getExtension()) {
                continue;
            }
            $contenu = file_get_contents($fichier->getPathname());
            self::assertIsString($contenu);
            if (1 === preg_match('/->(?:'.implode('|', self::METHODES).')\(/', $contenu)) {
                $appelants[] = str_replace('\\', '/', substr($fichier->getPathname(), \strlen($racine) + 1));
            }
        }
        sort($appelants);

        self::assertSame(self::LISTE_BLANCHE, $appelants, 'Nouvel appelant d\'une méthode d\'écriture d\'opérations : passez par EcritureOperations::executer() (RG-153).');
        foreach (self::LISTE_BLANCHE as $chemin) {
            $contenu = file_get_contents($racine.'/'.$chemin);
            self::assertIsString($contenu);
            self::assertStringContainsString('EcritureOperations', $contenu, $chemin);
        }
    }
}
