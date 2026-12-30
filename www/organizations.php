<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdmin();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $deleteId = (int) ($_POST['id_organization'] ?? 0);
        if ($deleteId > 0) {
            $stmt = $pdo->prepare('DELETE FROM organization WHERE id_organization = :id');
            $stmt->execute([':id' => $deleteId]);
            header('Location: organizations.php?deleted=1');
            exit;
        }
    } elseif ($action === 'add' || $action === 'update') {
        $idOrganization = (int) ($_POST['id_organization'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $contactEmail = trim($_POST['contact_email'] ?? '');

        if ($name === '' || !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid organization name and email address.';
        } else {
            try {
                if ($action === 'add') {
                    $stmt = $pdo->prepare(
                        'INSERT INTO organization (name, contact_email)
                         VALUES (:name, :contact_email)'
                    );
                    $stmt->execute([
                        ':name'          => $name,
                        ':contact_email' => $contactEmail,
                    ]);

                    header('Location: organizations.php?added=1');
                    exit;
                } elseif ($action === 'update' && $idOrganization > 0) {
                    $stmt = $pdo->prepare(
                        'UPDATE organization
                         SET name = :name,
                             contact_email = :contact_email
                         WHERE id_organization = :id_organization'
                    );
                    $stmt->execute([
                        ':name'            => $name,
                        ':contact_email'   => $contactEmail,
                        ':id_organization' => $idOrganization,
                    ]);

                    header('Location: organizations.php?updated=1');
                    exit;
                }
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $error = 'An organization with this email already exists.';
                } else {
                    error_log($e->getMessage());
                    $error = 'Could not save the organization. Please try again.';
                }
            }
        }
    }
}

$editOrg = null;
if (isAdmin() && isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    if ($editId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM organization WHERE id_organization = :id');
        $stmt->execute([':id' => $editId]);
        $editOrg = $stmt->fetch() ?: null;
    }
}

$organizations = $pdo->query(
    'SELECT id_organization, name, contact_email
     FROM organization
     ORDER BY id_organization DESC'
)->fetchAll();

include __DIR__ . '/header.php';
?>

<section class="hero">
    <h1>Organizations</h1>
    <p>Community groups and local charities currently active on Good Deed.</p>
</section>

<?php if (isset($_GET['added'])): ?>
    <div class="alert success">Organization added successfully!</div>
<?php elseif (isset($_GET['updated'])): ?>
    <div class="alert success">Organization updated successfully!</div>
<?php elseif (isset($_GET['deleted'])): ?>
    <div class="alert success">Organization deleted successfully.</div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert error"><?= e($error) ?></div>
<?php endif; ?>

<?php if (!isAdmin()): ?>
    <div class="info-banner">
        Only organizers (admins) can add, edit, or delete organizations.
    </div>
<?php endif; ?>

<div class="grid-layout <?= isAdmin() ? '' : 'single-col' ?>">
    <?php if (isAdmin()): ?>
        <section class="card">
            <h2><?= $editOrg ? 'Edit Organization #' . (int) $editOrg['id_organization'] : 'Register Organization' ?></h2>
            <form method="post" action="organizations.php" class="form">
                <input type="hidden" name="action" value="<?= $editOrg ? 'update' : 'add' ?>">
                <?php if ($editOrg): ?>
                    <input type="hidden" name="id_organization" value="<?= (int) $editOrg['id_organization'] ?>">
                <?php endif; ?>

                <label for="name">Organization Name</label>
                <input type="text" id="name" name="name" maxlength="100" placeholder="e.g., Maribor Youth Volunteers" value="<?= e((string) ($editOrg['name'] ?? '')) ?>" required>

                <label for="contact_email">Contact Email</label>
                <input type="email" id="contact_email" name="contact_email" maxlength="100" placeholder="info@example.org" value="<?= e((string) ($editOrg['contact_email'] ?? '')) ?>" required>

                <div class="form-actions">
                    <button type="submit" class="btn"><?= $editOrg ? 'Save Changes' : 'Add Organization' ?></button>
                    <?php if ($editOrg): ?>
                        <a href="organizations.php" class="btn-cancel">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <section class="card">
        <h2>Partner Organizations (<?= count($organizations) ?>)</h2>
        <?php if (empty($organizations)): ?>
            <p class="empty-state">No organizations registered yet.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Contact Email</th>
                        <?php if (isAdmin()): ?>
                            <th>Action</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($organizations as $org): ?>
                        <tr>
                            <td><?= (int) $org['id_organization'] ?></td>
                            <td><strong><?= e($org['name']) ?></strong></td>
                            <td><?= e($org['contact_email']) ?></td>
                            <?php if (isAdmin()): ?>
                                <td>
                                    <div class="action-group">
                                        <a href="organizations.php?edit=<?= (int) $org['id_organization'] ?>" class="btn-edit">Edit</a>
                                        <form method="post" action="organizations.php" class="inline-form" onsubmit="return confirm('Deleting this organization will also delete all its projects and tasks. Are you sure?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_organization" value="<?= (int) $org['id_organization'] ?>">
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