<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\ActionsRecues;
use App\Entity\EffetTitres;
use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Form\PageExpiree;
use App\Tests\Support\Fabrique as F;
use Facebook\WebDriver\WebDriverDimension;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Position de la liste derrière le panneau après chaque action faite d'un clic (RG-79, RG-93, RG-94, RG-232, RG-233, RG-235, RG-258),
 * dans un vrai Chrome. Les actions sont enchaînées sur une même ligne : un seul chargement de la liste.
 */
final class PositionDeLaListeTest extends TestPanneauEffets
{
    private const string MU = 'FR0000000050';
    private const string TEMOIN = 'FR0000000168';

    private Operation $disparue;

    private Operation $evenementDisparu;

    #[TestDox('RG-79 — Chaque bouton sans boîte de dialogue, puis chaque refus, garde la position de la liste, panneau ouvert puis fermé')]
    public function testRG79PositionDeLaListeConservee(): void
    {
        $this->listeDeQuaranteLignes();
        $position = $this->ouvrirDepuisLeMilieuDeLaListe(self::MU, 'Mu');

        foreach ([
            ['Tout réintégrer', 'button.tout-reintegrer', 'Opérations réintégrées dans le calcul : 2.'],
            ['Exclure', $this->bouton('Exclure : Dividende du 10/05/2022'), 'Opération exclue du calcul.'],
            ['Réintégrer', $this->bouton('Réintégrer : Dividende du 10/05/2022'), 'Opération réintégrée dans le calcul.'],
            ['Marquer comme traité', $this->bouton('Marquer comme traité : '.self::REGROUPEMENT), 'Événement marqué comme traité.'],
            ['Remettre à traiter', $this->bouton('Remettre à traiter : '.self::REGROUPEMENT), 'Événement remis à traiter.'],
            ['Annuler l\'effet', $this->bouton('Annuler l\'effet : Fusion du 12/06/2023'), 'Effet annulé.'],
            ['Annuler les actions reçues', $this->bouton('Annuler les actions reçues : Scission ou distribution de BSA du 12/06/2022'), 'Actions reçues annulées. Ligne supprimée, faute d\'opération : Nu.'],
            ['Annuler le rattachement', $this->bouton('Annuler le rattachement : Kappa, remplacé le 02/04/2024'), 'Rattachement annulé : Kappa est de nouveau une ligne séparée.'],
        ] as [$action, $bouton, $message]) {
            $this->cliquerEtVerifier($action, $bouton, $message, $position);
        }

        // Refus avec retour au panneau : page expirée, opération disparue (RG-98), événement disparu (RG-238).
        $this->script('document.querySelector(\'dialog.panneau button[aria-label="Exclure : Dividende du 10/05/2022"]\').form.querySelector(\'input[name$="[_token]"]\').remove()');
        $this->cliquerEtVerifier('Page expirée', $this->bouton('Exclure : Dividende du 10/05/2022'), PageExpiree::MESSAGE, $position);
        $this->supprimerEnBase($this->disparue);
        $this->cliquerEtVerifier('RG-98', $this->bouton('Exclure : Dividende du 10/05/2021'), 'Cette opération n\'existe plus. Rien n\'a été modifié.', $position);
        $this->supprimerEnBase($this->evenementDisparu);
        $this->cliquerEtVerifier('RG-238', $this->bouton('Marquer comme traité : Change du 03/03/2021'), 'Cette saisie n\'est plus possible : l\'événement ou le rattachement a changé. Rien n\'a été modifié.', $position);

        $this->cliquer('#fermer-panneau');
        $this->attendre(fn (): bool => !$this->panneauOuvert(), 'Le panneau ne s\'est pas fermé.');
        self::assertSame($position, $this->position(), 'Position après la fermeture du panneau.');
    }

    #[TestDox('RG-79 / RG-37 — Ligne supprimée entre-temps : la liste s\'affiche sans panneau, l\'ancienne position n\'est pas rétablie')]
    public function testRG79LigneSupprimee(): void
    {
        $this->listeDeQuaranteLignes();
        $position = $this->ouvrirDepuisLeMilieuDeLaListe(self::TEMOIN, 'Ligne 20');
        $em = $this->entityManager();
        $ligne = $em->getRepository(Ligne::class)->findOneBy(['isin' => self::TEMOIN]) ?? throw new \LogicException('Ligne absente.');
        foreach ($em->getRepository(Operation::class)->findBy(['ligne' => $ligne]) as $operation) {
            $em->remove($operation);
        }
        $em->remove($ligne);
        $em->flush();

        $this->cliquerEtAttendreLaPage($this->bouton('Exclure : Achat du 01/06/2026'));

        $this->attendre(fn (): bool => 'Cette ligne n\'existe plus. Consultez la liste des lignes.' === $this->texte('#messages'), 'Message de ligne supprimée absent.');
        self::assertFalse($this->panneauOuvert());
        self::assertNotSame($position, $this->position());
        self::assertNull($this->script('return sessionStorage.getItem("panneau-defilement")'));
    }

