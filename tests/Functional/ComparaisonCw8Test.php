<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Comparaison au CW8 à flux identiques : chiffre clé du panneau d'une ligne (RG-102 à RG-104) et de la liste (RG-105, RG-108).
 */
final class ComparaisonCw8Test extends TestFonctionnel
{
    private const string LVMH = 'FR0000121014';
    private const string SANOFI = 'FR0000120578';

    // RG-102, RG-103 — Panneau d'une ligne

    #[TestDox('RG-102 / RG-103 — Ligne détenue (scénario) : CW8 à 10,00 %, écart de la ligne à 20,00 % : « Écart : +10,0 pts » en vert')]
    public function testRG102RG103LigneDetenue(): void
    {
        $ligne = $this->lvmh('120');
        $this->conserverCoursCw8(['2025-01-01' => '100', '2026-01-01' => '110']);

        $panneau = $this->panneau($ligne);

        self::assertSame('10,00 % Écart : +10,0 pts', self::tuile($panneau));
        self::assertSame(['valeur', 'positif'], self::classes($panneau, '#ligne-cw8 .valeur'));
        self::assertSame(['sous-ligne', 'ecart', 'positif'], self::classes($panneau, '#ligne-cw8 .sous-ligne'));
    }

    #[TestDox('RG-102 / RG-103 — Ligne soldée plus rentable que le CW8 (scénario) : « 10,00 % » et écart signé')]
    public function testRG102LigneSoldee(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000', $import), F::vente($ligne, '2026-01-01', '10', '1500', $import)]);
        $this->conserverCoursCw8(['2025-01-01' => '100', '2026-01-01' => '110']);

        // La ligne gagne 50 % : écart de 40 points.
        self::assertSame('10,00 % Écart : +40,0 pts', self::tuile($this->panneau($ligne)));
    }

    /**
     * @param non-empty-string $attendu
     * @param list<string>     $classes
     */
    #[TestDox('RG-103 — Écart négatif : « Écart : -5,0 pts » en rouge ; écart nul : « Écart : 0,0 pts » sans couleur')]
    #[DataProvider('ecarts')]
    public function testRG103EcartNegatifOuNul(string $coursDeLaLigne, string $attendu, array $classes): void
    {
        $ligne = $this->lvmh($coursDeLaLigne);
        $this->conserverCoursCw8(['2025-01-01' => '100', '2026-01-01' => '110']);

        $panneau = $this->panneau($ligne);

        self::assertSame($attendu, self::tuile($panneau));
        self::assertSame($classes, self::classes($panneau, '#ligne-cw8 .sous-ligne'));
    }

    /**
     * @return iterable<string, array{string, string, list<string>}>
     */
    public static function ecarts(): iterable
    {
        yield 'RG-103 — ligne moins performante' => ['105', '10,00 % Écart : -5,0 pts', ['sous-ligne', 'ecart', 'negatif']];
        yield 'RG-103 — écart nul' => ['110', '10,00 % Écart : 0,0 pts', ['sous-ligne', 'ecart']];
    }

    /**
     * @param non-empty-string $attendu
     * @param list<string>     $classes
     */
    #[TestDox('RG-102 — Performance CW8 négative : en rouge ; arrondie à 0,00 % : ni signe ni couleur (RG-62)')]
    #[DataProvider('performancesCw8')]
    public function testRG102Couleurs(string $coursFinal, string $attendu, array $classes): void
    {
        $ligne = $this->lvmh('120');
        $this->conserverCoursCw8(['2025-01-01' => '100', '2026-01-01' => $coursFinal]);

        $panneau = $this->panneau($ligne);

        self::assertStringStartsWith($attendu, self::tuile($panneau));
        self::assertSame($classes, self::classes($panneau, '#ligne-cw8 .valeur'));
    }

    /**
     * @return iterable<string, array{string, string, list<string>}>
     */
    public static function performancesCw8(): iterable
    {
        yield 'RG-102 — négative' => ['90', '-10,00 %', ['valeur', 'negatif']];
        yield 'RG-102 — arrondie à 0,00 %' => ['100.0004', '0,00 %', ['valeur']];
    }

