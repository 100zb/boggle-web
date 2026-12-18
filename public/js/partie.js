// une partie : chrono, selection des des a la souris, envoi des mots avec fetch()
// le navigateur ne decide de rien : c'est la BDD qui dit si un mot est valide et combien il rapporte
'use strict';

(() => {
    const jeu = document.getElementById('jeu');
    const partie = jeu.dataset.partie;
    const colonnes = Number(jeu.dataset.colonnes);
    const chrono = document.getElementById('chrono');
    const des = [...document.querySelectorAll('#grille .de')];
    const form = document.getElementById('form-mot');
    const champ = document.getElementById('mot');
    const retour = document.getElementById('retour');
    const mesMots = document.getElementById('mes-mots');
    const scores = document.getElementById('scores');
    let fin = Date.now() + Number(jeu.dataset.restant) * 1000;
    let chemin = [];   // indices des des selectionnes
    let termine = false;

    // --- chrono : on compte en local, et on se recale sur le serveur a chaque etat
    function tic() {
        const reste = Math.max(0, Math.round((fin - Date.now()) / 1000));
        chrono.textContent = `${Math.floor(reste / 60)}:${String(reste % 60).padStart(2, '0')}`;
        chrono.classList.toggle('chrono-fin', reste <= 10);
        champ.disabled = reste === 0;   // la boucle d'etat ouvrira les resultats
        if (!termine) setTimeout(tic, 250);
    }

    async function etat() {
        if (termine) return;
        const rep = await fetch(`/partie/etat?id=${partie}`);
        if (rep.status === 401) { window.location = '/'; return; }
        if (!rep.ok) return;
        const e = await rep.json();
        if (e.statut === 'terminee') {
            termine = true;
            window.location = `/partie/resultat?id=${partie}`;
            return;
        }
        fin = Date.now() + e.restant * 1000;
        scores.replaceChildren(...e.scores.map((s) => {
            const li = document.createElement('li');
            li.textContent = `${s.pseudo} : ${s.score} pts (${s.nb_mots} mots)`;
            return li;
        }));
    }

    // --- selection a la souris : un de voisin du precedent, jamais deux fois le meme
    function voisins(a, b) {
        const la = Math.floor(a / colonnes), ca = a % colonnes;
        const lb = Math.floor(b / colonnes), cb = b % colonnes;
        return a !== b && Math.abs(la - lb) <= 1 && Math.abs(ca - cb) <= 1;
    }

    function dessiner() {
        des.forEach((d, i) => d.classList.toggle('de-chemin', chemin.includes(i)));
        champ.value = chemin.map((i) => des[i].textContent.toUpperCase()).join('');
    }

    des.forEach((d, i) => d.addEventListener('click', () => {
        if (termine || champ.disabled) return;
        const dernier = chemin[chemin.length - 1];
        if (i === dernier) {
            chemin.pop();                   // re-clic sur le dernier : on l'enleve
        } else if (!chemin.includes(i) && (chemin.length === 0 || voisins(dernier, i))) {
            chemin.push(i);
        } else {
            return;
        }
        dessiner();
        champ.focus();
    }));

    champ.addEventListener('input', () => {   // saisie au clavier : on oublie la selection
        chemin = [];
        des.forEach((d) => d.classList.remove('de-chemin'));
    });

    // --- envoi d'un mot
    form.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const donnees = new FormData();
        donnees.append('csrf', jeu.dataset.csrf);
        donnees.append('partie', partie);
        donnees.append('mot', champ.value);
        const rep = await fetch('/partie/mot', { method: 'POST', body: donnees });
        const r = await rep.json().catch(() => ({ erreur: 'Erreur réseau.' }));
        if (rep.status === 401) { window.location = '/'; return; }

        if (r.erreur) {
            retour.textContent = r.erreur;
            retour.className = 'retour retour-ko';
            if (r.fin) etat();
        } else {
            const li = document.createElement('li');
            li.className = r.valide ? 'mot-ok' : 'mot-ko';
            li.textContent = r.valide ? `${r.mot} +${r.points}` : r.mot;
            mesMots.prepend(li);
            retour.textContent = r.valide ? `${r.mot} : +${r.points} point${r.points > 1 ? 's' : ''} !` : `${r.mot} : refusé`;
            retour.className = r.valide ? 'retour retour-ok' : 'retour retour-ko';
            etat();
        }
        chemin = [];
        dessiner();
        champ.value = '';
        champ.focus();
    });

    // --- chat + scores toutes les 2 s
    async function boucle() {
        if (termine) return;
        await Promise.all([Chat.rafraichir(), etat()]);
        setTimeout(boucle, 2000);
    }

    champ.focus();
    tic();
    boucle();
})();
