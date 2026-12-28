<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Portefeuille\Performance\Flux;
use App\Portefeuille\Performance\Xirr;
use App\Tests\Support\Fabrique as F;
use App\Twig\FormatExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Frise des opérations dans le panneau d'une ligne et sa page de secours (RG-166 à RG-176) : emplacement, données transmises
 * au dessin, messages et légende. Le dessin lui-même est vérifié dans un vrai Chrome (tests/Navigateur/FriseLigneTest.php).
 */
final class FriseLigneTest extends TestFonctionnel
{
    private const string MESSAGE_SANS_FLUX = 'Aucun flux retenu pour le calcul : la frise ne peut pas être tracée.';
    private const string MESSAGE_INDISPONIBLE = 'La frise ne peut pas s\'afficher. Les opérations restent indiquées dans les flux retenus et les opérations importées.';

    protected function setUp(): void
    {
        parent::setUp();
        Clock::set(new MockClock('2026-12-09 10:00:00', 'UTC'));
    }

    // RG-166 — Section et axe

    #[TestDox('RG-166 — Panneau de Sanofi (cadre « panneau » comme page de secours) : la section « Frise des opérations » est entre les chiffres clés et les périodes de détention ; axe du 05/01/2021 au 01/03/2024 et une bande (scénario « Ligne soldée »)')]
    #[DataProvider('modesDAffichage')]
    public function testRG166SectionEntreChiffresEtPeriodes(bool $cadre): void
    {
        $sanofi = $this->sanofi();
        $this->conserverCoursCw8(['2021-01-05' => '60', '2024-03-01' => '90']);

        $panneau = $this->afficher($sanofi, $cadre);

        $ids = $panneau->filter('turbo-frame#panneau > *')->each(static fn (Crawler $element): string => $element->attr('id') ?? '');
        $frise = array_search('frise', $ids, true);
        self::assertIsInt($frise);
        self::assertSame('chiffres-ligne', $ids[$frise - 1]);
        self::assertSame('periodes', $ids[$frise + 1]);
        self::assertSame('Frise des opérations', $panneau->filter('#titre-frise')->text());
        $donnees = self::donnees($panneau);
        self::assertSame(self::jour('2021-01-05'), $donnees['debut']);
        self::assertSame(self::jour('2024-03-01'), $donnees['fin']);
        self::assertSame([[self::jour('2021-01-05'), self::jour('2024-03-01')]], $donnees['bandes']);
        self::assertSame('Frise des opérations de Sanofi', $panneau->filter('#frise canvas')->attr('aria-label'));
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function modesDAffichage(): iterable
    {
        yield 'cadre du panneau' => [true];
        yield 'page de secours (RG-82)' => [false];
    }

    #[TestDox('RG-166 — Ligne détenue (LVMH, achat du 03/02/2025, ouverte le 09/12/2026) : l\'axe va du 03/02/2025 à aujourd\'hui (scénario « Ligne détenue »)')]
    public function testRG166LigneDetenue(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '700', '2026-11-30');
        $this->enregistrer($ligne, [F::achat($ligne, '2025-02-03', '2', '-1200', self::nouvelImport())]);

        $donnees = self::donnees($this->afficher($ligne));

        self::assertSame(self::jour('2025-02-03'), $donnees['debut']);
        self::assertSame(self::jour('2026-12-09'), $donnees['fin']);
    }

    // RG-167 — Points des opérations

    #[TestDox('RG-167 — Exclure puis réintégrer le dividende de Sanofi : le panneau à jour n\'a plus, puis a de nouveau, son point (scénario « Dividende exclu »)')]
    public function testRG167ExclusionEtReintegration(): void
    {
        $sanofi = $this->sanofi();
        $this->conserverCoursCw8(['2021-01-05' => '60', '2024-03-01' => '90']);

        $apresExclusion = $this->cliquer($this->afficher($sanofi), 'Exclure : Dividende du 10/05/2022');
        $apresReintegration = $this->cliquer($apresExclusion, 'Réintégrer : Dividende du 10/05/2022');

        self::assertSame(
            [['achat'], ['vente']],
            array_column(self::tableau(self::donnees($apresExclusion)['operations']), 't'),
        );
        self::assertSame(
            [['achat'], ['dividende'], ['vente']],
            array_column(self::tableau(self::donnees($apresReintegration)['operations']), 't'),
        );
    }

