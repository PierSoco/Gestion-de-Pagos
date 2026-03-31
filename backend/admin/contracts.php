<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
$u = requireRole('admin','superadmin');
$tid = $u['tenant_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $status = $_GET['status'] ?? '';
    $sql = 'SELECT ct.id, ct.start_date, ct.end_date, ct.status, ct.total_installments, ct.paid_installments,
                   cl.name AS client_name, pl.name AS plan_name, pl.amount, cu.code AS currency
              FROM contracts ct
              JOIN clients   cl ON ct.client_id = cl.id
              JOIN plans     pl ON ct.plan_id   = pl.id
              JOIN currencies cu ON pl.currency_id = cu.id
             WHERE cl.tenant_id = ?';
    $params = [$tid];
    if ($status) { $sql .= ' AND ct.status=?'; $params[]=$status; }
    $sql .= ' ORDER BY ct.created_at DESC LIMIT 200';
    json_ok(['contracts' => DB::query($sql,$params)]);
}

require_ajax_post();
$b = get_json_body();
$action = $b['action'] ?? '';

if ($action === 'create') {
    $cid  = $b['client_id'] ?? ''; if(!$cid) json_error('Cliente requerido');
    $pid  = $b['plan_id']   ?? ''; if(!$pid) json_error('Plan requerido');
    $start= $b['start_date']?? date('Y-m-d');
    $plan = DB::queryOne('SELECT * FROM plans WHERE id=? AND tenant_id=?',[$pid,$tid]);
    if (!$plan) json_error('Plan no encontrado');

    $ctId = uuid4();
    $n    = (int)$plan['installments'];
    DB::execute(
        'INSERT INTO contracts (id,client_id,plan_id,start_date,status,total_installments,paid_installments)
         VALUES (?,?,?,?,"active",?,0)',
        [$ctId,$cid,$pid,$start,$n]
    );
    // Generar cuotas automáticamente
    for ($i=1; $i<=$n; $i++) {
        $due = date('Y-m-d', strtotime($start." +".($i-1)." months"));
        DB::execute(
            'INSERT INTO installments (id,contract_id,currency_id,number,amount,due_date,status)
             VALUES (?,?,?,?,?,?,"pending")',
            [uuid4(),$ctId,$plan['currency_id'],$i,$plan['amount'],$due]
        );
    }
    json_ok(['id'=>$ctId,'message'=>'Contrato creado con '.$n.' cuota(s)']);
}

if ($action === 'pause') {
    $id = $b['id']??''; if(!$id) json_error('ID requerido');
    DB::execute('UPDATE contracts SET status="paused" WHERE id=? AND client_id IN (SELECT id FROM clients WHERE tenant_id=?)',[$id,$tid]);
    json_ok(['message'=>'Contrato pausado']);
}
if ($action === 'cancel') {
    $id = $b['id']??'';
    DB::execute('UPDATE contracts SET status="cancelled" WHERE id=? AND client_id IN (SELECT id FROM clients WHERE tenant_id=?)',[$id,$tid]);
    json_ok(['message'=>'Contrato cancelado']);
}
if ($action === 'reactivate') {
    $id = $b['id']??'';
    DB::execute('UPDATE contracts SET status="active" WHERE id=? AND client_id IN (SELECT id FROM clients WHERE tenant_id=?)',[$id,$tid]);
    json_ok(['message'=>'Contrato reactivado']);
}

json_error('Acción no válida');
