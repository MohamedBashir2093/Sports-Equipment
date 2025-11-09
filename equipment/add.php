<?php
require_once '../includes/header.php';
require_once '../includes/db.php';

$page_title = 'Add Equipment';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $quantity = (int)$_POST['quantity'];
    $condition_status = $_POST['condition_status'];
    $location = trim($_POST['location']);
    $purchase_date = !empty($_POST['purchase_date']) ? $_POST['purchase_date'] : null;

    // Validation
    if (empty($name) || $quantity < 1) {
        $message = 'Please provide a valid equipment name and quantity (at least 1).';
        $messageType = 'error';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO equipment
                (name, description, category_id, quantity, available_quantity, condition_status, location, purchase_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $description, $category_id, $quantity, $quantity, $condition_status, $location, $purchase_date]);

            $_SESSION['success_message'] = 'Equipment added successfully!';
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $message = 'Error adding equipment: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get categories for dropdown
try {
    $categories = $pdo->query("SELECT * FROM equipment_categories ORDER BY name")->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}
?>

<div class="page-header">
    <h2><i class="fas fa-plus-circle"></i> Add New Equipment</h2>
    <a href="index.php" class="btn btn-secondary">Back to Equipment List</a>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType == 'success' ? 'success' : 'danger'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="" data-validate="true">
        <div class="form-row">
            <div class="form-group">
                <label for="name">
                    <i class="fas fa-tag"></i> Equipment Name *
                </label>
                <input type="text" id="name" name="name" class="form-control"
                       placeholder="e.g., Basketball, Tennis Racket" required
                       data-field-name="Equipment name">
            </div>

            <div class="form-group">
                <label for="category_id">
                    <i class="fas fa-folder"></i> Category
                </label>
                <select id="category_id" name="category_id" class="form-control">
                    <option value="">Select Category (Optional)</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>">
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="description">
                <i class="fas fa-align-left"></i> Description
            </label>
            <textarea id="description" name="description" class="form-control" rows="3"
                      placeholder="Detailed description of the equipment..."></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="quantity">
                    <i class="fas fa-hashtag"></i> Quantity *
                </label>
                <input type="number" id="quantity" name="quantity" class="form-control"
                       min="1" value="1" required data-field-name="Quantity">
            </div>

            <div class="form-group">
                <label for="condition_status">
                    <i class="fas fa-star"></i> Condition *
                </label>
                <select id="condition_status" name="condition_status" class="form-control" required>
                    <option value="excellent">Excellent</option>
                    <option value="good" selected>Good</option>
                    <option value="fair">Fair</option>
                    <option value="poor">Poor</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="location">
                    <i class="fas fa-map-marker-alt"></i> Location
                </label>
                <input type="text" id="location" name="location" class="form-control"
                       placeholder="e.g., Gym Storage Room A">
            </div>

            <div class="form-group">
                <label for="purchase_date">
                    <i class="fas fa-calendar-alt"></i> Purchase Date
                </label>
                <input type="date" id="purchase_date" name="purchase_date" class="form-control">
            </div>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fas fa-save"></i> Add Equipment
            </button>
            <a href="index.php" class="btn btn-secondary btn-lg">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<style>
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
}
</style>

<?php include '../includes/footer.php'; ?>