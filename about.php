<?php
$title = 'About Us | TourCraft';
include 'includes/header.php';

// name, initial, photo file (in assets/img/), role
$team = [
  ['Fahmida Naznin Lina', 'F', 'lina.jpg', 'Founder & Lead Developer'],
  ['Irin Sultana Urmi',   'I', 'urmi.jpg', 'Co-founder & Project Partner'],
];

// Optional real hero photo: put it at assets/img/about-hero.jpg
$heroPhoto = file_exists('assets/img/about-hero.jpg');
?>
<style>
@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600&display=swap');
.ab{--ab-bg:#0c1f24;--ab-bg2:#10292f;--ab-line:rgba(255,255,255,.12);--ab-text:#eef3f1;--ab-muted:#a9bcb9;--ab-accent:#2dd4bf;--ab-serif:'Playfair Display',Georgia,serif;color:var(--ab-text);line-height:1.7}
.ab *{box-sizing:border-box}
.ab h1,.ab h2,.ab h3{font-family:var(--ab-serif);font-weight:500;margin:0}
.ab-hero{position:relative;min-height:480px;display:flex;flex-direction:column;justify-content:center;padding:90px 6vw 140px;background:var(--ab-bg) center/cover no-repeat;overflow:hidden}
.ab-hero::after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(12,31,36,.8),rgba(12,31,36,.3) 60%,rgba(12,31,36,0)),linear-gradient(180deg,rgba(12,31,36,0) 70%,var(--ab-bg))}
.ab-hero svg{position:absolute;inset:0;width:100%;height:100%}
.ab-hero h1{position:relative;z-index:1;font-size:clamp(44px,8vw,80px);line-height:1.05}
.ab-hero p{position:relative;z-index:1;margin:18px 0 0;font-size:19px;color:var(--ab-muted)}
.ab section{padding:90px 6vw}
.ab-col{max-width:700px;margin:0 auto}
.ab h2{font-size:34px;line-height:1.2}
.ab h2::after{content:"";display:block;width:44px;height:2px;background:var(--ab-accent);margin-top:14px}
.ab-col p{margin:22px 0 0;color:var(--ab-muted);font-size:17.5px}
.ab-col h2.gap{margin-top:70px}
.ab-team{background:var(--ab-bg2);border-top:1px solid var(--ab-line);border-bottom:1px solid var(--ab-line);text-align:center}
.ab-team h2::after{margin:14px auto 0}
.ab-sub{color:var(--ab-muted);margin:16px 0 0}
.ab-cards{display:flex;gap:24px;justify-content:center;flex-wrap:wrap;margin-top:50px}
.ab-card{flex:1 1 280px;max-width:340px;padding:34px 24px;border:1px solid var(--ab-line);border-radius:10px;background:rgba(255,255,255,.03)}
.ab-avatar{width:76px;height:76px;border-radius:50%;margin:0 auto 18px;display:grid;place-items:center;font-family:var(--ab-serif);font-size:28px;color:var(--ab-accent);border:1px solid var(--ab-accent);background-size:cover;background-position:center}
.ab-card h3{font-size:21px}
.ab-card span{display:block;color:var(--ab-muted);font-size:15px;margin-top:4px}
.ab-cta{text-align:center}
.ab-cta h2::after{margin:14px auto 0}
.ab-cta p{color:var(--ab-muted);margin:16px 0 30px}
.ab-btn{display:inline-block;background:var(--ab-accent);color:#06201c;padding:14px 34px;border-radius:999px;font-weight:500;text-decoration:none;transition:filter .2s}
.ab-btn:hover{filter:brightness(1.1)}
.ab-btn:focus-visible{outline:2px solid var(--ab-text);outline-offset:3px}
@media(max-width:640px){.ab section{padding:64px 6vw}.ab-hero{padding:70px 6vw 110px}}
</style>

<main class="ab">
  <header class="ab-hero"<?= $heroPhoto ? ' style="background-image:url(\'assets/img/about-hero.jpg\')"' : '' ?>>
    <?php if (!$heroPhoto): ?>
    <svg viewBox="0 0 1200 600" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
      <defs>
        <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#17475a"/><stop offset=".55" stop-color="#3f8a8a"/><stop offset="1" stop-color="#f2c58b"/></linearGradient>
        <radialGradient id="sun"><stop offset="0" stop-color="#fff3d6"/><stop offset=".35" stop-color="#ffd9a0" stop-opacity=".8"/><stop offset="1" stop-color="#ffd9a0" stop-opacity="0"/></radialGradient>
        <linearGradient id="mist" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d9efe8" stop-opacity="0"/><stop offset="1" stop-color="#d9efe8" stop-opacity=".45"/></linearGradient>
      </defs>
      <rect width="1200" height="600" fill="url(#sky)"/>
      <circle cx="860" cy="330" r="230" fill="url(#sun)"/>
      <circle cx="860" cy="330" r="46" fill="#fff3d6"/>
      <path d="M0 360 C120 300 220 330 330 310 C450 290 520 250 640 290 C760 330 840 300 960 270 C1060 245 1130 280 1200 300 L1200 600 L0 600Z" fill="#3a7a78" opacity=".75"/>
      <rect y="300" width="1200" height="120" fill="url(#mist)"/>
      <path d="M0 420 C140 350 260 380 380 360 C520 335 600 300 740 340 C880 380 1000 330 1200 360 L1200 600 L0 600Z" fill="#24665f"/>
      <path d="M0 480 C180 420 320 450 480 430 C660 410 820 440 1000 410 C1100 395 1160 410 1200 420 L1200 600 L0 600Z" fill="#1a5148"/>
      <g fill="none" stroke="#2f7a64" stroke-width="3" opacity=".7">
        <path d="M0 500 C200 450 340 475 500 455 C680 435 840 462 1200 430"/>
        <path d="M0 520 C200 470 340 495 500 475 C680 455 840 482 1200 450"/>
        <path d="M0 540 C200 490 340 515 500 495 C680 475 840 502 1200 470"/>
      </g>
      <g fill="#123c36"><path d="M170 470 l14 -52 l14 52z"/><path d="M200 478 l12 -44 l12 44z"/><path d="M1010 440 l12 -46 l12 46z"/></g>
      <path d="M0 570 C300 520 700 580 1200 530 L1200 600 L0 600Z" fill="#0f2f2c"/>
    </svg>
    <?php endif; ?>
    <h1>About TourCraft</h1>
    <p>Travel made simpler. Journeys made better.</p>
  </header>

  <section>
    <div class="ab-col">
      <h2>What we do</h2>
      <p>TourCraft is a travel planning website. Tell us your destination, budget and days, and we build a day-by-day plan with hotels and activities you can change before you confirm.</p>

      <h2 class="gap" id="mission">Our Mission</h2>
      <p>We are two students, and TourCraft is our project. We wanted trip planning in Bangladesh to feel simple: one place to generate a plan, compare packages and keep your trips.</p>
    </div>
  </section>

  <section class="ab-team" id="team">
    <h2>The team</h2>
    <p class="ab-sub">The two people behind TourCraft.</p>
    <div class="ab-cards">
      <?php foreach ($team as [$name, $initial, $img, $role]):
        $has = file_exists("assets/img/$img"); ?>
        <article class="ab-card">
          <div class="ab-avatar"<?= $has ? " style=\"background-image:url('assets/img/$img')\"" : '' ?>>
            <?php if (!$has) echo $initial; ?>
          </div>
          <h3><?= htmlspecialchars($name) ?></h3>
          <span><?= htmlspecialchars($role) ?></span>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="ab-cta">
    <h2>Ready to go?</h2>
    <p>Pick a destination and we will plan the rest.</p>
    <a class="ab-btn" href="index.php">Plan your trip</a>
  </section>
</main>
</body>
</html>