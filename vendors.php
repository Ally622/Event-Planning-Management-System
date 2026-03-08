<?php
require_once 'includes/db_connection.php';
$page_title = 'Vendors';
$action  = $_GET['action'] ?? 'list';
$msg = ''; $msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_vendor'])) {
    $name     = sanitize($_POST['name'], $conn);
    $category = sanitize($_POST['category'], $conn);
    $email    = sanitize($_POST['email'] ?? '', $conn);
    $phone    = sanitize($_POST['phone'] ?? '', $conn);
    $address  = sanitize($_POST['address'] ?? '', $conn);
    $city     = sanitize($_POST['city'] ?? '', $conn);
    $desc     = sanitize($_POST['description'] ?? '', $conn);
    $rate     = (float)($_POST['rate'] ?? 0);
    $rating   = (float)($_POST['rating'] ?? 0);
    $avail    = isset($_POST['is_available']) ? 1 : 0;
    $conn->query("INSERT INTO vendors (name,category,email,phone,address,city,description,rate,rating,is_available) VALUES ('$name','$category','$email','$phone','$address','$city','$desc',$rate,$rating,$avail)");
    $msg = 'Vendor added successfully!'; $action = 'list';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_vendor'])) {
    $id       = (int)$_POST['vendor_id'];
    $name     = sanitize($_POST['name'], $conn);
    $category = sanitize($_POST['category'], $conn);
    $email    = sanitize($_POST['email'] ?? '', $conn);
    $phone    = sanitize($_POST['phone'] ?? '', $conn);
    $address  = sanitize($_POST['address'] ?? '', $conn);
    $city     = sanitize($_POST['city'] ?? '', $conn);
    $desc     = sanitize($_POST['description'] ?? '', $conn);
    $rate     = (float)($_POST['rate'] ?? 0);
    $rating   = (float)($_POST['rating'] ?? 0);
    $avail    = isset($_POST['is_available']) ? 1 : 0;
    $conn->query("UPDATE vendors SET name='$name',category='$category',email='$email',phone='$phone',address='$address',city='$city',description='$desc',rate=$rate,rating=$rating,is_available=$avail WHERE id=$id");
    $msg = 'Vendor updated!'; $action = 'list';
}

if ($action === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $conn->query("DELETE FROM vendors WHERE id=$id");
    $msg = 'Vendor deleted.'; $action = 'list';
}

$edit_vendor = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $edit_vendor = $conn->query("SELECT * FROM vendors WHERE id=".(int)$_GET['id'])->fetch_assoc();
}

$filter_cat = sanitize($_GET['category'] ?? '', $conn);
$where = $filter_cat ? "WHERE category='$filter_cat'" : '';
$vendors = $conn->query("SELECT * FROM vendors $where ORDER BY name");

include 'includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>" data-autohide><i class="fas fa-check-circle"></i> <?= $msg ?></div>
<?php endif; ?>

<?php if ($action === 'create' || ($action === 'edit' && $edit_vendor)): ?>
<div class="page-header">
    <div><h1 class="page-title"><?= $action === 'edit' ? 'Edit Vendor' : 'Add New Vendor' ?></h1></div>
    <a href="vendors.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
