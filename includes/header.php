<?php
require_once __DIR__ . '/auth.php';
$page = basename($_SERVER['PHP_SELF']);
$user = current_user();
$isHome = $page === 'index.php';
$isAdmin = $user && $user['role'] === 'ADMIN';
$isCustomer = $user && $user['role'] === 'CUSTOMER';
function active($f) { global $page; return $page === $f ? ' active' : ''; }

$S = 'width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
$ICONS = [
    'home'  => '<path d="M3 11l9-8 9 8M5 10v10h14V10"/>',
    'info'  => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
    'box'   => '<path d="M21 8l-9-5-9 5 9 5 9-5zM3 8v8l9 5 9-5V8M12 13v8"/>',
    'plane' => '<path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/>',
    'bag'   => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/>',
    'pin'   => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
    'user'  => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>',
    'dash'  => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    'out'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
    'in'    => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l-5-5 5-5M5 12h12"/>',
];
$logoSvg = '<svg viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="22" fill="none" stroke="currentColor" stroke-width="2.5"/><path d="M9 31 L19 16 L25 25 L29 19 L39 31 Z" fill="currentColor"/><path d="M8 37 q4 -4 8 0 t8 0 t8 0 t8 0" fill="none" stroke="#f2c879" stroke-width="2.5" stroke-linecap="round"/></svg>';
$initial = $user ? strtoupper(mb_substr($user['name'], 0, 1)) : '';

if (!$isHome) {
    $menu = [];
    if ($isAdmin && is_file(dirname(__DIR__) . '/admin/index.php')) $menu[] = ['admin/index.php', 'Dashboard', 'dash'];
    $menu[] = ['index.php', 'Home', 'home'];
    $menu[] = ['plan.php', 'Generate Plan', 'plane'];
    $menu[] = ['packages.php', 'Packages', 'box'];
    if ($isCustomer) $menu[] = ['my_trips.php', 'My Trips', 'bag'];
    $menu[] = ['@dest', 'Destinations', 'pin'];
    if ($isCustomer) $menu[] = ['profile.php', 'My Profile', 'user'];
    $menu[] = ['about.php', 'About Us', 'info'];
    $destNav = $pdo->query("SELECT destination_name FROM destinations ORDER BY destination_name")->fetchAll(PDO::FETCH_COLUMN);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $title ?? 'TourCraft' ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@500;700;800&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/nav.css">
</head>
<body class="<?= $bodyClass ?? '' ?>">
<header class="site-header">
  <div class="head-left">
    <?php if (!$isHome): ?>
    <button type="button" class="menu-btn" id="menuBtn" aria-label="Open menu" aria-expanded="false" aria-controls="drawer"><span></span><span></span><span></span></button>
    <?php endif; ?>
    <a class="brand" href="index.php" aria-label="TourCraft home"><?= str_replace('<svg ', '<svg class="logo" ', $logoSvg) ?><span>TourCraft</span></a>
  </div>

  <?php if ($isHome): ?>
  <nav class="top-nav" aria-label="Main">
    <a href="about.php">About Us</a>
    <a href="plan.php">Generate Plan</a>
    <a href="packages.php">Packages</a>
    <?php if ($user): ?>
      <a href="<?= $isAdmin ? 'admin/index.php' : 'my_trips.php' ?>"><?= $isAdmin ? 'Dashboard' : 'My Trips' ?></a>
      <a class="nav-cta" href="logout.php">Log out</a>
    <?php else: ?>
      <a class="nav-cta" href="login.php">Log in</a>
    <?php endif; ?>
  </nav>
  <?php else: ?>
  <div class="head-actions">
    <?= $headerExtra ?? '' ?>
    <?php if ($user): ?>
      <button type="button" class="avatar" data-open-menu aria-label="Open account menu"><?= e($initial) ?></button>
    <?php else: ?>
      <a class="avatar" href="login.php" aria-label="Log in"><svg <?= $S ?>><?= $ICONS['user'] ?></svg></a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</header>

<?php if (!$isHome): ?>
<div class="drawer-backdrop" id="drawerBackdrop"></div>
<aside class="drawer" id="drawer" aria-label="Main menu" inert>
  <div class="dr-top">
    <a class="dr-brand" href="index.php" aria-label="TourCraft home"><?= str_replace('<svg ', '<svg class="dr-logo" ', $logoSvg) ?><span>TourCraft</span></a>
    <button type="button" class="drawer-close" aria-label="Close menu">&times;</button>
  </div>

  <nav class="dr-nav" aria-label="Menu">
    <?php foreach ($menu as $i => [$href, $label, $icon]): ?>
      <?php if ($href === '@dest'): $open = $page === 'destinations.php'; ?>
        <div class="dl-group<?= $open ? ' open' : '' ?>">
          <button type="button" class="dl dl-toggle<?= $open ? ' active' : '' ?>" aria-expanded="<?= $open ? 'true' : 'false' ?>" style="--i:<?= $i ?>">
            <span class="ic"><svg <?= $S ?>><?= $ICONS[$icon] ?></svg></span><span><?= e($label) ?></span>
            <svg class="ch" <?= $S ?>><path d="M6 9l6 6 6-6"/></svg>
          </button>
          <div class="dl-sub"><div class="dl-sub-in">
            <a href="destinations.php">All destinations</a>
            <?php foreach ($destNav as $dn): ?><a href="destinations.php#<?= e(slug($dn)) ?>"><?= e($dn) ?></a><?php endforeach; ?>
          </div></div>
        </div>
      <?php else: ?>
        <a href="<?= e($href) ?>" class="dl<?= active($href) ?>" style="--i:<?= $i ?>"><span class="ic"><svg <?= $S ?>><?= $ICONS[$icon] ?></svg></span><span><?= e($label) ?></span></a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>

  <div class="dr-sep"></div>
  <?php if ($user): ?>
    <a class="dl dl-out" href="logout.php"><span class="ic"><svg <?= $S ?>><?= $ICONS['out'] ?></svg></span><span>Logout</span></a>
  <?php else: ?>
    <a class="dl dl-out" href="login.php"><span class="ic"><svg <?= $S ?>><?= $ICONS['in'] ?></svg></span><span>Log in</span></a>
    <a class="dr-alt" href="login.php#signup">Create an account</a>
  <?php endif; ?>

</aside>
<script>
(function () {
  var root = document.documentElement, btn = document.getElementById('menuBtn'),
      dr = document.getElementById('drawer'), bk = document.getElementById('drawerBackdrop');
  function set(open) {
    root.classList.toggle('nav-open', open);
    btn.setAttribute('aria-expanded', open);
    dr.inert = !open;
    (open ? dr.querySelector('.drawer-close') : btn).focus();
  }
  btn.addEventListener('click', function () { set(!root.classList.contains('nav-open')); });
  document.querySelectorAll('[data-open-menu]').forEach(function (b) { b.addEventListener('click', function () { set(true); }); });
  bk.addEventListener('click', function () { set(false); });
  dr.querySelector('.drawer-close').addEventListener('click', function () { set(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && root.classList.contains('nav-open')) set(false); });
  document.querySelectorAll('.dl-toggle').forEach(function (t) {
    t.addEventListener('click', function () {
      var g = t.parentNode, o = !g.classList.contains('open');
      g.classList.toggle('open', o); t.setAttribute('aria-expanded', o);
    });
  });
  dr.querySelectorAll('.dl-sub a').forEach(function (a) { a.addEventListener('click', function () { set(false); }); });
})();
</script>
<?php endif; ?>