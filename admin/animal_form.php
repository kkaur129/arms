<?php
$page_title = "Animal Form";
require_once '../includes/header.php';
requireAdmin();

$pdo = getDBConnection();
$errors = [];
$success = '';

$animal_id = isset($_GET['id']) ? validateId($_GET['id']) : null;
$is_edit = $animal_id !== null;

// Initialize form data
$form_data = [
    'name' => '',
    'species' => '',
    'breed' => '',
    'age' => '',
    'description' => '',
    'category_id' => '',
    'status' => 'available',
    'slug' => '',
    'image' => ''
];

if ($is_edit) {
    // Get existing animal data
    $stmt = $pdo->prepare("SELECT * FROM animals WHERE id = :id");
    $stmt->execute([':id' => $animal_id]);
    $animal = $stmt->fetch();
    
    if (!$animal) {
        header('Location: animals.php');
        exit;
    }
    
    $form_data = $animal;
    $page_title = "Edit " . sanitize($animal['name']);
} else {
    $page_title = "Add New Animal";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize input
    $name = sanitize($_POST['name'] ?? '');
    $species = sanitize($_POST['species'] ?? '');
    $breed = sanitize($_POST['breed'] ?? '');
    $age = validateId($_POST['age'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $category_id = validateId($_POST['category_id'] ?? '');
    $status = sanitize($_POST['status'] ?? '');
    $slug = sanitize($_POST['slug'] ?? '');
    
    // Validation
    if (empty($name)) {
        $errors[] = 'Animal name is required.';
    }
    
    if (empty($species)) {
        $errors[] = 'Species is required.';
    }
    
    if (!$age || $age < 0 || $age > 30) {
        $errors[] = 'Please enter a valid age (0-30 years).';
    }
    
    if (empty($description)) {
        $errors[] = 'Description is required.';
    }
    
    if (!$category_id) {
        $errors[] = 'Please select a category.';
    }
    
    if (!in_array($status, ['available', 'adopted', 'foster', 'medical'])) {
        $errors[] = 'Please select a valid status.';
    }
    
    if (empty($slug)) {
        $slug = createSlug($name . ' ' . $species);
    } else {
        $slug = createSlug($slug);
    }
    
    // Check for duplicate slug
    $slug_check_sql = "SELECT id FROM animals WHERE slug = :slug";
    if ($is_edit) {
        $slug_check_sql .= " AND id != :animal_id";
    }
    $slug_stmt = $pdo->prepare($slug_check_sql);
    $slug_params = [':slug' => $slug];
    if ($is_edit) {
        $slug_params[':animal_id'] = $animal_id;
    }
    $slug_stmt->execute($slug_params);
    if ($slug_stmt->fetch()) {
        $slug = $slug . '-' . time(); // Make unique
    }
    
    // Handle image upload
    $image_filename = $is_edit ? $form_data['image'] : '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_file = $_FILES['image'];
        
        // Validate image
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_info = finfo_open(FILEINFO_MIME_TYPE);
        $file_type = finfo_file($file_info, $upload_file['tmp_name']);
        finfo_close($file_info);
        
        if (!in_array($file_type, $allowed_types)) {
            $errors[] = 'Please upload a valid image file (JPEG, PNG, or GIF).';
        } elseif ($upload_file['size'] > MAX_FILE_SIZE) {
            $errors[] = 'Image file is too large. Maximum size is 2MB.';
        } else {
            // Generate unique filename
            $extension = pathinfo($upload_file['name'], PATHINFO_EXTENSION);
            $image_filename = uniqid('animal_') . '.' . $extension;
            $upload_path = '../uploads/' . $image_filename;
            
            if (!move_uploaded_file($upload_file['tmp_name'], $upload_path)) {
                $errors[] = 'Failed to upload image.';
                $image_filename = $is_edit ? $form_data['image'] : '';
            } else {
                // Delete old image if editing
                if ($is_edit && $form_data['image'] && $form_data['image'] !== $image_filename) {
                    $old_path = '../uploads/' . $form_data['image'];
                    if (file_exists($old_path)) {
                        unlink($old_path);
                    }
                }
            }
        }
    }
    
    // Handle image deletion
    if (isset($_POST['delete_image']) && $is_edit && $form_data['image']) {
        $old_path = '../uploads/' . $form_data['image'];
        if (file_exists($old_path)) {
            unlink($old_path);
        }
        $image_filename = '';
    }
    
    // Save to database if no errors
    if (empty($errors)) {
        if ($is_edit) {
            $sql = "UPDATE animals SET 
                    name = :name, species = :species, breed = :breed, age = :age, 
                    description = :description, category_id = :category_id, status = :status, 
                    slug = :slug, image = :image, updated_at = CURRENT_TIMESTAMP
                    WHERE id = :id";
            $params = [
                ':name' => $name,
                ':species' => $species,
                ':breed' => $breed,
                ':age' => $age,
                ':description' => $description,
                ':category_id' => $category_id,
                ':status' => $status,
                ':slug' => $slug,
                ':image' => $image_filename,
                ':id' => $animal_id
            ];
        } else {
            $sql = "INSERT INTO animals (name, species, breed, age, description, category_id, status, slug, image) 
                    VALUES (:name, :species, :breed, :age, :description, :category_id, :status, :slug, :image)";
            $params = [
                ':name' => $name,
                ':species' => $species,
                ':breed' => $breed,
                ':age' => $age,
                ':description' => $description,
                ':category_id' => $category_id,
                ':status' => $status,
                ':slug' => $slug,
                ':image' => $image_filename
            ];
        }
        
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute($params)) {
            $success = $is_edit ? 'Animal updated successfully!' : 'Animal added successfully!';
            if (!$is_edit) {
                header('Location: animals.php?success=' . urlencode($success));
                exit;
            }
        } else {
            $errors[] = 'Database error occurred. Please try again.';
        }
    }
}

