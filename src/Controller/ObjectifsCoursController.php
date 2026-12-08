<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\ErreursFormulaire;
use App\Form\ObjectifsType;
use App\Form\PageExpiree;
use App\Objectif\EnregistrementObjectifs;
use App\Objectif\LigneObjectifs;
use App\Objectif\SaisieLigne;
use App\Objectif\SaisieObjectif;
use App\Objectif\TableauObjectifs;
use App\Portefeuille\Portefeuille;
use App\Repository\ObjectifCoursRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ObjectifsCoursController extends AbstractController
{
    public const string ENREGISTRES = 'Objectifs enregistrés.';
    public const string REFUSES = 'Aucun objectif n\'a été enregistré : corrigez les valeurs signalées.';

    /** Champ caché placé en dernier dans le formulaire : absent, l'envoi a été tronqué par PHP (`max_input_vars`) et rien n'est enregistré (D7). */
    public const string TEMOIN = 'temoin';

    public function __construct(
        private readonly Portefeuille $portefeuille,
        private readonly ObjectifCoursRepository $objectifs,
        private readonly EnregistrementObjectifs $enregistrement,
        private readonly FormFactoryInterface $formulaires,
    ) {
    }

    /**
     * Tableau des objectifs de cours des lignes détenues et son enregistrement (RG-141 à RG-154). Écart, fourchette et chiffres clés portent
     * toujours sur les objectifs enregistrés (RG-152) ; le formulaire, lui, reprend la saisie envoyée.
     */
    #[Route('/objectifs', name: 'objectifs_cours', methods: ['GET', 'POST'])]
    public function objectifs(Request $request): Response
    {
        $tableau = TableauObjectifs::composer($this->portefeuille->lignes(), $this->objectifs->parLigne());
        $ids = array_map(static fn (LigneObjectifs $l): int => $l->idLigne(), $tableau->lignes);
        $formulaire = $this->formulaires->createNamed(ObjectifsType::NOM, ObjectifsType::class, self::donnees($tableau), ['lignes' => $ids]);

        if (!$request->isMethod('POST')) {
            return $this->afficher($tableau, $formulaire, Response::HTTP_OK);
        }

        $envoye = $request->request->all(ObjectifsType::NOM);
        $temoin = '1' === ($envoye[self::TEMOIN] ?? null);
        // Les lignes envoyées sont soumises seules ; une case décochée n'est pas envoyée, donc absente : elle vaut « décochée ».
        $formulaire->submit(self::complete($envoye, $ids), false);

        ErreursFormulaire::isolerLaPageExpiree($formulaire);
        if (!$temoin) {
            ErreursFormulaire::remplacerParLaPageExpiree($formulaire);
        }
        if (!$formulaire->isValid()) {
            $this->addFlash('erreur', ErreursFormulaire::estPageExpiree($formulaire) ? PageExpiree::MESSAGE : self::REFUSES);

            return $this->afficher($tableau, $formulaire, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->enregistrement->enregistrer(self::saisies($formulaire, $ids));
        $this->addFlash('succes', self::ENREGISTRES);

        return $this->redirectToRoute('objectifs_cours', [], Response::HTTP_SEE_OTHER);
    }

    /**
     * @template T
     *
     * @param FormInterface<T> $formulaire
     */
    private function afficher(TableauObjectifs $tableau, FormInterface $formulaire, int $statut): Response
    {
        return $this->render('objectifs/page.html.twig', [
            'tableau' => $tableau,
            'formulaire' => $formulaire->createView(),
            'temoin' => self::TEMOIN,
        ], new Response(status: $statut));
    }

    /**
     * Saisie de départ : les objectifs enregistrés et les coches.
     *
     * @return array<string, array{bas: string, central: string, haut: string, na: bool}>
     */
    private static function donnees(TableauObjectifs $tableau): array
    {
        $donnees = [];
        foreach ($tableau->lignes as $ligne) {
            $donnees[ObjectifsType::nomDeLaLigne($ligne->idLigne())] = [
                'bas' => SaisieObjectif::afficher($ligne->bas),
                'central' => SaisieObjectif::afficher($ligne->central),
                'haut' => SaisieObjectif::afficher($ligne->haut),
                'na' => $ligne->nonApplicable,
            ];
        }

        return $donnees;
    }

    /**
     * Complète la saisie de chaque ligne envoyée : une case décochée n'est pas envoyée, elle vaut « décochée » ; seule la case manque dans
     * un envoi complet (le champ témoin garantit que les champs de texte n'ont pas été tronqués).
     *
     * @param array<int|string, mixed> $envoye
     * @param list<int>                $ids
     *
     * @return array<int|string, mixed>
     */
    private static function complete(array $envoye, array $ids): array
    {
        foreach ($ids as $id) {
            $nom = ObjectifsType::nomDeLaLigne($id);
            if (\is_array($envoye[$nom] ?? null)) {
                $envoye[$nom] += ['bas' => '', 'central' => '', 'haut' => '', 'na' => null];
            }
        }

        return $envoye;
    }

    /**
     * Saisie validée des lignes envoyées ; une ligne absente de l'envoi (devenue détenue entre-temps) n'est pas touchée.
     *
     * @template T
     *
     * @param FormInterface<T> $formulaire
     * @param list<int>        $ids
     *
     * @return array<int, SaisieLigne>
     */
    private static function saisies(FormInterface $formulaire, array $ids): array
    {
        $saisies = [];
        foreach ($ids as $id) {
            $ligne = $formulaire->get(ObjectifsType::nomDeLaLigne($id));
            $donnees = $ligne->getData();
            if (!$ligne->isSubmitted() || !\is_array($donnees)) {
                continue;
            }
            $saisies[$id] = new SaisieLigne(
                SaisieObjectif::lire(\is_string($donnees['bas'] ?? null) ? $donnees['bas'] : null),
                SaisieObjectif::lire(\is_string($donnees['central'] ?? null) ? $donnees['central'] : null),
                SaisieObjectif::lire(\is_string($donnees['haut'] ?? null) ? $donnees['haut'] : null),
                true === ($donnees['na'] ?? false),
            );
        }

        return $saisies;
    }
}
