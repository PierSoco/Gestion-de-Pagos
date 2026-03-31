<?php
/* ============================================================
   Zentra — backend/register.php
   Registro de nuevo negocio + admin
   ============================================================ */
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_error('Método no permitido', 405); }

$b = get_json_body();

// ── Datos del negocio ──────────────────────────
$bizName    = trim($b['biz_name']    ?? '');
$bizRubro   = trim($b['biz_rubro']   ?? '');
$bizPhone   = trim($b['biz_phone']   ?? '');
$bizCity    = trim($b['biz_city']    ?? '');
$bizWebsite = trim($b['biz_website'] ?? '');

// ── Datos del admin ────────────────────────────
$adminName  = trim($b['admin_name']  ?? '');
$adminEmail = strtolower(trim($b['admin_email'] ?? ''));
$adminPhone = trim($b['admin_phone'] ?? '');
$adminPw    = $b['admin_password']          ?? '';
$adminPwC   = $b['admin_password_confirm']  ?? '';
$acceptTos  = !empty($b['accept_tos']);

// ── Validaciones ───────────────────────────────
if (!$bizName)    json_error('El nombre del negocio es requerido');
if (!$bizRubro)   json_error('El rubro es requerido');
if (!$bizCity)    json_error('La ciudad/país es requerida');
if (!$adminName)  json_error('Tu nombre es requerido');
if (!$adminEmail || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) json_error('Email inválido');
if (!$adminPw || strlen($adminPw) < 8) json_error('La contraseña debe tener al menos 8 caracteres');
if ($adminPw !== $adminPwC) json_error('Las contraseñas no coinciden');
if (!$acceptTos)  json_error('Debés aceptar los términos y condiciones');

// ── Verificar email único ──────────────────────
$exists = DB::queryOne('SELECT id FROM users WHERE email = ?', [$adminEmail]);
if ($exists) json_error('Ya existe una cuenta con ese email. ¿Querés iniciar sesión?');

// ── Crear tenant ───────────────────────────────
// Generar slug a partir del nombre del negocio
$slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-',
    iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $bizName) ?: $bizName
));
$slug = trim(preg_replace('/-+/', '-', $slug), '-');
if (!$slug) $slug = 'negocio';

// Garantizar slug único
$slugBase = $slug;
$i = 1;
while (DB::queryOne('SELECT id FROM tenants WHERE slug = ?', [$slug])) {
    $slug = $slugBase . '-' . $i++;
}

$tenantId = uuid4();
DB::execute(
    'INSERT INTO tenants (id, name, slug, email, active) VALUES (?, ?, ?, ?, 1)',
    [$tenantId, $bizName, $slug, $adminEmail]
);

// ── Monedas: ARS (default) + USD ──────────────
// FIX: el INSERT original tenía 4 '?' pero pasaba 5 parámetros → PDOException
// Solución: usar '?' para TODOS los valores dinámicos
DB::execute(
    'INSERT INTO currencies (id, tenant_id, code, symbol, exchange_rate, is_default)
     VALUES (?, ?, ?, ?, ?, ?)',
    [uuid4(), $tenantId, 'ARS', '$', 1.000000, 1]
);
DB::execute(
    'INSERT INTO currencies (id, tenant_id, code, symbol, exchange_rate, is_default)
     VALUES (?, ?, ?, ?, ?, ?)',
    [uuid4(), $tenantId, 'USD', 'U$S', 1.000000, 0]
);

// ── Crear usuario admin ────────────────────────
$adminId = uuid4();
$hash    = password_hash($adminPw, PASSWORD_BCRYPT, ['cost' => 12]);
DB::execute(
    'INSERT INTO users (id, tenant_id, name, email, password_hash, role, active)
     VALUES (?, ?, ?, ?, ?, ?, 1)',
    [$adminId, $tenantId, $adminName, $adminEmail, $hash, 'admin']
);

// ── Insertar en admin_tenants ──────────────────
DB::execute(
    'INSERT IGNORE INTO admin_tenants (id, user_id, tenant_id, role) VALUES (?, ?, ?, ?)',
    [uuid4(), $adminId, $tenantId, 'owner']
);

// ── Notificación de bienvenida (in_app) ────────
// Guardamos datos extra del negocio en el mensaje de la notificación
$notifMsg = "Negocio: {$bizName} | Rubro: {$bizRubro} | Ciudad: {$bizCity}";
if ($bizPhone)   $notifMsg .= " | Tel: {$bizPhone}";
if ($bizWebsite) $notifMsg .= " | Web: {$bizWebsite}";
if ($adminPhone) $notifMsg .= " | Tel. admin: {$adminPhone}";

DB::execute(
    'INSERT INTO notifications (id, tenant_id, client_id, user_id, type, channel, title, message)
     VALUES (?, ?, NULL, ?, ?, ?, ?, ?)',
    [
        uuid4(), $tenantId, $adminId,
        'system', 'in_app',
        '¡Bienvenido a Zentra!',
        $notifMsg,
    ]
);

