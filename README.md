# Boggle : site web (SAÉ S3, module L3)

Site du jeu de Boggle en PHP objet, sans framework. Il s'appuie sur la base PostgreSQL du module L2 (dossier `bdd/`).
Le site se connecte avec le rôle `boggle_web` et passe par les fonctions SQL de `bdd/02_fonctions.sql`.

- Site en ligne : https://boggle-web.onrender.com (plan gratuit : le premier chargement peut prendre une minute)
- Base : Neon (PostgreSQL 16, Francfort)

## Architecture

```
public/index.php        contrôleur frontal : configuration, en-têtes de sécurité, routes
src/Router.php          associe une URL à un contrôleur, vérifie le jeton CSRF de tous les POST
src/Controller/         AuthController (comptes), SalonController (salons, chat, lancement),
                        PartieController (partie, résultats, historique), ProfilController (profil, RGPD), PageController
src/Model/              JoueurModel, SecuriteModel, SalonModel, PartieModel : requêtes préparées vers la BDD
src/Moteur.php          appelle les exécutables du moteur C avec exec() (grid_build, solve)
src/Session.php         cookie de session, connexion, expiration, messages flash
src/Csrf.php            jeton anti-CSRF
src/Validation.php      règles du pseudo, de l'email et du mot de passe
src/Mailer.php          envoi d'emails avec PHPMailer
src/Vue.php + views/    gabarit commun (layout.php) et une vue par page
bdd/                    scripts SQL du module L2
public/js/              chat.js, salon.js, partie.js (fetch toutes les 2 s, chrono, clic sur les dés)
moteur/                 moteur C du module L1 (sources, Makefile, tests) ; compilé dans l'image Docker
docker/                 configuration Apache et PHP de l'image
```

## Déroulement d'une partie

