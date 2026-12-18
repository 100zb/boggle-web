#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include "grid.h"

// essaie de lire mot a partir de la case i, renvoie la longueur du chemin (0 si echec)
int chercher(char** grille, int L, int C, char* mot, int i, int* utilise, int* chemin, int prof) {
    int len = strlen(grille[i]);
    if (strncmp(grille[i], mot, len) != 0)
        return 0;
    utilise[i] = 1;
    chemin[prof] = i;
    if (mot[len] == '\0')
        return prof + 1;

    int v[8];
    int nv = voisins(i, L, C, v);
    for (int k = 0; k < nv; k++) {
        if (!utilise[v[k]]) {
            int r = chercher(grille, L, C, mot + len, v[k], utilise, chemin, prof + 1);
            if (r > 0) return r;
        }
    }
    utilise[i] = 0;
    return 0;
}

int main(int argc, char* argv[]) {
    int L, C;
    if (argc < 4 || !lireDimensions(argv[2], argv[3], &L, &C) || argc != 4 + L*C) {
        fprintf(stderr, "usage : %s MOT lignes colonnes case1 case2 ...\n", argv[0]);
        return ERR_ARGS;
    }
    char** grille = argv + 4;
    char* mot = argv[1];
    majuscules(mot);
    for (int i = 0; i < L*C; i++)
        majuscules(grille[i]);

    int* utilise = calloc(L*C, sizeof(int));
    int* chemin = malloc(L*C * sizeof(int));
    if (utilise == NULL || chemin == NULL) {
        free(utilise);
        free(chemin);
        return ERR_MEMOIRE;
    }

    int len = 0;
    for (int i = 0; i < L*C && len == 0; i++)
        len = chercher(grille, L, C, mot, i, utilise, chemin, 0);

    for (int k = 0; k < len; k++) {
        if (k > 0) printf(" ");
        printf("%d", chemin[k]);
    }
    if (len > 0) printf("\n");

    free(utilise);
    free(chemin);
    return len > 0 ? 0 : 1;
}
