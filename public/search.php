<?php
// Handle AJAX request BEFORE including any files
if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    // Start output buffering FIRST
    ob_start();
    
    // Suppress ALL error display
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(0);
    
    // Set custom error handler to catch everything
    set_error_handler(function($errno, $errstr, $errfile, $errline) {
        error_log("Search Error: [$errno] $errstr in $errfile on line $errline");
        return true; // Don't execute PHP internal error handler
    });
    
    try {
        // Include required files
        require_once __DIR__ . '/../config/db.php';
        require_once __DIR__ . '/../includes/functions.php';
        
        // Clear any output that was generated
        ob_clean();
        
        // Set JSON header
        header('Content-Type: application/json');
        
        // Verify database connection exists
        if (!isset($pdo) || !$pdo) {
            throw new Exception('Database connection not available');
        }
        
        // Get and sanitize search parameters
        $title = isset($_GET['title']) ? trim($_GET['title']) : '';
        $year = isset($_GET['year']) ? trim($_GET['year']) : '';
        $genre = isset($_GET['genre']) ? trim($_GET['genre']) : '';
        $rating = isset($_GET['rating']) ? trim($_GET['rating']) : '';
        
        // Build SQL query using PDO
        $sql = "SELECT m.*, g.name as genre_name 
                FROM movies m 
                LEFT JOIN genres g ON m.genre_id = g.id 
                WHERE 1=1";
        
        $params = [];
        
        // Add title filter (case-insensitive search)
        if ($title !== '') {
            $sql .= " AND m.title LIKE :title";
            $params[':title'] = '%' . $title . '%';
        }
        
        // Add year filter
        if ($year !== '' && is_numeric($year)) {
            $sql .= " AND m.year = :year";
            $params[':year'] = (int)$year;
        }
        
        // Add genre filter
        if ($genre !== '' && is_numeric($genre)) {
            $sql .= " AND m.genre_id = :genre";
            $params[':genre'] = (int)$genre;
        }
        
        // Add rating filter
        if ($rating !== '' && is_numeric($rating)) {
            $sql .= " AND m.rating >= :rating";
            $params[':rating'] = (float)$rating;
        }
        
        // Add ordering
        $sql .= " ORDER BY m.rating DESC, m.year DESC, m.title ASC";
        
        // Add limit to prevent excessive results
        $sql .= " LIMIT 100";
        
        // Prepare and execute query
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        // Fetch results
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format results
        $movies = [];
        foreach ($results as $row) {
            $movies[] = [
                'id' => (int)$row['id'],
                'title' => $row['title'],
                'year' => $row['year'],
                'rating' => number_format((float)$row['rating'], 1),
                'genre_name' => $row['genre_name'] ?? 'Unknown',
                'image' => $row['image'] ?? ''
            ];
        }
        
        // Clean output buffer one more time before sending JSON
        ob_clean();
        
        // Return JSON response
        echo json_encode($movies);
        ob_end_flush();
        exit;
        
    } catch (Exception $e) {
        // Clean any output
        if (ob_get_level() > 0) {
            ob_clean();
        }
        
        // Log error
        error_log('Search error: ' . $e->getMessage());
        
        // Return error response
        http_response_code(500);
        echo json_encode([
            'error' => 'An error occurred while searching',
            'message' => $e->getMessage()
        ]);
        if (ob_get_level() > 0) {
            ob_end_flush();
        }
        exit;
    }
}

// Regular page view - include header and continue
require_once '../includes/header.php';
require_once '../includes/functions.php';

$genres = getGenres();
?>

<div class="search-hero">
    <div class="search-hero-content">
        <h1 class="search-title">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <path d="m21 21-4.35-4.35"></path>
            </svg>
            Search Movies
        </h1>
        <p class="search-subtitle">Find your favorite movies by title, year, genre, or rating</p>
    </div>
</div>

<div class="search-container">
    <form id="searchForm" class="search-form">
        <div class="search-filters">
            <div class="filter-group">
                <label for="title">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                    </svg>
                    Title
                </label>
                <input type="text" id="title" name="title" placeholder="Search by title..." autocomplete="off">
            </div>

            <div class="filter-group">
                <label for="year">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    Year
                </label>
                <input type="number" id="year" name="year" placeholder="e.g. 2023" min="1900" max="2100">
            </div>

            <div class="filter-group">
                <label for="genre">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                    </svg>
                    Genre
                </label>
                <select id="genre" name="genre">
                    <option value="">-- All Genres --</option>
                    <?php foreach ($genres as $g): ?>
                        <option value="<?= e($g['id']) ?>">
                            <?= e($g['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="rating">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                    </svg>
                    Min Rating
                </label>
                <input type="number" id="rating" name="rating" step="0.1" placeholder="e.g. 7.5" min="0" max="10">
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-search">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="m21 21-4.35-4.35"></path>
                    </svg>
                    Search
                </button>
                <button type="button" class="btn-reset" onclick="resetSearch()">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <polyline points="1 4 1 10 7 10"></polyline>
                        <polyline points="23 20 23 14 17 14"></polyline>
                        <path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"></path>
                    </svg>
                    Reset
                </button>
            </div>
        </div>
    </form>

    <!-- Loading Spinner -->
    <div id="loadingSpinner" class="loading-spinner" style="display: none;">
        <div class="spinner"></div>
        <p>Searching movies...</p>
    </div>

    <!-- Results Container -->
    <div id="searchResults" class="search-results">
        <div class="empty-search">
            <svg width="100" height="100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <path d="m21 21-4.35-4.35"></path>
            </svg>
            <h3>Start Your Search</h3>
            <p>Use the filters above to find movies by title, year, genre, or rating</p>
        </div>
    </div>
</div>


<script>
// AJAX Search Functionality
const searchForm = document.getElementById('searchForm');
const searchResults = document.getElementById('searchResults');
const loadingSpinner = document.getElementById('loadingSpinner');

// Handle form submission
searchForm.addEventListener('submit', function(e) {
    e.preventDefault();
    performSearch();
});

// Auto-search on input change (with debounce)
let searchTimeout;
const searchInputs = ['#title', '#year', '#genre', '#rating'];

searchInputs.forEach(selector => {
    const input = document.querySelector(selector);
    if (input) {
        input.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                performSearch();
            }, 500); // Wait 500ms after user stops typing
        });
    }
});

