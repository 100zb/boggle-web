#include <stdio.h>
#include <stdlib.h>
#include <time.h>
#include "grid.h"

#define MAX_LETTRES 64

typedef struct {
    char lettre[4];
    int freq;
} Frequence;

// choisit une lettre au hasard selon les poids
int tirer(Frequence* tab, int total) {
    int r = rand() % total;
    int i = 0;
    while (r >= tab[i].freq) {
        r -= tab[i].freq;
        i++;
    }
    return i;
}

// time() seul donne la meme grille pour deux appels dans la meme seconde
unsigned int graine() {
    unsigned int g = time(NULL);
    FILE* f = fopen("/dev/urandom", "rb");
    if (f != NULL) {
        if (fread(&g, sizeof(g), 1, f) != 1)
            g = time(NULL);
        fclose(f);
    }
    return g;
}

int main(int argc, char* argv[]) {
    int L, C;
    if (argc != 4 || !lireDimensions(argv[2], argv[3], &L, &C)) {
        fprintf(stderr, "usage : %s frequences.txt lignes colonnes\n", argv[0]);
        return ERR_ARGS;
    }
    FILE* f = fopen(argv[1], "r");
    if (f == NULL) {
        fprintf(stderr, "impossible d'ouvrir %s\n", argv[1]);
        return ERR_FICHIER;
    }

    Frequence tab[MAX_LETTRES];
    int n = 0, total = 0;
    while (n < MAX_LETTRES && fscanf(f, "%3s %d", tab[n].lettre, &tab[n].freq) == 2) {
        if (tab[n].freq > 0) {
            total += tab[n].freq;
            n++;
        }
    }
    fclose(f);
    if (total == 0) {
        fprintf(stderr, "fichier de frequences vide\n");
        return ERR_FICHIER;
    }

    srand(graine());
    for (int i = 0; i < L*C; i++) {
        if (i > 0) printf(" ");
        printf("%s", tab[tirer(tab, total)].lettre);
    }
    printf("\n");
    return 0;
}
