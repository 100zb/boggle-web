#include <stdio.h>
#include "lexfile.h"
#include "grid.h"

int main(int argc, char* argv[]) {
    if (argc != 3) {
        fprintf(stderr, "usage : %s dico.lex MOT\n", argv[0]);
        return ERR_ARGS;
    }
    FILE* f = fopen(argv[1], "rb");
    if (f == NULL) {
        fprintf(stderr, "impossible d'ouvrir %s\n", argv[1]);
        return ERR_FICHIER;
    }
    Header h = readHeader(f);
    if (h.headerSize != sizeof(Header) || h.cellSize != sizeof(Cell)) {
        fprintf(stderr, "fichier .lex invalide\n");
        fclose(f);
        return ERR_FICHIER;
    }
    majuscules(argv[2]);
    int res = lexLookup(f, h, argv[2]);
    fclose(f);
    return res;
}
