<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
$u = requireRole('admin','superadmin');
$tid = $u['tenant_id'];

require_ajax_post();
$b = get_json_body();
$action = $b['action'] ?? '';

if ($action === 'update_tenant') {
    $name  = trim($b['name']  ?? '');
    $email = trim($b['email'] ?? '');
    if (!$name) json_error('Nombre requerido');
    DB::execute('UPDATE tenants SET name=?,email=? WHERE id=?',[$name,$email,$tid]);
    // Actualizar moneda por defecto
    if (!empty($b['currency'])) {
        DB::execute('UPDATE currencies SET is_default=0 WHERE tenant_id=?',[$tid]);
        DB::execute('UPDATE currencies SET is_default=1 WHERE tenant_id=? AND code=?',[$tid,$b['currency']]);
    }
    json_ok(['message'=>'Configuración guardada']);
}

if ($action === 'update_profile') {
    $name  = trim($b['name']  ?? '');
    $email = trim($b['email'] ?? '');
    if (!$name || !$email) json_error('Nombre y email requeridos');
    $params = [$name,$email];
    $sql    = 'UPDATE users SET name=?,email=?';
    if (!empty($b['password'])) {
        if (strlen($b['password']) < 8) json_error('La contraseña debe tener al menos 8 caracteres');
        $sql .= ',password_hash=?';
        $params[] = password_hash($b['password'],PASSWORD_BCRYPT,['cost'=>12]);
    }
    $sql .= ' WHERE id=?';
    $params[] = $u['id'];
    DB::execute($sql,$params);
    json_ok(['message'=>'Perfil actualizado']);
}

json_error('Acción no válida');
