<?php

declare(strict_types=1);

namespace App\Portefeuille\Periode;

/**
 * Ce que l'adresse demande, confronté à la date du jour et à la première opération (RG-276 à RG-279) : la période à calculer, `null` pour
 * « Depuis le début » comme pour une demande refusée, les messages, les raccourcis proposés et le texte des deux champs. Calcul pur.
 */
final readonly class PeriodeResolue
{
    public const string DEBUT_INVALIDE = 'Saisissez une date de début valide.';
    public const string FIN_INVALIDE = 'Saisissez une date de fin valide.';
    public const string DEBUT_TROP_ANCIEN = 'La date de début doit être au plus tôt le %s, date de votre première opération.';
    public const string FIN_FUTURE = 'La date de fin doit être au plus tard aujourd\'hui.';
    public const string DEBUT_APRES_FIN = 'La date de début doit être au plus tard la date de fin.';
    public const string DEPUIS_LE_DEBUT = 'Les chiffres sont affichés depuis le début.';

    /**
     * @param \DateTimeImmutable $aujourdhui         instant du calcul, à l'heure de Paris : le seul de la page
     * @param list<Raccourci>    $raccourcisProposes hors « Depuis le début », toujours proposé
     * @param Raccourci|null     $raccourciSignale   raccourci de la période en cours ; « Depuis le début » est signalé sans période
     */
    private function __construct(
        public \DateTimeImmutable $aujourdhui,
        public ?Periode $periode,
        public array $raccourcisProposes,
        public ?Raccourci $raccourciSignale,
        public string $champDebut,
        public string $champFin,
        public ?string $erreurDebut,
        public ?string $erreurFin,
    ) {
    }

    /**
     * @param \DateTimeImmutable|null $premiereOperation exclues et opérations sur titres comprises (RG-278) ; `null` sans opération
     */
    public static function resoudre(ChoixPeriode $choix, \DateTimeImmutable $aujourdhui, ?\DateTimeImmutable $premiereOperation): self
    {
        $jour = $aujourdhui->format('Y-m-d');
        $premier = $premiereOperation?->format('Y-m-d');

        // RG-276 : un raccourci qui ne commencerait pas après la première opération n'est pas proposé.
        $proposes = [];
        foreach (Raccourci::cases() as $raccourci) {
            if (null !== $premier && $raccourci->debut($aujourdhui)->format('Y-m-d') > $premier) {
                $proposes[] = $raccourci;
            }
        }
        $depuisLeDebut = new self($aujourdhui, null, $proposes, null, $premier ?? $jour, $jour, null, null);

        if (null !== $choix->raccourci) {
            if (!\in_array($choix->raccourci, $proposes, true)) {
                return $depuisLeDebut;
            }
            $debut = $choix->raccourci->debut($aujourdhui)->format('Y-m-d');

            return new self($aujourdhui, self::periode($debut, $jour, $jour), $proposes, $choix->raccourci, $debut, $jour, null, null);
        }

        if (null === $choix->debut && null === $choix->fin) {
            return $depuisLeDebut;
        }

        $debut = self::date($choix->debut ?? '');
        $fin = self::date($choix->fin ?? '');
        $erreurDebut = match (true) {
            null === $debut => self::DEBUT_INVALIDE,
            null !== $premiereOperation && $debut < $premier => \sprintf(self::DEBUT_TROP_ANCIEN, $premiereOperation->format('d/m/Y')),
            default => null,
        };
        $erreurFin = match (true) {
            null === $fin => self::FIN_INVALIDE,
            $fin > $jour => self::FIN_FUTURE,
            default => null,
        };
        if (null === $erreurDebut && null === $erreurFin && $debut > $fin) {
            $erreurDebut = self::DEBUT_APRES_FIN;
        }

        if (null !== $erreurDebut || null !== $erreurFin) {
            // « Les chiffres sont affichés depuis le début. » n'est dit qu'une fois, sous le premier champ en erreur.
            if (null !== $erreurDebut) {
                $erreurDebut .= ' '.self::DEPUIS_LE_DEBUT;
            } else {
                $erreurFin .= ' '.self::DEPUIS_LE_DEBUT;
            }

            return new self($aujourdhui, null, $proposes, null, $debut ?? '', $fin ?? '', $erreurDebut, $erreurFin);
        }

        // RG-277 : saisir les dates de « Depuis le début » a le même effet.
        if ($debut === $premier && $fin === $jour) {
            return $depuisLeDebut;
        }

        $signale = $fin === $jour
            ? array_find($proposes, static fn (Raccourci $r): bool => $r->debut($aujourdhui)->format('Y-m-d') === $debut)
            : null;

        return new self($aujourdhui, self::periode($debut, $fin, $jour), $proposes, $signale, $debut, $fin, null, null);
    }

    /**
     * Les dates sont construites comme celles lues en base, depuis « AAAA-MM-JJ », pour être comparables à elles.
     */
    private static function periode(string $debut, string $fin, string $aujourdhui): Periode
    {
        return new Periode(new \DateTimeImmutable($debut), new \DateTimeImmutable($fin), $fin === $aujourdhui);
    }

    /**
     * La date « AAAA-MM-JJ » telle qu'écrite si elle existe, sinon `null` : « 2025-02-31 » est refusé au lieu d'être décalé.
     */
    private static function date(string $texte): ?string
    {
        if (1 !== preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $texte, $morceaux)) {
            return null;
        }

        return checkdate((int) $morceaux[2], (int) $morceaux[3], (int) $morceaux[1]) ? $texte : null;
    }
}