    // RG-104 — Comparaison non calculable

    #[TestDox('RG-104 — Aucun cours du CW8 conservé (avant la première actualisation) : « — » et « Cours du CW8 inconnu au <date du plus ancien flux retenu> », sans écart')]
    public function testRG104AucunCoursConserve(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH, '120', '2026-01-01');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2025-06-01', '5', '-500', $import), F::achat($ligne, '2025-01-01', '5', '-500', $import)]);

        $panneau = $this->panneau($ligne);

        self::assertSame('— Cours du CW8 inconnu au 01/01/2025', self::tuile($panneau));
        self::assertCount(0, $panneau->filter('#ligne-cw8 .ecart'));
    }

    #[TestDox('RG-104 — Flux le 05/01/2009 avant le premier cours conservé du 16/06/2009 : « — » et « Cours du CW8 inconnu au 05/01/2009 » (scénario)')]
    public function testRG104FluxAvantLHistorique(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::transfert($ligne, '2009-01-05', '10', '-500', $import), F::vente($ligne, '2026-01-01', '10', '900', $import)]);
        $this->conserverCoursCw8(['2009-06-16' => '30', '2026-01-01' => '110']);

        $panneau = $this->panneau($ligne);

        self::assertSame('— Cours du CW8 inconnu au 05/01/2009', self::tuile($panneau));
        self::assertCount(0, $panneau->filter('#ligne-cw8 .ecart'));
    }

    #[TestDox('RG-104 — Ligne détenue jamais valorisée (scénario), division sans ratio, ligne entièrement exclue : « — », sans écart ni sous-ligne, même avec des cours du CW8')]
    #[DataProvider('lignesSansPerformance')]
    public function testRG104PerformanceDeLaLigneAbsente(string $cas): void
    {
        $this->conserverCoursCw8(['2020-01-01' => '100', '2026-01-01' => '110']);
        $ligne = match ($cas) {
            'sans valeur actuelle' => $this->avecOperations(F::ligne('Sans cours', 'FR0000000011'), static fn (Ligne $l): array => [F::achat($l, '2025-01-01', '10', '-1000', self::nouvelImport())]),
            'division sans ratio' => $this->avecOperations(F::ligne('Division', 'FR0000000013', '120', '2026-01-01'), static fn (Ligne $l): array => [F::achat($l, '2025-01-01', '10', '-1000', self::nouvelImport()), F::division($l, '2025-06-01', null, self::nouvelImport())]),
            'entièrement exclue' => $this->avecOperations(F::ligne('Exclue', 'FR0000000014'), static fn (Ligne $l): array => [F::exclue(F::achat($l, '2025-01-01', '10', '-1000', self::nouvelImport())), F::exclue(F::vente($l, '2026-01-01', '10', '1100', self::nouvelImport()))]),
            default => throw new \LogicException($cas),
        };

        $panneau = $this->panneau($ligne);

        self::assertSame('—', self::tuile($panneau));
        self::assertCount(0, $panneau->filter('#ligne-cw8 .sous-ligne'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function lignesSansPerformance(): iterable
    {
        yield 'ligne détenue sans valeur actuelle' => ['sans valeur actuelle'];
        yield 'division sans ratio' => ['division sans ratio'];
        yield 'ligne entièrement exclue' => ['entièrement exclue'];
    }

    #[TestDox('RG-104 — Calcul CW8 sans solution : « — », sans écart ni sous-ligne')]
    public function testRG104SansSolution(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH, '120', '2026-01-01');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000', $import), F::dividende($ligne, '2025-07-01', '60', $import)]);
        $this->conserverCoursCw8(['2025-01-01' => '100', '2025-07-01' => '0.01', '2026-01-01' => '100']);

        $panneau = $this->panneau($ligne);

        self::assertNotSame('—', $panneau->filter('#ligne-performance .valeur')->text());
        self::assertSame('—', self::tuile($panneau));
        self::assertCount(0, $panneau->filter('#ligne-cw8 .sous-ligne'));
    }

    // RG-105, RG-108 — Liste des lignes

    #[TestDox('RG-105 — Portefeuille moins performant que le CW8 (scénario) : « 8,00 % » suivi de « Écart : -2,0 pts » en rouge')]
    public function testRG105PortefeuilleMoinsPerformant(): void
    {
        $this->lvmh('106');
        $this->conserverCoursCw8(['2025-01-01' => '100', '2026-01-01' => '108']);

        $liste = $this->client->request('GET', '/');

        self::assertSame('Performance annualisée 6,00 %', $liste->filter('#chiffre-performance')->text());
        self::assertSame('CW8 à flux identiques 8,00 % Écart : -2,0 pts', $liste->filter('#chiffre-cw8')->text());
        self::assertSame(['sous-ligne', 'ecart', 'negatif'], self::classes($liste, '#chiffre-cw8 .sous-ligne'));
    }

    #[TestDox('RG-76 / RG-105 — Recherche en cours : le chiffre clé « CW8 à flux identiques » est inchangé')]
    public function testRG76RG105RechercheSansEffet(): void
    {
        $this->lvmh('106');
        $sanofi = F::ligne('Sanofi', self::SANOFI);
        $this->enregistrer($sanofi, [F::achat($sanofi, '2025-02-01', '10', '-1000', self::nouvelImport()), F::vente($sanofi, '2025-09-01', '10', '1100', self::nouvelImport())]);
        $this->conserverCoursCw8(['2025-01-01' => '100', '2025-02-01' => '101', '2025-09-01' => '105', '2026-01-01' => '108']);

        $sans = $this->client->request('GET', '/')->filter('#chiffre-cw8')->text();
        $avec = $this->client->request('GET', '/', ['q' => 'sanofi'])->filter('#chiffre-cw8')->text();

        self::assertStringStartsNotWith('CW8 à flux identiques —', $sans);
        self::assertSame($sans, $avec);
    }

    #[TestDox('RG-105 — Aucune ligne : pas de chiffre clé, message de RG-08')]
    public function testRG105AucuneLigne(): void
    {
        $liste = $this->client->request('GET', '/');

        self::assertCount(0, $liste->filter('#chiffre-cw8'));
        self::assertSame('Aucune ligne. Importez un export de votre courtier.', $liste->filter('#aucune-ligne')->text());
    }

    #[TestDox('RG-108 — Flux retenu d\'une seule ligne sans cours du CW8 : « — » et « Cours du CW8 inconnu au <date du plus ancien flux sans cours> », sans écart')]
    public function testRG108CoursManquantPourUneLigne(): void
    {
        $this->lvmh('106');
        $sanofi = F::ligne('Sanofi', self::SANOFI);
        $this->enregistrer($sanofi, [F::achat($sanofi, '2008-05-02', '10', '-1000', self::nouvelImport()), F::vente($sanofi, '2025-09-01', '10', '1100', self::nouvelImport())]);
        $this->conserverCoursCw8(['2009-06-16' => '30', '2025-01-01' => '100', '2025-09-01' => '105', '2026-01-01' => '108']);

        $liste = $this->client->request('GET', '/');

        self::assertSame('CW8 à flux identiques — Cours du CW8 inconnu au 02/05/2008', $liste->filter('#chiffre-cw8')->text());
        self::assertCount(0, $liste->filter('#chiffre-cw8 .ecart'));
    }

    #[TestDox('RG-108 — Une ligne détenue sans valeur actuelle (scénario) : « Performance annualisée » « — », donc « CW8 à flux identiques » « — » sans écart')]
    public function testRG108UneLigneNonValorisee(): void
    {
        $this->lvmh('106');
        $this->avecOperations(F::ligne('Sans cours', 'FR0000000011'), static fn (Ligne $l): array => [F::achat($l, '2025-01-01', '10', '-1000', self::nouvelImport())]);
        $this->conserverCoursCw8(['2025-01-01' => '100', '2026-01-01' => '108']);

        $liste = $this->client->request('GET', '/');

        self::assertSame('Performance annualisée —', $liste->filter('#chiffre-performance')->text());
        self::assertSame('CW8 à flux identiques —', $liste->filter('#chiffre-cw8')->text());
    }

    #[TestDox('RG-108 — Ligne Sanofi entièrement exclue (scénario) : chiffre clé calculé sans elle, avec son écart ; le panneau de Sanofi affiche « — »')]
    public function testRG108LigneEntierementExclue(): void
    {
        $this->lvmh('106');
        $sanofi = $this->avecOperations(F::ligne('Sanofi', self::SANOFI), static fn (Ligne $l): array => [F::exclue(F::achat($l, '2025-02-01', '10', '-1000', self::nouvelImport())), F::exclue(F::vente($l, '2025-09-01', '10', '1100', self::nouvelImport()))]);
        $this->conserverCoursCw8(['2025-01-01' => '100', '2026-01-01' => '108']);

        $liste = $this->client->request('GET', '/');

        self::assertSame('CW8 à flux identiques 8,00 % Écart : -2,0 pts', $liste->filter('#chiffre-cw8')->text());
        self::assertSame('—', self::tuile($this->panneau($sanofi)));
    }

    #[TestDox('RG-108 — Ligne sans performance propre (dividende seul) mais flux du portefeuille calculables : chiffre clé calculé avec ses flux')]
    public function testRG108LigneSansPerformancePropre(): void
    {
        $this->lvmh('106');
        $this->conserverCoursCw8(['2025-01-01' => '100', '2025-04-01' => '105', '2026-01-01' => '108']);
        $sans = $this->client->request('GET', '/')->filter('#chiffre-cw8')->text();

        $this->avecOperations(F::ligne('Dividende seul', 'FR0000000015'), static fn (Ligne $l): array => [F::dividende($l, '2025-04-01', '60', self::nouvelImport())]);
        $avec = $this->client->request('GET', '/')->filter('#chiffre-cw8')->text();

        self::assertNotSame($sans, $avec);
        self::assertStringStartsNotWith('CW8 à flux identiques —', $avec);
    }

    #[TestDox('RG-108 — Placement CW8 du portefeuille sans solution : « — », sans écart ni sous-ligne')]
    public function testRG108SansSolution(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH, '120', '2026-01-01');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000', $import), F::dividende($ligne, '2025-07-01', '60', $import)]);
        $this->conserverCoursCw8(['2025-01-01' => '100', '2025-07-01' => '0.01', '2026-01-01' => '100']);

        $liste = $this->client->request('GET', '/');

        self::assertNotSame('Performance annualisée —', $liste->filter('#chiffre-performance')->text());
        self::assertSame('CW8 à flux identiques —', $liste->filter('#chiffre-cw8')->text());
    }

    /**
     * Ligne LVMH : achat de 10 actions pour 1 000 € le 01/01/2025, valeur actuelle au 01/01/2026 au cours donné (10 actions).
     */
    private function lvmh(string $cours): Ligne
    {
        return $this->avecOperations(F::ligne('LVMH', self::LVMH, $cours, '2026-01-01'), static fn (Ligne $l): array => [F::achat($l, '2025-01-01', '10', '-1000', self::nouvelImport())]);
    }

    /**
     * @param \Closure(Ligne): list<\App\Entity\Operation> $operations
     */
    private function avecOperations(Ligne $ligne, \Closure $operations): Ligne
    {
        return $this->enregistrer($ligne, $operations($ligne));
    }

    private function panneau(Ligne $ligne): Crawler
    {
        $crawler = $this->client->request('GET', '/ligne/'.$ligne->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    /**
     * Texte de la tuile « CW8 à flux identiques » du panneau : valeur, puis sous-ligne.
     */
    private static function tuile(Crawler $panneau): string
    {
        return implode(' ', $panneau->filter('#ligne-cw8 dd')->each(static fn (Crawler $dd): string => $dd->text()));
    }

    /**
     * @return list<string>
     */
    private static function classes(Crawler $crawler, string $selecteur): array
    {
        return array_values(array_filter(explode(' ', $crawler->filter($selecteur)->attr('class') ?? '')));
    }
}
