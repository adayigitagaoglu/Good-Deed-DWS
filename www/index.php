<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$error = '';

// 1. EKLEME, GÜNCELLEME VE SİLME (SADECE ADMIN)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdmin();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $deleteId = (int) ($_POST['id_task'] ?? 0);
        if ($deleteId > 0) {
            $stmt = $pdo->prepare('DELETE FROM task WHERE id_task = :id');
            $stmt->execute([':id' => $deleteId]);
            header('Location: index.php?deleted=1');
            exit;
        }
    } elseif ($action === 'add' || $action === 'update') {
        $idTask = (int) ($_POST['id_task'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $taskDate = str_replace('T', ' ', trim($_POST['task_date'] ?? ''));
        $fkProject = (int) ($_POST['fk_project'] ?? 0);
        $locationName = trim($_POST['location_name'] ?? '');
        $latRaw = trim($_POST['latitude'] ?? '');
        $lngRaw = trim($_POST['longitude'] ?? '');
        $maxVolunteers = max(1, (int) ($_POST['max_volunteers'] ?? 3));

        $latitude = ($latRaw !== '' && is_numeric($latRaw)) ? (float) $latRaw : null;
        $longitude = ($lngRaw !== '' && is_numeric($lngRaw)) ? (float) $lngRaw : null;
        $locationVal = $locationName !== '' ? $locationName : null;

        if ($description === '' || $taskDate === '' || $fkProject <= 0) {
            $error = 'Please fill in project, description, and date/time.';
        } elseif ($action === 'add') {
            $stmt = $pdo->prepare(
                'INSERT INTO task (description, task_date, fk_project, location_name, latitude, longitude, max_volunteers)
                 VALUES (:description, :task_date, :fk_project, :location_name, :latitude, :longitude, :max_volunteers)'
            );
            $stmt->execute([
                ':description'    => $description,
                ':task_date'      => $taskDate,
                ':fk_project'     => $fkProject,
                ':location_name'  => $locationVal,
                ':latitude'       => $latitude,
                ':longitude'      => $longitude,
                ':max_volunteers' => $maxVolunteers,
            ]);

            header('Location: index.php?added=1');
            exit;
        } elseif ($action === 'update' && $idTask > 0) {
            $stmt = $pdo->prepare(
                'UPDATE task
                 SET description = :description,
                     task_date = :task_date,
                     fk_project = :fk_project,
                     location_name = :location_name,
                     latitude = :latitude,
                     longitude = :longitude,
                     max_volunteers = :max_volunteers
                 WHERE id_task = :id_task'
            );
            $stmt->execute([
                ':description'    => $description,
                ':task_date'      => $taskDate,
                ':fk_project'     => $fkProject,
                ':location_name'  => $locationVal,
                ':latitude'       => $latitude,
                ':longitude'      => $longitude,
                ':max_volunteers' => $maxVolunteers,
                ':id_task'        => $idTask,
            ]);

            header('Location: index.php?updated=1');
            exit;
        }
    }
}

// 2. DÜZENLEME MODU (?edit=ID) — SADECE ADMIN
$editTask = null;
if (isAdmin() && isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    if ($editId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM task WHERE id_task = :id');
        $stmt->execute([':id' => $editId]);
        $editTask = $stmt->fetch() ?: null;
    }
}

// 3. DROPDOWN İÇİN PROJELERİ ÇEK
$projects = $pdo->query(
    'SELECT p.id_project, p.description, o.name AS org_name
     FROM project p
     INNER JOIN organization o ON p.fk_organization = o.id_organization
     ORDER BY o.name ASC, p.description ASC'
)->fetchAll();

// 4. GÖREVLERİ ÇEK
$tasks = $pdo->query(
    'SELECT t.id_task, t.description AS task_desc, t.task_date,
            t.location_name, t.max_volunteers,
            p.description AS project_desc, o.name AS org_name
     FROM task t
     INNER JOIN project p ON t.fk_project = p.id_project
     INNER JOIN organization o ON p.fk_organization = o.id_organization
     ORDER BY t.task_date ASC'
)->fetchAll();

include __DIR__ . '/header.php';
?>

<section class="hero">
    <h1>Volunteer Tasks</h1>
    <p>Browse active community needs, sign up to help, or manage tasks as an organizer.</p>
</section>

<?php if (isset($_GET['added'])): ?>
    <div class="alert success">New task added successfully!</div>
<?php elseif (isset($_GET['updated'])): ?>
    <div class="alert success">Task updated successfully!</div>
<?php elseif (isset($_GET['deleted'])): ?>
    <div class="alert success">Task deleted successfully.</div>
<?php elseif (isset($_GET['logged_in'])): ?>
    <div class="alert success">Welcome back! You are now signed in.</div>
<?php elseif (isset($_GET['logged_out'])): ?>
    <div class="alert success">You have been signed out.</div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert error"><?= e($error) ?></div>
<?php endif; ?>

<?php if (!isAdmin()): ?>
    <div class="info-banner">
        <?php if (isLoggedIn()): ?>
            Signed in as <strong>Volunteer</strong> — browse active tasks below. Only organizers (admins) can create, edit, or delete tasks.
        <?php else: ?>
            Browsing as <strong>Visitor</strong> — <a href="login.php">Sign in</a> as an Admin to manage tasks, or <a href="register.php">Register</a> as a Volunteer.
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="grid-layout <?= isAdmin() ? '' : 'single-col' ?>">
    <?php if (isAdmin()): ?>
        <section class="card">
            <h2><?= $editTask ? 'Edit Task #' . (int) $editTask['id_task'] : 'Add New Task' ?></h2>
            <form method="post" action="index.php" class="form">
                <input type="hidden" name="action" value="<?= $editTask ? 'update' : 'add' ?>">
                <?php if ($editTask): ?>
                    <input type="hidden" name="id_task" value="<?= (int) $editTask['id_task'] ?>">
                <?php endif; ?>

                <label for="fk_project">Project</label>
                <select id="fk_project" name="fk_project" required>
                    <option value="">-- Select a project --</option>
                    <?php foreach ($projects as $project): ?>
                        <?php $selected = $editTask && (int) $editTask['fk_project'] === (int) $project['id_project']; ?>
                        <option value="<?= (int) $project['id_project'] ?>" <?= $selected ? 'selected' : '' ?>>
                            <?= e($project['org_name']) ?> — <?= e($project['description']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="description">Task Description</label>
                <textarea id="description" name="description" rows="3" placeholder="e.g., Help pack food boxes at Glavni trg..." required><?= e((string) ($editTask['description'] ?? '')) ?></textarea>

                <label for="task_date">Date &amp; Time</label>
                <?php $dateValue = $editTask ? date('Y-m-d\TH:i', strtotime($editTask['task_date'])) : ''; ?>
                <input type="datetime-local" id="task_date" name="task_date" value="<?= e($dateValue) ?>" required>

                <label for="location_name">Location (Optional)</label>
                <input type="text" id="location_name" name="location_name" maxlength="120" placeholder="e.g., Glavni trg, Maribor" value="<?= e((string) ($editTask['location_name'] ?? '')) ?>">

                <div class="form-row">
                    <div>
                        <label for="latitude">Latitude</label>
                        <input type="number" step="0.000001" id="latitude" name="latitude" placeholder="46.5576" value="<?= e((string) ($editTask['latitude'] ?? '')) ?>">
                    </div>
                    <div>
                        <label for="longitude">Longitude</label>
                        <input type="number" step="0.000001" id="longitude" name="longitude" placeholder="15.6456" value="<?= e((string) ($editTask['longitude'] ?? '')) ?>">
                    </div>
                </div>

                <label for="max_volunteers">Max Volunteers</label>
                <input type="number" id="max_volunteers" name="max_volunteers" min="1" max="100" value="<?= (int) ($editTask['max_volunteers'] ?? 3) ?>" required>

                <div class="form-actions">
                    <button type="submit" class="btn"><?= $editTask ? 'Save Changes' : 'Publish Task' ?></button>
                    <?php if ($editTask): ?>
                        <a href="index.php" class="btn-cancel">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <section class="card">
        <h2>Available Tasks (<?= count($tasks) ?>)</h2>
        <?php if (empty($tasks)): ?>
            <p class="empty-state">No tasks found yet.</p>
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

                        <div class="task-info-row">
                            <?php if (!empty($task['location_name'])): ?>
                                <span class="meta-chip">Location: <?= e($task['location_name']) ?></span>
                            <?php endif; ?>
                            <span class="meta-chip">Spots: <?= (int) $task['max_volunteers'] ?></span>
                        </div>

                        <?php if (isAdmin()): ?>
                            <div class="task-footer">
                                <div class="action-group">
                                    <a href="index.php?edit=<?= (int) $task['id_task'] ?>" class="btn-edit">Edit</a>
                                    <form method="post" action="index.php" class="inline-form" onsubmit="return confirm('Are you sure you want to delete this task?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id_task" value="<?= (int) $task['id_task'] ?>">
                                        <button type="submit" class="btn-danger">Delete</button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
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