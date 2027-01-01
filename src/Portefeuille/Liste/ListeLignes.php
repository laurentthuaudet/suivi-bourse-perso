<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste;

use App\Portefeuille\Performance\PerformanceLigne;
use BcMath\Number;

/**
 * Lignes de la page « Lignes » dans l'ordre de l'adresse (RG-69). Toutes sont fournies, celles que la recherche écarte
 * (RG-73) sont marquées invisibles : le navigateur trie et filtre sur ces lignes sans interroger le serveur, avec les positions
 * et les textes calculés ici, donc exactement comme le serveur.
 */
final class ListeLignes
{
    /**
     * @param list<PerformanceLigne> $toutes toutes les lignes, dans l'ordre par défaut (RG-26)
     *
     * @return list<LigneListee>
     */
    public static function composer(array $toutes, EtatListe $etat): array
    {
        $triees = null === $etat->colonne ? $toutes : TriLignes::trier($toutes, $etat->colonne, $etat->sens);
        $positions = TriLignes::positions($toutes);

        $rangs = [];
        foreach ($toutes as $rang => $ligne) {
            $rangs[spl_object_id($ligne)] = $rang;
        }

        $visibles = [];
        foreach (RechercheLignes::filtrer($toutes, $etat->mots()) as $ligne) {
            $visibles[spl_object_id($ligne)] = true;
        }

        // RG-302 : l'échelle porte sur toutes les lignes, avant la recherche.
        $echelle = EchelleRendements::de(array_map(static fn (PerformanceLigne $ligne): ?Number => $ligne->rendementTotal(), $toutes));

        return array_map(
            static fn (PerformanceLigne $ligne): LigneListee => new LigneListee(
                $ligne,
                isset($visibles[spl_object_id($ligne)]),
                $rangs[spl_object_id($ligne)],
                $positions[$rangs[spl_object_id($ligne)]],
                RechercheLignes::texte($ligne),
                PastilleInitiales::de($ligne->ligne->instrument, $ligne->ligne->isin),
                $echelle->barre($ligne->rendementTotal()),
            ),
            $triees,
        );
    }
}
