<?php
session_start();
require_once __DIR__ . '/../config/database.php';
if (empty($_SESSION['admin_logged_in'])) { header('Location: login.html'); exit; }
$db = getDB();

// Review status update
if (($_POST['action'] ?? '') === 'update_review_status') {
  $stmt = $db->prepare('UPDATE reviews SET status = ? WHERE id = ?');
  $stmt->execute([$_POST['review_status'] ?? 'pending', (int)($_POST['review_id'] ?? 0)]);
  $success = 'Review status updated';
}

// Booking delete
if (($_POST['action'] ?? '') === 'delete_booking') {
  $stmt = $db->prepare('DELETE FROM bookings WHERE id = ? LIMIT 1');
  $stmt->execute([(int)($_POST['booking_id'] ?? 0)]);
  $success = 'Booking deleted';
}

// Filters
$rstatus = $_GET['rstatus'] ?? 'all';
if (!in_array($rstatus, ['all','pending','approved','rejected'], true)) $rstatus = 'all';

// Data
$bookings = $db->query("SELECT * FROM bookings ORDER BY created_at DESC LIMIT 50")->fetchAll();
if ($rstatus === 'all') {
  $reviews = $db->query("SELECT * FROM reviews ORDER BY created_at DESC LIMIT 50")->fetchAll();
} else {
  $stmt = $db->prepare('SELECT * FROM reviews WHERE status = ? ORDER BY created_at DESC LIMIT 50');
  $stmt->execute([$rstatus]);
  $reviews = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en"><head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Panel | Khavane Kayaks</title>
  <style>
    body{font-family:system-ui, -apple-system, Segoe UI, Roboto, Arial;margin:0;background:#f8fafc;color:#0f172a}
    .top{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;background:#0ea5e9;color:#fff}
    .container{max-width:1200px;margin:16px auto;padding:0 16px}
    .grid{display:grid;grid-template-columns:1fr;gap:16px}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden}
    .card h2{margin:0;padding:12px 14px;border-bottom:1px solid #eef2f7;font-size:16px}
    table{width:100%;border-collapse:collapse}
    th,td{padding:10px 12px;border-bottom:1px solid #eef2f7;text-align:left;font-size:14px}
    .form-inline{display:flex;gap:8px;align-items:center}
    select,.btn{padding:8px 10px;border:1px solid #d1d5db;border-radius:8px;background:#fff}
    .btn{background:#0ea5e9;color:#fff;border-color:#0ea5e9;cursor:pointer}
    .filters{padding:12px 14px;border-bottom:1px solid #eef2f7;display:flex;justify-content:flex-end}
    .status{display:inline-block;padding:3px 8px;border-radius:999px;font-size:12px}
    .status.pending{background:#fef3c7;color:#92400e}
    .status.approved{background:#d1fae5;color:#065f46}
    .status.rejected{background:#fee2e2;color:#991b1b}
    .ok{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;padding:10px 12px;border-radius:8px;margin:8px 0}
  </style>
</head><body>
  <div class="top">
    <strong>Khavane Kayaks Admin</strong>
    <div>Welcome, <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?> | <a href="logout.php" style="color:#fff">Logout</a></div>
  </div>
  <div class="container">
    <?php if (!empty($success)): ?><div class="ok"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <div class="grid">
      <div class="card">
        <h2>Recent Bookings</h2>
        <div style="overflow-x:auto">
          <table>
            <thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Date</th><th>Package</th><th>People</th><th>Status</th><th>Payment</th><th>Delete</th></tr></thead>
            <tbody>
              <?php foreach ($bookings as $b): ?>
              <tr>
                <td><?= htmlspecialchars($b['booking_id']) ?></td>
                <td><?= htmlspecialchars($b['name']) ?></td>
                <td><?= htmlspecialchars($b['user_phone']) ?></td>
                <td><?= htmlspecialchars($b['visit_date']) ?></td>
                <td><?= htmlspecialchars($b['package_name']) ?></td>
                <td><?= (int)$b['people_count'] ?></td>
                <td><span class="status <?= $b['status'] ?>"><?= htmlspecialchars($b['status']) ?></span></td>
                <td><span class="status <?= $b['payment_status'] ?>"><?= htmlspecialchars($b['payment_status']) ?></span></td>
                <td>
                  <form method="post" onsubmit="return confirm('Delete this booking permanently?');">
                    <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                    <button class="btn btn-danger" type="submit" name="action" value="delete_booking">Delete</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card">
        <h2>Reviews</h2>
        <div class="filters">
          <form method="get">
            <select name="rstatus" onchange="this.form.submit()">
              <option value="all" <?= $rstatus==='all'?'selected':'' ?>>All</option>
              <option value="pending" <?= $rstatus==='pending'?'selected':'' ?>>Pending / प्रलंबित</option>
              <option value="approved" <?= $rstatus==='approved'?'selected':'' ?>>Approved / मान्य</option>
              <option value="rejected" <?= $rstatus==='rejected'?'selected':'' ?>>Rejected / नाकारले</option>
            </select>
          </form>
        </div>
        <div style="overflow-x:auto">
          <table>
            <thead><tr><th>#</th><th>Name</th><th>Phone</th><th>Rating</th><th>Title</th><th>Visit</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($reviews as $r): ?>
              <tr>
                <td>#<?= (int)$r['id'] ?></td>
                <td><?= htmlspecialchars($r['user_name'] ?: 'Anonymous') ?></td>
                <td><?= htmlspecialchars($r['user_phone'] ?: '-') ?></td>
                <td><?= (int)$r['rating'] ?>/5</td>
                <td><?= htmlspecialchars($r['title']) ?></td>
                <td><?= htmlspecialchars($r['visit_date']) ?></td>
                <td><span class="status <?= $r['status'] ?>"><?= htmlspecialchars($r['status']) ?></span></td>
                <td>
                  <form method="post" class="form-inline">
                    <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                    <select name="review_status">
                      <option value="pending" <?= $r['status']==='pending'?'selected':'' ?>>Pending / प्रलंबित</option>
                      <option value="approved" <?= $r['status']==='approved'?'selected':'' ?>>Approved / मान्य</option>
                      <option value="rejected" <?= $r['status']==='rejected'?'selected':'' ?>>Rejected / नाकारले</option>
                    </select>
                    <button class="btn" type="submit" name="action" value="update_review_status">Update</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</body></html>


