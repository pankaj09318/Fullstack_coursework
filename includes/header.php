<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Movie Database</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<header>
    <h1><a href="index.php">🎬 Movie Database</a></h1>
    <nav>
        <a href="index.php">Home</a>
        <a href="search.php">Search</a>

        <?php if (isset($_SESSION['user_id'])): ?>

            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="add.php">Add Movie</a>
            <?php endif; ?>

            <a href="logout.php">Logout</a>

        <?php else: ?>
            <a href="login.php">Login</a>
        <?php endif; ?>
    </nav>
</header>

<?php if (isset($_SESSION['user_id'])): ?>
<!-- Netflix-style Welcome Banner -->
<div class="welcome-banner">
    <div class="welcome-content">
        <h2 class="greeting">
            <?php 
            $hour = date('H');
            if ($hour < 12) {
                echo "Good Morning";
            } elseif ($hour < 18) {
                echo "Good Afternoon";
            } else {
                echo "Good Evening";
            }
            ?>
        </h2>
        <h1 class="user-name">Welcome, <?= e($_SESSION['role']) ?></h1>
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <p class="welcome-subtitle">You have full control of the movie collection</p>
        <?php else: ?>
            <p class="welcome-subtitle">Enjoy unlimited movies anytime, anywhere</p>
        <?php endif; ?>
    </div>
    <div class="welcome-bg-overlay"></div>
</div>
<?php endif; ?>

<main>
