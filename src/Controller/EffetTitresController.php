<?php

declare(strict_types=1);

namespace App\Controller;

use App\Decimal\Decimal;
use App\Entity\Ligne;
use App\Form\EffetTitresType;
use App\Form\ErreursFormulaire;
use App\Format\PointFinal;
use App\Portefeuille\Liste\EtatListe;
use App\Portefeuille\Titres\ContexteSaisie;
use App\Portefeuille\Titres\IssueSaisie;
use App\Portefeuille\Titres\SaisieEffets;
use BcMath\Number;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Effets des événements de titres et rattachements : boîtes de saisie et boutons du panneau (RG-224 à RG-233, RG-238, RG-243).
 */
final class EffetTitresController extends AbstractController
{
    use ActionsDuPanneau;

    public const string SAISIE_IMPOSSIBLE = 'Cette saisie n\'est plus possible : l\'événement ou le rattachement a changé. Rien n\'a été modifié.';
    public const string EFFET_ENREGISTRE = 'Effet enregistré.';
    public const string TITRE_RATTACHE = 'Titre rattaché à %s';
    public const string RATTACHEMENT_MODIFIE = 'Rattachement modifié.';
    public const string EFFET_ANNULE = 'Effet annulé.';
    public const string RATTACHEMENT_ANNULE = 'Rattachement annulé : %s est de nouveau une ligne séparée.';
    public const string EVENEMENT_TRAITE = 'Événement marqué comme traité.';
    public const string EVENEMENT_A_TRAITER = 'Événement remis à traiter.';

    public function __construct(
        private readonly SaisieEffets $saisies,
        private readonly FormFactoryInterface $formulaires,
        private readonly ClockInterface $horloge,
    ) {
    }

    /**
     * Effet d'un événement (RG-224) ; `?effet=` désigne la saisie modifiée.
     */
    #[Route('/ligne/{id}/operation/{operation}/effet', name: 'ligne_effet', methods: ['GET', 'POST'], requirements: ['id' => '\d+', 'operation' => '\d+'])]
    public function effet(?Ligne $ligne, int $operation, Request $request): Response
    {
        return $this->saisir($ligne, $operation, $request->query->has('effet') ? $request->query->getInt('effet') : null, $request);
    }

    /**
     * Rattachement sans événement (RG-227).
     */
    #[Route('/ligne/{id}/rattachement', name: 'ligne_rattachement', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function rattachement(?Ligne $ligne, Request $request): Response
    {
        return $this->saisir($ligne, null, null, $request);
    }

    /**
     * Modification d'un rattachement sans événement (RG-243).
     */
    #[Route('/ligne/{id}/rattachement/{effet}', name: 'ligne_rattachement_modifier', methods: ['GET', 'POST'], requirements: ['id' => '\d+', 'effet' => '\d+'])]
    public function modifierLeRattachement(?Ligne $ligne, int $effet, Request $request): Response
    {
        return $this->saisir($ligne, null, $effet, $request);
    }

    /**
     * « Annuler l'effet » et « Annuler le rattachement » (RG-233).
     */
    #[Route('/ligne/{id}/effet/{effet}/annulation', name: 'ligne_effet_annuler', methods: ['POST'], requirements: ['id' => '\d+', 'effet' => '\d+'])]
    public function annuler(?Ligne $ligne, int $effet, Request $request): Response
    {
        if (null === $ligne) {
            return $this->ligneSupprimee($request);
        }

        if ($this->boutonEnvoye($this->formulaires, $request)) {
            $annulee = $this->saisies->annuler($ligne, $effet);
            if (null === $annulee) {
                $this->addFlash('erreur', self::SAISIE_IMPOSSIBLE);
            } else {
                $this->addFlash('succes', null === $annulee->ligneCible ? self::EFFET_ANNULE : \sprintf(self::RATTACHEMENT_ANNULE, $annulee->ligne->instrument));
            }
        }

        return $this->retourAuPanneau($ligne, $request);
    }

    /**
     * « Marquer comme traité » (RG-232).
     */
    #[Route('/ligne/{id}/operation/{operation}/traitement', name: 'ligne_operation_traiter', methods: ['POST'], requirements: ['id' => '\d+', 'operation' => '\d+'])]
    public function traiter(?Ligne $ligne, int $operation, Request $request): Response
    {
        return $this->marquer($ligne, $operation, $request, true);
    }

    /**
     * « Remettre à traiter » (RG-232).
     */
    #[Route('/ligne/{id}/operation/{operation}/remise-a-traiter', name: 'ligne_operation_a_traiter', methods: ['POST'], requirements: ['id' => '\d+', 'operation' => '\d+'])]
    public function remettreATraiter(?Ligne $ligne, int $operation, Request $request): Response
    {
        return $this->marquer($ligne, $operation, $request, false);
    }

