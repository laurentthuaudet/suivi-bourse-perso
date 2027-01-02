<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Cours\DivisionPubliee;
use App\Enum\TypeOperation;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * La liste des lignes sur une période choisie : chiffres clés, tableau, messages (RG-285, RG-288 à RG-293, RG-296, RG-297), données fictives.
 */
final class ListePeriodeTest extends TestEcranPeriode
{
    private const string MASQUEE_UNE = '1 ligne masquée : ni détenue, ni concernée par une opération du 01/12/2025 au 01/12/2026.';

    #[TestDox('RG-61 — Période choisie : huit chiffres clés, « Rendement de la période » entre le gain et la performance annualisée')]
    public function testRG61HuitChiffresCles(): void
    {
        $this->detenue('Alpha', 'FR0000000001', '120', ['2025-12-01' => '100']);

        $page = $this->client->click($this->page('/')->selectLink('1 an')->link());

        self::assertSame([
            'Valeur actuelle', 'Gain de la période', 'Rendement de la période', 'Performance annualisée', 'CW8 à flux identiques',
            'Total investi', 'Total perçu', 'Argent net engagé',
        ], self::textes($page, '#chiffres-cles dt'));
        self::assertSame('20,00 %', self::chiffre($page, 'chiffre-rendement-periode'));
    }

    #[TestDox('RG-74 — CL-81 : le total du nombre de lignes ne compte pas les masquées (« 2 lignes sur 7 »)')]
    public function testRG74SansLesMasquees(): void
    {
        $this->dixLignesDontTroisMasquees();

        $page = $this->page('/'.self::UN_AN.'&q=zeta');

        self::assertSame('2 lignes sur 7', $page->filter('#compte-lignes')->text());
        self::assertSame('3 lignes masquées : ni détenues, ni concernées par une opération du 01/12/2025 au 01/12/2026.', $page->filter('#lignes-masquees')->text());
    }

    #[TestDox('RG-64 — CL-89 : à une fin passée, « Cours du » compare les cours retenus à la fin')]
    public function testRG64CoursRetenuALaFin(): void
    {
        $this->detenue('LVMH', 'FR0000000001', '120', ['2025-12-01' => '100', '2026-06-30' => '110']);
        $this->detenue('NVIDIA Corp.', 'FR0000000002', '120', ['2025-12-01' => '100', '2026-06-29' => '110']);

        $page = $this->page('/?debut=2025-12-01&fin=2026-06-30');

        self::assertSame('1 100,00 €Cours du 29/06/2026', self::cellule($page, 'FR0000000002', 'valeur-actuelle'));
        self::assertSame('1 100,00 €', self::cellule($page, 'FR0000000001', 'valeur-actuelle'));
    }

    #[TestDox('RG-285 — Valeur inconnue au début : mention sous le nom, « — » dans les colonnes, ligne rangée après les autres au tri')]
    public function testRG285ValeurInconnue(): void
    {
        $this->detenue('Alpha', 'FR0000000001', '120', ['2026-03-01' => '100']);
        $this->detenue('Beta', 'FR0000000002', '210', ['2024-03-01' => '200']);
        $alpha = $this->ligne('FR0000000001');
        $this->ajouter($alpha, [F::achat($alpha, '2026-05-04', '1', '-100', self::nouvelImport())]);

        $page = $this->page('/?debut=2024-03-01&fin=2026-12-01&tri=gain.asc');

        self::assertSame(['Beta', 'Alpha'], self::textes($page, '#lignes tr.ligne .instrument a'));
        self::assertSame('FR0000000001 · FIC:xpar · valeur inconnue au 01/03/2024', $page->filter('tr[data-isin="FR0000000001"] .details')->text());
        foreach (['total-investi', 'gain', 'rendement', 'performance', 'ecart'] as $colonne) {
            self::assertSame('—', self::cellule($page, 'FR0000000001', $colonne), $colonne);
        }
        self::assertSame('1 320,00 €', self::cellule($page, 'FR0000000001', 'valeur-actuelle'));
        self::assertSame('+100,00 €', self::cellule($page, 'FR0000000002', 'gain'));
    }

