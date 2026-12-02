<?php
require_once 'includes/auth.php';
require_once 'includes/profile.php';
$title = 'Generate Plan | TourCraft';
$bodyClass = 'home plan-page';

// Budget tiers (per person): label, range text, upper limit
$tiers = [
    'budget'   => ['Budget',   '৳10k – 25k', 25000],
    'moderate' => ['Moderate', '৳25k – 50k', 50000],
    'luxury'   => ['Luxury',   '৳50k+',      100000],
];
$dests = $pdo->query("SELECT destination_id, destination_name FROM destinations ORDER BY destination_name")->fetchAll();
$types = $pdo->query("SELECT DISTINCT trip_type FROM packages WHERE trip_type IS NOT NULL ORDER BY trip_type")->fetchAll(PDO::FETCH_COLUMN);

function img_for($folder, $name) {
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $x) {
        $f = 'assets/img/' . $folder . '/' . slug($name) . '.' . $x;
        if (is_file(__DIR__ . '/' . $f)) return $f;
    }
    return '';
}
function day_imgs($name) {
    $out = [];
    foreach (glob(__DIR__ . '/assets/img/days/' . slug($name) . '-*.*') ?: [] as $f) {
        if (preg_match('/\.(jpe?g|png|webp)$/i', $f)) $out[] = 'assets/img/days/' . basename($f);
    }
    sort($out, SORT_NATURAL);
    return $out;
}
function bg($path) { return $path ? "background-image:url('" . e($path) . "')" : ''; }

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$in = $isPost ? $_POST : $_GET;
$submitted = isset($in['destination_id']);
$did    = (int)($in['destination_id'] ?? 0);
$days   = (int)($in['days'] ?? 3);
$people = (int)($in['people'] ?? 2);
$tier   = $in['tier'] ?? 'moderate';
$ttype  = trim($in['trip_type'] ?? '');
$start  = $in['start_date'] ?? date('Y-m-d', strtotime('+14 days'));

$errors = [];
$needInfo = false;
$infoErr = '';
$prof = null;
$ready = false;
if ($submitted) {
    $d = DateTime::createFromFormat('Y-m-d', $start);
    if (!$did) $errors[] = 'Please choose a destination.';
    if ($days < 1 || $days > 14) $errors[] = 'Duration must be between 1 and 14 days.';
    if ($people < 1 || $people > 20) $errors[] = 'Travelers must be between 1 and 20.';
    if (!isset($tiers[$tier])) $errors[] = 'Please choose a budget.';
    if (!$d || $d->format('Y-m-d') !== $start || $start < date('Y-m-d')) $errors[] = 'Please choose a start date from today onwards.';
    if (!$errors) {
        $st = $pdo->prepare("SELECT * FROM destinations WHERE destination_id = ?");
        $st->execute([$did]);
        $dest = $st->fetch();
        if (!$dest) $errors[] = 'Destination not found.';
    }
    $ready = !$errors;
}

