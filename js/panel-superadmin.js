/* ============================================================
   PayFlow — panel-superadmin.js
   Lógica completa del panel superadmin
   ============================================================ */
'use strict';

let allTenants = [];
let allAdmins  = [];
let tenantStatusFilter = 'all';
let paymentsChartInstance = null;

// ══════════════════════════════════════
// INIT
// ══════════════════════════════════════
document.addEventListener('DOMContentLoaded', () => {
  loadTenants();
  loadAdmins();
  loadDashboardStats(); // Nueva llamada
});

// ══════════════════════════════════════
// AUTO-SLUG: genera slug desde el nombre
// ══════════════════════════════════════
window.autoSlug = function(val) {
  const slug = val
    .toLowerCase()
    .normalize('NFD').replace(/[\u0300-\u036f]/g, '') // quitar acentos
    .replace(/[^a-z0-9\s-]/g, '')
    .trim()
    .replace(/\s+/g, '-');
  const el = document.getElementById('nt-slug');
  if (el) el.value = slug;
};

// ══════════════════════════════════════
// TENANTS — Carga y render
// ══════════════════════════════════════
async function loadTenants() {
  try {
    const d = await api('backend/superadmin/tenants.php?action=list');
    allTenants = d.tenants || [];
    renderTenants(allTenants);
    populateTenantSelects(allTenants);

    // Badge con total de negocios
    const badge = document.getElementById('badge-tenants');
    if (badge && allTenants.length > 0) {
      badge.textContent = allTenants.length;
      badge.hidden = false;
    }
  } catch(e) {
    console.error('Error cargando negocios:', e);
    document.getElementById('tenants-grid').innerHTML =
      '<div class="empty-st" style="grid-column:1/-1;padding:48px"><span>Error al cargar los negocios</span></div>';
  }
}

function renderTenants(dataToRender = allTenants) {
  const grid = document.getElementById('tenants-grid');
  grid.innerHTML = '';
  if(dataToRender.length === 0) {
      grid.innerHTML = '<div class="empty-state">No se encontraron negocios con esos filtros.</div>';
      return;
  }

  grid.innerHTML = dataToRender.map(t => {
    const initial    = t.name.charAt(0).toUpperCase();
    const isActive   = parseInt(t.active) === 1;
    const statusCls  = isActive ? 'status-active' : 'status-inactive';
    const statusLbl  = isActive ? 'Activo' : 'Suspendido';
    const created    = t.created_at ? new Date(t.created_at).toLocaleDateString('es-AR', {day:'numeric',month:'short',year:'numeric'}) : '—';

    return `
    <div class="tenant-card${!isActive?' suspended':''}" id="tenant-card-${t.id}">
      <div class="tenant-card-top">
        <div class="tenant-logo">${initial}</div>
        <div class="tenant-card-badges">
          <span class="status ${statusCls}">${statusLbl}</span>
        </div>
      </div>

      <div class="tenant-name">${esc(t.name)}</div>
      <div class="tenant-slug">/${esc(t.slug)}</div>
      <div class="tenant-email">${esc(t.email)}</div>

      <div class="tenant-stats">
        <div class="ts-item">
          <div class="ts-val">${t.admin_count || 0}</div>
          <div class="ts-lbl">Admins</div>
        </div>
        <div class="ts-item">
          <div class="ts-val">${t.client_count || 0}</div>
          <div class="ts-lbl">Clientes</div>
        </div>
        <div class="ts-item">
          <div class="ts-val">${t.payment_count || 0}</div>
          <div class="ts-lbl">Pagos</div>
        </div>
        <div class="ts-item">
          <div class="ts-val">${fmt(t.total_revenue, 'ARS')}</div>
          <div class="ts-lbl">Ingresos Totales</div>
        </div>
      </div>

      <div class="tenant-actions">
        <button class="btn-ta primary" onclick="impersonate('${t.id}','${esc(t.name)}')">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          Acceder
        </button>
        <button class="btn-ta" onclick="editTenant('${t.id}')">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
          Editar
        </button>
        ${isActive
          ? `<button class="btn-ta danger" onclick="confirmToggleTenant('${t.id}','${esc(t.name)}',true)">
               <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
               Suspender
             </button>`
          : `<button class="btn-ta success" onclick="confirmToggleTenant('${t.id}','${esc(t.name)}',false)">
               <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
               Activar
             </button>`
        }
      </div>
    </div>`;
  }).join('');
}

