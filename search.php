<?php
require_once 'includes/header.php';

$pdo = getDBConnection();

$search_query = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$category_filter = isset($_GET['category']) && is_numeric($_GET['category']) ? (int)$_GET['category'] : null;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * ITEMS_PER_PAGE;

$page_title = "Search Results" . ($search_query ? " for \"$search_query\"" : "");

if (empty($search_query)) {
    header('Location: animals.php');
    exit;
}

// Build search query
$where_conditions = [];
$params = [];

// Search in name, species, breed, and description
$search_condition = "(a.name LIKE :search1 OR a.species LIKE :search2 OR a.breed LIKE :search3 OR a.description LIKE :search4)";
$where_conditions[] = $search_condition;
$search_term = '%' . $search_query . '%';
$params[':search1'] = $search_term;
$params[':search2'] = $search_term;
$params[':search3'] = $search_term;
$params[':search4'] = $search_term;

// Category filter
if ($category_filter) {
    $where_conditions[] = "a.category_id = :category";
    $params[':category'] = $category_filter;
}

// Only show available animals by default
$where_conditions[] = "a.status = 'available'";

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

// Get total count for pagination
$count_sql = "SELECT COUNT(*) FROM animals a $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_results = $count_stmt->fetchColumn();
$total_pages = ceil($total_results / ITEMS_PER_PAGE);

// Get search results
$sql = "
    SELECT a.*, c.name as category_name 
    FROM animals a 
    LEFT JOIN categories c ON a.category_id = c.id 
    $where_clause
    ORDER BY 
        CASE 
            WHEN a.name LIKE :search_name THEN 1
            WHEN a.species LIKE :search_species THEN 2
            WHEN a.breed LIKE :search_breed THEN 3
            ELSE 4
        END,
        a.created_at DESC
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
// Add search parameters for ordering
$stmt->bindValue(':search_name', $search_term);
$stmt->bindValue(':search_species', $search_term);
$stmt->bindValue(':search_breed', $search_term);
$stmt->bindValue(':limit', ITEMS_PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$results = $stmt->fetchAll();

// Get categories for filter
$cat_stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categories = $cat_stmt->fetchAll();
?>

<div class="container my-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h2 text-primary">Search Results</h1>
            <?php if ($search_query): ?>
                <p class="text-muted">
                    Results for "<strong><?php echo sanitize($search_query); ?></strong>"
                    <?php if ($category_filter): ?>
                        in <?php
                        $selected_category = array_filter($categories, function($cat) use ($category_filter) {
                            return $cat['id'] == $category_filter;
                        });
                        if ($selected_category) {
                            echo sanitize(reset($selected_category)['name']);
                        }
                        ?>
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Search Form -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Search Keywords</label>
                    <input type="text" class="form-control" name="q" 
                           value="<?php echo sanitize($search_query); ?>" 
                           placeholder="Enter keywords...">
                </div>
                
                <div class="col-md-4">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo sanitize($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Results Summary -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="text-muted mb-0">
            <?php if ($total_results > 0): ?>
                Showing <?php echo $offset + 1; ?>-<?php echo min($offset + ITEMS_PER_PAGE, $total_results); ?> 
                of <?php echo $total_results; ?> results
            <?php else: ?>
                No results found
            <?php endif; ?>
        </p>
        
        <?php if ($total_results > 0): ?>
            <div class="btn-group btn-group-sm">
                <a href="animals.php" class="btn btn-outline-secondary">
                    <i class="fas fa-list"></i> Browse All
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Results -->
    <?php if (empty($results)): ?>
        <div class="alert alert-info text-center py-5">
            <i class="fas fa-search fa-3x mb-3 text-muted"></i>
            <h4>No animals found</h4>
            <p>We couldn't find any animals matching your search criteria.</p>
            
            <div class="mt-4">
                <h5>Try these suggestions:</h5>
                <ul class="list-unstyled">
                    <li>• Check your spelling</li>
                    <li>• Use different keywords</li>
                    <li>• Search without category filter</li>
                    <li>• Browse all available animals</li>
                </ul>
            </div>
            
            <div class="mt-4">
                <a href="animals.php" class="btn btn-primary me-2">
                    <i class="fas fa-paw"></i> Browse All Animals
                </a>
                <a href="categories.php" class="btn btn-outline-primary">
                    <i class="fas fa-tags"></i> Browse by Category
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($results as $animal): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card animal-card h-100">
                        <?php if ($animal['image']): ?>
                            <img src="uploads/<?php echo sanitize($animal['image']); ?>" 
                                 class="card-img-top" alt="<?php echo sanitize($animal['name']); ?>">
                        <?php else: ?>
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                <i class="fas fa-paw fa-3x text-muted"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title"><?php echo sanitize($animal['name']); ?></h5>
                                <span class="badge badge-<?php echo $animal['status']; ?>">
                                    <?php echo ucfirst($animal['status']); ?>
                                </span>
                            </div>
                            
                            <div class="mb-2">
                                <small class="text-muted">
                                    <i class="fas fa-tag"></i> <?php echo sanitize($animal['category_name'] ?? 'Uncategorized'); ?>
                                </small>
                                <br>
                                <small class="text-muted">
                                    <i class="fas fa-birthday-cake"></i> <?php echo $animal['age']; ?> years old
                                </small>
                                <br>
                                <small class="text-muted">
                                    <i class="fas fa-paw"></i> <?php echo sanitize($animal['species']); ?>
                                    <?php if ($animal['breed']): ?>
                                        - <?php echo sanitize($animal['breed']); ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                            
                            <p class="card-text">
                                <?php 
                                $description = sanitize($animal['description']);
                                // Highlight search terms in description
                                $highlighted = preg_replace(
                                    '/(' . preg_quote($search_query, '/') . ')/i', 
                                    '<mark>$1</mark>', 
                                    substr($description, 0, 120)
                                );
                                echo $highlighted;
                                if (strlen($description) > 120) echo '...';
                                ?>
                            </p>
                            
                            <div class="mt-auto">
                                <a href="animal_detail.php?id=<?php echo $animal['id']; ?>" 
                                   class="btn btn-primary">
                                    Learn More <i class="fas fa-arrow-right"></i>
                                </a>
                                
                                <?php if (isLoggedIn()): ?>
                                    <a href="apply.php?animal_id=<?php echo $animal['id']; ?>" 
                                       class="btn btn-outline-success">
                                        <i class="fas fa-heart"></i> Apply
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="card-footer bg-transparent border-top-0 pt-0">
                            <small class="text-muted">
                                Added <?php echo date('M j, Y', strtotime($animal['created_at'])); ?>
                            </small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <nav aria-label="Search results pagination" class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php
                    $base_params = [
                        'q' => $search_query,
                        'category' => $category_filter
                    ];
                    $base_params = array_filter($base_params); // Remove empty values
                    $base_url = 'search.php?' . http_build_query($base_params);
                    ?>
                    
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo $base_url; ?>&page=<?php echo $page - 1; ?>">
                                Previous
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo $base_url; ?>&page=<?php echo $i; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo $base_url; ?>&page=<?php echo $page + 1; ?>">
                                Next
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>