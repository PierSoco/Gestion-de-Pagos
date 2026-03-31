/* ============================================================
   PayFlow — panel-admin.js
   ============================================================ */
'use strict';

let incomeChart=null, chartData={ARS:[],USD:[]}, curCurrency='ARS';

// ── Init ───────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  loadDashboard();
  loadClients();
  loadPayments();
  loadContracts();
  loadInvoices();
  loadAlerts();
  setupPayClientWatch();
});

// ── DASHBOARD ──────────────────────────────────
async function loadDashboard() {
  try {
    const d = await api('backend/dashboard/summary.php');
    // KPIs
    document.getElementById('k-month').textContent     = fmt(d.income_month||0, d.default_currency);
    document.getElementById('k-today').textContent     = fmt(d.income_today||0, d.default_currency);
    document.getElementById('k-debt').textContent      = fmt(d.total_debt||0,   d.default_currency);
    document.getElementById('k-clients').textContent   = d.active_clients||0;
    document.getElementById('k-today-n').textContent   = `${d.payments_today||0} pagos`;
    document.getElementById('k-debt-n').textContent    = `${d.debt_clients||0} clientes`;
    document.getElementById('k-clients-n').textContent = `+${d.new_clients_month||0} este mes`;

    const diff = d.income_month_diff??0;
    const diffEl = document.getElementById('k-month-diff');
    diffEl.textContent = (diff>=0?'+':'')+diff+'% vs mes anterior';
    diffEl.className = 'kpi-diff '+(diff>=0?'up':'down');
    document.querySelectorAll('.kpi').forEach(k=>k.classList.remove('skeleton'));

    // Gráfico
    chartData = { ARS: d.chart_ars||[], USD: d.chart_usd||[] };
    buildChart(curCurrency);

    // Listas
    renderUpcoming(d.upcoming||[]);
    renderOverdue(d.overdue||[]);
    renderRecent(d.recent_payments||[]);

    // Badge alertas
    if (d.unread_alerts) {
      const b = document.getElementById('alerts-badge');
      b.textContent = d.unread_alerts; b.hidden = false;
    }
  } catch(e) { console.error(e); }
}

function buildChart(code) {
  const d   = chartData[code]||[];
  const ctx = document.getElementById('income-chart').getContext('2d');
  if (incomeChart) incomeChart.destroy();
  incomeChart = new Chart(ctx, {
    type:'bar',
    data:{ labels:d.map(r=>r.month), datasets:[{ label:'Ingresos', data:d.map(r=>r.total), backgroundColor:'rgba(26,107,74,.14)', borderColor:'#1a6b4a', borderWidth:1.5, borderRadius:6, borderSkipped:false }]},
    options:{ responsive:true, maintainAspectRatio:false,
      plugins:{ legend:{display:false}, tooltip:{callbacks:{label:c=>' '+fmt(c.raw,code)}} },
      scales:{ x:{grid:{display:false},ticks:{font:{family:'DM Sans',size:11},color:'#9ca3a0'}},
               y:{grid:{color:'rgba(0,0,0,.05)'},ticks:{font:{family:'DM Sans',size:11},color:'#9ca3a0',callback:v=>fmt(v,code)}} }
    }
  });
}
window.switchCurrency = function(code, btn) {
  curCurrency = code;
  document.querySelectorAll('.chip').forEach(b=>b.classList.remove('active'));
  btn.classList.add('active');
  buildChart(code);
};

function renderUpcoming(items) {
  const el = document.getElementById('upcoming-list');
  document.getElementById('upcoming-pill').textContent = items.length;
  if (!items.length) return;
  el.innerHTML = items.slice(0,8).map(i => {
    const d=daysUntil(i.due_date);
    const cls = d<=2?'badge-danger':d<=7?'badge-warn':'badge-neutral';
    const lbl = d<0?`Venció hace ${Math.abs(d)}d`:d===0?'Vence hoy':`En ${d} días`;
    return `<div class="list-item">
      <div><div class="li-name">${esc(i.client_name)}</div><div class="li-sub">${fmtDate(i.due_date)}</div></div>
      <div style="text-align:right"><div class="li-amount">${fmt(i.amount,i.currency)}</div><div class="li-badge ${cls}">${lbl}</div></div>
    </div>`;
  }).join('');
}

