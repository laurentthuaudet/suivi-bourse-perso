<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Controller\ActionsRecuesController;
use App\Controller\EffetTitresController;
use App\Controller\LigneController;
use App\Entity\Ligne;
use App\Enum\TypeOperation;
use App\Form\ActionsRecuesType;
use App\Form\EffetTitresType;
use App\Form\PageExpiree;
use App\Portefeuille\Titres\IssueSaisie;
use App\Portefeuille\Titres\SaisieActionsRecues;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Saisie des actions reçues lors d'une scission par la boîte de dialogue (RG-252 à RG-257, RG-263, RG-265, RG-93), données fictives.
 */
final class SaisieActionsRecuesTest extends TestActionsRecues
{
    private const string AVERTISSEMENT = 'Des BSA encore détenus n\'ont pas de cours en ligne : une fois saisis, la valeur, le gain et la performance du portefeuille afficheraient « — ». Marquez plutôt la scission comme traitée.';

    #[TestDox('RG-252 — Scission suivie d\'une vente : message en haut du panneau de Gamma, scission plus signalée, Delta sans motif (scénario)')]
    public function testRG252ScissionSuivieDUneVente(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->scission($gamma);
        $this->vente($delta);
        self::assertStringContainsString('Delta : plus d\'actions vendues que détenues', $this->liste()->filter('#lignes-a-corriger')->text());
        $boite = $this->boite($gamma, self::SAISIR);
        self::assertSame('Actions reçues le 12/06/2023', $boite->filter('#boite-titre')->text());
        self::assertSame(['Titre reçu', 'Nom du titre', 'Code ISIN', 'Nombre d\'actions reçues'], self::textes($boite, '.champ label'));

        $page = $this->envoyer($boite, ['titre' => $this->idDe($delta), 'nombre' => '12']);

        self::assertSame([ActionsRecuesController::ENREGISTREES], self::textes($page, '#messages-panneau p'));
        self::assertSame('Gamma', $page->filter('#panneau-titre')->text());
        self::assertCount(0, $page->filter('#avertissement-titres'));
        self::assertCount(0, $this->liste()->filter('#lignes-a-corriger'));
        self::assertSame([[self::DELTA, '12.000000']], $this->recues());
        self::assertSame(['Modifier les actions reçues', 'Annuler les actions reçues'], self::boutons($this->panneau($gamma), 'Scission'));
    }

    #[TestDox('RG-252 — Contre-passation, « Change », « Place boursière » : pas de bouton « Saisir les actions reçues »')]
    public function testRG252AutresEvenements(): void
    {
        $gamma = $this->gamma();
        $this->evenement($gamma, '2023-06-12', TypeOperation::ContrePassationScission);
        $this->evenement($gamma, '2023-07-12', TypeOperation::Change);
        $this->evenement($gamma, '2023-08-12', TypeOperation::PlaceBoursiere);

        self::assertCount(0, $this->panneau($gamma)->filter('button.actions-recues'));
    }

    #[TestDox('RG-252 — Scission avec rompus : saisie possible, le montant reste un seul flux de sa ligne')]
    public function testRG252Rompus(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->scission($gamma, montant: '11.42');

        $page = $this->envoyer($this->boite($gamma, self::SAISIR), ['titre' => $this->idDe($delta), 'nombre' => '12']);

        self::assertSame('11,42 €', $page->filter('#ligne-percu .valeur')->text());
        self::assertSame('11,42 €', $this->chiffre($this->liste(), 'total-percu'));
        self::assertCount(1, $this->panneau($gamma)->filter('#flux tr.flux')->reduce(static fn (Crawler $tr): bool => str_contains($tr->text(), 'Scission')));
    }

