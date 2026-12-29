<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Tests\Double\HistoriqueLigneEnMemoire;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Actions reçues dans les panneaux et sur la frise (RG-259 à RG-261), données fictives.
 */
final class ActionsRecuesAffichageTest extends TestActionsRecues
{
    private const string LIBELLE = 'Scission ou distribution de BSA (12 actions Delta reçues)';
    private const string MODIFIER_AILLEURS = 'Pour modifier ou annuler, ouvrez la ligne du titre d\'origine.';

    #[TestDox('RG-259 — Opérations importées de l\'ancien titre (scénario), flux retenus et frise ; panneau d\'un import inchangé')]
    public function testRG259PanneauDuTitreDOrigine(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->recevoir($this->scission($gamma, montant: '11.42'), $delta);

        $panneau = $this->panneau($gamma);

        self::assertContains(self::LIBELLE, self::textes($panneau, '#historique .type .libelle'));
        self::assertContains(self::LIBELLE, self::textes($panneau, '#flux tr.flux .libelle'));
        self::assertStringContainsString(self::LIBELLE.' : 11,42 €', self::infobulles($panneau));
        $import = $this->liste('/imports/'.$this->import->getId())->filter('dialog.panneau')->text();
        self::assertStringContainsString('Scission ou distribution de BSA', $import);
        self::assertStringNotContainsString('reçues', $import);
    }

    #[TestDox('RG-259 / RG-260 / RG-261 — Titres nommés sous leur nom actuel')]
    public function testRG259NomActuel(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->recevoir($this->scission($gamma), $delta);
        $this->entityManager()->getConnection()->executeStatement("UPDATE ligne SET instrument = instrument || ' SA'");
        $this->entityManager()->clear();

        self::assertContains('Scission ou distribution de BSA (12 actions Delta SA reçues)', self::textes($this->panneau($gamma), '#historique .type .libelle'));
        self::assertSame(['12 actions reçues de Gamma SA · '.self::GAMMA.' le 12/06/2023'], self::textes($this->panneau($delta), '.reception'));
    }

    #[TestDox('RG-260 / RG-261 — Panneau et frise du titre reçu (scénario) ; aucun bouton de saisie sur ce titre')]
    public function testRG260PanneauDuTitreRecu(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->recevoir($this->scission($gamma), $delta);
        $this->vente($delta);

        $panneau = $this->panneau($delta);

        self::assertSame('Actions reçues lors d\'une scission', $panneau->filter('#titre-receptions')->text());
        self::assertSame(['12 actions reçues de Gamma · '.self::GAMMA.' le 12/06/2023'], self::textes($panneau, '.reception'));
        self::assertSame(self::MODIFIER_AILLEURS, $panneau->filter('#actions-recues .consigne')->text());
        self::assertCount(0, $panneau->filter('button.actions-recues, button.annuler-reception'));
        self::assertStringStartsWith('12/06/2023 · 12 actions reçues de Gamma', self::infobulles($panneau));
    }

    #[TestDox('RG-260 — Réceptions par date, puis nom et code ISIN du titre d\'origine, après « Anciens titres » ; singulier')]
    public function testRG260Ordre(): void
    {
        $delta = $this->delta();
        $ancien = $this->creer('Delta ancien', self::BETA, '1');
        $zeta = $this->creer('Zeta', self::ALPHA, '1');
        $gamma = $this->gamma();
        $this->recevoir($this->scission($zeta), $delta, '3');
        $this->recevoir($this->scission($gamma), $delta, '1');
        $this->recevoir($this->scission($zeta, '2022-03-01'), $delta, '2');
        $this->rattacher($ancien, $delta, '2024-01-02', '1', '1');

        $panneau = $this->panneau($delta);

        self::assertSame([
            '2 actions reçues de Zeta · '.self::ALPHA.' le 01/03/2022',
            '1 action reçue de Gamma · '.self::GAMMA.' le 12/06/2023',
            '3 actions reçues de Zeta · '.self::ALPHA.' le 12/06/2023',
        ], self::textes($panneau, '.reception'));
        self::assertSame('actions-recues', $panneau->filter('#anciens-titres + *')->attr('id'));
    }

    #[TestDox('RG-260 / RG-261 — Titre reçu et titre d\'origine dans la même ligne : ni section ni second point')]
    public function testRG260MemeLigne(): void
    {
        $delta = $this->delta();
        $this->recevoir($this->scission($delta), $delta);

        $panneau = $this->panneau($delta);

        self::assertCount(0, $panneau->filter('#actions-recues'));
        self::assertContains('Scission ou distribution de BSA (12 actions reçues)', self::textes($panneau, '#historique .type .libelle'));
    }

    #[TestDox('RG-260 / RG-261 / RG-253 — Titre reçu rattaché ensuite : section et point passent à la ligne ; le rattachement annulé les rend')]
    public function testRG260Rattachement(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $echo = $this->creer('Echo', self::BETA, '1');
        $this->recevoir($this->scission($gamma), $delta);
        $this->vente($delta, '2023-09-15', '2', '55');

        $page = $this->valider($this->boite($delta, 'Rattacher à un autre titre'), ['titre' => $this->idDe($echo), 'date' => '2024-01-02', 'nombre' => '5']);

        self::assertSame('Echo', $page->filter('#panneau-titre')->text());
        self::assertCount(1, $page->filter('.reception'));
        self::assertStringContainsString('12 actions reçues de Gamma', self::infobulles($page));

        $page = $this->cliquer($page, 'Annuler le rattachement : Delta, remplacé le 02/01/2024');

        self::assertCount(0, $page->filter('.reception'));
        self::assertCount(1, $this->panneau($delta)->filter('.reception'));
    }

    #[TestDox('RG-262 / RG-261 / RG-178 — Aucun cours du titre reçu à la date de la scission ou avant : message, valeur non tracée')]
    public function testRG261SansCoursALaReception(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->recevoir($this->scission($gamma), $delta);
        $this->vente($delta);
        HistoriqueLigneEnMemoire::definir(self::DELTA, ['2023-07-03' => '27', '2023-09-15' => '28']);
        $this->actualiserLesCours();

        $panneau = $this->panneau($delta);

        self::assertSame(
            'Cours de Delta inconnu au 12/06/2023 : la valeur de la ligne n\'est pas tracée.',
            $panneau->filter('#frise-valeur-ligne-absente')->text(),
        );
    }

    /**
     * Textes des infobulles de la frise : « date · ligne · ligne » de chaque jour, à la suite.
     */
    private static function infobulles(Crawler $panneau): string
    {
        /** @var array{operations: list<array{d: string, l: list<string>}>} $donnees */
        $donnees = json_decode((string) $panneau->filter('.frise')->attr('data-frise-donnees-value'), true, flags: \JSON_THROW_ON_ERROR);

        return implode(' · ', array_map(static fn (array $jour): string => $jour['d'].' · '.implode(' · ', $jour['l']), $donnees['operations']));
    }
}
