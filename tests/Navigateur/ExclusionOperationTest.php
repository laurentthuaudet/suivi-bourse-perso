<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeImport;
use App\Tests\Support\Fabrique as F;
use App\Tests\Support\ServeurPannes;
use Facebook\WebDriver\WebDriverDimension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Exclusion et réintégration d'une opération depuis le panneau, dans un vrai Chrome (RG-93, RG-94) : le panneau reste ouvert et à jour,
 * la sélection clavier va sur le bouton de la même opération, la liste derrière est à jour et garde son tri.
 */
final class ExclusionOperationTest extends NavigateurTestCase
{
    private const string SANOFI = 'FR0000120578';
    private const string DIVIDENDE = 'Dividende du 10/05/2022';
    private const string MESSAGE_ABSENCE = 'L\'application ne répond pas. Rechargez la page pour vérifier le résultat avant de recommencer.';
    private const string MESSAGE_ERREUR = 'L\'application a rencontré une erreur. Rechargez la page pour vérifier le résultat avant de recommencer.';

    #[TestDox('RG-93 — Exclusion depuis le panneau : il reste ouvert avec le message, la sélection est sur « Réintégrer » de la même opération, la liste derrière est à jour et garde son tri')]
    public function testRG93ExclusionDepuisLePanneau(): void
    {
        $this->portefeuille();
        $this->ouvrirLePanneauDeSanofi('/?tri=gain.desc');

        $this->cliquer($this->bouton('Exclure : '.self::DIVIDENDE));

        $this->attendre(fn (): bool => 'Opération exclue du calcul.' === $this->texte('#messages-panneau'), 'Message d\'exclusion absent.');
        self::assertTrue($this->panneauOuvert());
        self::assertSame('/ligne/'.$this->idDeSanofi().'?tri=gain.desc', $this->adresse());
        self::assertSame('Réintégrer : '.self::DIVIDENDE, $this->script('return document.activeElement.getAttribute("aria-label")'));
        $this->attendre(fn (): bool => 'Opération exclue du calcul.' === $this->texte('#annonce-panneau'), 'Message non annoncé aux lecteurs d\'écran.');
        self::assertSame('Exclue du calcul', $this->texte('tr.element.exclue .mention-exclue'));
        self::assertStringContainsString('1 opération exclue', $this->texte('tr.ligne[data-isin="'.self::SANOFI.'"] .details'));
        self::assertSame('descending', $this->script('return document.querySelector("th[aria-sort]").getAttribute("aria-sort")'));

        $this->cliquer('#fermer-panneau');

        $this->attendre(fn (): bool => !$this->panneauOuvert(), 'Le panneau ne s\'est pas fermé.');
        self::assertSame('/?tri=gain.desc', $this->adresse());
        self::assertSame('', $this->texte('#messages'));
        self::assertStringContainsString('1 opération exclue', $this->texte('tr.ligne[data-isin="'.self::SANOFI.'"] .details'));
    }

    #[TestDox('RG-94 — Réintégration depuis le panneau : message, panneau ouvert, sélection sur « Exclure » de la même opération')]
    public function testRG94ReintegrationDepuisLePanneau(): void
    {
        $this->portefeuille();
        $this->ouvrirLePanneauDeSanofi('/');
        $this->cliquer($this->bouton('Exclure : '.self::DIVIDENDE));
        $this->attendre(fn (): bool => 'Opération exclue du calcul.' === $this->texte('#messages-panneau'), 'Message d\'exclusion absent.');

        $this->cliquer($this->bouton('Réintégrer : '.self::DIVIDENDE));

        $this->attendre(fn (): bool => 'Opération réintégrée dans le calcul.' === $this->texte('#messages-panneau'), 'Message de réintégration absent.');
        self::assertTrue($this->panneauOuvert());
        self::assertSame('Exclure : '.self::DIVIDENDE, $this->script('return document.activeElement.getAttribute("aria-label")'));
        self::assertSame('', $this->texte('tr.ligne[data-isin="'.self::SANOFI.'"] .operations-exclues'));
    }