function renderOverdue(items) {
  const el = document.getElementById('overdue-list');
  if (!items.length) return;
  el.innerHTML = items.slice(0,8).map(i=>`
    <div class="list-item">
      <div><div class="li-name">${esc(i.client_name)}</div><div class="li-sub" style="color:var(--danger)">${i.days_overdue}d de mora</div></div>
      <div class="li-amount" style="color:var(--danger)">${fmt(i.total_owed,i.currency)}</div>
    </div>`).join('');
}

function renderRecent(items) {
  const el = document.getElementById('recent-payments');
  if (!items.length) return;
  const ml = {mercadopago:'MercadoPago',stripe:'Stripe',cash:'Efectivo',bank_transfer:'Transferencia',check:'Cheque',other:'Otro'};
  el.innerHTML = items.slice(0,8).map(p=>`
    <div class="list-item">
      <div><div class="li-name">${esc(p.client_name)}</div><div class="li-sub">${ml[p.method]||p.method}</div></div>
      <div style="text-align:right"><div class="li-amount" style="color:var(--success)">+${fmt(p.amount,p.currency)}</div><div class="li-sub">${fmtDate((p.paid_at||'').split('T')[0]||(p.paid_at||'').split(' ')[0])}</div></div>
    </div>`).join('');
}

// ── CLIENTES ───────────────────────────────────
let allClients=[];
async function loadClients() {
  try {
    const d = await api('backend/admin/clients.php?action=list');
    allClients = d.clients||[];
    renderClients(allClients);
  } catch(e) {}
}
function renderClients(list) {
  const tb = document.getElementById('clients-tbody');
  if (!list.length) { tb.innerHTML='<tr><td colspan="5" class="td-loading">Sin clientes registrados</td></tr>'; return; }
  const smap = {active:'Activo',overdue:'En mora',inactive:'Inactivo'};
  const cmap = {active:'status-active',overdue:'status-overdue',inactive:'status-inactive'};
  tb.innerHTML = list.map(c=>`
    <tr>
      <td><strong>${esc(c.name)}</strong><br><span style="font-size:12px;color:var(--ink-4)">${c.phone||'—'}</span></td>
      <td>${esc(c.email||'—')}</td>
      <td><span class="status ${cmap[c.status]||''}">${smap[c.status]||c.status}</span></td>
      <td>${c.total_owed>0?`<span style="color:var(--danger);font-weight:500">${fmt(c.total_owed,'ARS')}</span>`:'—'}</td>
      <td>
        <button class="btn-primary btn-sm" onclick="viewClient('${c.id}')">Ver</button>
        <button class="btn-ghost btn-sm" onclick="editClient('${c.id}')">Editar</button>
        <button class="btn-ghost btn-sm" style="color:var(--danger)" onclick="toggleClientStatus('${c.id}','${c.status}')">
          ${c.status==='inactive'?'Activar':'Desactivar'}
        </button>
      </td>
    </tr>`).join('');
  document.getElementById('clients-footer').textContent = `${list.length} cliente${list.length!==1?'s':''}`;
}
window.filterClients = function(q) {
  const search = (q??document.getElementById('clients-search').value).toLowerCase();
  const status = document.getElementById('clients-status-filter').value;
  const filtered = allClients.filter(c =>
    (!search || c.name.toLowerCase().includes(search) || (c.email||'').toLowerCase().includes(search)) &&
    (!status || c.status===status)
  );
  renderClients(filtered);
};
window.viewClient = function(id) { window.location.href='client-detail.php?id='+id; };
window.editClient = function(id) { toast('Editor de cliente próximamente','ok'); };
window.toggleClientStatus = async function(id, status) {
  try {
    await api('backend/admin/clients.php', {method:'POST',body:JSON.stringify({action:'toggle_status',id,status})});
    toast('Estado actualizado'); loadClients();
  } catch(e) { toast(e.message,'err'); }
};
window.submitClient = async function(e) {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target));
  try {
    await api('backend/admin/clients.php', {method:'POST',body:JSON.stringify({action:'create',...data})});
    toast('Cliente creado'); closeModal('modal-new-client'); e.target.reset(); loadClients();
  } catch(err) { toast(err.message,'err'); }
};

