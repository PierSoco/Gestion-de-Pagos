<?php
/* ============================================================
   PayFlow — backend/auth/login.php
   POST JSON: { email, password, remember }
   ============================================================ */

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';

require_ajax_post();

$body     = get_json_body();
$email    = trim($body['email']    ?? '');
$password = $body['password']      ?? '';
$remember = (bool)($body['remember'] ?? false);

// ── Validación básica ──────────────────────────
if (!$email || !$password) {
    json_error('Email y contraseña son requeridos.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_error('Email inválido.');
}

// ── Buscar usuario activo ──────────────────────
$user = DB::queryOne(
    'SELECT id, tenant_id, name, email, password_hash, role, active
       FROM users
      WHERE email = ? AND active = 1
      LIMIT 1',
    [$email]
);

if (!$user || !password_verify($password, $user['password_hash'] ?? '')) {
    // Mismo mensaje para no revelar si el email existe
    json_error('Credenciales incorrectas.', 401);
}

// ── Iniciar sesión ────────────────────────────
session_set_user($user);

// ── Cookie "recordarme" ───────────────────────
if ($remember) {
    $token   = generate_token();
    $expires = time() + REMEMBER_LIFETIME;

    // Guardar hash del token en la DB
    DB::execute(
        'UPDATE users SET reset_token = ?, reset_expires = FROM_UNIXTIME(?) WHERE id = ?',
        [hash('sha256', $token), $expires, $user['id']]
    );

    setcookie('remember_token', $token, [
        'expires'  => $expires,
        'path'     => '/',
        'secure'   => APP_ENV === 'production',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// ── Redirigir según rol ───────────────────────
$redirectMap = [
    'superadmin' => 'panel-superadmin.php',
    'admin'      => 'panel-admin.php',
    'client'     => 'panel-client.php',
];

json_ok([
    'redirect' => $redirectMap[$user['role']] ?? 'index.php',
    'role'     => $user['role'],
    'name'     => $user['name'],
]);