// Get categories
$cat_stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categories = $cat_stmt->fetchAll();
?>

<div class="container my-4">
    <div class="row">
        <div class="col-md-8">
            <h1 class="h2 text-primary"><?php echo $page_title; ?></h1>
            <p class="text-muted">
                <?php echo $is_edit ? 'Update animal information' : 'Add a new animal to the rescue database'; ?>
            </p>
        </div>
        <div class="col-md-4 text-end">
            <a href="animals.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back to Animals
            </a>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Animal Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo sanitize($form_data['name']); ?>" 
                                           required maxlength="100"
                                           onkeyup="generateSlug(this, 'slug')">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="species" class="form-label">Species *</label>
                                    <input type="text" class="form-control" id="species" name="species" 
                                           value="<?php echo sanitize($form_data['species']); ?>" 
                                           required maxlength="50"
                                           placeholder="e.g., Dog, Cat, Rabbit">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="breed" class="form-label">Breed</label>
                                    <input type="text" class="form-control" id="breed" name="breed" 
                                           value="<?php echo sanitize($form_data['breed']); ?>" 
                                           maxlength="100"
                                           placeholder="e.g., Golden Retriever, Persian">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="age" class="form-label">Age (years) *</label>
                                    <input type="number" class="form-control" id="age" name="age" 
                                           value="<?php echo $form_data['age']; ?>" 
                                           required min="0" max="30">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category_id" class="form-label">Category *</label>
                                    <select class="form-select" id="category_id" name="category_id" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>"
                                                    <?php echo $form_data['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                                                <?php echo sanitize($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status *</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="available" <?php echo $form_data['status'] === 'available' ? 'selected' : ''; ?>>Available for Adoption</option>
                                        <option value="foster" <?php echo $form_data['status'] === 'foster' ? 'selected' : ''; ?>>In Foster Care</option>
                                        <option value="adopted" <?php echo $form_data['status'] === 'adopted' ? 'selected' : ''; ?>>Adopted</option>
                                        <option value="medical" <?php echo $form_data['status'] === 'medical' ? 'selected' : ''; ?>>Medical Care</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description *</label>
                            <textarea class="form-control" id="description" name="description" 
                                      rows="5" required maxlength="2000"
                                      placeholder="Describe the animal's personality, needs, and any special requirements..."><?php echo sanitize($form_data['description']); ?></textarea>
                            <div class="form-text">
                                <span id="char-count">0</span>/2000 characters
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="slug" class="form-label">URL Slug</label>
                            <input type="text" class="form-control" id="slug" name="slug" 
                                   value="<?php echo sanitize($form_data['slug']); ?>" 
                                   maxlength="150"
                                   placeholder="auto-generated-from-name">
                            <div class="form-text">
                                SEO-friendly URL. Leave blank to auto-generate from name.
                            </div>
                        </div>

                        <!-- Image Upload Section -->
                        <div class="mb-4">
                            <label class="form-label">Animal Photo</label>
                            
                            <?php if ($is_edit && $form_data['image']): ?>
                                <div class="current-image mb-3">
                                    <p class="text-muted mb-2">Current Image:</p>
                                    <img src="../uploads/<?php echo sanitize($form_data['image']); ?>" 
                                         alt="Current image" class="img-thumbnail" style="max-width: 200px;">
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" id="delete_image" name="delete_image">
                                        <label class="form-check-label text-danger" for="delete_image">
                                            Delete current image
                                        </label>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <input type="file" class="form-control" id="image" name="image" 
                                   accept="image/jpeg,image/png,image/gif">
                            <div class="form-text">
                                Upload a JPEG, PNG, or GIF image. Maximum size: 2MB.
                                <?php echo $is_edit ? 'Leave blank to keep current image.' : ''; ?>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> 
                                <?php echo $is_edit ? 'Update Animal' : 'Add Animal'; ?>
                            </button>
                            
                            <a href="animals.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            
                            <?php if ($is_edit): ?>
                                <a href="../animal_detail.php?id=<?php echo $animal_id; ?>" 
                                   class="btn btn-outline-info" target="_blank">
                                    <i class="fas fa-eye"></i> View Public Page
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-info-circle"></i> Tips
                    </h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <i class="fas fa-check text-success"></i>
                            <strong>Name:</strong> Use the animal's actual name
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success"></i>
                            <strong>Description:</strong> Include personality, needs, and special requirements
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success"></i>
                            <strong>Photo:</strong> Clear, well-lit photos work best
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success"></i>
                            <strong>Status:</strong> Update regularly as situations change
                        </li>
                    </ul>
                    
                    <hr>
                    
                    <h6 class="text-muted">Need a new category?</h6>
                    <a href="categories.php" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-plus"></i> Manage Categories
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Character counter for description
document.getElementById('description').addEventListener('input', function() {
    const count = this.value.length;
    document.getElementById('char-count').textContent = count;
    
    if (count > 1800) {
        document.getElementById('char-count').className = 'text-warning';
    } else if (count > 1900) {
        document.getElementById('char-count').className = 'text-danger';
    } else {
        document.getElementById('char-count').className = '';
    }
});

// Initialize character count
document.getElementById('description').dispatchEvent(new Event('input'));

// Image preview
document.getElementById('image').addEventListener('change', function() {
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            // Remove existing preview
            const existingPreview = document.getElementById('image-preview');
            if (existingPreview) {
                existingPreview.remove();
            }
            
            // Create new preview
            const preview = document.createElement('div');
            preview.id = 'image-preview';
            preview.className = 'mt-2';
            preview.innerHTML = `
                <p class="text-muted mb-1">Preview:</p>
                <img src="${e.target.result}" class="img-thumbnail" style="max-width: 200px;">
            `;
            
            document.getElementById('image').parentNode.appendChild(preview);
        };
        reader.readAsDataURL(file);
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>