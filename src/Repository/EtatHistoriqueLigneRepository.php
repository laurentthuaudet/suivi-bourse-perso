<?php

declare(strict_types=1);

namespace App\Repository;

use App\Cours\EtatHistorique;
use App\Entity\EtatHistoriqueLigne;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EtatHistoriqueLigne>
 */
class EtatHistoriqueLigneRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EtatHistoriqueLigne::class);
    }

    /**
     * État de chaque ligne qui en a un, en une requête.
     *
     * @return array<int, EtatHistorique> par identifiant de ligne
     */
    public function tous(): array
    {
        return $this->lire('', []);
    }

    /**
     * @param array<string, int> $parametres
     *
     * @return array<int, EtatHistorique>
     */
    private function lire(string $filtre, array $parametres): array
    {
        $etats = [];
        foreach ($this->getEntityManager()->getConnection()->fetchAllNumeric('SELECT ligne_id, devise, dernier_rechargement_complet, couvert_jusqu_au, sans_resultat_le FROM etat_historique_ligne'.$filtre, $parametres) as [$ligne, $devise, $rechargement, $couvert, $sansResultat]) {
            if (!\is_int($ligne)) {
                throw new \UnexpectedValueException('État de l\'historique illisible.');
            }
            $etats[$ligne] = new EtatHistorique(
                \is_string($devise) ? $devise : null,
                self::jour($rechargement),
                self::jour($couvert),
                self::jour($sansResultat),
            );
        }

        return $etats;
    }

    /**
     * État d'une ligne ; vide sans rangée.
     */
    public function deLaLigne(int $ligneId): EtatHistorique
    {
        return $this->lire(' WHERE ligne_id = :ligne', ['ligne' => $ligneId])[$ligneId] ?? new EtatHistorique();
    }

    /**
     * Remplace l'état d'une ligne : une requête, utilisable dans la transaction qui écrit ses cours.
     */
    public function ecrire(int $ligneId, EtatHistorique $etat): void
    {
        $this->getEntityManager()->getConnection()->executeStatement(
            'INSERT INTO etat_historique_ligne (ligne_id, devise, dernier_rechargement_complet, couvert_jusqu_au, sans_resultat_le)
            VALUES (:ligne, :devise, :rechargement, :couvert, :sansResultat)
            ON CONFLICT (ligne_id) DO UPDATE SET devise = EXCLUDED.devise, dernier_rechargement_complet = EXCLUDED.dernier_rechargement_complet,
                couvert_jusqu_au = EXCLUDED.couvert_jusqu_au, sans_resultat_le = EXCLUDED.sans_resultat_le',
            [
                'ligne' => $ligneId,
                'devise' => $etat->devise,
                'rechargement' => $etat->dernierRechargementComplet?->format('Y-m-d'),
                'couvert' => $etat->couvertJusquAu?->format('Y-m-d'),
                'sansResultat' => $etat->sansResultatLe?->format('Y-m-d'),
            ],
        );
    }

    private static function jour(mixed $valeur): ?\DateTimeImmutable
    {
        return \is_string($valeur) ? new \DateTimeImmutable($valeur) : null;
    }
}
