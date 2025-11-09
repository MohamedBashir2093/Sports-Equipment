<?php
// Role-based access control functions

function requireAdmin() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        $_SESSION['error_message'] = 'Access denied. Admin privileges required.';
        header('Location: /sports_management/dashboard.php');
        exit;
    }
}

function requireTeacher() {
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'teacher'])) {
        $_SESSION['error_message'] = 'Access denied. Please log in.';
        header('Location: /sports_management/login.php');
        exit;
    }
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isTeacher() {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'teacher']);
}

function canDeleteEquipment() {
    return isAdmin();
}

function canDeleteStudents() {
    return isAdmin();
}

function canManageUsers() {
    return isAdmin();
}

function canEditEquipmentFully() {
    return isAdmin();
}

function canEditStudentsFully() {
    return isAdmin();
}

// Display role-based UI elements
function showAdminOnly($content) {
    if (isAdmin()) {
        echo $content;
    }
}

function showTeacherOnly($content) {
    if (isTeacher() && !isAdmin()) {
        echo $content;
    }
}

function hideFromTeachers($content) {
    if (isAdmin()) {
        echo $content;
    }
}
?>