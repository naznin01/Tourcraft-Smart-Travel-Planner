
<?php
require_once 'includes/auth.php';
require_once 'includes/profile.php';
require_once 'includes/media.php';
$id = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare("SELECT p.*, d.destination_name, d.description AS dest_desc, h.hotel_name, h.rating, h.price_per_night
                     FROM packages p
                     JOIN destinations d ON d.destination_id = p.destination_id
                     LEFT JOIN hotels h ON h.hotel_id = p.hotel_id
                     WHERE p.package_id = ?");
$st->execute([$id]);
$p = $st->fetch();
if (!$p) { http_response_code(404); die('Package not found.'); }

// activities already in the package
$st = $pdo->prepare("SELECT a.activity_id, a.activity_name, a.category, a.base_cost
                     FROM package_activities pa JOIN activities a ON a.activity_id = pa.activity_id
                     WHERE pa.package_id = ?");
$st->execute([$id]);
$inc = $st->fetchAll();
$incIds = array_map('intval', array_column($inc, 'activity_id'));

// every activity of this destination, so the customer can add similar ones
$all = [];
$st = $pdo->prepare("SELECT activity_id, activity_name, category, base_cost FROM activities WHERE destination_id = ?");
$st->execute([$p['destination_id']]);
foreach ($st->fetchAll() as $a) $all[(int)$a['activity_id']] = $a;
foreach ($inc as $a) $all[(int)$a['activity_id']] = $a;
ksort($all);
$incSum = 0; foreach ($incIds as $i) $incSum += $all[$i]['base_cost'];

$user = current_user();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$selIds = $isPost ? array_values(array_intersect(array_keys($all), array_map('intval', $_POST['activities'] ?? []))) : $incIds;
$error = ''; $needInfo = false; $infoErr = ''; $prof = null;

if ($isPost && $user && $user['role'] === 'CUSTOMER') {
    $date = $_POST['start_date'] ?? '';
    $people = (int)($_POST['people'] ?? 0);
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date || $date < date('Y-m-d')) {
        $error = 'Please choose a start date from today onwards.';
    } elseif ($people < 1 || $people > 20) {
        $error = 'People must be between 1 and 20.';
    } else {
        $prof = get_profile($pdo, $user['id']);
        $info = [];
        if (!profile_complete($prof)) {
            if (isset($_POST['info_sent'])) { [$info, $infoErr] = collect_info($prof); $needInfo = $infoErr !== ''; }
            else $needInfo = true;
        }
        if (!$needInfo) {
            try {
                $pdo->beginTransaction();
                save_profile($pdo, $user['id'], $info);
                // the trigger trg_calculate_discount fills in the package cost and discount
                $pdo->prepare("INSERT INTO trips (user_id, package_id, destination_id, start_date, days, people) VALUES (?,?,?,?,?,?)")
                    ->execute([$user['id'], $id, $p['destination_id'], $date, $p['duration'], $people]);
                $tripId = (int)$pdo->lastInsertId();
                $st = $pdo->prepare("SELECT discount_percent FROM trips WHERE trip_id = ?");
                $st->execute([$tripId]);
                $pct = (float)$st->fetchColumn();

                // activity changes: extra ones add to the price, removed ones are taken off
                $selSum = 0; foreach ($selIds as $i) $selSum += $all[$i]['base_cost'];
                $baseTotal = $p['base_cost'] * $people;
                $adj = ($selSum - $incSum) * $people;
                if ($adj != 0) {
                    $orig = max(0, $baseTotal + $adj);
                    $disc = min($orig, $baseTotal * $pct / 100);
                    $pdo->prepare("UPDATE trips SET original_cost = ?, discount_amount = ?, final_cost = ? WHERE trip_id = ?")
                        ->execute([$orig, $disc, $orig - $disc, $tripId]);
                }
                $ins = $pdo->prepare("INSERT INTO trip_activities (trip_id, activity_id, day_number) VALUES (?,?,?)");
                foreach ($selIds as $k => $i) $ins->execute([$tripId, $i, ($k % $p['duration']) + 1]);
                $pdo->commit();
                header('Location: my_trips.php?booked=1'); exit;
            } catch (PDOException $ex) {
                $pdo->rollBack();
                $error = 'Could not save your booking. Please try again.';
            }
        }
    }
}
if (!$isPost && !$user) $_SESSION['after_login'] = $_SERVER['REQUEST_URI'];

$offer = $p['discount_active'] && $p['discount_end_date'] && $p['discount_end_date'] >= date('Y-m-d');
$img = pkg_photo($id) ?: dest_photo($p['destination_name']);
$hotelImg = $p['hotel_name'] ? find_img('hotels', slug($p['hotel_name'])) : '';
$title = $p['package_name'] . ' | TourCraft';
$bodyClass = 'home package-page';
$data = ['base' => (float)$p['base_cost'], 'inc' => $incSum + 0, 'offer' => (bool)$offer, 'pct' => (float)$p['discount_percent'],
         'from' => (string)$p['discount_start_date'], 'to' => (string)$p['discount_end_date'], 'dname' => (string)$p['discount_name']];
include 'includes/header.php';
?>
<link rel="stylesheet" href="assets/css/packages.css">
<main class="pd">
  <section class="pd-banner">
    <div class="pd-banner-img" style="<?= bg_css($img) ?>" aria-hidden="true"></div>
    <div class="pd-in">
      <a class="pd-back" href="packages.php">&larr; All packages</a>
      <p class="eyebrow"><?= e($p['destination_name']) ?></p>
      <h1><?= e($p['package_name']) ?></h1>
      <div class="pd-chips">
        <span><?= (int)$p['duration'] ?> Days · <?= max(0, (int)$p['duration'] - 1) ?> Nights</span>
        <span><?= e($p['trip_type']) ?></span>
        <?php if ($offer): ?><span class="gold"><?= (float)$p['discount_percent'] ?>% OFF · <?= e($p['discount_name']) ?></span><?php endif; ?>
      </div>
    </div>
  </section>

  <form class="pd-layout" id="bookForm" method="post" action="package.php?id=<?= $id ?>">
    <div class="pd-main">
      <section class="pd-box">
        <h2>About this trip</h2>
        <p><?= e($p['dest_desc']) ?></p>
      </section>

      <section class="pd-box">
        <h2>Your hotel</h2>
        <?php if ($p['hotel_name']): ?>
          <div class="pd-hotel">
            <div class="pd-hotel-img" style="<?= bg_css($hotelImg) ?>"></div>
            <div><b><?= e($p['hotel_name']) ?></b>
              <span class="stars"><?= str_repeat('★', (int)round($p['rating'])) . str_repeat('☆', 5 - (int)round($p['rating'])) ?></span>
              <small><?= e($p['rating']) ?> / 5 · <?= money($p['price_per_night']) ?> per night, included in the package price</small></div>
          </div>
        <?php else: ?><p class="muted">No hotel included.</p><?php endif; ?>
      </section>

      <section class="pd-box">
        <h2>Included activities</h2>
        <p class="muted">Untick an activity to remove it. Its price is taken off your total.</p>
        <div class="ac-grid">
          <?php foreach ($all as $aid => $a): if (!in_array($aid, $incIds, true)) continue; ?>
            <label class="ac">
              <input type="checkbox" name="activities[]" value="<?= $aid ?>" data-cost="<?= (float)$a['base_cost'] ?>" <?= in_array($aid, $selIds, true) ? 'checked' : '' ?>>
              <div class="ac-pic" style="<?= bg_css(find_img('activities', slug($a['activity_name']))) ?>"><span class="tick">✓</span></div>
              <div class="ac-body"><b><?= e($a['activity_name']) ?></b><small><?= e($a['category']) ?></small><em><?= money($a['base_cost']) ?> / person</em></div>
            </label>
          <?php endforeach; ?>
          <?php if (!$incIds): ?><p class="muted">No activities listed for this package.</p><?php endif; ?>
        </div>
      </section>

      <?php $more = array_diff(array_keys($all), $incIds); if ($more): ?>
      <section class="pd-box">
        <h2>More activities in <?= e($p['destination_name']) ?></h2>
        <p class="muted">Tick to add. The price is added to your total.</p>
        <div class="ac-grid">
          <?php foreach ($more as $aid): $a = $all[$aid]; ?>
            <label class="ac">
              <input type="checkbox" name="activities[]" value="<?= $aid ?>" data-cost="<?= (float)$a['base_cost'] ?>" <?= in_array($aid, $selIds, true) ? 'checked' : '' ?>>
              <div class="ac-pic" style="<?= bg_css(find_img('activities', slug($a['activity_name']))) ?>"><span class="tick">✓</span></div>
              <div class="ac-body"><b><?= e($a['activity_name']) ?></b><small><?= e($a['category']) ?></small><em>+ <?= money($a['base_cost']) ?> / person</em></div>
            </label>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>
    </div>

    <aside class="pd-book">
      <div class="price"><?= money($p['base_cost']) ?> <small>/ person</small></div>
      <?php if ($offer): ?><p class="note"><?= e($p['discount_name']) ?>: <?= (float)$p['discount_percent'] ?>% off the package price if your trip starts between <?= date('j M Y', strtotime($p['discount_start_date'])) ?> and <?= date('j M Y', strtotime($p['discount_end_date'])) ?>.</p><?php endif; ?>
      <?php if ($error): ?><p class="alert" role="alert"><?= e($error) ?></p><?php endif; ?>

      <label for="d">Start date</label>
      <input id="d" type="date" name="start_date" min="<?= date('Y-m-d') ?>" value="<?= e($_POST['start_date'] ?? '') ?>" required>
      <label for="n">People</label>
      <input id="n" type="number" name="people" min="1" max="20" value="<?= e($_POST['people'] ?? 2) ?>" required>

      <div class="sumbox">
        <div><span id="r-pkg"></span><span id="v-pkg"></span></div>
        <div><span>Activity changes</span><span id="v-adj"></span></div>
        <div id="row-disc"><span id="r-disc"></span><span id="v-disc"></span></div>
        <div class="total"><span>Total</span><span id="v-total"></span></div>
        <div><span>Per person</span><span id="v-pp"></span></div>
      </div>
      <p class="note" id="disc-note"></p>

      <?php if (!$user): ?>
        <a class="book-btn" href="login.php">Log in to book</a>
        <p class="note">You need an account to book. We will ask for your NID and address once, to confirm the trip.</p>
      <?php elseif ($user['role'] !== 'CUSTOMER'): ?>
        <p class="note">Only customer accounts can book trips.</p>
      <?php else: ?>
        <button class="book-btn" type="submit">Confirm booking</button>
      <?php endif; ?>
    </aside>
    <?php if ($needInfo) info_modal($prof, $infoErr); ?>
  </form>
</main>

<script>
(function () {
  const D = <?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) ?>;
  const f = document.getElementById('bookForm');
  const money = n => '৳' + Math.round(Math.abs(n)).toLocaleString('en-US');
  const set = (id, v) => { document.getElementById(id).textContent = v; };
  function render() {
    const people = Math.max(1, Math.min(20, parseInt(f.people.value, 10) || 1));
    const date = f.start_date.value;
    let sel = 0;
    f.querySelectorAll('input[name="activities[]"]:checked').forEach(c => { sel += parseFloat(c.dataset.cost); });
    const base = D.base * people, adj = (sel - D.inc) * people;
    const orig = Math.max(0, base + adj);
    const inWindow = D.offer && date && date >= D.from && date <= D.to;
    const disc = inWindow ? Math.min(orig, base * D.pct / 100) : 0;
    const total = orig - disc;
    set('r-pkg', 'Package (' + money(D.base) + ' × ' + people + ')');
    set('v-pkg', money(base));
    set('v-adj', adj === 0 ? '—' : (adj > 0 ? '+ ' : '− ') + money(adj));
    document.getElementById('row-disc').style.display = disc > 0 ? '' : 'none';
    set('r-disc', 'Discount (' + D.pct + '% · ' + D.dname + ')');
    set('v-disc', '− ' + money(disc));
    set('v-total', money(total));
    set('v-pp', money(total / people));
    set('disc-note', D.offer && !inWindow ? 'Pick a start date inside the offer dates to get the discount.' : '');
  }
  f.addEventListener('input', render);
  f.addEventListener('change', render);
  render();
})();
</script>
<?php include 'includes/footer.php'; ?>
