<?php
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = $_GET['id'];

/* 1️⃣ Get image filename */
$stmt = $pdo->prepare("SELECT image FROM movies WHERE id = :id");
$stmt->execute([':id' => $id]);
$movie = $stmt->fetch();

/* 2️⃣ Delete image file if exists */
if ($movie && !empty($movie['image'])) {
    $imagePath = __DIR__ . '/uploads/' . $movie['image'];
    if (file_exists($imagePath)) {
        unlink($imagePath);
    }
}

/* 3️⃣ Delete movie record */
$stmt = $pdo->prepare("DELETE FROM movies WHERE id = :id");
$stmt->execute([':id' => $id]);

header("Location: index.php");
exit;
