<?php
session_start();
require_once __DIR__ . '/../config/database.php';
if (empty($_SESSION['admin_logged_in'])) { header('Location: login.html'); exit; }
$db = getDB();

// Actions
if (($_POST['action'] ?? '') === 'update_status') {
    $stmt = $db->prepare("UPDATE bookings SET status = ?, payment_status = ? WHERE id = ?");
    $stmt->execute([$_POST['status'] ?? 'pending', $_POST['payment_status'] ?? 'pending', (int)($_POST['booking_id'] ?? 0)]);
    $success = 'Booking updated successfully';
}
if (($_POST['action'] ?? '') === 'delete_booking') {
    $stmt = $db->prepare("DELETE FROM bookings WHERE id = ? LIMIT 1");
    $stmt->execute([(int)($_POST['booking_id'] ?? 0)]);
    $success = 'Booking deleted successfully';
}
if (($_POST['action'] ?? '') === 'update_review_status') {
    $stmt = $db->prepare("UPDATE reviews SET status = ? WHERE id = ?");
    $stmt->execute([$_POST['review_status'] ?? 'pending', (int)($_POST['review_id'] ?? 0)]);
    $success = 'Review status updated';
}
if (($_POST['action'] ?? '') === 'delete_review') {
    $stmt = $db->prepare("DELETE FROM reviews WHERE id = ?");
    $stmt->execute([(int)($_POST['review_id'] ?? 0)]);
    $success = 'Review deleted';
}
// (Removed) admin_add_review handler

// Filters
$rstatus = $_GET['rstatus'] ?? 'all';
if (!in_array($rstatus, ['all','pending','approved','rejected'], true)) { $rstatus = 'all'; }

// Stats
$stats = [
  'total_bookings' => 0,
  'pending_bookings' => 0,
  'confirmed_bookings' => 0,
  'revenue' => 0,
  'total_reviews' => 0,
  'pending_reviews' => 0,
];
$stats['total_bookings'] = (int)$db->query("SELECT COUNT(*) c FROM bookings")->fetch()['c'];
$stats['pending_bookings'] = (int)$db->query("SELECT COUNT(*) c FROM bookings WHERE status='pending'")->fetch()['c'];
$stats['confirmed_bookings'] = (int)$db->query("SELECT COUNT(*) c FROM bookings WHERE status='confirmed'")->fetch()['c'];
$rv = $db->query("SELECT COALESCE(SUM(total_amount),0) s FROM bookings WHERE payment_status='paid'")->fetch();
$stats['revenue'] = (float)($rv['s'] ?? 0);
$stats['total_reviews'] = (int)$db->query("SELECT COUNT(*) c FROM reviews")->fetch()['c'];
$stats['pending_reviews'] = (int)$db->query("SELECT COUNT(*) c FROM reviews WHERE status='pending'")->fetch()['c'];

// Recent
$recentBookings = $db->query("SELECT * FROM bookings ORDER BY created_at DESC LIMIT 50")->fetchAll();

