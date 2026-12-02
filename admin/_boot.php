<?php
// Shared start for every admin page: login + admin check, CSRF helpers and the page frame.
require_once __DIR__ . '/../includes/auth.php';
$me = current_user();
if (!$me) { $_SESSION['after_login'] = $_SERVER['REQUEST_URI']; header('Location: ../login.php'); exit; }
if ($me['role'] !== 'ADMIN') { http_response_code(403); die('Admin access only. <a href="../index.php">Back to the site</a>'); }

function csrf_token() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(400); die('Invalid request. Go back and try again.'); }
}
function flash($msg, $type = 'ok') { $_SESSION['flash'] = [$msg, $type]; }

function adm_head(string $title, string $active, string $sub = ''): void {
    global $me;
    $ic = [
      'dash'    => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
      'pin'     => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
      'hotel'   => '<path d="M4 21V5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16M15 10h4a1 1 0 0 1 1 1v10M2 21h20M8 8h3M8 12h3M8 16h3"/>',
      'compass' => '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
      'box'     => '<path d="M21 8l-9-5-9 5 9 5 9-5zM3 8v8l9 5 9-5V8M12 13v8"/>',
      'tag'     => '<path d="M20 12l-8 8-9-9V3h8l9 9z"/><circle cx="7.5" cy="7.5" r="1.2"/>',
      'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2 21c0-3.9 3.1-6 7-6s7 2.1 7 6M17 4.5a3.5 3.5 0 0 1 0 7M19 15c1.8.8 3 2.4 3 6"/>',
      'clip'    => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9zM9 12h6M9 16h4"/>',
    ];
    $items = [['index.php', 'Dashboard', 'dash'], ['destinations.php', 'Destinations', 'pin'], ['hotels.php', 'Hotels', 'hotel'],
              ['activities.php', 'Activities', 'compass'], ['packages.php', 'Packages', 'box'], ['discounts.php', 'Discounts', 'tag'],
              ['users.php', 'Users', 'users'], ['bookings.php', 'Bookings', 'clip']];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | TourCraft Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@500;700;800&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="adm">
  <aside class="sb">
    <a class="sb-brand" href="index.php">
      <svg viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="22" fill="none" stroke="currentColor" stroke-width="2.5"/><path d="M9 31 L19 16 L25 25 L29 19 L39 31 Z" fill="currentColor"/><path d="M8 37 q4 -4 8 0 t8 0 t8 0 t8 0" fill="none" stroke="#f2c879" stroke-width="2.5" stroke-linecap="round"/></svg>
      TourCraft
    </a>
    <nav aria-label="Admin menu">
      <?php foreach ($items as [$href, $label, $icon]): ?>
        <a href="<?= $href ?>" class="<?= $active === $href ? 'on' : '' ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $ic[$icon] ?></svg><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="sb-foot"><a href="../index.php">&larr; Back to site</a><a href="../logout.php">Log out</a></div>
  </aside>
  <div class="adm-body">
    <header class="topbar">
      <div><h1><?= e($title) ?></h1><?php if ($sub): ?><p><?= e($sub) ?></p><?php endif; ?></div>
      <?php
  $avSlug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $me['name']), '-'));
  $avPath = 'assets/img/avatars/' . $avSlug . '.jpg';
  $hasAv  = is_file(__DIR__ . '/../' . $avPath);
?>
<div class="who">
  <?php if ($hasAv): ?>
    <img class="av av-img" src="../<?= e($avPath) ?>" alt="<?= e($me['name']) ?>">
  <?php else: ?>
    <span class="av"><?= e(strtoupper(mb_substr($me['name'], 0, 1))) ?></span>
  <?php endif; ?>
  <div><b><?= e($me['name']) ?></b><small>Administrator</small></div>
</div>
    </header>
    <main class="adm-main">
<?php }
function adm_foot(): void { echo "    </main>\n  </div>\n</div>\n</body>\n</html>"; }
