<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
requireRole('superadmin');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $admins = DB::query(
        'SELECT u.id, u.name, u.email, u.active, u.created_at, u.tenant_id, t.name AS tenant_name
           FROM users u
           LEFT JOIN tenants t ON u.tenant_id = t.id
          WHERE u.role = "admin"
          ORDER BY u.created_at DESC'
    );
    json_ok(['admins'=>$admins]);
}

require_ajax_post();
$b = get_json_body();
$action = $b['action'] ?? '';

if ($action === 'create') {
    $name  = trim($b['name']     ?? ''); if(!$name)  json_error('Nombre requerido');
    $email = trim($b['email']    ?? ''); if(!$email) json_error('Email requerido');
    $pw    = $b['password']      ?? ''; if(strlen($pw)<8) json_error('Contraseña mínimo 8 caracteres');
    $tid   = $b['tenant_id']     ?? ''; if(!$tid)   json_error('Negocio requerido');
    $exists= DB::queryOne('SELECT id FROM users WHERE email=?',[$email]);
    if ($exists) json_error('El email ya está registrado');
    $uid = uuid4();
    DB::execute(
        'INSERT INTO users (id,tenant_id,name,email,password_hash,role,active) VALUES (?,?,?,?,?,?,1)',
        [$uid,$tid,$name,$email,password_hash($pw,PASSWORD_BCRYPT,['cost'=>12]),'admin']
    );
    json_ok(['id'=>$uid,'message'=>'Admin creado']);
}

if ($action === 'suspend') {
    DB::execute('UPDATE users SET active=0 WHERE id=? AND role="admin"',[$b['id']??'']);
    json_ok(['message'=>'Admin suspendido']);
}
if ($action === 'activate') {
    DB::execute('UPDATE users SET active=1 WHERE id=? AND role="admin"',[$b['id']??'']);
    json_ok(['message'=>'Admin activado']);
}
if ($action === 'reset_password') {
    $id   = $b['id'] ?? '';
    $user = DB::queryOne('SELECT id,name,email FROM users WHERE id=? AND role="admin"',[$id]);
    if (!$user) json_error('Admin no encontrado');
    $token   = generate_token();
    $expires = time() + RESET_TOKEN_EXPIRY;
    DB::execute('UPDATE users SET reset_token=?,reset_expires=FROM_UNIXTIME(?) WHERE id=?',[hash('sha256',$token),$expires,$id]);
    $link = APP_URL.'/login.php?token='.urlencode($token);
    $body = "<h2 style='font-family:Georgia,serif;font-size:20px;font-weight:normal;color:#111614;margin:0 0 14px'>Restablecer contraseña</h2>
             <p style='font-size:15px;color:#3a403d;line-height:1.6;margin:0 0 24px'>Hola {$user['name']}, el superadmin solicitó un reset de tu contraseña.</p>
             <a href='{$link}' style='display:inline-block;background:#1a6b4a;color:white;text-decoration:none;padding:11px 24px;border-radius:8px;font-size:14px;font-weight:500'>Crear nueva contraseña</a>";
    send_email($user['email'],$user['name'],'Reset de contraseña — PayFlow',email_template('Reset de contraseña',$body));
    json_ok(['message'=>'Email de reset enviado']);
}

json_error('Acción no válida');
