<?php
session_start();
require_once 'config/database.php';

$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $rating = (int)($_POST['rating'] ?? 0);
        $visit_date = $_POST['visit_date'] ?? '';
        $title = trim($_POST['title'] ?? '');
        $review = trim($_POST['review'] ?? '');
        $group = $_POST['group'] ?? [];
        $user_phone = trim($_POST['user_phone'] ?? '');
        $user_name = trim($_POST['user_name'] ?? '');

        // Validation
        if ($rating < 1 || $rating > 5) {
            throw new Exception('Please select a rating');
        }
        if (empty($visit_date)) {
            throw new Exception('Please select visit month');
        }
        if (empty($title)) {
            throw new Exception('Please enter a title');
        }
        if (empty($review)) {
            throw new Exception('Please write your review');
        }

        $db = getDB();
        
        // Handle file uploads
        $uploadDir = __DIR__ . '/uploads/reviews';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];
        $savedFiles = [];

        if (!empty($_FILES['photo']['name'][0])) {
            foreach ($_FILES['photo']['name'] as $i => $name) {
                if (($_FILES['photo']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    continue;
                }
                $tmp = $_FILES['photo']['tmp_name'][$i];
                $type = mime_content_type($tmp) ?: '';
                if (!in_array($type, $allowed, true)) {
                    continue;
                }
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $fname = uniqid('rev_', true) . '.' . $ext;
                $dest = $uploadDir . '/' . $fname;
                if (move_uploaded_file($tmp, $dest)) {
                    $savedFiles[] = 'uploads/reviews/' . $fname;
                }
            }
        }

        // Insert review into database
        $sql = "INSERT INTO reviews
            (rating, visit_date, group_types, title, review, photos, status, user_phone, user_name, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, ?, NOW())";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([
            $rating,
            $visit_date,
            json_encode(array_values($group), JSON_UNESCAPED_UNICODE),
            $title,
            $review,
            json_encode($savedFiles, JSON_UNESCAPED_SLASHES),
            $user_phone,
            $user_name
        ]);

        // Redirect immediately to thank you page
        header('Location: thankyou_review.html');
        exit;
        
        // Clear form data
        $_POST = [];
        
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'error';
    }
}

