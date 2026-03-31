<?php
/* ============================================================
   PayFlow — backend/auth/forgot-password.php
   POST JSON: { email }
   Genera token, guarda en DB y envía email con enlace
   ============================================================ */

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';

require_ajax_post();

$body  = get_json_body();
$email = trim($body['email'] ?? '');

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_error('Email inválido.');
}

// Buscar usuario (no revelar si no existe)
$user = DB::queryOne(
    'SELECT id, name, email FROM users WHERE email = ? AND active = 1 LIMIT 1',
    [$email]
);

if ($user) {
    $token   = generate_token();
    $expires = time() + RESET_TOKEN_EXPIRY;

    // Guardar hash del token (nunca el token en texto plano)
    DB::execute(
        'UPDATE users SET reset_token = ?, reset_expires = FROM_UNIXTIME(?) WHERE id = ?',
        [hash('sha256', $token), $expires, $user['id']]
    );

    $resetLink = APP_URL . '/login.php?token=' . urlencode($token);
    $expHours  = round(RESET_TOKEN_EXPIRY / 3600);

    $emailBody = <<<HTML
    <h2 style="font-family:Georgia,serif;font-size:22px;font-weight:normal;color:#111614;margin:0 0 16px;">
      Restablecer contraseña
    </h2>
    <p style="font-size:15px;color:#3a403d;line-height:1.6;margin:0 0 24px;">
      Hola {$user['name']}, recibimos una solicitud para restablecer la contraseña de tu cuenta en PayFlow.
    </p>
    <p style="margin:0 0 32px;">
      <a href="{$resetLink}"
         style="display:inline-block;background:#1a6b4a;color:white;text-decoration:none;
                padding:12px 28px;border-radius:8px;font-size:15px;font-weight:500;">
        Restablecer contraseña
      </a>
    </p>
    <p style="font-size:13px;color:#6b7370;margin:0 0 8px;">
      Este enlace expira en {$expHours} horas.
    </p>
    <p style="font-size:13px;color:#6b7370;margin:0;">
      Si no solicitaste esto, podés ignorar este email. Tu contraseña no cambiará.
    </p>
    HTML;

    $html = email_template('Restablecer tu contraseña — PayFlow', $emailBody);
    send_email($user['email'], $user['name'], 'Restablecer tu contraseña — PayFlow', $html);
}

// Siempre responder OK (seguridad anti-enumeración)
json_ok(['message' => 'Si el email existe, recibirás instrucciones en breve.']);
