<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\ErreursFormulaire;
use App\Form\ImportType;
use App\Import\ControleFichier;
use App\Import\EnvoiRefuse;
use App\Import\FichierEnvoye;
use App\Import\ImportOperations;
use App\Import\ImportRefuse;
use App\Portefeuille\Liste\EtatListe;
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
     * Boîte de dialogue « Importer des exports » et son envoi (RG-01, RG-46, RG-51) ; tout refus laisse la boîte ouverte,
     * en 422, sans rien importer (RG-02, RG-03, RG-20, RG-21, RG-22, RG-29, RG-44, RG-52, RG-55, RG-56, RG-58).
     */
    #[Route('/import', name: 'import', methods: ['GET', 'POST'])]
    public function __invoke(Request $request, ImportOperations $import, ControleFichier $controle): Response
    {
        // RG-77 : le tri et la recherche de la liste d'origine suivent l'import et le retour.
        $etat = EtatListe::depuisRequete($request);
        $formulaire = $this->createForm(ImportType::class, null, ['action' => $this->generateUrl('import', $etat->parametres())]);

        // 1. Envoi de plus de 8 Mo : PHP a vidé la requête, seul ce message compte, même session expirée (RG-56).
        if ($request->isMethod('POST') && $request->server->getInt('CONTENT_LENGTH') > ImportRefuse::ENVOI_MAX_OCTETS) {
            return $this->refuser($formulaire, $etat, [ImportRefuse::ENVOI_TROP_VOLUMINEUX]);
        }

        $formulaire->handleRequest($request);

        if (!$formulaire->isSubmitted()) {
            if (!$request->isMethod('POST')) {
                return $this->afficher($formulaire, Response::HTTP_OK, $etat);
            }

            // POST de 8 Mo au plus sans le champ : impossible depuis l'interface (RG-22).
            return $this->refuser($formulaire, $etat, [ImportType::AUCUN_FICHIER]);
        }

        // 2. Page expirée (RG-44) : seul ce message ; les erreurs de réception ajoutées par le champ sont remplacées par les nôtres.
        ErreursFormulaire::isolerLaPageExpiree($formulaire);
        ErreursFormulaire::effacerLesErreursDuChamp($formulaire->get('fichiers'));
        if (!$formulaire->isValid()) {
            return $this->afficher($formulaire, Response::HTTP_UNPROCESSABLE_ENTITY, $etat);
        }

        $recus = $formulaire->get('fichiers')->getData();
        $fichiers = \is_array($recus) ? array_values(array_filter($recus, static fn (mixed $f): bool => $f instanceof UploadedFile)) : [];

        // 3. Plus de 15 fichiers (RG-55) ; 4. aucun fichier (RG-22).
        if (\count($fichiers) > ImportRefuse::FICHIERS_MAX) {
            return $this->refuser($formulaire, $etat, [ImportRefuse::TROP_DE_FICHIERS]);
        }
        if ([] === $fichiers) {
            return $this->refuser($formulaire, $etat, [ImportType::AUCUN_FICHIER]);
        }

        // 5. Chaque fichier : premier défaut conservé ; les autres sont quand même lus pour tout signaler d'un coup (RG-53).
        $envoyes = array_map(static fn (UploadedFile $f): FichierEnvoye => new FichierEnvoye($f->getPathname(), $f->getClientOriginalName(), $controle->refus($f)), $fichiers);

        // Un gros envoi dure plus que la limite de 30 s du serveur : sans délai maximal (RG-49), pour cette requête seulement.
        set_time_limit(0);

        try {
            $this->addFlash('succes', $import->importer($envoyes)->message());
        } catch (EnvoiRefuse $refus) {
            return $this->refuser($formulaire, $etat, $refus->messages);
        }

        return $this->redirectToRoute('ligne_liste', $etat->parametres());
    }

    /**
     * @template T
     *
     * @param FormInterface<T> $formulaire
     * @param list<string>     $messages
     */
    private function refuser(FormInterface $formulaire, EtatListe $etat, array $messages): Response
    {
        foreach ($messages as $message) {
            $formulaire->addError(new FormError($message));
        }

        return $this->afficher($formulaire, Response::HTTP_UNPROCESSABLE_ENTITY, $etat);
    }

    /**
     * @template T
     *
     * @param FormInterface<T> $formulaire
     */
    private function afficher(FormInterface $formulaire, int $statut, EtatListe $etat): Response
    {
        return $this->render('import/boite.html.twig', [
            'formulaire' => $formulaire,
            'erreurs' => ErreursFormulaire::messages($formulaire),
            'retour' => $this->generateUrl('ligne_liste'),
            'retour_parametres' => $etat->parametres(),
        ], new Response(status: $statut));
    }
}