if ($ready) {
    $st = $pdo->prepare("SELECT hotel_id, hotel_name, rating, price_per_night FROM hotels WHERE destination_id = ? ORDER BY price_per_night");
    $st->execute([$did]);
    $hotels = $st->fetchAll();
    $st = $pdo->prepare("SELECT activity_id, activity_name, category, base_cost FROM activities WHERE destination_id = ? ORDER BY activity_id");
    $st->execute([$did]);
    $acts = $st->fetchAll();
    $st = $pdo->prepare("SELECT fn_rooms_needed(?)");   // database function
    $st->execute([$people]);
    $rooms = (int)$st->fetchColumn();

    $nights = max(0, $days - 1);
    $budgetTotal = $tiers[$tier][2] * $people;
    $hotelById = []; foreach ($hotels as $h) $hotelById[(int)$h['hotel_id']] = $h;
    $actById = [];   foreach ($acts as $a)   $actById[(int)$a['activity_id']] = $a;

    // recommended hotel by budget tier
    $n = count($hotels);
    $idx = $tier === 'budget' ? 0 : ($tier === 'luxury' ? $n - 1 : (int)floor(($n - 1) / 2));
    $hotelId = $n ? (int)$hotels[$idx]['hotel_id'] : 0;
    $recId = $hotelId;
    $recPrice = $n ? (float)$hotels[$idx]['price_per_night'] : 0;
    if ($isPost && isset($hotelById[(int)($_POST['hotel_id'] ?? 0)])) $hotelId = (int)$_POST['hotel_id'];
    $hotelCost = $hotelId ? $hotelById[$hotelId]['price_per_night'] * $rooms * $nights : 0;

    $shown = $hotels;
    usort($shown, fn($a, $b) => abs($a['price_per_night'] - $recPrice) <=> abs($b['price_per_night'] - $recPrice));
    $shown = array_slice($shown, 0, 6);

    // activities: customer's choice on confirm, otherwise as many as fit the budget
    $selIds = [];
    if ($isPost) {
        $picked = array_map('intval', $_POST['activities'] ?? []);
        $selIds = array_values(array_intersect(array_keys($actById), $picked));
    } else {
        $left = $budgetTotal - $hotelCost;
        foreach ($actById as $i => $a) {
            $c = $a['base_cost'] * $people;
            if (count($selIds) < $days * 2 && $c <= $left) { $selIds[] = $i; $left -= $c; }
        }
    }

    // CONFIRM: cost is recalculated on the server, then saved to the database
    if ($isPost && isset($_POST['confirm'])) {
        $user = current_user();
        if (!$user || $user['role'] !== 'CUSTOMER') {
            $errors[] = 'Please log in with a customer account to confirm a trip.';
        } else {
            $actCost = 0; foreach ($selIds as $i) $actCost += $actById[$i]['base_cost'];
            $estimated = $hotelCost + $actCost * $people;
            $prof = get_profile($pdo, $user['id']);
            $info = [];
            if (!profile_complete($prof)) {
                if (isset($_POST['info_sent'])) { [$info, $infoErr] = collect_info($prof); $needInfo = $infoErr !== ''; }
                else $needInfo = true;
            }
            if (!$needInfo) try {
                $pdo->beginTransaction();
                save_profile($pdo, $user['id'], $info);
                $pdo->prepare("INSERT INTO plan_requests (user_id, destination_id, hotel_id, start_date, days, people, budget, estimated_cost, trip_type) VALUES (?,?,?,?,?,?,?,?,?)")
                    ->execute([$user['id'], $did, $hotelId ?: null, $start, $days, $people, $budgetTotal, $estimated, $ttype !== '' ? $ttype : null]);
                $reqId = $pdo->lastInsertId();
                $pdo->prepare("INSERT INTO trips (user_id, request_id, destination_id, start_date, days, people, original_cost) VALUES (?,?,?,?,?,?,?)")
                    ->execute([$user['id'], $reqId, $did, $start, $days, $people, $estimated]);
                $tripId = $pdo->lastInsertId();
                $ins = $pdo->prepare("INSERT INTO trip_activities (trip_id, activity_id, day_number) VALUES (?,?,?)");
                foreach ($selIds as $k => $i) $ins->execute([$tripId, $i, ($k % $days) + 1]);
                $pdo->commit();
                header('Location: my_trips.php?booked=1'); exit;
            } catch (PDOException $ex) {
                $pdo->rollBack();
                $errors[] = 'Could not save the trip. Please try again.';
            }
        }
    }
    if (!$isPost && !current_user()) $_SESSION['after_login'] = $_SERVER['REQUEST_URI'];

    $data = [
        'dest' => $dest['destination_name'], 'img' => img_for('destinations', $dest['destination_name']), 'dayImgs' => day_imgs($dest['destination_name']),
        'days' => $days, 'people' => $people, 'rooms' => $rooms, 'nights' => $nights, 'budget' => $budgetTotal,
        'hotels' => array_map(fn($h) => ['id' => (int)$h['hotel_id'], 'name' => $h['hotel_name'], 'rating' => (float)$h['rating'], 'price' => (float)$h['price_per_night']], $hotels),
        'activities' => array_map(fn($a) => ['id' => (int)$a['activity_id'], 'name' => $a['activity_name'], 'cat' => (string)$a['category'], 'cost' => (float)$a['base_cost'], 'img' => img_for('activities', $a['activity_name'])], $acts),
    ];
}
include 'includes/header.php';
?>
<link rel="stylesheet" href="assets/css/plan.css">
<main class="<?= $ready ? 'plan-result' : 'plan-landing' ?>">