    #[TestDox('RG-167 — Ratio de division enregistré : la frise du panneau à jour reflète les nouvelles périodes et la valeur actuelle')]
    public function testRG167RatioEnregistre(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040', '150', '2026-11-28');
        $import = self::nouvelImport();
        $division = F::division($ligne, '2024-06-10', null, $import);
        $this->enregistrer($ligne, [F::achat($ligne, '2023-01-10', '5', '-925.30', $import), $division]);
        $this->conserverCoursCw8(['2023-01-10' => '80', '2026-12-08' => '120']);

        $avant = self::donnees($this->afficher($ligne));
        $crawler = $this->client->request('GET', \sprintf('/ligne/%d/division/%d', $ligne->getId(), $division->getId()));
        $formulaire = $crawler->filter(\sprintf('form[name="ratio_%d"]', $division->getId()))->form();
        $formulaire[\sprintf('ratio_%d[ratio]', $division->getId())] = '10';
        $this->client->submit($formulaire);
        self::assertResponseRedirects('/ligne/'.$ligne->getId());
        $apres = self::donnees($this->client->followRedirect());

        self::assertSame([], $avant['bandes']);
        self::assertNull($avant['valeur']);
        self::assertSame([[self::jour('2023-01-10'), self::jour('2026-12-09')]], $apres['bandes']);
        self::assertNotNull($apres['valeur']);
    }

    // RG-171 — Placement CW8 non tracé

