<?php
$page_title = "Available Animals";
require_once 'includes/header.php';

$pdo = getDBConnection();

// Pagination
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * ITEMS_PER_PAGE;

// Filters
$category_filter = isset($_GET['category']) && is_numeric($_GET['category']) ? (int)$_GET['category'] : null;
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : 'available';
$sort_by = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'created_at';
$sort_order = isset($_GET['order']) && $_GET['order'] === 'asc' ? 'ASC' : 'DESC';

// Build query
$where_conditions = [];
$params = [];

if ($status_filter) {
    $where_conditions[] = "a.status = :status";
    $params[':status'] = $status_filter;
}

if ($category_filter) {
    $where_conditions[] = "a.category_id = :category";
    $params[':category'] = $category_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Validate sort column
$allowed_sorts = ['name', 'age', 'created_at', 'updated_at'];
if (!in_array($sort_by, $allowed_sorts)) {
    $sort_by = 'created_at';
}

// Get total count
$count_sql = "SELECT COUNT(*) FROM animals a $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_animals = $count_stmt->fetchColumn();
$total_pages = ceil($total_animals / ITEMS_PER_PAGE);

// Get animals
$sql = "
    SELECT a.*, c.name as category_name 
    FROM animals a 
    LEFT JOIN categories c ON a.category_id = c.id 
    $where_clause
    ORDER BY a.$sort_by $sort_order
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', ITEMS_PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$animals = $stmt->fetchAll();

// Get categories for filter
$cat_stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categories = $cat_stmt->fetchAll();
?>

<div class="container my-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h2 text-primary">Available Animals</h1>
            <p class="text-muted">Find your perfect companion among our rescued animals</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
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
                
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="available" <?php echo $status_filter === 'available' ? 'selected' : ''; ?>>Available</option>
                        <option value="foster" <?php echo $status_filter === 'foster' ? 'selected' : ''; ?>>In Foster Care</option>
                        <option value="adopted" <?php echo $status_filter === 'adopted' ? 'selected' : ''; ?>>Adopted</option>
                        <option value="" <?php echo $status_filter === '' ? 'selected' : ''; ?>>All Status</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Sort By</label>
                    <select name="sort" class="form-select">
                        <option value="created_at" <?php echo $sort_by === 'created_at' ? 'selected' : ''; ?>>Date Added</option>
                        <option value="name" <?php echo $sort_by === 'name' ? 'selected' : ''; ?>>Name</option>
                        <option value="age" <?php echo $sort_by === 'age' ? 'selected' : ''; ?>>Age</option>
                        <option value="updated_at" <?php echo $sort_by === 'updated_at' ? 'selected' : ''; ?>>Last Updated</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Order</label>
                    <select name="order" class="form-select">
                        <option value="desc" <?php echo $sort_order === 'DESC' ? 'selected' : ''; ?>>Descending</option>
                        <option value="asc" <?php echo $sort_order === 'ASC' ? 'selected' : ''; ?>>Ascending</option>
                    </select>
                </div>
                
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <a href="animals.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i> Clear Filters
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Sort Indicator -->
    <?php if ($sort_by !== 'created_at' || $sort_order !== 'DESC'): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> 
            Currently sorted by <strong><?php echo ucfirst(str_replace('_', ' ', $sort_by)); ?></strong> 
            in <strong><?php echo $sort_order === 'ASC' ? 'Ascending' : 'Descending'; ?></strong> order
        </div>
    <?php endif; ?>

    <!-- Results -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="text-muted mb-0">
            Showing <?php echo $offset + 1; ?>-<?php echo min($offset + ITEMS_PER_PAGE, $total_animals); ?> 
            of <?php echo $total_animals; ?> animals
        </p>
    </div>

    <?php if (empty($animals)): ?>
        <div class="alert alert-info text-center py-5">
            <i class="fas fa-search fa-3x mb-3 text-muted"></i>
            <h4>No animals found</h4>
            <p>Try adjusting your filters or check back later for new arrivals.</p>
            <a href="animals.php" class="btn btn-primary">View All Animals</a>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($animals as $animal): ?>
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
                                <?php echo sanitize(substr($animal['description'], 0, 120)); ?>
                                <?php if (strlen($animal['description']) > 120): ?>...<?php endif; ?>
                            </p>
                            
                            <div class="mt-auto">
                                <a href="animal_detail.php?id=<?php echo $animal['id']; ?>" 
                                   class="btn btn-primary">
                                    Learn More <i class="fas fa-arrow-right"></i>
                                </a>
                                
                                <?php if ($animal['status'] === 'available' && isLoggedIn()): ?>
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
            <nav aria-label="Animals pagination" class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php
                    $current_params = $_GET;
                    unset($current_params['page']);
                    $base_url = 'animals.php?' . http_build_query($current_params);
                    $base_url = $base_url === 'animals.php?' ? 'animals.php' : $base_url;
                    ?>
                    
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo $base_url . ($base_url === 'animals.php' ? '?' : '&'); ?>page=<?php echo $page - 1; ?>">
                                Previous
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo $base_url . ($base_url === 'animals.php' ? '?' : '&'); ?>page=<?php echo $i; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo $base_url . ($base_url === 'animals.php' ? '?' : '&'); ?>page=<?php echo $page + 1; ?>">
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