    #[TestDox('RG-93 — La liste derrière le panneau garde sa position de défilement après l\'exclusion, puis après la fermeture du panneau')]
    public function testRG93PositionDeLaListeConservee(): void
    {
        $this->portefeuille(quarante: true);
        $this->navigateur->manage()->window()->setSize(new WebDriverDimension(1200, 400));
        $this->navigateur->request('GET', '/');
        $this->attendre(
            fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined" && document.querySelector("dialog.panneau[data-controller=panneau]:not([data-secours])") !== null'),
            'Le panneau n\'est pas prêt.',
        );
        // La frise du portefeuille, au-dessus de la liste, est dessinée à la demande : sa hauteur doit être acquise avant de mesurer la position.
        $this->attendreFrisePortefeuille();
        $this->script('document.querySelector("tr.ligne[data-isin=\\"'.self::SANOFI.'\\"]").scrollIntoView({block: "center"})');
        $position = $this->script('return Math.round(window.scrollY)');
        self::assertGreaterThan(0, $position, 'La page défile : la position est vérifiable.');
        $this->cliquer('tr.ligne[data-isin="'.self::SANOFI.'"] td.instrument a');
        $this->attendre(fn (): bool => $this->panneauOuvert() && 'Sanofi' === $this->texte('#panneau-titre'), 'Le panneau de Sanofi ne s\'est pas ouvert.');

        $this->cliquer($this->bouton('Exclure : '.self::DIVIDENDE));

        $this->attendre(fn (): bool => 'Opération exclue du calcul.' === $this->texte('#messages-panneau'), 'Message d\'exclusion absent.');
        $this->attendre(fn (): bool => $position === $this->script('return Math.round(window.scrollY)'), 'La position de la liste n\'est pas conservée après l\'exclusion.');
        $this->cliquer('#fermer-panneau');
        $this->attendre(fn (): bool => !$this->panneauOuvert(), 'Le panneau ne s\'est pas fermé.');
        self::assertSame($position, $this->script('return Math.round(window.scrollY)'));
    }

    #[TestDox('RG-93 (C9) — Position de défilement périmée (ligne supprimée entre-temps) : une page sans panneau ouvert l\'efface, elle n\'est pas rejouée')]
    public function testRG93PositionPerimeeEffacee(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->script('sessionStorage.setItem("panneau-defilement", "500")');

        $this->navigateur->request('GET', '/');
        $this->attendre(
            fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined" && document.querySelector("dialog.panneau[data-controller=panneau]:not([data-secours])") !== null'),
            'Le panneau n\'est pas prêt.',
        );

        self::assertNull($this->script('return sessionStorage.getItem("panneau-defilement")'));
    }

