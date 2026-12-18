#include <stdio.h>
#include "grid.h"
#include "points.h"

// un mot donne plusieurs fois n'est compte qu'une fois
int main(int argc, char* argv[]) {
    int total = 0;
    for (int i = 1; i < argc; i++) {
        majuscules(argv[i]);
        if (!dejaVu(argv + 1, i - 1, argv[i]))
            total += points(argv[i]);
    }
    printf("%d\n", total);
    return 0;
}
