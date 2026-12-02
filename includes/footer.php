<style>
/* TourCraft footer (self-contained, does not depend on other stylesheets) */
.tcf{position:relative;z-index:3;margin-top:auto;background:#031820;color:#9cc4c4;font-family:var(--body,'DM Sans','Segoe UI',sans-serif);font-size:15px;line-height:1.6;text-align:left;width:100%}
.tcf *{box-sizing:border-box}
.tcf::before{content:"";display:block;height:2px;background:linear-gradient(90deg,transparent,#18b5a6,#f2c879,transparent)}
.tcf svg{max-width:44px;max-height:44px}
.tcf-wrap{max-width:1200px;margin:0 auto;padding:56px 28px 0}

/* ===== GRID: 4 columns ===== */
.tcf-grid{display:grid !important;grid-template-columns:1.4fr 1fr 1fr 1.2fr !important;gap:40px;align-items:start !important;padding-bottom:44px}
.tcf-grid > *{min-width:0}

/* ===== BRAND COLUMN ===== */
.tcf-brand{display:block !important}
.tcf-logo{display:inline-flex;align-items:center;gap:12px;color:#eaf6f4;font:800 24px/1 var(--head,'Bricolage Grotesque','Segoe UI',sans-serif);text-decoration:none}
.tcf-logo svg{width:38px;height:38px;color:#18b5a6;flex:none}
.tcf-tag{margin:18px 0 8px;color:#f2c879;font:700 16px var(--head,'Bricolage Grotesque','Segoe UI',sans-serif)}
.tcf-desc{margin:0;max-width:330px;font-size:14.5px;line-height:1.75}
.tcf-social{display:flex;align-items:center;gap:14px;margin-top:20px}
.tcf-social a{display:inline-flex;color:#9cc4c4;transition:color .2s,transform .2s}
.tcf-social a:hover{color:#18b5a6;transform:translateY(-2px)}
.tcf-social svg{width:20px;height:20px}

/* ===== LINK COLUMNS: heading on top, links stacked vertically ===== */
.tcf-col{display:flex !important;flex-direction:column !important;align-items:flex-start !important;justify-content:flex-start !important;gap:0 !important;padding:0 !important;margin:0 !important;border:0 !important;background:none !important;min-width:0}
.tcf-col h3{display:block !important;margin:0 0 14px !important;color:#eaf6f4;font:700 19px var(--head,'Bricolage Grotesque','Segoe UI',sans-serif)}
.tcf-col h3.tcf-sub{margin-top:26px !important}
.tcf-col a,.tcf-col p{display:block !important;width:fit-content;max-width:100%;margin:0 0 11px !important;padding:0 !important;border:0 !important;color:#9cc4c4;font-size:14.5px;line-height:1.6;text-decoration:none;transition:color .2s}
.tcf-col a:hover{color:#f2c879}
.tcf-col a.tcf-ci,.tcf-col p.tcf-ci{display:flex !important;align-items:flex-start;gap:10px}
.tcf-ci svg{width:16px;height:16px;flex:none;margin-top:4px;color:#18b5a6}

/* ===== BOTTOM BAR ===== */
.tcf-bar{display:flex;justify-content:space-between;align-items:center;gap:10px 30px;flex-wrap:wrap;padding:22px 0 26px;border-top:1px solid rgba(234,246,244,.12);font-size:14px;color:#8fb8b8}
.tcf-bar b{color:#18b5a6;font-weight:500}

/* ===== RESPONSIVE ===== */
@media (max-width:980px){.tcf-grid{grid-template-columns:1fr 1fr !important}}
@media (max-width:560px){.tcf-grid{grid-template-columns:1fr !important;gap:30px}.tcf-wrap{padding:44px 20px 0}.tcf-bar{flex-direction:column;align-items:flex-start}}
</style>
<footer class="tcf">
  <div class="tcf-wrap">
    <div class="tcf-grid">

      <div class="tcf-brand">
        <a class="tcf-logo" href="index.php" aria-label="TourCraft home">
          <svg width="38" height="38" viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="22" fill="none" stroke="currentColor" stroke-width="2.5"/><path d="M9 31 L19 16 L25 25 L29 19 L39 31 Z" fill="currentColor"/><path d="M8 37 q4 -4 8 0 t8 0 t8 0 t8 0" fill="none" stroke="#f2c879" stroke-width="2.5" stroke-linecap="round"/></svg>
          <span>TourCraft</span>
        </a>
        <p class="tcf-tag">Your Smart Way to Travel</p>
        <p class="tcf-desc">Discover beautiful destinations, plan unforgettable trips, and make every journey memorable with TourCraft.</p>
        <div class="tcf-social">
          <a href="#" aria-label="Instagram"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8" fill="currentColor"/></svg></a>
          <a href="#" aria-label="Facebook"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg></a>
          <a href="#" aria-label="YouTube"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="M10 9.5l5 2.5-5 2.5z" fill="currentColor"/></svg></a>
        </div>
      </div>

      <div class="tcf-col" role="navigation" aria-label="Explore">
        <h3>Explore</h3>
        <a href="packages.php">Destinations</a>
        <a href="packages.php">Travel Packages</a>
        <a href="plan.php">Generate Plan</a>
        <a href="my_trips.php">My Trips</a>
      </div>

      <div class="tcf-col" role="navigation" aria-label="About us">
        <h3>About Us</h3>
        <a href="about.php">Who We Are</a>
        <a href="about.php#mission">Our Mission</a>
        <a href="about.php#team">Our Team</a>
      </div>

      <div class="tcf-col">
        <h3>Contact Us</h3>
        <a class="tcf-ci" href="mailto:hello@tourcraft.com"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>hello@tourcraft.com</a>
        <p class="tcf-ci"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>Dhaka, Bangladesh</p>
        <h3 class="tcf-sub">Quick Links</h3>
        <a href="index.php">Home</a>
        <a href="profile.php">My Profile</a>
      </div>

    </div>

    <div class="tcf-bar">
      <span>&copy; <?= date('Y') ?> TourCraft. All rights reserved.</span>
      <span>Crafted with passion by <b>Fahmida Naznin Lina &amp; Irin Sultana Urmi</b></span>
    </div>
  </div>
</footer>
</body>
</html>