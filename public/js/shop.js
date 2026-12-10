/* نظامي — لينك الطلب: العميلة بتختار وتضيف للطلب وتبعته (من غير مكتبات) */
(function () {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const money = n => (Math.round((+n || 0) * 100) / 100).toLocaleString('en-US') + ' ج.م';
  const pieces = n => n === 1 ? 'قطعة' : n === 2 ? 'قطعتين' : n + (n > 2 && n < 11 ? ' قطع' : ' قطعة');

  // صفحة "طلبك وصل": نفضّي السلة
  const done = $('[data-clear]');
  if (done) { try { localStorage.removeItem(done.dataset.clear); } catch (e) {} }

  const el = $('#shopData');
  if (!el) return;
  const D = JSON.parse(el.textContent);
  const P = D.products;
  const byVid = {};
  P.forEach(p => p.variants.forEach(v => { byVid[v.id] = { p, v }; }));

  // السلة محفوظة في المتصفح علشان لو الصفحة اتقفلت أو رجعت بغلط
  let cart = [];
  try { cart = JSON.parse(localStorage.getItem(D.key) || '[]'); } catch (e) {}
  cart = cart.filter(c => byVid[c.vid] && byVid[c.vid].v.left > 0).map(c => ({ vid: c.vid, qty: Math.min(c.qty, byVid[c.vid].v.left) }));
  const save = () => { try { localStorage.setItem(D.key, JSON.stringify(cart)); } catch (e) {} };
  const inCart = vid => (cart.find(c => c.vid === vid) || {}).qty || 0;

  /* ---------- كروت المنتجات ---------- */
  const state = {};
  const findV = (p, size, color) => p.variants.find(v => v.size === size && v.color === color);
  const leftOf = (p, size, color) => { const v = findV(p, size, color); return v ? v.left : 0; };
  const sizes = p => p.sizes.length ? p.sizes : [''];
  const colors = p => p.colors.length ? p.colors.map(c => c.name) : [''];
  const sizeHas = (p, z) => colors(p).some(c => leftOf(p, z, c) > 0);

  function initState(p) {
    const z = sizes(p).find(z => sizeHas(p, z)) ?? sizes(p)[0];
    const c = colors(p).find(c => leftOf(p, z, c) > 0) ?? colors(p)[0];
    state[p.id] = { size: z, color: c, qty: 1 };
  }

  const total = p => p.variants.reduce((a, v) => a + Math.max(0, v.left), 0);
  function card(p) {
    const s = state[p.id], out = !p.variants.some(v => v.left > 0);
    const v = findV(p, s.size, s.color), avail = v ? v.left - inCart(v.id) : 0;
    if (s.qty > Math.max(1, avail)) s.qty = Math.max(1, avail);
    let hint = '';
    if (!out) {
      if (!v || v.left === 0) hint = 'المقاس ده خلص، جرّبي مقاس أو لون تاني';
      else if (avail <= 0) hint = 'كل اللي فاضل منه في طلبك ✓';
      else if (avail <= 3) hint = `فاضل ${avail} بس`;
    }
    return `<div class="sp-card ${out ? 'out' : ''}" data-p="${p.id}">
      <div class="sp-thumb${p.image ? ' has-img' : ''}" ${p.image ? '' : `style="background:linear-gradient(135deg,${p.grad[0]},${p.grad[1]})"`}>${p.image ? `<img src="${esc(p.image)}" alt="${esc(p.name)}" loading="lazy">` : esc(p.initial)}${out ? '<span class="tag-out">خلص</span>' : (total(p) <= 3 ? `<span class="tag-low">فاضل ${total(p)} بس</span>` : '')}</div>
      <div class="sp-info">
        <div class="pn">${esc(p.name)}</div>
        <div class="sp-price">${money(p.price)}</div>
        ${p.sizes.length ? `<div><div class="sp-lbl"><span>المقاس</span>${p.chart ? '<a data-chart>📏 جدول المقاسات</a>' : ''}</div><div class="sp-opts" style="margin-top:6px">${p.sizes.map(z => `<button type="button" class="opt ${z === s.size ? 'on' : ''}" data-size="${esc(z)}" ${sizeHas(p, z) ? '' : 'disabled'}>${esc(z)}</button>`).join('')}</div></div>` : ''}
        ${p.colors.length ? `<div><div class="sp-lbl"><span>اللون${s.color ? ': ' + esc(s.color) : ''}</span></div><div class="sp-opts" style="margin-top:6px">${p.colors.map(c => `<button type="button" class="opt ${c.name === s.color ? 'on' : ''}" data-color="${esc(c.name)}" ${leftOf(p, s.size, c.name) > 0 ? '' : 'disabled'} title="${esc(c.name)}"><i class="cdot" style="background:${c.hex}"></i>${esc(c.name)}</button>`).join('')}</div></div>` : ''}
        <div class="sp-hint ${avail > 0 && avail <= 3 ? 'low' : ''}">${hint}</div>
        <div class="sp-add">
          <div class="qty"><button type="button" data-q="1" ${s.qty >= avail ? 'disabled' : ''}>+</button><span>${s.qty}</span><button type="button" data-q="-1" ${s.qty <= 1 ? 'disabled' : ''}>−</button></div>
          <button type="button" class="btn coral" data-add ${avail > 0 ? '' : 'disabled style="opacity:.45;cursor:not-allowed"'}>${out ? 'خلص' : 'ضيفي للطلب'}</button>
        </div>
      </div></div>`;
  }

  const grid = $('#spGrid');
  P.forEach(initState);
  function drawCard(id) { const old = $(`.sp-card[data-p="${id}"]`, grid); old.outerHTML = card(P.find(p => p.id === id)); }
  grid.innerHTML = P.map(card).join('');

  grid.addEventListener('click', e => {
    const c = e.target.closest('.sp-card'); if (!c) return;
    const id = +c.dataset.p, p = P.find(x => x.id === id), s = state[id];
    const b = e.target.closest('button,a'); if (!b || b.disabled) return;
    if (b.dataset.size !== undefined) {
      s.size = b.dataset.size; s.qty = 1;
      if (!(leftOf(p, s.size, s.color) > 0)) s.color = colors(p).find(x => leftOf(p, s.size, x) > 0) ?? s.color;
    } else if (b.dataset.color !== undefined) { s.color = b.dataset.color; s.qty = 1; }
    else if (b.dataset.q) s.qty += +b.dataset.q;
    else if (b.dataset.chart !== undefined) return showChart(p);
    else if (b.dataset.add !== undefined) {
      const v = findV(p, s.size, s.color); if (!v) return;
      const row = cart.find(x => x.vid === v.id);
      if (row) row.qty = Math.min(v.left, row.qty + s.qty); else cart.push({ vid: v.id, qty: Math.min(v.left, s.qty) });
      s.qty = 1; save(); drawCart();
      toast(`اتضاف للطلب ✓ ${p.name}${v.size || v.color ? ' (' + [v.size, v.color].filter(Boolean).join(' · ') + ')' : ''}`);
    }
    drawCard(id);
  });

  function showChart(p) {
    const ch = p.chart;
    $('#modal').innerHTML = `<div class="modal-head"><div class="bubble" style="width:44px;height:44px;font-size:20px;background:#F0EAFF">📏</div><h3>مقاسات ${esc(p.name)}</h3><button class="x" type="button">✕</button></div>
      <div class="modal-body"><div class="sec" style="margin:0;overflow-x:auto"><table class="chart"><thead><tr><th>المقاس</th>${ch.measures.map(m => `<th>${esc(m)}</th>`).join('')}</tr></thead>
      <tbody>${ch.rows.map(([z, vals]) => `<tr><th>${esc(z)}</th>${vals.map(x => `<td>${x == null ? '<span class="muted">—</span>' : esc(x)}</td>`).join('')}</tr>`).join('')}</tbody></table>
      <div class="muted small" style="margin-top:10px">القياسات بالسنتيمتر. لو محتارة بين مقاسين، اكتبي قياسك في الملاحظات وهنساعدك 💜</div></div></div>`;
    $('#overlay').classList.add('open');
    $('#modal .x').onclick = () => $('#overlay').classList.remove('open');
  }

  /* ---------- الطلب ---------- */
  const gov = $('#ckGov');
  const shipping = () => !gov.value ? null : (['القاهرة', 'الجيزة'].includes(gov.value) ? D.near : D.far);
  function drawCart() {
    const n = cart.reduce((a, c) => a + c.qty, 0), sub = cart.reduce((a, c) => a + c.qty * byVid[c.vid].p.price, 0), sh = shipping();
    $('#cartList').innerHTML = cart.length ? cart.map((c, i) => {
      const { p, v } = byVid[c.vid];
      return `<div class="ck-item">${p.image ? `<div class="thumb has-img"><img src="${esc(p.image)}" alt=""></div>` : `<div class="thumb" style="background:linear-gradient(135deg,${p.grad[0]},${p.grad[1]})">${esc(p.initial)}</div>`}
        <div style="min-width:0"><div class="t">${esc(p.name)}</div><div class="s">${esc([v.size, v.color].filter(Boolean).join(' · ') || 'مقاس واحد')} · ${money(p.price)}</div></div>
        <div class="qty"><button type="button" data-ci="${i}" data-d="1" ${c.qty >= v.left ? 'disabled' : ''}>+</button><span>${c.qty}</span><button type="button" data-ci="${i}" data-d="-1">${c.qty === 1 ? '🗑' : '−'}</button></div></div>`;
    }).join('') : '<div class="ck-empty"><div class="e">🛍️</div>لسه مختارتيش حاجة.<br>اختاري من فوق وضيفي للطلب.</div>';
    $('#ckCount').textContent = n ? pieces(n) : '';
    $('#ckTotals').innerHTML = `<div><span>المنتجات</span><b>${money(sub)}</b></div>
      <div><span>الشحن${gov.value ? ' لـ ' + esc(gov.value) : ''}</span><b>${sh === null ? '<span class="muted" style="font-weight:400">اختاري المحافظة</span>' : money(sh)}</b></div>
      <div class="big"><span>الإجمالي عند الاستلام</span><b>${money(sub + (sh || 0))}</b></div>`;
    $('#cbN').textContent = pieces(n); $('#cbT').textContent = money(sub);
    const st = $('#stN'); if (st) { st.textContent = n; st.hidden = !n; }
    bar();
  }
  $('#cartList').addEventListener('click', e => {
    const b = e.target.closest('[data-ci]'); if (!b || b.disabled) return;
    const c = cart[+b.dataset.ci]; c.qty += +b.dataset.d;
    if (c.qty <= 0) cart.splice(+b.dataset.ci, 1);
    save(); drawCart();
    const p = byVid[c.vid].p; drawCard(p.id);
  });
  gov.addEventListener('change', drawCart);

  // شريط السلة تحت: يظهر لما فيه قطع ومش واقفين على الطلب نفسه
  let ckVisible = false;
  const bar = () => $('#cartBar').classList.toggle('show', cart.length > 0 && !ckVisible);
  if ('IntersectionObserver' in window) new IntersectionObserver(es => { ckVisible = es[0].isIntersecting; bar(); }, { threshold: 0.15 }).observe($('#checkout'));

  $('#ckForm').addEventListener('submit', e => {
    if (!cart.length) { e.preventDefault(); toast('اختاري قطعة واحدة على الأقل الأول'); $('#spGrid').scrollIntoView({ behavior: 'smooth' }); return; }
    $$('input[name^="items["]', e.target).forEach(x => x.remove());
    cart.forEach((c, i) => e.target.insertAdjacentHTML('beforeend', `<input type="hidden" name="items[${i}][variant_id]" value="${c.vid}"><input type="hidden" name="items[${i}][qty]" value="${c.qty}">`));
    const btn = $('#ckSend'); btn.disabled = true; btn.textContent = 'بنبعت طلبك…';
  });

  window.addEventListener('pageshow', () => { const btn = $('#ckSend'); btn.disabled = false; btn.textContent = 'ابعتي الطلب'; });
  drawCart();
  if (D.errors) setTimeout(() => $('#checkout').scrollIntoView({ behavior: 'smooth' }), 150);
})();
