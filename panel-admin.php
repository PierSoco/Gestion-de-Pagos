<?php
require_once __DIR__ . '/backend/helpers.php';
require_once __DIR__ . '/backend/auth/session-check.php';
$user = requireRole('admin', 'superadmin');
$name = explode(' ', $user['name'])[0];
start_session();
$isImpersonating  = !empty($_SESSION['superadmin_original']);
$impersonatorName = $isImpersonating ? htmlspecialchars($_SESSION['superadmin_original']['name']) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Zentra — Panel Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/panel.css">
  <style>
    /* Notificación de impersonación — compacta, flotante */
    .impersonate-toast {
      position: fixed;
      bottom: 20px;
      left: 50%;
      transform: translateX(-50%);
      z-index: 9999;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      background: #7c3aed;
      color: #fff;
      padding: 10px 14px 10px 16px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 500;
      box-shadow: 0 4px 20px rgba(124,58,237,.4);
      white-space: nowrap;
      max-width: calc(100vw - 40px);
    }
    .it-left { display:flex; align-items:center; gap:8px; }
    .it-right { display:flex; align-items:center; gap:6px; }
    .it-btn {
      display:flex; align-items:center; gap:5px;
      background: rgba(255,255,255,.18);
      color: #fff;
      text-decoration: none;
      padding: 5px 11px;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 500;
      transition: background .15s;
    }
    .it-btn:hover { background: rgba(255,255,255,.28); }
    .it-close {
      background: none;
      border: none;
      color: rgba(255,255,255,.7);
      cursor: pointer;
      font-size: 13px;
      padding: 2px 4px;
      line-height: 1;
      transition: color .15s;
    }
    .it-close:hover { color: #fff; }
    @media(max-width:600px) {
      .impersonate-toast { flex-direction:column; align-items:flex-start; white-space:normal; }
    }
  </style>
</head>
<body data-role="admin">

<?php if ($isImpersonating): ?>
<div class="impersonate-toast" id="impersonate-toast">
  <div class="it-left">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
    <span>Vista superadmin · <strong><?= htmlspecialchars($user['name']) ?></strong></span>
  </div>
  <div class="it-right">
    <a href="backend/superadmin/leave-impersonate.php" class="it-btn">
      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
      Volver al panel superadmin
    </a>
    <button class="it-close" onclick="document.getElementById('impersonate-toast').style.display='none'" title="Cerrar">✕</button>
  </div>
</div>
<?php endif; ?>

<aside class="sidebar" id="sidebar">
  <div class="sidebar-top">
    <div class="sidebar-logo">
      <svg width="28" height="28" viewBox="0 0 36 36" fill="none"><rect width="36" height="36" rx="10" fill="white" fill-opacity="0.12"/><path d="M10 26V14l8-4 8 4v12" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M14 26v-6h8v6" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><circle cx="18" cy="14" r="1.5" fill="white"/></svg>
      <span class="logo-text">Zentra</span>
    </div>
    <nav class="sidebar-nav">
      <a href="#" class="nav-item active" data-page="dashboard">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
        <span>Dashboard</span>
      </a>
      <a href="#" class="nav-item" data-page="clients">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        <span>Clientes</span>
      </a>
      <a href="#" class="nav-item" data-page="payments">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
        <span>Pagos</span>
      </a>
      <a href="#" class="nav-item" data-page="contracts">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
        <span>Contratos</span>
      </a>
      <a href="#" class="nav-item" data-page="invoices">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="12" y1="17" x2="8" y2="17"/></svg>
        <span>Facturas</span>
      </a>
      <a href="#" class="nav-item" data-page="alerts">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        <span>Alertas</span>
        <span class="nav-badge" id="alerts-badge" hidden>0</span>
      </a>
      <div class="nav-sep"></div>
      <a href="#" class="nav-item" data-page="businesses">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        <span>Mis negocios</span>
        <span class="nav-badge" id="badge-businesses" hidden>0</span>
      </a>
      <div class="nav-sep"></div>
      <a href="#" class="nav-item" data-page="settings">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        <span>Configuración</span>
      </a>
    </nav>
  </div>
  <div class="sidebar-user">
    <div class="user-avatar"><?= strtoupper(substr($name,0,1)) ?></div>
    <div class="user-info">
      <span class="user-name"><?= htmlspecialchars($user['name']) ?></span>
      <span class="user-role">Admin</span>
    </div>
    <a href="backend/auth/logout.php" class="btn-logout" title="Salir">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
    </a>
  </div>
</aside>

<main class="main">

  <header class="topbar">
    <button class="btn-menu" onclick="toggleSidebar()"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg></button>
    <span class="topbar-title" id="topbar-title">Dashboard</span>
  </header>

  <!-- ═══════════ DASHBOARD ═══════════ -->
  <section class="page active" id="page-dashboard">
    <div class="page-hd">
      <div>
        <h1 class="page-title">Buen día, <?= htmlspecialchars($name) ?> 👋</h1>
        <p class="page-sub" id="today-date"></p>
      </div>
      <div class="quick-actions">
        <button class="btn-primary" onclick="openModal('modal-payment')">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Registrar pago
        </button>
        <button class="btn-qa" onclick="openNewContractModal()">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
          Nuevo contrato
        </button>
        <button class="btn-qa" onclick="openModifyPayment()">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
          Modificar pago
        </button>
      </div>
    </div>

    <div class="kpi-row" id="kpi-row">
      <div class="kpi skeleton"><div class="kpi-label">Ingresos del mes</div><div class="kpi-val" id="k-month">—</div><div class="kpi-diff" id="k-month-diff"></div></div>
      <div class="kpi skeleton"><div class="kpi-label">Cobrado hoy</div><div class="kpi-val" id="k-today">—</div><div class="kpi-diff" id="k-today-n"></div></div>
      <div class="kpi kpi-warn skeleton"><div class="kpi-label">Deuda pendiente</div><div class="kpi-val" id="k-debt">—</div><div class="kpi-diff" id="k-debt-n"></div></div>
      <div class="kpi skeleton"><div class="kpi-label">Clientes activos</div><div class="kpi-val" id="k-clients">—</div><div class="kpi-diff" id="k-clients-n"></div></div>
    </div>

    <div class="two-col">
      <div class="card">
        <div class="card-hd">
          <h2 class="card-title">Ingresos mensuales</h2>
          <div class="chip-group">
            <button class="chip active" onclick="switchCurrency('ARS',this)">ARS</button>
            <button class="chip" onclick="switchCurrency('USD',this)">USD</button>
          </div>
        </div>
        <div class="chart-wrap"><canvas id="income-chart"></canvas></div>
      </div>
      <div class="card">
        <div class="card-hd">
          <h2 class="card-title">Próximos vencimientos</h2>
          <span class="pill" id="upcoming-pill">0</span>
        </div>
        <div class="scroll-list" id="upcoming-list"><div class="empty-st"><span>Sin vencimientos próximos</span></div></div>
      </div>
    </div>

    <div class="two-col">
      <div class="card">
        <div class="card-hd">
          <h2 class="card-title">Clientes en mora</h2>
          <a href="#" class="lnk" onclick="navigate('clients')">Ver todos →</a>
        </div>
        <div class="scroll-list" id="overdue-list"><div class="empty-st"><span>Sin clientes en mora ✓</span></div></div>
      </div>
      <div class="card">
        <div class="card-hd">
          <h2 class="card-title">Últimos pagos</h2>
          <a href="#" class="lnk" onclick="navigate('payments')">Ver todos →</a>
        </div>
        <div class="scroll-list" id="recent-payments"><div class="empty-st"><span>Sin pagos registrados</span></div></div>
      </div>
    </div>
  </section>

  <!-- ═══════════ CLIENTES ═══════════ -->
  <section class="page" id="page-clients">
    <div class="page-hd">
      <div><h1 class="page-title">Clientes</h1><p class="page-sub">Gestión de clientes del negocio</p></div>
      <button class="btn-primary" onclick="openModal('modal-new-client')">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Nuevo cliente
      </button>
    </div>
    <div class="card">
      <div class="table-toolbar">
        <input type="search" class="search-input" placeholder="Buscar por nombre o email…" id="clients-search" oninput="filterClients(this.value)">
        <select class="sel" id="clients-status-filter" onchange="filterClients()">
          <option value="">Todos los estados</option>
          <option value="active">Activos</option>
          <option value="overdue">En mora</option>
          <option value="inactive">Inactivos</option>
        </select>
      </div>
      <div class="table-wrap">
        <table class="data-table" id="clients-table">
          <thead><tr><th>Cliente</th><th>Email</th><th>Estado</th><th>Saldo pendiente</th><th>Acciones</th></tr></thead>
          <tbody id="clients-tbody"><tr><td colspan="5" class="td-loading">Cargando…</td></tr></tbody>
        </table>
      </div>
      <div class="table-footer" id="clients-footer"></div>
    </div>
  </section>

  <!-- ═══════════ PAGOS ═══════════ -->
  <section class="page" id="page-payments">
    <div class="page-hd">
      <div><h1 class="page-title">Pagos</h1><p class="page-sub">Historial y registro de cobros</p></div>
      <div class="quick-actions">
        <button class="btn-primary" onclick="openModal('modal-payment')">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Registrar pago
        </button>
        <button class="btn-qa" onclick="openNewContractModal()">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
          Nuevo contrato
        </button>
        <button class="btn-qa" onclick="openModifyPayment()">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
          Modificar pago
        </button>
      </div>
    </div>
    <div class="card">
      <div class="table-toolbar">
        <input type="search" class="search-input" placeholder="Buscar cliente…" id="payments-search">
        <select class="sel" id="payments-method-filter">
          <option value="">Todos los métodos</option>
          <option value="cash">Efectivo</option>
          <option value="bank_transfer">Transferencia</option>
          <option value="mercadopago">MercadoPago</option>
          <option value="stripe">Stripe</option>
        </select>
        <input type="month" class="sel" id="payments-month-filter">
      </div>
      <div class="table-wrap">
        <table class="data-table" id="payments-table">
          <thead><tr><th>Fecha</th><th>Cliente</th><th>Concepto</th><th>Método</th><th>Monto</th><th>Estado</th><th>Comprobante</th></tr></thead>
          <tbody id="payments-tbody"><tr><td colspan="7" class="td-loading">Cargando…</td></tr></tbody>
        </table>
      </div>
      <div class="table-footer" id="payments-footer"></div>
    </div>
  </section>

  <!-- ═══════════ CONTRATOS ═══════════ -->
  <section class="page" id="page-contracts">
    <div class="page-hd">
      <div><h1 class="page-title">Contratos</h1><p class="page-sub">Suscripciones y planes de cuotas</p></div>
      <div style="display:flex;gap:8px">
        <button class="btn-ghost" onclick="openModal('modal-new-plan')">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Nuevo plan
        </button>
        <button class="btn-primary" onclick="openNewContractModal()">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Nuevo contrato
        </button>
      </div>
    </div>
    <div class="card">
      <div class="table-toolbar">
        <input type="search" class="search-input" placeholder="Buscar cliente o plan…" id="contracts-search">
        <select class="sel" id="contracts-status-filter">
          <option value="">Todos</option>
          <option value="active">Activos</option>
          <option value="paused">Pausados</option>
          <option value="cancelled">Cancelados</option>
          <option value="completed">Completados</option>
        </select>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Cliente</th><th>Plan</th><th>Inicio</th><th>Cuotas</th><th>Estado</th><th>Acciones</th></tr></thead>
          <tbody id="contracts-tbody"><tr><td colspan="6" class="td-loading">Cargando…</td></tr></tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- ═══════════ FACTURAS ═══════════ -->
  <section class="page" id="page-invoices">
    <div class="page-hd">
      <div><h1 class="page-title">Facturas</h1><p class="page-sub">Facturas y presupuestos</p></div>
      <button class="btn-primary" onclick="openModal('modal-new-invoice')">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Nueva factura
      </button>
    </div>
    <div class="card">
      <div class="table-toolbar">
        <input type="search" class="search-input" placeholder="Buscar factura o cliente…" id="invoices-search">
        <select class="sel" id="invoices-status-filter">
          <option value="">Todos</option>
          <option value="draft">Borrador</option>
          <option value="sent">Enviadas</option>
          <option value="paid">Pagadas</option>
          <option value="overdue">Vencidas</option>
        </select>
        <input type="month" class="sel" id="invoices-month-filter">
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Nº</th><th>Cliente</th><th>Fecha</th><th>Vence</th><th>Total</th><th>Estado</th><th>Acciones</th></tr></thead>
          <tbody id="invoices-tbody"><tr><td colspan="7" class="td-loading">Cargando…</td></tr></tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- ═══════════ ALERTAS ═══════════ -->
  <section class="page" id="page-alerts">
    <div class="page-hd"><h1 class="page-title">Alertas y recordatorios</h1></div>
    <div class="card">
      <div class="table-toolbar">
        <select class="sel" id="alerts-type-filter">
          <option value="">Todos los tipos</option>
          <option value="payment_overdue">Pagos vencidos</option>
          <option value="installment_due_soon">Próximos vencimientos</option>
          <option value="invoice_overdue">Facturas vencidas</option>
        </select>
        <label class="check-label"><input type="checkbox" id="alerts-unread-only" onchange="loadAlerts()"> Solo no leídas</label>
      </div>
      <div class="alerts-list" id="alerts-list"><div class="empty-st" style="padding:40px"><span>Sin alertas pendientes ✓</span></div></div>
    </div>
  </section>

  <!-- ═══════════ MIS NEGOCIOS ═══════════ -->
  <section class="page" id="page-businesses">
    <div class="page-hd">
      <div>
        <h1 class="page-title">Mis negocios</h1>
        <p class="page-sub">Negocios propios y asociados</p>
      </div>
    </div>

    <!-- Negocio activo actual -->
    <div class="active-business-bar" id="active-business-bar">
      <div class="ab-left">
        <div class="ab-dot"></div>
        <div>
          <div class="ab-label">Negocio activo ahora</div>
          <div class="ab-name" id="active-business-name">Cargando…</div>
        </div>
      </div>
      <span class="ab-role" id="active-business-role"></span>
    </div>

    <!-- Grid de negocios -->
    <div class="businesses-grid" id="businesses-grid">
      <div class="biz-skeleton"></div>
      <div class="biz-skeleton"></div>
    </div>
  </section>

  <!-- ═══════════ CONFIGURACIÓN ═══════════ -->
  <section class="page" id="page-settings">
    <div class="page-hd"><h1 class="page-title">Configuración</h1></div>
    <div class="settings-grid">
      <div class="card settings-card">
        <div class="card-hd"><h2 class="card-title">Datos del negocio</h2></div>
        <form class="settings-form" id="form-tenant" onsubmit="saveTenant(event)">
          <div class="field"><label>Nombre del negocio</label><input type="text" name="name" id="tenant-name"></div>
          <div class="field"><label>Email de contacto</label><input type="email" name="email" id="tenant-email"></div>
          <div class="field"><label>Moneda por defecto</label>
            <select name="currency" id="tenant-currency">
              <option value="ARS">Peso Argentino (ARS)</option>
              <option value="USD">Dólar (USD)</option>
              </select>
          </div>
          <button type="submit" class="btn-primary" style="width:auto">Guardar cambios</button>
        </form>
      </div>
      <div class="card settings-card">
        <div class="card-hd"><h2 class="card-title">Mi cuenta</h2></div>
        <form class="settings-form" id="form-profile" onsubmit="saveProfile(event)">
          <div class="field"><label>Nombre completo</label><input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>"></div>
          <div class="field"><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>"></div>
          <div class="field"><label>Nueva contraseña</label><input type="password" name="password" placeholder="Dejar vacío para no cambiar"></div>
          <button type="submit" class="btn-primary" style="width:auto">Actualizar perfil</button>
        </form>
      </div>
    </div>
  </section>

</main>

<div class="sidebar-ov" id="sidebar-ov" onclick="toggleSidebar()"></div>

<!-- ═══════════ MODALES ═══════════ -->

<!-- Modal: Registrar pago -->
<div class="modal-bg" id="modal-payment">
  <div class="modal">
    <div class="modal-hd"><h3>Registrar pago</h3><button class="modal-close" onclick="closeModal('modal-payment')">✕</button></div>
    <form class="modal-body" id="form-payment" onsubmit="submitPayment(event)">
      <div class="field"><label>Cliente</label><select name="client_id" id="pay-client" required><option value="">Seleccionar cliente…</option></select></div>
      <div class="field"><label>Concepto</label>
        <select name="type" id="pay-type" onchange="togglePayType(this.value)" required>
          <option value="installment">Cuota de contrato</option>
          <option value="invoice">Factura</option>
          <option value="free">Pago libre</option>
        </select>
      </div>
      <div class="field" id="pay-installment-row"><label>Cuota</label><select name="installment_id" id="pay-installment"><option value="">Seleccionar cuota…</option></select></div>
      <div class="two-fields">
        <div class="field"><label>Monto</label><input type="number" name="amount" step="0.01" min="0" required placeholder="0.00"></div>
        <div class="field"><label>Moneda</label><select name="currency"><option value="ARS">ARS</option><option value="USD">USD</option></select></div>
      </div>
      <div class="field"><label>Método de pago</label>
        <select name="method" required>
          <option value="cash">Efectivo</option>
          <option value="bank_transfer">Transferencia bancaria</option>
          <option value="mercadopago">MercadoPago</option>
          <option value="stripe">Stripe</option>
          <option value="check">Cheque</option>
          <option value="other">Otro</option>
        </select>
      </div>
      <div class="field"><label>Referencia / Comprobante (opcional)</label><input type="text" name="reference" placeholder="Nº de transferencia, ID de MP…"></div>
      <div class="field"><label>Notas (opcional)</label><textarea name="notes" rows="2"></textarea></div>
      <div class="modal-ft">
        <button type="button" class="btn-ghost" onclick="closeModal('modal-payment')">Cancelar</button>
        <button type="submit" class="btn-primary">Registrar pago</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Nuevo cliente -->
<div class="modal-bg" id="modal-new-client">
  <div class="modal">
    <div class="modal-hd"><h3>Nuevo cliente</h3><button class="modal-close" onclick="closeModal('modal-new-client')">✕</button></div>
    <form class="modal-body" id="form-new-client" onsubmit="submitClient(event)">
      <div class="two-fields">
        <div class="field"><label>Nombre completo *</label><input type="text" name="name" required></div>
        <div class="field"><label>Email</label><input type="email" name="email"></div>
      </div>
      <div class="two-fields">
        <div class="field"><label>Teléfono</label><input type="tel" name="phone"></div>
        <div class="field"><label>CUIT / DNI</label><input type="text" name="tax_id"></div>
      </div>
      <div class="field"><label>Dirección</label><input type="text" name="address"></div>
      <div class="field"><label>Notas internas</label><textarea name="notes" rows="2"></textarea></div>
      <div class="field">
        <label class="check-label"><input type="checkbox" name="create_user"> Crear acceso al panel del cliente (se enviará email con contraseña)</label>
      </div>
      <div class="modal-ft">
        <button type="button" class="btn-ghost" onclick="closeModal('modal-new-client')">Cancelar</button>
        <button type="submit" class="btn-primary">Guardar cliente</button>
      </div>
    </form>
  </div>
</div>

<!-- ══ Modal: Modificar pago ══ -->
<div class="modal-bg" id="modal-modify-payment">
  <div class="modal">
    <div class="modal-hd">
      <h3>Modificar pago / cuota</h3>
      <button class="modal-close" onclick="closeModal('modal-modify-payment')">✕</button>
    </div>
    <div class="modal-body">

      <!-- Paso 1: Buscar cuota -->
      <div id="modify-step-1">
        <div class="field">
          <label>Cliente</label>
          <select id="modify-client" onchange="loadClientInstallments(this.value)">
            <option value="">Seleccionar cliente…</option>
          </select>
        </div>
        <div class="field" id="modify-inst-row" style="display:none">
          <label>Cuota a modificar</label>
          <select id="modify-installment" onchange="showInstallmentDetail(this.value)">
            <option value="">Seleccionar cuota…</option>
          </select>
        </div>
        <!-- Detalle de la cuota seleccionada -->
        <div class="inst-detail-box" id="inst-detail" style="display:none"></div>
      </div>

      <!-- Tipo de modificación -->
      <div id="modify-step-2" style="display:none">
        <div class="field">
          <label>Tipo de modificación</label>
          <div class="mod-type-grid">
            <button class="mod-type-btn" data-type="increase" onclick="selectModType('increase',this)">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="18 15 12 9 6 15"/></svg>
              <span>Aumento</span>
            </button>
            <button class="mod-type-btn" data-type="discount" onclick="selectModType('discount',this)">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="18 9 12 15 6 9"/></svg>
              <span>Descuento</span>
            </button>
            <button class="mod-type-btn" data-type="date_change" onclick="selectModType('date_change',this)">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
              <span>Cambiar fecha</span>
            </button>
            <button class="mod-type-btn mod-type-danger" data-type="cancel" onclick="selectModType('cancel',this)">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
              <span>Anular</span>
            </button>
          </div>
        </div>

        <!-- Campos dinámicos según tipo -->
        <div id="mod-fields-increase" class="mod-fields" style="display:none">
          <div class="two-fields">
            <div class="field">
              <label>Tipo de cálculo</label>
              <select id="inc-type">
                <option value="fixed">Valor fijo ($)</option>
                <option value="percent">Porcentaje (%)</option>
              </select>
            </div>
            <div class="field">
              <label>Valor</label>
              <input type="number" id="inc-value" min="0.01" step="0.01" placeholder="ej: 500 o 10">
            </div>
          </div>
          <div class="field"><div class="mod-preview" id="preview-increase"></div></div>
        </div>

        <div id="mod-fields-discount" class="mod-fields" style="display:none">
          <div class="two-fields">
            <div class="field">
              <label>Tipo de cálculo</label>
              <select id="disc-type">
                <option value="fixed">Valor fijo ($)</option>
                <option value="percent">Porcentaje (%)</option>
              </select>
            </div>
            <div class="field">
              <label>Valor</label>
              <input type="number" id="disc-value" min="0.01" step="0.01" placeholder="ej: 200 o 15">
            </div>
          </div>
          <div class="field"><div class="mod-preview" id="preview-discount"></div></div>
        </div>

        <div id="mod-fields-date_change" class="mod-fields" style="display:none">
          <div class="field">
            <label>Nueva fecha de vencimiento</label>
            <input type="date" id="new-due-date">
          </div>
          <div class="field">
            <label class="check-label">
              <input type="checkbox" id="apply-all-dates"> Aplicar a todas las cuotas pendientes del contrato (desplazar misma cantidad de días)
            </label>
          </div>
        </div>

        <div id="mod-fields-cancel" class="mod-fields" style="display:none">
          <div class="mod-warning">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            Esta acción anulará la cuota y pondrá su monto en $0. No se puede deshacer.
          </div>
        </div>

        <div class="field">
          <label>Motivo / nota interna (opcional)</label>
          <input type="text" id="mod-reason" placeholder="Ej: acuerdo con cliente, error de carga…">
        </div>

        <div class="modal-err" id="err-modify" style="display:none"></div>

        <div class="modal-ft">
          <button class="btn-ghost" onclick="closeModal('modal-modify-payment')">Cancelar</button>
          <button class="btn-primary" id="btn-apply-mod" onclick="applyModification()">Aplicar cambio</button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ══ Modal: Nuevo plan ══ -->
<div class="modal-bg" id="modal-new-plan">
  <div class="modal modal--sm">
    <div class="modal-hd"><h3>Nuevo plan</h3><button class="modal-close" onclick="closeModal('modal-new-plan')">✕</button></div>
    <form class="modal-body" id="form-new-plan" onsubmit="submitPlan(event)">
      <div class="field"><label>Nombre del plan *</label><input type="text" name="name" required placeholder="Ej: Mensual básico, Trimestral premium…"></div>
      <div class="two-fields">
        <div class="field"><label>Monto por cuota *</label><input type="number" name="amount" min="0.01" step="0.01" required placeholder="0.00"></div>
        <div class="field"><label>Moneda</label>
          <select name="currency">
            <option value="ARS">ARS</option>
            <option value="USD">USD</option>
            </select>
        </div>
      </div>
      <div class="two-fields">
        <div class="field"><label>Cantidad de cuotas *</label><input type="number" name="installments" min="1" step="1" value="1" required></div>
        <div class="field"><label>Ciclo de cobro</label>
          <select name="billing_cycle">
            <option value="monthly">Mensual</option>
            <option value="bimonthly">Bimestral</option>
            <option value="quarterly">Trimestral</option>
            <option value="semiannual">Semestral</option>
            <option value="annual">Anual</option>
            <option value="one_time">Pago único</option>
          </select>
        </div>
      </div>
      <div class="field"><label>Descripción (opcional)</label><textarea name="description" rows="2" placeholder="Detalle del plan…"></textarea></div>
      <div class="modal-err" id="err-new-plan" style="display:none"></div>
      <div class="modal-ft">
        <button type="button" class="btn-ghost" onclick="closeModal('modal-new-plan')">Cancelar</button>
        <button type="submit" class="btn-primary" id="btn-new-plan">Crear plan</button>
      </div>
    </form>
  </div>
</div>

<!-- ══ Modal: Nuevo contrato ══ -->
<div class="modal-bg" id="modal-new-contract">
  <div class="modal">
    <div class="modal-hd"><h3>Nuevo contrato</h3><button class="modal-close" onclick="closeModal('modal-new-contract')">✕</button></div>
    <form class="modal-body" id="form-new-contract" onsubmit="submitContract(event)">
      <div class="field">
        <label>Cliente *</label>
        <select name="client_id" id="nc-client" required>
          <option value="">Seleccionar cliente…</option>
        </select>
      </div>
      <div class="field">
        <label>Plan *</label>
        <select name="plan_id" id="nc-plan" required onchange="showPlanDetail(this.value)">
          <option value="">Seleccionar plan…</option>
        </select>
      </div>
      <div class="plan-detail-box" id="plan-detail" style="display:none"></div>
      <div class="field">
        <label>Fecha de inicio *</label>
        <input type="date" name="start_date" id="nc-start" required>
      </div>
      <div class="modal-err" id="err-new-contract"></div>
      <div class="modal-ft">
        <button type="button" class="btn-ghost" onclick="closeModal('modal-new-contract')">Cancelar</button>
        <button type="submit" class="btn-primary">Crear contrato y generar cuotas</button>
      </div>
    </form>
  </div>
</div>

<script>const CURRENT_ROLE='admin'; const CURRENT_USER=<?= json_encode(['id'=>$user['id'],'name'=>$user['name'],'tenant_id'=>$user['tenant_id']]) ?>;</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script src="js/panel.js"></script>
<script src="js/panel-admin.js"></script>
</body>
</html>