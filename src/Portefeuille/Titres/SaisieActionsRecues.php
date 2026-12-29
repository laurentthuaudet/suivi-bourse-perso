<?php

declare(strict_types=1);

namespace App\Portefeuille\Titres;

use App\Entity\ActionsRecues;
use App\Entity\Ligne;
use App\Portefeuille\EcritureOperations;
use App\Portefeuille\Portefeuille;
use App\Repository\LigneRepository;
use App\Repository\OperationRepository;
use BcMath\Number;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Saisie, modification et annulation des actions reçues lors d'une scission (RG-252 à RG-258) ou d'une émission d'actions gratuites
 * (RG-266). Chaque écriture relit l'état en base sous le
 * verrou des écritures d'opérations et le revérifie (RG-238) ; un refus est un résultat, jamais une exception.
 *
 * Chaque relecture des chaînes recharge les entités : les changements en mémoire sont écrits (`flush()`) avant.
 */
final readonly class SaisieActionsRecues
{
    public function __construct(
        private EcritureOperations $ecriture,
        private Portefeuille $portefeuille,
        private LigneRepository $lignes,
        private OperationRepository $operations,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param int      $idEvenement événement dont les actions reçues sont saisies
     * @param int|null $idSaisie    saisie à modifier, `null` pour une première saisie
     *
     * @return ContexteReception|null `null` si l'événement n'existe plus sur cette ligne ou si son état ne permet plus la saisie (RG-238)
     */
    public function contexte(Ligne $ligne, int $idEvenement, ?int $idSaisie): ?ContexteReception
    {
        $chaines = $this->portefeuille->chaines();
        $evenement = $this->portefeuille->evenement($chaines, $ligne, $idEvenement);
        if (null === $evenement || $evenement->exclueDuCalcul || !$evenement->type->distribueDesActions()) {
            return null;
        }
        $reception = $chaines->receptionDe($evenement);
        if ($reception?->getId() !== $idSaisie) {
            return null;
        }

        return new ContexteReception($evenement, $reception, ChainesDeTitres::trierParNom($this->lignes->toutes()), $chaines);
    }

    /**
     * Enregistre ou modifie les actions reçues. La marque « traité » de l'événement est effacée.
     *
     * @param int|null    $idTitre titre choisi dans la liste, `null` pour un titre absent de la liste (RG-254) ; non lu, comme `$nom` et
     *                             `$isin`, quand le titre reçu est celui de l'événement (RG-266)
     * @param string|null $nom     nom du titre à créer
     * @param string|null $isin    code ISIN du titre à créer, en majuscules et sans espaces
     */
    public function enregistrer(Ligne $ligne, int $idEvenement, ?int $idSaisie, ?int $idTitre, ?string $nom, ?string $isin, Number $nombre): ResultatSaisie
    {
        return $this->ecriture->executer(function () use ($ligne, $idEvenement, $idSaisie, $idTitre, $nom, $isin, $nombre): ResultatSaisie {
            $contexte = $this->contexte($ligne, $idEvenement, $idSaisie);
            if (null === $contexte) {
                return new ResultatSaisie(IssueSaisie::Disparue);
            }
            $evenement = $contexte->evenement;

            if (!$evenement->type->titreRecuAuChoix()) {
                $titre = $evenement->ligne;
            } elseif (null === $idTitre) {
                if (null === $nom || null === $isin) {
                    throw new \LogicException('Un titre à créer a un nom et un code ISIN.');
                }
                if ([] !== $this->lignes->parIsin([$isin])) {
                    return new ResultatSaisie(IssueSaisie::IsinConnu);
                }
                $titre = new Ligne($isin, $nom, null, $evenement->date);
                // RG-254 : le prochain import de ce code ISIN remplace le nom et le symbole.
                $titre->remplacerInstrumentAuProchainImport();
                $this->entityManager->persist($titre);
            } else {
                $titre = $contexte->titre($idTitre);
                if (null === $titre) {
                    return new ResultatSaisie(IssueSaisie::TitreRefuse);
                }
            }

            $reception = $contexte->reception;
            $precedent = $reception?->ligne;
            if (null === $reception) {
                $this->entityManager->persist(new ActionsRecues($evenement, $titre, $nombre));
            } else {
                $reception->modifier($titre, $nombre);
            }
            $this->operations->definirTraitement($evenement, false);
            $this->entityManager->flush();

            $supprimee = $precedent === $titre ? null : $this->supprimerSiVide($precedent);

            return new ResultatSaisie(IssueSaisie::Enregistree, $this->portefeuille->chaines()->racine($evenement->ligne), ligneSupprimee: $supprimee);
        });
    }

    /**
     * Annule les actions reçues saisies sur un événement de la ligne (RG-258).
     *
     * @return ResultatSaisie|null `null` si la saisie n'existe plus sur cette ligne (RG-238)
     */
    public function annuler(Ligne $ligne, int $idSaisie): ?ResultatSaisie
    {
        return $this->ecriture->executer(function () use ($ligne, $idSaisie): ?ResultatSaisie {
            $chaines = $this->portefeuille->chaines();
            $reception = $chaines->reception($idSaisie);
            if (null === $reception || $chaines->racine($reception->operation->ligne) !== $chaines->racine($ligne)) {
                return null;
            }
            $this->entityManager->remove($reception);
            $this->entityManager->flush();

            $supprimee = $this->supprimerSiVide($reception->ligne);

            return new ResultatSaisie(IssueSaisie::Enregistree, $this->portefeuille->chaines()->racine($reception->operation->ligne), ligneSupprimee: $supprimee);
        });
    }

    /**
     * @return string|null nom du titre, si sa ligne n'avait plus ni opération ni action reçue et a été supprimée
     */
    private function supprimerSiVide(?Ligne $titre): ?string
    {
        $id = $titre?->getId();

        return null !== $id && $this->lignes->supprimerVides([$id]) > 0 ? $titre->instrument : null;
    }
}
