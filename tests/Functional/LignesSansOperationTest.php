<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Entity\ObjectifCours;
use App\Portefeuille\Liste\ColonneTri;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Lignes sans aucune opération, créées par des actions reçues (design D6), données fictives ; les saisies sont posées en base.
 */
final class LignesSansOperationTest extends TestActionsRecues
{
    #[TestDox('RG-254 / RG-09 — Ligne sans opération : détenue, chiffres calculés, chiffres clés du portefeuille')]
    public function testRG254ListeEtChiffres(): void
    {
        $this->ligneSansOperation();

        $liste = $this->liste();

        self::assertSame('12 actions', self::cellule($liste, self::DELTA, 'statut'));
        self::assertSame('0,00 €', self::cellule($liste, self::DELTA, 'total-investi'));
        self::assertSame('330,00 €', self::cellule($liste, self::DELTA, 'valeur-actuelle'));
        self::assertSame('+330,00 €', self::cellule($liste, self::DELTA, 'gain'));
        self::assertSame('—', self::cellule($liste, self::DELTA, 'performance'));
        self::assertSame('—', self::cellule($liste, self::DELTA, 'rendement'));
        self::assertSame('+230,00 €', $this->chiffre($liste, 'gain-total'));
        self::assertSame('3 230,00 €', $this->chiffre($liste, 'valeur-actuelle'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function adresses(): iterable
    {
        foreach (ColonneTri::cases() as $colonne) {
            yield 'tri '.$colonne->value.' croissant' => ['/?tri='.$colonne->value.'.asc'];
            yield 'tri '.$colonne->value.' décroissant' => ['/?tri='.$colonne->value.'.desc'];
        }
        yield 'recherche par nom' => ['/?q=delta'];
        yield 'recherche par code ISIN' => ['/?q=FR0000000028'];
    }

    #[DataProvider('adresses')]
    #[TestDox('RG-254 — Ligne sans opération : triée et trouvée comme les autres')]
    public function testRG254TriEtRecherche(string $adresse): void
    {
        $this->ligneSansOperation();

        self::assertCount(1, $this->liste($adresse)->filter('#lignes tr.ligne[data-isin="'.self::DELTA.'"]:not([hidden])'));
    }

    #[TestDox('RG-254 / RG-115 / RG-141 — Ligne sans opération détenue : dans « Portefeuille actuel » et « Objectifs de cours »')]
    public function testRG254PortefeuilleActuelEtObjectifs(): void
    {
        $this->ligneSansOperation();

        self::assertSame('Delta', $this->liste('/portefeuille')->filter('li[data-isin="'.self::DELTA.'"] .nom')->text());
        self::assertSame('Delta', $this->liste('/objectifs')->filter('#objectifs tr[data-isin="'.self::DELTA.'"] .nom')->text());
    }

    #[TestDox('RG-254 / RG-153 — Objectifs d\'une ligne sans opération : conservés à l\'écriture suivante tant qu\'elle est détenue')]
    public function testRG254ObjectifsConserves(): void
    {
        $this->ligneSansOperation();
        $objectif = new ObjectifCours($this->ligne(self::DELTA));
        $objectif->definir(F::nombre('30'), null, null, false);
        $this->entityManager()->persist($objectif);
        $this->entityManager()->flush();

        // Une écriture d'opérations, sans rapport avec Delta, nettoie les objectifs des lignes non détenues.
        $this->cliquer($this->panneau($this->ligne(self::GAMMA)), 'Exclure : Achat du 03/01/2022');

        self::assertSame(1, $this->entityManager()->getRepository(ObjectifCours::class)->count([]));
    }

    #[TestDox('RG-254 / RG-16 — Actualiser les cours : le cours d\'une ligne sans opération est demandé et conservé')]
    public function testRG254Actualisation(): void
    {
        $this->ligneSansOperation(null);
        CoursEnMemoire::definir(self::DELTA, '30', 'EUR', '2026-12-02');

        $this->actualiserLesCours();

        self::assertContains(self::DELTA, CoursEnMemoire::demandes());
        self::assertSame('360,00 €', self::cellule($this->liste(), self::DELTA, 'valeur-actuelle'));
    }

    #[TestDox('RG-254 / RG-132 — Panneau d\'un import : sans la ligne sans opération, et sans erreur')]
    public function testRG254PanneauDUnImport(): void
    {
        $this->ligneSansOperation();

        $panneau = $this->liste('/imports/'.$this->import->getId());

        self::assertStringNotContainsString('Delta', $panneau->filter('dialog.panneau')->text());
    }

    #[TestDox('RG-264 — Panneau d\'une ligne créée par une scission : aucune opération importée, seule la valeur actuelle dans les flux, pas de frise (scénario)')]
    public function testRG264Panneau(): void
    {
        $this->ligneSansOperation();

        $panneau = $this->panneau($this->ligne(self::DELTA));

        self::assertSame('Aucune opération importée pour cette ligne.', $panneau->filter('#operations .vide-section')->text());
        self::assertSame('Opérations importées', $panneau->filter('#titre-operations')->text());
        self::assertCount(0, $panneau->filter('#historique'));
        self::assertSame(['Valeur actuelle'], self::textes($panneau, '#flux tr.flux .libelle'));
        self::assertSame('Aucun flux retenu pour le calcul : la frise ne peut pas être tracée.', $panneau->filter('#frise-sans-flux')->text());
        self::assertSame(['12 actions reçues de Gamma · '.self::GAMMA.' le 12/06/2023'], self::textes($panneau, '#actions-recues .reception'));
        self::assertCount(1, $this->bouton($panneau, 'Rattacher à un autre titre'));
    }

    #[TestDox('RG-264 — Ligne sans opération ni détention (hors des parcours de l\'interface) : « Aucun flux retenu pour le calcul. »')]
    public function testRG264LigneSoldee(): void
    {
        $delta = $this->delta();

        $panneau = $this->panneau($delta);

        self::assertSame('Aucun flux retenu pour le calcul.', $panneau->filter('#flux-retenus .vide-section')->text());
        self::assertSame('Aucune opération importée pour cette ligne.', $panneau->filter('#operations .vide-section')->text());
        self::assertSame('Soldée', self::cellule($this->liste(), self::DELTA, 'statut'));
    }

    #[TestDox('RG-264 — Rattacher à un autre titre depuis une ligne sans opération')]
    public function testRG264Rattachement(): void
    {
        $this->ligneSansOperation();
        $echo = $this->creer('Echo', self::BETA);

        $page = $this->valider($this->boite($this->ligne(self::DELTA), 'Rattacher à un autre titre'), ['titre' => $this->idDe($echo), 'date' => '2024-01-02', 'nombre' => '6']);

        self::assertContains('Titre rattaché à Echo.', self::messages($page));
        self::assertSame('6', self::quantite($this->panneau($echo)));
    }

    #[TestDox('RG-05 — Imports d\'opérations et d\'opérations sur titres du code ISIN d\'une ligne sans opération : rattachés à elle, nom et symbole remplacés')]
    public function testRG05ImportSurUneLigneSansOperation(): void
    {
        $this->ligneSansOperation();
        $this->ligne(self::DELTA)->remplacerInstrumentAuProchainImport();
        $this->entityManager()->flush();

        $this->importer(Classeur::operations([Classeur::operation('1', '15/09/2023', 'Delta SA', 'DLT:xpar', self::DELTA, 'EUR', 'Vendre', -2, '27.50 EUR', 55)]));
        $this->importer(Classeur::titres([Classeur::titre('02/05/2024', 'Delta SA', 'DLT:xpar', self::DELTA, 'Dividende en espèces', 5)]));

        self::assertSame(1, $this->entityManager()->getRepository(Ligne::class)->count(['isin' => self::DELTA]));
        $delta = $this->ligne(self::DELTA);
        self::assertSame(['Delta SA', 'DLT:xpar'], [$delta->instrument, $delta->symbole]);
        self::assertSame('10', self::quantite($this->panneau($delta)));
        self::assertCount(2, $this->operations(self::DELTA));
    }

    private function ligneSansOperation(?string $cours = '27.50'): void
    {
        $gamma = $this->gamma();
        $scission = $this->scission($gamma);
        $this->recevoir($scission, $this->delta($cours));
    }
}
