<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'sports_equipment_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// $db_host = "sql111.infinityfree.com";
// $db_name = "if0_40370301_sports_equipment_db";
// $db_user = "if0_40370301";
// $db_pass = "Bushraaa2093";
// Create database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Helper functions for database operations
function getEquipmentStatus($available, $total) {
    if ($available == 0) return 'unavailable';
    if ($available < $total) return 'partially_available';
    return 'available';
}

function updateEquipmentAvailability($pdo, $equipment_id) {
    try {
        // Get total quantity and borrowed quantity
        $stmt = $pdo->prepare("
            SELECT e.quantity,
                   COALESCE(SUM(t.quantity_borrowed), 0) as borrowed
            FROM equipment e
            LEFT JOIN transactions t ON e.id = t.equipment_id AND t.status = 'borrowed'
            WHERE e.id = ?
            GROUP BY e.id
        ");
        $stmt->execute([$equipment_id]);
        $data = $stmt->fetch();

        if ($data) {
            $available = $data['quantity'] - $data['borrowed'];
            $status = getEquipmentStatus($available, $data['quantity']);

            // Update equipment
            $updateStmt = $pdo->prepare("
                UPDATE equipment
                SET available_quantity = ?, status = ?
                WHERE id = ?
            ");
            $updateStmt->execute([$available, $status, $equipment_id]);
        }
    } catch (PDOException $e) {
        error_log("Error updating equipment availability: " . $e->getMessage());
    }
}
?>