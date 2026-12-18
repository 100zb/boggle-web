// chat d'un salon : envoi avec fetch(), nouveaux messages demandes toutes les 2 s
// (pas de WebSocket : le plan gratuit de Render et Apache/PHP ne gardent pas de connexion ouverte)
// les messages sont ajoutes avec textContent : jamais interpretes comme du HTML (XSS)
'use strict';

const Chat = (() => {
    const zone = document.getElementById('chat');
    if (!zone) return null;
    const liste = document.getElementById('messages');
    const form = document.getElementById('form-chat');
    const champ = document.getElementById('contenu');
    const erreur = document.getElementById('chat-erreur');
    let dernier = 0;

    function afficher(messages) {
        for (const m of messages) {
            const li = document.createElement('li');
            const qui = document.createElement('strong');
            qui.textContent = m.pseudo;
            const heure = document.createElement('span');
            heure.className = 'heure';
            heure.textContent = m.heure;
            li.append(heure, ' ', qui, ' : ', m.contenu);
            liste.append(li);
            dernier = Math.max(dernier, m.id);
        }
        if (messages.length) liste.scrollTop = liste.scrollHeight;
    }

    form.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const donnees = new FormData();
        donnees.append('csrf', zone.dataset.csrf);
        donnees.append('salon', zone.dataset.salon);
        donnees.append('contenu', champ.value);
        const rep = await fetch('/salon/message', { method: 'POST', body: donnees });
        const json = await rep.json().catch(() => ({}));
        erreur.textContent = rep.ok ? '' : (json.erreur || 'Message non envoyé.');
        if (rep.ok) champ.value = '';
        Chat.rafraichir();
    });

    return {
        // renvoie l'etat du salon (joueurs, partie lancee) pour salon.js
        async rafraichir() {
            const rep = await fetch(`/salon/etat?id=${zone.dataset.salon}&apres=${dernier}`);
            if (rep.status === 401) { window.location = '/'; return null; }
            if (!rep.ok) return null;
            const etat = await rep.json();
            afficher(etat.messages);
            return etat;
        },
    };
})();
