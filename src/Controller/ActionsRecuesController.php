<?php

declare(strict_types=1);

namespace App\Controller;

use App\Decimal\Decimal;
use App\Entity\Ligne;
use App\Form\ActionsRecuesType;
use App\Form\EffetTitresType;
use App\Form\ErreursFormulaire;
use App\Format\PointFinal;
use App\Portefeuille\Liste\EtatListe;
use App\Portefeuille\Titres\ContexteReception;
use App\Portefeuille\Titres\IssueSaisie;
use App\Portefeuille\Titres\ResultatSaisie;
use App\Portefeuille\Titres\SaisieActionsRecues;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Actions reçues lors d'une scission ou d'une émission d'actions gratuites : boîte de saisie et bouton d'annulation du panneau
 * (RG-252 à RG-258, RG-266).
 */
final class ActionsRecuesController extends AbstractController
{
    use ActionsDuPanneau;

    public const string ENREGISTREES = 'Actions reçues enregistrées.';
    public const string ANNULEES = 'Actions reçues annulées.';
    public const string LIGNE_SUPPRIMEE_FAUTE_D_OPERATION = 'Ligne supprimée, faute d\'opération : %s';

    public function __construct(
        private readonly SaisieActionsRecues $saisies,
        private readonly FormFactoryInterface $formulaires,
    ) {
    }

