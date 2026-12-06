<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\SuppressionImportType;
use App\Import\SuppressionImport;
use App\Repository\ImportRepository;
use App\Repository\LigneRepository;
use App\Repository\OperationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ImportsController extends AbstractController
{
    /**
     * Page « Imports » (RG-30).
     */
    #[Route('/imports', name: 'imports_liste', methods: ['GET'])]
    public function liste(ImportRepository $imports): Response
    {
        return $this->render('imports/liste.html.twig', ['imports' => $imports->duPlusRecentAuPlusAncien()]);
    }

    /**
     * Confirmation dans une boîte de dialogue ou sur la page de secours, sans aucun effet (RG-31, RG-34, RG-35, RG-43, RG-45).
     */
    #[Route('/imports/{id}/suppression', name: 'import_suppression_confirmation', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function confirmation(
        int $id,
        ImportRepository $imports,
        OperationRepository $operations,
        LigneRepository $lignes,
    ): Response {
        $import = $imports->find($id);
        if (null === $import) {
            $this->addFlash('erreur', SuppressionImport::DEJA_SUPPRIME);

            return $this->redirectToRoute('imports_liste');
        }

        $nbOperations = $operations->nombreDeLImport($import);

        return $this->render('imports/confirmation.html.twig', [
            'retour' => $this->generateUrl('imports_liste'),
            'import' => $import,
            'nb_operations' => $nbOperations,
            'nb_ratios' => $operations->nombreRatiosDeLImport($import),
            'nb_exclues' => $operations->nombreExcluesDeLImport($import),
            'nb_lignes' => $lignes->nombreSansAutreOperation($import),
            'avertissement' => $nbOperations > 0 && $imports->aUnPlusRecentAvecDesIgnorees($import),
            'formulaire' => $this->createForm(SuppressionImportType::class, null, [
                'action' => $this->generateUrl('import_suppression', ['id' => $id]),
            ]),
        ]);
    }

    /**
     * Bouton « Confirmer la suppression » (RG-32, RG-35) ; l'import n'est pas chargé ici : le service le relit sous verrou.
     */
    #[Route('/imports/{id}/suppression', name: 'import_suppression', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function suppression(int $id, Request $request, SuppressionImport $suppression): Response
    {
        $formulaire = $this->createForm(SuppressionImportType::class);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $resultat = $suppression->supprimer($id);
            if (null === $resultat) {
                $this->addFlash('erreur', SuppressionImport::DEJA_SUPPRIME);
            } else {
                $this->addFlash('succes', $resultat->message());
            }
        } else {
            foreach ($formulaire->getErrors(true) as $erreur) {
                $this->addFlash('erreur', $erreur->getMessage());
            }
        }

        return $this->redirectToRoute('imports_liste');
    }
}