    #[TestDox('RG-252 — Scission marquée comme traitée : la saisie remplace la marque ; annulée ensuite, la scission est en attente')]
    public function testRG252ScissionTraitee(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->scission($gamma);
        $panneau = $this->cliquer($this->panneau($gamma), 'Marquer comme traité : '.self::SCISSION);
        self::assertSame(['Saisir les actions reçues', 'Remettre à traiter', 'Exclure'], self::boutons($panneau, 'Scission'));

        $this->envoyer($this->boite($gamma, self::SAISIR), ['titre' => $this->idDe($delta), 'nombre' => '12']);

        self::assertFalse($this->operations(self::GAMMA)[1]->evenementTraite);
        $page = $this->cliquer($this->panneau($gamma), self::ANNULER);
        self::assertSame(['Saisir les actions reçues', 'Marquer comme traité', 'Exclure'], self::boutons($page, 'Scission'));
        self::assertCount(1, $page->filter('#avertissement-titres'));
    }

    #[TestDox('RG-252 — Scission exclue : ni « Saisir les actions reçues », ni « Marquer comme traité »')]
    public function testRG252ScissionExclue(): void
    {
        $gamma = $this->gamma();
        $this->scission($gamma);

        $panneau = $this->cliquer($this->panneau($gamma), 'Exclure : '.self::SCISSION);

        self::assertSame(['Réintégrer'], self::boutons($panneau, 'Scission'));
    }

    #[TestDox('RG-252 / RG-254 — Modifier : champs préremplis, nom et code ISIN vides ; changer le titre retire les actions du choix précédent')]
    public function testRG252Modification(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $echo = $this->creer('Echo', self::BETA, '1');
        $this->recevoir($this->scission($gamma), $delta, '12.5');

        $boite = $this->boite($gamma, self::MODIFIER);
        self::assertSame('Delta · '.self::DELTA, $boite->filter('#actions_recues_titre option[selected]')->text());
        self::assertSame('12,5', $boite->filter('#actions_recues_nombre')->attr('value'));
        self::assertNull($boite->filter('#actions_recues_nom')->attr('value'));
        self::assertNull($boite->filter('#actions_recues_isin')->attr('value'));

        $page = $this->envoyer($boite, ['titre' => $this->idDe($echo), 'nombre' => '7']);

        // La saisie est écrite avant la relecture des titres : sinon la relecture rétablirait Delta et 12,5.
        self::assertSame([[self::BETA, '7.000000']], $this->recues());
        self::assertSame(
            [ActionsRecuesController::ENREGISTREES.' Ligne supprimée, faute d\'opération : Delta.'],
            self::textes($page, '#messages-panneau p'),
        );
        self::assertSame('8', self::quantite($this->panneau($echo)));
    }

    #[TestDox('RG-252 — Modifier le seul nombre : enregistré')]
    public function testRG252ModificationDuNombre(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->recevoir($this->scission($gamma), $delta);

        $page = $this->envoyer($this->boite($gamma, self::MODIFIER), ['nombre' => '24']);

        self::assertSame([ActionsRecuesController::ENREGISTREES], self::textes($page, '#messages-panneau p'));
        self::assertSame([[self::DELTA, '24.000000']], $this->recues());
    }

    #[TestDox('RG-252 — Scission d\'un ancien titre : saisie depuis le panneau de sa ligne, un rattachement postérieur n\'y change rien')]
    public function testRG252ScissionDUnAncienTitre(): void
    {
        $gamma = $this->gamma();
        $nv = $this->creer('Gamma NV', self::NV, '1', '2024-01-02');
        $delta = $this->delta();
        $this->scission($gamma);
        $this->rattacher($gamma, $nv, '2024-04-02', '60', '30');

        $page = $this->envoyer($this->boite($nv, self::SAISIR), ['titre' => $this->idDe($delta), 'nombre' => '12']);

        self::assertSame('Gamma NV', $page->filter('#panneau-titre')->text());
        self::assertSame('31', self::quantite($page));
        self::assertSame('12', self::quantite($this->panneau($delta)));

        // Une division postérieure du titre d'origine ne change pas le nombre reçu.
        $this->ajouter($nv, F::division($this->ligne(self::NV), '2024-05-02', '2', self::nouvelImport()));
        self::assertSame('62', self::quantite($this->panneau($nv)));
        self::assertSame('12', self::quantite($this->panneau($delta)));
    }