    #[TestDox('RG-285 — Ratio manquant : « (division à renseigner) » seulement, sans « valeur inconnue »')]
    public function testRG285RatioManquant(): void
    {
        $ligne = $this->detenue('Alpha', 'FR0000000001', '120', ['2025-12-01' => '100']);
        $this->ajouter($ligne, [F::division($ligne, '2026-03-02', null, self::nouvelImport())]);

        $page = $this->page('/'.self::UN_AN);

        self::assertStringContainsString('(division à renseigner)', self::cellule($page, 'FR0000000001', 'statut'));
        self::assertCount(0, $page->filter('.valeur-inconnue'));
        self::assertSame('—', self::cellule($page, 'FR0000000001', 'gain'));
    }

    #[TestDox('RG-288 — Une ligne écartée : chiffres et comparaison au CW8 sans elle, message sous les chiffres clés (scénarios)')]
    public function testRG288LignesEcartees(): void
    {
        $this->alphaBetaEtGamma();

        $page = $this->page('/'.self::UN_AN);

        self::assertSame('+200,00 €', self::chiffre($page, 'chiffre-gain-total'));
        self::assertSame('3 000,00 € dont 3 000,00 € au début de la période', $page->filter('#chiffre-total-investi dd')->each(static fn (Crawler $d): string => $d->text()) |> (static fn (array $t): string => implode(' ', $t)));
        self::assertSame('6,67 %', self::chiffre($page, 'chiffre-rendement-periode'));
        self::assertSame('CW8 : 5,00 % · Écart : +1,7 pts', $page->filter('#chiffre-rendement-periode .rendement-cw8')->text());
        self::assertSame(
            'Chiffres du portefeuille calculés sans 1 ligne, dont la valeur est inconnue au début ou à la fin de la période : Gamma.',
            $page->filter('#chiffres-cles + #lignes-ecartees')->text(),
        );
    }

    #[TestDox('RG-288 — CL-67, CL-68 : plusieurs lignes nommées par ordre alphabétique, sans second point ; toutes écartées : « — » partout')]
    public function testRG288ToutesEcartees(): void
    {
        $this->detenue('Zeta', 'FR0000000001', '120');
        $this->detenue('Beta Corp.', 'FR0000000002', '210');

        $page = $this->page('/'.self::UN_AN);
        self::assertSame(
            'Chiffres du portefeuille calculés sans 2 lignes, dont la valeur est inconnue au début ou à la fin de la période : Beta Corp., Zeta.',
            $page->filter('#lignes-ecartees')->text(),
        );
        self::assertSame(array_fill(0, 8, '—'), $page->filter('#chiffres-cles .chiffre')->each(static fn (Crawler $c): string => $c->filter('dd')->first()->text()));

        $this->detenue('Alpha Corp.', 'FR0000000003', '120');
        $this->entityManager()->getConnection()->executeStatement('DELETE FROM operation WHERE ligne_id IN (SELECT id FROM ligne WHERE isin = \'FR0000000001\')');
        self::assertStringEndsWith(': Alpha Corp., Beta Corp.', $this->page('/'.self::UN_AN)->filter('#lignes-ecartees')->text());
    }

    #[TestDox('RG-288 — Noms des lignes écartées par ordre alphabétique, et non dans l\'ordre du tableau')]
    public function testRG288OrdreDesNoms(): void
    {
        // Dans le tableau, « Zeta », détenue, précède « Alpha », vendue pendant la période.
        $this->detenue('Zeta', 'FR0000000001', '120');
        $alpha = $this->detenue('Alpha', 'FR0000000002', '120');
        $this->ajouter($alpha, [F::vente($alpha, '2026-03-02', '10', '1100', self::nouvelImport())]);

        $page = $this->page('/'.self::UN_AN);

        self::assertSame(['Zeta', 'Alpha'], self::textes($page, '#lignes tr.ligne .instrument a'));
        self::assertStringEndsWith(': Alpha, Zeta.', $page->filter('#lignes-ecartees')->text());
    }

