<?php
/* ============================================================
   PayFlow — backend/auth/reset-password.php
   POST JSON: { token, password }
   Valida el token y actualiza la contraseña
   ============================================================ */

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';

require_ajax_post();

$body     = get_json_body();
$token    = trim($body['token']    ?? '');
$password = $body['password']      ?? '';

if (!$token || !$password) {
    json_error('Token y contraseña son requeridos.');
}

if (strlen($password) < 8) {
    json_error('La contraseña debe tener al menos 8 caracteres.');
}

// Buscar usuario con este token (comparar hash)
$tokenHash = hash('sha256', $token);
$user = DB::queryOne(
    'SELECT id, name, email, reset_expires
       FROM users
      WHERE reset_token = ?
        AND reset_expires > NOW()
        AND active = 1
      LIMIT 1',
    [$tokenHash]
);

if (!$user) {
    json_error('El enlace expiró o no es válido. Solicitá uno nuevo.', 400);
}

// Actualizar contraseña y limpiar token
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

DB::execute(
    'UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?',
    [$hash, $user['id']]
);

// Opcional: notificar al usuario por email
$emailBody = <<<HTML
<h2 style="font-family:Georgia,serif;font-size:22px;font-weight:normal;color:#111614;margin:0 0 16px;">
  Contraseña actualizada
</h2>
<p style="font-size:15px;color:#3a403d;line-height:1.6;margin:0 0 24px;">
  Hola {$user['name']}, tu contraseña de PayFlow fue actualizada exitosamente.
</p>
<p style="font-size:13px;color:#6b7370;margin:0;">
  Si no realizaste este cambio, contactá a soporte de inmediato.
</p>
HTML;

$html = email_template('Contraseña actualizada — PayFlow', $emailBody);
send_email($user['email'], $user['name'], 'Tu contraseña fue actualizada — PayFlow', $html);

json_ok(['message' => 'Contraseña actualizada correctamente.']);
