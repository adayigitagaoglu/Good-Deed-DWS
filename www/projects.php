<?php
require_once __DIR__ . '/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $deleteId = (int) ($_POST['id_project'] ?? 0);
        if ($deleteId > 0) {
            $stmt = $pdo->prepare('DELETE FROM project WHERE id_project = :id');
            $stmt->execute([':id' => $deleteId]);
            header('Location: projects.php?deleted=1');
            exit;
        }
    } elseif ($action === 'add') {
        $description = trim($_POST['description'] ?? '');
        $fkOrganization = (int) ($_POST['fk_organization'] ?? 0);

        if ($description === '' || $fkOrganization <= 0) {
            $error = 'Please select an organization and enter a project description.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO project (description, fk_organization)
                 VALUES (:description, :fk_organization)'
            );
            $stmt->execute([
                ':description'     => $description,
                ':fk_organization' => $fkOrganization,
            ]);

            header('Location: projects.php?added=1');
            exit;
        }
    }
}

$organizations = $pdo->query(
    'SELECT id_organization, name
     FROM organization
     ORDER BY name ASC'
)->fetchAll();

$projects = $pdo->query(
    'SELECT p.id_project, p.description, o.name AS org_name
     FROM project p
     INNER JOIN organization o ON p.fk_organization = o.id_organization
     ORDER BY p.id_project DESC'
)->fetchAll();

include __DIR__ . '/header.php';
?>

<section class="hero">
    <h1>Projects</h1>
    <p>Create new volunteering campaigns under registered organizations.</p>
</section>

<?php if (isset($_GET['added'])): ?>
    <div class="alert success">New project added successfully!</div>
<?php endif; ?>

<?php if (isset($_GET['deleted'])): ?>
    <div class="alert success">Project deleted successfully.</div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert error"><?= e($error) ?></div>
<?php endif; ?>

<div class="grid-layout">
    <section class="card">
        <h2>Add New Project</h2>
        <form method="post" action="projects.php" class="form">
            <input type="hidden" name="action" value="add">

            <label for="fk_organization">Organization</label>
            <select id="fk_organization" name="fk_organization" required>
                <option value="">-- Select an organization --</option>
                <?php foreach ($organizations as $org): ?>
                    <option value="<?= (int) $org['id_organization'] ?>">
                        <?= e($org['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="description">Project Title / Description</label>
            <input type="text" id="description" name="description" maxlength="150" placeholder="Drava River Cleanup" required>

            <button type="submit" class="btn">Create Project</button>
        </form>
    </section>

    <section class="card">
        <h2>Active Projects (<?= count($projects) ?>)</h2>
        <?php if (empty($projects)): ?>
            <p class="empty-state">No projects found yet. Create one using the form!</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Organization</th>
                        <th>Project Description</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $project): ?>
                        <tr>
                            <td><?= (int) $project['id_project'] ?></td>
                            <td><span class="badge"><?= e($project['org_name']) ?></span></td>
                            <td><strong><?= e($project['description']) ?></strong></td>
                            <td>
                                <form method="post" action="projects.php" class="inline-form" onsubmit="return confirm('Deleting this project will also delete its tasks. Are you sure?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id_project" value="<?= (int) $project['id_project'] ?>">
                                    <button type="submit" class="btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

    </main>
    <footer class="footer">
        <p>Good Deed — Dynamic Web Solutions Project</p>
    </footer>
</body>
</html>