function performSearch() {
    const formData = new FormData(searchForm);
    
    // Filter out empty values to keep URL clean
    const params = new URLSearchParams();
    params.append('ajax', '1'); // Add AJAX flag
    
    for (const [key, value] of formData.entries()) {
        if (value.trim() !== '') {
            params.append(key, value.trim());
        }
    }
    
    // Show loading spinner
    loadingSpinner.style.display = 'block';
    searchResults.innerHTML = '';
    
    // Make AJAX request to same file
    fetch(window.location.pathname + '?' + params.toString())
        .then(response => {
            // Log the response for debugging
            console.log('Response status:', response.status);
            console.log('Response headers:', response.headers.get('content-type'));
            
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            
            // Get the response text first to see what we're getting
            return response.text();
        })
        .then(text => {
            // Log what we received
            console.log('Response text:', text.substring(0, 200)); // First 200 chars
            
            // Try to parse as JSON
            try {
                const data = JSON.parse(text);
                loadingSpinner.style.display = 'none';
                displayResults(data);
            } catch (e) {
                console.error('JSON parse error:', e);
                console.error('Full response:', text);
                throw new Error('Invalid JSON response');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            loadingSpinner.style.display = 'none';
            searchResults.innerHTML = `
                <div class="no-results">
                    <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                    </svg>
                    <h3>Error</h3>
                    <p>An error occurred while searching. Please try again.</p>
                </div>
            `;
        });
}

function displayResults(results) {
    if (!Array.isArray(results) || results.length === 0) {
        searchResults.innerHTML = `
            <div class="no-results fade-in">
                <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.35-4.35"></path>
                </svg>
                <h3>No Results Found</h3>
                <p>Try adjusting your search filters to find what you're looking for</p>
            </div>
        `;
        
        // Trigger animation
        setTimeout(() => {
            const el = searchResults.querySelector('.fade-in');
            if (el) el.classList.add('active');
        }, 10);
        
        return;
    }
    
    let html = `
        <div class="results-header">
            <h2 class="results-title">Search Results</h2>
            <span class="results-count">${results.length} movie${results.length !== 1 ? 's' : ''} found</span>
        </div>
        <div class="movie-grid">
    `;
    
    results.forEach(movie => {
        const posterUrl = movie.image ? `uploads/${escapeHtml(movie.image)}` : 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="200" height="300"%3E%3Crect fill="%231f1f1f" width="200" height="300"/%3E%3C/svg%3E';
        const fallbackSvg = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22300%22%3E%3Crect fill=%22%231f1f1f%22 width=%22200%22 height=%22300%22/%3E%3C/svg%3E';
        
        html += `
            <div class="movie-result-card fade-in">
                <img src="${posterUrl}" 
                     alt="${escapeHtml(movie.title)}" 
                     class="movie-result-poster" 
                     onerror="this.src='${fallbackSvg}'"
                     loading="lazy">
                <div class="movie-result-info">
                    <h3 class="movie-result-title" title="${escapeHtml(movie.title)}">${escapeHtml(movie.title)}</h3>
                    <div class="movie-result-meta">
                        <span>${escapeHtml(movie.year)} • ${escapeHtml(movie.genre_name)}</span>
                        <span class="movie-result-rating">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                            </svg>
                            ${escapeHtml(movie.rating)}
                        </span>
                    </div>
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    searchResults.innerHTML = html;
    
    // Trigger fade-in animation for all cards
    setTimeout(() => {
        document.querySelectorAll('.fade-in').forEach((el, index) => {
            setTimeout(() => {
                el.classList.add('active');
            }, index * 50); // Stagger animation
        });
    }, 10);
}

function resetSearch() {
    searchForm.reset();
    searchResults.innerHTML = `
        <div class="empty-search">
            <svg width="100" height="100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <circle cx="11" cy="11" r="8"></circle>
                <path d="m21 21-4.35-4.35"></path>
            </svg>
            <h3>Start Your Search</h3>
            <p>Use the filters above to find movies by title, year, genre, or rating</p>
        </div>
    `;
}

function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, m => map[m]);
}
</script>

<?php
// Prevent footer from loading external search.js since JS is inline
$skip_search_js = true;
require_once '../includes/footer.php';
?>