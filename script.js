// 3D tilt effect that follows the mouse over the form card
(function () {
  var el = document.getElementById('tilt');
  if (!el || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var wrap = el.parentElement;

  wrap.addEventListener('mousemove', function (e) {
    var r = wrap.getBoundingClientRect();
    var x = (e.clientX - r.left) / r.width - 0.5;
    var y = (e.clientY - r.top) / r.height - 0.5;
    el.style.transform = 'rotateY(' + (x * 10) + 'deg) rotateX(' + (-y * 10) + 'deg)';
  });
  wrap.addEventListener('mouseleave', function () {
    el.style.transform = 'rotateY(0) rotateX(0)';
  });
})();

// Mobile menu toggle
(function () {
  var header = document.getElementById('siteHeader');
  var burger = document.getElementById('burger');
  var menu = document.getElementById('menu');
  if (!header || !burger) return;

  function setOpen(open) {
    header.classList.toggle('open', open);
    burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    burger.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
  }
  burger.addEventListener('click', function () { setOpen(!header.classList.contains('open')); });
  menu.addEventListener('click', function (e) { if (e.target.tagName === 'A') setOpen(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
  window.addEventListener('resize', function () { if (window.innerWidth > 900) setOpen(false); });
})();

// Live validation + form completion progress
(function () {
  var form = document.querySelector('form.card[method="post"]');
  var bar = document.getElementById('fpBar');
  var label = document.getElementById('fpText');
  if (!form || !bar) return;

  var rules = {
    name: function (v) { return /^[\p{L} .'-]{3,60}$/u.test(v.trim()); },
    email: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()); },
    phone: function (v) {
      var d = v.replace(/\D/g, '');
      return /^[0-9+\-\s()]+$/.test(v) && d.length >= 10 && d.length <= 15;
    },
    department: function (v) { return v !== ''; }
  };

  function update() {
    var ok = 0, total = 0;
    Object.keys(rules).forEach(function (n) {
      var el = form.elements[n];
      if (!el) return;
      total++;
      var field = el.closest('.field');
      var good = rules[n](el.value);
      field.classList.toggle('valid', good);
      if (good) { ok++; field.classList.remove('invalid'); }
    });
    var pct = total ? Math.round((ok / total) * 100) : 0;
    bar.style.width = pct + '%';
    label.textContent = pct + '% complete';
  }
  form.addEventListener('input', update);
  form.addEventListener('change', update);
  update();
})();

// Print slip + copy Student ID
(function () {
  var print = document.getElementById('printBtn');
  if (print) print.addEventListener('click', function () { window.print(); });

  var copy = document.getElementById('copyId');
  if (!copy) return;
  copy.addEventListener('click', function () {
    var id = copy.getAttribute('data-id');
    function done() {
      copy.textContent = 'Copied ✓';
      setTimeout(function () { copy.textContent = 'Copy'; }, 1800);
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(id).then(done);
    } else {
      var t = document.createElement('textarea');
      t.value = id; document.body.appendChild(t); t.select();
      try { document.execCommand('copy'); } catch (e) {}
      document.body.removeChild(t); done();
    }
  });
})();