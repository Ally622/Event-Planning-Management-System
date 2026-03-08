<?php
require_once 'includes/db_connection.php';
$page_title = 'Events';

$action  = $_GET['action'] ?? 'list';
$msg     = '';
$msgType = 'success';

// ── CREATE ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_event'])) {
    $title       = sanitize($_POST['title'], $conn);
    $category    = sanitize($_POST['category'], $conn);
    $description = sanitize($_POST['description'] ?? '', $conn);
    $event_date  = sanitize($_POST['event_date'], $conn);
    $start_time  = sanitize($_POST['start_time'] ?? '', $conn);
    $end_time    = sanitize($_POST['end_time'] ?? '', $conn);
    $venue       = sanitize($_POST['venue'] ?? '', $conn);
    $capacity    = (int)($_POST['capacity'] ?? 0);
    $budget      = (float)($_POST['budget'] ?? 0);
    $status      = sanitize($_POST['status'], $conn);
    $client_id   = (int)($_POST['client_id'] ?? 0) ?: 'NULL';
    $planner_id  = (int)($_POST['planner_id'] ?? 0) ?: 'NULL';

    $stmt = $conn->prepare("INSERT INTO events (title,category,description,event_date,start_time,end_time,venue,capacity,budget,status,client_id,planner_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
    $ci = ($client_id === 'NULL') ? null : (int)$client_id;
    $pi = ($planner_id === 'NULL') ? null : (int)$planner_id;
    $stmt->bind_param('sssssssiidii', $title,$category,$description,$event_date,$start_time,$end_time,$venue,$capacity,$budget,$status,$ci,$pi);
    if ($stmt->execute()) {
        $msg = 'Event created successfully!';
        $action = 'list';
    } else {
        $msg = 'Error creating event: ' . $conn->error;
        $msgType = 'danger';
    }
    $stmt->close();
}

// ── UPDATE ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_event'])) {
    $id          = (int)$_POST['event_id'];
    $title       = sanitize($_POST['title'], $conn);
    $category    = sanitize($_POST['category'], $conn);
    $description = sanitize($_POST['description'] ?? '', $conn);
    $event_date  = sanitize($_POST['event_date'], $conn);
    $start_time  = sanitize($_POST['start_time'] ?? '', $conn);
    $end_time    = sanitize($_POST['end_time'] ?? '', $conn);
    $venue       = sanitize($_POST['venue'] ?? '', $conn);
    $capacity    = (int)($_POST['capacity'] ?? 0);
    $budget      = (float)($_POST['budget'] ?? 0);
    $status      = sanitize($_POST['status'], $conn);
    $client_id   = (int)($_POST['client_id'] ?? 0) ?: null;
    $planner_id  = (int)($_POST['planner_id'] ?? 0) ?: null;

    $stmt = $conn->prepare("UPDATE events SET title=?,category=?,description=?,event_date=?,start_time=?,end_time=?,venue=?,capacity=?,budget=?,status=?,client_id=?,planner_id=? WHERE id=?");
    $stmt->bind_param('sssssssiidinii', $title,$category,$description,$event_date,$start_time,$end_time,$venue,$capacity,$budget,$status,$client_id,$planner_id,$id);
    // Fix binding
    $stmt->close();

    $conn->query("UPDATE events SET title='$title',category='$category',description='$description',event_date='$event_date',start_time='$start_time',end_time='$end_time',venue='$venue',capacity=$capacity,budget=$budget,status='$status',client_id=".($client_id?$client_id:'NULL').",planner_id=".($planner_id?$planner_id:'NULL')." WHERE id=$id");
    $msg = 'Event updated successfully!';
    $action = 'list';
}

// ── DELETE ──────────────────────────────────────────────────
if ($action === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $conn->query("DELETE FROM events WHERE id=$id");
    $msg = 'Event deleted.';
    $action = 'list';
}

// ── FETCH CLIENTS & PLANNERS for form ───────────────────────
$clients  = $conn->query("SELECT id, CONCAT(first_name,' ',last_name) as name FROM clients ORDER BY first_name");
$planners = $conn->query("SELECT id, name FROM users WHERE role IN ('admin','planner') ORDER BY name");

