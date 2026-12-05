<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Import\ImportRefuse;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\JeuDEssai as Jeu;
use Facebook\WebDriver\WebDriverBy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Import de plusieurs fichiers dans un vrai Chrome et un vrai serveur PHP : seuls tests à passer par la réception
 * réelle de PHP (limites de 20 fichiers et de 8 Mo), donc seuls à prouver que ses avertissements n'apparaissent pas (D5).
 */
final class PlusieursFichiersTest extends NavigateurTestCase
{
    private const string PAGE_EXPIREE = 'La page a expiré : rechargez-la puis recommencez.';

    #[TestDox('RG-51, RG-57 — Deux fichiers choisis ensemble dans la boîte : importés, message « 2 fichiers importés… » sur la liste (scénario)')]
    public function testRG51DeuxFichiers(): void
    {
        $this->ouvrirLaBoite();
        $this->choisir([Classeur::operations(Jeu::operations()), Classeur::titres(Jeu::titres())], '');

        $this->envoyer('');

        $this->attendreMessageDeLaPage('2 fichiers importés : 11 opération(s) importée(s), 0 déjà présente(s) ignorée(s).');
        self::assertFalse($this->boiteOuverte());
        self::assertSame(2, $this->nombreImports());
        self::assertSame(11, $this->nombreOperations());
    }

    #[TestDox('RG-51, RG-57 — Page de secours : plusieurs fichiers acceptés, mêmes contrôles et message')]
    public function testRG51PageDeSecours(): void
    {
        $this->navigateur->request('GET', '/import');
        $this->choisir([Classeur::operations(Jeu::operations()), Classeur::titres(Jeu::titres())], 'body > turbo-frame#boite ');

        $this->envoyer('body > turbo-frame#boite ');

        $this->attendreMessageDeLaPage('2 fichiers importés : 11 opération(s) importée(s), 0 déjà présente(s) ignorée(s).');
        self::assertSame(2, $this->nombreImports());
    }

    /**
     * @return iterable<string, array{bool, int}>
     */
    public static function nombresDeFichiers(): iterable
    {
        foreach ([false, true] as $secours) {
            $ou = $secours ? 'page de secours' : 'boîte';
            yield \sprintf('RG-55 — 21 fichiers, %s', $ou) => [$secours, 21];
            yield \sprintf('RG-55 — 25 fichiers, %s', $ou) => [$secours, 25];
        }
    }

