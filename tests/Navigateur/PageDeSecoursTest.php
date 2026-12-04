<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Tests\Support\ServeurPannes;
use Facebook\WebDriver\WebDriverBy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Page de secours (RG-43) : quand la boîte de dialogue ne peut pas s'afficher, le même contenu s'ouvre dans une page.
 * « Cn » renvoie au n-ième cas limite de la proposition (confirmer-par-boite-de-dialogue).
 */
final class PageDeSecoursTest extends NavigateurTestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function boites(): iterable
    {
        yield 'suppression d\'un import' => ['suppression'];
        yield 'import d\'un fichier' => ['import'];
        yield 'ratio d\'une division' => ['ratio'];
    }

    #[DataProvider('boites')]
    #[TestDox('RG-43 — Boîte de dialogue indisponible : le bouton ouvre une page avec le même contenu et les mêmes boutons, « Annuler » revient à la page d\'origine, rien n\'est modifié (scénario, C9)')]
    public function testRG43BoiteIndisponible(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        $avant = $this->etat();
        $this->injecterAvantChargement('HTMLDialogElement.prototype.showModal = undefined;');
        $this->navigateur->request('GET', $b['page']);

        $this->cliquer($b['ouvreur']);
        $this->attendrePageDeSecours($b['titre']);

        self::assertFalse($this->boiteOuverte());
        self::assertSame($b['action'], $this->pilote()->findElement(WebDriverBy::cssSelector('body > turbo-frame#boite [data-boite-action]'))->getText());
        $this->pilote()->findElement(WebDriverBy::cssSelector('body > turbo-frame#boite #annuler'))->click();
        $this->attendre(fn (): bool => str_ends_with($this->navigateur->getCurrentURL(), $b['page']), 'Retour à la page d\'origine.');
        self::assertCount(0, $this->pilote()->findElements(WebDriverBy::cssSelector('body > turbo-frame#boite')));
        self::assertSame($avant, $this->etat());
    }

    #[TestDox('RG-43 — Page de secours, suppression : mêmes effets que dans la boîte (C9)')]
    public function testRG43SecoursSuppression(): void
    {
        $b = $this->preparerBoite('suppression');
        $this->injecterAvantChargement('HTMLDialogElement.prototype.showModal = undefined;');
        $this->navigateur->request('GET', $b['page']);
        $this->cliquer($b['ouvreur']);
        $this->attendrePageDeSecours($b['titre']);

        $this->pilote()->findElement(WebDriverBy::cssSelector('body > turbo-frame#boite [data-boite-action]'))->click();

        $this->attendreMessageDeLaPage('Import supprimé : 2 opération(s) et 1 ligne(s) supprimée(s).');
        self::assertSame(0, $this->nombreImports());
    }

    #[TestDox('RG-43 — Page de secours, import : mêmes effets, et une erreur s\'affiche sur la page de secours (C9)')]
    public function testRG43SecoursImport(): void
    {
        $b = $this->preparerBoite('import');
        $this->injecterAvantChargement('HTMLDialogElement.prototype.showModal = undefined;');
        $this->navigateur->request('GET', $b['page']);
        $this->cliquer($b['ouvreur']);
        $this->attendrePageDeSecours($b['titre']);

        $this->pilote()->findElement(WebDriverBy::cssSelector('body > turbo-frame#boite [data-boite-action]'))->click();
        $this->attendre(fn (): bool => str_contains($this->texteErreursDeLaPage(), 'Choisissez un fichier à importer.'), 'Erreur absente de la page de secours.');
        self::assertSame('Importer des exports', $this->pilote()->findElement(WebDriverBy::cssSelector('body > turbo-frame#boite h1'))->getText());

        $this->pilote()->findElement(WebDriverBy::cssSelector('body > turbo-frame#boite input[type=file]'))->sendKeys($this->exportEuros());
        $this->pilote()->findElement(WebDriverBy::cssSelector('body > turbo-frame#boite [data-boite-action]'))->click();

        $this->attendreMessageDeLaPage('9 opération(s) importée(s), 0 déjà présente(s) ignorée(s).');
        self::assertSame(9, $this->nombreOperations());
    }

    #[TestDox('RG-43 — Page de secours, ratio : mêmes effets, et une erreur s\'affiche sur la page de secours (C9)')]
    public function testRG43SecoursRatio(): void
    {
        $b = $this->preparerBoite('ratio');
        $this->injecterAvantChargement('HTMLDialogElement.prototype.showModal = undefined;');
        $this->navigateur->request('GET', $b['page']);
        $this->cliquer($b['ouvreur']);
        $this->attendrePageDeSecours($b['titre']);
        $champ = $this->pilote()->findElement(WebDriverBy::cssSelector('body > turbo-frame#boite input[type=text]'));

        $champ->clear();
        $champ->sendKeys('abc');
        $this->pilote()->findElement(WebDriverBy::cssSelector('body > turbo-frame#boite [data-boite-action]'))->click();
        $this->attendre(fn (): bool => str_contains($this->texteErreursDeLaPage(), 'Le ratio doit être un nombre strictement positif.'), 'Erreur absente de la page de secours.');
        $champ = $this->pilote()->findElement(WebDriverBy::cssSelector('body > turbo-frame#boite input[type=text]'));
        $champ->clear();
        $champ->sendKeys('20');
        $this->pilote()->findElement(WebDriverBy::cssSelector('body > turbo-frame#boite [data-boite-action]'))->click();

        $this->attendreMessageDeLaPage('Ratio de division enregistré.');
        self::assertSame('20.000000', $this->etat()[2]);
    }

    #[DataProvider('boites')]
    #[TestDox('RG-43 — Contenu impossible à charger dans la boîte : la page de secours est ouverte (C8)')]
    public function testRG43ContenuImpossibleACharger(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        $this->navigateur->request('GET', $b['page']);
        $this->script(\sprintf(<<<'JS'
            document.addEventListener('turbo:before-fetch-request', (event) => {
                if (event.target instanceof HTMLFormElement && event.target.dataset.turboFrame === 'boite') {
                    event.detail.url = new URL(%s);
                }
            });
            JS, json_encode(ServeurPannes::adresseInjoignable(), \JSON_THROW_ON_ERROR)));

        $this->cliquerOuvreur($b['ouvreur']);

        $this->attendrePageDeSecours($b['titre']);
        self::assertFalse($this->boiteOuverte());
    }

    #[DataProvider('boites')]
    #[TestDox('RG-43 — Application arrêtée au clic d\'ouverture : la page d\'erreur habituelle du navigateur, rien n\'est enregistré (C11)')]
    public function testRG43ApplicationArretee(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        $avant = $this->etat();
        $this->navigateur->request('GET', $b['page']);
        $options = ['hostname' => '127.0.0.1', 'port' => self::PORT, 'env' => ['APP_ENV' => 'test', 'TEST_TOKEN' => self::TOKEN]];

        $this->attendreBoitePrete();
        self::$webServerManager?->quit();
        self::$webServerManager = null;
        try {
            $this->cliquer($b['ouvreur']);
            $this->attendre(fn (): bool => str_contains($this->navigateur->getPageSource(), 'ERR_CONNECTION_REFUSED'), 'Page d\'erreur du navigateur absente.');
        } finally {
            self::startWebServer($options);
        }

        self::assertSame($avant, $this->etat());
    }

    #[DataProvider('boites')]
    #[TestDox('RG-43 — Connexion coupée pendant la réponse à l\'ouverture : la page de secours est ouverte (C8)')]
    public function testRG43ReponseCoupeeALOuverture(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        $this->pannes->demarrer();
        $this->navigateur->request('GET', $b['page']);
        $this->redirigerLOuverture(ServeurPannes::adresse('/coupee'));

        $this->cliquerOuvreur($b['ouvreur']);

        $this->attendrePageDeSecours($b['titre']);
        self::assertFalse($this->boiteOuverte());
    }

    #[DataProvider('boites')]
    #[TestDox('RG-43 — Application en erreur (500) au clic d\'ouverture : la page d\'erreur habituelle s\'affiche, rien n\'est enregistré (C11)')]
    public function testRG43ErreurInterneALOuverture(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        $avant = $this->etat();
        $this->pannes->demarrer();
        $this->navigateur->request('GET', $b['page']);
        $this->redirigerLOuverture(ServeurPannes::adresse('/erreur-500'));

        $this->cliquerOuvreur($b['ouvreur']);

        $this->attendre(fn (): bool => str_contains($this->navigateur->getPageSource(), 'Erreur interne'), 'Page d\'erreur absente.');
        self::assertSame($avant, $this->etat());
    }

    private function redirigerLOuverture(string $adresse): void
    {
        $this->script(\sprintf(<<<'JS'
            document.addEventListener('turbo:before-fetch-request', (event) => {
                if (event.target instanceof HTMLFormElement && event.target.dataset.turboFrame === 'boite') {
                    event.detail.url = new URL(%s);
                }
            });
            JS, json_encode($adresse, \JSON_THROW_ON_ERROR)));
    }

    private function attendrePageDeSecours(string $titre): void
    {
        $this->attendre(
            fn (): bool => [] !== $this->pilote()->findElements(WebDriverBy::cssSelector('body > turbo-frame#boite h1')),
            'La page de secours ne s\'est pas ouverte.',
        );
        self::assertSame($titre, $this->pilote()->findElement(WebDriverBy::cssSelector('body > turbo-frame#boite h1'))->getText());
    }

    private function texteErreursDeLaPage(): string
    {
        $texte = $this->script('const e = document.getElementById("erreurs"); return e ? e.textContent : ""');

        return \is_string($texte) ? $texte : '';
    }
}