// ── $date debe definirse ANTES de usarse en heredocs ──
// FIX: en el original $date se usaba dentro del heredoc $notifBody
// pero se declaraba DESPUÉS, causando un warning/error en PHP
$date     = date('d/m/Y H:i');
$loginUrl = APP_URL . '/login.php';

// ── Email de bienvenida al nuevo admin ─────────
$welcomeBody = <<<HTML
<h2 style="font-family:Georgia,serif;font-size:22px;font-weight:normal;color:#111614;margin:0 0 6px">¡Tu cuenta está lista!</h2>
<p style="font-size:13px;color:#9ca3a0;margin:0 0 24px">Zentra · Gestión de pagos</p>
<p style="font-size:15px;color:#3a403d;line-height:1.7;margin:0 0 24px">
  Hola <strong>{$adminName}</strong>, tu cuenta y tu negocio <strong>{$bizName}</strong> ya están activos en Zentra. Podés empezar a gestionar tus cobros ahora mismo.
</p>
<div style="background:#f5f6f5;border-radius:10px;padding:18px 22px;margin:0 0 28px">
  <table style="width:100%;border-collapse:collapse">
    <tr><td style="font-size:13px;color:#6b7370;padding:5px 0;width:100px">Negocio</td><td style="font-size:13px;color:#111614;font-weight:500;padding:5px 0">{$bizName}</td></tr>
    <tr><td style="font-size:13px;color:#6b7370;padding:5px 0">Rubro</td><td style="font-size:13px;color:#111614;padding:5px 0">{$bizRubro}</td></tr>
    <tr><td style="font-size:13px;color:#6b7370;padding:5px 0">Ciudad</td><td style="font-size:13px;color:#111614;padding:5px 0">{$bizCity}</td></tr>
    <tr><td style="font-size:13px;color:#6b7370;padding:5px 0">Email</td><td style="font-size:13px;color:#111614;padding:5px 0">{$adminEmail}</td></tr>
  </table>
</div>
<p style="margin:0 0 28px">
  <a href="{$loginUrl}" style="display:inline-block;background:#1a6b4a;color:white;text-decoration:none;padding:12px 28px;border-radius:8px;font-size:15px;font-weight:500">Ingresar a Zentra →</a>
</p>
<p style="font-size:13px;color:#9ca3a0;margin:0">Si necesitás ayuda escribinos a <a href="mailto:info@zatmeni.ar" style="color:#1a6b4a">info@zatmeni.ar</a></p>
HTML;

send_email($adminEmail, $adminName, '¡Bienvenido a Zentra!', email_template('¡Tu cuenta está lista!', $welcomeBody));

// ── Notificar al superadmin ────────────────────
$notifBody = <<<HTML
<h2 style="font-family:Georgia,serif;font-size:22px;font-weight:normal;color:#111614;margin:0 0 6px">Nuevo registro en Zentra</h2>
<p style="font-size:13px;color:#9ca3a0;margin:0 0 24px">{$date} · Sistema</p>
<div style="background:#f0faf5;border:1px solid rgba(26,107,74,.2);border-radius:10px;padding:20px 24px;margin:0 0 20px">
  <p style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:#1a6b4a;margin:0 0 14px">Datos del registro</p>
  <table style="width:100%;border-collapse:collapse">
    <tr><td style="font-size:13px;color:#6b7370;padding:6px 0;width:130px">Negocio</td><td style="font-size:14px;color:#111614;font-weight:500;padding:6px 0">{$bizName}</td></tr>
    <tr><td style="font-size:13px;color:#6b7370;padding:6px 0">Rubro</td><td style="font-size:14px;color:#111614;padding:6px 0">{$bizRubro}</td></tr>
    <tr><td style="font-size:13px;color:#6b7370;padding:6px 0">Ciudad</td><td style="font-size:14px;color:#111614;padding:6px 0">{$bizCity}</td></tr>
    <tr><td style="font-size:13px;color:#6b7370;padding:6px 0">Admin</td><td style="font-size:14px;color:#111614;font-weight:500;padding:6px 0">{$adminName}</td></tr>
    <tr><td style="font-size:13px;color:#6b7370;padding:6px 0">Email</td><td style="font-size:14px;padding:6px 0"><a href="mailto:{$adminEmail}" style="color:#1a6b4a">{$adminEmail}</a></td></tr>
  </table>
</div>
HTML;

send_email(MAIL_USER, 'Zentra', "[Nuevo registro] {$bizName}", email_template('Nuevo registro', $notifBody));

// ── Iniciar sesión automáticamente ────────────
$newUser = [
    'id'        => $adminId,
    'tenant_id' => $tenantId,
    'name'      => $adminName,
    'email'     => $adminEmail,
    'role'      => 'admin',
];
session_set_user($newUser);

json_ok([
    'message'  => '¡Cuenta creada! Redirigiendo a tu panel…',
    'redirect' => 'panel-admin.php',
]);