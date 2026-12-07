/*
 * Calculs de la page « Portefeuille actuel » (RG-116 à RG-118, RG-121, RG-123, RG-126), sans dépendance ni accès au DOM.
 * Ils reproduisent exactement ceux du serveur (App\Portefeuille\Repartition\RepartitionPortefeuille) : les valeurs sont des centimes entiers (BigInt),
 * jamais des flottants, de sorte que 12,25 % s'arrondit à « 12,3 % » ici comme dans l'application.
 */

export const CLE_MASQUEES = 'portefeuille-masquees';
export const NON_CALCULABLE = '—';

/**
 * Montant en euros comme le filtre Twig « montant » : espace ordinaire entre les milliers, virgule décimale.
 */
export function formaterMontant(centimes) {
    const negatif = centimes < 0n;
    const absolu = negatif ? -centimes : centimes;
    const entier = (absolu / 100n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    const decimales = (absolu % 100n).toString().padStart(2, '0');

    return `${negatif ? '-' : ''}${entier},${decimales} €`;
}

/**
 * Part en pour mille, arrondie à la moitié supérieure : floor((2000 × v + S) / (2 × S)).
 */
export function partPourMille(centimes, somme) {
    return (2000n * centimes + somme) / (2n * somme);
}

/**
 * « 70,0 % » ; « moins de 0,1 % » pour une part non nulle qui s'arrondit à 0.
 */
export function libellePart(pourMille, centimes) {
    if (pourMille === 0n && centimes > 0n) {
        return 'moins de 0,1 %';
    }

    return `${pourMille / 10n},${pourMille % 10n} %`;
}

/**
 * État de la répartition pour un ensemble de lignes masquées.
 *
 * @param {{isin: string, centimes: bigint|null, rang: number}[]} lignes
 * @param {Set<string>} masquees codes ISIN masqués (ceux qui ne correspondent à aucune ligne sont sans effet)
 *
 * @returns {{ordre: string[], parts: Map<string, string>, pourMille: Map<string, bigint>, somme: bigint, message: string|null}}
 *   message : 'toutes-masquees', 'aucune-valeur' ou 'somme-nulle' (RG-126), sinon null
 */
export function calculer(lignes, masquees) {
    const estMasquee = (ligne) => masquees.has(ligne.isin);
    const representees = lignes.filter((l) => l.centimes !== null && !estMasquee(l));
    const sansValeur = lignes.filter((l) => l.centimes === null && !estMasquee(l));
    const cachees = lignes.filter(estMasquee);

    const parRang = (a, b) => a.rang - b.rang;
    representees.sort((a, b) => (a.centimes === b.centimes ? parRang(a, b) : (a.centimes > b.centimes ? -1 : 1)));
    sansValeur.sort(parRang);
    cachees.sort(parRang);

    const somme = representees.reduce((total, l) => total + l.centimes, 0n);
    const parts = new Map();
    const pourMille = new Map();
    for (const ligne of representees) {
        if (somme > 0n) {
            const part = partPourMille(ligne.centimes, somme);
            pourMille.set(ligne.isin, part);
            parts.set(ligne.isin, libellePart(part, ligne.centimes));
        } else {
            parts.set(ligne.isin, NON_CALCULABLE);
        }
    }
    for (const ligne of sansValeur) {
        parts.set(ligne.isin, NON_CALCULABLE);
    }
    for (const ligne of cachees) {
        parts.set(ligne.isin, '');
    }

    let message = null;
    if (representees.length === 0) {
        message = cachees.length > 0 ? 'toutes-masquees' : 'aucune-valeur';
    } else if (somme === 0n) {
        message = 'somme-nulle';
    }

    return { ordre: [...representees, ...sansValeur, ...cachees].map((l) => l.isin), parts, pourMille, somme, message };
}

/**
 * Codes ISIN masqués, retenus par le navigateur (RG-123). Stockage refusé, JSON invalide ou valeur inattendue : aucune ligne masquée.
 */
export function lireMasquees() {
    try {
        const valeur = JSON.parse(localStorage.getItem(CLE_MASQUEES) ?? '[]');

        return Array.isArray(valeur) && valeur.every((isin) => typeof isin === 'string') ? new Set(valeur) : new Set();
    } catch {
        return new Set();
    }
}

/**
 * Retient les codes ISIN masqués ; un échec est silencieux : le masquage vaut alors pour la visite seulement (RG-123).
 */
export function ecrireMasquees(masquees) {
    try {
        localStorage.setItem(CLE_MASQUEES, JSON.stringify([...masquees]));
    } catch {
        // Rien n'est retenu, sans message.
    }
}
