<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\DoublonException;
use App\ValidationException;

$service = service();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $service->creerEtudiant(post('nom'), post('matricule'));
        flash('succes', 'Étudiant ajouté.');
    } catch (ValidationException | DoublonException $e) {
        flash('erreur', $e->getMessage());
        $_SESSION['old'] = ['nom' => post('nom'), 'matricule' => post('matricule')];
    }
    rediriger('index.php');
}

$old = anciennes_valeurs();
$etudiants = $service->listerEtudiants();
$titrePage = 'Étudiants';
require __DIR__ . '/../templates/header.php';
?>
<section class="carte">
  <h2>Ajouter un étudiant</h2>
  <form method="post" action="index.php" data-cy="form-etudiant" novalidate>
    <label for="nom">Nom</label>
    <input id="nom" name="nom" type="text" value="<?= h($old['nom'] ?? '') ?>" placeholder="Ex. Awa Ngono">
    <label for="matricule">Matricule</label>
    <input id="matricule" name="matricule" type="text" value="<?= h($old['matricule'] ?? '') ?>" placeholder="Ex. IN2025">
    <button type="submit" data-cy="btn-ajouter-etudiant">Ajouter</button>
  </form>
</section>

<section class="carte">
  <h2>Étudiants (<?= count($etudiants) ?>)</h2>
<?php if ($etudiants === []): ?>
  <p data-cy="aucun-etudiant">Aucun étudiant enregistré.</p>
<?php else: ?>
  <table data-cy="liste-etudiants">
    <thead><tr><th>Matricule</th><th>Nom</th><th>Notes</th><th></th></tr></thead>
    <tbody>
<?php foreach ($etudiants as $e): ?>
      <tr data-cy="ligne-etudiant">
        <td><?= h($e['matricule']) ?></td>
        <td><?= h($e['nom']) ?></td>
        <td><?= h($e['nb_notes']) ?></td>
        <td><a href="etudiant.php?id=<?= h($e['id']) ?>" data-cy="lien-fiche">Ouvrir la fiche</a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
