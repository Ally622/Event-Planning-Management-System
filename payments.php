<?php
require_once 'includes/db_connection.php';
$page_title = 'Payments';
$action  = $_GET['action'] ?? 'list';
$msg = ''; $msgType = 'success';

$bookings_list = $conn->query("
    SELECT b.id, b.booking_ref, CONCAT(c.first_name,' ',c.last_name) as client_name, e.title as event_title, b.client_id
    FROM bookings b
    JOIN clients c ON b.client_id=c.id
    JOIN events e ON b.event_id=e.id
    WHERE b.status='Confirmed'
    ORDER BY b.booked_at DESC
");

// ── CREATE ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_payment'])) {
    $booking_id  = (int)$_POST['booking_id'];
    $client_id   = (int)$_POST['client_id'];
    $amount      = (float)$_POST['amount'];
    $method      = sanitize($_POST['payment_method'], $conn);
    $date        = sanitize($_POST['payment_date'], $conn);
    $status      = sanitize($_POST['status'] ?? 'Completed', $conn);
    $notes       = sanitize($_POST['notes'] ?? '', $conn);
    $receipt     = generateRef('RCP');
    $conn->query("INSERT INTO payments (receipt_no,booking_id,client_id,amount,payment_method,payment_date,status,notes) VALUES ('$receipt',$booking_id,$client_id,$amount,'$method','$date','$status','$notes')");
    $msg = "Payment recorded! Receipt: <strong>$receipt</strong>"; $action = 'list';
}

// ── DELETE ──────────────────────────────────────────────────
if ($action === 'delete' && isset($_GET['id'])) {
    $conn->query("DELETE FROM payments WHERE id=".(int)$_GET['id']);
    $msg = 'Payment record deleted.'; $action = 'list';
}

