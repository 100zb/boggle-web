<?php

namespace App\Model;

use PDOException;

class Erreur
{
    // texte d'un RAISE EXCEPTION de nos fonctions SQL, sans le "SQLSTATE[P0001]: ... ERROR:"
    // (ce sont nos propres messages, ils ne revelent rien de la structure de la base)
    public static function message(PDOException $e): string
    {
        $texte = $e->errorInfo[2] ?? $e->getMessage();
        if (preg_match('/ERROR:\s+(.*)/', $texte, $m)) {
            $texte = $m[1];
        }
        return strtok($texte, "\n");
    }
}
