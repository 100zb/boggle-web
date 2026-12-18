#ifndef GRID_H
#define GRID_H

#define ERR_FICHIER 255
#define ERR_ARGS 254
#define ERR_MEMOIRE 253

void majuscules(char* s);
int voisins(int i, int L, int C, int* res);
int lireDimensions(char* sl, char* sc, int* L, int* C);

#endif
