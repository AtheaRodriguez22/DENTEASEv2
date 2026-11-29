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

  // Confirmation before risky actions:  <form data-confirm="Delete this record?">
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });
})();
