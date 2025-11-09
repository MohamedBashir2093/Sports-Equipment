<?php
require_once '../includes/header.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';

$page_title = 'Equipment Management';

// Handle search and filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$condition_filter = isset($_GET['condition']) ? $_GET['condition'] : '';

// Build WHERE clause
$where = [];
$params = [];

if (!empty($search)) {
    $where[] = "(e.name LIKE ? OR e.description LIKE ? OR e.location LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}

if (!empty($category_filter)) {
    $where[] = "e.category_id = ?";
    $params[] = $category_filter;
}

if (!empty($status_filter)) {
    $where[] = "e.status = ?";
    $params[] = $status_filter;
}

if (!empty($condition_filter)) {
    $where[] = "e.condition_status = ?";
    $params[] = $condition_filter;
}

$whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Get equipment with category info
$query = "
    SELECT e.*, c.name as category_name
    FROM equipment e
    LEFT JOIN equipment_categories c ON e.category_id = c.id
    $whereClause
    ORDER BY e.name ASC
";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $equipment = $stmt->fetchAll();

    // Get categories for filter dropdown
    $categories = $pdo->query("SELECT * FROM equipment_categories ORDER BY name")->fetchAll();

    // Get statistics
    $stats = $pdo->query("
        SELECT
            COUNT(*) as total_items,
            SUM(quantity) as total_quantity,
            SUM(available_quantity) as available_quantity,
            COUNT(CASE WHEN status = 'unavailable' THEN 1 END) as unavailable_count
        FROM equipment
    ")->fetch();

} catch (PDOException $e) {
    error_log("Equipment list error: " . $e->getMessage());
    $_SESSION['error_message'] = 'Error loading equipment data.';
    $equipment = [];
    $categories = [];
    $stats = null;
}
?>

<div class="page-header">
    <div>
        <h2><i class="fas fa-tools"></i> Equipment Management</h2>
        <p class="page-subtitle">Manage sports equipment inventory and availability</p>
    </div>
    <div class="page-actions">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Equipment
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-icon primary">
            <i class="fas fa-boxes"></i>
        </div>
        <div class="stat-card-title">Total Equipment</div>
        <div class="stat-card-value"><?php echo $stats ? $stats['total_items'] : 0; ?></div>
        <div class="stat-card-change">different items</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon success">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-card-title">Available Items</div>
        <div class="stat-card-value"><?php echo $stats ? $stats['available_quantity'] : 0; ?></div>
        <div class="stat-card-change">ready for borrowing</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon warning">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-card-title">Total Quantity</div>
        <div class="stat-card-value"><?php echo $stats ? $stats['total_quantity'] : 0; ?></div>
        <div class="stat-card-change">items in inventory</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon danger">
            <i class="fas fa-times-circle"></i>
        </div>
        <div class="stat-card-title">Unavailable</div>
        <div class="stat-card-value"><?php echo $stats ? $stats['unavailable_count'] : 0; ?></div>
        <div class="stat-card-change">items out of service</div>
    </div>
</div>

<!-- Search and Filters -->
<div class="search-filters">
    <form method="GET" action="">
        <div class="search-group">
            <input type="text" name="search" class="search-input" placeholder="Search equipment..."
                   value="<?php echo htmlspecialchars($search); ?>">
        </div>

        <select name="category" class="form-control">
            <option value="">All Categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?php echo $category['id']; ?>"
                        <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($category['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="status" class="form-control">
            <option value="">All Status</option>
            <option value="available" <?php echo $status_filter == 'available' ? 'selected' : ''; ?>>Available</option>
            <option value="partially_available" <?php echo $status_filter == 'partially_available' ? 'selected' : ''; ?>>Partially Available</option>
            <option value="unavailable" <?php echo $status_filter == 'unavailable' ? 'selected' : ''; ?>>Unavailable</option>
        </select>

        <select name="condition" class="form-control">
            <option value="">All Conditions</option>
            <option value="excellent" <?php echo $condition_filter == 'excellent' ? 'selected' : ''; ?>>Excellent</option>
            <option value="good" <?php echo $condition_filter == 'good' ? 'selected' : ''; ?>>Good</option>
            <option value="fair" <?php echo $condition_filter == 'fair' ? 'selected' : ''; ?>>Fair</option>
            <option value="poor" <?php echo $condition_filter == 'poor' ? 'selected' : ''; ?>>Poor</option>
            <option value="damaged" <?php echo $condition_filter == 'damaged' ? 'selected' : ''; ?>>Damaged</option>
        </select>

        <button type="submit" class="btn btn-primary">
            <i class="fas fa-search"></i> Filter
        </button>

        <?php if (!empty($search) || !empty($category_filter) || !empty($status_filter) || !empty($condition_filter)): ?>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> Clear
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- Equipment Table -->
<div class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th data-sort="name">Equipment</th>
                    <th data-sort="category">Category</th>
                    <th data-sort="quantity">Quantity</th>
                    <th data-sort="available">Available</th>
                    <th data-sort="status">Status</th>
                    <th data-sort="condition">Condition</th>
                    <th data-sort="location">Location</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($equipment)): ?>
                    <?php foreach ($equipment as $item): ?>
                        <tr>
                            <td>
                                <div class="equipment-info">
                                    <div class="equipment-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                    <?php if ($item['description']): ?>
                                        <div class="equipment-description"><?php echo htmlspecialchars(substr($item['description'], 0, 50)); ?>...</div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($item['category_name'] ?: 'Uncategorized'); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><?php echo $item['available_quantity']; ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $item['status']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $item['status'])); ?>
                                </span>
                            </td>
                            <td>
                                <span class="condition-<?php echo $item['condition_status']; ?>">
                                    <?php echo ucfirst($item['condition_status']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($item['location'] ?: 'Not specified'); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="../transactions/borrow.php?equipment_id=<?php echo $item['id']; ?>" class="btn btn-sm btn-success" title="Borrow">
                                        <i class="fas fa-hand-holding"></i>
                                    </a>
                                    <?php if (canDeleteEquipment()): ?>
                                        <button type="button" class="btn btn-sm btn-danger delete-equipment" title="Delete"
                                                data-id="<?php echo $item['id']; ?>" data-name="<?php echo htmlspecialchars($item['name']); ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No equipment found matching your criteria.</p>
                            <?php if (!empty($search) || !empty($category_filter) || !empty($status_filter) || !empty($condition_filter)): ?>
                                <a href="index.php" class="btn btn-secondary">Clear filters</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.page-subtitle {
    color: var(--gray-600);
    margin: 0.5rem 0 0 0;
    font-size: 0.875rem;
}

.search-filters {
    background: var(--white);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--shadow);
    border: 1px solid var(--gray-200);
    margin-bottom: 2rem;
}

