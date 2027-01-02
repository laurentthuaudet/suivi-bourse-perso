<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Cours\DivisionPubliee;
use App\Cours\EtatHistorique;
use App\Entity\ActionsRecues;
use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Enum\TypeOperation;
use App\Portefeuille\Panneau\ElementHistorique;
use App\Portefeuille\Panneau\PanneauLigne;
use App\Portefeuille\Performance\Flux;
use App\Portefeuille\Performance\FluxRetenu;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Performance\ResultatCw8;
use App\Portefeuille\Portefeuille;
use App\Repository\CoursLigneRepository;
use App\Repository\EtatHistoriqueLigneRepository;
use App\Repository\TauxChangeRepository;
use App\Tests\Support\Fabrique as F;
use BcMath\Number;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Témoin de « Depuis le début » : tout ce que calculent et affichent la liste et les panneaux, figé dans un fichier versionné avant le choix
 * de la période. Montants en texte exact, flottants à pleine précision, lignes désignées par leur code ISIN. Données fictives ; nous sommes
 * le mercredi 09/12/2026.
 *
 * Le fichier n'est écrit que sur demande explicite : TEMOIN_ECRIRE=1 php bin/phpunit --filter TemoinDepuisLeDebutTest
 */
final class TemoinDepuisLeDebutTest extends TestFonctionnel
{
    private const string FICHIER = __DIR__.'/../Fixtures/temoin/depuis-le-debut.json';

    protected static function horlogeSimulee(): MockClock
    {
        return new MockClock('2026-12-09 10:00:00', 'UTC');
    }

    #[TestDox('RG-277 — « Depuis le début » : liste, panneaux et textes affichés identiques au témoin, portefeuille calculable puis non calculable')]
    public function testRG277Temoin(): void
    {
        $this->portefeuilleCalculable();
        $calculable = $this->capturer();
        $this->ajouterLignesNonCalculables();
        $observe = ['calculable' => $calculable, 'non calculable' => $this->capturer()];

        $json = json_encode($observe, \JSON_THROW_ON_ERROR | \JSON_PRETTY_PRINT | \JSON_PRESERVE_ZERO_FRACTION | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES)."\n";
        if ('1' === getenv('TEMOIN_ECRIRE')) {
            file_put_contents(self::FICHIER, $json);
            self::markTestIncomplete('Témoin écrit : relancez sans TEMOIN_ECRIRE pour le vérifier.');
        }

        self::assertFileExists(self::FICHIER);
        self::assertSame(
            json_decode((string) file_get_contents(self::FICHIER), true, 512, \JSON_THROW_ON_ERROR),
            json_decode($json, true, 512, \JSON_THROW_ON_ERROR),
        );
    }

    #[TestDox('RG-277 — « Depuis le début » : nombre de requêtes de la liste et du cadre d\'un panneau figé ; sans division publiée, aucune lecture des cours d\'une ligne')]
    public function testRG277Requetes(): void
    {
        $alpha = F::ligne('Alpha', 'FR0000000001', '62.35', '2026-12-08');
        $import = self::nouvelImport();
        $this->enregistrer($alpha, [F::achat($alpha, '2021-01-05', '10', '-500', $import)]);
        $this->conserver($alpha, ['2021-01-05' => '50', '2026-12-08' => '62.35']);

        $sansDivision = $this->requetesSql('/');
        self::assertCount(6, $sansDivision);
        self::assertSame([], preg_grep('/\bcours_ligne\b/', $sansDivision));

        $this->entityManager()->clear();
        $this->portefeuilleCalculable(avecAlpha: false);
        self::assertSame(9, $this->nombreDeRequetes('/'));
        self::assertSame(12, $this->nombreDeRequetes('/ligne/'.$this->ligne('US0000000004')->getId()));
    }

