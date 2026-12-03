import { Controller } from '@hotwired/stimulus';

/*
 * Tri et recherche de la liste des lignes (RG-69 à RG-77). Le serveur trie et filtre : sans JavaScript, la touche Entrée
 * et les en-têtes envoient le formulaire GET. Ici, la saisie envoie le formulaire d'elle-même (visite Turbo « replace »),
 * et la page remplacée retrouve la sélection, la position de défilement et le texte tapé entre-temps.
 */

// Ce que la page remplacée doit retrouver : le contrôleur qui l'a demandé n'existe plus quand elle s'affiche.
let aRestaurer = null;

export default class extends Controller {
    static targets = ['formulaire', 'champ', 'effacer', 'defaut'];
    static values = {
        annonce: String,
        delai: { type: Number, default: 250 },
    };

    #minuteur = null;
    #annonce = null;
    #ecouteurs = [];

    connect() {
        // Copie de la page gardée par Turbo : elle doit montrer le texte cherché, pas celui du dernier rendu serveur (RG-77).
        this.#ecouter(document, 'turbo:before-cache', () => this.champTarget.setAttribute('value', this.champTarget.value));
        this.#ecouter(document, 'turbo:submit-start', (event) => this.#envoiCommence(event));
        this.#ecouter(document, 'turbo:before-render', (event) => this.#avantRendu(event));
        // Une adresse propre : les paramètres vides d'un formulaire GET ne partent pas (« /?q=&tri= »).
        this.#ecouter(document, 'turbo:before-fetch-request', (event) => this.#adressePropre(event));
        // Le message d'une action n'est pas gardé dans la copie de la page : « Précédent » ne le réaffiche pas (RG-78).
        this.#ecouter(document, 'turbo:before-cache', () => this.#viderLesMessages());

        // RG-74 : le nombre de lignes (ou l'absence de résultat) est annoncé par une zone « status » : le texte y est écrit
        // après son insertion, un lecteur d'écran n'annonçant que les changements d'une zone déjà présente.
        this.#annonce = setTimeout(() => {
            const zone = document.getElementById('annonce-liste');
            if (zone) {
                zone.textContent = this.annonceValue;
            }
        }, 100);

        if (aRestaurer) {
            this.#restaurer();
        }
    }

    disconnect() {
        clearTimeout(this.#minuteur);
        clearTimeout(this.#annonce);
        for (const [cible, type, fonction, options] of this.#ecouteurs) {
            cible.removeEventListener(type, fonction, options);
        }
        this.#ecouteurs = [];
    }

    #ecouter(cible, type, fonction, options = false) {
        cible.addEventListener(type, fonction, options);
        this.#ecouteurs.push([cible, type, fonction, options]);
    }

    // RG-73 : le filtre s'applique dès la saisie ; « Effacer la recherche » apparaît dès qu'il y a du texte (RG-75).
    saisie() {
        this.effacerTarget.hidden = this.champTarget.value === '';
        clearTimeout(this.#minuteur);
        this.#minuteur = setTimeout(() => this.formulaireTarget.requestSubmit(this.defautTarget), this.delaiValue);
    }

    // RG-75 : Échap dans le champ a le même effet que « Effacer la recherche ».
    touche(event) {
        if (event.key === 'Escape' && this.champTarget.value !== '') {
            event.preventDefault();
            this.effacerTarget.click();
        }
    }

    effacer(event) {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        clearTimeout(this.#minuteur);
        this.champTarget.value = '';
        this.effacerTarget.hidden = true;
        aRestaurer = { ...this.#memoire(), champ: true, valeur: '', debut: 0, fin: 0 };
    }

    // RG-71 : « Rétablir l'ordre par défaut » disparaît ; la sélection clavier passe sur l'en-tête « Instrument ».
    retablir(event) {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        aRestaurer = { ...this.#memoire(), colonne: 'instrument' };
    }

    #memoire() {
        return { defilement: window.scrollY, messages: document.getElementById('messages')?.innerHTML ?? '' };
    }

    #adressePropre(event) {
        const url = event.detail.url;
        if (event.target !== this.formulaireTarget || !(url instanceof URL)) {
            return;
        }
        for (const [nom, valeur] of [...url.searchParams]) {
            if (valeur === '') {
                url.searchParams.delete(nom);
            }
        }
    }

    #viderLesMessages() {
        const zone = document.getElementById('messages');
        if (zone) {
            zone.replaceChildren();
        }
    }

    #envoiCommence(event) {
        if (event.target !== this.formulaireTarget) {
            return;
        }
        clearTimeout(this.#minuteur);
        const actif = document.activeElement;
        aRestaurer = this.#memoire();
        if (actif === this.champTarget) {
            aRestaurer = { ...aRestaurer, champ: true, ...this.#selection() };
        } else if (actif instanceof HTMLElement && actif.dataset.colonne) {
            // RG-72 : après le tri, la sélection clavier reste sur l'en-tête.
            aRestaurer = { ...aRestaurer, colonne: actif.dataset.colonne };
        }
    }

    // Le message de l'action précédente reste affiché, à l'identique (RG-78) ; ce qui a été tapé pendant la réponse est relevé.
    #avantRendu(event) {
        if (aRestaurer?.messages) {
            const zone = event.detail.newBody.querySelector('#messages');
            if (zone) {
                zone.innerHTML = aRestaurer.messages;
            }
        }
        if (aRestaurer?.champ && this.champTarget.isConnected) {
            aRestaurer = { ...aRestaurer, ...this.#selection() };
        }
    }

    #selection() {
        return { valeur: this.champTarget.value, debut: this.champTarget.selectionStart, fin: this.champTarget.selectionEnd };
    }

    #restaurer() {
        const demande = aRestaurer;
        aRestaurer = null;
        if (!demande) {
            return;
        }
        // Turbo remonte en haut de page après le rendu : la position est rendue à la fin de la visite.
        this.#ecouter(document, 'turbo:load', () => window.scrollTo(0, demande.defilement), { once: true });
        if (demande.champ) {
            const champ = this.champTarget;
            const valeur = demande.valeur;
            // Le texte tapé pendant la réponse du serveur n'est pas encore filtré : on le garde et on relance l'envoi.
            const plusRecent = valeur !== champ.value;
            if (plusRecent) {
                champ.value = valeur;
                this.effacerTarget.hidden = valeur === '';
            }
            champ.focus({ preventScroll: true });
            champ.setSelectionRange(demande.debut, demande.fin);
            if (plusRecent) {
                this.saisie();
            }
        } else if (demande.colonne) {
            // Sans tableau (aucune ligne trouvée), la sélection passe sur le champ de recherche.
            (document.querySelector(`[data-colonne="${demande.colonne}"]`) ?? this.champTarget).focus({ preventScroll: true });
        }
    }
}
