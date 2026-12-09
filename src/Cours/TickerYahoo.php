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
    ];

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
        $suffixe = self::SUFFIXES[strtolower($parties[2])] ?? null;

        return null === $suffixe ? null : strtoupper($parties[1]).$suffixe;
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
