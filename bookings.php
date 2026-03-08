<?php
require_once 'includes/db_connection.php';
$page_title = 'Bookings';
$action  = $_GET['action'] ?? 'list';
$msg = ''; $msgType = 'success';

$clients = $conn->query("SELECT id, CONCAT(first_name,' ',last_name) as name FROM clients ORDER BY first_name");
$events  = $conn->query("SELECT id, title FROM events WHERE status NOT IN ('Cancelled','Completed') ORDER BY event_date");

// ── CREATE ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_booking'])) {
    $client_id  = (int)$_POST['client_id'];
    $event_id   = (int)$_POST['event_id'];
    $guests     = (int)($_POST['guests'] ?? 1);
    $special    = sanitize($_POST['special_requests'] ?? '', $conn);
    $status     = sanitize($_POST['status'] ?? 'Pending', $conn);
    $ref        = generateRef('BK');
    $conn->query("INSERT INTO bookings (booking_ref,client_id,event_id,guests,special_requests,status) VALUES ('$ref',$client_id,$event_id,$guests,'$special','$status')");
    $msg = "Booking created! Reference: <strong>$ref</strong>"; $action = 'list';
}

// ── UPDATE STATUS ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id     = (int)$_POST['booking_id'];
    $status = sanitize($_POST['status'], $conn);
    $conn->query("UPDATE bookings SET status='$status' WHERE id=$id");
    $msg = 'Booking status updated!'; $action = 'list';
}

// ── DELETE ──────────────────────────────────────────────────
if ($action === 'delete' && isset($_GET['id'])) {
    $conn->query("DELETE FROM bookings WHERE id=".(int)$_GET['id']);
    $msg = 'Booking deleted.'; $action = 'list';
}

// ── APPROVE / REJECT ─────────────────────────────────────────
if ($action === 'approve' && isset($_GET['id'])) {
    $conn->query("UPDATE bookings SET status='Confirmed' WHERE id=".(int)$_GET['id']);
    $msg = 'Booking approved!'; $action = 'list';
}
if ($action === 'reject' && isset($_GET['id'])) {
    $conn->query("UPDATE bookings SET status='Cancelled' WHERE id=".(int)$_GET['id']);
    $msg = 'Booking cancelled.'; $action = 'list';
}

