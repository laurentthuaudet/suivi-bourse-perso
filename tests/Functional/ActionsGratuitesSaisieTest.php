<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Controller\ActionsRecuesController;
use App\Controller\EffetTitresController;
use App\Entity\ObjectifCours;
use App\Form\EffetTitresType;
use App\Form\PageExpiree;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Saisie, annulation et affichage des actions gratuites reçues (RG-93, RG-240, RG-257 à RG-259, RG-266 à RG-268), données inventées.
 */
final class ActionsGratuitesSaisieTest extends TestActionsGratuites
{
    private const string AIDE_EMISSION = 'Une seule saisie par émission : si le courtier l\'a inscrite plusieurs fois, marquez les autres lignes comme traitées.';
    private const string AIDE_NOMBRE = 'Indiquez seulement les actions nouvelles, pas le total détenu. Ne comptez pas les rompus versés en argent.';

    #[TestDox('RG-266 — Boîte « Actions gratuites reçues le 12/06/2023 » : le nombre seul ; Gamma détient 170 actions, événement plus signalé (scénario)')]
    public function testRG266ActionsGratuitesRecues(): void
    {
        $gamma = $this->detenteur();
        $this->emission($gamma);
        $panneau = $this->panneau($gamma);
        self::assertSame(['Saisir les actions reçues', 'Marquer comme traité', 'Exclure'], self::boutons($panneau, 'Émission'));
        self::assertCount(1, $panneau->filter('#avertissement-titres'));

        $boite = $this->boite($gamma, self::SAISIR_GRATUITES);

        self::assertSame('Actions gratuites reçues le 12/06/2023', $boite->filter('#boite-titre')->text());
        self::assertSame(['Nombre d\'actions reçues'], self::textes($boite, '.champ label'));
        self::assertCount(0, $boite->filter('.formulaire-actions-recues select'));
        self::assertCount(0, $boite->filter('#avertissement-bsa, #consigne-scission'));
        self::assertSame(self::AIDE_EMISSION, $boite->filter('#consigne-emission')->text());
        self::assertSame(self::AIDE_NOMBRE, $boite->filter('.champ-nombre .help-text')->text());
        self::assertSame('Enregistrer', $boite->selectButton('Enregistrer')->text());

        $page = $this->envoyer($boite, ['nombre' => '90']);

        self::assertSame([ActionsRecuesController::ENREGISTREES], self::textes($page, '#messages-panneau p'));
        self::assertSame('170', self::quantite($page));
        self::assertCount(0, $page->filter('#avertissement-titres'));
        self::assertSame(['Modifier les actions reçues', 'Annuler les actions reçues'], self::boutons($page, 'Émission'));
        self::assertSame([[self::GAMMA, '90.000000']], $this->recues());
    }

    #[TestDox('RG-266 / RG-267 / RG-217 — Émission avec montant : saisie possible, un seul flux, sans double compte')]
    public function testRG266Montant(): void
    {
        $gamma = $this->detenteur();
        $this->emission($gamma, montant: '4.10');

        $page = $this->envoyer($this->boite($gamma, self::SAISIR_GRATUITES), ['nombre' => '90']);

        self::assertSame('4,10 €', $page->filter('#ligne-percu .valeur')->text());
        self::assertSame('1 600,00 €', str_replace('Total investi : ', '', $page->filter('.total-investi')->text()));
        self::assertCount(1, $page->filter('#flux tr.flux')->reduce(static fn (Crawler $tr): bool => str_contains($tr->text(), 'Émission')));
    }

    #[TestDox('RG-266 — Événement marqué comme traité : la saisie remplace la marque ; annulée ensuite, l\'événement est en attente')]
    public function testRG266Traite(): void
    {
        $gamma = $this->detenteur();
        $this->emission($gamma);
        $this->cliquer($this->panneau($gamma), 'Marquer comme traité : '.self::EMISSION);

        $this->envoyer($this->boite($gamma, self::SAISIR_GRATUITES), ['nombre' => '90']);

        self::assertFalse($this->operations(self::GAMMA)[1]->evenementTraite);
        $page = $this->cliquer($this->panneau($gamma), self::ANNULER_GRATUITES);
        self::assertSame(['Saisir les actions reçues', 'Marquer comme traité', 'Exclure'], self::boutons($page, 'Émission'));
        self::assertCount(1, $page->filter('#avertissement-titres'));
    }