    private function cliquerEtVerifier(string $action, string $bouton, string $message, int $position): void
    {
        $this->cliquerEtAttendreLaPage($bouton);

        $this->attendreMessageDuPanneau($message);
        $this->attendre(fn (): bool => $position === $this->position(), $action.' : la position de la liste n\'est pas conservée.');
        self::assertTrue($this->panneauOuvert(), $action);
    }

    /**
     * La page est remplacée par la visite Turbo : la position n'est lue qu'à la fin de celle-ci.
     */
    private function cliquerEtAttendreLaPage(string $bouton): void
    {
        $this->script('window.__chargee = false; document.addEventListener("turbo:load", () => { window.__chargee = true; }, {once: true})');
        $this->cliquer($bouton);
        $this->attendre(fn (): bool => true === $this->script('return window.__chargee'), 'La page n\'a pas été remplacée.');
    }

    private function ouvrirDepuisLeMilieuDeLaListe(string $isin, string $nom): int
    {
        $this->navigateur->manage()->window()->setSize(new WebDriverDimension(1200, 400));
        $this->navigateur->request('GET', '/');
        $this->attendre(
            fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined" && document.querySelector("dialog.panneau[data-controller=panneau]:not([data-secours])") !== null'),
            'Le panneau n\'est pas prêt.',
        );
        $this->script('document.querySelector(\'tr.ligne[data-isin="'.$isin.'"]\').scrollIntoView({block: "center"})');
        $position = $this->position();
        self::assertGreaterThan(0, $position, 'La page défile : la position est vérifiable.');
        $this->cliquer('tr.ligne[data-isin="'.$isin.'"] td.instrument a');
        $this->attendre(fn (): bool => $this->panneauOuvert() && $nom === $this->texte('#panneau-titre'), 'Le panneau ne s\'est pas ouvert.');

        return $position;
    }

    private function position(): int
    {
        $position = $this->script('return Math.round(window.scrollY)');
        self::assertIsInt($position);

        return $position;
    }

    private function supprimerEnBase(Operation $operation): void
    {
        $em = $this->entityManager();
        $em->remove($em->find(Operation::class, $operation->getId()) ?? throw new \LogicException('Opération absente.'));
        $em->flush();
    }

    /**
     * Quarante lignes témoins, et Mu qui porte de quoi afficher chaque bouton ; Kappa est son ancien titre, Nu n'a que ses actions reçues.
     */
    private function listeDeQuaranteLignes(): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'position.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $mu = F::ligne('Mu', self::MU, '10', '2026-12-01');
        $kappa = F::ligne('Kappa', 'FR0000000051', '10', '2026-12-01');
        $nu = F::ligne('Nu', 'FR0000000052', '10', '2026-12-01');
        $fusion = F::operation($mu, TypeOperation::Fusion, '2023-06-12', null, null, $import);
        $scission = F::operation($mu, TypeOperation::Scission, '2022-06-12', null, null, $import);
        $this->disparue = F::dividende($mu, '2021-05-10', '10', $import);
        $this->evenementDisparu = F::operation($mu, TypeOperation::Change, '2021-03-03', null, null, $import);
        $entites = [
            $import, $mu, $kappa, $nu,
            F::achat($mu, '2021-01-05', '100', '-1000', $import),
            F::exclue(F::achat($mu, '2024-01-02', '1', '-10', $import)),
            F::exclue(F::achat($mu, '2024-01-03', '1', '-10', $import)),
            F::dividende($mu, '2022-05-10', '50', $import),
            $this->disparue,
            $this->evenementDisparu,
            F::operation($mu, TypeOperation::Regroupement, '2025-03-03', null, null, $import),
            $fusion,
            $scission,
            F::achat($kappa, '2021-01-05', '10', '-100', $import),
            EffetTitres::deLEvenement($fusion, null, F::nombre('100'), F::nombre('100')),
            EffetTitres::rattachement($kappa, $mu, new \DateTimeImmutable('2024-04-02'), F::nombre('10'), F::nombre('10')),
            new ActionsRecues($scission, $nu, F::nombre('12')),
        ];
        for ($i = 0; $i < 40; ++$i) {
            $ligne = F::ligne(\sprintf('Ligne %02d', $i), \sprintf('FR00000001%02d', $i + 48), '110', '2026-12-01');
            array_push($entites, $ligne, F::achat($ligne, '2026-06-01', '1', '-100', $import));
        }
        // Classées après Mu (rendement nul) : il reste sous elle plus d'une rangée à faire défiler, même quand la liste en perd une.
        for ($i = 0; $i < 3; ++$i) {
            $ligne = F::ligne(\sprintf('Queue %d', $i), \sprintf('FR00000009%02d', $i), '100', '2026-12-01');
            array_push($entites, $ligne, F::achat($ligne, '2026-06-01', '1', '-100', $import));
        }
        foreach ($entites as $entite) {
            $em->persist($entite);
        }
        $em->flush();
    }
}
