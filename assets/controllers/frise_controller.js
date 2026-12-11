import { Controller } from '@hotwired/stimulus';
import { formaterEuros, graduations, infobulleDeLaValeur, infobulleDesOperations, infobulleDuJour, LIBELLE_LIGNE } from '../portefeuille/frise.js';

/* stimulusFetch: 'lazy' */

/*
 * Frise des opérations d'une ligne (RG-166 à RG-176), dans le panneau ou sa page de secours, et frise du portefeuille de la liste des lignes (RG-196 à RG-213) :
 * même contrôleur, même format de données ; seul le libellé de la courbe de valeur change (valeur Stimulus « libelle-valeur »).
 * Le serveur a tout calculé (data-frise-donnees-value) : numéros de jour entiers et centimes. Ici : (1) chargement de Chart.js à la demande,
 * (2) dessin des courbes, des points et des bandes, (3) infobulle HTML, (4) suivi du thème, (5) message de RG-175 si le dessin échoue.
 * Chart.js n'est pas importé statiquement : le panneau n'en dépend pas, et sans lui la frise est remplacée par son message.
 */

// Rayon des points d'opérations (RG-167) : le dividende est plus petit ; marge de toucher autour d'un point.
const RAYONS = { achat: 6, vente: 6, dividende: 4, division: 6 };
const RAYON_VALEUR = 7;
const MARGE_TOUCHER = 5;
const TYPES = ['achat', 'vente', 'dividende', 'division'];
const RAYON_POINT_ISOLE = 3;

// RG-191 : une période d'un seul jour n'a qu'un point, sans trait pour le montrer ; ce point reçoit un rayon, les autres points aucun.
function pointIsole(contexte) {
    const donnees = contexte.dataset.data;
    const i = contexte.dataIndex;
    const voisinAbsent = (autre) => autre === undefined || Number.isNaN(autre.y);

    return voisinAbsent(donnees[i - 1]) && voisinAbsent(donnees[i + 1]) ? RAYON_POINT_ISOLE : 0;
}

export default class extends Controller {
    static targets = ['graphique', 'canvas', 'infobulle', 'indisponible'];
    static values = { donnees: Object, libelleValeur: { type: String, default: LIBELLE_LIGNE } };

    // Lues une seule fois : le getter d'une valeur Stimulus reparse le JSON à chaque lecture (jusqu'à plusieurs Mo pour la frise du portefeuille).
    #donnees = null;
    #Chart = null;
    #graphique = null;
    #couleurs = null;
    #observateur = null;
    #appareilSombre = null;
    #survol = (event) => this.#survoler(event);
    #quitter = (event) => this.#sortie(event);
    #ailleurs = (event) => this.#toucherAilleurs(event);
    #themeChange = () => this.#suivreLeTheme();

