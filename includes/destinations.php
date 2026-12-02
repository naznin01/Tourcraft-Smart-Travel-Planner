<?php
require_once 'includes/auth.php';
require_once 'includes/media.php';
$title = 'Destinations | TourCraft';
$bodyClass = 'home packages-page';
$rows = $pdo->query("SELECT d.*,
          (SELECT COUNT(*) FROM hotels h WHERE h.destination_id = d.destination_id) AS hotels,
          (SELECT COUNT(*) FROM activities a WHERE a.destination_id = d.destination_id) AS acts,
          (SELECT COUNT(*) FROM packages p WHERE p.destination_id = d.destination_id) AS pkgs
        FROM destinations d ORDER BY d.destination_name")->fetchAll();
$vid = hero_video('packages');
include 'includes/header.php';
?>
<link rel="stylesheet" href="assets/css/packages.css">
<style>.dgrid{scroll-margin-top:90px}.pcard[id]{scroll-margin-top:96px}.pcard p.dd{color:#d4ecea;font-size:.93rem}
.pbtn.alt{background:none;border:1.5px solid var(--teal);color:var(--foam);margin-top:8px}.pbtn.alt:hover{background:var(--teal);color:#04202a}</style>
<div class="pk-bg" aria-hidden="true"><?php if ($vid): ?><video autoplay muted loop playsinline preload="auto"><source src="<?= e($vid) ?>" type="video/mp4"></video><?php endif; ?></div>
<main class="pk">
  <section class="pk-hero">
    <p class="eyebrow">Destinations</p>
    <h1>Where Will You Go Next?</h1>
    <p class="pk-sub">Explore the places we plan trips to. See the packages, or let us build a plan for you.</p>
  </section>
  <section class="pk-grid dgrid">
  <?php foreach ($rows as $d): $img = dest_photo($d['destination_name']); ?>
    <article class="pcard" id="<?= e(slug($d['destination_name'])) ?>">
      <div class="pcard-img" style="<?= bg_css($img) ?>"></div>
      <div class="pcard-body">
        <h3><?= e($d['destination_name']) ?></h3>
        <p class="dd"><?= e($d['description']) ?></p>
        <p class="pmeta"><?= (int)$d['hotels'] ?> hotels · <?= (int)$d['acts'] ?> activities · <?= (int)$d['pkgs'] ?> packages</p>
        <a class="pbtn" href="packages.php?q=<?= urlencode($d['destination_name']) ?>">View packages</a>
        <a class="pbtn alt" href="plan.php?destination_id=<?= (int)$d['destination_id'] ?>">Plan a trip here</a>
      </div>
    </article>
  <?php endforeach; ?>
  </section>
</main>
<?php include 'includes/footer.php'; ?>