#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include "trie.h"
#include "lexfile.h"
#include "grid.h"

typedef struct {
    FILE* f;
    Header h;
    char** grille;
    int L, C, min;
    int* utilise;
    char* mot;
    Trie trouves;
    int nbTrouves;
} Recherche;

void explorer(Recherche* r, int i, int noeud, int lenMot) {
    int suite = lexStep(r->f, r->h, noeud, r->grille[i]);
    if (suite == NONE)
        return;

    strcpy(r->mot + lenMot, r->grille[i]);
    int len = lenMot + strlen(r->grille[i]);
    r->utilise[i] = 1;

    if (len >= r->min && findSibling(r->f, r->h, suite, '\0') != NONE && !containsString(r->trouves, r->mot)) {
        insertString(&r->trouves, r->mot);
        if (r->nbTrouves > 0) printf(" ");
        printf("%s", r->mot);
        r->nbTrouves++;
    }

    int v[8];
    int nv = voisins(i, r->L, r->C, v);
    for (int k = 0; k < nv; k++)
        if (!r->utilise[v[k]])
            explorer(r, v[k], suite, len);

    r->utilise[i] = 0;
    r->mot[lenMot] = '\0';
}

int main(int argc, char* argv[]) {
    Recherche r;
    char* fin;
    if (argc < 5 || !lireDimensions(argv[3], argv[4], &r.L, &r.C) || argc != 5 + r.L*r.C) {
        fprintf(stderr, "usage : %s dico.lex taille_min lignes colonnes case1 case2 ...\n", argv[0]);
        return ERR_ARGS;
    }
    r.min = strtol(argv[2], &fin, 10);
    if (*fin != '\0' || r.min < 0) {
        fprintf(stderr, "taille minimum incorrecte\n");
        return ERR_ARGS;
    }

    r.f = fopen(argv[1], "rb");
    if (r.f == NULL) {
        fprintf(stderr, "impossible d'ouvrir %s\n", argv[1]);
        return ERR_FICHIER;
    }
    r.h = readHeader(r.f);
    if (r.h.headerSize != sizeof(Header) || r.h.cellSize != sizeof(Cell)) {
        fprintf(stderr, "fichier .lex invalide\n");
        fclose(r.f);
        return ERR_FICHIER;
    }

    r.grille = argv + 5;
    int n = r.L * r.C;
    int tailleMax = 1;
    for (int i = 0; i < n; i++) {
        majuscules(r.grille[i]);
        tailleMax += strlen(r.grille[i]);
    }
    r.utilise = calloc(n, sizeof(int));
    r.mot = calloc(tailleMax, sizeof(char));
    r.trouves = NULL;
    r.nbTrouves = 0;
    if (r.utilise == NULL || r.mot == NULL) {
        free(r.utilise);
        free(r.mot);
        fclose(r.f);
        return ERR_MEMOIRE;
    }

    if (r.h.cellCount > 0)
        for (int i = 0; i < n; i++)
            explorer(&r, i, 0, 0);
    printf("\n");

    freeTrie(r.trouves);
    free(r.utilise);
    free(r.mot);
    fclose(r.f);
    return 0;
}