    async connect() {
        this.#donnees = this.donneesValue;
        this.#observateur = new MutationObserver(this.#themeChange);
        this.#observateur.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
        this.#appareilSombre = window.matchMedia('(prefers-color-scheme: dark)');
        this.#appareilSombre.addEventListener('change', this.#themeChange);
        document.addEventListener('pointerdown', this.#ailleurs);

        try {
            this.#Chart = await this.#charger();
        } catch {
            this.#echec();
            this.dispatch('prete');

            return;
        }
        if (!this.element.isConnected) {
            return;
        }
        this.#dessiner();
        // La frise change la hauteur de la page en apparaissant : ce qui retient une position de défilement attend ce signal.
        this.dispatch('prete');
    }

    disconnect() {
        this.#observateur?.disconnect();
        this.#appareilSombre?.removeEventListener('change', this.#themeChange);
        document.removeEventListener('pointerdown', this.#ailleurs);
        this.#detruire();
    }

    async #charger() {
        const { Chart, LineController, ScatterController, LineElement, PointElement, LinearScale } = await import('chart.js');
        Chart.register(LineController, ScatterController, LineElement, PointElement, LinearScale);

        return Chart;
    }

    // Révèle la frise puis la dessine ; tout échec bascule sur le message de RG-175.
    #dessiner() {
        try {
            this.#couleurs = this.#lireCouleurs();
            this.graphiqueTarget.hidden = false;
            this.#graphique = new this.#Chart(this.canvasTarget, this.#configuration());
            if (!this.#graphique.ctx) {
                throw new Error('Contexte de dessin indisponible.');
            }
            this.canvasTarget.addEventListener('pointermove', this.#survol);
            this.canvasTarget.addEventListener('pointerdown', this.#survol);
            this.canvasTarget.addEventListener('pointerleave', this.#quitter);
        } catch {
            this.#echec();
        }
    }

    #echec() {
        this.#detruire();
        this.graphiqueTarget.hidden = true;
        this.indisponibleTarget.hidden = false;
    }

    #detruire() {
        this.canvasTarget.removeEventListener('pointermove', this.#survol);
        this.canvasTarget.removeEventListener('pointerdown', this.#survol);
        this.canvasTarget.removeEventListener('pointerleave', this.#quitter);
        try {
            this.#graphique?.destroy();
        } catch {
            // Un graphique qui n'a pas pu être créé n'a rien à détruire.
        }
        this.#graphique = null;
    }

    #css(propriete) {
        return getComputedStyle(this.element).getPropertyValue(propriete).trim();
    }

    #lireCouleurs() {
        return {
            texte: this.#css('--frise-texte'),
            grille: this.#css('--frise-grille'),
            zero: this.#css('--frise-zero'),
            bande: this.#css('--frise-bande'),
            argent: this.#css('--frise-argent'),
            ligne: this.#css('--frise-ligne'),
            cw8: this.#css('--frise-cw8'),
            valeur: this.#css('--frise-valeur'),
            surface: this.#css('--surface'),
            achat: this.#css('--frise-achat'),
            vente: this.#css('--frise-vente'),
            dividende: this.#css('--frise-dividende'),
            division: this.#css('--frise-division'),
        };
    }

    #jeux() {
        const d = this.#donnees;
        const c = this.#couleurs;
        // RG-191 : un point sans valeur (coupure entre deux périodes) devient NaN, que Chart.js ne relie pas à ses voisins ; `null` serait lu comme zéro.
        const euros = (centimes) => (centimes === null ? NaN : centimes / 100);
        const jeux = [];
        if (d.escalier.length > 0) {
            jeux.push({
                cle: 'argent', type: 'line', data: d.escalier.map(([jour, centimes]) => ({ x: jour, y: euros(centimes) })), yAxisID: 'y', stepped: 'after', borderDash: [6, 4], borderWidth: 2, pointRadius: pointIsole, pointHitRadius: 0, order: 3,
            });
        }
        if (d.ligne !== null) {
            jeux.push({
                cle: 'ligne', type: 'line', data: d.ligne.j.map((jour, i) => ({ x: jour, y: euros(d.ligne.c[i]) })), yAxisID: 'y', stepped: 'after', borderWidth: 2, pointRadius: pointIsole, pointHitRadius: 0, order: 3,
            });
        }
        if (d.cw8 !== null) {
            jeux.push({
                cle: 'cw8', type: 'line', data: d.cw8.j.map((jour, i) => ({ x: jour, y: euros(d.cw8.c[i]) })), yAxisID: 'y', stepped: 'after', borderWidth: 1.5, pointRadius: pointIsole, pointHitRadius: 0, order: 4,
            });
        }
        if (d.valeur !== null) {
            jeux.push({
                cle: 'valeur', type: 'scatter', data: [{ x: d.valeur.j, y: euros(d.valeur.c) }], yAxisID: 'y', pointRadius: RAYON_VALEUR, borderWidth: 2, order: 1, clip: false,
            });
        }
        for (const type of TYPES) {
            const jours = d.operations.filter((o) => o.t.includes(type)).map((o) => ({ x: o.j, y: 0 }));
            if (jours.length > 0) {
                jeux.push({ cle: type, type: 'scatter', data: jours, yAxisID: 'yOps', pointRadius: RAYONS[type], borderWidth: 0, order: 2, clip: false });
            }
        }
        for (const jeu of jeux) {
            Object.assign(jeu, this.#couleursDuJeu(jeu.cle, c));
        }

        return jeux;
    }

    #couleursDuJeu(cle, c) {
        if (cle === 'valeur') {
            return { backgroundColor: c.valeur, borderColor: c.surface };
        }

        return { backgroundColor: c[cle], borderColor: c[cle] };
    }

    #configuration() {
        const d = this.#donnees;
        const marques = graduations(d.debut, d.fin, d.graduations);
        const libelles = new Map(marques.map((m) => [m.jour, m.libelle]));
        const texte = () => this.#couleurs.texte;

        return {
            type: 'line',
            data: { datasets: this.#jeux() },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                parsing: false,
                normalized: true,
                events: [],
                layout: { padding: { right: 8, top: 4 } },
                plugins: { legend: { display: false }, tooltip: { enabled: false } },
                scales: {
                    x: {
                        type: 'linear',
                        min: d.debut,
                        max: d.fin,
                        afterBuildTicks: (axe) => {
                            axe.ticks = marques.map((m) => ({ value: m.jour }));
                        },
                        ticks: { callback: (valeur) => libelles.get(valeur) ?? '', color: texte, maxRotation: 0, autoSkipPadding: 12 },
                        grid: { display: false },
                        border: { color: this.#couleurs.grille },
                    },
                    // Rangée des points d'opérations (RG-167) : échelle empilée sous celle des montants, sans graduation ; Chart.js empile les échelles de bas en haut dans l'ordre où elles sont déclarées.
                    yOps: {
                        type: 'linear',
                        stack: 'frise',
                        stackWeight: 1,
                        position: 'left',
                        min: -1,
                        max: 1,
                        ticks: { display: false },
                        grid: { display: false },
                        border: { display: false },
                    },
                    y: {
                        type: 'linear',
                        stack: 'frise',
                        stackWeight: 6,
                        position: 'left',
                        beginAtZero: true,
                        ticks: { callback: (valeur) => formaterEuros(valeur), color: texte },
                        grid: {
                            color: (contexte) => (contexte.tick.value === 0 ? this.#couleurs.zero : this.#couleurs.grille),
                            lineWidth: (contexte) => (contexte.tick.value === 0 ? 2 : 1),
                        },
                        border: { display: false },
                    },
                },
            },
            plugins: [{ id: 'bandesDeDetention', beforeDatasetsDraw: (graphique) => this.#peindreLesBandes(graphique) }],
        };
    }

    // RG-166 : bandes grises des périodes de détention, d'au moins 2 pixels de large (période d'un seul jour).
    #peindreLesBandes(graphique) {
        const { ctx, chartArea, scales } = graphique;
        ctx.save();
        ctx.fillStyle = this.#couleurs.bande;
        for (const [debut, fin] of this.#donnees.bandes) {
            const gauche = scales.x.getPixelForValue(debut);
            const droite = scales.x.getPixelForValue(fin);
            ctx.fillRect(gauche, chartArea.top, Math.max(droite - gauche, 2), chartArea.bottom - chartArea.top);
        }
        ctx.restore();
    }

    // Point d'opération ou de valeur actuelle sous le pointeur (le plus proche), sinon `null`.
    #pointTouche(x, y) {
        const { scales } = this.#graphique;
        const d = this.#donnees;
        const candidats = [];
        if (d.valeur !== null) {
            candidats.push({ px: scales.x.getPixelForValue(d.valeur.j), py: scales.y.getPixelForValue(d.valeur.c / 100), rayon: RAYON_VALEUR, infobulle: infobulleDeLaValeur(d.valeur) });
        }
        const py = scales.yOps.getPixelForValue(0);
        for (const groupe of d.operations) {
            const px = scales.x.getPixelForValue(groupe.j);
            const rayon = Math.max(...groupe.t.map((type) => RAYONS[type]));
            candidats.push({ px, py, rayon, infobulle: infobulleDesOperations(groupe) });
        }
        let meilleur = null;
        let distanceMin = Infinity;
        for (const candidat of candidats) {
            const distance = Math.hypot(candidat.px - x, candidat.py - y);
            if (distance <= candidat.rayon + MARGE_TOUCHER && distance < distanceMin) {
                meilleur = candidat;
                distanceMin = distance;
            }
        }

        return meilleur?.infobulle ?? null;
    }

    // RG-168, RG-172, RG-173 : point touché, sinon jour sous le pointeur (y compris sur la rangée des points d'opérations).
    #survoler(event) {
        if (this.#graphique === null) {
            return;
        }
        const boite = this.canvasTarget.getBoundingClientRect();
        const x = event.clientX - boite.left;
        const y = event.clientY - boite.top;
        const { chartArea, scales } = this.#graphique;
        let contenu = this.#pointTouche(x, y);
        if (contenu === null && x >= chartArea.left && x <= chartArea.right && y >= chartArea.top && y <= chartArea.bottom) {
            contenu = infobulleDuJour(this.#donnees, Math.round(scales.x.getValueForPixel(x)), this.libelleValeurValue);
        }
        if (contenu === null) {
            this.#masquer();

            return;
        }
        this.#afficher(contenu, x, y);
    }

    #afficher(contenu, x, y) {
        const date = document.createElement('p');
        date.className = 'frise-infobulle-date';
        date.textContent = contenu.date;
        const lignes = contenu.lignes.map((texte) => {
            const ligne = document.createElement('p');
            ligne.textContent = texte;

            return ligne;
        });
        this.infobulleTarget.replaceChildren(date, ...lignes);
        this.infobulleTarget.hidden = false;
        // La largeur de l'infobulle dépend de sa position (elle est absolue) : mesurée depuis l'origine, pas depuis celle du survol précédent.
        this.infobulleTarget.style.left = '0px';
        this.infobulleTarget.style.top = '0px';
        const largeur = this.canvasTarget.clientWidth;
        const gauche = Math.min(Math.max(x + 12, 0), Math.max(largeur - this.infobulleTarget.offsetWidth, 0));
        const haut = y - this.infobulleTarget.offsetHeight - 12 >= 0 ? y - this.infobulleTarget.offsetHeight - 12 : y + 16;
        this.infobulleTarget.style.left = `${gauche}px`;
        this.infobulleTarget.style.top = `${haut}px`;
    }

    #masquer() {
        this.infobulleTarget.hidden = true;
    }

    // La souris qui sort ferme l'infobulle ; au toucher, pointerleave suit chaque relâchement : l'infobulle reste (RG-168).
    #sortie(event) {
        if (event.pointerType === 'mouse') {
            this.#masquer();
        }
    }

    // Toucher ailleurs que sur la frise ferme l'infobulle (RG-168, comme RG-129).
    #toucherAilleurs(event) {
        if (event.target !== this.canvasTarget) {
            this.#masquer();
        }
    }

    // Thème changé panneau ouvert (RG-91) : couleurs relues, frise redessinée sans animation, infobulle fermée.
    #suivreLeTheme() {
        if (this.#graphique === null) {
            return;
        }
        try {
            this.#couleurs = this.#lireCouleurs();
            for (const jeu of this.#graphique.data.datasets) {
                Object.assign(jeu, this.#couleursDuJeu(jeu.cle, this.#couleurs));
            }
            this.#graphique.options.scales.x.border.color = this.#couleurs.grille;
            this.#graphique.update('none');
            this.#masquer();
        } catch {
            this.#echec();
        }
    }
}
