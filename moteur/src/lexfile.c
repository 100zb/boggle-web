#include <stdio.h>
#include <string.h>
#include "lexfile.h"

// meme ordre que setNums : boucle sur les freres, recursion sur les fils
static void subtreeSave(Trie t, FILE* f) {
    for (; t != NULL; t = t->frere) {
        Cell c;
        memset(&c, 0, sizeof(Cell));
        c.elem = t->elem;
        c.fils = (t->fils == NULL) ? NONE : t->fils->num;
        c.frere = (t->frere == NULL) ? NONE : t->frere->num;
        fwrite(&c, sizeof(Cell), 1, f);
        subtreeSave(t->fils, f);
    }
}

int lexSave(Trie t, int nbMots, char* fichier) {
    FILE* f = fopen(fichier, "wb");
    if (f == NULL)
        return 0;
    Header h;
    h.headerSize = sizeof(Header);
    h.wordCount = nbMots;
    h.cellCount = setNums(t, 0);
    h.cellSize = sizeof(Cell);
    fwrite(&h, sizeof(Header), 1, f);
    subtreeSave(t, f);
    fclose(f);
    return 1;
}

Header readHeader(FILE* f) {
    Header h = {0};
    fseek(f, 0, SEEK_SET);
    if (fread(&h, sizeof(Header), 1, f) != 1)
        h.headerSize = 0;
    return h;
}

Cell readCell(FILE* f, Header h, int num) {
    Cell c;
    fseek(f, h.headerSize + num*h.cellSize, SEEK_SET);
    if (fread(&c, sizeof(Cell), 1, f) != 1) {
        c.elem = '\0';
        c.fils = NONE;
        c.frere = NONE;
    }
    return c;
}

// cherche x parmi les freres a partir de la cellule num
int findSibling(FILE* f, Header h, int num, char x) {
    while (num != NONE) {
        Cell c = readCell(f, h, num);
        if (c.elem == x)
            return num;
        if (c.elem > x)
            return NONE;
        num = c.frere;
    }
    return NONE;
}

// avance dans l'arbre en lisant s, renvoie la liste des fils atteinte
int lexStep(FILE* f, Header h, int num, char* s) {
    for (; s[0] != '\0' && num != NONE; s++) {
        int n = findSibling(f, h, num, s[0]);
        if (n == NONE)
            return NONE;
        num = readCell(f, h, n).fils;
    }
    return num;
}

// 0 = mot present, 1 = prefixe, 2 = absent
int lexLookup(FILE* f, Header h, char* mot) {
    if (h.cellCount == 0)
        return 2;
    int n = lexStep(f, h, 0, mot);
    if (n == NONE)
        return 2;
    if (findSibling(f, h, n, '\0') != NONE)
        return 0;
    return 1;
}
