<?php
require __DIR__ . '/php/db.php';

function clean_text($v) {
  return trim(filter_var($v ?? '', FILTER_UNSAFE_RAW));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  exit('Method Not Allowed');
}

$rating = (int)($_POST['rating'] ?? 0);
$visit_date = $_POST['visit_date'] ?? '';
$title = clean_text($_POST['title'] ?? '');
$review = clean_text($_POST['review'] ?? '');
$group = $_POST['group'] ?? [];

if ($rating < 1 || $rating > 5 || $visit_date === '' || $title === '' || $review === '') {
  header('Location: reviewform.php?status=invalid');
  exit;
}

$uploadDir = __DIR__ . '/uploads/reviews';
if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }

$allowed = ['image/jpeg','image/png','image/webp','image/avif'];
$savedFiles = [];

if (!empty($_FILES['photo']['name'][0])) {
  foreach ($_FILES['photo']['name'] as $i => $name) {
    if (($_FILES['photo']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) { continue; }
    $tmp = $_FILES['photo']['tmp_name'][$i];
    $type = @mime_content_type($tmp) ?: '';
    if (!in_array($type, $allowed, true)) { continue; }
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $fname = uniqid('rev_', true) . '.' . $ext;
    $dest = $uploadDir . '/' . $fname;
    if (move_uploaded_file($tmp, $dest)) {
      $savedFiles[] = 'uploads/reviews/' . $fname;
    }
  }
}

$sql = "INSERT INTO reviews
  (rating, visit_date, group_types, title, review, photos, status, user_phone, user_name)
  VALUES (:rating, :visit_date, :group_types, :title, :review, :photos, 'pending', :user_phone, :user_name)";
$stmt = $pdo->prepare($sql);
$stmt->execute([
  ':rating' => $rating,
  ':visit_date' => $visit_date,
  ':group_types' => json_encode(array_values((array)$group), JSON_UNESCAPED_UNICODE),
  ':title' => $title,
  ':review' => $review,
  ':photos' => json_encode($savedFiles, JSON_UNESCAPED_SLASHES),
  ':user_phone' => clean_text($_POST['user_phone'] ?? ''),
  ':user_name'  => clean_text($_POST['user_name'] ?? '')
]);

// Redirect to thank you page after successful submission
header('Location: thankyou_review.html');
exit;