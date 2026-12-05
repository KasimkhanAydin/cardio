/* КардиоКП — небольшой JavaScript без сборки.
   Тема, избранное (в браузере), фильтры на телефоне, оглавление протокола, калькуляторы. */
(function () {
  'use strict';

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  function store(key, value) {
    try {
      if (value === undefined) return localStorage.getItem(key);
      if (value === null) localStorage.removeItem(key); else localStorage.setItem(key, value);
    } catch (e) { return null; }
  }

  /* ---------- Всплывающее сообщение ---------- */
  var toastTimer;
  function toast(text) {
    var el = $('.toast');
    if (!el) {
      el = document.createElement('div');
      el.className = 'toast';
      el.setAttribute('role', 'status');
      document.body.appendChild(el);
    }
    el.textContent = text;
    el.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.hidden = true; }, 3200);
  }
  $$('[data-soon]').forEach(function (b) {
    b.addEventListener('click', function (e) { e.preventDefault(); toast(b.getAttribute('data-soon')); });
  });

  /* ---------- Тема: light | dark | system ---------- */
  function applyTheme(value) {
    if (value === 'light' || value === 'dark') {
      document.documentElement.dataset.theme = value;
      store('theme', value);
    } else {
      delete document.documentElement.dataset.theme;
      store('theme', null);
      value = 'system';
    }
    $$('[data-theme-value]').forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-theme-value') === value ? 'true' : 'false');
    });
  }
  applyTheme(store('theme') || 'system');
  $$('[data-theme-value]').forEach(function (b) {
    b.addEventListener('click', function () { applyTheme(b.getAttribute('data-theme-value')); });
  });

  /* ---------- «/» — фокус в поиск ---------- */
  document.addEventListener('keydown', function (e) {
    if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
    var tag = (e.target.tagName || '').toLowerCase();
    if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable) return;
    var input = $('#q') || $('#hq');
    if (input && input.offsetParent !== null) { e.preventDefault(); input.focus(); input.select(); }
  });

  /* ---------- Подсказки под строкой поиска ---------- */
  $$('input[data-suggest]').forEach(function (input) {
    var form = input.form;
    if (!form || !window.CARDIO_SUGGEST_URL) return;
    var list = document.createElement('ul');
    list.className = 'suggest';
    list.id = 'suggest-' + input.id;
    list.setAttribute('role', 'listbox');
    list.hidden = true;
    form.appendChild(list);
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);
    input.setAttribute('aria-expanded', 'false');

    var timer, seq = 0, active = -1;
    function close() { list.hidden = true; active = -1; input.setAttribute('aria-expanded', 'false'); }
    function links() { return $$('a', list); }
    function mark(i) {
      var all = links();
      all.forEach(function (a, j) { a.setAttribute('aria-selected', j === i ? 'true' : 'false'); });
      active = i;
    }
    function render(items, q) {
      list.innerHTML = '';
      if (!items.length) { close(); return; }
      items.forEach(function (it) {
        var li = document.createElement('li');
        var a = document.createElement('a');
        a.href = it.url;
        a.setAttribute('role', 'option');
        a.textContent = it.title;
        var meta = document.createElement('span');
        meta.textContent = it.meta;
        a.appendChild(meta);
        li.appendChild(a);
        list.appendChild(li);
      });
      var li = document.createElement('li');
      var all = document.createElement('a');
      all.className = 'all';
      all.href = form.action + '?q=' + encodeURIComponent(q);
      all.setAttribute('role', 'option');
      all.textContent = 'Все результаты по запросу «' + q + '»';
      li.appendChild(all);
      list.appendChild(li);
      list.hidden = false;
      active = -1;
      input.setAttribute('aria-expanded', 'true');
    }
    input.addEventListener('input', function () {
      clearTimeout(timer);
      var q = input.value.trim();
      if (q.length < 2) { close(); return; }
      timer = setTimeout(function () {
        var my = ++seq;
        fetch(window.CARDIO_SUGGEST_URL + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })
          .then(function (r) { return r.ok ? r.json() : { items: [] }; })
          .then(function (data) { if (my === seq) render(data.items || [], q); })
          .catch(function () { close(); });
      }, 180);
    });
    input.addEventListener('keydown', function (e) {
      var all = links();
      if (list.hidden || !all.length) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); mark((active + 1) % all.length); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); mark((active - 1 + all.length) % all.length); }
      else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); window.location.href = all[active].href; }
      else if (e.key === 'Escape') { close(); }
    });
    document.addEventListener('click', function (e) { if (!form.contains(e.target)) close(); });
  });

  /* ---------- Избранное (localStorage, без входа) ---------- */
  function favList() {
    try { var v = JSON.parse(store('favorites') || '[]'); return Array.isArray(v) ? v : []; } catch (e) { return []; }
  }
  function favSave(list) { store('favorites', JSON.stringify(list)); }
  function favSync() {
    var list = favList();
    $$('[data-fav]').forEach(function (b) {
      var on = list.indexOf(b.getAttribute('data-fav')) !== -1;
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
      var label = b.querySelector('[data-fav-label]');
      if (label) label.textContent = on ? 'В избранном' : 'В избранное';
      if (!label) b.setAttribute('aria-label', on ? 'Убрать из избранного' : 'В избранное');
    });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-fav]');
    if (!b) return;
    e.preventDefault();
    var slug = b.getAttribute('data-fav');
    var list = favList();
    var i = list.indexOf(slug);
    if (i === -1) { list.unshift(slug); toast('Добавлено в избранное'); } else { list.splice(i, 1); toast('Убрано из избранного'); }
    favSave(list);
    favSync();
    if (b.hasAttribute('data-fav-remove')) loadFavorites();
  });
  favSync();

  function loadFavorites() {
    var box = $('[data-fav-list]');
    if (!box) return;
    var list = favList();
    var empty = $('[data-fav-empty]');
    var count = $('[data-fav-count]');
    if (count) count.textContent = String(list.length);
    if (!list.length) {
      box.innerHTML = '';
      if (empty) empty.hidden = false;
      return;
    }
    if (empty) empty.hidden = true;
    fetch(box.getAttribute('data-fav-list') + '?slugs=' + encodeURIComponent(list.join(',')), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.text(); })
      .then(function (html) { box.innerHTML = html; favSync(); })
      .catch(function () { box.innerHTML = '<p class="muted">Не удалось загрузить избранное. Обновите страницу.</p>'; });
  }
  loadFavorites();

  /* ---------- Фильтры поиска ---------- */
  var filters = $('#filters');
  var backdrop = $('.sheet-backdrop');
  function sheet(open) {
    if (!filters) return;
    filters.classList.toggle('is-open', open);
    if (backdrop) backdrop.classList.toggle('is-open', open);
    document.body.style.overflow = open ? 'hidden' : '';
    if (open) { var f = filters.querySelector('input, button'); if (f) f.focus(); }
  }
  $$('[data-sheet-open]').forEach(function (b) { b.addEventListener('click', function () { sheet(true); }); });
  $$('[data-sheet-close]').forEach(function (b) { b.addEventListener('click', function () { sheet(false); }); });
  if (backdrop) backdrop.addEventListener('click', function () { sheet(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && filters && filters.classList.contains('is-open')) sheet(false); });

  // Переключатель «Только действующие» — кнопка role=switch со скрытым полем формы.
  $$('[data-switch-for]').forEach(function (b) {
    b.addEventListener('click', function () {
      var input = document.getElementById(b.getAttribute('data-switch-for'));
      var on = b.getAttribute('aria-checked') !== 'true';
      b.setAttribute('aria-checked', on ? 'true' : 'false');
      if (input) { input.disabled = !on; input.dispatchEvent(new Event('change', { bubbles: true })); }
    });
  });

  // На компьютере фильтры применяются сразу, на телефоне — кнопкой «Показать».
  $$('form[data-autosubmit]').forEach(function (form) {
    form.addEventListener('change', function () {
      if (window.matchMedia('(min-width: 960px)').matches) form.submit();
    });
  });
  $$('select[data-autosubmit]').forEach(function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
  });

  /* ---------- Оглавление протокола ---------- */
  var tocLinks = $$('.toc ol a');
  var tocSelect = $('[data-toc-select]');
  if (tocSelect) {
    tocSelect.addEventListener('change', function () {
      var target = document.getElementById(tocSelect.value);
      if (target) { target.scrollIntoView({ behavior: 'smooth', block: 'start' }); history.replaceState(null, '', '#' + tocSelect.value); }
    });
  }
  var sections = $$('.art section[id]');
  if (sections.length && 'IntersectionObserver' in window) {
    var current = null;
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) current = en.target.id; });
      if (!current) return;
      tocLinks.forEach(function (a) {
        var on = a.getAttribute('href') === '#' + current;
        a.classList.toggle('is-current', on);
        if (on) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current');
      });
      if (tocSelect) tocSelect.value = current;
    }, { rootMargin: '-10% 0px -70% 0px' });
    sections.forEach(function (s) { io.observe(s); });
  }

  /* ---------- Калькуляторы ---------- */
  function plural(n, one, few, many) {
    var m10 = n % 10, m100 = n % 100;
    if (m10 === 1 && m100 !== 11) return one;
    if (m10 >= 2 && m10 <= 4 && (m100 < 12 || m100 > 14)) return few;
    return many;
  }
  var RISK_CLASS = { low: 'badge-ok', mid: 'badge-old', high: 'badge-hi' };

  function setupCalc(root) {
    var kind = root.getAttribute('data-calc');
    var state = {};

    $$('[data-seg]', root).forEach(function (group) {
      var name = group.getAttribute('data-seg');
      var pressed = group.querySelector('[aria-pressed="true"]');
      state[name] = pressed ? pressed.getAttribute('data-value') : null;
      $$('button', group).forEach(function (b) {
        b.addEventListener('click', function () {
          $$('button', group).forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
          state[name] = b.getAttribute('data-value');
          render();
        });
      });
    });
    $$('[data-factor]', root).forEach(function (b) {
      b.addEventListener('click', function () {
        b.setAttribute('aria-checked', b.getAttribute('aria-checked') === 'true' ? 'false' : 'true');
        render();
      });
    });
    $$('input', root).forEach(function (i) { i.addEventListener('input', render); });

    function factorsSum() {
      return $$('[data-factor]', root).reduce(function (sum, b) {
        return sum + (b.getAttribute('aria-checked') === 'true' ? Number(b.getAttribute('data-points')) : 0);
      }, 0);
    }
    function segPoints(name) {
      var b = root.querySelector('[data-seg="' + name + '"] [aria-pressed="true"]');
      return b ? Number(b.getAttribute('data-points') || 0) : 0;
    }

    var out = {
      score: $('[data-out="score"]', root),
      unit: $('[data-out="unit"]', root),
      risk: $('[data-out="risk"]', root),
      advice: $('[data-out="advice"]', root),
      note: $('[data-out="note"]', root),
      error: $('[data-out="error"]', root)
    };
    var lastText = '';

    function show(score, unit, riskLevel, riskText, advice, note) {
      out.score.textContent = score;
      if (out.unit) out.unit.textContent = unit;
      out.risk.className = 'badge badge-lg dot ' + (RISK_CLASS[riskLevel] || 'badge-off');
      out.risk.textContent = riskText;
      out.risk.hidden = !riskText;
      out.advice.textContent = advice;
      if (out.note) out.note.textContent = note || '';
      lastText = root.getAttribute('data-name') + ': ' + score + ' ' + unit + (riskText ? ' — ' + riskText.toLowerCase() : '') + '. ' + advice;
    }

    function render() {
      if (out.error) out.error.textContent = '';

      if (kind === 'cha2ds2-vasc') {
        var female = state.sex === 'f';
        var score = factorsSum() + segPoints('age') + (female ? 1 : 0);
        var base = score - (female ? 1 : 0); // женский пол — модификатор риска
        var unit = plural(score, 'балл', 'балла', 'баллов') + ' из 9';
        if (base <= 0) {
          show(score, unit, 'low', 'Низкий риск', 'Антикоагулянты, как правило, не показаны.',
            female ? 'Женский пол учитывается как модификатор риска: без других факторов 1 балл соответствует низкому риску.' : '');
        } else if (base === 1) {
          show(score, unit, 'mid', 'Умеренный риск', 'Следует рассмотреть пероральные антикоагулянты с учётом риска кровотечения и предпочтений пациента.', '');
        } else {
          show(score, unit, 'high', 'Высокий риск', 'Пероральные антикоагулянты рекомендованы при отсутствии противопоказаний.', '');
        }
      }

      if (kind === 'has-bled') {
        var s = factorsSum();
        var u = plural(s, 'балл', 'балла', 'баллов') + ' из 9';
        if (s <= 1) show(s, u, 'low', 'Низкий риск кровотечения', 'Стандартное наблюдение.', '');
        else if (s === 2) show(s, u, 'mid', 'Умеренный риск кровотечения', 'Скорректируйте модифицируемые факторы риска.', '');
        else show(s, u, 'high', 'Высокий риск кровотечения', 'Устраните модифицируемые факторы и наблюдайте чаще.',
          'Высокий балл сам по себе не повод отказаться от антикоагулянтов — он показывает, кому нужен более частый контроль.');
      }

      if (kind === 'ckd-epi') {
        var age = parseFloat(($('[name="age"]', root) || {}).value);
        var cr = parseFloat(String(($('[name="creatinine"]', root) || {}).value || '').replace(',', '.'));
        if (!(age >= 18 && age <= 110) || !(cr > 0)) {
          show('—', 'мл/мин/1,73 м²', '', '', 'Введите возраст (18–110 лет) и креатинин.', '');
          return;
        }
        var scr = state.unit === 'mgdl' ? cr : cr / 88.4; // мкмоль/л → мг/дл
        var fem = state.sex === 'f';
        var k = fem ? 0.7 : 0.9;
        var a = fem ? -0.241 : -0.302;
        var gfr = 142 * Math.pow(Math.min(scr / k, 1), a) * Math.pow(Math.max(scr / k, 1), -1.2) * Math.pow(0.9938, age) * (fem ? 1.012 : 1);
        var g = Math.round(gfr);
        var stage = g >= 90 ? ['G1', 'low', 'Нормальная или высокая'] : g >= 60 ? ['G2', 'low', 'Незначительно снижена']
          : g >= 45 ? ['G3a', 'mid', 'Умеренно снижена'] : g >= 30 ? ['G3b', 'mid', 'Существенно снижена']
          : g >= 15 ? ['G4', 'high', 'Резко снижена'] : ['G5', 'high', 'Почечная недостаточность'];
        show(String(g), 'мл/мин/1,73 м²', stage[1], 'Стадия ' + stage[0], stage[2] + ' СКФ.',
          'Для дозирования ряда препаратов (в том числе ПОАК) в инструкциях используется клиренс креатинина по Кокрофту — Голту, а не СКФ.');
      }
    }

    var copyBtn = $('[data-calc-copy]', root);
    if (copyBtn) copyBtn.addEventListener('click', function () {
      if (navigator.clipboard) navigator.clipboard.writeText(lastText).then(function () { toast('Результат скопирован'); });
    });
    var resetBtn = $('[data-calc-reset]', root);
    if (resetBtn) resetBtn.addEventListener('click', function () {
      $$('[data-factor]', root).forEach(function (b) { b.setAttribute('aria-checked', 'false'); });
      $$('[data-seg]', root).forEach(function (group) {
        var btns = $$('button', group);
        btns.forEach(function (x, i) { x.setAttribute('aria-pressed', i === 0 ? 'true' : 'false'); });
        state[group.getAttribute('data-seg')] = btns[0] ? btns[0].getAttribute('data-value') : null;
      });
      $$('input', root).forEach(function (i) { i.value = ''; });
      render();
    });

    render();
  }
  $$('[data-calc]').forEach(setupCalc);
})();
