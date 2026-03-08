<?php
require_once 'includes/db_connection.php';
$page_title = 'Clients';

$action  = $_GET['action'] ?? 'list';
$msg     = ''; $msgType = 'success';

// ── CREATE ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_client'])) {
    $first_name = sanitize($_POST['first_name'], $conn);
    $last_name  = sanitize($_POST['last_name'], $conn);
    $email      = sanitize($_POST['email'], $conn);
    $phone      = sanitize($_POST['phone'] ?? '', $conn);
    $address    = sanitize($_POST['address'] ?? '', $conn);
    $city       = sanitize($_POST['city'] ?? '', $conn);
    $country    = sanitize($_POST['country'] ?? 'Kenya', $conn);
    $notes      = sanitize($_POST['notes'] ?? '', $conn);

    // Check email duplicate
    $check = $conn->query("SELECT id FROM clients WHERE email='$email'");
    if ($check->num_rows > 0) {
        $msg = 'A client with this email already exists.'; $msgType = 'danger';
    } else {
        $conn->query("INSERT INTO clients (first_name,last_name,email,phone,address,city,country,notes) VALUES ('$first_name','$last_name','$email','$phone','$address','$city','$country','$notes')");
        $msg = 'Client registered successfully!'; $action = 'list';
    }
}

// ── UPDATE ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_client'])) {
    $id         = (int)$_POST['client_id'];
    $first_name = sanitize($_POST['first_name'], $conn);
    $last_name  = sanitize($_POST['last_name'], $conn);
    $email      = sanitize($_POST['email'], $conn);
    $phone      = sanitize($_POST['phone'] ?? '', $conn);
    $address    = sanitize($_POST['address'] ?? '', $conn);
    $city       = sanitize($_POST['city'] ?? '', $conn);
    $country    = sanitize($_POST['country'] ?? 'Kenya', $conn);
    $notes      = sanitize($_POST['notes'] ?? '', $conn);

    $conn->query("UPDATE clients SET first_name='$first_name',last_name='$last_name',email='$email',phone='$phone',address='$address',city='$city',country='$country',notes='$notes' WHERE id=$id");
    $msg = 'Client updated successfully!'; $action = 'list';
}

// ── DELETE ──────────────────────────────────────────────────
if ($action === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $conn->query("DELETE FROM clients WHERE id=$id");
    $msg = 'Client deleted.'; $action = 'list';
}

// ── FETCH SINGLE ─────────────────────────────────────────────
$edit_client = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $edit_client = $conn->query("SELECT * FROM clients WHERE id=$id")->fetch_assoc();
}

$view_client = null;
if ($action === 'view' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $view_client = $conn->query("SELECT * FROM clients WHERE id=$id")->fetch_assoc();
    $client_events   = $conn->query("SELECT e.title,e.event_date,e.status FROM events e WHERE e.client_id=$id ORDER BY e.event_date DESC");
    $client_bookings = $conn->query("SELECT b.booking_ref, b.status, e.title FROM bookings b JOIN events e ON b.event_id=e.id WHERE b.client_id=$id");
    $client_payments = $conn->query("SELECT p.receipt_no, p.amount, p.payment_date, p.status FROM payments p WHERE p.client_id=$id ORDER BY p.payment_date DESC");
}

// ── LIST ─────────────────────────────────────────────────────
$search = sanitize($_GET['search'] ?? '', $conn);
$where  = $search ? "WHERE first_name LIKE '%$search%' OR last_name LIKE '%$search%' OR email LIKE '%$search%'" : "";
$clients = $conn->query("SELECT c.*, COUNT(b.id) as bookings FROM clients c LEFT JOIN bookings b ON b.client_id=c.id $where GROUP BY c.id ORDER BY c.created_at DESC");

include 'includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>" data-autohide><i class="fas fa-check-circle"></i> <?= $msg ?></div>
<?php endif; ?>

