<?php
$page_title = "Animal Categories";
require_once 'includes/header.php';

$pdo = getDBConnection();

// Get selected category
$selected_category = isset($_GET['category']) && is_numeric($_GET['category']) ? (int)$_GET['category'] : null;

// Get all categories with animal counts
$stmt = $pdo->query("
    SELECT c.*, 
           COUNT(a.id) as animal_count,
           COUNT(CASE WHEN a.status = 'available' THEN 1 END) as available_count
    FROM categories c 
    LEFT JOIN animals a ON c.id = a.category_id 
    GROUP BY c.id, c.name 
    ORDER BY c.name
");
$categories = $stmt->fetchAll();

// Get animals for selected category if one is chosen
$animals = [];
if ($selected_category) {
    $animal_stmt = $pdo->prepare("
        SELECT a.*, c.name as category_name 
        FROM animals a 
        LEFT JOIN categories c ON a.category_id = c.id 
        WHERE a.category_id = :category_id 
        AND a.status = 'available'
        ORDER BY a.created_at DESC
    ");
    $animal_stmt->execute([':category_id' => $selected_category]);
    $animals = $animal_stmt->fetchAll();
    
    // Get category name
    $selected_cat_name = '';
    foreach ($categories as $cat) {
        if ($cat['id'] == $selected_category) {
            $selected_cat_name = $cat['name'];
            $page_title = $selected_cat_name . " - Animal Categories";
            break;
        }
    }
}
?>

<div class="container my-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h2 text-primary">
                <?php if ($selected_category): ?>
                    <?php echo sanitize($selected_cat_name); ?>
                    <small class="text-muted">Category</small>
                <?php else: ?>
                    Animal Categories
                <?php endif; ?>
            </h1>
            <p class="text-muted">
                <?php if ($selected_category): ?>
                    Available <?php echo strtolower(sanitize($selected_cat_name)); ?> looking for homes
                    <a href="categories.php" class="btn btn-outline-secondary btn-sm ms-2">
                        <i class="fas fa-arrow-left"></i> All Categories
                    </a>
                <?php else: ?>
                    Browse animals by category to find your perfect companion
                <?php endif; ?>
            </p>
        </div>
    </div>

    <?php if (!$selected_category): ?>
        <!-- Categories Overview -->
        <div class="row">
            <?php foreach ($categories as $category): ?>
                <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                    <div class="card h-100 category-card">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <?php
                                // Category icons
                                $icon = 'fa-paw';
                                switch (strtolower($category['name'])) {
                                    case 'dogs': $icon = 'fa-dog'; break;
                                    case 'cats': $icon = 'fa-cat'; break;
                                    case 'birds': $icon = 'fa-dove'; break;
                                    case 'reptiles': $icon = 'fa-dragon'; break;
                                    case 'small animals': $icon = 'fa-otter'; break;
                                }
                                ?>
                                <i class="fas <?php echo $icon; ?> fa-3x text-primary"></i>
                            </div>
                            
                            <h5 class="card-title"><?php echo sanitize($category['name']); ?></h5>
                            
                            <div class="mb-3">
                                <span class="badge bg-primary fs-6">
                                    <?php echo $category['available_count']; ?> Available
                                </span>
                                <br>
                                <small class="text-muted">
                                    <?php echo $category['animal_count']; ?> total animals
                                </small>
                            </div>
                            
                            <?php if ($category['available_count'] > 0): ?>
                                <a href="categories.php?category=<?php echo $category['id']; ?>" 
                                   class="btn btn-primary">
                                    <i class="fas fa-eye"></i> View Animals
                                </a>
                            <?php else: ?>
                                <button class="btn btn-outline-secondary" disabled>
                                    No Available Animals
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Statistics Section -->
        <section class="mt-5">
            <div class="card bg-light">
                <div class="card-body">
                    <h4 class="text-primary mb-4">Rescue Statistics</h4>
                    <div class="row text-center">
                        <div class="col-md-3">
                            <div class="statistic">
                                <h3 class="text-success">
                                    <?php 
                                    $total_available = array_sum(array_column($categories, 'available_count'));
                                    echo $total_available;
                                    ?>
                                </h3>
                                <p class="text-muted mb-0">Available for Adoption</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="statistic">
                                <h3 class="text-info">
                                    <?php 
                                    $total_animals = array_sum(array_column($categories, 'animal_count'));
                                    echo $total_animals;
                                    ?>
                                </h3>
                                <p class="text-muted mb-0">Animals in Our Care</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="statistic">
                                <h3 class="text-warning">
                                    <?php echo count($categories); ?>
                                </h3>
                                <p class="text-muted mb-0">Different Categories</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="statistic">
                                <h3 class="text-danger">
                                    <?php
                                    $stmt = $pdo->query("SELECT COUNT(*) FROM animals WHERE status = 'adopted'");
                                    echo $stmt->fetchColumn();
                                    ?>
                                </h3>
                                <p class="text-muted mb-0">Successfully Adopted</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Quick Actions -->
        <section class="mt-5">
            <div class="text-center">
                <h4 class="text-primary mb-4">Ready to Find Your New Best Friend?</h4>
                <div class="d-flex gap-3 justify-content-center flex-wrap">
                    <a href="animals.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-paw"></i> Browse All Animals
                    </a>
                    <a href="search.php" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-search"></i> Search Animals
                    </a>
                    <a href="events.php" class="btn btn-outline-success btn-lg">
                        <i class="fas fa-calendar"></i> Adoption Events
                    </a>
                </div>
            </div>
        </section>

    <?php else: ?>
        <!-- Selected Category Animals -->
        <?php if (empty($animals)): ?>
            <div class="alert alert-info text-center py-5">
                <i class="fas fa-paw fa-3x mb-3 text-muted"></i>
                <h4>No Available <?php echo sanitize($selected_cat_name); ?></h4>
                <p>We don't currently have any <?php echo strtolower(sanitize($selected_cat_name)); ?> available for adoption.</p>
                
                <div class="mt-4">
                    <a href="categories.php" class="btn btn-primary me-2">
                        <i class="fas fa-arrow-left"></i> Browse Other Categories
                    </a>
                    <a href="register.php" class="btn btn-outline-primary">
                        <i class="fas fa-bell"></i> Get Notified
                    </a>
                </div>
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
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
.category-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.category-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.statistic h3 {
    font-size: 2.5rem;
    font-weight: bold;
    margin-bottom: 0.5rem;
}
</style>

<?php require_once 'includes/footer.php'; ?>