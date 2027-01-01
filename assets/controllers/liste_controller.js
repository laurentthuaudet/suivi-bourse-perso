import { Controller } from '@hotwired/stimulus';

/*
 * Tri et recherche de la liste des lignes (RG-69 à RG-77), dans le navigateur : aucune requête, aucun rechargement.
 * Le serveur rend toutes les lignes, dans l'ordre de l'adresse, avec ce qu'il faut pour trier et filtrer exactement comme lui :
 * la position de la ligne dans chacun des tris (data-tri-<colonne>-<sens>), son rang par défaut (data-rang) et le texte où
 * chercher (data-recherche). L'adresse est mise à jour sans visite (history.replaceState), au format du serveur :
 * un rechargement, « Précédent », « Importer » et « Actualiser les cours » retrouvent ainsi le même affichage (RG-77).
 * Sans JavaScript, le formulaire GET et les en-têtes recalculent la page côté serveur.
 */

const FLECHES = { asc: '▲', desc: '▼' };
const ARIA_SORT = { asc: 'ascending', desc: 'descending' };

// RG-73 : même normalisation que RechercheLignes::normaliser() (décomposition, sans signes diacritiques, minuscules).
const normaliser = (texte) => texte.normalize('NFD').replace(/\p{Mn}+/gu, '').toLowerCase();

const sansModificateur = (event) => event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;

// RG-113 : l'adresse du panneau est celle du nom de l'instrument de la ligne, seul élément de la ligne atteint avec Tab.
const lienDeLaLigne = (cible) => (cible instanceof Element ? cible.closest('tr.ligne')?.querySelector('a[data-panneau-lien]') : null);

export default class extends Controller {
    static targets = ['formulaire', 'champ', 'effacer', 'defaut', 'etat', 'compte', 'retablir', 'annonce', 'aucun', 'tableau', 'corps', 'entete'];
    static values = {
        annonce: String,
        compteUn: String,
        comptePlusieurs: String,
        defaut: String,
        delai: { type: Number, default: 250 },
    };

    #colonne = '';
    #sens = 'asc';
    #minuteur = null;
    #annonce = null;
    #texteAnnonce = '';
    // Cible de l'Espace enfoncé : seul le relâchement sur la même cible active (un bouton natif ne s'active pas si l'on a pressé ailleurs).
    #espaceEnfonce = null;

