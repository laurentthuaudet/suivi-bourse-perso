<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Controller\ActionsRecuesController;
use App\Controller\EffetTitresController;
use App\Entity\Ligne;
use App\Entity\ObjectifCours;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * « Annuler les actions reçues » et suppression de la ligne qui n'a plus rien (RG-258), données fictives.
 */
final class AnnulationActionsRecuesTest extends TestActionsRecues
{
    private const string SUPPRIMEE = ' Ligne supprimée, faute d\'opération : Delta.';

    #[TestDox('RG-258 — Ligne créée par la saisie : annulation sans confirmation, ligne supprimée et annoncée (scénario)')]
    public function testRG258LigneCreeeParLaSaisie(): void
    {
        $gamma = $this->gamma();
        $this->scission($gamma);
        $this->envoyer($this->boite($gamma, self::SAISIR), ['titre' => '0', 'nom' => 'Delta', 'isin' => self::DELTA, 'nombre' => '12']);

        $page = $this->cliquer($this->panneau($gamma), self::ANNULER);

        self::assertSame([ActionsRecuesController::ANNULEES.self::SUPPRIMEE], self::textes($page, '#messages-panneau p'));
        self::assertSame('Gamma', $page->filter('#panneau-titre')->text());
        self::assertSame(['Gamma'], $this->noms());
        self::assertSame(['Saisir les actions reçues', 'Marquer comme traité', 'Exclure'], self::boutons($this->panneau($gamma), 'Scission'));
    }

    #[TestDox('RG-258 — Nom qui finit par un point, à l\'annulation : le point n\'est pas doublé')]
    public function testRG258PointDuNomALAnnulation(): void
    {
        $gamma = $this->gamma();
        $this->recevoir($this->scission($gamma), $this->delta(instrument: 'Delta Corp.'));

        $page = $this->cliquer($this->panneau($gamma), self::ANNULER);

        self::assertSame(['Actions reçues annulées. Ligne supprimée, faute d\'opération : Delta Corp.'], self::textes($page, '#messages-panneau p'));
    }

    #[TestDox('RG-258 — Nom qui finit par un point, au changement de titre reçu : le point n\'est pas doublé')]
    public function testRG258PointDuNomAuChangementDeTitre(): void
    {
        $gamma = $this->gamma();
        $this->recevoir($this->scission($gamma), $this->delta(instrument: 'Delta Corp.'));
        $echo = $this->creer('Echo', self::BETA, '1');

        $page = $this->envoyer($this->boite($gamma, self::MODIFIER), ['titre' => $this->idDe($echo), 'nombre' => '7']);

        self::assertSame(['Actions reçues enregistrées. Ligne supprimée, faute d\'opération : Delta Corp.'], self::textes($page, '#messages-panneau p'));
    }

    #[TestDox('RG-258 — Titre reçu qui a une opération : ligne conservée, seul « Actions reçues annulées. »')]
    public function testRG258LigneConservee(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->recevoir($this->scission($gamma), $delta);
        $this->vente($delta);

        $page = $this->cliquer($this->panneau($gamma), self::ANNULER);

        self::assertSame([ActionsRecuesController::ANNULEES], self::textes($page, '#messages-panneau p'));
        self::assertSame(['Delta', 'Gamma'], $this->noms());
    }

    #[TestDox('RG-258 — Code ISIN erroné : « Modifier » vers un titre absent de la liste, la ligne erronée est supprimée')]
    public function testRG258CodeErrone(): void
    {
        $gamma = $this->gamma();
        $this->recevoir($this->scission($gamma), $this->delta(instrument: 'Delta', isin: self::BETA));

        $page = $this->envoyer($this->boite($gamma, self::MODIFIER), ['titre' => '0', 'nom' => 'Delta SA', 'isin' => self::DELTA]);

        self::assertSame([ActionsRecuesController::ENREGISTREES.self::SUPPRIMEE], self::textes($page, '#messages-panneau p'));
        self::assertSame(['Delta SA', 'Gamma'], $this->noms());
        self::assertSame([[self::DELTA, '12.000000']], $this->recues());
    }

    #[TestDox('RG-258 / RG-257 — Nom erroné : refusé par « Modifier », corrigé par « Annuler » puis une nouvelle saisie')]
    public function testRG258NomErrone(): void
    {
        $gamma = $this->gamma();
        $this->scission($gamma);
        $champs = ['titre' => '0', 'nom' => 'Detla', 'isin' => self::DELTA, 'nombre' => '12'];
        $this->envoyer($this->boite($gamma, self::SAISIR), $champs);

        $refus = $this->envoyer($this->boite($gamma, self::MODIFIER), ['nom' => 'Delta'] + $champs);
        self::assertSame(['Ce code ISIN est déjà connu : choisissez son titre dans la liste.'], self::textes($refus, '.champ-isin .erreurs-champ p'));

        $this->cliquer($this->panneau($gamma), self::ANNULER);
        $this->envoyer($this->boite($gamma, self::SAISIR), ['nom' => 'Delta'] + $champs);

        self::assertSame(['Delta', 'Gamma'], $this->noms());
    }

