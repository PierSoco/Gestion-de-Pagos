<?php
/* ============================================================
   PayFlow — backend/auth/logout.php
   GET/POST: cierra sesión y redirige al login
   ============================================================ */

require_once __DIR__ . '/../helpers.php';

session_destroy_user();
header('Location: ../../login.php');
exit;
