<?php

declare(strict_types=1);

namespace App\Tests\Unit\Support;

use App\Tests\Support\JournalReseau;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Journal réseau des tests navigateur : reconnaît une connexion perdue vers l'application (et elle seule) et résume les requêtes.
 */
final class JournalReseauTest extends TestCase
{
    private const string ORIGINE = 'http://127.0.0.1:9080/';

    /**
     * @return iterable<string, array{string, bool, bool, bool}>
     */
    public static function echecs(): iterable
    {
        yield 'délai dépassé' => ['net::ERR_CONNECTION_TIMED_OUT', false, true, false];
        yield 'connexion réinitialisée' => ['net::ERR_CONNECTION_RESET', false, true, false];
        yield 'connexion fermée' => ['net::ERR_CONNECTION_CLOSED', false, true, false];
        yield 'connexion interrompue' => ['net::ERR_CONNECTION_ABORTED', false, true, false];
        yield 'réponse vide' => ['net::ERR_EMPTY_RESPONSE', false, true, false];
        yield 'requête annulée par la page' => ['net::ERR_CONNECTION_RESET', true, false, false];
        yield 'délai annulé par la page' => ['net::ERR_CONNECTION_TIMED_OUT', true, false, false];
        yield 'autre erreur' => ['net::ERR_FAILED', false, false, false];
        yield 'serveur absent (panne simulée)' => ['net::ERR_CONNECTION_REFUSED', false, false, false];
    }

    #[DataProvider('echecs')]
    #[TestDox('Une connexion perdue vers l\'application est reconnue (l\'envoi, lui, relève de testEnvoiRefaisableSelonLaMethode), pas les autres échecs')]
    public function testConnexionPerdueVersLApplication(string $erreur, bool $annulee, bool $attendu, bool $envoiRefaisable): void
    {
        $journal = $this->journal([
            $this->evenement('Network.requestWillBeSent', ['requestId' => '1', 'request' => ['method' => 'GET', 'url' => self::ORIGINE.'import']]),
            $this->evenement('Network.loadingFailed', ['requestId' => '1', 'errorText' => $erreur, 'canceled' => $annulee]),
        ]);

        self::assertSame($attendu, $journal->connexionPerdue());
        self::assertSame($envoiRefaisable, $journal->delaiDeConnexionDepasse());
    }

    /**
     * @return iterable<string, array{string, bool, bool}>
     */
    public static function delaisParMethode(): iterable
    {
        yield 'délai sur le POST lui-même' => ['POST', true, true];
        yield 'délai sur un PUT' => ['PUT', true, true];
        yield 'délai sur un GET seul' => ['GET', true, false];
        yield 'réinitialisation sur le POST' => ['POST', false, false];
    }

    #[DataProvider('delaisParMethode')]
    #[TestDox('Un envoi n\'est refait que sur une perte de la requête d\'envoi elle-même : un GET perdu ne prouve rien (C8)')]
    public function testEnvoiRefaisableSelonLaMethode(string $methode, bool $delai, bool $refaisable): void
    {
        $journal = $this->journal([
            $this->evenement('Network.requestWillBeSent', ['requestId' => '1', 'request' => ['method' => $methode, 'url' => self::ORIGINE.'import']]),
            $this->evenement('Network.loadingFailed', ['requestId' => '1', 'errorText' => $delai ? 'net::ERR_CONNECTION_TIMED_OUT' : 'net::ERR_CONNECTION_RESET', 'canceled' => false]),
        ]);

        self::assertSame($refaisable, $journal->delaiDeConnexionDepasse());
        self::assertTrue($journal->connexionPerdue());
    }

    #[TestDox('Un GET perdu après un POST traité ne fait pas refaire l\'envoi, mais une perte du POST le fait (C8)')]
    public function testGetApresPost(): void
    {
        $journal = $this->journal([
            $this->evenement('Network.requestWillBeSent', ['requestId' => '1', 'request' => ['method' => 'POST', 'url' => self::ORIGINE.'import']]),
            $this->evenement('Network.responseReceived', ['requestId' => '1', 'response' => ['status' => 303]]),
            $this->evenement('Network.requestWillBeSent', ['requestId' => '2', 'request' => ['method' => 'GET', 'url' => self::ORIGINE.'portefeuille']]),
            $this->evenement('Network.loadingFailed', ['requestId' => '2', 'errorText' => 'net::ERR_CONNECTION_TIMED_OUT', 'canceled' => false]),
        ]);

        self::assertFalse($journal->delaiDeConnexionDepasse());
    }