    #[TestDox('RG-252 — Titre d\'origine soldé à la date de la scission : saisie acceptée')]
    public function testRG252OrigineSoldee(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->vente($gamma, '2023-01-02', '60', '3100');
        $this->scission($gamma);

        $this->envoyer($this->boite($gamma, self::SAISIR), ['titre' => $this->idDe($delta), 'nombre' => '12']);

        self::assertSame([[self::DELTA, '12.000000']], $this->recues());
    }

    #[TestDox('RG-252 — Deux saisies sur deux lignes d\'événement du même jour, pour le même titre : additionnées')]
    public function testRG252DeuxSaisies(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->recevoir($this->scission($gamma), $delta);
        $this->scission($gamma);

        $this->envoyer($this->boite($gamma, self::SAISIR), ['titre' => $this->idDe($delta), 'nombre' => '3']);

        self::assertSame('15', self::quantite($this->panneau($delta)));
    }

    #[TestDox('RG-252 / RG-258 — Page expirée à la saisie et à l\'annulation : message, rien d\'enregistré')]
    public function testRG252PageExpiree(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->scission($gamma);
        $boite = $this->boite($gamma, self::SAISIR);
        $this->expirerLaPage();

        $refus = $this->envoyer($boite, ['titre' => $this->idDe($delta), 'nombre' => '12']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([PageExpiree::MESSAGE], self::erreurs($refus));
        self::assertSame([], $this->recues());

        $this->client->setServerParameter('HTTP_SEC_FETCH_SITE', 'same-origin');
        $this->recevoir($this->operations(self::GAMMA)[1], $delta);
        $panneau = $this->panneau($gamma);
        $this->expirerLaPage();
        $page = $this->cliquer($panneau, self::ANNULER);

        self::assertContains(PageExpiree::MESSAGE, self::messages($page));
        self::assertCount(1, $this->recues());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function changementsDansUnAutreOnglet(): iterable
    {
        yield 'scission supprimée' => ['supprimée'];
        yield 'scission exclue' => ['exclue'];
        yield 'scission déjà pourvue' => ['pourvue'];
    }

    #[DataProvider('changementsDansUnAutreOnglet')]
    #[TestDox('RG-238 — Scission changée dans un autre onglet : saisie refusée')]
    public function testRG252ScissionChangeeAilleurs(string $changement): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->scission($gamma);
        $boite = $this->boite($gamma, self::SAISIR);
        $scission = $this->operations(self::GAMMA)[1];
        $connexion = $this->entityManager()->getConnection();
        match ($changement) {
            'supprimée' => $connexion->delete('operation', ['id' => $scission->getId()]),
            'exclue' => $connexion->executeStatement('UPDATE operation SET exclue_du_calcul = TRUE WHERE id = ?', [$scission->getId()]),
            default => $this->recevoir($scission, $delta, '5'),
        };

        $page = $this->envoyer($boite, ['titre' => $this->idDe($delta), 'nombre' => '12']);

        self::assertContains(EffetTitresController::SAISIE_IMPOSSIBLE, self::messages($page));
        self::assertSame('pourvue' === $changement ? [[self::DELTA, '5.000000']] : [], $this->recues());
    }

    #[TestDox('RG-253 — Titres connus triés par nom puis code ISIN, anciens titres signalés, « Un titre absent de la liste » en dernier, aucun choisi')]
    public function testRG253Liste(): void
    {
        $gamma = $this->gamma();
        $nv = $this->creer('Alpha NV', self::NV, '1');
        $alpha = $this->alpha();
        $this->delta();
        $this->delta(instrument: 'Delta', isin: self::BETA);
        $this->rattacher($alpha, $nv, '2022-01-03', '1000', '1000');
        $this->scission($gamma);

        $boite = $this->boite($gamma, self::SAISIR);

        self::assertSame([
            '',
            'Alpha · '.self::ALPHA.' (ancien titre)',
            'Alpha NV · '.self::NV,
            'Delta · '.self::BETA,
            'Delta · '.self::DELTA,
            'Gamma · '.self::GAMMA,
            'Un titre absent de la liste',
        ], self::textes($boite, '#actions_recues_titre option'));
        self::assertCount(0, $boite->filter('#actions_recues_titre option[selected]:not([value=""])'));
    }

    #[TestDox('RG-253 — Scission inscrite sur le titre reçu : ligne « Soldée », quantité 0, plus rien de signalé (scénario)')]
    public function testRG253ScissionSurLeTitreRecu(): void
    {
        $delta = $this->delta();
        $this->scission($delta);
        $this->vente($delta);

        $page = $this->envoyer($this->boite($delta, self::SAISIR), ['titre' => $this->idDe($delta), 'nombre' => '12']);

        self::assertSame('0', self::quantite($page));
        self::assertSame('Soldée', self::cellule($this->liste(), self::DELTA, 'statut'));
        self::assertCount(0, $this->liste()->filter('#lignes-a-corriger'));
        self::assertCount(0, $page->filter('#avertissement-titres'));
    }

    #[TestDox('RG-253 — Code ISIN provisoire portant une « Place boursière » : titre définitif choisi, « Place boursière » marquée, ligne provisoire soldée à 0')]
    public function testRG253IsinProvisoire(): void
    {
        $gamma = $this->gamma();
        $provisoire = $this->delta(instrument: 'Delta provisoire', isin: self::BETA);
        $delta = $this->delta();
        $this->scission($gamma);
        $this->evenement($provisoire, '2023-06-20', TypeOperation::PlaceBoursiere);
        $this->vente($delta);

        $this->envoyer($this->boite($gamma, self::SAISIR), ['titre' => $this->idDe($delta), 'nombre' => '12']);
        $this->cliquer($this->panneau($provisoire), 'Marquer comme traité : Place boursière du 20/06/2023');

        self::assertSame('Soldée', self::cellule($this->liste(), self::BETA, 'statut'));
        self::assertSame('Soldée', self::cellule($this->liste(), self::DELTA, 'statut'));
        self::assertCount(0, $this->liste()->filter('#lignes-a-corriger'));
    }

    #[TestDox('RG-253 — « Place boursière » postérieure : actions reçues sur le titre provisoire, puis effet vers le définitif')]
    public function testRG253PlaceBoursierePosterieure(): void
    {
        $gamma = $this->gamma();
        $provisoire = $this->delta(instrument: 'Delta provisoire', isin: self::BETA);
        $delta = $this->delta();
        $this->scission($gamma);
        $this->evenement($provisoire, '2023-06-20', TypeOperation::PlaceBoursiere);
        $this->vente($delta);

        $this->envoyer($this->boite($gamma, self::SAISIR), ['titre' => $this->idDe($provisoire), 'nombre' => '12']);
        $this->valider($this->boite($provisoire, 'Saisir l\'effet : Place boursière du 20/06/2023'), ['nombre' => '12', 'titre' => $this->idDe($delta)]);

        self::assertSame(['Delta', 'Gamma'], $this->noms());
        self::assertSame('0', self::quantite($this->panneau($delta)));
    }

    #[TestDox('RG-253 — Titre reçu déjà rattaché : proposé avec « (ancien titre) », ses actions suivent le rattachement')]
    public function testRG253TitreRecuRattache(): void
    {
        $gamma = $this->gamma();
        $ancien = $this->creer('Delta ancien', self::BETA, '100');
        $delta = $this->delta();
        $this->rattacher($ancien, $delta, '2024-04-02', '112', '56');
        $this->scission($gamma);
        $boite = $this->boite($gamma, self::SAISIR);
        self::assertContains('Delta ancien · '.self::BETA.' (ancien titre)', self::textes($boite, '#actions_recues_titre option'));

        $this->envoyer($boite, ['titre' => $this->idDe($ancien), 'nombre' => '12']);

        self::assertSame('56', self::quantite($this->panneau($delta)));
    }

    #[TestDox('RG-254 — Titre absent de la liste : la ligne est créée sans opération ni symbole, « aucun cours connu » jusqu\'à l\'actualisation (scénario)')]
    public function testRG254TitreCree(): void
    {
        $boite = $this->ouvrirLaSaisie();
        self::assertSame(['Seulement pour un titre absent de la liste.', 'Seulement pour un titre absent de la liste.'], self::textes($boite, '.champ-nom .help-text, .champ-isin .help-text'));

        $page = $this->creerDelta($boite);

        self::assertSame([ActionsRecuesController::ENREGISTREES], self::textes($page, '#messages-panneau p'));
        self::assertSame('12 actions', self::cellule($this->liste(), self::DELTA, 'statut'));
        self::assertStringContainsString('Delta : aucun cours connu', $this->liste()->filter('#lignes-a-corriger')->text());
        self::assertNull($this->ligne(self::DELTA)->symbole);
        self::assertTrue($this->ligne(self::DELTA)->instrumentARemplacer());
        self::assertSame([], $this->operations(self::DELTA));
    }

    #[TestDox('RG-254 / RG-257 — Nom et code ISIN remplis avec un titre de la liste : ignorés ; sans titre choisi : « Choisissez un titre de la liste. »')]
    public function testRG254ChampsIgnores(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->scission($gamma);

        $refus = $this->envoyer($this->boite($gamma, self::SAISIR), ['titre' => '', 'nom' => '', 'isin' => 'faux', 'nombre' => '12']);
        self::assertSame([EffetTitresType::TITRE_INVALIDE], self::erreurs($refus));

        $this->envoyer($refus, ['titre' => $this->idDe($delta), 'nom' => 'Autre', 'isin' => 'faux']);

        self::assertSame([[self::DELTA, '12.000000']], $this->recues());
        self::assertSame('Delta', $this->ligne(self::DELTA)->instrument);
    }

    #[TestDox('RG-254 / RG-04 / RG-218 — Import ultérieur du code ISIN créé : une seule ligne, opérations ajoutées ; un nom importé commençant par « * » laisse le nom saisi')]
    public function testRG254ImportUlterieur(): void
    {
        $this->creerDelta($this->ouvrirLaSaisie());

        $this->importer(Classeur::titres([Classeur::titre('02/05/2024', '* Delta annoté', 'DLT:xpar', self::DELTA, 'Dividende en espèces', 5)]));
        self::assertSame('Delta', $this->ligne(self::DELTA)->instrument);

        $this->importer(Classeur::operations([Classeur::operation('1', '15/09/2023', 'Delta SA', 'DLT:xpar', self::DELTA, 'EUR', 'Vendre', -12, '27.50 EUR', 330)]));

        self::assertSame(1, $this->entityManager()->getRepository(Ligne::class)->count(['isin' => self::DELTA]));
        self::assertSame(['Delta SA', 'DLT:xpar'], [$this->ligne(self::DELTA)->instrument, $this->ligne(self::DELTA)->symbole]);
        self::assertSame('0', self::quantite($this->panneau($this->ligne(self::DELTA))));
        self::assertCount(2, $this->operations(self::DELTA));
    }

    #[TestDox('RG-254 / RG-17 / RG-15 — Cours introuvable : message, puis valeur, gain et performance du portefeuille « — »')]
    public function testRG254CoursIntrouvable(): void
    {
        $this->creerDelta($this->ouvrirLaSaisie());
        CoursEnMemoire::definir(self::GAMMA, '48.333333', 'EUR', '2026-12-02');

        $page = $this->actualiserLesCours();

        self::assertContains('Cours indisponible pour Delta : aucun cours connu.', self::messages($page));
        self::assertSame(['—', '—', '—'], [$this->chiffre($page, 'valeur-actuelle'), $this->chiffre($page, 'gain-total'), $this->chiffre($page, 'performance')]);
    }

    #[TestDox('RG-265 / RG-254 — BSA encore détenus saisis malgré l\'avertissement : sans cours ; l\'annulation rétablit les chiffres')]
    public function testRG265BsaDetenus(): void
    {
        $gamma = $this->gamma();
        $this->scission($gamma);
        $avant = $this->liste()->filter('#chiffres-cles')->text();
        $this->creerDelta($this->boite($gamma, self::SAISIR), 'Delta BSA');
        self::assertSame('—', $this->chiffre($this->liste(), 'valeur-actuelle'));

        $this->cliquer($this->panneau($gamma), self::ANNULER);

        self::assertSame($avant, $this->liste()->filter('#chiffres-cles')->text());
    }

    #[TestDox('RG-265 — BSA déjà vendus : la ligne soldée n\'a pas besoin de cours')]
    public function testRG265BsaVendus(): void
    {
        $gamma = $this->gamma();
        $bsa = $this->delta(null, 'Delta BSA');
        $this->scission($gamma);
        $this->vente($bsa, quantite: '60', montant: '12');

        $this->envoyer($this->boite($gamma, self::SAISIR), ['titre' => $this->idDe($bsa), 'nombre' => '60']);

        $liste = $this->liste();
        self::assertSame('2 900,00 €', $this->chiffre($liste, 'valeur-actuelle'));
        self::assertSame('-88,00 €', $this->chiffre($liste, 'gain-total'));
        self::assertCount(0, $liste->filter('#lignes-a-corriger'));
    }

    #[TestDox('RG-265 — Avertissement affiché ; « Annuler » puis « Marquer comme traité » : plus signalée, chiffres clés inchangés (scénario)')]
    public function testRG265Avertissement(): void
    {
        $gamma = $this->gamma();
        $this->scission($gamma);
        $avant = $this->liste()->filter('#chiffres-cles')->text();
        $boite = $this->boite($gamma, self::SAISIR);
        self::assertSame(self::AVERTISSEMENT, $boite->filter('#avertissement-bsa')->text());

        $this->client->submit($boite->filter('#formulaire-annulation')->form());
        $page = $this->cliquer($this->panneau($gamma), 'Marquer comme traité : '.self::SCISSION);

        self::assertCount(0, $page->filter('#avertissement-titres'));
        self::assertSame($avant, $this->liste()->filter('#chiffres-cles')->text());
        self::assertSame([], $this->recues());
    }

    #[TestDox('RG-263 — Aides de la boîte')]
    public function testRG263Aides(): void
    {
        $boite = $this->ouvrirLaSaisie();

        self::assertSame(
            'Une seule saisie par scission : si le courtier l\'a inscrite plusieurs fois, marquez les autres lignes comme traitées.',
            $boite->filter('#consigne-scission')->text(),
        );
        self::assertSame('Si la scission est inscrite sur le titre reçu lui-même, choisissez ce titre.', $boite->filter('.champ-titre .help-text')->text());
        self::assertSame('Ne comptez pas les rompus versés en argent.', $boite->filter('.champ-nombre .help-text')->text());
    }

    #[TestDox('RG-263 — Scission en plusieurs lignes : une saisie, les autres marquées ; rompus comptés (scénario)')]
    public function testRG263ScissionEnPlusieursLignes(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->scission($gamma);
        foreach (['11.40', '-11.39', '11.41'] as $montant) {
            $this->scission($gamma, montant: $montant);
        }
        $sansMontant = $this->operations(self::GAMMA)[1];

        $boite = $this->client->request('GET', '/ligne/'.$gamma->getId().'/operation/'.$sansMontant->getId().'/actions-recues');
        $page = $this->envoyer($boite, ['titre' => $this->idDe($delta), 'nombre' => '12']);
        while ($page->filter('button.traiter')->count() > 0) {
            $this->client->submit($page->filter('button.traiter')->first()->form());
            $page = $this->suivre();
        }

        self::assertSame('12', self::quantite($this->panneau($delta)));
        self::assertSame('11,42 €', $this->panneau($gamma)->filter('#ligne-percu .valeur')->text());
        self::assertCount(0, $this->panneau($gamma)->filter('#avertissement-titres'));
    }

    /**
     * Saisie refusée d'un titre absent de la liste : [nom, code ISIN, nombre, messages].
     *
     * @return iterable<string, array{string, string, string, list<string>}>
     */
    public static function saisiesRefusees(): iterable
    {
        $nombre = EffetTitresType::NOMBRE_INVALIDE;
        foreach (['vide' => '', 'zéro' => '0', 'négatif' => '-1', 'illisible' => 'douze', 'arrondi à 0' => '0,0000001', 'treize chiffres' => '1000000000000'] as $cas => $saisi) {
            yield 'nombre '.$cas => ['Delta', self::DELTA, $saisi, [$nombre]];
        }
        foreach (['vide' => '', 'fait d\'espaces' => '   ', 'de 256 caractères' => str_repeat('é', 256)] as $cas => $nom) {
            yield 'nom '.$cas => [$nom, self::DELTA, '12', [ActionsRecuesType::NOM_INVALIDE]];
        }
        foreach (['vide' => '', 'trop court' => 'FR000000002', 'trop long' => 'FR00000000280', 'mal formé' => '120000000028', 'à la clé fausse' => 'FR0000000029'] as $cas => $isin) {
            yield 'code ISIN '.$cas => ['Delta', $isin, '12', [ActionsRecuesType::ISIN_INCORRECT]];
        }
        yield 'plusieurs erreurs' => ['', 'faux', '0', [ActionsRecuesType::NOM_INVALIDE, ActionsRecuesType::ISIN_INCORRECT, $nombre]];
    }

    /**
     * @param list<string> $messages
     */
    #[DataProvider('saisiesRefusees')]
    #[TestDox('RG-257 — Saisie refusée, chaque message sous son champ, rien d\'enregistré')]
    public function testRG257SaisieRefusee(string $nom, string $isin, string $nombre, array $messages): void
    {
        $refus = $this->envoyer($this->ouvrirLaSaisie(), ['titre' => '0', 'nom' => $nom, 'isin' => $isin, 'nombre' => $nombre]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame($messages, self::textes($refus, '.erreurs-champ p'));
        self::assertSame($messages, self::erreurs($refus));
        self::assertSame([], $this->recues());
        self::assertSame(1, $this->entityManager()->getRepository(Ligne::class)->count([]));
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function saisiesAcceptees(): iterable
    {
        yield 'virgule' => [self::DELTA, '1,5', self::DELTA, '1.500000'];
        yield 'point, arrondi à 6 décimales' => [self::DELTA, '1.2345678', self::DELTA, '1.234568'];
        yield 'code ISIN en minuscules avec des espaces' => [' fr00 0000 0028 ', '12', self::DELTA, '12.000000'];
    }

    #[DataProvider('saisiesAcceptees')]
    #[TestDox('RG-257 — Nombre décimal et code ISIN normalisé acceptés')]
    public function testRG257SaisieAcceptee(string $isin, string $nombre, string $isinAttendu, string $nombreAttendu): void
    {
        $this->envoyer($this->ouvrirLaSaisie(), ['titre' => '0', 'nom' => 'Delta', 'isin' => $isin, 'nombre' => $nombre]);

        self::assertSame([[$isinAttendu, $nombreAttendu]], $this->recues());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function codesConnus(): iterable
    {
        yield 'code ISIN d\'une ligne (scénario)' => ['ligne'];
        yield 'code ISIN d\'un ancien titre' => ['ancien'];
    }

    #[DataProvider('codesConnus')]
    #[TestDox('RG-257 — Code ISIN déjà connu : la boîte reste ouverte (scénario « Titre déjà connu »)')]
    public function testRG257IsinConnu(string $cas): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        if ('ancien' === $cas) {
            $this->rattacher($delta, $this->creer('Delta NV', self::NV, '1'), '2024-04-02', '1', '1');
        }
        $this->scission($gamma);

        $refus = $this->envoyer($this->boite($gamma, self::SAISIR), ['titre' => '0', 'nom' => 'Delta', 'isin' => self::DELTA, 'nombre' => '12']);

        // Les codes de ces données n'ont pas tous une clé de contrôle juste : seul celui de Delta est saisi.
        self::assertResponseStatusCodeSame(422);
        self::assertSame([ActionsRecuesType::ISIN_CONNU], self::textes($refus, '.champ-isin .erreurs-champ p'));
        self::assertSame([], $this->recues());
    }

    #[TestDox('RG-257 — Titre supprimé entre-temps : « Choisissez un titre de la liste. »')]
    public function testRG257TitreSupprime(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->scission($gamma);
        $boite = $this->boite($gamma, self::SAISIR);
        $id = $this->idDe($delta);
        $this->entityManager()->getConnection()->delete('ligne', ['id' => $id]);

        $refus = $this->envoyer($boite, ['titre' => $id, 'nombre' => '12']);

        self::assertSame([EffetTitresType::TITRE_INVALIDE], self::textes($refus, '.champ-titre .erreurs-champ p'));
        self::assertSame([], $this->recues());
    }

    #[TestDox('RG-238 / RG-257 — Code ISIN devenu connu ou titre disparu après le contrôle du formulaire : refusé sous le verrou, rien d\'enregistré')]
    public function testRG257RefusALEcriture(): void
    {
        $gamma = $this->gamma();
        $this->delta();
        $scission = $this->scission($gamma);
        $saisies = static::getContainer()->get(SaisieActionsRecues::class);
        $id = (int) $scission->getId();

        $connu = $saisies->enregistrer($this->ligne(self::GAMMA), $id, null, null, 'Delta', self::DELTA, F::nombre('12'));
        $disparu = $saisies->enregistrer($this->ligne(self::GAMMA), $id, null, 999999999, null, null, F::nombre('12'));

        self::assertSame([IssueSaisie::IsinConnu, IssueSaisie::TitreRefuse], [$connu->issue, $disparu->issue]);
        self::assertSame([], $this->recues());
    }

    #[TestDox('RG-93 — Actions reçues saisies : pas de bouton « Exclure », exclusion refusée depuis une page périmée, de nouveau possible sans la saisie')]
    public function testRG93PasDExclusionAvecDesActionsRecues(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->scission($gamma);
        $perime = $this->panneau($gamma);
        $reception = $this->recevoir($this->operations(self::GAMMA)[1], $delta);
        self::assertSame(['Modifier les actions reçues', 'Annuler les actions reçues'], self::boutons($this->panneau($gamma), 'Scission'));

        $page = $this->cliquer($perime, 'Exclure : '.self::SCISSION);

        self::assertContains(EffetTitresController::SAISIE_IMPOSSIBLE, self::messages($page));
        self::assertFalse($this->operations(self::GAMMA)[1]->exclueDuCalcul);
        $page = $this->cliquer($perime, 'Marquer comme traité : '.self::SCISSION);
        self::assertContains(EffetTitresController::SAISIE_IMPOSSIBLE, self::messages($page));
        self::assertFalse($this->operations(self::GAMMA)[1]->evenementTraite);

        $this->entityManager()->getConnection()->delete('actions_recues', ['id' => $reception->getId()]);
        $page = $this->cliquer($perime, 'Exclure : '.self::SCISSION);

        self::assertContains(LigneController::OPERATION_EXCLUE, self::messages($page));
    }

    private function ouvrirLaSaisie(): Crawler
    {
        $gamma = $this->gamma();
        $this->scission($gamma);

        return $this->boite($gamma, self::SAISIR);
    }

    private function creerDelta(Crawler $boite, string $nom = 'Delta'): Crawler
    {
        return $this->envoyer($boite, ['titre' => '0', 'nom' => $nom, 'isin' => self::DELTA, 'nombre' => '12']);
    }

    #[TestDox('RG-257 — C9 : « Titre reçu », « Nom du titre », « Code ISIN » et le nombre sont reliés à leur aide et à leur erreur')]
    public function testRG257ChampsReliesAuxAidesEtErreurs(): void
    {
        $boite = $this->ouvrirLaSaisie();

        foreach (['titre', 'nom', 'isin', 'nombre'] as $champ) {
            self::assertSame(['actions_recues_'.$champ.'_help', null], self::aria($boite, '#actions_recues_'.$champ));
        }

        $refus = $this->envoyer($boite, ['titre' => '0', 'nom' => '', 'isin' => 'faux', 'nombre' => '12']);

        self::assertSame(['actions_recues_titre_help', null], self::aria($refus, '#actions_recues_titre'));
        self::assertSame(['actions_recues_nom_help actions_recues_nom_error1', 'true'], self::aria($refus, '#actions_recues_nom'));
        self::assertSame(['actions_recues_isin_help actions_recues_isin_error1', 'true'], self::aria($refus, '#actions_recues_isin'));
        self::assertSame(['actions_recues_nombre_help', null], self::aria($refus, '#actions_recues_nombre'));
    }
}
