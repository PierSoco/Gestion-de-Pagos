<?php
/* ============================================================
   PayFlow — generate_hashes.php
   EJECUTAR UNA SOLA VEZ desde cPanel > Administrador de archivos
   o subir por FTP a la raíz del sitio y acceder por navegador.
   BORRAR INMEDIATAMENTE después de ejecutar.
   URL: https://zatmeni.ar/zpagos/generate_hashes.php
   ============================================================ */

// Seguridad mínima: solo ejecutar desde localhost o con clave
$secret = $_GET['key'] ?? '';
if ($secret !== 'zatmeni_setup_2024') {
    die('Acceso denegado. Agregá ?key=zatmeni_setup_2024 a la URL.');
}

require_once __DIR__ . '/backend/config.php';
require_once __DIR__ . '/backend/db.php';

header('Content-Type: text/plain; charset=utf-8');

$usuarios = [
    'info@zatmeni.ar'          => 'zatmeni.ar',
    'pierreetche2006@gmail.com'=> '24junio2021',
    'rutaslibres17@gmail.com'  => '24junio2021',
];

echo "=== PayFlow — Generando hashes bcrypt ===\n\n";

foreach ($usuarios as $email => $clave) {
    $hash = password_hash($clave, PASSWORD_BCRYPT, ['cost' => 12]);

    $rows = DB::execute(
        'UPDATE users SET password_hash = ? WHERE email = ?',
        [$hash, $email]
    );

    if ($rows > 0) {
        echo "OK  → $email\n";
        echo "    Hash: $hash\n\n";
    } else {
        echo "WARN → $email — no se encontró el usuario en la DB.\n\n";
    }
}

echo "=== Listo. BORRÁ ESTE ARCHIVO AHORA. ===\n";
echo "Podés eliminarlo desde cPanel > Administrador de archivos.\n";
