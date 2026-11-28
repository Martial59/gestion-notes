<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\NotFoundException;
use App\ValidationException;

$service = service();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) {
    page_erreur(404, 'Introuvable', 'Étudiant introuvable.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (post('action') === 'ajouter_note') {
            $service->ajouterNote($id, post('matiere'), post('valeur'), post('coefficient'));
            flash('succes', 'Note ajoutée.');
        } elseif (post('action') === 'supprimer_note') {
            $noteId = filter_var(post('note_id'), FILTER_VALIDATE_INT);
            $service->supprimerNote($id, $noteId === false ? 0 : $noteId);
            flash('succes', 'Note supprimée.');
        }
    } catch (ValidationException | NotFoundException $e) {
        flash('erreur', $e->getMessage());
        $_SESSION['old'] = [
            'matiere' => post('matiere'), 'valeur' => post('valeur'), 'coefficient' => post('coefficient'),
        ];
    }
    rediriger('etudiant.php?id=' . $id);
}

try {
    $fiche = $service->ficheEtudiant($id);
} catch (NotFoundException $e) {
    page_erreur(404, 'Introuvable', $e->getMessage());
}

$old = anciennes_valeurs();
$titrePage = $fiche['etudiant']['nom'];
require __DIR__ . '/../templates/header.php';
?>
<p><a href="index.php">&larr; Retour à la liste</a></p>
<section class="carte">
  <h2 data-cy="nom-etudiant"><?= h($fiche['etudiant']['nom']) ?></h2>
  <p>Matricule : <strong data-cy="matricule"><?= h($fiche['etudiant']['matricule']) ?></strong></p>
<?php if ($fiche['moyenne'] === null): ?>
  <p data-cy="aucune-note">Aucune note enregistrée</p>
<?php else: ?>
  <div class="resultat">
    <p>Moyenne : <strong data-cy="moyenne"><?= h(number_format($fiche['moyenne'], 2, ',', '')) ?></strong> / 20</p>
    <p>Mention : <strong data-cy="mention"><?= h($fiche['mention']) ?></strong></p>
  </div>
<?php endif; ?>
</section>

<section class="carte">
  <h2>Notes</h2>
<?php if ($fiche['notes'] !== []): ?>
  <table data-cy="liste-notes">
    <thead><tr><th>Matière</th><th>Note</th><th>Coef.</th><th></th></tr></thead>
    <tbody>
<?php foreach ($fiche['notes'] as $n): ?>
      <tr data-cy="ligne-note">
        <td><?= h($n['matiere']) ?></td>
        <td><?= h(number_format($n['valeur'], 2, ',', '')) ?></td>
        <td><?= h(number_format($n['coefficient'], 2, ',', '')) ?></td>
        <td>
          <form method="post" action="etudiant.php?id=<?= h($id) ?>">
            <input type="hidden" name="action" value="supprimer_note">
            <input type="hidden" name="note_id" value="<?= h($n['id']) ?>">
            <button type="submit" class="secondaire" data-cy="btn-supprimer-note">Supprimer</button>
          </form>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</section>

<section class="carte">
  <h2>Ajouter une note</h2>
  <form method="post" action="etudiant.php?id=<?= h($id) ?>" data-cy="form-note" novalidate>
    <input type="hidden" name="action" value="ajouter_note">
    <label for="matiere">Matière</label>
    <input id="matiere" name="matiere" type="text" value="<?= h($old['matiere'] ?? '') ?>" placeholder="Ex. Algorithmique">
    <label for="valeur">Note (sur 20)</label>
    <input id="valeur" name="valeur" type="text" inputmode="decimal" value="<?= h($old['valeur'] ?? '') ?>" placeholder="Ex. 14,5">
    <label for="coefficient">Coefficient</label>
    <input id="coefficient" name="coefficient" type="text" inputmode="decimal" value="<?= h($old['coefficient'] ?? '1') ?>">
    <button type="submit" data-cy="btn-ajouter-note">Ajouter la note</button>
  </form>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
