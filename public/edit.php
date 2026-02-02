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

// Fetch movie
$stmt = $pdo->prepare("SELECT * FROM movies WHERE id = :id");
$stmt->execute([':id' => $id]);
$movie = $stmt->fetch();

if (!$movie) {
    echo "<p>Movie not found!</p>";
    require_once '../includes/footer.php';
    exit;
}

$genres = getGenres();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title']);
    $year        = trim($_POST['year']);
    $rating      = trim($_POST['rating']);
    $genre_id    = trim($_POST['genre_id']);
    $description = trim($_POST['description']);

    $imageName = $movie['image']; // keep current image

    // ✅ IMAGE HANDLING
    if (!empty($_FILES['image']['name'])) {

        $file = $_FILES['image'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];

        if (!in_array($file['type'], $allowedTypes)) {
            $errors[] = "Only JPG and PNG images are allowed.";
        }

        if ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = "Image must be less than 2MB.";
        }

        if (empty($errors)) {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $imageName = uniqid('movie_') . '.' . $ext;

            move_uploaded_file(
                $file['tmp_name'],
                __DIR__ . '/uploads/' . $imageName
            );

            // Optional: delete old image
            if (!empty($movie['image']) && file_exists(__DIR__ . '/uploads/' . $movie['image'])) {
                unlink(__DIR__ . '/uploads/' . $movie['image']);
            }
        }
    }

    // ✅ UPDATE DATABASE
    if (empty($errors)) {
        $sql = "UPDATE movies 
                SET title = :title, year = :year, rating = :rating, genre_id = :genre_id, description = :description, image = :image
                WHERE id = :id";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':title'       => $title,
            ':year'        => $year,
            ':rating'      => $rating,
            ':genre_id'    => $genre_id,
            ':description' => $description,
            ':image'       => $imageName,
            ':id'          => $id
        ]);

        header("Location: index.php");
        exit;
    }
}
?>

<h2>Edit Movie</h2>

<?php if (!empty($errors)): ?>
    <ul style="color:red;">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
    <label>Title:</label>
    <input type="text" name="title" value="<?= e($movie['title']) ?>" required>

    <label>Year:</label>
    <input type="number" name="year" value="<?= e($movie['year']) ?>" required>

    <label>Rating:</label>
    <input type="number" step="0.1" name="rating" value="<?= e($movie['rating']) ?>" required>

    <label>Current Image:</label><br>
    <?php if (!empty($movie['image'])): ?>
        <img src="uploads/<?= e($movie['image']) ?>" width="100"><br><br>
    <?php else: ?>
        No image uploaded<br><br>
    <?php endif; ?>

    <label>Change Image:</label>
    <input type="file" name="image" accept="image/*">

    <label>Genre:</label>
    <select name="genre_id" required>
        <?php foreach ($genres as $genre): ?>
            <option value="<?= $genre['id'] ?>" <?= $movie['genre_id'] == $genre['id'] ? 'selected' : '' ?>>
                <?= e($genre['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Description:</label>
    <textarea name="description"><?= e($movie['description']) ?></textarea>

    <button type="submit">Update Movie</button>
</form>

<?php
require_once '../includes/footer.php';
?>
