<?php
require_once __DIR__ . '/backend/helpers.php';
require_once __DIR__ . '/backend/auth/session-check.php';
$user = requireRole('superadmin');
$name = explode(' ', $user['name'])[0];
start_session();
$wasImpersonating = !empty($_SESSION['superadmin_original']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Zentra — Superadmin</title>
  <link rel="icon" href="data:,"> <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/panel.css">
  <link rel="stylesheet" href="css/panel-superadmin.css">
</head>
<body data-role="superadmin">

<aside class="sidebar" id="sidebar">
  <div class="sidebar-top">
    <div class="sidebar-logo">
      <svg width="28" height="28" viewBox="0 0 36 36" fill="none"><rect width="36" height="36" rx="10" fill="white" fill-opacity="0.12"/><path d="M10 26V14l8-4 8 4v12" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M14 26v-6h8v6" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><circle cx="18" cy="14" r="1.5" fill="white"/></svg>
      <span class="logo-text">Zentra</span>
    </div>
    <div class="sa-badge">Superadmin</div>
    <nav class="sidebar-nav">
      <a href="#" class="nav-item active" data-page="dashboard">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
        <span>Resumen</span>
      </a>
      <a href="#" class="nav-item" data-page="tenants">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
        <span>Negocios</span>
        <span class="nav-badge" id="badge-tenants" hidden>0</span>
      </a>
      <a href="#" class="nav-item" data-page="admins">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <span>Admins</span>
        <span class="nav-badge" id="badge-admins" hidden>0</span>
      </a>
    </nav>
  </div>
  <div class="sidebar-user">
    <div class="user-avatar"><?= strtoupper(substr($name,0,1)) ?></div>
    <div class="user-info">
      <span class="user-name"><?= htmlspecialchars($user['name']) ?></span>
      <span class="user-role">Superadmin</span>
    </div>
    <a href="backend/auth/logout.php" class="btn-logout" title="Cerrar sesión">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
    </a>
  </div>
</aside>

<main class="main">
  <header class="topbar">
    <button class="btn-menu" onclick="toggleSidebar()"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg></button>
    <span class="topbar-title" id="topbar-title">Resumen</span>
  </header>

  <section class="page active" id="page-dashboard">
    <div class="page-hd">
      <div>
        <h1 class="page-title">Panel de Control</h1>
        <p class="page-sub">Vista global del ecosistema Zentra</p>
      </div>
      <div class="page-actions">
        <button class="btn-ghost" onclick="loadDashboardStats()">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 4v6h-6M1 20v-6h6M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
          Actualizar
        </button>
      </div>
    </div>

    <div class="tenants-grid" style="margin-bottom: 24px;">
      <div class="ts-item card-stat">
        <div class="ts-lbl">Negocios Activos</div>
        <div class="ts-val"><span id="stat-tenants-active">0</span> <small style="font-size: 14px; color: var(--ink-4);">/ <span id="stat-tenants-total">0</span></small></div>
        <div class="ts-footer">Total de tenants registrados</div>
      </div>

      <div class="ts-item card-stat">
        <div class="ts-lbl">Usuarios Totales</div>
        <div class="ts-val" id="stat-clients-total">0</div>
        <div class="ts-footer">Clientes finales en la plataforma</div>
      </div>

      <div class="ts-item card-stat">
        <div class="ts-lbl">Operaciones</div>
        <div class="ts-val" id="stat-payments-total">0</div>
        <div class="ts-footer">Pagos procesados con éxito</div>
      </div>

      <div class="ts-item card-stat">
        <div class="ts-lbl">Volumen de Ingresos</div>
        <div id="stat-revenue-container" class="ts-val-list">
          <span class="loading-mini">Cargando...</span>
        </div>
        <div class="ts-footer">Suma total por moneda</div>
      </div>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; align-items: start;">
      
      <div class="card" style="padding: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
          <h3 style="font-size: 16px; font-weight: 500;">Rendimiento (Últimos 30 días)</h3>
          </div>
        <div style="height: 300px; position: relative;">
          <canvas id="chart-payments"></canvas>
        </div>
      </div>

      <div class="card" style="padding: 24px;">
        <h3 style="font-size: 16px; font-weight: 500; margin-bottom: 20px;">Actividad de Auditoría</h3>
        <div id="audit-log-container" class="audit-list">
          <p style="color: var(--ink-4); font-size: 13px;">Cargando registros recientes...</p>
        </div>
        <a href="#" class="btn-link" style="display: block; margin-top: 15px; font-size: 13px; text-align: center;" onclick="navigate('audit')">Ver historial completo</a>
      </div>

    </div>
  </section>

  <section class="page" id="page-audit">
    <div class="page-hd">
      <div>
        <h1 class="page-title">Registro de Auditoría</h1>
        <p class="page-sub">Historial completo de acciones del sistema</p>
      </div>
      <button class="btn-ghost" onclick="navigate('dashboard')">
        Volver al Resumen
      </button>
    </div>
    
    <div class="card" style="padding: 40px 20px; text-align: center;">
      <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--ink-4)" stroke-width="1.5" style="margin-bottom: 16px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
      <h3 style="font-size: 16px; color: var(--ink-2); margin-bottom: 8px;">Módulo en construcción</h3>
      <p style="font-size: 14px; color: var(--ink-4);">Aquí se listará la tabla completa con todos los registros de auditoría en el futuro.</p>
    </div>
  </section>

  <section class="page" id="page-tenants">
    <div class="page-hd">
      <div>
        <h1 class="page-title">Negocios</h1>
        <p class="page-sub">Todos los tenants registrados en el sistema</p>
      </div>
      <button class="btn-primary" onclick="openModal('modal-new-tenant')">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Nuevo negocio
      </button>
    </div>

    <div class="sa-toolbar">
      <input type="search" class="search-input" id="tenants-search" placeholder="Buscar negocio por nombre o email…" oninput="filterTenants()">
      <div class="chip-group">
        <button class="chip active" data-filter="all" onclick="setTenantFilter('all',this)">Todos</button>
        <button class="chip" data-filter="active" onclick="setTenantFilter('active',this)">Activos</button>
        <button class="chip" data-filter="inactive" onclick="setTenantFilter('inactive',this)">Suspendidos</button>
      </div>
    </div>

    <div class="tenants-grid" id="tenants-grid">
      <div class="tenant-skeleton"></div>
      <div class="tenant-skeleton"></div>
      <div class="tenant-skeleton"></div>
    </div>
  </section>

  <section class="page" id="page-admins">
    <div class="page-hd">
      <div>
        <h1 class="page-title">Administradores</h1>
        <p class="page-sub">Usuarios con rol admin en todos los negocios</p>
      </div>
      <button class="btn-primary" onclick="openModal('modal-new-admin')">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Nuevo admin
      </button>
    </div>
    <div class="card">
      <div class="table-toolbar">
        <input type="search" class="search-input" placeholder="Buscar por nombre, email o negocio…" id="admins-search" oninput="filterAdmins()">
        <select class="sel" id="admins-tenant-filter" onchange="filterAdmins()">
          <option value="">Todos los negocios</option>
        </select>
        <select class="sel" id="admins-status-filter" onchange="filterAdmins()">
          <option value="">Todos los estados</option>
          <option value="1">Activos</option>
          <option value="0">Suspendidos</option>
        </select>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>Nombre</th><th>Email</th><th>Negocio</th><th>Registrado</th><th>Estado</th><th>Acciones</th></tr>
          </thead>
          <tbody id="admins-tbody">
            <tr><td colspan="6" class="td-loading">Cargando…</td></tr>
          </tbody>
        </table>
      </div>
      <div class="table-footer" id="admins-footer"></div>
    </div>
  </section>