// Filtros de tenants
window.setTenantFilter = function(filter, btn) {
  tenantStatusFilter = filter;
  document.querySelectorAll('.chip[data-filter]').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  filterTenants();
};

window.filterTenants = function() {
  const q = (document.getElementById('tenants-search')?.value || '').toLowerCase();
  const filtered = allTenants.filter(t => {
    const matchSearch = !q || t.name.toLowerCase().includes(q) || t.email.toLowerCase().includes(q) || t.slug.toLowerCase().includes(q);
    const matchStatus = tenantStatusFilter === 'all'
      || (tenantStatusFilter === 'active'   && parseInt(t.active) === 1)
      || (tenantStatusFilter === 'inactive' && parseInt(t.active) === 0);
    return matchSearch && matchStatus;
  });
  renderTenants(filtered);
};

window.setTenantFilter = function(status, btn) {
    tenantStatusFilter = status;
    
    // Actualizar la interfaz de los botones (chips)
    const chips = document.querySelectorAll('.sa-toolbar .chip');
    chips.forEach(c => c.classList.remove('active'));
    if (btn) btn.classList.add('active');
    
    // Ejecutar el filtrado
    filterTenants();
};

window.filterTenants = function() {
    if (!allTenants || allTenants.length === 0) return;

    // Obtener el valor de búsqueda
    const query = (document.getElementById('tenants-search').value || '').toLowerCase();
    
    // Filtrar el array original
    const filtered = allTenants.filter(t => {
        // 1. Filtro de Búsqueda por Texto
        const textMatch = 
            (t.name && t.name.toLowerCase().includes(query)) || 
            (t.email && t.email.toLowerCase().includes(query)) || 
            (t.slug && t.slug.toLowerCase().includes(query));
        
        // 2. Filtro por Estado (Activo / Suspendido)
        let statusMatch = true;
        if (tenantStatusFilter === 'active') {
            statusMatch = (t.active == 1);
        } else if (tenantStatusFilter === 'inactive') {
            statusMatch = (t.active == 0);
        }

        // Retornar verdadero solo si cumple ambas condiciones
        return textMatch && statusMatch;
    });

    // Volver a renderizar la cuadrícula con los resultados filtrados
    renderTenants(filtered);
};

/**
 * Llena los selects con los negocios disponibles (si aún no tiene esta función)
 */
window.populateTenantSelects = function(tenants) {
    const adminFilterSelect = document.getElementById('admins-tenant-filter');
    const newAdminSelect = document.getElementById('new-admin-tenant');
    
    if (adminFilterSelect) {
        adminFilterSelect.innerHTML = '<option value="">Todos los negocios</option>';
        tenants.forEach(t => {
            adminFilterSelect.innerHTML += `<option value="${t.id}">${esc(t.name)}</option>`;
        });
    }
    
    if (newAdminSelect) {
        newAdminSelect.innerHTML = '<option value="">Seleccionar…</option>';
        tenants.filter(t => t.active == 1).forEach(t => {
            newAdminSelect.innerHTML += `<option value="${t.id}">${esc(t.name)}</option>`;
        });
    }
};

/**
 * Aplica los filtros combinados a la tabla de administradores
 */
window.filterAdmins = function() {
    if (!allAdmins || allAdmins.length === 0) return;

    const query = (document.getElementById('admins-search').value || '').toLowerCase();
    const tenantFilter = document.getElementById('admins-tenant-filter').value;
    const statusFilter = document.getElementById('admins-status-filter').value;

    const filtered = allAdmins.filter(a => {
        const textMatch = (a.name && a.name.toLowerCase().includes(query)) || 
                          (a.email && a.email.toLowerCase().includes(query));
        
        // Comparamos el ID para evitar errores con nombres similares o espacios
        const tenantMatch = (tenantFilter === '') || (a.tenant_id === tenantFilter);

        const statusMatch = (statusFilter === '') || (String(a.active) === statusFilter);

        return textMatch && tenantMatch && statusMatch;
    });

    renderAdmins(filtered);
};

