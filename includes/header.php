<?php
// Start session and check if user is logged in
session_start();
if (!isset($_SESSION['user_id']) && basename($_SERVER['PHP_SELF']) != 'login.php' && basename($_SERVER['PHP_SELF']) != 'index.php') {
    header('Location: /sports_management/login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>Sports Equipment Management System</title>
    <link rel="stylesheet" href="/sports_management/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="/sports_management/js/script.js" defer></script>
</head>
<body>
    <header class="main-header">
        <div class="container header-content">
            <div class="logo">
                <i class="fas fa-dumbbell"></i>
                <h1>Sports Equipment Manager</h1>
            </div>
            <?php if (isset($_SESSION['user_id'])): ?>
            <nav class="main-nav">
                <button class="hamburger" aria-label="Toggle navigation">
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                </button>
                <ul>
                    <li><a href="/sports_management/dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="/sports_management/equipment/" class="<?php echo strpos($_SERVER['PHP_SELF'], '/equipment/') !== false ? 'active' : ''; ?>"><i class="fas fa-tools"></i> Equipment</a></li>
                    <li><a href="/sports_management/borrowers/" class="<?php echo strpos($_SERVER['PHP_SELF'], '/borrowers/') !== false ? 'active' : ''; ?>"><i class="fas fa-users"></i> Students</a></li>
                    <li><a href="/sports_management/transactions.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'transactions.php' ? 'active' : ''; ?>"><i class="fas fa-exchange-alt"></i> Transactions</a></li>
                </ul>
            </nav>
            <div class="user-menu">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?></span>
                </div>
                <a href="/sports_management/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
            <?php endif; ?>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $_SESSION['success_message']; ?>
                    <?php unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $_SESSION['error_message']; ?>
                    <?php unset($_SESSION['error_message']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['warning_message'])): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $_SESSION['warning_message']; ?>
                    <?php unset($_SESSION['warning_message']); ?>
                </div>
            <?php endif; ?>