/* ============================================================
   PayFlow — dashboard.js
   Navegación SPA, carga de KPIs y gráfico
   ============================================================ */

'use strict';

// ──────────────────────────────────────────────
// Navegación entre páginas (SPA sin recarga)
// ──────────────────────────────────────────────
function navigate(page) {
  // Páginas
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  const target = document.getElementById('page-' + page);
  if (target) target.classList.add('active');

  // Nav items
  document.querySelectorAll('.nav-item').forEach(n => {
    n.classList.toggle('active', n.dataset.page === page);
  });

  // Topbar title
  const label = document.querySelector(`.nav-item[data-page="${page}"] span:not(.nav-badge)`);
  const topbarTitle = document.querySelector('.topbar-title');
  if (topbarTitle && label) topbarTitle.textContent = label.textContent;

  // Cerrar sidebar en mobile
  if (window.innerWidth <= 860) closeSidebar();
}

// Vincular nav items
document.querySelectorAll('.nav-item[data-page]').forEach(item => {
  item.addEventListener('click', e => {
    e.preventDefault();
    navigate(item.dataset.page);
  });
});

// ──────────────────────────────────────────────
// Sidebar mobile
// ──────────────────────────────────────────────
function toggleSidebar() {
  const s = document.getElementById('sidebar');
  const o = document.getElementById('sidebar-overlay');
  const open = s.classList.toggle('open');
  o.classList.toggle('open', open);
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('sidebar-overlay').classList.remove('open');
}
window.toggleSidebar = toggleSidebar;

// ──────────────────────────────────────────────
// Fecha en el header
// ──────────────────────────────────────────────
(function setDate() {
  const el = document.getElementById('dashboard-date');
  if (!el) return;
  const opts = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
  const str  = new Date().toLocaleDateString('es-AR', opts);
  el.textContent = str.charAt(0).toUpperCase() + str.slice(1);
})();

// ──────────────────────────────────────────────
// Fetch helper (JSON + auth)
// ──────────────────────────────────────────────
async function apiFetch(url) {
  const res = await fetch(url, {
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  });
  if (res.status === 401) {
    window.location.href = 'login.php?expired=1';
    throw new Error('No autenticado');
  }
  const json = await res.json();
  if (!json.success) throw new Error(json.message || 'Error');
  return json;
}

// ──────────────────────────────────────────────
// Formateo de moneda
// ──────────────────────────────────────────────
function formatCurrency(amount, code = 'ARS') {
  return new Intl.NumberFormat('es-AR', {
    style: 'currency', currency: code,
    minimumFractionDigits: 0, maximumFractionDigits: 0
  }).format(amount);
}

function formatDate(dateStr) {
  if (!dateStr) return '—';
  const d = new Date(dateStr + 'T00:00:00');
  return d.toLocaleDateString('es-AR', { day: 'numeric', month: 'short' });
}

function daysUntil(dateStr) {
  const today = new Date(); today.setHours(0,0,0,0);
  const due   = new Date(dateStr + 'T00:00:00');
  return Math.round((due - today) / 86400000);
}

// ──────────────────────────────────────────────
// Gráfico de ingresos (Chart.js)
// ──────────────────────────────────────────────
let incomeChart = null;
let chartData   = { ARS: [], USD: [] };
let currentCurrency = 'ARS';

function buildChart(labels, values, currency) {
  const ctx = document.getElementById('income-chart').getContext('2d');

  if (incomeChart) incomeChart.destroy();

  incomeChart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label: 'Ingresos',
        data: values,
        backgroundColor: 'rgba(26, 107, 74, 0.15)',
        borderColor:     '#1a6b4a',
        borderWidth:     1.5,
        borderRadius:    6,
        borderSkipped:   false,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: ctx => ' ' + formatCurrency(ctx.raw, currency)
          }
        }
      },
      scales: {
        x: {
          grid: { display: false },
          ticks: { font: { family: 'DM Sans', size: 11 }, color: '#9ca3a0' }
        },
        y: {
          grid: { color: 'rgba(0,0,0,0.05)', drawBorder: false },
          ticks: {
            font: { family: 'DM Sans', size: 11 },
            color: '#9ca3a0',
            callback: v => formatCurrency(v, currency)
          }
        }
      }
    }
  });
}

window.setCurrency = function(code, btn) {
  currentCurrency = code;
  document.querySelectorAll('.btn-chip').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  const d = chartData[code] || [];
  buildChart(d.map(r => r.month), d.map(r => r.total), code);
};

