/* ============================================================
   PayFlow — panel-client.js
   ============================================================ */
'use strict';

let currentInstallmentId = null;

document.addEventListener('DOMContentLoaded', () => {
  loadAccountSummary();
  loadInstallments();
  loadPaymentHistory();
  loadClientInvoices();
});

// ── RESUMEN DE CUENTA ──────────────────────────
async function loadAccountSummary() {
  try {
    const d = await api('backend/client/summary.php');

    document.getElementById('ac-balance').textContent        = fmt(d.total_balance||0, d.currency);
    document.getElementById('ac-balance-detail').textContent = `${d.pending_count||0} cuota${(d.pending_count||0)!==1?'s':''} pendiente${(d.pending_count||0)!==1?'s':''}`;
    document.getElementById('ac-paid-year').textContent      = fmt(d.paid_year||0, d.currency);
    document.getElementById('ac-paid-count').textContent     = `${d.paid_count||0} pago${(d.paid_count||0)!==1?'s':''} este año`;

    if (d.next_due_amount) {
      document.getElementById('ac-next-due').textContent  = fmt(d.next_due_amount, d.currency);
      document.getElementById('ac-next-date').textContent = `Vence ${fmtDate(d.next_due_date)}`;
    } else {
      document.getElementById('ac-next-due').textContent  = 'Al día ✓';
      document.getElementById('ac-next-date').textContent = 'Sin vencimientos próximos';
    }

    // Badge de cuotas pendientes en el nav
    if (d.pending_count > 0) {
      const b = document.getElementById('pending-badge');
      b.textContent = d.pending_count; b.hidden = false;
    }

    // Cuotas urgentes en dashboard
    renderUrgentInstallments(d.urgent||[]);
    renderRecentClientPayments(d.recent_payments||[]);
  } catch(e) { console.error(e); }
}

function renderUrgentInstallments(items) {
  const el = document.getElementById('urgent-list');
  if (!items.length) return;
  el.innerHTML = items.map(i => {
    const d = daysUntil(i.due_date);
    const cls = d < 0 ? 'badge-danger' : d<=2 ? 'badge-danger' : 'badge-warn';
    const lbl = d < 0 ? `Venció hace ${Math.abs(d)} días` : d===0 ? 'Vence hoy' : `Vence en ${d} días`;
    return `<div class="list-item">
      <div><div class="li-name">${esc(i.plan_name||'Cuota '+i.number)}</div><div class="li-sub">${fmtDate(i.due_date)}</div></div>
      <div style="text-align:right">
        <div class="li-amount" style="color:var(--danger)">${fmt(i.amount,i.currency)}</div>
        <div class="li-badge ${cls}">${lbl}</div>
        <button class="btn-pay" style="margin-top:6px;font-size:11.5px;padding:4px 10px" onclick="openPayModal('${i.id}',${i.amount},'${i.currency}','${esc(i.plan_name||'Cuota '+i.number)}')">Pagar</button>
      </div>
    </div>`;
  }).join('');
}

function renderRecentClientPayments(items) {
  const el = document.getElementById('recent-client-payments');
  if (!items.length) return;
  const ml={mercadopago:'MercadoPago',stripe:'Stripe',cash:'Efectivo',bank_transfer:'Transferencia'};
  el.innerHTML = items.map(p=>`
    <div class="list-item">
      <div><div class="li-name">${esc(p.concept||'Pago')}</div><div class="li-sub">${ml[p.method]||p.method} · ${fmtDate((p.paid_at||'').split('T')[0])}</div></div>
      <div style="text-align:right">
        <div class="li-amount" style="color:var(--success)">+${fmt(p.amount,p.currency)}</div>
        ${p.receipt_url?`<a href="${p.receipt_url}" target="_blank" class="lnk" style="font-size:11.5px">Comprobante</a>`:''}
      </div>
    </div>`).join('');
}

// ── CUOTAS ─────────────────────────────────────
async function loadInstallments() {
  try {
    const d = await api('backend/client/installments.php');
    renderInstallmentTab('inst-pending',  (d.installments||[]).filter(i=>i.status==='pending'));
    renderInstallmentTab('inst-overdue',  (d.installments||[]).filter(i=>i.status==='overdue'));
    renderInstallmentTab('inst-paid',     (d.installments||[]).filter(i=>i.status==='paid'));
  } catch(e) {}
}

function renderInstallmentTab(elId, items) {
  const el = document.getElementById(elId);
  if (!items.length) return;
  const isOverdue = elId === 'inst-overdue';
  const isPaid    = elId === 'inst-paid';
  el.innerHTML = items.map(i=>`
    <div class="inst-card ${isOverdue?'overdue':isPaid?'paid':''}">
      <div>
        <div class="inst-num">Cuota ${i.number} de ${i.total||'?'}</div>
        <div class="inst-plan">${esc(i.plan_name||'—')}</div>
        <div class="inst-date">Vence ${fmtDate(i.due_date)}</div>
      </div>
      <div>
        <div class="inst-amount ${isOverdue?'overdue':''}">${fmt(i.amount,i.currency)}</div>
        <div class="inst-action">
          ${isPaid
            ? `<span class="status status-paid">Pagado</span>${i.receipt_url?`<br><a href="${i.receipt_url}" target="_blank" class="lnk" style="font-size:12px">Comprobante</a>`:''}`
            : `<button class="btn-pay${isOverdue?' ':' secondary'}" onclick="openPayModal('${i.id}',${i.amount},'${i.currency}','Cuota ${i.number}')">
                ${isOverdue?'⚠ Pagar ahora':'Pagar'}
               </button>`
          }
        </div>
      </div>
    </div>`).join('');
}

