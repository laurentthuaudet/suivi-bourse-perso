<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste;

use App\Portefeuille\Periode\ChoixPeriode;
use App\Portefeuille\Periode\Raccourci;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tri par colonne, recherche et période de la liste des lignes, tels qu'ils figurent dans l'adresse de la page (RG-69, RG-73, RG-77, RG-298) :
 * `?tri=<colonne>.<sens>&q=<texte>`, suivi des paramètres de la période (ChoixPeriode). Toute valeur inconnue ou invalide du tri et de la
 * recherche est ignorée, sans message ; la période est gardée telle que demandée.
 */
final readonly class EtatListe
{
    public const int RECHERCHE_MAX = 100;

    public function __construct(
        public ?ColonneTri $colonne = null,
        public SensTri $sens = SensTri::Croissant,
        public string $recherche = '',
        public ChoixPeriode $periode = new ChoixPeriode(),
    ) {
    }

    public static function depuisRequete(Request $request): self
    {
        $parametres = $request->query->all();
        $tri = $parametres['tri'] ?? null;
        $q = $parametres['q'] ?? null;

        $colonne = null;
        $sens = SensTri::Croissant;
        if (\is_string($tri) && 2 === \count($morceaux = explode('.', $tri))) {
            $colonne = ColonneTri::tryFrom($morceaux[0]);
            $sensLu = SensTri::tryFrom($morceaux[1]);
            if (null === $colonne || null === $sensLu) {
                $colonne = null;
            } else {
                $sens = $sensLu;
            }
        }

        $recherche = \is_string($q) && mb_check_encoding($q, 'UTF-8') ? mb_substr($q, 0, self::RECHERCHE_MAX) : '';

        return new self($colonne, $sens, $recherche, ChoixPeriode::depuisParametres($parametres));
    }

    public function estTrie(): bool
    {
        return null !== $this->colonne;
    }

    /**
     * RG-73 : mots saisis ; vide pour un champ vide ou ne contenant que des espaces.
     *
     * @return list<string>
     */
    public function mots(): array
    {
        $mots = preg_split('/\s+/u', $this->recherche, -1, \PREG_SPLIT_NO_EMPTY);

        return false === $mots ? [] : $mots;
    }

    public function filtreActif(): bool
    {
        return [] !== $this->mots();
    }

    /**
     * Valeur du paramètre « tri » : colonne et sens en cours, vide dans l'ordre par défaut.
     */
    public function ordre(): string
    {
        return null === $this->colonne ? '' : $this->colonne->value.'.'.$this->sens->value;
    }

    /**
     * RG-69 : valeur du paramètre « tri » d'un clic sur l'en-tête de la colonne.
     */
    public function ordreSuivant(ColonneTri $colonne): string
    {
        $sens = $colonne === $this->colonne ? $this->sens->inverse() : $colonne->premierSens();

        return $colonne->value.'.'.$sens->value;
    }

    /**
     * RG-72 : sens du tri de cette colonne, `null` si la liste n'est pas triée par elle.
     */
    public function sensDe(ColonneTri $colonne): ?SensTri
    {
        return $colonne === $this->colonne ? $this->sens : null;
    }

    public function sansTri(): self
    {
        return clone($this, ['colonne' => null, 'sens' => SensTri::Croissant]);
    }

    public function sansRecherche(): self
    {
        return clone($this, ['recherche' => '']);
    }

    /**
     * RG-276 : mêmes tri et recherche avec la période d'un raccourci, ou « Depuis le début » (`null`).
     */
    public function avecRaccourci(?Raccourci $raccourci): self
    {
        return clone($this, ['periode' => new ChoixPeriode($raccourci)]);
    }

    /**
     * Paramètres d'adresse de la liste et du panneau ; aucun dans l'ordre par défaut, sans recherche, depuis le début (RG-77, RG-298).
     *
     * @return array<string, string>
     */
    public function parametres(): array
    {
        $parametres = [];
        if (null !== $this->colonne) {
            $parametres['tri'] = $this->ordre();
        }
        if ('' !== $this->recherche) {
            $parametres['q'] = $this->recherche;
        }

        return $parametres + $this->periode->parametres();
    }
}
