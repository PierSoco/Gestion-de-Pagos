<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
$u = requireRole('client');

// Obtener client_id del usuario
$client = DB::queryOne('SELECT id,tenant_id FROM clients WHERE user_id=?',[$u['id']]);
if (!$client) json_error('Cliente no encontrado',404);
$cid = $client['id'];
$tid = $client['tenant_id'];

// Moneda por defecto
$cur = DB::queryOne('SELECT code FROM currencies WHERE tenant_id=? AND is_default=1',[$tid]);
$currency = $cur['code'] ?? 'ARS';

// Saldo pendiente
$balance = DB::queryOne(
    'SELECT COALESCE(SUM(i.amount),0) AS total, COUNT(*) AS count
       FROM installments i JOIN contracts ct ON i.contract_id=ct.id
      WHERE ct.client_id=? AND i.status IN ("pending","partial","overdue")',
    [$cid]
);

// Próxima cuota
$next = DB::queryOne(
    'SELECT i.amount, i.due_date, cu.code AS currency
       FROM installments i JOIN contracts ct ON i.contract_id=ct.id JOIN currencies cu ON i.currency_id=cu.id
      WHERE ct.client_id=? AND i.status IN ("pending","partial") AND i.due_date>=CURDATE()
      ORDER BY i.due_date ASC LIMIT 1',
    [$cid]
);

// Total pagado este año
$paidYear = DB::queryOne(
    'SELECT COALESCE(SUM(p.amount),0) AS total, COUNT(*) AS count
       FROM payments p JOIN currencies cu ON p.currency_id=cu.id
      WHERE p.client_id=? AND p.status="completed" AND cu.code=? AND YEAR(p.paid_at)=YEAR(NOW())',
    [$cid,$currency]
);

// Cuotas urgentes (vencen en <=7 días o vencidas)
$urgent = DB::query(
    'SELECT i.id, i.number, i.amount, i.due_date, i.status, cu.code AS currency, pl.name AS plan_name,
            (SELECT ct2.id FROM contracts ct2 WHERE ct2.id=ct.id) AS contract_id
       FROM installments i JOIN contracts ct ON i.contract_id=ct.id
       JOIN currencies cu ON i.currency_id=cu.id JOIN plans pl ON ct.plan_id=pl.id
      WHERE ct.client_id=? AND i.status IN ("pending","partial","overdue")
        AND i.due_date<=DATE_ADD(CURDATE(),INTERVAL 7 DAY)
      ORDER BY i.due_date ASC LIMIT 5',
    [$cid]
);

// Últimos pagos
$recent = DB::query(
    'SELECT p.id, p.amount, p.method, p.paid_at, cu.code AS currency, r.pdf_url AS receipt_url,
            COALESCE(CONCAT("Cuota ",inst.number),CONCAT("Factura ",inv.number),"Pago") AS concept
       FROM payments p JOIN currencies cu ON p.currency_id=cu.id
       LEFT JOIN receipts r ON r.payment_id=p.id
       LEFT JOIN installments inst ON p.installment_id=inst.id
       LEFT JOIN invoices inv ON p.invoice_id=inv.id
      WHERE p.client_id=? AND p.status="completed"
      ORDER BY p.paid_at DESC LIMIT 5',
    [$cid]
);

json_ok([
    'currency'        => $currency,
    'total_balance'   => (float)($balance['total']??0),
    'pending_count'   => (int)($balance['count']??0),
    'next_due_amount' => $next ? (float)$next['amount'] : null,
    'next_due_date'   => $next['due_date'] ?? null,
    'paid_year'       => (float)($paidYear['total']??0),
    'paid_count'      => (int)($paidYear['count']??0),
    'urgent'          => $urgent,
    'recent_payments' => $recent,
]);
