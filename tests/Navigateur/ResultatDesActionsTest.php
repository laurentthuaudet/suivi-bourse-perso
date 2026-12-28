<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Controller\LigneController;
use App\Entity\Operation;
use App\Import\ImportRefuse;
use App\Import\SuppressionImport;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique;
use App\Tests\Support\JeuDEssai as Jeu;
use Facebook\WebDriver\Interactions\WebDriverActions;
use Facebook\WebDriver\WebDriverBy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Résultat des trois actions dans la boîte : refus (RG-44), succès (RG-45 à RG-47), import ou élément déjà supprimé (RG-35, RG-37, RG-38).
 * « Cn » renvoie au n-ième cas limite de la proposition (confirmer-par-boite-de-dialogue).
 */
final class ResultatDesActionsTest extends NavigateurTestCase
{
    private const string PAGE_EXPIREE = 'La page a expiré : rechargez-la puis recommencez.';

    // RG-45 — Suppression

    #[TestDox('RG-45, RG-32 — Suppression confirmée : boîte fermée, page « Imports » à jour avec le message (scénario, C28)')]
    public function testRG45SuppressionConfirmee(): void
    {
        $b = $this->preparerBoite('suppression');
        $this->ouvrir($b);

        $this->agir();

        $this->attendreMessageDeLaPage('Import supprimé : 2 opération(s) et 1 ligne(s) supprimée(s).');
        self::assertFalse($this->boiteOuverte());
        self::assertStringEndsWith('/imports', $this->navigateur->getCurrentURL());
        self::assertCount(0, $this->pilote()->findElements(WebDriverBy::cssSelector('tr.import')));
        self::assertSame(0, $this->nombreImports());
    }

    #[TestDox('RG-45 — « Annuler » est sélectionné à l\'ouverture : la touche Entrée ne supprime rien')]
    public function testRG45EntreeNeSupprimeRien(): void
    {
        $b = $this->preparerBoite('suppression');
        $this->ouvrir($b);

        self::assertSame('annuler', $this->elementActif());
        $this->navigateur->getKeyboard()->pressKey(\Facebook\WebDriver\WebDriverKeys::ENTER);

        $this->attendreBoiteFermee();
        self::assertSame(1, $this->nombreImports());
    }

    #[TestDox('RG-45 — Nombres du moment du clic sur « Supprimer », pas de ceux du chargement de la page (C26)')]
    public function testRG45NombresDuMomentDuClic(): void
    {
        $this->enregistrerImport();
        $this->navigateur->request('GET', '/imports');
        $em = $this->entityManager();
        $existante = $em->getRepository(Operation::class)->findOneBy([]);
        self::assertNotNull($existante);
        $em->persist(Fabrique::achat($existante->ligne, '2024-03-10', '1', '-100', $existante->import));
        $em->flush();

        $this->cliquerOuvreur('button.supprimer');
        $this->attendreBoiteOuverte();

        self::assertStringContainsString('3 opération(s)', $this->elementBoite('#confirmation')->getText());
    }

    #[TestDox('RG-45 — Import n\'ayant créé aucune opération : nombres à 0 (C27)')]
    public function testRG45ImportSansOperation(): void
    {
        $this->navigateur->request('GET', '/');
        $this->cliquerOuvreur('button.importer');
        $this->attendreBoiteOuverte();
        $this->choisirFichier(Classeur::operations([]));
        $this->agir();
        $this->attendreMessageDeLaPage('0 opération(s) importée(s)');
        $this->navigateur->request('GET', '/imports');

        $this->cliquerOuvreur('button.supprimer');
        $this->attendreBoiteOuverte();

        self::assertStringContainsString('0 opération(s), 0 ratio(s) de division saisi(s), 0 effet(s) d\'événement de titres saisi(s) et 0 ligne(s) sans autre opération', $this->elementBoite('#confirmation')->getText());
    }

    #[TestDox('RG-35 — Import déjà supprimé au clic sur « Supprimer » : pas de boîte, page « Imports » à jour avec le message (C29)')]
    public function testRG35DejaSupprimeAuClic(): void
    {
        $import = $this->enregistrerImport();
        $this->navigateur->request('GET', '/imports');
        $this->supprimerEnBase((int) $import->getId());

        $this->cliquerOuvreur('button.supprimer');

        $this->attendreMessageDeLaPage(SuppressionImport::DEJA_SUPPRIME);
        self::assertFalse($this->boiteOuverte());
        self::assertCount(0, $this->pilote()->findElements(WebDriverBy::cssSelector('tr.import')));
    }

