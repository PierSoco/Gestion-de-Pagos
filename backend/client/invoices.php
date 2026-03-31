<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
$u = requireRole('client');
$client = DB::queryOne('SELECT id FROM clients WHERE user_id=?',[$u['id']]);
if (!$client) json_error('Cliente no encontrado',404);
$cid = $client['id'];

$status = $_GET['status'] ?? '';
$month  = $_GET['month']  ?? '';

$sql = 'SELECT inv.id, inv.number, inv.total, inv.issued_at, inv.due_date, inv.status, inv.pdf_url,
               cu.code AS currency
          FROM invoices inv JOIN currencies cu ON inv.currency_id=cu.id
         WHERE inv.client_id=? AND inv.status != "draft"';
$params=[$cid];
if ($status) { $sql.=' AND inv.status=?'; $params[]=$status; }
if ($month)  { $sql.=' AND DATE_FORMAT(inv.issued_at,"%Y-%m")=?'; $params[]=$month; }
$sql.=' ORDER BY inv.issued_at DESC LIMIT 100';

json_ok(['invoices'=>DB::query($sql,$params)]);
