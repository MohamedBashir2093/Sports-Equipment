<?php
require_once '../includes/header.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';

requireAdmin();

$page_title = 'Delete Equipment';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $equipment_id = (int)$_POST['equipment_id'];

    try {
        // Check if equipment has active borrowings
        $stmt = $pdo->prepare("SELECT COUNT(*) as active_count FROM transactions WHERE equipment_id = ? AND status = 'borrowed'");
        $stmt->execute([$equipment_id]);
        $active_count = $stmt->fetch()['active_count'];

        if ($active_count > 0) {
            $_SESSION['error_message'] = 'Cannot delete equipment with active borrowings. Please return all items first.';
            header('Location: index.php');
            exit;
        }

        // Delete equipment
        $stmt = $pdo->prepare("DELETE FROM equipment WHERE id = ?");
        $stmt->execute([$equipment_id]);

        $_SESSION['success_message'] = 'Equipment deleted successfully!';
        header('Location: index.php');
        exit;

    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Error deleting equipment: ' . $e->getMessage();
        header('Location: index.php');
        exit;
    }
} else {
    $_SESSION['error_message'] = 'Invalid request method.';
    header('Location: index.php');
    exit;
}
?>