<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool {
    return currentUser() !== null;
}

function isAdmin(): bool {
    return (currentUser()['role'] ?? '') === 'admin';
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: login.php?auth_required=1');
        exit;
    }
}

function requireAdmin(): void {
    if (!isLoggedIn()) {
        header('Location: login.php?auth_required=1');
        exit;
    }
    if (!isAdmin()) {
        http_response_code(403);
        exit('403 Forbidden — Admin access is required for this action.');
    }
}

function seedDemoAccounts(PDO $pdo): void {
    $hasAdmin = (int) $pdo->query(
        "SELECT COUNT(*) FROM volunteer WHERE role = 'admin' OR email = 'admin@gooddeed.si'"
    )->fetchColumn();

    if ($hasAdmin === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO volunteer (name, surname, email, password_hash, role, trust_score)
             VALUES (:name, :surname, :email, :hash, :role, :score)'
        );
        $stmt->execute([
            ':name'    => 'Admin',
            ':surname' => 'Organizer',
            ':email'   => 'admin@gooddeed.si',
            ':hash'    => password_hash('Admin123!', PASSWORD_DEFAULT),
            ':role'    => 'admin',
            ':score'   => 5.00,
        ]);
    }

    $stmt = $pdo->prepare(
        "SELECT id_volunteer, password_hash FROM volunteer WHERE email = 'ana.kovac@student.um.si'"
    );
    $stmt->execute();
    $ana = $stmt->fetch();

    if ($ana && $ana['password_hash'] === '') {
        $upd = $pdo->prepare('UPDATE volunteer SET password_hash = :hash WHERE id_volunteer = :id');
        $upd->execute([
            ':hash' => password_hash('Volunteer123!', PASSWORD_DEFAULT),
            ':id'   => $ana['id_volunteer'],
        ]);
    }
}