// ── PAGOS ──────────────────────────────────────
async function loadPayments() {
  try {
    const d = await api('backend/admin/payments.php?action=list');
    renderPayments(d.payments||[]);
  } catch(e) {}
}
function renderPayments(list) {
  const tb = document.getElementById('payments-tbody');
  if (!list.length) { tb.innerHTML='<tr><td colspan="7" class="td-loading">Sin pagos registrados</td></tr>'; return; }
  const ml={mercadopago:'MercadoPago',stripe:'Stripe',cash:'Efectivo',bank_transfer:'Transferencia',check:'Cheque',other:'Otro'};
  tb.innerHTML = list.map(p=>`
    <tr>
      <td>${fmtDate((p.paid_at||'').split('T')[0])}</td>
      <td>${esc(p.client_name)}</td>
      <td style="font-size:12.5px;color:var(--ink-3)">${esc(p.concept||'—')}</td>
      <td>${ml[p.method]||p.method}</td>
      <td style="font-weight:500;color:var(--success)">+${fmt(p.amount,p.currency)}</td>
      <td><span class="status status-${p.status}">${p.status==='completed'?'Completado':'Pendiente'}</span></td>
      <td>${p.receipt_url?`<a href="${p.receipt_url}" target="_blank" class="lnk">Descargar</a>`:'—'}</td>
    </tr>`).join('');
  document.getElementById('payments-footer').textContent = `${list.length} pago${list.length!==1?'s':''}`;
}

function setupPayClientWatch() {
  const clientSel = document.getElementById('pay-client');
  if (!clientSel) return;
  // Cargar clientes al abrir modal de pago
  document.getElementById('modal-payment')?.addEventListener('click', async e => {
    if (clientSel.options.length > 1) return;
    try {
      const d = await api('backend/admin/clients.php?action=list');
      (d.clients||[]).forEach(c => {
        const o = document.createElement('option'); o.value=c.id; o.textContent=c.name;
        clientSel.appendChild(o);
      });
    } catch(_) {}
  });

  clientSel.addEventListener('change', async function() {
    const instSel = document.getElementById('pay-installment');
    instSel.innerHTML = '<option value="">Seleccionar cuota…</option>';
    if (!this.value) return;
    try {
      const d = await api(`backend/admin/installments.php?action=pending&client_id=${this.value}`);
      (d.installments||[]).forEach(i => {
        const o = document.createElement('option'); o.value=i.id;
        o.textContent = `Cuota ${i.number} — ${fmtDate(i.due_date)} — ${fmt(i.amount,i.currency)}`;
        instSel.appendChild(o);
      });
    } catch(_) {}
  });
}

window.togglePayType = function(val) {
  document.getElementById('pay-installment-row').style.display = val==='installment'?'flex':'none';
};

window.submitPayment = async function(e) {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target));
  try {
    await api('backend/admin/payments.php', {method:'POST',body:JSON.stringify({action:'create',...data})});
    toast('Pago registrado y comprobante enviado'); closeModal('modal-payment'); e.target.reset();
    loadDashboard(); loadPayments();
  } catch(err) { toast(err.message,'err'); }
};

// ── CONTRATOS ──────────────────────────────────
async function loadContracts() {
  try {
    const d = await api('backend/admin/contracts.php?action=list');
    const tb = document.getElementById('contracts-tbody');
    const list = d.contracts||[];
    if (!list.length) { tb.innerHTML='<tr><td colspan="6" class="td-loading">Sin contratos</td></tr>'; return; }
    const smap={active:'Activo',paused:'Pausado',cancelled:'Cancelado',completed:'Completado'};
    const cmap={active:'status-active',paused:'status-pending',cancelled:'status-inactive',completed:'status-paid'};
    tb.innerHTML = list.map(c=>`
      <tr>
        <td><strong>${esc(c.client_name)}</strong></td>
        <td>${esc(c.plan_name)}</td>
        <td>${fmtDate(c.start_date)}</td>
        <td><span style="font-size:13px">${c.paid_installments}/${c.total_installments}</span></td>
        <td><span class="status ${cmap[c.status]||''}">${smap[c.status]||c.status}</span></td>
        <td>
          <button class="btn-ghost btn-sm" onclick="viewContract('${c.id}')">Ver cuotas</button>
          ${c.status==='active'?`<button class="btn-ghost btn-sm" onclick="pauseContract('${c.id}')">Pausar</button>`:''}
        </td>
      </tr>`).join('');
  } catch(e) {}
}
window.viewContract  = (id) => toast('Vista de cuotas próximamente');
window.pauseContract = async (id) => {
  try { await api('backend/admin/contracts.php',{method:'POST',body:JSON.stringify({action:'pause',id})}); toast('Contrato pausado'); loadContracts(); }
  catch(e){ toast(e.message,'err'); }
};

