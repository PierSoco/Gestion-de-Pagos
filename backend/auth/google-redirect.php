<?php
/* ============================================================
   PayFlow — backend/auth/google-redirect.php
   ============================================================ */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../helpers.php';

// Verificar que el CLIENT_ID esté configurado antes de redirigir
if (empty(GOOGLE_CLIENT_ID) || GOOGLE_CLIENT_ID === 'CAMBIAR_client_id.apps.googleusercontent.com') {
    http_response_code(500);
    die('<p style="font-family:sans-serif;color:red;padding:20px">
        <strong>Error de configuración:</strong> GOOGLE_CLIENT_ID no está configurado en backend/config.php.<br>
        Abrí ese archivo y reemplazá el valor con tu Client ID de Google Cloud Console.
    </p>');
}

if (empty(GOOGLE_CLIENT_SECRET) || GOOGLE_CLIENT_SECRET === 'CAMBIAR_client_secret') {
    http_response_code(500);
    die('<p style="font-family:sans-serif;color:red;padding:20px">
        <strong>Error de configuración:</strong> GOOGLE_CLIENT_SECRET no está configurado en backend/config.php.
    </p>');
}

start_session();

// Generar state CSRF
$state = generate_token(16);
$_SESSION['oauth_state'] = $state;

$params = http_build_query([
    'client_id'     => trim(GOOGLE_CLIENT_ID),
    'redirect_uri'  => trim(GOOGLE_REDIRECT_URI),
    'response_type' => 'code',
    'scope'         => 'openid email profile',
    'access_type'   => 'online',
    'state'         => $state,
    'prompt'        => 'select_account',
]);

header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params);
exit;
