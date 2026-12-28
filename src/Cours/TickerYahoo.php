<?php

declare(strict_types=1);

namespace App\Cours;

use BcMath\Number;

/**
 * Reconnaissance d'une action chez Yahoo Finance, commune au dernier cours (RG-16) et à l'historique (RG-180) : symbole et place de
 * cotation, code ISIN en secours, unité monétaire.
 */
final class TickerYahoo
{
    /** Suffixe Yahoo de chaque place de cotation (code MIC de l'export). */
    private const array SUFFIXES = [
        'xpar' => '.PA', 'xams' => '.AS', 'xbru' => '.BR', 'xlis' => '.LS', 'xmil' => '.MI',
        'xmad' => '.MC', 'xetr' => '.DE', 'xfra' => '.F', 'xlon' => '.L', 'xswx' => '.SW',
        'xvtx' => '.SW', 'xsto' => '.ST', 'xcse' => '.CO', 'xhel' => '.HE', 'xosl' => '.OL',
        'xwbo' => '.VI', 'xdub' => '.IR', 'xnas' => '', 'xnys' => '', 'arcx' => '', 'bats' => '',
        'xtks' => '.T', 'xses' => '.SI', 'xhkg' => '.HK', 'xtse' => '.TO', 'xtsx' => '.V', 'xasx' => '.AX', 'xome' => '.ST',
    ];

    /** Places dont la classe d'actions, séparée par « _ » dans l'export, l'est par « - » chez Yahoo (« INVE_A » → « INVE-A »). */
    private const array CLASSES_AVEC_TIRET = ['xome', 'xtse'];

    private function __construct()
    {
    }

    /**
     * « NVDA:xnas » → « NVDA », « AI:xpar » → « AI.PA » ; null si la place est inconnue.
     */
    public static function depuisSymbole(?string $symbole): ?string
    {
        if (null === $symbole || 1 !== preg_match('/^([^:\s]+):([a-z0-9]+)$/i', trim($symbole), $parties)) {
            return null;
        }
        $place = strtolower($parties[2]);
        $suffixe = self::SUFFIXES[$place] ?? null;

        return null === $suffixe ? null : self::code(strtoupper($parties[1]), $place).$suffixe;
    }

    /**
     * Code de l'action tel que Yahoo l'écrit, quand il diffère de celui de l'export.
     */
    private static function code(string $code, string $place): string
    {
        // Hong Kong : quatre chiffres au moins, sans autre zéro de tête (« 00992 » → « 0992 »).
        if ('xhkg' === $place && ctype_digit($code)) {
            return str_pad(ltrim($code, '0'), 4, '0', \STR_PAD_LEFT);
        }

        return \in_array($place, self::CLASSES_AVEC_TIRET, true) ? str_replace('_', '-', $code) : $code;
    }

    /**
     * Symbole de la première action trouvée par une recherche sur le code ISIN.
     *
     * @param array<mixed>|null $reponse
     */
    public static function depuisRecherche(?array $reponse): ?string
    {
        $resultats = $reponse['quotes'] ?? null;
        if (!\is_array($resultats)) {
            return null;
        }
        foreach ($resultats as $resultat) {
            if (\is_array($resultat) && 'EQUITY' === ($resultat['quoteType'] ?? null) && \is_string($resultat['symbol'] ?? null)) {
                return $resultat['symbol'];
            }
        }

        return null;
    }

    /**
     * Devise des cours une fois ramenés à l'unité monétaire (« GBp » → « GBP »).
     */
    public static function devise(string $devise): string
    {
        return self::enPence($devise) ? 'GBP' : strtoupper($devise);
    }

    /**
     * Les cours de Londres sont publiés en pence (« GBp ») : ramenés en livres.
     *
     * @return array{Number, string}
     */
    public static function enUniteMonetaire(Number $valeur, string $devise): array
    {
        return self::enPence($devise)
            ? [$valeur->div(100, 6), 'GBP']
            : [$valeur, strtoupper($devise)];
    }

    private static function enPence(string $devise): bool
    {
        return 'GBp' === $devise || 'GBX' === $devise;
    }
}
