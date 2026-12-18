<?php

namespace App;

use RuntimeException;

// appelle les executables du moteur C (module L1) avec exec()
// securite : chemins fixes, chaque argument passe par escapeshellarg,
// et on ne donne jamais au shell un texte tape par un joueur
class Moteur
{
    private string $dossier;

    public function __construct()
    {
        $this->dossier = rtrim(Config::get('MOTEUR_DIR', __DIR__ . '/../moteur'), '/');
    }

    // grid_build frequences.txt L C -> ["G", "A", "QU", ...]
    public function tirerGrille(int $lignes, int $colonnes): array
    {
        $sortie = $this->lancer('grid_build', [$this->dossier . '/data/frequences.txt', $lignes, $colonnes]);
        $cases = preg_split('/\s+/', trim($sortie), -1, PREG_SPLIT_NO_EMPTY);
        if (count($cases) !== $lignes * $colonnes) {
            throw new RuntimeException('grid_build a renvoyé une grille incorrecte');
        }
        return $cases;
    }

    // solve dico.lex 3 L C cases... -> tous les mots de la grille
    public function solutions(int $lignes, int $colonnes, array $cases): array
    {
        $sortie = $this->lancer('solve', array_merge([$this->dossier . '/data/dico.lex', 3, $lignes, $colonnes], $cases));
        return preg_split('/\s+/', trim($sortie), -1, PREG_SPLIT_NO_EMPTY);
    }

    private function lancer(string $programme, array $arguments): string
    {
        $commande = escapeshellarg($this->dossier . '/bin/' . $programme);
        foreach ($arguments as $argument) {
            $commande .= ' ' . escapeshellarg((string) $argument);
        }
        exec($commande . ' 2>/dev/null', $lignes, $code);
        if ($code !== 0) {
            throw new RuntimeException("$programme a échoué (code $code)");
        }
        return implode(' ', $lignes);
    }
}