    #[TestDox('RG-292 / RG-26 — Ordre par défaut à la date de fin : détenue à la fin et soldée depuis avant soldée à la fin et rachetée depuis')]
    public function testRG292OrdreParDefaut(): void
    {
        $zeta = $this->detenue('Zeta', 'FR0000000001', '120', ['2025-12-01' => '100', '2026-06-30' => '100']);
        $this->ajouter($zeta, [F::vente($zeta, '2026-09-15', '10', '1100', self::nouvelImport())]);
        $alpha = $this->detenue('Alpha', 'FR0000000002', '120', ['2025-12-01' => '100']);
        $import = self::nouvelImport();
        $this->ajouter($alpha, [F::vente($alpha, '2026-03-02', '10', '1500', $import), F::achat($alpha, '2026-09-01', '10', '-1000', $import)]);

        self::assertSame(['Alpha', 'Zeta'], self::textes($this->page('/'), '#lignes tr.ligne .instrument a'));
        self::assertSame(['Zeta', 'Alpha'], self::textes($this->page('/?debut=2025-12-01&fin=2026-06-30'), '#lignes tr.ligne .instrument a'));
    }

    #[TestDox('RG-288 — CL-69 : « Depuis le début », une ligne non valorisée donne toujours « — », sans message')]
    public function testRG288SansEffetDepuisLeDebut(): void
    {
        $this->alphaBetaEtGamma(null);

        $page = $this->page('/');

        self::assertSame('—', self::chiffre($page, 'chiffre-gain-total'));
        self::assertCount(0, $page->filter('#lignes-ecartees'));
        self::assertCount(0, $page->filter('.valeur-inconnue'));
    }

    #[TestDox('RG-289 — Sous le rendement de la période ; « CW8 à flux identiques » inchangé')]
    public function testRG289SousLesChiffresCles(): void
    {
        $this->alphaBetaEtGamma();

        $page = $this->page('/'.self::UN_AN);

        self::assertCount(1, $page->filter('.rendement-cw8'));
        self::assertSame('ecart positif', $page->filter('.rendement-cw8 .ecart')->attr('class'));
        self::assertStringStartsWith('Écart : ', $page->filter('#chiffre-cw8 .sous-ligne')->text());
    }