    #[TestDox('RG-35 — Import déjà supprimé à la confirmation : boîte fermée, page « Imports » à jour avec le message (scénario, C29)')]
    public function testRG35DejaSupprimeALaConfirmation(): void
    {
        $import = $this->enregistrerImport();
        $b = ['page' => '/imports', 'ouvreur' => 'button.supprimer', 'titre' => '', 'action' => '', 'champ' => null];
        $this->ouvrir($b);
        $this->supprimerEnBase((int) $import->getId());

        $this->agir();

        $this->attendreMessageDeLaPage(SuppressionImport::DEJA_SUPPRIME);
        self::assertFalse($this->boiteOuverte());
    }

    #[TestDox('RG-31 — Session expirée à la confirmation : rien n\'est supprimé, boîte fermée, message de page expirée sur la page « Imports » (C30)')]
    public function testRG31SessionExpireeALaConfirmation(): void
    {
        $b = $this->preparerBoite('suppression');
        $this->ouvrir($b);
        $this->retirerLeJeton();

        $this->agir();

        $this->attendreMessageDeLaPage(self::PAGE_EXPIREE);
        self::assertFalse($this->boiteOuverte());
        self::assertSame(1, $this->nombreImports());
    }

    // RG-46 — Import

    #[TestDox('RG-46 — Import depuis la boîte : boîte fermée, liste des lignes à jour avec « 9 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » (scénario)')]
    public function testRG46Import(): void
    {
        $b = $this->preparerBoite('import');
        $this->ouvrir($b);
        $this->choisirFichier($this->exportEuros());

        $this->agir();

        $this->attendreMessageDeLaPage('9 opération(s) importée(s), 0 déjà présente(s) ignorée(s).');
        self::assertFalse($this->boiteOuverte());
        self::assertSame(9, $this->nombreOperations());
        self::assertCount(1, $this->pilote()->findElements(WebDriverBy::cssSelector('tr.ligne')));
    }

    #[TestDox('RG-46 — Aucune ligne : le bouton « Importer » reste affiché et ouvre la boîte (C31)')]
    public function testRG46AucuneLigne(): void
    {
        $this->navigateur->request('GET', '/');

        self::assertCount(1, $this->pilote()->findElements(WebDriverBy::cssSelector('#aucune-ligne')));
        $this->cliquerOuvreur('button.importer');
        $this->attendreBoiteOuverte();

        self::assertSame('Importer des exports', $this->elementBoite('h1')->getText());
    }

    #[TestDox('RG-22, RG-44 — Import sans fichier : boîte ouverte avec « Choisissez un fichier à importer. », rien d\'enregistré (scénario)')]
    public function testRG22ImportSansFichier(): void
    {
        $b = $this->preparerBoite('import');
        $this->ouvrir($b);

        $this->agir();

        $this->attendre(fn (): bool => str_contains($this->texteErreurs(), 'Choisissez un fichier à importer.'), 'Message absent de la boîte.');
        self::assertTrue($this->boiteOuverte());
        self::assertSame(0, $this->nombreOperations());
    }

