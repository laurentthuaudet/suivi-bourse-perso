<?php

declare(strict_types=1);

namespace App\Portefeuille\Titres;

use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\FamilleOperation;
use App\Portefeuille\Detention\EffetApplique;
use App\Portefeuille\Detention\QuantiteDetenue;
use App\Portefeuille\EcritureOperations;
use App\Portefeuille\Portefeuille;
use App\Repository\LigneRepository;
use App\Repository\OperationRepository;
use BcMath\Number;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Saisies sur les événements de titres : effet, rattachement, annulation, marque « traité » (RG-224 à RG-234, RG-243). Chaque écriture relit
 * l'état en base sous le verrou des écritures d'opérations et le revérifie (RG-238) ; un refus est un résultat, jamais une exception.
 */
final readonly class SaisieEffets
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
     * @param Ligne    $ligne       ligne de l'adresse
     * @param int|null $idEvenement événement dont l'effet est saisi, `null` pour un rattachement sans événement
     * @param int|null $idSaisie    saisie à modifier, `null` pour une première saisie
     *
     * @return ContexteSaisie|null `null` si l'élément n'existe plus sur cette ligne ou si son état ne permet plus la saisie (RG-238)
     */
    public function contexte(Ligne $ligne, ?int $idEvenement, ?int $idSaisie): ?ContexteSaisie
    {
        $chaines = $this->portefeuille->chaines();
        $saisie = null === $idSaisie ? null : $chaines->effet($idSaisie);
        if (null !== $idSaisie && null === $saisie) {
            return null;
        }

        $evenement = null;
        if (null !== $idEvenement) {
            $evenement = $this->evenement($chaines, $ligne, $idEvenement);
            if (null === $evenement || $evenement->exclueDuCalcul || !$evenement->type->accepteUnEffet() || $chaines->effetDe($evenement) !== $saisie) {
                return null;
            }
            $titre = $evenement->ligne;
        } elseif (null !== $saisie) {
            if (null !== $saisie->operation || $chaines->racine($saisie->ligne) !== $chaines->racine($ligne)) {
                return null;
            }
            $titre = $saisie->ligne;
        } else {
            // Nouveau rattachement sans événement : celui de la ligne elle-même, qui n'en est plus une si elle a été rattachée entre-temps.
            if ($chaines->racine($ligne) !== $ligne) {
                return null;
            }
            $titre = $ligne;
        }

        return new ContexteSaisie($titre, $evenement, $saisie, $chaines->ciblesPossibles($titre, $this->lignes->toutes(), $saisie), $chaines);
    }

    /**
     * La saisie modifiée telle qu'elle s'applique aujourd'hui : quantité d'avant et nombre à jour (RG-231).
     */
    public function applique(ContexteSaisie $contexte): EffetApplique
    {
        $saisie = $contexte->saisie ?? throw new \LogicException('Aucune saisie à modifier.');

        return $this->dansLeParcours($contexte->chaines, $saisie);
    }

    /**
     * Quantité détenue par le titre juste avant la saisie, à la date donnée, avec le titre choisi (RG-224, RG-234).
     */
    public function quantiteAvant(ContexteSaisie $contexte, \DateTimeImmutable $date, ?Ligne $cible): Number
    {
        $provisoire = EffetTitres::provisoire($contexte->titre, $contexte->evenement, $cible, $date);

        return $this->dansLeParcours($contexte->chaines->avec($provisoire, $contexte->saisie), $provisoire)->avant;
    }

    /**
     * Quantité détenue aujourd'hui par la ligne (RG-227).
     */
    public function quantiteDetenue(Ligne $ligne): Number
    {
        $chaines = $this->portefeuille->chaines();

        return QuantiteDetenue::depuis($chaines->operationsLigne($ligne, $this->operationsDe($chaines, $ligne))->parcours)->quantite;
    }

    /**
     * Enregistre ou modifie un effet ou un rattachement. La marque « traité » de l'événement est effacée (RG-232).
     *
     * @param \DateTimeImmutable|null $date date saisie d'un rattachement sans événement ; celle de l'événement sinon
     */
    public function enregistrer(Ligne $ligne, ?int $idEvenement, ?int $idSaisie, ?int $idCible, ?\DateTimeImmutable $date, Number $nombre): ResultatSaisie
    {
        return $this->ecriture->executer(function () use ($ligne, $idEvenement, $idSaisie, $idCible, $date, $nombre): ResultatSaisie {
            $contexte = $this->contexte($ligne, $idEvenement, $idSaisie);
            if (null === $contexte) {
                return new ResultatSaisie(IssueSaisie::Disparue);
            }

            $cible = $contexte->cible($idCible);
            if (null === $cible && (null !== $idCible || null === $contexte->evenement)) {
                return new ResultatSaisie(IssueSaisie::TitreRefuse);
            }
            $evenement = $contexte->evenement;
            $date = $evenement->date ?? $date ?? throw new \LogicException('Un rattachement sans événement a une date.');

            $avant = $this->quantiteAvant($contexte, $date, $cible);
            if (!QuantiteDetenue::estStrictementPositive($avant->round(6))) {
                return new ResultatSaisie(IssueSaisie::AucuneAction);
            }

            $saisie = $contexte->saisie;
            if (null !== $saisie) {
                $saisie->modifier($cible, $date, $avant, $nombre);
            } else {
                $saisie = null === $evenement
                    ? EffetTitres::rattachement($contexte->titre, $cible ?? throw new \LogicException('Un rattachement a un nouveau titre.'), $date, $avant, $nombre)
                    : EffetTitres::deLEvenement($evenement, $cible, $avant, $nombre);
                $this->entityManager->persist($saisie);
            }
            if (null !== $evenement) {
                $this->operations->definirTraitement($evenement, false);
            }

            return new ResultatSaisie(IssueSaisie::Enregistree, $contexte->chaines->avec($saisie, $contexte->saisie)->racine($contexte->titre), $cible);
        });
    }

    /**
     * Annule un effet ou un rattachement de la ligne (RG-233).
     *
     * @return EffetTitres|null la saisie supprimée ; `null` si elle n'existe plus sur cette ligne (RG-238)
     */
    public function annuler(Ligne $ligne, int $idSaisie): ?EffetTitres
    {
        return $this->ecriture->executer(function () use ($ligne, $idSaisie): ?EffetTitres {
            $chaines = $this->portefeuille->chaines();
            $saisie = $chaines->effet($idSaisie);
            if (null === $saisie || $chaines->racine($saisie->ligne) !== $chaines->racine($ligne)) {
                return null;
            }
            $this->entityManager->remove($saisie);

            return $saisie;
        });
    }

    /**
     * Marque un événement comme traité ou le remet à traiter (RG-232) ; sans effet s'il est déjà dans cet état (RG-238).
     *
     * @return bool `false` si l'événement n'existe plus sur cette ligne, est exclu ou a un effet saisi (RG-238)
     */
    public function marquer(Ligne $ligne, int $idEvenement, bool $traite): bool
    {
        return $this->ecriture->executer(function () use ($ligne, $idEvenement, $traite): bool {
            $chaines = $this->portefeuille->chaines();
            $evenement = $this->evenement($chaines, $ligne, $idEvenement);
            if (null === $evenement || $evenement->exclueDuCalcul || null !== $chaines->effetDe($evenement)) {
                return false;
            }
            $this->operations->definirTraitement($evenement, $traite);

            return true;
        });
    }

    private function evenement(ChainesDeTitres $chaines, Ligne $ligne, int $id): ?Operation
    {
        return array_find(
            $this->operationsDe($chaines, $chaines->racine($ligne)),
            static fn (Operation $o): bool => $o->getId() === $id && FamilleOperation::EvenementDeTitres === $o->type->famille(),
        );
    }

    /**
     * Opérations de tous les titres d'une ligne affichée, relues en base.
     *
     * @return list<Operation>
     */
    private function operationsDe(ChainesDeTitres $chaines, Ligne $racine): array
    {
        return $this->operations->desLignes(array_map(
            static fn (Ligne $titre): int => $titre->getId() ?? throw new \LogicException('Ligne non enregistrée.'),
            $chaines->titres($racine),
        ));
    }

    private function dansLeParcours(ChainesDeTitres $chaines, EffetTitres $saisie): EffetApplique
    {
        $racine = $chaines->racine($saisie->ligne);
        $effets = $chaines->operationsLigne($racine, $this->operationsDe($chaines, $racine))->parcours->effets;

        return array_find($effets, static fn (EffetApplique $e): bool => $e->effet === $saisie)
            ?? throw new \LogicException('Saisie absente du parcours des quantités.');
    }
}