    #[TestDox('RG-112 — Période d\'un mois : écart entre les rendements, « +1,0 pts » en vert (CL-76 : écart nul sans signe ni couleur)')]
    #[DataProvider('ecartsDUnMois')]
    public function testRG112Periode(string $coursCw8, string $ecart, string $classe): void
    {
        $this->detenue('Alpha', 'FR0000000001', '103', ['2026-11-01' => '100']);
        $this->conserverCoursCw8(['2024-01-08' => '400', '2026-11-01' => '500', '2026-12-01' => $coursCw8]);

        $page = $this->page('/?debut=2026-11-01&fin=2026-12-01');

        self::assertSame($ecart, self::cellule($page, 'FR0000000001', 'ecart'));
        self::assertSame($classe, trim((string) $page->filter('tr.ligne .ecart')->attr('class')));
        self::assertSame('CW8 : '.('510' === $coursCw8 ? '2,00 % · Écart : +1,0' : '3,00 % · Écart : 0,0').' pts', $page->filter('.rendement-cw8')->text());
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function ecartsDUnMois(): iterable
    {
        yield 'scénario' => ['510', '+1,0 pts', 'ecart nombre positif'];
        yield 'CL-76 : écart nul' => ['515', '0,0 pts', 'ecart nombre'];
    }

    #[TestDox('RG-289 — CL-73, CL-74 : période d\'un jour, écart dans la colonne mais pas sous les chiffres clés, « — » en « CW8 à flux identiques »')]
    public function testRG289PeriodeDUnJour(): void
    {
        $ligne = $this->detenue('Alpha', 'FR0000000001', '120', ['2026-03-02' => '100']);
        $this->ajouter($ligne, [F::dividende($ligne, '2026-03-02', '50', self::nouvelImport())]);
        $this->conserverCoursCw8(['2024-01-08' => '400', '2026-03-02' => '500']);

        $page = $this->page('/?debut=2026-03-02&fin=2026-03-02');

        self::assertSame('+5,0 pts', self::cellule($page, 'FR0000000001', 'ecart'));
        self::assertSame('—', self::chiffre($page, 'chiffre-rendement-periode'));
        self::assertSame('—', self::chiffre($page, 'chiffre-cw8'));
        self::assertCount(0, $page->filter('.rendement-cw8'));
    }

    #[TestDox('RG-289 — CL-72 : sans cours du CW8, ni mention ni écart')]
    public function testRG289SansCoursDuCw8(): void
    {
        $this->detenue('Alpha', 'FR0000000001', '120', ['2025-12-01' => '100']);

        $page = $this->page('/'.self::UN_AN);

        self::assertSame('—', self::cellule($page, 'FR0000000001', 'ecart'));
        self::assertCount(0, $page->filter('.rendement-cw8'));
    }

    #[TestDox('RG-290 — Ligne vendue avant la période : masquée, et dite sous le tableau (scénario, CL-81)')]
    public function testRG290LignesMasquees(): void
    {
        $this->detenue('Alpha', 'FR0000000001', '120', ['2025-12-01' => '100']);
        $this->soldee('Sanofi', 'FR0000000002');

        $page = $this->page('/'.self::UN_AN);

        self::assertSame(['Alpha'], self::textes($page, '#lignes tr.ligne .instrument a'));
        self::assertSame(self::MASQUEE_UNE, $page->filter('.tableau-defilant + #lignes-masquees')->text());
        self::assertCount(0, $this->page('/')->filter('#lignes-masquees'));
    }

    #[TestDox('RG-290 / RG-75 — CL-82 : recherche d\'une ligne masquée, aucun résultat et nombre de lignes masquées toujours affiché')]
    public function testRG290RechercheDUneMasquee(): void
    {
        $this->detenue('Alpha', 'FR0000000001', '120', ['2025-12-01' => '100']);
        $this->soldee('Sanofi', 'FR0000000002');

        $page = $this->page('/'.self::UN_AN.'&q=sanofi');

        self::assertNull($page->filter('#aucun-resultat')->attr('hidden'));
        self::assertSame('Aucune ligne ne correspond à votre recherche.', $page->filter('#aucun-resultat')->text());
        self::assertSame(self::MASQUEE_UNE, $page->filter('#lignes-masquees')->text());
    }

    #[TestDox('RG-290 — Dividende versé pendant la période après la vente : ligne affichée (scénario)')]
    public function testRG290DividendeApresLaVente(): void
    {
        $ligne = $this->soldee('Sanofi', 'FR0000000002');
        $this->ajouter($ligne, [F::dividende($ligne, '2025-12-10', '25', self::nouvelImport())]);

        $page = $this->page('/'.self::UN_AN);

        self::assertSame(['Sanofi'], self::textes($page, '#lignes tr.ligne .instrument a'));
        self::assertSame('25,00 €', self::chiffre($page, 'chiffre-total-percu'));
        self::assertCount(0, $page->filter('#lignes-masquees'));
    }

    #[TestDox('RG-291 — Toutes les lignes masquées : un seul message, montants à « 0,00 € » (CL-83), retour à « Depuis le début » (CL-84)')]
    public function testRG291AucuneLigne(): void
    {
        $ligne = $this->soldee('Alpha', 'FR0000000001');
        $this->ajouter($ligne, [F::achat($ligne, '2026-06-01', '5', '-500', self::nouvelImport())]);

        $page = $this->page('/?debut=2025-01-01&fin=2025-12-31');

        self::assertSame('Aucune ligne détenue ni opération du 01/01/2025 au 31/12/2025.', $page->filter('#aucune-ligne-periode')->text());
        self::assertCount(0, $page->filter('#lignes, #recherche, #lignes-masquees, #compte-lignes, #aucune-ligne'));
        self::assertCount(1, $page->filter('#periode-calcul'));
        foreach (['total-investi', 'total-percu', 'argent-net-engage', 'valeur-actuelle'] as $montant) {
            self::assertSame('0,00 €', self::chiffre($page, 'chiffre-'.$montant), $montant);
        }
        foreach (['rendement-periode', 'performance', 'cw8'] as $taux) {
            self::assertSame('—', self::chiffre($page, 'chiffre-'.$taux), $taux);
        }

        $page = $this->client->click($page->selectLink('Depuis le début')->link());
        self::assertCount(1, $page->filter('#lignes'));
        self::assertCount(1, $page->filter('#recherche'));
    }

    #[TestDox('RG-292 / RG-111 — Statut et durée à la date de fin (scénario ; CL-86, CL-87)')]
    public function testRG292StatutEtDuree(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2021-01-05', '10', '-1000', $import), F::vente($ligne, '2026-09-15', '10', '1100', $import)]);
        $this->conserver($ligne, ['2025-12-31' => '100', '2026-06-30' => '105']);

        $page = $this->page('/?debut=2026-01-01&fin=2026-06-30');
        self::assertSame('10 actions', self::cellule($page, 'FR0000000001', 'statut'));
        self::assertSame('6 mois', self::cellule($page, 'FR0000000001', 'duree'));

        // Soldée à la fin de la période, détenue deux fois dont une seule dans la période.
        $this->ajouter($ligne, [F::achat($ligne, '2026-10-01', '5', '-500', self::nouvelImport())]);
        $page = $this->page('/?debut=2026-09-15&fin=2026-09-30');
        self::assertSame('Soldée', self::cellule($page, 'FR0000000001', 'statut'));
        self::assertSame('moins d\'un jour', self::cellule($page, 'FR0000000001', 'duree'));
    }

    #[TestDox('RG-293 — Période passée : colonnes, chiffres clés et annonces de tri renommés (scénario)')]
    public function testRG293Libelles(): void
    {
        $this->detenue('Alpha', 'FR0000000001', '120', ['2025-12-31' => '100', '2026-06-30' => '105']);

        $page = $this->page('/?debut=2026-01-01&fin=2026-06-30');

        self::assertSame(
            ['Instrument', 'Statut', 'Total investi', 'Valeur au 30/06/2026', 'Gain', 'Rendement de la période', 'Durée de détention', 'Performance annualisée', 'Écart avec le CW8'],
            array_map(static fn (string $t): string => trim(str_replace(['▲', '▼'], '', $t)), self::textes($page, '#lignes th button')),
        );
        self::assertSame('Lignes triées par « Valeur au 30/06/2026 », de la plus grande valeur à la plus petite.', $page->filter('#lignes th button[data-colonne="valeur"]')->attr('data-annonce-desc'));
        self::assertSame('Gain de la période', $page->filter('#chiffre-gain-total dt')->text());
        self::assertSame('Valeur au 30/06/2026', $page->filter('#chiffre-valeur-actuelle dt')->text());
        self::assertSame('dont 1 000,00 € au début de la période', $page->filter('.total-au-debut')->text());

        $aujourdhui = $this->page('/'.self::UN_AN);
        self::assertSame('Valeur actuelle', $aujourdhui->filter('#chiffre-valeur-actuelle dt')->text());
        self::assertSame('Rendement de la période', trim($aujourdhui->filter('#lignes th button[data-colonne="rendement"]')->text()));
    }

    #[TestDox('RG-297 — Cours de la veille : pas de mention « moins d\'un an » sur « 1 an » (scénario)')]
    public function testRG297MentionMoinsDUnAn(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '120', '2026-11-30');
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-08', '10', '-1000', self::nouvelImport())]);
        $this->conserver($ligne, ['2025-12-01' => '100']);

        $page = $this->page('/'.self::UN_AN);

        self::assertSame('20,06 %', self::cellule($page, 'FR0000000001', 'performance'));
        self::assertCount(0, $page->filter('.moins-d-un-an'));
    }

