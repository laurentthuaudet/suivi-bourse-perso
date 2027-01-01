<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Controller\EffetTitresController;
use App\Controller\LigneController;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Form\PageExpiree;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;

/**
 * Saisie, modification, annulation et marque « traité » des événements de titres, par l'interface.
 */
final class SaisieEffetsTest extends TestEffets
{
    private const string FUSION = 'Fusion du 12/06/2023';
    private const string REGROUPEMENT = 'Regroupement d\'actions du 03/03/2025';

    #[TestDox('RG-224 — Regroupement avec rompus : 142 saisi pour 1 000 en gardant « Même titre » (scénario)')]
    public function testRG224RegroupementAvecRompus(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');

        $boite = $this->boite($alpha, 'Saisir l\'effet : '.self::REGROUPEMENT);
        self::assertSame('Effet de l\'événement du 03/03/2025', $boite->filter('#boite-titre')->text());
        self::assertSame('Actions détenues avant l\'événement : 1 000.', $boite->filter('#quantite-avant')->text());
        self::assertSame(['Nombre d\'actions après l\'événement', 'Titre après l\'événement'], self::textes($boite, '.champ label'));
        self::assertSame(['Même titre'], self::textes($boite, '#effet_titre option[selected], #effet_titre option:first-child'));
        self::assertSame('', $boite->filter('#effet_nombre')->attr('value') ?? '', 'Le champ est vide à la première saisie.');

        $page = $this->valider($boite, ['nombre' => '142']);

        self::assertContains(EffetTitresController::EFFET_ENREGISTRE, self::messages($page));
        self::assertSame('142', self::quantite($page));
        self::assertCount(0, $page->filter('#avertissement-titres'));
        self::assertSame([[null, '2025-03-03', '1000.000000', '142.000000']], $this->saisies());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function nombresAcceptes(): iterable
    {
        yield 'RG-224 — virgule' => ['142,5', '142,5'];
        yield 'RG-224 — point' => ['142.5', '142,5'];
        yield 'RG-224 — six décimales' => ['0,000001', '0,000001'];
        yield 'RG-224 — même nombre que la quantité détenue, « Même titre »' => ['1000', '1 000'];
    }

    #[DataProvider('nombresAcceptes')]
    #[TestDox('RG-224 — Nombre avec virgule ou point accepté ; identique à la quantité : aucun chiffre ne change et l\'événement n\'est plus en attente')]
    public function testRG224NombreAccepte(string $saisi, string $attendu): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');

        $page = $this->valider($this->boite($alpha, 'Saisir l\'effet : '.self::REGROUPEMENT), ['nombre' => $saisi]);

        self::assertSame($attendu, self::quantite($page));
        self::assertCount(0, $page->filter('#avertissement-titres'));
    }

    #[TestDox('RG-224 / RG-227 — Page expirée : seul son message, rien n\'est enregistré (effet et rattachement)')]
    public function testRG224PageExpiree(): void
    {
        $alpha = $this->alpha();
        $this->creer('Beta', self::BETA, '1');
        $this->evenement($alpha, '2025-03-03');

        foreach (['Saisir l\'effet : '.self::REGROUPEMENT, 'Rattacher à un autre titre'] as $nom) {
            $boite = $this->boite($alpha, $nom);
            $this->expirerLaPage();
            $reponse = $this->valider($boite, ['nombre' => '']);
            self::assertResponseStatusCodeSame(422);
            self::assertSame([PageExpiree::MESSAGE], self::erreurs($reponse));
            $this->client->setServerParameter('HTTP_SEC_FETCH_SITE', 'same-origin');
        }
        self::assertSame([], $this->saisies());
    }

    #[TestDox('RG-224 — « Modifier l\'effet » : champs préremplis, quantité d\'avant recalculée ; changer le titre remplace le rattachement')]
    public function testRG224Modifier(): void
    {
        $alpha = $this->alpha('600');
        $nv = $this->creer('Alpha NV', self::NV, '1', '2024-01-02');
        $beta = $this->creer('Beta', self::BETA, '1');
        $this->evenement($alpha, '2023-06-12', TypeOperation::Fusion);
        $this->valider($this->boite($alpha, 'Saisir l\'effet : '.self::FUSION), ['nombre' => '300', 'titre' => (string) $nv->getId()]);

        $boite = $this->boite($nv, 'Modifier l\'effet : '.self::FUSION);
        self::assertSame('Actions détenues avant l\'événement : 600.', $boite->filter('#quantite-avant')->text());
        self::assertSame('300', $boite->filter('#effet_nombre')->attr('value'));
        self::assertSame('Alpha NV · '.self::NV, $boite->filter('#effet_titre option[selected]')->text());

        $page = $this->valider($boite, ['titre' => (string) $beta->getId()]);

        self::assertContains(EffetTitresController::EFFET_ENREGISTRE, self::messages($page));
        self::assertSame('Beta', $page->filter('#panneau-titre')->text());
        self::assertSame([[self::BETA, '2023-06-12', '600.000000', '300.000000']], $this->saisies());
        self::assertCount(2, $this->liste()->filter('#lignes tr.ligne'));
    }

    #[TestDox('RG-224 / RG-252 — « Scission ou distribution de BSA » et sa contre-passation : aucune saisie d\'effet ; les actions reçues se saisissent sur la scission seule')]
    public function testRG224Scission(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2024-01-02', TypeOperation::Scission);
        $this->evenement($alpha, '2024-02-02', TypeOperation::ContrePassationScission);

        $panneau = $this->panneau($alpha);

        // Le premier libellé est le début du second : les deux opérations, la scission en premier.
        self::assertSame(['Saisir les actions reçues', 'Marquer comme traité', 'Exclure', 'Marquer comme traité', 'Exclure'], self::boutons($panneau, 'Scission ou distribution de BSA'));
    }

