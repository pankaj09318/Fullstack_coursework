<?php
require_once '../includes/header.php';
require_once '../includes/functions.php';

// Fetch all movies
$movies = getMovies();
?>

<div class="hero-section">
    <h2>Explore Our Collection</h2>
    <p>Discover amazing movies from every genre</p>
</div>

<div class="movies-header">
    <h2 class="section-title">All Movies</h2>
    <div class="movies-count">
        <span><?= count($movies) ?> Movies Available</span>
    </div>
</div>

<?php if (empty($movies)): ?>
    <div class="empty-state">
        <svg width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <rect x="2" y="7" width="20" height="15" rx="2" ry="2"></rect>
            <polyline points="17 2 12 7 7 2"></polyline>
        </svg>
        <h3>No Movies Found</h3>
        <p>Start building your collection by adding some movies.</p>
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="add.php" class="btn btn-primary">Add Your First Movie</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    
    <!-- Card Grid View (Default) -->
    <div class="card-grid" id="cardView">
        <?php foreach ($movies as $movie): ?>
            <div class="movie-card fade-in">
                <div class="movie-poster">
                    <?php if (!empty($movie['image'])): ?>
                        <img src="uploads/<?= e($movie['image']) ?>" alt="<?= e($movie['title']) ?>">
                    <?php else: ?>
                        <div class="poster-placeholder">
                            <svg width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                <polyline points="21 15 16 10 5 21"></polyline>
                            </svg>
                        </div>
                    <?php endif; ?>
                    <div class="movie-overlay">
                        <div class="overlay-content">
                            <h3><?= e($movie['title']) ?></h3>
                            <div class="movie-meta">
                                <span class="year"><?= e($movie['year']) ?></span>
                                <span class="rating">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="#ffd700">
                                        <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                    </svg>
                                    <?= e($movie['rating']) ?>
                                </span>
                            </div>
                            <span class="genre-tag"><?= e($movie['genre_name']) ?></span>
                            <p class="movie-description"><?= e(substr($movie['description'], 0, 120)) ?>...</p>
                            
                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                <div class="card-actions">
                                    <a href="edit.php?id=<?= $movie['id'] ?>" class="btn-icon" title="Edit">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                        </svg>
                                    </a>
                                    <a href="delete.php?id=<?= $movie['id'] ?>" class="btn-icon btn-delete" 
                                       onclick="return confirm('Are you sure you want to delete &quot;<?= e($movie['title']) ?>&quot;?')" title="Delete">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        </svg>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Table View (Alternative) -->
    <div class="table-container" id="tableView" style="display: none;">
        <table>
            <thead>
                <tr>
                    <th>Poster</th>
                    <th>Title</th>
                    <th>Year</th>
                    <th>Genre</th>
                    <th>Rating</th>
                    <th>Description</th>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <th>Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($movies as $movie): ?>
                <tr>
                    <td>
                        <?php if (!empty($movie['image'])): ?>
                            <img src="uploads/<?= e($movie['image']) ?>" class="table-poster" alt="<?= e($movie['title']) ?>">
                        <?php else: ?>
                            <div class="table-poster-placeholder">
                                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                </svg>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= e($movie['title']) ?></strong></td>
                    <td><?= e($movie['year']) ?></td>
                    <td><span class="genre-badge"><?= e($movie['genre_name']) ?></span></td>
                    <td>
                        <span class="rating-badge">
                            ⭐ <?= e($movie['rating']) ?>
                        </span>
                    </td>
                    <td class="description-cell"><?= e(substr($movie['description'], 0, 100)) ?>...</td>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <td>
                            <div class="table-actions">
                                <a href="edit.php?id=<?= $movie['id'] ?>" class="btn-sm btn-edit">Edit</a>
                                <a href="delete.php?id=<?= $movie['id'] ?>" class="btn-sm btn-delete" 
                                   onclick="return confirm('Delete &quot;<?= e($movie['title']) ?>&quot;?')">Delete</a>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>



<script>
// Optional: View toggle functionality
function toggleView(view) {
    const cardView = document.getElementById('cardView');
    const tableView = document.getElementById('tableView');
    const cardBtn = document.getElementById('cardBtn');
    const tableBtn = document.getElementById('tableBtn');
    
    if (view === 'card') {
        cardView.style.display = 'grid';
        tableView.style.display = 'none';
        cardBtn.classList.add('active');
        tableBtn.classList.remove('active');
    } else {
        cardView.style.display = 'none';
        tableView.style.display = 'block';
        tableBtn.classList.add('active');
        cardBtn.classList.remove('active');
    }
}

// Add scroll animation
document.addEventListener('DOMContentLoaded', function() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    });

    document.querySelectorAll('.fade-in').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(el);
    });
});
</script>

<?php
require_once '../includes/footer.php';
?>