    #[TestDox('RG-296 — Message des lignes à corriger, mentions, « Derniers cours » et autres pages indépendants de la période (scénario, CL-96)')]
    public function testRG296ElementsIndependants(): void
    {
        $this->detenue('Alpha', 'FR0000000001', '120', ['2025-12-01' => '100', '2026-06-30' => '110']);
        $import = self::nouvelImport();
        $alpha = $this->ligne('FR0000000001');
        $this->ajouter($alpha, [F::operation($alpha, TypeOperation::Regroupement, '2025-05-05', null, null, $import)]);
        $sanofi = $this->soldee('Sanofi', 'FR0000000002');
        $this->ajouter($sanofi, [F::operation($sanofi, TypeOperation::Change, '2024-02-01', null, null, $import)]);

        $sans = $this->page('/');
        $avec = $this->page('/'.self::UN_AN);

        // CL-96 : l'ordre du message reste celui du statut d'aujourd'hui.
        self::assertSame(self::textes($sans, '#lignes-a-corriger li'), self::textes($avec, '#lignes-a-corriger li'));
        self::assertStringContainsString('Sanofi', $avec->filter('#lignes-a-corriger')->text());
        self::assertSame(['Derniers cours : 01/12/2026'], self::textes($sans, '#derniers-cours'));
        self::assertSame(self::textes($sans, '#derniers-cours'), self::textes($avec, '#derniers-cours'));
        // Fin passée : les cours retenus à la fin ne remplacent pas la date sous le titre.
        self::assertSame(self::textes($sans, '#derniers-cours'), self::textes($this->page('/?debut=2025-12-01&fin=2026-06-30'), '#derniers-cours'));
        self::assertSame($sans->filter('tr[data-isin="FR0000000001"] .details')->text(), $avec->filter('tr[data-isin="FR0000000001"] .details')->text());

        foreach (['/portefeuille', '/objectifs', '/imports'] as $adresse) {
            $texte = $this->page($adresse)->filter('body')->text();
            self::assertSame($texte, $this->page($adresse.self::UN_AN)->filter('body')->text(), $adresse);
        }
    }

