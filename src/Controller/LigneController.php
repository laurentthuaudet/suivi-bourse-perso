<?php

declare(strict_types=1);

namespace App\Controller;

use App\Decimal\Decimal;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Form\ActualiserCoursType;
use App\Form\ErreursFormulaire;
use App\Form\RatioDivisionType;
use App\Performance\CalculPerformance;
use App\Performance\ColonneTri;
use App\Performance\EtatListe;
use App\Performance\Portefeuille;
use App\Performance\RechercheLignes;
use App\Performance\TriLignes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LigneController extends AbstractController
{
    public const string LIGNE_SUPPRIMEE = 'Cette ligne n\'existe plus. Consultez la liste des lignes.';
    public const string DIVISION_SUPPRIMEE = 'Cette division d\'actions n\'existe plus. Aucun ratio n\'a été enregistré.';

    public function __construct(
        private readonly Portefeuille $portefeuille,
        private readonly FormFactoryInterface $formulaires,
    ) {
    }

    /**
     * Liste des lignes et chiffres clés du portefeuille (RG-08, RG-15, RG-26, RG-61) ; tri par colonne et recherche viennent
     * de l'adresse (RG-69 à RG-77), les chiffres clés et la date des cours portent toujours sur toutes les lignes (RG-76).
     */
    #[Route('/', name: 'ligne_liste', methods: ['GET'])]
    public function liste(Request $request): Response
    {
        $etat = EtatListe::depuisRequete($request);
        $toutes = $this->portefeuille->lignes();
        $triees = null === $etat->colonne ? $toutes : TriLignes::trier($toutes, $etat->colonne, $etat->sens);

        return $this->render('ligne/liste.html.twig', [
            'lignes' => RechercheLignes::filtrer($triees, $etat->mots()),
            'total' => \count($toutes),
            'etat' => $etat,
            'colonnes' => ColonneTri::cases(),
            'chiffres' => CalculPerformance::portefeuille($toutes),
            'formulaire_actualisation' => $this->createForm(ActualiserCoursType::class, null, ['action' => $this->generateUrl('cours_actualiser', $etat->parametres())]),
        ]);
    }

    /**
     * Historique d'une ligne (RG-14, RG-25) ; les ratios de division se saisissent en boîte de dialogue (RG-24, RG-47).
     */
    #[Route('/ligne/{id}', name: 'ligne_historique', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function historique(?Ligne $ligne): Response
    {
        if (null === $ligne) {
            return $this->ligneSupprimee();
        }

        return $this->afficherHistorique($ligne);
    }

    /**
     * Boîte de dialogue de saisie du ratio d'une division, et son envoi (RG-24, RG-47) ; une saisie refusée laisse la boîte ouverte, en 422 (RG-44).
     */
    #[Route('/ligne/{id}/division/{division}', name: 'ligne_ratio_division', methods: ['GET', 'POST'], requirements: ['id' => '\d+', 'division' => '\d+'])]
    public function ratioDivision(
        ?Ligne $ligne,
        #[MapEntity(id: 'division')]
        ?Operation $division,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        if (null === $ligne) {
            return $this->ligneSupprimee();
        }

        if (null === $division) {
            $this->addFlash('erreur', self::DIVISION_SUPPRIMEE);

            return $this->redirectToRoute('ligne_historique', ['id' => $ligne->getId()]);
        }

        if ($division->ligne !== $ligne || TypeOperation::Division !== $division->type) {
            throw $this->createNotFoundException();
        }

        $formulaire = $this->formulaireRatio($ligne, $division);
        $formulaire->handleRequest($request);
        if (!$formulaire->isSubmitted()) {
            // Un POST sans les champs du formulaire est refusé comme les autres saisies : Turbo n'accepte pas un POST en 200.
            return $this->afficherLaBoite($ligne, $division, $formulaire, $request->isMethod('POST') ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK);
        }

        ErreursFormulaire::isolerLaPageExpiree($formulaire);
        if (!$formulaire->isValid()) {
            return $this->afficherLaBoite($ligne, $division, $formulaire, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $saisie = $formulaire->get('ratio')->getData();
        $division->definirRatio(\is_string($saisie) ? Decimal::depuisTexte($saisie) : null);
        $entityManager->flush();
        $this->addFlash('succes', 'Ratio de division enregistré.');

        return $this->redirectToRoute('ligne_historique', ['id' => $ligne->getId()]);
    }

    /**
     * Page restée ouverte sur une ligne supprimée avec son import (RG-37).
     */
    private function ligneSupprimee(): Response
    {
        $this->addFlash('erreur', self::LIGNE_SUPPRIMEE);

        return $this->redirectToRoute('ligne_liste');
    }

    private function afficherHistorique(Ligne $ligne): Response
    {
        $historique = $this->portefeuille->historique($ligne);

        return $this->render('ligne/historique.html.twig', [
            'performance' => $historique->performance,
            'elements' => $historique->elements,
        ]);
    }

    /**
     * @param FormInterface<array{ratio: ?string}> $formulaire
     */
    private function afficherLaBoite(Ligne $ligne, Operation $division, FormInterface $formulaire, int $statut): Response
    {
        return $this->render('ligne/ratio_boite.html.twig', [
            'formulaire' => $formulaire,
            'erreurs' => ErreursFormulaire::messages($formulaire),
            'division' => $division,
            'retour' => $this->generateUrl('ligne_historique', ['id' => $ligne->getId()]),
        ], new Response(status: $statut));
    }

    /**
     * @return FormInterface<array{ratio: ?string}>
     */
    private function formulaireRatio(Ligne $ligne, Operation $division): FormInterface
    {
        $ratio = $division->ratioDivision();

        return $this->formulaires->createNamed(
            self::nomFormulaireRatio($division),
            RatioDivisionType::class,
            ['ratio' => null === $ratio ? null : str_replace('.', ',', Decimal::compact($ratio))],
            ['action' => $this->generateUrl('ligne_ratio_division', ['id' => $ligne->getId(), 'division' => $division->getId()])],
        );
    }

    private static function nomFormulaireRatio(Operation $division): string
    {
        return 'ratio_'.$division->getId();
    }
}