// ── FACTURAS ───────────────────────────────────
async function loadInvoices() {
  try {
    const d = await api('backend/admin/invoices.php?action=list');
    const tb = document.getElementById('invoices-tbody');
    const list = d.invoices||[];
    if (!list.length) { tb.innerHTML='<tr><td colspan="7" class="td-loading">Sin facturas</td></tr>'; return; }
    const smap={draft:'Borrador',sent:'Enviada',paid:'Pagada',overdue:'Vencida',cancelled:'Cancelada'};
    const cmap={draft:'status-draft',sent:'status-sent',paid:'status-paid',overdue:'status-overdue',cancelled:'status-inactive'};
    tb.innerHTML = list.map(i=>`
      <tr>
        <td style="font-weight:500">${esc(i.number)}</td>
        <td>${esc(i.client_name)}</td>
        <td>${fmtDate(i.issued_at)}</td>
        <td>${i.due_date?fmtDate(i.due_date):'—'}</td>
        <td style="font-weight:500">${fmt(i.total,i.currency)}</td>
        <td><span class="status ${cmap[i.status]||''}">${smap[i.status]||i.status}</span></td>
        <td>
          <button class="btn-ghost btn-sm" onclick="previewInvoice('${i.id}')">Ver</button>
          ${i.status==='draft'?`<button class="btn-primary btn-sm" onclick="sendInvoice('${i.id}')">Enviar</button>`:''}
          ${i.pdf_url?`<a href="${i.pdf_url}" target="_blank" class="btn-ghost btn-sm" style="text-decoration:none">PDF</a>`:''}
        </td>
      </tr>`).join('');
  } catch(e) {}
}
window.previewInvoice = (id) => toast('Vista previa próximamente');
window.sendInvoice = async (id) => {
  try { await api('backend/admin/invoices.php',{method:'POST',body:JSON.stringify({action:'send',id})}); toast('Factura enviada al cliente'); loadInvoices(); }
  catch(e){ toast(e.message,'err'); }
};

// ── ALERTAS ────────────────────────────────────
window.loadAlerts = async function() {
  try {
    const unread = document.getElementById('alerts-unread-only')?.checked;
    const type   = document.getElementById('alerts-type-filter')?.value;
    const d = await api(`backend/admin/alerts.php?action=list${unread?'&unread=1':''}${type?'&type='+type:''}`);
    const el = document.getElementById('alerts-list');
    const list = d.alerts||[];
    if (!list.length) { el.innerHTML='<div class="empty-st" style="padding:40px"><span>Sin alertas pendientes ✓</span></div>'; return; }
    const tmap={payment_received:'Pago recibido',payment_overdue:'Pago vencido',installment_due_soon:'Vencimiento próximo',invoice_sent:'Factura enviada',invoice_overdue:'Factura vencida',contract_expiring:'Contrato por vencer',receipt_sent:'Comprobante enviado'};
    el.innerHTML = list.map(a=>`
      <div class="alert-item ${!a.read_at?'unread':''}" onclick="markAlertRead('${a.id}',this)">
        <div class="alert-dot ${a.read_at?'read':''}"></div>
        <div>
          <div class="alert-title">${tmap[a.type]||a.type}</div>
          <div class="alert-msg">${esc(a.message)}</div>
          <div class="alert-time">${fmtDate(a.created_at?.split('T')[0])}</div>
        </div>
      </div>`).join('');
  } catch(e) {}
};
window.markAlertRead = async function(id, el) {
  try { await api('backend/admin/alerts.php',{method:'POST',body:JSON.stringify({action:'mark_read',id})}); el.classList.remove('unread'); el.querySelector('.alert-dot')?.classList.add('read'); }
  catch(_) {}
};

