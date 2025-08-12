</main>

    <footer class="mt-5 py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5><i class="fas fa-paw"></i> Paws & Claws Animal Rescue</h5>
                    <p>Dedicated to finding loving homes for rescued animals in Winnipeg and surrounding communities.</p>
                </div>
                <div class="col-md-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="animals.php" class="text-white-50">Available Pets</a></li>
                        <li><a href="events.php" class="text-white-50">Upcoming Events</a></li>
                        <li><a href="categories.php" class="text-white-50">Pet Categories</a></li>
                        <li><a href="register.php" class="text-white-50">Volunteer</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Contact Info</h5>
                    <p class="mb-1"><i class="fas fa-map-marker-alt"></i> Winnipeg, Manitoba</p>
                    <p class="mb-1"><i class="fas fa-phone"></i> (204) 555-PAWS</p>
                    <p><i class="fas fa-envelope"></i> info@pawsandclaws.org</p>
                </div>
            </div>
            <hr class="my-4">
            <div class="text-center">
                <p>&copy; <?php echo date('Y'); ?> Paws & Claws Animal Rescue. All rights reserved. | Built with ❤️ for animals</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script>
        // Fade out alert messages after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
        
        // Confirm delete actions
        function confirmDelete(message) {
            return confirm(message || 'Are you sure you want to delete this item?');
        }
        
        // Auto-generate slug from title
        function generateSlug(input, targetId) {
            const slug = input.value
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9\s-]/g, '')
                .replace(/\s+/g, '-');
            document.getElementById(targetId).value = slug;
        }
    </script>
</body>
</html>