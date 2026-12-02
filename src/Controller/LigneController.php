<?php

declare(strict_types=1);

namespace App\Controller;

use App\Decimal\Decimal;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Form\ActualiserCoursType;
use App\Form\ImportType;
use App\Form\RatioDivisionType;
use App\Performance\CalculPerformance;
use App\Performance\Portefeuille;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LigneController extends AbstractController
{
    public const string LIGNE_SUPPRIMEE = 'Cette ligne n\'existe plus. Consultez la liste des lignes.';
    public const string DIVISION_SUPPRIMEE = 'Cette division d\'actions n\'existe plus. Aucun ratio n\'a été enregistré.';

    public function __construct(
        private readonly Portefeuille $portefeuille,
        private readonly FormFactoryInterface $formulaires,
    ) {
    }

    /**
     * Liste des lignes et « Total portefeuille » (RG-08, RG-15, RG-26).
     */
    #[Route('/', name: 'ligne_liste', methods: ['GET'])]
    public function liste(): Response
    {
        $lignes = $this->portefeuille->lignes();

        return $this->render('ligne/liste.html.twig', [
            'lignes' => $lignes,
            'total' => CalculPerformance::portefeuille($lignes),
            'formulaire_import' => $this->createForm(ImportType::class, null, ['action' => $this->generateUrl('import')]),
            'formulaire_actualisation' => $this->createForm(ActualiserCoursType::class, null, ['action' => $this->generateUrl('cours_actualiser')]),
        ]);
    }

    /**
     * Historique d'une ligne (RG-14, RG-25) et saisie des ratios de division (RG-24).
     */
    #[Route('/ligne/{id}', name: 'ligne_historique', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function historique(?Ligne $ligne): Response
    {
        if (null === $ligne) {
            return $this->ligneSupprimee();
        }

        return $this->afficherHistorique($ligne);
    }

    #[Route('/ligne/{id}/division/{division}', name: 'ligne_ratio_division', methods: ['POST'], requirements: ['id' => '\d+', 'division' => '\d+'])]
    public function ratioDivision(
        ?Ligne $ligne,
        #[MapEntity(id: 'division')]
        ?Operation $division,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        if (null === $ligne) {
            return $this->ligneSupprimee();
        }

        if (null === $division) {
            $this->addFlash('erreur', self::DIVISION_SUPPRIMEE);

            return $this->redirectToRoute('ligne_historique', ['id' => $ligne->getId()]);
        }

        if ($division->ligne !== $ligne || TypeOperation::Division !== $division->type) {
            throw $this->createNotFoundException();
        }

        $formulaire = $this->formulaireRatio($ligne, $division);
        $formulaire->handleRequest($request);
        if (!$formulaire->isSubmitted() || !$formulaire->isValid()) {
            return $this->afficherHistorique($ligne, $formulaire);
        }

        $saisie = $formulaire->get('ratio')->getData();
        $division->definirRatio(\is_string($saisie) ? Decimal::depuisTexte($saisie) : null);
        $entityManager->flush();
        $this->addFlash('succes', 'Ratio de division enregistré.');

        return $this->redirectToRoute('ligne_historique', ['id' => $ligne->getId()]);
    }

    /**
     * Page restée ouverte sur une ligne supprimée avec son import (RG-37).
     */
    private function ligneSupprimee(): Response
    {
        $this->addFlash('erreur', self::LIGNE_SUPPRIMEE);

        return $this->redirectToRoute('ligne_liste');
    }

    /**
     * @param ?FormInterface<array{ratio: ?string}> $formulaireSoumis formulaire de ratio en erreur, réaffiché tel quel
     */
    private function afficherHistorique(Ligne $ligne, ?FormInterface $formulaireSoumis = null): Response
    {
        $historique = $this->portefeuille->historique($ligne);
        $formulaires = [];
        foreach ($historique->elements as $element) {
            $division = $element->division;
            $id = $division?->getId();
            if (null !== $division && null !== $id) {
                $formulaires[$id] = $formulaireSoumis?->getName() === self::nomFormulaireRatio($division)
                    ? $formulaireSoumis
                    : $this->formulaireRatio($ligne, $division);
            }
        }

        return $this->render('ligne/historique.html.twig', [
            'performance' => $historique->performance,
            'elements' => $historique->elements,
            'formulaires_ratio' => array_map(static fn (FormInterface $f) => $f->createView(), $formulaires),
        ], new Response(status: null !== $formulaireSoumis ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    /**
     * @return FormInterface<array{ratio: ?string}>
     */
    private function formulaireRatio(Ligne $ligne, Operation $division): FormInterface
    {
        $ratio = $division->ratioDivision();

        return $this->formulaires->createNamed(
            self::nomFormulaireRatio($division),
            RatioDivisionType::class,
            ['ratio' => null === $ratio ? null : str_replace('.', ',', Decimal::compact($ratio))],
            ['action' => $this->generateUrl('ligne_ratio_division', ['id' => $ligne->getId(), 'division' => $division->getId()])],
        );
    }

    private static function nomFormulaireRatio(Operation $division): string
    {
        return 'ratio_'.$division->getId();
    }
}
