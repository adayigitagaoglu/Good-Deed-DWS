<?php
require_once __DIR__ . '/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $deleteId = (int) ($_POST['id_organization'] ?? 0);
        if ($deleteId > 0) {
            $stmt = $pdo->prepare('DELETE FROM organization WHERE id_organization = :id');
            $stmt->execute([':id' => $deleteId]);
            header('Location: organizations.php?deleted=1');
            exit;
        }
    } elseif ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $contactEmail = trim($_POST['contact_email'] ?? '');

        if ($name === '' || !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid organization name and email address.';
        } else {
            try {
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
<?php endif; ?>

<?php if (isset($_GET['deleted'])): ?>
    <div class="alert success">Organization deleted successfully.</div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert error"><?= e($error) ?></div>
<?php endif; ?>

<div class="grid-layout">
    <section class="card">
        <h2>Register Organization</h2>
        <form method="post" action="organizations.php" class="form">
            <input type="hidden" name="action" value="add">

            <label for="name">Organization Name</label>
            <input type="text" id="name" name="name" maxlength="100" placeholder="Maribor Student Volunteers" required>

            <label for="contact_email">Contact Email</label>
            <input type="email" id="contact_email" name="contact_email" maxlength="100" placeholder="info@example.org" required>

            <button type="submit" class="btn">Add Organization</button>
        </form>
    </section>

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
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($organizations as $org): ?>
                        <tr>
                            <td><?= (int) $org['id_organization'] ?></td>
                            <td><strong><?= e($org['name']) ?></strong></td>
                            <td><?= e($org['contact_email']) ?></td>
                            <td>
                                <form method="post" action="organizations.php" class="inline-form" onsubmit="return confirm('Deleting this organization will also delete all its projects and tasks. Are you sure?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id_organization" value="<?= (int) $org['id_organization'] ?>">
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