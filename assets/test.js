'use strict';
let CODE = '', CAND = '';
 const API = '/test/api', KEY = 'seo-acuity-hire', app = document.getElementById('app');
let email = '', known = false, Q = [], V = {}, step = -2, name = '', info = {}, deadline = 0, dirty = false, saving = false, ended = false, status = 'تُحفظ إجاباتك تلقائيًا', said = {};
const LOGO = '<img src="/assets/logo.svg" alt="SEO Acuity">';
const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const store = (v) => { try { v === undefined ? 0 : v ? localStorage.setItem(KEY, v) : localStorage.removeItem(KEY); return localStorage.getItem(KEY) || ''; } catch (e) { return ''; } };
const keep = (k, v) => { try { if (v) localStorage.setItem(k, v); return localStorage.getItem(k) || ''; } catch (e) { return v || ''; } };
// the personal link belongs to one attempt: the next person on this browser must not inherit it
const forget = () => { try { localStorage.removeItem(KEY + '-c'); } catch (e) { /* private mode */ } };
const post = async (fn, args) => {
  const c = new AbortController(), t = setTimeout(() => c.abort(), 40000);
  try {
    const r = await fetch(API, {method:'POST', body:JSON.stringify({fn, args, c:CAND}), headers:{'Content-Type':'application/json'}, signal:c.signal, credentials:'omit'});
    const j = await r.json();
    if (j.status === 'error') throw new Error('server');
    return j;
  } finally { clearTimeout(t); }
};
const call = (fn, ...a) => post(fn, [CODE, ...a]);
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const val = (k) => V[k] || '';
const firstKeys = (q) => [...(q.opts ? [`q${q.id}p`] : []), ...(q.f || []).map(([k]) => `q${q.id}${k}`)];
const keys = (q) => [...firstKeys(q), ...(q.hasTwist ? [`q${q.id}z`] : [])];
const state = (q) => { const k = keys(q), d = k.filter((x) => val(x).trim()).length; return !d ? 0 : d < k.length ? 1 : 2; };
const left = () => Math.max(0, deadline - Date.now());
const mmss = () => { const s = Math.ceil(left() / 1000); return `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`; };
const say = (t) => { document.getElementById('say').textContent = t; };
const setStatus = (t) => { status = t; const e = document.getElementById('st'); if (e) e.textContent = t; };
const sync = (r) => { if (typeof r.left === 'number') deadline = Date.now() + r.left; };

const table = (t) => `<div style="overflow-x:auto"><table><thead><tr>${t[0].map((c) => `<th>${esc(c)}</th>`).join('')}</tr></thead><tbody>${t.slice(1).map((r) => `<tr>${r.map((c, j) => j ? `<td><bdi>${esc(c)}</bdi></td>` : `<th>${esc(c)}</th>`).join('')}</tr>`).join('')}</tbody></table></div>`;
const tabs = (ev) => `<div class="ev"><div class="tabs" role="tablist">${ev.map(([t], j) => `<button type="button" role="tab" aria-selected="${!j}" data-tab="${j}">${esc(t)}</button>`).join('')}</div>${ev.map(([, c], j) => typeof c === 'string' ? `<pre data-pane="${j}" tabindex="0"${j ? ' hidden' : ''}>${esc(c)}</pre>` : `<div class="tb" data-pane="${j}"${j ? ' hidden' : ''}>${table(c)}</div>`).join('')}</div>`;
const area = (id, l, ro) => `<label class="t" for="${id}">${esc(l)}</label><textarea id="${id}" maxlength="4000"${ro ? ' readonly' : ''}>${esc(val(id))}</textarea>`;
const options = (q) => `<div role="group" aria-label="الاختيارات">${q.opts.map((o, j) => `<label class="opt"><input type="radio" name="q${q.id}p" value="${j}"${val(`q${q.id}p`) === String(j) ? ' checked' : ''}${q.twist ? ' disabled' : ''}><span>${esc(o)}</span></label>`).join('')}</div>`;
const twist = (q) => !q.hasTwist ? '' : q.twist ? `<div class="tw"><h3 tabindex="-1">معلومة جديدة</h3><p>${esc(q.twist[0])}</p>${area(`q${q.id}z`, q.twist[1])}</div>` : `<div class="tw"><p>بعد إكمال إجابتك، اكشف المعلومة الجديدة للمتابعة. لن تتمكن بعدها من تعديل ما سبق. إذا لم تعرف الإجابة، فاكتب ما ينقصك.</p><button type="button" data-twist="1">اكشف المعلومة الجديدة</button><p id="tm" role="status"></p></div>`;
const plain = (h, p, extra = '') => `<header class="pad"><div class="in">${LOGO}</div></header><main class="pad"><div class="in solo"><h2 tabindex="-1">${h}</h2><p style="margin-top:12px">${p}</p>${extra}</div></main>`;
const shell = (label, pct, body, back, next, nextLabel) => `<header class="pad"><div class="in">${LOGO}<span class="r"><span>${label}</span><span class="clock" id="clock" role="timer" aria-label="الوقت المتبقي">${mmss()}</span></span></div></header><div class="prog" role="progressbar" aria-label="التقدم" aria-valuenow="${Math.round(pct)}" aria-valuemin="0" aria-valuemax="100"><i style="width:${pct}%"></i></div><main class="pad"><div class="in">${body}</div></main><footer class="pad"><div class="in">${back < 0 ? '<i></i>' : `<button data-go="${back}">رجوع</button>`}<span id="st" role="status">${status}</span>${next === null ? '<i></i>' : `<button class="main" data-go="${next}">${nextLabel}</button>`}</div></footer>`;

