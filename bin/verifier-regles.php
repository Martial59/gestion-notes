<?php
declare(strict_types=1);

// Usage : php bin\verifier-regles.php
// Contrôle rapide des règles de gestion (RG-02 à RG-08), sans base de données.
require __DIR__ . '/../src/bootstrap.php';

use App\Calcul;
use App\Validation;
use App\ValidationException;

$total = 0;
$echecs = 0;

function ok_valeur(string $description, callable $f, mixed $attendu): void
{
    global $total, $echecs;
    $total++;
    try {
        $obtenu = $f();
        $bon = $obtenu === $attendu;
    } catch (Throwable $e) {
        $obtenu = 'ERREUR : ' . $e->getMessage();
        $bon = false;
    }
    echo ($bon ? '[OK]     ' : '[ECHEC]  ') . $description . PHP_EOL;
    if (!$bon) {
        $echecs++;
        echo '         attendu : ' . var_export($attendu, true) . PHP_EOL;
        echo '         obtenu  : ' . var_export($obtenu, true) . PHP_EOL;
    }
}

function ok_erreur(string $description, callable $f, string $messageAttendu): void
{
    global $total, $echecs;
    $total++;
    try {
        $f();
        $obtenu = 'aucune erreur';
        $bon = false;
    } catch (ValidationException $e) {
        $obtenu = $e->getMessage();
        $bon = $obtenu === $messageAttendu;
    }
    echo ($bon ? '[OK]     ' : '[ECHEC]  ') . $description . PHP_EOL;
    if (!$bon) {
        $echecs++;
        echo '         attendu : ' . $messageAttendu . PHP_EOL;
        echo '         obtenu  : ' . $obtenu . PHP_EOL;
    }
}

echo "--- Nom (RG-02) ---" . PHP_EOL;
ok_valeur('espaces autour supprimes', fn () => Validation::nom('  Awa Ngono  '), 'Awa Ngono');
ok_valeur('tiret et apostrophe acceptes', fn () => Validation::nom("Jean-Marie O'Neil"), "Jean-Marie O'Neil");
ok_valeur('accent accepte', fn () => Validation::nom('Éric'), 'Éric');
ok_valeur('2 caracteres acceptes (limite basse)', fn () => Validation::nom('Li'), 'Li');
ok_valeur('50 caracteres acceptes (limite haute)', fn () => Validation::nom(str_repeat('a', 50)), str_repeat('a', 50));
ok_erreur('nom vide', fn () => Validation::nom(''), 'Le nom est obligatoire.');
ok_erreur('nom avec espaces seulement', fn () => Validation::nom('   '), 'Le nom est obligatoire.');
ok_erreur('1 caractere (sous la limite)', fn () => Validation::nom('A'), 'Le nom doit contenir entre 2 et 50 caractères.');
ok_erreur('51 caracteres (au-dessus de la limite)', fn () => Validation::nom(str_repeat('a', 51)), 'Le nom doit contenir entre 2 et 50 caractères.');
ok_erreur('chiffres interdits', fn () => Validation::nom('Awa123'), 'Le nom ne peut contenir que des lettres, espaces, tirets et apostrophes.');

echo "--- Matricule (RG-03) ---" . PHP_EOL;
ok_valeur('minuscules normalisees en majuscules', fn () => Validation::matricule('in2025'), 'IN2025');
ok_valeur('espaces supprimes', fn () => Validation::matricule(' in2025 '), 'IN2025');
$fmt = 'Le matricule doit contenir 2 lettres suivies de 4 chiffres (ex. IN2025).';
ok_erreur('matricule vide', fn () => Validation::matricule(''), 'Le matricule est obligatoire.');
ok_erreur('trop court (I2025)', fn () => Validation::matricule('I2025'), $fmt);
ok_erreur('trop long (IN20255)', fn () => Validation::matricule('IN20255'), $fmt);
ok_erreur('lettre a la place d un chiffre (IN202A)', fn () => Validation::matricule('IN202A'), $fmt);
ok_erreur('chiffres avant les lettres (2025IN)', fn () => Validation::matricule('2025IN'), $fmt);

