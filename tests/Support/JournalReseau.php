<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Facebook\WebDriver\Remote\RemoteWebDriver;

/**
 * Requêtes vues par Chrome (journal « performance » du pilote) : adresse, statut reçu ou erreur réseau (net::ERR_…) de chacune.
 *
 * Sert à deux choses : joindre le détail des requêtes au message d'un test en échec, et reconnaître une connexion perdue entre Chrome
 * et le serveur de l'application (serveur PHP intégré, un seul processus, sous Windows : la connexion échoue parfois en net::ERR_CONNECTION_TIMED_OUT
 * ou net::ERR_CONNECTION_RESET sans que l'application ait reçu quoi que ce soit). Les erreurs vers un autre serveur (celui des pannes simulées) ne comptent pas.
 *
 * Deux niveaux de certitude : toute connexion perdue suffit à refaire une lecture (GET), mais seul net::ERR_CONNECTION_TIMED_OUT sur une requête autre que GET (la connexion
 * n'a jamais été établie) garantit que le serveur n'a rien reçu : avec RESET, CLOSED, ABORTED ou EMPTY_RESPONSE, un envoi (POST) a pu être traité,
 * et le refaire créerait un doublon.
 */
final class JournalReseau
{
    private const string PERTE = '/^net::ERR_(CONNECTION_(TIMED_OUT|RESET|CLOSED|ABORTED)|EMPTY_RESPONSE|SOCKET_NOT_CONNECTED)$/';

    /** @var list<string> */
    private array $lignes = [];

    /** @var array<string, string> */
    private array $requetes = [];

    private ?int $debut = null;
    private int $pertes = 0;
    private int $pertesAcquittees = 0;
    private int $delaisDepasses = 0;
    private int $delaisAcquittes = 0;

    private function __construct(private readonly RemoteWebDriver $pilote, private readonly string $origine)
    {
    }

    /**
     * Journal vide : ce que Chrome a déjà noté est écarté.
     */
    public static function demarrer(RemoteWebDriver $pilote, string $origine): self
    {
        $pilote->manage()->getLog('performance');

        return new self($pilote, $origine);
    }

    /**
     * Une connexion à l'application a été perdue depuis le dernier appel à acquitter().
     */
    public function connexionPerdue(): bool
    {
        $this->lire();

        return $this->pertes > $this->pertesAcquittees;
    }

    /**
     * Une requête d'envoi (autre que GET) vers l'application n'a pas pu établir sa connexion (délai dépassé) depuis le dernier appel à acquitter() :
     * le serveur n'a rien reçu, l'envoi peut être refait. Un délai dépassé sur un GET (fichier, page suivant une redirection) n'est pas compté :
     * il ne prouve rien sur l'envoi, que le serveur a pu traiter.
     */
    public function delaiDeConnexionDepasse(): bool
    {
        $this->lire();

        return $this->delaisDepasses > $this->delaisAcquittes;
    }

    public function acquitter(): void
    {
        $this->lire();
        $this->pertesAcquittees = $this->pertes;
        $this->delaisAcquittes = $this->delaisDepasses;
    }

    public function texte(): string
    {
        $this->lire();

        return implode("\n", $this->lignes);
    }

    private function lire(): void
    {
        try {
            $entrees = $this->pilote->manage()->getLog('performance');
        } catch (\Throwable $e) {
            $this->lignes[] = 'Journal réseau illisible : '.strtok($e->getMessage(), "\n");

            return;
        }

        foreach ($entrees as $brut) {
            $entree = self::tableau($brut);
            $message = self::tableau(self::tableau(json_decode(self::texteDe($entree['message'] ?? null), true))['message'] ?? null);
            $parametres = self::tableau($message['params'] ?? null);
            $identifiant = self::texteDe($parametres['requestId'] ?? null);
            $requete = self::tableau($parametres['request'] ?? null);
            $adresse = $this->requetes[$identifiant] ?? '?';
            // Les fichiers de l'application (« /assets/ ») ne sont notés que s'ils échouent.
            $fichier = str_contains($adresse, '/assets/');

            switch ($message['method'] ?? null) {
                case 'Network.requestWillBeSent':
                    $this->requetes[$identifiant] = self::texteDe($requete['method'] ?? null).' '.self::texteDe($requete['url'] ?? null);
                    $resume = str_contains($this->requetes[$identifiant], '/assets/') ? null : 'envoi '.$this->requetes[$identifiant];
                    break;
                case 'Network.responseReceived':
                    $statut = self::texteDe(self::tableau($parametres['response'] ?? null)['status'] ?? null);
                    $resume = $fichier && str_starts_with($statut, '2') ? null : 'statut '.$statut.' '.$adresse;
                    break;
                case 'Network.loadingFailed':
                    $erreur = self::texteDe($parametres['errorText'] ?? null);
                    $annulee = true === ($parametres['canceled'] ?? null);
                    $resume = 'ÉCHEC '.$erreur.($annulee ? ' (annulée)' : '').' '.$adresse;
                    if (!$annulee && 1 === preg_match(self::PERTE, $erreur) && str_contains($adresse, ' '.$this->origine)) {
                        ++$this->pertes;
                        if ('net::ERR_CONNECTION_TIMED_OUT' === $erreur && !str_starts_with($adresse, 'GET ')) {
                            ++$this->delaisDepasses;
                        }
                    }
                    break;
                default:
                    $resume = null;
            }

            if (null !== $resume) {
                $instant = $entree['timestamp'] ?? null;
                $instant = \is_int($instant) ? $instant : 0;
                $this->debut ??= $instant;
                $this->lignes[] = \sprintf('+%5d ms  %s', $instant - $this->debut, $resume);
            }
        }
    }

    /**
     * @return array<mixed>
     */
    private static function tableau(mixed $valeur): array
    {
        return \is_array($valeur) ? $valeur : [];
    }

    private static function texteDe(mixed $valeur): string
    {
        return \is_scalar($valeur) ? \sprintf('%s', $valeur) : '?';
    }
}
