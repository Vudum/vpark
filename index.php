<?php
// Public home page. The owner dashboard is dashboard.php.
require __DIR__ . '/app.php';

// Edit these for the real business.
$site = [
    'phone'     => '+91 99161 31447',
    'address'   => '13/6/600/A, 3rd Rd, Mallaiah Gunta Katta, Tata Nagar, Akkarampalle, Tirupati, Andhra Pradesh 517501',
    'lat'       => '13.632042',
    'lng'       => '79.423953',
];
$tel  = preg_replace('/[^\d+]/', '', $site['phone']);
$wa   = 'https://wa.me/' . ltrim($tel, '+');
$dir  = 'https://www.google.com/maps/dir/?api=1&destination=' . $site['lat'] . ',' . $site['lng'];
$map  = 'https://maps.google.com/maps?q=' . $site['lat'] . ',' . $site['lng'] . '&z=16&output=embed';
$name = $config['lot_name'];
$css  = 'assets/home.css?v=' . filemtime(__DIR__ . '/assets/home.css');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= h($name) ?> · Daily and monthly parking in Tirupati</title>
<meta name="description" content="Safe car and bike (two-wheeler and four-wheeler) parking in the heart of Tirupati. Daily and monthly, open 24 hours, CCTV, car wash.">
<meta name="theme-color" content="#fff8ee">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;700&display=swap">
<link rel="stylesheet" href="<?= h($css) ?>">
</head>
<body>

<header class="nav">
  <a class="logo" href="#top"><span class="sign">P</span><span><?= h($name) ?></span></a>
  <nav>
    <a href="#plans">Plans</a>
    <a href="#how">How it works</a>
    <a href="#about">About</a>
    <a href="#visit">Visit us</a>
  </nav>
  <a class="nav-call" href="tel:<?= h($tel) ?>" aria-label="Call <?= h($site['phone']) ?>"><svg viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg><span>Call</span></a>
  <a class="owner" href="<?= is_owner() ? 'dashboard.php' : 'login.php' ?>"><?= is_owner() ? 'Dashboard' : 'Owner login' ?></a>
</header>

<section class="hero" id="top">
  <svg class="hills" viewBox="0 0 1440 400" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
    <path fill="#cfe6d4" d="M0,400 L0,190 Q120,130 240,160 Q360,100 480,140 Q600,80 720,110 Q840,70 960,130 Q1080,90 1200,140 Q1320,110 1440,160 L1440,400 Z"/>
    <path fill="#a9d4b5" d="M0,400 L0,250 Q90,190 180,220 Q280,160 380,210 Q480,170 560,215 Q660,160 760,200 Q860,155 960,210 Q1060,170 1160,215 Q1270,175 1360,220 L1440,210 L1440,400 Z"/>
    <path fill="#7fbf94" d="M0,400 L0,300 Q55,250 110,250 Q170,250 205,290 Q250,215 300,215 Q360,215 400,285 Q450,240 500,240 Q560,240 610,280 Q670,190 720,190 Q790,190 825,275 Q880,230 930,230 Q990,230 1030,270 Q1080,205 1130,205 Q1190,205 1230,280 Q1280,245 1330,245 Q1390,245 1440,290 L1440,400 Z"/>
  </svg>

  <div class="hero-inner">
    <div class="hero-copy" id="plans">
      <p class="live reveal"><span class="dot"></span> Open 24 hours · Heart of Tirupati</p>
      <h1 class="reveal">2 and 4 wheeler parking, <em>daily and monthly.</em></h1>
      <p class="lead reveal">Open-air, gated and CCTV-watched parking for bikes and cars in the heart of Tirupati. Open 24 hours, with a car wash on site.</p>
      <ul class="highlights reveal">
        <li><span class="hi shield"><svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg></span>Gated and secure</li>
        <li><span class="hi cam"><svg viewBox="0 0 24 24"><path d="M3 7h11l3 3v4l-3 3H3z"/><path d="M17 11l4-2v6l-4-2"/><circle cx="8" cy="12" r="2"/></svg></span>CCTV cameras</li>
        <li><span class="hi drop"><svg viewBox="0 0 24 24"><path d="M12 3s-6 6.5-6 11a6 6 0 0 0 12 0c0-4.5-6-11-6-11z"/></svg></span>Car wash</li>
        <li><span class="hi wa"><svg viewBox="0 0 24 24"><path d="M4 20l1.3-4A8 8 0 1 1 8 18.7z"/><path d="M9 10.5c.5 1.6 2 3.1 3.5 3.5l1.2-1.1 1.8.8"/></svg></span>WhatsApp ticket</li>
      </ul>
      <p class="soon reveal">Prices coming soon</p>
      <div class="cta reveal">
        <a class="btn gold" href="<?= h($dir) ?>" target="_blank" rel="noopener">Get directions</a>
        <a class="btn ghost" href="tel:<?= h($tel) ?>">Call <?= h($site['phone']) ?></a>
      </div>
    </div>
    <figure class="hero-photo reveal">
      <img src="assets/img/tirupati-gopuram-road.jpg" alt="Temple gopurams below the Tirumala hills in Tirupati" width="720" height="1056">
      <div class="float f1"><span class="sign">P</span><span><b>Safe and secure</b><small>Cars · Bikes · 24 hours</small></span></div>
      <div class="float f2"><small>Parking time</small><b data-demo-clock>01:12:34</b></div>
    </figure>
  </div>
