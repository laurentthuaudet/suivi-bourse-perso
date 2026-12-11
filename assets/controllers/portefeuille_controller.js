import { Controller } from '@hotwired/stimulus';
import { calculer, ecrireMasquees, formaterMontant, libellePart, lireMasquees } from '../portefeuille/repartition.js';

/* stimulusFetch: 'lazy' */

/*
 * Page « Portefeuille actuel » (RG-115 à RG-129) : masquage d'une ligne, recalcul de la répartition et camembert Chart.js.
 * Le serveur rend la répartition sans masquage (celle de la page sans JavaScript, RG-128) avec, par ligne, ses centimes, son rang et sa couleur.
 * Ici : (1) lecture des lignes masquées retenues par le navigateur, (2) recalcul et réécriture de la répartition, (3) révélation de la zone,
 * (4) chargement de Chart.js, (5) dessin à partir de l'état déjà calculé : une ligne masquée n'est jamais montrée dans le camembert (RG-123).
 * Chart.js n'est pas importé statiquement : s'il manque, la répartition fonctionne déjà (RG-127).
 */

const SEUIL_ETIQUETTE = 50n; // 5,0 % en pour mille (RG-116)
const MOUVEMENT_REDUIT = '(prefers-reduced-motion: reduce)';

export default class extends Controller {
    static targets = ['ligne', 'liste', 'valeur', 'toile', 'canvas', 'message', 'indisponible'];
    static values = { toutesMasquees: String, aucuneValeur: String, sommeNulle: String };

    #lignes = [];
    #masquees = new Set();
    #etat = null;
    #portions = [];
    #Chart = null;
    #graphique = null;
    #indisponible = false;
    // Couleurs du texte des parts, par couleur de portion : relues au changement de thème, pas à chaque image de l'animation.
    #textes = new Map();
    #observateur = null;
    #appareilSombre = null;
    #clicAilleurs = (event) => this.#fermerInfobulle(event);
    #themeChange = () => this.#suivreLeTheme();

