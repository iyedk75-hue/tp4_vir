<?php
require_once __DIR__ . '/../vendor/autoload.php';

use App\Database;

session_start();

// Connexion a la base de donnees
try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
} catch (Exception $e) {
    die("Erreur de connexion a la base de donnees : " . $e->getMessage());
}

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $taskTitle = trim($_POST['task'] ?? '');
        if ($taskTitle !== '') {
            $taskTitle = substr($taskTitle, 0, 255);
            $stmt = $pdo->prepare("INSERT INTO tasks (title, created_at) VALUES (?, CURRENT_TIMESTAMP)");
            $stmt->execute([$taskTitle]);
        }
    } elseif ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
            $stmt->execute([$id]);
        }
    } elseif ($action === 'toggle') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $stmt = $pdo->prepare("UPDATE tasks SET completed = NOT completed WHERE id = ?");
            $stmt->execute([$id]);
        }
    }

    header('Location: /');
    exit;
}

// Recuperer toutes les taches
$stmt = $pdo->query("SELECT * FROM tasks ORDER BY created_at DESC");
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculer les statistiques
$totalTasks = count($tasks);
$completedTasks = count(array_filter($tasks, fn($t) => (bool) $t['completed']));
$pendingTasks = $totalTasks - $completedTasks;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionnaire de Taches - MySQL</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Gestionnaire de Taches</h1>
        <p class="subtitle">Powered by MySQL Database</p>

        <form method="POST" class="add-form">
            <input type="hidden" name="action" value="add">
            <input type="text" name="task" placeholder="Nouvelle tache..." required>
            <button type="submit">Ajouter</button>
        </form>

        <div class="tasks-list">
            <?php if (empty($tasks)): ?>
                <p class="empty">Aucune tache. Ajoutez-en une !</p>
            <?php else: ?>
                <?php foreach ($tasks as $task): ?>
                    <div class="task-item <?= $task['completed'] ? 'completed' : '' ?>">
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= $task['id'] ?>">
                            <button type="submit" class="toggle-btn">
                                <?= $task['completed'] ? 'x' : 'o' ?>
                            </button>
                        </form>

                        <span class="task-text"><?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?></span>
                        <small class="task-date"><?= date('d/m/Y H:i', strtotime($task['created_at'])) ?></small>

                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $task['id'] ?>">
                            <button type="submit" class="delete-btn">Supprimer</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="stats">
            <p>Total: <?= $totalTasks ?> |
               Completees: <?= $completedTasks ?> |
               En cours: <?= $pendingTasks ?>
            </p>
        </div>
    </div>
</body>
</html>
