<?php
declare(strict_types=1);

namespace App;

/** Moyenne pondérée (RG-07) et mention (RG-08). Logique pure. */
final class Calcul
{
    /**
     * @param array<int, array{valeur: float|int, coefficient: float|int}> $notes
     * @return float|null null s'il n'y a aucune note
     */
    public static function moyennePonderee(array $notes): ?float
    {
        if ($notes === []) {
            return null;
        }
        $somme = 0.0;
        $coefficients = 0.0;
        foreach ($notes as $note) {
            $somme += $note['valeur'] * $note['coefficient'];
            $coefficients += $note['coefficient'];
        }
        return round($somme / $coefficients, 2);
    }

    public static function mention(float $moyenne): string
    {
        if ($moyenne < 10) {
            return 'Ajourné';
        }
        if ($moyenne < 12) {
            return 'Passable';
        }
        if ($moyenne < 14) {
            return 'Assez bien';
        }
        if ($moyenne < 16) {
            return 'Bien';
        }
        return 'Très bien';
    }
}
