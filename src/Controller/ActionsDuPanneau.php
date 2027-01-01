<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Ligne;
use App\Form\BoutonPanneauType;
use App\Form\PageExpiree;
use App\Portefeuille\Liste\EtatListe;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ce que les actions du panneau d'une ligne ont en commun : ligne disparue (RG-37), retour au panneau et jeton des boutons.
 *
 * @phpstan-require-extends \Symfony\Bundle\FrameworkBundle\Controller\AbstractController
 */
trait ActionsDuPanneau
{
    /**
     * Page restée ouverte sur une ligne supprimée avec son import (RG-37) ; les paramètres de la liste sont conservés (RG-298).
     */
    private function ligneSupprimee(Request $request): Response
    {
        $this->addFlash('erreur', LigneController::LIGNE_SUPPRIMEE);

        return $this->redirectToRoute('ligne_liste', EtatListe::depuisRequete($request)->parametres());
    }

    /**
     * Panneau de la ligne, paramètres de liste conservés ; l'adresse d'un ancien titre est redirigée vers sa ligne (RG-228).
     */
    private function retourAuPanneau(Ligne $ligne, Request $request): Response
    {
        return $this->redirectToRoute('ligne_panneau', ['id' => $ligne->getId()] + EtatListe::depuisRequete($request)->parametres());
    }

    /**
     * Vrai si le bouton a été envoyé avec un jeton valide ; sinon le message de page expirée est posé.
     */
    private function boutonEnvoye(FormFactoryInterface $formulaires, Request $request): bool
    {
        $formulaire = $formulaires->createNamed(BoutonPanneauType::NOM, BoutonPanneauType::class);
        $formulaire->handleRequest($request);
        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            return true;
        }
        $this->addFlash('erreur', PageExpiree::MESSAGE);

        return false;
    }
}
