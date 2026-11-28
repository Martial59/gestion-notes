<?php
declare(strict_types=1);

// Usage : php bin\verifier-service.php
// Contrôle du service métier avec la VRAIE base PostgreSQL, mais uniquement la base de TEST
// (gestion_notes_test) : elle est vidée avant et après. Vos vraies données ne sont jamais touchées.
require __DIR__ . '/../src/bootstrap.php';

use App\Database;
use App\DoublonException;
use App\GestionNotes;
use App\NotFoundException;
use App\ValidationException;

$total = 0;
$echecs = 0;

function controle(string $description, bool $ok, string $detail = ''): void
{
    global $total, $echecs;
    $total++;
    echo ($ok ? '[OK]     ' : '[ECHEC]  ') . $description . PHP_EOL;
    if (!$ok) {
        $echecs++;
        echo '         obtenu : ' . $detail . PHP_EOL;
    }
}

/** Exécute $f et renvoie l'exception lancée (ou null si tout s'est bien passé). */
function lance(callable $f): ?Throwable
{
    try {
        $f();
        return null;
    } catch (Throwable $e) {
        return $e;
    }
}

function decrit(?Throwable $e): string
{
    return $e === null ? 'aucune erreur' : get_class($e) . ' : ' . $e->getMessage();
}

// ---------- connexion à la base de TEST ----------
$config = require __DIR__ . '/../config/config.php';
$config['dbname'] = 'gestion_notes_test';
echo "Base utilisee : {$config['dbname']} ({$config['host']}:{$config['port']})" . PHP_EOL;
try {
    $pdo = Database::connect($config);
    $existantes = $pdo->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public'")
        ->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('etudiants', $existantes, true) || !in_array('notes', $existantes, true)) {
        echo "ECHEC : tables absentes dans gestion_notes_test. Executez schema.sql dans cette base." . PHP_EOL;
        exit(1);
    }
} catch (PDOException $e) {
    echo 'ECHEC de connexion : ' . $e->getMessage() . PHP_EOL;
    exit(1);
}
$pdo->exec('TRUNCATE etudiants RESTART IDENTITY CASCADE');
$service = new GestionNotes($pdo);

// ---------- EX-01 : créer un étudiant ----------
echo "--- Creation d'etudiants (EX-01, EX-02) ---" . PHP_EOL;
$id = $service->creerEtudiant('Awa Ngono', 'in2025');
controle('creation valide : identifiant renvoye', $id > 0, (string) $id);
$liste = $service->listerEtudiants();
controle('la liste contient 1 etudiant', count($liste) === 1, (string) count($liste));
controle('matricule normalise en majuscules', ($liste[0]['matricule'] ?? '') === 'IN2025', $liste[0]['matricule'] ?? '');
controle('nouvel etudiant : 0 note', ($liste[0]['nb_notes'] ?? -1) === 0, (string) ($liste[0]['nb_notes'] ?? '?'));

$e = lance(fn () => $service->creerEtudiant('Autre Nom', 'IN2025'));
controle('matricule en doublon refuse', $e instanceof DoublonException && $e->getMessage() === 'Ce matricule existe déjà.', decrit($e));
$e = lance(fn () => $service->creerEtudiant('Autre Nom', 'in2025'));
controle('doublon detecte meme en minuscules', $e instanceof DoublonException, decrit($e));
$e = lance(fn () => $service->creerEtudiant('', 'IN2026'));
controle('nom vide refuse', $e instanceof ValidationException, decrit($e));
$e = lance(fn () => $service->creerEtudiant('Brice', 'I2026'));
controle('matricule mal forme refuse', $e instanceof ValidationException, decrit($e));
controle('les refus ne creent rien en base', count($service->listerEtudiants()) === 1, (string) count($service->listerEtudiants()));

// ---------- EX-04 / EX-06 : notes, moyenne, mention ----------
echo "--- Notes, moyenne et mention (EX-04, EX-06) ---" . PHP_EOL;
$n1 = $service->ajouterNote($id, 'Algorithmique', '14', '2');
$n2 = $service->ajouterNote($id, 'Bases de données', '15', '1');
controle('2 notes ajoutees (identifiants renvoyes)', $n1 > 0 && $n2 > $n1, "$n1, $n2");
$fiche = $service->ficheEtudiant($id);
controle('fiche : 2 notes', count($fiche['notes']) === 2, (string) count($fiche['notes']));
controle('moyenne ponderee = 14.33', $fiche['moyenne'] === 14.33, var_export($fiche['moyenne'], true));
controle('mention = Bien', $fiche['mention'] === 'Bien', var_export($fiche['mention'], true));
controle('matiere accentuee relue sans alteration', ($fiche['notes'][1]['matiere'] ?? '') === 'Bases de données', $fiche['notes'][1]['matiere'] ?? '');

echo "--- Notes refusees (EX-05) ---" . PHP_EOL;
$e = lance(fn () => $service->ajouterNote($id, 'Maths', '20,01', '1'));
controle('note 20,01 refusee', $e instanceof ValidationException && $e->getMessage() === 'La note doit être comprise entre 0 et 20.', decrit($e));
$e = lance(fn () => $service->ajouterNote($id, 'Maths', '10', '0'));
controle('coefficient 0 refuse', $e instanceof ValidationException, decrit($e));
$e = lance(fn () => $service->ajouterNote($id, 'Maths', 'abc', '1'));
controle('note non numerique refusee', $e instanceof ValidationException, decrit($e));
controle('les refus ne creent aucune note', count($service->ficheEtudiant($id)['notes']) === 2, '');

