<?php

declare(strict_types=1);

namespace App\Controller;

use App\Decimal\Decimal;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Form\ActualiserCoursType;
use App\Form\BoutonPanneauType;
use App\Form\ErreursFormulaire;
use App\Form\RatioDivisionType;
use App\Portefeuille\EcritureOperations;
use App\Portefeuille\Liste\BarresPerformance;
use App\Portefeuille\Liste\ColonneTri;
use App\Portefeuille\Liste\EtatListe;
use App\Portefeuille\Liste\ListeLignes;
use App\Portefeuille\Panneau\PanneauLigne;
use App\Portefeuille\Portefeuille;
use App\Repository\OperationRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LigneController extends AbstractController
{
    use ActionsDuPanneau;

    public const string LIGNE_SUPPRIMEE = 'Cette ligne n\'existe plus. Consultez la liste des lignes.';
    public const string OPERATION_SUPPRIMEE = 'Cette opération n\'existe plus. Rien n\'a été modifié.';
    public const string OPERATION_EXCLUE = 'Opération exclue du calcul.';
    public const string OPERATION_REINTEGREE = 'Opération réintégrée dans le calcul.';
    public const string OPERATIONS_REINTEGREES = 'Opérations réintégrées dans le calcul : %d.';
    private const string FOCUS_OPERATION = 'focus_operation';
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
        return $this->rendreLaListe($request, null);
    }

    /**
     * Panneau d'une ligne (RG-79 à RG-82) : le cadre « panneau » seul quand la liste est déjà affichée, sinon la liste avec le panneau
     * ouvert par-dessus, qui sert au rechargement (RG-81) et de page de secours (RG-82).
     */
    #[Route('/ligne/{id}', name: 'ligne_panneau', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function panneau(?Ligne $ligne, Request $request): Response
    {
        if (null === $ligne) {
            return $this->ligneSupprimee($request);
        }

        // RG-228 : l'adresse d'un ancien titre ouvre le panneau de sa ligne.
        $affichee = $this->portefeuille->chaines()->racine($ligne);
        if ($affichee !== $ligne) {
            return $this->redirectToRoute('ligne_panneau', ['id' => $affichee->getId()] + EtatListe::depuisRequete($request)->parametres());
        }

        return $this->afficherLePanneau($ligne, $request);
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
        EcritureOperations $ecriture,
    ): Response {
        if (null === $ligne) {
            return $this->ligneSupprimee($request);
        }

        if (null === $division) {
            $this->addFlash('erreur', self::DIVISION_SUPPRIMEE);

            return $this->redirectToRoute('ligne_panneau', ['id' => $ligne->getId()] + EtatListe::depuisRequete($request)->parametres());
        }

        if (!$this->estDeLaLigne($division, $ligne) || TypeOperation::Division !== $division->type) {
            throw $this->createNotFoundException();
        }

        $etat = EtatListe::depuisRequete($request);
        $formulaire = $this->formulaireRatio($ligne, $division, $etat);
        $formulaire->handleRequest($request);
        if (!$formulaire->isSubmitted()) {
            // Un POST sans les champs du formulaire est refusé comme les autres saisies : Turbo n'accepte pas un POST en 200.
            return $this->afficherLaBoite($ligne, $division, $formulaire, $etat, $request->isMethod('POST') ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK);
        }

        ErreursFormulaire::isolerLaPageExpiree($formulaire);
        if (!$formulaire->isValid()) {
            return $this->afficherLaBoite($ligne, $division, $formulaire, $etat, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $saisie = $formulaire->get('ratio')->getData();
        $ratio = \is_string($saisie) ? Decimal::depuisTexte($saisie) : null;
        $ecriture->executer(static fn () => $division->definirRatio($ratio));
        $this->addFlash('succes', 'Ratio de division enregistré.');

        return $this->redirectToRoute('ligne_panneau', ['id' => $ligne->getId()] + $etat->parametres());
    }

    /**
     * Bouton « Exclure » d'une opération (RG-93).
     */
    #[Route('/ligne/{id}/operation/{operation}/exclusion', name: 'ligne_operation_exclure', methods: ['POST'], requirements: ['id' => '\d+', 'operation' => '\d+'])]
    public function exclure(
        ?Ligne $ligne,
        #[MapEntity(id: 'operation')]
        ?Operation $operation,
        Request $request,
        OperationRepository $operations,
        EcritureOperations $ecriture,
    ): Response {
        return $this->changerLExclusion($ligne, $operation, $request, $operations, $ecriture, true);
    }

    /**
     * Bouton « Tout réintégrer » : toutes les opérations exclues de la ligne, anciens titres compris (RG-235).
     */
    #[Route('/ligne/{id}/reintegration', name: 'ligne_reintegrer_tout', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function reintegrerTout(?Ligne $ligne, Request $request, OperationRepository $operations, EcritureOperations $ecriture): Response
    {
        if (null === $ligne) {
            return $this->ligneSupprimee($request);
        }

        if ($this->boutonEnvoye($this->formulaires, $request)) {
            $nombre = $ecriture->executer(function () use ($ligne, $operations): int {
                $chaines = $this->portefeuille->chaines();

                return $operations->reintegrerTout($chaines->titres($chaines->racine($ligne)));
            });
            $this->addFlash('succes', \sprintf(self::OPERATIONS_REINTEGREES, $nombre));
        }

        return $this->retourAuPanneau($ligne, $request);
    }

    /**
     * Bouton « Réintégrer » d'une opération exclue (RG-94).
     */
    #[Route('/ligne/{id}/operation/{operation}/reintegration', name: 'ligne_operation_reintegrer', methods: ['POST'], requirements: ['id' => '\d+', 'operation' => '\d+'])]
    public function reintegrer(
        ?Ligne $ligne,
        #[MapEntity(id: 'operation')]
        ?Operation $operation,
        Request $request,
        OperationRepository $operations,
        EcritureOperations $ecriture,
    ): Response {
        return $this->changerLExclusion($ligne, $operation, $request, $operations, $ecriture, false);
    }

    /**
     * L'opération et la ligne de l'adresse font partie de la même ligne affichée, anciens titres compris (RG-228).
     */
    private function estDeLaLigne(Operation $operation, Ligne $ligne): bool
    {
        if ($operation->ligne === $ligne) {
            return true;
        }
        $chaines = $this->portefeuille->chaines();

        return $chaines->racine($operation->ligne) === $chaines->racine($ligne);
    }

    /**
     * Fixe l'état d'exclusion d'une opération (RG-93, RG-94) et revient au panneau à jour. Ordre des contrôles : ligne absente (RG-37),
     * opération absente (RG-98), opération d'une autre ligne (404), jeton invalide (page expirée), puis écriture.
     */
    private function changerLExclusion(?Ligne $ligne, ?Operation $operation, Request $request, OperationRepository $operations, EcritureOperations $ecriture, bool $exclue): Response
    {
        if (null === $ligne) {
            return $this->ligneSupprimee($request);
        }

        if (null === $operation) {
            $this->addFlash('erreur', self::OPERATION_SUPPRIMEE);

            return $this->retourAuPanneau($ligne, $request);
        }

        if (!$this->estDeLaLigne($operation, $ligne)) {
            throw $this->createNotFoundException();
        }

        if (!$this->boutonEnvoye($this->formulaires, $request)) {
            return $this->retourAuPanneau($ligne, $request);
        }

        // Un événement dont l'effet ou les actions reçues sont saisis ne s'exclut pas (RG-93) : la demande d'une page ancienne est refusée (RG-238).
        $portefeuille = $this->portefeuille;
        $faite = $ecriture->executer(static fn (): ?bool => $exclue && $portefeuille->chaines()->estPourvu($operation) ? null : $operations->definirExclusion($operation, $exclue));
        if (true !== $faite) {
            $this->addFlash('erreur', null === $faite ? EffetTitresController::SAISIE_IMPOSSIBLE : self::OPERATION_SUPPRIMEE);

            return $this->retourAuPanneau($ligne, $request);
        }

        $request->getSession()->set(self::FOCUS_OPERATION, $operation->getId());
        $this->addFlash('succes', $exclue ? self::OPERATION_EXCLUE : self::OPERATION_REINTEGREE);

        return $this->retourAuPanneau($ligne, $request);
    }

    private function rendreLaListe(Request $request, ?Ligne $ligne): Response
    {
        $etat = EtatListe::depuisRequete($request);
        $liste = $this->portefeuille->liste($etat->periode);
        $toutes = $liste->lignes;
        // Le panneau de la page de secours porte sur la période et le jour de la liste affichée derrière lui (D9).
        $panneau = null === $ligne ? null : $this->portefeuille->panneau($ligne, $etat->periode, $liste->periode);

        return $this->render('ligne/liste.html.twig', [
            'lignes' => ListeLignes::composer($toutes, $etat),
            'total' => \count($toutes),
            'etat' => $etat,
            'colonnes' => ColonneTri::cases(),
            'chiffres' => $liste->chiffres,
            'actuel' => $liste->actuel,
            'dateCoursCompares' => $liste->dateCoursCompares,
            'masquees' => $liste->nombreMasquees,
            'cw8' => $liste->cw8,
            'barres' => BarresPerformance::composer($liste->chiffres->performance, $liste->cw8->performance),
            'resolue' => $liste->periode,
            'lignesEcartees' => $liste->messageLignesEcartees(),
            'totalAuDebut' => $liste->totalAuDebut,
            'aCorriger' => $liste->aCorriger,
            'formulaire_actualisation' => $this->createForm(ActualiserCoursType::class, null, ['action' => $this->generateUrl('cours_actualiser', $etat->parametres())]),
            'panneau' => $panneau,
            'focus' => null === $panneau ? null : $this->operationAFocaliser($request),
            'formulaires' => null === $panneau ? [] : $this->formulairesPanneau($panneau),
        ]);
    }

    private function afficherLePanneau(Ligne $ligne, Request $request): Response
    {
        if ('panneau' !== $request->headers->get('Turbo-Frame')) {
            return $this->rendreLaListe($request, $ligne);
        }

        $etat = EtatListe::depuisRequete($request);
        $panneau = $this->portefeuille->panneau($ligne, $etat->periode);

        return $this->render('ligne/panneau.html.twig', [
            'panneau' => $panneau,
            'etat' => $etat,
            'focus' => $this->operationAFocaliser($request),
            'formulaires' => $this->formulairesPanneau($panneau),
        ]);
    }

    /**
     * Opération dont le bouton reçoit la sélection clavier après une exclusion ou une réintégration : donnée de session à usage unique.
     */
    private function operationAFocaliser(Request $request): ?int
    {
        $id = $request->getSession()->remove(self::FOCUS_OPERATION);

        return \is_int($id) ? $id : null;
    }

    /**
     * Un formulaire (donc une vue) par bouton : un champ de formulaire ne se rend qu'une fois, et chaque bouton doit porter le champ de jeton
     * complet (data-controller="csrf-protection"), faute de quoi le jeton n'est pas doublé dans un cookie et la requête est refusée (RG-93).
     *
     * @return array<string, FormView> par clé de bouton, celle qu'utilise le gabarit du panneau
     */
    private function formulairesPanneau(PanneauLigne $panneau): array
    {
        $cles = ['reintegration'];
        foreach ($panneau->elements as $element) {
            $id = $element->operation->getId() ?? throw new \LogicException('Opération non enregistrée.');
            array_push($cles, 'exclusion-'.$id, 'traitement-'.$id);
            if (null !== $effet = $element->effet?->effet->getId()) {
                $cles[] = 'annulation-'.$effet;
            }
            if (null !== $reception = $element->distribution?->getId()) {
                $cles[] = 'reception-'.$reception;
            }
        }
        foreach ($panneau->anciensTitres as $ancien) {
            $cles[] = 'ancien-'.$ancien->effet->getId();
        }

        $formulaires = [];
        foreach ($cles as $cle) {
            $formulaires[$cle] = $this->formulaires->createNamed(BoutonPanneauType::NOM, BoutonPanneauType::class)->createView();
        }

        return $formulaires;
    }

    /**
     * @param FormInterface<array{ratio: ?string}> $formulaire
     */
    private function afficherLaBoite(Ligne $ligne, Operation $division, FormInterface $formulaire, EtatListe $etat, int $statut): Response
    {
        return $this->render('ligne/ratio_boite.html.twig', [
            'formulaire' => $formulaire,
            'erreurs' => ErreursFormulaire::messages($formulaire),
            'division' => $division,
            'retour' => $this->generateUrl('ligne_panneau', ['id' => $ligne->getId()]),
            'retour_parametres' => $etat->parametres(),
        ], new Response(status: $statut));
    }

    /**
     * @return FormInterface<array{ratio: ?string}>
     */
    private function formulaireRatio(Ligne $ligne, Operation $division, EtatListe $etat): FormInterface
    {
        $ratio = $division->ratioDivision();

        return $this->formulaires->createNamed(
            self::nomFormulaireRatio($division),
            RatioDivisionType::class,
            ['ratio' => null === $ratio ? null : str_replace('.', ',', Decimal::compact($ratio))],
            ['action' => $this->generateUrl('ligne_ratio_division', ['id' => $ligne->getId(), 'division' => $division->getId()] + $etat->parametres())],
        );
    }

    private static function nomFormulaireRatio(Operation $division): string
    {
        return 'ratio_'.$division->getId();
    }
}