    #[TestDox('RG-171 — Flux antérieur à l\'historique du CW8 : message avec la date du flux, sans courbe ni « CW8 à flux identiques » dans la légende ; le chiffre clé reste sans message pour une performance « — » (RG-104 inchangée) (scénario « Flux antérieur à l\'historique du CW8 »)')]
    public function testRG171FluxAnterieur(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::transfert($ligne, '2009-01-05', '30', '-2400', $import), F::achat($ligne, '2009-02-05', '1', '-80', $import)]);
        $this->conserverCoursCw8(['2009-06-16' => '60', '2026-12-08' => '120']);

        $panneau = $this->afficher($ligne);

        self::assertSame('Cours du CW8 inconnu au 05/01/2009 : le placement CW8 n\'est pas tracé.', $panneau->filter('#frise-cours-inconnu')->text());
        self::assertNull(self::donnees($panneau)['cw8']);
        self::assertSame(['Période de détention', 'Argent net engagé', 'Achat ou transfert entrant'], self::legende($panneau));
        self::assertSame('—', $panneau->filter('#ligne-cw8 .valeur')->text());
        self::assertCount(0, $panneau->filter('#ligne-cw8 .cours-cw8-inconnu'));
    }

    #[TestDox('RG-171 — Courbe tracée : pas de message de cours inconnu')]
    public function testRG171CourbeTracee(): void
    {
        $sanofi = $this->sanofi();
        $this->conserverCoursCw8(['2021-01-05' => '60', '2024-03-01' => '90']);

        $panneau = $this->afficher($sanofi);

        self::assertCount(0, $panneau->filter('#frise-cours-inconnu'));
        self::assertNotNull(self::donnees($panneau)['cw8']);
    }

    // RG-172 — Valeur actuelle

    #[TestDox('RG-172 — Ligne détenue valorisée : le point de valeur actuelle est transmis, avec la valeur CW8 ; ligne soldée : pas de point (scénario « Comparaison au bout de la frise »)')]
    public function testRG172ValeurActuelle(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '700', '2026-12-01');
        $this->enregistrer($ligne, [F::achat($ligne, '2026-01-02', '2', '-1000', self::nouvelImport())]);
        $this->conserverCoursCw8(['2026-01-02' => '500', '2026-12-01' => '760']);
        $sanofi = $this->sanofi();

        self::assertSame(['j' => self::jour('2026-12-01'), 'c' => 140000, 'cw8' => 152000], self::donnees($this->afficher($ligne))['valeur']);
        self::assertNull(self::donnees($this->afficher($sanofi))['valeur']);
    }

    // RG-174 — Sans flux retenu

    #[TestDox('RG-174 — Toutes les opérations exclues : message à la place du graphique, sans toile, sans <noscript> ni légende (scénario « Toutes les opérations exclues »)')]
    public function testRG174ToutesExclues(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::exclue(F::transfert($ligne, '2021-01-05', '30', '-2400', $import)),
            F::exclue(F::dividende($ligne, '2022-05-10', '100.80', $import)),
            F::exclue(F::vente($ligne, '2024-03-01', '30', '2696.50', $import)),
        ]);

        $panneau = $this->afficher($ligne);

        self::assertSame(self::MESSAGE_SANS_FLUX, $panneau->filter('#frise-sans-flux')->text());
        self::assertCount(0, $panneau->filter('#frise canvas'));
        self::assertCount(0, $panneau->filter('#frise noscript'));
        self::assertCount(0, $panneau->filter('#frise-legende'));
        self::assertCount(0, $panneau->filter('#frise-sans-javascript'));
    }

    #[TestDox('RG-174 — Seule une division d\'actions reste non exclue : message, la division n\'est pas tracée')]
    public function testRG174SeuleUneDivision(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::exclue(F::achat($ligne, '2021-01-05', '30', '-2400', $import)), F::division($ligne, '2022-05-10', '2', $import)]);

        $panneau = $this->afficher($ligne);

        self::assertSame(self::MESSAGE_SANS_FLUX, $panneau->filter('#frise-sans-flux')->text());
        self::assertCount(0, $panneau->filter('#frise canvas'));
    }

    // RG-175 — Frise indisponible

    #[TestDox('RG-175 — Sans JavaScript : le <noscript> porte le message, la toile est cachée jusqu\'au dessin ; périodes, flux retenus et opérations importées sont là (scénario « JavaScript désactivé »)')]
    #[DataProvider('modesDAffichage')]
    public function testRG175SansJavaScript(bool $cadre): void
    {
        $sanofi = $this->sanofi();

        $panneau = $this->afficher($sanofi, $cadre);

        self::assertStringContainsString(self::MESSAGE_INDISPONIBLE, $panneau->filter('#frise noscript')->html());
        self::assertSame(self::MESSAGE_INDISPONIBLE, $panneau->filter('#frise-indisponible')->text());
        self::assertSame('', $panneau->filter('#frise-indisponible')->attr('hidden'));
        self::assertSame('', $panneau->filter('#frise .frise-graphique')->attr('hidden'));
        self::assertCount(3, $panneau->filter('#periodes, #flux-retenus, #operations'));
        self::assertCount(3, $panneau->filter('#historique tr.element'));
    }

    // RG-176 — Légende

    #[TestDox('RG-176 — Ligne soldée sans division : légende sans « Valeur actuelle » ni « Division d\'actions » (scénario « Ligne soldée sans division »)')]
    public function testRG176Legende(): void
    {
        $sanofi = $this->sanofi();
        $this->conserverCoursCw8(['2021-01-05' => '60', '2024-03-01' => '90']);

        $panneau = $this->afficher($sanofi);

        self::assertSame(
            ['Période de détention', 'Argent net engagé', 'CW8 à flux identiques', 'Achat ou transfert entrant', 'Vente', 'Dividende ou autre somme'],
            self::legende($panneau),
        );
    }

    // RG-191 à RG-195 — Courbes par période de détention

    #[TestDox('RG-191 / RG-195 — Exclure puis réintégrer le rachat depuis le panneau : la frise à jour n\'a plus, puis a de nouveau, la coupure entre les deux périodes, et son argent net engagé repart de zéro (scénarios « Deux périodes de détention », « Rachat après une vente totale »)')]
    public function testRG191ExclusionEtReintegrationDuRachat(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::achat($ligne, '2021-01-05', '10', '-1000', $import),
            F::vente($ligne, '2024-03-01', '10', '1500', $import),
            F::achat($ligne, '2026-06-01', '2.5', '-1250', $import),
        ]);
        $this->conserverCoursCw8(['2021-01-05' => '100', '2024-03-01' => '110', '2026-06-01' => '500']);

        $avant = self::donnees($this->afficher($ligne));
        $apresExclusion = $this->cliquer($this->afficher($ligne), 'Exclure : Achat du 01/06/2026');
        $apresReintegration = $this->cliquer($apresExclusion, 'Réintégrer : Achat du 01/06/2026');

        self::assertSame(
            [[self::jour('2021-01-05'), 100000], [self::jour('2024-03-01'), 100000], [self::jour('2024-03-02'), null], [self::jour('2026-06-01'), 125000], [self::jour('2026-12-09'), 125000]],
            $avant['escalier'],
        );
        self::assertSame([[self::jour('2021-01-05'), 100000], [self::jour('2024-03-01'), 100000]], self::donnees($apresExclusion)['escalier']);
        self::assertSame($avant['escalier'], self::donnees($apresReintegration)['escalier']);
        self::assertSame([[self::jour('2021-01-05'), self::jour('2024-03-01')], [self::jour('2026-06-01'), self::jour('2026-12-09')]], $avant['bandes']);
    }

    #[TestDox('RG-194 — Achats tous exclus, dividende retenu : le message « Aucune période de détention : les courbes ne sont pas tracées. » sous la frise, sans autre message de courbe, légende réduite au dividende (scénario « Achats tous exclus »)')]
    public function testRG194AchatsTousExclus(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::exclue(F::transfert($ligne, '2021-01-05', '30', '-2400', $import)),
            F::dividende($ligne, '2022-05-10', '100.80', $import),
            F::exclue(F::vente($ligne, '2024-03-01', '30', '2696.50', $import)),
        ]);
        $this->conserverCoursCw8(['2021-01-05' => '60', '2024-03-01' => '90']);

        $panneau = $this->afficher($ligne);
        $donnees = self::donnees($panneau);

        self::assertSame('Aucune période de détention : les courbes ne sont pas tracées.', $panneau->filter('#frise-sans-periode')->text());
        self::assertCount(0, $panneau->filter('#frise-cours-inconnu, #frise-valeur-ligne-absente, #frise-division-non-suivie, #frise-sans-flux'));
        self::assertSame(['Dividende ou autre somme'], self::legende($panneau));
        self::assertSame([], $donnees['escalier']);
        self::assertNull($donnees['cw8']);
        self::assertNull($donnees['ligne']);
        self::assertSame([], $donnees['bandes']);
        self::assertCount(1, self::tableau($donnees['operations']));
    }

    #[TestDox('RG-194 — Ligne avec une période de détention : pas de message « Aucune période de détention »')]
    public function testRG194AbsentAvecUnePeriode(): void
    {
        $sanofi = $this->sanofi();
        $this->conserverCoursCw8(['2021-01-05' => '60', '2024-03-01' => '90']);

        self::assertCount(0, $this->afficher($sanofi)->filter('#frise-sans-periode'));
    }

    #[TestDox('RG-195 / RG-191 — Ligne à deux périodes (achat -1 000 €, vente totale 1 200 €, rachat -1 250 €) : le chiffre clé « CW8 à flux identiques » est calculé sur le placement de tous les flux, pas sur le bout de la courbe de la frise qui repart de 1 250 € ; les autres chiffres clés sont ceux de tous les flux')]
    public function testRG195ChiffresClesInchanges(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578', '520', '2026-12-01');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::achat($ligne, '2021-01-05', '10', '-1000', $import),
            F::vente($ligne, '2024-03-01', '10', '1200', $import),
            F::achat($ligne, '2026-06-01', '2.5', '-1250', $import),
        ]);
        $this->conserverCoursCw8(['2021-01-05' => '100', '2024-03-01' => '110', '2026-06-01' => '500', '2026-12-01' => '520']);
        $format = new FormatExtension();
        // CW8 à flux identiques, sur tous les flux : 10 - 1200/110 + 1250/500 parts valant 520 € au 01/12/2026, soit 827,27 € ; la performance de la ligne
        // se termine sur sa propre valeur actuelle (2,5 × 520 = 1 300 €), montant que la courbe CW8 de la frise atteint aussi à la fin de la seconde période.
        $flux = [
            new Flux(new \DateTimeImmutable('2021-01-05'), F::nombre('-1000')),
            new Flux(new \DateTimeImmutable('2024-03-01'), F::nombre('1200')),
            new Flux(new \DateTimeImmutable('2026-06-01'), F::nombre('-1250')),
        ];
        $tousLesFlux = Xirr::calculer([...$flux, new Flux(new \DateTimeImmutable('2026-12-01'), F::nombre('827.272727272727'))]);
        $performanceDeLaLigne = Xirr::calculer([...$flux, new Flux(new \DateTimeImmutable('2026-12-01'), F::nombre('1300'))]);

        $panneau = $this->afficher($ligne);

        self::assertNotSame($format->pourcentage($tousLesFlux), $format->pourcentage($performanceDeLaLigne));
        self::assertSame($format->pourcentage($tousLesFlux), $panneau->filter('#ligne-cw8 .valeur')->text());
        // Valeur actuelle 2,5 × 520 = 1 300 € : performance de la ligne sur tous les flux, gain (1 300 + 1 200 - 2 250), écart au CW8 en points.
        self::assertSame($format->pourcentage($performanceDeLaLigne), $panneau->filter('#ligne-performance .valeur')->text());
        self::assertSame($format->gain(F::nombre('250')), $panneau->filter('#ligne-gain .valeur')->text());
        self::assertSame('Écart : '.$format->ecart(($performanceDeLaLigne - $tousLesFlux) * 100).' pts', $panneau->filter('#ligne-cw8 .ecart')->text());
        self::assertSame(130000, array_last(self::tableau(self::tableau(self::donnees($panneau)['cw8'])['c'])));
        self::assertSame('Total investi : '.$format->montant(F::nombre('2250')), $panneau->filter('#ligne-rendement .total-investi')->text());
        self::assertSame($format->montant(F::nombre('1200')), $panneau->filter('#ligne-percu .valeur')->text());
        self::assertSame($format->montant(F::nombre('1250')), $panneau->filter('#ligne-capital .valeur')->text());
    }

    #[TestDox('RG-171 / RG-191 — Dividende sans cours du CW8 avant le premier achat : le chiffre clé « CW8 à flux identiques » affiche « — » et « Cours du CW8 inconnu au 01/06/2024 », alors que la courbe CW8 est tracée sans message sur la frise (le flux est hors de toute période)')]
    public function testRG171ChiffreCleSansCoursCourbeTracee(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578', '120', '2026-12-01');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::dividende($ligne, '2024-06-01', '5', $import),
            F::achat($ligne, '2025-01-02', '10', '-1000', $import),
        ]);
        $this->conserverCoursCw8(['2025-01-02' => '100', '2026-12-01' => '130']);

        $panneau = $this->afficher($ligne);

        self::assertSame('—', $panneau->filter('#ligne-cw8 .valeur')->text());
        self::assertSame('Cours du CW8 inconnu au 01/06/2024', $panneau->filter('#ligne-cw8 .cours-cw8-inconnu')->text());
        self::assertNotNull(self::donnees($panneau)['cw8']);
        self::assertCount(0, $panneau->filter('#frise-cours-inconnu'));
    }

    private function sanofi(): Ligne
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::transfert($ligne, '2021-01-05', '30', '-2400.00', $import),
            F::dividende($ligne, '2022-05-10', '100.80', $import),
            F::vente($ligne, '2024-03-01', '30', '2696.50', $import),
        ]);

        return $ligne;
    }

    /**
     * Cadre « panneau » servi seul à l'ouverture, ou page de la ligne entière (rechargement, page de secours, RG-81, RG-82).
     */
    private function afficher(Ligne $ligne, bool $cadre = true): Crawler
    {
        $crawler = $this->client->request('GET', '/ligne/'.$ligne->getId(), server: $cadre ? ['HTTP_TURBO_FRAME' => 'panneau'] : []);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    private function cliquer(Crawler $panneau, string $nomAccessible): Crawler
    {
        $bouton = $panneau->filter(\sprintf('button[aria-label="%s"]', $nomAccessible));
        self::assertCount(1, $bouton, $nomAccessible);
        $this->client->submit($bouton->form());
        self::assertResponseRedirects();

        return $this->client->followRedirect();
    }

    /**
     * @return array<string, mixed>
     */
    private static function donnees(Crawler $panneau): array
    {
        $donnees = json_decode($panneau->filter('#frise [data-controller="frise"]')->attr('data-frise-donnees-value') ?? '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);
        $parCle = [];
        foreach ($donnees as $cle => $valeur) {
            $parCle[(string) $cle] = $valeur;
        }

        return $parCle;
    }

    /**
     * @return array<mixed>
     */
    private static function tableau(mixed $valeur): array
    {
        self::assertIsArray($valeur);

        return $valeur;
    }

    /**
     * @return list<string>
     */
    private static function legende(Crawler $panneau): array
    {
        return $panneau->filter('#frise-legende li')->each(static fn (Crawler $li): string => $li->text());
    }

    private static function jour(string $date): int
    {
        return intdiv(new \DateTimeImmutable($date.' UTC')->getTimestamp(), 86400);
    }
}
