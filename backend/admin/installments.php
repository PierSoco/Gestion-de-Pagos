<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
$u = requireRole('admin','superadmin');
$tid = $u['tenant_id'];

$action   = $_GET['action']    ?? 'list';
$clientId = $_GET['client_id'] ?? '';

if ($action === 'pending' && $clientId) {
    $rows = DB::query(
        'SELECT i.id, i.number, i.amount, i.due_date, i.status, cu.code AS currency, pl.name AS plan_name
           FROM installments i
           JOIN contracts ct  ON i.contract_id = ct.id
           JOIN clients   cl  ON ct.client_id  = cl.id
           JOIN currencies cu ON i.currency_id = cu.id
           JOIN plans     pl  ON ct.plan_id    = pl.id
          WHERE cl.id = ? AND cl.tenant_id = ? AND i.status IN ("pending","partial","overdue")
          ORDER BY i.due_date ASC',
        [$clientId, $tid]
    );
    json_ok(['installments'=>$rows]);
}

json_error('Acción no válida');