window.renderAdmins = function(dataToRender) {
    const tbody = document.getElementById('admins-tbody');
    const footer = document.getElementById('admins-footer');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (dataToRender.length === 0) {
        tbody.innerHTML = `<tr><td colspan="5" style="text-align: center; padding: 40px; color: var(--ink-4);">No se encontraron administradores.</td></tr>`;
        if (footer) footer.textContent = '0 resultados';
        return;
    }

    dataToRender.forEach(a => {
        const tr = document.createElement('tr');
        const statusClass = a.active == 1 ? 'st-active' : 'st-inactive';
        
        tr.innerHTML = `
            <td>
                <div style="font-weight: 500; color: var(--ink);">${esc(a.name)}</div>
                <div style="font-size: 12px; color: var(--ink-4); margin-top: 2px;">ID: <span style="font-family: monospace;">${a.id.substring(0,8)}</span></div>
            </td>
            <td style="color: var(--ink-2);">${esc(a.email)}</td>
            <td><span class="badge-tenant">${esc(a.tenant_name || 'Sin asignar')}</span></td>
            <td><span class="st-badge ${statusClass}">${a.active == 1 ? 'Activo' : 'Suspendido'}</span></td>
            <td>
                <div class="actions-flex">
                    <button class="btn-icon tooltip" aria-label="Acceder como admin" onclick="impersonate('${a.tenant_id}')">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M13.8 12H3"/></svg>
                    </button>

                    <button class="btn-icon tooltip" aria-label="Editar datos" onclick="openEditAdmin('${a.id}')">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"></path></svg>
                    </button>

                    <button class="btn-icon tooltip" aria-label="Resetear contraseña" onclick="resetAdminPwd('${a.id}', '${esc(a.name)}')">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path></svg>
                    </button>

                    ${a.active == 1 
                        ? `<button class="btn-icon danger tooltip" aria-label="Suspender cuenta" onclick="toggleAdminStatus('${a.id}', 0, '${esc(a.name)}')"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg></button>`
                        : `<button class="btn-icon success tooltip" aria-label="Activar cuenta" onclick="toggleAdminStatus('${a.id}', 1, '${esc(a.name)}')"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg></button>`
                    }
                </div>
            </td>
        `;
        tbody.appendChild(tr);
    });

    if (footer) footer.textContent = `Mostrando ${dataToRender.length} administrador${dataToRender.length !== 1 ? 'es' : ''}`;
};

// Poblar selects de negocios
function populateTenantSelects(list) {
  const selects = ['new-admin-tenant', 'admins-tenant-filter'];
  selects.forEach(selId => {
    const sel = document.getElementById(selId);
    if (!sel) return;
    const isFilter = selId === 'admins-tenant-filter';
    sel.innerHTML = isFilter ? '<option value="">Todos los negocios</option>' : '<option value="">Seleccionar negocio…</option>';
    list.forEach(t => {
      const o = document.createElement('option');
      o.value = t.id;
      o.textContent = t.name + (parseInt(t.active) === 0 ? ' (suspendido)' : '');
      if (selId === 'new-admin-tenant' && parseInt(t.active) === 0) o.disabled = true;
      sel.appendChild(o);
    });
  });
}

// ══════════════════════════════════════
// IMPERSONACIÓN
// ══════════════════════════════════════
window.impersonate = async function(tenantId, tenantName) {
  showConfirm(
    'Acceder como admin',
    `Vas a entrar al panel de "${tenantName}" como si fueras su administrador. Podrás volver al panel de superadmin en cualquier momento.`,
    async () => {
      try {
        await api('backend/superadmin/impersonate.php', {
          method: 'POST',
          body: JSON.stringify({ tenant_id: tenantId })
        });
        window.location.href = 'panel-admin.php';
      } catch(e) {
        toast(e.message, 'err');
      }
    },
    'Acceder',
    false  // no es destructivo, botón normal
  );
};

// ══════════════════════════════════════
// CREAR TENANT
// ══════════════════════════════════════
window.submitTenant = async function(e) {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target));
  const btn  = document.getElementById('btn-new-tenant');
  const err  = document.getElementById('err-new-tenant');

  err.classList.remove('visible');
  btn.disabled = true;
  btn.textContent = 'Creando…';

  try {
    await api('backend/superadmin/tenants.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'create', ...data })
    });
    toast('Negocio creado correctamente');
    closeModal('modal-new-tenant');
    e.target.reset();
    loadTenants();
  } catch(error) {
    err.textContent = error.message;
    err.classList.add('visible');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Crear negocio';
  }
};