// ──────────────────────────────────────────────
// Renderizar lista de próximos vencimientos
// ──────────────────────────────────────────────
function renderUpcoming(items) {
  const list  = document.getElementById('upcoming-list');
  const count = document.getElementById('upcoming-count');
  count.textContent = items.length;

  if (!items.length) return; // deja el empty state

  list.innerHTML = items.slice(0, 8).map(item => {
    const days = daysUntil(item.due_date);
    const cls  = days <= 2 ? 'urgent' : days <= 7 ? 'soon' : 'ok';
    const label = days < 0  ? `Venció hace ${Math.abs(days)}d`
                : days === 0 ? 'Vence hoy'
                : `En ${days} días`;
    return `
    <div class="upcoming-item">
      <div>
        <div class="upcoming-client">${esc(item.client_name)}</div>
        <div class="upcoming-date">${formatDate(item.due_date)}</div>
      </div>
      <div>
        <div class="upcoming-amount">${formatCurrency(item.amount, item.currency)}</div>
        <div class="upcoming-days ${cls}">${label}</div>
      </div>
    </div>`;
  }).join('');
}

// ──────────────────────────────────────────────
// Renderizar lista de clientes en mora
// ──────────────────────────────────────────────
function renderOverdue(items) {
  const list = document.getElementById('overdue-list');
  if (!items.length) return;

  list.innerHTML = items.slice(0, 8).map(item => `
    <div class="overdue-item">
      <div class="overdue-dot"></div>
      <div>
        <div class="overdue-name">${esc(item.client_name)}</div>
        <div class="overdue-days">${item.days_overdue}d de mora</div>
      </div>
      <div class="overdue-amount">${formatCurrency(item.total_owed, item.currency)}</div>
    </div>`
  ).join('');
}

// ──────────────────────────────────────────────
// Renderizar últimos pagos
// ──────────────────────────────────────────────
function renderRecentPayments(items) {
  const list = document.getElementById('recent-payments');
  if (!items.length) return;

  const methodLabel = {
    mercadopago:   'MercadoPago',
    stripe:        'Stripe',
    cash:          'Efectivo',
    bank_transfer: 'Transferencia',
    check:         'Cheque',
    other:         'Otro',
  };

  list.innerHTML = items.slice(0, 8).map(p => `
    <div class="payment-item">
      <div class="payment-icon">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
      </div>
      <div>
        <div class="payment-name">${esc(p.client_name)}</div>
        <div class="payment-method">${methodLabel[p.method] || p.method}</div>
      </div>
      <div>
        <div class="payment-amount">+${formatCurrency(p.amount, p.currency)}</div>
        <div class="payment-date">${formatDate(p.paid_at?.split('T')[0] || p.paid_at?.split(' ')[0])}</div>
      </div>
    </div>`
  ).join('');
}

// ──────────────────────────────────────────────
// Escape HTML básico
// ──────────────────────────────────────────────
function esc(str) {
  return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ──────────────────────────────────────────────
// Cargar todos los datos del dashboard
// ──────────────────────────────────────────────
async function loadDashboard() {
  try {
    const data = await apiFetch('backend/dashboard/summary.php');

    // KPIs
    document.getElementById('kpi-month').textContent       = formatCurrency(data.income_month   || 0, data.default_currency || 'ARS');
    document.getElementById('kpi-today').textContent       = formatCurrency(data.income_today   || 0, data.default_currency || 'ARS');
    document.getElementById('kpi-debt').textContent        = formatCurrency(data.total_debt     || 0, data.default_currency || 'ARS');
    document.getElementById('kpi-clients').textContent     = data.active_clients || 0;
    document.getElementById('kpi-today-count').textContent = `${data.payments_today || 0} pagos`;
    document.getElementById('kpi-debt-clients').textContent= `${data.debt_clients  || 0} clientes`;
    document.getElementById('kpi-clients-new').textContent = `+${data.new_clients_month || 0} este mes`;

    const diff = data.income_month_diff ?? 0;
    const diffEl = document.getElementById('kpi-month-diff');
    diffEl.textContent = (diff >= 0 ? '+' : '') + diff + '% vs mes anterior';
    diffEl.closest('.kpi-trend').className = 'kpi-trend ' + (diff >= 0 ? 'up' : 'down');

    // Gráfico
    chartData = { ARS: data.chart_ars || [], USD: data.chart_usd || [] };
    const d = chartData[currentCurrency] || [];
    buildChart(d.map(r => r.month), d.map(r => r.total), currentCurrency);

    // Listas
    renderUpcoming(data.upcoming      || []);
    renderOverdue (data.overdue       || []);
    renderRecentPayments(data.recent_payments || []);

  } catch (err) {
    if (err.message !== 'No autenticado') {
      console.error('Dashboard error:', err);
    }
  }
}

// ──────────────────────────────────────────────
// Placeholder: registrar pago rápido
// ──────────────────────────────────────────────
window.showQuickPayment = function() {
  alert('Modal de pago rápido — se implementa en el Módulo de Pagos.');
};
window.navigate = navigate;

// ──────────────────────────────────────────────
// Init
// ──────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', loadDashboard);