const draw = () => {
  if (step === -2) {
    app.innerHTML = `<section class="hero pad"><div class="in"><div>${LOGO.replace('<img', '<img class="logo"')}<h1>التقييم العملي لوظيفة Senior SEO</h1><p>مهام من واقع عملنا اليومي في SEO Acuity: تحليل البيانات، والتشخيص التقني، والأتمتة، وتحديد الأولويات.</p><dl class="facts"><div><dt>مدة التقييم</dt><dd>${info.minutes} دقيقة</dd></div><div><dt>عدد المهام</dt><dd>${info.tasks}</dd></div><div><dt>المحاولات</dt><dd>مرة واحدة</dd></div></dl></div><div class="card"><h2>بيانات المتقدم</h2><form id="f"><label class="t" for="name">الاسم الكامل</label><input type="text" id="name" autocomplete="name" maxlength="80" required value="${esc(name)}">${!CODE ? `<label class="t" for="email">البريد الإلكتروني</label><input type="email" id="email" dir="ltr" autocomplete="email" maxlength="120" required value="${esc(email)}">` : ''}<button class="main">متابعة</button><p id="err" role="alert"></p></form><p>${!CODE ? 'سنرسل رمز دخول إلى بريدك. لن يبدأ الوقت الآن.' : 'لن يبدأ الوقت الآن. ستقرأ التعليمات أولًا.'}</p></div></div></section>`;
    return;
  }
  if (step === -3) {
    app.innerHTML = plain('أدخل رمز الدخول', `أرسلنا رمزًا من 6 أرقام إلى <bdi>${esc(email)}</bdi>. إذا لم تجده، فراجع مجلد الرسائل غير المرغوب فيها.`, `<form id="cf"><label class="t" for="otp">رمز الدخول</label><input type="text" id="otp" dir="ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required><p style="margin-top:16px"><button class="main big">دخول</button></p></form><p id="err" role="alert"></p><p><button class="link" id="resend">إعادة إرسال الرمز</button> <button class="link" data-go="-2">تعديل البريد</button></p>`);
    return;
  }
  if (step === -1) {
    app.innerHTML = plain(`مرحبًا ${esc(name)}`, 'اقرأ التعليمات أولًا. تظهر الأسئلة ويبدأ الوقت عند الضغط على زر البدء.', `<ul class="how"><li><b>${info.tasks} مهام في ${info.minutes} دقيقة.</b> جميعها عن عميل افتراضي اسمه Lumbra Home، وهو متجر كنب في السعودية.</li><li><b>لديك محاولة واحدة.</b> لا يتوقف الوقت عند إغلاق الصفحة. إذا انقطع الاتصال، افتح الرابط نفسه بالبريد نفسه وأكمل من حيث توقفت.</li><li><b>الإجابات المختصرة المدعومة بدليل هي الأفضل.</b> نقيّم طريقة التفكير، لا طول الإجابة.</li>${info.twists ? `<li><b>بعض المهام تكشف معلومة جديدة بعد إجابتك.</b> عندها تُقفل إجابتك الأولى، ونسألك هل تغيّر رأيك.</li>` : ''}<li><b>جميع الأدوات مسموحة، ومنها الـ AI.</b> نطلب منك فقط توضيح ما استخدمته، وسنناقش إجاباتك في مكالمة.</li><li><b>تصلنا إجاباتك تلقائيًا</b> عند التسليم أو عند انتهاء الوقت.</li></ul><p><button class="main big" id="begin">ابدأ التقييم</button></p><p id="err" role="alert"></p>${known ? '' : '<button class="link" data-go="-2">تعديل الاسم</button>'}`);
    return;
  }
  const N = Q.length;
  if (step < N) {
    const q = Q[step], ev = q.ev ? tabs(q.ev) : q.table ? table(q.table) : '';
    const form = (q.opts ? options(q) : '') + (q.f || []).map(([k, l]) => area(`q${q.id}${k}`, l, !!q.twist)).join('') + twist(q);
    const top = `<div class="top"><div class="kind">${esc(q.kind)}${q.opt ? '، اختياري' : ''}</div><h2 tabindex="-1">المهمة ${step + 1}: ${esc(q.ask)}</h2><p><b>الموقف:</b> ${esc(q.s)}</p></div>`;
    app.innerHTML = shell(`المهمة ${step + 1} من ${N}`, (step / N) * 100, ev ? `<div class="q">${top}<div><h3>${q.ev ? 'البيانات: راجع جميع التبويبات' : 'البيانات'}</h3>${ev}</div><div class="ans"><h3>إجابتك</h3>${form}</div></div>` : `<div class="solo"><div class="q" style="display:block">${top}</div><div class="ans" style="margin-top:20px"><h3>إجابتك</h3>${form}</div></div>`, step - 1, step + 1, step === N - 1 ? 'المراجعة والتسليم' : 'التالي');
  } else {
    const w = ['دون إجابة', 'غير مكتملة', 'مكتملة'];
    app.innerHTML = shell('المراجعة والتسليم', 100, `<div class="solo"><h2 tabindex="-1">المراجعة والتسليم</h2><p style="margin-top:12px">راجع إجاباتك ثم سلّمها. لا يمكن التعديل بعد التسليم.</p><ul class="rev">${Q.map((q, j) => { const s = state(q); return `<li><button data-go="${j}"><span>${j + 1}. ${esc(q.ask)}</span><b${s < 2 && !q.opt ? ' class="no"' : ''}>${!s && q.opt ? 'اختياري' : w[s]}</b></button></li>`; }).join('')}</ul><label class="t" for="tools">ما الأدوات التي استخدمتها، ومنها الـ AI، وفي أي مهمة؟</label><input type="text" id="tools" maxlength="1000" value="${esc(val('tools'))}"><p style="margin-top:22px"><button class="main big" id="send">تسليم الإجابات</button></p><p id="err" role="alert"></p></div>`, N - 1, null);
  }
  tick();
};
const go = (n) => { step = n; draw(); scrollTo(0, 0); const h = app.querySelector('h2'); if (h) h.focus({preventScroll:true}); };