<?php if (!$ready): ?>
  <section class="hero-band">
    <div class="hero-img" aria-hidden="true"></div>
    <div class="hero-in">
    <div class="hero-copy">
      <p class="eyebrow">Plan your perfect journey</p>
      <h1>Discover Amazing Places with TourCraft</h1>
      <p class="sub">Personalized trip plans, handpicked hotels, exciting activities and more, all in one place.</p>
    </div>

    <div class="gen">
      <h2>Generate Your Trip Plan</h2>
      <?php if ($errors): ?><div class="alert" role="alert"><?php foreach ($errors as $m): ?><p><?= e($m) ?></p><?php endforeach; ?></div><?php endif; ?>
      <form class="gen-form" method="get" action="plan.php">
        <div class="fld">
          <label for="dest">Destination</label>
          <select id="dest" name="destination_id" required>
            <option value="">Select destination</option>
            <?php foreach ($dests as $x): ?><option value="<?= (int)$x['destination_id'] ?>" <?= $did === (int)$x['destination_id'] ? 'selected' : '' ?>><?= e($x['destination_name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="fld">
          <label for="days">Duration (days)</label>
          <select id="days" name="days">
            <?php for ($i = 2; $i <= 10; $i++): ?><option value="<?= $i ?>" <?= $days === $i ? 'selected' : '' ?>><?= $i ?> days</option><?php endfor; ?>
          </select>
        </div>
        <div class="fld">
          <label for="people">Travelers</label>
          <select id="people" name="people">
            <?php for ($i = 1; $i <= 10; $i++): ?><option value="<?= $i ?>" <?= $people === $i ? 'selected' : '' ?>><?= $i ?> <?= $i === 1 ? 'person' : 'people' ?></option><?php endfor; ?>
          </select>
        </div>
        <div class="fld wide">
          <span class="lbl">Budget (per person)</span>
          <div class="tiers">
            <?php foreach ($tiers as $k => $t): ?>
              <label class="tier"><input type="radio" name="tier" value="<?= $k ?>" <?= $tier === $k ? 'checked' : '' ?>><span class="tier-body"><b><?= e($t[0]) ?></b><small><?= e($t[1]) ?></small></span></label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="fld">
          <label for="tt">Trip preference</label>
          <select id="tt" name="trip_type">
            <option value="">Any</option>
            <?php foreach ($types as $t): ?><option value="<?= e($t) ?>" <?= $ttype === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="fld">
          <label for="sd">Start date</label>
          <input id="sd" type="date" name="start_date" min="<?= date('Y-m-d') ?>" value="<?= e($start) ?>" required>
        </div>
        <div class="fld" style="align-self:end"><button class="go" type="submit">Generate Plan &rarr;</button></div>
      </form>
    </div>
    </div>
  </section>

<?php else: ?>
  <?php $destImg = img_for('destinations', $dest['destination_name']); ?>
  <form id="planForm" method="post" action="plan.php">
    <input type="hidden" name="destination_id" value="<?= $did ?>">
    <input type="hidden" name="days" value="<?= $days ?>">
    <input type="hidden" name="people" value="<?= $people ?>">
    <input type="hidden" name="tier" value="<?= e($tier) ?>">
    <input type="hidden" name="trip_type" value="<?= e($ttype) ?>">
    <input type="hidden" name="start_date" value="<?= e($start) ?>">

    <section class="banner">
      <div class="banner-img" style="<?= bg($destImg) ?>" aria-hidden="true"></div>
      <div class="banner-in">
        <div class="banner-text">
          <p class="eyebrow">Trip plan</p>
          <h1><?= e($dest['destination_name']) ?> Getaway</h1>
          <div class="chips">
            <span><?= $days ?> days</span>
            <span><?= $people ?> <?= $people === 1 ? 'person' : 'people' ?></span>
            <span><?= e($tiers[$tier][0]) ?> · <?= e($tiers[$tier][1]) ?> / person</span>
            <span>Starts <?= date('j M Y', strtotime($start)) ?></span>
            <?php if ($ttype !== ''): ?><span><?= e($ttype) ?></span><?php endif; ?>
          </div>
          <a class="back" href="plan.php">&larr; Change details</a>
          <?php if ($errors): ?><div class="alert" role="alert"><?php foreach ($errors as $m): ?><p><?= e($m) ?></p><?php endforeach; ?></div><?php endif; ?>
        </div>

        <div class="cost-card glass">
          <span class="cc-l">Total Estimated Cost</span>
          <strong id="s-total"></strong>
          <div class="cc-row"><span>Per Person</span><span id="s-pp"></span></div>
          <div class="meter"><i id="bar"></i></div>
          <p class="note" id="s-note"></p>
          <?php $u = current_user(); ?>
          <?php if (!$u): ?>
            <a class="confirm" href="login.php">Log in to save trip</a>
          <?php elseif ($u['role'] !== 'CUSTOMER'): ?>
            <p class="note">Only customer accounts can save trips.</p>
          <?php else: ?>
            <button class="confirm" type="submit" name="confirm" value="1">Save Trip</button>
          <?php endif; ?>
          <button class="reset" type="button" id="reset">Reset changes</button>
        </div>
      </div>
    </section>

    <div class="result-body">
      <div class="tabs" role="tablist">
        <button type="button" class="tab on" data-tab="t-itin">Itinerary</button>
        <button type="button" class="tab" data-tab="t-hotels">Hotels</button>
        <button type="button" class="tab" data-tab="t-acts">Activities</button>
        <button type="button" class="tab" data-tab="t-cost">Cost Breakdown</button>
      </div>

      <section class="tabpanel" id="t-itin"><div class="itin" id="itin" aria-live="polite"></div></section>

      <section class="tabpanel" id="t-hotels" hidden>
        <p class="panel-note">Hotels close to your budget. Pick the one you like and the plan updates.</p>
        <div class="hgrid">
          <?php foreach ($shown as $h):
              $hid = (int)$h['hotel_id'];
              $tag = $hid === $recId ? 'Recommended' : ($h['price_per_night'] < $recPrice ? 'Budget-friendly' : ($h['price_per_night'] > $recPrice ? 'Premium' : 'Similar price'));
          ?>
            <label class="hcard">
              <input type="radio" name="hotel_id" value="<?= $hid ?>" <?= $hotelId === $hid ? 'checked' : '' ?>>
              <div class="pic" style="<?= bg(img_for('hotels', $h['hotel_name'])) ?>">
                <span class="tag <?= $hid === $recId ? 'rec' : '' ?>"><?= $tag ?></span><span class="tick">✓</span>
              </div>
              <div class="pbody">
                <b><?= e($h['hotel_name']) ?></b>
                <small><?= e($h['rating']) ?> ★ rating</small>
                <em><?= money($h['price_per_night']) ?> / night</em>
                <?php if ($nights > 0): ?><small>Stay total: <?= money($h['price_per_night'] * $rooms * $nights) ?> (<?= $nights ?> <?= $nights === 1 ? 'night' : 'nights' ?> × <?= $rooms ?> <?= $rooms === 1 ? 'room' : 'rooms' ?>)</small><?php endif; ?>
              </div>
            </label>
          <?php endforeach; ?>
          <?php if (!$shown): ?><p class="note">No hotels listed for this destination yet.</p><?php endif; ?>
        </div>
      </section>

      <section class="tabpanel" id="t-acts" hidden>
        <p class="panel-note">Tick the activities you want. Prices are per person.</p>
        <div class="agrid">
          <?php foreach ($acts as $a): ?>
            <label class="acard">
              <input type="checkbox" name="activities[]" value="<?= (int)$a['activity_id'] ?>" <?= in_array((int)$a['activity_id'], $selIds, true) ? 'checked' : '' ?>>
              <div class="pic" style="<?= bg(img_for('activities', $a['activity_name'])) ?>"><span class="tick">✓</span></div>
              <div class="pbody"><b><?= e($a['activity_name']) ?></b><small><?= e($a['category']) ?></small><em><?= money($a['base_cost']) ?> / person</em></div>
            </label>
          <?php endforeach; ?>
          <?php if (!$acts): ?><p class="note">No activities listed for this destination yet.</p><?php endif; ?>
        </div>
      </section>

      <section class="tabpanel" id="t-cost" hidden>
        <div class="bd-box"><table class="bd"><tbody id="bd"></tbody></table></div>
      </section>
    </div>
    <?php if ($needInfo) info_modal($prof, $infoErr); ?>
  </form>

<script>
(function () {
  const D = <?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) ?>;
  const f = document.getElementById('planForm');
  const money = n => '৳' + Math.round(n).toLocaleString('en-US');
  const el = (t, c, x) => { const n = document.createElement(t); if (c) n.className = c; if (x !== undefined) n.textContent = x; return n; };
  const set = (id, v) => { document.getElementById(id).textContent = v; };
  const T_FIRST = ['12:00 PM', '2:00 PM', '4:00 PM', '6:00 PM', '8:00 PM'];
  const T_MID   = ['9:00 AM', '11:00 AM', '1:00 PM', '3:00 PM', '5:00 PM', '7:00 PM'];
  const T_LAST  = ['10:00 AM', '12:00 PM', '2:00 PM', '4:00 PM', '6:00 PM'];

  function showTab(id) {
    document.querySelectorAll('.tab').forEach(x => x.classList.toggle('on', x.dataset.tab === id));
    document.querySelectorAll('.tabpanel').forEach(p => { p.hidden = p.id !== id; });
  }
  const row = (a, b, cls) => { const tr = el('tr', cls); tr.append(el('td', '', a), el('td', '', b)); return tr; };

  function render() {
    const ids = [...f.querySelectorAll('input[name="activities[]"]:checked')].map(i => +i.value);
    const acts = D.activities.filter(a => ids.includes(a.id));
    const chosen = f.querySelector('input[name="hotel_id"]:checked');
    const hotel = chosen ? D.hotels.find(h => h.id === +chosen.value) : null;

    const itin = document.getElementById('itin');
    itin.replaceChildren();
    for (let d = 1; d <= D.days; d++) {
      const todays = acts.filter((a, i) => i % D.days === d - 1);
      const items = [];
      let slots = T_MID;
      if (D.days > 1 && d === 1) { slots = T_FIRST; if (hotel) items.push(['10:00 AM', 'Check in at ' + hotel.name]); }
      else if (D.days > 1 && d === D.days) { slots = T_LAST; items.push(['8:00 AM', 'Check out from the hotel']); }
      todays.forEach((a, i) => items.push([slots[i] || '', a.name]));
      if (!todays.length) items.push(['', 'Free time to relax or explore']);

      const card = el('article', 'day');
      const text = el('div', 'day-text');
      text.append(el('span', 'day-n', 'Day ' + d));
      text.append(el('h3', '', D.days === 1 ? 'Day trip' : d === 1 ? 'Arrival & Check-in' : d === D.days ? 'Local Time & Departure' : 'Explore ' + D.dest));
      const list = el('ul', 'day-acts');
      items.forEach(([t, x]) => { const li = el('li'); li.append(el('span', 'tm', t), document.createTextNode(x)); list.append(li); });
      text.append(list);

      const img = el('div', 'day-img');
      const pic = D.dayImgs.length ? D.dayImgs[(d - 1) % D.dayImgs.length] : ((todays.find(a => a.img) || {}).img || '');
      if (pic) img.style.backgroundImage = "url('" + pic + "')";

      const hb = el('div', 'day-hotel');
      if (hotel && d < D.days) {
        const r = Math.round(hotel.rating);
        hb.append(el('b', '', hotel.name), el('span', 'stars', '★'.repeat(r) + '☆'.repeat(5 - r)), el('span', 'pr', money(hotel.price) + ' / night'));
        const vd = el('button', 'vd', 'View Details'); vd.type = 'button';
        vd.addEventListener('click', () => { showTab('t-hotels'); window.scrollTo({ top: 0, behavior: 'smooth' }); });
        hb.append(vd);
      } else {
        hb.append(el('b', '', D.days === 1 ? 'Day trip' : 'Check-out day'), el('small', '', 'Safe journey home'));
      }
      card.append(text, img, hb);
      itin.append(card);
    }

    const hc = hotel ? hotel.price * D.rooms * D.nights : 0;
    const ac = acts.reduce((s, a) => s + a.cost, 0) * D.people;
    const total = hc + ac, diff = D.budget - total;
    set('s-total', money(total));
    set('s-pp', money(total / D.people));
    const bar = document.getElementById('bar');
    bar.style.width = Math.min(100, total / D.budget * 100) + '%';
    bar.classList.toggle('over', diff < 0);
    set('s-note', diff >= 0 ? money(diff) + ' left in your budget' : money(-diff) + ' over your budget');

    const bd = document.getElementById('bd');
    bd.replaceChildren();
    if (hotel) bd.append(row(hotel.name + ' · ' + money(hotel.price) + ' × ' + D.rooms + (D.rooms === 1 ? ' room' : ' rooms') + ' × ' + D.nights + (D.nights === 1 ? ' night' : ' nights'), money(hc)));
    acts.forEach(a => bd.append(row(a.name + ' · ' + money(a.cost) + ' × ' + D.people + (D.people === 1 ? ' person' : ' people'), money(a.cost * D.people))));
    if (!hotel && !acts.length) bd.append(row('Nothing selected yet', money(0)));
    bd.append(row('Total estimate', money(total), 'sub-t'));
    bd.append(row('Per person', money(total / D.people)));
    bd.append(row('Your budget', money(D.budget)));
    bd.append(row(diff >= 0 ? 'Left in budget' : 'Over budget', money(Math.abs(diff)), 'big'));
  }

  document.querySelectorAll('.tab').forEach(b => b.addEventListener('click', () => showTab(b.dataset.tab)));
  f.addEventListener('change', render);
  document.getElementById('reset').addEventListener('click', () => { f.reset(); render(); });
  render();
})();
</script>
<?php endif; ?>

</main>
<?php include 'includes/footer.php'; ?>