.search-filters form {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr auto auto;
    gap: 1rem;
    align-items: end;
}

.equipment-info {
    max-width: 200px;
}

.equipment-name {
    font-weight: 600;
    color: var(--gray-900);
    margin-bottom: 0.25rem;
}

.equipment-description {
    font-size: 0.875rem;
    color: var(--gray-600);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.action-buttons {
    display: flex;
    gap: 0.5rem;
}

.empty-state {
    text-align: center;
    padding: 3rem 1rem;
    color: var(--gray-500);
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}

/* Delete confirmation modal */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
}

.modal-content {
    background-color: var(--white);
    margin: 15% auto;
    padding: 2rem;
    border-radius: var(--border-radius);
    width: 90%;
    max-width: 400px;
    box-shadow: var(--shadow-lg);
}

.modal-header {
    text-align: center;
    margin-bottom: 1.5rem;
}

.modal-header h3 {
    color: var(--danger-color);
    margin-bottom: 0.5rem;
}

.modal-body {
    text-align: center;
}

.modal-footer {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-top: 1.5rem;
}

@media (max-width: 768px) {
    .search-filters form {
        grid-template-columns: 1fr;
        gap: 1rem;
    }

    .table-responsive {
        font-size: 0.875rem;
    }

    table th,
    table td {
        padding: 0.75rem 0.5rem;
    }

    .equipment-info {
        max-width: 150px;
    }

    .modal-content {
        margin: 30% auto;
        padding: 1.5rem;
    }
}
</style>

<!-- Delete Confirmation Modal -->
<div id="delete-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h3>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete <strong id="delete-item-name"></strong>?</p>
            <p class="text-danger">This action cannot be undone.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
            <button type="button" class="btn btn-danger" id="confirm-delete">Delete</button>
        </div>
    </div>
</div>

<script>
let deleteItemId = null;

document.addEventListener('DOMContentLoaded', function() {
    // Delete equipment functionality
    const deleteButtons = document.querySelectorAll('.delete-equipment');
    const deleteModal = document.getElementById('delete-modal');
    const deleteItemName = document.getElementById('delete-item-name');
    const confirmDeleteBtn = document.getElementById('confirm-delete');

    deleteButtons.forEach(button => {
        button.addEventListener('click', function() {
            deleteItemId = this.getAttribute('data-id');
            const itemName = this.getAttribute('data-name');
            deleteItemName.textContent = itemName;
            deleteModal.style.display = 'block';
        });
    });

    // Confirm delete
    confirmDeleteBtn.addEventListener('click', function() {
        if (deleteItemId) {
            // Create form and submit
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'delete.php';

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'equipment_id';
            input.value = deleteItemId;

            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        }
    });

    // Close modal when clicking outside
    deleteModal.addEventListener('click', function(e) {
        if (e.target === deleteModal) {
            closeDeleteModal();
        }
    });
});

function closeDeleteModal() {
    document.getElementById('delete-modal').style.display = 'none';
    deleteItemId = null;
}
</script>

<?php include '../includes/footer.php'; ?>