<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\ErreursFormulaire;
use App\Form\ImportType;
use App\Import\ImportOperations;
use App\Import\ImportRefuse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ImportController extends AbstractController
{
    /**
     * Boîte de dialogue « Importer un export » et son envoi (RG-01, RG-46) ; tout refus laisse la boîte ouverte, en 422,
     * sans rien importer (RG-02, RG-03, RG-20, RG-21, RG-22, RG-29, RG-44).
     */
    #[Route('/import', name: 'import', methods: ['GET', 'POST'])]
    public function __invoke(Request $request, ImportOperations $import): Response
    {
        $formulaire = $this->createForm(ImportType::class, null, ['action' => $this->generateUrl('import')]);
        $formulaire->handleRequest($request);

        if (!$formulaire->isSubmitted()) {
            if (!$request->isMethod('POST')) {
                return $this->afficher($formulaire, Response::HTTP_OK);
            }

            // POST sans le champ : requête vidée par PHP quand elle dépasse post_max_size, ou sans fichier.
            $formulaire->addError(new FormError($request->server->getInt('CONTENT_LENGTH') > 0 ? ImportRefuse::FICHIER_TROP_VOLUMINEUX : ImportType::AUCUN_FICHIER));

            return $this->afficher($formulaire, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        ErreursFormulaire::isolerLaPageExpiree($formulaire);
        $fichier = $formulaire->get('fichier')->getData();
        if (!$formulaire->isValid() || !$fichier instanceof UploadedFile) {
            return $this->afficher($formulaire, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $this->addFlash('succes', $import->importer($fichier->getPathname(), $fichier->getClientOriginalName())->message());
        } catch (ImportRefuse $refus) {
            $formulaire->addError(new FormError($refus->getMessage()));

            return $this->afficher($formulaire, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->redirectToRoute('ligne_liste');
    }

    /**
     * @template T
     *
     * @param FormInterface<T> $formulaire
     */
    private function afficher(FormInterface $formulaire, int $statut): Response
    {
        return $this->render('import/boite.html.twig', [
            'formulaire' => $formulaire,
            'erreurs' => ErreursFormulaire::messages($formulaire),
            'retour' => $this->generateUrl('ligne_liste'),
        ], new Response(status: $statut));
    }
}