    async connect() {
        this.#lignes = this.ligneTargets.map((element, ordre) => ({
            element,
            ordre,
            isin: element.dataset.isin,
            rang: Number(element.dataset.rang),
            centimes: element.dataset.centimes === undefined ? null : BigInt(element.dataset.centimes),
            couleur: element.dataset.couleur === undefined ? null : Number(element.dataset.couleur),
            valeur: element.dataset.valeur ?? '',
            nom: element.querySelector('.nom').textContent.trim(),
        }));
        // Les portions suivent l'ordre sans masquage du serveur ; une ligne masquée y vaut 0, ce qui garde les indices fixes.
        this.#portions = this.#lignes.filter((l) => l.centimes !== null);
        this.#masquees = lireMasquees();
        this.#appliquer();
        this.element.classList.remove('portefeuille-attente');

        this.#observateur = new MutationObserver(this.#themeChange);
        this.#observateur.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
        this.#appareilSombre = window.matchMedia('(prefers-color-scheme: dark)');
        this.#appareilSombre.addEventListener('change', this.#themeChange);
        document.addEventListener('pointerdown', this.#clicAilleurs);

        try {
            this.#Chart = await this.#charger();
        } catch {
            this.#indisponible = true;
        }
        if (!this.element.isConnected) {
            return;
        }
        this.#dessiner();
        this.#afficherLaZone();
    }

    disconnect() {
        this.#observateur?.disconnect();
        this.#appareilSombre?.removeEventListener('change', this.#themeChange);
        document.removeEventListener('pointerdown', this.#clicAilleurs);
        this.#detruire();
    }

    masquer(event) {
        this.#definir(event, true);
    }

    afficher(event) {
        this.#definir(event, false);
    }

    async #charger() {
        const { Chart, PieController, ArcElement, Tooltip } = await import('chart.js');
        Chart.register(PieController, ArcElement, Tooltip);

        return Chart;
    }

    // Masquer et afficher posent un état explicite ; le second clic d'un double clic est ignoré (il tomberait sur la ligne qui a pris la place).
    #definir(event, masquee) {
        if (event.detail > 1) {
            return;
        }
        const isin = event.params.isin;
        if (masquee) {
            this.#masquees.add(isin);
        } else {
            this.#masquees.delete(isin);
        }
        ecrireMasquees(this.#masquees);

        this.#appliquer();
        this.#dessiner();
        this.#afficherLaZone();
        // La ligne change de place : le bouton quitte le document et perd le focus, qui lui est rendu sans défiler (RG-121).
        this.#lignes.find((l) => l.isin === isin)?.element.querySelector('button')?.focus({ preventScroll: true });
    }

    // Recalcule la répartition (ordre, parts, valeur représentée, boutons, messages) pour les lignes masquées en cours.
    #appliquer() {
        this.#etat = calculer(this.#lignes, this.#masquees);
        const parIsin = new Map(this.#lignes.map((l) => [l.isin, l]));

        this.#etat.ordre.forEach((isin, position) => {
            const element = parIsin.get(isin).element;
            if (this.listeTarget.children[position] !== element) {
                this.listeTarget.insertBefore(element, this.listeTarget.children[position] ?? null);
            }
        });

        for (const ligne of this.#lignes) {
            const masquee = this.#masquees.has(ligne.isin);
            ligne.element.classList.toggle('masquee', masquee);
            ligne.element.querySelector('.part').textContent = this.#etat.parts.get(ligne.isin);
            const bouton = ligne.element.querySelector('button');
            bouton.hidden = !masquee && ligne.centimes === null;
            bouton.textContent = masquee ? 'Afficher' : 'Masquer';
            bouton.dataset.action = masquee ? 'portefeuille#afficher' : 'portefeuille#masquer';
        }

        this.valeurTarget.textContent = formaterMontant(this.#etat.somme);
    }

    // RG-126 prime sur RG-127 : le message est choisi sur l'état de la répartition, avant l'échec éventuel du dessin.
    #afficherLaZone() {
        const message = {
            'toutes-masquees': this.toutesMasqueesValue,
            'aucune-valeur': this.aucuneValeurValue,
            'somme-nulle': this.sommeNulleValue,
        }[this.#etat.message] ?? '';
        this.messageTarget.textContent = message;
        this.messageTarget.hidden = message === '';
        this.indisponibleTarget.hidden = message !== '' || !this.#indisponible;
        this.toileTarget.hidden = message !== '' || this.#indisponible;
    }

    // Crée le camembert à partir de l'état déjà calculé, ou le met à jour ; tout échec bascule sur le message de RG-127.
    #dessiner() {
        if (this.#Chart === null || this.#indisponible) {
            return;
        }
        try {
            if (this.#graphique === null) {
                if (this.#etat.message !== null) {
                    return;
                }
                this.#graphique = new this.#Chart(this.canvasTarget, this.#configuration());
                if (!this.#graphique.ctx) {
                    throw new Error('Contexte de dessin indisponible.');
                }

                return;
            }
            this.#graphique.data.datasets[0].data = this.#valeurs();
            this.#graphique.options.animation = this.#animation();
            this.#graphique.update();
        } catch {
            this.#detruire();
            this.#indisponible = true;
        }
    }

    #detruire() {
        try {
            this.#graphique?.destroy();
        } catch {
            // Un graphique qui n'a pas pu être créé n'a rien à détruire.
        }
        this.#graphique = null;
    }

    #valeurs() {
        return this.#portions.map((l) => (this.#masquees.has(l.isin) ? 0 : Number(l.centimes)));
    }

    #animation() {
        return window.matchMedia(MOUVEMENT_REDUIT).matches ? false : { duration: 400 };
    }

    #css(propriete) {
        return getComputedStyle(this.element).getPropertyValue(propriete).trim();
    }

    #couleursDuTheme() {
        return {
            fonds: this.#portions.map((l) => this.#css(`--camembert-${l.couleur}`)),
            bord: this.#css('--camembert-bord'),
            infobulle: {
                backgroundColor: this.#css('--surface'),
                titleColor: this.#css('--texte'),
                bodyColor: this.#css('--texte'),
                borderColor: this.#css('--bordure'),
            },
        };
    }

    #configuration() {
        const couleurs = this.#couleursDuTheme();

        return {
            type: 'pie',
            data: {
                labels: this.#portions.map((l) => l.nom),
                datasets: [{
                    data: this.#valeurs(),
                    backgroundColor: couleurs.fonds,
                    borderColor: couleurs.bord,
                    // Une portion à 0 (ligne masquée ou valeur nulle) n'a pas de bord.
                    borderWidth: (contexte) => (contexte.raw === 0 ? 0 : 2),
                    hoverBorderWidth: (contexte) => (contexte.raw === 0 ? 0 : 2),
                    hoverOffset: 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 1,
                animation: this.#animation(),
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...couleurs.infobulle,
                        borderWidth: 1,
                        displayColors: false,
                        filter: (element) => element.raw > 0,
                        callbacks: {
                            title: () => [],
                            label: (element) => this.#libelleInfobulle(this.#portions[element.dataIndex]),
                        },
                    },
                },
            },
            plugins: [{ id: 'etiquettesDesParts', afterDatasetsDraw: (graphique) => this.#ecrireLesParts(graphique) }],
        };
    }

    #couleurDuTexte(couleur) {
        if (!this.#textes.has(couleur)) {
            this.#textes.set(couleur, this.#css(`--camembert-${couleur}-texte`));
        }

        return this.#textes.get(couleur);
    }

    // RG-129 : « <nom> : <valeur actuelle> · <part> ».
    #libelleInfobulle(ligne) {
        return `${ligne.nom} : ${ligne.valeur} · ${this.#etat.parts.get(ligne.isin)}`;
    }

    // Parts écrites sur les portions (RG-116) : à partir de 5,0 %, au centre de la portion, ou le long de sa bissectrice si elle est trop étroite.
    #ecrireLesParts(graphique) {
        const { ctx } = graphique;
        graphique.getDatasetMeta(0).data.forEach((arc, indice) => {
            const ligne = this.#portions[indice];
            const pourMille = this.#etat.pourMille.get(ligne.isin);
            if (this.#masquees.has(ligne.isin) || pourMille === undefined || pourMille < SEUIL_ETIQUETTE) {
                return;
            }
            const { x, y, startAngle, endAngle, outerRadius } = arc.getProps(['x', 'y', 'startAngle', 'endAngle', 'outerRadius'], true);
            const milieu = (startAngle + endAngle) / 2;
            const rayon = outerRadius * 0.65;
            const disque = endAngle - startAngle >= 2 * Math.PI - 1e-6;
            const centre = { x: disque ? x : x + Math.cos(milieu) * rayon, y: disque ? y : y + Math.sin(milieu) * rayon };
            const texte = libellePart(pourMille, ligne.centimes);

            ctx.save();
            ctx.font = '600 13px system-ui, -apple-system, "Segoe UI", Roboto, sans-serif';
            ctx.fillStyle = this.#couleurDuTexte(ligne.couleur);
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.translate(centre.x, centre.y);
            if (ctx.measureText(texte).width > (endAngle - startAngle) * rayon && !disque) {
                ctx.rotate(Math.cos(milieu) < 0 ? milieu + Math.PI : milieu);
            }
            ctx.fillText(texte, 0, 0);
            ctx.restore();
        });
    }

    // Thème changé pendant la visite (RG-129) : couleurs relues, masquages conservés (ils vivent dans ce contrôleur).
    #suivreLeTheme() {
        this.#textes.clear();
        if (this.#graphique === null) {
            return;
        }
        try {
            const couleurs = this.#couleursDuTheme();
            const jeu = this.#graphique.data.datasets[0];
            jeu.backgroundColor = couleurs.fonds;
            jeu.borderColor = couleurs.bord;
            Object.assign(this.#graphique.options.plugins.tooltip, couleurs.infobulle);
            this.#graphique.update('none');
        } catch {
            this.#detruire();
            this.#indisponible = true;
            this.#afficherLaZone();
        }
    }

    // Toucher ailleurs que sur le camembert ferme l'infobulle (RG-129) ; Chart.js n'écoute que son <canvas>.
    #fermerInfobulle(event) {
        if (this.#graphique === null || event.target === this.canvasTarget) {
            return;
        }
        this.#graphique.tooltip.setActiveElements([], { x: 0, y: 0 });
        this.#graphique.setActiveElements([]);
        this.#graphique.update('none');
    }
}