// ── LIST ─────────────────────────────────────────────────────
$filter_status = sanitize($_GET['status'] ?? '', $conn);
$where = $filter_status ? "WHERE b.status='$filter_status'" : '';
$bookings = $conn->query("
    SELECT b.*, CONCAT(c.first_name,' ',c.last_name) as client_name, e.title as event_title, e.event_date
    FROM bookings b
    JOIN clients c ON b.client_id=c.id
    JOIN events e ON b.event_id=e.id
    $where
    ORDER BY b.booked_at DESC
");

include 'includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-success" data-autohide><i class="fas fa-check-circle"></i> <?= $msg ?></div>
<?php endif; ?>

<?php if ($action === 'create'): ?>
<!-- ══ CREATE BOOKING ══════════════════════════════════════ -->
<div class="page-header">
    <div><h1 class="page-title">New Booking</h1></div>
    <a href="bookings.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
</div>
<div class="card">
    <div class="card-header"><span class="card-title">Booking Details</span></div>
    <div class="card-body">
        <form method="POST" data-validate>
            <input type="hidden" name="create_booking" value="1">
            <div class="form-grid" style="margin-bottom:16px;">
                <div class="form-group">
                    <label class="form-label">Client *</label>
                    <select name="client_id" class="form-control" required>
                        <option value="">— Select Client —</option>
                        <?php $clients->data_seek(0); while ($cl = $clients->fetch_assoc()): ?>
                        <option value="<?= $cl['id'] ?>"><?= htmlspecialchars($cl['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Event *</label>
                    <select name="event_id" class="form-control" required>
                        <option value="">— Select Event —</option>
                        <?php $events->data_seek(0); while ($ev = $events->fetch_assoc()): ?>
                        <option value="<?= $ev['id'] ?>"><?= htmlspecialchars($ev['title']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Number of Guests</label>
                    <input type="number" name="guests" class="form-control" value="1" min="1">
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="Pending">Pending</option>
                        <option value="Confirmed">Confirmed</option>
                    </select>
                </div>
                <div class="form-group col-span-2">
                    <label class="form-label">Special Requests</label>
                    <textarea name="special_requests" class="form-control" placeholder="Any special requirements…"></textarea>
                </div>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Booking</button>
                <a href="bookings.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<!-- ══ BOOKINGS LIST ═══════════════════════════════════════ -->
<div class="page-header">
    <div><h1 class="page-title">Bookings</h1><p class="page-subtitle">Track and manage all event bookings</p></div>
    <a href="bookings.php?action=create" class="btn btn-primary"><i class="fas fa-plus"></i> New Booking</a>
</div>

<!-- Status summary cards -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px;">
    <?php
    $bk_pending   = $conn->query("SELECT COUNT(*) c FROM bookings WHERE status='Pending'")->fetch_assoc()['c'];
    $bk_confirmed = $conn->query("SELECT COUNT(*) c FROM bookings WHERE status='Confirmed'")->fetch_assoc()['c'];
    $bk_cancelled = $conn->query("SELECT COUNT(*) c FROM bookings WHERE status='Cancelled'")->fetch_assoc()['c'];
    ?>
    <div class="stat-card accent-warning" style="cursor:pointer;" onclick="location.href='bookings.php?status=Pending'">
        <div class="stat-info"><div class="stat-label">Pending</div><div class="stat-value"><?= $bk_pending ?></div></div>
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card accent-success" style="cursor:pointer;" onclick="location.href='bookings.php?status=Confirmed'">
        <div class="stat-info"><div class="stat-label">Confirmed</div><div class="stat-value"><?= $bk_confirmed ?></div></div>
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
    </div>
    <div class="stat-card accent-brand" style="cursor:pointer;" onclick="location.href='bookings.php?status=Cancelled'">
        <div class="stat-info"><div class="stat-label">Cancelled</div><div class="stat-value"><?= $bk_cancelled ?></div></div>
        <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="filter-row">
            <div class="search-bar"><i class="fas fa-search"></i><input type="text" placeholder="Search bookings…" data-search="bookingsTable"></div>
            <form method="GET" style="display:flex;gap:8px;">
                <select name="status" class="filter-select" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="Pending"   <?= $filter_status==='Pending'?'selected':'' ?>>Pending</option>
                    <option value="Confirmed" <?= $filter_status==='Confirmed'?'selected':'' ?>>Confirmed</option>
                    <option value="Cancelled" <?= $filter_status==='Cancelled'?'selected':'' ?>>Cancelled</option>
                </select>
            </form>
        </div>
        <span style="color:var(--text-dim);font-size:13px;"><?= $bookings->num_rows ?> bookings</span>
    </div>
    <div class="table-wrapper">
        <table class="data-table" id="bookingsTable">
            <thead><tr><th>#</th><th>Reference</th><th>Client</th><th>Event</th><th>Event Date</th><th>Guests</th><th>Status</th><th>Booked On</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($bookings->num_rows > 0): $i=1; while ($bk = $bookings->fetch_assoc()): ?>
            <tr>
                <td class="td-meta"><?= $i++ ?></td>
                <td class="td-primary"><?= htmlspecialchars($bk['booking_ref']) ?></td>
                <td><?= htmlspecialchars($bk['client_name']) ?></td>
                <td><?= htmlspecialchars($bk['event_title']) ?></td>
                <td><?= date('d M Y', strtotime($bk['event_date'])) ?></td>
                <td><?= $bk['guests'] ?></td>
                <td><?= getStatusBadge($bk['status']) ?></td>
                <td class="td-meta"><?= date('d M Y', strtotime($bk['booked_at'])) ?></td>
                <td>
                    <div class="btn-group">
                        <?php if ($bk['status'] === 'Pending'): ?>
                        <a href="bookings.php?action=approve&id=<?= $bk['id'] ?>" class="btn-icon view" title="Approve"><i class="fas fa-check"></i></a>
                        <a href="bookings.php?action=reject&id=<?= $bk['id'] ?>" class="btn-icon" style="color:var(--warning);" title="Reject"><i class="fas fa-times"></i></a>
                        <?php endif; ?>

                        <!-- Quick status update modal trigger -->
                        <button onclick="openStatusModal(<?= $bk['id'] ?>, '<?= $bk['status'] ?>')" class="btn-icon edit" title="Change Status"><i class="fas fa-edit"></i></button>
                        <button onclick="confirmDelete('bookings.php?action=delete&id=<?= $bk['id'] ?>','<?= $bk['booking_ref'] ?>')" class="btn-icon delete"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="9"><div class="empty-state"><i class="fas fa-ticket-alt"></i><h3>No bookings found</h3></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Status Update Modal -->
<div class="modal" id="statusModal">
    <div class="modal-header">
        <h3 class="modal-title">Update Booking Status</h3>
        <button class="modal-close" onclick="closeModal('statusModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
        <input type="hidden" name="update_status" value="1">
        <input type="hidden" name="booking_id" id="statusBookingId">
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">New Status</label>
                <select name="status" id="statusSelect" class="form-control">
                    <option value="Pending">Pending</option>
                    <option value="Confirmed">Confirmed</option>
                    <option value="Cancelled">Cancelled</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('statusModal')">Cancel</button>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button>
        </div>
    </form>
</div>

<script>
function openStatusModal(id, currentStatus) {
    document.getElementById('statusBookingId').value = id;
    document.getElementById('statusSelect').value = currentStatus;
    openModal('statusModal');
}
</script>

<?php include 'includes/footer.php'; ?>
