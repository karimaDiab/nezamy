/* نظامي — سلوك الصفحات (من غير مكتبات) */
(function () {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const money = n => (Math.round((+n || 0) * 100) / 100).toLocaleString('en-US') + ' ج.م';
  const splitList = s => [...new Set(String(s || '').split(/[,،\n]+/).map(x => x.trim()).filter(Boolean))];
  const PALETTE = ['#FF6B4A', '#8B5CF6', '#1FAA7C', '#3D7BF5', '#E0900C', '#D6457A', '#0EA5A4'];
  const COLOR_HEX = { 'أسود': '#2A2233', 'اسود': '#2A2233', 'أبيض': '#FFFFFF', 'ابيض': '#FFFFFF', 'أوف وايت': '#F4EBDD', 'بيج': '#D9C2A3', 'رمادي': '#9A98A0', 'كحلي': '#1E2A55', 'أزرق': '#3D7BF5', 'لبني': '#9CC7F2', 'أحمر': '#E5484D', 'نبيتي': '#7A1F3D', 'وردي': '#F7A8C4', 'بينك': '#F7A8C4', 'موف': '#B48BD8', 'بنفسجي': '#8B5CF6', 'أخضر': '#1FAA7C', 'زيتي': '#6B7A3A', 'بني': '#8A5A3B', 'كافيه': '#A57C5B', 'أصفر': '#F5C542', 'برتقالي': '#FF8A3D', 'دهبي': '#D4A63C', 'فضي': '#C9CCD3' };
  const hash = s => { let h = 0; for (const ch of String(s || '')) h = (h * 31 + ch.codePointAt(0)) % 9973; return h; };
  const cdot = c => c ? `<i class="cdot" style="background:${COLOR_HEX[c] || PALETTE[hash(c) % PALETTE.length]}"></i>` : '';

  /* ---------- عام ---------- */
  let toastTimer;
  window.toast = function (msg) { const t = $('#toast'); if (!t || !msg) return; t.textContent = msg; t.classList.add('show'); clearTimeout(toastTimer); toastTimer = setTimeout(() => t.classList.remove('show'), 2800); };
  const t0 = $('#toast'); if (t0 && t0.dataset.msg) setTimeout(() => toast(t0.dataset.msg), 120);

  const menuBtn = $('#menuBtn');
  if (menuBtn) menuBtn.addEventListener('click', () => $('aside').classList.toggle('open'));

  // تأكيد قبل الحذف أو الإلغاء: أي فورم عليها data-confirm
  function ask(msg, yes, onYes) {
    const m = $('#modal');
    m.innerHTML = `<div class="modal-head"><div class="bubble" style="width:44px;height:44px;font-size:20px;background:var(--coral-soft)">⚠️</div><h3>متأكدة؟</h3><button class="x" type="button">✕</button></div>
      <div class="modal-body"><div class="sec" style="font-size:15px;line-height:1.9;margin:0">${esc(msg)}</div></div>
      <div class="modal-foot"><button class="btn" style="background:var(--red)" type="button" data-yes>${esc(yes)}</button><button class="btn ghost" type="button" data-no>لا، رجوع</button></div>`;
    $('#overlay').classList.add('open');
    const close = () => $('#overlay').classList.remove('open');
    $('.x', m).onclick = close; $('[data-no]', m).onclick = close;
    $('[data-yes]', m).onclick = () => { close(); onYes(); };
  }
  // "مع الشحن": نسأل عن شركة الشحن ورقم البوليصة قبل ما الطلب يتحرك
  function askShip(f) {
    const C = JSON.parse(($('#nzConst') || {}).textContent || '{"couriers":[]}').couriers, m = $('#modal');
    m.innerHTML = `<div class="modal-head"><div class="bubble" style="width:44px;height:44px;font-size:20px;background:#FFE7E0">🚚</div><h3>شحن طلب #${esc(f.dataset.ship)}</h3><button class="x" type="button">✕</button></div>
      <div class="modal-body"><div class="sec" style="margin:0"><div class="form" style="grid-template-columns:1fr">
        <label>شركة الشحن<select data-c><option value="">اختاري…</option>${C.map(c => `<option ${c === f.dataset.courier ? 'selected' : ''}>${esc(c)}</option>`).join('')}</select></label>
        <label>رقم البوليصة (اختياري)<input data-t dir="ltr" value="${esc(f.dataset.tracking || '')}" placeholder="TRK..."></label></div></div></div>
      <div class="modal-foot"><button class="btn coral" type="button" data-yes>← مع الشحن</button><button class="btn ghost" type="button" data-no>رجوع</button></div>`;
    $('#overlay').classList.add('open');
    const close = () => $('#overlay').classList.remove('open');
    $('.x', m).onclick = close; $('[data-no]', m).onclick = close;
    setTimeout(() => $('[data-c]', m).focus(), 50);
    $('[data-yes]', m).onclick = () => {
      const c = $('[data-c]', m).value;
      if (!c) { $('[data-c]', m).focus(); toast('اختاري شركة الشحن'); return; }
      f.insertAdjacentHTML('beforeend', `<input type="hidden" name="courier" value="${esc(c)}"><input type="hidden" name="tracking" value="${esc($('[data-t]', m).value.trim())}">`);
      close(); f.dataset.ok = 1; f.submit();
    };
  }
  document.addEventListener('submit', e => {
    const f = e.target;
    if (f.dataset.ship !== undefined && !f.dataset.ok) { e.preventDefault(); askShip(f); return; }
    if (f.dataset.confirm && !f.dataset.ok) {
      e.preventDefault();
      ask(f.dataset.confirm, f.dataset.yes || 'أيوه، كمّلي', () => { f.dataset.ok = 1; f.submit(); });
    }
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') { const o = $('#overlay'); if (o) o.classList.remove('open'); } });
  const ov = $('#overlay'); if (ov) ov.addEventListener('click', e => { if (e.target === ov) ov.classList.remove('open'); });

  // إظهار كلمة السر
  $$('[data-eye]').forEach(b => b.addEventListener('click', () => { const i = document.getElementById(b.dataset.eye); i.type = i.type === 'password' ? 'text' : 'password'; }));

  // جدول مقاس×لون
  function matrix(sizes, colors, cell) {
    const S = sizes.length ? sizes : [''], C = colors.length ? colors : [''];
    return `<div class="matrix"><table>${sizes.length ? `<thead><tr>${colors.length ? '<th></th>' : ''}${S.map(z => `<th>${esc(z)}</th>`).join('')}</tr></thead>` : ''}<tbody>${C.map(c => `<tr>${colors.length ? `<th class="rl">${cdot(c)}${esc(c)}</th>` : ''}${S.map(z => `<td>${cell(z, c)}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`;
  }

  /* ---------- فورم الطلب ---------- */
  const od = $('#orderData');
  if (od) {
    const D = JSON.parse(od.textContent);
    const P = Object.fromEntries(D.products.map(p => [p.id, p]));
    const prodOfVar = {}; D.products.forEach(p => p.variants.forEach(v => prodOfVar[v.id] = p));
    const firstVar = p => { const vs = p.variants.filter(v => !v.archived); return (vs.find(v => v.avail > 0) || vs[0] || {}).id; };
    let items = (D.items || []).map(i => { const p = P[i.product_id] || prodOfVar[i.variant_id]; return { pid: p ? p.id : null, vid: +i.variant_id, qty: +i.qty || 1, price: +i.price || 0 }; }).filter(i => i.pid);
    if (!items.length && D.products.length) { const p = D.products[0]; items = [{ pid: p.id, vid: firstVar(p), qty: 1, price: p.price }]; }
    const box = $('#itemsBox');
    const cust = $('#oCust'), nc = $('#newCust');
    const toggleCust = () => { nc.style.display = cust.value === 'new' ? 'grid' : 'none'; };
    cust.addEventListener('change', toggleCust); toggleCust();

    function draw() {
      if (!box) return totals();
      box.innerHTML = items.length ? `<table class="items"><thead><tr><th>المنتج</th><th>المقاس واللون</th><th>الكمية</th><th>سعر القطعة</th><th>الإجمالي</th><th></th></tr></thead><tbody>${items.map((it, i) => {
        const p = P[it.pid];
        const vs = p.variants.filter(v => !v.archived || v.id === it.vid);
        return `<tr>
          <td><select data-i="${i}" data-f="pid">${D.products.map(x => `<option value="${x.id}" ${x.id === it.pid ? 'selected' : ''}>${esc(x.name)}</option>`).join('')}</select></td>
          <td style="min-width:170px"><select name="items[${i}][variant_id]" data-i="${i}" data-f="vid">${vs.map(v => `<option value="${v.id}" ${v.id === it.vid ? 'selected' : ''}>${esc(v.label)} — ${v.avail > 0 ? 'متاح ' + v.avail : 'خلص'}</option>`).join('')}</select><span class="stock-warn" id="sw${i}"></span></td>
          <td style="width:84px"><input type="number" min="1" name="items[${i}][qty]" value="${it.qty}" data-i="${i}" data-f="qty"></td>
          <td style="width:110px"><input type="number" min="0" step="0.01" name="items[${i}][price]" value="${it.price}" data-i="${i}" data-f="price"></td>
          <td id="lt${i}" style="font-weight:600"></td>
          <td><button type="button" class="btn danger sm" data-del="${i}">✕</button></td></tr>`;
      }).join('')}</tbody></table>` : '<div class="muted">مفيش منتجات في الطلب</div>';
      totals();
    }
    function totals() {
      const want = {};
      items.forEach(it => want[it.vid] = (want[it.vid] || 0) + (+it.qty || 0));
      items.forEach((it, i) => {
        const lt = $('#lt' + i); if (lt) lt.textContent = money(it.qty * it.price);
        const w = $('#sw' + i); if (!w) return;
        const v = (P[it.pid].variants.find(x => x.id === it.vid) || {});
        const av = v.avail || 0;
        w.textContent = want[it.vid] > av ? (av > 0 ? `⚠ متاح ${av} بس في المخزن` : '⚠ المقاس ده خلص من المخزن') : '';
      });
      const sub = items.reduce((s, i) => s + (+i.qty || 0) * (+i.price || 0), 0);
      const ship = +$('#oShip').value || 0, disc = +$('#oDisc').value || 0;
      $('#totals').innerHTML = `<div><div class="l">المنتجات</div><div>${money(sub)}</div></div><div><div class="l">شحن − خصم</div><div>${money(ship - disc)}</div></div><div><div class="l">المطلوب من العميل</div><div class="big">${money(sub + ship - disc)}</div></div>`;
    }
    if (box) {
      box.addEventListener('change', e => {
        const i = e.target.dataset.i, f = e.target.dataset.f; if (i === undefined) return;
        if (f === 'pid') { const p = P[e.target.value]; items[i] = { pid: p.id, vid: firstVar(p), qty: items[i].qty, price: p.price }; draw(); }
        else if (f === 'vid') { items[i].vid = +e.target.value; totals(); }
      });
      box.addEventListener('input', e => { const i = e.target.dataset.i, f = e.target.dataset.f; if (f === 'qty' || f === 'price') { items[i][f] = +e.target.value; totals(); } });
      box.addEventListener('click', e => { const d = e.target.dataset.del; if (d !== undefined) { items.splice(+d, 1); draw(); } });
      $('#addItem').addEventListener('click', () => { const p = D.products[0]; items.push({ pid: p.id, vid: firstVar(p), qty: 1, price: p.price }); draw(); });
    }
    $('#oShip').addEventListener('input', totals); $('#oDisc').addEventListener('input', totals);
    draw();
  }

  /* ---------- صورة المنتج: معاينة قبل الحفظ ---------- */
  const pImg = $('#pImg');
  if (pImg) {
    const prev = $('#pImgPrev'), empty = $('.pimg-empty'), del = $('#pImgDel'), orig = prev.getAttribute('src') || '';
    pImg.addEventListener('change', () => {
      const f = pImg.files[0];
      if (!f) return;
      if (f.size > 5 * 1024 * 1024) { pImg.value = ''; toast('الصورة أكبر من 5 ميجا'); return; }
      prev.src = URL.createObjectURL(f); prev.hidden = false; empty.hidden = true;
      if (del) del.checked = false;
    });
    if (del) del.addEventListener('change', () => {
      const off = del.checked; prev.hidden = off || !orig; empty.hidden = !off && !!orig;
      if (off) { pImg.value = ''; } else { prev.src = orig; }
    });
  }

  /* ---------- فورم المنتج ---------- */
  const pd = $('#productData');
  if (pd) {
    const D = JSON.parse(pd.textContent);
    let sizes = [...(D.sizes || [])], colors = splitList($('#pColors').value), stock = { ...(D.stock || {}) };
    let all = [];
    const setSel = $('#pSet');
    function drawSizes() {
      const set = D.sets.find(s => String(s.id) === setSel.value);
      all = [...new Set([...(set ? set.sizes : []), ...sizes])];
      const el = $('#pSizes');
      if (!all.length) { el.innerHTML = `<div class="muted small">${D.hasSets ? 'المنتج ده من غير مقاسات. لو ليه مقاسات اختاري المجموعة بتاعته.' : 'لسه معندكيش مجموعات مقاسات. اعمليها من صفحة "المقاسات" وارجعي هنا.'}</div>`; return; }
      el.innerHTML = `<div class="small muted">المقاسات اللي المنتج ده بييجي بيها (دوسي على المقاس علشان تشيليه أو ترجّعيه):</div><div class="sz-chips" style="margin:8px 0 0">${all.map((x, i) => `<button type="button" class="sz pick ${sizes.includes(x) ? 'on' : ''}" data-z="${i}">${esc(x)}</button>`).join('')}</div>${sizes.map(z => `<input type="hidden" name="sizes[]" value="${esc(z)}">`).join('')}`;
    }
    function drawStock() {
      $('#pStock').innerHTML = matrix(sizes, colors, (z, c) => { const k = z + '|' + c; return `<input type="number" min="0" class="qin" name="stock[${esc(k)}]" data-k="${esc(k)}" value="${stock[k] ?? 0}">`; });
    }
    setSel.addEventListener('change', () => { const set = D.sets.find(s => String(s.id) === setSel.value); sizes = set ? [...set.sizes] : []; drawSizes(); drawStock(); });
    $('#pColors').addEventListener('input', e => { colors = splitList(e.target.value); drawStock(); });
    $('#pSizes').addEventListener('click', e => { const i = e.target.dataset.z; if (i === undefined) return; const x = all[i], on = sizes.includes(x); sizes = all.filter(y => y === x ? !on : sizes.includes(y)); drawSizes(); drawStock(); });
    $('#pStock').addEventListener('input', e => { if (e.target.dataset.k !== undefined) stock[e.target.dataset.k] = +e.target.value; });
    drawSizes(); drawStock();
  }

  /* ---------- فورم مجموعة المقاسات ---------- */
  const sd = $('#sizeSetData');
  if (sd) {
    const D = JSON.parse(sd.textContent);
    const z = { sizes: D.sizes || [], measures: D.measures || [], chart: D.chart || {} };
    const sizesIn = $('#szSizes'), measIn = $('#szMeas');
    function draw() {
      const el = $('#szChart');
      if (!z.sizes.length) { el.innerHTML = '<div class="muted small">اكتبي المقاسات الأول.</div>'; return; }
      if (!z.measures.length) { el.innerHTML = `<div class="sz-chips" style="margin:0 0 10px">${z.sizes.map(x => `<span class="sz">${esc(x)}</span>`).join('')}</div><div class="muted small">ضيفي قياسات زي "الصدر، الطول" علشان يظهر جدول تكتبي فيه الأرقام.</div>`; return; }
      el.innerHTML = `<div style="overflow-x:auto"><table class="chart"><thead><tr><th>المقاس</th>${z.measures.map(x => `<th>${esc(x)}</th>`).join('')}</tr></thead><tbody>${z.sizes.map((x, si) => `<tr><th>${esc(x)}</th>${z.measures.map((m, mi) => `<td><input type="number" min="0" step="0.5" name="chart[${si}][${mi}]" data-s="${esc(x)}" data-m="${esc(m)}" value="${esc((z.chart[x] || {})[m] ?? '')}"></td>`).join('')}</tr>`).join('')}</tbody></table></div>`;
    }
    sizesIn.addEventListener('input', () => { z.sizes = splitList(sizesIn.value); draw(); });
    measIn.addEventListener('input', () => { z.measures = splitList(measIn.value); draw(); });
    $('#szChart').addEventListener('input', e => { const s = e.target.dataset.s, m = e.target.dataset.m; if (s !== undefined) (z.chart[s] = z.chart[s] || {})[m] = e.target.value; });
    $$('[data-preset]').forEach(b => b.addEventListener('click', () => { sizesIn.value = b.dataset.preset; z.sizes = splitList(sizesIn.value); draw(); }));
    draw();
  }

  /* ---------- مساعد المقاس ---------- */
  const hd = $('#helperData');
  if (hd) {
    const SETS = JSON.parse(hd.textContent);
    const setSel = $('#hlSet'), measSel = $('#hlMeas'), valIn = $('#hlVal'), out = $('#hlOut');
    const cur = () => SETS.find(s => String(s.id) === setSel.value);
    function fillMeasures() { measSel.innerHTML = cur().measures.map(m => `<option>${esc(m)}</option>`).join(''); suggest(); }
    function suggest() {
      const z = cur(), me = measSel.value, v = parseFloat(valIn.value);
      if (!v) { out.innerHTML = '<span class="muted">اكتبي القياس وهيطلعلك المقاس المناسب هنا ✨</span>'; return; }
      const rows = z.sizes.map(x => [x, parseFloat((z.chart[x] || {})[me])]).filter(r => !isNaN(r[1]));
      if (!rows.length) { out.innerHTML = `<span class="muted">مفيش أرقام في عمود "${esc(me)}" لسه</span>`; return; }
      const k = rows.findIndex(r => r[1] >= v);
      out.innerHTML = k >= 0
        ? `<span class="sz big">${esc(rows[k][0])}</span><div>مقاسها غالباً <b>${esc(rows[k][0])}</b><br><span class="muted small">${esc(me)} في المقاس ده ${rows[k][1]} سم${k < rows.length - 1 ? ` — ولو بتحبه واسع: ${esc(rows[k + 1][0])}` : ''}</span></div>`
        : `<span class="sz big" style="background:var(--red);box-shadow:none">!</span><div>القياس ده أكبر من أكبر مقاس عندك<br><span class="muted small">${esc(rows[rows.length - 1][0])} = ${rows[rows.length - 1][1]} سم</span></div>`;
    }
    setSel.addEventListener('change', fillMeasures); measSel.addEventListener('change', suggest); valIn.addEventListener('input', suggest);
    fillMeasures();
  }

  // نسخ جدول المقاسات للواتساب
  $$('[data-copy]').forEach(b => b.addEventListener('click', () => {
    const txt = b.dataset.copy, done = () => toast(b.dataset.copyMsg || 'الجدول اتنسخ ✓ ابعتيه للعميلة على الواتساب');
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(txt).then(done, () => fallback(txt, done)); else fallback(txt, done);
  }));
  function fallback(txt, done) { const t = document.createElement('textarea'); t.value = txt; t.style.position = 'fixed'; t.style.opacity = '0'; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); done(); } catch (e) { toast('مقدرتش أنسخ'); } t.remove(); }
})();

/* تسوية شركة الشحن: احسبي المفروض والخصم */
(() => {
  const f = document.getElementById('settleForm');
  if (!f) return;
  const boxes = [...f.querySelectorAll('input[name="orders[]"]')], all = document.getElementById('stAll');
  const rec = document.getElementById('stReceived'), exp = document.getElementById('stExpected'), fees = document.getElementById('stFees'), cnt = document.getElementById('stCount');
  const fmt = n => (Math.round(n * 100) / 100).toLocaleString('en-US', { maximumFractionDigits: 2 }) + ' ج.م';
  let last = null;
  const calc = (sync) => {
    const on = boxes.filter(b => b.checked), sum = on.reduce((t, b) => t + +b.dataset.amt, 0);
    if (sync && (last === null || +rec.value === last)) rec.value = Math.round(sum * 100) / 100;
    last = sum; exp.textContent = fmt(sum); cnt.textContent = on.length;
    fees.textContent = fmt(Math.max(0, sum - (+rec.value || 0)));
    all.checked = on.length === boxes.length;
  };
  boxes.forEach(b => b.addEventListener('change', () => calc(true)));
  all.addEventListener('change', () => { boxes.forEach(b => (b.checked = all.checked)); calc(true); });
  rec.addEventListener('input', () => calc(false));
  last = +rec.value; calc(false);
})();
