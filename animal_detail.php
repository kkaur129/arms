<?php
require_once 'includes/header.php';

// Get animal ID and validate
$animal_id = isset($_GET['id']) ? validateId($_GET['id']) : null;
if (!$animal_id) {
    header('Location: animals.php');
    exit;
}

$pdo = getDBConnection();

// Get animal details
$stmt = $pdo->prepare("
    SELECT a.*, c.name as category_name 
    FROM animals a 
    LEFT JOIN categories c ON a.category_id = c.id 
    WHERE a.id = :id
");
$stmt->execute([':id' => $animal_id]);
$animal = $stmt->fetch();

if (!$animal) {
    header('Location: animals.php');
    exit;
}

$page_title = sanitize($animal['name']);

// Handle comment submission
$comment_success = '';
$comment_error = '';
$captcha_error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
    $comment_content = sanitize($_POST['content'] ?? '');
    $user_name = sanitize($_POST['user_name'] ?? '');
    $captcha_input = strtoupper(sanitize($_POST['captcha'] ?? ''));
    $captcha_session = $_SESSION['captcha'] ?? '';
    
    // Validate CAPTCHA
    if ($captcha_input !== $captcha_session) {
        $comment_error = 'CAPTCHA verification failed. Please try again.';
        $captcha_error = true;
    } elseif (empty($comment_content)) {
        $comment_error = 'Please enter a comment.';
    } elseif (!isLoggedIn() && empty($user_name)) {
        $comment_error = 'Please enter your name.';
    } else {
        // Insert comment
        $insert_stmt = $pdo->prepare("
            INSERT INTO comments (user_id, animal_id, content, user_name, moderated) 
            VALUES (:user_id, :animal_id, :content, :user_name, FALSE)
        ");
        
        $comment_data = [
            ':user_id' => isLoggedIn() ? $_SESSION['user_id'] : null,
            ':animal_id' => $animal_id,
            ':content' => $comment_content,
            ':user_name' => isLoggedIn() ? $_SESSION['username'] : $user_name
        ];
        
        if ($insert_stmt->execute($comment_data)) {
            $comment_success = 'Thank you! Your comment has been submitted and will appear after moderation.';
            // Clear form data
            unset($_POST);
        } else {
            $comment_error = 'Failed to submit comment. Please try again.';
        }
    }
    
    // Generate new CAPTCHA if there was an error or success
    if (!$captcha_error) {
        $_SESSION['captcha'] = generateCaptcha();
    }
}

// Generate CAPTCHA if not exists
if (!isset($_SESSION['captcha'])) {
    $_SESSION['captcha'] = generateCaptcha();
}

// Get approved comments
$comment_stmt = $pdo->prepare("
    SELECT c.*, u.username 
    FROM comments c 
    LEFT JOIN users u ON c.user_id = u.id 
    WHERE c.animal_id = :animal_id AND c.moderated = TRUE 
    ORDER BY c.created_at DESC
");
$comment_stmt->execute([':animal_id' => $animal_id]);
$comments = $comment_stmt->fetchAll();

// Get similar animals (same category, different animal)
$similar_stmt = $pdo->prepare("
    SELECT a.*, c.name as category_name 
    FROM animals a 
    LEFT JOIN categories c ON a.category_id = c.id 
    WHERE a.category_id = :category_id 
    AND a.id != :animal_id 
    AND a.status = 'available'
    ORDER BY a.created_at DESC 
    LIMIT 3
");
$similar_stmt->execute([
    ':category_id' => $animal['category_id'], 
    ':animal_id' => $animal_id
]);
$similar_animals = $similar_stmt->fetchAll();
?>

<div class="container my-4">
    <!-- Back button -->
    <div class="mb-3">
        <a href="animals.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Back to Animals
        </a>
    </div>

    <div class="row">
        <!-- Animal Details -->
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <?php if ($animal['image']): ?>
                    <img src="uploads/<?php echo sanitize($animal['image']); ?>" 
                         class="card-img-top" alt="<?php echo sanitize($animal['name']); ?>"
                         style="height: 400px; object-fit: cover;">
                <?php else: ?>
                    <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 400px;">
                        <i class="fas fa-paw fa-5x text-muted"></i>
                    </div>
                <?php endif; ?>
                
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <h1 class="h2 text-primary"><?php echo sanitize($animal['name']); ?></h1>
                        <span class="badge badge-<?php echo $animal['status']; ?> fs-6">
                            <?php echo ucfirst($animal['status']); ?>
                        </span>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h5 class="text-muted mb-3">Basic Information</h5>
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Species:</strong></td>
                                    <td><?php echo sanitize($animal['species']); ?></td>
                                </tr>
                                <?php if ($animal['breed']): ?>
                                <tr>
                                    <td><strong>Breed:</strong></td>
                                    <td><?php echo sanitize($animal['breed']); ?></td>
                                </tr>
                                <?php endif; ?>
                                <tr>
                                    <td><strong>Age:</strong></td>
                                    <td><?php echo $animal['age']; ?> years old</td>
                                </tr>
                                <tr>
                                    <td><strong>Category:</strong></td>
                                    <td>
                                        <a href="categories.php?category=<?php echo $animal['category_id']; ?>" class="text-primary">
                                            <?php echo sanitize($animal['category_name'] ?? 'Uncategorized'); ?>
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h5 class="text-muted mb-3">Rescue Information</h5>
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Added:</strong></td>
                                    <td><?php echo date('F j, Y', strtotime($animal['created_at'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Last Updated:</strong></td>
                                    <td><?php echo date('F j, Y', strtotime($animal['updated_at'])); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <h5 class="text-muted mb-3">About <?php echo sanitize($animal['name']); ?></h5>
                    <div class="description-content">
                        <?php echo nl2br(sanitize($animal['description'])); ?>
                    </div>
                    
                    <?php if ($animal['status'] === 'available'): ?>
                        <div class="mt-4 p-3 bg-light rounded">
                            <h5 class="text-success mb-3">
                                <i class="fas fa-heart"></i> Interested in <?php echo sanitize($animal['name']); ?>?
                            </h5>
                            <p>This wonderful animal is looking for a loving home! Contact us to learn more about the adoption process.</p>
                            <div class="d-flex gap-2 flex-wrap">
                                <?php if (isLoggedIn()): ?>
                                    <a href="apply.php?animal_id=<?php echo $animal['id']; ?>" 
                                       class="btn btn-success">
                                        <i class="fas fa-heart"></i> Apply for Adoption
                                    </a>
                                <?php else: ?>
                                    <a href="login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" 
                                       class="btn btn-success">
                                        <i class="fas fa-heart"></i> Login to Apply
                                    </a>
                                <?php endif; ?>
                                <button class="btn btn-outline-primary" onclick="shareAnimal()">
                                    <i class="fas fa-share"></i> Share
                                </button>
                            </div>
                        </div>
                    <?php elseif ($animal['status'] === 'adopted'): ?>
                        <div class="mt-4 p-3 bg-success bg-opacity-10 rounded border border-success">
                            <h5 class="text-success">
                                <i class="fas fa-check-circle"></i> <?php echo sanitize($animal['name']); ?> has been adopted!
                            </h5>
                            <p class="mb-0">We're happy to report that this wonderful animal has found their forever home.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Comments Section -->
            <div class="card mt-4 shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-comments"></i> Comments (<?php echo count($comments); ?>)
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Comment Form -->
                    <form method="POST" class="mb-4">
                        <?php if ($comment_success): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> <?php echo $comment_success; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($comment_error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle"></i> <?php echo $comment_error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <h6>Leave a Comment</h6>
                        
                        <?php if (!isLoggedIn()): ?>
                            <div class="mb-3">
                                <label for="user_name" class="form-label">Your Name *</label>
                                <input type="text" class="form-control" id="user_name" name="user_name" 
                                       value="<?php echo sanitize($_POST['user_name'] ?? ''); ?>" required>
                            </div>
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label for="content" class="form-label">Comment *</label>
                            <textarea class="form-control" id="content" name="content" rows="3" 
                                      placeholder="Share your thoughts about <?php echo sanitize($animal['name']); ?>..." 
                                      required><?php echo sanitize($_POST['content'] ?? ''); ?></textarea>
                        </div>
                        
                        <!-- CAPTCHA -->
                        <div class="mb-3">
                            <label for="captcha" class="form-label">Verification Code *</label>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="captcha-image p-3 bg-light text-center border rounded" 
                                         style="font-family: monospace; font-size: 24px; letter-spacing: 3px; background: linear-gradient(45deg, #f8f9fa, #e9ecef);">
                                        <?php echo $_SESSION['captcha']; ?>
                                    </div>
                                    <small class="text-muted">Enter the code shown above</small>
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" id="captcha" name="captcha" 
                                           placeholder="Enter code" required maxlength="5" style="text-transform: uppercase;">
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" name="submit_comment" class="btn btn-primary">
                            <i class="fas fa-comment"></i> Submit Comment
                        </button>
                    </form>
                    
                    <!-- Comments List -->
                    <?php if (empty($comments)): ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-comments fa-2x mb-2"></i>
                            <p>No comments yet. Be the first to comment!</p>
                        </div>
                    <?php else: ?>
                        <div class="comments-list">
                            <?php foreach ($comments as $comment): ?>
                                <div class="comment mb-3 p-3 border-start border-primary border-3 bg-light">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <strong class="text-primary">
                                            <?php echo sanitize($comment['username'] ?? $comment['user_name']); ?>
                                        </strong>
                                        <small class="text-muted">
                                            <?php echo date('F j, Y \a\t g:i A', strtotime($comment['created_at'])); ?>
                                        </small>
                                    </div>
                                    <p class="mb-0"><?php echo nl2br(sanitize($comment['content'])); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Contact Info -->
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-phone"></i> Contact Information
                    </h5>
                </div>
                <div class="card-body">
                    <p><strong>Paws & Claws Animal Rescue</strong></p>
                    <p class="mb-1"><i class="fas fa-map-marker-alt"></i> Winnipeg, Manitoba</p>
                    <p class="mb-1"><i class="fas fa-phone"></i> (204) 555-PAWS</p>
                    <p class="mb-3"><i class="fas fa-envelope"></i> info@pawsandclaws.org</p>
                    
                    <h6 class="text-muted">Adoption Hours</h6>
                    <p class="small mb-0">
                        <strong>Monday - Friday:</strong> 10am - 6pm<br>
                        <strong>Saturday:</strong> 9am - 5pm<br>
                        <strong>Sunday:</strong> 12pm - 4pm
                    </p>
                </div>
            </div>
            
            <!-- Similar Animals -->
            <?php if (!empty($similar_animals)): ?>
                <div class="card shadow-sm">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-paw"></i> More <?php echo sanitize($animal['category_name']); ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($similar_animals as $similar): ?>
                            <div class="d-flex mb-3 pb-3 <?php echo end($similar_animals) !== $similar ? 'border-bottom' : ''; ?>">
                                <div class="flex-shrink-0 me-3">
                                    <?php if ($similar['image']): ?>
                                        <img src="uploads/<?php echo sanitize($similar['image']); ?>" 
                                             class="rounded" alt="<?php echo sanitize($similar['name']); ?>"
                                             style="width: 60px; height: 60px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-light rounded d-flex align-items-center justify-content-center" 
                                             style="width: 60px; height: 60px;">
                                            <i class="fas fa-paw text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1">
                                        <a href="animal_detail.php?id=<?php echo $similar['id']; ?>" class="text-decoration-none">
                                            <?php echo sanitize($similar['name']); ?>
                                        </a>
                                    </h6>
                                    <small class="text-muted">
                                        <?php echo sanitize($similar['species']); ?> • <?php echo $similar['age']; ?> years
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="text-center">
                            <a href="categories.php?category=<?php echo $animal['category_id']; ?>" 
                               class="btn btn-outline-primary btn-sm">
                                View All <?php echo sanitize($animal['category_name']); ?>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Share functionality
function shareAnimal() {
    if (navigator.share) {
        navigator.share({
            title: '<?php echo sanitize($animal['name']); ?> - Available for Adoption',
            text: 'Meet <?php echo sanitize($animal['name']); ?>, a <?php echo $animal['age']; ?>-year-old <?php echo sanitize($animal['species']); ?> looking for a loving home!',
            url: window.location.href
        });
    } else {
        // Fallback: copy URL to clipboard
        navigator.clipboard.writeText(window.location.href).then(function() {
            alert('URL copied to clipboard!');
        });
    }
}

// Auto-uppercase CAPTCHA input
document.getElementById('captcha').addEventListener('input', function() {
    this.value = this.value.toUpperCase();
});
</script>

<?php require_once 'includes/footer.php'; ?>