// ══════════════════════════════════════
// EDITAR TENANT
// ══════════════════════════════════════
window.editTenant = function(id) {
  const t = allTenants.find(t => t.id === id);
  if (!t) return;

  document.getElementById('et-id').value    = t.id;
  document.getElementById('et-name').value  = t.name;
  document.getElementById('et-slug').value  = t.slug;
  document.getElementById('et-email').value = t.email;
  document.getElementById('err-edit-tenant').classList.remove('visible');

  openModal('modal-edit-tenant');
};

window.submitEditTenant = async function(e) {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target));
  const err  = document.getElementById('err-edit-tenant');
  err.classList.remove('visible');

  try {
    await api('backend/superadmin/tenants.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'update', ...data })
    });
    toast('Negocio actualizado');
    closeModal('modal-edit-tenant');
    loadTenants();
  } catch(error) {
    err.textContent = error.message;
    err.classList.add('visible');
  }
};

// ══════════════════════════════════════
// SUSPENDER / ACTIVAR TENANT
// ══════════════════════════════════════
window.confirmToggleTenant = function(id, name, isActive) {
  const action = isActive ? 'suspend' : 'activate';
  const title  = isActive ? 'Suspender negocio' : 'Activar negocio';
  const msg    = isActive
    ? `¿Suspender "${name}"? Sus admins y clientes no podrán iniciar sesión hasta que lo reactives.`
    : `¿Activar "${name}"? Sus usuarios podrán volver a acceder al sistema.`;

  showConfirm(title, msg, async () => {
    try {
      await api('backend/superadmin/tenants.php', {
        method: 'POST',
        body: JSON.stringify({ action, id })
      });
      toast(isActive ? 'Negocio suspendido' : 'Negocio activado');
      loadTenants();
    } catch(e) {
      toast(e.message, 'err');
    }
  }, isActive ? 'Suspender' : 'Activar', isActive);
};

// ══════════════════════════════════════
// ADMINS — Carga y render
// ══════════════════════════════════════
async function loadAdmins() {
    try {
        const data = await api('backend/superadmin/admins.php');
        allAdmins = data.admins || [];
        
        // Renderizar todos inicialmente
        renderAdmins(allAdmins);

        // Actualizar el numerito (badge) del menú lateral
        const badge = document.getElementById('badge-admins');
        if (badge) {
            badge.textContent = allAdmins.length;
            badge.hidden = allAdmins.length === 0;
        }
    } catch (error) {
        toast('Error al cargar administradores: ' + error.message, 'err');
    }
}

function renderAdmins(list) {
  const tb = document.getElementById('admins-tbody');
  const footer = document.getElementById('admins-footer');

  if (!list.length) {
    tb.innerHTML = '<tr><td colspan="6" class="td-loading">Sin administradores registrados</td></tr>';
    if (footer) footer.textContent = '';
    return;
  }

  tb.innerHTML = list.map(a => {
    const isActive = parseInt(a.active) === 1;
    const created  = a.created_at
      ? new Date(a.created_at).toLocaleDateString('es-AR', {day:'numeric',month:'short',year:'numeric'})
      : '—';

    return `
    <tr>
      <td>
        <div style="display:flex;align-items:center;gap:10px">
          <div style="width:30px;height:30px;border-radius:50%;background:var(--accent-glow);color:var(--accent);display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:500;flex-shrink:0">
            ${esc(a.name.charAt(0).toUpperCase())}
          </div>
          <strong>${esc(a.name)}</strong>
        </div>
      </td>
      <td style="color:var(--ink-3)">${esc(a.email)}</td>
      <td>
        ${a.tenant_name
          ? `<span style="font-size:13px">${esc(a.tenant_name)}</span>`
          : '<span style="color:var(--ink-4)">—</span>'
        }
      </td>
      <td style="font-size:12.5px;color:var(--ink-4)">${created}</td>
      <td>
        <span class="status ${isActive ? 'status-active' : 'status-inactive'}">
          ${isActive ? 'Activo' : 'Suspendido'}
        </span>
      </td>
      <td>
        <div style="display:flex;gap:6px;flex-wrap:wrap">
          <button class="btn-ghost btn-sm" onclick="resetAdminPw('${a.id}','${esc(a.name)}')">
            Reset contraseña
          </button>
          <button class="btn-ghost btn-sm${isActive?' btn-danger':''}"
                  onclick="confirmToggleAdmin('${a.id}','${esc(a.name)}',${isActive})">
            ${isActive ? 'Suspender' : 'Activar'}
          </button>
        </div>
      </td>
    </tr>`;
  }).join('');

  if (footer) footer.textContent = `${list.length} administrador${list.length !== 1 ? 'es' : ''}`;
}

