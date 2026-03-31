<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
$u = requireRole('client');
$client = DB::queryOne('SELECT id FROM clients WHERE user_id=?',[$u['id']]);
if (!$client) json_error('Cliente no encontrado',404);
$cid = $client['id'];

$month  = $_GET['month']  ?? '';
$method = $_GET['method'] ?? '';

$sql = 'SELECT p.id, p.amount, p.method, p.paid_at, cu.code AS currency, r.pdf_url AS receipt_url,
               COALESCE(CONCAT("Cuota ",inst.number," - ",pl.name),CONCAT("Factura ",inv.number),"Pago libre") AS concept
          FROM payments p
          JOIN currencies cu ON p.currency_id=cu.id
          LEFT JOIN receipts r ON r.payment_id=p.id
          LEFT JOIN installments inst ON p.installment_id=inst.id
          LEFT JOIN contracts ct ON inst.contract_id=ct.id
          LEFT JOIN plans pl ON ct.plan_id=pl.id
          LEFT JOIN invoices inv ON p.invoice_id=inv.id
         WHERE p.client_id=? AND p.status="completed"';
$params=[$cid];
if ($month)  { $sql.=' AND DATE_FORMAT(p.paid_at,"%Y-%m")=?'; $params[]=$month; }
if ($method) { $sql.=' AND p.method=?'; $params[]=$method; }
$sql.=' ORDER BY p.paid_at DESC LIMIT 100';

json_ok(['payments'=>DB::query($sql,$params)]);
