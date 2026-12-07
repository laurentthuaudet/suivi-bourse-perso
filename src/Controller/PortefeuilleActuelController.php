<?php

declare(strict_types=1);

namespace App\Controller;

use App\Portefeuille\Portefeuille;
use App\Portefeuille\Repartition\RepartitionPortefeuille;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PortefeuilleActuelController extends AbstractController
{
    public function __construct(private readonly Portefeuille $portefeuille)
    {
    }

    /**
     * Répartition du portefeuille actuel entre les lignes détenues (RG-115) ; le masquage d'une ligne se fait dans le navigateur (RG-123).
     */
    #[Route('/portefeuille', name: 'portefeuille_actuel', methods: ['GET'])]
    public function actuel(): Response
    {
        return $this->render('portefeuille/actuel.html.twig', [
            'repartition' => RepartitionPortefeuille::composer($this->portefeuille->lignes()),
        ]);
    }
}
