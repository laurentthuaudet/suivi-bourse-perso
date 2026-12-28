<?php

declare(strict_types=1);

namespace App\Cours;

use App\Decimal\Decimal;
use App\Entity\Ligne;
use BcMath\Number;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Historique quotidien d'une action par l'API « chart » de Yahoo Finance, avec ses divisions (RG-180, RG-190).
 *
 * Yahoo corrige tous ses cours des divisions jusqu'à aujourd'hui, quelle que soit la période : la demande va donc toujours jusqu'à demain,
 * et le cours coté chaque jour est reconstitué avec les divisions de la réponse postérieures à ce jour. La période du plan n'est appliquée
 * qu'ensuite, sur la réponse. Le cours corrigé des dividendes (`adjclose`) n'est jamais lu.
 */
#[AsAlias(FournisseurHistoriqueLigne::class)]
final class YahooHistoriqueLigne implements FournisseurHistoriqueLigne
{
    /** Borne des premières demandes, comptée de leur lancement, puis, commune à toutes les lignes, borne de leurs suites, comptée de la première lecture. */
    private const float DUREE_MAX = 10.0;

    /** Chiffres significatifs d'une clôture lue : élimine le bruit des flottants simple précision de la source, sans rien arrondir avant la reconstitution (D1). */
    private const int CHIFFRES_CLOTURE = 7;

    /** @var list<\Generator<int, null, float, ReponseHistorique>> chaînes de demandes lancées et pas encore lues */
    private array $aLire = [];

    public function __construct(
        private readonly HttpClientInterface $yahooClient,
        private readonly ClockInterface $horloge,
    ) {
    }

    private static function chiffresSignificatifs(int|float $cloture): int|float
    {
        if (\is_int($cloture) || 0.0 === $cloture || !is_finite($cloture)) {
            return $cloture;
        }

        return round($cloture, max(0, self::CHIFFRES_CLOTURE - 1 - (int) floor(log10(abs($cloture)))));
    }

    public function demander(Ligne $ligne, PeriodeHistorique $periode): HistoriqueLigneAttendu
    {
        $chaine = $this->chaine($ligne, $periode);
        // Envoie la première demande.
        $chaine->current();
        $this->aLire[] = $chaine;

        return new HistoriqueLigneAttendu(function () use ($chaine): ReponseHistorique {
            if ($chaine->valid()) {
                $this->poursuivre();
            }

            return $chaine->getReturn();
        });
    }

    /**
     * À la première lecture, les suites de toutes les lignes partent ensemble, une vague après l'autre. Leur borne ne commence qu'ici :
     * l'attente d'une autre source depuis le lancement (la BCE met jusqu'à 14 s) ne la consomme pas. Les réponses déjà demandées,
     * elles, sont reçues pendant cette attente.
     */
    private function poursuivre(): void
    {
        $fin = HorlogeEnSecondes::maintenant($this->horloge) + self::DUREE_MAX;
        $chaines = $this->aLire;
        $this->aLire = [];

        while ([] !== $chaines) {
            foreach ($chaines as $rang => $chaine) {
                $chaine->send($fin);
                if (!$chaine->valid()) {
                    unset($chaines[$rang]);
                }
            }
        }
    }

    /**
     * Demandes successives d'une ligne : après chaque envoi, la chaîne attend d'être reprise pour lire la réponse, et reçoit alors la borne
     * de la demande suivante.
     *
     * @return \Generator<int, null, float, ReponseHistorique>
     */
    private function chaine(Ligne $ligne, PeriodeHistorique $periode): \Generator
    {
        $fin = HorlogeEnSecondes::maintenant($this->horloge) + self::DUREE_MAX;
        $ticker = TickerYahoo::depuisSymbole($ligne->symbole);
        if (null !== $ticker) {
            $premiere = $this->chart($ticker, $periode, $fin);
            $fin = yield;
            $reponse = self::lireChart($premiere);
            // Symbole sans cours chez Yahoo : le code ISIN en secours, comme pour le dernier cours. Des cours hors de la période demandée
            // ne comptent pas : le secours retrouverait la même action et ferait deux demandes de plus pour rien.
            if (IssueHistorique::SansResultat !== $reponse->issue) {
                return self::dansLaPeriode($reponse, $periode);
            }
        }

        $recherche = $this->rechercher($ligne->isin, $fin);
        $fin = yield;
        if (null === $recherche) {
            return ReponseHistorique::echec();
        }
        try {
            $donnees = $recherche->toArray();
        } catch (ExceptionInterface) {
            return ReponseHistorique::echec();
        }
        $ticker = TickerYahoo::depuisRecherche($donnees);
        if (null === $ticker) {
            return ReponseHistorique::sansResultat();
        }

        $seconde = $this->chart($ticker, $periode, $fin);
        yield;

        return self::dansLaPeriode(self::lireChart($seconde), $periode);
    }

