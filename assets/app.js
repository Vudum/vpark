// Live timers, QR codes and copy buttons.
(function () {
  const skew = Date.now() / 1000 - (window.SERVER_NOW || Date.now() / 1000);
  const pad = n => String(n).padStart(2, "0");
  const fmt = s => {
    s = Math.max(0, Math.floor(s));
    const d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60), x = s % 60;
    return `${d}d ${pad(h)}:${pad(m)}:${pad(x)}`;
  };
  const timers = [...document.querySelectorAll(".timer")];
  const tick = () => {
    const now = Date.now() / 1000 - skew;
    timers.forEach(el => {
      const start = +el.dataset.in, end = el.dataset.out ? +el.dataset.out : now;
      el.textContent = fmt(end - start);
    });
  };
  tick();
  setInterval(tick, 1000);

  document.querySelectorAll("[data-qr]").forEach(el => {
    try { new QRCode(el, { text: el.dataset.qr, width: 160, height: 160, correctLevel: QRCode.CorrectLevel.M }); }
    catch (e) { el.textContent = "QR unavailable"; }
  });

  document.querySelectorAll("[data-copy]").forEach(btn => {
    btn.addEventListener("click", async () => {
      try { await navigator.clipboard.writeText(btn.dataset.copy); btn.textContent = "Copied"; }
      catch (e) { window.prompt("Copy this link:", btn.dataset.copy); }
    });
  });
})();