// ── FETCH SINGLE EVENT for edit ──────────────────────────────
$edit_event = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $edit_event = $conn->query("SELECT * FROM events WHERE id=$id")->fetch_assoc();
}

// ── VIEW SINGLE EVENT ────────────────────────────────────────
$view_event = null;
$view_vendors = null;
if ($action === 'view' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $view_event = $conn->query("SELECT e.*, CONCAT(c.first_name,' ',c.last_name) as client_name, u.name as planner_name FROM events e LEFT JOIN clients c ON e.client_id=c.id LEFT JOIN users u ON e.planner_id=u.id WHERE e.id=$id")->fetch_assoc();
    $view_vendors = $conn->query("SELECT v.name, v.category, ev.agreed_rate FROM event_vendors ev JOIN vendors v ON ev.vendor_id=v.id WHERE ev.event_id=$id");
    $view_booking = $conn->query("SELECT b.*, CONCAT(c.first_name,' ',c.last_name) as client_name FROM bookings b JOIN clients c ON b.client_id=c.id WHERE b.event_id=$id")->fetch_assoc();
}

// ── LIST ─────────────────────────────────────────────────────
$filter_status   = sanitize($_GET['status'] ?? '', $conn);
$filter_category = sanitize($_GET['category'] ?? '', $conn);
$where = "WHERE 1=1";
if ($filter_status)   $where .= " AND e.status='$filter_status'";
if ($filter_category) $where .= " AND e.category='$filter_category'";

