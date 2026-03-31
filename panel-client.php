<?php
require_once __DIR__ . '/backend/helpers.php';
require_once __DIR__ . '/backend/auth/session-check.php';
$user = requireRole('client');
$name = explode(' ', $user['name'])[0];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Zentra — Mi cuenta</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/panel.css">
  <link rel="stylesheet" href="css/panel-client.css">
</head>
<body data-role="client">

<aside class="sidebar" id="sidebar">
  <div class="sidebar-top">
    <div class="sidebar-logo">
      <svg width="28" height="28" viewBox="0 0 36 36" fill="none"><rect width="36" height="36" rx="10" fill="white" fill-opacity="0.12"/><path d="M10 26V14l8-4 8 4v12" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M14 26v-6h8v6" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><circle cx="18" cy="14" r="1.5" fill="white"/></svg>
      <span class="logo-text">Zentra</span>
    </div>
    <nav class="sidebar-nav">
      <a href="#" class="nav-item active" data-page="account">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
        <span>Mi cuenta</span>
      </a>
      <a href="#" class="nav-item" data-page="installments">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        <span>Mis cuotas</span>
        <span class="nav-badge" id="pending-badge" hidden>0</span>
      </a>
      <a href="#" class="nav-item" data-page="history">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
        <span>Historial de pagos</span>
      </a>
      <a href="#" class="nav-item" data-page="invoices">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        <span>Mis facturas</span>
      </a>
    </nav>
  </div>
  <div class="sidebar-user">
    <div class="user-avatar"><?= strtoupper(substr($name,0,1)) ?></div>
    <div class="user-info">
      <span class="user-name"><?= htmlspecialchars($user['name']) ?></span>
      <span class="user-role">Cliente</span>
    </div>
    <a href="backend/auth/logout.php" class="btn-logout" title="Salir">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
    </a>
  </div>
</aside>