<?php if ($action === 'view' && $view_client): ?>
<!-- ══ VIEW CLIENT ═══════════════════════════════════════ -->
<div class="page-header">
    <div>
        <h1 class="page-title"><?= htmlspecialchars($view_client['first_name'].' '.$view_client['last_name']) ?></h1>
        <p class="page-subtitle">Client Profile</p>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="clients.php?action=edit&id=<?= $view_client['id'] ?>" class="btn btn-secondary"><i class="fas fa-edit"></i> Edit</a>
        <a href="clients.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
</div>
<div class="grid-2">
    <div class="card">
        <div class="card-header"><span class="card-title">Contact Information</span></div>
        <div class="card-body">
            <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px;">
                <div style="width:60px;height:60px;background:var(--brand);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:24px;font-weight:700;color:#fff;"><?= strtoupper(substr($view_client['first_name'],0,1)) ?></div>
                <div>
                    <div style="font-size:18px;font-weight:700;"><?= htmlspecialchars($view_client['first_name'].' '.$view_client['last_name']) ?></div>
                    <div style="color:var(--text-dim);font-size:13px;"><?= htmlspecialchars($view_client['email']) ?></div>
                </div>
            </div>
            <table class="data-table">
                <tr><td class="td-primary" style="width:120px;">Phone</td><td><?= htmlspecialchars($view_client['phone'] ?? 'N/A') ?></td></tr>
                <tr><td class="td-primary">Address</td><td><?= htmlspecialchars($view_client['address'] ?? 'N/A') ?></td></tr>
                <tr><td class="td-primary">City</td><td><?= htmlspecialchars($view_client['city'] ?? 'N/A') ?></td></tr>
                <tr><td class="td-primary">Country</td><td><?= htmlspecialchars($view_client['country'] ?? 'Kenya') ?></td></tr>
                <?php if ($view_client['notes']): ?>
                <tr><td class="td-primary">Notes</td><td><?= htmlspecialchars($view_client['notes']) ?></td></tr>
                <?php endif; ?>
                <tr><td class="td-primary">Member Since</td><td><?= date('d M Y', strtotime($view_client['created_at'])) ?></td></tr>
            </table>
        </div>
    </div>
    <div>
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header"><span class="card-title">Events</span></div>
            <div class="card-body" style="padding:0;">
                <table class="data-table">
                    <thead><tr><th>Event</th><th>Date</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if ($client_events->num_rows > 0): while ($ev = $client_events->fetch_assoc()): ?>
                    <tr><td class="td-primary"><?= htmlspecialchars($ev['title']) ?></td><td><?= date('d M Y', strtotime($ev['event_date'])) ?></td><td><?= getStatusBadge($ev['status']) ?></td></tr>
                    <?php endwhile; else: ?><tr><td colspan="3" style="color:var(--text-dim);">No events</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><span class="card-title">Payments</span></div>
            <div class="card-body" style="padding:0;">
                <table class="data-table">
                    <thead><tr><th>Receipt</th><th>Amount</th><th>Date</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if ($client_payments->num_rows > 0): while ($py = $client_payments->fetch_assoc()): ?>
                    <tr><td class="td-primary"><?= $py['receipt_no'] ?></td><td>KES <?= number_format($py['amount']) ?></td><td><?= date('d M Y', strtotime($py['payment_date'])) ?></td><td><?= getStatusBadge($py['status']) ?></td></tr>
                    <?php endwhile; else: ?><tr><td colspan="4" style="color:var(--text-dim);">No payments</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'create' || ($action === 'edit' && $edit_client)): ?>
<!-- ══ CREATE / EDIT FORM ══════════════════════════════════ -->
<div class="page-header">
    <div>
        <h1 class="page-title"><?= $action === 'edit' ? 'Edit Client' : 'Register New Client' ?></h1>
    </div>
    <a href="clients.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
