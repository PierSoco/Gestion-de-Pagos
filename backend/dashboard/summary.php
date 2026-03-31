<?php
/* ============================================================
   PayFlow — backend/dashboard/summary.php
   GET — devuelve todos los datos del dashboard en un solo request
   Requiere: usuario autenticado con rol admin o superadmin
   ============================================================ */

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';

$user = requireRole('admin', 'superadmin');

// Superadmin ve el tenant que tenga en sesión;
// si es superadmin sin tenant asignado, puede filtrar por GET ?tenant_id=...
$tenantId = $user['tenant_id'];
if ($user['role'] === 'superadmin' && !empty($_GET['tenant_id'])) {
    $tenantId = $_GET['tenant_id'];
}

if (!$tenantId) json_error('Sin tenant asignado.', 400);

// ──────────────────────────────────────────────
// Moneda por defecto del tenant
// ──────────────────────────────────────────────
$defaultCurrency = DB::queryOne(
    'SELECT code FROM currencies WHERE tenant_id = ? AND is_default = 1 LIMIT 1',
    [$tenantId]
);
$currency = $defaultCurrency['code'] ?? 'ARS';

// ──────────────────────────────────────────────
// KPI: Ingresos del mes actual (moneda default)
// ──────────────────────────────────────────────
$incomeMonth = DB::queryOne(
    'SELECT COALESCE(SUM(p.amount), 0) AS total
       FROM payments p
       JOIN currencies c ON p.currency_id = c.id
      WHERE p.tenant_id = ?
        AND p.status    = "completed"
        AND c.code      = ?
        AND DATE_FORMAT(p.paid_at, "%Y-%m") = DATE_FORMAT(NOW(), "%Y-%m")',
    [$tenantId, $currency]
);

// KPI: Ingresos del mes anterior (para calcular diff %)
$incomePrevMonth = DB::queryOne(
    'SELECT COALESCE(SUM(p.amount), 0) AS total
       FROM payments p
       JOIN currencies c ON p.currency_id = c.id
      WHERE p.tenant_id = ?
        AND p.status    = "completed"
        AND c.code      = ?
        AND DATE_FORMAT(p.paid_at, "%Y-%m") = DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 MONTH), "%Y-%m")',
    [$tenantId, $currency]
);

$monthTotal = (float)($incomeMonth['total']     ?? 0);
$prevTotal  = (float)($incomePrevMonth['total'] ?? 0);
$monthDiff  = $prevTotal > 0
    ? round((($monthTotal - $prevTotal) / $prevTotal) * 100, 1)
    : ($monthTotal > 0 ? 100 : 0);

// ──────────────────────────────────────────────
// KPI: Cobrado hoy
// ──────────────────────────────────────────────
$todayRow = DB::queryOne(
    'SELECT COALESCE(SUM(p.amount), 0) AS total, COUNT(*) AS count
       FROM payments p
       JOIN currencies c ON p.currency_id = c.id
      WHERE p.tenant_id = ?
        AND p.status    = "completed"
        AND c.code      = ?
        AND DATE(p.paid_at) = CURDATE()',
    [$tenantId, $currency]
);

// ──────────────────────────────────────────────
// KPI: Deuda pendiente total
// ──────────────────────────────────────────────
$debtRow = DB::queryOne(
    'SELECT COALESCE(SUM(i.amount), 0) AS total, COUNT(DISTINCT c.id) AS clients
       FROM installments i
       JOIN contracts ct ON i.contract_id  = ct.id
       JOIN clients   c  ON ct.client_id   = c.id
       JOIN currencies cu ON i.currency_id = cu.id
      WHERE c.tenant_id = ?
        AND cu.code     = ?
        AND i.status IN ("pending","partial","overdue")',
    [$tenantId, $currency]
);

// ──────────────────────────────────────────────
// KPI: Clientes activos
// ──────────────────────────────────────────────
$clientsRow = DB::queryOne(
    'SELECT COUNT(*) AS total,
            SUM(CASE WHEN DATE_FORMAT(created_at,"%Y-%m") = DATE_FORMAT(NOW(),"%Y-%m") THEN 1 ELSE 0 END) AS new_this_month
       FROM clients
      WHERE tenant_id = ? AND status = "active"',
    [$tenantId]
);

