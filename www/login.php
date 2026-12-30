<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

seedDemoAccounts($pdo);

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id_volunteer, name, surname, email, password_hash, role
             FROM volunteer
             WHERE email = :email'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && $user['password_hash'] !== '' && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'      => (int) $user['id_volunteer'],
                'name'    => $user['name'],
                'surname' => $user['surname'],
                'email'   => $user['email'],
                'role'    => $user['role'],
            ];

            header('Location: index.php?logged_in=1');
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

include __DIR__ . '/header.php';
?>

<section class="auth-wrapper">
    <div class="card">
        <h2>Sign In</h2>
        <p class="auth-subtitle">Welcome back to Good Deed.</p>

        <?php if (isset($_GET['registered'])): ?>
            <div class="alert success">Account created! You can now sign in.</div>
        <?php endif; ?>

        <?php if (isset($_GET['auth_required'])): ?>
            <div class="alert error">Please sign in to access that action.</div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" class="form">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <button type="submit" class="btn">Sign In</button>
        </form>

        <div class="demo-box">
            <strong>Demo Accounts (RBAC)</strong>
            <p>Admin: <code>admin@gooddeed.si</code> / <code>Admin123!</code></p>
            <p>Volunteer: <code>ana.kovac@student.um.si</code> / <code>Volunteer123!</code></p>
        </div>

        <p class="auth-footer">
            New to Good Deed? <a href="register.php">Create a volunteer account</a>.
        </p>
    </div>
</section>

    </main>
    <footer class="footer">
        <p>Good Deed — Dynamic Web Solutions Project</p>
    </footer>
</body>
</html>