</main>

<div class="sidebar-ov" id="sidebar-ov" onclick="toggleSidebar()"></div>

<div class="modal-bg" id="modal-new-tenant">
  <div class="modal">
    <div class="modal-hd"><h3>Nuevo negocio</h3><button class="modal-close" onclick="closeModal('modal-new-tenant')">✕</button></div>
    <form class="modal-body" id="form-new-tenant" onsubmit="submitTenant(event)">
      <div class="field">
        <label>Nombre del negocio *</label>
        <input type="text" name="name" id="nt-name" required oninput="autoSlug(this.value)">
      </div>
      <div class="field">
        <label>Slug (URL) * <span style="font-size:11px;color:var(--ink-4);font-weight:400">solo letras minúsculas, números y guiones</span></label>
        <div class="slug-wrap">
          <span class="slug-prefix">zatmeni.ar/zentra/</span>
          <input type="text" name="slug" id="nt-slug" required placeholder="mi-negocio" pattern="[a-z0-9\-]+">
        </div>
      </div>
      <div class="two-fields">
        <div class="field"><label>Email de contacto *</label><input type="email" name="email" required></div>
        <div class="field"><label>Moneda por defecto</label>
          <select name="currency">
            <option value="ARS">$ Peso Argentino (ARS)</option>
            <option value="USD">$ Dólar (USD)</option>
            </select>
        </div>
      </div>
      <div class="modal-err" id="err-new-tenant"></div>
      <div class="modal-ft">
        <button type="button" class="btn-ghost" onclick="closeModal('modal-new-tenant')">Cancelar</button>
        <button type="submit" class="btn-primary" id="btn-new-tenant">Crear negocio</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-bg" id="modal-edit-tenant">
  <div class="modal">
    <div class="modal-hd"><h3>Editar negocio</h3><button class="modal-close" onclick="closeModal('modal-edit-tenant')">✕</button></div>
    <form class="modal-body" id="form-edit-tenant" onsubmit="submitEditTenant(event)">
      <input type="hidden" name="id" id="et-id">
      <div class="field"><label>Nombre *</label><input type="text" name="name" id="et-name" required></div>
      <div class="field">
        <label>Slug *</label>
        <div class="slug-wrap">
          <span class="slug-prefix">zatmeni.ar/zentra/</span>
          <input type="text" name="slug" id="et-slug" required pattern="[a-z0-9\-]+">
        </div>
      </div>
      <div class="field"><label>Email de contacto *</label><input type="email" name="email" id="et-email" required></div>
      <div class="modal-err" id="err-edit-tenant"></div>
      <div class="modal-ft">
        <button type="button" class="btn-ghost" onclick="closeModal('modal-edit-tenant')">Cancelar</button>
        <button type="submit" class="btn-primary">Guardar cambios</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-bg" id="modal-new-admin">
  <div class="modal">
    <div class="modal-hd"><h3>Nuevo administrador</h3><button class="modal-close" onclick="closeModal('modal-new-admin')">✕</button></div>
    <form class="modal-body" id="form-new-admin" onsubmit="submitAdmin(event)">
      <div class="two-fields">
        <div class="field"><label>Nombre completo *</label><input type="text" name="name" required></div>
        <div class="field"><label>Email *</label><input type="email" name="email" required></div>
      </div>
      <div class="two-fields">
        <div class="field"><label>Contraseña * <span style="font-size:11px;color:var(--ink-4);font-weight:400">mín. 8 caracteres</span></label>
          <input type="password" name="password" required minlength="8">
        </div>
        <div class="field"><label>Negocio *</label>
          <select name="tenant_id" id="new-admin-tenant" required><option value="">Seleccionar…</option></select>
        </div>
      </div>
      <div class="modal-err" id="err-new-admin"></div>
      <div class="modal-ft">
        <button type="button" class="btn-ghost" onclick="closeModal('modal-new-admin')">Cancelar</button>
        <button type="submit" class="btn-primary" id="btn-new-admin">Crear admin</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-bg" id="modal-confirm">
  <div class="modal modal--sm">
    <div class="modal-hd"><h3 id="confirm-title">Confirmar acción</h3><button class="modal-close" onclick="closeModal('modal-confirm')">✕</button></div>
    <div class="modal-body">
      <p id="confirm-msg" style="font-size:14px;color:var(--ink-2);line-height:1.6;margin-bottom:20px"></p>
      <div class="modal-ft">
        <button class="btn-ghost" onclick="closeModal('modal-confirm')">Cancelar</button>
        <button class="btn-primary" id="confirm-ok">Confirmar</button>
      </div>
    </div>
  </div>