// ── SETTINGS ───────────────────────────────────
window.saveTenant = async function(e) {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target));
  try { await api('backend/admin/settings.php',{method:'POST',body:JSON.stringify({action:'update_tenant',...data})}); toast('Cambios guardados'); }
  catch(err){ toast(err.message,'err'); }
};
window.saveProfile = async function(e) {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target));
  try { await api('backend/admin/settings.php',{method:'POST',body:JSON.stringify({action:'update_profile',...data})}); toast('Perfil actualizado'); }
  catch(err){ toast(err.message,'err'); }
};

// ════════════════════════════════════════════════
// MIS NEGOCIOS
// ════════════════════════════════════════════════
let allBusinesses  = [];
let activeTenantId = null;

async function loadBusinesses() {
  try {
    const d = await api('backend/admin/businesses.php?action=list');
    allBusinesses = d.tenants || [];
    renderBusinesses(allBusinesses);

    // Detectar negocio activo actual
    activeTenantId = CURRENT_USER.tenant_id;

    const badge = document.getElementById('badge-businesses');
    if (badge && allBusinesses.length > 1) {
      badge.textContent = allBusinesses.length;
      badge.hidden = false;
    }

    // Actualizar barra de negocio activo
    updateActiveBusinessBar();
  } catch(e) { console.error('Businesses error:', e); }
}

function renderBusinesses(list) {
  const grid = document.getElementById('businesses-grid');
  if (!list || !list.length) {
    grid.innerHTML = '<div class="empty-st" style="grid-column:1/-1;padding:40px"><span>No tenés negocios asignados aún</span></div>';
    return;
  }

  grid.innerHTML = list.map(t => {
    const isActive = t.id === activeTenantId;
    const initial  = t.name.charAt(0).toUpperCase();
    const roleLbl  = t.admin_role === 'owner' ? 'Propietario' : 'Asociado';
    const roleCls  = t.admin_role === 'owner' ? 'biz-role-owner' : 'biz-role-associate';
    const symbol   = t.symbol || '$';
    const income   = parseFloat(t.income_month || 0).toLocaleString('es-AR', {minimumFractionDigits:0});

    return `
    <div class="biz-card${isActive ? ' active-biz' : ''}" id="biz-card-${t.id}">
      <div class="biz-card-top">
        <div class="biz-logo">${initial}</div>
        <span class="biz-role-badge ${roleCls}">${roleLbl}</span>
      </div>
      <div class="biz-name">${esc(t.name)}</div>
      <div class="biz-email">${esc(t.email || '')}</div>
      <div class="biz-stats">
        <div>
          <div class="biz-stat-val">${t.client_count || 0}</div>
          <div class="biz-stat-lbl">Clientes</div>
        </div>
        <div>
          <div class="biz-stat-val">${t.contract_count || 0}</div>
          <div class="biz-stat-lbl">Contratos</div>
        </div>
        <div>
          <div class="biz-stat-val">${symbol} ${income}</div>
          <div class="biz-stat-lbl">Este mes</div>
        </div>
        <div>
          <div class="biz-stat-val">
            <span class="status ${parseInt(t.active) ? 'status-active' : 'status-inactive'}" style="font-size:11px">
              ${parseInt(t.active) ? 'Activo' : 'Suspendido'}
            </span>
          </div>
          <div class="biz-stat-lbl">Estado</div>
        </div>
      </div>
      ${isActive
        ? `<button class="btn-switch-biz active-biz-btn" disabled>
             <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
             Negocio activo
           </button>`
        : `<button class="btn-switch-biz" onclick="switchBusiness('${t.id}','${esc(t.name)}')">
             <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
             Cambiar a este negocio
           </button>`
      }
    </div>`;
  }).join('');
}

function updateActiveBusinessBar() {
  const biz = allBusinesses.find(t => t.id === activeTenantId) || allBusinesses[0];
  if (!biz) return;
  const nameEl = document.getElementById('active-business-name');
  const roleEl = document.getElementById('active-business-role');
  if (nameEl) nameEl.textContent = biz.name;
  if (roleEl) roleEl.textContent = biz.admin_role === 'owner' ? 'Propietario' : 'Asociado';
}

window.switchBusiness = async function(tenantId, name) {
  try {
    await api(`backend/admin/businesses.php?action=switch&tenant_id=${tenantId}`);
    activeTenantId = tenantId;
    CURRENT_USER.tenant_id = tenantId;
    toast(`Negocio activo: ${name}`);
    renderBusinesses(allBusinesses);
    updateActiveBusinessBar();
    // Recargar dashboard con datos del nuevo negocio
    loadDashboard();
    loadClients();
    loadPayments();
    loadContracts();
    loadInvoices();
  } catch(e) { toast(e.message, 'err'); }
};

