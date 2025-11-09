<?php
require_once '../includes/header.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';

$page_title = 'Student Management';

// Handle search and filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$class_filter = isset($_GET['class']) ? $_GET['class'] : '';
$grade_filter = isset($_GET['grade']) ? $_GET['grade'] : '';

// Build WHERE clause
$where = [];
$params = [];

if (!empty($search)) {
    $where[] = "(b.name LIKE ? OR b.student_id LIKE ? OR b.class LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}

if (!empty($class_filter)) {
    $where[] = "b.class = ?";
    $params[] = $class_filter;
}

if (!empty($grade_filter)) {
    $where[] = "b.grade = ?";
    $params[] = $grade_filter;
}

$whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Get borrowers with borrowing statistics
$query = "
    SELECT b.*,
           COUNT(t.id) as total_borrowings,
           COUNT(CASE WHEN t.status = 'borrowed' THEN 1 END) as active_borrowings,
           COUNT(CASE WHEN t.status = 'overdue' THEN 1 END) as overdue_items,
           MAX(t.created_at) as last_borrowing
    FROM borrowers b
    LEFT JOIN transactions t ON b.id = t.borrower_id
    $whereClause
    GROUP BY b.id
    ORDER BY b.name ASC
";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $borrowers = $stmt->fetchAll();

    // Get unique classes and grades for filters
    $classes = $pdo->query("SELECT DISTINCT class FROM borrowers WHERE class IS NOT NULL AND class != '' ORDER BY class")->fetchAll(PDO::FETCH_COLUMN);
    $grades = $pdo->query("SELECT DISTINCT grade FROM borrowers WHERE grade IS NOT NULL AND grade != '' ORDER BY grade")->fetchAll(PDO::FETCH_COLUMN);

    // Get statistics
    $stats = $pdo->query("
        SELECT
            COUNT(*) as total_students,
            COUNT(CASE WHEN grade IS NOT NULL AND grade != '' THEN 1 END) as graded_students,
            COUNT(DISTINCT class) as total_classes
        FROM borrowers
    ")->fetch();

} catch (PDOException $e) {
    error_log("Borrowers list error: " . $e->getMessage());
    $_SESSION['error_message'] = 'Error loading student data.';
    $borrowers = [];
    $classes = [];
    $grades = [];
    $stats = null;
}
?>

<div class="page-header">
    <div>
        <h2><i class="fas fa-users"></i> Student Management</h2>
        <p class="page-subtitle">Manage student information and borrowing records</p>
    </div>
    <div class="page-actions">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Student
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-icon primary">
            <i class="fas fa-user-graduate"></i>
        </div>
        <div class="stat-card-title">Total Students</div>
        <div class="stat-card-value"><?php echo $stats ? $stats['total_students'] : 0; ?></div>
        <div class="stat-card-change">registered borrowers</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon success">
            <i class="fas fa-graduation-cap"></i>
        </div>
        <div class="stat-card-title">Graded Students</div>
        <div class="stat-card-value"><?php echo $stats ? $stats['graded_students'] : 0; ?></div>
        <div class="stat-card-change">with grade information</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon info">
            <i class="fas fa-school"></i>
        </div>
        <div class="stat-card-title">Total Classes</div>
        <div class="stat-card-value"><?php echo $stats ? $stats['total_classes'] : 0; ?></div>
        <div class="stat-card-change">different classes</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon warning">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-card-title">Active Borrowings</div>
        <div class="stat-card-value">
                    <?php
                    $activeCount = 0;
                    foreach ($borrowers as $borrower) {
                        $activeCount += $borrower['active_borrowings'];
                    }
                    echo $activeCount;
                    ?>
                </div>
        <div class="stat-card-change">items currently borrowed</div>
    </div>
</div>

<!-- Search and Filters -->
<div class="search-filters">
    <form method="GET" action="">
        <div class="search-group">
            <input type="text" name="search" class="search-input" placeholder="Search students..."
                   value="<?php echo htmlspecialchars($search); ?>">
        </div>

        <select name="class" class="form-control">
            <option value="">All Classes</option>
            <?php foreach ($classes as $class): ?>
                <option value="<?php echo htmlspecialchars($class); ?>"
                        <?php echo $class_filter == $class ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($class); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="grade" class="form-control">
            <option value="">All Grades</option>
            <?php foreach ($grades as $grade): ?>
                <option value="<?php echo htmlspecialchars($grade); ?>"
                        <?php echo $grade_filter == $grade ? 'selected' : ''; ?>>
                    Grade <?php echo htmlspecialchars($grade); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-primary">
            <i class="fas fa-search"></i> Filter
        </button>

        <?php if (!empty($search) || !empty($class_filter) || !empty($grade_filter)): ?>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> Clear
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- Students Table -->
<div class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th data-sort="name">Student</th>
                    <th data-sort="student_id">Student ID</th>
                    <th data-sort="class">Class</th>
                    <th data-sort="grade">Grade</th>
                    <th data-sort="total_borrowings">Total Borrowings</th>
                    <th data-sort="active_borrowings">Active</th>
                    <th data-sort="last_borrowing">Last Activity</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($borrowers)): ?>
                    <?php foreach ($borrowers as $borrower): ?>
                        <tr>
                            <td>
                                <div class="student-info">
                                    <div class="student-name"><?php echo htmlspecialchars($borrower['name']); ?></div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($borrower['student_id'] ?: 'Not set'); ?></td>
                            <td><?php echo htmlspecialchars($borrower['class']); ?></td>
                            <td><?php echo $borrower['grade'] ? 'Grade ' . htmlspecialchars($borrower['grade']) : 'Not set'; ?></td>
                            <td><?php echo $borrower['total_borrowings']; ?></td>
                            <td>
                                <?php if ($borrower['active_borrowings'] > 0): ?>
                                    <span class="status-badge status-borrowed">
                                        <?php echo $borrower['active_borrowings']; ?> item<?php echo $borrower['active_borrowings'] > 1 ? 's' : ''; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="status-badge status-returned">None</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($borrower['last_borrowing']): ?>
                                    <?php echo date('M j, Y', strtotime($borrower['last_borrowing'])); ?>
                                <?php else: ?>
                                    Never
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit.php?id=<?php echo $borrower['id']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="../transactions/?borrower_id=<?php echo $borrower['id']; ?>" class="btn btn-sm btn-info" title="View Transactions">
                                        <i class="fas fa-history"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No students found matching your criteria.</p>
                            <?php if (!empty($search) || !empty($class_filter) || !empty($grade_filter)): ?>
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
    grid-template-columns: 2fr 1fr 1fr auto auto;
    gap: 1rem;
    align-items: end;
}

.student-info {
    max-width: 200px;
}

.student-name {
    font-weight: 600;
    color: var(--gray-900);
    margin-bottom: 0.25rem;
}

.student-contact {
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

    .student-info {
        max-width: 150px;
    }
}
</style>

<?php include '../includes/footer.php'; ?>