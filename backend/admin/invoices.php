<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
$u = requireRole('admin','superadmin');
$tid = $u['tenant_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $status = $_GET['status'] ?? '';
    $month  = $_GET['month']  ?? '';
    $sql = 'SELECT inv.id, inv.number, inv.type, inv.total, inv.issued_at, inv.due_date, inv.status, inv.pdf_url,
                   cl.name AS client_name, cl.email AS client_email, cu.code AS currency
              FROM invoices inv
              JOIN clients    cl ON inv.client_id  = cl.id
              JOIN currencies cu ON inv.currency_id = cu.id
             WHERE inv.tenant_id = ?';
    $params = [$tid];
    if ($status) { $sql .= ' AND inv.status=?'; $params[]=$status; }
    if ($month)  { $sql .= ' AND DATE_FORMAT(inv.issued_at,"%Y-%m")=?'; $params[]=$month; }
    $sql .= ' ORDER BY inv.issued_at DESC LIMIT 200';
    json_ok(['invoices' => DB::query($sql,$params)]);
}

require_ajax_post();
$b = get_json_body();
$action = $b['action'] ?? '';

if ($action === 'create') {
    $cid = $b['client_id'] ?? ''; if(!$cid) json_error('Cliente requerido');
    $items = $b['items'] ?? [];  if(empty($items)) json_error('Agregá al menos un ítem');

    $subtotal = 0;
    foreach ($items as $it) $subtotal += (float)$it['qty'] * (float)$it['price'];
    $taxRate  = (float)($b['tax_rate'] ?? 0);
    $tax      = round($subtotal * $taxRate / 100, 2);
    $total    = $subtotal + $tax;

    $curCode = $b['currency'] ?? 'ARS';
    $cur = DB::queryOne('SELECT id FROM currencies WHERE tenant_id=? AND code=?',[$tid,$curCode])
        ?? DB::queryOne('SELECT id FROM currencies WHERE tenant_id=? AND is_default=1',[$tid]);
    if (!$cur) json_error('Moneda no configurada');

    // Número correlativo
    $last = DB::queryOne('SELECT number FROM invoices WHERE tenant_id=? ORDER BY created_at DESC LIMIT 1',[$tid]);
    $num  = $last ? 'FAC-'.str_pad((int)substr($last['number'],-4)+1,4,'0',STR_PAD_LEFT) : 'FAC-0001';

    $iid = uuid4();
    DB::execute(
        'INSERT INTO invoices (id,tenant_id,client_id,currency_id,number,type,subtotal,tax_rate,tax,total,issued_at,due_date,status)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,"draft")',
        [$iid,$tid,$cid,$cur['id'],$num,$b['type']??'invoice',$subtotal,$taxRate,$tax,$total,
         $b['issued_at']??date('Y-m-d'),$b['due_date']??null]
    );
    foreach ($items as $idx=>$it) {
        $q=(float)$it['qty']; $p=(float)$it['price'];
        DB::execute(
            'INSERT INTO invoice_items (id,invoice_id,description,quantity,unit_price,total,sort_order) VALUES (?,?,?,?,?,?,?)',
            [uuid4(),$iid,trim($it['description']),$q,$p,round($q*$p,2),$idx]
        );
    }
    json_ok(['id'=>$iid,'number'=>$num,'message'=>'Factura creada']);
}

if ($action === 'send') {
    $id  = $b['id'] ?? ''; if(!$id) json_error('ID requerido');
    $inv = DB::queryOne(
        'SELECT inv.*,cl.name AS cn,cl.email AS ce,cu.code AS currency
           FROM invoices inv JOIN clients cl ON inv.client_id=cl.id JOIN currencies cu ON inv.currency_id=cu.id
          WHERE inv.id=? AND inv.tenant_id=?',[$id,$tid]
    );
    if (!$inv) json_error('Factura no encontrada');
    if (!$inv['ce']) json_error('El cliente no tiene email');

    $items  = DB::query('SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY sort_order',[$id]);
    $rows   = '';
    foreach ($items as $it)
        $rows .= "<tr><td style='padding:8px 0;font-size:14px;color:#3a403d;border-bottom:1px solid #edeeed'>{$it['description']}</td>
                      <td style='padding:8px 0;font-size:14px;color:#3a403d;text-align:center;border-bottom:1px solid #edeeed'>{$it['quantity']}</td>
                      <td style='padding:8px 0;font-size:14px;color:#3a403d;text-align:right;border-bottom:1px solid #edeeed'>".number_format($it['unit_price'],2,',','.')."</td>
                      <td style='padding:8px 0;font-size:14px;font-weight:500;color:#111614;text-align:right;border-bottom:1px solid #edeeed'>".number_format($it['total'],2,',','.')."</td></tr>";

    $total = number_format($inv['total'],2,',','.');
    $due   = $inv['due_date'] ? date('d/m/Y',strtotime($inv['due_date'])) : '—';

    $body = "<h2 style='font-family:Georgia,serif;font-size:20px;font-weight:normal;color:#111614;margin:0 0 4px'>Factura {$inv['number']}</h2>
             <p style='font-size:13px;color:#9ca3a0;margin:0 0 20px'>Hola {$inv['cn']}, te enviamos tu factura.</p>
             <table width='100%' cellpadding='0' cellspacing='0' style='margin-bottom:16px'>
               <thead><tr>
                 <th style='text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:#9ca3a0;padding-bottom:8px'>Descripción</th>
                 <th style='text-align:center;font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:#9ca3a0;padding-bottom:8px'>Cant.</th>
                 <th style='text-align:right;font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:#9ca3a0;padding-bottom:8px'>P. Unit.</th>
                 <th style='text-align:right;font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:#9ca3a0;padding-bottom:8px'>Total</th>
               </tr></thead>
               <tbody>{$rows}</tbody>
             </table>
             <p style='text-align:right;font-size:18px;font-weight:500;color:#1a6b4a;margin:0 0 6px'>{$inv['currency']} {$total}</p>
             <p style='text-align:right;font-size:13px;color:#9ca3a0;margin:0 0 24px'>Vencimiento: {$due}</p>
             <a href='".APP_URL."/login.php' style='display:inline-block;background:#1a6b4a;color:white;text-decoration:none;padding:11px 24px;border-radius:8px;font-size:14px;font-weight:500'>Pagar online</a>";

    $html = email_template("Factura {$inv['number']} — PayFlow", $body);
    send_email($inv['ce'],$inv['cn'],"Factura {$inv['number']}",$html);
    DB::execute('UPDATE invoices SET status="sent" WHERE id=?',[$id]);
    json_ok(['message'=>'Factura enviada']);
}

json_error('Acción no válida');