    private function marquer(?Ligne $ligne, int $operation, Request $request, bool $traite): Response
    {
        if (null === $ligne) {
            return $this->ligneSupprimee($request);
        }

        if ($this->boutonEnvoye($this->formulaires, $request)) {
            if ($this->saisies->marquer($ligne, $operation, $traite)) {
                $this->addFlash('succes', $traite ? self::EVENEMENT_TRAITE : self::EVENEMENT_A_TRAITER);
            } else {
                $this->addFlash('erreur', self::SAISIE_IMPOSSIBLE);
            }
        }

        return $this->retourAuPanneau($ligne, $request);
    }

    /**
     * Boîte de dialogue d'une saisie et son envoi ; une saisie refusée laisse la boîte ouverte, en 422 (RG-44, RG-234).
     */
    private function saisir(?Ligne $ligne, ?int $idEvenement, ?int $idSaisie, Request $request): Response
    {
        if (null === $ligne) {
            return $this->ligneSupprimee($request);
        }

        $contexte = $this->saisies->contexte($ligne, $idEvenement, $idSaisie);
        if (null === $contexte) {
            return $this->saisieImpossible($ligne, $request);
        }

        $formulaire = $this->formulaire($ligne, $contexte, $idEvenement, $idSaisie, EtatListe::depuisRequete($request));
        $formulaire->handleRequest($request);
        if (!$formulaire->isSubmitted()) {
            // Un POST sans les champs du formulaire est refusé comme les autres saisies : Turbo n'accepte pas un POST en 200.
            return $this->afficherLaBoite($ligne, $contexte, $formulaire, $request, $request->isMethod('POST') ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK);
        }

        ErreursFormulaire::isolerLaPageExpiree($formulaire);
        if (!ErreursFormulaire::estPageExpiree($formulaire)) {
            $this->controlerLaQuantite($contexte, $formulaire);
        }
        if (!$formulaire->isValid()) {
            return $this->afficherLaBoite($ligne, $contexte, $formulaire, $request, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $nombre = EffetTitresType::nombreSaisi($formulaire->get('nombre')->getData());
        $resultat = $this->saisies->enregistrer($ligne, $idEvenement, $idSaisie, self::cibleSaisie($formulaire), self::dateSaisie($formulaire), $nombre);

        if (IssueSaisie::Disparue === $resultat->issue) {
            return $this->saisieImpossible($ligne, $request);
        }
        if (IssueSaisie::TitreRefuse === $resultat->issue) {
            $formulaire->get('titre')->addError(new FormError(EffetTitresType::TITRE_INVALIDE));

            return $this->afficherLaBoite($ligne, $contexte, $formulaire, $request, Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (IssueSaisie::AucuneAction === $resultat->issue) {
            $this->refuserFauteDActions($contexte, $formulaire, $contexte->evenement->date ?? self::dateSaisie($formulaire));

            return $this->afficherLaBoite($ligne, $contexte, $formulaire, $request, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->addFlash('succes', match (true) {
            null !== $contexte->evenement => self::EFFET_ENREGISTRE,
            null !== $contexte->saisie => self::RATTACHEMENT_MODIFIE,
            default => PointFinal::ajouter(\sprintf(self::TITRE_RATTACHE, $resultat->cible?->instrument)),
        });

        return $this->retourAuPanneau($resultat->arrivee ?? $ligne, $request);
    }

    private function saisieImpossible(Ligne $ligne, Request $request): Response
    {
        $this->addFlash('erreur', self::SAISIE_IMPOSSIBLE);

        return $this->retourAuPanneau($ligne, $request);
    }

    /**
     * Formulaire vide à la première saisie ; prérempli à la modification, avec le nombre à jour, ou le nombre saisi à l'origine si le nombre
     * recalculé n'est plus strictement positif (RG-231).
     *
     * @return FormInterface<array{nombre: ?string, titre: ?int, date?: ?\DateTimeImmutable}>
     */
    private function formulaire(Ligne $ligne, ContexteSaisie $contexte, ?int $idEvenement, ?int $idSaisie, EtatListe $etat): FormInterface
    {
        $parametres = ['id' => $ligne->getId()] + $etat->parametres();
        $action = match (true) {
            null !== $idEvenement => $this->generateUrl('ligne_effet', $parametres + ['operation' => $idEvenement] + (null === $idSaisie ? [] : ['effet' => $idSaisie])),
            null !== $idSaisie => $this->generateUrl('ligne_rattachement_modifier', $parametres + ['effet' => $idSaisie]),
            default => $this->generateUrl('ligne_rattachement', $parametres),
        };

        $saisie = $contexte->saisie;
        $donnees = ['nombre' => null, 'titre' => null];
        if (null !== $saisie) {
            $aJour = $this->saisies->applique($contexte)->apres;
            $nombre = $aJour->compare(0) > 0 ? $aJour : $saisie->quantiteApres();
            $donnees = ['nombre' => str_replace('.', ',', Decimal::compact($nombre)), 'titre' => $saisie->ligneCible?->getId()];
        }
        if (null === $contexte->evenement) {
            $donnees['date'] = $saisie?->date;
        }

        return $this->formulaires->createNamed('effet', EffetTitresType::class, $donnees, [
            'action' => $action,
            'evenement' => null !== $contexte->evenement,
            'cibles' => $contexte->cibles,
            'aujourdhui' => new \DateTimeImmutable($this->horloge->now()->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d')),
        ]);
    }

    /**
     * RG-234 : sans action avant l'événement ou la date, l'erreur s'ajoute à celles des champs ; elle n'a de sens qu'avec une date acceptée.
     *
     * @param FormInterface<array{nombre: ?string, titre: ?int, date?: ?\DateTimeImmutable}> $formulaire
     */
    private function controlerLaQuantite(ContexteSaisie $contexte, FormInterface $formulaire): void
    {
        $date = $contexte->evenement?->date;
        if (null === $contexte->evenement) {
            $date = $formulaire->get('date')->isValid() ? self::dateSaisie($formulaire) : null;
        }
        if (null === $date) {
            return;
        }

        $avant = $this->saisies->quantiteAvant($contexte, $date, $contexte->cible(self::cibleSaisie($formulaire)));
        if ($avant->round(6)->compare(0) <= 0) {
            $this->refuserFauteDActions($contexte, $formulaire, $date);
        }
    }

    /**
     * Sous la date d'un rattachement sans événement, en tête de la boîte pour un événement, qui n'a pas de champ de date.
     *
     * @param FormInterface<array{nombre: ?string, titre: ?int, date?: ?\DateTimeImmutable}> $formulaire
     */
    private function refuserFauteDActions(ContexteSaisie $contexte, FormInterface $formulaire, ?\DateTimeImmutable $date): void
    {
        $champ = null === $contexte->evenement ? $formulaire->get('date') : $formulaire;
        $champ->addError(new FormError(\sprintf(EffetTitresType::AUCUNE_ACTION, $date?->format('d/m/Y'))));
    }

    /**
     * @param FormInterface<array{nombre: ?string, titre: ?int, date?: ?\DateTimeImmutable}> $formulaire
     */
    private static function cibleSaisie(FormInterface $formulaire): ?int
    {
        $cible = $formulaire->get('titre')->getData();

        return \is_int($cible) ? $cible : null;
    }

    /**
     * @param FormInterface<array{nombre: ?string, titre: ?int, date?: ?\DateTimeImmutable}> $formulaire
     */
    private static function dateSaisie(FormInterface $formulaire): ?\DateTimeImmutable
    {
        if (!$formulaire->has('date')) {
            return null;
        }
        $date = $formulaire->get('date')->getData();

        return $date instanceof \DateTimeImmutable ? $date : null;
    }

    /**
     * La boîte rappelle la quantité détenue avant : celle de l'événement, celle d'aujourd'hui pour un nouveau rattachement, ou celle de la
     * date enregistrée pour un rattachement sans événement modifié (RG-224, RG-227, RG-243).
     *
     * @param FormInterface<array{nombre: ?string, titre: ?int, date?: ?\DateTimeImmutable}> $formulaire
     */
    private function afficherLaBoite(Ligne $ligne, ContexteSaisie $contexte, FormInterface $formulaire, Request $request, int $statut): Response
    {
        $saisie = $contexte->saisie;
        $quantite = match (true) {
            null !== $saisie => $this->saisies->applique($contexte)->avant,
            null !== $contexte->evenement => $this->saisies->quantiteAvant($contexte, $contexte->evenement->date, null),
            default => $this->saisies->quantiteDetenue($ligne),
        };

        return $this->render('ligne/effet_boite.html.twig', [
            'formulaire' => $formulaire,
            'erreurs' => ErreursFormulaire::messagesDeLaBoite($formulaire),
            'evenement' => $contexte->evenement,
            'saisie' => $saisie,
            'quantite' => self::arrondie($quantite),
            'retour' => $this->generateUrl('ligne_panneau', ['id' => $ligne->getId()]),
            'retour_parametres' => EtatListe::depuisRequete($request)->parametres(),
        ], new Response(status: $statut));
    }

    private static function arrondie(Number $quantite): Number
    {
        return $quantite->round(6);
    }
}
