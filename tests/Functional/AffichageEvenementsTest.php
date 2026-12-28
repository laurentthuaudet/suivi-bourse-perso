<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Enum\TypeOperation;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Libellés, signalement et frises des événements, à l'écran (données fictives).
 */
final class AffichageEvenementsTest extends TestFonctionnel
{
    private const string AVERTISSEMENT = 'Événement(s) de titres non pris en compte : %d. La quantité détenue, la valeur actuelle et la performance peuvent être inexactes.';

    #[TestDox('RG-221 / RG-25 — Remboursement de 50,00 € et fusion sans montant : libellés, sans quantité ni cours (scénario)')]
    public function testRG221RemboursementEtFusion(): void
    {
        $ligne = $this->alpha([[TypeOperation::RemboursementCapital, '50'], [TypeOperation::Fusion, null]]);

        $panneau = $this->panneau($ligne);

        self::assertSame([
            ['02/01/2025', 'Achat', '1 000', '10,00 EUR', '-5 000,00 €'],
            ['12/06/2025', 'Remboursement de capital', '', '', '50,00 €'],
            ['12/06/2025', 'Fusion', '', '', ''],
        ], self::elements($panneau));
        foreach (['Exclure : Remboursement de capital du 12/06/2025', 'Exclure : Fusion du 12/06/2025'] as $bouton) {
            self::assertCount(1, $panneau->filter(\sprintf('button[aria-label="%s"]', $bouton)), $bouton);
        }
        $reintegre = $this->cliquer($panneau, 'Exclure : Fusion du 12/06/2025');
        self::assertCount(1, $reintegre->filter('button[aria-label="Réintégrer : Fusion du 12/06/2025"]'));
    }

    #[TestDox('RG-221 — Détail d\'un import : libellés exacts, quantité et montant vides sans montant')]
    public function testRG221PanneauDUnImport(): void
    {
        $this->alpha([[TypeOperation::ContrePassationDividende, '-3'], [TypeOperation::Regroupement, null]]);

        $panneau = $this->client->request('GET', '/imports/'.$this->dernierImport()->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        $importees = $panneau->filter('#importees tr.element')->each(static fn (Crawler $tr): array => [$tr->filter('td.type')->text(), $tr->filter('td.quantite')->text(), $tr->filter('td.montant')->text()]);

        self::assertContains(['Dividende en espèces - Contre-passation', '', '-3,00 €'], $importees);
        self::assertContains(['Regroupement d\'actions', '', ''], $importees);
    }

    #[TestDox('RG-23 — Contre-passation seule : total perçu affiché avec son signe, sans couleur')]
    public function testRG23TotalPercuNegatif(): void
    {
        $ligne = F::ligne('Alpha');
        $this->enregistrer($ligne, [F::operation($ligne, TypeOperation::ContrePassationDividende, '2025-06-12', null, '-12', self::nouvelImport())]);

        $total = $this->panneau($ligne)->filter('#ligne-percu .valeur');

        self::assertSame('-12,00 €', $total->text());
        self::assertSame('valeur', $total->attr('class'));
    }

    #[TestDox('RG-219 — Regroupement en attente : mention sous « Alpha », valeur actuelle de 5 000,00 € (scénario)')]
    public function testRG219RegroupementEnAttente(): void
    {
        $this->alpha([[TypeOperation::Regroupement, null]]);

        $liste = $this->client->request('GET', '/');

        self::assertSame('FR0000000001 · FIC:xpar · 1 événement de titres non pris en compte', self::cellule($liste, 'FR0000000001', 'details'));
        self::assertSame('5 000,00 €', self::cellule($liste, 'FR0000000001', 'valeur-actuelle'));
    }

    /**
     * @param list<array{TypeOperation, ?string}> $evenements
     */
    #[TestDox('RG-219 / RG-220 — Mention et avertissement : toute la famille, avec ou sans montant, au singulier et au pluriel')]
    #[DataProvider('signalements')]
    public function testRG219RG220Signalement(array $evenements, int $nombre): void
    {
        $ligne = $this->alpha($evenements);

        $liste = $this->client->request('GET', '/');
        $mention = $liste->filter('tr.ligne .evenements-titres');
        $avertissement = $this->panneau($ligne)->filter('#avertissement-titres');

        if (0 === $nombre) {
            self::assertCount(0, $mention);
            self::assertCount(0, $avertissement);

            return;
        }
        self::assertSame(1 === $nombre ? '1 événement de titres non pris en compte' : $nombre.' événements de titres non pris en compte', $mention->text());
        self::assertSame(\sprintf(self::AVERTISSEMENT, $nombre), $avertissement->text());
    }

    /**
     * @return iterable<string, array{list<array{TypeOperation, ?string}>, int}>
     */
    public static function signalements(): iterable
    {
        yield 'aucun événement de titres' => [[[TypeOperation::RemboursementCapital, '5']], 0];
        yield 'scission avec montant' => [[[TypeOperation::Scission, '3.20']], 1];
        yield 'place boursière' => [[[TypeOperation::PlaceBoursiere, null]], 1];
        yield 'deux événements' => [[[TypeOperation::Fusion, null], [TypeOperation::Change, null]], 2];
    }

    #[TestDox('RG-219 / RG-220 — Ligne soldée : signalée de la même façon')]
    public function testRG219LigneSoldee(): void
    {
        $ligne = F::ligne('Alpha');
        $this->enregistrer($ligne, [F::operation($ligne, TypeOperation::Fusion, '2025-06-12', null, null, self::nouvelImport())]);

        self::assertSame('1 événement de titres non pris en compte', $this->client->request('GET', '/')->filter('.evenements-titres')->text());
        self::assertCount(1, $this->panneau($ligne)->filter('#avertissement-titres'));
    }

    #[TestDox('RG-219 — Mention après celle des opérations exclues ; rien sur les chiffres clés ni sur « Portefeuille actuel »')]
    public function testRG219ApresLesExclues(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000120073', '5', '2026-01-02', null);
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::achat($ligne, '2025-01-02', '10', '-50', $import),
            F::exclue(F::dividende($ligne, '2025-03-03', '1', $import)),
            F::operation($ligne, TypeOperation::Fusion, '2025-06-12', null, null, $import),
        ]);

