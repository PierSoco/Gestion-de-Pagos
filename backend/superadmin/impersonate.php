<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
require_ajax_post();
requireRole('superadmin');

$b   = get_json_body();
$tid = $b['tenant_id'] ?? '';
if (!$tid) json_error('Tenant requerido');

$tenant = DB::queryOne('SELECT id,name FROM tenants WHERE id=? AND active=1',[$tid]);
if (!$tenant) json_error('Negocio no encontrado o suspendido');

// Buscar un admin del tenant
$admin = DB::queryOne('SELECT id,name,email,role,tenant_id FROM users WHERE tenant_id=? AND role="admin" AND active=1 LIMIT 1',[$tid]);
if (!$admin) json_error('Este negocio no tiene admins activos');

// Guardar superadmin original en sesión para poder volver
start_session();
$_SESSION['superadmin_original'] = [
    'id'        => $_SESSION['user_id'],
    'name'      => $_SESSION['name'],
    'email'     => $_SESSION['email'],
    'tenant_id' => $_SESSION['tenant_id'],
    'role'      => 'superadmin',
];

session_set_user($admin);
json_ok(['message'=>'Acceso concedido como admin de '.$tenant['name']]);
