<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Tests\Support\ServeurPannes;
use Facebook\WebDriver\Interactions\WebDriverActions;
use Facebook\WebDriver\WebDriverBy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Absence de réponse (RG-48), traitement en cours (RG-49) et erreur interne (RG-50), dans la boîte.
 * Les pannes sont provoquées sans route de test : la requête est redirigée vers un petit serveur (tests/Support/ServeurPannes).
 * « Cn » renvoie au n-ième cas limite de la proposition (confirmer-par-boite-de-dialogue).
 */
final class PannesEtTraitementTest extends NavigateurTestCase
{
    private const string MESSAGE_ABSENCE = 'L\'application ne répond pas. Rechargez la page pour vérifier le résultat avant de recommencer.';
    private const string MESSAGE_ERREUR = 'L\'application a rencontré une erreur. Rechargez la page pour vérifier le résultat avant de recommencer.';
    private const string TRAITEMENT = 'Traitement en cours.';

    /**
     * @return iterable<string, array{string}>
     */
    public static function boites(): iterable
    {
        yield 'suppression d\'un import' => ['suppression'];
        yield 'import d\'un fichier' => ['import'];
        yield 'ratio d\'une division' => ['ratio'];
    }

    // RG-48

    #[DataProvider('boites')]
    #[TestDox('RG-48 — Application arrêtée : boîte ouverte avec le message d\'absence de réponse, saisie conservée, boutons et Échap actifs ensuite (scénario, C19, C20)')]
    public function testRG48ConnexionImpossible(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        $avant = $this->etat();
        $this->ouvrir($b);
        $this->saisirSelonLaBoite($boite);
        $this->rediriger(ServeurPannes::adresseInjoignable());

        $this->agir();

        $this->attendreMessageBoite(self::MESSAGE_ABSENCE);
        self::assertTrue($this->boiteOuverte());
        $this->controlerSaisieConservee($boite);
        $this->controlerBoutonsActifs();
        self::assertSame($avant, $this->etat());

        $this->echap();
        $this->attendreBoiteFermee();
    }

    #[TestDox('RG-48 — Connexion coupée pendant la réponse : boîte ouverte avec le message d\'absence de réponse (C19)')]
    public function testRG48ConnexionCoupeeEnCoursDeReponse(): void
    {
        $b = $this->preparerBoite('suppression');
        $this->ouvrir($b);
        $this->pannes->demarrer();
        $this->rediriger(ServeurPannes::adresse('/coupee'));

        $this->agir();

        $this->attendreMessageBoite(self::MESSAGE_ABSENCE);
        self::assertTrue($this->boiteOuverte());
        $this->controlerBoutonsActifs();
    }

    #[DataProvider('boites')]
    #[TestDox('RG-48 — Après le message, « Annuler » ferme la boîte (C20)')]
    public function testRG48AnnulerApresLeMessage(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        $avant = $this->etat();
        $this->ouvrir($b);
        $this->rediriger(ServeurPannes::adresseInjoignable());
        $this->agir();
        $this->attendreMessageBoite(self::MESSAGE_ABSENCE);

        $this->elementBoite('#annuler')->click();

        $this->attendreBoiteFermee();
        self::assertFalse($this->boiteOuverte());
        self::assertSame($avant, $this->etat());
    }

    // RG-50

    #[DataProvider('boites')]
    #[TestDox('RG-50 — Erreur interne : boîte ouverte avec le message d\'erreur, jamais la page d\'erreur, saisie conservée, boutons et Échap actifs ensuite (scénario, C25, C20)')]
    public function testRG50ErreurInterne(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        $this->ouvrir($b);
        $this->saisirSelonLaBoite($boite);
        $this->pannes->demarrer();
        $this->rediriger(ServeurPannes::adresse('/erreur-500'));

        $this->agir();

        $this->attendreMessageBoite(self::MESSAGE_ERREUR);
        self::assertTrue($this->boiteOuverte());
        self::assertStringNotContainsString('Erreur interne', $this->navigateur->getPageSource());
        $this->controlerSaisieConservee($boite);
        $this->controlerBoutonsActifs();

        $this->echap();
        $this->attendreBoiteFermee();
    }

    // RG-49

    #[TestDox('RG-49 — Échap et « Annuler » pendant un import : la boîte reste ouverte avec « Traitement en cours. », puis le résultat est affiché (scénario, C21)')]
    public function testRG49EchapPendantUnImport(): void
    {
        $b = $this->preparerBoite('import');
        $this->ouvrir($b);
        $this->choisirFichier($this->exportEuros());
        $this->ralentirLeReseau(2500);

        $this->agir();
        $this->attendreMessageBoite(self::TRAITEMENT);

        self::assertTrue($this->cadreInerte());
        self::assertSame('none', $this->script('return document.querySelector("dialog[data-controller=boite][open]").getAttribute("closedby")'));
        foreach (range(1, 6) as $unused) {
            $this->echap();
        }
        new WebDriverActions($this->pilote())->moveToElement($this->elementBoite('#annuler'))->click()->perform();
        self::assertTrue($this->boiteOuverte());
        self::assertSame(self::TRAITEMENT, $this->texteMessageBoite());

        $this->attendreMessageDeLaPage('9 opération(s) importée(s), 0 déjà présente(s) ignorée(s).');
        self::assertFalse($this->boiteOuverte());
        self::assertSame(9, $this->nombreOperations());
    }

