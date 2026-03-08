<?php
// ============================================================
// EVENTEASE - Database Connection
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'eventease_db');
define('SITE_NAME', 'EventEase');
define('SITE_VERSION', '1.0.0');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
}

$conn->set_charset('utf8mb4');

// ============================================================
// Session Management
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================
// Helper Functions
// ============================================================

function sanitize($data, $conn) {
    return $conn->real_escape_string(htmlspecialchars(strip_tags(trim($data))));
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit();
    }
}

function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function hasAnyRole($roles) {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], $roles);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function generateRef($prefix = 'BK') {
    return $prefix . '-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function formatCurrency($amount) {
    return 'KES ' . number_format($amount, 2);
}

function getStatusBadge($status) {
    $classes = [
        'Pending'   => 'badge-warning',
        'Confirmed' => 'badge-success',
        'Cancelled' => 'badge-danger',
        'Completed' => 'badge-info',
        'Planning'  => 'badge-secondary',
        'Ongoing'   => 'badge-primary',
        'Failed'    => 'badge-danger',
        'Refunded'  => 'badge-secondary',
    ];
    $cls = $classes[$status] ?? 'badge-secondary';
    return "<span class=\"badge $cls\">$status</span>";
}

function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    return 'Just now';
}

// ============================================================
// Dashboard Stats
// ============================================================
function getDashboardStats($conn) {
    $stats = [];
    $stats['total_events']   = $conn->query("SELECT COUNT(*) as c FROM events")->fetch_assoc()['c'];
    $stats['total_clients']  = $conn->query("SELECT COUNT(*) as c FROM clients")->fetch_assoc()['c'];
    $stats['total_vendors']  = $conn->query("SELECT COUNT(*) as c FROM vendors")->fetch_assoc()['c'];
    $stats['total_bookings'] = $conn->query("SELECT COUNT(*) as c FROM bookings")->fetch_assoc()['c'];
    $stats['pending_bookings'] = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE status='Pending'")->fetch_assoc()['c'];
    $stats['confirmed_bookings'] = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE status='Confirmed'")->fetch_assoc()['c'];
    $stats['total_revenue']  = $conn->query("SELECT COALESCE(SUM(amount),0) as c FROM payments WHERE status='Completed'")->fetch_assoc()['c'];
    $stats['upcoming_events'] = $conn->query("SELECT COUNT(*) as c FROM events WHERE event_date >= CURDATE() AND status != 'Cancelled'")->fetch_assoc()['c'];
    return $stats;
}
?>
