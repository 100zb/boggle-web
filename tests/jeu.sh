#!/bin/bash
# test du jeu de bout en bout avec 3 joueurs : ./tests/jeu.sh http://localhost:8000
# A cree un salon, B le rejoint, C reste dehors ; A lance, A et B jouent, chat, fin, resultats, profil
# PSQL : commande pour lire / avancer le temps dans la base de test (proprietaire de la base)
U=${1:-http://localhost:8000}
PSQL=${PSQL:-"psql -d boggle -tA"}
FAIL=0
ok() { echo "OK   $1"; }; ko() { echo "FAIL $1"; FAIL=1; }
MDP='Boggle-Test-2026!'

# $1 = joueur (A, B, C) : chaque joueur a son fichier de cookies
csrf() { curl -s -b /tmp/cj_$1 -c /tmp/cj_$1 "$U$2" | grep -o 'name="csrf" value="[^"]*"' | head -1 | cut -d'"' -f4; }
post() { local j=$1 p=$2; shift 2; curl -s -b /tmp/cj_$j -c /tmp/cj_$j -o /tmp/rep_$j -w "%{http_code} %{redirect_url}" "$U$p" "$@"; }
get() { curl -s -b /tmp/cj_$1 -c /tmp/cj_$1 "$U$2"; }
code() { curl -s -b /tmp/cj_$1 -o /dev/null -w "%{http_code}" "$U$2"; }

declare -A PSEUDO
for j in A B C; do
    rm -f /tmp/cj_$j
    PSEUDO[$j]="t${j}_$RANDOM"
    T=$(csrf $j /inscription)
    post $j /inscription --data-urlencode "csrf=$T" --data-urlencode "pseudo=${PSEUDO[$j]}" \
        --data-urlencode "mdp=$MDP" --data-urlencode "confirmation=$MDP" --data-urlencode "consentement=oui" >/dev/null
done
get A /parties | grep -q "Créer un salon" && ok "3 comptes crees, page des salons" || ko "inscription"

# --- salon
T=$(csrf A /parties)
[[ $(post A /salons/creer --data-urlencode "csrf=$T" --data-urlencode "nom=<b>Test</b>" -d taille=7 -d duree=60 -d max=2) == *"/parties" ]] \
    && ok "taille hors liste refusee" || ko "validation salon"
R=$(post A /salons/creer --data-urlencode "csrf=$T" --data-urlencode "nom=<b>Test</b>" -d taille=4 -d duree=60 -d max=2)
SALON=${R##*id=}
[[ $R == *"/salon?id="* ]] && ok "salon $SALON cree, le createur est dedans" || ko "creation salon ($R)"
get A "/salon?id=$SALON" | grep -q '&lt;b&gt;Test&lt;/b&gt;' && ok "nom du salon echappe (XSS)" || ko "xss salon"

T=$(csrf B /parties)
[[ $(post B /salon/rejoindre --data-urlencode "csrf=$T" -d salon=$SALON) == *"/salon?id=$SALON" ]] && ok "B rejoint le salon" || ko "rejoindre"
T=$(csrf C /parties)
post C /salon/rejoindre --data-urlencode "csrf=$T" -d salon=$SALON >/dev/null
get C /parties | grep -q "plein" && ok "C refuse : salon plein (trigger verif_salon)" || ko "salon plein"
[[ $(code C "/salon/etat?id=$SALON") == 403 ]] && ok "C ne lit pas le chat d'un salon dont il n'est pas membre" || ko "chat prive"

# --- chat
T=$(csrf B "/salon?id=$SALON")
curl -s -b /tmp/cj_B -o /dev/null "$U/salon/message" --data-urlencode "csrf=$T" -d salon=$SALON --data-urlencode "contenu=<script>alert(1)</script> salut"
get A "/salon/etat?id=$SALON&apres=0" | grep -q "alert(1)<\\\\/script> salut" \
    && ok "message recu par A (texte brut en JSON, affiche avec textContent)" || ko "chat"
[[ $(curl -s -b /tmp/cj_B -o /dev/null -w "%{http_code}" "$U/salon/message" -d salon=$SALON -d contenu=x) == 403 ]] \
    && ok "message sans jeton CSRF refuse" || ko "csrf chat"

# --- lancement
T=$(csrf B "/salon?id=$SALON")
post B /salon/lancer --data-urlencode "csrf=$T" -d salon=$SALON >/dev/null
get B /parties | grep -q "Seul le créateur" && ok "B ne peut pas lancer (pas createur)" || ko "lancer par B"
T=$(csrf A "/salon?id=$SALON")
R=$(post A /salon/lancer --data-urlencode "csrf=$T" -d salon=$SALON)
PARTIE=${R##*id=}
[[ $R == *"/partie?id="* ]] && ok "A lance la partie $PARTIE (grid_build + solve)" || ko "lancement ($R)"
get B "/salon/etat?id=$SALON&apres=0" | grep -q "\"partie\":$PARTIE" && ok "B voit la partie lancee (redirection auto)" || ko "etat salon"
get B "/partie?id=$PARTIE" | grep -q 'class="de"' && ok "B voit la grille" || ko "page partie"
[[ $(code C "/partie?id=$PARTIE") == 404 ]] && ok "C n'a pas acces a la partie" || ko "acces partie C"

NB=$($PSQL -c "SELECT jsonb_array_length(grille->'solutions') FROM partie WHERE id=$PARTIE")
MOT=$($PSQL -c "SELECT grille->'solutions'->>0 FROM partie WHERE id=$PARTIE")
ok "grille avec $NB solutions (ex. $MOT)"

# --- mots
mot() { local j=$1; T=$(csrf $j /parties); curl -s -b /tmp/cj_$j "$U/partie/mot" --data-urlencode "csrf=$T" -d partie=$PARTIE --data-urlencode "mot=$2"; }
R=$(mot A "$(echo $MOT | tr A-Z a-z)")
[[ $R == *'"valide":true'* ]] && ok "A propose $MOT en minuscules : valide ($R)" || ko "mot valide ($R)"
[[ $(mot A "$MOT") == *"déjà proposé"* ]] && ok "meme mot deux fois refuse" || ko "doublon"
[[ $(mot A "ZZZZQ") == *'"valide":false'* ]] && ok "mot absent de la grille : refuse, 0 point" || ko "mot invalide"
[[ $(mot A "a b") == *"au moins 3 lettres"* ]] && ok "saisie avec espace refusee avant la BDD" || ko "format mot"
[[ $(mot A "'; DROP TABLE joueur;--") == *"erreur"* ]] && ok "injection : refusee (et de toute facon requete preparee)" || ko "injection"
mot B "$MOT" >/dev/null
T=$(csrf C /parties)
[[ $(curl -s -b /tmp/cj_C -o /dev/null -w "%{http_code}" "$U/partie/mot" --data-urlencode "csrf=$T" -d partie=$PARTIE -d mot=$MOT) == 403 ]] \
    && ok "C ne peut pas jouer dans la partie" || ko "mot par C"
get A "/partie/etat?id=$PARTIE" | grep -q '"statut":"en_cours"' && ok "etat : partie en cours, scores a jour" || ko "etat partie"

# --- fin : on recule le debut de la partie de 61 s dans la base de test
$PSQL -c "UPDATE partie SET date_debut = date_debut - INTERVAL '61 seconds' WHERE id=$PARTIE" >/dev/null
[[ $(mot B "AUTRE") == *"terminée"* ]] && ok "mot apres la fin du chrono refuse (trigger)" || ko "temps ecoule"
get A "/partie/etat?id=$PARTIE" | grep -q '"statut":"terminee"' && ok "partie terminee par terminer_parties_expirees()" || ko "fin partie"
P=$(get A "/partie/resultat?id=$PARTIE")
echo "$P" | grep -q "Résultats" && echo "$P" | grep -q "${PSEUDO[A]}" && ok "page de resultats" || ko "resultats"
echo "$P" | grep -q "Mots que personne" && ok "mots rates affiches" || ko "mots rates"
[[ $(code A "/partie?id=$PARTIE") == 302 ]] && ok "la page de jeu renvoie vers les resultats" || ko "redirection fin"
H=$(get A /historique)
echo "$H" | grep -q "Classement général" && echo "$H" | grep -q "/partie/resultat?id=$PARTIE" && ok "historique + classement" || ko "historique"
T=$(csrf A "/salon?id=$SALON")
[[ $(post A /salon/lancer --data-urlencode "csrf=$T" -d salon=$SALON) == *"/partie?id="* ]] && ok "le salon peut relancer une partie" || ko "relance"

# --- profil
T=$(csrf A /profil)
post A /profil --data-urlencode "csrf=$T" -d nom=Khan -d prenom=Ali --data-urlencode "bio=<i>fan</i>" -d public=oui >/dev/null
get A /profil | grep -q 'value="Ali"' && ok "profil modifie (prenom dechiffre)" || ko "profil"
[[ $($PSQL -c "SELECT encode(prenom_chiffre,'escape') LIKE '%Ali%' FROM profil pr JOIN joueur j ON j.id=pr.joueur_id WHERE pseudo='${PSEUDO[A]}'") == f ]] \
    && ok "prenom chiffre en base (illisible sans la cle)" || ko "chiffrement"
get B "/joueur?pseudo=${PSEUDO[A]}" | grep -q '&lt;i&gt;fan&lt;/i&gt;' && ok "profil public visible par B, bio echappee" || ko "profil public"
[[ $(code A "/joueur?pseudo=${PSEUDO[B]}") == 404 ]] && ok "profil prive de B invisible" || ko "profil prive"
T=$(csrf A /profil)
curl -s -b /tmp/cj_A "$U/profil/export" --data-urlencode "csrf=$T" | grep -q '"parties"' && ok "export RGPD (JSON)" || ko "export"
T=$(csrf B /profil)
post B /profil/supprimer --data-urlencode "csrf=$T" -d mdp=mauvais >/dev/null
get B /profil | grep -q "Mot de passe incorrect" && ok "suppression refusee sans le bon mot de passe" || ko "suppr mdp"
T=$(csrf B /profil)
post B /profil/supprimer --data-urlencode "csrf=$T" --data-urlencode "mdp=$MDP" >/dev/null
[[ $(code B /parties) == 302 ]] && ok "compte B supprime et deconnecte" || ko "suppression"
get A "/partie/resultat?id=$PARTIE" | grep -q "joueur_supprime_" && ok "B anonymise dans les resultats de A" || ko "anonymisation"

[[ $FAIL == 0 ]] && echo "Tout est OK" || { echo "Des tests ont echoue"; exit 1; }
