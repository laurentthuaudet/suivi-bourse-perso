<?php

declare(strict_types=1);

namespace App\Cours;

use App\Change\FournisseurTauxChange;
use App\Entity\Ligne;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Portefeuille;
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
        private ActualisationCw8 $cw8,
        private ActualisationHistoriqueLignes $historiqueLignes,
    ) {
    }

    public function actualiser(): ResultatActualisation
    {
        // Les demandes du CW8 partent avant celles des lignes et progressent pendant qu'on attend leurs réponses (RG-106).
        $historique = $this->cw8->lancer();

        // Un seul calcul des lignes : celles dont l'historique est demandé (détenues ou soldées, RG-180) et celles dont on demande le dernier cours.
        $performances = $this->portefeuille->lignes();
        $historiqueLignes = $this->historiqueLignes->lancer($performances);
        $detenues = array_values(array_map(
            static fn (PerformanceLigne $p): Ligne => $p->ligne,
            array_filter($performances, static fn (PerformanceLigne $p): bool => $p->estDetenue()),
        ));
        $cours = $this->fournisseurCours->coursDes($detenues);
        $taux = $this->tauxDesCours($cours);
        $obtenus = 0;
        $indisponibles = [];
        foreach ($detenues as $ligne) {
            if ($this->actualiserLigne($ligne, $cours[$ligne->isin] ?? null, $taux[$ligne->isin] ?? null)) {
                ++$obtenus;
            } else {
                $indisponibles[] = self::messageIndisponible($ligne);
            }
        }
        $this->entityManager->flush();

        $avertissementCw8 = $this->cw8->terminer($historique);
        $this->historiqueLignes->terminer($historiqueLignes);

        return new ResultatActualisation($obtenus, \count($detenues), $indisponibles, $avertissementCw8);
    }

    /**
     * RG-18 : les taux de tous les cours en devise étrangère sont demandés ensemble.
     *
     * @param array<string, CoursObtenu> $cours par code ISIN
     *
     * @return array<string, Number> par code ISIN
     */
    private function tauxDesCours(array $cours): array
    {
        $etrangers = array_filter($cours, static fn (CoursObtenu $c): bool => 'EUR' !== $c->devise);

        return $this->tauxChange->tauxGroupes(array_map(static fn (CoursObtenu $c): array => [$c->devise, $c->date], $etrangers));
    }

    private function actualiserLigne(Ligne $ligne, ?CoursObtenu $cours, ?Number $tauxObtenu): bool
    {
        if (null === $cours) {
            return false;
        }

        $taux = 'EUR' === $cours->devise ? new Number(1) : $tauxObtenu;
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
