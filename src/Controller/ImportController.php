<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\ImportType;
use App\Import\ImportOperations;
use App\Import\ImportRefuse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ImportController extends AbstractController
{
    /**
     * Bouton « Importer » (RG-01) ; tout refus est affiché sans rien importer (RG-02, RG-03, RG-20, RG-22).
     */
    #[Route('/import', name: 'import', methods: ['POST'])]
    public function __invoke(Request $request, ImportOperations $import): Response
    {
        $formulaire = $this->createForm(ImportType::class);
        $formulaire->handleRequest($request);

        if (!$formulaire->isSubmitted()) {
            // Requête vidée par PHP quand elle dépasse post_max_size.
            $this->addFlash('erreur', $request->server->getInt('CONTENT_LENGTH') > 0 ? ImportRefuse::FICHIER_TROP_VOLUMINEUX : ImportType::AUCUN_FICHIER);

            return $this->redirectToRoute('ligne_liste');
        }

        $fichier = $formulaire->get('fichier')->getData();
        if (!$formulaire->isValid() || !$fichier instanceof UploadedFile) {
            foreach ($formulaire->getErrors(true) as $erreur) {
                $this->addFlash('erreur', $erreur->getMessage());
            }

            return $this->redirectToRoute('ligne_liste');
        }

        try {
            $this->addFlash('succes', $import->importer($fichier->getPathname(), $fichier->getClientOriginalName())->message());
        } catch (ImportRefuse $refus) {
            $this->addFlash('erreur', $refus->getMessage());
        }

        return $this->redirectToRoute('ligne_liste');
    }
}
