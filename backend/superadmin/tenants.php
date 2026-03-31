<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
requireRole('superadmin');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $tenants = DB::query(
        'SELECT t.id, t.name, t.slug, t.email, t.active, t.created_at,
                COUNT(DISTINCT CASE WHEN u.role="admin" THEN u.id END) AS admin_count,
                COUNT(DISTINCT cl.id)  AS client_count,
                COUNT(DISTINCT p.id)   AS payment_count,
                COALESCE(SUM(p.amount), 0) AS total_revenue
        FROM tenants t
        LEFT JOIN users u ON u.tenant_id = t.id
        LEFT JOIN clients cl ON cl.tenant_id = t.id
        LEFT JOIN payments p ON p.tenant_id = t.id AND p.status="completed"
        GROUP BY t.id ORDER BY t.created_at DESC'
    );
    json_ok(['tenants'=>$tenants]);
}

require_ajax_post();
$b = get_json_body();
$action = $b['action'] ?? '';

if ($action === 'create') {
    $name  = trim($b['name']  ?? ''); if(!$name)  json_error('Nombre requerido');
    $slug  = trim($b['slug']  ?? ''); if(!$slug)  json_error('Slug requerido');
    $email = trim($b['email'] ?? ''); if(!$email) json_error('Email requerido');
    $slug  = strtolower(preg_replace('/[^a-z0-9-]/','',$slug));
    $exists = DB::queryOne('SELECT id FROM tenants WHERE slug=?',[$slug]);
    if ($exists) json_error('El slug ya está en uso');
    $tid = uuid4();
    DB::beginTransaction();
    try {
        $tid = uuid4();
        DB::execute('INSERT INTO tenants (id,name,slug,email,active) VALUES (?,?,?,?,1)', [$tid,$name,$slug,$email]);
        DB::execute('INSERT INTO currencies (id,tenant_id,code,symbol,exchange_rate,is_default) VALUES (?,?,?,?,1,1)', [uuid4(),$tid,'ARS','$',1]);
        DB::commit();
        json_ok(['id'=>$tid,'message'=>'Negocio creado con éxito']);
    } catch (Exception $e) {
        DB::rollBack();
        json_error('Ocurrió un error al crear el negocio.');
    }
}

// Ejemplo: Cuando se suspende un negocio
if ($action === 'suspend') {
    $tenant_id = $b['id'] ?? '';
    DB::execute('UPDATE tenants SET active=0 WHERE id=?', [$tenant_id]);
    
    // Registrar en auditoría
    log_audit('suspend_tenant', 'tenant', $tenant_id, ['reason' => 'Suspensión manual desde panel']);
    
    json_ok(['message'=>'Negocio suspendido']);
}

// Ejemplo: Cuando se activa un negocio
if ($action === 'activate') {
    DB::beginTransaction();
    try {
        DB::execute('UPDATE tenants SET active=1 WHERE id=?',[$b['id']??'']);
        DB::commit();
        json_ok(['message'=>'Negocio activado']);
    } catch (Exception $e) {
        DB::rollBack();
        json_error('Ocurrió un error al activar el negocio.');
    }
}


if ($action === 'update') {
    $id    = $b['id']    ?? ''; if(!$id)    json_error('ID requerido');
    $name  = trim($b['name']  ?? ''); if(!$name)  json_error('Nombre requerido');
    $email = trim($b['email'] ?? ''); if(!$email) json_error('Email requerido');
    $slug  = strtolower(preg_replace('/[^a-z0-9-]/','',trim($b['slug'] ?? '')));
    if (!$slug) json_error('Slug requerido');
    // Verificar slug único (excluyendo el propio tenant)
    $exists = DB::queryOne('SELECT id FROM tenants WHERE slug=? AND id!=?',[$slug,$id]);
    if ($exists) json_error('El slug ya está en uso por otro negocio');
    DB::execute('UPDATE tenants SET name=?,email=?,slug=? WHERE id=?',[$name,$email,$slug,$id]);
    json_ok(['message'=>'Negocio actualizado']);
}

json_error('Acción no válida');
