#include <stdlib.h>
#include <ctype.h>
#include "grid.h"

void majuscules(char* s) {
    for (; s[0] != '\0'; s++)
        s[0] = toupper((unsigned char) s[0]);
}

// remplit res avec les indices des cases voisines de i, renvoie leur nombre
int voisins(int i, int L, int C, int* res) {
    int l = i / C, c = i % C, n = 0;
    for (int dl = -1; dl <= 1; dl++)
        for (int dc = -1; dc <= 1; dc++) {
            int nl = l + dl, nc = c + dc;
            if ((dl != 0 || dc != 0) && nl >= 0 && nl < L && nc >= 0 && nc < C)
                res[n++] = nl * C + nc;
        }
    return n;
}

int lireDimensions(char* sl, char* sc, int* L, int* C) {
    char* fin;
    *L = strtol(sl, &fin, 10);
    if (*fin != '\0' || *L <= 0) return 0;
    *C = strtol(sc, &fin, 10);
    if (*fin != '\0' || *C <= 0) return 0;
    return 1;
}
