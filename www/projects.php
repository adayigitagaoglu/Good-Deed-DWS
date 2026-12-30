<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdmin();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $deleteId = (int) ($_POST['id_project'] ?? 0);
        if ($deleteId > 0) {
            $stmt = $pdo->prepare('DELETE FROM project WHERE id_project = :id');
            $stmt->execute([':id' => $deleteId]);
            header('Location: projects.php?deleted=1');
            exit;
        }
    } elseif ($action === 'add' || $action === 'update') {
        $idProject = (int) ($_POST['id_project'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $fkOrganization = (int) ($_POST['fk_organization'] ?? 0);

        if ($description === '' || $fkOrganization <= 0) {
            $error = 'Please select an organization and enter a project description.';
        } elseif ($action === 'add') {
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
        } elseif ($action === 'update' && $idProject > 0) {
            $stmt = $pdo->prepare(
                'UPDATE project
                 SET description = :description,
                     fk_organization = :fk_organization
                 WHERE id_project = :id_project'
            );
            $stmt->execute([
                ':description'     => $description,
                ':fk_organization' => $fkOrganization,
                ':id_project'      => $idProject,
            ]);

            header('Location: projects.php?updated=1');
            exit;
        }
    }
}

$editProject = null;
if (isAdmin() && isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    if ($editId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM project WHERE id_project = :id');
        $stmt->execute([':id' => $editId]);
        $editProject = $stmt->fetch() ?: null;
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
    <p>Active volunteering campaigns organized by registered community groups.</p>
</section>

<?php if (isset($_GET['added'])): ?>
    <div class="alert success">New project added successfully!</div>
<?php elseif (isset($_GET['updated'])): ?>
    <div class="alert success">Project updated successfully!</div>
<?php elseif (isset($_GET['deleted'])): ?>
    <div class="alert success">Project deleted successfully.</div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert error"><?= e($error) ?></div>
<?php endif; ?>

<?php if (!isAdmin()): ?>
    <div class="info-banner">
        Only organizers (admins) can add, edit, or delete projects.
    </div>
<?php endif; ?>

<div class="grid-layout <?= isAdmin() ? '' : 'single-col' ?>">
    <?php if (isAdmin()): ?>
        <section class="card">
            <h2><?= $editProject ? 'Edit Project #' . (int) $editProject['id_project'] : 'Add New Project' ?></h2>
            <form method="post" action="projects.php" class="form">
                <input type="hidden" name="action" value="<?= $editProject ? 'update' : 'add' ?>">
                <?php if ($editProject): ?>
                    <input type="hidden" name="id_project" value="<?= (int) $editProject['id_project'] ?>">
                <?php endif; ?>

                <label for="fk_organization">Organization</label>
                <select id="fk_organization" name="fk_organization" required>
                    <option value="">-- Select an organization --</option>
                    <?php foreach ($organizations as $org): ?>
                        <?php $selected = $editProject && (int) $editProject['fk_organization'] === (int) $org['id_organization']; ?>
                        <option value="<?= (int) $org['id_organization'] ?>" <?= $selected ? 'selected' : '' ?>>
                            <?= e($org['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="description">Project Title / Description</label>
                <input type="text" id="description" name="description" maxlength="150" placeholder="e.g., Drava River Cleanup 2027" value="<?= e((string) ($editProject['description'] ?? '')) ?>" required>

                <div class="form-actions">
                    <button type="submit" class="btn"><?= $editProject ? 'Save Changes' : 'Create Project' ?></button>
                    <?php if ($editProject): ?>
                        <a href="projects.php" class="btn-cancel">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <section class="card">
        <h2>Active Projects (<?= count($projects) ?>)</h2>
        <?php if (empty($projects)): ?>
            <p class="empty-state">No projects found yet.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Organization</th>
                        <th>Project Description</th>
                        <?php if (isAdmin()): ?>
                            <th>Action</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $project): ?>
                        <tr>
                            <td><?= (int) $project['id_project'] ?></td>
                            <td><span class="badge"><?= e($project['org_name']) ?></span></td>
                            <td><strong><?= e($project['description']) ?></strong></td>
                            <?php if (isAdmin()): ?>
                                <td>
                                    <div class="action-group">
                                        <a href="projects.php?edit=<?= (int) $project['id_project'] ?>" class="btn-edit">Edit</a>
                                        <form method="post" action="projects.php" class="inline-form" onsubmit="return confirm('Deleting this project will also delete its tasks. Are you sure?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_project" value="<?= (int) $project['id_project'] ?>">
                                            <button type="submit" class="btn-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            <?php endif; ?>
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