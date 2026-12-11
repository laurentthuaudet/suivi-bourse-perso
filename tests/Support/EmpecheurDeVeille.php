<?php

declare(strict_types=1);

namespace App\Tests\Support;

/**
 * Empêche la mise en veille de Windows pendant la suite des tests navigateur (une veille fait perdre sa session à Chrome).
 *
 * L'état d'exécution est lié à un fil (SetThreadExecutionState) : un PowerShell compagnon le demande puis surveille le processus PHP,
 * et s'arrête seul dès que celui-ci disparaît (fin normale, échec, interruption), ce qui relâche l'état sans laisser d'orphelin.
 * Sans effet hors Windows, ou si PowerShell est introuvable.
 */
final class EmpecheurDeVeille
{
    /** ES_CONTINUOUS | ES_SYSTEM_REQUIRED | ES_DISPLAY_REQUIRED */
    private const int ETAT = 0x80000003;

    /** @var resource|null */
    private static $processus;

    public static function demarrer(): void
    {
        if (null !== self::$processus || 'Windows' !== \PHP_OS_FAMILY) {
            return;
        }

        $script = \sprintf(
            'Add-Type -Name Veille -Namespace Projet -MemberDefinition \'[DllImport("kernel32.dll")] public static extern uint SetThreadExecutionState(uint etat);\'; '
            .'[void][Projet.Veille]::SetThreadExecutionState([uint32]%d); '
            .'while (Get-Process -Id %d -ErrorAction SilentlyContinue) { Start-Sleep -Seconds 2 }',
            self::ETAT,
            getmypid(),
        );
        $descripteurs = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $processus = @proc_open(['powershell.exe', '-NoProfile', '-NonInteractive', '-Command', $script], $descripteurs, $tubes);
        if (!\is_resource($processus)) {
            return;
        }

        self::$processus = $processus;
        register_shutdown_function(self::relacher(...));
    }

    public static function relacher(): void
    {
        if (null === self::$processus) {
            return;
        }

        proc_terminate(self::$processus);
        proc_close(self::$processus);
        self::$processus = null;
    }
}