</section>

<main>
  <section class="section" id="how">
    <p class="kicker reveal">How it works</p>
    <h2 class="reveal">No paper slips. Your ticket lives on your phone.</h2>
    <div class="steps">
      <div class="step reveal"><b>01</b><h3>Check in</h3><p>We send your ticket on WhatsApp in seconds.</p></div>
      <div class="step reveal"><b>02</b><h3>Track live</h3><p>Open the link to watch your parking time.</p></div>
      <div class="step reveal"><b>03</b><h3>Show the QR</h3><p>Scan at pickup and drive away. Done.</p></div>
    </div>
  </section>

  <section class="section about" id="about">
    <div class="about-copy">
      <p class="kicker reveal">About us</p>
      <h2 class="reveal">A calm place to leave your vehicle in the city of the Seven Hills.</h2>
      <p class="body reveal">We are a family-run parking and car wash in Tata Nagar, Akkarampalle, right in the city. Pilgrims, families and locals park with us because it is safe, watched by CCTV round the clock, the open-air lot is secured with a gate, and every vehicle gets a digital ticket.</p>
      <div class="chips reveal">
        <span>2 and 4 wheelers</span><span>Daily and monthly</span><span>CCTV · 24 hours</span><span>Open-air, gated</span><span>Car wash</span>
      </div>
    </div>
    <figure class="about-photo reveal">
      <img src="assets/img/tirupati-hills-golden.jpg" alt="Tirumala hills in golden light above temple gopurams" width="512" height="640" loading="lazy">
      <a class="mini-ticket" href="<?= h($wa) ?>" target="_blank" rel="noopener" aria-label="Sample parking ticket. Scan or tap to chat with us on WhatsApp">
        <span class="mt-top">
          <span class="mt-sign">P</span>
          <span class="mt-lbl">Parking time</span>
          <b class="mt-clock" data-demo-clock data-days>0d 01:12:34</b>
          <span class="mt-units"><span>DAYS</span><span>HRS : MIN : SEC</span></span>
          <span class="mt-pill"><span class="dot"></span>Checked in</span>
        </span>
        <span class="mt-tear"></span>
        <span class="qr-box" data-qr="<?= h($wa) ?>"></span>
        <span class="mt-row"><span>Vehicle</span><span class="mt-plate">AP 03 AB 1234</span></span>
        <span class="mt-row"><span>Parked at</span><b data-parked>Today</b></span>
        <span class="mt-foot">Ravi · 4-wheeler</span>
      </a>
      <figcaption>Photo: Avinash Mukkamala</figcaption>
    </figure>
  </section>

  <section class="section" id="visit">
    <div class="visit reveal">
      <div class="visit-copy">
        <p class="kicker">Visit us</p>
        <h2>Close to everything.</h2>
        <p class="addr"><?= h($site['address']) ?></p>
        <a class="big-phone" href="tel:<?= h($tel) ?>"><?= h($site['phone']) ?></a>
        <div class="cta">
          <a class="btn white" href="tel:<?= h($tel) ?>">Call now</a>
          <a class="btn line" href="<?= h($wa) ?>" target="_blank" rel="noopener">WhatsApp</a>
          <a class="btn line" href="<?= h($dir) ?>" target="_blank" rel="noopener">Directions</a>
        </div>
      </div>
      <div class="map">
        <iframe src="<?= h($map) ?>" title="Map to <?= h($name) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
      </div>
    </div>
  </section>
