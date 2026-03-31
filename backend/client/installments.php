<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
$u = requireRole('client');
$client = DB::queryOne('SELECT id FROM clients WHERE user_id=?',[$u['id']]);
if (!$client) json_error('Cliente no encontrado',404);
$cid = $client['id'];

$rows = DB::query(
    'SELECT i.id, i.number, i.amount, i.due_date, i.status, i.paid_at,
            cu.code AS currency, pl.name AS plan_name, ct.total_installments AS total,
            r.pdf_url AS receipt_url
       FROM installments i
       JOIN contracts  ct  ON i.contract_id = ct.id
       JOIN plans      pl  ON ct.plan_id    = pl.id
       JOIN currencies cu  ON i.currency_id = cu.id
       LEFT JOIN payments  py ON py.installment_id = i.id AND py.status="completed"
       LEFT JOIN receipts   r ON r.payment_id = py.id
      WHERE ct.client_id = ?
      ORDER BY i.due_date DESC',
    [$cid]
);

// Marcar vencidas automáticamente
foreach ($rows as &$r) {
    if ($r['status']==='pending' && $r['due_date']<date('Y-m-d')) {
        DB::execute('UPDATE installments SET status="overdue" WHERE id=?',[$r['id']]);
        $r['status']='overdue';
    }
}

json_ok(['installments'=>$rows]);
