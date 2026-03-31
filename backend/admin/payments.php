<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
$u = requireRole('admin','superadmin');
$tid = $u['tenant_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $month  = $_GET['month']  ?? '';
    $method = $_GET['method'] ?? '';
    $sql = 'SELECT p.id, p.amount, p.method, p.status, p.reference, p.paid_at,
                   cl.name AS client_name, cu.code AS currency,
                   r.pdf_url AS receipt_url,
                   COALESCE(
                     CONCAT("Cuota ",inst.number," - ",pl.name),
                     CONCAT("Factura ",inv.number),
                     "Pago libre"
                   ) AS concept
              FROM payments p
              JOIN clients cl ON p.client_id = cl.id
              JOIN currencies cu ON p.currency_id = cu.id
              LEFT JOIN receipts r ON r.payment_id = p.id
              LEFT JOIN installments inst ON p.installment_id = inst.id
              LEFT JOIN contracts ct ON inst.contract_id = ct.id
              LEFT JOIN plans pl ON ct.plan_id = pl.id
              LEFT JOIN invoices inv ON p.invoice_id = inv.id
             WHERE p.tenant_id = ? AND p.status = "completed"';
    $params = [$tid];
    if ($month) { $sql .= ' AND DATE_FORMAT(p.paid_at,"%Y-%m")=?'; $params[]=$month; }
    if ($method){ $sql .= ' AND p.method=?'; $params[]=$method; }
    $sql .= ' ORDER BY p.paid_at DESC LIMIT 200';
    json_ok(['payments' => DB::query($sql,$params)]);
}

require_ajax_post();
$b = get_json_body();
if (($b['action']??'') !== 'create') json_error('Acción no válida');

// Validar
$clientId = $b['client_id'] ?? ''; if (!$clientId) json_error('Cliente requerido');
$amount   = (float)($b['amount'] ?? 0); if ($amount <= 0) json_error('Monto inválido');
$method   = $b['method'] ?? ''; if (!$method) json_error('Método requerido');
$type     = $b['type'] ?? 'free';

// Buscar moneda
$curCode = $b['currency'] ?? 'ARS';
$cur = DB::queryOne('SELECT id FROM currencies WHERE tenant_id=? AND code=?',[$tid,$curCode]);
if (!$cur) $cur = DB::queryOne('SELECT id FROM currencies WHERE tenant_id=? AND is_default=1',[$tid]);
if (!$cur) json_error('Moneda no configurada');

$pid = uuid4();
DB::execute(
    'INSERT INTO payments (id,tenant_id,client_id,registered_by,installment_id,invoice_id,currency_id,amount,method,status,reference,notes,paid_at)
     VALUES (?,?,?,?,?,?,?,?,?,"completed",?,?,NOW())',
    [$pid,$tid,$clientId,$u['id'],
     $type==='installment'&&!empty($b['installment_id'])?$b['installment_id']:null,
     $type==='invoice'&&!empty($b['invoice_id'])?$b['invoice_id']:null,
     $cur['id'],$amount,$method,
     trim($b['reference']??''),trim($b['notes']??'')]
);

// Marcar cuota como pagada si aplica
if ($type==='installment' && !empty($b['installment_id'])) {
    DB::execute('UPDATE installments SET status="paid",paid_at=NOW() WHERE id=?',[$b['installment_id']]);
    DB::execute('UPDATE contracts SET paid_installments=paid_installments+1 WHERE id=(SELECT contract_id FROM installments WHERE id=?)',[$b['installment_id']]);
}
// Marcar factura como pagada si aplica
if ($type==='invoice' && !empty($b['invoice_id'])) {
    DB::execute('UPDATE invoices SET status="paid" WHERE id=?',[$b['invoice_id']]);
}

// Generar y enviar comprobante
generateAndSendReceipt($pid, $clientId, $tid, $amount, $curCode, $method);

json_ok(['id'=>$pid,'message'=>'Pago registrado y comprobante enviado']);

// ── Genera PDF simple y envía email ──────────────────────────
function generateAndSendReceipt($pid, $clientId, $tid, $amount, $currency, $method) {
    $client = DB::queryOne('SELECT name,email FROM clients WHERE id=?',[$clientId]);
    if (!$client || !$client['email']) return;

    $receiptNum = 'REC-'.strtoupper(substr($pid,0,8));
    $methodMap  = ['cash'=>'Efectivo','bank_transfer'=>'Transferencia','mercadopago'=>'MercadoPago','stripe'=>'Stripe','check'=>'Cheque','other'=>'Otro'];
    $methodLbl  = $methodMap[$method] ?? $method;
    $amountFmt  = number_format($amount,2,',','.');
    $date       = date('d/m/Y H:i');

    $body = "<h2 style='font-family:Georgia,serif;font-size:20px;font-weight:normal;color:#111614;margin:0 0 4px'>Comprobante de pago</h2>
             <p style='font-size:13px;color:#9ca3a0;margin:0 0 24px'>{$receiptNum} · {$date}</p>
             <table width='100%' cellpadding='8' cellspacing='0' style='border-collapse:collapse;margin-bottom:24px'>
               <tr style='background:#f5f6f5'><td style='font-size:13px;color:#6b7370;border-radius:4px 0 0 4px'>Cliente</td><td style='font-size:14px;font-weight:500;color:#111614;text-align:right'>{$client['name']}</td></tr>
               <tr><td style='font-size:13px;color:#6b7370'>Monto</td><td style='font-size:18px;font-weight:500;color:#1a6b4a;text-align:right'>{$currency} {$amountFmt}</td></tr>
               <tr style='background:#f5f6f5'><td style='font-size:13px;color:#6b7370'>Método</td><td style='font-size:14px;color:#111614;text-align:right'>{$methodLbl}</td></tr>
               <tr><td style='font-size:13px;color:#6b7370'>Fecha</td><td style='font-size:14px;color:#111614;text-align:right'>{$date}</td></tr>
             </table>
             <p style='font-size:12px;color:#9ca3a0;margin:0'>Guardá este comprobante como constancia de tu pago.</p>";

    $html = email_template('Comprobante de pago — PayFlow', $body);
    $sent = send_email($client['email'], $client['name'], "Comprobante de pago {$receiptNum}", $html);

    $rid = uuid4();
    DB::execute(
        'INSERT INTO receipts (id,payment_id,email_sent_to,email_status,sent_at) VALUES (?,?,?,?,?)',
        [$rid,$pid,$client['email'],$sent?'sent':'failed',$sent?date('Y-m-d H:i:s'):null]
    );
}