$events = $conn->query("
    SELECT e.*, CONCAT(c.first_name,' ',c.last_name) as client_name, u.name as planner_name,
           (SELECT COUNT(*) FROM bookings WHERE event_id=e.id) as booking_count
    FROM events e
    LEFT JOIN clients c ON e.client_id=c.id
    LEFT JOIN users u ON e.planner_id=u.id
    $where
    ORDER BY e.event_date ASC
");

include 'includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>" data-autohide><i class="fas fa-check-circle"></i> <?= $msg ?></div>
<?php endif; ?>

<?php if ($action === 'view' && $view_event): ?>
<!-- ══ VIEW EVENT ══════════════════════════════════════════ -->
<div class="page-header">
    <div>
        <h1 class="page-title"><?= htmlspecialchars($view_event['title']) ?></h1>
        <p class="page-subtitle">Event Details</p>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="events.php?action=edit&id=<?= $view_event['id'] ?>" class="btn btn-secondary"><i class="fas fa-edit"></i> Edit</a>
        <a href="events.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
</div>
<div class="grid-2">
    <div class="card">
        <div class="card-header"><span class="card-title">Event Information</span></div>
        <div class="card-body">
            <table class="data-table">
                <tr><td class="td-primary" style="width:140px;">Title</td><td><?= htmlspecialchars($view_event['title']) ?></td></tr>
                <tr><td class="td-primary">Category</td><td><span class="badge badge-secondary"><?= $view_event['category'] ?></span></td></tr>
                <tr><td class="td-primary">Date</td><td><?= date('D, d M Y', strtotime($view_event['event_date'])) ?></td></tr>
                <tr><td class="td-primary">Time</td><td><?= $view_event['start_time'] ? date('h:i A', strtotime($view_event['start_time'])) . ' – ' . date('h:i A', strtotime($view_event['end_time'])) : 'TBD' ?></td></tr>
                <tr><td class="td-primary">Venue</td><td><?= htmlspecialchars($view_event['venue']) ?></td></tr>
                <tr><td class="td-primary">Capacity</td><td><?= number_format($view_event['capacity']) ?> guests</td></tr>
                <tr><td class="td-primary">Budget</td><td><?= formatCurrency($view_event['budget']) ?></td></tr>
                <tr><td class="td-primary">Status</td><td><?= getStatusBadge($view_event['status']) ?></td></tr>
                <tr><td class="td-primary">Client</td><td><?= htmlspecialchars($view_event['client_name'] ?? 'N/A') ?></td></tr>
                <tr><td class="td-primary">Planner</td><td><?= htmlspecialchars($view_event['planner_name'] ?? 'N/A') ?></td></tr>
                <?php if ($view_event['description']): ?>
                <tr><td class="td-primary">Description</td><td><?= htmlspecialchars($view_event['description']) ?></td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
    <div>
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header"><span class="card-title">Assigned Vendors</span></div>
            <div class="card-body" style="padding:0;">
                <table class="data-table">
                    <thead><tr><th>Vendor</th><th>Category</th><th>Rate (KES)</th></tr></thead>
                    <tbody>
                    <?php if ($view_vendors && $view_vendors->num_rows > 0): ?>
                        <?php while ($v = $view_vendors->fetch_assoc()): ?>
                        <tr>
                            <td class="td-primary"><?= htmlspecialchars($v['name']) ?></td>
                            <td><?= $v['category'] ?></td>
                            <td><?= number_format($v['agreed_rate']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3" style="color:var(--text-dim);">No vendors assigned</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if ($view_booking): ?>
        <div class="card">
            <div class="card-header"><span class="card-title">Booking Info</span></div>
            <div class="card-body">
                <table class="data-table">
                    <tr><td class="td-primary">Ref</td><td><?= $view_booking['booking_ref'] ?></td></tr>
                    <tr><td class="td-primary">Client</td><td><?= htmlspecialchars($view_booking['client_name']) ?></td></tr>
                    <tr><td class="td-primary">Guests</td><td><?= $view_booking['guests'] ?></td></tr>
                    <tr><td class="td-primary">Status</td><td><?= getStatusBadge($view_booking['status']) ?></td></tr>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($action === 'create' || ($action === 'edit' && $edit_event)): ?>
<!-- ══ CREATE / EDIT FORM ══════════════════════════════════ -->
<div class="page-header">
    <div>
        <h1 class="page-title"><?= $action === 'edit' ? 'Edit Event' : 'Create New Event' ?></h1>
        <p class="page-subtitle"><?= $action === 'edit' ? 'Update event details' : 'Fill in the details to schedule a new event' ?></p>
    </div>
    <a href="events.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Events</a>
</div>

<div class="card">
    <div class="card-header"><span class="card-title"><?= $action === 'edit' ? 'Edit Event' : 'Event Details' ?></span></div>
    <div class="card-body">
        <form method="POST" data-validate>
            <?php if ($action === 'edit'): ?>
                <input type="hidden" name="event_id" value="<?= $edit_event['id'] ?>">
                <input type="hidden" name="update_event" value="1">
            <?php else: ?>
                <input type="hidden" name="create_event" value="1">
            <?php endif; ?>

            <div class="form-grid" style="margin-bottom:16px;">
                <div class="form-group col-span-2">
                    <label class="form-label">Event Title *</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Alice & Brian Wedding" required
                           value="<?= htmlspecialchars($edit_event['title'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Category *</label>
                    <select name="category" class="form-control" required>
                        <?php foreach(['Wedding','Conference','Birthday','Corporate','Festival','Exhibition','Social','Other'] as $c): ?>
                        <option value="<?= $c ?>" <?= (($edit_event['category'] ?? '') === $c) ? 'selected' : '' ?>><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <?php foreach(['Planning','Confirmed','Ongoing','Completed','Cancelled'] as $s): ?>
                        <option value="<?= $s ?>" <?= (($edit_event['status'] ?? 'Planning') === $s) ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Event Date *</label>
                    <input type="date" name="event_date" class="form-control" required
                           value="<?= $edit_event['event_date'] ?? '' ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Venue</label>
                    <input type="text" name="venue" class="form-control" placeholder="Venue name / location"
                           value="<?= htmlspecialchars($edit_event['venue'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Start Time</label>
                    <input type="time" name="start_time" class="form-control" value="<?= $edit_event['start_time'] ?? '' ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">End Time</label>
                    <input type="time" name="end_time" class="form-control" value="<?= $edit_event['end_time'] ?? '' ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Capacity (guests)</label>
                    <input type="number" name="capacity" class="form-control" placeholder="200"
                           value="<?= $edit_event['capacity'] ?? 0 ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Budget (KES)</label>
                    <input type="number" step="0.01" name="budget" class="form-control" placeholder="500000"
                           value="<?= $edit_event['budget'] ?? 0 ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Client</label>
                    <select name="client_id" class="form-control">
                        <option value="">— Select Client —</option>
                        <?php $clients->data_seek(0); while ($cl = $clients->fetch_assoc()): ?>
                        <option value="<?= $cl['id'] ?>" <?= (($edit_event['client_id'] ?? '') == $cl['id']) ? 'selected' : '' ?>><?= htmlspecialchars($cl['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Event Planner</label>
                    <select name="planner_id" class="form-control">
                        <option value="">— Select Planner —</option>
                        <?php $planners->data_seek(0); while ($pl = $planners->fetch_assoc()): ?>
                        <option value="<?= $pl['id'] ?>" <?= (($edit_event['planner_id'] ?? '') == $pl['id']) ? 'selected' : '' ?>><?= htmlspecialchars($pl['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group col-span-2">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Event description..."><?= htmlspecialchars($edit_event['description'] ?? '') ?></textarea>
                </div>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= $action === 'edit' ? 'Update Event' : 'Create Event' ?></button>
                <a href="events.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<!-- ══ EVENTS LIST ═════════════════════════════════════════ -->
<div class="page-header">
    <div>
        <h1 class="page-title">Events</h1>
        <p class="page-subtitle">Manage all your events in one place</p>
    </div>
    <a href="events.php?action=create" class="btn btn-primary"><i class="fas fa-plus"></i> New Event</a>
</div>

<div class="card">
    <div class="card-header">
        <div class="filter-row">
            <div class="search-bar"><i class="fas fa-search"></i><input type="text" placeholder="Search events…" data-search="eventsTable"></div>
            <form method="GET" style="display:flex;gap:8px;">
                <select name="status" class="filter-select" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <?php foreach(['Planning','Confirmed','Ongoing','Completed','Cancelled'] as $s): ?>
                    <option value="<?= $s ?>" <?= $filter_status===$s?'selected':'' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="category" class="filter-select" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <?php foreach(['Wedding','Conference','Birthday','Corporate','Festival','Exhibition','Social','Other'] as $c): ?>
                    <option value="<?= $c ?>" <?= $filter_category===$c?'selected':'' ?>><?= $c ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <span style="color:var(--text-dim);font-size:13px;"><?= $events->num_rows ?> events</span>
    </div>
    <div class="table-wrapper">
        <table class="data-table" id="eventsTable">
            <thead>
                <tr>
                    <th>#</th><th>Title</th><th>Category</th><th>Date</th>
                    <th>Venue</th><th>Budget</th><th>Bookings</th><th>Status</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($events->num_rows > 0): $i=1; while ($ev = $events->fetch_assoc()): ?>
            <tr>
                <td class="td-meta"><?= $i++ ?></td>
                <td>
                    <span class="td-primary"><?= htmlspecialchars($ev['title']) ?></span>
                    <div class="td-meta"><?= htmlspecialchars($ev['client_name'] ?? '') ?></div>
                </td>
                <td><span class="category-pill"><?= $ev['category'] ?></span></td>
                <td>
                    <?= date('d M Y', strtotime($ev['event_date'])) ?>
                    <?php if ($ev['start_time']): ?><div class="td-meta"><?= date('h:i A', strtotime($ev['start_time'])) ?></div><?php endif; ?>
                </td>
                <td><?= htmlspecialchars($ev['venue']) ?></td>
                <td>KES <?= number_format($ev['budget']) ?></td>
                <td><span class="badge badge-secondary"><?= $ev['booking_count'] ?></span></td>
                <td><?= getStatusBadge($ev['status']) ?></td>
                <td>
                    <div class="btn-group">
                        <a href="events.php?action=view&id=<?= $ev['id'] ?>" class="btn-icon view" title="View"><i class="fas fa-eye"></i></a>
                        <a href="events.php?action=edit&id=<?= $ev['id'] ?>" class="btn-icon edit" title="Edit"><i class="fas fa-edit"></i></a>
                        <button onclick="confirmDelete('events.php?action=delete&id=<?= $ev['id'] ?>','<?= addslashes($ev['title']) ?>')" class="btn-icon delete" title="Delete"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="9"><div class="empty-state"><i class="fas fa-calendar-times"></i><h3>No events found</h3><p>Create your first event to get started.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