    #[TestDox('Une erreur vers un autre serveur que l\'application (pannes simulées) n\'est pas une connexion perdue')]
    public function testAutreServeur(): void
    {
        $journal = $this->journal([
            $this->evenement('Network.requestWillBeSent', ['requestId' => '1', 'request' => ['method' => 'POST', 'url' => 'http://127.0.0.1:9081/coupee']]),
            $this->evenement('Network.loadingFailed', ['requestId' => '1', 'errorText' => 'net::ERR_CONNECTION_RESET', 'canceled' => false]),
        ]);

        self::assertFalse($journal->connexionPerdue());
        self::assertFalse($journal->delaiDeConnexionDepasse());
    }

    #[TestDox('Une connexion perdue acquittée n\'est plus signalée')]
    public function testAcquittement(): void
    {
        $journal = $this->journal([
            $this->evenement('Network.requestWillBeSent', ['requestId' => '1', 'request' => ['method' => 'POST', 'url' => self::ORIGINE]]),
            $this->evenement('Network.loadingFailed', ['requestId' => '1', 'errorText' => 'net::ERR_CONNECTION_TIMED_OUT', 'canceled' => false]),
        ]);

        self::assertTrue($journal->connexionPerdue());
        self::assertTrue($journal->delaiDeConnexionDepasse());
        $journal->acquitter();
        self::assertFalse($journal->connexionPerdue());
        self::assertFalse($journal->delaiDeConnexionDepasse());
    }

    #[TestDox('Le texte résume les requêtes : les fichiers de l\'application ne sont notés que s\'ils échouent')]
    public function testTexte(): void
    {
        $journal = $this->journal([
            $this->evenement('Network.requestWillBeSent', ['requestId' => '1', 'request' => ['method' => 'GET', 'url' => self::ORIGINE.'assets/app.js']]),
            $this->evenement('Network.responseReceived', ['requestId' => '1', 'response' => ['status' => 200]]),
            $this->evenement('Network.requestWillBeSent', ['requestId' => '2', 'request' => ['method' => 'POST', 'url' => self::ORIGINE.'import']]),
            $this->evenement('Network.responseReceived', ['requestId' => '2', 'response' => ['status' => 422]]),
            $this->evenement('Network.requestWillBeSent', ['requestId' => '3', 'request' => ['method' => 'GET', 'url' => self::ORIGINE.'assets/liste.js']]),
            $this->evenement('Network.loadingFailed', ['requestId' => '3', 'errorText' => 'net::ERR_CONNECTION_RESET', 'canceled' => false]),
        ]);

        $texte = $journal->texte();

        self::assertStringNotContainsString('app.js', $texte);
        self::assertStringContainsString('envoi POST '.self::ORIGINE.'import', $texte);
        self::assertStringContainsString('statut 422 POST '.self::ORIGINE.'import', $texte);
        self::assertStringContainsString('ÉCHEC net::ERR_CONNECTION_RESET GET '.self::ORIGINE.'assets/liste.js', $texte);
    }

    /**
     * @param list<array<string, mixed>> $entrees
     */
    private function journal(array $entrees): JournalReseau
    {
        $options = $this->createStub(WebDriverOptions::class);
        $options->method('getLog')->willReturnOnConsecutiveCalls([], $entrees, []);
        $pilote = $this->createStub(RemoteWebDriver::class);
        $pilote->method('manage')->willReturn($options);

        return JournalReseau::demarrer($pilote, self::ORIGINE);
    }

    /**
     * @param array<string, mixed> $parametres
     *
     * @return array<string, mixed>
     */
    private function evenement(string $methode, array $parametres): array
    {
        return ['timestamp' => 1000, 'message' => json_encode(['message' => ['method' => $methode, 'params' => $parametres]], \JSON_THROW_ON_ERROR)];
    }
}
