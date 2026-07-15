<?php
require __DIR__ . '/php/db.php';
$reviews = $pdo->query("SELECT * FROM reviews WHERE status='approved' ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Testimonials | Khavane Kayaks</title>
<link rel="stylesheet" href="css/reviewform.css">
</head><body>
<h2>What our guests say</h2>
<div class="reviews-grid">
<?php foreach ($reviews as $r): $ph=json_decode($r['photos'],true)?:[]; ?>
  <div class="card">
    <div class="rating"><?php for($i=0;$i<$r['rating'];$i++) echo '⭐'; ?></div>
    <h3><?=htmlspecialchars($r['title'])?></h3>
    <p><?=nl2br(htmlspecialchars($r['review']))?></p>
    <?php if($ph): ?><div class="photos">
      <?php foreach($ph as $p): ?><img src="<?=htmlspecialchars($p)?>" alt="review photo" style="max-height:120px"><?php endforeach; ?>
    </div><?php endif; ?>
    <small><?=htmlspecialchars($r['visit_date'])?> visit</small>
  </div>
<?php endforeach; ?>
</div>
</body></html>