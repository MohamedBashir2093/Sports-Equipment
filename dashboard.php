<?php
require_once 'includes/header.php';
require_once 'includes/db.php';

$page_title = 'Dashboard';

// Get statistics
try {
    // Equipment statistics
    $equipmentStats = $pdo->query("
        SELECT
            COUNT(*) as total_equipment,
            SUM(quantity) as total_quantity,
            SUM(available_quantity) as available_quantity,
            COUNT(CASE WHEN status = 'unavailable' THEN 1 END) as unavailable_count,
            COUNT(CASE WHEN status = 'partially_available' THEN 1 END) as partially_available_count
        FROM equipment
    ")->fetch();

    // Transaction statistics
    $transactionStats = $pdo->query("
        SELECT
            COUNT(*) as total_transactions,
            COUNT(CASE WHEN status = 'borrowed' THEN 1 END) as active_borrowings,
            COUNT(CASE WHEN status = 'returned' THEN 1 END) as completed_returns,
            COUNT(CASE WHEN status = 'overdue' THEN 1 END) as overdue_items
        FROM transactions
    ")->fetch();

    // Student statistics
    $studentStats = $pdo->query("
        SELECT COUNT(*) as total_students
        FROM borrowers
    ")->fetch();

    // Recent activity
    $recentActivity = $pdo->query("
        SELECT
            t.*,
            e.name as equipment_name,
            b.name as borrower_name,
            b.class,
            u.full_name as issued_by_name
        FROM transactions t
        JOIN equipment e ON t.equipment_id = e.id
        JOIN borrowers b ON t.borrower_id = b.id
        LEFT JOIN users u ON t.issued_by = u.id
        ORDER BY t.created_at DESC
        LIMIT 10
    ")->fetchAll();

    // Overdue items
    $overdueItems = $pdo->query("
        SELECT
            t.*,
            e.name as equipment_name,
            b.name as borrower_name,
            b.class,
            DATEDIFF(CURDATE(), t.expected_return_date) as days_overdue
        FROM transactions t
        JOIN equipment e ON t.equipment_id = e.id
        JOIN borrowers b ON t.borrower_id = b.id
        WHERE t.status = 'borrowed'
        AND t.expected_return_date < CURDATE()
        ORDER BY t.expected_return_date ASC
        LIMIT 5
    ")->fetchAll();

} catch (PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $_SESSION['error_message'] = 'Error loading dashboard data.';
}
?>

<div class="page-header">
    <h2><i class="fas fa-tachometer-alt"></i> Dashboard</h2>
    <div class="page-actions">
        <a href="equipment/add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Equipment
        </a>
        <a href="transactions/borrow.php" class="btn btn-success">
            <i class="fas fa-hand-holding"></i> Record Borrowing
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-icon primary">
            <i class="fas fa-tools"></i>
        </div>
        <div class="stat-card-title">Total Equipment</div>
        <div class="stat-card-value"><?php echo $equipmentStats['total_equipment'] ?? 0; ?></div>
        <div class="stat-card-change">
            <?php echo $equipmentStats['available_quantity'] ?? 0; ?> items available
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon success">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-card-title">Available Items</div>
        <div class="stat-card-value"><?php echo $equipmentStats['available_quantity'] ?? 0; ?></div>
        <div class="stat-card-change">
            of <?php echo $equipmentStats['total_quantity'] ?? 0; ?> total items
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon warning">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-card-title">Active Borrowings</div>
        <div class="stat-card-value"><?php echo $transactionStats['active_borrowings'] ?? 0; ?></div>
        <div class="stat-card-change">
            items currently borrowed
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon danger">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div class="stat-card-title">Overdue Items</div>
        <div class="stat-card-value"><?php echo $transactionStats['overdue_items'] ?? 0; ?></div>
        <div class="stat-card-change">
            need immediate attention
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon info">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-card-title">Total Students</div>
        <div class="stat-card-value"><?php echo $studentStats['total_students'] ?? 0; ?></div>
        <div class="stat-card-change">
            registered borrowers
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon secondary">
            <i class="fas fa-exchange-alt"></i>
        </div>
        <div class="stat-card-title">Total Transactions</div>
        <div class="stat-card-value"><?php echo $transactionStats['total_transactions'] ?? 0; ?></div>
        <div class="stat-card-change">
            all-time records
        </div>
    </div>
</div>

<div class="dashboard-grid">
    <!-- Recent Activity -->
    <div class="recent-activity">
        <div class="card-header">
            <h3><i class="fas fa-history"></i> Recent Activity</h3>
            <a href="transactions.php" class="btn btn-sm btn-secondary">View All</a>
        </div>
        <?php if (!empty($recentActivity)): ?>
            <div class="activity-list">
                <?php foreach ($recentActivity as $activity): ?>
                    <div class="activity-item">
                        <div class="activity-icon <?php
                            echo $activity['status'] == 'returned' ? 'success' :
                                 ($activity['status'] == 'overdue' ? 'danger' : 'warning');
                        ?>">
                            <i class="fas fa-<?php
                                echo $activity['status'] == 'returned' ? 'check-circle' :
                                     ($activity['status'] == 'overdue' ? 'exclamation-triangle' : 'hand-holding');
                            ?>"></i>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title">
                                <?php echo htmlspecialchars($activity['equipment_name']); ?>
                                <?php echo $activity['status'] == 'returned' ? 'returned' : 'borrowed'; ?> by
                                <?php echo htmlspecialchars($activity['borrower_name']); ?>
                                (<?php echo htmlspecialchars($activity['class']); ?>)
                            </div>
                            <div class="activity-meta">
                                <?php echo date('M j, Y g:i A', strtotime($activity['created_at'])); ?>
                                <?php if ($activity['issued_by_name']): ?>
                                    • By <?php echo htmlspecialchars($activity['issued_by_name']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>No recent activity to display.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Overdue Items Alert -->
    <?php if (!empty($overdueItems)): ?>
        <div class="overdue-alert">
            <div class="card-header">
                <h3><i class="fas fa-exclamation-triangle"></i> Overdue Items</h3>
                <a href="transactions.php?status=overdue" class="btn btn-sm btn-danger">View All</a>
            </div>
            <div class="overdue-list">
                <?php foreach ($overdueItems as $item): ?>
                    <div class="overdue-item">
                        <div class="overdue-content">
                            <div class="overdue-title">
                                <?php echo htmlspecialchars($item['equipment_name']); ?>
                            </div>
                            <div class="overdue-meta">
                                Borrowed by <?php echo htmlspecialchars($item['borrower_name']); ?>
                                (<?php echo htmlspecialchars($item['class']); ?>) •
                                Due: <?php echo date('M j, Y', strtotime($item['expected_return_date'])); ?> •
                                <span class="overdue-days"><?php echo $item['days_overdue']; ?> days overdue</span>
                            </div>
                        </div>
                        <a href="transactions/return.php" class="btn btn-sm btn-warning">
                            <i class="fas fa-undo"></i> Return
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <div class="card-header">
            <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
        </div>
        <div class="action-grid">
            <a href="equipment/add.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-plus-circle"></i>
                </div>
                <div class="action-content">
                    <h4>Add Equipment</h4>
                    <p>Register new sports equipment</p>
                </div>
            </a>

            <a href="borrowers/add.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="action-content">
                    <h4>Add Student</h4>
                    <p>Register new borrower</p>
                </div>
            </a>

            <a href="transactions/borrow.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-hand-holding"></i>
                </div>
                <div class="action-content">
                    <h4>Record Borrowing</h4>
                    <p>Issue equipment to student</p>
                </div>
            </a>

            <a href="transactions/return.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-undo"></i>
                </div>
                <div class="action-content">
                    <h4>Record Return</h4>
                    <p>Process equipment return</p>
                </div>
            </a>
        </div>
    </div>
</div>

<style>
.dashboard-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 2rem;
    margin-top: 2rem;
}

.recent-activity,
.overdue-alert,
.quick-actions {
    background: var(--white);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    border: 1px solid var(--gray-200);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    border-bottom: 1px solid var(--gray-200);
}

.card-header h3 {
    margin: 0;
    color: var(--gray-900);
    font-size: 1.25rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.activity-list {
    padding: 0;
}

.activity-item {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    padding: 1rem 1.5rem;
    border-bottom: 1px solid var(--gray-100);
    transition: background-color 0.2s;
}

.activity-item:hover {
    background-color: var(--gray-50);
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-icon {
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    color: white;
}

.activity-icon.success {
    background-color: var(--success-color);
}

.activity-icon.warning {
    background-color: var(--warning-color);
}

.activity-icon.danger {
    background-color: var(--danger-color);
}

.activity-content {
    flex: 1;
}

.activity-title {
    font-weight: 600;
    color: var(--gray-900);
    margin-bottom: 0.25rem;
    line-height: 1.4;
}

.activity-meta {
    font-size: 0.875rem;
    color: var(--gray-600);
}

.overdue-alert {
    background-color: rgba(239, 68, 68, 0.05);
    border-color: var(--danger-color);
}

.overdue-list {
    padding: 0;
}

.overdue-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 1.5rem;
    border-bottom: 1px solid var(--gray-100);
}

.overdue-item:last-child {
    border-bottom: none;
}

.overdue-content {
    flex: 1;
}

.overdue-title {
    font-weight: 600;
    color: var(--gray-900);
    margin-bottom: 0.25rem;
}

.overdue-meta {
    font-size: 0.875rem;
    color: var(--gray-600);
    line-height: 1.4;
}

.overdue-days {
    color: var(--danger-color);
    font-weight: 600;
}

.action-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    padding: 1.5rem;
}

.action-card {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: var(--gray-50);
    border-radius: var(--border-radius);
    text-decoration: none;
    color: var(--gray-900);
    transition: all 0.3s ease;
    border: 1px solid var(--gray-200);
}

.action-card:hover {
    background: var(--primary-color);
    color: var(--white);
    transform: translateY(-2px);
    box-shadow: var(--shadow);
}

.action-icon {
    width: 3rem;
    height: 3rem;
    border-radius: var(--border-radius);
    background: var(--white);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary-color);
    font-size: 1.25rem;
}

.action-card:hover .action-icon {
    background: rgba(255, 255, 255, 0.2);
    color: var(--white);
}

.action-content h4 {
    margin: 0 0 0.25rem 0;
    font-size: 1rem;
    font-weight: 600;
}

.action-content p {
    margin: 0;
    font-size: 0.875rem;
    color: var(--gray-600);
}

.action-card:hover .action-content p {
    color: rgba(255, 255, 255, 0.8);
}

.empty-state {
    text-align: center;
    padding: 3rem 1.5rem;
    color: var(--gray-500);
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}

@media (max-width: 768px) {
    .dashboard-grid {
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }

    .action-grid {
        grid-template-columns: 1fr;
    }

    .overdue-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.75rem;
    }
}
</style>

<?php include 'includes/footer.php'; ?>