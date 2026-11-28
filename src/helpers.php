<?php
declare(strict_types=1);

use App\Database;
use App\GestionNotes;

/** Échappe une donnée avant affichage HTML (ENF-01 : protection XSS). */
function h(string|int|float|null $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Lit un champ de formulaire sous forme de chaîne (ignore les tableaux injectés). */
function post(string $cle): string
{
    $v = $_POST[$cle] ?? '';
    return is_string($v) ? $v : '';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_lire(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Valeurs saisies à réafficher après une erreur de formulaire. */
function anciennes_valeurs(): array
{
    $v = $_SESSION['old'] ?? [];
    unset($_SESSION['old']);
    return $v;
}

function rediriger(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function page_erreur(int $code, string $titre, string $message): void
{
    http_response_code($code);
    $titrePage = $titre;
    require __DIR__ . '/../templates/header.php';
    echo '<section class="carte" data-cy="page-erreur"><h2>' . h($titre) . '</h2><p>'
        . h($message) . '</p><p><a href="index.php">Retour à la liste</a></p></section>';
    require __DIR__ . '/../templates/footer.php';
    exit;
}

/** Service métier connecté à la base ; page d'erreur 500 si la base est inaccessible (ENF-04). */
function service(): GestionNotes
{
    static $service = null;
    if ($service === null) {
        try {
            $service = new GestionNotes(Database::connect());
        } catch (PDOException $e) {
            error_log('Connexion base impossible : ' . $e->getMessage());
            page_erreur(500, 'Service indisponible', 'La base de données est inaccessible. Réessayez plus tard.');
        }
    }
    return $service;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