    connect() {
        // Sans JavaScript, Espace n'active pas ces liens : ils ne sont annoncés comme des boutons que lorsque le contrôleur les active.
        [this.effacerTarget, this.retablirTarget].forEach((lien) => lien.setAttribute('role', 'button'));
        this.corpsTarget.classList.add('cliquable');
        const trie = this.enteteTargets.find((bouton) => bouton.closest('th').hasAttribute('aria-sort'));
        if (trie) {
            this.#colonne = trie.dataset.colonne;
            this.#sens = trie.closest('th').getAttribute('aria-sort') === ARIA_SORT.desc ? 'desc' : 'asc';
        }
        this.#texteAnnonce = this.annonceValue;

        // RG-73 : des lettres tapées avant la connexion n'ont rien filtré ; le champ diffère alors de la recherche rendue par le serveur.
        if (this.champTarget.value !== this.champTarget.defaultValue) {
            this.#appliquer();
        }

        // RG-74 : le nombre de lignes (ou l'absence de résultat) est annoncé par une zone « status » : le texte y est écrit
        // après son insertion, un lecteur d'écran n'annonçant que les changements d'une zone déjà présente.
        this.#annonce = setTimeout(() => {
            this.annonceTarget.textContent = this.#texteAnnonce;
        }, 100);
    }

    disconnect() {
        clearTimeout(this.#minuteur);
        clearTimeout(this.#annonce);
    }

    // RG-73 : le filtre s'applique dès la saisie ; « Effacer la recherche » apparaît dès qu'il y a du texte (RG-75).
    saisie() {
        this.#appliquer();
        // La zone annoncée attend la fin de la frappe : un lecteur d'écran ne lit pas chaque lettre.
        // La première annonce, encore en attente, n'écrit pas le compte filtré avant ce délai.
        clearTimeout(this.#annonce);
        clearTimeout(this.#minuteur);
        this.#minuteur = setTimeout(() => this.#annoncer(), this.delaiValue);
    }

    // Touche Entrée dans le champ : le formulaire ne part pas, le résultat est annoncé tout de suite.
    soumettre(event) {
        event.preventDefault();
        this.#appliquer();
        this.#annoncer();
    }

    // RG-75 : Échap dans le champ a le même effet que « Effacer la recherche ».
    touche(event) {
        if (event.key === 'Escape' && this.champTarget.value !== '') {
            event.preventDefault();
            this.effacerTarget.click();
        }
    }

    // RG-69 : premier clic, premier sens de la colonne ; clic suivant sur la même colonne, sens inverse. La sélection reste sur l'en-tête (RG-72).
    trier(event) {
        event.preventDefault();
        const bouton = event.currentTarget;
        this.#sens = bouton.dataset.colonne === this.#colonne ? this.#inverse(this.#sens) : bouton.dataset.premierSens;
        this.#colonne = bouton.dataset.colonne;
        this.#appliquer();
        // RG-72 : seul aria-sort change sur l'en-tête qui a le focus, et les lecteurs d'écran ne l'annoncent généralement pas.
        this.#annoncerLeTri(bouton.dataset['annonce' + (this.#sens === 'asc' ? 'Asc' : 'Desc')]);
    }

    // « Rétablir » et « Effacer » sont des liens (sans JavaScript) présentés et annoncés comme des boutons : Espace les active aussi,
    // comme un bouton natif (sans faire défiler la page à l'appui, activation au relâchement).
    espace(event) {
        if (event.key !== ' ' || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) {
            return;
        }
        event.preventDefault();
        if (event.type === 'keydown') {
            this.#espaceEnfonce = event.currentTarget;

            return;
        }
        const pressee = this.#espaceEnfonce;
        this.#espaceEnfonce = null;
        if (pressee === event.currentTarget) {
            pressee.click();
        }
    }

    // Le focus quitte le lien pendant l'appui (Tab) : l'Espace enfoncé est oublié, un relâchement ultérieur n'active rien.
    oublierEspace() {
        this.#espaceEnfonce = null;
    }

    // RG-113 : un clic n'importe où sur la ligne a l'effet d'un clic sur le nom ; le nom lui-même, les autres liens et boutons agissent seuls,
    // et une sélection de texte (copier un code ISIN) n'ouvre rien.
    ouvrir(event) {
        const lien = lienDeLaLigne(event.target);
        if (!lien || event.target.closest('a, button') || this.#texteSelectionne()) {
            return;
        }
        if (sansModificateur(event)) {
            lien.click();
        } else if (event.button === 0 && (event.ctrlKey || event.metaKey || event.shiftKey)) {
            // Alt + clic : sur le nom, le navigateur télécharge le lien ; sur la ligne, rien ne s'ouvre.
            window.open(lien.href, '_blank', 'noopener');
        }
    }

    // RG-113 : le clic du milieu sur la ligne ouvre un onglet ; sans cela, la page, si elle défile, entrerait en défilement automatique.
    garderLeClicDuMilieu(event) {
        if (event.button === 1 && lienDeLaLigne(event.target) && !event.target.closest('a, button')) {
            event.preventDefault();
        }
    }

    // RG-113 : clic du milieu ailleurs que sur le nom, comme sur le nom : l'adresse du panneau dans un nouvel onglet.
    ouvrirAilleurs(event) {
        const lien = lienDeLaLigne(event.target);
        if (event.button !== 1 || !lien || event.target.closest('a, button')) {
            return;
        }
        event.preventDefault();
        window.open(lien.href, '_blank', 'noopener');
    }

    #texteSelectionne() {
        return (window.getSelection()?.toString() ?? '') !== '';
    }

    // RG-71 : « Rétablir l'ordre par défaut » disparaît ; la sélection clavier passe sur l'en-tête « Instrument ».
    retablir(event) {
        if (!sansModificateur(event)) {
            return;
        }
        event.preventDefault();
        this.#colonne = '';
        this.#sens = 'asc';
        this.#appliquer();
        this.#annoncerLeTri(this.defautValue);
        // Sans tableau (aucune ligne trouvée), la sélection passe sur le champ de recherche.
        const instrument = this.enteteTargets.find((bouton) => bouton.dataset.colonne === 'instrument');
        (this.tableauTarget.hidden ? this.champTarget : instrument).focus({ preventScroll: true });
    }

    effacer(event) {
        if (!sansModificateur(event)) {
            return;
        }
        event.preventDefault();
        this.champTarget.value = '';
        this.#appliquer();
        this.#annoncer();
        this.champTarget.focus({ preventScroll: true });
    }

    #inverse(sens) {
        return sens === 'asc' ? 'desc' : 'asc';
    }

    #appliquer() {
        const mots = this.champTarget.value.split(/\s+/u).filter((mot) => mot !== '').map(normaliser);
        const cle = this.#colonne === '' ? 'data-rang' : `data-tri-${this.#colonne}-${this.#sens}`;
        const lignes = [...this.corpsTarget.rows];
        const triees = [...lignes].sort((a, b) => Number(a.getAttribute(cle)) - Number(b.getAttribute(cle)));
        if (triees.some((ligne, i) => ligne !== lignes[i])) {
            this.corpsTarget.append(...triees);
        }

        let visibles = 0;
        for (const ligne of triees) {
            ligne.hidden = !mots.every((mot) => ligne.dataset.recherche.includes(mot));
            visibles += ligne.hidden ? 0 : 1;
        }

        const compte = mots.length > 0 && visibles > 0 ? this.#compter(visibles) : '';
        this.compteTarget.textContent = compte;
        this.compteTarget.hidden = compte === '';
        this.retablirTarget.hidden = this.#colonne === '';
        this.etatTarget.hidden = this.compteTarget.hidden && this.retablirTarget.hidden;
        this.effacerTarget.hidden = this.champTarget.value === '';
        this.tableauTarget.hidden = visibles === 0;
        this.aucunTarget.hidden = visibles > 0;
        this.#texteAnnonce = compte || (mots.length > 0 ? this.aucunTarget.textContent.trim() : '');

        this.#signalerLeTri();
        this.#mettreAJourLesAdresses();
    }

    // RG-72 : flèche et aria-sort sur l'en-tête trié seulement ; chaque en-tête envoie (sans JavaScript) le tri qu'un clic produirait.
    #signalerLeTri() {
        for (const bouton of this.enteteTargets) {
            const colonne = bouton.dataset.colonne;
            const th = bouton.closest('th');
            bouton.querySelector('.fleche')?.remove();
            if (colonne === this.#colonne) {
                th.setAttribute('aria-sort', ARIA_SORT[this.#sens]);
                const fleche = document.createElement('span');
                fleche.className = 'fleche';
                fleche.setAttribute('aria-hidden', 'true');
                fleche.textContent = FLECHES[this.#sens];
                bouton.append(' ', fleche);
            } else {
                th.removeAttribute('aria-sort');
            }
            const suivant = colonne === this.#colonne ? this.#inverse(this.#sens) : bouton.dataset.premierSens;
            bouton.value = `${colonne}.${suivant}`;
        }
        if (this.#colonne === '') {
            this.defautTarget.removeAttribute('name');
            this.defautTarget.removeAttribute('value');
        } else {
            this.defautTarget.name = 'tri';
            this.defautTarget.value = `${this.#colonne}.${this.#sens}`;
        }
    }

    // RG-77, RG-298 : l'adresse de la page, les liens « Effacer » et « Rétablir » et tout ce qui porte « data-liste-adresse » (« Actualiser les
    // cours », « Importer », le choix de la période) reçoivent le tri et la recherche en cours, au format du serveur (« tri » puis « q », aucun
    // paramètre vide). Leurs autres paramètres, que le script ne connaît pas, sont gardés après eux.
    #mettreAJourLesAdresses() {
        const tri = this.#colonne === '' ? [] : [['tri', `${this.#colonne}.${this.#sens}`]];
        const recherche = this.champTarget.value === '' ? [] : [['q', this.champTarget.value]];
        const suivi = (nom) => nom === 'tri' || nom === 'q';
        const adresse = (base, suivis, autres) => {
            const url = new URL(base, window.location.href);
            const liste = [...suivis, ...[...(autres ?? url.searchParams)].filter(([nom]) => !suivi(nom))];
            url.search = liste.map(([nom, valeur]) => `${nom}=${encodeURIComponent(valeur)}`).join('&');

            return url.pathname + url.search;
        };

        this.effacerTarget.setAttribute('href', adresse(this.effacerTarget.href, tri));
        this.retablirTarget.setAttribute('href', adresse(this.retablirTarget.href, recherche));
        const ici = new URL(window.location.href).searchParams;
        history.replaceState(history.state, '', adresse(this.formulaireTarget.getAttribute('action'), [...tri, ...recherche], ici));

        for (const element of document.querySelectorAll('[data-liste-adresse]')) {
            if (element instanceof HTMLAnchorElement) {
                element.setAttribute('href', adresse(element.href, [...tri, ...recherche]));
            } else if (element.method === 'post') {
                element.setAttribute('action', adresse(element.action, [...tri, ...recherche]));
            } else {
                // Un formulaire GET ne garde rien de son « action » : le tri et la recherche y sont des champs cachés.
                element.querySelectorAll('input[type=hidden]').forEach((champ) => suivi(champ.name) && champ.remove());
                element.prepend(...[...tri, ...recherche].map(([nom, valeur]) => Object.assign(document.createElement('input'), { type: 'hidden', name: nom, value: valeur })));
            }
        }
    }

    // RG-74 : modèle du nombre de lignes porté par le serveur.
    #compter(visibles) {
        return visibles === 1 ? this.compteUnValue : this.comptePlusieursValue.replace('{n}', visibles);
    }

    // Le texte du tri remplace celui du compteur ; la saisie suivante annonce de nouveau le compteur.
    #annoncerLeTri(texte) {
        clearTimeout(this.#minuteur);
        this.#texteAnnonce = texte;
        this.#annoncer();
    }

    // La zone est vidée avant d'être remplie : une même phrase, répétée, est annoncée à chaque fois.
    #annoncer() {
        clearTimeout(this.#annonce);
        this.annonceTarget.textContent = '';
        this.#annonce = setTimeout(() => {
            this.annonceTarget.textContent = this.#texteAnnonce;
        }, 100);
    }
}
