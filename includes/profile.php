<?php
// Customer details (NID + address) are asked once, saved in user_profiles, and remembered after that.
function get_profile(PDO $pdo, int $uid): array {
    $st = $pdo->prepare("SELECT phone, nid, address FROM user_profiles WHERE user_id = ?");
    $st->execute([$uid]);
    $r = $st->fetch() ?: [];
    return ['phone' => (string)($r['phone'] ?? ''), 'nid' => (string)($r['nid'] ?? ''), 'address' => (string)($r['address'] ?? '')];
}
function profile_complete(array $p): bool {
    return trim($p['nid']) !== '' && trim($p['address']) !== '';
}
// Validates only the fields that are still missing. Returns [data to save, error message].
function collect_info(array $prof): array {
    $info = []; $err = '';
    if (trim($prof['nid']) === '') {
        $nid = preg_replace('/[\s-]+/', '', $_POST['nid'] ?? '');
        if (!preg_match('/^(\d{10}|\d{13}|\d{17})$/', $nid)) $err = 'NID must be 10, 13 or 17 digits.';
        else $info['nid'] = $nid;
    }
    if (trim($prof['address']) === '') {
        $addr = trim($_POST['address'] ?? '');
        if (mb_strlen($addr) < 6) $err = $err ?: 'Please enter your full address.';
        else $info['address'] = mb_substr($addr, 0, 255);
    }
    $phone = preg_replace('/[\s-]+/', '', $_POST['phone'] ?? '');
    if (trim($prof['phone']) === '' && $phone !== '') {
        if (!preg_match('/^\+?\d{10,15}$/', $phone)) $err = $err ?: 'Please enter a valid phone number.';
        else $info['phone'] = $phone;
    }
    return [$info, $err];
}
function save_profile(PDO $pdo, int $uid, array $info): void {
    if (!$info) return;
    $pdo->prepare("INSERT IGNORE INTO user_profiles (user_id) VALUES (?)")->execute([$uid]);
    foreach (['nid', 'address', 'phone'] as $col) {
        if (isset($info[$col])) $pdo->prepare("UPDATE user_profiles SET $col = ? WHERE user_id = ?")->execute([$info[$col], $uid]);
    }
}
// Pop-up that sits inside the booking form, so the trip choices are posted together with it.
function info_modal(array $prof, string $err = ''): void { ?>
<link rel="stylesheet" href="assets/css/modal.css">
<div class="info-overlay" id="infoModal" role="dialog" aria-modal="true" aria-labelledby="infoTitle">
  <div class="info-card">
    <h2 id="infoTitle">One last step</h2>
    <p class="info-lead">We need a few details to confirm your trip. You only enter them once, we will remember them next time.</p>
    <?php if ($err): ?><p class="info-err" role="alert"><?= e($err) ?></p><?php endif; ?>
    <input type="hidden" name="info_sent" value="1">
    <?php if (trim($prof['nid']) === ''): ?>
      <label for="i-nid">NID number</label>
      <input id="i-nid" name="nid" type="text" inputmode="numeric" autocomplete="off" placeholder="10, 13 or 17 digits" value="<?= e($_POST['nid'] ?? '') ?>" required>
    <?php endif; ?>
    <?php if (trim($prof['address']) === ''): ?>
      <label for="i-addr">Address</label>
      <textarea id="i-addr" name="address" rows="3" autocomplete="street-address" placeholder="House, road, area, city" required><?= e($_POST['address'] ?? '') ?></textarea>
    <?php endif; ?>
    <?php if (trim($prof['phone']) === ''): ?>
      <label for="i-phone">Phone <span>(optional)</span></label>
      <input id="i-phone" name="phone" type="tel" autocomplete="tel" placeholder="01XXXXXXXXX" value="<?= e($_POST['phone'] ?? '') ?>">
    <?php endif; ?>
    <div class="info-actions">
      <button type="submit" name="confirm" value="1" class="info-go">Save details &amp; confirm trip</button>
      <button type="button" class="info-cancel" id="infoCancel">Cancel</button>
    </div>
  </div>
</div>
<script>
(function () {
  var m = document.getElementById('infoModal');
  function close() { if (m) { m.remove(); m = null; } }
  document.getElementById('infoCancel').addEventListener('click', close);
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') close(); });
  var f = m.querySelector('input:not([type=hidden]), textarea'); if (f) f.focus();
})();
</script>
<?php }