    private function portefeuilleCalculable(bool $avecAlpha = true): void
    {
        $this->conserverCoursCw8(['2021-01-04' => '250', '2022-01-03' => '300', '2023-06-12' => '330', '2024-06-10' => '400', '2025-06-20' => '450', '2026-12-08' => '520']);
        $import = self::nouvelImport();

        // Détenue, vente partielle, dividende, opération exclue, événement de titres en attente.
        if ($avecAlpha) {
            $alpha = F::ligne('Alpha', 'FR0000000001', '62.35', '2026-12-08');
            $this->enregistrer($alpha, [
                F::achat($alpha, '2021-01-05', '10', '-500', $import),
                F::achat($alpha, '2022-03-10', '5', '-300', $import),
                F::dividende($alpha, '2023-05-02', '20', $import),
                F::exclue(F::achat($alpha, '2024-01-15', '3', '-150', $import)),
                F::vente($alpha, '2025-02-03', '4', '260', $import),
                F::operation($alpha, TypeOperation::Change, '2025-04-01', null, null, $import),
            ]);
            $this->conserver($alpha, ['2021-01-05' => '50', '2022-03-10' => '60', '2023-05-02' => '58', '2025-02-03' => '65', '2026-12-08' => '62.35']);
        }

        // Soldée, avec un dividende après la vente.
        $beta = F::ligne('Beta', 'FR0000000009');
        $this->enregistrer($beta, [
            F::achat($beta, '2021-02-01', '8', '-400', $import),
            F::vente($beta, '2022-06-15', '8', '520', $import),
            F::dividende($beta, '2022-07-01', '12', $import),
        ]);
        $this->conserver($beta, ['2021-02-01' => '50', '2021-09-01' => '57', '2022-06-15' => '65']);

        // Rachetée ; division publiée en ligne absente des opérations.
        $gamma = F::ligne('Gamma', 'DE0000000003', '58', '2026-12-08');
        $this->enregistrer($gamma, [
            F::achat($gamma, '2021-03-01', '5', '-250', $import),
            F::vente($gamma, '2023-03-01', '5', '300', $import),
            F::achat($gamma, '2025-06-02', '4', '-220', $import),
        ]);
        $this->conserver($gamma, ['2021-03-01' => '50', '2023-03-01' => '60', '2025-06-02' => '55', '2025-09-01' => '56', '2026-12-08' => '58'], divisions: [self::divisionPubliee('2025-09-01', '2', '1')]);

        // En dollars, division avec ratio, publiée trois jours avant la date du courtier.
        $delta = new Ligne('US0000000004', 'Delta Dollar', 'DEL:xnas', new \DateTimeImmutable('2000-01-01'));
        $delta->enregistrerCours(F::nombre('138.888889'), new \DateTimeImmutable('2026-12-08'), F::nombre('150'), 'USD', F::nombre('1.08'));
        $this->enregistrer($delta, [
            F::achat($delta, '2023-01-10', '5', '-925.30', $import),
            F::division($delta, '2024-06-10', '10', $import),
            F::achat($delta, '2025-06-20', '2', '-260.10', $import),
        ]);
        $this->conserver($delta, ['2023-01-10' => '1800', '2023-06-01' => '2000', '2024-06-07' => '121.37', '2024-06-10' => '122', '2025-06-20' => '140', '2026-12-08' => '150'], 'USD', [self::divisionPubliee('2024-06-07', '10', '1')]);
        static::getContainer()->get(TauxChangeRepository::class)->remplacer('USD', array_map(F::nombre(...), [
            '2023-01-09' => '1.0696', '2023-06-01' => '1.0697', '2024-06-07' => '1.0898', '2025-06-20' => '1.1515', '2026-12-08' => '1.08',
        ]));

        // Regroupement avec un effet saisi, publié deux jours après la date du courtier.
        $epsilon = F::ligne('Epsilon', 'FR0000000005', '110', '2026-12-08');
        $regroupement = F::operation($epsilon, TypeOperation::Regroupement, '2024-03-04', null, null, $import);
        $this->enregistrer($epsilon, [F::achat($epsilon, '2022-01-10', '100', '-1000', $import), $regroupement]);
        $this->enregistrerSaisie(EffetTitres::deLEvenement($regroupement, null, F::nombre('100'), F::nombre('10')));
        $this->conserver($epsilon, ['2022-01-10' => '10', '2024-03-04' => '10.5', '2024-03-06' => '101', '2026-12-08' => '110'], divisions: [self::divisionPubliee('2024-03-06', '1', '10')]);

        // Ancien titre rattaché.
        $ancien = F::ligne('Zeta ancien', 'FR0000000006');
        $this->enregistrer($ancien, [F::achat($ancien, '2021-04-01', '20', '-600', $import)]);
        $zeta = F::ligne('Zeta', 'FR0000000016', '70', '2026-12-08');
        $this->enregistrer($zeta, [F::achat($zeta, '2024-01-02', '2', '-130', $import)]);
        $this->enregistrerSaisie(EffetTitres::rattachement($ancien, $zeta, new \DateTimeImmutable('2023-09-01'), F::nombre('20'), F::nombre('10')));
        $this->conserver($zeta, ['2021-04-01' => '60', '2024-01-02' => '65', '2026-12-08' => '70']);

        // Actions reçues d'une autre ligne, puis en partie vendues.
        $eta = F::ligne('Eta', 'FR0000000007', '48.333333', '2026-12-08');
        $scission = F::operation($eta, TypeOperation::Scission, '2023-06-12', null, null, $import);
        $this->enregistrer($eta, [F::achat($eta, '2022-01-03', '60', '-3000', $import), $scission]);
        $theta = F::ligne('Theta', 'FR0000000027', '27.50', '2026-12-08');
        $this->enregistrer($theta, [F::vente($theta, '2024-01-05', '2', '60', $import)]);
        $this->enregistrerSaisie(new ActionsRecues($scission, $theta, F::nombre('12')));
        $this->conserver($theta, ['2023-06-12' => '25', '2024-01-05' => '30', '2026-12-08' => '27.50']);

        // Actions gratuites.
        $kappa = F::ligne('Kappa', 'FR0000000008', '9', '2026-12-08');
        $emission = F::operation($kappa, TypeOperation::ActionsGratuites, '2023-06-12', null, null, $import);
        $this->enregistrer($kappa, [F::achat($kappa, '2022-01-03', '80', '-1600', $import), $emission]);
        $this->enregistrerSaisie(new ActionsRecues($emission, $kappa, F::nombre('90')));
        $this->conserver($kappa, ['2022-01-03' => '20', '2023-06-12' => '9.5', '2026-12-08' => '9'], divisions: [self::divisionPubliee('2023-06-13', '17', '8')]);
    }