1. `/parties` : liste des salons et création (nom, grille 4x4 à 6x6, durée, joueurs max). Le créateur entre dans son salon.
2. `/salon?id=` : salle d'attente avec chat. Les autres joueurs rejoignent (le trigger `verif_salon` refuse un salon plein ou déjà lancé). `salon.js` redemande l'état toutes les 2 s : nouveaux joueurs, nouveaux messages, et ouverture de la partie dès qu'elle est lancée.
3. « Lancer la partie » (créateur, ou n'importe quel joueur si le créateur est parti) : le PHP appelle `grid_build frequences.txt L C` puis `solve dico.lex 3 L C cases...` (on retire une grille qui a moins de 15 mots, 5 essais max), puis `lancer_partie()` en BDD.
4. `/partie?id=` : grille, chrono, saisie au clavier ou au clic sur des dés voisins. Chaque mot part avec `fetch()` ; le PHP envoie seulement joueur, partie et mot, et c'est le trigger `avant_mot` qui décide si le mot est valide (présent dans les solutions) et combien il rapporte. Le temps restant est calculé par PostgreSQL : une seule horloge pour tout le monde.
5. À la fin du chrono, `terminer_parties_expirees()` (appelée par chaque page de jeu) fige le résultat en JSONB, et les joueurs sont envoyés sur `/partie/resultat?id=` : classement, mots de chacun, mots que personne n'a trouvés. Le salon repasse en attente : on peut relancer.
6. `/historique` : statistiques, parties jouées (`historique_joueur`), classement général (vue `classement`). `/profil` : prénom, nom (chiffrés), bio, profil public ou non, export JSON, suppression du compte (avec le mot de passe).

Pourquoi pas de WebSocket : Apache + PHP traite une requête et s'arrête ; un serveur WebSocket demanderait un deuxième programme qui tourne en continu, ce que le plan gratuit de Render ne permet pas dans le même service. Une requête toutes les 2 s suffit pour un chat et un chrono.

Pour ajouter une page : une méthode dans un contrôleur, une vue dans `views/`, une ligne dans `public/index.php`.

## Installation en local

Il faut PHP 8.1 ou plus avec `pdo_pgsql`, Composer et PostgreSQL 16.

```
composer install
cd moteur && make && gunzip -k data/dico.txt.gz && make dico && cd ..   # moteur C + dico.lex
createdb boggle
cd bdd && psql -d boggle -f install.sql && cd ..
cp .env.example .env      # puis remplir DB_PASSWORD (a_changer en local) et CLE
php -S localhost:8000 -t public
```

`install.sql` charge aussi le jeu de test (comptes `ali`, `sarah`...). Pour tester les emails sans vrai serveur, on peut lancer un faux SMTP qui écrit les messages dans un dossier :

```
pip install aiosmtpd
python3 -m aiosmtpd -n -l 127.0.0.1:1025 -c aiosmtpd.handlers.Mailbox ./mails
```
puis `SMTP_HOST=127.0.0.1`, `SMTP_PORT=1025`, `SMTP_SECURE=aucun` dans `.env`.

## Variables d'environnement

Toutes dans `.env.example`. Aucune n'est dans le dépôt : en local elles sont dans `.env` (ignoré par git), en ligne dans Render.

| Variable | Rôle |
|---|---|
| `APP_ENV` | `dev` affiche les erreurs ; tout le reste vaut `prod` (erreurs cachées) |
| `APP_URL` | adresse du site, utilisée pour le lien du mot de passe oublié |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_SSLMODE` | connexion PostgreSQL avec le rôle `boggle_web` |
| `CLE` | clé de chiffrement des emails et du hmac (`openssl rand -hex 32`) |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_SECURE`, `MAIL_FROM` | envoi des emails |
| `DERRIERE_PROXY` | `oui` sur Render : la vraie IP est lue dans `CF-Connecting-IP` (Render passe par Cloudflare) |

## Déploiement

1. Base Neon : exécuter `01_schema.sql`, `02_fonctions.sql` et `droits.sql` (pas `03_donnees.sql`), puis `ALTER ROLE boggle_web PASSWORD '...'`.
2. Render : New > Web Service > ce dépôt GitHub, runtime **Docker**, plan **Free**, région Frankfurt. Ajouter les variables d'environnement.
3. Chaque `git push` sur `main` redéploie le site.

Le `Dockerfile` part de `php:8.3-apache`, ajoute `pdo_pgsql`, installe PHPMailer avec Composer, compile le moteur C et construit `dico.lex`, et sert le dossier `public/` seulement.

**Dictionnaire** : `moteur/data/words.txt.gz` (1 454 798 mots) vient du module Java (JDict), extrait du Wiktionnaire en français (dump du 01/11/2026, contenu sous licence CC BY-SA). Seulement des noms communs, verbes, adjectifs, adverbes, pronoms, déterminants, prépositions, conjonctions et interjections, sans sigles ni noms propres (`NormalizedExtractor ... --letters-only --no-capitals`). `moteur/data/frequences.txt` est le `chartable.txt` calculé sur les titres de ces mêmes mots (`CharTableMaker ... --titles-only --no-capitals`). Le Dockerfile prend `words.txt.gz` s'il existe, sinon l'ancienne liste provisoire `dico.txt.gz` (318 881 mots), gardée pour `moteur/tests.sh`. Apache écoute sur la variable `PORT` donnée par Render.

**Emails** : le plan gratuit de Render bloque les ports SMTP 25, 465 et 587. On passe donc par Brevo sur le port 2525 (STARTTLS), toujours avec PHPMailer. PHPMailer est installé depuis son dépôt git officiel (voir `composer.json`).

## Sécurité

| Mesure | Pourquoi |
|---|---|
| `password_hash` / `password_verify` | le mot de passe n'est jamais stocké, seulement un hash bcrypt salé |
| 12 caractères min., 4 types (CNIL, délibération 2022-100) | 80 bits d'entropie, le niveau demandé quand le mot de passe est le seul facteur |
| 72 caractères max. | bcrypt ignore ce qui dépasse 72 octets |
| Requêtes préparées partout (PDO, `EMULATE_PREPARES` à false) | pas d'injection SQL : les valeurs ne sont jamais collées dans la requête |
| `e()` = `htmlspecialchars` sur tout ce qui est affiché | pas de XSS : un `<script>` saisi s'affiche comme du texte |
| Jeton CSRF sur tous les formulaires, vérifié dans le routeur | un autre site ne peut pas faire poster un formulaire à notre place ; un seul endroit, impossible de l'oublier |
| Cookie de session `HttpOnly`, `Secure`, `SameSite=Lax` | JavaScript ne lit pas le cookie, il ne passe qu'en HTTPS, et pas dans les requêtes venant d'autres sites |
| `session_regenerate_id` à la connexion | contre la fixation de session : l'id d'avant la connexion ne sert plus |
| `use_strict_mode` | PHP refuse un id de session inventé par le client |
| Expiration après 30 min d'inactivité, déconnexion en POST | une session oubliée ne reste pas ouverte ; un simple lien ne peut pas déconnecter |
| 5 échecs par pseudo ou 20 par IP en 15 min, stocké en BDD | contre le brute force ; en session, l'attaquant viderait ses cookies |
| Même message pour pseudo inconnu et mauvais mot de passe, et `password_verify` même si le pseudo n'existe pas | on ne peut pas savoir quels pseudos existent, ni par le message, ni par le temps de réponse |
| Mot de passe oublié : même message que l'email existe ou non | pas d'énumération des comptes |
| Jeton `random_bytes(32)`, seul son sha256 est en base, 30 min, usage unique | impossible à deviner ; une fuite de la base ne donne pas de lien utilisable |
| Lien construit avec `APP_URL`, pas avec l'en-tête `Host` | un attaquant ne peut pas faire envoyer un lien vers son propre site |
| HTTPS (Render) + `Strict-Transport-Security` | le navigateur refuse ensuite le HTTP |
| CSP `default-src 'self'` | le navigateur n'exécute que nos fichiers : pas de script injecté ni de ressource externe |
| `X-Frame-Options: DENY`, `frame-ancestors 'none'` | le site ne peut pas être affiché dans une iframe (clickjacking) |
| `X-Content-Type-Options: nosniff` | le navigateur ne devine pas le type d'un fichier |
| `Referrer-Policy: same-origin` | le lien de réinitialisation (avec le jeton) n'est jamais envoyé à un autre site |
| `display_errors` à Off en prod, erreurs dans le journal de Render | pas de chemin ni de requête SQL montrés à l'utilisateur |
| `expose_php` Off, `ServerTokens Prod` | on n'annonce pas les versions de PHP et d'Apache |
| Seul `public/` est servi | `src/`, `views/`, `.env` ne sont pas accessibles par URL |
| Secrets en variables d'environnement, `.env` dans `.gitignore` | rien de secret dans git |
| Rôle `boggle_web` (moindre privilège) | même avec une injection SQL, pas d'accès aux hash ni aux emails chiffrés |
| `exec()` : chemins fixes, `escapeshellarg` sur chaque argument, aucun texte du joueur | pas d'injection de commande ; les cases viennent de `grid_build`, pas du navigateur |
| Le PHP n'envoie que joueur, partie, mot ; la BDD calcule validité et points | un joueur ne peut pas s'attribuer des points en trafiquant la requête |
| Vérification « membre du salon » / « joueur de la partie » à chaque requête | on ne lit pas le chat d'un autre salon, on ne joue pas dans la partie d'un autre |
| Chat affiché avec `textContent` (jamais `innerHTML`) | un message avec du HTML reste du texte |
| Un message par seconde au plus, 500 caractères | anti-spam simple |
| Suppression du compte : mot de passe redemandé | un ordinateur resté connecté ne suffit pas pour effacer un compte |
| Export des données en POST avec CSRF | un autre site ne peut pas déclencher le téléchargement |

RGPD : consentement à l'inscription (case obligatoire), page « Données personnelles », email facultatif, aucune ressource externe ni traceur. En base : email chiffré, profil privé par défaut, export, anonymisation, durées de conservation (voir `bdd/README.md`).

## Tests

`tests/parcours.sh http://localhost:8000` joue le parcours complet avec curl : CSRF, XSS, inscription, connexion, blocage, mot de passe oublié, usage unique du lien.

`PSQL="psql -d boggle -tA" tests/jeu.sh http://localhost:8000` joue une partie à 3 joueurs (A crée, B rejoint, C reste dehors) : salon plein, chat privé, lancement, mots valides / refusés / en double, fin du chrono (le script recule l'heure de début dans la base de test), résultats, historique, profil, export, suppression et anonymisation. `PSQL` doit pouvoir modifier la table `partie` (propriétaire de la base), seulement en local.

`cd moteur && ./tests.sh` : les 17 tests du moteur C.
