CC = gcc
CFLAGS = -Wall -Wextra -std=c11
SRC = src
BIN = bin
OBJ = obj
LIB = lib/libmoteur.a

MODULES = trie lexfile grid points
PROGS = dictionnary_build dictionnary_lookup grid_build grid_path solve score score_multi

DICO ?= data/dico.txt

all: $(addprefix $(BIN)/, $(PROGS))

# la bibliotheque : le code commun a tous les executables
$(LIB): $(addprefix $(OBJ)/, $(addsuffix .o, $(MODULES))) | lib
	ar rcs $@ $^

$(OBJ)/%.o: $(SRC)/%.c $(wildcard $(SRC)/*.h) | $(OBJ)
	$(CC) $(CFLAGS) -c $< -o $@

$(BIN)/%: $(SRC)/%.c $(LIB) | $(BIN)
	$(CC) $(CFLAGS) $< -Llib -lmoteur -o $@

$(BIN) $(OBJ) lib:
	mkdir -p $@

# make dico DICO=chemin/vers/words.txt
dico: $(BIN)/dictionnary_build
	$(BIN)/dictionnary_build $(DICO) data/dico.lex

clean:
	rm -f $(OBJ)/*.o $(LIB) $(addprefix $(BIN)/, $(PROGS))

.PHONY: all dico clean
