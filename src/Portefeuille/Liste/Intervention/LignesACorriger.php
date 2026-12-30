<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste\Intervention;

use App\Portefeuille\Detention\QuantiteDetenue;
use App\Portefeuille\Performance\PerformanceLigne;

/**
 * Lignes dont un chiffre est faux ou absent tant que l'utilisateur n'est pas intervenu (RG-245 à RG-250). Calcul pur : rien n'est stocké.
 */
final class LignesACorriger
{
    /**
     * @param list<PerformanceLigne>         $lignes              toutes les lignes du portefeuille (RG-76)
     * @param array<int, \DateTimeImmutable> $divisionsNonSuivies plus ancienne division publiée absente des opérations (RG-249),
     *                                                            par `spl_object_id` de la ligne
     *
     * @return list<LigneACorriger> les lignes qui ont un motif : détenues d'abord, puis par nom d'instrument et code ISIN (RG-250)
     */
    public static function composer(array $lignes, array $divisionsNonSuivies): array
    {
        $collator = new \Collator('fr_FR');
        usort($lignes, static fn (PerformanceLigne $a, PerformanceLigne $b): int => ($b->estDetenue() <=> $a->estDetenue())
            ?: ($collator->compare($a->ligne->instrument, $b->ligne->instrument) ?: 0)
            ?: ($a->ligne->isin <=> $b->ligne->isin));

        $aCorriger = [];
        foreach ($lignes as $performance) {
            $motifs = self::motifs($performance, $divisionsNonSuivies[spl_object_id($performance->ligne)] ?? null);
            if ([] !== $motifs) {
                $aCorriger[] = new LigneACorriger($performance->ligne, $motifs);
            }
        }

        return $aCorriger;
    }

    /**
     * @return list<string> dans l'ordre de RG-246
     */
    private static function motifs(PerformanceLigne $performance, ?\DateTimeImmutable $divisionNonSuivie): array
    {
        $motifs = [];
        $evenements = $performance->nombreEvenementsDeTitres;
        if ($evenements > 0) {
            $motifs[] = \sprintf(1 === $evenements ? '%d événement de titres non pris en compte' : '%d événements de titres non pris en compte', $evenements);
        }
        if ($performance->divisionARenseigner) {
            $motifs[] = 'division à renseigner';
        }
        if ([] !== $performance->saisiesAVerifier) {
            $motifs[] = 'nombre d\'actions à vérifier';
        }
        // RG-247, RG-271 : un événement, un ratio ou un nombre à vérifier peuvent être la cause du manque : leur motif suffit.
        $manqueExplique = [] !== $motifs;
        if (null !== $performance->venteSansAchat) {
            $motifs[] = \sprintf('vente à 0,00 € du %s sans achat équivalent', $performance->venteSansAchat->format('d/m/Y'));
        }
        if (!$manqueExplique) {
            // RG-271 : la date d'un manque passé n'est donnée que s'il ne manque plus rien aujourd'hui.
            if (QuantiteDetenue::manqueDesActions($performance->quantite)) {
                $motifs[] = 'plus d\'actions vendues que détenues';
            } elseif (null !== $performance->premierJourDeManque) {
                $motifs[] = \sprintf('plus d\'actions vendues que détenues le %s', $performance->premierJourDeManque->format('d/m/Y'));
            }
        }
        if (null !== $divisionNonSuivie) {
            $motifs[] = \sprintf('division du %s absente de vos opérations', $divisionNonSuivie->format('d/m/Y'));
        }
        if ($performance->estDetenue() && null === $performance->dernierCours()) {
            $motifs[] = 'aucun cours connu';
        }

        return $motifs;
    }
}