    private function ajouterLignesNonCalculables(): void
    {
        $import = self::nouvelImport();

        $lambda = F::ligne('Lambda', 'FR0000000031', '40', '2026-12-08');
        $this->enregistrer($lambda, [F::achat($lambda, '2022-05-02', '10', '-300', $import), F::division($lambda, '2023-05-02', null, $import)]);
        $this->conserver($lambda, ['2022-05-02' => '30', '2026-12-08' => '40']);

        $mu = F::ligne('Mu', 'FR0000000032');
        $this->enregistrer($mu, [F::achat($mu, '2024-05-02', '3', '-90', $import)]);
    }

    /**
     * @param array<string, string> $cours     clôture par jour « AAAA-MM-JJ »
     * @param list<DivisionPubliee> $divisions
     */
    private function conserver(Ligne $ligne, array $cours, string $devise = 'EUR', array $divisions = []): void
    {
        $id = $ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.');
        static::getContainer()->get(CoursLigneRepository::class)->completer($id, array_map(F::nombre(...), $cours), $divisions);
        static::getContainer()->get(EtatHistoriqueLigneRepository::class)->ecrire($id, new EtatHistorique($devise));
    }

    private function enregistrerSaisie(EffetTitres|ActionsRecues $saisie): void
    {
        $em = $this->entityManager();
        $em->persist($saisie);
        $em->flush();
    }

    private static function divisionPubliee(string $jour, string $numerateur, string $denominateur): DivisionPubliee
    {
        return new DivisionPubliee($jour, F::nombre($numerateur), F::nombre($denominateur));
    }

