#ifndef LEXFILE_H
#define LEXFILE_H

#include <stdio.h>
#include "trie.h"

#define NONE -1

typedef struct {
    int headerSize;
    int wordCount;
    int cellCount;
    int cellSize;
} Header;

typedef struct {
    char elem;
    int fils;
    int frere;
} Cell;

int lexSave(Trie t, int nbMots, char* fichier);
Header readHeader(FILE* f);
Cell readCell(FILE* f, Header h, int num);
int findSibling(FILE* f, Header h, int num, char x);
int lexStep(FILE* f, Header h, int num, char* s);
int lexLookup(FILE* f, Header h, char* mot);

#endif