    #[DataProvider('boites')]
    #[TestDox('RG-49 — « Annuler » et Échap pendant le traitement : la boîte reste ouverte, l\'action se poursuit et son résultat s\'affiche (C21)')]
    public function testRG49AnnulerPendantLeTraitement(string $boite): void
    {
        $b = $this->preparerBoite($boite);
        $avant = $this->etat();
        $this->ouvrir($b);
        $this->saisirSelonLaBoite($boite);
        $this->ralentirLeReseau(2000);

        $this->agir();
        $this->attendreMessageBoite(self::TRAITEMENT);
        $this->echap();
        $this->echap();
        new WebDriverActions($this->pilote())->moveToElement($this->elementBoite('#annuler'))->click()->perform();

        self::assertTrue($this->boiteOuverte());
        $this->attendreBoiteFermee();
        self::assertNotSame($avant, $this->etat(), 'L\'action s\'est poursuivie.');
    }

    #[TestDox('RG-49 — Import de plus de 10 secondes : aucun message d\'échec, la boîte attend la réponse, puis le résultat s\'affiche (C22)')]
    public function testRG49ImportDePlusDe10Secondes(): void
    {
        $b = $this->preparerBoite('import');
        $this->ouvrir($b);
        $this->choisirFichier($this->exportEuros());
        $this->ralentirLeReseau(12000);

        $this->agir();
        $this->attendreMessageBoite(self::TRAITEMENT);
        $this->observerPendant(11, fn (): bool => $this->boiteOuverte() && self::TRAITEMENT === $this->texteMessageBoite());

        $this->attendreMessageDeLaPage('9 opération(s) importée(s), 0 déjà présente(s) ignorée(s).');
        self::assertSame(9, $this->nombreOperations());
    }

    #[TestDox('RG-49 — Application figée : la boîte attend sans message d\'échec, recharger la page permet d\'en sortir (C23, partiel : « sans limite » n\'est vérifié que sur 11 secondes)')]
    public function testRG49ApplicationFigee(): void
    {
        $b = $this->preparerBoite('suppression');
        $this->ouvrir($b);
        $this->pannes->demarrer();
        $this->rediriger(ServeurPannes::adresse('/fige'));

        $this->agir();
        $this->attendreMessageBoite(self::TRAITEMENT);
        $this->observerPendant(11, fn (): bool => $this->boiteOuverte() && self::TRAITEMENT === $this->texteMessageBoite());
        $this->navigateur->reload();

        self::assertFalse($this->boiteOuverte());
        self::assertCount(1, $this->pilote()->findElements(WebDriverBy::cssSelector('tr.import')));
        $this->cliquerOuvreur('button.supprimer');
        $this->attendreBoiteOuverte();
        self::assertSame('', $this->texteMessageBoite());
    }