    #[DataProvider('nombresDeFichiers')]
    #[TestDox('RG-55, D5 — 21 ou 25 fichiers (PHP n\'en transmet que 20) : seul le message de RG-55, sans aucun avertissement de PHP, rien n\'est importé (scénario)')]
    public function testRG55TropDeFichiers(bool $secours, int $nombre): void
    {
        $racine = $this->preparer($secours);
        $fichiers = [];
        for ($i = 1; $i <= $nombre; ++$i) {
            $fichiers[] = Classeur::operations([Classeur::operation('N'.$i, '10/01/2021', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Acheter', 1, '10.00 EUR', -10)]);
        }
        $this->choisir($fichiers, $racine);

        $this->envoyer($racine);

        $this->attendreErreurs(ImportRefuse::TROP_DE_FICHIERS, $secours);
        self::assertSame(ImportRefuse::TROP_DE_FICHIERS, $this->erreurs($secours));
        $this->verifierAucunAvertissement();
        self::assertSame(0, $this->nombreOperations());
    }

    /**
     * @return iterable<string, array{bool, bool, string}>
     */
    public static function envoisTropVolumineux(): iterable
    {
        foreach ([false, true] as $secours) {
            foreach ([false, true] as $expiree) {
                $contexte = ($secours ? 'page de secours' : 'boîte').($expiree ? ', session expirée' : ', session valide');
                yield 'RG-56 — un fichier de 9 Mo, '.$contexte => [$secours, $expiree, 'un'];
                yield 'RG-56 — cinq fichiers de 1,9 Mo, '.$contexte => [$secours, $expiree, 'cinq'];
            }
        }
        yield 'RG-56 — quatre fichiers totalisant exactement 8 388 608 octets, boîte' => [false, false, 'exact'];
        yield 'RG-56 — quatre fichiers totalisant exactement 8 388 608 octets, page de secours' => [true, false, 'exact'];
    }

    #[DataProvider('envoisTropVolumineux')]
    #[TestDox('RG-56, RG-44, D5 — Envoi de plus de 8 Mo, un ou plusieurs fichiers, session expirée ou non : seul le message de RG-56, sans aucun avertissement de PHP (scénario)')]
    public function testRG56EnvoiTropVolumineux(bool $secours, bool $expiree, string $forme): void
    {
        $racine = $this->preparer($secours);
        $base = Classeur::operations(Jeu::operations());
        $fichiers = match ($forme) {
            'un' => [Classeur::aLaTaille($base, 9 * 1024 * 1024)],
            'cinq' => array_map(static fn (): string => Classeur::aLaTaille($base, 1_992_294), range(1, 5)),
            default => array_map(static fn (): string => Classeur::aLaTaille($base, 2_097_152), range(1, 4)),
        };
        $this->choisir($fichiers, $racine);
        if ($expiree) {
            $this->script('document.querySelector("'.$racine.'input[name$=\"[_token]\"]").remove()');
        }

        $this->envoyer($racine);

        $this->attendreErreurs(ImportRefuse::ENVOI_TROP_VOLUMINEUX, $secours);
        self::assertSame(ImportRefuse::ENVOI_TROP_VOLUMINEUX, $this->erreurs($secours));
        $this->verifierAucunAvertissement();
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-44, RG-56 — Après un refus pour envoi trop volumineux : boîte ouverte, fichiers à choisir de nouveau')]
    public function testRG44ApresUnRefus(): void
    {
        $racine = $this->preparer(false);
        $this->choisir([Classeur::aLaTaille(Classeur::operations(Jeu::operations()), 9 * 1024 * 1024)], $racine);
        $this->envoyer($racine);
        $this->attendreErreurs(ImportRefuse::ENVOI_TROP_VOLUMINEUX, false);

        self::assertTrue($this->boiteOuverte());
        self::assertSame('', $this->valeurDuChamp('input[type=file]'));
    }

    #[TestDox('RG-44 — Session expirée et 25 fichiers (envoi de 8 Mo au plus) : seul le message « La page a expiré… »')]
    public function testRG44SessionExpireeEtTropDeFichiers(): void
    {
        $racine = $this->preparer(false);
        $this->choisir(array_map(static fn (int $i): string => Classeur::operations([Classeur::operation('N'.$i, '10/01/2021', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Acheter', 1, '10.00 EUR', -10)]), range(1, 25)), $racine);
        $this->script('document.querySelector("'.$racine.'input[name$=\"[_token]\"]").remove()');

        $this->envoyer($racine);

        $this->attendreErreurs(self::PAGE_EXPIREE, false);
        self::assertSame(self::PAGE_EXPIREE, $this->erreurs(false));
        $this->verifierAucunAvertissement();
        self::assertSame(0, $this->nombreOperations());
    }

    // Aides

    /**
     * Ouvre la boîte (ou la page de secours) et renvoie le préfixe CSS de ses éléments.
     */
    private function preparer(bool $secours): string
    {
        if ($secours) {
            $this->navigateur->request('GET', '/import');

            return 'body > turbo-frame#boite ';
        }
        $this->ouvrirLaBoite();

        return 'dialog[data-controller=boite][open] ';
    }

    private function ouvrirLaBoite(): void
    {
        $this->navigateur->request('GET', '/');
        $this->cliquerOuvreur('button.importer');
        $this->attendreBoiteOuverte();
    }

    /**
     * @param list<string> $chemins
     */
    private function choisir(array $chemins, string $racine): void
    {
        $racine = '' === $racine ? 'dialog[data-controller=boite][open] ' : $racine;
        $this->pilote()->findElement(WebDriverBy::cssSelector($racine.'input[type=file]'))->sendKeys(implode("\n", $chemins));
    }

    private function envoyer(string $racine): void
    {
        $racine = '' === $racine ? 'dialog[data-controller=boite][open] ' : $racine;
        $this->pilote()->findElement(WebDriverBy::cssSelector($racine.'[data-boite-action]'))->click();
    }

    private function erreurs(bool $secours): string
    {
        $racine = $secours ? 'document' : 'document.querySelector("dialog[data-controller=boite][open]")';
        $texte = $this->script('const e = '.$racine.'.querySelector("#erreurs"); return e ? e.textContent.trim().replace(/\s+/g, " ") : ""');

        return \is_string($texte) ? $texte : '';
    }

    private function attendreErreurs(string $message, bool $secours): void
    {
        $this->attendre(fn (): bool => str_contains($this->erreurs($secours), $message), 'Message « '.$message.' » absent.');
    }

    /**
     * Aucun avertissement de PHP (en anglais) n'est affiché par la page (D5).
     */
    private function verifierAucunAvertissement(): void
    {
        self::assertFalse($this->script('return document.body.textContent.includes("Warning")'), 'Un avertissement de PHP est affiché.');
        self::assertStringNotContainsString('Warning', $this->navigateur->getPageSource());
    }
}