const finished = (late) => { ended = true; store(''); forget(); app.innerHTML = plain(late ? 'انتهى الوقت، وتم استلام إجاباتك' : 'تم استلام إجاباتك، شكرًا لك', 'يمكنك إغلاق الصفحة. سيراجع فريق SEO Acuity إجاباتك ويتواصل معك.'); const h = app.querySelector('h2'); if (h) h.focus(); };
const send = async (late) => {
  if (ended) return;
  ended = true;
  app.querySelectorAll('button,textarea,input').forEach((x) => (x.disabled = true));
  if (late) app.innerHTML = plain('انتهى الوقت', 'جارٍ تسليم إجاباتك، يرجى عدم إغلاق الصفحة.');
  else { const b = document.getElementById('send'); if (b) b.textContent = 'جارٍ التسليم...'; }
  for (let i = 0; i < 6; i++) {
    try { const r = await call('finish', V); if (r.status === 'done') { finished(late); return; } } catch (e) { say('لم تنجح المحاولة، نحاول مرة أخرى'); }
    await wait(1500 * (i + 1));
  }
  if (late || left() <= 0) { app.innerHTML = plain('انتهى الوقت', 'الاتصال منقطع، وستصلنا آخر نسخة محفوظة من إجاباتك تلقائيًا. يمكنك إغلاق الصفحة.'); return; }
  ended = false; go(Q.length); document.getElementById('err').textContent = 'لم يكتمل التسليم. تحقق من الاتصال وحاول مرة أخرى.';
};
const save = async () => {
  if (!dirty || saving || ended || step < 0) return;
  saving = true; dirty = false;
  try { const r = await call('saveDraft', V); if (r.status === 'done' && !ended) finished(left() <= 0); else { sync(r); setStatus('تم حفظ إجاباتك'); } }
  catch (e) { dirty = true; setStatus('انقطع الاتصال، نعيد محاولة الحفظ'); }
  saving = false;
};
const tick = () => {
  if (step < 0 || ended) return;
  const e = document.getElementById('clock'), s = Math.ceil(left() / 1000);
  if (e) { e.textContent = mmss(); e.classList.toggle('low', s <= 300); }
  [[300, 'بقي 5 دقائق'], [60, 'بقيت دقيقة واحدة']].forEach(([n, t]) => { if (s <= n && s > n - 5 && !said[n]) { said[n] = 1; say(t); setStatus(t); } });
  if (s <= 0) send(true);
};
const load = (r) => {
  if (r.status === 'running') { Q = r.questions; V = {...r.answers, ...V}; name = r.name; sync(r); go(0); }
  else if (r.status === 'done') { ended = true; store(''); forget(); app.innerHTML = plain('تم تسليم هذا التقييم من قبل', 'لكل متقدم محاولة واحدة. إذا واجهت مشكلة، فتواصل مع من أرسل إليك الرابط.'); }
  else if (r.status === 'new') { info = r; if (r.name) { name = r.name; known = true; go(-1); } else draw(); }
  else if (store()) { store(''); CODE = ''; home(); }
  else app.innerHTML = plain('هذا الرابط غير صالح', 'استخدم الرابط الشخصي المرسل إليك، وتأكد من نسخه كاملًا.');
};

