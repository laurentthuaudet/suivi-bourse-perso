<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Import;
use App\Form\SuppressionImportType;
use App\Import\Panneau\LecturePanneauImport;
use App\Import\Panneau\PanneauImport;
use App\Import\SuppressionImport;
use App\Repository\EffetTitresRepository;
use App\Repository\ImportRepository;
use App\Repository\LigneRepository;
use App\Repository\OperationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ImportsController extends AbstractController
{
    public const string IMPORT_INEXISTANT = 'Cet import n\'existe plus. Consultez la liste des imports.';

    /**
     * Page « Imports » (RG-30).
     */
    #[Route('/imports', name: 'imports_liste', methods: ['GET'])]
    public function liste(ImportRepository $imports): Response
    {
        return $this->rendreLaPage($imports, null);
    }

    /**
     * Panneau d'un import (RG-130, RG-138, RG-139), en lecture seule : le cadre « panneau » seul quand la page « Imports » est déjà affichée,
     * sinon la page avec le panneau ouvert par-dessus, qui sert au rechargement, aux favoris et de page de secours ; un import qui n'existe
     * plus ramène à la page « Imports » avec un message (RG-140).
     */
    #[Route('/imports/{id}', name: 'import_panneau', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function panneau(?Import $import, Request $request, ImportRepository $imports, LecturePanneauImport $lecture): Response
    {
        if (null === $import) {
            $this->addFlash('erreur', self::IMPORT_INEXISTANT);

            return $this->redirectToRoute('imports_liste');
        }

        if ('panneau' !== $request->headers->get('Turbo-Frame')) {
            return $this->rendreLaPage($imports, $lecture->lire($import));
        }

        return $this->render('imports/panneau.html.twig', ['panneau' => $lecture->lire($import)]);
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
        EffetTitresRepository $effets,
    ): Response {
        $import = $imports->find($id);
        if (null === $import) {
            $this->addFlash('erreur', SuppressionImport::DEJA_SUPPRIME);

            return $this->redirectToRoute('imports_liste');
        }

        $nbOperations = $operations->nombreDeLImport($import);
        $idsSupprimes = $lignes->idsSupprimesAvecLImport($import);

        return $this->render('imports/confirmation.html.twig', [
            'retour' => $this->generateUrl('imports_liste'),
            'import' => $import,
            'nb_operations' => $nbOperations,
            'nb_ratios' => $operations->nombreRatiosDeLImport($import),
            'nb_effets' => $effets->nombreSupprimesAvecLImport($import, $idsSupprimes),
            'nb_exclues' => $operations->nombreExcluesDeLImport($import),
            'nb_lignes' => \count($idsSupprimes),
            'avertissement' => $nbOperations > 0 && $imports->aUnPlusRecentAvecDesIgnorees($import),
            'formulaire' => $this->createForm(SuppressionImportType::class, null, [
                'action' => $this->generateUrl('import_suppression', ['id' => $id]),
            ]),
        ]);
    }

    private function rendreLaPage(ImportRepository $imports, ?PanneauImport $panneau): Response
    {
        return $this->render('imports/liste.html.twig', [
            'imports' => $imports->duPlusRecentAuPlusAncien(),
            'panneau' => $panneau,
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
