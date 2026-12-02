<?php
require_once 'includes/auth.php';    
require_once 'includes/media.php';  
$title = 'TourCraft | Design Your Ideal Journey';
$bodyClass = 'home';

/* ---------- Home page ---------- */
$today = date('Y-m-d');
$pk = $pdo->query("SELECT p.package_id, p.package_name, p.duration, p.base_cost,
                          p.discount_active, p.discount_percent, p.discount_end_date,
                          d.destination_name
                   FROM packages p
                   JOIN destinations d ON d.destination_id = p.destination_id
                   ORDER BY p.package_id DESC
                   LIMIT 3")->fetchAll();

include 'includes/header.php';
?>
<main class="hero">
  <video class="hero-video" autoplay muted loop playsinline preload="auto" poster="assets/img/hero.jpg">
    <source src="assets/video/hero.mp4" type="video/mp4">
  </video>
  <div class="hero-inner">
    <h1>Design Your Ideal Journey </h1>
    <p>Tell us your vision—or explore our expertly curated itineraries. TourCraft handles every detail.</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="plan.php">Generate Plan</a>
      <a class="btn btn-ghost" href="packages.php">Packages</a>
    </div>
  </div>
</main>

<?php if ($pk): ?>
<!-- ===== PACKAGES PREVIEW ===== -->
<section class="pkg-preview" aria-label="Popular travel packages">
  <div class="pkg-top">TOP PICKS</div>

  <div class="pkg-wrap">
    <div class="pkg-head">
      <h2><span>Popular</span> Travel Packages</h2>
      <p>Handpicked trips, ready to book. Pick one and go.</p>
    </div>

    <div class="pkg-stage">
      <?php foreach ($pk as $i => $p):
          $img   = pkg_photo($p['package_id']) ?: dest_photo($p['destination_name']);
          $offer = $p['discount_active'] && $p['discount_end_date'] && $p['discount_end_date'] >= $today;
          $price = $offer ? $p['base_cost'] * (1 - $p['discount_percent'] / 100) : $p['base_cost'];
          $bg    = $img
                 ? "background-image:url('" . e($img) . "')"
                 : 'background-image:linear-gradient(135deg,#0b4a57,#04202a)';
      ?>
        <a href="packages.php?pkg=<?= (int)$p['package_id'] ?>" class="pkg-card pkg-c<?= $i + 1 ?>">
          <div class="pkg-img" style="<?= $bg ?>">
            <span class="pkg-duration"><?= (int)$p['duration'] ?> Days</span>
          </div>
          <div class="pkg-body">
            <h3><?= e($p['package_name']) ?></h3>
            <p class="pkg-loc">📍 <?= e($p['destination_name']) ?></p>
            <div class="pkg-foot">
              <span class="pkg-price">
                ৳<?= number_format($price) ?>
                <small>/person<?= $offer ? ' · ' . (int)$p['discount_percent'] . '% OFF' : '' ?></small>
              </span>
              <span class="pkg-btn">View →</span>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="pkg-more"><a href="packages.php">View All Packages →</a></div>
</section>
<?php endif; ?>

<style>
/* ===== PACKAGES PREVIEW (HOME PAGE) ===== */
.pkg-preview{padding:70px 6% 90px;background:#031820;overflow:hidden;color:var(--foam)}
.pkg-top{display:flex;align-items:center;justify-content:center;gap:18px;margin-bottom:26px;color:var(--sand);letter-spacing:5px;font:800 1.05rem var(--head)}
.pkg-top::before,.pkg-top::after{content:"";height:2px;width:clamp(40px,8vw,110px);background:linear-gradient(90deg,transparent,var(--sand))}
.pkg-top::after{transform:scaleX(-1)}

.pkg-wrap{max-width:1240px;margin:0 auto;display:grid;grid-template-columns:minmax(0,.8fr) minmax(0,1.5fr);gap:30px;align-items:center}
.pkg-head h2{font:800 clamp(2.2rem,4.2vw,3.4rem)/1.15 var(--head);margin:0 0 28px}
.pkg-head h2 span{color:var(--teal)}
.pkg-head p{margin:0;padding-left:18px;border-left:4px solid var(--teal);color:#b4d2d2;font-size:1.1rem;line-height:1.6}

.pkg-stage{display:flex;justify-content:center;align-items:center;padding:40px 0}
.pkg-card{--r:0deg;--y:0px;flex:none;width:min(270px,31%);display:block;border-radius:22px;overflow:hidden;text-decoration:none;color:#fff;border:1px solid #eaf6f426;box-shadow:0 20px 40px #00000066;transform:rotate(var(--r)) translateY(var(--y));transition:transform .35s ease;position:relative}
.pkg-card+.pkg-card{margin-left:-26px}
.pkg-c1{--r:-8deg;--y:34px;background:#07303a}
.pkg-c2{--y:-12px;z-index:2;background:#0a3b30;transform:rotate(var(--r)) translateY(var(--y)) scale(1.06)}
.pkg-c3{--r:8deg;--y:34px;background:#0f2347}
.pkg-card:hover{--r:0deg;--y:-14px;z-index:3}
.pkg-c2:hover{transform:rotate(0) translateY(-22px) scale(1.08)}

.pkg-img{height:190px;background-size:cover;background-position:center;position:relative}
.pkg-duration{position:absolute;top:14px;left:14px;padding:6px 16px;border-radius:999px;font:700 .85rem var(--head);background:#1f9d55;color:#fff}
.pkg-c3 .pkg-duration{background:#3b5bdb}
.pkg-body{padding:18px 20px 20px}
.pkg-body h3{margin:0 0 12px;font:700 1.15rem/1.3 var(--head)}
.pkg-loc{margin:0 0 16px;color:#c3dcdc;font-size:.92rem}
.pkg-foot{display:flex;justify-content:space-between;align-items:center;gap:8px;border-top:1px solid #eaf6f41f;padding-top:14px}
.pkg-price{font:700 1.2rem var(--head);color:var(--teal)}
.pkg-c2 .pkg-price{color:#2ee59d}
.pkg-c3 .pkg-price{color:#6c8cff}
.pkg-price small{display:block;color:#b4d2d2;font:400 .72rem var(--body)}
.pkg-btn{color:var(--sand);font-weight:700;font-size:.9rem;white-space:nowrap}

.pkg-more{text-align:center;margin-top:50px}
.pkg-more a{display:inline-block;padding:13px 34px;border:1.5px solid var(--teal);border-radius:999px;color:var(--foam);font-weight:600;transition:background .2s,color .2s}
.pkg-more a:hover{background:var(--teal);color:var(--deep)}

@media(max-width:900px){
  .pkg-wrap{grid-template-columns:1fr}
  .pkg-stage{flex-direction:column;gap:22px;padding:10px 0}
  .pkg-card{width:min(340px,100%)}
  .pkg-card+.pkg-card{margin-left:0}
  .pkg-c1,.pkg-c3{--r:0deg;--y:0px}
  .pkg-c2{transform:none}
}
</style>

<?php include 'includes/footer.php'; ?>