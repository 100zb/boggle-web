#ifndef TRIE_H
#define TRIE_H

typedef struct noeud {
    char elem;
    int num;
    struct noeud* fils;
    struct noeud* frere;
} TrieNode;

typedef TrieNode* Trie;

Trie newTrieNode(char elem);
Trie lookup(Trie t, char x);
Trie lookupInsert(Trie* t, char x);
void insertString(Trie* t, char* s);
int containsString(Trie t, char* s);
int setNums(Trie t, int num);
void freeTrie(Trie t);

#endif