    #[TestDox('RG-93 — Exclusion après l\'envoi d\'un autre formulaire dans la même session (ratio, import…) : acceptée, jamais « La page a expiré… » (jeton double envoi)')]
    public function testRG93ExclusionApresUnAutreFormulaire(): void
    {
        $boite = $this->preparerBoite('ratio');
        $this->ouvrir($boite);
        $this->saisirLeRatio('20');
        $this->agir();
        $this->attendreMessageDeLaPage('Ratio de division enregistré.');

        $this->cliquer($this->bouton('Exclure : Achat du 10/01/2023'));

        $this->attendre(fn (): bool => 'Opération exclue du calcul.' === $this->texte('#messages-panneau'), 'L\'exclusion a été refusée : '.$this->texte('#messages-panneau'));
        self::assertSame(1, $this->nombreExclues());
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function actions(): iterable
    {
        yield 'RG-93 — Exclure' => [false];
        yield 'RG-94 — Réintégrer' => [true];
    }

    #[DataProvider('actions')]
    #[TestDox('RG-93 / RG-94 — Application injoignable après le clic : le panneau reste ouvert avec le message, rien n\'est modifié')]
    public function testRG93ApplicationInjoignable(bool $dejaExclue): void
    {
        $this->portefeuille(dividendeExclu: $dejaExclue);
        $this->ouvrirLePanneauDeSanofi('/');
        $this->rediriger(ServeurPannes::adresseInjoignable());

        $this->cliquer($this->bouton($this->nomDuBouton($dejaExclue)));

        $this->attendre(fn (): bool => self::MESSAGE_ABSENCE === $this->texte('.panneau-message'), 'Message d\'absence de réponse absent.');
        self::assertTrue($this->panneauOuvert());
        self::assertSame($dejaExclue ? 1 : 0, $this->nombreExclues());
        self::assertNull($this->script('return sessionStorage.getItem("panneau-defilement")'), 'C9 : la position retenue à l\'envoi est effacée quand l\'envoi échoue.');
    }

    #[DataProvider('actions')]
    #[TestDox('RG-93 / RG-94 — Erreur interne après le clic : le panneau reste ouvert avec le message d\'erreur')]
    public function testRG93ErreurInterne(bool $dejaExclue): void
    {
        $this->portefeuille(dividendeExclu: $dejaExclue);
        $this->ouvrirLePanneauDeSanofi('/');
        $this->pannes->demarrer();
        $this->rediriger(ServeurPannes::adresse('/erreur-500'));

        $this->cliquer($this->bouton($this->nomDuBouton($dejaExclue)));

        $this->attendre(fn (): bool => self::MESSAGE_ERREUR === $this->texte('.panneau-message'), 'Message d\'erreur interne absent.');
        self::assertTrue($this->panneauOuvert());
        self::assertStringNotContainsString('Erreur interne', $this->navigateur->getPageSource());
        self::assertSame($dejaExclue ? 1 : 0, $this->nombreExclues());
        self::assertNull($this->script('return sessionStorage.getItem("panneau-defilement")'), 'C9 : la position retenue à l\'envoi est effacée quand l\'envoi échoue.');
    }

    private function nomDuBouton(bool $dejaExclue): string
    {
        return ($dejaExclue ? 'Réintégrer : ' : 'Exclure : ').self::DIVIDENDE;
    }

    private function portefeuille(bool $dividendeExclu = false, bool $quarante = false): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'exclusion.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $sanofi = F::ligne('Sanofi', self::SANOFI, '95', '2026-11-30');
        $lvmh = F::ligne('LVMH Moët Hennessy Louis Vuitton SE', 'FR0000121014', '396.75', '2026-12-01');
        foreach ([
            $import,
            $sanofi,
            $lvmh,
            F::transfert($sanofi, '2021-01-05', '30', '-2400.00', $import),
            $dividendeExclu ? F::exclue(F::dividende($sanofi, '2022-05-10', '100.80', $import)) : F::dividende($sanofi, '2022-05-10', '100.80', $import),
            F::vente($sanofi, '2024-03-01', '30', '2696.50', $import),
            F::achat($lvmh, '2026-06-01', '2', '-300.00', $import),
        ] as $entite) {
            $em->persist($entite);
        }
        for ($i = 0; $quarante && $i < 40; ++$i) {
            $ligne = F::ligne(\sprintf('Ligne %02d', $i), \sprintf('FR00000001%02d', $i), '110', '2026-12-01');
            $em->persist($ligne);
            $em->persist(F::achat($ligne, '2026-06-01', '1', '-100', $import));
        }
        $em->flush();
    }

    private function idDeSanofi(): int
    {
        return $this->entityManager()->getRepository(Ligne::class)->findOneBy(['isin' => self::SANOFI])?->getId() ?? throw new \LogicException('Ligne Sanofi absente.');
    }

    private function ouvrirLePanneauDeSanofi(string $adresse): void
    {
        $this->navigateur->request('GET', $adresse);
        $this->attendre(
            fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined" && document.querySelector("dialog.panneau[data-controller=panneau]:not([data-secours])") !== null'),
            'Le panneau n\'est pas prêt : Turbo ou son contrôleur n\'est pas connecté.',
        );
        $this->cliquer('tr.ligne[data-isin="'.self::SANOFI.'"] td.instrument a');
        $this->attendre(fn (): bool => $this->panneauOuvert() && 'Sanofi' === $this->texte('#panneau-titre'), 'Le panneau de Sanofi ne s\'est pas ouvert.');
    }

    private function bouton(string $nomAccessible): string
    {
        return 'dialog.panneau button[aria-label="'.$nomAccessible.'"]';
    }

    private function panneauOuvert(): bool
    {
        return true === $this->script('return document.querySelector("dialog.panneau")?.open === true');
    }

    private function texte(string $selecteur): string
    {
        $texte = $this->script(\sprintf('return document.querySelector(%s)?.textContent ?? ""', json_encode($selecteur, \JSON_THROW_ON_ERROR)));

        return \is_string($texte) ? trim((string) preg_replace('/\s+/u', ' ', $texte)) : '';
    }

    private function adresse(): string
    {
        $adresse = $this->script('return location.pathname + location.search');

        return \is_string($adresse) ? $adresse : '';
    }

    private function nombreExclues(): int
    {
        return $this->entityManager()->getRepository(Operation::class)->count(['exclueDuCalcul' => true]);
    }
}
