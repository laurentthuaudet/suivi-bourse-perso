// Journal des événements de la page, installé avant chaque chargement par NavigateurTestCase (Page.addScriptToEvaluateOnNewDocument).
// Il ne fait qu'écouter, en phase de capture, et note dans sessionStorage (qui survit aux chargements de page) : il ne change rien au comportement.
// Il n'est lu que si un test échoue, pour être joint au message d'échec.
(() => {
    const CLE = 'journalTurbo';
    const MAX = 400;
    const decrire = (cible) => {
        if (!(cible instanceof Element)) {
            return cible === document ? 'document' : cible === window ? 'window' : String(cible?.constructor?.name ?? '?');
        }
        return cible.tagName.toLowerCase() + (cible.id ? '#' + cible.id : '') + (cible.className && typeof cible.className === 'string' ? '.' + cible.className.trim().replace(/\s+/g, '.') : '');
    };
    const etat = () => {
        const boite = document.querySelector('dialog[data-controller=boite]');
        const cadre = boite?.querySelector(':scope > turbo-frame#boite');

        return 'Turbo=' + (typeof window.Turbo !== 'undefined' ? 'oui' : 'non') + ' boite=' + (boite ? (boite.open ? 'ouverte' : 'fermée') : 'absente') + ' cadre=' + (cadre ? 'oui' : 'non') + ' ' + document.readyState;
    };
    const noter = (type, detail = '') => {
        try {
            const entrees = JSON.parse(sessionStorage.getItem(CLE) ?? '[]');
            entrees.push([Date.now(), location.pathname + location.search, type, detail, etat()]);
            sessionStorage.setItem(CLE, JSON.stringify(entrees.slice(-MAX)));
        } catch (e) {
            // Stockage indisponible : pas de journal, rien d'autre.
        }
    };
    const url = (e) => e.detail?.url?.href ?? e.detail?.fetchResponse?.location?.href ?? e.detail?.fetchOptions?.url ?? '';

    for (const type of ['click', 'submit']) {
        document.addEventListener(type, (e) => noter(type, decrire(e.target) + (e.defaultPrevented ? ' [annulé]' : '')), true);
    }
    for (const type of ['turbo:click', 'turbo:before-visit', 'turbo:visit', 'turbo:load', 'turbo:before-cache', 'turbo:before-render', 'turbo:render', 'turbo:frame-load', 'turbo:frame-render', 'turbo:submit-start', 'turbo:before-fetch-request']) {
        document.addEventListener(type, (e) => noter(type, decrire(e.target) + ' ' + url(e)), true);
    }
    document.addEventListener('turbo:before-fetch-response', (e) => noter('turbo:before-fetch-response', decrire(e.target) + ' statut=' + e.detail?.fetchResponse?.statusCode + ' ' + (e.detail?.fetchResponse?.location?.href ?? '')), true);
    document.addEventListener('turbo:frame-missing', (e) => noter('turbo:frame-missing', decrire(e.target) + ' statut=' + e.detail?.response?.status), true);
    document.addEventListener('turbo:fetch-request-error', (e) => noter('turbo:fetch-request-error', decrire(e.target) + ' ' + url(e) + ' erreur=' + e.detail?.error), true);
    document.addEventListener('turbo:submit-end', (e) => noter('turbo:submit-end', decrire(e.target) + ' succès=' + e.detail?.success + ' erreur=' + (e.detail?.error ?? '')), true);
    document.addEventListener('DOMContentLoaded', () => noter('DOMContentLoaded'));
    window.addEventListener('load', () => noter('load'));
    window.addEventListener('beforeunload', () => noter('beforeunload'));
    window.addEventListener('pagehide', () => noter('pagehide'));
    window.addEventListener('error', (e) => noter('erreur-js', e.message));
    window.addEventListener('unhandledrejection', (e) => noter('rejet-js', String(e.reason)));
    noter('document-créé');
})();
