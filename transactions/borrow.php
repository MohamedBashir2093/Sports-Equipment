<?php
require_once '../includes/header.php';
require_once '../includes/db.php';

$page_title = 'Record Equipment Borrowing';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $equipment_id = (int)$_POST['equipment_id'];
    $borrower_id = (int)$_POST['borrower_id'];
    $quantity_borrowed = (int)$_POST['quantity_borrowed'];
    $borrowed_date = $_POST['borrowed_date'];
    $expected_return_date = $_POST['expected_return_date'];
    $notes = trim($_POST['notes']);

    // Validation
    if (!$equipment_id || !$borrower_id || !$quantity_borrowed || empty($borrowed_date) || empty($expected_return_date)) {
        $message = 'Please fill in all required fields.';
        $messageType = 'error';
    } elseif (strtotime($expected_return_date) <= strtotime($borrowed_date)) {
        $message = 'Expected return date must be after the borrowed date.';
        $messageType = 'error';
    } elseif ($quantity_borrowed < 1) {
        $message = 'Quantity must be at least 1.';
        $messageType = 'error';
    } else {
        try {
            // Check equipment availability
            $stmt = $pdo->prepare("SELECT available_quantity, status FROM equipment WHERE id = ?");
            $stmt->execute([$equipment_id]);
            $equipment = $stmt->fetch();

            if (!$equipment) {
                $message = 'Equipment not found.';
                $messageType = 'error';
            } elseif ($equipment['available_quantity'] < $quantity_borrowed) {
                $message = "Not enough equipment available. Only {$equipment['available_quantity']} items available.";
                $messageType = 'error';
            } elseif ($equipment['status'] == 'unavailable') {
                $message = 'This equipment is currently unavailable for borrowing.';
                $messageType = 'error';
            } else {
                // Record the transaction
                $stmt = $pdo->prepare("
                    INSERT INTO transactions
                    (equipment_id, borrower_id, quantity_borrowed, borrowed_date, expected_return_date, status, notes, issued_by)
                    VALUES (?, ?, ?, ?, ?, 'borrowed', ?, ?)
                ");
                $stmt->execute([$equipment_id, $borrower_id, $quantity_borrowed, $borrowed_date, $expected_return_date, $notes, $_SESSION['user_id']]);

                // Update equipment availability
                updateEquipmentAvailability($pdo, $equipment_id);

                $_SESSION['success_message'] = 'Equipment borrowing recorded successfully!';
                header('Location: index.php');
                exit;
            }
        } catch (PDOException $e) {
            $message = 'Error recording borrowing: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get available equipment
try {
    $equipment_stmt = $pdo->prepare("
        SELECT e.id, e.name, e.available_quantity, c.name as category_name
        FROM equipment e
        LEFT JOIN equipment_categories c ON e.category_id = c.id
        WHERE e.status != 'unavailable' AND e.available_quantity > 0
        ORDER BY e.name
    ");
    $equipment_stmt->execute();
    $equipment_list = $equipment_stmt->fetchAll();
} catch (PDOException $e) {
    $equipment_list = [];
}

// Get all borrowers
try {
    $borrowers_stmt = $pdo->query("SELECT id, name, class, student_id FROM borrowers ORDER BY name");
    $borrowers_list = $borrowers_stmt->fetchAll();
} catch (PDOException $e) {
    $borrowers_list = [];
}
?>

<div class="page-header">
    <h2><i class="fas fa-hand-holding"></i> Record Equipment Borrowing</h2>
    <a href="index.php" class="btn btn-secondary">Back to Transactions</a>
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
                <label for="equipment_id">
                    <i class="fas fa-tools"></i> Equipment *
                </label>
                <select id="equipment_id" name="equipment_id" class="form-control" required
                        data-field-name="Equipment">
                    <option value="">Select Equipment</option>
                    <?php foreach ($equipment_list as $equipment): ?>
                        <option value="<?php echo $equipment['id']; ?>">
                            <?php echo htmlspecialchars($equipment['name']); ?>
                            <?php if ($equipment['category_name']): ?>
                                (<?php echo htmlspecialchars($equipment['category_name']); ?>)
                            <?php endif; ?>
                            - <?php echo $equipment['available_quantity']; ?> available
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (empty($equipment_list)): ?>
                    <small class="form-text text-danger">No equipment available for borrowing.</small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="borrower_id">
                    <i class="fas fa-user"></i> Student *
                </label>
                <select id="borrower_id" name="borrower_id" class="form-control" required
                        data-field-name="Student">
                    <option value="">Select Student</option>
                    <?php foreach ($borrowers_list as $borrower): ?>
                        <option value="<?php echo $borrower['id']; ?>">
                            <?php echo htmlspecialchars($borrower['name']); ?>
                            (<?php echo htmlspecialchars($borrower['class']); ?>)
                            <?php if ($borrower['student_id']): ?>
                                - ID: <?php echo htmlspecialchars($borrower['student_id']); ?>
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="quantity_borrowed">
                    <i class="fas fa-hashtag"></i> Quantity to Borrow *
                </label>
                <input type="number" id="quantity_borrowed" name="quantity_borrowed" class="form-control"
                       min="1" value="1" required data-field-name="Quantity">
                <small class="form-text">Number of items to borrow</small>
            </div>

            <div class="form-group">
                <label for="borrowed_date">
                    <i class="fas fa-calendar-alt"></i> Borrowed Date *
                </label>
                <input type="date" id="borrowed_date" name="borrowed_date" class="form-control" required
                       data-field-name="Borrowed date">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="expected_return_date">
                    <i class="fas fa-calendar-check"></i> Expected Return Date *
                </label>
                <input type="date" id="expected_return_date" name="expected_return_date" class="form-control" required
                       data-field-name="Expected return date">
            </div>

            <div class="form-group">
                <!-- Empty column for alignment -->
            </div>
        </div>

        <div class="form-group">
            <label for="notes">
                <i class="fas fa-sticky-note"></i> Notes
            </label>
            <textarea id="notes" name="notes" class="form-control" rows="3"
                      placeholder="Optional notes about the borrowing..."></textarea>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fas fa-save"></i> Record Borrowing
            </button>
            <a href="index.php" class="btn btn-secondary btn-lg">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<!-- Equipment Availability Info -->
<?php if (!empty($equipment_list)): ?>
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-info-circle"></i> Available Equipment</h3>
    </div>
    <div class="equipment-grid">
        <?php foreach ($equipment_list as $equipment): ?>
            <div class="equipment-item">
                <div class="equipment-name"><?php echo htmlspecialchars($equipment['name']); ?></div>
                <div class="equipment-meta">
                    <?php if ($equipment['category_name']): ?>
                        <span class="category"><?php echo htmlspecialchars($equipment['category_name']); ?></span>
                    <?php endif; ?>
                    <span class="availability"><?php echo $equipment['available_quantity']; ?> available</span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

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

.text-danger {
    color: var(--danger-color) !important;
}

.equipment-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 1rem;
    padding: 1.5rem;
}

.equipment-item {
    background: var(--gray-50);
    border-radius: var(--border-radius);
    padding: 1rem;
    border: 1px solid var(--gray-200);
}

.equipment-name {
    font-weight: 600;
    color: var(--gray-900);
    margin-bottom: 0.5rem;
}

.equipment-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.875rem;
}

.category {
    background: var(--primary-color);
    color: var(--white);
    padding: 0.25rem 0.5rem;
    border-radius: 9999px;
    font-size: 0.75rem;
}

.availability {
    color: var(--success-color);
    font-weight: 600;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
        gap: 1rem;
    }

    .equipment-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>