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

  // Show the due date field only when Monthly is chosen.
  const plan = document.getElementById("plan"), dueField = document.getElementById("due-field");
  if (plan && dueField) {
    const sync = () => { dueField.hidden = plan.value !== "monthly"; };
    plan.addEventListener("change", sync);
    sync();
  }

  // Plan dropdowns on each vehicle save as soon as you pick.
  document.querySelectorAll("select[data-autosubmit]").forEach(s => s.addEventListener("change", () => s.form.submit()));
  // (form.submit() skips the submit event, so moving a vehicle to another tab starts at the top of that tab.)

  // After a check-in or a monthly action, the "send on WhatsApp" step opens as a pop-up over the page.
  const pop = document.querySelector("dialog[data-pop]");
  if (pop && typeof pop.showModal === "function") {
    pop.showModal();
    pop.addEventListener("click", e => { if (e.target === pop) pop.close(); });   // tap outside to close
    pop.querySelectorAll("[data-close]").forEach(a => a.addEventListener("click", () => setTimeout(() => pop.close(), 300)));
  } else if (pop) {
    pop.setAttribute("open", "");                                                 // very old browsers: show it in the page
  }

  // Remove one-time bits (new=, msg=, ended=, ...) from the address, so reloading does not show them again.
  const url = new URL(location.href);
  if (url.searchParams.has("msg")) url.searchParams.delete("id");
  ["new", "msg", "ended", "moved", "deleted"].forEach(k => url.searchParams.delete(k));
  if (url.href !== location.href) history.replaceState(null, "", url);

  // Short confirmations fade away by themselves.
  document.querySelectorAll(".toast").forEach(t => setTimeout(() => t.classList.add("gone"), 5000));

  // Stay at the same place in the list after pressing a button (the page reloads after each action).
  const KEY = "vpark-scroll";
  const tab = url.searchParams.get("tab") || "daily";
  const remember = () => sessionStorage.setItem(KEY, JSON.stringify({ y: scrollY, tab }));
  document.addEventListener("submit", e => { if (!e.target.closest(".add, dialog, .search")) remember(); });
  try {
    const saved = JSON.parse(sessionStorage.getItem(KEY) || "null");
    sessionStorage.removeItem(KEY);
    if (saved && saved.tab === tab) scrollTo(0, saved.y);
  } catch (e) {}

  document.querySelectorAll("[data-copy]").forEach(btn => {
    btn.addEventListener("click", async () => {
      try { await navigator.clipboard.writeText(btn.dataset.copy); btn.textContent = "Copied"; }
      catch (e) { window.prompt("Copy this link:", btn.dataset.copy); }
    });
  });
})();
