<?php
require_once '../includes/header.php';
require_once '../includes/db.php';

$page_title = 'Edit Student';

$message = '';
$messageType = '';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header('Location: index.php');
    exit;
}

// Get borrower data
try {
    $stmt = $pdo->prepare("SELECT * FROM borrowers WHERE id = ?");
    $stmt->execute([$id]);
    $borrower = $stmt->fetch();

    if (!$borrower) {
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Error fetching borrower: " . $e->getMessage());
    $_SESSION['error_message'] = 'Student not found.';
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = trim($_POST['student_id']);
    $name = trim($_POST['name']);
    $class = trim($_POST['class']);
    $grade = trim($_POST['grade']);

    // Validation
    if (empty($name) || empty($class)) {
        $message = 'Please provide both student name and class.';
        $messageType = 'error';
    } elseif (!empty($student_id) && !preg_match('/^[A-Z0-9\-]+$/', $student_id)) {
        $message = 'Student ID should contain only letters, numbers, and hyphens.';
        $messageType = 'error';
    } else {
        try {
            // Check if student ID already exists (excluding current student)
            if (!empty($student_id)) {
                $stmt = $pdo->prepare("SELECT id FROM borrowers WHERE student_id = ? AND id != ?");
                $stmt->execute([$student_id, $id]);
                if ($stmt->fetch()) {
                    $message = 'Student ID already exists. Please use a different ID.';
                    $messageType = 'error';
                } else {
                    $updateStmt = $pdo->prepare("UPDATE borrowers SET student_id = ?, name = ?, class = ?, grade = ? WHERE id = ?");
                    $updateStmt->execute([$student_id, $name, $class, $grade, $id]);
                    $_SESSION['success_message'] = 'Student updated successfully!';
                    header('Location: index.php');
                    exit;
                }
            } else {
                $updateStmt = $pdo->prepare("UPDATE borrowers SET student_id = NULL, name = ?, class = ?, grade = ? WHERE id = ?");
                $updateStmt->execute([$name, $class, $grade, $id]);
                $_SESSION['success_message'] = 'Student updated successfully!';
                header('Location: index.php');
                exit;
            }
        } catch (PDOException $e) {
            $message = 'Error updating student: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}
?>

<div class="page-header">
    <h2><i class="fas fa-user-edit"></i> Edit Student</h2>
    <a href="index.php" class="btn btn-secondary">Back to Students List</a>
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
                <label for="student_id">
                    <i class="fas fa-id-card"></i> Student ID
                </label>
                <input type="text" id="student_id" name="student_id" class="form-control"
                       value="<?php echo htmlspecialchars($borrower['student_id']); ?>"
                       placeholder="e.g., STU001 (optional)"
                       data-field-name="Student ID">
                <small class="form-text">Leave blank to remove ID</small>
            </div>

            <div class="form-group">
                <label for="name">
                    <i class="fas fa-user"></i> Full Name *
                </label>
                <input type="text" id="name" name="name" class="form-control"
                       value="<?php echo htmlspecialchars($borrower['name']); ?>"
                       placeholder="Enter student's full name" required
                       data-field-name="Student name">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="class">
                    <i class="fas fa-school"></i> Class *
                </label>
                <input type="text" id="class" name="class" class="form-control"
                       value="<?php echo htmlspecialchars($borrower['class']); ?>"
                       placeholder="e.g., 10A, 9B, 11C" required
                       data-field-name="Class">
            </div>

            <div class="form-group">
                <label for="grade">
                    <i class="fas fa-graduation-cap"></i> Grade
                </label>
                <select id="grade" name="grade" class="form-control">
                    <option value="">Select Grade</option>
                    <option value="7" <?php echo $borrower['grade'] == '7' ? 'selected' : ''; ?>>Grade 7</option>
                    <option value="8" <?php echo $borrower['grade'] == '8' ? 'selected' : ''; ?>>Grade 8</option>
                    <option value="9" <?php echo $borrower['grade'] == '9' ? 'selected' : ''; ?>>Grade 9</option>
                    <option value="10" <?php echo $borrower['grade'] == '10' ? 'selected' : ''; ?>>Grade 10</option>
                    <option value="11" <?php echo $borrower['grade'] == '11' ? 'selected' : ''; ?>>Grade 11</option>
                    <option value="12" <?php echo $borrower['grade'] == '12' ? 'selected' : ''; ?>>Grade 12</option>
                </select>
            </div>
        </div>


        <!-- Student Info -->
        <div class="student-info">
            <h4><i class="fas fa-info-circle"></i> Student Information</h4>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Registered:</span>
                    <span class="info-value"><?php echo date('M j, Y', strtotime($borrower['created_at'])); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Last Updated:</span>
                    <span class="info-value"><?php echo date('M j, Y g:i A', strtotime($borrower['updated_at'])); ?></span>
                </div>
            </div>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fas fa-save"></i> Update Student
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

.student-info {
    background: var(--gray-50);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    margin-bottom: 2rem;
    border: 1px solid var(--gray-200);
}

.student-info h4 {
    margin: 0 0 1rem 0;
    color: var(--gray-900);
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.info-label {
    font-weight: 600;
    color: var(--gray-700);
}

.info-value {
    color: var(--gray-900);
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
        gap: 1rem;
    }

    .info-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>