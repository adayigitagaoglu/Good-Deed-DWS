<?php
require_once __DIR__ . '/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $deleteId = (int) ($_POST['id_task'] ?? 0);
        if ($deleteId > 0) {
            $stmt = $pdo->prepare('DELETE FROM task WHERE id_task = :id');
            $stmt->execute([':id' => $deleteId]);
            header('Location: index.php?deleted=1');
            exit;
        }
    } elseif ($action === 'add') {
        $description = trim($_POST['description'] ?? '');
        $taskDate = str_replace('T', ' ', trim($_POST['task_date'] ?? ''));
        $fkProject = (int) ($_POST['fk_project'] ?? 0);

        if ($description === '' || $taskDate === '' || $fkProject <= 0) {
            $error = 'Please fill in all fields.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO task (description, task_date, fk_project)
                 VALUES (:description, :task_date, :fk_project)'
            );
            $stmt->execute([
                ':description' => $description,
                ':task_date'   => $taskDate,
                ':fk_project'  => $fkProject,
            ]);

            header('Location: index.php?added=1');
            exit;
        }
    }
}

$projects = $pdo->query(
    'SELECT p.id_project, p.description, o.name AS org_name
     FROM project p
     INNER JOIN organization o ON p.fk_organization = o.id_organization
     ORDER BY o.name ASC, p.description ASC'
)->fetchAll();

$tasks = $pdo->query(
    'SELECT t.id_task, t.description AS task_desc, t.task_date,
            p.description AS project_desc, o.name AS org_name
     FROM task t
     INNER JOIN project p ON t.fk_project = p.id_project
     INNER JOIN organization o ON p.fk_organization = o.id_organization
     ORDER BY t.task_date ASC'
)->fetchAll();

include __DIR__ . '/header.php';
?>

<section class="hero">
    <h1>Tasks</h1>
    <p>Browse active community needs or publish a new volunteering task.</p>
</section>

<?php if (isset($_GET['added'])): ?>
    <div class="alert success">New task added successfully!</div>
<?php endif; ?>

<?php if (isset($_GET['deleted'])): ?>
    <div class="alert success">Task deleted successfully.</div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert error"><?= e($error) ?></div>
<?php endif; ?>

<div class="grid-layout">
    <section class="card">
        <h2>Add New Task</h2>
        <form method="post" action="index.php" class="form">
            <input type="hidden" name="action" value="add">

            <label for="fk_project">Project</label>
            <select id="fk_project" name="fk_project" required>
                <option value="">-- Select a project --</option>
                <?php foreach ($projects as $project): ?>
                    <option value="<?= (int) $project['id_project'] ?>">
                        <?= e($project['org_name']) ?> — <?= e($project['description']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="description">Task Description</label>
            <textarea id="description" name="description" rows="3" placeholder="Help pack food boxes" required></textarea>

            <label for="task_date">Date &amp; Time</label>
            <input type="datetime-local" id="task_date" name="task_date" required>

            <button type="submit" class="btn">Publish Task</button>
        </form>
    </section>

    <section class="card">
        <h2>Available Tasks (<?= count($tasks) ?>)</h2>
        <?php if (empty($tasks)): ?>
            <p class="empty-state">No tasks found yet. You can add the first one using the form.</p>
        <?php else: ?>
            <div class="task-list">
                <?php foreach ($tasks as $task): ?>
                    <article class="task-item">
                        <div class="task-meta">
                            <span class="badge"><?= e($task['org_name']) ?></span>
                            <span class="date"><?= e($task['task_date']) ?></span>
                        </div>
                        <h3><?= e($task['project_desc']) ?></h3>
                        <p><?= e($task['task_desc']) ?></p>
                        <div class="task-footer">
                            <form method="post" action="index.php" class="inline-form" onsubmit="return confirm('Are you sure you want to delete this task?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id_task" value="<?= (int) $task['id_task'] ?>">
                                <button type="submit" class="btn-danger">Delete</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

    </main>
    <footer class="footer">
        <p>Good Deed — Dynamic Web Solutions Project</p>
    </footer>
</body>
</html>