// Cargar negocios cuando se navega a esa sección
document.querySelector('.nav-item[data-page="businesses"]')?.addEventListener('click', () => {
  if (!allBusinesses.length) loadBusinesses();
});

// ════════════════════════════════════════════════
// MODAL MODIFICAR PAGO
// ════════════════════════════════════════════════
let modInstallments = [];
let selectedModType = null;
let selectedInstallment = null;

window.openModifyPayment = async function() {
  // Limpiar estado
  selectedModType = null;
  selectedInstallment = null;
  document.getElementById('modify-step-2').style.display = 'none';
  document.getElementById('inst-detail').style.display = 'none';
  document.getElementById('modify-inst-row').style.display = 'none';
  document.querySelectorAll('.mod-type-btn').forEach(b => b.classList.remove('active'));
  document.querySelectorAll('.mod-fields').forEach(f => f.style.display = 'none');
  const errEl = document.getElementById('err-modify');
  if (errEl) { errEl.style.display = 'none'; errEl.classList.remove('visible'); }

  // Cargar clientes en el select
  const sel = document.getElementById('modify-client');
  sel.innerHTML = '<option value="">Cargando clientes…</option>';
  try {
    const d = await api('backend/admin/clients.php?action=list');
    sel.innerHTML = '<option value="">Seleccionar cliente…</option>';
    (d.clients||[]).forEach(c => {
      const o = document.createElement('option');
      o.value = c.id; o.textContent = c.name;
      sel.appendChild(o);
    });
  } catch(_) {
    sel.innerHTML = '<option value="">Error al cargar clientes</option>';
  }
  openModal('modal-modify-payment');
};

window.loadClientInstallments = async function(clientId) {
  const instSel = document.getElementById('modify-installment');
  const instRow = document.getElementById('modify-inst-row');
  const detail  = document.getElementById('inst-detail');
  const step2   = document.getElementById('modify-step-2');

  detail.style.display = 'none';
  step2.style.display  = 'none';
  selectedInstallment  = null;

  if (!clientId) { instRow.style.display = 'none'; return; }

  instSel.innerHTML = '<option value="">Cargando cuotas…</option>';
  instRow.style.display = 'flex';
  try {
    const d = await api(`backend/admin/installments.php?action=pending&client_id=${clientId}`);
    modInstallments = d.installments || [];
    instSel.innerHTML = '<option value="">Seleccionar cuota…</option>';
    modInstallments.forEach(i => {
      const o = document.createElement('option');
      o.value = i.id;
      o.textContent = `Cuota ${i.number} — ${fmtDate(i.due_date)} — ${fmt(i.amount, i.currency)}`;
      o.dataset.inst = JSON.stringify(i);
      instSel.appendChild(o);
    });
    if (!modInstallments.length) {
      instSel.innerHTML = '<option value="">Sin cuotas pendientes</option>';
    }
  } catch(_) {}
};

window.showInstallmentDetail = function(instId) {
  const detail = document.getElementById('inst-detail');
  const step2  = document.getElementById('modify-step-2');
  if (!instId) { detail.style.display = 'none'; step2.style.display = 'none'; return; }

  selectedInstallment = modInstallments.find(i => i.id === instId);
  if (!selectedInstallment) return;

  const statusMap = { pending:'Pendiente', overdue:'Vencida', partial:'Parcial' };
  detail.innerHTML = `
    <strong>Plan:</strong> ${esc(selectedInstallment.plan_name || '—')} &nbsp;|&nbsp;
    <strong>Cuota:</strong> ${selectedInstallment.number} &nbsp;|&nbsp;
    <strong>Monto actual:</strong> ${fmt(selectedInstallment.amount, selectedInstallment.currency)} &nbsp;|&nbsp;
    <strong>Vence:</strong> ${fmtDate(selectedInstallment.due_date)} &nbsp;|&nbsp;
    <strong>Estado:</strong> ${statusMap[selectedInstallment.status] || selectedInstallment.status}
  `;
  detail.style.display = 'block';
  step2.style.display  = 'block';
};

