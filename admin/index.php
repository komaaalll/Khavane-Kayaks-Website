<?php
session_start();
require_once '../config/database.php';

// Simple auth check
$admin_phones = ['9322361033', '9137083019'];
if (!isset($_SESSION['admin_logged_in']) || !in_array($_SESSION['admin_phone'] ?? '', $admin_phones)) {
    if ($_POST['admin_phone'] ?? '') {
        $phone = $_POST['admin_phone'];
        if (in_array($phone, $admin_phones)) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_phone'] = $phone;
        } else {
            $error = 'Unauthorized access';
        }
    }
    if (!isset($_SESSION['admin_logged_in'])) {
        ?>
        <!DOCTYPE html>
        <html>
        <head><title>Admin Login - Khavane Kayaks</title>
        <style>
        body{font-family:system-ui;max-width:400px;margin:50px auto;padding:20px}
        input{width:100%;padding:12px;margin:8px 0;border:1px solid #ddd;border-radius:8px}
        button{width:100%;padding:12px;background:#0ea5e9;color:#fff;border:none;border-radius:8px;cursor:pointer}
        .error{color:#e74c3c;margin:8px 0}
        </style>
        </head>
        <body>
        <h2>Admin Login</h2>
        <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>
        <form method="post">
        <input type="tel" name="admin_phone" placeholder="Admin Phone" required>
        <button type="submit">Login</button>
        </form>
        </body>
        </html>
        <?php
        exit;
    }
}

// Handle status updates
if ($_POST['action'] ?? '' === 'update_status') {
    $db = getDB();
    $stmt = $db->prepare("UPDATE bookings SET status = ?, payment_status = ? WHERE id = ?");
    $stmt->execute([$_POST['status'], $_POST['payment_status'], $_POST['booking_id']]);
    $success = 'Status updated successfully';
}

// Handle review status updates (approve / reject / pending)
if (($_POST['action'] ?? '') === 'update_review_status') {
    $db = getDB();
    $stmt = $db->prepare("UPDATE reviews SET status = ? WHERE id = ?");
    $stmt->execute([$_POST['review_status'], $_POST['review_id']]);
    $success = 'Review status updated successfully';
}

// Get bookings
$db = getDB();
$stmt = $db->prepare("
    SELECT b.*, u.name as user_name, u.email as user_email 
    FROM bookings b 
    LEFT JOIN users u ON b.user_phone = u.phone 
    ORDER BY b.created_at DESC 
    LIMIT 100
");
$stmt->execute();
$bookings = $stmt->fetchAll();

// Get stats
$stats = [];
$stmt = $db->prepare("SELECT COUNT(*) as total FROM bookings");
$stmt->execute();
$stats['total'] = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as pending FROM bookings WHERE status = 'pending'");
$stmt->execute();
$stats['pending'] = $stmt->fetch()['pending'];

$stmt = $db->prepare("SELECT SUM(total_amount) as revenue FROM bookings WHERE payment_status = 'paid'");
$stmt->execute();
$stats['revenue'] = $stmt->fetch()['revenue'] ?? 0;

// Reviews filter (all | pending | approved | rejected)
$reviewStatusFilter = $_GET['rstatus'] ?? 'all';
if (!in_array($reviewStatusFilter, ['all','pending','approved','rejected'], true)) {
    $reviewStatusFilter = 'all';
}

// Get recent reviews
if ($reviewStatusFilter === 'all') {
    $stmt = $db->prepare("SELECT * FROM reviews ORDER BY created_at DESC LIMIT 100");
    $stmt->execute();
} else {
    $stmt = $db->prepare("SELECT * FROM reviews WHERE status = ? ORDER BY created_at DESC LIMIT 100");
    $stmt->execute([$reviewStatusFilter]);
}
$reviews = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel - Khavane Kayaks</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:system-ui;background:#f8fafc;color:#334155}
        .header{background:#fff;padding:16px;box-shadow:0 2px 4px rgba(0,0,0,0.1);margin-bottom:20px}
        .container{max-width:1200px;margin:0 auto;padding:0 16px}
        .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:20px}
        .stat-card{background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 4px rgba(0,0,0,0.1)}
        .stat-number{font-size:24px;font-weight:bold;color:#0ea5e9}
        .table{background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 4px rgba(0,0,0,0.1)}
        table{width:100%;border-collapse:collapse}
        th,td{padding:12px;text-align:left;border-bottom:1px solid #e2e8f0}
        th{background:#f8fafc;font-weight:600}
        .status{display:inline-block;padding:4px 8px;border-radius:6px;font-size:12px;font-weight:600}
        .status.pending{background:#fef3c7;color:#92400e}
        .status.confirmed{background:#d1fae5;color:#065f46}
        .status.cancelled{background:#fee2e2;color:#991b1b}
        .status.completed{background:#e0e7ff;color:#3730a3}
        .payment.pending{background:#fef3c7;color:#92400e}
        .payment.paid{background:#d1fae5;color:#065f46}
        .payment.refunded{background:#fee2e2;color:#991b1b}
        .btn{display:inline-block;padding:6px 12px;border:none;border-radius:6px;cursor:pointer;font-size:12px;text-decoration:none}
        .btn-primary{background:#0ea5e9;color:#fff}
        .btn-success{background:#10b981;color:#fff}
        .btn-danger{background:#ef4444;color:#fff}
        .form-inline{display:flex;gap:8px;align-items:center}
        select{padding:4px 8px;border:1px solid #d1d5db;border-radius:4px}
        .success{background:#d1fae5;color:#065f46;padding:8px 12px;border-radius:6px;margin:8px 0}
        @media (max-width: 768px){
            .table{overflow-x:auto}
            .stats{grid-template-columns:1fr}
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>Khavane Kayaks - Admin Panel</h1>
            <a href="?logout=1" style="color:#ef4444;text-decoration:none">Logout</a>
        </div>
    </div>

    <div class="container">
        <?php if (isset($success)): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?= $stats['total'] ?></div>
                <div>Total Bookings</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $stats['pending'] ?></div>
                <div>Pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">₹<?= number_format($stats['revenue']) ?></div>
                <div>Revenue</div>
            </div>
        </div>

        <div class="table">
            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Date</th>
                        <th>Package</th>
                        <th>People</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($booking['booking_id']) ?></strong></td>
                        <td><?= htmlspecialchars($booking['name']) ?></td>
                        <td><a href="tel:<?= htmlspecialchars($booking['user_phone']) ?>"><?= htmlspecialchars($booking['user_phone']) ?></a></td>
                        <td><?= date('d M Y', strtotime($booking['visit_date'])) ?></td>
                        <td><?= htmlspecialchars($booking['package_name']) ?></td>
                        <td><?= $booking['people_count'] ?></td>
                        <td>₹<?= number_format($booking['total_amount']) ?></td>
                        <td><span class="status <?= $booking['status'] ?>"><?= ucfirst($booking['status']) ?></span></td>
                        <td><span class="status payment <?= $booking['payment_status'] ?>"><?= ucfirst($booking['payment_status']) ?></span></td>
                        <td>
                            <form method="post" class="form-inline">
                                <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
                                <select name="status">
                                    <option value="pending" <?= $booking['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="confirmed" <?= $booking['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                    <option value="cancelled" <?= $booking['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                    <option value="completed" <?= $booking['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                </select>
                                <select name="payment_status">
                                    <option value="pending" <?= $booking['payment_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="paid" <?= $booking['payment_status'] === 'paid' ? 'selected' : '' ?>>Paid</option>
                                    <option value="refunded" <?= $booking['payment_status'] === 'refunded' ? 'selected' : '' ?>>Refunded</option>
                                </select>
                                <button type="submit" name="action" value="update_status" class="btn btn-primary">Update</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Reviews Management -->
        <div class="table" style="margin-top:20px">
            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 12px 0 12px">
                <h2 style="font-size:18px">Reviews</h2>
                <form method="get" style="display:flex;gap:8px;align-items:center">
                    <label for="rstatus">Filter:</label>
                    <select name="rstatus" id="rstatus" onchange="this.form.submit()">
                        <option value="all" <?= $reviewStatusFilter==='all'?'selected':'' ?>>All</option>
                        <option value="pending" <?= $reviewStatusFilter==='pending'?'selected':'' ?>>Pending / प्रलंबित</option>
                        <option value="approved" <?= $reviewStatusFilter==='approved'?'selected':'' ?>>Approved / मान्य</option>
                        <option value="rejected" <?= $reviewStatusFilter==='rejected'?'selected':'' ?>>Rejected / नाकारले</option>
                    </select>
                </form>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Rating</th>
                        <th>Title</th>
                        <th>Review</th>
                        <th>Visit</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (($reviews ?? []) as $r): ?>
                    <tr>
                        <td>#<?= (int)$r['id'] ?></td>
                        <td><?= htmlspecialchars($r['user_name'] ?: 'Anonymous') ?></td>
                        <td><?= htmlspecialchars($r['user_phone'] ?: '-') ?></td>
                        <td><?= (int)$r['rating'] ?>/5</td>
                        <td><?= htmlspecialchars($r['title']) ?></td>
                        <td><?= htmlspecialchars(mb_strimwidth($r['review'],0,90,'…')) ?></td>
                        <td><?= htmlspecialchars($r['visit_date']) ?></td>
                        <td><span class="status <?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                        <td>
                            <form method="post" class="form-inline">
                                <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                                <select name="review_status">
                                    <option value="pending" <?= $r['status']==='pending'?'selected':'' ?>>Pending / प्रलंबित</option>
                                    <option value="approved" <?= $r['status']==='approved'?'selected':'' ?>>Approved / मान्य</option>
                                    <option value="rejected" <?= $r['status']==='rejected'?'selected':'' ?>>Rejected / नाकारले</option>
                                </select>
                                <button type="submit" name="action" value="update_review_status" class="btn btn-primary">Update</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
<?php
// Handle logout
if ($_GET['logout'] ?? '') {
    session_destroy();
    header('Location: index.php');
    exit;
}
?>