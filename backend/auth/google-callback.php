<?php
/* ============================================================
   PayFlow — backend/auth/google-callback.php
   ============================================================ */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';

start_session();

// ── Errores de Google ──────────────────────────
if (!empty($_GET['error'])) {
    header('Location: ../../login.php?error=google_denied');
    exit;
}

// ── Validar state CSRF ─────────────────────────
$state        = $_GET['state'] ?? '';
$sessionState = $_SESSION['oauth_state'] ?? '';
unset($_SESSION['oauth_state']);

if (!$state || !$sessionState || !hash_equals($sessionState, $state)) {
    header('Location: ../../login.php?error=csrf');
    exit;
}

// ── Validar code ───────────────────────────────
$code = $_GET['code'] ?? '';
if (!$code) {
    header('Location: ../../login.php?error=no_code');
    exit;
}

// ── Intercambiar code por token ────────────────
$tokenRes = _oauth_post('https://oauth2.googleapis.com/token', [
    'code'          => $code,
    'client_id'     => trim(GOOGLE_CLIENT_ID),
    'client_secret' => trim(GOOGLE_CLIENT_SECRET),
    'redirect_uri'  => trim(GOOGLE_REDIRECT_URI),
    'grant_type'    => 'authorization_code',
]);

if (!$tokenRes || empty($tokenRes['access_token'])) {
    error_log('Google token error: ' . json_encode($tokenRes));
    header('Location: ../../login.php?error=token_failed');
    exit;
}

// ── Obtener perfil ─────────────────────────────
$profile = _oauth_get(
    'https://www.googleapis.com/oauth2/v3/userinfo',
    $tokenRes['access_token']
);

if (!$profile || empty($profile['email'])) {
    header('Location: ../../login.php?error=profile_failed');
    exit;
}

$googleId = $profile['sub'];
$email    = strtolower(trim($profile['email']));
$name     = $profile['name'] ?? $email;

// ── Buscar o crear usuario ─────────────────────
$user = DB::queryOne(
    'SELECT id, tenant_id, name, email, role, active, google_id
       FROM users WHERE google_id = ? OR email = ? LIMIT 1',
    [$googleId, $email]
);

if ($user && !$user['active']) {
    header('Location: ../../login.php?error=inactive');
    exit;
}

if (!$user) {
    $newId = uuid4();
    DB::execute(
        'INSERT INTO users (id, tenant_id, name, email, google_id, role, active)
         VALUES (?, NULL, ?, ?, ?, "client", 1)',
        [$newId, $name, $email, $googleId]
    );
    $user = ['id'=>$newId,'tenant_id'=>null,'name'=>$name,'email'=>$email,'role'=>'client'];
} else {
    if (empty($user['google_id'])) {
        DB::execute('UPDATE users SET google_id = ? WHERE id = ?', [$googleId, $user['id']]);
    }
}

// ── Iniciar sesión ─────────────────────────────
session_set_user($user);

$map = [
    'superadmin' => 'panel-superadmin.php',
    'admin'      => 'panel-admin.php',
    'client'     => 'panel-client.php',
];
header('Location: ../../' . ($map[$user['role']] ?? 'index.php'));
exit;

// ── Helpers HTTP ──────────────────────────────
function _oauth_post(string $url, array $data): ?array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    ]);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($err) error_log('OAuth cURL error: ' . $err);
    return $res ? json_decode($res, true) : null;
}

function _oauth_get(string $url, string $token): ?array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $token],
    ]);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($err) error_log('OAuth cURL error: ' . $err);
    return $res ? json_decode($res, true) : null;
}