window.filterAdmins = function() {
  const q       = (document.getElementById('admins-search')?.value || '').toLowerCase();
  const tenant  = document.getElementById('admins-tenant-filter')?.value || '';
  const status  = document.getElementById('admins-status-filter')?.value || '';

  const filtered = allAdmins.filter(a =>
    (!q      || a.name.toLowerCase().includes(q) || a.email.toLowerCase().includes(q) || (a.tenant_name||'').toLowerCase().includes(q)) &&
    (!tenant || a.tenant_id === tenant) &&
    (!status || String(a.active) === status)
  );
  renderAdmins(filtered);
};

document.getElementById('admins-search')?.addEventListener('input', filterAdmins);

// ══════════════════════════════════════
// CREAR ADMIN
// ══════════════════════════════════════
window.submitAdmin = async function(e) {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target));
  const btn  = document.getElementById('btn-new-admin');
  const err  = document.getElementById('err-new-admin');

  err.classList.remove('visible');
  btn.disabled = true;
  btn.textContent = 'Creando…';

  try {
    await api('backend/superadmin/admins.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'create', ...data })
    });
    toast('Administrador creado');
    closeModal('modal-new-admin');
    e.target.reset();
    loadAdmins();
  } catch(error) {
    err.textContent = error.message;
    err.classList.add('visible');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Crear admin';
  }
};

// ══════════════════════════════════════
// SUSPENDER / ACTIVAR ADMIN
// ══════════════════════════════════════
window.confirmToggleAdmin = function(id, name, isActive) {
  const title = isActive ? 'Suspender admin' : 'Activar admin';
  const msg   = isActive
    ? `¿Suspender a "${name}"? No podrá ingresar al sistema.`
    : `¿Activar a "${name}"? Podrá volver a ingresar al sistema.`;

  showConfirm(title, msg, async () => {
    try {
      await api('backend/superadmin/admins.php', {
        method: 'POST',
        body: JSON.stringify({ action: isActive ? 'suspend' : 'activate', id })
      });
      toast(isActive ? 'Admin suspendido' : 'Admin activado');
      loadAdmins();
    } catch(e) {
      toast(e.message, 'err');
    }
  }, isActive ? 'Suspender' : 'Activar', isActive);
};

// ══════════════════════════════════════
// RESET CONTRASEÑA ADMIN
// ══════════════════════════════════════
window.resetAdminPw = function(id, name) {
  showConfirm(
    'Resetear contraseña',
    `Se enviará un email a "${name}" con un enlace para crear una nueva contraseña. El enlace expira en 2 horas.`,
    async () => {
      try {
        await api('backend/superadmin/admins.php', {
          method: 'POST',
          body: JSON.stringify({ action: 'reset_password', id })
        });
        toast('Email de reset enviado a ' + name);
      } catch(e) {
        toast(e.message, 'err');
      }
    },
    'Enviar email',
    false
  );
};

// ══════════════════════════════════════
// MODAL DE CONFIRMACIÓN GENÉRICO
// ══════════════════════════════════════
function showConfirm(title, msg, onConfirm, btnLabel = 'Confirmar', isDangerous = true) {
  document.getElementById('confirm-title').textContent = title;
  document.getElementById('confirm-msg').textContent   = msg;

  const btn = document.getElementById('confirm-ok');
  btn.textContent   = btnLabel;
  btn.style.background = isDangerous ? 'var(--danger)' : 'var(--accent)';

  // Clonar para eliminar listeners anteriores
  const newBtn = btn.cloneNode(true);
  btn.parentNode.replaceChild(newBtn, btn);
  newBtn.addEventListener('click', () => {
    closeModal('modal-confirm');
    onConfirm();
  });

  openModal('modal-confirm');
}
window.showConfirm = showConfirm;

// ══════════════════════════════════════
// BOTÓN PELIGROSO
// ══════════════════════════════════════
// Agrega estilo rojo al botón de suspender en la tabla
document.addEventListener('click', e => {
  const btn = e.target.closest('.btn-danger');
  if (btn) btn.style.color = 'var(--danger)';
});


