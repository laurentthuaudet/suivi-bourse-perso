<?php

declare(strict_types=1);

namespace App\Cours;

use App\Change\FournisseurTauxChange;
use App\Entity\Ligne;
use App\Portefeuille\Portefeuille;
use App\Repository\CoursCw8Repository;
use App\Repository\OperationRepository;
use BcMath\Number;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Bouton « Actualiser les cours » (RG-16) : cours des lignes détenues, convertis en euros (RG-18).
 */
final readonly class ActualisationCours
{
    private const int ECHELLE_CONVERSION = 12;

    public function __construct(
        private Portefeuille $portefeuille,
        private FournisseurCours $fournisseurCours,
        private FournisseurTauxChange $tauxChange,
        private EntityManagerInterface $entityManager,
        private FournisseurHistoriqueCw8 $historiqueCw8,
        private OperationRepository $operations,
        private CoursCw8Repository $coursCw8,
    ) {
    }

    public function actualiser(): ResultatActualisation
    {
        // La demande du CW8 part avant celles des lignes et progresse pendant qu'on attend leurs réponses (RG-106).
        $depuis = $this->operations->plusAncienneDate();
        $historique = null === $depuis ? null : $this->historiqueCw8->demander($depuis);

        $detenues = $this->portefeuille->lignesDetenues();
        $cours = $this->fournisseurCours->coursDes($detenues);
        $obtenus = 0;
        $indisponibles = [];
        foreach ($detenues as $ligne) {
            if ($this->actualiserLigne($ligne, $cours[$ligne->isin] ?? null)) {
                ++$obtenus;
            } else {
                $indisponibles[] = self::messageIndisponible($ligne);
            }
        }
        $this->entityManager->flush();

        return new ResultatActualisation($obtenus, \count($detenues), $indisponibles, null === $historique ? null : $this->actualiserCw8($historique));
    }

    /**
     * RG-106, RG-107 : les cours obtenus remplacent ceux conservés ; sinon les cours conservés restent et l'avertissement est rendu.
     * Un historique partiel est conservé sans avertissement.
     */
    private function actualiserCw8(HistoriqueCw8Attendu $historique): ?string
    {
        $cours = $historique->cours();
        if (null !== $cours) {
            $this->coursCw8->remplacer($cours);

            return null;
        }

        $dernier = $this->coursCw8->dernierJour();

        return null === $dernier
            ? 'Cours indisponible pour le CW8 : aucun cours connu.'
            : \sprintf('Cours indisponible pour le CW8 : dernier cours connu du %s conservé.', $dernier->format('d/m/Y'));
    }

    private function actualiserLigne(Ligne $ligne, ?CoursObtenu $cours): bool
    {
        if (null === $cours) {
            return false;
        }

        $taux = 'EUR' === $cours->devise ? new Number(1) : $this->tauxChange->taux($cours->devise, $cours->date);
        if (null === $taux) {
            return false;
        }

        $ligne->enregistrerCours($cours->valeur->div($taux, self::ECHELLE_CONVERSION), $cours->date, $cours->valeur, $cours->devise, $taux);

        return true;
    }

    /**
     * RG-17 : le dernier cours connu est conservé.
     */
    private static function messageIndisponible(Ligne $ligne): string
    {
        $date = $ligne->coursDate();

        return null === $date
            ? \sprintf('Cours indisponible pour %s : aucun cours connu.', $ligne->instrument)
            : \sprintf('Cours indisponible pour %s : dernier cours connu du %s conservé.', $ligne->instrument, $date->format('d/m/Y'));
    }
}
