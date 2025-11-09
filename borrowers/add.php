<?php
require_once '../includes/header.php';
require_once '../includes/db.php';

$page_title = 'Add Student';

$message = '';
$messageType = '';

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
            // Check if student ID already exists
            if (!empty($student_id)) {
                $stmt = $pdo->prepare("SELECT id FROM borrowers WHERE student_id = ?");
                $stmt->execute([$student_id]);
                if ($stmt->fetch()) {
                    $message = 'Student ID already exists. Please use a different ID.';
                    $messageType = 'error';
                } else {
                    $insertStmt = $pdo->prepare("INSERT INTO borrowers (student_id, name, class, grade) VALUES (?, ?, ?, ?)");
                    $insertStmt->execute([$student_id, $name, $class, $grade]);
                    $_SESSION['success_message'] = 'Student added successfully!';
                    header('Location: index.php');
                    exit;
                }
            } else {
                $insertStmt = $pdo->prepare("INSERT INTO borrowers (name, class, grade) VALUES (?, ?, ?)");
                $insertStmt->execute([$name, $class, $grade]);
                $_SESSION['success_message'] = 'Student added successfully!';
                header('Location: index.php');
                exit;
            }
        } catch (PDOException $e) {
            $message = 'Error adding student: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}
?>

<div class="page-header">
    <h2><i class="fas fa-user-plus"></i> Add New Student</h2>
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
                       placeholder="e.g., STU001 (optional)"
                       data-field-name="Student ID">
                <small class="form-text">Leave blank for auto-generation</small>
            </div>

            <div class="form-group">
                <label for="name">
                    <i class="fas fa-user"></i> Full Name *
                </label>
                <input type="text" id="name" name="name" class="form-control"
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
                       placeholder="e.g., 10A, 9B, 11C" required
                       data-field-name="Class">
            </div>

            <div class="form-group">
                <label for="grade">
                    <i class="fas fa-graduation-cap"></i> Grade
                </label>
                <select id="grade" name="grade" class="form-control">
                    <option value="">Select Grade</option>
                    <option value="7">Grade 7</option>
                    <option value="8">Grade 8</option>
                    <option value="9">Grade 9</option>
                    <option value="10">Grade 10</option>
                    <option value="11">Grade 11</option>
                    <option value="12">Grade 12</option>
                </select>
            </div>
        </div>


        <div class="form-group">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fas fa-save"></i> Add Student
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

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
}
</style>

<?php include '../includes/footer.php'; ?>