// ── HISTORIAL ──────────────────────────────────
async function loadPaymentHistory() {
  try {
    const month  = document.getElementById('history-month')?.value||'';
    const method = document.getElementById('history-method')?.value||'';
    const d = await api(`backend/client/payments.php?month=${month}&method=${method}`);
    const tb = document.getElementById('history-tbody');
    const list = d.payments||[];
    if (!list.length) { tb.innerHTML='<tr><td colspan="5" class="td-loading">Sin pagos en el período</td></tr>'; return; }
    const ml={mercadopago:'MercadoPago',stripe:'Stripe',cash:'Efectivo',bank_transfer:'Transferencia',check:'Cheque',other:'Otro'};
    tb.innerHTML = list.map(p=>`
      <tr>
        <td>${fmtDate((p.paid_at||'').split('T')[0])}</td>
        <td>${esc(p.concept||'—')}</td>
        <td>${ml[p.method]||p.method}</td>
        <td style="font-weight:500;color:var(--success)">+${fmt(p.amount,p.currency)}</td>
        <td>${p.receipt_url?`<a href="${p.receipt_url}" target="_blank" class="lnk">Descargar</a>`:'—'}</td>
      </tr>`).join('');
  } catch(e) {}
}

document.getElementById('history-month')?.addEventListener('change',  loadPaymentHistory);
document.getElementById('history-method')?.addEventListener('change', loadPaymentHistory);

// ── FACTURAS ───────────────────────────────────
async function loadClientInvoices() {
  try {
    const status = document.getElementById('client-invoices-status')?.value||'';
    const month  = document.getElementById('client-invoices-month')?.value||'';
    const d = await api(`backend/client/invoices.php?status=${status}&month=${month}`);
    const tb = document.getElementById('client-invoices-tbody');
    const list = d.invoices||[];
    if (!list.length) { tb.innerHTML='<tr><td colspan="6" class="td-loading">Sin facturas</td></tr>'; return; }
    const smap={draft:'Borrador',sent:'Pendiente',paid:'Pagada',overdue:'Vencida'};
    const cmap={draft:'status-draft',sent:'status-sent',paid:'status-paid',overdue:'status-overdue'};
    tb.innerHTML = list.map(i=>`
      <tr>
        <td style="font-weight:500">${esc(i.number)}</td>
        <td>${fmtDate(i.issued_at)}</td>
        <td>${i.due_date?fmtDate(i.due_date):'—'}</td>
        <td style="font-weight:500">${fmt(i.total,i.currency)}</td>
        <td><span class="status ${cmap[i.status]||''}">${smap[i.status]||i.status}</span></td>
        <td>
          ${i.pdf_url?`<a href="${i.pdf_url}" target="_blank" class="lnk">Descargar PDF</a>`:'—'}
          ${(i.status==='sent'||i.status==='overdue')?`<button class="btn-pay" style="margin-left:8px;font-size:12px;padding:4px 10px" onclick="openPayModal('${i.id}',${i.total},'${i.currency}','Factura ${esc(i.number)}')">Pagar</button>`:''}
        </td>
      </tr>`).join('');
  } catch(e) {}
}

document.getElementById('client-invoices-status')?.addEventListener('change', loadClientInvoices);
document.getElementById('client-invoices-month')?.addEventListener('change',  loadClientInvoices);

// ── PAGO ONLINE ────────────────────────────────
window.openPayModal = function(id, amount, currency, concept) {
  currentInstallmentId = id;
  const summary = document.getElementById('pay-inst-summary');
  if (summary) {
    summary.innerHTML = `
      <div style="font-size:13px;color:var(--ink-3);margin-bottom:4px">Concepto</div>
      <div style="font-size:15px;font-weight:500;color:var(--ink);margin-bottom:10px">${esc(concept)}</div>
      <div style="font-size:13px;color:var(--ink-3);margin-bottom:4px">Monto a pagar</div>
      <div style="font-family:var(--fd);font-size:28px;color:var(--accent)">${fmt(amount,currency)}</div>`;
  }
  openModal('modal-pay-installment');
};

window.payOnline = async function(gateway) {
  if (!currentInstallmentId) return;
  try {
    const d = await api('backend/client/pay-online.php', {
      method:'POST',
      body: JSON.stringify({id: currentInstallmentId, gateway})
    });
    // Redirigir al checkout del gateway
    if (d.redirect_url) window.location.href = d.redirect_url;
    else toast('Error generando el link de pago','err');
  } catch(e){ toast(e.message,'err'); }
};
