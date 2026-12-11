// La page garde la place de sa barre de défilement (scrollbar-gutter) : le voile des boîtes de dialogue et le panneau, fixes dans la zone
// sans barre, la recouvrent grâce à cette largeur (0 pour une barre en surimpression). Mesurée au chargement puis remesurée au
// redimensionnement de la fenêtre, qu'un changement de zoom déclenche aussi.
function mesurer() {
    const sonde = document.createElement('div');
    sonde.style.cssText = 'position:absolute;visibility:hidden;width:100px;height:100px;overflow:scroll';
    document.body.append(sonde);
    document.documentElement.style.setProperty('--barre-defilement', `${sonde.offsetWidth - sonde.clientWidth}px`);
    sonde.remove();
}

mesurer();
window.addEventListener('resize', mesurer);
