<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Form\PageExpiree;
use App\Form\RatioDivisionType;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use App\Tests\Support\JeuDEssai as Jeu;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DomCrawler\Crawler;

final class PanneauLigneTest extends TestFonctionnel
{
    #[TestDox('RG-14 — Historique de Sanofi : transfert du 05/01/2021, dividende du 10/05/2022, vente du 01/03/2024')]
    public function testRG14HistoriqueLigneSoldee(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $import = self::nouvelImport();
        // Enregistrées dans le désordre : l'historique est trié par date.
        $this->enregistrer($ligne, [
            F::vente($ligne, '2024-03-01', '30', '2696.50', $import),
            F::transfert($ligne, '2021-01-05', '30', '-2400.00', $import),
            F::dividende($ligne, '2022-05-10', '100.80', $import),
        ]);

        $elements = self::elements($this->historique($ligne));

        self::assertSame([
            ['05/01/2021', 'Transfert entrant', '30', '10,00 EUR', '-2 400,00 €'],
            ['10/05/2022', 'Dividende', '', '', '100,80 €'],
            ['01/03/2024', 'Vente', '-30', '10,00 EUR', '2 696,50 €'],
        ], $elements);
    }

    #[TestDox('RG-14 — À date égale, ordre du fichier')]
    public function testRG14DateEgaleOrdreDuFichier(): void
    {
        $ligne = F::ligne();
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::achat($ligne, '2025-03-03', '10', '-1000', $import),
            F::vente($ligne, '2025-03-03', '4', '420', $import),
            F::achat($ligne, '2025-01-01', '1', '-90', $import),
        ]);

        self::assertSame(['Achat', 'Achat', 'Vente'], array_column(self::elements($this->historique($ligne)), 1));
    }

    #[TestDox('RG-14 — Ligne détenue valorisée : pas de ligne « Valeur actuelle » dans les opérations importées (scénario)')]
    public function testRG14PasDeValeurActuelleDansLesOperations(): void
    {
        $ligne = F::ligne(coursEur: '120', coursDate: '2026-11-30');
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '2', '-200', self::nouvelImport())]);

        $crawler = $this->historique($ligne);

        self::assertNotContains('Valeur actuelle', array_column(self::elements($crawler), 1));
        self::assertSame(['01/01/2025'], array_column(self::elements($crawler), 0));
    }

    #[TestDox('RG-14 — Ligne détenue sans valeur actuelle (aucun cours, ou division sans ratio) : pas de ligne « Valeur actuelle » dans les opérations importées')]
    public function testRG14SansValeurActuelle(): void
    {
        $sansCours = F::ligne('Sans cours', 'FR0000000011');
        $this->enregistrer($sansCours, [F::achat($sansCours, '2025-01-01', '2', '-200', self::nouvelImport())]);
        [$divisionSansRatio] = $this->nvidia(null);

        foreach ([$sansCours, $divisionSansRatio] as $ligne) {
            self::assertNotContains('Valeur actuelle', array_column(self::elements($this->historique($ligne)), 1));
        }
    }

    #[TestDox('RG-25 — Montants colorés comme les flux retenus ; division sans montant, donc sans couleur')]
    public function testRG25CouleursDesMontants(): void
    {
        [$ligne] = $this->nvidia('10');

        $classes = $this->historique($ligne)->filter('#historique tr.element td.montant')->each(static fn (Crawler $td): string => trim($td->attr('class') ?? ''));

        self::assertSame(['montant nombre negatif', 'montant nombre'], $classes);
    }

    #[TestDox('RG-25 — Vente de 30 actions : quantité « -30 » ; achat et transfert entrant : quantité positive')]
    public function testRG25QuantitesSignees(): void
    {
        $ligne = F::ligne();
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::transfert($ligne, '2021-01-05', '20', '-1600', $import),
            F::achat($ligne, '2022-01-05', '10', '-900', $import),
            F::vente($ligne, '2024-03-01', '30', '2700', $import),
        ]);

        self::assertSame(['20', '10', '-30'], array_column(self::elements($this->historique($ligne)), 2));
    }

    #[TestDox('RG-25 — Division renseignée (ratio 10) : « Division d\'actions (ratio 10) », sans quantité, cours ni montant')]
    public function testRG25DivisionRenseignee(): void
    {
        [$ligne] = $this->nvidia('10');

        $division = self::elements($this->historique($ligne))[1];

        self::assertSame(['10/06/2024', 'Division d\'actions (ratio 10)', '', '', ''], $division);
    }

    #[TestDox('RG-25 — Division sans ratio et ratio décimal')]
    #[DataProvider('libellesDivision')]
    public function testRG25LibellesDivision(?string $ratio, string $libelle): void
    {
        [$ligne] = $this->nvidia($ratio);

        self::assertSame($libelle, self::elements($this->historique($ligne))[1][1]);
    }

    /**
     * @return iterable<string, array{?string, string}>
     */
    public static function libellesDivision(): iterable
    {
        yield 'RG-25 — division sans ratio' => [null, 'Division d\'actions (ratio à renseigner)'];
        yield 'RG-25 — ratio décimal avec la virgule' => ['0.5', 'Division d\'actions (ratio 0,5)'];
    }

    #[TestDox('RG-25 — Libellés « Achat », « Vente », « Dividende » ; dividende sans quantité ni cours')]
    public function testRG25Libelles(): void
    {
        $ligne = F::ligne();
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::achat($ligne, '2024-01-01', '2', '-200', $import),
            F::dividende($ligne, '2024-05-01', '3.10', $import),
            F::vente($ligne, '2024-06-01', '2', '230', $import),
        ]);

        self::assertSame([
            ['01/01/2024', 'Achat', '2', '10,00 EUR', '-200,00 €'],
            ['01/05/2024', 'Dividende', '', '', '3,10 €'],
            ['01/06/2024', 'Vente', '-2', '10,00 EUR', '230,00 €'],
        ], self::elements($this->historique($ligne)));
    }

    #[TestDox('RG-24 — Ratio de regroupement 0,5 : « Ratio de division enregistré. », quantité avant la division × 0,5')]
    public function testRG24RatioDeRegroupement(): void
    {
        [$ligne, $division] = $this->nvidia(null, quantite: '6');

        $crawler = $this->saisirRatio($ligne, $division, '0,5');

        self::assertSame(['Ratio de division enregistré.'], self::messages($crawler));
        self::assertStringContainsString('Quantité détenue : 3', $crawler->filter('#resume')->text());
        self::assertSame('0.500000', $this->rafraichir($division)->ratioDivision()?->value);
    }

    #[TestDox('RG-24 — Ratio nul : « Le ratio doit être un nombre strictement positif. », ratio précédent conservé')]
    public function testRG24RatioNul(): void
    {
        [$ligne, $division] = $this->nvidia('10');

        $this->saisirRatio($ligne, $division, '0', suivreRedirection: false);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.formulaire-ratio', RatioDivisionType::RATIO_INVALIDE);
        self::assertSame('10.000000', $this->rafraichir($division)->ratioDivision()?->value);
    }

    #[TestDox('RG-24 — Ratio « abc » ou négatif : message d\'erreur, ratio précédent conservé')]
    #[DataProvider('ratiosInvalides')]
    public function testRG24RatioInvalide(string $saisie): void
    {
        [$ligne, $division] = $this->nvidia('10');

        $this->saisirRatio($ligne, $division, $saisie, suivreRedirection: false);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.formulaire-ratio', RatioDivisionType::RATIO_INVALIDE);
        self::assertSame('10.000000', $this->rafraichir($division)->ratioDivision()?->value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function ratiosInvalides(): iterable
    {
        yield 'RG-24 — « abc »' => ['abc'];
        yield 'RG-24 — négatif' => ['-2'];
    }

    #[TestDox('RG-24 — Ratio décimal saisi avec une virgule ou un point : accepté')]
    #[DataProvider('ratiosDecimaux')]
    public function testRG24RatioDecimal(string $saisie): void
    {
        [$ligne, $division] = $this->nvidia(null, quantite: '6');

        $crawler = $this->saisirRatio($ligne, $division, $saisie);

        self::assertSame(['Ratio de division enregistré.'], self::messages($crawler));
        self::assertSame('1.500000', $this->rafraichir($division)->ratioDivision()?->value);
        self::assertStringContainsString('Quantité détenue : 9', $crawler->filter('#resume')->text());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function ratiosDecimaux(): iterable
    {
        yield 'RG-24 — virgule' => ['1,5'];
        yield 'RG-24 — point' => ['1.5'];
    }

    #[TestDox('RG-24 — Ratio égal à 1 : accepté, quantité inchangée')]
    public function testRG24RatioUn(): void
    {
        [$ligne, $division] = $this->nvidia(null);

        $crawler = $this->saisirRatio($ligne, $division, '1');

        self::assertSame(['Ratio de division enregistré.'], self::messages($crawler));
        self::assertStringContainsString('Quantité détenue : 5', $crawler->filter('#resume')->text());
    }

    #[TestDox('RG-24 — Champ vidé puis « Enregistrer » : ratio effacé, « (division à renseigner) » et « — »')]
    public function testRG24RatioEfface(): void
    {
        [$ligne, $division] = $this->nvidia('10');

        $this->saisirRatio($ligne, $division, '');
        $liste = $this->client->request('GET', '/');

        self::assertNull($this->rafraichir($division)->ratioDivision());
        self::assertSame('5 actions (division à renseigner)', self::cellule($liste, 'US67066G1040', 'statut'));
        self::assertSame('—', self::cellule($liste, 'US67066G1040', 'performance'));
    }

    #[TestDox('RG-24 — Ratio modifié : quantité, valeur actuelle et performances recalculées à l\'affichage suivant')]
    public function testRG24RatioModifie(): void
    {
        [$ligne, $division] = $this->nvidia('10');
        $avant = $this->client->request('GET', '/');
        self::assertSame('50 actions', self::cellule($avant, 'US67066G1040', 'statut'));
        $performanceAvant = self::cellule($avant, 'US67066G1040', 'performance');

        $this->saisirRatio($ligne, $division, '20');
        $apres = $this->client->request('GET', '/');

        self::assertSame('100 actions', self::cellule($apres, 'US67066G1040', 'statut'));
        self::assertSame('15 000,00 €', self::cellule($apres, 'US67066G1040', 'valeur-actuelle'));
        self::assertNotSame($performanceAvant, self::cellule($apres, 'US67066G1040', 'performance'));
        self::assertNotSame($performanceAvant, $apres->filter('#chiffre-performance dd')->first()->text());
    }

    #[TestDox('RG-24 — Formulaire du ratio : champ « Nombre d\'actions obtenues pour 1 action » et bouton « Enregistrer »')]
    public function testRG24Formulaire(): void
    {
        [$ligne, $division] = $this->nvidia('10');

        $crawler = $this->boiteRatio($ligne, $division);

        self::assertSame('Nombre d\'actions obtenues pour 1 action', $crawler->filter('.formulaire-ratio label')->text());
        self::assertSame('10', $crawler->filter('.formulaire-ratio input[type=text]')->attr('value'));
        self::assertCount(1, $crawler->selectButton('Enregistrer'));
    }

    #[TestDox('RG-24 — Ratio qui vaut 0 une fois arrondi à 6 décimales (0,0000001) : refusé, ratio précédent conservé')]
    public function testRG24RatioArrondiAZero(): void
    {
        [$ligne, $division] = $this->nvidia('10');

        $this->saisirRatio($ligne, $division, '0,0000001', suivreRedirection: false);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.formulaire-ratio', RatioDivisionType::RATIO_INVALIDE);
        self::assertSame('10.000000', $this->rafraichir($division)->ratioDivision()?->value);
    }

    #[TestDox('RG-24 — Ratio de 0,000001 accepté ; ratio à plus de 6 décimales arrondi (1,23456789 → 1,234568)')]
    public function testRG24RatioSixDecimales(): void
    {
        [$ligne, $division] = $this->nvidia(null);

        $this->saisirRatio($ligne, $division, '0,000001');
        $minimal = $this->rafraichir($division)->ratioDivision();

        $crawler = $this->saisirRatio($ligne, $division, '1,23456789');
        $arrondi = $this->rafraichir($division)->ratioDivision();

        self::assertSame('0.000001', $minimal?->value);
        self::assertSame('1.234568', $arrondi?->value);
        self::assertSame('Division d\'actions (ratio 1,234568)', self::elements($crawler)[1][1]);
    }

    #[TestDox('RG-24 — Formulaire du ratio envoyé après expiration de la session : ratio inchangé, « La page a expiré… »')]
    public function testRG24PageExpiree(): void
    {
        [$ligne, $division] = $this->nvidia('10');
        $this->expirerLaPage();

        $this->saisirRatio($ligne, $division, '20', suivreRedirection: false);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.formulaire-ratio', PageExpiree::MESSAGE);
        self::assertSame('10.000000', $this->rafraichir($division)->ratioDivision()?->value);
    }

    #[TestDox('RG-28 — En-tête d\'une ligne soldée : « Sanofi », « FR0000120578 · FIC:xpar », « Soldée · Quantité détenue : 0 » (scénario)')]
    public function testRG28EnTeteLigneSoldee(): void
    {
        $ligne = $this->sanofi();

        $panneau = $this->historique($ligne);

        self::assertSame('Sanofi', $panneau->filter('#panneau-titre')->text());
        self::assertSame('FR0000120578 · FIC:xpar', $panneau->filter('.identifiants')->text());
        self::assertSame('Soldée · Quantité détenue : 0', $panneau->filter('#resume')->text());
        self::assertCount(0, $panneau->filter('#ligne-dernier-cours'));
        self::assertSame('Fermer', $this->pagePleine($ligne)->filter('#fermer-panneau')->attr('aria-label'));
    }

    #[TestDox('RG-28 — Ligne sans symbole : code ISIN seul, sans « · »')]
    public function testRG28SansSymbole(): void
    {
        $ligne = new Ligne('FR0000000099', 'Sans symbole', null, new \DateTimeImmutable('2000-01-01'));
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '2', '-200', self::nouvelImport())]);

        self::assertSame('FR0000000099', $this->historique($ligne)->filter('.identifiants')->text());
    }

    #[TestDox('RG-28 — Quantité négative (vente supérieure à la quantité connue) : affichée à sa valeur, statut « Soldée »')]
    public function testRG28QuantiteNegative(): void
    {
        $ligne = F::ligne();
        $this->enregistrer($ligne, [F::vente($ligne, '2025-01-01', '3', '30', self::nouvelImport())]);

        self::assertSame('Soldée · Quantité détenue : -3', $this->historique($ligne)->filter('#resume')->text());
    }

    #[TestDox('RG-28 — Division sans ratio : « Détenue · Quantité détenue : 5 (division à renseigner) »')]
    public function testRG28DivisionSansRatio(): void
    {
        [$ligne] = $this->nvidia(null);

        self::assertSame('Détenue · Quantité détenue : 5 (division à renseigner)', $this->historique($ligne)->filter('#resume')->text());
    }

    #[TestDox('RG-11 / RG-28 — Le dernier cours n\'est plus dans l\'en-tête mais dans les chiffres clés (scénario)')]
    public function testRG28DernierCoursHorsEnTete(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '700', '2026-12-01');
        $this->enregistrer($ligne, [F::achat($ligne, '2026-06-01', '2', '-1300', self::nouvelImport())]);

        $panneau = $this->historique($ligne);

        self::assertStringNotContainsString('Dernier cours', $panneau->filter('.panneau-entete')->text());
        self::assertSame('700,00 € 01/12/2026', self::tuile($panneau, 'dernier-cours'));
    }

    // RG-83 — Chiffres clés

    #[TestDox('RG-83 — Ligne détenue valorisée : sept chiffres clés dans l\'ordre, « Total perçu » juste après « Capital max engagé », mêmes valeurs que la liste (scénario)')]
    public function testRG83LigneDetenue(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '700', '2026-12-01');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2025-02-03', '2', '-1200', $import), F::dividende($ligne, '2025-04-24', '26', $import)]);

        $panneau = $this->historique($ligne);
        $liste = $this->client->request('GET', '/');

        self::assertSame(
            ['Performance annualisée', 'CW8 à flux identiques', 'Rendement total', 'Gain', 'Capital max engagé', 'Total perçu', 'Dernier cours'],
            $panneau->filter('#chiffres-ligne .chiffre dt')->each(static fn (Crawler $dt): string => $dt->text()),
        );
        self::assertSame(self::cellule($liste, 'FR0000121014', 'gain'), $panneau->filter('#ligne-gain .valeur')->text());
        self::assertSame(self::cellule($liste, 'FR0000121014', 'performance'), $panneau->filter('#ligne-performance .valeur')->text());
        self::assertSame('Total investi : '.self::cellule($liste, 'FR0000121014', 'total-investi'), $panneau->filter('#ligne-rendement .total-investi')->text());
        self::assertSame('+226,00 €', $panneau->filter('#ligne-gain .valeur')->text());
        self::assertSame('18,83 %', $panneau->filter('#ligne-rendement .valeur')->text());
        self::assertSame('26,00 €', $panneau->filter('#ligne-percu .valeur')->text());
        self::assertSame(self::cellule($liste, 'FR0000121014', 'rendement'), $panneau->filter('#ligne-rendement .valeur')->text(), 'RG-85 : même rendement dans la liste et le panneau.');
    }

    #[TestDox('RG-83 — Total perçu : « 0,00 € » sans vente ni dividende, sans signe, couleur ni sous-ligne ; affiché même quand le gain est « — » (ligne sans cours, division sans ratio)')]
    public function testRG83TotalPercuSansVenteNiDividendeEtGainNonCalculable(): void
    {
        $sansCours = F::ligne('Sans cours', 'FR0000000041');
        $this->enregistrer($sansCours, [F::achat($sansCours, '2026-06-01', '1', '-100', self::nouvelImport()), F::dividende($sansCours, '2026-07-01', '12.50', self::nouvelImport())]);
        [$divisee] = $this->nvidia(null);
        $jamais = F::ligne('Rien perçu', 'FR0000000042', '100', '2026-12-01');
        $this->enregistrer($jamais, [F::achat($jamais, '2026-06-01', '1', '-100', self::nouvelImport())]);

        $panneauSansCours = $this->historique($sansCours);
        $panneauDivise = $this->historique($divisee);
        $panneauJamais = $this->historique($jamais);

        self::assertSame('—', $panneauSansCours->filter('#ligne-gain .valeur')->text());
        self::assertSame('12,50 €', $panneauSansCours->filter('#ligne-percu .valeur')->text());
        self::assertSame('—', $panneauDivise->filter('#ligne-gain .valeur')->text());
        self::assertSame('0,00 €', $panneauDivise->filter('#ligne-percu .valeur')->text());
        self::assertSame('0,00 €', $panneauJamais->filter('#ligne-percu .valeur')->text());
        self::assertSame('valeur', $panneauJamais->filter('#ligne-percu .valeur')->attr('class'), 'Ni signe, ni couleur.');
        self::assertCount(0, $panneauJamais->filter('#ligne-percu .sous-ligne'));
    }

    #[TestDox('RG-83 / RG-27 — Total perçu de chaque ligne : la somme des lignes est le chiffre clé « Total perçu » du portefeuille')]
    public function testRG83TotalPercuDesLignesEgalAuPortefeuille(): void
    {
        $sanofi = $this->sanofi();
        $lvmh = F::ligne('LVMH', 'FR0000121014', '700', '2026-12-01');
        $this->enregistrer($lvmh, [F::achat($lvmh, '2025-02-03', '2', '-1200', self::nouvelImport()), F::dividende($lvmh, '2025-04-24', '26', self::nouvelImport())]);

        $percus = array_map(
            static fn (Crawler $panneau): string => $panneau->filter('#ligne-percu .valeur')->text(),
            [$this->historique($sanofi), $this->historique($lvmh)],
        );
        $liste = $this->client->request('GET', '/');

        self::assertSame(['2 797,30 €', '26,00 €'], $percus);
        self::assertSame('2 823,30 €', $liste->filter('#chiffre-total-percu dd')->text());
    }

    #[TestDox('RG-83 — Ligne soldée : six chiffres clés, sans « Dernier cours », le dernier étant « Total perçu » à « 2 797,30 € » (scénario)')]
    public function testRG83LigneSoldee(): void
    {
        $panneau = $this->historique($this->sanofi());

        self::assertSame(
            ['Performance annualisée', 'CW8 à flux identiques', 'Rendement total', 'Gain', 'Capital max engagé', 'Total perçu'],
            $panneau->filter('#chiffres-ligne .chiffre dt')->each(static fn (Crawler $dt): string => $dt->text()),
        );
        self::assertSame('2 797,30 €', $panneau->filter('#chiffres-ligne .chiffre')->last()->filter('dd')->text());
    }

    #[TestDox('RG-83 — Ligne détenue sans cours : performance, rendement, gain et dernier cours « — » ; capital max affiché')]
    public function testRG83SansCours(): void
    {
        $ligne = F::ligne('Sans cours', 'FR0000000011');
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '2', '-200', self::nouvelImport())]);

        $panneau = $this->historique($ligne);

        foreach (['performance', 'rendement', 'gain', 'dernier-cours'] as $tuile) {
            self::assertSame('—', $panneau->filter('#ligne-'.$tuile.' .valeur')->text(), $tuile);
        }
        self::assertSame('200,00 €', self::tuile($panneau, 'capital'));
    }

    #[TestDox('RG-83 — Division sans ratio : performance, rendement, gain et capital max « — » ; dernier cours affiché')]
    public function testRG83DivisionSansRatio(): void
    {
        [$ligne] = $this->nvidia(null);

        $panneau = $this->historique($ligne);

        foreach (['performance', 'rendement', 'gain', 'capital'] as $tuile) {
            self::assertSame('—', $panneau->filter('#ligne-'.$tuile.' .valeur')->text(), $tuile);
        }
        self::assertSame('150,00 € 28/11/2026', self::tuile($panneau, 'dernier-cours'));
    }

    #[TestDox('RG-83 / RG-19 — « moins d\'un an » sous la performance seulement, jamais sous le rendement total ; performance colorée')]
    public function testRG83MoinsDUnAn(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '700', '2026-12-01');
        $this->enregistrer($ligne, [F::achat($ligne, '2026-06-01', '2', '-1300', self::nouvelImport())]);

        $panneau = $this->historique($ligne);

        self::assertSame('moins d\'un an', $panneau->filter('#ligne-performance .moins-d-un-an')->text());
        self::assertCount(0, $panneau->filter('#ligne-rendement .moins-d-un-an'));
        self::assertContains('positif', explode(' ', $panneau->filter('#ligne-performance .valeur')->attr('class') ?? ''));
    }

    #[TestDox('RG-19 — Performance « — » ou d\'un an et plus : pas de mention')]
    public function testRG19SansMention(): void
    {
        $sansCours = F::ligne('LVMH', 'FR0000121014');
        $this->enregistrer($sansCours, [F::achat($sansCours, '2026-06-01', '2', '-1300', self::nouvelImport())]);
        $ancienne = F::ligne('Ancienne', 'FR0000000002', '150', '2026-12-01');
        $this->enregistrer($ancienne, [F::achat($ancienne, '2024-01-01', '1', '-100', self::nouvelImport())]);

        self::assertCount(0, $this->historique($sansCours)->filter('.moins-d-un-an'));
        self::assertCount(0, $this->historique($ancienne)->filter('.moins-d-un-an'));
    }

    // RG-84 — Capital max engagé : calcul en test unitaire ; ici l'affichage

    #[TestDox('RG-84 — Capital max engagé : vente totale puis rachat (scénario) ; vente partielle (scénario) ; sans période ; sans signe ni couleur')]
    public function testRG84Affichage(): void
    {
        $rachat = F::ligne('Rachat', 'FR0000000021');
        $import = self::nouvelImport();
        $this->enregistrer($rachat, [
            F::achat($rachat, '2025-01-01', '10', '-1000', $import),
            F::dividende($rachat, '2025-02-01', '100', $import),
            F::achat($rachat, '2025-03-01', '2', '-200', $import),
            F::vente($rachat, '2025-04-01', '12', '1500', $import),
            F::achat($rachat, '2025-05-01', '5', '-1250', $import),
        ]);
        $partielle = F::ligne('Partielle', 'FR0000000022');
        $this->enregistrer($partielle, [
            F::achat($partielle, '2025-01-01', '10', '-1000', $import),
            F::vente($partielle, '2025-02-01', '4', '400', $import),
            F::achat($partielle, '2025-03-01', '3', '-300', $import),
        ]);
        $sansPeriode = F::ligne('Sans période', 'FR0000000023');
        $this->enregistrer($sansPeriode, [F::dividende($sansPeriode, '2025-02-01', '5', $import)]);

        self::assertSame('1 250,00 €', self::tuile($this->historique($rachat), 'capital'));
        self::assertSame('1 000,00 €', self::tuile($this->historique($partielle), 'capital'));
        self::assertSame('0,00 €', self::tuile($this->historique($sansPeriode), 'capital'));
        self::assertSame('valeur', trim($this->historique($rachat)->filter('#ligne-capital dd')->attr('class') ?? ''));
    }

    // RG-85 — Rendement total

    #[TestDox('RG-85 — Rendement total « 18,83 % » en vert avec « Total investi : 1 200,00 € » ; négatif en rouge ; nul sans couleur ; total investi nul « — » (scénarios)')]
    public function testRG85Rendement(): void
    {
        $import = self::nouvelImport();
        $gain = F::ligne('Gain', 'FR0000000031', '700', '2026-12-01');
        $this->enregistrer($gain, [F::achat($gain, '2025-02-03', '2', '-1200', $import), F::dividende($gain, '2025-04-24', '26', $import)]);
        $perte = F::ligne('Perte', 'FR0000000032', '425', '2026-12-01');
        $this->enregistrer($perte, [F::achat($perte, '2025-02-03', '2', '-1000', $import), F::dividende($perte, '2025-04-24', '0', $import)]);
        $nul = F::ligne('Nul', 'FR0000000033', '500', '2026-12-01');
        $this->enregistrer($nul, [F::achat($nul, '2025-02-03', '2', '-1000', $import)]);
        $sansAchat = F::ligne('Sans achat', 'FR0000000034');
        $this->enregistrer($sansAchat, [F::dividende($sansAchat, '2025-04-24', '5', $import)]);

        $panneauGain = $this->historique($gain);
        self::assertSame('18,83 %', $panneauGain->filter('#ligne-rendement .valeur')->text());
        self::assertContains('positif', explode(' ', $panneauGain->filter('#ligne-rendement .valeur')->attr('class') ?? ''));
        self::assertSame('Total investi : 1 200,00 €', $panneauGain->filter('#ligne-rendement .total-investi')->text());

        $panneauPerte = $this->historique($perte);
        self::assertSame('-15,00 %', $panneauPerte->filter('#ligne-rendement .valeur')->text());
        self::assertContains('negatif', explode(' ', $panneauPerte->filter('#ligne-rendement .valeur')->attr('class') ?? ''));

        $panneauNul = $this->historique($nul);
        self::assertSame('0,00 %', $panneauNul->filter('#ligne-rendement .valeur')->text());
        self::assertSame('valeur', trim($panneauNul->filter('#ligne-rendement .valeur')->attr('class') ?? ''));

        $panneauSansAchat = $this->historique($sansAchat);
        self::assertSame('—', $panneauSansAchat->filter('#ligne-rendement .valeur')->text());
        self::assertSame('Total investi : 0,00 €', $panneauSansAchat->filter('#ligne-rendement .total-investi')->text());
    }

    #[TestDox('RG-85 — Gain « — » : rendement « — », « Total investi » affiché ; rachat après une vente : total investi de toutes les périodes (scénario)')]
    public function testRG85GainNonCalculableEtRachat(): void
    {
        $sansCours = F::ligne('Sans cours', 'FR0000000011');
        $import = self::nouvelImport();
        $this->enregistrer($sansCours, [F::achat($sansCours, '2025-01-01', '2', '-200', $import)]);
        $rachat = F::ligne('Rachat', 'FR0000000035', '1300', '2026-12-01');
        $this->enregistrer($rachat, [
            F::achat($rachat, '2025-01-01', '1', '-1000', $import),
            F::vente($rachat, '2025-06-01', '1', '1000', $import),
            F::achat($rachat, '2026-01-01', '1', '-1000', $import),
        ]);

        $panneau = $this->historique($sansCours);
        self::assertSame('—', $panneau->filter('#ligne-rendement .valeur')->text());
        self::assertSame('Total investi : 200,00 €', $panneau->filter('#ligne-rendement .total-investi')->text());

        $panneauRachat = $this->historique($rachat);
        self::assertSame('15,00 %', $panneauRachat->filter('#ligne-rendement .valeur')->text());
        self::assertSame('Total investi : 2 000,00 €', $panneauRachat->filter('#ligne-rendement .total-investi')->text());
    }

    // RG-86 — Dernier cours

    #[TestDox('RG-86 — Dernier cours : euros (date seule), dollars, devise non conservée, aucun cours, cours antérieur au dernier flux')]
    public function testRG86DernierCours(): void
    {
        $import = self::nouvelImport();
        $euros = F::ligne('LVMH', 'FR0000121014', '700', '2026-12-01');
        $this->enregistrer($euros, [F::achat($euros, '2026-06-01', '2', '-1300', $import)]);
        $dollars = F::ligne('NVIDIA Corp.', 'US67066G1040');
        $dollars->enregistrerCours(F::nombre('162'), new \DateTimeImmutable('2026-12-01'), F::nombre('180'), 'USD', F::nombre('0.9'));
        $this->enregistrer($dollars, [F::achat($dollars, '2026-06-01', '1', '-100', $import)]);
        $sansCours = F::ligne('Sans cours', 'FR0000000042');
        $this->enregistrer($sansCours, [F::achat($sansCours, '2026-06-01', '1', '-10', $import)]);
        $anterieur = F::ligne('Antérieur', 'FR0000000043', '100', '2026-11-30');
        $this->enregistrer($anterieur, [F::achat($anterieur, '2026-06-01', '1', '-90', $import), F::achat($anterieur, '2026-12-01', '1', '-100', $import)]);

        self::assertSame('700,00 € 01/12/2026', self::tuile($this->historique($euros), 'dernier-cours'));
        self::assertSame('162,00 € 180,00 USD · 01/12/2026', self::tuile($this->historique($dollars), 'dernier-cours'));
        $sans = $this->historique($sansCours);
        self::assertSame('—', self::tuile($sans, 'dernier-cours'));
        self::assertCount(0, $sans->filter('#ligne-dernier-cours .sous-ligne'));
        $ant = $this->historique($anterieur);
        self::assertSame('100,00 € 30/11/2026', self::tuile($ant, 'dernier-cours'));
        self::assertSame('01/12/2026', $ant->filter('#flux tr.flux')->last()->filter('td.date')->text());
    }

    #[TestDox('RG-86 — Cours en devise non conservé (récupéré avant la conservation de la devise) : la date seule')]
    public function testRG86DeviseNonConservee(): void
    {
        $ligne = F::ligne('Ancien', 'FR0000000041', '12.3456', '2026-11-30');
        $this->enregistrer($ligne, [F::achat($ligne, '2026-06-01', '1', '-10', self::nouvelImport())]);
        $this->entityManager()->getConnection()->executeStatement('UPDATE ligne SET cours_devise = NULL, cours_devise_valeur = NULL WHERE id = ?', [$ligne->getId()]);
        $this->entityManager()->clear();

        self::assertSame('12,35 € 30/11/2026', self::tuile($this->historique($ligne), 'dernier-cours'));
    }

    // RG-87, RG-88, RG-89 — Périodes de détention

    #[TestDox('RG-87 / RG-88 — Vente totale puis rachat : deux périodes et durée totale (scénario)')]
    public function testRG87Periodes(): void
    {
        $this->horloge('2026-12-05 10:00:00');
        $ligne = F::ligne();
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::achat($ligne, '2021-01-05', '10', '-100', $import),
            F::vente($ligne, '2024-03-01', '10', '150', $import),
            F::achat($ligne, '2026-06-01', '5', '-80', $import),
        ]);

        $panneau = $this->historique($ligne);

        self::assertSame('Périodes de détention (3 ans et 8 mois au total)', $panneau->filter('#titre-periodes')->text());
        self::assertSame(
            ['05/01/2021 → 01/03/2024 3 ans et 2 mois', '01/06/2026 → aujourd\'hui 6 mois'],
            $panneau->filter('#periodes .periode')->each(static fn (Crawler $li): string => $li->filter('.dates')->text().' '.$li->filter('.duree')->text()),
        );
    }

    #[TestDox('RG-87 — « aujourd\'hui » : date du jour à Paris, même si la valeur actuelle est datée d\'un autre jour')]
    public function testRG87AujourdHuiAParis(): void
    {
        // 04/12/2026 23:30 UTC = 05/12/2026 00:30 à Paris : la période en cours dure 4 jours.
        $this->horloge('2026-12-04 23:30:00');
        $ligne = F::ligne('LVMH', 'FR0000121014', '100', '2026-11-30');
        $this->enregistrer($ligne, [F::achat($ligne, '2026-12-01', '1', '-100', self::nouvelImport())]);

        $panneau = $this->historique($ligne);

        self::assertSame('Périodes de détention (4 jours au total)', $panneau->filter('#titre-periodes')->text());
        self::assertSame('01/12/2026 → aujourd\'hui', $panneau->filter('#periodes .periode .dates')->text());
        self::assertSame('01/12/2026', $panneau->filter('#flux tr.flux')->last()->filter('td.date')->text());
    }

    #[TestDox('RG-88 — Période courte : « 01/03/2026 → 13/03/2026 », « 12 jours » (scénario) ; période d\'un jour : « moins d\'un jour »')]
    public function testRG88PeriodeCourte(): void
    {
        $this->horloge('2026-12-05 10:00:00');
        $ligne = F::ligne();
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::achat($ligne, '2026-03-01', '5', '-50', $import),
            F::vente($ligne, '2026-03-13', '5', '55', $import),
            F::achat($ligne, '2026-04-02', '5', '-50', $import),
            F::vente($ligne, '2026-04-02', '5', '55', $import),
        ]);

        $periodes = $this->historique($ligne)->filter('#periodes .periode')->each(static fn (Crawler $li): string => $li->filter('.dates')->text().' / '.$li->filter('.duree')->text());

        self::assertSame(['01/03/2026 → 13/03/2026 / 12 jours', '02/04/2026 → 02/04/2026 / moins d\'un jour'], $periodes);
    }

    #[TestDox('RG-87 — Ligne sans période (dividendes et ventes seulement) : « Aucune période de détention. », titre sans durée')]
    public function testRG87AucunePeriode(): void
    {
        $ligne = F::ligne();
        $this->enregistrer($ligne, [F::dividende($ligne, '2025-01-01', '5', self::nouvelImport())]);

        $panneau = $this->historique($ligne);

        self::assertSame('Périodes de détention', $panneau->filter('#titre-periodes')->text());
        self::assertSame('Aucune période de détention.', $panneau->filter('#periodes p')->text());
    }

    #[TestDox('RG-89 — Division sans ratio : titre sans durée totale et texte de remplacement (scénario)')]
    public function testRG89DivisionSansRatio(): void
    {
        [$ligne] = $this->nvidia(null);

        $panneau = $this->historique($ligne);

        self::assertSame('Périodes de détention', $panneau->filter('#titre-periodes')->text());
        self::assertSame('Périodes de détention non calculables : saisissez le ratio de la division d\'actions.', $panneau->filter('#periodes p')->text());
        self::assertCount(0, $panneau->filter('#periodes .periode'));
    }

    // RG-90 — Flux retenus

    #[TestDox('RG-90 — Ligne détenue valorisée : achat, dividende puis « Valeur actuelle » datée du 01/12/2026, montants colorés, sans total (scénario)')]
    public function testRG90LigneDetenue(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '700', '2026-12-01');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2025-02-03', '2', '-1200', $import), F::dividende($ligne, '2025-04-24', '26', $import)]);

        $panneau = $this->historique($ligne);

        self::assertSame([
            ['03/02/2025', 'Achat', '-1 200,00 €', 'negatif'],
            ['24/04/2025', 'Dividende', '26,00 €', 'positif'],
            ['01/12/2026', 'Valeur actuelle', '1 400,00 €', 'positif'],
        ], self::flux($panneau));
        self::assertCount(0, $panneau->filter('#flux tfoot'));
    }

    #[TestDox('RG-90 — Division absente des flux retenus, présente dans les opérations importées (scénario)')]
    public function testRG90DivisionAbsente(): void
    {
        [$ligne] = $this->nvidia('10');

        $panneau = $this->historique($ligne);

        self::assertSame(['Achat', 'Valeur actuelle'], array_column(self::flux($panneau), 1));
        self::assertContains('Division d\'actions (ratio 10)', array_column(self::elements($panneau), 1));
    }

    #[TestDox('RG-90 — Ligne détenue sans valeur actuelle : « Valeur actuelle » sans date, « — » ; ligne soldée : pas de « Valeur actuelle »')]
    public function testRG90SansValeurActuelleEtSoldee(): void
    {
        $sansCours = F::ligne('Sans cours', 'FR0000000011');
        $this->enregistrer($sansCours, [F::achat($sansCours, '2025-01-01', '2', '-200', self::nouvelImport())]);

        self::assertSame(['', 'Valeur actuelle', '—', ''], array_last(self::flux($this->historique($sansCours))));
        self::assertNotContains('Valeur actuelle', array_column(self::flux($this->historique($this->sanofi())), 1));
    }

    #[TestDox('RG-90 — Ordre par date ; même date : achats et transferts, ventes, dividendes ; montant nul sans couleur')]
    public function testRG90Ordre(): void
    {
        $ligne = F::ligne();
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::dividende($ligne, '2025-03-01', '0', $import),
            F::vente($ligne, '2025-03-01', '1', '20', $import),
            F::transfert($ligne, '2025-03-01', '2', '-10', $import),
            F::achat($ligne, '2025-01-01', '2', '-30', $import),
        ]);

        self::assertSame([
            ['01/01/2025', 'Achat', '-30,00 €', 'negatif'],
            ['01/03/2025', 'Transfert entrant', '-10,00 €', 'negatif'],
            ['01/03/2025', 'Vente', '20,00 €', 'positif'],
            ['01/03/2025', 'Dividende', '0,00 €', ''],
            ['', 'Valeur actuelle', '—', ''],
        ], self::flux($this->historique($ligne)));
    }

    // RG-79, RG-81, RG-82 — Panneau, adresse, page de secours

    #[TestDox('RG-79 / RG-81 — Requête du cadre : le panneau seul ; requête normale : la liste avec le panneau ouvert, tri et recherche de l\'adresse')]
    public function testRG81CadreEtPageComplete(): void
    {
        $ligne = $this->sanofi();
        $autre = F::ligne('Autre', 'FR0000000051');
        $this->enregistrer($autre, [F::achat($autre, '2025-01-01', '1', '-10', self::nouvelImport())]);

        $cadre = $this->historique($ligne);
        self::assertCount(0, $cadre->filter('#lignes'));
        self::assertCount(1, $cadre->filter('turbo-frame#panneau'));

        $page = $this->client->request('GET', '/ligne/'.$ligne->getId().'?tri=gain.desc&q=sanofi');
        self::assertCount(1, $page->filter('#lignes'));
        self::assertSame('true', $page->filter('dialog#dialogue-panneau')->attr('data-panneau-ouvert-value'));
        self::assertNotNull($page->filter('dialog#dialogue-panneau')->attr('data-secours'));
        self::assertSame('Sanofi', $page->filter('dialog#dialogue-panneau #panneau-titre')->text());
        self::assertSame('sanofi', $page->filter('#recherche-texte')->attr('value'));
        self::assertSame('descending', $page->filter('th[aria-sort]')->attr('aria-sort'));
        self::assertSame('/?tri=gain.desc&q=sanofi', $page->filter('#fermer-panneau')->attr('href'));

        $defaut = $this->client->request('GET', '/ligne/'.$ligne->getId());
        self::assertSame('', $defaut->filter('#recherche-texte')->attr('value'));
        self::assertSame('/', $defaut->filter('#fermer-panneau')->attr('href'));
        self::assertSame('/ligne/'.$ligne->getId(), $defaut->filter('a[data-panneau-lien][data-ligne="'.$ligne->getId().'"]')->attr('href'));
    }

    #[TestDox('RG-82 — Page de secours : en-tête, chiffres clés et sections, « Fermer » vers la liste ; nom de l\'instrument sans Turbo ni préchargement')]
    public function testRG82PageDeSecours(): void
    {
        $page = $this->pagePleine($this->sanofi());

        self::assertSame('Sanofi', $page->filter('#panneau-titre')->text());
        self::assertSame(
            ['Performance annualisée', 'CW8 à flux identiques', 'Rendement total', 'Gain', 'Capital max engagé', 'Total perçu'],
            $page->filter('#chiffres-ligne .chiffre dt')->each(static fn (Crawler $dt): string => $dt->text()),
            'RG-83 : mêmes chiffres clés, dans le même ordre, sur la page de secours.',
        );
        foreach (['periodes', 'flux-retenus', 'operations'] as $section) {
            self::assertCount(1, $page->filter('#'.$section));
        }
        self::assertSame('×', $page->filter('#fermer-panneau')->text());
        $lien = $page->filter('a[data-panneau-lien]');
        self::assertSame('false', $lien->attr('data-turbo'));
        self::assertSame('false', $lien->attr('data-turbo-prefetch'));
    }

    #[TestDox('RG-65 — Panneau et page de secours : « Lignes » signalé dans le menu')]
    public function testRG65MenuLignesSignale(): void
    {
        $page = $this->pagePleine($this->sanofi());

        self::assertSame('page', $page->filter('#menu-lignes')->attr('aria-current'));
        self::assertNull($page->filter('#menu-imports')->attr('aria-current'));
    }

    #[TestDox('RG-80 / RG-81 — Messages : affichés dans le panneau et pas dans la liste ; une action précédente n\'est plus affichée au rechargement')]
    public function testRG80MessagesDansLePanneau(): void
    {
        [$ligne, $division] = $this->nvidia(null);

        $page = $this->saisirRatio($ligne, $division, '10');

        self::assertSame(['Ratio de division enregistré.'], self::messages($page));
        self::assertCount(0, $page->filter('#messages p'));
        self::assertCount(1, $page->filter('#messages-panneau p'));
        self::assertSame([], self::messages($this->client->request('GET', '/ligne/'.$ligne->getId())));
    }

    #[TestDox('RG-47 / RG-77 — Ratio saisi depuis un panneau ouvert sur une liste triée et filtrée : boutons, boîte, « Annuler » et redirection reprennent le tri et la recherche')]
    public function testRG47TriEtRechercheConserves(): void
    {
        [$ligne, $division] = $this->nvidia(null);
        $adresse = \sprintf('/ligne/%d/division/%d', $ligne->getId(), $division->getId());

        $panneau = $this->client->request('GET', '/ligne/'.$ligne->getId().'?tri=gain.desc&q=nvidia', server: ['HTTP_TURBO_FRAME' => 'panneau']);
        self::assertSame(['gain.desc', 'nvidia'], $panneau->filter('td.type form input[type=hidden]')->each(static fn (Crawler $champ): string => (string) $champ->attr('value')));

        $boite = $this->client->request('GET', $adresse.'?tri=gain.desc&q=nvidia');
        self::assertSame(['gain.desc', 'nvidia'], $boite->filter('#formulaire-annulation input[type=hidden]')->each(static fn (Crawler $champ): string => (string) $champ->attr('value')));
        self::assertSame('/ligne/'.$ligne->getId(), $boite->filter('#formulaire-annulation')->attr('action'));

        $formulaire = $boite->filter(\sprintf('form[name="ratio_%d"]', $division->getId()))->form();
        $formulaire[\sprintf('ratio_%d[ratio]', $division->getId())] = '10';
        $this->client->submit($formulaire);

        self::assertResponseRedirects('/ligne/'.$ligne->getId().'?tri=gain.desc&q=nvidia');
        $page = $this->client->followRedirect();
        self::assertSame('nvidia', $page->filter('#recherche-texte')->attr('value'));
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
     * Valeur du chiffre clé (nombre, puis sous-ligne) d'une tuile du panneau.
     */
    private static function tuile(Crawler $panneau, string $tuile): string
    {
        return implode(' ', $panneau->filter(\sprintf('#ligne-%s dd:not(.moins-d-un-an)', $tuile))->each(static fn (Crawler $dd): string => $dd->text()));
    }

    /**
     * @return list<list<string>> date, libellé, montant, classe de couleur
     */
    private static function flux(Crawler $crawler): array
    {
        return $crawler->filter('#flux tr.flux')->each(static fn (Crawler $tr): array => [
            $tr->filter('td.date')->text(),
            $tr->filter('td.libelle')->text(),
            $tr->filter('td.montant')->text(),
            trim(str_replace(['montant', 'nombre'], '', $tr->filter('td.montant')->attr('class') ?? '')),
        ]);
    }

    private function horloge(string $maintenant): void
    {
        Clock::set(new MockClock($maintenant, 'UTC'));
    }

    private function pagePleine(Ligne $ligne): Crawler
    {
        $crawler = $this->client->request('GET', '/ligne/'.$ligne->getId());
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    #[TestDox('RG-37 — Ligne inconnue : retour à la liste des lignes avec le message « Cette ligne n\'existe plus… »')]
    public function testRG37LigneInconnue(): void
    {
        $this->client->request('GET', '/ligne/999999');

        self::assertResponseRedirects('/');
        self::assertSame(["Cette ligne n'existe plus. Consultez la liste des lignes."], self::messages($this->client->followRedirect()));
    }

    #[TestDox('RG-37 — Historique resté ouvert, ligne supprimée avec son import, page rechargée (scénario)')]
    public function testRG37HistoriqueRecharge(): void
    {
        [$ligne, $division] = $this->nvidia('10');
        $adresse = '/ligne/'.$ligne->getId();
        $this->historique($ligne);

        $this->supprimerImport($this->dernierImport());
        $this->client->request('GET', $adresse);

        self::assertResponseRedirects('/');
        self::assertSame(["Cette ligne n'existe plus. Consultez la liste des lignes."], self::messages($this->client->followRedirect()));
        self::assertNull($this->entityManager()->find(Operation::class, $division->getId()));
    }

    #[TestDox('RG-37 — Ratio enregistré sur une ligne supprimée : liste des lignes avec le message, rien enregistré')]
    public function testRG37RatioSurLigneSupprimee(): void
    {
        [$ligne, $division] = $this->nvidia('10');
        $formulaire = $this->boiteRatio($ligne, $division)->filter(\sprintf('form[name="ratio_%d"]', $division->getId()))->form();
        $formulaire[\sprintf('ratio_%d[ratio]', $division->getId())] = '5';
        $this->supprimerImport($this->dernierImport());

        $this->client->submit($formulaire);

        self::assertResponseRedirects('/');
        self::assertSame(["Cette ligne n'existe plus. Consultez la liste des lignes."], self::messages($this->client->followRedirect()));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-37 — Ligne supprimée puis recréée par un réimport : l\'ancienne page donne aussi le message')]
    public function testRG37LigneRecreeParReimport(): void
    {
        $fichier = Classeur::operations([Classeur::operation('1001', '05/01/2021', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Acheter', 3, '80.00 EUR', -240)]);
        $this->importer($fichier);
        $ancienneAdresse = '/ligne/'.$this->ligne(Jeu::SANOFI)->getId();
        $this->supprimerImport($this->dernierImport());
        $this->importer($fichier);
        self::assertNotSame($ancienneAdresse, '/ligne/'.$this->ligne(Jeu::SANOFI)->getId());

        $this->client->request('GET', $ancienneAdresse);

        self::assertResponseRedirects('/');
        self::assertSame(["Cette ligne n'existe plus. Consultez la liste des lignes."], self::messages($this->client->followRedirect()));
    }

    #[TestDox('RG-38 — Ratio saisi après la suppression de l\'import de la division, ligne conservée : historique avec le message (scénario)')]
    public function testRG38DivisionSupprimee(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040', '150', '2026-11-28');
        $importAchat = self::nouvelImport();
        $importDivision = self::nouvelImport();
        $autreDivision = F::division($ligne, '2022-06-10', '4', $importAchat);
        $division = F::division($ligne, '2024-06-10', null, $importDivision);
        $this->enregistrer($ligne, [F::achat($ligne, '2023-01-10', '5', '-925.30', $importAchat), $autreDivision, $division]);
        $idLigne = $ligne->getId();
        $formulaire = $this->boiteRatio($ligne, $division)->filter(\sprintf('form[name="ratio_%d"]', $division->getId()))->form();
        $formulaire[\sprintf('ratio_%d[ratio]', $division->getId())] = '10';
        $this->supprimerImport($importDivision);

        $this->client->submit($formulaire);

        self::assertResponseRedirects('/ligne/'.$idLigne);
        self::assertSame(["Cette division d'actions n'existe plus. Aucun ratio n'a été enregistré."], self::messages($this->client->followRedirect()));
        self::assertSame('4.000000', $this->rafraichir($autreDivision)->ratioDivision()?->value);
    }

    #[TestDox('RG-37 / RG-38 — Division d\'une autre ligne ou opération qui n\'est pas une division : 404 conservée')]
    public function testRG38AdresseForgee(): void
    {
        [$ligne, $division] = $this->nvidia(null);
        $autre = F::ligne('Autre', 'FR0000000002');
        $achatAutre = F::achat($autre, '2023-01-10', '1', '-10');
        $this->enregistrer($autre, [$achatAutre]);

        $this->client->request('POST', \sprintf('/ligne/%d/division/%d', $autre->getId(), $division->getId()));
        self::assertResponseStatusCodeSame(404);

        $this->client->request('POST', \sprintf('/ligne/%d/division/%d', $autre->getId(), $achatAutre->getId()));
        self::assertResponseStatusCodeSame(404);
        self::assertNotNull($ligne->getId());
    }

    #[TestDox('RG-79, RG-81 — Squelette du panneau partagé avec celui d\'un import : adresse du panneau (expression régulière) et identifiant du lien portés par la page, pour le contrôleur')]
    public function testRG79AdresseEtIdentifiantPourLeControleur(): void
    {
        $ligne = F::ligne();
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-01', '1', '-10', self::nouvelImport())]);

        $page = $this->client->request('GET', '/ligne/'.$ligne->getId());

        self::assertSame('^/ligne/(\d+)$', $page->filter('dialog.panneau')->attr('data-panneau-adresse-value'));
        self::assertSame((string) $ligne->getId(), $page->filter('tr.ligne td.instrument a[data-panneau-lien]')->attr('data-panneau-id'));
        self::assertSame('page-sous-panneau', $page->filter('#page-liste')->attr('class'));
        self::assertSame('/', $page->filter('#fermer-panneau')->attr('href'));
    }

    private function historique(Ligne $ligne): Crawler
    {
        $crawler = $this->client->request('GET', '/ligne/'.$ligne->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    private function boiteRatio(Ligne $ligne, Operation $division): Crawler
    {
        $crawler = $this->client->request('GET', \sprintf('/ligne/%d/division/%d', $ligne->getId(), $division->getId()));
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    private function saisirRatio(Ligne $ligne, Operation $division, string $saisie, bool $suivreRedirection = true): Crawler
    {
        $crawler = $this->boiteRatio($ligne, $division);
        $formulaire = $crawler->filter(\sprintf('form[name="ratio_%d"]', $division->getId()))->form();
        $formulaire[\sprintf('ratio_%d[ratio]', $division->getId())] = $saisie;
        $crawler = $this->client->submit($formulaire);
        if (!$suivreRedirection) {
            return $crawler;
        }

        self::assertResponseRedirects('/ligne/'.$ligne->getId());

        return $this->client->followRedirect();
    }

    private function rafraichir(Operation $division): Operation
    {
        $operation = $this->entityManager()->find(Operation::class, $division->getId());
        self::assertNotNull($operation);

        return $operation;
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

    /**
     * @return array{Ligne, Operation}
     */
    private function nvidia(?string $ratio, string $quantite = '5'): array
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040', '150', '2026-11-28');
        $import = self::nouvelImport();
        $division = F::division($ligne, '2024-06-10', $ratio, $import);
        $this->enregistrer($ligne, [F::achat($ligne, '2023-01-10', $quantite, '-925.30', $import), $division]);

        return [$ligne, $division];
    }
}
