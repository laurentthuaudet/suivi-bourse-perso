/*
 * Fonctions pures de la frise des opérations d'une ligne (RG-166 à RG-173), sans dépendance ni accès au DOM.
 * Le serveur a tout calculé : les jours sont des numéros de jour (jours depuis le 01/01/1970), les montants des centimes entiers.
 * Ici, on ne fait que retrouver une valeur déjà arrondie et la mettre en forme ; aucun montant n'est calculé en flottant.
 */

import { formaterMontant } from './repartition.js';

export const LIBELLE_ARGENT = 'Argent net engagé';
export const LIBELLE_LIGNE = 'Valeur de la ligne';
export const LIBELLE_CW8 = 'CW8 à flux identiques';
export const LIBELLE_VALEUR = 'Valeur actuelle';

const MS_PAR_JOUR = 86_400_000;
const DATE = new Intl.DateTimeFormat('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', timeZone: 'UTC' });
const MOIS = new Intl.DateTimeFormat('fr-FR', { month: 'long', year: 'numeric', timeZone: 'UTC' });

/**
 * « 03/03/2025 », sans effet du fuseau ni de l'heure d'été.
 */
export function formaterDate(jour) {
    return DATE.format(new Date(jour * MS_PAR_JOUR));
}

/**
 * Montant d'une infobulle, comme le filtre Twig « montant » (RG-168).
 */
export function formaterCentimes(centimes) {
    return formaterMontant(BigInt(centimes));
}

/**
 * Montant d'une graduation de l'axe des montants, en euros sans décimale (« 1 000 € »).
 */
export function formaterEuros(euros) {
    const arrondi = Math.round(euros);

    return `${arrondi < 0 ? '-' : ''}${String(Math.abs(arrondi)).replace(/\B(?=(\d{3})+(?!\d))/g, ' ')} €`;
}

/**
 * Graduations de l'axe du temps (RG-166) : 1er janvier de chaque année (« 2021 ») ou 1er de chaque mois (« mars 2026 »), dans [debut, fin].
 *
 * @returns {{jour: number, libelle: string}[]}
 */
export function graduations(debut, fin, mode) {
    const depart = new Date(debut * MS_PAR_JOUR);
    const marques = [];
    let annee = depart.getUTCFullYear();
    let mois = mode === 'annee' ? 0 : depart.getUTCMonth();
    for (;;) {
        const date = new Date(Date.UTC(annee, mois, 1));
        const jour = date.getTime() / MS_PAR_JOUR;
        if (jour > fin) {
            return marques;
        }
        if (jour >= debut) {
            marques.push({ jour, libelle: mode === 'annee' ? String(annee) : MOIS.format(date) });
        }
        if (mode === 'annee') {
            annee += 1;
        } else if (mois === 11) {
            mois = 0;
            annee += 1;
        } else {
            mois += 1;
        }
    }
}

/**
 * Indice du dernier élément trié qui ne dépasse pas la valeur ; -1 s'il n'y en a pas.
 */
export function dernierJusqua(jours, valeur) {
    let bas = 0;
    let haut = jours.length - 1;
    let trouve = -1;
    while (bas <= haut) {
        const milieu = (bas + haut) >> 1;
        if (jours[milieu] <= valeur) {
            trouve = milieu;
            bas = milieu + 1;
        } else {
            haut = milieu - 1;
        }
    }

    return trouve;
}

/**
 * Infobulle d'un jour sur les courbes (RG-173) : « Argent net engagé », puis, si ce jour est couvert par la courbe correspondante,
 * « Valeur de la ligne » (RG-177) et « CW8 à flux identiques » ; `null` hors de la période du premier flux à la fin de l'axe.
 *
 * @returns {{date: string, lignes: string[]}|null}
 */
export function infobulleDuJour(donnees, jour) {
    const { escalier, ligne, cw8, fin } = donnees;
    if (escalier.length === 0 || jour < escalier[0][0] || jour > fin) {
        return null;
    }
    const marche = dernierJusqua(escalier.map((m) => m[0]), jour);
    const lignes = [`${LIBELLE_ARGENT} : ${formaterCentimes(escalier[marche][1])}`];
    if (ligne !== null && jour >= ligne.j[0] && jour <= ligne.j[ligne.j.length - 1]) {
        lignes.push(`${LIBELLE_LIGNE} : ${formaterCentimes(ligne.c[dernierJusqua(ligne.j, jour)])}`);
    }
    if (cw8 !== null && jour >= cw8.j[0] && jour <= cw8.j[cw8.j.length - 1]) {
        lignes.push(`${LIBELLE_CW8} : ${formaterCentimes(cw8.c[dernierJusqua(cw8.j, jour)])}`);
    }

    return { date: formaterDate(jour), lignes };
}

/**
 * Infobulle d'un jour d'opérations (RG-168) : la date puis une ligne par opération non exclue, déjà composées par le serveur.
 */
export function infobulleDesOperations(groupe) {
    return { date: groupe.d, lignes: groupe.l };
}

/**
 * Infobulle du point « Valeur actuelle » (RG-172).
 */
export function infobulleDeLaValeur(valeur) {
    const lignes = [`${LIBELLE_VALEUR} : ${formaterCentimes(valeur.c)}`];
    if (valeur.cw8 !== null) {
        lignes.push(`${LIBELLE_CW8} : ${formaterCentimes(valeur.cw8)}`);
    }

    return { date: formaterDate(valeur.j), lignes };
}
