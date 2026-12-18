// salle d'attente : liste des joueurs a jour, et ouverture de la partie des qu'elle est lancee
'use strict';

(() => {
    const membres = document.getElementById('membres');

    async function boucle() {
        const etat = await Chat.rafraichir();
        if (etat) {
            if (etat.partie) {
                window.location = `/partie?id=${etat.partie}`;
                return;
            }
            membres.replaceChildren(...etat.membres.map((p) => {
                const li = document.createElement('li');
                li.textContent = p;
                return li;
            }));
        }
        setTimeout(boucle, 2000);
    }
    boucle();
})();
