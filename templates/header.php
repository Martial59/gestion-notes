<?php /** @var string $titrePage */ $flash = flash_lire(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($titrePage ?? 'Gestion des notes') ?> - Gestion des notes</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
  <h1><a href="index.php">Gestion des notes</a></h1>
  <p>Notes, moyennes pondérées et mentions des étudiants</p>
</header>
<main>
<?php if ($flash): ?>
  <p class="message <?= $flash['type'] === 'succes' ? 'succes' : 'erreur' ?>"
     role="status" data-cy="message-<?= $flash['type'] === 'succes' ? 'succes' : 'erreur' ?>"><?= h($flash['message']) ?></p>
<?php endif; ?>