    #[TestDox('RG-258 — Actions de deux scissions, dont une annulée : ligne conservée')]
    public function testRG258DeuxScissions(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->recevoir($this->scission($gamma, '2022-06-12'), $delta, '5');
        $this->recevoir($this->scission($gamma), $delta);

        $page = $this->cliquer($this->panneau($gamma), self::ANNULER);

        self::assertSame([ActionsRecuesController::ANNULEES], self::textes($page, '#messages-panneau p'));
        self::assertSame('5', self::quantite($this->panneau($delta)));
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function rattachements(): iterable
    {
        yield 'un titre était rattaché à la ligne supprimée' => [true];
        yield 'la ligne supprimée était rattachée' => [false];
    }

    #[DataProvider('rattachements')]
    #[TestDox('RG-258 / RG-240 — Ligne supprimée : son rattachement disparaît avec elle, l\'autre titre reste')]
    public function testRG258Rattachement(bool $versLaLigneSupprimee): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $echo = $this->creer('Echo', self::BETA, '10');
        $this->recevoir($this->scission($gamma), $delta);
        $versLaLigneSupprimee
            ? $this->rattacher($echo, $delta, '2024-01-02', '10', '10')
            : $this->rattacher($delta, $echo, '2024-01-02', '12', '12');

        $page = $this->cliquer($this->panneau($gamma), self::ANNULER);

        self::assertSame([ActionsRecuesController::ANNULEES.self::SUPPRIMEE], self::textes($page, '#messages-panneau p'));
        self::assertSame(['Echo', 'Gamma'], $this->noms());
        self::assertSame([], $this->saisies());
    }

    #[TestDox('RG-258 — Annulation depuis la ligne à laquelle le titre d\'origine est rattaché : retour sur cette ligne')]
    public function testRG258ScissionDUnAncienTitre(): void
    {
        $gamma = $this->gamma();
        $nv = $this->creer('Gamma NV', self::NV, '1', '2024-01-02');
        $this->recevoir($this->scission($gamma), $this->delta());
        $this->rattacher($gamma, $nv, '2024-04-02', '60', '30');

        $page = $this->cliquer($this->panneau($nv), self::ANNULER);

        self::assertSame('Gamma NV', $page->filter('#panneau-titre')->text());
        self::assertSame(['Gamma NV'], $this->noms());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function pertesDeDetention(): iterable
    {
        yield 'annulation' => ['annulation'];
        yield 'changement de titre' => ['modification'];
    }

    #[DataProvider('pertesDeDetention')]
    #[TestDox('RG-258 / RG-153 — Titre reçu qui n\'est plus détenu : ses objectifs sont supprimés')]
    public function testRG258Objectifs(string $geste): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $echo = $this->delta(instrument: 'Echo', isin: self::BETA);
        $this->recevoir($this->scission($gamma), $delta);
        // Delta garde une opération : la ligne reste, seule la détention disparaît.
        $this->ajouter($delta, F::dividende($this->ligne(self::DELTA), '2023-07-03', '4', self::nouvelImport()));
        $objectif = new ObjectifCours($this->ligne(self::DELTA));
        $objectif->definir(F::nombre('30'), null, null, false);
        $this->entityManager()->persist($objectif);
        $this->entityManager()->flush();

        'annulation' === $geste
            ? $this->cliquer($this->panneau($gamma), self::ANNULER)
            : $this->envoyer($this->boite($gamma, self::MODIFIER), ['titre' => $this->idDe($echo)]);

        self::assertSame(0, $this->entityManager()->getRepository(ObjectifCours::class)->count([]));
        self::assertSame(1, $this->entityManager()->getRepository(Ligne::class)->count(['isin' => self::DELTA]));
    }

    #[TestDox('RG-238 — Second clic sur « Annuler les actions reçues » : message, rien ne change')]
    public function testRG258SecondClic(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->recevoir($this->scission($gamma), $delta);
        $this->vente($delta);
        $perime = $this->panneau($gamma);
        $this->cliquer($perime, self::ANNULER);

        $page = $this->cliquer($perime, self::ANNULER);

        self::assertContains(EffetTitresController::SAISIE_IMPOSSIBLE, self::messages($page));
        self::assertNotContains(ActionsRecuesController::ANNULEES, self::messages($page));
    }

    #[TestDox('RG-258 — Annulation demandée depuis une autre ligne : refusée')]
    public function testRG258AutreLigne(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $reception = $this->recevoir($this->scission($gamma), $delta);
        $jeton = $this->panneau($gamma)->filter('button.annuler-reception')->form();

        $this->client->request('POST', '/ligne/'.$this->idDe($delta).'/actions-recues/'.$reception->getId().'/annulation', $jeton->getPhpValues());
        $page = $this->suivre();

        self::assertContains(EffetTitresController::SAISIE_IMPOSSIBLE, self::messages($page));
        self::assertCount(1, $this->recues());
    }
}