// Get recent reviews for display
$recent_reviews = [];
try {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT * FROM reviews
        WHERE status = 'approved'
        ORDER BY created_at DESC
        LIMIT 6
    ");
    $stmt->execute();
    $recent_reviews = $stmt->fetchAll();
} catch (Exception $e) {
    // Database not available, show empty reviews
    $recent_reviews = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Khavane Kayaks - Testimonials</title>
  <link rel="stylesheet" href="css/reviewform.css">
  <link rel="stylesheet" href="css/responsive.css"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet">
  <style>
    .message {
      padding: 12px 16px;
      margin: 20px 0;
      border-radius: 8px;
      font-weight: 500;
    }
    .message.success {
      background: #d1fae5;
      color: #065f46;
      border: 1px solid #a7f3d0;
    }
    .message.error {
      background: #fee2e2;
      color: #991b1b;
      border: 1px solid #fecaca;
    }
    .reviews-display {
      margin-top: 40px;
      padding: 20px;
      background: #f8fafc;
      border-radius: 12px;
    }
    .review-item {
      background: white;
      padding: 20px;
      margin-bottom: 15px;
      border-radius: 8px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .review-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 10px;
    }
    .review-title {
      font-weight: bold;
      color: #1e293b;
    }
    .review-rating {
      color: #fbbf24;
      font-size: 18px;
    }
    .review-text {
      color: #64748b;
      line-height: 1.6;
    }
    .review-meta {
      font-size: 12px;
      color: #9ca3af;
      margin-top: 10px;
    }
  </style>
</head>
<body>

<header>
  <nav class="navbar">
    <div class="logo">
      <img src="image/LOGO_1.png" alt="Logo"/>
      <h1>Khavane Kayaks</h1>
    </div>
    <ul class="nav-links">
      <li><a href="index.html">Home</a></li>
      <li><a href="about.html">About us</a></li>
      <li><a href="tour.html">Explore Tour</a></li>
      <li><a href="team.html">Team</a></li>
      <li><a href="photo.html">Gallery</a></li>
      <li><a href="location.html">Location</a></li>
      <li><a class="active" href="reviewform.php">Testimonial</a></li>
    </ul>
    <a href="bookingform_new.html" class="book-btn">
      <i class="fa-solid fa-calendar-check"></i> Book Now
    </a>
    <button class="mobile-toggle" aria-label="Open menu" aria-expanded="false" onclick="toggleMenu()">
      <i class="fa-solid fa-bars"></i>
    </button>
  </nav>
</header>

<section class="review-hero">
  <div class="hero-inner">
    <h2>Tell us, how was your visit?</h2>
    <p>Your feedback helps others discover Khavane Kayaks.</p>
  </div>
</section>

<section class="review-section">
  <div class="container">
    <div class="form-container">
      <div class="left-side">
        <img src="image/reviewimg.png" alt="Happy visitors at Khavane Kayaks" loading="lazy">
      </div>

      <?php if ($message): ?>
        <div class="message <?= $message_type ?>">
          <?= htmlspecialchars($message) ?>
        </div>
      <?php endif; ?>

      <form class="review-form" action="reviewform.php" method="POST" enctype="multipart/form-data" novalidate>
        <label class="lbl">How would you rate your experience?</label>
        <div class="rating">
          <label><input type="radio" name="rating" value="5" required> ⭐⭐⭐⭐⭐</label>
          <label><input type="radio" name="rating" value="4"> ⭐⭐⭐⭐</label>
          <label><input type="radio" name="rating" value="3"> ⭐⭐⭐</label>
          <label><input type="radio" name="rating" value="2"> ⭐⭐</label>
          <label><input type="radio" name="rating" value="1"> ⭐</label>
        </div>

        <label class="lbl">Your Name</label>
        <input type="text" name="user_name" value="<?= htmlspecialchars($_POST['user_name'] ?? '') ?>" placeholder="Enter your full name" required>

        <label class="lbl">Your Phone</label>
        <input type="tel" name="user_phone" value="<?= htmlspecialchars($_POST['user_phone'] ?? '') ?>" placeholder="+91 9XXXXXXXXX" pattern="[0-9+\s-]{8,15}" maxlength="15" required>

        <label class="lbl">When did you go?</label>
        <input type="date" name="visit_date" value="<?= htmlspecialchars($_POST['visit_date'] ?? '') ?>" required>

        <label class="lbl">Who did you go with?</label>
        <div class="chips">
          <label><input type="checkbox" name="group[]" value="Business" <?= in_array('Business', $_POST['group'] ?? []) ? 'checked' : '' ?>> Business</label>
          <label><input type="checkbox" name="group[]" value="Couples" <?= in_array('Couples', $_POST['group'] ?? []) ? 'checked' : '' ?>> Couples</label>
          <label><input type="checkbox" name="group[]" value="Family" <?= in_array('Family', $_POST['group'] ?? []) ? 'checked' : '' ?>> Family</label>
          <label><input type="checkbox" name="group[]" value="Friends" <?= in_array('Friends', $_POST['group'] ?? []) ? 'checked' : '' ?>> Friends</label>
          <label><input type="checkbox" name="group[]" value="Solo" <?= in_array('Solo', $_POST['group'] ?? []) ? 'checked' : '' ?>> Solo</label>
        </div>

        <label class="lbl">Title your review</label>
        <input type="text" name="title" maxlength="120" placeholder="Great experience with family!" 
               value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>

        <label class="lbl">Write your review</label>
        <textarea name="review" rows="5" placeholder="Share details about the route, safety, and overall experience." required><?= htmlspecialchars($_POST['review'] ?? '') ?></textarea>

        <label class="lbl">Add some photos (optional)</label>
        <input type="file" name="photo[]" multiple accept=".jpg,.jpeg,.png,.webp,.avif">

        <label class="certify">
          <input type="checkbox" required>
          I certify that this review is based on my own experience.
        </label>

        <div class="form-actions">
          <input type="hidden" name="user_phone" id="rv_user_phone">
          <input type="hidden" name="user_name"  id="rv_user_name">
          <button type="submit" class="btn btn-primary">Submit Review</button>
          <a href="index.html" class="btn btn-outline">Back to Home</a>
        </div>
      </form>
    </div>

    <!-- Display Recent Reviews -->
    <?php if (!empty($recent_reviews)): ?>
    <div class="reviews-display">
      <h3>Recent Reviews</h3>
      <?php foreach ($recent_reviews as $review): ?>
      <div class="review-item">
        <div class="review-header">
          <div class="review-title"><?= htmlspecialchars($review['title']) ?></div>
          <div class="review-rating">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <?= $i <= $review['rating'] ? '⭐' : '☆' ?>
            <?php endfor; ?>
          </div>
        </div>
        <div class="review-text"><?= htmlspecialchars($review['review']) ?></div>
        <div class="review-meta">
          By <?= htmlspecialchars($review['user_name'] ?: 'Anonymous') ?> • 
          <?= date('M d, Y', strtotime($review['created_at'])) ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<footer class="site-footer">
  <div class="footer-container">
    <div class="footer-column">
      <h3>Khavane Kayak</h3>
      <p>
        Providing unforgettable kayaking experiences in the beautiful Konkan region.
        Join us for adventure, nature, and memories that last a lifetime.
      </p>
    </div>

    <div class="footer-column">
      <h3>Quick Links</h3>
      <ul>
        <li><a href="index.html">Home</a></li>
        <li><a href="photo.html">Gallery</a></li>
        <li><a href="reviewform.php">Testimonials</a></li>
        <li><a href="location.html">Location</a></li>
        <li><a href="about.html">About</a></li>
      </ul>
    </div>

    <div class="footer-column">
      <h3>Contact Us</h3>
      <ul class="contact-info">
        <li><i class="fa-solid fa-location-dot"></i> Khavane Beach Road, Konkan, Maharashtra 402108</li>
        <li><i class="fa-solid fa-phone"></i> +91 9322361033 / 9137083019</li>
        <li><i class="fa-solid fa-envelope"></i> khavanekayak@gmail.com</li>
        <li><i class="fa-solid fa-clock"></i> Open daily 9:00 AM – 7:00 PM</li>
      </ul>
    </div>
  </div>

  <div class="footer-bottom">
    <p> Khavane Kayak</p>
  </div>
</footer>

<script>
  function toggleMenu() {
    const nav = document.querySelector('.nav-links');
    const btn = document.querySelector('.mobile-toggle');
    const expanded = btn.getAttribute('aria-expanded') === 'true';
    btn.setAttribute('aria-expanded', String(!expanded));
    nav.classList.toggle('open');
  }

  (function(){
    try{
      const u = JSON.parse(localStorage.getItem('kk_user')||'{}');
      if(u.phone){
        document.getElementById('rv_user_phone').value = u.phone;
      }
      if(localStorage.getItem('userName')){
        document.getElementById('rv_user_name').value = localStorage.getItem('userName');
      }
    }catch(e){}
  })();
</script>
</body>
</html>