echo "--- Matiere (RG-06) ---" . PHP_EOL;
ok_valeur('matiere valide', fn () => Validation::matiere(' Algorithmique '), 'Algorithmique');
ok_erreur('matiere vide', fn () => Validation::matiere(''), 'La matière est obligatoire.');
ok_erreur('1 caractere', fn () => Validation::matiere('A'), 'La matière doit contenir entre 2 et 50 caractères.');
ok_erreur('51 caracteres', fn () => Validation::matiere(str_repeat('a', 51)), 'La matière doit contenir entre 2 et 50 caractères.');

echo "--- Note (RG-04) ---" . PHP_EOL;
ok_valeur('14 -> 14', fn () => Validation::note('14'), 14.0);
ok_valeur('virgule decimale : 14,5 -> 14.5', fn () => Validation::note('14,5'), 14.5);
ok_valeur('limite basse : 0', fn () => Validation::note('0'), 0.0);
ok_valeur('limite haute : 20', fn () => Validation::note('20'), 20.0);
$bornes = 'La note doit être comprise entre 0 et 20.';
ok_erreur('20,01 refuse', fn () => Validation::note('20,01'), $bornes);
ok_erreur('-0,01 refuse', fn () => Validation::note('-0,01'), $bornes);
ok_erreur('note vide', fn () => Validation::note(''), 'La note est obligatoire.');
ok_erreur('texte (abc)', fn () => Validation::note('abc'), 'La note doit être un nombre.');
ok_erreur('notation scientifique (1e1)', fn () => Validation::note('1e1'), 'La note doit être un nombre.');

echo "--- Coefficient (RG-05) ---" . PHP_EOL;
ok_valeur('0,01 accepte (juste au-dessus de 0)', fn () => Validation::coefficient('0,01'), 0.01);
ok_valeur('10 accepte (limite haute)', fn () => Validation::coefficient('10'), 10.0);
$cb = 'Le coefficient doit être supérieur à 0 et inférieur ou égal à 10.';
ok_erreur('0 refuse', fn () => Validation::coefficient('0'), $cb);
ok_erreur('10,01 refuse', fn () => Validation::coefficient('10,01'), $cb);
ok_erreur('negatif refuse', fn () => Validation::coefficient('-1'), $cb);
ok_erreur('coefficient vide', fn () => Validation::coefficient(''), 'Le coefficient est obligatoire.');
ok_erreur('texte (x)', fn () => Validation::coefficient('x'), 'Le coefficient doit être un nombre.');

echo "--- Moyenne ponderee (RG-07) ---" . PHP_EOL;
ok_valeur('aucune note -> pas de moyenne', fn () => Calcul::moyennePonderee([]), null);
ok_valeur('14 (coef 2) et 15 (coef 1) -> 14.33', fn () => Calcul::moyennePonderee([
    ['valeur' => 14, 'coefficient' => 2], ['valeur' => 15, 'coefficient' => 1],
]), 14.33);
ok_valeur('une seule note -> cette note', fn () => Calcul::moyennePonderee([['valeur' => 12.5, 'coefficient' => 3]]), 12.5);
ok_valeur('10 (coef 1) et 14 (coef 3) -> 13', fn () => Calcul::moyennePonderee([
    ['valeur' => 10, 'coefficient' => 1], ['valeur' => 14, 'coefficient' => 3],
]), 13.0);

echo "--- Mentions (RG-08) ---" . PHP_EOL;
foreach ([[0, 'Ajourné'], [9.99, 'Ajourné'], [10, 'Passable'], [11.99, 'Passable'], [12, 'Assez bien'],
          [13.99, 'Assez bien'], [14, 'Bien'], [15.99, 'Bien'], [16, 'Très bien'], [20, 'Très bien']] as [$m, $mention]) {
    ok_valeur("moyenne $m -> " . iconv('UTF-8', 'ASCII//TRANSLIT', $mention), fn () => Calcul::mention((float) $m), $mention);
}

echo PHP_EOL . 'Resultat : ' . ($total - $echecs) . "/$total controles reussis." . PHP_EOL;
exit($echecs === 0 ? 0 : 1);