    #[TestDox('RG-282 / RG-249 — CL-39 : division des cours absente des opérations, valeur calculée avec la quantité détenue, motif affiché')]
    public function testRG282DivisionNonSuivie(): void
    {
        $this->detenue('Alpha', 'FR0000000001', '120', ['2024-01-08' => '90', '2025-12-01' => '100'], divisions: [new DivisionPubliee('2026-03-02', F::nombre('2'), F::nombre('1'))]);

        $sans = $this->page('/');
        $page = $this->page('/'.self::UN_AN);

        self::assertSame('1 000,00 € dont 1 000,00 € au début de la période', implode(' ', self::textes($page, '#chiffre-total-investi dd')));
        self::assertSame('1 200,00 €', self::cellule($page, 'FR0000000001', 'valeur-actuelle'));
        self::assertCount(1, $page->filter('#lignes-a-corriger'));
        self::assertSame(self::textes($sans, '#lignes-a-corriger li'), self::textes($page, '#lignes-a-corriger li'));
    }

    /**
     * Alpha passe de 1 000,00 à 1 100,00 €, Beta de 2 000,00 à 2 100,00 €, la valeur de Gamma est inconnue au début ; CW8 de 500 à 525.
     */
    private function alphaBetaEtGamma(?string $coursGamma = '50'): void
    {
        $this->detenue('Alpha', 'FR0000000001', '110', ['2025-12-01' => '100']);
        $this->detenue('Beta', 'FR0000000002', '210', ['2025-12-01' => '200']);
        $this->detenue('Gamma', 'FR0000000003', $coursGamma);
        $this->conserverCoursCw8(['2024-01-08' => '400', '2025-12-01' => '500', '2026-12-01' => '525']);
    }

    private function dixLignesDontTroisMasquees(): void
    {
        foreach (['Zeta un', 'Zeta deux', 'Alpha', 'Beta', 'Gamma', 'Delta', 'Epsilon'] as $rang => $nom) {
            $this->detenue($nom, \sprintf('FR%010d', $rang + 1), '120', ['2025-12-01' => '100']);
        }
        foreach (['Zeta trois', 'Omega', 'Sigma'] as $rang => $nom) {
            $this->soldee($nom, \sprintf('FR%010d', $rang + 20));
        }
    }
}
