<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
$u = requireRole('admin','superadmin');
$tid = $u['tenant_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';
    if ($action === 'list') {
        $clients = DB::query(
            'SELECT c.id, c.name, c.email, c.phone, c.tax_id, c.address, c.status, c.notes,
                    COALESCE(SUM(CASE WHEN i.status IN ("pending","partial","overdue") THEN i.amount ELSE 0 END),0) AS total_owed
               FROM clients c
               LEFT JOIN contracts ct ON ct.client_id = c.id
               LEFT JOIN installments i ON i.contract_id = ct.id
              WHERE c.tenant_id = ?
              GROUP BY c.id
              ORDER BY c.name ASC',
            [$tid]
        );
        json_ok(['clients' => $clients]);
    }
    if ($action === 'get') {
        $id = $_GET['id'] ?? ''; 
        $c = DB::queryOne('SELECT * FROM clients WHERE id=? AND tenant_id=?',[$id,$tid]);
        if (!$c) json_error('Cliente no encontrado',404);
        json_ok(['client'=>$c]);
    }
    json_error('Acción no válida');
}

require_ajax_post();
$b = get_json_body();
$action = $b['action'] ?? '';

if ($action === 'create') {
    $name = trim($b['name'] ?? '');
    if (!$name) json_error('El nombre es requerido');
    $id = uuid4();
    DB::execute(
        'INSERT INTO clients (id,tenant_id,name,email,phone,tax_id,address,notes,status)
         VALUES (?,?,?,?,?,?,?,?,"active")',
        [$id,$tid,$name,trim($b['email']??''),trim($b['phone']??''),trim($b['tax_id']??''),trim($b['address']??''),trim($b['notes']??'')]
    );
    // Crear usuario de acceso si se solicitó
    if (!empty($b['create_user']) && !empty($b['email'])) {
        $pw  = bin2hex(random_bytes(6));
        $uid = uuid4();
        DB::execute(
            'INSERT INTO users (id,tenant_id,name,email,password_hash,role,active) VALUES (?,?,?,?,?,?,1)',
            [$uid,$tid,$name,$b['email'],password_hash($pw,PASSWORD_BCRYPT,['cost'=>12]),'client']
        );
        DB::execute('UPDATE clients SET user_id=? WHERE id=?',[$uid,$id]);
        $html = email_template('Acceso a tu cuenta PayFlow',
            "<h2 style='font-family:Georgia,serif;font-size:20px;font-weight:normal;color:#111614;margin:0 0 14px'>Tu cuenta está lista</h2>
             <p style='font-size:15px;color:#3a403d;line-height:1.6;margin:0 0 20px'>Hola {$name}, el negocio te habilitó acceso al portal de pagos.</p>
             <p style='font-size:14px;color:#3a403d;margin:0 0 6px'><strong>Email:</strong> {$b['email']}</p>
             <p style='font-size:14px;color:#3a403d;margin:0 0 24px'><strong>Contraseña temporal:</strong> {$pw}</p>
             <a href='".APP_URL."/login.php' style='display:inline-block;background:#1a6b4a;color:white;text-decoration:none;padding:11px 24px;border-radius:8px;font-size:14px;font-weight:500'>Ingresar al portal</a>"
        );
        send_email($b['email'],$name,'Tu acceso al portal de pagos',$html);
    }
    json_ok(['id'=>$id,'message'=>'Cliente creado']);
}

if ($action === 'update') {
    $id = $b['id'] ?? ''; if (!$id) json_error('ID requerido');
    DB::execute(
        'UPDATE clients SET name=?,email=?,phone=?,tax_id=?,address=?,notes=? WHERE id=? AND tenant_id=?',
        [trim($b['name']??''),trim($b['email']??''),trim($b['phone']??''),trim($b['tax_id']??''),trim($b['address']??''),trim($b['notes']??''),$id,$tid]
    );
    json_ok(['message'=>'Cliente actualizado']);
}

if ($action === 'toggle_status') {
    $id = $b['id'] ?? '';
    $cur = $b['status'] ?? '';
    $new = $cur === 'inactive' ? 'active' : 'inactive';
    DB::execute('UPDATE clients SET status=? WHERE id=? AND tenant_id=?',[$new,$id,$tid]);
    json_ok(['message'=>'Estado actualizado','new_status'=>$new]);
}

json_error('Acción no válida');
