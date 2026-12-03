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
use Symfony\Component\DomCrawler\Crawler;

final class HistoriqueTest extends TestFonctionnel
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

    #[TestDox('RG-14 — Ligne détenue valorisée : « Valeur actuelle » en dernière position')]
    public function testRG14ValeurActuelleEnDernier(): void
    {
        $ligne = F::ligne(coursEur: '120', coursDate: '2026-11-30');
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '2', '-200', self::nouvelImport())]);

        $derniere = array_last(self::elements($this->historique($ligne)));

        self::assertSame(['30/11/2026', 'Valeur actuelle', '2', '120,00 EUR', '240,00 €'], $derniere);
    }

    #[TestDox('RG-14 — Ligne « Valeur actuelle » : quantité détenue, cours en euros converti (hors euro) et montant')]
    public function testRG14ValeurActuelleCoursConverti(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');
        $ligne->enregistrerCours(F::nombre('162'), new \DateTimeImmutable('2026-11-30'), F::nombre('180'), 'USD', F::nombre('1.11111111'));
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '5', '-800', self::nouvelImport())]);

        $derniere = array_last(self::elements($this->historique($ligne)));

        self::assertSame(['30/11/2026', 'Valeur actuelle', '5', '162,00 EUR', '810,00 €'], $derniere);
    }

    #[TestDox('RG-14 — Ligne détenue sans valeur actuelle (aucun cours, ou division sans ratio) : pas de ligne « Valeur actuelle »')]
    public function testRG14SansValeurActuelle(): void
    {
        $sansCours = F::ligne('Sans cours', 'FR0000000011');
        $this->enregistrer($sansCours, [F::achat($sansCours, '2025-01-01', '2', '-200', self::nouvelImport())]);
        [$divisionSansRatio] = $this->nvidia(null);

        foreach ([$sansCours, $divisionSansRatio] as $ligne) {
            self::assertNotContains('Valeur actuelle', array_column(self::elements($this->historique($ligne)), 1));
        }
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
        self::assertSame('5 (division à renseigner)', self::cellule($liste, 'US67066G1040', 'quantite'));
        self::assertSame('—', self::cellule($liste, 'US67066G1040', 'performance'));
    }

    #[TestDox('RG-24 — Ratio modifié : quantité, valeur actuelle et performances recalculées à l\'affichage suivant')]
    public function testRG24RatioModifie(): void
    {
        [$ligne, $division] = $this->nvidia('10');
        $avant = $this->client->request('GET', '/');
        self::assertSame('50', self::cellule($avant, 'US67066G1040', 'quantite'));
        $performanceAvant = self::cellule($avant, 'US67066G1040', 'performance');

        $this->saisirRatio($ligne, $division, '20');
        $apres = $this->client->request('GET', '/');

        self::assertSame('100', self::cellule($apres, 'US67066G1040', 'quantite'));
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

    #[TestDox('RG-28 — Résumé d\'une ligne soldée : « Sanofi », « FR0000120578 », « Soldée », quantité 0, performance de la ligne')]
    public function testRG28ResumeLigneSoldee(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::transfert($ligne, '2021-01-05', '30', '-2400.00', $import),
            F::dividende($ligne, '2022-05-10', '100.80', $import),
            F::vente($ligne, '2024-03-01', '30', '2696.50', $import),
        ]);

        $historique = $this->historique($ligne);
        $resume = self::resume($historique);
        $liste = $this->client->request('GET', '/');

        self::assertSame(['Sanofi', 'FR0000120578', 'Soldée', '0', self::cellule($liste, 'FR0000120578', 'performance')], $resume);
        self::assertCount(0, $historique->filter('#resume .dernier-cours'), 'RG-28 : pas de « Dernier cours » pour une ligne soldée.');
        self::assertStringNotContainsString('Dernier cours', $historique->filter('#resume')->text());
        self::assertMatchesRegularExpression('/^\d+,\d{2} %$/', $resume[4]);
    }

    #[TestDox('RG-28 — Résumé d\'une ligne détenue avec division sans ratio : « … (division à renseigner) » et « — »')]
    public function testRG28ResumeDivisionSansRatio(): void
    {
        [$ligne] = $this->nvidia(null);

        $resume = self::resume($this->historique($ligne));

        self::assertSame('5 (division à renseigner)', $resume[3]);
        self::assertSame('—', $resume[4]);
    }

    #[TestDox('RG-19 / RG-28 / RG-62 — Résumé d\'une ligne de moins d\'un an : mention « moins d\'un an », performance sans opacité réduite et colorée')]
    public function testRG28ResumeMoinsDUnAn(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '700', '2026-12-01');
        $this->enregistrer($ligne, [F::achat($ligne, '2026-06-01', '2', '-1300', self::nouvelImport())]);

        $crawler = $this->historique($ligne);
        $performance = $crawler->filter('#resume .performance');

        self::assertSame('moins d\'un an', $crawler->filter('#resume .moins-d-un-an')->text());
        self::assertContains('positif', explode(' ', $performance->attr('class') ?? ''));
        self::assertCount(0, $crawler->filter('.attenuee'));
        self::assertNull($performance->attr('title'));
    }

    #[TestDox('RG-19 — Performance « — » ou d\'un an et plus : pas de mention dans le résumé')]
    public function testRG19ResumeSansMention(): void
    {
        $sansCours = F::ligne('LVMH', 'FR0000121014');
        $this->enregistrer($sansCours, [F::achat($sansCours, '2026-06-01', '2', '-1300', self::nouvelImport())]);
        $ancienne = F::ligne('Ancienne', 'FR0000000002', '150', '2026-12-01');
        $this->enregistrer($ancienne, [F::achat($ancienne, '2024-01-01', '1', '-100', self::nouvelImport())]);

        self::assertCount(0, $this->historique($sansCours)->filter('#resume .moins-d-un-an'));
        self::assertCount(0, $this->historique($ancienne)->filter('#resume .moins-d-un-an'));
    }

    #[TestDox('RG-28 — Dernier cours : « Dernier cours : 700,00 € (01/12/2026) » ; « — » sans cours ; division sans ratio avec cours : affiché ; plus de 2 décimales conservées')]
    public function testRG28DernierCours(): void
    {
        $lvmh = F::ligne('LVMH', 'FR0000121014', '700', '2026-12-01');
        $this->enregistrer($lvmh, [F::achat($lvmh, '2026-06-01', '2', '-1300', self::nouvelImport())]);
        $sansCours = F::ligne('Sans cours', 'FR0000000002');
        $this->enregistrer($sansCours, [F::achat($sansCours, '2026-06-01', '1', '-10', self::nouvelImport())]);
        $decimales = F::ligne('Décimales', 'FR0000000003', '12.3456', '2026-11-30');
        $this->enregistrer($decimales, [F::achat($decimales, '2026-06-01', '1', '-10', self::nouvelImport())]);
        [$nvidia] = $this->nvidia(null);

        self::assertStringContainsString('Dernier cours : 700,00 € (01/12/2026)', $this->historique($lvmh)->filter('#resume')->text());
        self::assertSame('—', $this->historique($sansCours)->filter('#resume .dernier-cours')->text());
        self::assertSame('12,3456 € (30/11/2026)', $this->historique($decimales)->filter('#resume .dernier-cours')->text());
        self::assertSame('150,00 € (28/11/2026)', $this->historique($nvidia)->filter('#resume .dernier-cours')->text());
    }

    #[TestDox('RG-11 / RG-28 — Cours antérieur au dernier achat : dernier cours daté du 30/11/2026, valeur actuelle datée du 01/12/2026')]
    public function testRG28CoursAnterieurAuDernierAchat(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '100', '2026-11-30');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2026-06-01', '1', '-90', $import), F::achat($ligne, '2026-12-01', '1', '-100', $import)]);

        $crawler = $this->historique($ligne);

        self::assertSame('100,00 € (30/11/2026)', $crawler->filter('#resume .dernier-cours')->text());
        self::assertSame('01/12/2026', array_last(array_column(self::elements($crawler), 0)));
    }

    #[TestDox('RG-28 — Résumé d\'une ligne détenue sans valeur actuelle : performance « — »')]
    public function testRG28ResumeSansValeurActuelle(): void
    {
        $ligne = F::ligne('Sans cours', 'FR0000000011');
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '2', '-200', self::nouvelImport())]);

        $resume = self::resume($this->historique($ligne));

        self::assertSame(['Sans cours', 'FR0000000011', 'Détenue', '2', '—'], $resume);
    }

    /**
     * @return list<string> instrument, ISIN, statut, quantité, performance
     */
    private static function resume(Crawler $crawler): array
    {
        return [
            $crawler->filter('h1.instrument')->text(),
            $crawler->filter('#resume .isin')->text(),
            $crawler->filter('#resume .statut')->text(),
            $crawler->filter('#resume .quantite')->text(),
            $crawler->filter('#resume .performance')->text(),
        ];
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

    private function historique(Ligne $ligne): Crawler
    {
        $crawler = $this->client->request('GET', '/ligne/'.$ligne->getId());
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
