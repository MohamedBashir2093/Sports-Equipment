<?php
require_once 'includes/header.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';

$page_title = 'Transaction Management';

// Handle search and filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$borrower_filter = isset($_GET['borrower_id']) ? (int)$_GET['borrower_id'] : 0;
$equipment_filter = isset($_GET['equipment_id']) ? (int)$_GET['equipment_id'] : 0;
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build WHERE clause
$where = [];
$params = [];

if (!empty($search)) {
    $where[] = "(e.name LIKE ? OR b.name LIKE ? OR b.class LIKE ? OR t.notes LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%", "%$search%"]);
}

if (!empty($status_filter)) {
    $where[] = "t.status = ?";
    $params[] = $status_filter;
}

if ($borrower_filter > 0) {
    $where[] = "t.borrower_id = ?";
    $params[] = $borrower_filter;
}

if ($equipment_filter > 0) {
    $where[] = "t.equipment_id = ?";
    $params[] = $equipment_filter;
}

if (!empty($date_from)) {
    $where[] = "t.borrowed_date >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where[] = "t.borrowed_date <= ?";
    $params[] = $date_to;
}

$whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Get transactions with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

try {
    // Get total count for pagination
    $countQuery = "SELECT COUNT(*) as total FROM transactions t JOIN equipment e ON t.equipment_id = e.id JOIN borrowers b ON t.borrower_id = b.id $whereClause";
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->execute($params);
    $total_records = $countStmt->fetch()['total'];
    $total_pages = ceil($total_records / $per_page);

    // Get transactions
    $query = "
        SELECT t.*, e.name as equipment_name, b.name as borrower_name, b.class, b.student_id,
                u1.full_name as issued_by_name, u2.full_name as returned_to_name
        FROM transactions t
        JOIN equipment e ON t.equipment_id = e.id
        JOIN borrowers b ON t.borrower_id = b.id
        LEFT JOIN users u1 ON t.issued_by = u1.id
        LEFT JOIN users u2 ON t.returned_to = u2.id
        $whereClause
        ORDER BY t.created_at DESC
        LIMIT ? OFFSET ?
    ";
    $params[] = $per_page;
    $params[] = $offset;

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll();

    // Get filter options
    $borrowers = $pdo->query("SELECT id, name, class FROM borrowers ORDER BY name")->fetchAll();
    $equipment = $pdo->query("SELECT id, name FROM equipment ORDER BY name")->fetchAll();

    // Get statistics
    $stats = $pdo->query("
        SELECT
            COUNT(*) as total_transactions,
            COUNT(CASE WHEN status = 'borrowed' THEN 1 END) as active_borrowings,
            COUNT(CASE WHEN status = 'returned' THEN 1 END) as completed_returns,
            COUNT(CASE WHEN status = 'overdue' THEN 1 END) as overdue_items,
            COUNT(CASE WHEN status = 'returned' AND actual_return_date > expected_return_date THEN 1 ELSE 0 END) as late_returns
        FROM transactions
    ")->fetch();

} catch (PDOException $e) {
    error_log("Transactions list error: " . $e->getMessage());
    $_SESSION['error_message'] = 'Error loading transaction data.';
    $transactions = [];
    $borrowers = [];
    $equipment = [];
    $stats = null;
    $total_pages = 1;
}
?>

<div class="page-header">
    <div>
        <h2><i class="fas fa-exchange-alt"></i> Transaction Management</h2>
        <p class="page-subtitle">Track equipment borrowing and return records</p>
    </div>
    <div class="page-actions">
        <a href="transactions/borrow.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Record Borrowing
        </a>
        <a href="transactions/return.php" class="btn btn-success">
            <i class="fas fa-undo"></i> Record Return
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-icon primary">
            <i class="fas fa-file-alt"></i>
        </div>
        <div class="stat-card-title">Total Transactions</div>
        <div class="stat-card-value"><?php echo $stats ? $stats['total_transactions'] : 0; ?></div>
        <div class="stat-card-change">all-time records</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon warning">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-card-title">Active Borrowings</div>
        <div class="stat-card-value"><?php echo $stats ? $stats['active_borrowings'] : 0; ?></div>
        <div class="stat-card-change">currently borrowed</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-title">Completed Returns</div>
        <div class="stat-card-value"><?php echo $stats ? $stats['completed_returns'] : 0; ?></div>
        <div class="stat-card-change">successfully returned</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon danger">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div class="stat-card-title">Overdue Items</div>
        <div class="stat-card-value"><?php echo $stats ? $stats['overdue_items'] : 0; ?></div>
        <div class="stat-card-change">need attention</div>
    </div>
</div>

<!-- Search and Filters -->
<div class="search-filters">
    <form method="GET" action="">
        <div class="search-group">
            <input type="text" name="search" class="search-input" placeholder="Search transactions..."
                   value="<?php echo htmlspecialchars($search); ?>">
        </div>

        <select name="status" class="form-control">
            <option value="">All Status</option>
            <option value="borrowed" <?php echo $status_filter == 'borrowed' ? 'selected' : ''; ?>>Borrowed</option>
            <option value="returned" <?php echo $status_filter == 'returned' ? 'selected' : ''; ?>>Returned</option>
            <option value="overdue" <?php echo $status_filter == 'overdue' ? 'selected' : ''; ?>>Overdue</option>
        </select>

        <select name="borrower_id" class="form-control">
            <option value="">All Students</option>
            <?php foreach ($borrowers as $borrower): ?>
                <option value="<?php echo $borrower['id']; ?>"
                        <?php echo $borrower_filter == $borrower['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($borrower['name'] . ' (' . $borrower['class'] . ')'); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="equipment_id" class="form-control">
            <option value="">All Equipment</option>
            <?php foreach ($equipment as $item): ?>
                <option value="<?php echo $item['id']; ?>"
                        <?php echo $equipment_filter == $item['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($item['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <div class="date-filters">
            <input type="date" name="date_from" class="form-control" placeholder="From date"
                   value="<?php echo htmlspecialchars($date_from); ?>">
            <input type="date" name="date_to" class="form-control" placeholder="To date"
                   value="<?php echo htmlspecialchars($date_to); ?>">
        </div>

        <button type="submit" class="btn btn-primary">
            <i class="fas fa-search"></i> Filter
        </button>

        <?php if (!empty($search) || !empty($status_filter) || $borrower_filter > 0 || $equipment_filter > 0 || !empty($date_from) || !empty($date_to)): ?>
            <a href="transactions.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> Clear
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- Transactions Table -->
<div class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th data-sort="equipment_name">Equipment</th>
                    <th data-sort="borrower_name">Student</th>
                    <th data-sort="quantity">Qty</th>
                    <th data-sort="borrowed_date">Borrowed</th>
                    <th data-sort="expected_return">Due Date</th>
                    <th data-sort="actual_return">Returned</th>
                    <th data-sort="status">Status</th>
                    <th data-sort="issued_by">Issued By</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($transactions)): ?>
                    <?php foreach ($transactions as $transaction): ?>
                        <tr class="<?php echo $transaction['status'] == 'overdue' ? 'overdue-row' : ''; ?>">
                            <td>
                                <div class="equipment-info">
                                    <div class="equipment-name"><?php echo htmlspecialchars($transaction['equipment_name']); ?></div>
                                </div>
                            </td>
                            <td>
                                <div class="student-info">
                                    <div class="student-name"><?php echo htmlspecialchars($transaction['borrower_name']); ?></div>
                                    <div class="student-class"><?php echo htmlspecialchars($transaction['class']); ?></div>
                                    <?php if ($transaction['student_id']): ?>
                                        <div class="student-id">ID: <?php echo htmlspecialchars($transaction['student_id']); ?></div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?php echo $transaction['quantity_borrowed']; ?></td>
                            <td><?php echo date('M j, Y', strtotime($transaction['borrowed_date'])); ?></td>
                            <td><?php echo date('M j, Y', strtotime($transaction['expected_return_date'])); ?></td>
                            <td>
                                <?php if ($transaction['actual_return_date']): ?>
                                    <?php echo date('M j, Y', strtotime($transaction['actual_return_date'])); ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $transaction['status']; ?>">
                                    <?php echo ucfirst($transaction['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($transaction['issued_by_name']): ?>
                                    <?php echo htmlspecialchars($transaction['issued_by_name']); ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <?php if ($transaction['status'] == 'borrowed'): ?>
                                        <a href="transactions/return.php" class="btn btn-sm btn-success" title="Record Return">
                                            <i class="fas fa-undo"></i>
                                        </a>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-sm btn-info view-details" title="View Details"
                                            data-transaction='<?php echo json_encode($transaction); ?>'>
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No transactions found matching your criteria.</p>
                            <?php if (!empty($search) || !empty($status_filter) || $borrower_filter > 0 || $equipment_filter > 0 || !empty($date_from) || !empty($date_to)): ?>
                                <a href="transactions.php" class="btn btn-secondary">Clear filters</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?><?php echo !empty($_SERVER['QUERY_STRING']) ? '&' . http_build_query(array_diff_key($_GET, ['page' => ''])) : ''; ?>" class="btn btn-secondary">
                    <i class="fas fa-chevron-left"></i> Previous
                </a>
            <?php endif; ?>

            <span class="page-info">
                Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                (<?php echo $total_records; ?> total records)
            </span>

            <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page + 1; ?><?php echo !empty($_SERVER['QUERY_STRING']) ? '&' . http_build_query(array_diff_key($_GET, ['page' => ''])) : ''; ?>" class="btn btn-secondary">
                    Next <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Transaction Details Modal -->
<div id="transaction-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-file-alt"></i> Transaction Details</h3>
            <button type="button" class="modal-close">&times;</button>
        </div>
        <div class="modal-body" id="transaction-details">
            <!-- Details will be populated by JavaScript -->
        </div>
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
    grid-template-columns: 2fr 1fr 1fr 1fr 1fr auto auto;
    gap: 1rem;
    align-items: end;
}

.date-filters {
    display: flex;
    gap: 0.5rem;
}

.equipment-info {
    max-width: 200px;
}

.equipment-name {
    font-weight: 600;
    color: var(--gray-900);
}

.student-info {
    max-width: 200px;
}

.student-name {
    font-weight: 600;
    color: var(--gray-900);
    margin-bottom: 0.25rem;
}

.student-class {
    font-size: 0.875rem;
    color: var(--gray-600);
}

.student-id {
    font-size: 0.75rem;
    color: var(--gray-500);
}

.action-buttons {
    display: flex;
    gap: 0.5rem;
}

.overdue-row {
    background-color: rgba(239, 68, 68, 0.05);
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

.pagination {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    border-top: 1px solid var(--gray-200);
}

.page-info {
    color: var(--gray-600);
    font-size: 0.875rem;
}

/* Modal Styles */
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
    margin: 5% auto;
    padding: 0;
    border-radius: var(--border-radius);
    width: 90%;
    max-width: 600px;
    box-shadow: var(--shadow-lg);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    border-bottom: 1px solid var(--gray-200);
}

.modal-header h3 {
    margin: 0;
    color: var(--gray-900);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: var(--gray-500);
    padding: 0.5rem;
    border-radius: var(--border-radius);
    transition: all 0.3s ease;
}

.modal-close:hover {
    background-color: var(--gray-100);
    color: var(--gray-900);
}

.modal-body {
    padding: 1.5rem;
    max-height: 70vh;
    overflow-y: auto;
}

@media (max-width: 768px) {
    .search-filters form {
        grid-template-columns: 1fr;
        gap: 1rem;
    }

    .date-filters {
        flex-direction: column;
    }

    .table-responsive {
        font-size: 0.875rem;
    }

    table th,
    table td {
        padding: 0.75rem 0.5rem;
    }

    .pagination {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // View transaction details
    const viewButtons = document.querySelectorAll('.view-details');
    const modal = document.getElementById('transaction-modal');
    const modalBody = document.getElementById('transaction-details');
    const modalClose = document.querySelector('.modal-close');

    viewButtons.forEach(button => {
        button.addEventListener('click', function() {
            const transaction = JSON.parse(this.getAttribute('data-transaction'));

            let detailsHtml = `
                <div class="transaction-details">
                    <div class="detail-section">
                        <h4>Equipment Information</h4>
                        <p><strong>Equipment:</strong> ${transaction.equipment_name}</p>
                        <p><strong>Quantity:</strong> ${transaction.quantity_borrowed}</p>
                    </div>

                    <div class="detail-section">
                        <h4>Student Information</h4>
                        <p><strong>Name:</strong> ${transaction.borrower_name}</p>
                        <p><strong>Class:</strong> ${transaction.class}</p>
                        ${transaction.student_id ? `<p><strong>Student ID:</strong> ${transaction.student_id}</p>` : ''}
                    </div>

                    <div class="detail-section">
                        <h4>Borrowing Details</h4>
                        <p><strong>Borrowed Date:</strong> ${new Date(transaction.borrowed_date).toLocaleDateString()}</p>
                        <p><strong>Expected Return:</strong> ${new Date(transaction.expected_return_date).toLocaleDateString()}</p>
                        ${transaction.actual_return_date ? `<p><strong>Actual Return:</strong> ${new Date(transaction.actual_return_date).toLocaleDateString()}</p>` : ''}
                        <p><strong>Status:</strong> <span class="status-badge status-${transaction.status}">${transaction.status.charAt(0).toUpperCase() + transaction.status.slice(1)}</span></p>
                    </div>

                    <div class="detail-section">
                        <h4>Condition Information</h4>
                        <p><strong>Condition on Borrow:</strong> ${transaction.condition_on_borrow ? transaction.condition_on_borrow.charAt(0).toUpperCase() + transaction.condition_on_borrow.slice(1) : 'Not recorded'}</p>
                        ${transaction.condition_on_return ? `<p><strong>Condition on Return:</strong> ${transaction.condition_on_return.charAt(0).toUpperCase() + transaction.condition_on_return.slice(1)}</p>` : ''}
                    </div>

                    <div class="detail-section">
                        <h4>Staff Information</h4>
                        ${transaction.issued_by_name ? `<p><strong>Issued By:</strong> ${transaction.issued_by_name}</p>` : ''}
                        ${transaction.returned_to_name ? `<p><strong>Returned To:</strong> ${transaction.returned_to_name}</p>` : ''}
                    </div>

                    ${transaction.notes ? `
                    <div class="detail-section">
                        <h4>Notes</h4>
                        <p>${transaction.notes}</p>
                    </div>
                    ` : ''}
                </div>
            `;

            modalBody.innerHTML = detailsHtml;
            modal.style.display = 'block';
        });
    });

    // Close modal
    modalClose.addEventListener('click', () => {
        modal.style.display = 'none';
    });

    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.style.display = 'none';
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>