    /**
     * @return array{liste: array<string, mixed>, panneaux: array<string, mixed>, textes: array<string, mixed>}
     */
    private function capturer(): array
    {
        $this->entityManager()->clear();
        $portefeuille = static::getContainer()->get(Portefeuille::class);
        $liste = $portefeuille->liste();

        $panneaux = [];
        $ids = [];
        foreach ($liste->lignes as $performance) {
            $isin = $performance->ligne->isin;
            $ids[$isin] = $performance->ligne->getId();
            $panneaux[$isin] = self::panneauEnTableau($portefeuille->panneau($performance->ligne));
        }

        $chiffres = $liste->chiffres;
        $serialisee = [
            'lignes' => array_map(
                static fn (PerformanceLigne $p): array => self::ligneEnTableau($p) + ['joursDetention' => $p->joursDetention(), 'ecartCw8' => $p->ecartCw8()],
                $liste->lignes,
            ),
            'chiffres' => [
                'totalInvesti' => self::texte($chiffres->totalInvesti),
                'totalPercu' => self::texte($chiffres->totalPercu),
                'argentNetEngage' => self::texte($chiffres->argentNetEngage()),
                'valeurActuelle' => self::texte($chiffres->valeurActuelle),
                'gainTotal' => self::texte($chiffres->gainTotal),
                'performance' => $chiffres->performance,
                'moinsDUnAn' => $chiffres->moinsDUnAn,
                'aDesLignesDetenues' => $chiffres->aDesLignesDetenues,
                'dateDerniersCours' => self::jour($chiffres->dateDerniersCours),
            ],
            'cw8' => self::cw8EnTableau($liste->cw8),
            'aCorriger' => array_map(static fn ($entree): array => ['isin' => $entree->ligne->isin, 'motifs' => $entree->motifs], $liste->aCorriger),
        ];

        $page = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        $textes = ['liste' => self::textesDeLaListe($page)];
        foreach ($ids as $isin => $id) {
            $panneau = $this->client->request('GET', '/ligne/'.$id, server: ['HTTP_TURBO_FRAME' => 'panneau']);
            self::assertResponseIsSuccessful();
            $textes[$isin] = self::blocs($panneau, ['#resume', '#chiffres-ligne', '#flux-retenus']);
        }

        return ['liste' => $serialisee, 'panneaux' => $panneaux, 'textes' => $textes];
    }

    /**
     * Le témoin porte sur les textes et les valeurs, non sur leur place : les chiffres clés y restent dans l'ordre qu'ils avaient quand il a été
     * écrit (RG-61 les a réordonnés depuis), et les pastilles d'initiales, repères ignorés des lecteurs d'écran (RG-308), n'en font pas partie.
     *
     * @return array<string, string|null>
     */
    private static function textesDeLaListe(Crawler $page): array
    {
        foreach ($page->filter('#lignes .initiales[aria-hidden="true"]') as $pastille) {
            $pastille->parentNode?->removeChild($pastille);
        }
        $textes = self::blocs($page, ['#derniers-cours', '#lignes-a-corriger', '#chiffres-cles', '#lignes']);
        if (null === $textes['#chiffres-cles']) {
            return $textes;
        }

        $chiffres = [];
        foreach (['total-investi', 'total-percu', 'argent-net-engage', 'valeur-actuelle', 'gain-total', 'performance', 'cw8'] as $nom) {
            $chiffres[] = $page->filter('#chiffre-'.$nom)->text();
        }
        $reordonnes = implode(' ', $chiffres);
        // Rien d'autre que ces chiffres dans le bloc : aucun texte n'échappe au témoin.
        self::assertSame(mb_strlen($textes['#chiffres-cles']), mb_strlen($reordonnes), 'Texte hors des chiffres clés dans le bloc.');
        $textes['#chiffres-cles'] = $reordonnes;

        return $textes;
    }

    /**
     * @param list<string> $selecteurs
     *
     * @return array<string, string|null> texte de chaque bloc, `null` s'il est absent de la page
     */
    private static function blocs(Crawler $page, array $selecteurs): array
    {
        $blocs = [];
        foreach ($selecteurs as $selecteur) {
            $bloc = $page->filter($selecteur);
            $blocs[$selecteur] = 0 === $bloc->count() ? null : $bloc->text();
        }

        return $blocs;
    }

