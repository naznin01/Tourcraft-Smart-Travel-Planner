<?php
require_once 'includes/auth.php';
require_once 'includes/media.php';
require_once 'includes/profile.php';
$title = 'Packages | TourCraft';
$bodyClass = 'home slider-page';
$user = current_user();
if (!$user) $_SESSION['after_login'] = $_SERVER['REQUEST_URI'];

$rows = $pdo->query("SELECT p.*, d.destination_name, d.description AS dest_desc, h.hotel_name, h.rating, h.price_per_night
                     FROM packages p
                     JOIN destinations d ON d.destination_id = p.destination_id
                     LEFT JOIN hotels h ON h.hotel_id = p.hotel_id
                     ORDER BY p.package_id")->fetchAll();
$byPkg = []; $byDest = [];
foreach ($pdo->query("SELECT activity_id, destination_id, activity_name, category, base_cost FROM activities ORDER BY activity_id")->fetchAll() as $a) {
    $byDest[$a['destination_id']][] = ['aid' => (int)$a['activity_id'], 'name' => $a['activity_name'], 'cat' => (string)$a['category'],
                                       'cost' => (float)$a['base_cost'], 'img' => (string)find_img('activities', slug($a['activity_name']))];
}
foreach ($pdo->query("SELECT pa.package_id, a.activity_id, a.activity_name, a.category, a.base_cost
                      FROM package_activities pa JOIN activities a ON a.activity_id = pa.activity_id
                      ORDER BY pa.package_id, a.activity_id")->fetchAll() as $a) {
    $byPkg[$a['package_id']][] = ['aid' => (int)$a['activity_id'], 'name' => $a['activity_name'], 'cat' => (string)$a['category'], 'cost' => (float)$a['base_cost'],
                                  'img' => (string)find_img('activities', slug($a['activity_name']))];
}
$today = date('Y-m-d');
$data = [];
foreach ($rows as $p) {
    $mine = array_column($byPkg[$p['package_id']] ?? [], 'aid');
    $extra = array_values(array_filter($byDest[$p['destination_id']] ?? [], fn($x) => !in_array($x['aid'], $mine, true)));
    $offer = $p['discount_active'] && $p['discount_end_date'] && $p['discount_end_date'] >= $today;
    $data[] = [
        'id' => (int)$p['package_id'], 'did' => (int)$p['destination_id'], 'name' => $p['package_name'],
        'dest' => $p['destination_name'], 'desc' => (string)$p['dest_desc'],
        'days' => (int)$p['duration'], 'type' => (string)$p['trip_type'], 'price' => (float)$p['base_cost'],
        'offer' => (bool)$offer, 'pct' => (float)$p['discount_percent'], 'oname' => (string)$p['discount_name'],
        'from' => $p['discount_start_date'] ? date('j M Y', strtotime($p['discount_start_date'])) : '',
        'to' => $p['discount_end_date'] ? date('j M Y', strtotime($p['discount_end_date'])) : '',
        'img' => pkg_photo($p['package_id']) ?: dest_photo($p['destination_name']),
        'hotel' => $p['hotel_name'] ? ['name' => $p['hotel_name'], 'rating' => (float)$p['rating'], 'price' => (float)$p['price_per_night'],
                                       'img' => (string)find_img('hotels', slug($p['hotel_name']))] : null,
        'fromIso' => (string)$p['discount_start_date'], 'toIso' => (string)$p['discount_end_date'],
        'acts' => $byPkg[$p['package_id']] ?? [], 'extra' => $extra,
    ];
}
$types = array_values(array_unique(array_filter(array_column($data, 'type'))));
sort($types);

/* ---------- Save trip (same rules as package.php, but the NID / address / phone form opens here) ---------- */
$error = ''; $needInfo = false; $infoErr = ''; $prof = null;
$posted = ['pkg' => 0, 'date' => '', 'people' => 2, 'acts' => []];
$startId = (int)($_GET['pkg'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pkg'])) {
    $pid = (int)$_POST['pkg']; $pk = null;
    foreach ($rows as $r) if ((int)$r['package_id'] === $pid) $pk = $r;
    if ($pk) {
        $startId = $pid;
        if (!$user) { $_SESSION['after_login'] = 'packages.php?pkg=' . $pid; header('Location: login.php'); exit; }
        if ($user['role'] === 'CUSTOMER') {
            $all = [];
            foreach ($byDest[(int)$pk['destination_id']] ?? [] as $a) $all[$a['aid']] = $a;
            foreach ($byPkg[$pid] ?? [] as $a) $all[$a['aid']] = $a;
            $incIds = array_column($byPkg[$pid] ?? [], 'aid');          // mandatory: can never be removed
            $extra = array_values(array_diff(array_intersect(array_keys($all), array_map('intval', (array)($_POST['activities'] ?? []))), $incIds));
            $selIds = array_merge($incIds, $extra);
            $date = $_POST['start_date'] ?? ''; $people = (int)($_POST['people'] ?? 0);
            $posted = ['pkg' => $pid, 'date' => $date, 'people' => $people ?: 2, 'acts' => $extra];
            $dt = DateTime::createFromFormat('Y-m-d', $date);
            if (!$dt || $dt->format('Y-m-d') !== $date || $date < date('Y-m-d')) {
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
                            ->execute([$user['id'], $pid, $pk['destination_id'], $date, $pk['duration'], $people]);
                        $tripId = (int)$pdo->lastInsertId();
                        $st = $pdo->prepare("SELECT discount_percent FROM trips WHERE trip_id = ?");
                        $st->execute([$tripId]);
                        $pct = (float)$st->fetchColumn();
                        $extraSum = 0; foreach ($extra as $i) $extraSum += $all[$i]['cost'];
                        $baseTotal = $pk['base_cost'] * $people;
                        $adj = $extraSum * $people;
                        if ($adj != 0) {
                            $orig = $baseTotal + $adj;
                            $disc = min($orig, $baseTotal * $pct / 100);
                            $pdo->prepare("UPDATE trips SET original_cost = ?, discount_amount = ?, final_cost = ? WHERE trip_id = ?")
                                ->execute([$orig, $disc, $orig - $disc, $tripId]);
                        }
                        $ins = $pdo->prepare("INSERT INTO trip_activities (trip_id, activity_id, day_number) VALUES (?,?,?)");
                        foreach ($selIds as $k => $i) $ins->execute([$tripId, $i, ($k % $pk['duration']) + 1]);
                        $pdo->commit();
                        header('Location: my_trips.php?booked=1'); exit;
                    } catch (PDOException $ex) {
                        $pdo->rollBack();
                        $error = 'Could not save your trip. Please try again.';
                    }
                }
            }
        }
    }
}

// search button that sits next to the profile icon in the top bar
$headerExtra = '<button type="button" class="avatar" id="pkSearchBtn" aria-label="Search packages" aria-expanded="false" aria-controls="pkPanel"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg></button>';
include 'includes/header.php';
?>
<link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600;700&family=Hind+Siliguri:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/pkslider.css">

<section class="stage" id="stage" aria-label="Travel packages">
  <div class="bgl" id="bgA"></div><div class="bgl" id="bgB"></div><div class="shade"></div>

  <div class="copy" id="copy" aria-live="polite">
    <div class="lbl"><span id="cLabel"></span></div>
    <h1 class="ttl" id="cTitle"></h1>
    <p class="desc" id="cDesc"></p>
    <p class="facts" id="cFacts"></p>
    <div class="acts">
      <button type="button" class="bm" id="bm" aria-pressed="false" aria-label="Save this package">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg>
      </button>
      <a class="disc" id="cLink" href="#details">View details</a>
    </div>
  </div>

  <div class="deck">
    <div class="vp"><div class="track" id="track"></div></div>
    <div class="ctrl">
      <button type="button" class="arr" id="prev" aria-label="Previous package"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></button>
      <button type="button" class="arr" id="next" aria-label="Next package"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
      <div class="prog"><i id="progBar"></i></div>
      <span class="num" id="num">01</span>
    </div>
  </div>
</section>

<section class="det" id="details" aria-label="Package details">
  <div class="det-in" id="detBody"></div>
</section>

<?php if ($needInfo): ?>
<link rel="stylesheet" href="assets/css/packages.css">
<form method="post" action="packages.php" id="infoForm">
  <input type="hidden" name="pkg" value="<?= (int)$posted['pkg'] ?>">
  <input type="hidden" name="start_date" value="<?= e($posted['date']) ?>">
  <input type="hidden" name="people" value="<?= (int)$posted['people'] ?>">
  <?php foreach ($posted['acts'] as $x): ?><input type="hidden" name="activities[]" value="<?= (int)$x ?>"><?php endforeach; ?>
  <?php info_modal($prof, $infoErr); ?>
</form>
<?php endif; ?>

<div class="pkp" id="pkPanel" hidden>
  <label class="sr" for="pkQ">Search packages</label>
  <input id="pkQ" type="search" placeholder="Search destination or package" autocomplete="off">
  <div class="pkp-row">
    <select id="pkType" aria-label="Trip type"><option value="">All trip types</option><?php foreach ($types as $t): ?><option value="<?= e($t) ?>"><?= e($t) ?></option><?php endforeach; ?></select>
    <select id="pkSort" aria-label="Sort"><option value="">Default order</option><option value="low">Price: low to high</option><option value="high">Price: high to low</option><option value="days">Shortest trip</option></select>
  </div>
  <p class="pkp-note" id="pkNote"><?= count($data) ?> packages</p>
</div>

<noscript><p class="ns">Please turn on JavaScript to browse packages, or open one directly:
  <?php foreach ($data as $d): ?><a href="package.php?id=<?= (int)$d['id'] ?>"><?= e($d['name']) ?></a> <?php endforeach; ?></p></noscript>

<script>
(function () {
  const ALL = <?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) ?>;
  const LOGGED = <?= $user ? 'true' : 'false' ?>;
  const POSTED = <?= json_encode($posted) ?>, FLASH = <?= json_encode($error, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  let startId = <?= (int)$startId ?>;
  /* ANIMATION SPEED: 1 = normal, 0.7 = 30% faster, 0.5 = twice as fast */
  const SPEED = 0.01;
  const $ = id => document.getElementById(id);
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const money = n => '৳' + Math.round(n).toLocaleString('en-US');
  const el = (t, c, x) => { const n = document.createElement(t); if (c) n.className = c; if (x !== undefined) n.textContent = x; return n; };
  const hue = id => (id * 47 + 170) % 360;
  const bgOf = it => it.img ? "url('" + it.img + "')" : 'linear-gradient(135deg,hsl(' + hue(it.id) + ',55%,34%),hsl(' + (hue(it.id) + 25) + ',60%,16%))';
  const final = it => it.offer ? it.price * (1 - it.pct / 100) : it.price;
  const bn = s => /[\u0980-\u09FF]/.test(s);   // Bengali text needs more line height
  const pic = (img, seed, cls) => { const d = el('div', cls); d.style.backgroundImage = bgOf({ img: img, id: seed }); return d; };

  let items = ALL.slice(), order = [], running = false, queue = [], pauseUntil = 0, bgOn = 0, ct;
  const track = $('track'), copy = $('copy'), stage = $('stage'), layers = [$('bgA'), $('bgB')];
  stage.style.setProperty('--spd', SPEED);
  let saved = []; try { saved = JSON.parse(localStorage.getItem('tc_saved') || '[]'); } catch (e) {}
  const pause = () => { pauseUntil = Date.now() + 10000; };

  /* ---------- cards ---------- */
  function makeCard(idx) {
    const it = items[idx];
    const b = el('button', 'card'); b.type = 'button'; b.setAttribute('aria-label', 'Show ' + it.name);
    b.style.backgroundImage = bgOf(it);
    const l = el('span', 'c-lbl'); l.append(el('small', '', it.dest), el('b', '', it.name)); b.append(l);
    b.addEventListener('click', () => { pause(); navigateTo(idx); });
    return b;
  }
  const renderTrack = list => track.replaceChildren(...list.map(makeCard));

  /* ---------- left text ---------- */
  function setBm(it) {
    const on = saved.includes(it.id);
    $('bm').setAttribute('aria-pressed', on); $('bm').setAttribute('aria-label', on ? 'Remove from saved' : 'Save this package');
  }
  function fillCopy(it) {
    $('cLabel').textContent = it.dest;
    const t = $('cTitle'); t.replaceChildren(); t.classList.toggle('bn', bn(it.name));
    const w = it.name.split(/\s+/), lines = w.length > 3 ? [w[0], w[1], w.slice(2).join(' ')] : w;
    lines.forEach(x => t.append(el('span', '', x)));
    $('cDesc').textContent = it.desc;
    const f = $('cFacts'); f.replaceChildren();
    f.append(el('span', '', it.days + ' Days · ' + Math.max(0, it.days - 1) + ' Nights'));
    if (it.type) f.append(el('span', '', it.type));
    const pr = el('span'); pr.append(el('b', '', money(final(it))), document.createTextNode(' / person')); f.append(pr);
    if (it.offer) f.append(el('span', 'off', it.pct + '% OFF'));
    setBm(it); renderDetails(it);
  }
  function swapCopy(it, dur) {
    clearTimeout(ct);
    if (!dur) { fillCopy(it); return; }
    copy.classList.add('swap');
    ct = setTimeout(() => { fillCopy(it); copy.classList.remove('swap'); }, Math.min(170 * SPEED, dur / 2));
  }

  /* ---------- background (crossfade + slow zoom) ---------- */
  function setBg(it, instant) {
    const next = layers[1 - bgOn], cur = layers[bgOn];
    next.style.backgroundImage = bgOf(it);
    next.style.zIndex = 2; cur.style.zIndex = 1;
    if (instant) { next.style.transition = cur.style.transition = 'none'; }
    next.classList.add('on');
    if (instant) { cur.classList.remove('on'); void next.offsetWidth; next.style.transition = cur.style.transition = ''; }
    else setTimeout(() => { if (layers[bgOn] !== cur) cur.classList.remove('on'); }, 650 * SPEED);
    bgOn = 1 - bgOn;
  }

  function updateControls() {
    $('num').textContent = String(order[0] + 1).padStart(2, '0');
    $('progBar').style.width = ((order[0] + 1) / items.length * 100) + '%';
  }

  /* ---------- one slide step (dir 1 = next, -1 = previous) ---------- */
  function stepOnce(dir, fast) {
    return new Promise(res => {
      const n = order.length;
      if (n < 2) { res(); return; }
      const dur = reduce ? 0 : Math.round((fast ? 240 : 460) * SPEED);
      const newIdx = dir > 0 ? order[1] : order[n - 1];
      renderTrack(dir > 0 ? order.slice(1).concat(order[0]) : order.slice());
      const kids = [...track.children];
      const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
      const shift = kids[0].offsetWidth + gap;
      track.style.transition = 'none';
      track.style.transform = dir > 0 ? 'translateX(0)' : 'translateX(' + (-shift) + 'px)';
      void track.offsetWidth;
      track.style.transition = dur ? 'transform ' + dur + 'ms cubic-bezier(.55,.05,.2,1)' : 'none';
      track.style.transform = dir > 0 ? 'translateX(' + (-shift) + 'px)' : 'translateX(0)';
      (dir > 0 ? kids[0] : kids[kids.length - 1]).classList.add('leaving');
      swapCopy(items[newIdx], dur); setBg(items[newIdx], !dur);
      $('num').textContent = String(newIdx + 1).padStart(2, '0');
      $('progBar').style.width = ((newIdx + 1) / items.length * 100) + '%';
      setTimeout(() => {
        order = dir > 0 ? order.slice(1).concat(order[0]) : [order[n - 1]].concat(order.slice(0, n - 1));
        track.style.transition = 'none'; track.style.transform = 'none';
        renderTrack(order.slice(1)); updateControls(); res();
      }, dur + 20);
    });
  }
  async function run() {
    if (running) return; running = true;
    while (queue.length) { const d = queue.shift(); await stepOnce(d, queue.length > 0); }
    running = false;
  }
  function go(dir) { if (queue.length < 3) queue.push(dir); run(); }
  function navigateTo(idx) {
    if (running) return;
    const n = order.length, pos = order.indexOf(idx);
    if (pos <= 0) return;
    if (pos <= n - pos) for (let i = 0; i < pos; i++) queue.push(1);
    else for (let i = 0; i < n - pos; i++) queue.push(-1);
    run();
  }

  /* ---------- details under the slider ---------- */
  function spec(label, node) { const d = el('div', 'spec-i'); d.append(el('span', 'k', label)); d.append(node); return d; }
  function section(title, note) {
    const s = el('div', 'sec'), h = el('div', 'sec-h'); h.append(el('h3', '', title));
    if (note) h.append(el('span', '', note));
    s.append(h); return s;
  }
  let revealIO;
  function reveal(root) {
    const nodes = [...root.querySelectorAll('.rv')];
    if (reduce || !('IntersectionObserver' in window)) { nodes.forEach(n => n.classList.add('in')); return; }
    revealIO && revealIO.disconnect();
    revealIO = new IntersectionObserver(es => es.forEach(e => {
      if (!e.isIntersecting) return;
      const n = e.target; n.classList.add('in'); revealIO.unobserve(n);
      setTimeout(() => n.style.setProperty('--d', '0ms'), 900);
    }), { threshold: .12, rootMargin: '0px 0px -30px 0px' });
    nodes.forEach(n => revealIO.observe(n));
  }
  function renderDetails(it) {
    const d = $('detBody'); d.replaceChildren();
    const head = el('div', 'det-head');
    head.append(el('p', 'eyebrow', 'Package details'), el('h2', 'det-ttl' + (bn(it.name) ? ' bn' : ''), it.name), el('p', 'det-sub', it.dest + ' · ' + it.desc));
    d.append(head);

    const specs = el('div', 'specs');
    specs.append(spec('Duration', el('b', 'v', it.days + ' Days / ' + Math.max(0, it.days - 1) + ' Nights')));
    specs.append(spec('Trip type', el('b', 'v', it.type || 'Any')));
    const pv = el('b', 'v');
    if (it.offer) pv.append(el('s', '', money(it.price)), document.createTextNode(' ' + money(final(it))));
    else pv.textContent = money(it.price);
    specs.append(spec('Price per person', pv));
    specs.append(spec('Offer', el('b', 'v ' + (it.offer ? 'gold' : ''), it.offer ? it.pct + '% off · ' + it.oname : 'No offer right now')));
    d.append(specs);
    if (it.offer) d.append(el('p', 'offer-note', 'Offer applies to trips that start between ' + it.from + ' and ' + it.to + '.'));

    /* hotel */
    const hs = section('Where you will stay');
    if (it.hotel) {
      const h = it.hotel, r = Math.max(0, Math.min(5, Math.round(h.rating)));
      const card = el('div', 'stay-card rv');
      const body = el('div', 'stay-body');
      body.append(el('p', 'hn', h.name),
        el('p', 'stars', '★'.repeat(r) + '☆'.repeat(5 - r) + '   ' + h.rating + ' / 5'),
        el('p', 'hp', money(h.price) + ' per night, included in the package price'));
      card.append(pic(h.img, it.id + 3, 'stay-pic'), body); hs.append(card);
    } else hs.append(el('p', 'hp', 'No hotel is included in this package.'));
    d.append(hs);

    /* included activities (mandatory, cannot be removed) */
    const as = section('Included activities', it.acts.length ? it.acts.length + ' in this package' : '');
    if (it.acts.length) {
      const g = el('div', 'agrid');
      it.acts.forEach((a, i) => {
        const c = el('div', 'acard rv'); c.style.setProperty('--d', (i % 4) * 80 + 'ms');
        const p = pic(a.img, it.id * 7 + i, 'a-pic'); if (a.cat) p.append(el('span', 'chip', a.cat));
        const b = el('div', 'a-body'); b.append(el('b', '', a.name), el('span', 'inc-pill', 'Included'));
        c.append(p, b); g.append(c);
      });
      as.append(g);
    } else as.append(el('p', 'hp', 'No activities are listed for this package.'));
    d.append(as);

    /* optional extras: can be added, never removes the included ones */
    const posted = POSTED.pkg === it.id ? POSTED : null;
    const picked = new Set(posted ? posted.acts : []);
    let calc = () => {};
    if (it.extra.length) {
      const xs = section('Add more activities', 'Optional · price per person');
      const g2 = el('div', 'agrid');
      it.extra.forEach((a, i) => {
        const c = el('button', 'acard xcard rv'); c.type = 'button'; c.setAttribute('aria-pressed', 'false');
        c.style.setProperty('--d', (i % 4) * 80 + 'ms');
        const p = pic(a.img, it.id * 11 + i, 'a-pic'); if (a.cat) p.append(el('span', 'chip', a.cat));
        const pre = picked.has(a.aid), tick = el('span', 'tick', pre ? '✓' : '+'); p.append(tick);
        if (pre) { c.classList.add('on'); c.setAttribute('aria-pressed', 'true'); }
        const b = el('div', 'a-body'); b.append(el('b', '', a.name), el('span', '', '+ ' + money(a.cost)));
        c.append(p, b);
        c.addEventListener('click', () => {
          const on = !picked.has(a.aid); if (on) picked.add(a.aid); else picked.delete(a.aid);
          c.classList.toggle('on', on); c.setAttribute('aria-pressed', on); tick.textContent = on ? '✓' : '+'; calc();
        });
        g2.append(c);
      });
      xs.append(g2); d.append(xs);
    }

    /* one button: Save trip */
    const form = el('form', 'trip-bar rv'); form.method = 'post'; form.action = 'packages.php';
    const fields = el('div', 'tb-fields');
    const t = new Date(), pad = n => String(n).padStart(2, '0');
    const todayIso = t.getFullYear() + '-' + pad(t.getMonth() + 1) + '-' + pad(t.getDate());
    const field = (label, type, name, extra) => {
      const l = el('label', 'tb-f'); l.append(el('span', '', label));
      const i = document.createElement('input'); i.type = type; i.name = name; Object.assign(i, extra); l.append(i); fields.append(l); return i;
    };
    const di = field('Start date', 'date', 'start_date', { min: todayIso, required: LOGGED, value: posted ? posted.date : '' });
    const pi = field('People', 'number', 'people', { min: 1, max: 20, value: posted ? posted.people : 2, required: LOGGED });
    const sum = el('div', 'tb-sum');
    const row = () => { const r = el('div', 'tb-r'), x = el('span'), y = el('span'); r.append(x, y); sum.append(r); return { r, x, y }; };
    const r1 = row(), r2 = row(), r3 = row();
    const tot = el('div', 'tb-t'), tv = el('b'); tot.append(el('span', '', 'Total'), tv); sum.append(tot);
    const hint = el('p', 'tb-hint'); sum.append(hint);
    const act = el('div', 'tb-act');
    const btn = el('button', 'b-gold', 'Save trip'); btn.type = 'submit'; act.append(btn);
    const note = el('p', 'tb-note', LOGGED
      ? 'We will ask for your NID, address and phone number once, if they are not on your profile yet, to confirm the trip.'
      : 'You need to log in to save a trip.');
    const hp = document.createElement('input'); hp.type = 'hidden'; hp.name = 'pkg'; hp.value = it.id; form.append(hp);
    if (posted && FLASH) { const er = el('p', 'tb-err', FLASH); er.setAttribute('role', 'alert'); form.append(er); }
    form.append(fields, sum, act, note);
    calc = () => {
      const n = Math.max(1, Math.min(20, parseInt(pi.value, 10) || 1)), date = di.value;
      let ex = 0; it.extra.forEach(a => { if (picked.has(a.aid)) ex += a.cost; });
      const base = it.price * n, orig = base + ex * n;
      const win = it.offer && date && date >= it.fromIso && date <= it.toIso;
      const disc = win ? Math.min(orig, base * it.pct / 100) : 0;
      r1.x.textContent = 'Package (' + money(it.price) + ' × ' + n + ')'; r1.y.textContent = money(base);
      r2.r.hidden = !ex; r2.x.textContent = 'Extra activities'; r2.y.textContent = '+ ' + money(ex * n);
      r3.r.hidden = !disc; r3.x.textContent = 'Discount (' + it.pct + '%)'; r3.y.textContent = '− ' + money(disc);
      tv.textContent = money(orig - disc);
      hint.textContent = it.offer && !win ? 'Start between ' + it.from + ' and ' + it.to + ' to get ' + it.pct + '% off.' : '';
    };
    form.addEventListener('input', calc);
    form.addEventListener('submit', e => {
      if (!LOGGED) { e.preventDefault(); location.href = 'login.php'; return; }
      form.querySelectorAll('input[name="activities[]"]').forEach(n => n.remove());
      const add = v => { const h = document.createElement('input'); h.type = 'hidden'; h.name = 'activities[]'; h.value = v; form.append(h); };
      it.acts.forEach(a => add(a.aid)); picked.forEach(add);
    });
    calc(); d.append(form);

    d.classList.remove('in'); void d.offsetWidth; d.classList.add('in');
    reveal(d);
  }

  /* ---------- start / filters ---------- */
  function init() {
    queue = []; order = items.map((_, i) => i);
    if (startId) { const k = items.findIndex(x => x.id === startId); if (k > 0) order = order.slice(k).concat(order.slice(0, k)); startId = 0; }
    stage.classList.toggle('none', !items.length);
    $('details').hidden = !items.length;
    track.style.transition = 'none'; track.style.transform = 'none';
    if (!items.length) {
      $('cLabel').textContent = ''; $('cTitle').replaceChildren(el('span', '', 'No'), el('span', '', 'match'));
      $('cDesc').textContent = 'Try another search or trip type.'; $('cFacts').replaceChildren(); track.replaceChildren(); return;
    }
    fillCopy(items[order[0]]); setBg(items[order[0]], true); renderTrack(order.slice(1)); updateControls();
  }
  function applyFilters() {
    const q = $('pkQ').value.trim().toLowerCase(), t = $('pkType').value, s = $('pkSort').value;
    const list = ALL.filter(p => (!t || p.type === t) && (!q || (p.name + ' ' + p.dest).toLowerCase().includes(q)));
    if (s === 'low') list.sort((a, b) => final(a) - final(b));
    else if (s === 'high') list.sort((a, b) => final(b) - final(a));
    else if (s === 'days') list.sort((a, b) => a.days - b.days);
    items = list; init();
    $('pkNote').textContent = list.length + (list.length === 1 ? ' package' : ' packages');
  }

  $('next').addEventListener('click', () => { pause(); go(1); });
  $('prev').addEventListener('click', () => { pause(); go(-1); });
  $('cLink').addEventListener('click', e => { e.preventDefault(); pause(); $('details').scrollIntoView({ behavior: reduce ? 'auto' : 'smooth' }); });
  $('bm').addEventListener('click', () => {
    if (!LOGGED) { location.href = 'login.php'; return; }   // saving needs an account
    const it = items[order[0]]; if (!it) return;
    saved = saved.includes(it.id) ? saved.filter(x => x !== it.id) : saved.concat(it.id);
    try { localStorage.setItem('tc_saved', JSON.stringify(saved)); } catch (e) {}
    setBm(it);
  });
  const panel = $('pkPanel'), sbtn = $('pkSearchBtn');
  function togglePanel(open) { panel.hidden = !open; sbtn.setAttribute('aria-expanded', open); if (open) $('pkQ').focus(); }
  sbtn.addEventListener('click', () => togglePanel(panel.hidden));
  ['input', 'change'].forEach(ev => panel.addEventListener(ev, () => { pause(); applyFilters(); }));
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && !panel.hidden) { togglePanel(false); return; }
    if (/INPUT|SELECT|TEXTAREA/.test(document.activeElement.tagName)) return;
    if (e.key === 'ArrowRight') { pause(); go(1); } else if (e.key === 'ArrowLeft') { pause(); go(-1); }
  });
  let tx = null;
  stage.addEventListener('touchstart', e => { tx = e.touches[0].clientX; }, { passive: true });
  stage.addEventListener('touchend', e => {
    if (tx === null) return; const dx = e.changedTouches[0].clientX - tx; tx = null;
    if (Math.abs(dx) > 55) { pause(); go(dx < 0 ? 1 : -1); }
  }, { passive: true });
  if (!reduce) setInterval(() => { if (!document.hidden && Date.now() > pauseUntil && window.scrollY < innerHeight * .5 && items.length > 1) go(1); }, 6500);

  init();
  if (POSTED.pkg) $('details').scrollIntoView({ behavior: 'auto' });
})();
</script>
<?php include 'includes/footer.php'; ?>