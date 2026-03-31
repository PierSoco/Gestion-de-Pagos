<?php
/* ============================================================
   PayFlow — backend/auth/session-check.php
   Middleware de autenticación para endpoints protegidos.

   USO en cualquier endpoint PHP protegido:
     require_once __DIR__ . '/../../auth/session-check.php';
     // $currentUser queda disponible como array con id, role, tenant_id, etc.

   Para restringir por rol:
     requireRole('admin', 'superadmin');
   ============================================================ */

require_once __DIR__ . '/../helpers.php';

// Verificar y devolver usuario de sesión (o cookie "recordarme")
function get_authenticated_user(): ?array {
    $user = session_get_user();
    if ($user) return $user;

    // Intentar autenticar con cookie "recordarme"
    $token = $_COOKIE['remember_token'] ?? '';
    if (!$token) return null;

    require_once __DIR__ . '/../db.php';
    $tokenHash = hash('sha256', $token);

    $dbUser = DB::queryOne(
        'SELECT id, tenant_id, name, email, role, active
           FROM users
          WHERE reset_token = ?
            AND reset_expires > NOW()
            AND active = 1
          LIMIT 1',
        [$tokenHash]
    );

    if (!$dbUser) {
        setcookie('remember_token', '', time() - 3600, '/', '', APP_ENV === 'production', true);
        return null;
    }

    // Renovar sesión desde la cookie
    session_set_user($dbUser);
    return session_get_user();
}

// Require login — redirige o devuelve error JSON según el contexto
function requireLogin(): array {
    $user = get_authenticated_user();
    if (!$user) {
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
            json_error('Sesión expirada. Por favor iniciá sesión.', 401);
        } else {
            header('Location: ' . rtrim(APP_URL, '/') . '/login.php?expired=1');
            exit;
        }
    }
    return $user;
}

// Require rol específico
function requireRole(string ...$roles): array {
    $user = requireLogin();
    if (!empty($roles) && !in_array($user['role'], $roles, true)) {
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
            json_error('No tenés permisos para esta acción.', 403);
        } else {
            header('Location: ' . rtrim(APP_URL, '/') . '/index.php?error=forbidden');
            exit;
        }
    }
    return $user;
}

// Disponible automáticamente al hacer require de este archivo
$currentUser = get_authenticated_user();
