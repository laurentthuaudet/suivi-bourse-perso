<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Controller\LigneController;
use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Form\PageExpiree;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Portefeuille;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use App\Tests\Support\JeuDEssai as Jeu;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Exclusion d'une opération du calcul et réintégration, depuis le panneau d'une ligne (RG-93 à RG-100).
 */
final class ExclusionOperationTest extends TestFonctionnel
{
    private const string SANOFI = 'FR0000120578';
    private const string DIVIDENDE = 'Dividende du 10/05/2022';
    private const string DIVIDENDE_SANS_SYMBOLE = 'Dividende du 01/07/2026';
    private const string EXCLUE = 'Opération exclue du calcul.';
    private const string REINTEGREE = 'Opération réintégrée dans le calcul.';
    private const string OPERATION_SUPPRIMEE = 'Cette opération n\'existe plus. Rien n\'a été modifié.';

    // RG-93 — Exclusion

    #[TestDox('RG-93 — Exclure le dividende de Sanofi : message, dividende absent des flux retenus, total perçu 2 696,50 € (scénario)')]
    public function testRG93ExclureUnDividende(): void
    {
        $sanofi = $this->sanofi();

        $page = $this->cliquer($this->panneau($sanofi), 'Exclure : '.self::DIVIDENDE);

        self::assertSame([self::EXCLUE], self::messages($page));
        self::assertSame(['Transfert entrant', 'Vente'], array_column(self::flux($page), 1));
        self::assertSame('2 696,50 €', $page->filter('#ligne-percu .valeur')->text());
        self::assertTrue($this->exclue($sanofi, TypeOperation::Dividende));
    }

    /**
     * @return iterable<string, array{string, TypeOperation, int}>
     */
    public static function typesExcluables(): iterable
    {
        yield 'RG-93 — transfert entrant' => ['Exclure : Transfert entrant du 05/01/2021', TypeOperation::TransfertEntrant, 1];
        yield 'RG-93 — achat' => ['Exclure : Achat du 01/02/2021', TypeOperation::Achat, 1];
        yield 'RG-93 — division avec ratio' => ['Exclure : Division d\'actions du 01/01/2022', TypeOperation::Division, 0];
        yield 'RG-93 — dividende' => ['Exclure : '.self::DIVIDENDE, TypeOperation::Dividende, 1];
        yield 'RG-93 — vente' => ['Exclure : Vente du 01/01/2023', TypeOperation::Vente, 1];
    }

    #[TestDox('RG-93 / RG-90 — Bouton « Exclure » sur chaque type, sans confirmation : opération exclue, absente des flux retenus')]
    #[DataProvider('typesExcluables')]
    public function testRG93ChaqueType(string $bouton, TypeOperation $type, int $fluxEnMoins): void
    {
        $ligne = $this->toutesLesOperations();
        $avant = \count(self::flux($this->panneau($ligne)));

        $page = $this->cliquer($this->panneau($ligne), $bouton);

        self::assertSame([self::EXCLUE], self::messages($page));
        self::assertTrue($this->exclue($ligne, $type));
        self::assertCount($avant - $fluxEnMoins, self::flux($page));
    }

    #[TestDox('RG-93 — Division d\'actions sans ratio : exclusion possible, ratio toujours modifiable')]
    public function testRG93DivisionSansRatio(): void
    {
        [$ligne, $division] = $this->nvidia(null);

        $page = $this->cliquer($this->panneau($ligne), 'Exclure : Division d\'actions du 10/06/2024');

        self::assertSame([self::EXCLUE], self::messages($page));
        self::assertTrue($this->exclueParId($division));
        self::assertSame('Saisir le ratio', $page->filter('#historique td.type button.ratio')->text());
    }

    #[TestDox('RG-93 — Après le clic : panneau à jour ouvert, message en haut du panneau et pas dans la liste, sélection sur « Réintégrer » de la même opération, usage unique')]
    public function testRG93PanneauOuvertEtSelection(): void
    {
        $sanofi = $this->sanofi();

        $page = $this->cliquer($this->panneau($sanofi), 'Exclure : '.self::DIVIDENDE);

        self::assertCount(1, $page->filter('dialog#dialogue-panneau[data-panneau-ouvert-value="true"] #panneau-titre'));
        self::assertCount(0, $page->filter('#messages p'));
        self::assertCount(1, $page->filter('#messages-panneau p'));
        // RG-93 : la région d'annonce aux lecteurs d'écran est servie vide, le contrôleur la remplit après l'ouverture.
        self::assertSame('', $page->filter('#annonce-panneau[role="status"]')->text());
        self::assertSame('Réintégrer : '.self::DIVIDENDE, $page->filter('button[data-panneau-focus]')->attr('aria-label'));

        $rechargee = $this->client->request('GET', '/ligne/'.$sanofi->getId());
        self::assertSame([], self::messages($rechargee));
        self::assertCount(0, $rechargee->filter('button[data-panneau-focus]'));
    }

    #[TestDox('RG-93 / RG-14 — Nom accessible « Exclure : <opération> du <date> », puis « Réintégrer : … » ; colonne « Calcul » en dernière position')]
    public function testRG93NomAccessible(): void
    {
        $sanofi = $this->sanofi();
        $avant = $this->panneau($sanofi);
        self::assertSame('Calcul', $avant->filter('#historique thead th')->last()->text());
        self::assertSame(
            ['Exclure : Transfert entrant du 05/01/2021', 'Exclure : '.self::DIVIDENDE, 'Exclure : Vente du 01/03/2024'],
            $avant->filter('td.calcul button')->each(static fn (Crawler $b): string => (string) $b->attr('aria-label')),
        );

        $apres = $this->cliquer($avant, 'Exclure : '.self::DIVIDENDE);

        self::assertSame('Réintégrer : '.self::DIVIDENDE, $apres->filter('tr.element.exclue td.calcul button')->attr('aria-label'));
        self::assertSame('Réintégrer', $apres->filter('tr.element.exclue td.calcul button')->text());
    }

