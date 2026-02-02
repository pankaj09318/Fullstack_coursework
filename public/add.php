<?php
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

$genres = getGenres();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title       = trim($_POST['title']);
    $year        = trim($_POST['year']);
    $rating      = trim($_POST['rating']);
    $genre_id    = trim($_POST['genre_id']);
    $description = trim($_POST['description']);

    $imageName = null;

    if ($title === '') {
        $errors[] = "Title is required.";
    }

    // IMAGE HANDLING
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
        }
    }

    if (empty($errors)) {
        $sql = "INSERT INTO movies (title, year, rating, genre_id, description, image)
                VALUES (:title, :year, :rating, :genre_id, :description, :image)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':title'       => $title,
            ':year'        => $year,
            ':rating'      => $rating,
            ':genre_id'    => $genre_id,
            ':description' => $description,
            ':image'       => $imageName
        ]);

        $success = true;
        
        // Redirect after 2 seconds
        header("refresh:2;url=index.php");
    }
}
?>

<div class="page-header">
    <h2 class="page-title">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
        </svg>
        Add New Movie
    </h2>
    <p class="page-subtitle">Fill in the details below to add a new movie to your collection</p>
</div>

<?php if ($success): ?>
    <div class="alert alert-success fade-in">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
        <div>
            <strong>Success!</strong> Movie added successfully. Redirecting to movie list...
        </div>
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error fade-in">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="15" y1="9" x2="9" y2="15"></line>
            <line x1="9" y1="9" x2="15" y2="15"></line>
        </svg>
        <div>
            <strong>Error!</strong> Please fix the following issues:
            <ul class="error-list">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<div class="form-container">
    <form method="POST" enctype="multipart/form-data" class="movie-form">
        
        <div class="form-row">
            <div class="form-group">
                <label for="title">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                    </svg>
                    Movie Title <span class="required">*</span>
                </label>
                <input type="text" id="title" name="title" placeholder="Enter movie title" required 
                       value="<?= isset($_POST['title']) ? e($_POST['title']) : '' ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="year">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    Release Year <span class="required">*</span>
                </label>
                <input type="number" id="year" name="year" placeholder="2024" min="1900" max="2100" required
                       value="<?= isset($_POST['year']) ? e($_POST['year']) : '' ?>">
            </div>

            <div class="form-group">
                <label for="rating">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                    </svg>
                    Rating <span class="required">*</span>
                </label>
                <input type="number" id="rating" name="rating" placeholder="7.5" step="0.1" min="0" max="10" required
                       value="<?= isset($_POST['rating']) ? e($_POST['rating']) : '' ?>">
            </div>

            <div class="form-group">
                <label for="genre_id">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                    </svg>
                    Genre <span class="required">*</span>
                </label>
                <select id="genre_id" name="genre_id" required>
                    <option value="">-- Select Genre --</option>
                    <?php foreach ($genres as $genre): ?>
                        <option value="<?= $genre['id'] ?>" 
                                <?= (isset($_POST['genre_id']) && $_POST['genre_id'] == $genre['id']) ? 'selected' : '' ?>>
                            <?= e($genre['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="description">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="17" y1="10" x2="3" y2="10"></line>
                    <line x1="21" y1="6" x2="3" y2="6"></line>
                    <line x1="21" y1="14" x2="3" y2="14"></line>
                    <line x1="17" y1="18" x2="3" y2="18"></line>
                </svg>
                Description
            </label>
            <textarea id="description" name="description" rows="5" 
                      placeholder="Enter a brief description of the movie..."><?= isset($_POST['description']) ? e($_POST['description']) : '' ?></textarea>
        </div>

        <div class="form-group">
            <label for="image">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                    <polyline points="21 15 16 10 5 21"></polyline>
                </svg>
                Movie Poster
            </label>
            <div class="file-input-wrapper">
                <input type="file" id="image" name="image" accept="image/*" class="file-input">
                <div class="file-input-display">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="17 8 12 3 7 8"></polyline>
                        <line x1="12" y1="3" x2="12" y2="15"></line>
                    </svg>
                    <span class="file-text">Click to upload or drag and drop</span>
                    <span class="file-subtext">JPG or PNG (Max 2MB)</span>
                </div>
                <div class="image-preview" id="imagePreview"></div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                    <polyline points="17 21 17 13 7 13 7 21"></polyline>
                    <polyline points="7 3 7 8 15 8"></polyline>
                </svg>
                Add Movie
            </button>
            <a href="index.php" class="btn btn-secondary">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                Cancel
            </a>
        </div>
    </form>
</div>


<script>
// Image preview
document.getElementById('image').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('imagePreview');
    const fileText = document.querySelector('.file-text');
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
            preview.style.display = 'block';
            fileText.textContent = file.name;
        };
        reader.readAsDataURL(file);
    }
});
</script>

<?php
require_once '../includes/footer.php';
?>