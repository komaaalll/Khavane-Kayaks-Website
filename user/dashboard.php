<!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Dashboard | Khavane Kayaks</title>
<link rel="stylesheet" href="../css/reviewform.css">
</head><body>
<header class="navbar">
  <div class="logo"><img src="../image/LOGO_1.png" alt=""><h1>Khavane Kayaks</h1></div>
  <nav><a href="../index.html">Home</a> <a href="#" id="logoutBtn">Logout</a></nav>
</header>

<main class="container" style="max-width:1000px">
  <h2 id="hello">My Dashboard</h2>

  <section class="card">
    <h3>My Bookings</h3>
    <div id="bookings"></div>
    <p class="tiny muted">Bookings saved on this device after payment.</p>
  </section>

  <section class="card">
    <h3>My Reviews</h3>
    <div id="reviews"></div>
  </section>
</main>

<script>
  // Auth check
  const user = JSON.parse(localStorage.getItem('kk_user')||'{}');
  if(!user.phone){ window.location.href = '../bookingform.html'; }
  document.getElementById('hello').textContent = 'Welcome, ' + (localStorage.getItem('userName') || user.phone);

  // Bookings from localStorage
  const all = JSON.parse(localStorage.getItem('kk_bookings')||'[]');
  const mine = all.filter(b => (b.phone||'').trim() === (user.phone||'').trim());
  const bk = document.getElementById('bookings');
  if(mine.length===0){ bk.textContent = 'No bookings yet.'; }
  else{
    bk.innerHTML = mine.map(b => `
      <div class="card" style="margin:8px 0">
        <div><strong>${b.packageText||b.package}</strong> • ${b.date} • ${b.slot} • x${b.people}</div>
        <div>Total: ₹${b.totalAmount} • Paid: ${b.paid?'Yes':'No'} • ID: ${b.id||'-'}</div>
      </div>
    `).join('');
  }

  // Reviews from server
  fetch('../api/my_reviews.php?phone='+encodeURIComponent(user.phone))
    .then(r=>r.json()).then(d=>{
      const rv = document.getElementById('reviews');
      if(!d.success || d.items.length===0){ rv.textContent = 'No reviews yet.'; return; }
      rv.innerHTML = d.items.map(r => {
        let stars = '⭐'.repeat(Number(r.rating||0));
        let photos = '';
        try {
          const ph = JSON.parse(r.photos||'[]');
          if(Array.isArray(ph) && ph.length){ photos = '<div>'+ph.map(p=>`<img src="../${p}" alt="" style="max-height:80px;margin:4px">`).join('')+'</div>'; }
        } catch(e){}
        return `<div class="card" style="margin:8px 0">
          <div>${stars} • ${r.visit_date} • <em>${r.status}</em></div>
          <strong>${r.title}</strong>
          <p>${(r.review||'').replace(/</g,'&lt;').replace(/\n/g,'<br>')}</p>
          ${photos}
          <small>${new Date(r.created_at).toLocaleString()}</small>
        </div>`;
      }).join('');
    });

  document.getElementById('logoutBtn').onclick = function(){
    localStorage.removeItem('kk_user');
    window.location.href = '../index.html';
  };
</script>
</body></html>