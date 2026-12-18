#include <string.h>
#include "points.h"

// regle du Boggle classique, QU compte pour 2 lettres
int points(char* mot) {
    int n = strlen(mot);
    if (n <= 2) return 0;
    if (n <= 4) return 1;
    if (n == 5) return 2;
    if (n == 6) return 3;
    if (n == 7) return 5;
    return 11;
}

// est-ce que mot apparait dans les n premiers elements de mots ?
int dejaVu(char** mots, int n, char* mot) {
    for (int i = 0; i < n; i++)
        if (strcmp(mots[i], mot) == 0)
            return 1;
    return 0;
}
