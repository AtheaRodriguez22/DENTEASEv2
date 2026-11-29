// admin/assets/admin.js
(function () {
  var root = document.documentElement;

  // Light / dark toggle, remembered for one year in the "theme" cookie.
  var toggle = document.getElementById('themeToggle');
  if (toggle) {
    toggle.addEventListener('click', function () {
      var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      document.cookie = 'theme=' + next + '; path=/; max-age=31536000; SameSite=Lax';
    });
  }

  // Mobile sidebar.
  var menuBtn = document.getElementById('menuBtn');
  var scrim = document.getElementById('scrim');
  function setMenu(open) { document.body.classList.toggle('menu-open', open); }
  if (menuBtn) menuBtn.addEventListener('click', function () { setMenu(!document.body.classList.contains('menu-open')); });
  if (scrim) scrim.addEventListener('click', function () { setMenu(false); });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') setMenu(false); });

  // Sidebar dropdowns: remember which groups the admin opened.
  var KEY = 'deNavOpen', saved = [];
  try { saved = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) {}
  document.querySelectorAll('details.nav-drop').forEach(function (d) {
    if (saved.indexOf(d.dataset.group) > -1) d.open = true;
    d.addEventListener('toggle', function () {
      var open = [];
      document.querySelectorAll('details.nav-drop[open]').forEach(function (x) { open.push(x.dataset.group); });
      try { localStorage.setItem(KEY, JSON.stringify(open)); } catch (e) {}
    });
  });

  // Confirmation before risky actions:  <form data-confirm="Delete this record?">
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });
})();
