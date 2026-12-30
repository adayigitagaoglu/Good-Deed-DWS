<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$name = '';
$surname = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $surname = trim($_POST['surname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($name === '' || $surname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid first name, last name, and email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO volunteer (name, surname, email, password_hash, role)
                 VALUES (:name, :surname, :email, :password_hash, :role)'
            );
            $stmt->execute([
                ':name'          => $name,
                ':surname'       => $surname,
                ':email'         => $email,
                ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ':role'          => 'volunteer',
            ]);

            header('Location: login.php?registered=1');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'An account with this email already exists.';
            } else {
                error_log($e->getMessage());
                $error = 'Could not create your account. Please try again.';
            }
        }
    }
}

include __DIR__ . '/header.php';
?>

<section class="auth-wrapper">
    <div class="card">
        <h2>Join Good Deed</h2>
        <p class="auth-subtitle">Create a volunteer account to sign up for tasks and leave feedback.</p>

        <?php if ($error !== ''): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="register.php" class="form">
            <label for="name">First Name</label>
            <input type="text" id="name" name="name" maxlength="50" value="<?= e($name) ?>" required>

            <label for="surname">Last Name</label>
            <input type="text" id="surname" name="surname" maxlength="50" value="<?= e($surname) ?>" required>

            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" maxlength="100" value="<?= e($email) ?>" required>

            <label for="password">Password (min. 6 characters)</label>
            <input type="password" id="password" name="password" minlength="6" required>

            <label for="password_confirm">Confirm Password</label>
            <input type="password" id="password_confirm" name="password_confirm" minlength="6" required>

            <button type="submit" class="btn">Create Account</button>
        </form>

        <p class="auth-footer">
            Already have an account? <a href="login.php">Sign in here</a>.
        </p>
    </div>
</section>

    </main>
    <footer class="footer">
        <p>Good Deed — Dynamic Web Solutions Project</p>
    </footer>
</body>
</html>