// Grouped bookings by date and time_slot
$grouped = $db->query("SELECT visit_date, time_slot, COUNT(*) AS bookings, COALESCE(SUM(people_count),0) AS people, COALESCE(SUM(total_amount),0) AS amount FROM bookings GROUP BY visit_date, time_slot ORDER BY visit_date DESC, FIELD(time_slot,'sunrise','morning','sunset'), time_slot ASC")->fetchAll();
if ($rstatus === 'all') {
    $recentReviews = $db->query("SELECT * FROM reviews ORDER BY created_at DESC LIMIT 50")->fetchAll();
} else {
    $stmt = $db->prepare("SELECT * FROM reviews WHERE status = ? ORDER BY created_at DESC LIMIT 50");
    $stmt->execute([$rstatus]);
    $recentReviews = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en"><head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard | Khavane Kayaks</title>
    <style>
    body{font-family:system-ui, -apple-system, Segoe UI, Roboto, Arial;margin:0;background:#f8fafc;color:#0f172a}
    a{color:inherit}
    .top{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;background:#0ea5e9;color:#fff}
    .nav a{color:#fff;text-decoration:none;margin-left:14px;opacity:.95}
    .nav a:hover{opacity:1}
    .container{max-width:1200px;margin:16px auto;padding:0 16px}
    .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px;box-shadow:0 10px 24px rgba(2,6,23,.06)}
    .k{font-size:13px;color:#64748b}
    .v{font-size:24px;font-weight:700;margin-top:6px}
    .row{display:grid;grid-template-columns:1fr;gap:16px;margin-top:16px}
    table{width:100%;border-collapse:collapse}
    th,td{padding:10px 12px;border-bottom:1px solid #eef2f7;text-align:left;font-size:14px}
    .status{display:inline-block;padding:3px 8px;border-radius:999px;font-size:12px}
    .status.pending{background:#fef3c7;color:#92400e}
    .status.confirmed{background:#d1fae5;color:#065f46}
    .status.paid{background:#d1fae5;color:#065f46}
    .status.rejected{background:#fee2e2;color:#991b1b}
    .status.approved{background:#dbeafe;color:#1e40af}
    </style>
</head><body>
  <div class="top">
    <strong>Khavane Kayaks – Dashboard</strong>
    <div class="nav">
      <a href="dashboard.php">Dashboard</a>
      <a href="login.html" onclick="return confirm('Logout?');" style="margin-left:18px">Logout</a>
                    </div>
                </div>
  <div class="container">
    <?php if (isset($success)): ?>
    <div style="background:#d1fae5;color:#065f46;padding:12px;border-radius:8px;margin-bottom:16px;border:1px solid #a7f3d0">
      <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
    <div class="grid">
      <div class="card"><div class="k">Total Bookings</div><div class="v"><?= number_format($stats['total_bookings']) ?></div></div>
      <div class="card"><div class="k">Pending Bookings</div><div class="v"><?= number_format($stats['pending_bookings']) ?></div></div>
      <div class="card"><div class="k">Confirmed</div><div class="v"><?= number_format($stats['confirmed_bookings']) ?></div></div>
      <div class="card"><div class="k">Revenue (paid)</div><div class="v">₹<?= number_format($stats['revenue']) ?></div></div>
      <div class="card"><div class="k">Total Reviews</div><div class="v"><?= number_format($stats['total_reviews']) ?></div></div>
      <div class="card"><div class="k">Pending Reviews</div><div class="v"><?= number_format($stats['pending_reviews']) ?></div></div>
        </div>

    <div class="row">
      <div class="card">
        <h3 style="margin:0 0 8px">Bookings by Time Slot</h3>
        <div style="overflow-x:auto">
          <table>
            <thead><tr><th>Date</th><th>Time Slot</th><th>Total Bookings</th><th>Total People</th><th>Total Amount</th></tr></thead>
            <tbody>
              <?php foreach ($grouped as $g): ?>
              <tr>
                <td><?= htmlspecialchars($g['visit_date']) ?></td>
                <td><?= htmlspecialchars($g['time_slot']) ?></td>
                <td><?= (int)$g['bookings'] ?></td>
                <td><?= (int)$g['people'] ?></td>
                <td>₹<?= number_format($g['amount']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="card">
        <h3 style="margin:0 0 8px">Bookings (Manage)</h3>
        <div style="overflow-x:auto">
          <table>
            <thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Date</th><th>Package</th><th>People</th><th>Amount</th><th>Status</th><th>Payment</th><th>Delete</th></tr></thead>
            <tbody>
              <?php foreach ($recentBookings as $b): ?>
              <tr>
                <td><?= htmlspecialchars($b['booking_id']) ?></td>
                <td><?= htmlspecialchars($b['name']) ?></td>
                <td><?= htmlspecialchars($b['user_phone']) ?></td>
                <td><?= htmlspecialchars($b['visit_date']) ?></td>
                <td><?= htmlspecialchars($b['package_name']) ?></td>
                <td><?= (int)$b['people_count'] ?></td>
                <td>₹<?= number_format($b['total_amount']) ?></td>
                <td><span class="status <?= $b['status'] ?>"><?= htmlspecialchars($b['status']) ?></span></td>
                <td><span class="status <?= $b['payment_status'] ?>"><?= htmlspecialchars($b['payment_status']) ?></span></td>
                <td>
                  <form method="post" onsubmit="return confirm('Delete this booking permanently?');">
                    <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                    <button type="submit" name="action" value="delete_booking" style="padding:8px 10px;border:none;border-radius:8px;background:#dc2626;color:#fff;cursor:pointer">Delete</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
            </div>
        </div>

      <div class="card">
        <h3 style="margin:0 0 8px">Reviews (Manage)</h3>
        <div class="filters" style="margin-bottom:8px">
          <form method="get" style="display:flex;gap:8px;align-items:center">
            <label style="font-size:13px;color:#64748b">Filter:</label>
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
              <?php foreach ($recentReviews as $r): ?>
              <tr>
                <td>#<?= (int)$r['id'] ?></td>
                <td><?= htmlspecialchars($r['user_name'] ?: 'Anonymous') ?></td>
                <td><?= htmlspecialchars($r['user_phone'] ?: '-') ?></td>
                <td><?= (int)$r['rating'] ?>/5</td>
                <td><?= htmlspecialchars($r['title']) ?></td>
                <td><?= htmlspecialchars($r['visit_date']) ?></td>
                <td><span class="status <?= $r['status'] ?>"><?= htmlspecialchars($r['status']) ?></span></td>
                <td>
                  <form method="post" style="display:flex;gap:6px;align-items:center">
                    <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                    <select name="review_status" onchange="this.form.submit()">
                      <option value="pending" <?= $r['status']==='pending'?'selected':'' ?>>Pending / प्रलंबित</option>
                      <option value="approved" <?= $r['status']==='approved'?'selected':'' ?>>Approved / मान्य</option>
                      <option value="rejected" <?= $r['status']==='rejected'?'selected':'' ?>>Rejected / नाकारले</option>
                    </select>
                    <input type="hidden" name="action" value="update_review_status">
                    <button type="submit" name="action" value="delete_review" onclick="return confirm('Delete review?');" style="padding:6px 10px;border:none;border-radius:8px;background:#dc2626;color:#fff;cursor:pointer">Delete</button>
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





