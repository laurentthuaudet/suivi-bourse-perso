<?php

declare(strict_types=1);

namespace App\Portefeuille\Periode;

/**
 * La période telle que la demande l'adresse, sans l'interpréter (RG-298) : `?periode=<raccourci>`, ou `?debut=<AAAA-MM-JJ>&fin=<AAAA-MM-JJ>`.
 * Sans paramètre, « Depuis le début ». Une saisie refusée est gardée telle quelle pour survivre aux actions de la page (RG-279).
 */
final readonly class ChoixPeriode
{
    /** Longueur d'une date « AAAA-MM-JJ ». */
    private const int LONGUEUR_MAX = 10;

    public function __construct(
        public ?Raccourci $raccourci = null,
        public ?string $debut = null,
        public ?string $fin = null,
    ) {
    }

    /**
     * Dès que « periode » est présent, les dates sont ignorées et une valeur inconnue est abandonnée ; si une seule des deux dates est
     * présente, l'autre est vide.
     *
     * @param array<array-key, mixed> $parametres paramètres d'adresse
     */
    public static function depuisParametres(array $parametres): self
    {
        if (\array_key_exists('periode', $parametres)) {
            return new self(\is_string($parametres['periode']) ? Raccourci::tryFrom($parametres['periode']) : null);
        }
        if (!\array_key_exists('debut', $parametres) && !\array_key_exists('fin', $parametres)) {
            return new self();
        }

        return new self(null, self::texte($parametres['debut'] ?? ''), self::texte($parametres['fin'] ?? ''));
    }

    /**
     * Vrai si l'adresse demande autre chose que « Depuis le début », que la demande soit acceptée ou non.
     */
    public function estDemandee(): bool
    {
        return [] !== $this->parametres();
    }

    /**
     * @return array<string, string>
     */
    public function parametres(): array
    {
        if (null !== $this->raccourci) {
            return ['periode' => $this->raccourci->value];
        }

        return null === $this->debut && null === $this->fin ? [] : ['debut' => $this->debut ?? '', 'fin' => $this->fin ?? ''];
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) && mb_check_encoding($valeur, 'UTF-8') ? mb_substr($valeur, 0, self::LONGUEUR_MAX) : '';
    }
}
