#include <stdio.h>
#include <string.h>
#include "grid.h"
#include "points.h"

#define SEPARATEUR "/"

// 2e politique : un mot trouve par plusieurs joueurs ne rapporte rien
// usage : score_multi MOTS_J1 / MOTS_J2 / MOTS_J3 ...
// affiche le score de chaque joueur, dans l'ordre

// nombre de joueurs differents qui ont trouve mot
int nbJoueurs(int argc, char* argv[], char* mot) {
    int nb = 0, trouve = 0;
    for (int i = 1; i <= argc; i++) {
        if (i == argc || strcmp(argv[i], SEPARATEUR) == 0) {
            nb += trouve;
            trouve = 0;
        } else if (strcmp(argv[i], mot) == 0) {
            trouve = 1;
        }
    }
    return nb;
}

int main(int argc, char* argv[]) {
    for (int i = 1; i < argc; i++)
        majuscules(argv[i]);

    int debut = 1, score = 0;
    for (int i = 1; i <= argc; i++) {
        if (i == argc || strcmp(argv[i], SEPARATEUR) == 0) {
            printf("%s%d", debut == 1 ? "" : " ", score);
            score = 0;
            debut = i + 1;
        } else if (!dejaVu(argv + debut, i - debut, argv[i]) && nbJoueurs(argc, argv, argv[i]) == 1) {
            score += points(argv[i]);
        }
    }
    printf("\n");
    return 0;
}
