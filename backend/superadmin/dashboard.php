<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
requireRole('superadmin');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // 1. Métricas de Negocios (Tenants)
    $tenants_stats = DB::queryOne('SELECT COUNT(*) as total, SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END) as active FROM tenants');
    
    // 2. Total de Clientes en la Plataforma
    $clients_stats = DB::queryOne('SELECT COUNT(*) as total FROM clients');
    
    // 3. Cantidad Total de Pagos Completados
    $payments_stats = DB::queryOne('SELECT COUNT(*) as total FROM payments WHERE status="completed"');

    // 4. Ingresos Totales agrupados por Moneda
    $revenue_stats = DB::query(
        'SELECT c.code, SUM(p.amount) as total_amount
         FROM payments p
         JOIN currencies c ON p.currency_id = c.id
         WHERE p.status = "completed"
         GROUP BY c.code'
    );

    // 5. Gráfico de Actividad: Pagos de los últimos 30 días
    $chart_data = DB::query(
        'SELECT DATE(paid_at) as date, COUNT(*) as count, SUM(amount) as daily_total, c.code
         FROM payments p
         JOIN currencies c ON p.currency_id = c.id
         WHERE p.status = "completed" AND p.paid_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
         GROUP BY DATE(p.paid_at), c.code
         ORDER BY date ASC'
    );

    // 6. Últimos 5 negocios registrados
    $recent_tenants = DB::query(
        'SELECT name, created_at, active 
         FROM tenants 
         ORDER BY created_at DESC 
         LIMIT 5'
    );

    json_ok([
        'metrics' => [
            'tenants_total'  => (int)$tenants_stats['total'],
            'tenants_active' => (int)$tenants_stats['active'],
            'clients_total'  => (int)$clients_stats['total'],
            'payments_total' => (int)$payments_stats['total']
        ],
        'revenue'        => $revenue_stats,
        'chart'          => $chart_data,
        'recent_tenants' => $recent_tenants // <--- Nueva variable enviada
    ]);
}