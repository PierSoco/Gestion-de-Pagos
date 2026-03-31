<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
$u = requireRole('admin','superadmin');
$tid = $u['tenant_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';
    if ($action === 'list') {
        $plans = DB::query(
            'SELECT p.id, p.name, p.description, p.amount, p.billing_cycle,
                    p.installments, p.active, cu.code AS currency, cu.symbol
               FROM plans p
               JOIN currencies cu ON p.currency_id = cu.id
              WHERE p.tenant_id = ? AND p.active = 1
              ORDER BY p.name ASC',
            [$tid]
        );
        json_ok(['plans' => $plans]);
    }
}

require_ajax_post();
$b = get_json_body();
$action = $b['action'] ?? '';

if ($action === 'create') {
    $name = trim($b['name'] ?? ''); if (!$name) json_error('Nombre requerido');
    $amount = (float)($b['amount'] ?? 0); if ($amount <= 0) json_error('Monto inválido');
    $installments = (int)($b['installments'] ?? 1);
    $curCode = $b['currency'] ?? 'ARS';
    $cur = DB::queryOne('SELECT id FROM currencies WHERE tenant_id=? AND code=?', [$tid, $curCode])
        ?? DB::queryOne('SELECT id FROM currencies WHERE tenant_id=? AND is_default=1', [$tid]);
    if (!$cur) json_error('Moneda no configurada');
    $id = uuid4();
    DB::execute(
        'INSERT INTO plans (id,tenant_id,currency_id,name,description,amount,billing_cycle,installments,active)
         VALUES (?,?,?,?,?,?,?,?,1)',
        [$id,$tid,$cur['id'],$name,trim($b['description']??''),$amount,$b['billing_cycle']??'monthly',$installments]
    );
    json_ok(['id'=>$id,'message'=>'Plan creado']);
}

json_error('Acción no válida');