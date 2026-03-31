<?php
/* ============================================================
   Zentra — backend/contact.php
   Formulario de contacto de la landing
   ============================================================ */
require_once __DIR__ . '/helpers.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_error('Método no permitido', 405); }

$b       = get_json_body();
$name    = trim($b['name']    ?? '');
$email   = trim($b['email']   ?? '');
$company = trim($b['company'] ?? '');
$phone   = trim($b['phone']   ?? '');
$subject = trim($b['subject'] ?? '');
$message = trim($b['message'] ?? '');

if (!$name)    json_error('El nombre es requerido');
if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) json_error('Email inválido');
if (!$subject) json_error('El asunto es requerido');
if (!$message) json_error('El mensaje es requerido');

$subjectMap = ['demo'=>'Solicitud de demo','pricing'=>'Consulta de precios','support'=>'Soporte técnico','other'=>'Consulta general'];
$subjectLbl = $subjectMap[$subject] ?? $subject;
$date       = date('d/m/Y H:i');

// ── Email confirmación al usuario ──────────────
$companyRow = $company ? "<tr><td style='font-size:13px;color:#6b7370;padding:6px 0;width:120px'>Empresa</td><td style='font-size:13px;color:#111614;padding:6px 0'>".htmlspecialchars($company)."</td></tr>" : '';
$phoneRow   = $phone   ? "<tr><td style='font-size:13px;color:#6b7370;padding:6px 0'>Teléfono</td><td style='font-size:13px;color:#111614;padding:6px 0'>".htmlspecialchars($phone)."</td></tr>" : '';
$msgEsc     = nl2br(htmlspecialchars($message));
$nameSafe   = htmlspecialchars($name);
$emailSafe  = htmlspecialchars($email);
$appUrl     = APP_URL;

$userBody = <<<HTML
<h2 style="font-family:Georgia,serif;font-size:22px;font-weight:normal;color:#111614;margin:0 0 6px">¡Recibimos tu mensaje!</h2>
<p style="font-size:13px;color:#9ca3a0;margin:0 0 28px">Zentra · Gestión de pagos</p>
<p style="font-size:15px;color:#3a403d;line-height:1.7;margin:0 0 24px">
  Hola <strong>{$nameSafe}</strong>, gracias por contactarnos. Ya recibimos tu consulta y nos pondremos en contacto en las próximas 24 horas hábiles.
</p>
<div style="background:#f5f6f5;border-radius:10px;padding:20px 24px;margin:0 0 28px">
  <p style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:#9ca3a0;margin:0 0 14px">Resumen de tu consulta</p>
  <table style="width:100%;border-collapse:collapse">
    <tr><td style="font-size:13px;color:#6b7370;padding:6px 0;width:120px">Asunto</td><td style="font-size:13px;color:#111614;font-weight:500;padding:6px 0">{$subjectLbl}</td></tr>
    {$companyRow}{$phoneRow}
    <tr><td style="font-size:13px;color:#6b7370;padding:6px 0;vertical-align:top">Mensaje</td><td style="font-size:13px;color:#111614;padding:6px 0;line-height:1.6">{$msgEsc}</td></tr>
  </table>
</div>
<p style="font-size:14px;color:#3a403d;line-height:1.7;margin:0 0 20px">
  Mientras tanto, podés explorar Zentra en <a href="{$appUrl}" style="color:#1a6b4a;font-weight:500">zatmeni.ar/zentra</a>.
</p>
HTML;

// ── Email al equipo ────────────────────────────
$companyRowT = $company ? "<tr><td style='font-size:13px;color:#6b7370;padding:7px 0'>Empresa</td><td style='font-size:14px;color:#111614;padding:7px 0'>".htmlspecialchars($company)."</td></tr>" : '';
$phoneRowT   = $phone   ? "<tr><td style='font-size:13px;color:#6b7370;padding:7px 0'>Teléfono</td><td style='font-size:14px;padding:7px 0'><a href='tel:".htmlspecialchars($phone)."' style='color:#1a6b4a'>".htmlspecialchars($phone)."</a></td></tr>" : '';

$teamBody = <<<HTML
<h2 style="font-family:Georgia,serif;font-size:22px;font-weight:normal;color:#111614;margin:0 0 6px">Nueva consulta desde la landing</h2>
<p style="font-size:13px;color:#9ca3a0;margin:0 0 24px">{$date} · Zentra</p>
<div style="background:#f0faf5;border:1px solid rgba(26,107,74,.2);border-radius:10px;padding:20px 24px;margin:0 0 20px">
  <p style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:#1a6b4a;margin:0 0 14px">Datos del contacto</p>
  <table style="width:100%;border-collapse:collapse">
    <tr><td style="font-size:13px;color:#6b7370;padding:7px 0;width:130px">Nombre</td><td style="font-size:14px;color:#111614;font-weight:500;padding:7px 0">{$nameSafe}</td></tr>
    <tr><td style="font-size:13px;color:#6b7370;padding:7px 0">Email</td><td style="font-size:14px;padding:7px 0"><a href="mailto:{$emailSafe}" style="color:#1a6b4a;font-weight:500">{$emailSafe}</a></td></tr>
    {$companyRowT}{$phoneRowT}
    <tr><td style="font-size:13px;color:#6b7370;padding:7px 0">Asunto</td><td style="font-size:14px;color:#111614;font-weight:500;padding:7px 0">{$subjectLbl}</td></tr>
  </table>
</div>
<div style="background:#f5f6f5;border-radius:10px;padding:20px 24px;margin:0 0 24px">
  <p style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:#6b7370;margin:0 0 10px">Mensaje</p>
  <p style="font-size:14px;color:#3a403d;line-height:1.7;margin:0">{$msgEsc}</p>
</div>
<a href="mailto:{$emailSafe}" style="display:inline-block;background:#1a6b4a;color:white;text-decoration:none;padding:10px 22px;border-radius:8px;font-size:14px;font-weight:500">Responder a {$nameSafe}</a>
HTML;

send_email($email, $name, 'Recibimos tu consulta — Zentra', email_template('Recibimos tu consulta', $userBody));
send_email(MAIL_USER, 'Equipo Zentra', "[Contacto] {$subjectLbl} — {$nameSafe}", email_template('Nueva consulta', $teamBody));

json_ok(['message' => '¡Mensaje enviado! Te contactaremos en menos de 24 horas hábiles.']);
