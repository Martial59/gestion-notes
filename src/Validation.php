<?php
declare(strict_types=1);

namespace App;

/**
 * Règles de validation RG-02 à RG-06. Logique pure : aucune base de données.
 * Chaque méthode renvoie la valeur normalisée ou lève une ValidationException.
 */
final class Validation
{
    public static function nom(string $brut): string
    {
        $nom = trim($brut);
        if ($nom === '') {
            throw new ValidationException('Le nom est obligatoire.');
        }
        $longueur = mb_strlen($nom);
        if ($longueur < 2 || $longueur > 50) {
            throw new ValidationException('Le nom doit contenir entre 2 et 50 caractères.');
        }
        if (!preg_match("/^\\p{L}[\\p{L} '\\-]*$/u", $nom)) {
            throw new ValidationException(
                'Le nom ne peut contenir que des lettres, espaces, tirets et apostrophes.'
            );
        }
        return $nom;
    }

    public static function matricule(string $brut): string
    {
        $matricule = strtoupper(trim($brut));
        if ($matricule === '') {
            throw new ValidationException('Le matricule est obligatoire.');
        }
        if (!preg_match('/^[A-Z]{2}[0-9]{4}$/', $matricule)) {
            throw new ValidationException(
                'Le matricule doit contenir 2 lettres suivies de 4 chiffres (ex. IN2025).'
            );
        }
        return $matricule;
    }

    public static function matiere(string $brut): string
    {
        $matiere = trim($brut);
        if ($matiere === '') {
            throw new ValidationException('La matière est obligatoire.');
        }
        $longueur = mb_strlen($matiere);
        if ($longueur < 2 || $longueur > 50) {
            throw new ValidationException('La matière doit contenir entre 2 et 50 caractères.');
        }
        return $matiere;
    }

    public static function note(string $brut): float
    {
        $valeur = self::nombre($brut, 'La note');
        if ($valeur < 0 || $valeur > 20) {
            throw new ValidationException('La note doit être comprise entre 0 et 20.');
        }
        return $valeur;
    }

    public static function coefficient(string $brut): float
    {
        $valeur = self::nombre($brut, 'Le coefficient');
        if ($valeur <= 0 || $valeur > 10) {
            throw new ValidationException(
                'Le coefficient doit être supérieur à 0 et inférieur ou égal à 10.'
            );
        }
        return $valeur;
    }

    /** Convertit « 14,5 » ou « 14.5 » en float ; refuse tout le reste. */
    private static function nombre(string $brut, string $libelle): float
    {
        $texte = trim($brut);
        if ($texte === '') {
            throw new ValidationException($libelle . ' est obligatoire.');
        }
        if (!preg_match('/^-?[0-9]+([.,][0-9]+)?$/', $texte)) {
            throw new ValidationException($libelle . ' doit être un nombre.');
        }
        return (float) str_replace(',', '.', $texte);
    }
}