// ──────────────────────────────────────────────
// Gráfico: ingresos de los últimos 6 meses por moneda
// ──────────────────────────────────────────────
$buildChart = function(string $tenantId, string $code): array {
    return DB::query(
        'SELECT DATE_FORMAT(p.paid_at, "%b %Y") AS month,
                DATE_FORMAT(p.paid_at, "%Y-%m")  AS month_key,
                COALESCE(SUM(p.amount), 0)        AS total
           FROM payments p
           JOIN currencies c ON p.currency_id = c.id
          WHERE p.tenant_id = ?
            AND p.status    = "completed"
            AND c.code      = ?
            AND p.paid_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
          GROUP BY month_key, month
          ORDER BY month_key ASC',
        [$tenantId, $code]
    );
};

$chartArs = $buildChart($tenantId, 'ARS');
$chartUsd = $buildChart($tenantId, 'USD');

// ──────────────────────────────────────────────
// Próximos vencimientos (próximos 30 días)
// ──────────────────────────────────────────────
$upcoming = DB::query(
    'SELECT cl.name AS client_name,
            i.amount, i.due_date,
            cu.code AS currency
       FROM installments i
       JOIN contracts  ct ON i.contract_id  = ct.id
       JOIN clients    cl ON ct.client_id   = cl.id
       JOIN currencies cu ON i.currency_id  = cu.id
      WHERE cl.tenant_id = ?
        AND i.status IN ("pending","partial")
        AND i.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
      ORDER BY i.due_date ASC
      LIMIT 20',
    [$tenantId]
);

// ──────────────────────────────────────────────
// Clientes en mora
// ──────────────────────────────────────────────
$overdue = DB::query(
    'SELECT cl.name AS client_name,
            cu.code AS currency,
            SUM(i.amount) AS total_owed,
            MAX(DATEDIFF(CURDATE(), i.due_date)) AS days_overdue
       FROM installments i
       JOIN contracts  ct ON i.contract_id  = ct.id
       JOIN clients    cl ON ct.client_id   = cl.id
       JOIN currencies cu ON i.currency_id  = cu.id
      WHERE cl.tenant_id = ?
        AND i.status IN ("pending","partial")
        AND i.due_date < CURDATE()
      GROUP BY cl.id, cl.name, cu.code
      ORDER BY days_overdue DESC
      LIMIT 10',
    [$tenantId]
);

// ──────────────────────────────────────────────
// Últimos pagos
// ──────────────────────────────────────────────
$recentPayments = DB::query(
    'SELECT cl.name AS client_name,
            p.amount, p.method, p.paid_at,
            cu.code AS currency
       FROM payments p
       JOIN clients    cl ON p.client_id   = cl.id
       JOIN currencies cu ON p.currency_id = cu.id
      WHERE p.tenant_id = ?
        AND p.status    = "completed"
      ORDER BY p.paid_at DESC
      LIMIT 10',
    [$tenantId]
);

// ──────────────────────────────────────────────
// Respuesta
// ──────────────────────────────────────────────
json_ok([
    'default_currency'    => $currency,

    // KPIs
    'income_month'        => $monthTotal,
    'income_month_diff'   => $monthDiff,
    'income_today'        => (float)($todayRow['total']        ?? 0),
    'payments_today'      => (int)  ($todayRow['count']        ?? 0),
    'total_debt'          => (float)($debtRow['total']         ?? 0),
    'debt_clients'        => (int)  ($debtRow['clients']       ?? 0),
    'active_clients'      => (int)  ($clientsRow['total']      ?? 0),
    'new_clients_month'   => (int)  ($clientsRow['new_this_month'] ?? 0),

    // Gráfico
    'chart_ars'           => $chartArs,
    'chart_usd'           => $chartUsd,

    // Listas
    'upcoming'            => $upcoming,
    'overdue'             => $overdue,
    'recent_payments'     => $recentPayments,
]);