</main>

<footer class="foot">
  <span>© <?= date('Y') ?> <?= h($name) ?> · Tirupati</span>
  <a href="<?= is_owner() ? 'dashboard.php' : 'login.php' ?>">Owner <?= is_owner() ? 'dashboard' : 'login' ?></a>
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
// WhatsApp QR code on the About photo.
document.querySelectorAll("[data-qr]").forEach(el => {
  try { new QRCode(el, { text: el.dataset.qr, width: 180, height: 180, colorDark: "#000", correctLevel: QRCode.CorrectLevel.M }); }
  catch (e) { el.closest(".mini-ticket").hidden = true; }
});
// Fade sections in as they scroll into view.
(() => {
  const els = document.querySelectorAll(".reveal");
  if (!("IntersectionObserver" in window) || matchMedia("(prefers-reduced-motion: reduce)").matches) {
    els.forEach(e => e.classList.add("in")); return;
  }
  const io = new IntersectionObserver(es => es.forEach(e => {
    if (e.isIntersecting) { e.target.classList.add("in"); io.unobserve(e.target); }
  }), { threshold: .12 });
  els.forEach(e => io.observe(e));
})();
// The sample tickets tick like the real one.
(() => {
  const els = document.querySelectorAll("[data-demo-clock]"); if (!els.length) return;
  const start = Date.now() - (1 * 3600 + 12 * 60 + 34) * 1000, p = n => String(n).padStart(2, "0");
  const d = new Date(start), M = ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"], h = d.getHours() % 12 || 12;
  document.querySelectorAll("[data-parked]").forEach(el => el.textContent =
    p(d.getDate()) + " " + M[d.getMonth()] + " " + d.getFullYear() + ", " + p(h) + ":" + p(d.getMinutes()) + (d.getHours() < 12 ? " AM" : " PM"));
  const tick = () => {
    const s = Math.floor((Date.now() - start) / 1000), ms = p(Math.floor(s / 60) % 60) + ":" + p(s % 60);
    els.forEach(el => el.textContent = "days" in el.dataset
      ? Math.floor(s / 86400) + "d " + p(Math.floor(s / 3600) % 24) + ":" + ms
      : p(Math.floor(s / 3600)) + ":" + ms);
  };
  tick(); setInterval(tick, 1000);
})();
// Light up the menu link for the section on screen.
(() => {
  const links = [...document.querySelectorAll(".nav nav a")];
  const secs = links.map(a => document.querySelector(a.getAttribute("href"))).filter(Boolean);
  const f = () => { let cur = secs[0];
    secs.forEach(sec => { if (sec.getBoundingClientRect().top < innerHeight * .4) cur = sec; });
    links.forEach(a => a.classList.toggle("on", a.getAttribute("href") === "#" + cur.id)); };
  addEventListener("scroll", f, { passive: true }); f();
})();
// Solid nav once you scroll past the top.
(() => { const n = document.querySelector(".nav"), f = () => n.classList.toggle("solid", scrollY > 40);
  addEventListener("scroll", f, { passive: true }); f(); })();
</script>
</body>
</html>