    #[TestDox('RG-266 — Événement exclu : ni « Saisir les actions reçues », ni « Marquer comme traité »')]
    public function testRG266Exclu(): void
    {
        $gamma = $this->detenteur();
        $this->emission($gamma);

        $panneau = $this->cliquer($this->panneau($gamma), 'Exclure : '.self::EMISSION);

        self::assertSame(['Réintégrer'], self::boutons($panneau, 'Émission'));
    }

    #[TestDox('RG-266 — « Modifier les actions reçues » : champ prérempli, nouveau nombre enregistré')]
    public function testRG266Modification(): void
    {
        $gamma = $this->detenteur();
        $this->recevoir($this->emission($gamma), $gamma, '12.5');

        $boite = $this->boite($gamma, self::MODIFIER_GRATUITES);
        self::assertSame('12,5', $boite->filter('#actions_recues_nombre')->attr('value'));
        $page = $this->envoyer($boite, ['nombre' => '91']);

        self::assertSame('171', self::quantite($page));
        self::assertSame([[self::GAMMA, '91.000000']], $this->recues());
    }

    #[TestDox('RG-266 / RG-268 — Saisie sur les deux lignes d\'une même émission : acceptée et additionnée')]
    public function testRG266DeuxSaisies(): void
    {
        $gamma = $this->detenteur();
        $this->recevoir($this->emission($gamma), $gamma, '90');
        $this->emission($gamma, '2023-06-14', '4.10');

        $page = $this->envoyer($this->boite($gamma, 'Saisir les actions reçues : Émission d\'actions gratuites du 14/06/2023'), ['nombre' => '90']);

        self::assertSame('260', self::quantite($page));
    }

