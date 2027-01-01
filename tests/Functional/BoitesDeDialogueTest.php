<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Controller\LigneController;
use App\Entity\Import;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Form\PageExpiree;
use App\Form\RatioDivisionType;
use App\Import\ImportRefuse;
use App\Import\SuppressionImport;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use App\Tests\Support\JeuDEssai as Jeu;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Côté serveur des boîtes de dialogue (RG-41 à RG-47) : contenu, boutons, pages de secours, refus en 422.
 * Le JavaScript (ouverture, Échap, pannes, traitement en cours) est vérifié dans un navigateur : tests/Navigateur/.
 * « Cn » renvoie au n-ième cas limite de la proposition (confirmer-par-boite-de-dialogue).
 */
final class BoitesDeDialogueTest extends TestFonctionnel
{
    private const string PAGE_EXPIREE = PageExpiree::MESSAGE;

    /**
     * @return iterable<string, array{string}>
     */
    public static function boites(): iterable
    {
        yield 'suppression d\'un import' => ['suppression'];
        yield 'import d\'un fichier' => ['import'];
        yield 'ratio d\'une division' => ['ratio'];
    }

    // RG-41 — Boîte commune

    #[DataProvider('boites')]
    #[TestDox('RG-41 — Même présentation partout : titre, contenu, bouton de l\'action et « Annuler », ouverture sans effet (scénario)')]
    public function testRG41PresentationCommune(string $boite): void
    {
        $b = $this->preparer($boite);
        $operations = $this->nombreOperations();
        $imports = $this->entityManager()->getRepository(Import::class)->count([]);

        $crawler = $this->client->request('GET', $b['url']);

        self::assertResponseStatusCodeSame(200);
        self::assertCount(1, $crawler->filter('turbo-frame#boite[target="_top"]'));
        self::assertSame($b['titre'], $crawler->filter('#boite-titre')->text());
        self::assertCount(1, $crawler->filter('turbo-frame#boite .boite-contenu'));
        self::assertSame($b['action'], $crawler->filter('turbo-frame#boite [data-boite-action]')->text());
        self::assertSame('Annuler', $crawler->filter('turbo-frame#boite button#annuler')->text());
        // L'envoi part de l'adresse de la boîte, pas de celle de la page qui la contient (action explicite).
        self::assertSame($b['url'], $crawler->filter('turbo-frame#boite [data-boite-action]')->closest('form')?->attr('action'));
        self::assertSame($operations, $this->nombreOperations());
        self::assertSame($imports, $this->entityManager()->getRepository(Import::class)->count([]));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function selectionsInitiales(): iterable
    {
        yield 'RG-45 — « Annuler » sélectionné' => ['suppression', '#annuler[autofocus]'];
        yield 'RG-46 — champ de fichier sélectionné' => ['import', 'input[type=file][autofocus]'];
        yield 'RG-47 — champ du ratio sélectionné' => ['ratio', 'input[type=text][autofocus]'];
    }

    #[DataProvider('selectionsInitiales')]
    #[TestDox('RG-45, RG-46, RG-47 — Sélection à l\'ouverture')]
    public function testSelectionALOuverture(string $boite, string $selecteur): void
    {
        $crawler = $this->client->request('GET', $this->preparer($boite)['url']);

        self::assertCount(1, $crawler->filter('turbo-frame#boite [autofocus]'));
        self::assertCount(1, $crawler->filter($selecteur));
    }

    #[TestDox('RG-41 — Aucune page ordinaire ne contient turbo-frame#boite (D2) : liste, imports, historique')]
    public function testRG41AucunePageOrdinaireNeContientLeCadre(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $this->importer(Classeur::titres(Jeu::titres()));
        $idNvidia = $this->ligne(Jeu::NVIDIA)->getId();

        foreach (['/', '/imports', '/ligne/'.$idNvidia] as $adresse) {
            $crawler = $this->client->request('GET', $adresse);
            self::assertResponseIsSuccessful();
            self::assertCount(0, $crawler->filter('turbo-frame#boite'), $adresse);
            self::assertCount(1, $crawler->filter('dialog[data-controller="boite"]'), $adresse);
        }
        // Les boîtes sont ouvertes par des formulaires GET, jamais par un lien que Turbo précharge au survol.
        self::assertCount(0, $crawler->filter('a[href*="/division/"]'));
    }

    // RG-43 — Page de secours

    #[DataProvider('boites')]
    #[TestDox('RG-43 — Page de secours : même adresse, page entière, « Annuler » revient à la page d\'origine, rien n\'est modifié (scénario, C9)')]
    public function testRG43SecoursAnnuler(string $boite): void
    {
        $b = $this->preparer($boite);
        $operations = $this->nombreOperations();

        $crawler = $this->client->request('GET', $b['url']);
        self::assertStringContainsString('<html', (string) $this->client->getResponse()->getContent());
        self::assertSame($b['titre'], $crawler->filter('title')->text());
        $this->client->submit($crawler->selectButton('Annuler')->form());

        self::assertResponseStatusCodeSame(200);
        self::assertSame($b['retour'], $this->client->getRequest()->getPathInfo());
        self::assertSame($operations, $this->nombreOperations());
    }

    #[TestDox('RG-43 — Page de secours, suppression : mêmes contrôles et effets (C9)')]
    public function testRG43SecoursSuppression(): void
    {
        $b = $this->preparer('suppression');

        $crawler = $this->client->request('GET', $b['url']);
        $this->client->submit($crawler->selectButton('Confirmer la suppression')->form());

        self::assertResponseRedirects('/imports');
        self::assertSame(['Import supprimé : 9 opération(s) et 4 ligne(s) supprimée(s).'], self::messages($this->client->followRedirect()));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-43 — Page de secours, import : mêmes contrôles et effets, erreur affichée sur la page (C9)')]
    public function testRG43SecoursImport(): void
    {
        $crawler = $this->client->request('GET', '/import');
        $refus = $this->client->submit($crawler->selectButton('Importer')->form());

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['Choisissez un fichier à importer.'], self::messages($refus));
        self::assertSame('Importer des exports', $refus->filter('#boite-titre')->text());
        self::assertSame(0, $this->nombreOperations());

        $resultat = $this->importer(Classeur::operations(Jeu::operations()));

        self::assertSame(['9 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($resultat));
    }

    #[TestDox('RG-43 — Page de secours, ratio : mêmes contrôles et effets, erreur affichée sur la page (C9)')]
    public function testRG43SecoursRatio(): void
    {
        $b = $this->preparer('ratio');
        $crawler = $this->client->request('GET', $b['url']);
        $formulaire = $crawler->selectButton('Enregistrer')->form();
        $nom = $formulaire->getName();

        $formulaire[$nom.'[ratio]'] = 'abc';
        $refus = $this->client->submit($formulaire);
        self::assertResponseStatusCodeSame(422);
        self::assertSame([RatioDivisionType::RATIO_INVALIDE], self::messages($refus));

        $formulaire[$nom.'[ratio]'] = '20';
        $this->client->submit($formulaire);
        self::assertResponseRedirects($b['retour']);
        self::assertSame(['Ratio de division enregistré.'], self::messages($this->client->followRedirect()));
    }

    #[TestDox('RG-24 — C9 : ratio refusé, le champ est relié au message de la boîte et signalé en erreur ; rien avant l\'envoi ni sur une page expirée')]
    public function testRG24ChampRelieALErreur(): void
    {
        $url = $this->preparer('ratio')['url'];
        $boite = $this->client->request('GET', $url);
        $champ = 'input[type=text]';

        self::assertSame([null, null], self::aria($boite, $champ));

        $formulaire = $boite->selectButton('Enregistrer')->form();
        $formulaire[$formulaire->getName().'[ratio]'] = 'abc';

        self::assertSame(['erreurs', 'true'], self::aria($this->client->submit($formulaire), $champ));

        $this->expirerLaPage();

        self::assertSame([null, null], self::aria($this->client->submit($formulaire), $champ));
    }

    // RG-43 — Action envoyée deux fois sur la page de secours (C10)

    #[TestDox('RG-43, RG-35 — Page de secours, suppression envoyée deux fois : rien de plus n\'est supprimé (C10)')]
    public function testRG43DoubleEnvoiSuppression(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $this->importer(Classeur::titres(Jeu::titres()));
        $titres = $this->dernierImport();
        $formulaire = $this->client->request('GET', '/imports/'.$titres->getId().'/suppression')->selectButton('Confirmer la suppression')->form();

        $this->client->submit($formulaire);
        self::assertResponseRedirects('/imports');
        $this->client->followRedirect();
        $this->client->submit($formulaire);

        self::assertResponseRedirects('/imports');
        self::assertSame([SuppressionImport::DEJA_SUPPRIME], self::messages($this->client->followRedirect()));
        self::assertSame(9, $this->nombreOperations());
    }

    #[TestDox('RG-43, RG-04 — Page de secours, import envoyé deux fois : un second import à 0 opération, aucune opération en double (C10)')]
    public function testRG43DoubleEnvoiImport(): void
    {
        $formulaire = $this->client->request('GET', '/import')->selectButton('Importer')->form();
        $champ = $formulaire['import[fichiers][0]'];
        self::assertInstanceOf(\Symfony\Component\DomCrawler\Field\FileFormField::class, $champ);
        $champ->upload(Classeur::operations(Jeu::operations()));

        $this->client->submit($formulaire);
        $this->client->submit($formulaire);

        self::assertSame(9, $this->nombreOperations());
        $imports = $this->client->request('GET', '/imports')->filter('tr.import td.importees')->each(static fn (Crawler $c): string => $c->text());
        self::assertSame(['0', '9'], $imports);
    }

    #[TestDox('RG-43, RG-04 — Page de secours, ratio envoyé deux fois : même ratio, aucune opération en double (C10)')]
    public function testRG43DoubleEnvoiRatio(): void
    {
        $b = $this->preparer('ratio');
        $operations = $this->nombreOperations();
        $formulaire = $this->client->request('GET', $b['url'])->selectButton('Enregistrer')->form();
        $formulaire[$formulaire->getName().'[ratio]'] = '20';

        $this->client->submit($formulaire);
        $this->client->submit($formulaire);

        self::assertResponseRedirects($b['retour']);
        self::assertSame($operations, $this->nombreOperations());
        self::assertSame('20.000000', $this->division()->ratioDivision()?->value);
    }

    // RG-45 — Suppression d'un import

    #[TestDox('RG-45 — Ouverture de la confirmation : bouton « Supprimer » = formulaire GET vers la boîte, rien n\'est supprimé (scénario)')]
    public function testRG45Ouverture(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $id = $this->dernierImport()->getId();

        $imports = $this->client->request('GET', '/imports');

        $formulaire = $imports->filter('tr.import form[data-turbo-frame="boite"][method="get"]');
        self::assertCount(1, $formulaire);
        self::assertSame('/imports/'.$id.'/suppression', $formulaire->attr('action'));
        self::assertSame('Supprimer', $formulaire->filter('button')->text());
        self::assertCount(0, $imports->filter('a[href*="suppression"]'));
        $confirmation = $this->client->request('GET', '/imports/'.$id.'/suppression');
        self::assertSame('Supprimer un import', $confirmation->filter('#boite-titre')->text());
        self::assertSame(9, $this->nombreOperations());
    }

    #[TestDox('RG-45, RG-34 — Nombres du moment de l\'ouverture : un ratio saisi entre-temps est compté (C26)')]
    public function testRG45NombresDuMomentDuClic(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $this->importer(Classeur::titres(Jeu::titres()));
        $titres = $this->dernierImport();
        $adresse = '/imports/'.$titres->getId().'/suppression';
        self::assertStringContainsString('0 ratio(s) de division saisi(s)', $this->client->request('GET', $adresse)->filter('#confirmation')->text());

        $division = $this->division();
        $saisie = $this->client->request('GET', \sprintf('/ligne/%d/division/%d', $division->ligne->getId(), $division->getId()))->selectButton('Enregistrer')->form();
        $saisie[$saisie->getName().'[ratio]'] = '10';
        $this->client->submit($saisie);

        self::assertStringContainsString('1 ratio(s) de division saisi(s)', $this->client->request('GET', $adresse)->filter('#confirmation')->text());
    }

    #[TestDox('RG-45 — Import n\'ayant créé aucune opération : nombres à 0 (C27)')]
    public function testRG45ImportSansOperation(): void
    {
        $this->importer(Classeur::operations([]));

        $crawler = $this->client->request('GET', '/imports/'.$this->dernierImport()->getId().'/suppression');

        self::assertStringContainsString('Seront supprimés : 0 opération(s), 0 ratio(s) de division saisi(s), 0 effet(s) d\'événement de titres saisi(s) et 0 ligne(s) sans autre opération.', $crawler->filter('#confirmation')->text());
    }

    #[TestDox('RG-32, RG-45 — Suppression confirmée : retour à la page « Imports » à jour avec le message (C28)')]
    public function testRG32SuppressionConfirmee(): void
    {
        $b = $this->preparer('suppression');

        $this->client->submit($this->client->request('GET', $b['url'])->selectButton('Confirmer la suppression')->form());

        self::assertResponseRedirects('/imports');
        $crawler = $this->client->followRedirect();
        self::assertSame(['Import supprimé : 9 opération(s) et 4 ligne(s) supprimée(s).'], self::messages($crawler));
        self::assertCount(1, $crawler->filter('#aucun-import'));
    }

    #[TestDox('RG-35, RG-45 — Import déjà supprimé à l\'ouverture comme à la confirmation : pas de boîte, page « Imports » et message (C29)')]
    public function testRG35DejaSupprime(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $import = $this->dernierImport();
        $id = $import->getId();
        $confirmation = $this->client->request('GET', '/imports/'.$id.'/suppression');
        $this->supprimerImport($import);

        $this->client->submit($confirmation->selectButton('Confirmer la suppression')->form());
        self::assertResponseRedirects('/imports');
        self::assertSame([SuppressionImport::DEJA_SUPPRIME], self::messages($this->client->followRedirect()));

        $this->client->request('GET', '/imports/'.$id.'/suppression');
        self::assertResponseRedirects('/imports');
        $crawler = $this->client->followRedirect();
        self::assertSame([SuppressionImport::DEJA_SUPPRIME], self::messages($crawler));
        self::assertCount(0, $crawler->filter('turbo-frame#boite'));
    }

    #[TestDox('RG-31, RG-45 — Session expirée à la confirmation : rien n\'est supprimé, message de page expirée sur la page « Imports » (C30)')]
    public function testRG31SessionExpireeALaConfirmation(): void
    {
        $b = $this->preparer('suppression');
        $confirmation = $this->client->request('GET', $b['url']);
        $this->expirerLaPage();

        $this->client->submit($confirmation->selectButton('Confirmer la suppression')->form());

        self::assertResponseRedirects('/imports');
        self::assertSame([self::PAGE_EXPIREE], self::messages($this->client->followRedirect()));
        self::assertSame(9, $this->nombreOperations());
    }

    // RG-46 — Import

    #[TestDox('RG-46 — Liste des lignes : bouton « Importer » = formulaire GET vers la boîte, plus de champ de fichier dans la page ; aussi sans aucune ligne (C31)')]
    public function testRG46BoutonImporter(): void
    {
        $vide = $this->client->request('GET', '/');
        self::assertCount(1, $vide->filter('#aucune-ligne'));
        $this->controlerBoutonImporter($vide);

        $this->importer(Classeur::operations(Jeu::operations()));
        $this->controlerBoutonImporter($this->client->request('GET', '/'));
    }

    #[TestDox('RG-46 — Boîte : intitulée « Importer des exports », champ « Exports du courtier (.xlsx) » et bouton « Importer »')]
    public function testRG46Contenu(): void
    {
        $crawler = $this->client->request('GET', '/import');

        self::assertSame('Importer des exports', $crawler->filter('#boite-titre')->text());
        self::assertSame('Exports du courtier (.xlsx)', $crawler->filter('turbo-frame#boite label')->text());
        self::assertCount(1, $crawler->filter('turbo-frame#boite input[type=file]'));
        self::assertSame('Importer', $crawler->filter('turbo-frame#boite [data-boite-action]')->text());
    }

    #[TestDox('RG-46 — Import depuis la boîte : « 9 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » sur la liste à jour (scénario)')]
    public function testRG46Import(): void
    {
        $crawler = $this->importer(Classeur::operations(Jeu::operations()));

        self::assertSame(['9 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertCount(4, $crawler->filter('tr.ligne'));
    }

    // RG-47 — Ratio

    #[TestDox('RG-47 — Historique : un bouton « Saisir le ratio » ou « Modifier le ratio » par division, plus de champ ; chaque boîte agit sur la sienne (scénario, C33)')]
    public function testRG47BoutonsParDivision(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', Jeu::NVIDIA, '150', '2026-11-28');
        $import = self::nouvelImport();
        $sansRatio = F::division($ligne, '2022-06-10', null, $import);
        $avecRatio = F::division($ligne, '2024-06-10', '10', $import);
        $this->enregistrer($ligne, [F::achat($ligne, '2021-01-10', '5', '-925.30', $import), $sansRatio, $avecRatio]);

        $historique = $this->client->request('GET', '/ligne/'.$ligne->getId());

        self::assertCount(0, $historique->filter('#operations input[type=text]'));
        $formulaires = $historique->filter('td.type form[data-turbo-frame="boite"]');
        self::assertCount(2, $formulaires);
        self::assertSame(['Saisir le ratio', 'Modifier le ratio'], $formulaires->each(static fn (Crawler $f): string => $f->filter('button')->text()));
        $adresses = $formulaires->each(static fn (Crawler $f): ?string => $f->attr('action'));
        self::assertSame([\sprintf('/ligne/%d/division/%d', $ligne->getId(), $sansRatio->getId()), \sprintf('/ligne/%d/division/%d', $ligne->getId(), $avecRatio->getId())], $adresses);

        $premiere = $this->client->request('GET', (string) $adresses[0]);
        self::assertSame('Ratio de la division du 10/06/2022', $premiere->filter('#boite-titre')->text());
        self::assertNull($premiere->filter('input[type=text]')->attr('value'));
        $seconde = $this->client->request('GET', (string) $adresses[1]);
        self::assertSame('Ratio de la division du 10/06/2024', $seconde->filter('#boite-titre')->text());
        self::assertSame('10', $seconde->filter('input[type=text]')->attr('value'));
    }

    #[TestDox('RG-47 — Modifier un ratio : « Ratio de la division du 10/06/2024 », champ « Nombre d\'actions obtenues pour 1 action » prérempli (scénario)')]
    public function testRG47ModifierUnRatio(): void
    {
        $crawler = $this->client->request('GET', $this->preparer('ratio')['url']);

        self::assertSame('Ratio de la division du 10/06/2024', $crawler->filter('#boite-titre')->text());
        self::assertSame('Nombre d\'actions obtenues pour 1 action', $crawler->filter('turbo-frame#boite label')->text());
        self::assertSame('10', $crawler->filter('input[type=text]')->attr('value'));
    }

    #[TestDox('RG-47, RG-24 — Champ vidé puis « Enregistrer » : ratio effacé, « Ratio de division enregistré. », le bouton redevient « Saisir le ratio » (C32)')]
    public function testRG47ChampVide(): void
    {
        $b = $this->preparer('ratio');
        $formulaire = $this->client->request('GET', $b['url'])->selectButton('Enregistrer')->form();
        $formulaire[$formulaire->getName().'[ratio]'] = '';

        $this->client->submit($formulaire);

        self::assertResponseRedirects($b['retour']);
        $historique = $this->client->followRedirect();
        self::assertSame(['Ratio de division enregistré.'], self::messages($historique));
        self::assertNull($this->division()->ratioDivision());
        self::assertSame('Saisir le ratio', $historique->filter('td.type form button')->text());
    }

    // RG-37, RG-38 — Ligne ou division supprimée entre-temps

    #[TestDox('RG-37, RG-47 — Ligne supprimée entre-temps, à l\'ouverture de la boîte : pas de boîte, liste des lignes et message (C34)')]
    public function testRG37LigneSupprimeeALOuverture(): void
    {
        $b = $this->preparer('ratio');
        $this->supprimerImport($this->dernierImport());

        $this->client->request('GET', $b['url']);

        self::assertResponseRedirects('/');
        self::assertSame([LigneController::LIGNE_SUPPRIMEE], self::messages($this->client->followRedirect()));
    }

    #[TestDox('RG-38, RG-47 — Division supprimée entre-temps, à l\'ouverture de la boîte : pas de boîte, historique et message (C34)')]
    public function testRG38DivisionSupprimeeALOuverture(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', Jeu::NVIDIA, '150', '2026-11-28');
        $importAchat = self::nouvelImport();
        $importDivision = self::nouvelImport();
        $division = F::division($ligne, '2024-06-10', null, $importDivision);
        $this->enregistrer($ligne, [F::achat($ligne, '2023-01-10', '5', '-925.30', $importAchat), $division]);
        $adresse = \sprintf('/ligne/%d/division/%d', $ligne->getId(), $division->getId());
        $this->supprimerImport($importDivision);

        $this->client->request('GET', $adresse);

        self::assertResponseRedirects('/ligne/'.$ligne->getId());
        self::assertSame([LigneController::DIVISION_SUPPRIMEE], self::messages($this->client->followRedirect()));
    }

    // RG-44 — Saisie refusée

    /**
     * @return iterable<string, array{string}>
     */
    public static function ratiosRefuses(): iterable
    {
        yield 'RG-44 — 0 (scénario)' => ['0'];
        yield 'RG-44 — « abc »' => ['abc'];
        yield 'RG-44 — négatif' => ['-2'];
    }

    #[DataProvider('ratiosRefuses')]
    #[TestDox('RG-44 — Ratio refusé : boîte réaffichée en 422 avec la valeur saisie et le message, ratio inchangé (C12)')]
    public function testRG44RatioRefuse(string $saisie): void
    {
        $b = $this->preparer('ratio');
        $formulaire = $this->client->request('GET', $b['url'])->selectButton('Enregistrer')->form();
        $formulaire[$formulaire->getName().'[ratio]'] = $saisie;

        $crawler = $this->client->submit($formulaire);

        self::assertResponseStatusCodeSame(422);
        self::assertCount(1, $crawler->filter('turbo-frame#boite'));
        self::assertSame($saisie, $crawler->filter('input[type=text]')->attr('value'));
        self::assertSame([RatioDivisionType::RATIO_INVALIDE], self::messages($crawler));
        self::assertSame('10.000000', $this->division()->ratioDivision()?->value);
    }

    /**
     * @return iterable<string, array{\Closure(): string, string}>
     */
    public static function fichiersRefuses(): iterable
    {
        yield 'RG-02 — fichier CSV' => [static fn (): string => Classeur::fichierBrut("ID;Date\n1;05/01/2021\n", '.csv'), ImportRefuse::FICHIER_NON_RECONNU];
        yield 'RG-03 — type « Coupon »' => [static fn (): string => Classeur::operations([Classeur::operation('1003', '15/03/2022', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Coupon', 3, '150.00 EUR', 10)]), 'Import refusé : ligne 2 du fichier'];
        yield 'RG-20 — fichier de plus de 2 Mo' => [static fn (): string => Classeur::aLaTaille(Classeur::operations(Jeu::operations()), 3 * 1024 * 1024), ImportRefuse::FICHIER_TROP_VOLUMINEUX];
        yield 'RG-21 — ID d\'opération vide' => [static fn (): string => Classeur::operations([Classeur::operation('', '05/01/2021', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Acheter', 1, '80.00 EUR', -81)]), 'ID d\'opération manquant'];
        yield 'RG-29 — code ISIN trop long' => [static fn (): string => Classeur::operations([Classeur::operation('1001', '05/01/2021', 'Sanofi', 'SAN:xpar', 'FR00001205789', 'EUR', 'Acheter', 1, '80.00 EUR', -81.0)]), 'code ISIN trop long'];
        yield 'RG-07 — taux de change indisponible' => [static fn (): string => Classeur::operations([Classeur::operation('2001', '07/03/2026', 'NVIDIA Corp.', 'NVDA:xnas', Jeu::NVIDIA, 'USD', 'Transfert entrant', 10, '100.00 USD', '-')]), 'taux de change USD du 07/03/2026 indisponible'];
    }

    /**
     * @param \Closure(): string $fichier
     */
    #[DataProvider('fichiersRefuses')]
    #[TestDox('RG-44 — Fichier refusé ou taux indisponible : boîte réaffichée en 422 avec le message existant, aucune opération, fichier à choisir de nouveau (C13)')]
    public function testRG44FichierRefuse(\Closure $fichier, string $message): void
    {
        $crawler = $this->importer($fichier());

        self::assertResponseStatusCodeSame(422);
        self::assertCount(1, $crawler->filter('turbo-frame#boite'));
        $messages = self::messages($crawler);
        self::assertCount(1, $messages);
        self::assertStringContainsString($message, $messages[0]);
        self::assertCount(1, $crawler->filter('input[type=file]'));
        self::assertNull($crawler->filter('input[type=file]')->attr('value'));
        self::assertSame(0, $this->nombreOperations());
    }

    // RG-20, RG-44 — Tailles

    /**
     * @return iterable<string, array{bool}>
     */
    public static function sessions(): iterable
    {
        yield 'session valide' => [false];
        yield 'session expirée' => [true];
    }

    #[DataProvider('sessions')]
    #[TestDox('RG-56, RG-44 — Envoi de plus de 8 Mo (limite totale du serveur) : message de RG-56 seul, session expirée ou non (C14)')]
    public function testRG56EnvoiAuDessusDeLaLimiteDuServeur(bool $expiree): void
    {
        if ($expiree) {
            $this->expirerLaPage();
        }

        $crawler = $this->client->request('POST', '/import', [], [], ['CONTENT_LENGTH' => 9 * 1024 * 1024]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([ImportRefuse::ENVOI_TROP_VOLUMINEUX], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[DataProvider('sessions')]
    #[TestDox('RG-20, RG-44 — Fichier de plus de 2 Mo, envoi de 8 Mo au plus : message de RG-20 ; session expirée : page expirée seule (C15)')]
    public function testRG20FichierDePlusDe2Mo(bool $expiree): void
    {
        if ($expiree) {
            $this->expirerLaPage();
        }

        $crawler = $this->importer(Classeur::aLaTaille(Classeur::operations(Jeu::operations()), 3 * 1024 * 1024));

        self::assertResponseStatusCodeSame(422);
        self::assertSame([$expiree ? self::PAGE_EXPIREE : ImportRefuse::FICHIER_TROP_VOLUMINEUX], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    // RG-44, RG-22 — Session expirée

    #[TestDox('RG-44 — Session expirée, import : boîte réaffichée avec « La page a expiré : rechargez-la puis recommencez. », rien n\'est importé (C16)')]
    public function testRG44SessionExpireeImport(): void
    {
        $this->expirerLaPage();

        $crawler = $this->importer(Classeur::operations(Jeu::operations()));

        self::assertResponseStatusCodeSame(422);
        self::assertSame([self::PAGE_EXPIREE], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-44 — Session expirée, ratio : boîte réaffichée avec « La page a expiré… », rien n\'est enregistré (C16)')]
    public function testRG44SessionExpireeRatio(): void
    {
        $b = $this->preparer('ratio');
        $formulaire = $this->client->request('GET', $b['url'])->selectButton('Enregistrer')->form();
        $formulaire[$formulaire->getName().'[ratio]'] = '20';
        $this->expirerLaPage();

        $crawler = $this->client->submit($formulaire);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([self::PAGE_EXPIREE], self::messages($crawler));
        self::assertSame('10.000000', $this->division()->ratioDivision()?->value);
    }

    #[TestDox('RG-22, RG-44 — Session expirée et aucun fichier choisi : seul le message de page expirée (C17)')]
    public function testRG22SessionExpireeSansFichier(): void
    {
        $formulaire = $this->client->request('GET', '/import')->selectButton('Importer')->form();
        $this->expirerLaPage();

        $crawler = $this->client->submit($formulaire);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([self::PAGE_EXPIREE], self::messages($crawler));
    }

    #[TestDox('RG-22, RG-44 — Session expirée et fichier refusé : seul le message de page expirée (C17)')]
    public function testRG22SessionExpireeFichierRefuse(): void
    {
        $this->expirerLaPage();

        $crawler = $this->importer(Classeur::fichierBrut("ID;Date\n1;05/01/2021\n", '.csv'));

        self::assertResponseStatusCodeSame(422);
        self::assertSame([self::PAGE_EXPIREE], self::messages($crawler));
    }

    #[TestDox('RG-22, RG-44 — Session expirée et ratio invalide : seul le message de page expirée (C17)')]
    public function testRG22SessionExpireeRatioInvalide(): void
    {
        $b = $this->preparer('ratio');
        $formulaire = $this->client->request('GET', $b['url'])->selectButton('Enregistrer')->form();
        $formulaire[$formulaire->getName().'[ratio]'] = 'abc';
        $this->expirerLaPage();

        $crawler = $this->client->submit($formulaire);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([self::PAGE_EXPIREE], self::messages($crawler));
    }

    #[TestDox('RG-22 — Import sans fichier : « Choisissez un fichier à importer. », rien d\'enregistré (scénario)')]
    public function testRG22SansFichier(): void
    {
        $formulaire = $this->client->request('GET', '/import')->selectButton('Importer')->form();

        $crawler = $this->client->submit($formulaire);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['Choisissez un fichier à importer.'], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-44 — Ratio envoyé sans les champs du formulaire : boîte réaffichée en 422, ratio inchangé')]
    public function testRG44RatioSansChamps(): void
    {
        $b = $this->preparer('ratio');

        $this->client->request('POST', $b['url']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('10.000000', $this->division()->ratioDivision()?->value);
    }

    // Aides

    /**
     * Prépare les données de la boîte et donne son adresse, son titre, le libellé de son bouton d'action et sa page d'origine.
     *
     * @return array{url: string, titre: string, action: string, retour: string}
     */
    private function preparer(string $boite): array
    {
        if ('suppression' === $boite) {
            $this->importer(Classeur::operations(Jeu::operations()));

            return ['url' => '/imports/'.$this->dernierImport()->getId().'/suppression', 'titre' => 'Supprimer un import', 'action' => 'Confirmer la suppression', 'retour' => '/imports'];
        }

        if ('import' === $boite) {
            return ['url' => '/import', 'titre' => 'Importer des exports', 'action' => 'Importer', 'retour' => '/'];
        }

        $ligne = F::ligne('NVIDIA Corp.', Jeu::NVIDIA, '150', '2026-11-28');
        $import = self::nouvelImport();
        $division = F::division($ligne, '2024-06-10', '10', $import);
        $this->enregistrer($ligne, [F::achat($ligne, '2023-01-10', '5', '-925.30', $import), $division]);

        return [
            'url' => \sprintf('/ligne/%d/division/%d', $ligne->getId(), $division->getId()),
            'titre' => 'Ratio de la division du 10/06/2024',
            'action' => 'Enregistrer',
            'retour' => '/ligne/'.$ligne->getId(),
        ];
    }

    private function division(): Operation
    {
        $division = $this->entityManager()->getRepository(Operation::class)->findOneBy(['type' => TypeOperation::Division]);
        self::assertNotNull($division);

        return $division;
    }

    private function controlerBoutonImporter(Crawler $liste): void
    {
        $formulaire = $liste->filter('.actions form[data-turbo-frame="boite"][method="get"]');
        self::assertCount(1, $formulaire);
        self::assertSame('/import', $formulaire->attr('action'));
        self::assertSame('Importer', $formulaire->filter('button')->text());
        self::assertCount(0, $liste->filter('input[type=file]'));
    }
}