// ── VIEW RECEIPT ─────────────────────────────────────────────
$view_payment = null;
if ($action === 'receipt' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $view_payment = $conn->query("
        SELECT p.*, CONCAT(c.first_name,' ',c.last_name) as client_name, c.email as client_email, c.phone as client_phone,
               b.booking_ref, e.title as event_title, e.event_date, e.venue
        FROM payments p
        JOIN clients c ON p.client_id=c.id
        JOIN bookings b ON p.booking_id=b.id
        JOIN events e ON b.event_id=e.id
        WHERE p.id=$id
    ")->fetch_assoc();
}

// ── STATS ─────────────────────────────────────────────────────
$total_revenue   = $conn->query("SELECT COALESCE(SUM(amount),0) c FROM payments WHERE status='Completed'")->fetch_assoc()['c'];
$pending_amount  = $conn->query("SELECT COALESCE(SUM(amount),0) c FROM payments WHERE status='Pending'")->fetch_assoc()['c'];
$total_payments  = $conn->query("SELECT COUNT(*) c FROM payments")->fetch_assoc()['c'];

// ── LIST ─────────────────────────────────────────────────────
$filter_status = sanitize($_GET['status'] ?? '', $conn);
$where = $filter_status ? "WHERE p.status='$filter_status'" : '';
$payments = $conn->query("
    SELECT p.*, CONCAT(c.first_name,' ',c.last_name) as client_name, b.booking_ref, e.title as event_title
    FROM payments p
    JOIN clients c ON p.client_id=c.id
    JOIN bookings b ON p.booking_id=b.id
    JOIN events e ON b.event_id=e.id
    $where
    ORDER BY p.created_at DESC
");

include 'includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-success" data-autohide><i class="fas fa-check-circle"></i> <?= $msg ?></div>
<?php endif; ?>

<?php if ($action === 'receipt' && $view_payment): ?>
<!-- ══ RECEIPT VIEW ════════════════════════════════════════ -->
<div class="page-header">
    <div><h1 class="page-title">Payment Receipt</h1></div>
    <div style="display:flex;gap:10px;">
        <button onclick="printElement('receiptContent')" class="btn btn-primary"><i class="fas fa-print"></i> Print</button>
        <a href="payments.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
</div>
<div class="card" style="max-width:680px;margin:0 auto;">
    <div id="receiptContent">
        <div style="background:var(--brand);padding:28px 32px;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <div style="font-family:'Syne',sans-serif;font-size:24px;font-weight:800;color:#fff;">EventEase</div>
                <div style="font-size:12px;color:rgba(255,255,255,0.8);">Official Payment Receipt</div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:22px;font-weight:700;color:#fff;"><?= htmlspecialchars($view_payment['receipt_no']) ?></div>
                <div style="font-size:12px;color:rgba(255,255,255,0.8);"><?= date('d M Y', strtotime($view_payment['payment_date'])) ?></div>
            </div>
        </div>
        <div style="padding:28px 32px;">
            <div class="grid-2" style="margin-bottom:24px;gap:32px;">
                <div>
                    <div style="font-size:11px;font-weight:600;letter-spacing:0.5px;text-transform:uppercase;color:var(--text-dim);margin-bottom:8px;">Billed To</div>
                    <div style="font-weight:600;font-size:15px;"><?= htmlspecialchars($view_payment['client_name']) ?></div>
                    <div style="color:var(--text-dim);font-size:13px;"><?= htmlspecialchars($view_payment['client_email']) ?></div>
                    <div style="color:var(--text-dim);font-size:13px;"><?= htmlspecialchars($view_payment['client_phone']) ?></div>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;letter-spacing:0.5px;text-transform:uppercase;color:var(--text-dim);margin-bottom:8px;">Event Details</div>
                    <div style="font-weight:600;font-size:15px;"><?= htmlspecialchars($view_payment['event_title']) ?></div>
                    <div style="color:var(--text-dim);font-size:13px;"><?= date('d M Y', strtotime($view_payment['event_date'])) ?></div>
                    <div style="color:var(--text-dim);font-size:13px;"><?= htmlspecialchars($view_payment['venue']) ?></div>
                </div>
            </div>
            <table style="width:100%;border-collapse:collapse;margin-bottom:24px;">
                <thead>
                    <tr style="border-bottom:2px solid var(--border);">
                        <th style="text-align:left;padding:10px;font-size:11px;text-transform:uppercase;letter-spacing:0.5px;color:var(--text-dim);">Description</th>
                        <th style="text-align:right;padding:10px;font-size:11px;text-transform:uppercase;letter-spacing:0.5px;color:var(--text-dim);">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="border-bottom:1px solid var(--border);">
                        <td style="padding:12px 10px;">
                            <div style="font-weight:600;">Event Booking Payment</div>
                            <div style="color:var(--text-dim);font-size:12px;">Ref: <?= htmlspecialchars($view_payment['booking_ref']) ?> | Method: <?= $view_payment['payment_method'] ?></div>
                        </td>
                        <td style="text-align:right;padding:12px 10px;font-weight:700;font-size:16px;color:var(--brand);">KES <?= number_format($view_payment['amount'], 2) ?></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td style="padding:12px 10px;font-weight:700;">TOTAL</td>
                        <td style="text-align:right;padding:12px 10px;font-weight:800;font-size:18px;">KES <?= number_format($view_payment['amount'], 2) ?></td>
                    </tr>
                </tfoot>
            </table>
            <div style="background:var(--dark-3);border-radius:var(--radius-sm);padding:14px;border:1px solid var(--border);">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <div style="font-size:12px;color:var(--text-dim);">Payment Status</div>
                        <div><?= getStatusBadge($view_payment['status']) ?></div>
                    </div>
                    <div style="text-align:right;font-size:12px;color:var(--text-dim);">
                        <div>EventEase Management System</div>
                        <div>Thank you for your business!</div>
                    </div>
                </div>
            </div>
            <?php if ($view_payment['notes']): ?>
            <div style="margin-top:12px;font-size:12px;color:var(--text-dim);"><strong>Notes:</strong> <?= htmlspecialchars($view_payment['notes']) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php elseif ($action === 'create'): ?>
<!-- ══ CREATE PAYMENT ══════════════════════════════════════ -->
<div class="page-header">
    <div><h1 class="page-title">Record Payment</h1></div>
    <a href="payments.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
</div>
<div class="card">
    <div class="card-header"><span class="card-title">Payment Details</span></div>
    <div class="card-body">
        <form method="POST" data-validate>
            <input type="hidden" name="create_payment" value="1">
            <div class="form-grid" style="margin-bottom:16px;">
                <div class="form-group col-span-2">
                    <label class="form-label">Booking *</label>
                    <select name="booking_id" id="bookingSelect" class="form-control" required onchange="setClientId(this)">
                        <option value="">— Select Confirmed Booking —</option>
                        <?php $bookings_list->data_seek(0); while ($bk = $bookings_list->fetch_assoc()): ?>
                        <option value="<?= $bk['id'] ?>" data-client="<?= $bk['client_id'] ?>">
                            <?= htmlspecialchars($bk['booking_ref'] . ' — ' . $bk['client_name'] . ' (' . $bk['event_title'] . ')') ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <input type="hidden" name="client_id" id="clientIdField">
                <div class="form-group">
                    <label class="form-label">Amount (KES) *</label>
                    <input type="number" step="0.01" name="amount" class="form-control" required placeholder="e.g. 250000">
                </div>
                <div class="form-group">
                    <label class="form-label">Payment Method</label>
                    <select name="payment_method" class="form-control">
                        <?php foreach(['Cash','M-Pesa','Bank Transfer','Card','Cheque'] as $m): ?>
                        <option value="<?= $m ?>"><?= $m ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Payment Date *</label>
                    <input type="date" name="payment_date" class="form-control" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="Completed">Completed</option>
                        <option value="Pending">Pending</option>
                        <option value="Failed">Failed</option>
                    </select>
                </div>
                <div class="form-group col-span-2">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" placeholder="e.g. 50% deposit, balance payment…"></textarea>
                </div>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Record Payment</button>
                <a href="payments.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
<script>
function setClientId(sel) {
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('clientIdField').value = opt.getAttribute('data-client') || '';
}
</script>

<?php else: ?>
<!-- ══ PAYMENTS LIST ═══════════════════════════════════════ -->
<div class="page-header">
    <div><h1 class="page-title">Payments</h1><p class="page-subtitle">Track all payments and generate receipts</p></div>
    <a href="payments.php?action=create" class="btn btn-primary"><i class="fas fa-plus"></i> Record Payment</a>
</div>

<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px;">
    <div class="stat-card accent-success">
        <div class="stat-info"><div class="stat-label">Total Revenue</div><div class="stat-value" style="font-size:20px;">KES <?= number_format($total_revenue) ?></div></div>
        <div class="stat-icon"><i class="fas fa-coins"></i></div>
    </div>
    <div class="stat-card accent-warning">
        <div class="stat-info"><div class="stat-label">Pending Amount</div><div class="stat-value" style="font-size:20px;">KES <?= number_format($pending_amount) ?></div></div>
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card accent-info">
        <div class="stat-info"><div class="stat-label">Total Records</div><div class="stat-value"><?= $total_payments ?></div></div>
        <div class="stat-icon"><i class="fas fa-file-invoice-dollar"></i></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="filter-row">
            <div class="search-bar"><i class="fas fa-search"></i><input type="text" placeholder="Search payments…" data-search="paymentsTable"></div>
            <form method="GET">
                <select name="status" class="filter-select" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="Completed" <?= $filter_status==='Completed'?'selected':'' ?>>Completed</option>
                    <option value="Pending"   <?= $filter_status==='Pending'?'selected':'' ?>>Pending</option>
                    <option value="Failed"    <?= $filter_status==='Failed'?'selected':'' ?>>Failed</option>
                    <option value="Refunded"  <?= $filter_status==='Refunded'?'selected':'' ?>>Refunded</option>
                </select>
            </form>
        </div>
        <span style="color:var(--text-dim);font-size:13px;"><?= $payments->num_rows ?> records</span>
    </div>
    <div class="table-wrapper">
        <table class="data-table" id="paymentsTable">
            <thead><tr><th>#</th><th>Receipt No</th><th>Client</th><th>Event</th><th>Booking Ref</th><th>Amount</th><th>Method</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($payments->num_rows > 0): $i=1; while ($py = $payments->fetch_assoc()): ?>
            <tr>
                <td class="td-meta"><?= $i++ ?></td>
                <td class="td-primary"><?= htmlspecialchars($py['receipt_no']) ?></td>
                <td><?= htmlspecialchars($py['client_name']) ?></td>
                <td><?= htmlspecialchars(substr($py['event_title'],0,28)) ?></td>
                <td class="td-meta"><?= htmlspecialchars($py['booking_ref']) ?></td>
                <td style="font-weight:600;color:var(--success);">KES <?= number_format($py['amount']) ?></td>
                <td><span class="category-pill"><?= $py['payment_method'] ?></span></td>
                <td><?= date('d M Y', strtotime($py['payment_date'])) ?></td>
                <td><?= getStatusBadge($py['status']) ?></td>
                <td>
                    <div class="btn-group">
                        <a href="payments.php?action=receipt&id=<?= $py['id'] ?>" class="btn-icon view" title="View Receipt"><i class="fas fa-receipt"></i></a>
                        <button onclick="confirmDelete('payments.php?action=delete&id=<?= $py['id'] ?>','<?= $py['receipt_no'] ?>')" class="btn-icon delete"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="10"><div class="empty-state"><i class="fas fa-credit-card"></i><h3>No payments recorded</h3></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
