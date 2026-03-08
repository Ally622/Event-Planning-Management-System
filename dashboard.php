<?php
require_once 'includes/db_connection.php';
$page_title = 'Dashboard';
include 'includes/header.php';

$stats = getDashboardStats($conn);

// Upcoming events
$upcoming = $conn->query("
    SELECT e.*, c.first_name, c.last_name
    FROM events e
    LEFT JOIN clients c ON e.client_id = c.id
    WHERE e.event_date >= CURDATE() AND e.status != 'Cancelled'
    ORDER BY e.event_date ASC
    LIMIT 6
");

// Recent bookings
$recent_bookings = $conn->query("
    SELECT b.*, c.first_name, c.last_name, e.title as event_title
    FROM bookings b
    JOIN clients c ON b.client_id = c.id
    JOIN events e ON b.event_id = e.id
    ORDER BY b.booked_at DESC
    LIMIT 5
");

// Category distribution
$cat_data = $conn->query("SELECT category, COUNT(*) as total FROM events GROUP BY category ORDER BY total DESC");

// Revenue by month (last 6 months)
$revenue_data = $conn->query("
    SELECT DATE_FORMAT(payment_date,'%b') as month, SUM(amount) as total
    FROM payments
    WHERE status='Completed' AND payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(payment_date,'%Y-%m')
    ORDER BY payment_date ASC
");

$categories = []; $cat_counts = [];
while ($row = $cat_data->fetch_assoc()) {
    $categories[] = $row['category'];
    $cat_counts[]  = (int)$row['total'];
}

$rev_months = []; $rev_totals = [];
while ($row = $revenue_data->fetch_assoc()) {
    $rev_months[] = $row['month'];
    $rev_totals[]  = (float)$row['total'];
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Welcome back, <?= htmlspecialchars($_SESSION['name']) ?>. Here's what's happening today.</p>
    </div>
    <a href="events.php?action=create" class="btn btn-primary">
        <i class="fas fa-plus"></i> New Event
    </a>
</div>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card accent-brand">
        <div class="stat-info">
            <div class="stat-label">Total Events</div>
            <div class="stat-value" data-target="<?= $stats['total_events'] ?>"><?= $stats['total_events'] ?></div>
            <div class="stat-change up"><i class="fas fa-arrow-up"></i> <?= $stats['upcoming_events'] ?> upcoming</div>
        </div>
        <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
    </div>
    <div class="stat-card accent-info">
        <div class="stat-info">
            <div class="stat-label">Total Clients</div>
            <div class="stat-value" data-target="<?= $stats['total_clients'] ?>"><?= $stats['total_clients'] ?></div>
            <div class="stat-change"><i class="fas fa-users"></i> registered</div>
        </div>
        <div class="stat-icon"><i class="fas fa-users"></i></div>
    </div>
    <div class="stat-card accent-purple">
        <div class="stat-info">
            <div class="stat-label">Total Vendors</div>
            <div class="stat-value" data-target="<?= $stats['total_vendors'] ?>"><?= $stats['total_vendors'] ?></div>
            <div class="stat-change"><i class="fas fa-store"></i> partners</div>
        </div>
        <div class="stat-icon"><i class="fas fa-store"></i></div>
    </div>
    <div class="stat-card accent-warning">
        <div class="stat-info">
            <div class="stat-label">Total Bookings</div>
            <div class="stat-value" data-target="<?= $stats['total_bookings'] ?>"><?= $stats['total_bookings'] ?></div>
            <div class="stat-change warning"><i class="fas fa-clock"></i> <?= $stats['pending_bookings'] ?> pending</div>
        </div>
        <div class="stat-icon"><i class="fas fa-ticket-alt"></i></div>
    </div>
    <div class="stat-card accent-success">
        <div class="stat-info">
            <div class="stat-label">Revenue Collected</div>
            <div class="stat-value" style="font-size:20px;">KES <?= number_format($stats['total_revenue']) ?></div>
            <div class="stat-change up"><i class="fas fa-check-circle"></i> completed payments</div>
        </div>
        <div class="stat-icon"><i class="fas fa-coins"></i></div>
    </div>
    <div class="stat-card accent-teal">
        <div class="stat-info">
            <div class="stat-label">Confirmed Bookings</div>
            <div class="stat-value" data-target="<?= $stats['confirmed_bookings'] ?>"><?= $stats['confirmed_bookings'] ?></div>
            <div class="stat-change up"><i class="fas fa-check"></i> approved</div>
        </div>
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
    </div>
</div>

<!-- Main Content Grid -->
<div class="grid-2" style="margin-bottom:20px;">

    <!-- Upcoming Events -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-calendar-check" style="color:var(--brand);margin-right:8px;"></i>Upcoming Events</span>
            <a href="events.php" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <div class="card-body" style="padding:8px 20px;">
            <?php if ($upcoming->num_rows > 0): ?>
                <?php while ($ev = $upcoming->fetch_assoc()): ?>
                <div class="upcoming-event-item">
                    <div class="event-date-box">
                        <span class="event-date-day"><?= date('d', strtotime($ev['event_date'])) ?></span>
                        <span class="event-date-mon"><?= date('M', strtotime($ev['event_date'])) ?></span>
                    </div>
                    <div class="event-info">
                        <h4><?= htmlspecialchars($ev['title']) ?></h4>
                        <p><i class="fas fa-map-marker-alt" style="margin-right:4px;"></i><?= htmlspecialchars($ev['venue']) ?></p>
                    </div>
                    <?= getStatusBadge($ev['status']) ?>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state"><i class="fas fa-calendar"></i><p>No upcoming events</p></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Bookings -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-ticket-alt" style="color:var(--brand);margin-right:8px;"></i>Recent Bookings</span>
            <a href="bookings.php" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-wrapper">
            <table class="data-table">
                <thead><tr><th>Ref</th><th>Client</th><th>Event</th><th>Status</th></tr></thead>
                <tbody>
                <?php if ($recent_bookings->num_rows > 0): ?>
                    <?php while ($bk = $recent_bookings->fetch_assoc()): ?>
                    <tr>
                        <td class="td-primary"><?= htmlspecialchars($bk['booking_ref']) ?></td>
                        <td><?= htmlspecialchars($bk['first_name'] . ' ' . $bk['last_name']) ?></td>
                        <td><?= htmlspecialchars(substr($bk['event_title'], 0, 22)) ?><?= strlen($bk['event_title'])>22?'…':'' ?></td>
                        <td><?= getStatusBadge($bk['status']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="text-center" style="color:var(--text-dim);">No bookings yet</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>

</div>

<!-- Event Categories & Activity -->
<div class="grid-2">
    <!-- Category Breakdown -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-chart-pie" style="color:var(--brand);margin-right:8px;"></i>Events by Category</span>
        </div>
        <div class="card-body">
            <?php
            $colors = ['#FF6B35','#3B82F6','#22C55E','#F59E0B','#8B5CF6','#14B8A6','#EF4444','#F97316'];
            foreach ($categories as $i => $cat):
                $count = $cat_counts[$i];
                $max = max($cat_counts) ?: 1;
                $pct = round(($count / $max) * 100);
                $color = $colors[$i % count($colors)];
            ?>
            <div style="margin-bottom:14px;">
                <div style="display:flex;justify-content:space-between;margin-bottom:5px;font-size:13px;">
                    <span style="color:var(--text-muted);"><?= $cat ?></span>
                    <span style="font-weight:600;"><?= $count ?></span>
                </div>
                <div class="progress-bar-wrap">
                    <div class="progress-bar" data-width="<?= $pct ?>" style="background:<?= $color ?>;width:0%"></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($categories)): ?>
                <p style="color:var(--text-dim);font-size:13px;">No event data available.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Stats / Activity -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-bolt" style="color:var(--brand);margin-right:8px;"></i>Quick Overview</span>
        </div>
        <div class="card-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px;">
                <?php
                $qs = [
                    ['label'=>'Weddings', 'icon'=>'fa-ring', 'color'=>'var(--brand)',
                     'val'=> $conn->query("SELECT COUNT(*) c FROM events WHERE category='Wedding'")->fetch_assoc()['c']],
                    ['label'=>'Conferences', 'icon'=>'fa-podium', 'color'=>'var(--info)',
                     'val'=> $conn->query("SELECT COUNT(*) c FROM events WHERE category='Conference'")->fetch_assoc()['c']],
                    ['label'=>'Vendors Active', 'icon'=>'fa-store', 'color'=>'var(--purple)',
                     'val'=> $conn->query("SELECT COUNT(*) c FROM vendors WHERE is_available=1")->fetch_assoc()['c']],
                    ['label'=>'Payments Done', 'icon'=>'fa-check-circle', 'color'=>'var(--success)',
                     'val'=> $conn->query("SELECT COUNT(*) c FROM payments WHERE status='Completed'")->fetch_assoc()['c']],
                ];
                foreach ($qs as $q): ?>
                <div style="background:var(--dark-3);border-radius:var(--radius-sm);padding:14px;border:1px solid var(--border);">
                    <div style="color:<?= $q['color'] ?>;font-size:20px;margin-bottom:6px;"><i class="fas <?= $q['icon'] ?>"></i></div>
                    <div style="font-family:'Syne',sans-serif;font-size:22px;font-weight:800;"><?= $q['val'] ?></div>
                    <div style="font-size:11px;color:var(--text-dim);margin-top:2px;"><?= $q['label'] ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <div style="border-top:1px solid var(--border);padding-top:16px;">
                <div style="font-size:12px;font-weight:600;letter-spacing:0.5px;text-transform:uppercase;color:var(--text-dim);margin-bottom:10px;">Quick Actions</div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;">
                    <a href="events.php?action=create" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Event</a>
                    <a href="clients.php?action=create" class="btn btn-secondary btn-sm"><i class="fas fa-user-plus"></i> Client</a>
                    <a href="bookings.php?action=create" class="btn btn-secondary btn-sm"><i class="fas fa-ticket-alt"></i> Booking</a>
                    <a href="payments.php?action=create" class="btn btn-secondary btn-sm"><i class="fas fa-credit-card"></i> Payment</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