window.selectModType = function(type, btn) {
  selectedModType = type;
  document.querySelectorAll('.mod-type-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  document.querySelectorAll('.mod-fields').forEach(f => f.style.display = 'none');
  const fields = document.getElementById('mod-fields-' + type);
  if (fields) fields.style.display = 'block';
  // Limpiar preview
  updatePreview();
};

function updatePreview() {
  if (!selectedInstallment || !selectedModType) return;
  const orig = parseFloat(selectedInstallment.amount);
  const cur  = selectedInstallment.currency;

  if (selectedModType === 'increase') {
    const type = document.getElementById('inc-type')?.value;
    const val  = parseFloat(document.getElementById('inc-value')?.value || 0);
    if (!val) return;
    const newAmt = type === 'percent' ? orig * (1 + val/100) : orig + val;
    const preview = document.getElementById('preview-increase');
    if (preview) {
      preview.textContent = `${fmt(orig,cur)} → ${fmt(newAmt,cur)} (+${fmt(newAmt-orig,cur)})`;
      preview.className = 'mod-preview positive';
    }
  }
  if (selectedModType === 'discount') {
    const type = document.getElementById('disc-type')?.value;
    const val  = parseFloat(document.getElementById('disc-value')?.value || 0);
    if (!val) return;
    const newAmt = type === 'percent' ? orig * (1 - val/100) : orig - val;
    const preview = document.getElementById('preview-discount');
    if (preview) {
      preview.textContent = `${fmt(orig,cur)} → ${fmt(Math.max(0,newAmt),cur)} (-${fmt(Math.min(orig,val),cur)})`;
      preview.className = 'mod-preview negative';
    }
  }
}

// Listeners para preview en tiempo real
['inc-type','inc-value','disc-type','disc-value'].forEach(id => {
  document.getElementById(id)?.addEventListener('input', updatePreview);
  document.getElementById(id)?.addEventListener('change', updatePreview);
});

window.applyModification = async function() {
  const errEl = document.getElementById('err-modify');
  errEl.style.display = 'none'; errEl.classList.remove('visible');

  if (!selectedInstallment) { showModError('Seleccioná una cuota primero'); return; }
  if (!selectedModType)     { showModError('Seleccioná el tipo de modificación'); return; }

  const reason = document.getElementById('mod-reason')?.value || '';
  let payload = { action: selectedModType, id: selectedInstallment.id, reason };

  if (selectedModType === 'increase') {
    const val = parseFloat(document.getElementById('inc-value')?.value);
    if (!val || val <= 0) { showModError('Ingresá un valor válido'); return; }
    payload.calc_type = document.getElementById('inc-type')?.value;
    payload.value     = val;
  }
  if (selectedModType === 'discount') {
    const val = parseFloat(document.getElementById('disc-value')?.value);
    if (!val || val <= 0) { showModError('Ingresá un valor válido'); return; }
    payload.calc_type = document.getElementById('disc-type')?.value;
    payload.value     = val;
  }
  if (selectedModType === 'date_change') {
    const newDate = document.getElementById('new-due-date')?.value;
    if (!newDate) { showModError('Seleccioná la nueva fecha'); return; }
    payload.new_date = newDate;

    // Aplicar a todas las cuotas del contrato si está marcado
    if (document.getElementById('apply-all-dates')?.checked) {
      const origDate = new Date(selectedInstallment.due_date);
      const nextDate = new Date(newDate);
      const diffMs   = nextDate - origDate;
      const diffDays = Math.round(diffMs / 86400000);
      payload = {
        action: 'bulk', id: selectedInstallment.id,
        contract_id: selectedInstallment.contract_id,
        sub_action: 'date_shift', days: diffDays, reason
      };
    }
  }

  const btn = document.getElementById('btn-apply-mod');
  btn.disabled = true; btn.textContent = 'Aplicando…';

  try {
    const r = await api('backend/admin/payment-actions.php', {
      method: 'POST', body: JSON.stringify(payload)
    });
    toast(r.message || 'Cambio aplicado');
    closeModal('modal-modify-payment');
    loadDashboard();
    loadPayments();
    loadContracts();
  } catch(e) {
    showModError(e.message);
  } finally {
    btn.disabled = false; btn.textContent = 'Aplicar cambio';
  }
};

function showModError(msg) {
  const el = document.getElementById('err-modify');
  el.textContent = msg;
  el.style.display = 'block';
  el.classList.add('visible');
}

// ════════════════════════════════════════════════
// MODAL NUEVO CONTRATO — cargar planes
// ════════════════════════════════════════════════
// Abrir modal de nuevo contrato: siempre recarga datos
window.openNewContractModal = async function() {
  // Limpiar selects
  const ncClient = document.getElementById('nc-client');
  const ncPlan   = document.getElementById('nc-plan');
  const detail   = document.getElementById('plan-detail');
  const errEl    = document.getElementById('err-new-contract');
  ncClient.innerHTML = '<option value="">Cargando clientes…</option>';
  ncPlan.innerHTML   = '<option value="">Cargando planes…</option>';
  if (detail) detail.style.display = 'none';
  if (errEl)  { errEl.textContent=''; errEl.style.display='none'; }
  document.getElementById('nc-start').valueAsDate = new Date();

  openModal('modal-new-contract');

  // Cargar clientes
  try {
    const dc = await api('backend/admin/clients.php?action=list');
    ncClient.innerHTML = '<option value="">Seleccionar cliente…</option>';
    (dc.clients||[]).forEach(c => {
      const o = document.createElement('option'); o.value=c.id; o.textContent=c.name;
      ncClient.appendChild(o);
    });
    if (!dc.clients?.length) {
      ncClient.innerHTML = '<option value="">Sin clientes — creá uno primero</option>';
    }
  } catch(e) { ncClient.innerHTML = '<option value="">Error al cargar clientes</option>'; }

  // Cargar planes
  try {
    const dp = await api('backend/admin/plans.php?action=list');
    ncPlan.innerHTML = '<option value="">Seleccionar plan…</option>';
    if (!dp.plans?.length) {
      ncPlan.innerHTML = '<option value="">Sin planes — creá uno primero</option>';
      // Mostrar botón para crear plan inline
      const planRow = ncPlan.closest('.field');
      if (planRow && !planRow.querySelector('.btn-new-plan-inline')) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn-ghost btn-sm btn-new-plan-inline';
        btn.style.marginTop = '6px';
        btn.innerHTML = '+ Crear nuevo plan';
        btn.onclick = () => openModal('modal-new-plan');
        planRow.appendChild(btn);
      }
    } else {
      (dp.plans||[]).forEach(p => {
        const o = document.createElement('option'); o.value=p.id;
        o.textContent = `${p.name} — ${p.installments} cuota(s) de ${fmt(p.amount, p.currency)}`;
        o.dataset.plan = JSON.stringify(p);
        ncPlan.appendChild(o);
      });
    }
  } catch(e) { ncPlan.innerHTML = '<option value="">Error al cargar planes</option>'; }
};