    /**
     * Saisie des actions reçues d'un événement (RG-252, RG-266) ; `?reception=` désigne la saisie modifiée.
     */
    #[Route('/ligne/{id}/operation/{operation}/actions-recues', name: 'ligne_actions_recues', methods: ['GET', 'POST'], requirements: ['id' => '\d+', 'operation' => '\d+'])]
    public function saisir(?Ligne $ligne, int $operation, Request $request): Response
    {
        if (null === $ligne) {
            return $this->ligneSupprimee($request);
        }

        $idSaisie = $request->query->has('reception') ? $request->query->getInt('reception') : null;
        $contexte = $this->saisies->contexte($ligne, $operation, $idSaisie);
        if (null === $contexte) {
            return $this->saisieImpossible($ligne, $request);
        }

        $formulaire = $this->formulaire($ligne, $contexte, $operation, $idSaisie, EtatListe::depuisRequete($request));
        $formulaire->handleRequest($request);
        if (!$formulaire->isSubmitted()) {
            // Un POST sans les champs du formulaire est refusé comme les autres saisies : Turbo n'accepte pas un POST en 200.
            return $this->afficherLaBoite($ligne, $contexte, $formulaire, $request, $request->isMethod('POST') ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK);
        }

        ErreursFormulaire::isolerLaPageExpiree($formulaire);
        if (!$formulaire->isValid()) {
            return $this->afficherLaBoite($ligne, $contexte, $formulaire, $request, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // RG-266 : sans champ « Titre reçu », le titre est celui de l'événement.
        $titre = $formulaire->has('titre') ? $formulaire->get('titre')->getData() : null;
        $absent = ActionsRecuesType::TITRE_ABSENT === $titre;
        $resultat = $this->saisies->enregistrer(
            $ligne,
            $operation,
            $idSaisie,
            \is_int($titre) && !$absent ? $titre : null,
            $absent ? self::texte($formulaire, 'nom') : null,
            $absent ? self::texte($formulaire, 'isin') : null,
            EffetTitresType::nombreSaisi($formulaire->get('nombre')->getData()),
        );

        if (IssueSaisie::Disparue === $resultat->issue) {
            return $this->saisieImpossible($ligne, $request);
        }
        if (IssueSaisie::TitreRefuse === $resultat->issue || IssueSaisie::IsinConnu === $resultat->issue) {
            [$champ, $message] = IssueSaisie::TitreRefuse === $resultat->issue
                ? ['titre', EffetTitresType::TITRE_INVALIDE]
                : ['isin', ActionsRecuesType::ISIN_CONNU];
            $formulaire->get($champ)->addError(new FormError($message));

            return $this->afficherLaBoite($ligne, $contexte, $formulaire, $request, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->terminer(self::ENREGISTREES, $resultat, $ligne, $request);
    }

    /**
     * « Annuler les actions reçues » (RG-258).
     */
    #[Route('/ligne/{id}/actions-recues/{reception}/annulation', name: 'ligne_actions_recues_annuler', methods: ['POST'], requirements: ['id' => '\d+', 'reception' => '\d+'])]
    public function annuler(?Ligne $ligne, int $reception, Request $request): Response
    {
        if (null === $ligne) {
            return $this->ligneSupprimee($request);
        }

        if (!$this->boutonEnvoye($this->formulaires, $request)) {
            return $this->retourAuPanneau($ligne, $request);
        }

        $resultat = $this->saisies->annuler($ligne, $reception);

        return null === $resultat ? $this->saisieImpossible($ligne, $request) : $this->terminer(self::ANNULEES, $resultat, $ligne, $request);
    }

    /**
     * Message de succès, puis panneau de la ligne qui affiche le titre de l'événement : celle de l'adresse a pu être supprimée (RG-258).
     */
    private function terminer(string $message, ResultatSaisie $resultat, Ligne $ligne, Request $request): Response
    {
        if (null !== $resultat->ligneSupprimee) {
            $message .= ' '.PointFinal::ajouter(\sprintf(self::LIGNE_SUPPRIMEE_FAUTE_D_OPERATION, $resultat->ligneSupprimee));
        }
        $this->addFlash('succes', $message);

        return $this->retourAuPanneau($resultat->arrivee ?? $ligne, $request);
    }

    private function saisieImpossible(Ligne $ligne, Request $request): Response
    {
        $this->addFlash('erreur', EffetTitresController::SAISIE_IMPOSSIBLE);

        return $this->retourAuPanneau($ligne, $request);
    }

    /**
     * Formulaire vide à la première saisie ; à la modification, le titre et le nombre enregistrés (RG-254).
     *
     * @return FormInterface<array{titre: ?int, nom: ?string, isin: ?string, nombre: ?string}>
     */
    private function formulaire(Ligne $ligne, ContexteReception $contexte, int $idEvenement, ?int $idSaisie, EtatListe $etat): FormInterface
    {
        $reception = $contexte->reception;

        return $this->formulaires->createNamed('actions_recues', ActionsRecuesType::class, [
            'titre' => $reception?->ligne->getId(),
            'nom' => null,
            'isin' => null,
            'nombre' => null === $reception ? null : str_replace('.', ',', Decimal::compact($reception->quantite())),
        ], [
            'action' => $this->generateUrl('ligne_actions_recues', ['id' => $ligne->getId(), 'operation' => $idEvenement]
                + (null === $idSaisie ? [] : ['reception' => $idSaisie]) + $etat->parametres()),
            'titre_au_choix' => $contexte->evenement->type->titreRecuAuChoix(),
            'titres' => $contexte->titres,
            'anciens' => array_values(array_filter($contexte->titres, $contexte->estAncien(...))),
        ]);
    }

    /**
     * @param FormInterface<array{titre: ?int, nom: ?string, isin: ?string, nombre: ?string}> $formulaire
     */
    private static function texte(FormInterface $formulaire, string $champ): ?string
    {
        $texte = $formulaire->get($champ)->getData();

        return \is_string($texte) ? $texte : null;
    }

    /**
     * @param FormInterface<array{titre: ?int, nom: ?string, isin: ?string, nombre: ?string}> $formulaire
     */
    private function afficherLaBoite(Ligne $ligne, ContexteReception $contexte, FormInterface $formulaire, Request $request, int $statut): Response
    {
        return $this->render('ligne/actions_recues_boite.html.twig', [
            'formulaire' => $formulaire,
            'erreurs' => ErreursFormulaire::messagesDeLaBoite($formulaire),
            'evenement' => $contexte->evenement,
            'retour' => $this->generateUrl('ligne_panneau', ['id' => $ligne->getId()]),
            'retour_parametres' => EtatListe::depuisRequete($request)->parametres(),
        ], new Response(status: $statut));
    }
}
