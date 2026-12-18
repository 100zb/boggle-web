#include <stdio.h>
#include <string.h>
#include "trie.h"
#include "lexfile.h"
#include "grid.h"

#define TAILLE_LIGNE 256

// recupere le mot en debut de ligne, renvoie 0 si la ligne est a ignorer
int extraireMot(char* ligne, char* mot) {
    int n = 0;
    if (ligne[0] == ' ')
        return 0;
    for (int i = 0; ligne[i] != '\0' && ligne[i] != ' ' && ligne[i] != '\n' && ligne[i] != '\r'; i++) {
        if (ligne[i] < 'A' || ligne[i] > 'Z')
            return 0;
        mot[n++] = ligne[i];
    }
    mot[n] = '\0';
    return n > 0;
}

int main(int argc, char* argv[]) {
    if (argc != 3) {
        fprintf(stderr, "usage : %s dico.txt dico.lex\n", argv[0]);
        return ERR_ARGS;
    }
    FILE* f = fopen(argv[1], "r");
    if (f == NULL) {
        fprintf(stderr, "impossible d'ouvrir %s\n", argv[1]);
        return ERR_FICHIER;
    }

    Trie t = NULL;
    int nbMots = 0;
    char ligne[TAILLE_LIGNE], mot[TAILLE_LIGNE];
    while (fgets(ligne, TAILLE_LIGNE, f) != NULL) {
        if (extraireMot(ligne, mot) && !containsString(t, mot)) {
            insertString(&t, mot);
            nbMots++;
        }
        // ligne trop longue : on saute la fin pour ne pas la lire comme un mot
        if (strchr(ligne, '\n') == NULL) {
            int ch = fgetc(f);
            while (ch != '\n' && ch != EOF)
                ch = fgetc(f);
        }
    }
    fclose(f);

    if (!lexSave(t, nbMots, argv[2])) {
        fprintf(stderr, "impossible d'ecrire %s\n", argv[2]);
        freeTrie(t);
        return ERR_FICHIER;
    }
    freeTrie(t);
    return 0;
}