window.showPlanDetail = function(planId) {
  const detail = document.getElementById('plan-detail');
  const sel    = document.getElementById('nc-plan');
  const opt    = sel.querySelector(`option[value="${planId}"]`);
  if (!opt || !opt.dataset.plan) { detail.style.display = 'none'; return; }
  const p = JSON.parse(opt.dataset.plan);
  detail.innerHTML = `
    <strong>${esc(p.name)}</strong> — ${p.installments} cuota(s) de
    <strong>${fmt(p.amount, p.currency)}</strong> ${p.billing_cycle || ''}
    ${p.description ? '<br><span style="color:var(--ink-4)">' + esc(p.description) + '</span>' : ''}
  `;
  detail.style.display = 'block';
};

// ── Crear plan ───────────────────────────────
window.submitPlan = async function(e) {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target));
  const btn  = document.getElementById('btn-new-plan');
  const errEl = document.getElementById('err-new-plan');
  errEl.style.display = 'none';
  btn.disabled = true; btn.textContent = 'Creando…';
  try {
    await api('backend/admin/plans.php', { method:'POST', body:JSON.stringify({action:'create',...data}) });
    toast('Plan creado');
    closeModal('modal-new-plan');
    e.target.reset();
    // Reabrir el modal de contrato para que recargue con el nuevo plan
    setTimeout(() => openNewContractModal(), 300);
  } catch(err) {
    errEl.textContent = err.message;
    errEl.style.display = 'block';
  } finally {
    btn.disabled = false; btn.textContent = 'Crear plan';
  }
};

// Cargar negocios al inicio junto con el resto
document.addEventListener('DOMContentLoaded', () => {
  loadBusinesses();
});