<?php
// $host = "localhost";
// $dbname = "movie_db";
// $username = "root";
// $password = "";

$host = 'localhost';
$username = 'np03cs4a240246';
$password = 'iXPaSudPKR';
$dbname = 'np03cs4a240246';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=UTF8",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
