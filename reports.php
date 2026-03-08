<?php
require_once 'includes/db_connection.php';
$page_title = 'Reports';
include 'includes/header.php';

// ── Report Data ──────────────────────────────────────────────
// Events by status
$events_by_status = $conn->query("SELECT status, COUNT(*) as total FROM events GROUP BY status");
// Events by category
$events_by_cat = $conn->query("SELECT category, COUNT(*) as total FROM events GROUP BY category ORDER BY total DESC");
// Clients by city
$clients_by_city = $conn->query("SELECT city, COUNT(*) as total FROM clients WHERE city != '' GROUP BY city ORDER BY total DESC LIMIT 6");
// Top vendors by assignments
$top_vendors = $conn->query("SELECT v.name, v.category, COUNT(ev.id) as assignments, v.rating FROM vendors v LEFT JOIN event_vendors ev ON v.id=ev.vendor_id GROUP BY v.id ORDER BY assignments DESC LIMIT 8");
// Revenue by month
$revenue_monthly = $conn->query("SELECT DATE_FORMAT(payment_date,'%b %Y') as period, SUM(amount) as total, COUNT(*) as count FROM payments WHERE status='Completed' GROUP BY DATE_FORMAT(payment_date,'%Y-%m') ORDER BY payment_date DESC LIMIT 12");
// Payment methods
$payment_methods = $conn->query("SELECT payment_method, COUNT(*) as total, SUM(amount) as amount FROM payments WHERE status='Completed' GROUP BY payment_method ORDER BY amount DESC");
// Booking conversion
$bk_stats = $conn->query("SELECT status, COUNT(*) as total FROM bookings GROUP BY status");
// Summary
$summary = [
    'total_events'   => $conn->query("SELECT COUNT(*) c FROM events")->fetch_assoc()['c'],
    'total_clients'  => $conn->query("SELECT COUNT(*) c FROM clients")->fetch_assoc()['c'],
    'total_vendors'  => $conn->query("SELECT COUNT(*) c FROM vendors")->fetch_assoc()['c'],
    'total_bookings' => $conn->query("SELECT COUNT(*) c FROM bookings")->fetch_assoc()['c'],
    'total_revenue'  => $conn->query("SELECT COALESCE(SUM(amount),0) c FROM payments WHERE status='Completed'")->fetch_assoc()['c'],
    'avg_event_budget'=> $conn->query("SELECT COALESCE(AVG(budget),0) c FROM events")->fetch_assoc()['c'],
];
?>

<div class="page-header">
    <div><h1 class="page-title">Reports & Analytics</h1><p class="page-subtitle">Comprehensive overview of your event management data</p></div>
    <button onclick="window.print()" class="btn btn-secondary"><i class="fas fa-print"></i> Print Report</button>
</div>

<!-- Summary Banner -->
<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card accent-brand">
        <div class="stat-info"><div class="stat-label">Total Events</div><div class="stat-value"><?= $summary['total_events'] ?></div></div>
        <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
    </div>
    <div class="stat-card accent-info">
        <div class="stat-info"><div class="stat-label">Total Clients</div><div class="stat-value"><?= $summary['total_clients'] ?></div></div>
        <div class="stat-icon"><i class="fas fa-users"></i></div>
    </div>
    <div class="stat-card accent-purple">
        <div class="stat-info"><div class="stat-label">Total Vendors</div><div class="stat-value"><?= $summary['total_vendors'] ?></div></div>
        <div class="stat-icon"><i class="fas fa-store"></i></div>
    </div>
    <div class="stat-card accent-success">
        <div class="stat-info"><div class="stat-label">Total Revenue (KES)</div><div class="stat-value" style="font-size:20px;"><?= number_format($summary['total_revenue']) ?></div></div>
        <div class="stat-icon"><i class="fas fa-coins"></i></div>
    </div>
</div>

