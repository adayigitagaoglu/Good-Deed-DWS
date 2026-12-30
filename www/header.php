<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Good Deed — Volunteering Platform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,500&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
    <header class="navbar">
        <div class="container nav-content">
            <a href="index.php" class="brand">Good Deed</a>
            <nav class="nav-links" aria-label="Main navigation">
                <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Tasks</a>
                <a href="projects.php" class="<?= $currentPage === 'projects.php' ? 'active' : '' ?>">Projects</a>
                <a href="organizations.php" class="<?= $currentPage === 'organizations.php' ? 'active' : '' ?>">Organizations</a>
            </nav>
            <div class="nav-auth">
                <?php if ($user): ?>
                    <span class="user-pill">
                        <?= e($user['name']) ?>
                        <span class="role-tag <?= $user['role'] === 'admin' ? 'admin' : '' ?>">
                            <?= e($user['role']) ?>
                        </span>
                    </span>
                    <a href="logout.php" class="nav-btn">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="nav-btn <?= $currentPage === 'login.php' ? 'active' : '' ?>">Login</a>
                    <a href="register.php" class="nav-btn primary <?= $currentPage === 'register.php' ? 'active' : '' ?>">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <main class="container">