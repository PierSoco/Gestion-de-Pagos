<?php
/* ============================================================
   PayFlow — backend/admin/businesses.php
   Negocios del admin: propios y asociados
   ============================================================ */
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
$u = requireRole('admin','superadmin');
$uid = $u['id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';

    if ($action === 'list') {
        // Negocios propios + asociados via admin_tenants
        $tenants = DB::query(
            'SELECT t.id, t.name, t.slug, t.email, t.active,
                    at.role AS admin_role,
                    COUNT(DISTINCT cl.id)  AS client_count,
                    COUNT(DISTINCT ct.id)  AS contract_count,
                    COALESCE(SUM(CASE WHEN p.status="completed"
                        AND DATE_FORMAT(p.paid_at,"%Y-%m")=DATE_FORMAT(NOW(),"%Y-%m")
                        THEN p.amount ELSE 0 END),0) AS income_month,
                    cu.code AS currency,
                    cu.symbol
               FROM admin_tenants at
               JOIN tenants    t  ON at.tenant_id = t.id
               LEFT JOIN clients   cl ON cl.tenant_id = t.id
               LEFT JOIN contracts ct ON ct.client_id = cl.id
               LEFT JOIN payments  p  ON p.tenant_id  = t.id
               LEFT JOIN currencies cu ON cu.tenant_id = t.id AND cu.is_default = 1
              WHERE at.user_id = ?
              GROUP BY t.id, at.role, cu.code, cu.symbol
              ORDER BY at.role ASC, t.name ASC',
            [$uid]
        );

        // Fallback: si no tiene admin_tenants aún, usar tenant_id de users
        if (empty($tenants) && $u['tenant_id']) {
            $tenants = DB::query(
                'SELECT t.id, t.name, t.slug, t.email, t.active,
                        "owner" AS admin_role,
                        COUNT(DISTINCT cl.id) AS client_count,
                        COUNT(DISTINCT ct.id) AS contract_count,
                        COALESCE(SUM(CASE WHEN p.status="completed"
                            AND DATE_FORMAT(p.paid_at,"%Y-%m")=DATE_FORMAT(NOW(),"%Y-%m")
                            THEN p.amount ELSE 0 END),0) AS income_month,
                        cu.code AS currency, cu.symbol
                   FROM tenants t
                   LEFT JOIN clients   cl ON cl.tenant_id = t.id
                   LEFT JOIN contracts ct ON ct.client_id = cl.id
                   LEFT JOIN payments  p  ON p.tenant_id  = t.id
                   LEFT JOIN currencies cu ON cu.tenant_id = t.id AND cu.is_default = 1
                  WHERE t.id = ?
                  GROUP BY t.id, cu.code, cu.symbol',
                [$u['tenant_id']]
            );
        }
        json_ok(['tenants' => $tenants]);
    }

    if ($action === 'switch') {
        // Cambiar el tenant activo en sesión
        $tid = $_GET['tenant_id'] ?? '';
        // Verificar que el admin tiene acceso a ese tenant
        $access = DB::queryOne(
            'SELECT role FROM admin_tenants WHERE user_id=? AND tenant_id=?',
            [$uid, $tid]
        );
        // Fallback para admins sin admin_tenants
        if (!$access && $u['tenant_id'] === $tid) {
            $access = ['role' => 'owner'];
        }
        if (!$access) json_error('Sin acceso a ese negocio', 403);

        start_session();
        $_SESSION['tenant_id'] = $tid;
        json_ok(['message' => 'Negocio activo cambiado', 'tenant_id' => $tid]);
    }
}

json_error('Acción no válida');
