# Moteur du jeu (module L1)

## Compilation

```
make                              # bibliotheque lib/libmoteur.a + les executables dans bin/
make dico                         # data/dico.txt -> data/dico.lex
make dico DICO=../jdict/words.txt # avec le dictionnaire produit par le module Java
make clean
./tests.sh                        # lance les tests
```

## Programmes

```
bin/dictionnary_build data/dico.txt data/dico.lex
bin/dictionnary_lookup data/dico.lex BONJOUR     # sortie 0 = mot, 1 = prefixe, 2 = absent
bin/grid_build data/frequences.txt 4 4
bin/grid_path OUI 4 4 G A I R R U V E QU E O T A S M J
bin/solve data/dico.lex 3 4 4 G A I R R U V E QU E O T A S M J
bin/score OUI VIE
bin/score_multi OUI VIE VIRE / OUI TOIT / VIE    # affiche 1 1 0
```

## Organisation

Bibliotheque `lib/libmoteur.a`, le code commun a tous les executables :
- `trie.c` : arbre lexicographique en memoire (fils / frere)
- `lexfile.c` : ecriture et lecture du fichier binaire `.lex`
- `grid.c` : fonctions sur la grille (voisins, dimensions, majuscules)
- `points.c` : regle de score

Puis un fichier `.c` par executable, lie a la bibliotheque.

## Fichier .lex

En-tete : taille de l'en-tete, nombre de mots, nombre de cellules, taille d'une cellule.
Puis les cellules `elem / fils / frere`, numerotees en ordre prefixe. -1 = pas de fils / frere.
Les freres sont tries par ordre alphabetique, ce qui permet d'arreter une recherche plus tot.

## Codes de retour

- 0 : pas de probleme
- 1, 2 : resultat normal (mot absent, prefixe...)
- 255 : fichier introuvable ou invalide
- 254 : arguments manquants ou incorrects
- 253 : probleme d'allocation memoire

## Regles de score

Points par mot (Boggle classique) : 3-4 lettres = 1 pt, 5 = 2 pts, 6 = 3 pts, 7 = 5 pts, 8 et plus = 11 pts.
`QU` compte pour 2 lettres. Un mot donne deux fois par le meme joueur n'est compte qu'une fois.

- `score` : la somme des points des mots d'un joueur.
- `score_multi` : les listes des joueurs sont separees par `/`. Un mot trouve par plusieurs joueurs ne rapporte rien a personne (regle du Boggle en multijoueur). Affiche le score de chaque joueur dans l'ordre.

## Iteratif ou recursif

Boucles partout ou c'est possible. La recursion est gardee seulement quand une version iterative aurait besoin d'une pile qui prend autant de memoire :
- descente vers les fils dans `setNums`, `subtreeSave`, `freeTrie` (les freres sont parcourus avec une boucle)
- retour en arriere dans `grid_path` et `solve`

## Donnees

- `data/words.txt.gz` : dictionnaire du jeu, produit par le module Java a partir du Wiktionnaire (1 454 798 mots, sans sigles ni noms propres) ; le Dockerfile en fait `data/dico.lex`
- `data/frequences.txt` : le `chartable.txt` du module Java (frequences des lettres dans ces memes mots, case QU comprise)
- `data/dico.txt.gz` : ancienne liste provisoire (318 881 mots, licence MIT, paquet npm `an-array-of-french-words`), gardee pour `tests.sh` (BONJOUR, OUI, VIE...)

Avec le module Java :
- `words.txt` doit etre genere avec `--letters-only`, sinon une ligne `ADRESSE IP` est lue comme le mot `ADRESSE` suivi d'un commentaire
- `chartable.txt` a deja le format de `frequences.txt`, il se donne directement a `grid_build`