<div class="grid-2" style="margin-bottom:20px;">
    <!-- Events by Category -->
    <div class="card">
        <div class="card-header"><span class="card-title"><i class="fas fa-chart-bar" style="color:var(--brand);margin-right:8px;"></i>Events by Category</span></div>
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead><tr><th>Category</th><th>Total</th><th>Share</th></tr></thead>
                <tbody>
                <?php
                $colors2 = ['#FF6B35','#3B82F6','#22C55E','#F59E0B','#8B5CF6','#14B8A6','#EF4444','#F97316'];
                $i = 0; $all_cats = [];
                while ($row = $events_by_cat->fetch_assoc()) $all_cats[] = $row;
                $max_cat = max(array_column($all_cats, 'total') ?: [1]);
                foreach ($all_cats as $row):
                    $pct = round($row['total'] / $max_cat * 100);
                    $c = $colors2[$i++ % count($colors2)];
                ?>
                <tr>
                    <td class="td-primary"><?= $row['category'] ?></td>
                    <td><?= $row['total'] ?></td>
                    <td style="width:180px;">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div class="progress-bar-wrap" style="flex:1;"><div class="progress-bar" data-width="<?= $pct ?>" style="background:<?= $c ?>;width:0%"></div></div>
                            <span style="font-size:11px;color:var(--text-dim);width:28px;"><?= $pct ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Events by Status -->
    <div class="card">
        <div class="card-header"><span class="card-title"><i class="fas fa-chart-pie" style="color:var(--brand);margin-right:8px;"></i>Events by Status</span></div>
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead><tr><th>Status</th><th>Count</th></tr></thead>
                <tbody>
                <?php while ($row = $events_by_status->fetch_assoc()): ?>
                <tr><td><?= getStatusBadge($row['status']) ?></td><td class="td-primary"><?= $row['total'] ?></td></tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <div style="padding:0;">
            <div class="card-header" style="border-top:1px solid var(--border);"><span class="card-title">Booking Conversion</span></div>
            <table class="data-table">
                <thead><tr><th>Status</th><th>Count</th></tr></thead>
                <tbody>
                <?php while ($row = $bk_stats->fetch_assoc()): ?>
                <tr><td><?= getStatusBadge($row['status']) ?></td><td class="td-primary"><?= $row['total'] ?></td></tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid-2" style="margin-bottom:20px;">
    <!-- Revenue by Month -->
    <div class="card">
        <div class="card-header"><span class="card-title"><i class="fas fa-chart-line" style="color:var(--brand);margin-right:8px;"></i>Revenue by Month</span></div>
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead><tr><th>Period</th><th>Transactions</th><th>Revenue (KES)</th></tr></thead>
                <tbody>
                <?php
                $rev_rows = [];
                while ($row = $revenue_monthly->fetch_assoc()) $rev_rows[] = $row;
                if (empty($rev_rows)): ?>
                <tr><td colspan="3" style="color:var(--text-dim);padding:20px;">No completed payments yet.</td></tr>
                <?php else: foreach ($rev_rows as $row): ?>
                <tr>
                    <td class="td-primary"><?= $row['period'] ?></td>
                    <td><?= $row['count'] ?></td>
                    <td style="color:var(--success);font-weight:600;">KES <?= number_format($row['total']) ?></td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Payment Methods -->
    <div class="card">
        <div class="card-header"><span class="card-title"><i class="fas fa-credit-card" style="color:var(--brand);margin-right:8px;"></i>Payment Methods</span></div>
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead><tr><th>Method</th><th>Transactions</th><th>Total (KES)</th></tr></thead>
                <tbody>
                <?php while ($row = $payment_methods->fetch_assoc()): ?>
                <tr>
                    <td class="td-primary"><span class="category-pill"><?= $row['payment_method'] ?></span></td>
                    <td><?= $row['total'] ?></td>
                    <td style="color:var(--success);font-weight:600;">KES <?= number_format($row['amount']) ?></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Top Vendors -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-star" style="color:var(--brand);margin-right:8px;"></i>Top Vendors by Assignments</span>
    </div>
    <div class="table-wrapper">
        <table class="data-table">
            <thead><tr><th>#</th><th>Vendor</th><th>Category</th><th>Assignments</th><th>Rating</th></tr></thead>
            <tbody>
            <?php $r=1; while ($row = $top_vendors->fetch_assoc()): ?>
            <tr>
                <td class="td-meta"><?= $r++ ?></td>
                <td class="td-primary"><?= htmlspecialchars($row['name']) ?></td>
                <td><span class="category-pill"><?= $row['category'] ?></span></td>
                <td><span class="badge badge-secondary"><?= $row['assignments'] ?></span></td>
                <td><span class="star-rating">★</span> <?= number_format($row['rating'],1) ?></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Clients by City -->
<div class="card">
    <div class="card-header"><span class="card-title"><i class="fas fa-map-marker-alt" style="color:var(--brand);margin-right:8px;"></i>Clients by City</span></div>
    <div class="card-body">
        <?php $cities = []; while ($row = $clients_by_city->fetch_assoc()) $cities[] = $row; ?>
        <?php $max_city = max(array_column($cities,'total') ?: [1]); ?>
        <?php foreach ($cities as $i => $row):
            $pct = round($row['total'] / $max_city * 100);
            $c = $colors2[$i % count($colors2)];
        ?>
        <div style="margin-bottom:14px;">
            <div style="display:flex;justify-content:space-between;margin-bottom:5px;font-size:13px;">
                <span style="color:var(--text-muted);"><?= htmlspecialchars($row['city']) ?></span>
                <span style="font-weight:600;"><?= $row['total'] ?> clients</span>
            </div>
            <div class="progress-bar-wrap">
                <div class="progress-bar" data-width="<?= $pct ?>" style="background:<?= $c ?>;width:0%"></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