    #[TestDox('RG-93 — Jeton de chaque bouton : champ complet « data-controller=csrf-protection » (jeton doublé par cookie, sans quoi la requête est refusée après un autre formulaire), identifiants uniques')]
    public function testRG93JetonDoubleParLeNavigateur(): void
    {
        $panneau = $this->panneau($this->sanofi());

        $jetons = $panneau->filter('td.calcul form input[name="panneau[_token]"]');

        self::assertCount(3, $jetons);
        $identifiants = $jetons->each(static function (Crawler $jeton): string {
            self::assertSame('csrf-protection', $jeton->attr('data-controller'));

            return (string) $jeton->attr('id');
        });
        self::assertSame($identifiants, array_values(array_unique($identifiants)));
    }

    #[TestDox('RG-93 / RG-77 — Tri et recherche de la liste repris dans l\'adresse d\'action et de retour')]
    public function testRG93TriEtRechercheConserves(): void
    {
        $sanofi = $this->sanofi();
        $panneau = $this->client->request('GET', '/ligne/'.$sanofi->getId().'?tri=gain.desc&q=sanofi', server: ['HTTP_TURBO_FRAME' => 'panneau']);

        $this->client->submit($this->bouton($panneau, 'Exclure : '.self::DIVIDENDE)->form());

        self::assertResponseRedirects('/ligne/'.$sanofi->getId().'?tri=gain.desc&q=sanofi');
        $page = $this->client->followRedirect();
        self::assertSame('sanofi', $page->filter('#recherche-texte')->attr('value'));
    }

    #[TestDox('RG-93 — Deux clics rapides, ou exclusion d\'une opération déjà exclue depuis un autre onglet : reste exclue, même message, aucune erreur')]
    public function testRG93DoubleExclusion(): void
    {
        $sanofi = $this->sanofi();
        $panneau = $this->panneau($sanofi);

        $this->cliquer($panneau, 'Exclure : '.self::DIVIDENDE);
        $page = $this->cliquer($panneau, 'Exclure : '.self::DIVIDENDE);

        self::assertSame([self::EXCLUE], self::messages($page));
        self::assertTrue($this->exclue($sanofi, TypeOperation::Dividende));
    }

    #[TestDox('RG-93 — Page expirée : rien n\'est modifié, le panneau affiche « La page a expiré… »')]
    public function testRG93PageExpiree(): void
    {
        $sanofi = $this->sanofi();
        $panneau = $this->panneau($sanofi);
        $this->expirerLaPage();

        $this->client->submit($this->bouton($panneau, 'Exclure : '.self::DIVIDENDE)->form());
        $page = $this->client->followRedirect();

        self::assertSame([PageExpiree::MESSAGE], self::messages($page));
        self::assertFalse($this->exclue($sanofi, TypeOperation::Dividende));
        self::assertSame('Sanofi', $page->filter('#panneau-titre')->text());
    }

    #[TestDox('RG-93 / RG-82 — Page de secours : même effet, la page est rechargée avec le message')]
    public function testRG93PageDeSecours(): void
    {
        $sanofi = $this->sanofi();
        $page = $this->client->request('GET', '/ligne/'.$sanofi->getId());

        $this->client->submit($this->bouton($page, 'Exclure : '.self::DIVIDENDE)->form());
        self::assertResponseRedirects('/ligne/'.$sanofi->getId());
        $apres = $this->client->followRedirect();

        self::assertSame([self::EXCLUE], self::messages($apres));
        self::assertTrue($this->exclue($sanofi, TypeOperation::Dividende));
    }

    #[TestDox('RG-93 / RG-04 — Réimport du même fichier sans suppression : opérations ignorées comme déjà importées, toujours exclues')]
    public function testRG93ReimportSansSuppression(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $this->importer(Classeur::titres(Jeu::titres()));
        $sanofi = $this->ligne(self::SANOFI);
        $this->cliquer($this->panneau($sanofi), 'Exclure : '.self::DIVIDENDE);
        $operations = $this->nombreOperations();

        $this->importer(Classeur::titres(Jeu::titres()));
        $this->importer(Classeur::operations(Jeu::operations()));

        self::assertSame($operations, $this->nombreOperations());
        self::assertTrue($this->exclue($sanofi, TypeOperation::Dividende));
    }

    #[TestDox('RG-93 / RG-32 — Achat exclu, import supprimé puis réimporté : l\'achat revient inclus (scénario)')]
    public function testRG93SuppressionPuisReimport(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $airLiquide = $this->ligne(Jeu::AIR_LIQUIDE);
        $this->cliquer($this->panneau($airLiquide), 'Exclure : Achat du 10/02/2021');
        self::assertSame(1, $this->nombreExclues());

        $this->supprimerImport($this->dernierImport());
        self::assertSame(0, $this->nombreOperations());
        $this->importer(Classeur::operations(Jeu::operations()));

        self::assertSame(9, $this->nombreOperations());
        self::assertSame(0, $this->nombreExclues());
    }

    #[TestDox('RG-93 — Suppression d\'un autre import : les exclusions des opérations restantes sont conservées')]
    public function testRG93SuppressionAutreImport(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $this->importer(Classeur::titres(Jeu::titres()));
        $this->cliquer($this->panneau($this->ligne(self::SANOFI)), 'Exclure : '.self::DIVIDENDE);
        $operations = $this->entityManager()->getRepository(Import::class)->findOneBy(['type' => TypeImport::Operations]);
        self::assertNotNull($operations);

        $this->supprimerImport($operations);

        self::assertTrue($this->exclue($this->ligne(self::SANOFI), TypeOperation::Dividende));
    }

    // RG-94 — Réintégration

    #[TestDox('RG-94 — Réintégrer le dividende de Sanofi : message, dividende de nouveau dans les flux, total perçu 2 797,30 €, sélection sur « Exclure » (scénario)')]
    public function testRG94Reintegrer(): void
    {
        $sanofi = $this->sanofi();
        $this->cliquer($this->panneau($sanofi), 'Exclure : '.self::DIVIDENDE);

        $page = $this->cliquer($this->panneau($sanofi), 'Réintégrer : '.self::DIVIDENDE);

        self::assertSame([self::REINTEGREE], self::messages($page));
        self::assertSame(['Transfert entrant', 'Dividende', 'Vente'], array_column(self::flux($page), 1));
        self::assertSame('2 797,30 €', $page->filter('#ligne-percu .valeur')->text());
        self::assertSame('Exclure : '.self::DIVIDENDE, $page->filter('button[data-panneau-focus]')->attr('aria-label'));
        self::assertFalse($this->exclue($sanofi, TypeOperation::Dividende));
    }