// Función para cargar los datos del dashboard
async function loadDashboardStats() {
    try {
        const data = await api('backend/superadmin/dashboard.php');
        
        // 1. Actualizar métricas principales
        document.getElementById('stat-tenants-active').textContent = data.metrics.tenants_active;
        document.getElementById('stat-tenants-total').textContent  = data.metrics.tenants_total;
        document.getElementById('stat-clients-total').textContent  = data.metrics.clients_total;
        document.getElementById('stat-payments-total').textContent = data.metrics.payments_total;

        // 2. Procesar ingresos por moneda
        const revenueContainer = document.getElementById('stat-revenue-container');
        revenueContainer.innerHTML = ''; 
        if (data.revenue.length === 0) {
            revenueContainer.innerHTML = '<span style="font-size:14px; color:var(--ink-4);">Sin ingresos aún</span>';
        } else {
            data.revenue.forEach(rev => {
                const div = document.createElement('div');
                div.textContent = `${rev.code}: ${fmt(rev.total_amount, rev.code)}`;
                revenueContainer.appendChild(div);
            });
        }

        // 3. Renderizar Últimos Negocios / Auditoría
        const recentContainer = document.getElementById('audit-log-container'); // <-- ID CORREGIDO
        if (recentContainer) {
            recentContainer.innerHTML = '';
            if (!data.recent_tenants || data.recent_tenants.length === 0) {
                recentContainer.innerHTML = '<span style="font-size:13px; color:var(--ink-4);">No hay actividad reciente</span>';
            } else {
                data.recent_tenants.forEach(t => {
                    const statusColor = t.active == 1 ? 'var(--accent)' : 'var(--danger)';
                    recentContainer.innerHTML += `
                        <div class="audit-item" style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 12px; border-bottom: 1px solid var(--border-2); margin-bottom: 12px;">
                            <div>
                                <div style="font-size: 14px; font-weight: 500;">Nuevo negocio: ${esc(t.name)}</div>
                                <div style="font-size: 12px; color: var(--ink-4);">${fmtDate(t.created_at.split(' ')[0])}</div>
                            </div>
                            <div style="width: 8px; height: 8px; border-radius: 50%; background: ${statusColor};" title="${t.active == 1 ? 'Activo' : 'Suspendido'}"></div>
                        </div>
                    `;
                });
            }
        }

        // 4. Renderizar Gráfico con Chart.js
        if (typeof Chart !== 'undefined' && data.chart.length > 0) {
            const ctx = document.getElementById('chart-payments').getContext('2d');
            
            // Preparar datos (agrupar por fecha si hay varias monedas, aquí simplificado para la principal)
            const labels = data.chart.map(item => fmtDate(item.date));
            const totals = data.chart.map(item => item.daily_total);

            if (paymentsChartInstance) paymentsChartInstance.destroy(); // Limpiar previo

            paymentsChartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Ingresos diarios',
                        data: totals,
                        borderColor: '#1a6b4a', // var(--accent)
                        backgroundColor: 'rgba(26, 107, 74, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.3 // Curvas suaves
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { callback: function(value) { return '$' + value; } } }
                    }
                }
            });
        }

    } catch (error) {
        toast('Error al cargar estadísticas: ' + error.message, 'err');
    }
}


window.openEditAdmin = function(id) {
    const a = allAdmins.find(x => x.id === id);
    if (!a) return;

    document.getElementById('ea-id').value = a.id;
    document.getElementById('ea-name').value = a.name;
    document.getElementById('ea-email').value = a.email;
    
    // Llenar el select de negocios en el modal de edición
    const sel = document.getElementById('ea-tenant');
    sel.innerHTML = allTenants.map(t => `<option value="${t.id}" ${t.id === a.tenant_id ? 'selected' : ''}>${esc(t.name)}</option>`).join('');

    document.getElementById('err-edit-admin').textContent = '';
    openModal('modal-edit-admin');
};

window.submitEditAdmin = async function(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    btn.disabled = true;

    try {
        const body = Object.fromEntries(new FormData(e.target));
        body.action = 'update';
        await api('backend/superadmin/admins.php', { method: 'POST', body: JSON.stringify(body) });
        
        toast('Administrador actualizado con éxito');
        closeModal('modal-edit-admin');
        loadAdmins(); // Recargar tabla
    } catch (err) {
        document.getElementById('err-edit-admin').textContent = err.message;
    } finally {
        btn.disabled = false;
    }
};