    #[TestDox('RG-268 — Émission en deux lignes : 90 saisies sur la première, la seconde marquée comme traitée (scénario)')]
    public function testRG268EmissionEnDeuxLignes(): void
    {
        $gamma = $this->detenteur();
        $this->emission($gamma);
        $this->emission($gamma, '2023-06-14', '4.10');

        $this->envoyer($this->boite($gamma, self::SAISIR_GRATUITES), ['nombre' => '90']);
        $page = $this->cliquer($this->panneau($gamma), 'Marquer comme traité : Émission d\'actions gratuites du 14/06/2023');

        self::assertSame('170', self::quantite($page));
        self::assertSame('4,10 €', $page->filter('#ligne-percu .valeur')->text());
        self::assertCount(0, $page->filter('#avertissement-titres'));
        self::assertCount(0, $this->liste()->filter('#lignes-a-corriger'));
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function sansActions(): iterable
    {
        yield 'aucun achat' => [false];
        yield 'tout vendu avant l\'émission' => [true];
    }

    #[DataProvider('sansActions')]
    #[TestDox('RG-266 — Aucune action détenue à la date de l\'événement : saisie acceptée')]
    public function testRG266AucuneActionDetenue(bool $vendues): void
    {
        $gamma = $vendues ? $this->detenteur() : $this->creer('Gamma', self::GAMMA);
        if ($vendues) {
            $this->vente($gamma, '2023-01-02', '80', '1700');
        }
        $this->emission($gamma);

        $page = $this->envoyer($this->boite($gamma, self::SAISIR_GRATUITES), ['nombre' => '90']);

        self::assertSame('90', self::quantite($page));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function nombresRefuses(): iterable
    {
        yield 'zéro (scénario « Nombre d\'actions gratuites nul »)' => ['0'];
        yield 'vide' => [''];
        yield 'négatif' => ['-1'];
        yield 'illisible' => ['abc'];
        yield 'arrondi à 0' => ['0,0000001'];
        yield 'plus de 12 chiffres avant la virgule' => ['1234567890123'];
    }

    #[DataProvider('nombresRefuses')]
    #[TestDox('RG-257 — Nombre d\'actions gratuites refusé sous le champ, rien d\'enregistré')]
    public function testRG257NombreRefuse(string $nombre): void
    {
        $gamma = $this->detenteur();
        $this->emission($gamma);

        $refus = $this->envoyer($this->boite($gamma, self::SAISIR_GRATUITES), ['nombre' => $nombre]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([EffetTitresType::NOMBRE_INVALIDE], self::textes($refus, '.champ-nombre .erreurs-champ p'));
        self::assertSame([], $this->recues());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function nombresAcceptes(): iterable
    {
        yield 'virgule' => ['1,5', '1.500000'];
        yield 'point, arrondi à 6 décimales' => ['1.2345678', '1.234568'];
    }

    #[DataProvider('nombresAcceptes')]
    #[TestDox('RG-257 — Nombre décimal accepté, arrondi à 6 décimales')]
    public function testRG257NombreDecimal(string $nombre, string $attendu): void
    {
        $gamma = $this->detenteur();
        $this->emission($gamma);

        $this->envoyer($this->boite($gamma, self::SAISIR_GRATUITES), ['nombre' => $nombre]);

        self::assertSame([[self::GAMMA, $attendu]], $this->recues());
    }

    #[TestDox('RG-266 / RG-258 — Page expirée à la saisie et à l\'annulation : message, rien d\'enregistré')]
    public function testRG266PageExpiree(): void
    {
        $gamma = $this->detenteur();
        $this->emission($gamma);
        $boite = $this->boite($gamma, self::SAISIR_GRATUITES);
        $this->expirerLaPage();

        $refus = $this->envoyer($boite, ['nombre' => '90']);

        self::assertSame([PageExpiree::MESSAGE], self::erreurs($refus));
        self::assertSame([], $this->recues());

        $this->client->setServerParameter('HTTP_SEC_FETCH_SITE', 'same-origin');
        $this->envoyer($this->boite($gamma, self::SAISIR_GRATUITES), ['nombre' => '90']);
        $panneau = $this->panneau($gamma);
        $this->expirerLaPage();
        $page = $this->cliquer($panneau, self::ANNULER_GRATUITES);

        self::assertContains(PageExpiree::MESSAGE, self::messages($page));
        self::assertCount(1, $this->recues());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function changementsDansUnAutreOnglet(): iterable
    {
        yield 'événement supprimé' => ['supprime'];
        yield 'événement exclu' => ['exclu'];
        yield 'événement déjà pourvu' => ['pourvu'];
    }

    #[DataProvider('changementsDansUnAutreOnglet')]
    #[TestDox('RG-238 — Événement supprimé, exclu ou déjà pourvu dans un autre onglet : message, rien de modifié')]
    public function testRG238SaisieImpossible(string $cas): void
    {
        $gamma = $this->detenteur();
        $emission = $this->emission($gamma);
        $boite = $this->boite($gamma, self::SAISIR_GRATUITES);
        $connexion = $this->entityManager()->getConnection();
        match ($cas) {
            'supprime' => $connexion->delete('operation', ['id' => $emission->getId()]),
            'exclu' => $connexion->update('operation', ['exclue_du_calcul' => 'true'], ['id' => $emission->getId()]),
            default => $this->recevoir($emission, $gamma, '7'),
        };

        $page = $this->envoyer($boite, ['nombre' => '90']);

        self::assertContains(EffetTitresController::SAISIE_IMPOSSIBLE, self::messages($page));
        self::assertSame('pourvu' === $cas ? [[self::GAMMA, '7.000000']] : [], $this->recues());
    }

    #[TestDox('RG-258 — Annulation : « Actions reçues annulées. », aucune ligne supprimée, l\'événement reste une opération ; second clic : message de RG-238')]
    public function testRG258Annulation(): void
    {
        $gamma = $this->detenteur();
        $this->recevoir($this->emission($gamma), $gamma, '90');
        $perime = $this->panneau($gamma);

        $page = $this->cliquer($perime, self::ANNULER_GRATUITES);

        self::assertSame([ActionsRecuesController::ANNULEES], self::textes($page, '#messages-panneau p'));
        self::assertSame('80', self::quantite($page));
        self::assertCount(2, $this->operations(self::GAMMA));
        self::assertSame(['Gamma'], $this->noms());

        $page = $this->cliquer($perime, self::ANNULER_GRATUITES);
        self::assertContains(EffetTitresController::SAISIE_IMPOSSIBLE, self::messages($page));
    }

    #[TestDox('RG-93 — Actions gratuites saisies : pas de bouton « Exclure », exclusion et marque refusées depuis une page périmée')]
    public function testRG93PasDExclusion(): void
    {
        $gamma = $this->detenteur();
        $emission = $this->emission($gamma);
        $perime = $this->panneau($gamma);
        $this->recevoir($emission, $gamma, '90');

        foreach (['Exclure : ', 'Marquer comme traité : '] as $bouton) {
            self::assertContains(EffetTitresController::SAISIE_IMPOSSIBLE, self::messages($this->cliquer($perime, $bouton.self::EMISSION)));
        }

        self::assertFalse($this->operations(self::GAMMA)[1]->exclueDuCalcul);
        self::assertFalse($this->operations(self::GAMMA)[1]->evenementTraite);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function libelles(): iterable
    {
        yield 'plusieurs (scénario « Actions gratuites »)' => ['90', 'Émission d\'actions gratuites (90 actions reçues)'];
        yield 'une seule' => ['1', 'Émission d\'actions gratuites (1 action reçue)'];
    }

    #[DataProvider('libelles')]
    #[TestDox('RG-259 — Libellé dans les opérations importées et les flux retenus')]
    public function testRG259Libelle(string $nombre, string $libelle): void
    {
        $gamma = $this->detenteur();
        $this->recevoir($this->emission($gamma, montant: '4.10'), $gamma, $nombre);

        $panneau = $this->panneau($gamma);

        self::assertContains($libelle, self::textes($panneau, '#historique .libelle'));
        self::assertContains($libelle, self::textes($panneau, '#flux .libelle'));
    }

    #[TestDox('RG-259 / RG-132 — Panneau d\'un import : libellé simple')]
    public function testRG259PanneauDUnImport(): void
    {
        $gamma = $this->detenteur();
        $this->recevoir($this->emission($gamma), $gamma, '90');

        $panneau = $this->liste('/imports/'.$this->dernierImport()->getId());

        self::assertStringContainsString('Émission d\'actions gratuites', $panneau->text());
        self::assertStringNotContainsString('actions reçues)', $panneau->text());
    }

    /**
     * @return iterable<string, array{?string, string}>
     */
    public static function points(): iterable
    {
        yield 'sans montant : point gris' => [null, 'division'];
        yield 'avec montant : petit point vert' => ['4.10', 'dividende'];
    }

    #[DataProvider('points')]
    #[TestDox('RG-167 / RG-168 / RG-260 / RG-261 — Un seul point sur la frise, infobulle au libellé complet, aucune section « Actions reçues »')]
    public function testRG167PointDeLaFrise(?string $montant, string $type): void
    {
        $gamma = $this->detenteur();
        $this->recevoir($this->emission($gamma, montant: $montant), $gamma, '90');

        $panneau = $this->panneau($gamma);

        self::assertCount(0, $panneau->filter('#actions-recues'));
        $donnees = json_decode($panneau->filter('#frise [data-controller="frise"]')->attr('data-frise-donnees-value') ?? '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);
        self::assertIsArray($donnees['operations']);
        self::assertCount(2, $donnees['operations']);
        $point = $donnees['operations'][1];
        self::assertIsArray($point);
        self::assertSame([$type], $point['t']);
        self::assertSame(['Émission d\'actions gratuites (90 actions reçues)'.(null === $montant ? '' : ' : 4,10 €')], array_map(
            static fn (mixed $ligne): string => \is_string($ligne) ? str_replace(["\u{00A0}", "\u{202F}"], ' ', $ligne) : '',
            \is_array($point['l']) ? $point['l'] : [],
        ));
    }

    #[TestDox('RG-267 / RG-09 / RG-219 — Exemple chiffré : importé sans saisie, puis après la saisie de 90')]
    public function testRG267ExempleChiffre(): void
    {
        $gamma = $this->detenteur();
        $this->emission($gamma, montant: '4.10');
        $this->vente($gamma, '2024-06-17', '170', '2550');
        $this->ajouter($gamma, F::achat($this->ligne(self::GAMMA), '2024-09-16', '50', '-800', self::nouvelImport()));
        $chiffres = static fn (Crawler $page): array => [
            self::quantite($page),
            str_replace('Total investi : ', '', $page->filter('.total-investi')->text()),
            $page->filter('#ligne-percu .valeur')->text(),
            $page->filter('#ligne-gain .valeur')->text(),
        ];

        self::assertSame(['-40', '2 400,00 €', '2 554,10 €', '+154,10 €'], $chiffres($this->panneau($gamma)));
        self::assertStringContainsString('1 événement de titres non pris en compte', $this->liste()->filter('#lignes-a-corriger')->text());

        $page = $this->envoyer($this->boite($gamma, self::SAISIR_GRATUITES), ['nombre' => '90']);

        self::assertSame(['50', '2 400,00 €', '2 554,10 €', '+1 054,10 €'], $chiffres($page));
        self::assertSame('50 actions', self::cellule($this->liste(), self::GAMMA, 'statut'));
        self::assertSame('900,00 €', self::cellule($this->liste(), self::GAMMA, 'valeur-actuelle'));
        self::assertCount(0, $this->liste()->filter('#lignes-a-corriger'));
    }

    #[TestDox('RG-267 / RG-95 — Achats exclus puis supprimés : le nombre reçu ne change pas, les actions reçues restent comptées')]
    public function testRG267AchatsExclusOuSupprimes(): void
    {
        $gamma = $this->detenteur();
        $this->recevoir($this->emission($gamma, import: self::nouvelImport()), $gamma, '90');

        $page = $this->cliquer($this->panneau($gamma), 'Exclure : Achat du 03/01/2022');
        self::assertSame('90', self::quantite($page));

        $this->supprimerImport($this->import);
        self::assertSame('90', self::quantite($this->panneau($this->ligne(self::GAMMA))));
        self::assertSame([[self::GAMMA, '90.000000']], $this->recues());
    }

    #[TestDox('RG-267 / RG-153 — Ligne qui n\'est plus détenue après une annulation : ses objectifs sont supprimés')]
    public function testRG267Objectifs(): void
    {
        $gamma = $this->creer('Gamma', self::GAMMA);
        $this->recevoir($this->emission($gamma), $gamma, '90');
        $objectif = new ObjectifCours($this->ligne(self::GAMMA));
        $objectif->definir(F::nombre('30'), null, null, false);
        $this->entityManager()->persist($objectif);
        $this->entityManager()->flush();

        $this->cliquer($this->panneau($gamma), self::ANNULER_GRATUITES);

        self::assertSame(0, $this->entityManager()->getRepository(ObjectifCours::class)->count([]));
    }

    #[TestDox('RG-267 / RG-153 — Ligne qui n\'est plus détenue après une modification : ses objectifs sont supprimés')]
    public function testRG267ObjectifsApresModification(): void
    {
        $gamma = $this->creer('Gamma', self::GAMMA);
        $this->recevoir($this->emission($gamma), $gamma, '90');
        $this->vente($gamma, '2024-01-02', '10', '100');
        $objectif = new ObjectifCours($this->ligne(self::GAMMA));
        $objectif->definir(F::nombre('30'), null, null, false);
        $this->entityManager()->persist($objectif);
        $this->entityManager()->flush();

        $this->envoyer($this->boite($gamma, self::MODIFIER_GRATUITES), ['nombre' => '10']);

        self::assertSame(0, $this->entityManager()->getRepository(ObjectifCours::class)->count([]));
    }

    #[TestDox('RG-240 — Import portant l\'événement : actions reçues annoncées et retirées, à saisir de nouveau après un réimport')]
    public function testRG240ImportPortantLEvenement(): void
    {
        $gamma = $this->detenteur();
        $fichier = static fn (): string => Classeur::titres([Classeur::titre('12/06/2023', 'Gamma', 'GAM:xpar', self::GAMMA, 'Émission d’actions gratuites', 0)]);
        $this->importer($fichier());
        $import = $this->dernierImport();
        $this->envoyer($this->boite($gamma, self::SAISIR_GRATUITES), ['nombre' => '90']);

        $confirmation = $this->liste('/imports/'.$import->getId().'/suppression');
        self::assertStringContainsString('1 effet(s) d\'événement de titres saisi(s) et 0 ligne(s) sans autre opération.', $confirmation->filter('#confirmation')->text());
        $this->client->submit($confirmation->selectButton('Confirmer la suppression')->form());
        $this->suivre();
        self::assertSame([], $this->recues());

        $this->importer($fichier());

        self::assertSame(['Saisir les actions reçues', 'Marquer comme traité', 'Exclure'], self::boutons($this->panneau($this->ligne(self::GAMMA)), 'Émission'));
    }

    #[TestDox('RG-240 — Import ne portant que l\'autre ligne de l\'émission : saisie conservée')]
    public function testRG240AutreLigneDeLEmission(): void
    {
        $gamma = $this->detenteur();
        $this->recevoir($this->emission($gamma), $gamma, '90');
        $autre = self::nouvelImport();
        $this->emission($gamma, '2023-06-14', '4.10', $autre);

        $this->supprimerImport($autre);

        self::assertSame([[self::GAMMA, '90.000000']], $this->recues());
    }
}
