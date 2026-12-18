#include <stdlib.h>
#include "trie.h"

Trie newTrieNode(char elem) {
    Trie a = malloc(sizeof(TrieNode));
    if (a == NULL) return NULL;
    a->elem = elem;
    a->num = -1;
    a->fils = NULL;
    a->frere = NULL;
    return a;
}

Trie lookup(Trie t, char x) {
    while (t != NULL && t->elem != x)
        t = t->frere;
    return t;
}

// les freres restent tries par ordre alphabetique
Trie lookupInsert(Trie* t, char x) {
    while (*t != NULL && (*t)->elem < x)
        t = &(*t)->frere;
    if (*t != NULL && (*t)->elem == x)
        return *t;
    Trie n = newTrieNode(x);
    n->frere = *t;
    *t = n;
    return n;
}

void insertString(Trie* t, char* s) {
    Trie n = lookupInsert(t, s[0]);
    while (s[0] != '\0') {
        s++;
        n = lookupInsert(&n->fils, s[0]);
    }
}

int containsString(Trie t, char* s) {
    Trie n = lookup(t, s[0]);
    while (n != NULL && s[0] != '\0') {
        s++;
        n = lookup(n->fils, s[0]);
    }
    return n != NULL;
}

// numerote en prefixe : noeud, puis ses fils, puis ses freres
// boucle sur les freres, recursion seulement sur les fils
int setNums(Trie t, int num) {
    int taille = 0;
    for (; t != NULL; t = t->frere) {
        t->num = num + taille;
        taille += 1 + setNums(t->fils, num + taille + 1);
    }
    return taille;
}

void freeTrie(Trie t) {
    while (t != NULL) {
        Trie suivant = t->frere;
        freeTrie(t->fils);
        free(t);
        t = suivant;
    }
}
