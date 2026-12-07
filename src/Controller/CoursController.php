<?php

declare(strict_types=1);

namespace App\Controller;

use App\Cours\ActualisationCours;
use App\Form\ActualiserCoursType;
use App\Portefeuille\Liste\EtatListe;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CoursController extends AbstractController
{
    /**
     * Bouton « Actualiser les cours » (RG-16, RG-17).
     */
    #[Route('/cours/actualiser', name: 'cours_actualiser', methods: ['POST'])]
    public function __invoke(Request $request, ActualisationCours $actualisation): Response
    {
        $formulaire = $this->createForm(ActualiserCoursType::class);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $resultat = $actualisation->actualiser();
            $this->addFlash('succes', $resultat->message());
            foreach ($resultat->avertissements() as $message) {
                $this->addFlash('avertissement', $message);
            }
        } else {
            foreach ($formulaire->getErrors(true) as $erreur) {
                $this->addFlash('erreur', $erreur->getMessage());
            }
        }

        // RG-77 : le tri et la recherche en cours sont conservés.
        return $this->redirectToRoute('ligne_liste', EtatListe::depuisRequete($request)->parametres());
    }
}
