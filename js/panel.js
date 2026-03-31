/* ============================================================
   PayFlow — panel.js  (compartido)
   ============================================================ */
'use strict';

// ── Fecha ──────────────────────────────────────
const dateEl = document.getElementById('today-date');
if (dateEl) {
  const s = new Date().toLocaleDateString('es-AR',{weekday:'long',year:'numeric',month:'long',day:'numeric'});
  dateEl.textContent = s.charAt(0).toUpperCase() + s.slice(1);
}

// ── Navegación SPA ─────────────────────────────
function navigate(page) {
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  const t = document.getElementById('page-' + page);
  if (t) t.classList.add('active');
  document.querySelectorAll('.nav-item[data-page]').forEach(n =>
    n.classList.toggle('active', n.dataset.page === page)
  );
  const lbl = document.querySelector(`.nav-item[data-page="${page}"] span:not(.nav-badge)`);
  const tt  = document.getElementById('topbar-title');
  if (tt && lbl) tt.textContent = lbl.textContent;
  if (window.innerWidth <= 860) closeSidebar();
}
document.querySelectorAll('.nav-item[data-page]').forEach(item =>
  item.addEventListener('click', e => { e.preventDefault(); navigate(item.dataset.page); })
);

// ── Sidebar mobile ─────────────────────────────
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
  document.getElementById('sidebar-ov').classList.toggle('open');
}
function closeSidebar() {
  document.getElementById('sidebar')?.classList.remove('open');
  document.getElementById('sidebar-ov')?.classList.remove('open');
}
window.toggleSidebar = toggleSidebar;

// ── Modales ────────────────────────────────────
function openModal(id) { document.getElementById(id)?.classList.add('open'); }
function closeModal(id){ document.getElementById(id)?.classList.remove('open'); }
document.addEventListener('keydown', e => { if(e.key==='Escape') document.querySelectorAll('.modal-bg.open').forEach(m=>m.classList.remove('open')); });
window.openModal  = openModal;
window.closeModal = closeModal;

// ── Tabs (cliente) ─────────────────────────────
function switchTab(tabId, btn) {
  document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.tab').forEach(b => b.classList.remove('active'));
  document.getElementById(tabId)?.classList.add('active');
  btn?.classList.add('active');
}
window.switchTab = switchTab;

// ── API fetch helper ───────────────────────────
async function api(url, opts={}) {
  const res = await fetch(url, {
    headers: { 'X-Requested-With':'XMLHttpRequest', 'Content-Type':'application/json', ...opts.headers },
    ...opts
  });
  if (res.status === 401) { window.location.href = 'login.php?expired=1'; throw new Error('401'); }
  const j = await res.json();
  if (!j.success) throw new Error(j.message || 'Error');
  return j;
}
window.api = api;

// ── Formato moneda ─────────────────────────────
function fmt(amount, code='ARS') {
  return new Intl.NumberFormat('es-AR',{style:'currency',currency:code,minimumFractionDigits:0,maximumFractionDigits:0}).format(amount);
}
function fmtDate(d) {
  if (!d) return '—';
  return new Date(d+'T00:00:00').toLocaleDateString('es-AR',{day:'numeric',month:'short',year:'numeric'});
}
function daysUntil(d) {
  const t=new Date(); t.setHours(0,0,0,0);
  return Math.round((new Date(d+'T00:00:00')-t)/86400000);
}
function esc(s) { return String(s??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
window.fmt=fmt; window.fmtDate=fmtDate; window.daysUntil=daysUntil; window.esc=esc;

// ── Toast ──────────────────────────────────────
function toast(msg, type='ok') {
  const t = document.createElement('div');
  t.className = 'toast toast-'+type;
  t.textContent = msg;
  Object.assign(t.style,{position:'fixed',bottom:'24px',right:'24px',zIndex:999,padding:'12px 18px',borderRadius:'8px',fontSize:'13.5px',fontFamily:'var(--fb)',color:'#fff',background:type==='ok'?'var(--success)':'var(--danger)',boxShadow:'0 4px 16px rgba(0,0,0,.15)',transition:'opacity .3s'});
  document.body.appendChild(t);
  setTimeout(()=>{t.style.opacity='0';setTimeout(()=>t.remove(),350);},3000);
}
window.toast = toast;

window.navigate = navigate;
