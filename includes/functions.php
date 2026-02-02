<?php
require_once __DIR__ . '/../config/db.php';

function e($string)
{
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}


function getGenres()
{
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM genres ORDER BY name");
    return $stmt->fetchAll();
}


function getMovies()
{
    global $pdo;
    $sql = "SELECT movies.*, genres.name AS genre_name
            FROM movies
            JOIN genres ON movies.genre_id = genres.id
            ORDER BY movies.title";

    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}


function searchMovies($year = null, $genre = null, $rating = null)
{
    global $pdo;

    $sql = "SELECT movies.*, genres.name AS genre_name
            FROM movies
            JOIN genres ON movies.genre_id = genres.id
            WHERE 1=1";

    $params = [];

    if (!empty($year)) {
        $sql .= " AND movies.year = :year";
        $params[':year'] = $year;
    }

    if (!empty($genre)) {
        $sql .= " AND genres.id = :genre";
        $params[':genre'] = $genre;
    }

    if (!empty($rating)) {
        $sql .= " AND movies.rating >= :rating";
        $params[':rating'] = $rating;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}
