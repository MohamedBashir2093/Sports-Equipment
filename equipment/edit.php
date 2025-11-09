<?php
require_once '../includes/header.php';
require_once '../includes/db.php';

$page_title = 'Edit Equipment';

$message = '';
$messageType = '';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header('Location: index.php');
    exit;
}

// Get equipment data
try {
    $stmt = $pdo->prepare("
        SELECT e.*, c.name as category_name
        FROM equipment e
        LEFT JOIN equipment_categories c ON e.category_id = c.id
        WHERE e.id = ?
    ");
    $stmt->execute([$id]);
    $equipment = $stmt->fetch();

    if (!$equipment) {
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Error fetching equipment: " . $e->getMessage());
    $_SESSION['error_message'] = 'Equipment not found.';
    header('Location: index.php');
    exit;
}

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
                UPDATE equipment
                SET name = ?, description = ?, category_id = ?, quantity = ?,
                    condition_status = ?, location = ?, purchase_date = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $description, $category_id, $quantity, $condition_status, $location, $purchase_date, $id]);

            // Update availability if quantity changed
            updateEquipmentAvailability($pdo, $id);

            $_SESSION['success_message'] = 'Equipment updated successfully!';
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $message = 'Error updating equipment: ' . $e->getMessage();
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
    <h2><i class="fas fa-edit"></i> Edit Equipment</h2>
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
                       value="<?php echo htmlspecialchars($equipment['name']); ?>" required
                       data-field-name="Equipment name">
            </div>

            <div class="form-group">
                <label for="category_id">
                    <i class="fas fa-folder"></i> Category
                </label>
                <select id="category_id" name="category_id" class="form-control">
                    <option value="">Select Category (Optional)</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"
                                <?php echo $equipment['category_id'] == $category['id'] ? 'selected' : ''; ?>>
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
            <textarea id="description" name="description" class="form-control" rows="3"><?php echo htmlspecialchars($equipment['description']); ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="quantity">
                    <i class="fas fa-hashtag"></i> Quantity *
                </label>
                <input type="number" id="quantity" name="quantity" class="form-control"
                       min="1" value="<?php echo $equipment['quantity']; ?>" required
                       data-field-name="Quantity">
                <small class="form-text">Currently available: <?php echo $equipment['available_quantity']; ?> items</small>
            </div>

            <div class="form-group">
                <label for="condition_status">
                    <i class="fas fa-star"></i> Condition *
                </label>
                <select id="condition_status" name="condition_status" class="form-control" required>
                    <option value="excellent" <?php echo $equipment['condition_status'] == 'excellent' ? 'selected' : ''; ?>>Excellent</option>
                    <option value="good" <?php echo $equipment['condition_status'] == 'good' ? 'selected' : ''; ?>>Good</option>
                    <option value="fair" <?php echo $equipment['condition_status'] == 'fair' ? 'selected' : ''; ?>>Fair</option>
                    <option value="poor" <?php echo $equipment['condition_status'] == 'poor' ? 'selected' : ''; ?>>Poor</option>
                    <option value="damaged" <?php echo $equipment['condition_status'] == 'damaged' ? 'selected' : ''; ?>>Damaged</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="location">
                    <i class="fas fa-map-marker-alt"></i> Location
                </label>
                <input type="text" id="location" name="location" class="form-control"
                       value="<?php echo htmlspecialchars($equipment['location']); ?>"
                       placeholder="e.g., Gym Storage Room A">
            </div>

            <div class="form-group">
                <label for="purchase_date">
                    <i class="fas fa-calendar-alt"></i> Purchase Date
                </label>
                <input type="date" id="purchase_date" name="purchase_date" class="form-control"
                       value="<?php echo $equipment['purchase_date']; ?>">
            </div>
        </div>

        <!-- Equipment Status Info -->
        <div class="equipment-status">
            <h4><i class="fas fa-info-circle"></i> Current Status</h4>
            <div class="status-grid">
                <div class="status-item">
                    <span class="status-label">Status:</span>
                    <span class="status-badge status-<?php echo $equipment['status']; ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $equipment['status'])); ?>
                    </span>
                </div>
                <div class="status-item">
                    <span class="status-label">Available:</span>
                    <span class="status-value"><?php echo $equipment['available_quantity']; ?> / <?php echo $equipment['quantity']; ?></span>
                </div>
                <div class="status-item">
                    <span class="status-label">Last Updated:</span>
                    <span class="status-value"><?php echo date('M j, Y g:i A', strtotime($equipment['updated_at'])); ?></span>
                </div>
            </div>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fas fa-save"></i> Update Equipment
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

.form-text {
    display: block;
    margin-top: 0.25rem;
    font-size: 0.875rem;
    color: var(--gray-600);
}

.equipment-status {
    background: var(--gray-50);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    margin-bottom: 2rem;
    border: 1px solid var(--gray-200);
}

.equipment-status h4 {
    margin: 0 0 1rem 0;
    color: var(--gray-900);
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.status-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.status-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.status-label {
    font-weight: 600;
    color: var(--gray-700);
}

.status-value {
    color: var(--gray-900);
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
        gap: 1rem;
    }

    .status-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>