    /**
     * @return iterable<string, array{\Closure(): string, string}>
     */
    public static function fichiersRefuses(): iterable
    {
        yield 'RG-02 — fichier CSV' => [static fn (): string => Classeur::fichierBrut("ID;Date\n1;05/01/2021\n", '.csv'), ImportRefuse::FICHIER_NON_RECONNU];
        yield 'RG-03 — type « Coupon »' => [static fn (): string => Classeur::operations([Classeur::operation('1003', '15/03/2022', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Coupon', 3, '150.00 EUR', 10)]), 'Import refusé : ligne 2 du fichier'];
        yield 'RG-20 — fichier de plus de 2 Mo' => [static fn (): string => Classeur::aLaTaille(Classeur::operations(Jeu::operations()), 3 * 1024 * 1024), ImportRefuse::FICHIER_TROP_VOLUMINEUX];
        yield 'RG-21 — ID d\'opération vide' => [static fn (): string => Classeur::operations([Classeur::operation('', '05/01/2021', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Acheter', 1, '80.00 EUR', -81)]), 'ID d\'opération manquant'];
        yield 'RG-29 — code ISIN trop long' => [static fn (): string => Classeur::operations([Classeur::operation('1001', '05/01/2021', 'Sanofi', 'SAN:xpar', 'FR00001205789', 'EUR', 'Acheter', 1, '80.00 EUR', -81.0)]), 'code ISIN trop long'];
        yield 'RG-07 — taux de change indisponible' => [static fn (): string => Classeur::operations([Classeur::operation('2001', '07/03/2026', 'NVIDIA Corp.', 'NVDA:xnas', Jeu::NVIDIA, 'USD', 'Transfert entrant', 10, '100.00 USD', '-')]), 'taux de change USD du 07/03/2026 indisponible'];
    }

    /**
     * @param \Closure(): string $fichier
     */
    #[DataProvider('fichiersRefuses')]
    #[TestDox('RG-44 — Fichier refusé ou taux indisponible : boîte ouverte avec le message existant, aucune opération, fichier à choisir de nouveau (C13)')]
    public function testRG44FichierRefuse(\Closure $fichier, string $message): void
    {
        $b = $this->preparerBoite('import');
        $this->ouvrir($b);
        $this->choisirFichier($fichier());

        $this->agir();

        $this->attendre(fn (): bool => str_contains($this->texteErreurs(), $message), 'Message absent de la boîte.');
        self::assertTrue($this->boiteOuverte());
        self::assertSame('', $this->valeurDuChamp('input[type=file]'));
        self::assertSame(0, $this->nombreOperations());
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function sessions(): iterable
    {
        yield 'session valide' => [false];
        yield 'session expirée' => [true];
    }

    #[DataProvider('sessions')]
    #[TestDox('RG-56, RG-44 — Envoi de plus de 8 Mo (limite totale du serveur) : message de RG-56 seul, dans la boîte (C14)')]
    public function testRG56PlusDe8Mo(bool $expiree): void
    {
        $b = $this->preparerBoite('import');
        $this->ouvrir($b);
        $this->choisirFichier(Classeur::aLaTaille(Classeur::operations(Jeu::operations()), 9 * 1024 * 1024));
        if ($expiree) {
            $this->retirerLeJeton();
        }

        $this->agir();

        $this->attendre(fn (): bool => str_contains($this->texteErreurs(), ImportRefuse::ENVOI_TROP_VOLUMINEUX), 'Message de RG-56 absent de la boîte.');
        self::assertSame(ImportRefuse::ENVOI_TROP_VOLUMINEUX, $this->texteErreurs());
        self::assertTrue($this->boiteOuverte());
        self::assertSame(0, $this->nombreOperations());
    }

    #[DataProvider('sessions')]
    #[TestDox('RG-20, RG-44 — Fichier de plus de 2 Mo, envoi de 8 Mo au plus : message de RG-20 ; session expirée : page expirée seule (C15)')]
    public function testRG20PlusDe2Mo(bool $expiree): void
    {
        $b = $this->preparerBoite('import');
        $this->ouvrir($b);
        $this->choisirFichier(Classeur::aLaTaille(Classeur::operations(Jeu::operations()), 3 * 1024 * 1024));
        if ($expiree) {
            $this->retirerLeJeton();
        }

        $this->agir();

        $attendu = $expiree ? self::PAGE_EXPIREE : ImportRefuse::FICHIER_TROP_VOLUMINEUX;
        $this->attendre(fn (): bool => str_contains($this->texteErreurs(), $attendu), 'Message absent de la boîte.');
        self::assertSame($attendu, $this->texteErreurs());
        self::assertSame(0, $this->nombreOperations());
    }

    // RG-47 — Ratio

    #[TestDox('RG-47 — Modifier un ratio : boîte fermée, historique à jour avec « Ratio de division enregistré. » (scénario)')]
    public function testRG47ModifierUnRatio(): void
    {
        $b = $this->preparerBoite('ratio');
        $this->ouvrir($b);
        self::assertSame('10', $this->valeurDuChamp('input[type=text]'));
        $this->saisirLeRatio('20');

        $this->agir();

        $this->attendreMessageDeLaPage('Ratio de division enregistré.');
        self::assertFalse($this->boiteOuverte());
        self::assertSame('20.000000', $this->etat()[2]);
        self::assertSame('Modifier le ratio', $this->pilote()->findElement(WebDriverBy::cssSelector('tr.element button.ratio'))->getText());
    }

    #[TestDox('RG-47 — Champ vidé puis « Enregistrer » : ratio effacé, le bouton redevient « Saisir le ratio » (C32)')]
    public function testRG47ChampVide(): void
    {
        $b = $this->preparerBoite('ratio');
        $this->ouvrir($b);
        $this->saisirLeRatio('');

        $this->agir();

        $this->attendreMessageDeLaPage('Ratio de division enregistré.');
        self::assertNull($this->etat()[2]);
        self::assertSame('Saisir le ratio', $this->pilote()->findElement(WebDriverBy::cssSelector('tr.element button.ratio'))->getText());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function ratiosRefuses(): iterable
    {
        yield 'RG-44 — 0 (scénario)' => ['0'];
        yield 'RG-44 — « abc »' => ['abc'];
        yield 'RG-44 — négatif' => ['-2'];
    }

    #[DataProvider('ratiosRefuses')]
    #[TestDox('RG-44 — Ratio refusé : boîte ouverte avec la valeur saisie et « Le ratio doit être un nombre strictement positif. », ratio inchangé (scénario, C12)')]
    public function testRG44RatioRefuse(string $saisie): void
    {
        $b = $this->preparerBoite('ratio');
        $this->ouvrir($b);
        $this->saisirLeRatio($saisie);

        $this->agir();

        $this->attendre(fn (): bool => str_contains($this->texteErreurs(), 'Le ratio doit être un nombre strictement positif.'), 'Message absent de la boîte.');
        self::assertTrue($this->boiteOuverte());
        self::assertSame($saisie, $this->valeurDuChamp('input[type=text]'));
        self::assertSame('10.000000', $this->etat()[2]);
    }

    #[TestDox('RG-47 — Plusieurs divisions sur une ligne : un bouton chacune, chaque boîte agit sur la sienne (C33)')]
    public function testRG47PlusieursDivisions(): void
    {
        $ligne = Fabrique::ligne('NVIDIA Corp.', Jeu::NVIDIA, '150', '2026-11-28');
        $import = $this->nouvelImport();
        $premiere = Fabrique::division($ligne, '2022-06-10', '4', $import);
        $seconde = Fabrique::division($ligne, '2024-06-10', '10', $import);
        $em = $this->entityManager();
        $em->persist($ligne);
        $em->persist($import);
        $em->persist(Fabrique::achat($ligne, '2021-01-10', '5', '-925.30', $import));
        $em->persist($premiere);
        $em->persist($seconde);
        $em->flush();
        $this->navigateur->request('GET', '/ligne/'.$ligne->getId());
        self::assertCount(2, $this->pilote()->findElements(WebDriverBy::cssSelector('button.ratio')));

        $this->attendreBoitePrete();
        $this->script('document.querySelectorAll("button.ratio")[1].click()');
        $this->attendreBoiteOuverte();
        self::assertSame('Ratio de la division du 10/06/2024', $this->elementBoite('h1')->getText());
        $this->saisirLeRatio('7');
        $this->agir();
        $this->attendreMessageDeLaPage('Ratio de division enregistré.');

        $ratios = array_map(static fn (Operation $o): ?string => $o->ratioDivision()?->value, $this->entityManager()->getRepository(Operation::class)->findBy(['type' => \App\Enum\TypeOperation::Division], ['date' => 'ASC']));
        self::assertSame(['4.000000', '7.000000'], $ratios);
    }

    #[TestDox('RG-37, RG-47 — Ligne supprimée entre-temps, à l\'ouverture comme à l\'enregistrement : pas de boîte, liste des lignes et message (C34)')]
    public function testRG37LigneSupprimee(): void
    {
        $b = $this->preparerBoite('ratio');
        $this->navigateur->request('GET', $b['page']);
        $this->supprimerEnBase($this->idDuDernierImport());
        $this->cliquerOuvreur($b['ouvreur']);
        $this->attendreMessageDeLaPage(LigneController::LIGNE_SUPPRIMEE);
        self::assertFalse($this->boiteOuverte());

        $b = $this->preparerBoite('ratio');
        $this->ouvrir($b);
        $this->supprimerEnBase($this->idDuDernierImport());
        $this->saisirLeRatio('5');
        $this->agir();

        $this->attendreMessageDeLaPage(LigneController::LIGNE_SUPPRIMEE);
        self::assertFalse($this->boiteOuverte());
    }

    #[TestDox('RG-38, RG-47 — Division supprimée entre-temps, à l\'ouverture : pas de boîte, historique et message (C34)')]
    public function testRG38DivisionSupprimee(): void
    {
        $ligne = Fabrique::ligne('NVIDIA Corp.', Jeu::NVIDIA, '150', '2026-11-28');
        $importAchat = $this->nouvelImport();
        $importDivision = $this->nouvelImport();
        $division = Fabrique::division($ligne, '2024-06-10', '10', $importDivision);
        $em = $this->entityManager();
        $em->persist($ligne);
        $em->persist($importAchat);
        $em->persist($importDivision);
        $em->persist(Fabrique::achat($ligne, '2023-01-10', '5', '-925.30', $importAchat));
        $em->persist($division);
        $em->flush();
        $page = '/ligne/'.$ligne->getId();
        $this->navigateur->request('GET', $page);
        $this->supprimerEnBase((int) $importDivision->getId());

        $this->cliquerOuvreur('button.ratio');
        $this->attendreMessageDeLaPage(LigneController::DIVISION_SUPPRIMEE);

        self::assertFalse($this->boiteOuverte());
        self::assertStringEndsWith($page, $this->navigateur->getCurrentURL());
    }

    #[TestDox('RG-38, RG-47 — Division supprimée entre-temps, à l\'enregistrement : boîte fermée, historique et message, rien enregistré (C34)')]
    public function testRG38DivisionSupprimeeALEnregistrement(): void
    {
        $ligne = Fabrique::ligne('NVIDIA Corp.', Jeu::NVIDIA, '150', '2026-11-28');
        $importAchat = $this->nouvelImport();
        $importDivision = $this->nouvelImport();
        $division = Fabrique::division($ligne, '2024-06-10', '10', $importDivision);
        $em = $this->entityManager();
        $em->persist($ligne);
        $em->persist($importAchat);
        $em->persist($importDivision);
        $em->persist(Fabrique::achat($ligne, '2023-01-10', '5', '-925.30', $importAchat));
        $em->persist($division);
        $em->flush();
        $page = '/ligne/'.$ligne->getId();
        $this->navigateur->request('GET', $page);
        $this->cliquerOuvreur('button.ratio');
        $this->attendreBoiteOuverte();
        $this->supprimerEnBase((int) $importDivision->getId());
        $this->saisirLeRatio('5');

        $this->agir();

        $this->attendreMessageDeLaPage(LigneController::DIVISION_SUPPRIMEE);
        self::assertFalse($this->boiteOuverte());
        self::assertStringEndsWith($page, $this->navigateur->getCurrentURL());
        self::assertNull($this->etat()[2]);
    }

    // RG-44, RG-22 — Session expirée
    #[TestDox('RG-44 — Session expirée, import : boîte ouverte avec « La page a expiré : rechargez-la puis recommencez. », rien n\'est importé (C16)')]
    public function testRG44SessionExpireeImport(): void
    {
        $b = $this->preparerBoite('import');
        $this->ouvrir($b);
        $this->choisirFichier($this->exportEuros());
        $this->retirerLeJeton();

        $this->agir();

        $this->attendre(fn (): bool => str_contains($this->texteErreurs(), self::PAGE_EXPIREE), 'Message absent de la boîte.');
        self::assertTrue($this->boiteOuverte());
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-44 — Session expirée, ratio : boîte ouverte avec « La page a expiré… », rien n\'est enregistré (C16)')]
    public function testRG44SessionExpireeRatio(): void
    {
        $b = $this->preparerBoite('ratio');
        $this->ouvrir($b);
        $this->saisirLeRatio('20');
        $this->retirerLeJeton();

        $this->agir();

        $this->attendre(fn (): bool => str_contains($this->texteErreurs(), self::PAGE_EXPIREE), 'Message absent de la boîte.');
        self::assertTrue($this->boiteOuverte());
        self::assertSame('10.000000', $this->etat()[2]);
    }

    #[TestDox('RG-22, RG-44 — Session expirée et aucun fichier choisi : seul le message de page expirée, dans la boîte (C17)')]
    public function testRG22SessionExpireeSansFichier(): void
    {
        $b = $this->preparerBoite('import');
        $this->ouvrir($b);
        $this->retirerLeJeton();

        $this->agir();

        $this->attendre(fn (): bool => '' !== $this->texteErreurs(), 'Message absent de la boîte.');
        self::assertSame(self::PAGE_EXPIREE, $this->texteErreurs());
    }

    #[TestDox('RG-22, RG-44 — Session expirée et fichier refusé : seul le message de page expirée, dans la boîte (C17)')]
    public function testRG22SessionExpireeFichierRefuse(): void
    {
        $b = $this->preparerBoite('import');
        $this->ouvrir($b);
        $this->choisirFichier(Classeur::fichierBrut("ID;Date\n1;05/01/2021\n", '.csv'));
        $this->retirerLeJeton();

        $this->agir();

        $this->attendre(fn (): bool => '' !== $this->texteErreurs(), 'Message absent de la boîte.');
        self::assertSame(self::PAGE_EXPIREE, $this->texteErreurs());
    }

    #[TestDox('RG-22, RG-44 — Session expirée et ratio invalide : seul le message de page expirée, dans la boîte (C17)')]
    public function testRG22SessionExpireeRatioInvalide(): void
    {
        $b = $this->preparerBoite('ratio');
        $this->ouvrir($b);
        $this->saisirLeRatio('abc');
        $this->retirerLeJeton();

        $this->agir();

        $this->attendre(fn (): bool => '' !== $this->texteErreurs(), 'Message absent de la boîte.');
        self::assertSame(self::PAGE_EXPIREE, $this->texteErreurs());
    }

    // RG-41 — Double clic sur le bouton de l'action

    #[TestDox('RG-41 — Double clic sur « Confirmer la suppression » : une seule action, message de la première (C18)')]
    public function testRG41DoubleClicSuppression(): void
    {
        $b = $this->preparerBoite('suppression');
        $this->ouvrir($b);
        $this->script('window.performance.clearResourceTimings()');

        $this->doubleClic();

        $this->attendreMessageDeLaPage('Import supprimé : 2 opération(s) et 1 ligne(s) supprimée(s).');
        self::assertSame(1, $this->script('return performance.getEntriesByType("resource").filter((e) => e.name.endsWith("/suppression")).length'));
    }

    #[TestDox('RG-41 — Double clic sur « Importer » : un seul import, message du premier (C18)')]
    public function testRG41DoubleClicImport(): void
    {
        $b = $this->preparerBoite('import');
        $this->ouvrir($b);
        $this->choisirFichier($this->exportEuros());

        $this->doubleClic();

        $this->attendreMessageDeLaPage('9 opération(s) importée(s), 0 déjà présente(s) ignorée(s).');
        self::assertSame(1, $this->nombreImports());
        self::assertSame(9, $this->nombreOperations());
    }

    #[TestDox('RG-41 — Double clic sur « Enregistrer » : un seul enregistrement, message du premier (C18)')]
    public function testRG41DoubleClicRatio(): void
    {
        $b = $this->preparerBoite('ratio');
        $operations = $this->nombreOperations();
        $this->ouvrir($b);
        $this->saisirLeRatio('20');
        $this->script('window.performance.clearResourceTimings()');

        $this->doubleClic();

        $this->attendreMessageDeLaPage('Ratio de division enregistré.');
        self::assertSame(1, $this->script('return performance.getEntriesByType("resource").filter((e) => e.name.includes("/division/")).length'));
        self::assertSame('20.000000', $this->etat()[2]);
        self::assertSame($operations, $this->nombreOperations());
    }

    // Aides

    private function doubleClic(): void
    {
        new WebDriverActions($this->pilote())->doubleClick($this->elementBoite('[data-boite-action]'))->perform();
    }

    /**
     * Simule une page expirée : sans son jeton, le formulaire est refusé par le serveur.
     */
    private function retirerLeJeton(): void
    {
        $this->script('document.querySelector("dialog[data-controller=boite][open] input[name$=\"[_token]\"]").remove()');
    }

    private function texteErreurs(): string
    {
        $texte = $this->script('const e = document.querySelector("dialog[data-controller=boite][open] #erreurs"); return e ? e.textContent.trim().replace(/\s+/g, " ") : ""');

        return \is_string($texte) ? $texte : '';
    }

    private function supprimerEnBase(int $idImport): void
    {
        static::getContainer()->get(SuppressionImport::class)->supprimer($idImport);
        $this->entityManager()->clear();
    }

    private function idDuDernierImport(): int
    {
        $id = $this->connexion()->fetchOne('SELECT max(id) FROM import');

        return \is_int($id) ? $id : 0;
    }

    private function nouvelImport(): \App\Entity\Import
    {
        return new \App\Entity\Import(\App\Enum\TypeImport::Operations, 'export.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
    }
}
