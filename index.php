<?php
$page_title = "Welcome";
require_once 'includes/header.php';

$pdo = getDBConnection();

// Get featured animals (latest 3 available)
$stmt = $pdo->query("
    SELECT a.*, c.name as category_name 
    FROM animals a 
    LEFT JOIN categories c ON a.category_id = c.id 
    WHERE a.status = 'available' 
    ORDER BY a.created_at DESC 
    LIMIT 3
");
$featured_animals = $stmt->fetchAll();

// Get upcoming events
$stmt = $pdo->query("
    SELECT * FROM events 
    WHERE event_date >= CURDATE() 
    ORDER BY event_date ASC 
    LIMIT 3
");
$upcoming_events = $stmt->fetchAll();

// Get statistics
$stats = [];
$stmt = $pdo->query("SELECT COUNT(*) as total FROM animals WHERE status = 'available'");
$stats['available'] = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) as total FROM animals WHERE status = 'adopted'");
$stats['adopted'] = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
$stats['volunteers'] = $stmt->fetchColumn();
?>

<!-- Hero Section -->
<section class="hero-section text-center">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-4">Finding Forever Homes</h1>
                <p class="lead mb-4">
                    Paws & Claws Animal Rescue is dedicated to rescuing, rehabilitating, and rehoming animals in need. 
                    Every pet deserves a loving family, and we're here to make that connection.
                </p>
                <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center">
                    <a href="animals.php" class="btn btn-light btn-lg">
                        <i class="fas fa-heart"></i> Adopt Today
                    </a>
                    <a href="register.php" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-hands-helping"></i> Volunteer
                    </a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="row text-center mt-4 mt-lg-0">
                    <div class="col-4">
                        <div class="bg-white bg-opacity-10 rounded p-3">
                            <h3 class="text-warning"><?php echo $stats['available']; ?></h3>
                            <p class="mb-0">Available</p>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="bg-white bg-opacity-10 rounded p-3">
                            <h3 class="text-success"><?php echo $stats['adopted']; ?></h3>
                            <p class="mb-0">Adopted</p>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="bg-white bg-opacity-10 rounded p-3">
                            <h3 class="text-info"><?php echo $stats['volunteers']; ?></h3>
                            <p class="mb-0">Volunteers</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container my-5">
    <!-- Featured Animals Section -->
    <section class="mb-5">
        <div class="row align-items-center mb-4">
            <div class="col">
                <h2 class="h3 text-primary">
                    <i class="fas fa-star"></i> Featured Animals
                </h2>
                <p class="text-muted">Meet some of our wonderful animals looking for homes</p>
            </div>
            <div class="col-auto">
                <a href="animals.php" class="btn btn-outline-primary">View All <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
        
        <?php if (empty($featured_animals)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No animals available for adoption at the moment. Check back soon!
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($featured_animals as $animal): ?>
                    <div class="col-md-4 mb-4">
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
                                
                                <p class="text-muted small mb-2">
                                    <i class="fas fa-tag"></i> <?php echo sanitize($animal['category_name'] ?? 'Uncategorized'); ?> •
                                    <i class="fas fa-birthday-cake"></i> <?php echo $animal['age']; ?> years old
                                </p>
                                
                                <p class="card-text">
                                    <?php echo sanitize(substr($animal['description'], 0, 100)); ?>...
                                </p>
                                
                                <a href="animal_detail.php?id=<?php echo $animal['id']; ?>" 
                                   class="btn btn-primary">
                                    Learn More <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Upcoming Events Section -->
    <section class="mb-5">
        <div class="row align-items-center mb-4">
            <div class="col">
                <h2 class="h3 text-primary">
                    <i class="fas fa-calendar-alt"></i> Upcoming Events
                </h2>
                <p class="text-muted">Join us at our community events</p>
            </div>
            <div class="col-auto">
                <a href="events.php" class="btn btn-outline-primary">View All <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
        
        <?php if (empty($upcoming_events)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No upcoming events scheduled. Check back soon for new events!
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($upcoming_events as $event): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title"><?php echo sanitize($event['title']); ?></h5>
                                    <small class="text-muted">
                                        <?php echo date('M j', strtotime($event['event_date'])); ?>
                                    </small>
                                </div>
                                
                                <p class="text-muted small mb-2">
                                    <i class="fas fa-calendar"></i> <?php echo date('F j, Y', strtotime($event['event_date'])); ?><br>
                                    <i class="fas fa-map-marker-alt"></i> <?php echo sanitize($event['location']); ?>
                                </p>
                                
                                <p class="card-text">
                                    <?php echo sanitize(substr($event['description'], 0, 100)); ?>...
                                </p>
                                
                                <a href="event_detail.php?id=<?php echo $event['id']; ?>" 
                                   class="btn btn-outline-primary">
                                    Learn More
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- How to Help Section -->
    <section class="bg-light rounded p-4 mb-5">
        <div class="text-center mb-4">
            <h2 class="h3 text-primary">How You Can Help</h2>
            <p class="text-muted">There are many ways to support our mission</p>
        </div>
        
        <div class="row">
            <div class="col-md-3 text-center mb-3">
                <div class="mb-3">
                    <i class="fas fa-heart fa-3x text-danger"></i>
                </div>
                <h5>Adopt</h5>
                <p class="small">Give a rescued animal a forever home</p>
            </div>
            <div class="col-md-3 text-center mb-3">
                <div class="mb-3">
                    <i class="fas fa-home fa-3x text-warning"></i>
                </div>
                <h5>Foster</h5>
                <p class="small">Provide temporary care while they wait for adoption</p>
            </div>
            <div class="col-md-3 text-center mb-3">
                <div class="mb-3">
                    <i class="fas fa-hands-helping fa-3x text-success"></i>
                </div>
                <h5>Volunteer</h5>
                <p class="small">Help with daily operations and events</p>
            </div>
            <div class="col-md-3 text-center mb-3">
                <div class="mb-3">
                    <i class="fas fa-dollar-sign fa-3x text-primary"></i>
                </div>
                <h5>Donate</h5>
                <p class="small">Support our rescue and care efforts</p>
            </div>
        </div>
    </section>
</div>

<?php require_once 'includes/footer.php'; ?>