</div>
<div class="card">
    <div class="card-header"><span class="card-title">Vendor Information</span></div>
    <div class="card-body">
        <form method="POST" data-validate>
            <?php if ($action === 'edit'): ?>
                <input type="hidden" name="vendor_id" value="<?= $edit_vendor['id'] ?>">
                <input type="hidden" name="update_vendor" value="1">
            <?php else: ?>
                <input type="hidden" name="create_vendor" value="1">
            <?php endif; ?>
            <div class="form-grid" style="margin-bottom:16px;">
                <div class="form-group">
                    <label class="form-label">Vendor Name *</label>
                    <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($edit_vendor['name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Category *</label>
                    <select name="category" class="form-control" required>
                        <?php foreach(['Caterer','Decorator','Photographer','Videographer','Venue','Music','Transport','Security','Florist','Other'] as $c): ?>
                        <option value="<?= $c ?>" <?= (($edit_vendor['category'] ?? '') === $c)?'selected':'' ?>><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($edit_vendor['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($edit_vendor['phone'] ?? '') ?>">
                </div>
                <div class="form-group col-span-2">
                    <label class="form-label">Address</label>
                    <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($edit_vendor['address'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">City</label>
                    <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($edit_vendor['city'] ?? 'Nairobi') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Service Rate (KES)</label>
                    <input type="number" step="0.01" name="rate" class="form-control" value="<?= $edit_vendor['rate'] ?? 0 ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Rating (0.0 – 5.0)</label>
                    <input type="number" step="0.1" min="0" max="5" name="rating" class="form-control" value="<?= $edit_vendor['rating'] ?? 0 ?>">
                </div>
                <div class="form-group" style="justify-content:center;">
                    <label class="form-label">Availability</label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-top:10px;">
                        <input type="checkbox" name="is_available" value="1" <?= (($edit_vendor['is_available'] ?? 1) == 1)?'checked':'' ?> style="width:16px;height:16px;accent-color:var(--brand);">
                        <span style="color:var(--text-muted);">Available for booking</span>
                    </label>
                </div>
                <div class="form-group col-span-2">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control"><?= htmlspecialchars($edit_vendor['description'] ?? '') ?></textarea>
                </div>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= $action === 'edit' ? 'Update' : 'Add Vendor' ?></button>
                <a href="vendors.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<div class="page-header">
    <div><h1 class="page-title">Vendors</h1><p class="page-subtitle">Manage your service provider network</p></div>
    <a href="vendors.php?action=create" class="btn btn-primary"><i class="fas fa-plus"></i> Add Vendor</a>
</div>
<div class="card">
    <div class="card-header">
        <div class="filter-row">
            <div class="search-bar"><i class="fas fa-search"></i><input type="text" placeholder="Search vendors…" data-search="vendorsTable"></div>
            <form method="GET">
                <select name="category" class="filter-select" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <?php foreach(['Caterer','Decorator','Photographer','Videographer','Venue','Music','Transport','Security','Florist','Other'] as $c): ?>
                    <option value="<?= $c ?>" <?= $filter_cat===$c?'selected':'' ?>><?= $c ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <span style="color:var(--text-dim);font-size:13px;"><?= $vendors->num_rows ?> vendors</span>
    </div>
    <div class="table-wrapper">
        <table class="data-table" id="vendorsTable">
            <thead><tr><th>#</th><th>Vendor</th><th>Category</th><th>Contact</th><th>City</th><th>Rate (KES)</th><th>Rating</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($vendors->num_rows > 0): $i=1; while ($v = $vendors->fetch_assoc()): ?>
            <tr>
                <td class="td-meta"><?= $i++ ?></td>
                <td>
                    <span class="td-primary"><?= htmlspecialchars($v['name']) ?></span>
                    <?php if ($v['description']): ?><div class="td-meta"><?= htmlspecialchars(substr($v['description'],0,40)) ?>…</div><?php endif; ?>
                </td>
                <td><span class="category-pill"><?= $v['category'] ?></span></td>
                <td>
                    <?= htmlspecialchars($v['phone'] ?? '—') ?>
                    <?php if ($v['email']): ?><div class="td-meta"><?= htmlspecialchars($v['email']) ?></div><?php endif; ?>
                </td>
                <td><?= htmlspecialchars($v['city'] ?? '—') ?></td>
                <td><?= number_format($v['rate']) ?></td>
                <td>
                    <div style="display:flex;align-items:center;gap:4px;">
                        <span class="star-rating">★</span>
                        <span><?= number_format($v['rating'],1) ?></span>
                    </div>
                </td>
                <td><?= $v['is_available'] ? '<span class="badge badge-success">Available</span>' : '<span class="badge badge-danger">Unavailable</span>' ?></td>
                <td>
                    <div class="btn-group">
                        <a href="vendors.php?action=edit&id=<?= $v['id'] ?>" class="btn-icon edit"><i class="fas fa-edit"></i></a>
                        <button onclick="confirmDelete('vendors.php?action=delete&id=<?= $v['id'] ?>','<?= addslashes($v['name']) ?>')" class="btn-icon delete"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="9"><div class="empty-state"><i class="fas fa-store"></i><h3>No vendors yet</h3></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