        $liste = $this->client->request('GET', '/');

        self::assertSame('FR0000120073 · 1 opération exclue · 1 événement de titres non pris en compte', self::cellule($liste, 'FR0000120073', 'details'));
        self::assertStringNotContainsString('événement', $liste->filter('#chiffres-cles')->text());
        self::assertStringNotContainsString('événement de titres', $this->client->request('GET', '/portefeuille')->filter('body')->text());
    }

    #[TestDox('RG-220 / RG-219 — Fusion exclue : avertissement et mention disparaissent, chiffres inchangés ; réintégrée, ils reviennent (scénario « Événement exclu »)')]
    public function testRG220ExclusionEtReintegration(): void
    {
        $ligne = $this->alpha([[TypeOperation::Fusion, null]]);
        $panneau = $this->panneau($ligne);
        $avant = $panneau->filter('#chiffres-ligne')->text();
        self::assertSame(\sprintf(self::AVERTISSEMENT, 1), $panneau->filter('#avertissement-titres')->text());

        $exclu = $this->cliquer($panneau, 'Exclure : Fusion du 12/06/2025');

        self::assertCount(0, $exclu->filter('#avertissement-titres'));
        self::assertSame($avant, $this->panneau($ligne)->filter('#chiffres-ligne')->text());
        self::assertCount(0, $this->client->request('GET', '/')->filter('.evenements-titres'));

        $this->cliquer($this->panneau($ligne), 'Réintégrer : Fusion du 12/06/2025');

        self::assertCount(1, $this->panneau($ligne)->filter('#avertissement-titres'));
        self::assertCount(1, $this->client->request('GET', '/')->filter('.evenements-titres'));
    }

    #[TestDox('RG-174 / RG-90 / RG-198 — Événement de titres sans montant seul : « Aucun flux retenu pour le calcul. », pas de frise ni sur la ligne ni sur le portefeuille')]
    public function testRG174SansFlux(): void
    {
        $ligne = F::ligne('Alpha');
        $this->enregistrer($ligne, [F::operation($ligne, TypeOperation::Fusion, '2025-06-12', null, null, self::nouvelImport())]);

        $panneau = $this->panneau($ligne);

        self::assertSame('Aucun flux retenu pour le calcul.', $panneau->filter('#flux-retenus .vide-section')->text());
        self::assertSame('Aucun flux retenu pour le calcul : la frise ne peut pas être tracée.', $panneau->filter('#frise-sans-flux')->text());
        self::assertCount(0, $this->client->request('GET', '/')->filter('#frise-portefeuille [data-controller="frise"]'));
    }

    #[TestDox('RG-176 / RG-212 — Légendes des deux frises : « Dividende ou autre somme » et « Division ou autre événement de titres »')]
    public function testRG176RG212Legendes(): void
    {
        $ligne = $this->alpha([[TypeOperation::RemboursementCapital, '50'], [TypeOperation::Fusion, null]]);

        $liLigne = $this->panneau($ligne)->filter('#frise-legende li')->each(static fn (Crawler $li): string => $li->text());
        $liPortefeuille = $this->client->request('GET', '/')->filter('#frise-portefeuille-legende li')->each(static fn (Crawler $li): string => $li->text());

        foreach ([$liLigne, $liPortefeuille] as $legende) {
            self::assertSame(['Dividende ou autre somme', 'Division ou autre événement de titres'], \array_slice($legende, -2));
        }
    }

    /**
     * Ligne « Alpha » : 1 000 actions achetées 5 000,00 €, au cours de 5,00 €, et les événements du 12/06/2025.
     *
     * @param list<array{TypeOperation, ?string}> $evenements
     */
    private function alpha(array $evenements): Ligne
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '5', '2026-01-02');
        $import = self::nouvelImport();
        $operations = [F::achat($ligne, '2025-01-02', '1000', '-5000', $import)];
        foreach ($evenements as [$type, $montant]) {
            $operations[] = F::operation($ligne, $type, '2025-06-12', null, $montant, $import);
        }

        return $this->enregistrer($ligne, $operations);
    }

    private function panneau(Ligne $ligne): Crawler
    {
        $crawler = $this->client->request('GET', '/ligne/'.$ligne->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    private function cliquer(Crawler $panneau, string $nomAccessible): Crawler
    {
        $this->client->submit($panneau->filter(\sprintf('button[aria-label="%s"]', $nomAccessible))->form());
        self::assertResponseRedirects();

        return $this->client->followRedirect();
    }

    /**
     * @return list<list<string>>
     */
    private static function elements(Crawler $crawler): array
    {
        return $crawler->filter('#historique tr.element')->each(static fn (Crawler $tr): array => [
            $tr->filter('td.date')->text(),
            $tr->filter('td.type .libelle')->text(),
            $tr->filter('td.quantite')->text(),
            $tr->filter('td.cours')->text(),
            $tr->filter('td.montant')->text(),
        ]);
    }
}