const ERR = {
  bademail: 'تحقق من الاسم والبريد الإلكتروني.', limit: 'تعذّر إرسال رمز جديد اليوم. حاول غدًا أو تواصل مع من أرسل إليك الرابط.',
  wrong: 'الرمز غير صحيح. تحقق منه وحاول مرة أخرى.', expired: 'انتهت صلاحية الرمز. اطلب رمزًا جديدًا.', net: 'تعذّر الاتصال. حاول مرة أخرى.', busy: 'محاولات كثيرة خلال وقت قصير. حاول مرة أخرى بعد ساعة.',
};
const fail = (k) => { const e = document.getElementById('err'); if (e) e.textContent = ERR[k] || ERR.net; };
const busy = async (b, t, fn) => { const old = b.textContent; b.disabled = true; b.textContent = t; fail0(); try { await fn(); } catch (x) { fail('net'); } b.disabled = false; b.textContent = old; };
const fail0 = () => { const e = document.getElementById('err'); if (e) e.textContent = ''; };
const home = () => {
  info = {minutes:30, tasks:4, twists:1}; step = -2; draw();
  post('config', []).then((r) => { info = r; if (step === -2) { const d = app.querySelectorAll('.facts dd'); if (d[1]) { d[0].textContent = `${r.minutes} دقيقة`; d[1].textContent = r.tasks; } } }).catch(() => {});
};
app.addEventListener('submit', async (e) => {
  e.preventDefault();
  const b = e.target.querySelector('button.main');
  if (b.disabled) return;
  if (e.target.id === 'cf') {
    const otp = document.getElementById('otp').value.replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[^0-9]/g, '');
    await busy(b, 'جارٍ التحقق...', async () => {
      if (!CODE) { const r = await post('verify', [email, otp]); if (r.status !== 'ok') { fail(r.status); return; } CODE = r.code; store(CODE); }
      load(await call('getState'));
    });
    return;
  }
  const n = document.getElementById('name').value.trim(), m = document.getElementById('email');
  if (!n) return;
  name = n;
  if (!m) { go(-1); return; }
  email = m.value.trim();
  await busy(b, 'جارٍ إرسال الرمز...', async () => { const r = await post('register', [name, email]); if (r.status === 'sent') go(-3); else fail(r.status); });
});
app.addEventListener('input', (e) => { const t = e.target; if (['name', 'email', 'otp'].includes(t.id)) return; V[t.type === 'radio' ? t.name : t.id] = t.value; dirty = true; });
app.addEventListener('click', async (e) => {
  const b = e.target.closest('button');
  if (!b || b.disabled) return;
  if (b.dataset.go) {
    const n = Number(b.dataset.go), c = Q[step];
    if (c && c.hasTwist && !c.twist && n > step) { const m = document.getElementById('tm'); m.textContent = 'أكمل الإجابة واكشف المعلومة الجديدة أولًا.'; m.scrollIntoView({block:'center'}); return; }
    go(n); save();
  } else if (b.dataset.tab) {
    const box = b.closest('.ev');
    box.querySelectorAll('[data-tab]').forEach((x) => x.setAttribute('aria-selected', x === b));
    box.querySelectorAll('[data-pane]').forEach((x) => (x.hidden = x.dataset.pane !== b.dataset.tab));
  } else if (b.dataset.twist) {
    const q = Q[step], m = document.getElementById('tm');
    if (firstKeys(q).some((k) => !val(k).trim())) { m.textContent = 'أكمل جميع الخانات السابقة أولًا.'; return; }
    b.disabled = true; m.textContent = 'لحظة من فضلك...';
    app.querySelectorAll('.ans textarea').forEach((x) => (x.readOnly = true));
    try {
      const r = await call('openTwist', q.id, V);
      if (ended) return;
      if (r.status !== 'running') throw new Error(r.status);
      sync(r); q.twist = r.twist;
      if (Q[step] === q) { draw(); app.querySelector('.tw').scrollIntoView({block:'center'}); app.querySelector('.tw h3').focus({preventScroll:true}); }
    } catch (x) { if (Q[step] === q && !ended) { draw(); document.getElementById('tm').textContent = 'تعذّر الفتح. تحقق من الاتصال وحاول مرة أخرى.'; } }
  } else if (b.id === 'begin') {
    b.disabled = true; b.textContent = 'جارٍ تجهيز المهام...';
    try { load(await call('begin', name)); } catch (x) { b.disabled = false; b.textContent = 'إعادة المحاولة'; document.getElementById('err').textContent = 'تعذّر البدء. تحقق من الاتصال وحاول مرة أخرى.'; }
  } else if (b.id === 'resend') {
    await busy(b, 'جارٍ الإرسال...', async () => { const r = await post('register', [name, email]); if (r.status === 'sent') { document.getElementById('err').textContent = 'أرسلنا الرمز. قد يستغرق وصوله دقيقة.'; } else fail(r.status); });
  } else if (b.id === 'send') send(false);
});
setInterval(tick, 500);
setInterval(save, 15000);
addEventListener('beforeunload', (e) => { if (step >= 0 && !ended) e.preventDefault(); });
app.innerHTML = plain('لحظة من فضلك', 'جارٍ فتح التقييم.');
// ?c = the candidate's personal link, ?id = the access code (old links). Both leave the address bar at once.
const url = new URLSearchParams(location.search);
CAND = keep(KEY + '-c', (url.get('c') || '').replace(/[^a-f0-9-]/gi, '').slice(0, 60));
CODE = (url.get('id') || '').replace(/[^a-z0-9]/gi, '').slice(0, 20) || store();
if (url.get('id')) store(CODE);   // the address bar loses it below, a reload must still find it
if (location.search) history.replaceState(null, '', '/test');
if (!CODE) home(); else (async () => { for (let i = 0; i < 3; i++) { try { load(await call('getState')); return; } catch (e) { await wait(1500); } } app.innerHTML = plain('تعذّر فتح الصفحة', 'تحقق من الاتصال وأعد تحميل الصفحة.'); })();