</div>

<div class="modal-bg" id="modal-edit-admin">
  <div class="modal">
    <div class="modal-hd"><h3>Editar administrador</h3><button class="modal-close" onclick="closeModal('modal-edit-admin')">✕</button></div>
    <form class="modal-body" id="form-edit-admin" onsubmit="submitEditAdmin(event)">
      <input type="hidden" name="id" id="ea-id">
      <div class="field"><label>Nombre completo *</label><input type="text" name="name" id="ea-name" required></div>
      <div class="field"><label>Email *</label><input type="email" name="email" id="ea-email" required></div>
      <div class="field">
        <label>Negocio (Tenant)</label>
        <select name="tenant_id" id="ea-tenant" required></select>
      </div>
      <div class="modal-err" id="err-edit-admin"></div>
      <div class="modal-ft">
        <button type="button" class="btn-ghost" onclick="closeModal('modal-edit-admin')">Cancelar</button>
        <button type="submit" class="btn-primary">Guardar cambios</button>
      </div>
    </form>
  </div>
</div>

<script>
  const CURRENT_ROLE = 'superadmin';
  const CURRENT_USER = <?= json_encode(['id' => $user['id'], 'name' => $user['name']]) ?>;
</script>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script src="js/panel.js"></script>
<script src="js/panel-superadmin.js"></script>
</body>
</html>