</div>
<div class="card">
    <div class="card-header"><span class="card-title"><?= $action === 'edit' ? 'Update Client' : 'Client Details' ?></span></div>
    <div class="card-body">
        <form method="POST" data-validate>
            <?php if ($action === 'edit'): ?>
                <input type="hidden" name="client_id" value="<?= $edit_client['id'] ?>">
                <input type="hidden" name="update_client" value="1">
            <?php else: ?>
                <input type="hidden" name="create_client" value="1">
            <?php endif; ?>
            <div class="form-grid" style="margin-bottom:16px;">
                <div class="form-group">
                    <label class="form-label">First Name *</label>
                    <input type="text" name="first_name" class="form-control" required value="<?= htmlspecialchars($edit_client['first_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Last Name *</label>
                    <input type="text" name="last_name" class="form-control" required value="<?= htmlspecialchars($edit_client['last_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Email Address *</label>
                    <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($edit_client['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" placeholder="+254 7xx xxx xxx" value="<?= htmlspecialchars($edit_client['phone'] ?? '') ?>">
                </div>
                <div class="form-group col-span-2">
                    <label class="form-label">Address</label>
                    <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($edit_client['address'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">City</label>
                    <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($edit_client['city'] ?? 'Nairobi') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Country</label>
                    <input type="text" name="country" class="form-control" value="<?= htmlspecialchars($edit_client['country'] ?? 'Kenya') ?>">
                </div>
                <div class="form-group col-span-2">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control"><?= htmlspecialchars($edit_client['notes'] ?? '') ?></textarea>
                </div>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= $action === 'edit' ? 'Update Client' : 'Register Client' ?></button>
                <a href="clients.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<!-- ══ CLIENTS LIST ════════════════════════════════════════ -->
<div class="page-header">
    <div><h1 class="page-title">Clients</h1><p class="page-subtitle">Manage your client base</p></div>
    <a href="clients.php?action=create" class="btn btn-primary"><i class="fas fa-user-plus"></i> Add Client</a>
</div>
<div class="card">
    <div class="card-header">
        <div class="search-bar"><i class="fas fa-search"></i><input type="text" placeholder="Search clients…" data-search="clientsTable"></div>
        <span style="color:var(--text-dim);font-size:13px;"><?= $clients->num_rows ?> clients</span>
    </div>
    <div class="table-wrapper">
        <table class="data-table" id="clientsTable">
            <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>City</th><th>Bookings</th><th>Joined</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($clients->num_rows > 0): $i=1; while ($cl = $clients->fetch_assoc()): ?>
            <tr>
                <td class="td-meta"><?= $i++ ?></td>
                <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:32px;height:32px;background:var(--brand-glow);border:1px solid rgba(255,107,53,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px;color:var(--brand-light);flex-shrink:0;"><?= strtoupper(substr($cl['first_name'],0,1)) ?></div>
                        <span class="td-primary"><?= htmlspecialchars($cl['first_name'].' '.$cl['last_name']) ?></span>
                    </div>
                </td>
                <td><?= htmlspecialchars($cl['email']) ?></td>
                <td><?= htmlspecialchars($cl['phone'] ?? '—') ?></td>
                <td><?= htmlspecialchars($cl['city'] ?? '—') ?></td>
                <td><span class="badge badge-secondary"><?= $cl['bookings'] ?></span></td>
                <td class="td-meta"><?= date('d M Y', strtotime($cl['created_at'])) ?></td>
                <td>
                    <div class="btn-group">
                        <a href="clients.php?action=view&id=<?= $cl['id'] ?>" class="btn-icon view" title="View"><i class="fas fa-eye"></i></a>
                        <a href="clients.php?action=edit&id=<?= $cl['id'] ?>" class="btn-icon edit" title="Edit"><i class="fas fa-edit"></i></a>
                        <button onclick="confirmDelete('clients.php?action=delete&id=<?= $cl['id'] ?>','<?= addslashes($cl['first_name'].' '.$cl['last_name']) ?>')" class="btn-icon delete"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="8"><div class="empty-state"><i class="fas fa-users"></i><h3>No clients yet</h3></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