<main class="main">
  <header class="topbar">
    <button class="btn-menu" onclick="toggleSidebar()"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg></button>
    <span class="topbar-title" id="topbar-title">Mi cuenta</span>
  </header>

  <!-- ═══════════ MI CUENTA ═══════════ -->
  <section class="page active" id="page-account">
    <div class="page-hd">
      <div><h1 class="page-title">Hola, <?= htmlspecialchars($name) ?> 👋</h1><p class="page-sub" id="today-date"></p></div>
    </div>

    <!-- Resumen de cuenta -->
    <div class="account-summary" id="account-summary">
      <div class="summary-card summary-card--balance">
        <div class="sc-label">Saldo pendiente</div>
        <div class="sc-value" id="ac-balance">—</div>
        <div class="sc-sub" id="ac-balance-detail"></div>
      </div>
      <div class="summary-card">
        <div class="sc-label">Próximo vencimiento</div>
        <div class="sc-value" id="ac-next-due">—</div>
        <div class="sc-sub" id="ac-next-date"></div>
      </div>
      <div class="summary-card summary-card--ok">
        <div class="sc-label">Total pagado (año)</div>
        <div class="sc-value" id="ac-paid-year">—</div>
        <div class="sc-sub" id="ac-paid-count"></div>
      </div>
    </div>

    <!-- Cuotas urgentes -->
    <div class="card" id="urgent-card">
      <div class="card-hd">
        <h2 class="card-title">⚠️ Cuotas pendientes urgentes</h2>
        <a href="#" class="lnk" onclick="navigate('installments')">Ver todas →</a>
      </div>
      <div class="scroll-list" id="urgent-list"><div class="empty-st"><span>Sin cuotas urgentes ✓</span></div></div>
    </div>

    <!-- Últimos movimientos -->
    <div class="card">
      <div class="card-hd">
        <h2 class="card-title">Últimos movimientos</h2>
        <a href="#" class="lnk" onclick="navigate('history')">Ver historial →</a>
      </div>
      <div class="scroll-list" id="recent-client-payments"><div class="empty-st"><span>Sin pagos registrados</span></div></div>
    </div>
  </section>

  <!-- ═══════════ MIS CUOTAS ═══════════ -->
  <section class="page" id="page-installments">
    <div class="page-hd"><h1 class="page-title">Mis cuotas</h1></div>

    <!-- Tabs -->
    <div class="tab-bar">
      <button class="tab active" onclick="switchTab('tab-pending', this)">Pendientes</button>
      <button class="tab" onclick="switchTab('tab-overdue', this)">Vencidas</button>
      <button class="tab" onclick="switchTab('tab-paid', this)">Pagadas</button>
    </div>

    <div id="tab-pending" class="tab-content active">
      <div class="installments-list" id="inst-pending"><div class="empty-st" style="padding:32px"><span>Sin cuotas pendientes ✓</span></div></div>
    </div>
    <div id="tab-overdue" class="tab-content">
      <div class="installments-list" id="inst-overdue"><div class="empty-st" style="padding:32px"><span>Sin cuotas vencidas ✓</span></div></div>
    </div>
    <div id="tab-paid" class="tab-content">
      <div class="installments-list" id="inst-paid"><div class="empty-st" style="padding:32px"><span>Sin cuotas pagadas aún</span></div></div>
    </div>
  </section>

  <!-- ═══════════ HISTORIAL DE PAGOS ═══════════ -->
  <section class="page" id="page-history">
    <div class="page-hd"><h1 class="page-title">Historial de pagos</h1></div>
    <div class="card">
      <div class="table-toolbar">
        <input type="month" class="sel" id="history-month">
        <select class="sel" id="history-method">
          <option value="">Todos los métodos</option>
          <option value="cash">Efectivo</option>
          <option value="bank_transfer">Transferencia</option>
          <option value="mercadopago">MercadoPago</option>
          <option value="stripe">Stripe</option>
        </select>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Fecha</th><th>Concepto</th><th>Método</th><th>Monto</th><th>Comprobante</th></tr></thead>
          <tbody id="history-tbody"><tr><td colspan="5" class="td-loading">Cargando…</td></tr></tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- ═══════════ MIS FACTURAS ═══════════ -->
  <section class="page" id="page-invoices">
    <div class="page-hd"><h1 class="page-title">Mis facturas</h1></div>
    <div class="card">
      <div class="table-toolbar">
        <select class="sel" id="client-invoices-status">
          <option value="">Todas</option>
          <option value="paid">Pagadas</option>
          <option value="sent">Pendientes</option>
          <option value="overdue">Vencidas</option>
        </select>
        <input type="month" class="sel" id="client-invoices-month">
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Nº</th><th>Fecha</th><th>Vence</th><th>Total</th><th>Estado</th><th>Acción</th></tr></thead>
          <tbody id="client-invoices-tbody"><tr><td colspan="6" class="td-loading">Cargando…</td></tr></tbody>
        </table>
      </div>
    </div>
  </section>

</main>

<div class="sidebar-ov" id="sidebar-ov" onclick="toggleSidebar()"></div>

<!-- Modal: Pagar cuota online -->
<div class="modal-bg" id="modal-pay-installment">
  <div class="modal modal--sm">
    <div class="modal-hd"><h3>Pagar cuota</h3><button class="modal-close" onclick="closeModal('modal-pay-installment')">✕</button></div>
    <div class="modal-body">
      <div class="pay-summary" id="pay-inst-summary"></div>
      <div class="pay-methods">
        <p style="font-size:13px;color:var(--ink-3);margin-bottom:12px">Seleccioná el método de pago:</p>
        <button class="btn-pay-method" onclick="payOnline('mercadopago')">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
          Pagar con MercadoPago
        </button>
        <button class="btn-pay-method" onclick="payOnline('stripe')">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
          Pagar con tarjeta (Stripe)
        </button>
      </div>
    </div>
  </div>
</div>

<script>const CURRENT_ROLE='client'; const CURRENT_USER=<?= json_encode(['id'=>$user['id'],'name'=>$user['name'],'tenant_id'=>$user['tenant_id']]) ?>;</script>
<script src="js/panel.js"></script>
<script src="js/panel-client.js"></script>
</body>
</html>