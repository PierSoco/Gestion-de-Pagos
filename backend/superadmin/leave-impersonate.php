<?php
/* ============================================================
   PayFlow — backend/superadmin/leave-impersonate.php
   Restaura la sesión del superadmin original
   ============================================================ */
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/session-check.php';

start_session();

// Verificar que hay una sesión original guardada
$original = $_SESSION['superadmin_original'] ?? null;
if (!$original) {
    // No hay impersonación activa, redirigir al panel normal
    header('Location: ../../panel-superadmin.php');
    exit;
}

// Restaurar sesión del superadmin
$_SESSION['user_id']   = $original['id'];
$_SESSION['tenant_id'] = $original['tenant_id'];
$_SESSION['role']      = $original['role'];
$_SESSION['name']      = $original['name'];
$_SESSION['email']     = $original['email'];
$_SESSION['logged_in'] = true;
$_SESSION['login_at']  = time();
unset($_SESSION['superadmin_original']);

header('Location: ../../panel-superadmin.php');
exit;