    private function rechercher(string $isin, float $fin): ?ResponseInterface
    {
        return $this->lancer('/v1/finance/search', ['q' => $isin, 'quotesCount' => 5, 'newsCount' => 0], $fin);
    }

    private function chart(string $ticker, PeriodeHistorique $periode, float $fin): ?ResponseInterface
    {
        $debut = new \DateTimeImmutable($periode->du->format('Y-m-d'), new \DateTimeZone('Europe/Paris'));

        return $this->lancer('/v8/finance/chart/'.rawurlencode($ticker), [
            'period1' => $debut->getTimestamp(),
            'period2' => $this->horloge->now()->modify('+1 day')->getTimestamp(),
            'interval' => '1d',
            'events' => 'split',
        ], $fin);
    }

    /**
     * @param array<string, int|string> $parametres
     */
    private function lancer(string $chemin, array $parametres, float $fin): ?ResponseInterface
    {
        $reste = $fin - HorlogeEnSecondes::maintenant($this->horloge);
        if ($reste <= 0) {
            return null;
        }

        try {
            return $this->yahooClient->request('GET', $chemin, ['query' => $parametres, 'max_duration' => $reste, 'timeout' => $reste]);
        } catch (ExceptionInterface) {
            return null;
        }
    }

    private static function lireChart(?ResponseInterface $reponse): ReponseHistorique
    {
        if (null === $reponse) {
            return ReponseHistorique::echec();
        }

        try {
            if (404 === $reponse->getStatusCode()) {
                return ReponseHistorique::sansResultat();
            }
            $donnees = $reponse->toArray();
        } catch (ExceptionInterface) {
            return ReponseHistorique::echec();
        }

        $resultat = ReponseYahoo::chemin($donnees, 'chart', 'result', 0);
        if (!\is_array($resultat)) {
            return 'Not Found' === ReponseYahoo::chemin($donnees, 'chart', 'error', 'code') ? ReponseHistorique::sansResultat() : ReponseHistorique::echec();
        }

        $devise = ReponseYahoo::chemin($resultat, 'meta', 'currency');
        $fuseau = ReponseYahoo::chemin($resultat, 'meta', 'exchangeTimezoneName');
        if (!\is_string($devise) || !\is_string($fuseau)) {
            return ReponseHistorique::echec();
        }
        try {
            $fuseauBourse = new \DateTimeZone($fuseau);
        } catch (\Exception) {
            return ReponseHistorique::echec();
        }

        $divisions = self::divisions($resultat, $fuseauBourse);
        if (null === $divisions) {
            return ReponseHistorique::echec();
        }

        $horodatages = $resultat['timestamp'] ?? null;
        $clotures = ReponseYahoo::chemin($resultat, 'indicators', 'quote', 0, 'close');
        if (null === $horodatages) {
            return ReponseHistorique::sansResultat();
        }
        if (!\is_array($horodatages) || !\is_array($clotures)) {
            return ReponseHistorique::echec();
        }

        $cours = self::cours($horodatages, $clotures, $divisions, $fuseauBourse, $devise);
        if ([] === $cours) {
            return ReponseHistorique::sansResultat();
        }

        return ReponseHistorique::obtenu(TickerYahoo::devise($devise), $cours, $divisions);
    }

