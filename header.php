<?php
// ============================================================
// EVENTEASE - Header Include
// ============================================================
requireLogin();
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$user_name = $_SESSION['name'] ?? 'User';
$user_role = ucfirst($_SESSION['role'] ?? 'user');
$user_initials = strtoupper(substr($user_name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Dashboard' ?> — EventEase</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fas fa-calendar-star"></i></div>
        <div class="brand-text">
            <span class="brand-name">EventEase</span>
            <span class="brand-tagline">Management System</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Main Menu</div>
        <a href="dashboard.php" class="nav-item <?= $current_page === 'dashboard' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-th-large"></i></span>
            <span class="nav-label">Dashboard</span>
        </a>
        <a href="events.php" class="nav-item <?= $current_page === 'events' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-calendar-alt"></i></span>
            <span class="nav-label">Events</span>
        </a>
        <a href="clients.php" class="nav-item <?= $current_page === 'clients' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-users"></i></span>
            <span class="nav-label">Clients</span>
        </a>
        <a href="vendors.php" class="nav-item <?= $current_page === 'vendors' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-store"></i></span>
            <span class="nav-label">Vendors</span>
        </a>
        <div class="nav-section-label">Operations</div>
        <a href="bookings.php" class="nav-item <?= $current_page === 'bookings' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-ticket-alt"></i></span>
            <span class="nav-label">Bookings</span>
        </a>
        <a href="payments.php" class="nav-item <?= $current_page === 'payments' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-credit-card"></i></span>
            <span class="nav-label">Payments</span>
        </a>
        <a href="reports.php" class="nav-item <?= $current_page === 'reports' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-chart-bar"></i></span>
            <span class="nav-label">Reports</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar"><?= $user_initials ?></div>
            <div class="user-info">
                <span class="user-name"><?= htmlspecialchars($user_name) ?></span>
                <span class="user-role"><?= $user_role ?></span>
            </div>
            <a href="logout.php" class="logout-btn" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </div>
</aside>

<!-- Main Content Wrapper -->
<div class="main-wrapper" id="mainWrapper">
    <!-- Top Navigation -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <div class="page-breadcrumb">
                <span class="breadcrumb-home"><i class="fas fa-home"></i></span>
                <span class="breadcrumb-sep">/</span>
                <span class="breadcrumb-current"><?= $page_title ?? 'Dashboard' ?></span>
            </div>
        </div>
        <div class="topbar-right">
            <div class="topbar-item" id="notifBtn">
                <i class="fas fa-bell"></i>
                <span class="notif-badge">3</span>
            </div>
            <div class="topbar-divider"></div>
            <div class="topbar-user">
                <div class="topbar-avatar"><?= $user_initials ?></div>
                <div class="topbar-user-info">
                    <span><?= htmlspecialchars($user_name) ?></span>
                    <small><?= $user_role ?></small>
                </div>
            </div>
        </div>
    </header>

    <!-- Page Content -->
    <main class="page-content">