    #[TestDox('RG-49 — Page rechargée pendant le traitement : l\'action peut aboutir ; la page ouverte une fois l\'action terminée montre le résultat, avec ou sans le message de succès selon le moment (C24)')]
    public function testRG49PageRechargeePendantLeTraitement(): void
    {
        $b = $this->preparerBoite('suppression');
        $this->ouvrir($b);
        $this->ralentirLeReseau(4000);
        $this->agir();
        $this->attendreMessageBoite(self::TRAITEMENT);
        // L'action a abouti côté serveur alors que la boîte attend encore la réponse.
        $this->attendre(fn (): bool => 0 === $this->nombreImports(), 'L\'action n\'a pas abouti.');
        self::assertTrue($this->boiteOuverte());
        self::assertSame(self::TRAITEMENT, $this->texteMessageBoite());

        $this->navigateur->reload();

        self::assertFalse($this->boiteOuverte());
        self::assertSame('', $this->texteMessageBoite());
        self::assertCount(0, $this->pilote()->findElements(WebDriverBy::cssSelector('tr.import')));
        // Le bandeau, s'il y en a un, est celui de l'action réellement aboutie.
        self::assertContains($this->messagesDeLaPage(), ['', 'Import supprimé : 2 opération(s) et 1 ligne(s) supprimée(s).']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function boitesEtPannes(): iterable
    {
        foreach (['suppression', 'import', 'ratio'] as $boite) {
            yield $boite.' après une connexion impossible' => [$boite, 'injoignable'];
            yield $boite.' après une erreur interne' => [$boite, 'erreur'];
        }
    }

    #[DataProvider('boitesEtPannes')]
    #[TestDox('RG-48, RG-50 — Après le message, un nouveau clic sur le bouton de l\'action aboutit (C20)')]
    public function testRG48RecommencerApresLeMessage(string $boite, string $panne): void
    {
        $b = $this->preparerBoite($boite);
        $avant = $this->etat();
        $this->ouvrir($b);
        $this->saisirSelonLaBoite($boite);
        $this->pannes->demarrer();
        $this->rediriger('injoignable' === $panne ? ServeurPannes::adresseInjoignable() : ServeurPannes::adresse('/erreur-500'));
        $this->agir();
        $this->attendreMessageBoite('injoignable' === $panne ? self::MESSAGE_ABSENCE : self::MESSAGE_ERREUR);
        $this->supprimerLaRedirection();

        $this->agir();

        $this->attendreMessageDeLaPage(['suppression' => 'Import supprimé', 'import' => '9 opération(s) importée(s)', 'ratio' => 'Ratio de division enregistré.'][$boite]);
        self::assertFalse($this->boiteOuverte());
        self::assertNotSame($avant, $this->etat());
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function pannesEtThemes(): iterable
    {
        foreach (['light', 'dark'] as $theme) {
            yield \sprintf('RG-44 — saisie refusée, boîte d\'import, thème %s', $theme) => ['import', 'refus', $theme];
            foreach (['suppression', 'import', 'ratio'] as $boite) {
                yield \sprintf('RG-48 — absence de réponse, boîte %s, thème %s', $boite, $theme) => [$boite, 'injoignable', $theme];
                yield \sprintf('RG-50 — erreur interne, boîte %s, thème %s', $boite, $theme) => [$boite, 'erreur', $theme];
            }
        }
    }

    #[DataProvider('pannesEtThemes')]
    #[TestDox('RG-68 — Boutons de nouveau actifs après un refus (RG-44), une absence de réponse (RG-48) ou une erreur interne (RG-50) : contraste d\'au moins 4,5 pour 1 dans les deux thèmes')]
    public function testRG68BoutonsRedevenusActifs(string $boite, string $panne, string $theme): void
    {
        $b = $this->preparerBoite($boite);
        $this->theme($theme);
        $this->ouvrir($b);

        if ('refus' === $panne) {
            // Import sans fichier : refusé par l'application, la boîte reste ouverte avec son message (RG-44).
            $this->agir();
            $this->attendre(fn (): bool => true === $this->script('return (document.querySelector("dialog[data-controller=boite][open] #erreurs")?.textContent ?? "").includes("Choisissez un fichier à importer.")'), 'Refus absent de la boîte.');
        } else {
            $this->saisirSelonLaBoite($boite);
            $this->pannes->demarrer();
            $this->rediriger('injoignable' === $panne ? ServeurPannes::adresseInjoignable() : ServeurPannes::adresse('/erreur-500'));
            $this->agir();
            $this->attendreMessageBoite('injoignable' === $panne ? self::MESSAGE_ABSENCE : self::MESSAGE_ERREUR);
        }

        if ('refus' === $panne) {
            $this->attendre(fn (): bool => !$this->cadreInerte(), 'La boîte reste verrouillée après le refus.');
            self::assertTrue($this->boutonActionActif());
            self::assertTrue($this->boutonAnnulerActif());
        } else {
            $this->controlerBoutonsActifs();
        }
        $textes = ['dialog[data-controller=boite][open] [data-boite-action]', 'dialog[data-controller=boite][open] #annuler', 'dialog[data-controller=boite][open] h1', 'refus' === $panne ? 'dialog[data-controller=boite][open] #erreurs' : 'dialog[data-controller=boite][open] [role=status]'];
        self::assertSame([], $this->contrastesInsuffisants($textes), 'Contraste après le retour à l\'état actif.');
    }

    // Aides

    private function saisirSelonLaBoite(string $boite): void
    {
        if ('import' === $boite) {
            $this->choisirFichier($this->exportEuros());
        } elseif ('ratio' === $boite) {
            $this->saisirLeRatio('55');
        }
    }

    private function controlerSaisieConservee(string $boite): void
    {
        if ('import' === $boite) {
            self::assertNotSame('', $this->valeurDuChamp('input[type=file]'));
        } elseif ('ratio' === $boite) {
            self::assertSame('55', $this->valeurDuChamp('input[type=text]'));
        }
    }

    private function controlerBoutonsActifs(): void
    {
        self::assertFalse($this->cadreInerte());
        self::assertSame('closerequest', $this->script('return document.querySelector("dialog[data-controller=boite][open]").getAttribute("closedby")'));
        self::assertTrue($this->boutonActionActif());
        self::assertTrue($this->boutonAnnulerActif());
        $this->attendre(fn (): bool => true === $this->script('return document.activeElement.hasAttribute("data-boite-action")'), 'Sélection non rendue au bouton de l\'action.');
    }

    /**
     * Vérifie une condition à intervalles réguliers pendant la durée donnée (attente de durée voulue : aucun événement ne la termine).
     *
     * @param callable(): bool $invariant
     */
    private function observerPendant(int $secondes, callable $invariant): void
    {
        $fin = microtime(true) + $secondes;
        while (microtime(true) < $fin) {
            self::assertTrue($invariant(), 'La boîte a changé d\'état pendant le traitement.');
            usleep(250_000);
        }
    }
}