    #[TestDox('RG-94 — Réintégration d\'une opération déjà réintégrée depuis un autre onglet : reste incluse, même message')]
    public function testRG94DoubleReintegration(): void
    {
        $sanofi = $this->sanofi();
        $this->cliquer($this->panneau($sanofi), 'Exclure : '.self::DIVIDENDE);
        $panneau = $this->panneau($sanofi);

        $this->cliquer($panneau, 'Réintégrer : '.self::DIVIDENDE);
        $page = $this->cliquer($panneau, 'Réintégrer : '.self::DIVIDENDE);

        self::assertSame([self::REINTEGREE], self::messages($page));
        self::assertFalse($this->exclue($sanofi, TypeOperation::Dividende));
    }

    #[TestDox('RG-94 — Page expirée à la réintégration : l\'opération reste exclue, « La page a expiré… »')]
    public function testRG94PageExpiree(): void
    {
        $sanofi = $this->sanofi();
        $this->cliquer($this->panneau($sanofi), 'Exclure : '.self::DIVIDENDE);
        $panneau = $this->panneau($sanofi);
        $this->expirerLaPage();

        $this->client->submit($this->bouton($panneau, 'Réintégrer : '.self::DIVIDENDE)->form());
        $page = $this->client->followRedirect();

        self::assertSame([PageExpiree::MESSAGE], self::messages($page));
        self::assertTrue($this->exclue($sanofi, TypeOperation::Dividende));
    }

    #[TestDox('RG-94 / RG-95 — Exclure puis réintégrer : chiffres de la ligne et du portefeuille, flux, périodes et opérations exactement comme avant')]
    public function testRG94ExclurePuisReintegrerChiffresIdentiques(): void
    {
        $ligne = $this->toutesLesOperations();
        $exclusions = ['Vente du 01/01/2023', 'Achat du 01/02/2021', 'Division d\'actions du 01/01/2022', 'Dividende du 10/05/2022'];
        $avant = $this->empreinte($ligne);

        foreach ($exclusions as $operation) {
            $this->cliquer($this->panneau($ligne), 'Exclure : '.$operation);
        }
        self::assertNotSame($avant, $this->empreinte($ligne));
        foreach ($exclusions as $operation) {
            $this->cliquer($this->panneau($ligne), 'Réintégrer : '.$operation);
        }

        self::assertSame($avant, $this->empreinte($ligne));
    }

    // RG-98 / RG-37 — Opération ou ligne supprimée

    /**
     * @return iterable<string, array{bool}>
     */
    public static function sens(): iterable
    {
        yield 'RG-98 — exclusion' => [true];
        yield 'RG-98 — réintégration' => [false];
    }