    /**
     * Ne garde que la période du plan : les cours de ses jours et les divisions à partir de son début ; sans cours, sans résultat.
     */
    private static function dansLaPeriode(ReponseHistorique $reponse, PeriodeHistorique $periode): ReponseHistorique
    {
        if (!$reponse->estObtenu()) {
            return $reponse;
        }

        $debut = $periode->du->format('Y-m-d');
        $fin = $periode->au?->format('Y-m-d');
        $cours = array_filter($reponse->cours, static fn (Number $valeur, string $jour): bool => $jour >= $debut && (null === $fin || $jour < $fin), \ARRAY_FILTER_USE_BOTH);
        if ([] === $cours) {
            return ReponseHistorique::sansResultat();
        }
        $divisions = array_values(array_filter($reponse->divisions, static fn (DivisionPubliee $d): bool => $d->jour >= $debut));

        return ReponseHistorique::obtenu($reponse->devise ?? throw new \LogicException('Devise absente.'), $cours, $divisions);
    }

    /**
     * Divisions publiées, triées par jour ; `null` si l'une est illisible (numérateur ou dénominateur absent, nul ou négatif) : la reconstitution
     * des cours serait fausse (RG-190).
     *
     * @param array<mixed> $resultat
     *
     * @return list<DivisionPubliee>|null
     */
    private static function divisions(array $resultat, \DateTimeZone $fuseau): ?array
    {
        $splits = ReponseYahoo::chemin($resultat, 'events', 'splits');
        if (null === $splits) {
            return [];
        }
        if (!\is_array($splits)) {
            return null;
        }

        $divisions = [];
        foreach ($splits as $split) {
            if (!\is_array($split) || !\is_int($split['date'] ?? null)) {
                return null;
            }
            $numerateur = self::nombre($split['numerator'] ?? null);
            $denominateur = self::nombre($split['denominator'] ?? null);
            if (null === $numerateur || null === $denominateur || $numerateur->compare(0) <= 0 || $denominateur->compare(0) <= 0) {
                return null;
            }
            $divisions[] = new DivisionPubliee(new \DateTimeImmutable('@'.$split['date'])->setTimezone($fuseau)->format('Y-m-d'), $numerateur, $denominateur);
        }
        usort($divisions, static fn (DivisionPubliee $a, DivisionPubliee $b): int => $a->jour <=> $b->jour);

        return $divisions;
    }

    private static function nombre(mixed $valeur): ?Number
    {
        return \is_int($valeur) || \is_float($valeur) ? Decimal::depuisNombre($valeur) : null;
    }

    /**
     * Cours coté chaque jour : clôture corrigée par Yahoo × numérateurs ÷ dénominateurs des divisions strictement postérieures au jour (D1).
     *
     * @param array<mixed>          $horodatages
     * @param array<mixed>          $clotures
     * @param list<DivisionPubliee> $divisions
     *
     * @return array<string, Number>
     */
    private static function cours(array $horodatages, array $clotures, array $divisions, \DateTimeZone $fuseau, string $devise): array
    {
        $cours = [];
        foreach ($horodatages as $rang => $horodatage) {
            $cloture = $clotures[$rang] ?? null;
            if (!\is_int($horodatage) || !(\is_int($cloture) || \is_float($cloture))) {
                continue;
            }
            $valeur = Decimal::depuisNombre(self::chiffresSignificatifs($cloture));
            if (null === $valeur || $valeur->compare(0) <= 0) {
                continue;
            }

            $jour = new \DateTimeImmutable('@'.$horodatage)->setTimezone($fuseau)->format('Y-m-d');
            $numerateurs = new Number(1);
            $denominateurs = new Number(1);
            foreach ($divisions as $division) {
                if ($division->jour > $jour) {
                    $numerateurs = $numerateurs->mul($division->numerateur);
                    $denominateurs = $denominateurs->mul($division->denominateur);
                }
            }
            $valeur = $valeur->mul($numerateurs)->div($denominateurs, 12);
            $cours[$jour] = TickerYahoo::enUniteMonetaire($valeur, $devise)[0]->round(6);
        }
        ksort($cours);

        return $cours;
    }
}
