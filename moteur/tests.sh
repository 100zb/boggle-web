#!/bin/bash
# lance chaque programme avec les exemples du sujet

B=bin
G="G A I R R U V E QU E O T A S M J"
ok=0
ko=0

verif() {
    if [ "$2" == "$3" ]; then
        echo "OK  $1"
        ok=$((ok+1))
    else
        echo "KO  $1 (attendu : $3, obtenu : $2)"
        ko=$((ko+1))
    fi
}

make -s

$B/dictionnary_build data/dico.txt data/dico.lex
verif "dictionnary_build" $? 0

$B/dictionnary_lookup data/dico.lex BONJOUR
verif "lookup BONJOUR" $? 0
$B/dictionnary_lookup data/dico.lex BONJ
verif "lookup BONJ" $? 1
$B/dictionnary_lookup data/dico.lex BONJOURX
verif "lookup BONJOURX" $? 2

n=$($B/grid_build data/frequences.txt 4 4 | wc -w)
verif "grid_build 4x4" $n 16
g1=$($B/grid_build data/frequences.txt 5 5)
g2=$($B/grid_build data/frequences.txt 5 5)
[ "$g1" != "$g2" ]
verif "grid_build deux grilles differentes" $? 0

verif "grid_path OUI" "$($B/grid_path OUI 4 4 $G)" "10 5 2"
$B/grid_path TOIT 4 4 $G
verif "grid_path TOIT" $? 1

res=$($B/solve data/dico.lex 3 4 4 $G)
for m in OUI VIE VIRE; do
    echo " $res " | grep -q " $m "
    verif "solve contient $m" $? 0
done

verif "score OUI VIE" "$($B/score OUI VIE)" 2
verif "score doublon" "$($B/score OUI OUI VIE)" 2
verif "score_multi" "$($B/score_multi OUI VIE VIRE / OUI TOIT / VIE)" "1 1 0"

[ -f lib/libmoteur.a ]
verif "bibliotheque libmoteur.a" $? 0

$B/dictionnary_lookup inexistant.lex A
verif "fichier introuvable" $? 255
$B/grid_path OUI 4 4 A B
verif "arguments incorrects" $? 254

echo "$ok OK, $ko KO"
