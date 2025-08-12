<?php
$page_title = "Manage Animals";
require_once '../includes/header.php';
requireAdmin();

$pdo = getDBConnection();
$success = '';
$error = '';

// Handle delete action
if (isset($_POST['delete']) && isset($_POST['id'])) {
    $id = validateId($_POST['id']);
    if ($id) {
        // Delete associated image file
        $stmt = $pdo->prepare("SELECT image FROM animals WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $image = $stmt->fetchColumn();
        
        if ($image && file_exists('../uploads/' . $image)) {
            unlink('../uploads/' . $image);
        }
        
        // Delete animal record (comments and applications will be cascade deleted)
        $stmt = $pdo->prepare("DELETE FROM animals WHERE id = :id");
        if ($stmt->execute([':id' => $id])) {
            $success = 'Animal deleted successfully.';
        } else {
            $error = 'Failed to delete animal.';
        }
    }
}

// Pagination and filtering
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * ITEMS_PER_PAGE;

$category_filter = isset($_GET['category']) && is_numeric($_GET['category']) ? (int)$_GET['category'] : null;
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$sort_by = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'created_at';
$sort_order = isset($_GET['order']) && $_GET['order'] === 'asc' ? 'ASC' : 'DESC';

// Build query
$where_conditions = [];
$params = [];

if ($category_filter) {
    $where_conditions[] = "a.category_id = :category";
    $params[':category'] = $category_filter;
}

if ($status_filter) {
    $where_conditions[] = "a.status = :status";
    $params[':status'] = $status_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Validate sort column
$allowed_sorts = ['name', 'species', 'age', 'status', 'created_at', 'updated_at'];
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
    SELECT a.*, c.name as category_name,
           (SELECT COUNT(*) FROM comments WHERE animal_id = a.id) as comment_count,
           (SELECT COUNT(*) FROM applications WHERE animal_id = a.id) as application_count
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
    <div class="row">
        <div class="col-md-8">
            <h1 class="h2 text-primary">Manage Animals</h1>
            <p class="text-muted">Add, edit, and manage all rescued animals</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="animal_form.php" class="btn btn-success">
                <i class="fas fa-plus"></i> Add New Animal
            </a>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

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
                        <option value="">All Status</option>
                        <option value="available" <?php echo $status_filter === 'available' ? 'selected' : ''; ?>>Available</option>
                        <option value="foster" <?php echo $status_filter === 'foster' ? 'selected' : ''; ?>>Foster</option>
                        <option value="adopted" <?php echo $status_filter === 'adopted' ? 'selected' : ''; ?>>Adopted</option>
                        <option value="medical" <?php echo $status_filter === 'medical' ? 'selected' : ''; ?>>Medical</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Sort By</label>
                    <select name="sort" class="form-select">
                        <option value="created_at" <?php echo $sort_by === 'created_at' ? 'selected' : ''; ?>>Date Added</option>
                        <option value="updated_at" <?php echo $sort_by === 'updated_at' ? 'selected' : ''; ?>>Last Updated</option>
                        <option value="name" <?php echo $sort_by === 'name' ? 'selected' : ''; ?>>Name</option>
                        <option value="species" <?php echo $sort_by === 'species' ? 'selected' : ''; ?>>Species</option>
                        <option value="age" <?php echo $sort_by === 'age' ? 'selected' : ''; ?>>Age</option>
                        <option value="status" <?php echo $sort_by === 'status' ? 'selected' : ''; ?>>Status</option>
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
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Sort Indicator -->
    <?php if ($sort_by !== 'created_at' || $sort_order !== 'DESC'): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> 
            Sorted by <strong><?php echo ucfirst(str_replace('_', ' ', $sort_by)); ?></strong> 
            in <strong><?php echo $sort_order === 'ASC' ? 'Ascending' : 'Descending'; ?></strong> order
        </div>
    <?php endif; ?>

    <!-- Results -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="text-muted mb-0">
            <?php echo $total_animals; ?> total animals
        </p>
    </div>

    <?php if (empty($animals)): ?>
        <div class="alert alert-info text-center py-5">
            <i class="fas fa-paw fa-3x mb-3 text-muted"></i>
            <h4>No animals found</h4>
            <p>No animals match your current filters.</p>
            <a href="animal_form.php" class="btn btn-success">
                <i class="fas fa-plus"></i> Add First Animal
            </a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Species/Breed</th>
                        <th>Age</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Comments</th>
                        <th>Applications</th>
                        <th>Added</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($animals as $animal): ?>
                        <tr>
                            <td>
                                <?php if ($animal['image']): ?>
                                    <img src="../uploads/<?php echo sanitize($animal['image']); ?>" 
                                         class="rounded" alt="<?php echo sanitize($animal['name']); ?>"
                                         style="width: 50px; height: 50px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-light rounded d-flex align-items-center justify-content-center" 
                                         style="width: 50px; height: 50px;">
                                        <i class="fas fa-paw text-muted"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo sanitize($animal['name']); ?></strong>
                            </td>
                            <td>
                                <?php echo sanitize($animal['species']); ?>
                                <?php if ($animal['breed']): ?>
                                    <br><small class="text-muted"><?php echo sanitize($animal['breed']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $animal['age']; ?></td>
                            <td>
                                <span class="badge bg-secondary">
                                    <?php echo sanitize($animal['category_name'] ?? 'None'); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $animal['status']; ?>">
                                    <?php echo ucfirst($animal['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($animal['comment_count'] > 0): ?>
                                    <a href="comments.php?animal_id=<?php echo $animal['id']; ?>" class="text-decoration-none">
                                        <?php echo $animal['comment_count']; ?> comments
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">No comments</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($animal['application_count'] > 0): ?>
                                    <a href="applications.php?animal_id=<?php echo $animal['id']; ?>" class="text-decoration-none">
                                        <?php echo $animal['application_count']; ?> applications
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">No applications</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small><?php echo date('M j, Y', strtotime($animal['created_at'])); ?></small>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="../animal_detail.php?id=<?php echo $animal['id']; ?>" 
                                       class="btn btn-outline-info" title="View" target="_blank">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="animal_form.php?id=<?php echo $animal['id']; ?>" 
                                       class="btn btn-outline-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form method="POST" style="display: inline;" 
                                          onsubmit="return confirmDelete('Are you sure you want to delete <?php echo sanitize($animal['name']); ?>?')">
                                        <input type="hidden" name="id" value="<?php echo $animal['id']; ?>">
                                        <button type="submit" name="delete" class="btn btn-outline-danger" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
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

<?php require_once '../includes/footer.php'; ?>