    /**
     * @return iterable<string, array{string, TypeOperation}>
     */
    public static function typesAvecEffet(): iterable
    {
        yield 'RG-224 — Fusion' => ['Fusion', TypeOperation::Fusion];
        yield 'RG-224 — Regroupement d\'actions' => ['Regroupement d\'actions', TypeOperation::Regroupement];
        yield 'RG-224 — Change' => ['Change', TypeOperation::Change];
        yield 'RG-224 — Place boursière' => ['Place boursière', TypeOperation::PlaceBoursiere];
    }

    #[DataProvider('typesAvecEffet')]
    #[TestDox('RG-224 / RG-232 / RG-233 — Boutons d\'un événement et leurs noms pour les lecteurs d\'écran : « <bouton> : <événement> du <date> »')]
    public function testRG224NomsDesBoutons(string $libelle, TypeOperation $type): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2023-06-12', $type);

        $panneau = $this->panneau($alpha);
        $nom = $libelle.' du 12/06/2023';
        $noms = static fn (\Symfony\Component\DomCrawler\Crawler $p): array => array_values(array_filter($p->filter('td.calcul button')->each(
            static fn (\Symfony\Component\DomCrawler\Crawler $b): string => $b->attr('aria-label') ?? '',
        ), static fn (string $n): bool => str_ends_with($n, $nom)));

        self::assertSame(['Saisir l\'effet : '.$nom, 'Marquer comme traité : '.$nom, 'Exclure : '.$nom], $noms($panneau));

        $page = $this->valider($this->boite($alpha, 'Saisir l\'effet : '.$nom), ['nombre' => '10']);

