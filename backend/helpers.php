<?php
/* ============================================================
   PayFlow — backend/helpers.php
   ============================================================ */

require_once __DIR__ . '/config.php';

function log_audit($action, $entity_type, $entity_id = null, $details = null) {
    if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
        return;
    }
    
    $superadmin_id = $_SESSION['user_id'];
    $details_json = $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null;
    
    DB::execute(
        'INSERT INTO audit_logs (id, superadmin_id, action, entity_type, entity_id, details) 
         VALUES (uuid(), ?, ?, ?, ?, ?)',
        [$superadmin_id, $action, $entity_type, $entity_id, $details_json]
    );
}

// ── Respuestas JSON ────────────────────────────
function json_ok(array $data = [], int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['success' => true], $data));
    exit;
}

function json_error(string $message, int $code = 400): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

function require_ajax_post(): void {
    if (
        $_SERVER['REQUEST_METHOD'] !== 'POST' ||
        ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest'
    ) {
        json_error('Método no permitido.', 405);
    }
}

function get_json_body(): array {
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

// ── Sesión segura ──────────────────────────────
function start_session(): void {
    if (session_status() !== PHP_SESSION_NONE) return;

    // Forzar carpeta de sesiones dentro del proyecto
    // para evitar problemas en hosting compartido
    $sessDir = __DIR__ . '/../sessions';
    if (!is_dir($sessDir)) {
        mkdir($sessDir, 0700, true);
    }
    session_save_path($sessDir);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => (APP_ENV === 'production'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function session_set_user(array $user): void {
    start_session();
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['tenant_id'] = $user['tenant_id'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['name']      = $user['name'];
    $_SESSION['email']     = $user['email'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_at']  = time();
}

function session_get_user(): ?array {
    start_session();
    if (empty($_SESSION['logged_in'])) return null;
    if (!isset($_COOKIE['remember_token'])) {
        if (time() - ($_SESSION['login_at'] ?? 0) > SESSION_LIFETIME) {
            session_destroy();
            return null;
        }
    }
    return [
        'id'        => $_SESSION['user_id'],
        'tenant_id' => $_SESSION['tenant_id'],
        'role'      => $_SESSION['role'],
        'name'      => $_SESSION['name'],
        'email'     => $_SESSION['email'],
    ];
}

function require_auth(string ...$roles): array {
    $user = session_get_user();
    if (!$user) json_error('No autenticado.', 401);
    if (!empty($roles) && !in_array($user['role'], $roles, true)) {
        json_error('Sin permisos suficientes.', 403);
    }
    return $user;
}

function session_destroy_user(): void {
    start_session();
    session_unset();
    session_destroy();
    setcookie('remember_token', '', time() - 3600, '/', '', APP_ENV === 'production', true);
}

// ── UUID v4 ────────────────────────────────────
function uuid4(): string {
    $data    = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

// ── Token seguro ───────────────────────────────
function generate_token(int $bytes = 32): string {
    return bin2hex(random_bytes($bytes));
}

// ── Email ──────────────────────────────────────
function send_email(string $to, string $toName, string $subject, string $htmlBody): bool {
    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        return _send_email_smtp($to, $toName, $subject, $htmlBody);
    }
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=utf-8\r\n";
    $headers .= "From: " . MAIL_FROM_NAME . " <" . MAIL_USER . ">\r\n";
    return mail($to, $subject, $htmlBody, $headers);
}

function _send_email_smtp(string $to, string $toName, string $subject, string $htmlBody): bool {
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USER;
        $mail->Password   = MAIL_PASS;
        $mail->SMTPSecure = MAIL_ENCRYPTION === 'ssl'
            ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
            : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int) MAIL_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(MAIL_USER, MAIL_FROM_NAME);
        $mail->addAddress($to, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->send();
        return true;
    } catch (\Exception $e) {
        error_log('SMTP Error: ' . $e->getMessage());
        return false;
    }
}

function email_template(string $title, string $body): string {
    return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><title>{$title}</title></head>
<body style="margin:0;padding:0;background:#f5f6f5;font-family:'Helvetica Neue',Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="padding:40px 20px;">
    <tr><td align="center">
      <table width="540" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.07);">
        <tr><td style="background:#1a6b4a;padding:28px 36px;">
          <span style="font-family:Georgia,serif;font-size:22px;color:white;">PayFlow</span>
        </td></tr>
        <tr><td style="padding:36px 36px 28px;">{$body}</td></tr>
        <tr><td style="padding:20px 36px 28px;border-top:1px solid #ebebea;">
          <p style="margin:0;font-size:12px;color:#9ca3a0;line-height:1.5;">
            Este email fue generado automáticamente por PayFlow.<br>
            Si no esperabas este mensaje, podés ignorarlo.
          </p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;
}