    #[TestDox('RG-98 — Opération supprimée avec son import, ligne conservée : rien n\'est modifié, panneau de la ligne avec le message (scénario)')]
    #[DataProvider('sens')]
    public function testRG98OperationSupprimee(bool $exclusion): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);
        $principal = self::nouvelImport();
        $titres = self::nouvelImport();
        $this->enregistrer($ligne, [F::transfert($ligne, '2021-01-05', '30', '-2400.00', $principal), F::dividende($ligne, '2022-05-10', '100.80', $titres)]);
        if (!$exclusion) {
            $this->cliquer($this->panneau($ligne), 'Exclure : '.self::DIVIDENDE);
        }
        $panneau = $this->panneau($ligne);

        $this->supprimerImport($titres);
        $this->client->submit($this->bouton($panneau, ($exclusion ? 'Exclure : ' : 'Réintégrer : ').self::DIVIDENDE)->form());
        self::assertResponseRedirects('/ligne/'.$ligne->getId());
        $page = $this->client->followRedirect();

        self::assertSame([self::OPERATION_SUPPRIMEE], self::messages($page));
        self::assertSame('Sanofi', $page->filter('#panneau-titre')->text());
        self::assertSame(1, $this->nombreOperations());
        self::assertSame(0, $this->nombreExclues());
    }

    #[TestDox('RG-98 — Identifiant d\'une opération d\'une autre ligne : page introuvable, rien n\'est modifié')]
    public function testRG98AutreLigne(): void
    {
        $sanofi = $this->sanofi();
        $autre = F::ligne('Autre', 'FR0000000002');
        $this->enregistrer($autre, [F::achat($autre, '2025-01-01', '1', '-10', self::nouvelImport())]);
        $achat = $this->operations('FR0000000002')[0];

        foreach (['exclusion', 'reintegration'] as $action) {
            $this->client->request('POST', \sprintf('/ligne/%d/operation/%d/%s', $sanofi->getId(), $achat->getId(), $action));
            self::assertResponseStatusCodeSame(404);
        }
        self::assertSame(0, $this->nombreExclues());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function actions(): iterable
    {
        yield 'RG-37 — exclusion' => ['exclusion'];
        yield 'RG-37 — réintégration' => ['reintegration'];
    }

    #[TestDox('RG-37 — Exclusion ou réintégration sur une ligne supprimée avec son import : liste sans panneau, « Cette ligne n\'existe plus… »')]
    #[DataProvider('actions')]
    public function testRG37LigneSupprimee(string $action): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $sanofi = $this->ligne(self::SANOFI);
        $transfert = $this->operations(self::SANOFI)[0];
        $this->supprimerImport($this->dernierImport());

        $this->client->request('POST', \sprintf('/ligne/%d/operation/%d/%s', $sanofi->getId(), $transfert->getId(), $action));

        self::assertResponseRedirects('/');
        $page = $this->client->followRedirect();
        self::assertSame([LigneController::LIGNE_SUPPRIMEE], self::messages($page));
        self::assertCount(0, $page->filter('#panneau-titre'));
    }

    // RG-95 — Effet sur les calculs

    #[TestDox('RG-95 — Achat exclu (scénario LVMH) : quantité 10, total investi 1 500,00 €, valeur actuelle 2 000,00 € en dernière ligne des flux, gain +500,00 €, chiffre clé « Total investi » diminué de 1 000,00 €')]
    public function testRG95AchatExclu(): void
    {
        $ligne = F::ligne('LVMH', Jeu::LVMH, '200', '2026-11-30');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2021-01-05', '10', '-1000.00', $import), F::achat($ligne, '2024-02-01', '10', '-1500.00', $import)]);
        $avant = $this->client->request('GET', '/');
        self::assertSame('2 500,00 €', self::chiffre($avant, 'total-investi'));

        $page = $this->cliquer($this->panneau($ligne), 'Exclure : Achat du 05/01/2021');

        self::assertSame('10 actions', self::cellule($page, Jeu::LVMH, 'statut'));
        self::assertSame('1 500,00 €', self::cellule($page, Jeu::LVMH, 'total-investi'));
        self::assertSame('2 000,00 €', self::cellule($page, Jeu::LVMH, 'valeur-actuelle'));
        self::assertSame('+500,00 €', self::cellule($page, Jeu::LVMH, 'gain'));
        self::assertSame('1 500,00 €', self::chiffre($page, 'total-investi'));
        self::assertSame(['Achat', 'Valeur actuelle'], array_column(self::flux($page), 1));
        self::assertSame('2 000,00 €', array_column(self::flux($page), 2)[1]);
    }

    #[TestDox('RG-95 — Exclure un achat change la performance CW8 de la ligne et du portefeuille ; le réintégrer la rétablit')]
    public function testRG95ComparaisonCw8(): void
    {
        $ligne = F::ligne('LVMH', Jeu::LVMH, '200', '2026-11-30');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2021-01-05', '10', '-1000.00', $import), F::achat($ligne, '2024-02-01', '10', '-1500.00', $import)]);
        $this->conserverCoursCw8(['2021-01-05' => '50', '2024-02-01' => '100', '2026-11-30' => '150']);
        $tuiles = static fn (Crawler $page): array => [$page->filter('#ligne-cw8')->text(), $page->filter('#chiffre-cw8')->text()];
        $avant = $tuiles($this->client->request('GET', '/ligne/'.$ligne->getId()));
        self::assertStringStartsNotWith('CW8 à flux identiques —', $avant[0]);

        $exclu = $tuiles($this->cliquer($this->panneau($ligne), 'Exclure : Achat du 05/01/2021'));
        $retabli = $tuiles($this->cliquer($this->panneau($ligne), 'Réintégrer : Achat du 05/01/2021'));

        self::assertNotSame($avant[0], $exclu[0]);
        self::assertNotSame($avant[1], $exclu[1]);
        self::assertSame($avant, $retabli);
    }

    #[TestDox('RG-95 — Vente exclue : quantité conservée, ligne soldée redevenue détenue, sans cours connu « — » partout et reprise par l\'actualisation des cours (RG-16)')]
    public function testRG95VenteExclueSansCours(): void
    {
        $ligne = F::ligne('Sans cours', 'FR0000000011');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000', $import), F::vente($ligne, '2025-06-01', '10', '1100', $import)]);
        self::assertCount(0, self::lignesDetenuesDuPortefeuille());

        $page = $this->cliquer($this->panneau($ligne), 'Exclure : Vente du 01/06/2025');

        self::assertSame('10 actions', self::cellule($page, 'FR0000000011', 'statut'));
        foreach (['valeur-actuelle', 'gain', 'performance'] as $colonne) {
            self::assertSame('—', self::cellule($page, 'FR0000000011', $colonne));
        }
        foreach (['valeur-actuelle', 'gain-total', 'performance'] as $chiffre) {
            self::assertSame('—', self::chiffre($page, $chiffre));
        }
        self::assertCount(1, self::lignesDetenuesDuPortefeuille());
        self::assertSame(['Achat', 'Valeur actuelle'], array_column(self::flux($page), 1));
    }

    #[TestDox('RG-95 / RG-64 — Ligne redevenue détenue avec un ancien cours : valorisée à ce cours, mention « Cours du … » dans la liste')]
    public function testRG95AncienCours(): void
    {
        $recente = F::ligne('Récente', 'FR0000000012', '300', '2026-11-30');
        $ancienne = F::ligne('Ancienne', 'FR0000000013', '150', '2026-06-01');
        $import = self::nouvelImport();
        $this->enregistrer($recente, [F::achat($recente, '2025-01-01', '1', '-100', $import)]);
        $this->enregistrer($ancienne, [F::achat($ancienne, '2025-01-01', '10', '-1000', $import), F::vente($ancienne, '2025-03-01', '10', '1100', $import)]);

        $page = $this->cliquer($this->panneau($ancienne), 'Exclure : Vente du 01/03/2025');

        self::assertSame('1 500,00 €Cours du 01/06/2026', self::cellule($page, 'FR0000000013', 'valeur-actuelle'));
    }

    #[TestDox('RG-95 — Ligne devenue soldée par l\'exclusion de ses achats : « Soldée », valeur actuelle vide, plus de « Dernier cours », plus actualisée par « Actualiser les cours »')]
    public function testRG95LigneDevenueSoldee(): void
    {
        $ligne = F::ligne('LVMH', Jeu::LVMH, '200', '2026-11-30');
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000', self::nouvelImport())]);
        self::assertCount(1, $this->panneau($ligne)->filter('#ligne-dernier-cours'));

        $page = $this->cliquer($this->panneau($ligne), 'Exclure : Achat du 01/01/2025');

        self::assertSame('Soldée', self::cellule($page, Jeu::LVMH, 'statut'));
        self::assertSame('', self::cellule($page, Jeu::LVMH, 'valeur-actuelle'));
        self::assertCount(0, $page->filter('#ligne-dernier-cours'));
        self::assertCount(0, self::lignesDetenuesDuPortefeuille());
    }

    #[TestDox('RG-95 — Achat exclu mais vente conservée : quantité négative affichée à sa valeur, statut « Soldée »')]
    public function testRG95QuantiteNegative(): void
    {
        $ligne = F::ligne('LVMH', Jeu::LVMH);
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000', $import), F::vente($ligne, '2025-06-01', '4', '440', $import)]);

        $page = $this->cliquer($this->panneau($ligne), 'Exclure : Achat du 01/01/2025');

        self::assertSame('Soldée', self::cellule($page, Jeu::LVMH, 'statut'));
        self::assertSame('Soldée · Quantité détenue : -4', $page->filter('#resume')->text());
    }

    #[TestDox('RG-95 — Division sans ratio exclue (scénario NVIDIA) : plus de « (division à renseigner) », valeur actuelle, gain et performance calculés, ligne et portefeuille')]
    public function testRG95DivisionSansRatioExclue(): void
    {
        [$ligne] = $this->nvidia(null);
        $avant = $this->client->request('GET', '/');
        self::assertSame('—', self::chiffre($avant, 'performance'));

        $page = $this->cliquer($this->panneau($ligne), 'Exclure : Division d\'actions du 10/06/2024');

        self::assertSame('5 actions', self::cellule($page, Jeu::NVIDIA, 'statut'));
        self::assertNotSame('—', self::cellule($page, Jeu::NVIDIA, 'performance'));
        self::assertNotSame('—', self::chiffre($page, 'performance'));
        self::assertNotSame('—', self::chiffre($page, 'valeur-actuelle'));
        self::assertStringNotContainsString('division à renseigner', $page->filter('#resume')->text());
        self::assertNotSame('—', $page->filter('#ligne-capital .valeur')->text());
    }

    #[TestDox('RG-95 / RG-24 — Ratio saisi sur une division exclue : enregistré, sans effet tant qu\'elle reste exclue, pris en compte à sa réintégration')]
    public function testRG95RatioSurDivisionExclue(): void
    {
        [$ligne, $division] = $this->nvidia(null);
        $this->cliquer($this->panneau($ligne), 'Exclure : Division d\'actions du 10/06/2024');

        $boite = $this->client->request('GET', \sprintf('/ligne/%d/division/%d', $ligne->getId(), $division->getId()));
        $formulaire = $boite->filter(\sprintf('form[name="ratio_%d"]', $division->getId()))->form();
        $formulaire[\sprintf('ratio_%d[ratio]', $division->getId())] = '10';
        $this->client->submit($formulaire);
        $exclue = $this->client->followRedirect();

        $this->entityManager()->clear();
        self::assertSame('10.000000', $this->entityManager()->find(Operation::class, $division->getId())?->ratioDivision()?->value);
        self::assertSame('5 actions', self::cellule($exclue, Jeu::NVIDIA, 'statut'));

        $reintegree = $this->cliquer($this->panneau($ligne), 'Réintégrer : Division d\'actions du 10/06/2024');
        self::assertSame('50 actions', self::cellule($reintegree, Jeu::NVIDIA, 'statut'));
    }

    #[TestDox('RG-95 — Dividende exclu : absent du total perçu et du gain ; sans effet sur la quantité et le capital max engagé')]
    public function testRG95DividendeExclu(): void
    {
        $sanofi = $this->sanofi();
        $avant = $this->panneau($sanofi);
        $capital = $avant->filter('#ligne-capital .valeur')->text();

        $page = $this->cliquer($avant, 'Exclure : '.self::DIVIDENDE);

        self::assertSame('Soldée', self::cellule($page, self::SANOFI, 'statut'));
        self::assertSame('+296,50 €', self::cellule($page, self::SANOFI, 'gain'));
        self::assertSame($capital, $page->filter('#ligne-capital .valeur')->text());
    }

    #[TestDox('RG-95 — Périodes de détention recalculées sans les exclues : une vente totale exclue ne termine plus la période')]
    public function testRG95Periodes(): void
    {
        $sanofi = $this->sanofi();
        self::assertStringNotContainsString('aujourd\'hui', $this->panneau($sanofi)->filter('#periodes')->text());

        $page = $this->cliquer($this->panneau($sanofi), 'Exclure : Vente du 01/03/2024');

        self::assertStringContainsString('05/01/2021 → aujourd\'hui', $page->filter('#periodes')->text());
    }

    #[TestDox('RG-95 / RG-100 — Toutes les opérations d\'une ligne exclues : ligne conservée « Soldée », totaux à 0,00 €, gain 0,00 €, « — » pour performance et rendement, aucune période, « Aucun flux retenu pour le calcul. »')]
    public function testRG95ToutesLesOperationsExclues(): void
    {
        $sanofi = $this->sanofi();
        foreach (['Exclure : Transfert entrant du 05/01/2021', 'Exclure : '.self::DIVIDENDE, 'Exclure : Vente du 01/03/2024'] as $bouton) {
            $page = $this->cliquer($this->panneau($sanofi), $bouton);
        }

        self::assertCount(1, $page->filter('#lignes tr.ligne'));
        self::assertSame('Soldée', self::cellule($page, self::SANOFI, 'statut'));
        foreach (['total-investi' => '0,00 €', 'valeur-actuelle' => '', 'gain' => '0,00 €', 'performance' => '—'] as $colonne => $attendu) {
            self::assertSame($attendu, self::cellule($page, self::SANOFI, $colonne), $colonne);
        }
        self::assertSame('0,00 €', $page->filter('#ligne-percu .valeur')->text());
        self::assertSame('—', $page->filter('#ligne-rendement .valeur')->text());
        self::assertSame('0,00 €', $page->filter('#ligne-capital .valeur')->text());
        self::assertSame('Aucune période de détention.', $page->filter('#periodes .vide-section')->text());
        self::assertSame('Aucun flux retenu pour le calcul.', $page->filter('#flux-retenus .vide-section')->text());
        self::assertCount(0, $page->filter('#flux'));
        self::assertCount(3, $page->filter('#historique tr.element.exclue'));
        self::assertSame('Sanofi', $page->filter('#panneau-titre')->text());
        self::assertSame(1, $this->entityManager()->getRepository(Ligne::class)->count([]));
    }

    #[TestDox('RG-95 — Toutes les opérations de toutes les lignes exclues : chiffres clés à 0,00 € et « — », sans le message « Aucune ligne… »')]
    public function testRG95PortefeuilleEntierementExclu(): void
    {
        $sanofi = $this->sanofi();
        $lvmh = F::ligne('LVMH', Jeu::LVMH, '200', '2026-11-30');
        $this->enregistrer($lvmh, [F::achat($lvmh, '2025-01-01', '10', '-1000', self::nouvelImport())]);
        foreach (['Exclure : Transfert entrant du 05/01/2021', 'Exclure : '.self::DIVIDENDE, 'Exclure : Vente du 01/03/2024'] as $bouton) {
            $this->cliquer($this->panneau($sanofi), $bouton);
        }

        $page = $this->cliquer($this->panneau($lvmh), 'Exclure : Achat du 01/01/2025');

        foreach (['total-investi', 'total-percu', 'valeur-actuelle', 'gain-total'] as $chiffre) {
            self::assertSame('0,00 €', self::chiffre($page, $chiffre), $chiffre);
        }
        self::assertSame('—', self::chiffre($page, 'performance'));
        self::assertCount(0, $page->filter('#aucune-ligne'));
    }

    #[TestDox('RG-95 / RG-26 — Ordre par défaut selon les chiffres recalculés : une ligne devenue soldée passe après les détenues')]
    public function testRG95OrdreParDefaut(): void
    {
        $alpha = F::ligne('Alpha', 'FR0000000021', '300', '2026-11-30');
        $beta = F::ligne('Bêta', 'FR0000000022', '110', '2026-11-30');
        $import = self::nouvelImport();
        $this->enregistrer($alpha, [F::achat($alpha, '2025-01-01', '10', '-1000', $import)]);
        $this->enregistrer($beta, [F::achat($beta, '2025-01-01', '10', '-1000', $import)]);
        $noms = static fn (Crawler $page): array => $page->filter('#lignes tr.ligne td.instrument a')->each(static fn (Crawler $a): string => $a->text());
        self::assertSame(['Alpha', 'Bêta'], $noms($this->client->request('GET', '/')));

        $page = $this->cliquer($this->panneau($alpha), 'Exclure : Achat du 01/01/2025');

        self::assertSame(['Bêta', 'Alpha'], $noms($page));
    }

    #[TestDox('RG-95 / RG-83 — Chiffres clés du panneau identiques à ceux de la ligne dans la liste, exclusions comprises')]
    public function testRG95PanneauIdentiqueALaListe(): void
    {
        $ligne = F::ligne('LVMH', Jeu::LVMH, '200', '2026-11-30');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2021-01-05', '10', '-1000', $import), F::achat($ligne, '2024-02-01', '10', '-1500', $import), F::dividende($ligne, '2025-05-01', '40', $import)]);

        $page = $this->cliquer($this->panneau($ligne), 'Exclure : Achat du 05/01/2021');

        self::assertSame(self::cellule($page, Jeu::LVMH, 'performance'), $page->filter('#ligne-performance .valeur')->text());
        self::assertSame(self::cellule($page, Jeu::LVMH, 'gain'), $page->filter('#ligne-gain .valeur')->text());
        self::assertSame('Total investi : '.self::cellule($page, Jeu::LVMH, 'total-investi'), $page->filter('#ligne-rendement .total-investi')->text());
    }

    // RG-96 — Affichage

    #[TestDox('RG-96 — Achat exclu affiché (scénario) : à sa place, cases inchangées, montant sans couleur, « Exclue du calcul » et « Réintégrer », absent des flux retenus')]
    public function testRG96AchatExcluAffiche(): void
    {
        $ligne = F::ligne('LVMH', Jeu::LVMH, '200', '2026-11-30');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2021-01-05', '10', '-1000.00', $import), F::achat($ligne, '2024-02-01', '10', '-1500.00', $import)]);
        $avant = self::elements($this->panneau($ligne));

        $page = $this->cliquer($this->panneau($ligne), 'Exclure : Achat du 05/01/2021');

        self::assertSame($avant, self::elements($page));
        $exclue = $page->filter('#historique tr.element')->first();
        self::assertSame('montant nombre', trim((string) $exclue->filter('td.montant')->attr('class')));
        self::assertSame('Exclue du calcul', $exclue->filter('td.calcul .mention-exclue')->text());
        self::assertSame('Réintégrer', $exclue->filter('td.calcul button')->text());
        self::assertSame(['01/02/2024', '30/11/2026'], array_column(self::flux($page), 0));
        self::assertStringContainsString('negatif', (string) $page->filter('#historique tr.element')->eq(1)->filter('td.montant')->attr('class'));
    }

    #[TestDox('RG-96 — Pas d\'opacité réduite sur une opération exclue : le contraste de la ligne reste celui du texte courant')]
    public function testRG96SansOpaciteReduite(): void
    {
        $css = file_get_contents(__DIR__.'/../../assets/styles/app.css');

        self::assertIsString($css);
        self::assertDoesNotMatchRegularExpression('/(\.exclue|\.mention-exclue|td\.calcul)[^{]*\{[^}]*opacity/', $css);
    }

    // RG-97 — Signalement dans la liste

    #[TestDox('RG-97 — Une opération exclue : « FR0000120578 · FIC:xpar · 1 opération exclue » sous « Sanofi », sans le statut (scénario)')]
    public function testRG97UneOperationExclue(): void
    {
        $sanofi = $this->sanofi();

        $page = $this->cliquer($this->panneau($sanofi), 'Exclure : '.self::DIVIDENDE);

        self::assertSame('FR0000120578 · FIC:xpar · 1 opération exclue', self::cellule($page, self::SANOFI, 'details'));
    }

    #[TestDox('RG-97 — Aucune exclue : pas de mention ; plusieurs : « <n> opérations exclues » ; divisions et dividendes comptés ; hors de la recherche')]
    public function testRG97PluralEtAbsence(): void
    {
        $ligne = $this->toutesLesOperations();
        self::assertSame('FR0000000031 · FIC:xpar', self::cellule($this->client->request('GET', '/'), 'FR0000000031', 'details'));

        $this->cliquer($this->panneau($ligne), 'Exclure : '.self::DIVIDENDE);
        $page = $this->cliquer($this->panneau($ligne), 'Exclure : Division d\'actions du 01/01/2022');

        self::assertSame('FR0000000031 · FIC:xpar · 2 opérations exclues', self::cellule($page, 'FR0000000031', 'details'));
        self::assertStringNotContainsString('exclue', (string) $page->filter('tr.ligne[data-isin="FR0000000031"]')->attr('data-recherche'));
    }

    #[TestDox('RG-97 — Ligne sans symbole : « FR0000000032 · 1 opération exclue », sans « · » superflu')]
    public function testRG97SansSymbole(): void
    {
        $ligne = F::ligne('Sans symbole', 'FR0000000032', symbole: null);
        $this->enregistrer($ligne, [F::achat($ligne, '2026-06-01', '1', '-100', self::nouvelImport()), F::dividende($ligne, '2026-07-01', '5', self::nouvelImport())]);

        $page = $this->cliquer($this->panneau($ligne), 'Exclure : '.self::DIVIDENDE_SANS_SYMBOLE);

        self::assertSame('FR0000000032 · 1 opération exclue', self::cellule($page, 'FR0000000032', 'details'));
    }

    #[TestDox('RG-96 — Division exclue avec ratio : bouton « Modifier le ratio » toujours disponible')]
    public function testRG96ModifierLeRatioDUneDivisionExclue(): void
    {
        $ligne = $this->toutesLesOperations();

        $page = $this->cliquer($this->panneau($ligne), 'Exclure : Division d\'actions du 01/01/2022');

        self::assertSame('Modifier le ratio', $page->filter('#historique tr.element.exclue td.type button.ratio')->text());
    }

    #[TestDox('RG-95 — Tri par colonne selon les chiffres recalculés ; nom et symbole inchangés ; capital max engagé sans l\'achat exclu')]
    public function testRG95TriParColonneSymboleEtCapitalMax(): void
    {
        $grande = F::ligne('Grande', 'FR0000000051', '10', '2026-11-30');
        $petite = F::ligne('Petite', 'FR0000000052', '10', '2026-11-30');
        $import = self::nouvelImport();
        $this->enregistrer($grande, [F::achat($grande, '2021-01-05', '10', '-1000', $import), F::achat($grande, '2024-02-01', '10', '-1500', $import)]);
        $this->enregistrer($petite, [F::achat($petite, '2025-01-01', '10', '-1200', $import)]);
        $noms = static fn (Crawler $page): array => $page->filter('#lignes tr.ligne td.instrument a')->each(static fn (Crawler $a): string => $a->text());
        $avant = $this->panneau($grande);
        self::assertSame('2 500,00 €', $avant->filter('#ligne-capital .valeur')->text());
        $symbole = $avant->filter('.identifiants')->text();
        $this->client->request('GET', '/?tri=investi.desc');
        self::assertSame(['Grande', 'Petite'], $noms($this->client->getCrawler()));

        $this->cliquer($avant, 'Exclure : Achat du 05/01/2021');
        $this->cliquer($this->panneau($grande), 'Exclure : Achat du 01/02/2024');
        $page = $this->client->request('GET', '/ligne/'.$grande->getId().'?tri=investi.desc');

        self::assertSame(['Petite', 'Grande'], $noms($page));
        self::assertSame($symbole, $page->filter('.identifiants')->text());
        self::assertSame('Grande', $page->filter('#panneau-titre')->text());
    }

    #[TestDox('RG-95 — Capital max engagé recalculé après l\'exclusion d\'un seul achat')]
    public function testRG95CapitalMaxApresUnAchatExclu(): void
    {
        $ligne = F::ligne('Capital', 'FR0000000053', '10', '2026-11-30');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2021-01-05', '10', '-1000', $import), F::achat($ligne, '2024-02-01', '10', '-1500', $import)]);

        $page = $this->cliquer($this->panneau($ligne), 'Exclure : Achat du 05/01/2021');

        self::assertSame('1 500,00 €', $page->filter('#ligne-capital .valeur')->text());
    }

    // RG-100 — Aucun flux retenu

    #[TestDox('RG-100 — Ligne soldée qui n\'a que des divisions d\'actions : « Aucun flux retenu pour le calcul. » à la place du tableau')]
    public function testRG100UniquementDesDivisions(): void
    {
        $ligne = F::ligne('Division seule', 'FR0000000041');
        $this->enregistrer($ligne, [F::division($ligne, '2024-06-10', '2', self::nouvelImport())]);

        $panneau = $this->panneau($ligne);

        self::assertSame('Aucun flux retenu pour le calcul.', $panneau->filter('#flux-retenus .vide-section')->text());
        self::assertCount(0, $panneau->filter('#flux'));
    }

    #[TestDox('RG-100 — Ligne détenue sans cours : le tableau reste, avec la ligne « Valeur actuelle » à « — »')]
    public function testRG100LigneDetenueSansCours(): void
    {
        $ligne = F::ligne('Sans cours', 'FR0000000042');
        $this->enregistrer($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000', self::nouvelImport())]);

        $panneau = $this->panneau($ligne);

        self::assertCount(0, $panneau->filter('#flux-retenus .vide-section'));
        self::assertSame(['Achat', 'Valeur actuelle'], array_column(self::flux($panneau), 1));
    }

    // RG-99 — Avertissement à la suppression d'un import

    #[TestDox('RG-99 — Import dont deux opérations sont exclues : avertissement avec le nombre ; aucun sans exclusion ; compte limité à l\'import ; avant celui de RG-34 (scénario)')]
    public function testRG99Avertissement(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $this->importer(Classeur::titres(Jeu::titres()));
        $imports = $this->entityManager()->getRepository(Import::class);
        $operations = $imports->findOneBy(['type' => TypeImport::Operations]);
        $titres = $imports->findOneBy(['type' => TypeImport::OperationsSurTitres]);
        self::assertNotNull($operations);
        self::assertNotNull($titres);
        $confirmation = fn (Import $import): Crawler => $this->client->request('GET', '/imports/'.$import->getId().'/suppression');
        self::assertCount(0, $confirmation($operations)->filter('#avertissement-exclusions'));

        $air = $this->ligne(Jeu::AIR_LIQUIDE);
        $this->cliquer($this->panneau($air), 'Exclure : Achat du 10/02/2021');
        $this->cliquer($this->panneau($air), 'Exclure : Achat du 15/03/2022');
        $this->cliquer($this->panneau($this->ligne(self::SANOFI)), 'Exclure : '.self::DIVIDENDE);

        self::assertSame(
            'Opération(s) exclue(s) du calcul : 2. Si vous réimportez ce fichier, elles y seront de nouveau incluses.',
            $confirmation($operations)->filter('#avertissement-exclusions')->text(),
        );
        self::assertSame(
            'Opération(s) exclue(s) du calcul : 1. Si vous réimportez ce fichier, elles y seront de nouveau incluses.',
            $confirmation($titres)->filter('#avertissement-exclusions')->text(),
        );

        // Un import plus récent a ignoré des opérations (RG-34) : les deux avertissements, celui de RG-99 d'abord.
        $this->importer(Classeur::operations(Jeu::operations()));
        $html = $confirmation($operations)->html();
        self::assertStringContainsString('id="avertissement"', $html);
        self::assertLessThan((int) strpos($html, 'id="avertissement"'), (int) strpos($html, 'id="avertissement-exclusions"'));
    }

    /**
     * Sanofi : transfert entrant du 05/01/2021, dividende du 10/05/2022, vente du 01/03/2024 (ligne soldée).
     */
    private function sanofi(): Ligne
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::transfert($ligne, '2021-01-05', '30', '-2400.00', $import),
            F::dividende($ligne, '2022-05-10', '100.80', $import),
            F::vente($ligne, '2024-03-01', '30', '2696.50', $import),
        ]);

        return $ligne;
    }

    /**
     * Une ligne détenue avec les cinq types d'opération.
     */
    private function toutesLesOperations(): Ligne
    {
        $ligne = F::ligne('Toutes', 'FR0000000031', '20', '2026-11-30');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            F::transfert($ligne, '2021-01-05', '10', '-1000', $import),
            F::achat($ligne, '2021-02-01', '10', '-1000', $import),
            F::division($ligne, '2022-01-01', '2', $import),
            F::dividende($ligne, '2022-05-10', '100.80', $import),
            F::vente($ligne, '2023-01-01', '5', '800', $import),
        ]);

        return $ligne;
    }

    /**
     * @return array{Ligne, Operation}
     */
    private function nvidia(?string $ratio): array
    {
        $ligne = F::ligne('NVIDIA Corp.', Jeu::NVIDIA, '150', '2026-11-28');
        $import = self::nouvelImport();
        $division = F::division($ligne, '2024-06-10', $ratio, $import);
        $this->enregistrer($ligne, [F::achat($ligne, '2023-01-10', '5', '-925.30', $import), $division]);

        return [$ligne, $division];
    }

    /**
     * @return array<int, PerformanceLigne>
     */
    private static function lignesDetenuesDuPortefeuille(): array
    {
        return array_filter(static::getContainer()->get(Portefeuille::class)->lignes(), static fn (PerformanceLigne $p): bool => $p->estDetenue());
    }

    /**
     * Panneau servi seul, dans son cadre Turbo, comme à l'ouverture depuis la liste.
     */
    private function panneau(Ligne $ligne): Crawler
    {
        $crawler = $this->client->request('GET', '/ligne/'.$ligne->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    private function bouton(Crawler $page, string $nomAccessible): Crawler
    {
        $bouton = $page->filter(\sprintf('button[aria-label="%s"]', $nomAccessible));
        self::assertCount(1, $bouton, $nomAccessible);

        return $bouton;
    }

    /**
     * Clic sur un bouton du panneau, puis page à jour, panneau ouvert, comme après la visite Turbo.
     */
    private function cliquer(Crawler $panneau, string $nomAccessible): Crawler
    {
        $this->client->submit($this->bouton($panneau, $nomAccessible)->form());
        self::assertResponseRedirects();

        return $this->client->followRedirect();
    }

    private function exclue(Ligne $ligne, TypeOperation $type): bool
    {
        return (bool) $this->entityManager()->getConnection()->fetchOne(
            'SELECT exclue_du_calcul FROM operation WHERE ligne_id = :ligne AND type = :type',
            ['ligne' => $ligne->getId(), 'type' => $type->value],
        );
    }

    private function exclueParId(Operation $operation): bool
    {
        return (bool) $this->entityManager()->getConnection()->fetchOne('SELECT exclue_du_calcul FROM operation WHERE id = :id', ['id' => $operation->getId()]);
    }

    private function nombreExclues(): int
    {
        return $this->entityManager()->getRepository(Operation::class)->count(['exclueDuCalcul' => true]);
    }

    /**
     * Tout ce que la page montre des chiffres, comparé avant et après exclure puis réintégrer.
     */
    private function empreinte(Ligne $ligne): string
    {
        $page = $this->client->request('GET', '/ligne/'.$ligne->getId());

        return implode('|', [
            $page->filter('#chiffres-cles')->text(),
            $page->filter('#lignes')->text(),
            $page->filter('#chiffres-ligne')->text(),
            $page->filter('#resume')->text(),
            $page->filter('#periodes')->text(),
            $page->filter('#flux-retenus')->text(),
            $page->filter('#historique')->text(),
        ]);
    }

    private static function chiffre(Crawler $crawler, string $nom): string
    {
        return $crawler->filter(\sprintf('#chiffre-%s dd', $nom))->first()->text();
    }

    /**
     * @return list<list<string>> date, libellé, montant
     */
    private static function flux(Crawler $crawler): array
    {
        return $crawler->filter('#flux tr.flux')->each(static fn (Crawler $tr): array => [$tr->filter('td.date')->text(), $tr->filter('td.libelle')->text(), $tr->filter('td.montant')->text()]);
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
}