        self::assertSame(['Modifier l\'effet : '.$nom, 'Annuler l\'effet : '.$nom], $noms($page));
    }

    #[TestDox('RG-231 / RG-243 — Saisi 100 pour 1 000, quantité d\'avant devenue 1 500 : « Modifier » prérempli de 150 ; l\'enregistrer retire les mentions')]
    public function testRG231ModifierApresRecalcul(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');
        $this->valider($this->boite($alpha, 'Saisir l\'effet : '.self::REGROUPEMENT), ['nombre' => '100']);
        $this->ajouter($alpha, F::achat($this->ligne(self::ALPHA), '2020-01-02', '500', '-500', $this->import = self::nouvelImport()));

        self::assertSame('150', self::quantite($this->panneau($alpha)));
        $boite = $this->boite($alpha, 'Modifier l\'effet : '.self::REGROUPEMENT);
        self::assertSame('150', $boite->filter('#effet_nombre')->attr('value'));
        self::assertSame('Actions détenues avant l\'événement : 1 500.', $boite->filter('#quantite-avant')->text());

        $page = $this->valider($boite);

        self::assertSame('150', self::quantite($page));
        self::assertCount(0, $page->filter('.saisie-a-verifier'));
        self::assertSame([[null, '2025-03-03', '1500.000000', '150.000000']], $this->saisies());
    }

    #[TestDox('RG-231 — Nombre recalculé nul : « Modifier » prérempli du nombre saisi à l\'origine, enregistrement refusé (RG-234)')]
    public function testRG231ModifierSansAction(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');
        $this->valider($this->boite($alpha, 'Saisir l\'effet : '.self::REGROUPEMENT), ['nombre' => '100']);
        $this->cliquer($this->panneau($alpha), 'Exclure : Achat du 05/01/2021');

        $boite = $this->boite($alpha, 'Modifier l\'effet : '.self::REGROUPEMENT);
        self::assertSame('100', $boite->filter('#effet_nombre')->attr('value'));
        $reponse = $this->valider($boite);

        self::assertResponseStatusCodeSame(422);
        self::assertStringStartsWith('Aucune action détenue avant le 03/03/2025.', self::erreurs($reponse)[0]);
    }

    #[TestDox('RG-226 — Fusion puis vente sous le nouveau code ISIN : une seule ligne, soldée (scénario)')]
    public function testRG226FusionPuisVente(): void
    {
        $alpha = $this->alpha('600');
        $nv = $this->creer('Alpha NV', self::NV);
        $this->ajouter($nv, F::vente($this->ligne(self::NV), '2024-03-01', '600', '7500', $this->import));
        $this->evenement($alpha, '2023-06-12', TypeOperation::Fusion);

        $page = $this->valider($this->boite($alpha, 'Saisir l\'effet : '.self::FUSION), ['nombre' => '600', 'titre' => (string) $nv->getId()]);

        self::assertSame('Alpha NV', $page->filter('#panneau-titre')->text());
        self::assertSame('0', self::quantite($page));
        self::assertNotSame('—', $page->filter('#ligne-performance .valeur')->text());
        self::assertSame(['Alpha NV'], self::textes($this->liste(), '#lignes tr.ligne .instrument a'));
    }

    #[TestDox('RG-226 — Titres proposés : « Même titre » puis les autres lignes, par nom puis code ISIN')]
    public function testRG226TitresProposes(): void
    {
        $alpha = $this->alpha();
        $this->creer('Zeta', self::NV, '1');
        $this->creer('Beta', self::GAMMA, '1');
        $this->creer('Beta', self::BETA, '1');
        $this->evenement($alpha, '2025-03-03');

        $boite = $this->boite($alpha, 'Saisir l\'effet : '.self::REGROUPEMENT);

        self::assertSame(['Même titre', 'Beta · '.self::GAMMA, 'Beta · '.self::BETA, 'Zeta · '.self::NV], self::textes($boite, '#effet_titre option'));
    }

    #[TestDox('RG-226 — Chaîne A vers B puis B vers C : la ligne C compte les trois titres ; annuler B vers C rétablit B avec son ancien titre A')]
    public function testRG226Chaine(): void
    {
        $a = $this->alpha('100');
        $b = $this->creer('Beta', self::BETA, '10');
        $c = $this->creer('Gamma', self::GAMMA, '1');
        $this->rattacher($a, $b, '2022-01-03', '100', '50');
        $this->rattacher($b, $c, '2023-01-03', '60', '30');

        self::assertSame('31', self::quantite($this->panneau($c)));

        $page = $this->cliquer($this->panneau($c), 'Annuler le rattachement : Beta, remplacé le 03/01/2023');

        self::assertContains('Rattachement annulé : Beta est de nouveau une ligne séparée.', self::messages($page));
        self::assertSame('1', self::quantite($page));
        self::assertSame(['60', ['Alpha · '.self::ALPHA]], [self::quantite($this->panneau($b)), array_map(
            static fn (string $t): string => explode(' : ', $t)[0],
            self::textes($this->panneau($b), '#anciens-titres .texte'),
        )]);
    }

    #[TestDox('RG-226 — Deux anciens titres rattachés à la même ligne : acceptés ; un titre rattaché n\'est plus proposé')]
    public function testRG226DeuxAnciensTitres(): void
    {
        $a = $this->alpha('100');
        $b = $this->creer('Beta', self::BETA, '10');
        $c = $this->creer('Gamma', self::GAMMA, '1');

        $this->valider($this->boite($a, 'Rattacher à un autre titre'), ['titre' => (string) $c->getId(), 'date' => '2022-01-03', 'nombre' => '5']);
        $boite = $this->boite($b, 'Rattacher à un autre titre');
        self::assertSame(['', 'Gamma · '.self::GAMMA], self::textes($boite, '#effet_titre option'));
        $page = $this->valider($boite, ['titre' => (string) $c->getId(), 'date' => '2022-02-03', 'nombre' => '2']);

        self::assertSame('8', self::quantite($page));
        self::assertCount(1, $this->liste()->filter('#lignes tr.ligne'));
        self::assertCount(0, $this->panneau($c)->filter('button.rattacher'), 'Aucune autre ligne : pas de bouton (RG-227).');
    }

    #[TestDox('RG-226 — Autre événement d\'un titre déjà rattaché : seul « Même titre » est proposé')]
    public function testRG226TitreDejaRattache(): void
    {
        $alpha = $this->alpha();
        $nv = $this->creer('Alpha NV', self::NV, '1', '2024-01-02');
        $this->creer('Beta', self::BETA, '1');
        $this->evenement($alpha, '2022-06-12', TypeOperation::Fusion);
        $this->rattacher($alpha, $nv, '2023-06-12', '1000', '1000');

        $boite = $this->boite($nv, 'Saisir l\'effet : Fusion du 12/06/2022');

        self::assertSame(['Même titre'], self::textes($boite, '#effet_titre option'));
    }

    #[TestDox('RG-227 — Changement de code ISIN suivi d\'une division : 180 actions, l\'ancien titre quitte la liste (scénario) ; « Titre rattaché à <instrument>. »')]
    public function testRG227ChangementDeCode(): void
    {
        $beta = $this->creer('Beta', self::BETA, '80');
        $corp = $this->creer('Beta Corp.', self::NV, '10', '2024-02-05');
        $this->ajouter($corp, F::division($this->ligne(self::NV), '2024-06-10', '2', $this->import));

        $boite = $this->boite($beta, 'Rattacher à un autre titre');
        self::assertSame('Rattacher à un autre titre', $boite->filter('#boite-titre')->text());
        self::assertSame('Actions détenues aujourd\'hui : 80.', $boite->filter('#quantite-avant')->text());
        self::assertSame(['Nouveau titre', 'Date du changement', 'Nombre d\'actions après le changement'], self::textes($boite, '.champ label'));
        self::assertStringContainsString('Les divisions du nouveau titre postérieures à cette date s\'appliqueront aussi à ces actions.', $boite->filter('.champ-date')->text());
        self::assertSame('', $boite->filter('#effet_date')->attr('value') ?? '', 'Aucune date proposée.');
        self::assertSame('', $boite->filter('#effet_titre option')->first()->text(), 'Choix vide en tête.');
        self::assertCount(0, $boite->filter('#effet_titre option[selected]:not([value=""])'), 'Aucun titre proposé d\'avance.');

        $page = $this->valider($boite, ['titre' => (string) $corp->getId(), 'date' => '2024-04-02', 'nombre' => '80']);

        self::assertContains('Titre rattaché à Beta Corp.', self::messages($page));
        self::assertSame('180', self::quantite($page));
        self::assertSame(['Beta Corp.'], self::textes($this->liste(), '#lignes tr.ligne .instrument a'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function nomsDeTitre(): iterable
    {
        yield 'RG-227 — sans point' => ['Beta', 'Titre rattaché à Beta.'];
        yield 'RG-227 — plusieurs points à la fin' => ['Beta...', 'Titre rattaché à Beta...'];
        yield 'RG-227 — point ailleurs qu\'à la fin' => ['B.E.T.A Corp', 'Titre rattaché à B.E.T.A Corp.'];
    }

    #[DataProvider('nomsDeTitre')]
    #[TestDox('RG-227 — Le message se termine par un seul point, sans doubler celui du nom')]
    public function testRG227PointDuMessage(string $nom, string $message): void
    {
        $alpha = $this->alpha('80');
        $cible = $this->creer($nom, self::NV, '10', '2024-02-05');

        $page = $this->valider($this->boite($alpha, 'Rattacher à un autre titre'), ['titre' => (string) $cible->getId(), 'date' => '2024-04-02', 'nombre' => '80']);

        self::assertContains($message, self::messages($page));
    }

    #[TestDox('RG-233 — Mauvais titre : annuler rétablit les deux lignes avec les mêmes chiffres qu\'avant le rattachement (scénario)')]
    public function testRG233AnnulationRetablitTout(): void
    {
        $alpha = $this->alpha('600');
        $corp = $this->creer('Beta Corp.', self::NV, '10', '2024-02-05');
        $this->ajouter($alpha, F::dividende($this->ligne(self::ALPHA), '2022-02-02', '30', $this->import));
        $lire = fn (): array => [
            self::textes($this->liste(), '#chiffres-cles, #lignes tr.ligne'),
            self::textes($this->panneau($alpha), '#resume, #chiffres-ligne, #periodes, #flux, #historique tbody'),
            self::textes($this->panneau($corp), '#resume, #chiffres-ligne, #periodes, #flux, #historique tbody'),
        ];
        $avant = $lire();

        $this->valider($this->boite($alpha, 'Rattacher à un autre titre'), ['titre' => (string) $corp->getId(), 'date' => '2023-06-12', 'nombre' => '300']);
        $this->cliquer($this->panneau($corp), 'Annuler le rattachement : Alpha, remplacé le 12/06/2023');

        self::assertSame($avant, $lire());
    }

    #[TestDox('RG-233 — « Annuler l\'effet » sans rattachement : « Effet annulé. », l\'événement est de nouveau en attente')]
    public function testRG233AnnulerUnEffet(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');
        $page = $this->valider($this->boite($alpha, 'Saisir l\'effet : '.self::REGROUPEMENT), ['nombre' => '100']);

        $page = $this->cliquer($page, 'Annuler l\'effet : '.self::REGROUPEMENT);

        self::assertContains(EffetTitresController::EFFET_ANNULE, self::messages($page));
        self::assertSame('1 000', self::quantite($page));
        self::assertCount(1, $page->filter('#avertissement-titres'));
    }

    #[TestDox('RG-233 / RG-231 — Effet saisi sur toute la quantité pendant un rattachement annulé ensuite : recalculé en proportion et signalé')]
    public function testRG233EffetSaisiPendantLeRattachement(): void
    {
        $alpha = $this->alpha('600');
        $nv = $this->creer('Alpha NV', self::NV, '400', '2024-01-02');
        $this->rattacher($alpha, $nv, '2024-02-01', '600', '600');
        $this->evenement($nv, '2025-03-03');
        $this->valider($this->boite($nv, 'Saisir l\'effet : '.self::REGROUPEMENT), ['nombre' => '100']);

        $page = $this->cliquer($this->panneau($nv), 'Annuler le rattachement : Alpha, remplacé le 01/02/2024');

        self::assertSame('40', self::quantite($page));
        self::assertCount(1, $page->filter('p.saisie-a-verifier'));
    }

    #[TestDox('RG-233 / RG-153 — Ligne redevenue séparée et non détenue : ses objectifs sont supprimés')]
    public function testRG233ObjectifsSupprimes(): void
    {
        $alpha = $this->alpha('600');
        $nv = $this->creer('Alpha NV', self::NV);
        $this->ajouter($nv, F::vente($this->ligne(self::NV), '2024-03-01', '100', '750', $this->import));
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');
        $this->entityManager()->persist(new \App\Entity\ObjectifCours($this->ligne(self::NV)));
        $this->entityManager()->flush();
        $this->entityManager()->getConnection()->executeStatement('UPDATE objectif_cours SET central = 30');

        $this->cliquer($this->panneau($nv), 'Annuler le rattachement : Alpha, remplacé le 12/06/2023');

        self::assertSame(0, $this->entityManager()->getConnection()->fetchOne('SELECT COUNT(*) FROM objectif_cours'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function nombresRefuses(): iterable
    {
        yield 'RG-234 — vide' => [''];
        yield 'RG-234 — zéro' => ['0'];
        yield 'RG-234 — négatif' => ['-3'];
        yield 'RG-234 — illisible' => ['abc'];
        yield 'RG-234 — arrondi à 0 à 6 décimales' => ['0,0000001'];
        yield 'RG-234 — plus de 12 chiffres avant la virgule' => ['1000000000000'];
    }

    #[DataProvider('nombresRefuses')]
    #[TestDox('RG-224 / RG-234 — Nombre refusé, boîte ouverte, rien d\'enregistré')]
    public function testRG234NombreRefuse(string $nombre): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');

        $reponse = $this->valider($this->boite($alpha, 'Saisir l\'effet : '.self::REGROUPEMENT), ['nombre' => $nombre]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['Le nombre d\'actions doit être un nombre strictement positif.'], self::textes($reponse, '.champ-nombre .boite-erreurs p'));
        self::assertSame([], $this->saisies());
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function dates(): iterable
    {
        yield 'RG-234 — vide' => ['', false];
        yield 'RG-234 — illisible' => ['31/02/2024', false];
        yield 'RG-234 — future' => ['2026-12-10', false];
        yield 'RG-227 — aujourd\'hui' => ['2026-12-09', true];
    }

    #[DataProvider('dates')]
    #[TestDox('RG-227 / RG-234 — Date vide, illisible ou future refusée, date du jour acceptée')]
    public function testRG234Date(string $date, bool $acceptee): void
    {
        Clock::set(new MockClock('2026-12-09 10:00:00', 'Europe/Paris'));
        $alpha = $this->alpha();
        $beta = $this->creer('Beta', self::BETA, '1');

        $reponse = $this->valider($this->boite($alpha, 'Rattacher à un autre titre'), ['titre' => (string) $beta->getId(), 'date' => $date, 'nombre' => '5']);

        self::assertCount($acceptee ? 1 : 0, $this->saisies());
        if (!$acceptee) {
            self::assertSame(['Saisissez une date valide, au plus tard aujourd\'hui.'], self::erreurs($reponse));
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function titresRefuses(): iterable
    {
        yield 'RG-234 — absent de la liste' => ['absent'];
        yield 'RG-234 — supprimé entre-temps' => ['supprime'];
        yield 'RG-234 — rattaché entre-temps' => ['rattache'];
        yield 'RG-234 — aucun titre choisi (rattachement)' => ['vide'];
    }

    #[DataProvider('titresRefuses')]
    #[TestDox('RG-234 — « Choisissez un titre de la liste. »')]
    public function testRG234TitreRefuse(string $cas): void
    {
        $alpha = $this->alpha();
        $beta = $this->creer('Beta', self::BETA, '1', import: $autre = self::nouvelImport());
        $gamma = $this->creer('Gamma', self::GAMMA, '1');
        $boite = $this->boite($alpha, 'Rattacher à un autre titre');
        $titre = match ($cas) {
            'absent' => '999999',
            'vide' => '',
            default => (string) $beta->getId(),
        };
        if ('supprime' === $cas) {
            $this->supprimerImport($this->entityManager()->find($autre::class, $autre->getId()) ?? $autre);
        }
        if ('rattache' === $cas) {
            $this->rattacher($beta, $gamma, '2022-01-03', '1', '1');
        }

        $reponse = $this->valider($boite, ['titre' => $titre, 'date' => '2023-06-12', 'nombre' => '5']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['Choisissez un titre de la liste.'], self::textes($reponse, '.champ-titre .boite-erreurs p'));
    }

    #[TestDox('RG-234 — Opérations toutes exclues : « Aucune action détenue avant le 12/06/2023. … », boîte ouverte (scénario)')]
    public function testRG234OperationsToutesExclues(): void
    {
        $alpha = $this->alpha('600');
        $this->evenement($alpha, '2023-06-12', TypeOperation::Fusion);
        $this->cliquer($this->panneau($alpha), 'Exclure : Achat du 05/01/2021');

        $reponse = $this->valider($this->boite($alpha, 'Saisir l\'effet : '.self::FUSION), ['nombre' => '600']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['Aucune action détenue avant le 12/06/2023. Importez les achats manquants ou réintégrez les opérations exclues, puis recommencez.'], self::textes($reponse, '#erreurs p'));
    }

    #[TestDox('RG-225 / RG-234 — Quantité nulle (achat du jour même) ou négative avant la date : refusée')]
    public function testRG234QuantiteNulleOuNegative(): void
    {
        $alpha = $this->alpha('10');
        $beta = $this->creer('Beta', self::BETA, '1');
        $this->ajouter($alpha, F::vente($this->ligne(self::ALPHA), '2022-01-03', '15', '150', $this->import));

        foreach (['2021-01-05', '2023-06-12'] as $date) {
            $reponse = $this->valider($this->boite($alpha, 'Rattacher à un autre titre'), ['titre' => (string) $beta->getId(), 'date' => $date, 'nombre' => '5']);
            self::assertStringStartsWith('Aucune action détenue avant le ', self::textes($reponse, '.champ-date .boite-erreurs p')[0]);
        }
        self::assertSame([], $this->saisies());
    }

    #[TestDox('RG-234 — Plusieurs erreurs : toutes affichées, chacune sous son champ')]
    public function testRG234PlusieursErreurs(): void
    {
        $alpha = $this->alpha();
        $this->creer('Beta', self::BETA, '1');

        $reponse = $this->valider($this->boite($alpha, 'Rattacher à un autre titre'), ['titre' => '', 'date' => '', 'nombre' => '0']);

        self::assertSame(['Choisissez un titre de la liste.'], self::textes($reponse, '.champ-titre .boite-erreurs p'));
        self::assertSame(['Saisissez une date valide, au plus tard aujourd\'hui.'], self::textes($reponse, '.champ-date .boite-erreurs p'));
        self::assertSame(['Le nombre d\'actions doit être un nombre strictement positif.'], self::textes($reponse, '.champ-nombre .boite-erreurs p'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function ecrituresDuPanneau(): iterable
    {
        yield 'RG-232 — « Marquer comme traité »' => ['Marquer comme traité : Regroupement d\'actions du 03/03/2025'];
        yield 'RG-233 — « Annuler l\'effet »' => ['Annuler l\'effet : Fusion du 12/06/2023'];
        yield 'RG-233 — « Annuler le rattachement »' => ['Annuler le rattachement : Beta, remplacé le 03/01/2022'];
    }

    #[DataProvider('ecrituresDuPanneau')]
    #[TestDox('RG-232 / RG-233 — Page expirée : seul son message, rien n\'est modifié')]
    public function testRG232PageExpiree(string $nom): void
    {
        $alpha = $this->alpha();
        $beta = $this->creer('Beta', self::BETA, '1');
        $this->rattacher($beta, $alpha, '2022-01-03', '1', '1');
        $this->evenement($alpha, '2025-03-03');
        $this->evenement($alpha, '2023-06-12', TypeOperation::Fusion);
        $this->valider($this->boite($alpha, 'Saisir l\'effet : Fusion du 12/06/2023'), ['nombre' => '10']);
        $avant = $this->saisies();
        $formulaire = $this->bouton($this->panneau($alpha), $nom)->form();

        $this->expirerLaPage();
        $this->client->submit($formulaire);

        self::assertSame([PageExpiree::MESSAGE], self::messages($this->suivre()));
        self::assertSame($avant, $this->saisies());
        self::assertSame(0, $this->entityManager()->getConnection()->fetchOne('SELECT COUNT(*) FROM operation WHERE evenement_traite'));
    }

    #[TestDox('RG-232 — Place boursière sans effet : marquée, les signalements disparaissent et les chiffres sont inchangés ; « Remettre à traiter » (scénario)')]
    public function testRG232PlaceBoursiere(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2022-02-02', TypeOperation::PlaceBoursiere);
        $chiffres = self::textes($this->panneau($alpha), '#chiffres-ligne, #resume');

        $page = $this->cliquer($this->panneau($alpha), 'Marquer comme traité : Place boursière du 02/02/2022');

        self::assertContains(EffetTitresController::EVENEMENT_TRAITE, self::messages($page));
        self::assertCount(0, $page->filter('#avertissement-titres'));
        self::assertCount(0, $page->filter('#lignes .evenements-titres'));
        self::assertSame($chiffres, self::textes($page, '#chiffres-ligne, #resume'));

        $page = $this->cliquer($page, 'Remettre à traiter : Place boursière du 02/02/2022');

        self::assertContains(EffetTitresController::EVENEMENT_A_TRAITER, self::messages($page));
        self::assertCount(1, $page->filter('#avertissement-titres'));
    }

    #[TestDox('RG-224 / RG-232 — Événement exclu : ni saisie ni marque ; réintégré, il retrouve sa marque')]
    public function testRG232EvenementExclu(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');
        $page = $this->cliquer($this->panneau($alpha), 'Marquer comme traité : '.self::REGROUPEMENT);
        $page = $this->cliquer($page, 'Exclure : '.self::REGROUPEMENT);

        self::assertSame(['Réintégrer'], self::boutons($page, 'Regroupement'));

        $page = $this->cliquer($page, 'Réintégrer : '.self::REGROUPEMENT);

        self::assertSame(['Saisir l\'effet', 'Remettre à traiter', 'Exclure'], self::boutons($page, 'Regroupement'));
    }

    #[TestDox('RG-232 — Événement traité : « Saisir l\'effet » reste possible et remplace la marque')]
    public function testRG232SaisirApresTraite(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');
        $this->cliquer($this->panneau($alpha), 'Marquer comme traité : '.self::REGROUPEMENT);

        $page = $this->valider($this->boite($alpha, 'Saisir l\'effet : '.self::REGROUPEMENT), ['nombre' => '100']);
        $page = $this->cliquer($page, 'Annuler l\'effet : '.self::REGROUPEMENT);

        self::assertSame(['Saisir l\'effet', 'Marquer comme traité', 'Exclure'], self::boutons($page, 'Regroupement'));
    }

    #[TestDox('RG-232 — Événement traité avec montant : son montant reste un flux (RG-217)')]
    public function testRG232MontantConserve(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03', montant: '4.20');

        $page = $this->cliquer($this->panneau($alpha), 'Marquer comme traité : '.self::REGROUPEMENT);

        self::assertSame('4,20 €', $page->filter('#ligne-percu .valeur')->text());
        self::assertContains('4,20 €', self::textes($page, '#flux td.montant'));
    }

    #[TestDox('RG-232 — Ligne créée par une seule « Place boursière » : la marquer suffit, la ligne reste soldée à 0')]
    public function testRG232LigneSansAction(): void
    {
        $alpha = $this->creer('Alpha', self::ALPHA);
        $this->evenement($alpha, '2022-02-02', TypeOperation::PlaceBoursiere);

        $page = $this->cliquer($this->panneau($alpha), 'Marquer comme traité : Place boursière du 02/02/2022');

        self::assertSame('0', self::quantite($page));
        self::assertSame('Soldée', self::cellule($this->liste(), self::ALPHA, 'statut'));
        self::assertCount(0, $this->liste()->filter('#lignes .evenements-titres'));
    }

    #[TestDox('RG-238 — Second clic sur « Marquer comme traité » ou « Remettre à traiter » : même message que le premier')]
    public function testRG238SecondClicSurLaMarque(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');
        $marquer = $this->bouton($this->panneau($alpha), 'Marquer comme traité : '.self::REGROUPEMENT)->form();

        foreach ([1, 2] as $clic) {
            $this->client->submit($marquer);
            self::assertContains(EffetTitresController::EVENEMENT_TRAITE, self::messages($this->suivre()), 'Clic '.$clic);
        }
        $remettre = $this->bouton($this->panneau($alpha), 'Remettre à traiter : '.self::REGROUPEMENT)->form();
        foreach ([1, 2] as $clic) {
            $this->client->submit($remettre);
            self::assertContains(EffetTitresController::EVENEMENT_A_TRAITER, self::messages($this->suivre()), 'Clic '.$clic);
        }
    }

    #[TestDox('RG-238 — Second clic sur « Annuler l\'effet » ou « Annuler le rattachement » : message de RG-238')]
    public function testRG238SecondClicSurLAnnulation(): void
    {
        $alpha = $this->alpha();
        $beta = $this->creer('Beta', self::BETA, '1');
        $this->rattacher($alpha, $beta, '2022-01-03', '1000', '5');
        $annuler = $this->bouton($this->panneau($beta), 'Annuler le rattachement : Alpha, remplacé le 03/01/2022')->form();

        $this->client->submit($annuler);
        $this->suivre();
        $this->client->submit($annuler);

        self::assertContains(EffetTitresController::SAISIE_IMPOSSIBLE, self::messages($this->suivre()));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function pagesAnciennes(): iterable
    {
        yield 'RG-238 — saisir : import de l\'événement supprimé (scénario)' => ['saisir'];
        yield 'RG-238 — ouvrir la boîte d\'un événement supprimé' => ['ouvrir'];
        yield 'RG-238 — marquer un événement supprimé' => ['marquer'];
        yield 'RG-238 — saisir un événement exclu entre-temps' => ['exclu'];
        yield 'RG-238 — saisir un événement déjà saisi' => ['saisi'];
        yield 'RG-238 — modifier un effet annulé entre-temps' => ['modifier'];
        yield 'RG-238 — marquer un événement dont l\'effet est saisi' => ['marquerSaisi'];
        yield 'RG-93 / RG-238 — exclure un événement dont l\'effet est saisi' => ['exclure'];
        yield 'RG-238 — rattacher une ligne rattachée entre-temps' => ['rattachee'];
    }

    #[DataProvider('pagesAnciennes')]
    #[TestDox('RG-238 — Élément disparu ou état changé : rien n\'est modifié, message dans le panneau')]
    public function testRG238(string $cas): void
    {
        $alpha = $this->alpha('600');
        $beta = $this->creer('Beta', self::BETA, '1');
        $autre = self::nouvelImport();
        $fusion = $this->evenement($alpha, '2023-06-12', TypeOperation::Fusion, import: $autre);
        $supprimer = function () use ($fusion): void {
            $this->supprimerImport($this->entityManager()->find(Operation::class, $fusion->getId())->import ?? throw new \LogicException('Import absent.'));
        };
        $saisir = fn (): \Symfony\Component\DomCrawler\Crawler => $this->valider($this->boite($alpha, 'Saisir l\'effet : '.self::FUSION), ['nombre' => '10']);

        if ('rattachee' === $cas) {
            $boite = $this->boite($alpha, 'Rattacher à un autre titre');
            $this->rattacher($alpha, $beta, '2022-01-03', '600', '6');
            $page = $this->valider($boite, ['titre' => (string) $beta->getId(), 'date' => '2023-01-03', 'nombre' => '1']);
            $attendu = 1;
        } elseif ('saisir' === $cas) {
            $boite = $this->boite($alpha, 'Saisir l\'effet : '.self::FUSION);
            $supprimer();
            $page = $this->valider($boite, ['nombre' => '10']);
            $attendu = 0;
        } elseif ('ouvrir' === $cas) {
            $form = $this->bouton($this->panneau($alpha), 'Saisir l\'effet : '.self::FUSION)->form();
            $supprimer();
            $this->client->submit($form);
            $page = $this->suivre();
            $attendu = 0;
        } elseif ('marquer' === $cas) {
            $form = $this->bouton($this->panneau($alpha), 'Marquer comme traité : '.self::FUSION)->form();
            $supprimer();
            $this->client->submit($form);
            $page = $this->suivre();
            $attendu = 0;
        } elseif ('exclu' === $cas) {
            $boite = $this->boite($alpha, 'Saisir l\'effet : '.self::FUSION);
            $this->cliquer($this->panneau($alpha), 'Exclure : '.self::FUSION);
            $page = $this->valider($boite, ['nombre' => '10']);
            $attendu = 0;
        } elseif ('saisi' === $cas) {
            $boite = $this->boite($alpha, 'Saisir l\'effet : '.self::FUSION);
            $saisir();
            $page = $this->valider($boite, ['nombre' => '99']);
            $attendu = 1;
        } elseif ('modifier' === $cas) {
            $saisir();
            $boite = $this->boite($alpha, 'Modifier l\'effet : '.self::FUSION);
            $this->cliquer($this->panneau($alpha), 'Annuler l\'effet : '.self::FUSION);
            $page = $this->valider($boite, ['nombre' => '99']);
            $attendu = 0;
        } else {
            $nom = 'marquerSaisi' === $cas ? 'Marquer comme traité : ' : 'Exclure : ';
            $form = $this->bouton($this->panneau($alpha), $nom.self::FUSION)->form();
            $saisir();
            $this->client->submit($form);
            $page = $this->suivre();
            $attendu = 1;
        }

        self::assertContains(EffetTitresController::SAISIE_IMPOSSIBLE, self::messages($page));
        self::assertCount($attendu, $this->saisies());
        self::assertSame(0, $this->entityManager()->getConnection()->fetchOne('SELECT COUNT(*) FROM operation WHERE evenement_traite'));
    }

    #[TestDox('RG-226 / RG-234 — Boucle A vers B puis B vers A tentée depuis deux pages ouvertes : la seconde est refusée, A n\'étant plus proposé')]
    public function testRG226BoucleDepuisDeuxPages(): void
    {
        $a = $this->alpha('10');
        $b = $this->creer('Beta', self::BETA, '10');
        $boiteA = $this->boite($a, 'Rattacher à un autre titre');
        $boiteB = $this->boite($b, 'Rattacher à un autre titre');

        $this->valider($boiteA, ['titre' => (string) $b->getId(), 'date' => '2023-01-03', 'nombre' => '10']);
        $reponse = $this->valider($boiteB, ['titre' => (string) $a->getId(), 'date' => '2023-01-03', 'nombre' => '10']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['Choisissez un titre de la liste.'], self::textes($reponse, '.champ-titre .boite-erreurs p'));
        self::assertSame([[self::BETA, '2023-01-03', '10.000000', '10.000000']], $this->saisies());
        self::assertCount(1, $this->liste()->filter('#lignes tr.ligne'));
    }

    #[TestDox('RG-243 — Premier rattachement d\'une chaîne : Beta choisi et Gamma proposé, quantité à la date enregistrée, « Rattachement modifié. » (scénario)')]
    public function testRG243PremierDUneChaine(): void
    {
        $a = $this->alpha('600');
        $b = $this->creer('Beta', self::BETA, '10');
        $c = $this->creer('Gamma', self::GAMMA, '1');
        $this->rattacher($a, $b, '2023-06-12', '600', '600');
        $this->rattacher($b, $c, '2024-01-03', '610', '61');

        $boite = $this->boite($c, 'Modifier : Alpha, remplacé le 12/06/2023');

        self::assertSame('Actions détenues avant le 12/06/2023 : 600.', $boite->filter('#quantite-avant')->text());
        self::assertSame(['', 'Beta · '.self::BETA, 'Gamma · '.self::GAMMA], self::textes($boite, '#effet_titre option'));
        self::assertSame('Beta · '.self::BETA, $boite->filter('#effet_titre option[selected]')->text());
        self::assertSame('2023-06-12', $boite->filter('#effet_date')->attr('value'));

        $page = $this->valider($boite, ['titre' => (string) $c->getId()]);

        self::assertContains(EffetTitresController::RATTACHEMENT_MODIFIE, self::messages($page));
        self::assertSame([self::GAMMA, self::GAMMA], array_column($this->saisies(), 0), 'A rattaché directement à C.');
    }

    #[TestDox('RG-243 — Date changée pendant la modification : la quantité rappelée reste celle de la date enregistrée, le contrôle porte sur la nouvelle')]
    public function testRG243DateChangee(): void
    {
        $a = $this->alpha('600');
        $b = $this->creer('Beta', self::BETA, '10');
        $this->rattacher($a, $b, '2023-06-12', '600', '600');
        $boite = $this->boite($b, 'Modifier : Alpha, remplacé le 12/06/2023');

        $reponse = $this->valider($boite, ['date' => '2020-01-06']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('Actions détenues avant le 12/06/2023 : 600.', $reponse->filter('#quantite-avant')->text());
        self::assertStringStartsWith('Aucune action détenue avant le 06/01/2020.', self::textes($reponse, '.champ-date .boite-erreurs p')[0]);
    }

    #[TestDox('RG-93 / RG-224 — Événement dont l\'effet est saisi : pas de bouton « Exclure »')]
    public function testRG93PasDExclusionAvecUnEffet(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');

        $page = $this->valider($this->boite($alpha, 'Saisir l\'effet : '.self::REGROUPEMENT), ['nombre' => '100']);

        self::assertSame(['Modifier l\'effet', 'Annuler l\'effet'], self::boutons($page, 'Regroupement'));
    }

    #[TestDox('RG-37 — Boîtes et boutons d\'une ligne supprimée : message de ligne supprimée')]
    public function testRG37LigneSupprimee(): void
    {
        $this->creer('Beta', self::BETA, '1');

        foreach (['/ligne/999999/rattachement', '/ligne/999999/operation/1/effet', '/ligne/999999/rattachement/1'] as $adresse) {
            $this->client->request('GET', $adresse);
            self::assertContains(LigneController::LIGNE_SUPPRIMEE, self::messages($this->suivre()), $adresse);
        }
        foreach (['/ligne/999999/effet/1/annulation', '/ligne/999999/operation/1/traitement', '/ligne/999999/operation/1/remise-a-traiter', '/ligne/999999/reintegration'] as $adresse) {
            $this->client->request('POST', $adresse);
            self::assertContains(LigneController::LIGNE_SUPPRIMEE, self::messages($this->suivre()), $adresse);
        }
    }

    #[TestDox('RG-234 — C9 : chaque champ est relié à son aide et à ses erreurs (« aria-describedby »), et un champ en erreur est signalé (« aria-invalid »)')]
    public function testRG234ChampsReliesAuxAidesEtErreurs(): void
    {
        $alpha = $this->alpha();
        $this->creer('Beta', self::BETA, '1');
        $boite = $this->boite($alpha, 'Rattacher à un autre titre');

        self::assertSame([null, null], self::aria($boite, '#effet_titre'));
        self::assertSame(['effet_date_help', null], self::aria($boite, '#effet_date'));
        self::assertSame([null, null], self::aria($boite, '#effet_nombre'));

        $refus = $this->valider($boite, ['titre' => '', 'date' => '', 'nombre' => '0']);

        self::assertSame(['effet_titre_error1', 'true'], self::aria($refus, '#effet_titre'));
        self::assertSame(['effet_date_help effet_date_error1', 'true'], self::aria($refus, '#effet_date'));
        self::assertSame(['effet_nombre_error1', 'true'], self::aria($refus, '#effet_nombre'));
        self::assertSame('Saisissez une date valide, au plus tard aujourd\'hui.', $refus->filter('#effet_date_error1')->text());
    }
}
