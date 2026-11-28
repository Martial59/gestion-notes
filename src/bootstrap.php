<?php
declare(strict_types=1);

// Chargement automatique des classes du namespace App\ depuis le dossier src/
spl_autoload_register(static function (string $classe): void {
    $prefixe = 'App\\';
    if (strncmp($classe, $prefixe, strlen($prefixe)) !== 0) {
        return;
    }
    $fichier = __DIR__ . '/' . str_replace('\\', '/', substr($classe, strlen($prefixe))) . '.php';
    if (is_file($fichier)) {
        require $fichier;
    }
});

require_once __DIR__ . '/helpers.php';
