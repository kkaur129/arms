<?php
$page_title = "Events";
require_once 'includes/header.php';

$pdo = getDBConnection();

// Get upcoming and past events
$upcoming_stmt = $pdo->query("
    SELECT * FROM events 
    WHERE event_date >= CURDATE() 
    ORDER BY event_date ASC
");
$upcoming_events = $upcoming_stmt->fetchAll();

$past_stmt = $pdo->query("
    SELECT * FROM events 
    WHERE event_date < CURDATE() 
    ORDER BY event_date DESC 
    LIMIT 6
");
$past_events = $past_stmt->fetchAll();
?>

<div class="container my-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h2 text-primary">Rescue Events</h1>
            <p class="text-muted">Join us at our community events and help make a difference</p>
        </div>
    </div>

    <!-- Upcoming Events -->
    <section class="mb-5">
        <h2 class="h3 text-primary mb-4">
            <i class="fas fa-calendar-plus"></i> Upcoming Events
        </h2>
        
        <?php if (empty($upcoming_events)): ?>
            <div class="alert alert-info text-center py-5">
                <i class="fas fa-calendar fa-3x mb-3 text-muted"></i>
                <h4>No upcoming events scheduled</h4>
                <p>Check back soon for new events, or follow us on social media for announcements!</p>
                
                <div class="mt-4">
                    <a href="animals.php" class="btn btn-primary me-2">
                        <i class="fas fa-paw"></i> Browse Available Pets
                    </a>
                    <a href="register.php" class="btn btn-outline-primary">
                        <i class="fas fa-bell"></i> Get Notifications
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($upcoming_events as $event): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100 border-primary border-2">
                            <div class="card-header bg-primary text-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><?php echo sanitize($event['title']); ?></h5>
                                    <span class="badge bg-light text-primary">
                                        <?php echo date('M j', strtotime($event['event_date'])); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <div class="mb-3">
                                    <p class="text-muted mb-1">
                                        <i class="fas fa-calendar"></i> 
                                        <strong><?php echo date('l, F j, Y', strtotime($event['event_date'])); ?></strong>
                                    </p>
                                    <p class="text-muted mb-0">
                                        <i class="fas fa-map-marker-alt"></i> 
                                        <?php echo sanitize($event['location']); ?>
                                    </p>
                                </div>
                                
                                <p class="card-text"><?php echo nl2br(sanitize($event['description'])); ?></p>
                                
                                <div class="mt-auto">
                                    <a href="event_detail.php?id=<?php echo $event['id']; ?>" 
                                       class="btn btn-primary">
                                        <i class="fas fa-info-circle"></i> Learn More
                                    </a>
                                    
                                    <button class="btn btn-outline-success" 
                                            onclick="shareEvent(<?php echo $event['id']; ?>, '<?php echo sanitize($event['title']); ?>')">
                                        <i class="fas fa-share"></i> Share
                                    </button>
                                </div>
                            </div>
                            
                            <div class="card-footer bg-transparent">
                                <small class="text-muted">
                                    <?php
                                    $days_until = ceil((strtotime($event['event_date']) - time()) / 86400);
                                    if ($days_until == 0) {
                                        echo "Today!";
                                    } elseif ($days_until == 1) {
                                        echo "Tomorrow";
                                    } else {
                                        echo "In $days_until days";
                                    }
                                    ?>
                                </small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Call to Action -->
    <section class="bg-light rounded p-4 mb-5">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h3 class="text-primary mb-2">Want to Help at Events?</h3>
                <p class="mb-0">
                    We're always looking for volunteers to help with our events. Whether it's helping with setup, 
                    greeting visitors, or sharing your love of animals, every bit of help makes a difference!
                </p>
            </div>
            <div class="col-md-4 text-center">
                <a href="register.php" class="btn btn-success btn-lg">
                    <i class="fas fa-hands-helping"></i> Volunteer Today
                </a>
            </div>
        </div>
    </section>

    <!-- Past Events -->
    <?php if (!empty($past_events)): ?>
        <section>
            <h2 class="h3 text-muted mb-4">
                <i class="fas fa-calendar-check"></i> Recent Events
            </h2>
            
            <div class="row">
                <?php foreach ($past_events as $event): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title"><?php echo sanitize($event['title']); ?></h5>
                                    <span class="badge bg-secondary">
                                        <?php echo date('M j', strtotime($event['event_date'])); ?>
                                    </span>
                                </div>
                                
                                <div class="mb-3">
                                    <p class="text-muted mb-1">
                                        <i class="fas fa-calendar"></i> 
                                        <?php echo date('F j, Y', strtotime($event['event_date'])); ?>
                                    </p>
                                    <p class="text-muted mb-0">
                                        <i class="fas fa-map-marker-alt"></i> 
                                        <?php echo sanitize($event['location']); ?>
                                    </p>
                                </div>
                                
                                <p class="card-text">
                                    <?php echo sanitize(substr($event['description'], 0, 120)); ?>
                                    <?php if (strlen($event['description']) > 120): ?>...<?php endif; ?>
                                </p>
                            </div>
                            
                            <div class="card-footer bg-transparent">
                                <small class="text-muted">
                                    <i class="fas fa-check-circle text-success"></i> Completed
                                </small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Event Types Info -->
    <section class="mt-5">
        <div class="card">
            <div class="card-body">
                <h4 class="text-primary mb-4">Types of Events We Host</h4>
                
                <div class="row">
                    <div class="col-md-3 text-center mb-3">
                        <div class="mb-3">
                            <i class="fas fa-heart fa-2x text-danger"></i>
                        </div>
                        <h5>Adoption Fairs</h5>
                        <p class="small text-muted">Meet adoptable animals and find your perfect companion</p>
                    </div>
                    
                    <div class="col-md-3 text-center mb-3">
                        <div class="mb-3">
                            <i class="fas fa-graduation-cap fa-2x text-primary"></i>
                        </div>
                        <h5>Training Workshops</h5>
                        <p class="small text-muted">Learn about pet care, training, and responsible ownership</p>
                    </div>
                    
                    <div class="col-md-3 text-center mb-3">
                        <div class="mb-3">
                            <i class="fas fa-dollar-sign fa-2x text-success"></i>
                        </div>
                        <h5>Fundraisers</h5>
                        <p class="small text-muted">Support our mission through community fundraising events</p>
                    </div>
                    
                    <div class="col-md-3 text-center mb-3">
                        <div class="mb-3">
                            <i class="fas fa-users fa-2x text-info"></i>
                        </div>
                        <h5>Community Days</h5>
                        <p class="small text-muted">Build awareness and connect with fellow animal lovers</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
function shareEvent(eventId, eventTitle) {
    if (navigator.share) {
        navigator.share({
            title: eventTitle + ' - Paws & Claws Event',
            text: 'Join us at ' + eventTitle + '!',
            url: window.location.origin + '/arms/event_detail.php?id=' + eventId
        });
    } else {
        // Fallback: copy URL to clipboard
        const url = window.location.origin + '/arms/event_detail.php?id=' + eventId;
        navigator.clipboard.writeText(url).then(function() {
            alert('Event URL copied to clipboard!');
        });
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>