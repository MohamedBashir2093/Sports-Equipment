<?php
require_once '../includes/header.php';
require_once '../includes/db.php';

$page_title = 'Record Equipment Return';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $transaction_id = (int)$_POST['transaction_id'];
    $actual_return_date = $_POST['actual_return_date'];
    $condition_on_return = $_POST['condition_on_return'];
    $return_notes = trim($_POST['return_notes']);

    // Validation
    if (!$transaction_id || empty($actual_return_date)) {
        $message = 'Please fill in all required fields.';
        $messageType = 'error';
    } else {
        try {
            // Get transaction details
            $stmt = $pdo->prepare("
                SELECT t.*, e.name as equipment_name, b.name as borrower_name
                FROM transactions t
                JOIN equipment e ON t.equipment_id = e.id
                JOIN borrowers b ON t.borrower_id = b.id
                WHERE t.id = ? AND t.status = 'borrowed'
            ");
            $stmt->execute([$transaction_id]);
            $transaction = $stmt->fetch();

            if (!$transaction) {
                $message = 'Transaction not found or equipment already returned.';
                $messageType = 'error';
            } else {
                // Update transaction
                $stmt = $pdo->prepare("
                    UPDATE transactions
                    SET actual_return_date = ?, status = 'returned', condition_on_return = ?,
                        returned_to = ?, updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");
                $stmt->execute([$actual_return_date, $condition_on_return, $_SESSION['user_id'], $transaction_id]);

                // Update equipment availability
                updateEquipmentAvailability($pdo, $transaction['equipment_id']);

                $_SESSION['success_message'] = 'Equipment return recorded successfully!';
                header('Location: index.php');
                exit;
            }
        } catch (PDOException $e) {
            $message = 'Error recording return: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get active borrowings
try {
    $active_transactions = $pdo->query("
        SELECT t.id, t.borrowed_date, t.expected_return_date, t.quantity_borrowed,
               e.name as equipment_name, e.condition_status as equipment_condition,
               b.name as borrower_name, b.class, b.student_id,
               DATEDIFF(CURDATE(), t.expected_return_date) as days_overdue
        FROM transactions t
        JOIN equipment e ON t.equipment_id = e.id
        JOIN borrowers b ON t.borrower_id = b.id
        WHERE t.status = 'borrowed'
        ORDER BY
            CASE WHEN t.expected_return_date < CURDATE() THEN 0 ELSE 1 END,
            t.expected_return_date ASC
    ")->fetchAll();
} catch (PDOException $e) {
    $active_transactions = [];
}
?>

<div class="page-header">
    <h2><i class="fas fa-undo"></i> Record Equipment Return</h2>
    <a href="index.php" class="btn btn-secondary">Back to Transactions</a>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType == 'success' ? 'success' : 'danger'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="" data-validate="true">
        <div class="form-group">
            <label for="transaction_id">
                <i class="fas fa-list"></i> Select Borrowing to Return *
            </label>
            <select id="transaction_id" name="transaction_id" class="form-control" required
                    data-field-name="Borrowing transaction">
                <option value="">Select Equipment to Return</option>
                <?php foreach ($active_transactions as $transaction): ?>
                    <option value="<?php echo $transaction['id']; ?>"
                            data-overdue="<?php echo $transaction['days_overdue'] > 0 ? 'true' : 'false'; ?>">
                        <?php echo htmlspecialchars($transaction['equipment_name']); ?>
                        (<?php echo $transaction['quantity_borrowed']; ?> item<?php echo $transaction['quantity_borrowed'] > 1 ? 's' : ''; ?>)
                        - <?php echo htmlspecialchars($transaction['borrower_name']); ?>
                        (<?php echo htmlspecialchars($transaction['class']); ?>)
                        <?php if ($transaction['student_id']): ?>
                            - ID: <?php echo htmlspecialchars($transaction['student_id']); ?>
                        <?php endif; ?>
                        - Due: <?php echo date('M j, Y', strtotime($transaction['expected_return_date'])); ?>
                        <?php if ($transaction['days_overdue'] > 0): ?>
                            <span class="overdue-indicator">(<?php echo $transaction['days_overdue']; ?> days overdue)</span>
                        <?php endif; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (empty($active_transactions)): ?>
                <small class="form-text text-info">No active borrowings to return.</small>
            <?php endif; ?>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="actual_return_date">
                    <i class="fas fa-calendar-day"></i> Actual Return Date *
                </label>
                <input type="date" id="actual_return_date" name="actual_return_date" class="form-control"
                       value="<?php echo date('Y-m-d'); ?>" required data-field-name="Actual return date">
            </div>

            <div class="form-group">
                <label for="condition_on_return">
                    <i class="fas fa-star"></i> Condition on Return *
                </label>
                <select id="condition_on_return" name="condition_on_return" class="form-control" required>
                    <option value="excellent">Excellent</option>
                    <option value="good" selected>Good</option>
                    <option value="fair">Fair</option>
                    <option value="poor">Poor</option>
                    <option value="damaged">Damaged</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="return_notes">
                <i class="fas fa-sticky-note"></i> Return Notes
            </label>
            <textarea id="return_notes" name="return_notes" class="form-control" rows="3"
                      placeholder="Optional notes about the condition or any issues..."></textarea>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-success btn-lg">
                <i class="fas fa-save"></i> Record Return
            </button>
            <a href="index.php" class="btn btn-secondary btn-lg">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<!-- Active Borrowings Summary -->
<?php if (!empty($active_transactions)): ?>
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-clock"></i> Active Borrowings</h3>
    </div>
    <div class="borrowings-list">
        <?php
        $overdue_count = 0;
        foreach ($active_transactions as $transaction) {
            if ($transaction['days_overdue'] > 0) $overdue_count++;
        }
        ?>

        <?php if ($overdue_count > 0): ?>
            <div class="overdue-notice">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo $overdue_count; ?> borrowing<?php echo $overdue_count > 1 ? 's are' : ' is'; ?> overdue
            </div>
        <?php endif; ?>

        <?php foreach ($active_transactions as $transaction): ?>
            <div class="borrowing-item <?php echo $transaction['days_overdue'] > 0 ? 'overdue' : ''; ?>">
                <div class="borrowing-info">
                    <div class="borrowing-title">
                        <?php echo htmlspecialchars($transaction['equipment_name']); ?>
                        <span class="quantity">(<?php echo $transaction['quantity_borrowed']; ?> item<?php echo $transaction['quantity_borrowed'] > 1 ? 's' : ''; ?>)</span>
                    </div>
                    <div class="borrowing-meta">
                        <span class="borrower">
                            <?php echo htmlspecialchars($transaction['borrower_name']); ?>
                            (<?php echo htmlspecialchars($transaction['class']); ?>)
                        </span>
                        <span class="dates">
                            Borrowed: <?php echo date('M j, Y', strtotime($transaction['borrowed_date'])); ?> •
                            Due: <?php echo date('M j, Y', strtotime($transaction['expected_return_date'])); ?>
                            <?php if ($transaction['days_overdue'] > 0): ?>
                                <span class="overdue-text">(<?php echo $transaction['days_overdue']; ?> days overdue)</span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
                <div class="borrowing-actions">
                    <button type="button" class="btn btn-sm btn-success select-borrowing"
                            data-transaction-id="<?php echo $transaction['id']; ?>">
                        <i class="fas fa-check"></i> Select
                    </button>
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
}

.text-info {
    color: var(--info-color) !important;
}

.overdue-indicator {
    color: var(--danger-color);
    font-weight: 600;
}

.overdue-notice {
    background: rgba(239, 68, 68, 0.1);
    color: var(--danger-color);
    padding: 1rem;
    border-radius: var(--border-radius);
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 600;
}

.borrowings-list {
    padding: 0;
}

.borrowing-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 1.5rem;
    border-bottom: 1px solid var(--gray-200);
    transition: background-color 0.2s;
}

.borrowing-item:hover {
    background-color: var(--gray-50);
}

.borrowing-item.overdue {
    background-color: rgba(239, 68, 68, 0.05);
    border-left: 4px solid var(--danger-color);
}

.borrowing-item:last-child {
    border-bottom: none;
}

.borrowing-info {
    flex: 1;
}

.borrowing-title {
    font-weight: 600;
    color: var(--gray-900);
    margin-bottom: 0.25rem;
}

.quantity {
    font-weight: 400;
    color: var(--gray-600);
    font-size: 0.875rem;
}

.borrowing-meta {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    font-size: 0.875rem;
    color: var(--gray-600);
}

.borrower {
    font-weight: 500;
}

.dates {
    color: var(--gray-500);
}

.overdue-text {
    color: var(--danger-color);
    font-weight: 600;
}

.borrowing-actions {
    flex-shrink: 0;
}

.select-borrowing {
    min-width: 80px;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
        gap: 1rem;
    }

    .borrowing-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.75rem;
    }

    .borrowing-meta {
        width: 100%;
    }
}
</style>

<script>
// Auto-select transaction when clicking on borrowing item
document.addEventListener('DOMContentLoaded', function() {
    const selectButtons = document.querySelectorAll('.select-borrowing');
    const transactionSelect = document.getElementById('transaction_id');

    selectButtons.forEach(button => {
        button.addEventListener('click', function() {
            const transactionId = this.getAttribute('data-transaction-id');
            transactionSelect.value = transactionId;

            // Scroll to form
            document.querySelector('.card').scrollIntoView({ behavior: 'smooth' });

            // Highlight the form
            const form = document.querySelector('form');
            form.style.boxShadow = '0 0 0 3px rgba(16, 185, 129, 0.2)';
            setTimeout(() => {
                form.style.boxShadow = '';
            }, 2000);
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>