// ---------- EX-08 : inexistants ----------
echo "--- Cas d'inexistence (EX-08) ---" . PHP_EOL;
$e = lance(fn () => $service->ficheEtudiant(99999));
controle('fiche inexistante', $e instanceof NotFoundException && $e->getMessage() === 'Étudiant introuvable.', decrit($e));
$e = lance(fn () => $service->ajouterNote(99999, 'Maths', '10', '1'));
controle('note pour un etudiant inexistant', $e instanceof NotFoundException, decrit($e));
$e = lance(fn () => $service->supprimerNote($id, 99999));
controle('suppression d une note inexistante', $e instanceof NotFoundException && $e->getMessage() === 'Note introuvable.', decrit($e));

// ---------- EX-07 : suppression et recalcul ----------
echo "--- Suppression d'une note (EX-07) ---" . PHP_EOL;
$service->supprimerNote($id, $fiche['notes'][0]['id']);
$apres = $service->ficheEtudiant($id);
controle('1 note restante', count($apres['notes']) === 1, (string) count($apres['notes']));
controle('moyenne recalculee = 15.0', $apres['moyenne'] === 15.0, var_export($apres['moyenne'], true));
$service->supprimerNote($id, $apres['notes'][0]['id']);
$vide = $service->ficheEtudiant($id);
controle('plus de note : pas de moyenne', $vide['moyenne'] === null && $vide['mention'] === null, var_export($vide['moyenne'], true));

// ---------- EX-03 : tri ----------
echo "--- Liste triee (EX-03) ---" . PHP_EOL;
$service->creerEtudiant('brice Tchoumi', 'IN2026');
$service->creerEtudiant('Carine Fotso', 'IN2027');
$noms = array_column($service->listerEtudiants(), 'nom');
controle('tri alphabetique sans tenir compte de la casse', $noms === ['Awa Ngono', 'brice Tchoumi', 'Carine Fotso'], implode(' | ', $noms));

// ---------- ENF-01 : sécurité ----------
echo "--- Securite (ENF-01) ---" . PHP_EOL;
$e = lance(fn () => $service->creerEtudiant("Robert'); DROP TABLE etudiants;--", 'IN9999'));
controle('injection SQL dans le nom : refusee par la validation', $e instanceof ValidationException, decrit($e));
$piege = "x');DROP TABLE notes;--";
$service->ajouterNote($id, $piege, '10', '1');
$relue = $service->ficheEtudiant($id)['notes'][0]['matiere'] ?? '';
controle('injection SQL dans la matiere : stockee comme simple texte', $relue === $piege, $relue);
$tables = $pdo->query("SELECT count(*) FROM pg_tables WHERE schemaname='public' AND tablename IN ('etudiants','notes')")->fetchColumn();
controle('les deux tables existent toujours', (int) $tables === 2, (string) $tables);

// ---------- ENF-02 : la base se protège elle-même ----------
echo "--- Contraintes de la base (ENF-02), en contournant le service ---" . PHP_EOL;
$note = $pdo->prepare('INSERT INTO notes (etudiant_id, matiere, valeur, coefficient) VALUES (?, ?, ?, ?)');
$e = lance(fn () => $note->execute([$id, 'Maths', 25, 1]));
controle('note 25 refusee par la base', $e instanceof PDOException && $e->getCode() === '23514', decrit($e));
$e = lance(fn () => $note->execute([$id, 'Maths', 10, 0]));
controle('coefficient 0 refuse par la base', $e instanceof PDOException && $e->getCode() === '23514', decrit($e));
$e = lance(fn () => $note->execute([99999, 'Maths', 10, 1]));
controle('note sans etudiant refusee (cle etrangere)', $e instanceof PDOException && $e->getCode() === '23503', decrit($e));
$etu = $pdo->prepare('INSERT INTO etudiants (matricule, nom) VALUES (?, ?)');
$e = lance(fn () => $etu->execute(['IN2025', 'Doublon']));
controle('doublon refuse par la base (unicite)', $e instanceof PDOException && $e->getCode() === '23505', decrit($e));
$e = lance(fn () => $etu->execute(['X1', 'Mal Forme']));
controle('matricule mal forme refuse par la base', $e instanceof PDOException && $e->getCode() === '23514', decrit($e));

$pdo->prepare('DELETE FROM etudiants WHERE id = ?')->execute([$id]);
$reste = $pdo->prepare('SELECT count(*) FROM notes WHERE etudiant_id = ?');
$reste->execute([$id]);
controle('supprimer un etudiant supprime ses notes (cascade)', (int) $reste->fetchColumn() === 0, '');

$pdo->exec('TRUNCATE etudiants RESTART IDENTITY CASCADE');
echo PHP_EOL . 'Resultat : ' . ($total - $echecs) . "/$total controles reussis." . PHP_EOL;
exit($echecs === 0 ? 0 : 1);
