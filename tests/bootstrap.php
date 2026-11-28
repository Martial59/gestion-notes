<?php
declare(strict_types=1);

// Chargé par PHPUnit avant les tests : rend disponibles les classes de src/ et de tests/Support/.
require __DIR__ . '/../src/bootstrap.php';

spl_autoload_register(static function (string $classe): void {
    $prefixe = 'Tests\\';
    if (strncmp($classe, $prefixe, strlen($prefixe)) !== 0) {
        return;
    }
    $fichier = __DIR__ . '/' . str_replace('\\', '/', substr($classe, strlen($prefixe))) . '.php';
    if (is_file($fichier)) {
        require $fichier;
    }
});