    /**
     * @return array<string, mixed>
     */
    private static function ligneEnTableau(PerformanceLigne $p): array
    {
        return [
            'isin' => $p->ligne->isin,
            'instrument' => $p->ligne->instrument,
            'quantite' => self::texte($p->quantite),
            'divisionARenseigner' => $p->divisionARenseigner,
            'totalInvesti' => self::texte($p->totalInvesti),
            'totalPercu' => self::texte($p->totalPercu),
            'valeurActuelle' => self::texte($p->valeurActuelle),
            'dateValeurActuelle' => self::jour($p->dateValeurActuelle),
            'coursDu' => self::jour($p->coursDu),
            'performance' => $p->performance,
            'moinsDUnAn' => $p->moinsDUnAn,
            'gain' => self::texte($p->gain),
            'rendementTotal' => self::texte($p->rendementTotal()),
            'flux' => array_map(self::fluxEnTableau(...), $p->flux),
            'fluxOperations' => array_map(self::fluxEnTableau(...), $p->fluxOperations),
            'nombreExclues' => $p->nombreExclues,
            'nombreEvenementsDeTitres' => $p->nombreEvenementsDeTitres,
            'periodes' => array_map(static fn ($periode): array => [self::jour($periode->debut), self::jour($periode->fin)], $p->periodes->periodes),
            'capitalMax' => self::texte($p->periodes->capitalMax),
            'periodesCalculables' => $p->periodes->calculable,
            'anciensTitres' => array_map(static fn (Ligne $l): string => $l->isin, $p->anciensTitres),
            'saisiesAVerifier' => array_map(static fn ($saisie): ?string => self::jour($saisie->effet->date), $p->saisiesAVerifier),
            'venteSansAchat' => self::jour($p->venteSansAchat),
            'premierJourDeManque' => self::jour($p->premierJourDeManque),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function panneauEnTableau(PanneauLigne $panneau): array
    {
        $frise = $panneau->frise;
        $ligne = $panneau->performance->ligne;

        return [
            'performance' => self::ligneEnTableau($panneau->performance),
            'elements' => array_map(static fn (ElementHistorique $e): array => [
                'date' => self::jour($e->date),
                'libelle' => $e->libelle,
                'quantite' => self::texte($e->quantite),
                'cours' => self::texte($e->cours),
                'devise' => $e->devise,
                'montant' => self::texte($e->montant),
                'exclue' => $e->operation->exclueDuCalcul,
                'effet' => self::texte($e->effet?->apres),
                'ancienTitre' => $e->ancienTitre?->isin,
                'actionsRecues' => self::texte($e->distribution?->quantite()),
            ], $panneau->elements),
            'aujourdhui' => self::jour($panneau->aujourdhui),
            'flux' => array_map(static fn (FluxRetenu $f): array => [self::jour($f->date), $f->libelle, self::texte($f->montant)], $panneau->flux),
            'rendementTotal' => self::texte($panneau->rendementTotal),
            'coursDevise' => self::texte($panneau->coursDevise),
            'devise' => $panneau->devise,
            'cw8' => self::cw8EnTableau($panneau->cw8),
            'capitalMax' => self::texte($panneau->capitalMax()),
            'dureeTotale' => $panneau->dureeTotale(),
            'frise' => [
                'sansFlux' => $frise->sansFlux,
                'sansPeriode' => $frise->sansPeriode,
                'jourSansCours' => self::jour($frise->jourSansCours),
                'courbeLigneAbsente' => $frise->texteCourbeLigneAbsente($ligne->instrument),
                'divisionNonSuivie' => $frise->texteDivisionNonSuivie(),
                'donnees' => $frise->donnees(),
                'legende' => $frise->legende,
            ],
            'anciensTitres' => array_map(static fn ($ancien): array => [$ancien->effet->ligne->isin, self::texte($ancien->avant), self::texte($ancien->apres)], $panneau->anciensTitres),
            'receptions' => array_map($panneau->texteReception(...), $panneau->receptions),
            'datesAVerifier' => array_map(self::jour(...), $panneau->datesAVerifier),
            'peutEtreRattachee' => $panneau->peutEtreRattachee,
        ];
    }

    /**
     * @return array{string|null, string}
     */
    private static function fluxEnTableau(Flux $flux): array
    {
        return [self::jour($flux->date), $flux->montant->value];
    }

    /**
     * @return array{performance: float|null, ecart: float|null, jourSansCours: string|null}
     */
    private static function cw8EnTableau(ResultatCw8 $cw8): array
    {
        return ['performance' => $cw8->performance, 'ecart' => $cw8->ecart, 'jourSansCours' => self::jour($cw8->jourSansCours)];
    }

    private static function texte(?Number $nombre): ?string
    {
        return $nombre?->value;
    }

    private static function jour(?\DateTimeImmutable $jour): ?string
    {
        return $jour?->format('Y-m-d');
    }
}
