<?php
require_once __DIR__ . '/backend/helpers.php';
require_once __DIR__ . '/backend/auth/session-check.php';
if ($currentUser) {
    switch ($currentUser['role']) {
        case 'superadmin': header('Location: panel-superadmin.php'); exit;
        case 'admin':      header('Location: panel-admin.php');      exit;
        case 'client':     header('Location: panel-client.php');     exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Crear cuenta — Zentra</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    :root{
      --accent:#1a6b4a;--accent-l:#22896e;--accent-d:#134f37;
      --ink:#111614;--ink-2:#3a403d;--ink-3:#6b7370;--ink-4:#9ca3a0;
      --surface:#fff;--surface-2:#f5f6f5;--surface-3:#edeeed;
      --border:rgba(0,0,0,.08);--border-2:rgba(0,0,0,.13);
      --danger:#c0392b;--danger-bg:rgba(192,57,43,.06);
      --accent-glow:rgba(26,107,74,.12);
      --fd:'DM Serif Display',Georgia,serif;
      --fb:'DM Sans',system-ui,sans-serif;
      --ease:cubic-bezier(.22,1,.36,1);
    }
    html,body{height:100%;font-family:var(--fb);font-size:15px;color:var(--ink);background:var(--surface-2);-webkit-font-smoothing:antialiased}
    body{display:flex;flex-direction:column;min-height:100vh}
    .reg-nav{background:#fff;border-bottom:1px solid var(--border);padding:0 28px;height:60px;display:flex;align-items:center;justify-content:space-between}
    .reg-logo{display:flex;align-items:center;gap:9px;text-decoration:none}
    .reg-logo-mark{width:30px;height:30px;background:var(--accent);border-radius:8px;display:flex;align-items:center;justify-content:center}
    .reg-logo-text{font-family:var(--fd);font-size:18px;color:var(--ink)}
    .reg-nav-link{font-size:13px;color:var(--ink-3);text-decoration:none}
    .reg-nav-link:hover{color:var(--ink)}
    .reg-wrap{flex:1;display:flex;align-items:stretch;max-width:1000px;margin:0 auto;width:100%;padding:40px 20px}
    .steps-sidebar{width:220px;flex-shrink:0;padding-right:40px;padding-top:8px}
    .steps-title{font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.7px;color:var(--ink-4);margin-bottom:20px}
    .step-item{display:flex;align-items:flex-start;gap:12px;padding:10px 0;position:relative}
    .step-item:not(:last-child)::after{content:'';position:absolute;left:15px;top:38px;width:2px;height:calc(100% - 16px);background:var(--border)}
    .step-num{width:30px;height:30px;border-radius:50%;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:500;color:var(--ink-4);background:#fff;flex-shrink:0;position:relative;z-index:1;transition:all .3s}
    .step-item.active .step-num{border-color:var(--accent);background:var(--accent);color:#fff}
    .step-item.done .step-num{border-color:var(--accent);background:var(--accent);color:#fff}
    .step-item.done .step-num::after{content:'✓'}
    .step-item.done .step-num span{display:none}
    .step-label{font-size:13px;color:var(--ink-4);padding-top:6px;transition:color .3s;font-weight:400}
    .step-item.active .step-label{color:var(--ink);font-weight:500}
    .step-item.done .step-label{color:var(--accent)}
    .reg-form-wrap{flex:1;background:#fff;border:1px solid var(--border);border-radius:16px;padding:36px 40px;box-shadow:0 2px 16px rgba(0,0,0,.06)}
    .step-panel{display:none;animation:fadeStep .35s var(--ease)}
    .step-panel.active{display:block}
    @keyframes fadeStep{from{opacity:0;transform:translateX(12px)}to{opacity:1;transform:none}}
    .step-panel-title{font-family:var(--fd);font-size:26px;color:var(--ink);margin-bottom:6px}
    .step-panel-sub{font-size:14px;color:var(--ink-3);margin-bottom:32px;line-height:1.6}
    .field{display:flex;flex-direction:column;gap:6px;margin-bottom:18px}
    .field label{font-size:13px;font-weight:500;color:var(--ink-2);display:flex;justify-content:space-between}
    .field-opt{font-size:12px;font-weight:400;color:var(--ink-4)}
    .field input,.field select,.field textarea{padding:10px 13px;border:1px solid var(--border-2);border-radius:9px;font-family:var(--fb);font-size:14px;color:var(--ink);background:#fff;outline:none;transition:border-color .2s,box-shadow .2s;width:100%}
    .field input:focus,.field select:focus,.field textarea:focus{border-color:var(--accent);box-shadow:0 0 0 3px var(--accent-glow)}
    .field input.invalid{border-color:var(--danger);box-shadow:0 0 0 3px rgba(192,57,43,.1)}
    .field input.valid{border-color:rgba(26,107,74,.4)}
    .field-err{font-size:12px;color:var(--danger);min-height:16px}
    .two-col{display:grid;grid-template-columns:1fr 1fr;gap:14px}
    .pw-wrap{position:relative}
    .pw-wrap input{padding-right:42px}
    .pw-toggle{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--ink-4);display:flex;align-items:center;padding:2px}
    .pw-toggle:hover{color:var(--ink)}
    .pw-strength{margin-top:6px}
    .pw-bar{height:3px;background:var(--border);border-radius:99px;overflow:hidden;margin-bottom:4px}
    .pw-bar-fill{height:100%;border-radius:99px;transition:width .3s,background .3s;width:0}
    .pw-lbl{font-size:11px;color:var(--ink-4)}
    /* TOS */
    .tos-box{background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:16px 18px;height:230px;overflow-y:auto;font-size:13px;color:var(--ink-3);line-height:1.7;margin-bottom:16px}
    .tos-box strong{color:var(--ink-2)}
    .tos-box h4{color:var(--ink-2);font-size:12.5px;margin:12px 0 3px;font-weight:600}
    .tos-box a{color:var(--accent)}
    .tos-check{display:flex;align-items:flex-start;gap:10px;font-size:14px;color:var(--ink-2);cursor:pointer;line-height:1.5}
    .tos-check input{margin-top:2px;accent-color:var(--accent);width:16px;height:16px;flex-shrink:0}
    /* Botones */
    .step-nav{display:flex;justify-content:space-between;align-items:center;margin-top:32px;padding-top:24px;border-top:1px solid var(--border)}
    .btn-back{display:flex;align-items:center;gap:6px;background:none;border:1px solid var(--border-2);border-radius:9px;font-family:var(--fb);font-size:14px;color:var(--ink-2);cursor:pointer;padding:10px 18px;transition:background .15s}
    .btn-back:hover{background:var(--surface-2)}
    .btn-next{display:flex;align-items:center;gap:7px;background:var(--accent);border:none;border-radius:9px;font-family:var(--fb);font-size:14px;font-weight:500;color:#fff;cursor:pointer;padding:10px 22px;transition:background .2s,box-shadow .2s}
    .btn-next:hover{background:var(--accent-l);box-shadow:0 4px 14px rgba(26,107,74,.3)}
    .btn-next:disabled{opacity:.55;cursor:not-allowed}
    .progress-bar{height:3px;background:var(--border);border-radius:99px;overflow:hidden;margin-bottom:32px}
    .progress-fill{height:100%;background:var(--accent);border-radius:99px;transition:width .4s var(--ease)}
    /* Resumen */
    .summary-block{background:var(--surface-2);border-radius:10px;padding:18px 20px;margin-bottom:16px}
    .summary-block-title{font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--ink-4);margin-bottom:12px;display:flex;align-items:center;gap:5px}
    .summary-row{display:flex;justify-content:space-between;align-items:baseline;font-size:13.5px;padding:7px 0;border-bottom:1px solid var(--border)}
    .summary-row:last-child{border-bottom:none}
    .sr-label{color:var(--ink-3);flex-shrink:0;padding-right:12px}
    .sr-value{color:var(--ink);font-weight:500;text-align:right;word-break:break-word}
    .summary-hint{font-size:12px;color:var(--ink-4);margin-top:6px;display:flex;align-items:center;gap:4px}
    /* Éxito */
    .success-panel{text-align:center;padding:20px 0}
    .success-icon{width:72px;height:72px;border-radius:50%;background:rgba(26,107,74,.1);display:flex;align-items:center;justify-content:center;margin:0 auto 24px;color:var(--accent)}
    .success-panel h2{font-family:var(--fd);font-size:28px;color:var(--ink);margin-bottom:10px}
    .success-panel p{font-size:15px;color:var(--ink-3);line-height:1.65;max-width:380px;margin:0 auto 28px}
    .btn-go{display:inline-flex;align-items:center;gap:8px;background:var(--accent);color:#fff;text-decoration:none;padding:13px 28px;border-radius:10px;font-family:var(--fb);font-size:15px;font-weight:500;transition:background .2s,box-shadow .2s}
    .btn-go:hover{background:var(--accent-l);box-shadow:0 4px 16px rgba(26,107,74,.3)}
    .form-err{background:var(--danger-bg);border:1px solid rgba(192,57,43,.2);border-radius:8px;padding:10px 14px;font-size:13px;color:var(--danger);margin-top:12px;display:none}
    .form-err.show{display:block}
    @keyframes spin{to{transform:rotate(360deg)}}
    @media(max-width:700px){
      .steps-sidebar{display:none}
      .reg-form-wrap{padding:24px 20px}
      .two-col{grid-template-columns:1fr}
      .reg-wrap{padding:20px 14px}
    }
  </style>
</head>
<body>

<nav class="reg-nav">
  <a href="index.php" class="reg-logo">
    <div class="reg-logo-mark">
      <svg width="16" height="16" viewBox="0 0 36 36" fill="none">
        <path d="M10 26V14l8-4 8 4v12" stroke="white" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M14 26v-6h8v6" stroke="white" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
    </div>
    <span class="reg-logo-text">Zentra</span>
  </a>
  <a href="login.php" class="reg-nav-link">¿Ya tenés cuenta? Ingresá →</a>
</nav>

<div class="reg-wrap">
  <aside class="steps-sidebar">
    <div class="steps-title">Tu registro</div>
    <div class="step-item active" id="sidebar-step-1"><div class="step-num"><span>1</span></div><div class="step-label">Tu negocio</div></div>
    <div class="step-item" id="sidebar-step-2"><div class="step-num"><span>2</span></div><div class="step-label">Tu cuenta</div></div>
    <div class="step-item" id="sidebar-step-3"><div class="step-num"><span>3</span></div><div class="step-label">Confirmación</div></div>
    <div class="step-item" id="sidebar-step-4"><div class="step-num"><span>4</span></div><div class="step-label">Términos</div></div>
  </aside>

  <div class="reg-form-wrap">
    <div class="progress-bar"><div class="progress-fill" id="progress-fill" style="width:25%"></div></div>

    <!-- PASO 1 -->
    <div class="step-panel active" id="panel-1">
      <h2 class="step-panel-title">Contanos sobre tu negocio</h2>
      <p class="step-panel-sub">Esta información nos ayuda a configurar tu espacio en Zentra.</p>
      <div class="field">
        <label>Nombre del negocio *</label>
        <input type="text" id="biz_name" placeholder="Ej: Estudio Contable García, Gym FitPro…" autocomplete="organization">
        <span class="field-err" id="err-biz_name"></span>
      </div>
      <div class="two-col">
        <div class="field">
          <label>Rubro *</label>
          <select id="biz_rubro">
            <option value="">Seleccioná tu rubro…</option>
            <option>Estudio contable / Finanzas</option>
            <option>Salud y bienestar</option>
            <option>Educación / Clases particulares</option>
            <option>Gimnasio / Deportes</option>
            <option>Tecnología / Software</option>
            <option>Consultoría / Servicios profesionales</option>
            <option>Comercio / Retail</option>
            <option>Inmobiliaria</option>
            <option>Gastronomía</option>
            <option>Otro</option>
          </select>
          <span class="field-err" id="err-biz_rubro"></span>
        </div>
        <div class="field">
          <label>Ciudad / País *</label>
          <input type="text" id="biz_city" placeholder="Ej: Buenos Aires, Argentina">
          <span class="field-err" id="err-biz_city"></span>
        </div>
      </div>
      <div class="two-col">
        <div class="field">
          <label>Teléfono del negocio <span class="field-opt">Opcional</span></label>
          <input type="tel" id="biz_phone" placeholder="+54 11 1234-5678">
        </div>
        <div class="field">
          <label>Sitio web <span class="field-opt">Opcional</span></label>
          <input type="url" id="biz_website" placeholder="https://tunegocio.com">
        </div>
      </div>
      <div class="step-nav">
        <span></span>
        <button class="btn-next" onclick="goNext(1)">Siguiente <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg></button>
      </div>
    </div>

    <!-- PASO 2 -->
    <div class="step-panel" id="panel-2">
      <h2 class="step-panel-title">Creá tu acceso</h2>
      <p class="step-panel-sub">Estos datos son para ingresar a Zentra. Sos el administrador del negocio.</p>
      <div class="two-col">
        <div class="field">
          <label>Tu nombre completo *</label>
          <input type="text" id="admin_name" placeholder="Nombre y apellido" autocomplete="name">
          <span class="field-err" id="err-admin_name"></span>
        </div>
        <div class="field">
          <label>Tu teléfono *</label>
          <input type="tel" id="admin_phone" placeholder="+54 11 1234-5678">
          <span class="field-err" id="err-admin_phone"></span>
        </div>
      </div>
      <div class="field">
        <label>Email *</label>
        <input type="email" id="admin_email" placeholder="vos@tuempresa.com" autocomplete="email">
        <span class="field-err" id="err-admin_email"></span>
      </div>
      <div class="field">
        <label>Contraseña *</label>
        <div class="pw-wrap">
          <input type="password" id="admin_password" placeholder="Mínimo 8 caracteres" autocomplete="new-password" oninput="checkPw(this.value)">
          <button type="button" class="pw-toggle" onclick="togglePw('admin_password')"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
        </div>
        <div class="pw-strength"><div class="pw-bar"><div class="pw-bar-fill" id="pw-fill"></div></div><div class="pw-lbl" id="pw-lbl"></div></div>
        <span class="field-err" id="err-admin_password"></span>
      </div>
      <div class="field">
        <label>Repetí la contraseña *</label>
        <div class="pw-wrap">
          <input type="password" id="admin_password_confirm" placeholder="Igual que la anterior" autocomplete="new-password">
          <button type="button" class="pw-toggle" onclick="togglePw('admin_password_confirm')"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
        </div>
        <span class="field-err" id="err-admin_password_confirm"></span>
      </div>
      <div class="step-nav">
        <button class="btn-back" onclick="goStep(1)"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg> Volver</button>
        <button class="btn-next" onclick="goNext(2)">Siguiente <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg></button>
      </div>
    </div>

    <!-- PASO 3: RESUMEN -->
    <div class="step-panel" id="panel-3">
      <h2 class="step-panel-title">Revisá tus datos</h2>
      <p class="step-panel-sub">Confirmá que todo esté bien antes de continuar. Si algo está mal, podés volver a editarlo.</p>

      <div class="summary-block">
        <div class="summary-block-title">
          <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
          Tu negocio
        </div>
        <div class="summary-row"><span class="sr-label">Nombre</span><span class="sr-value" id="s-biz-name">—</span></div>
        <div class="summary-row"><span class="sr-label">Rubro</span><span class="sr-value" id="s-biz-rubro">—</span></div>
        <div class="summary-row"><span class="sr-label">Ciudad / País</span><span class="sr-value" id="s-biz-city">—</span></div>
        <div class="summary-row" id="s-phone-row" style="display:none"><span class="sr-label">Teléfono negocio</span><span class="sr-value" id="s-biz-phone">—</span></div>
        <div class="summary-row" id="s-web-row" style="display:none"><span class="sr-label">Sitio web</span><span class="sr-value" id="s-biz-web">—</span></div>
      </div>

      <div class="summary-block">
        <div class="summary-block-title">
          <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
          Tu cuenta de admin
        </div>
        <div class="summary-row"><span class="sr-label">Nombre completo</span><span class="sr-value" id="s-admin-name">—</span></div>
        <div class="summary-row"><span class="sr-label">Email</span><span class="sr-value" id="s-admin-email">—</span></div>
        <div class="summary-row"><span class="sr-label">Teléfono</span><span class="sr-value" id="s-admin-phone">—</span></div>
        <div class="summary-row"><span class="sr-label">Contraseña</span><span class="sr-value">••••••••</span></div>
      </div>

      <p class="summary-hint">
        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        ¿Algo está mal? Usá "Editar datos" para corregirlo.
      </p>

      <div class="step-nav">
        <button class="btn-back" onclick="goStep(2)"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg> Editar datos</button>
        <button class="btn-next" onclick="goStep(4)">Confirmar y continuar <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg></button>
      </div>
    </div>

    <!-- PASO 4: TOS -->
    <div class="step-panel" id="panel-4">
      <h2 class="step-panel-title">Términos y condiciones</h2>
      <p class="step-panel-sub">Leé y aceptá los términos para crear tu cuenta en Zentra.</p>

      <div class="tos-box">
        <strong>Términos y Condiciones de Uso — Zentra by Zatmeni</strong><br>
        <span style="font-size:11px;color:var(--ink-4)">Última actualización: marzo 2026</span><br><br>

        <h4>1. Aceptación de los términos</h4>
        Al registrarte y utilizar Zentra, declarás haber leído y aceptado en su totalidad estos Términos. Si no estás de acuerdo, no podés hacer uso del servicio. El uso continuado implica aceptación de cualquier actualización futura.<br><br>

        <h4>2. Descripción del servicio</h4>
        Zentra es una plataforma SaaS de gestión de pagos, contratos, cuotas y facturación. Zatmeni actúa como proveedor tecnológico y no es parte en las transacciones entre el administrador y sus clientes finales.<br><br>

        <h4>3. Registro y elegibilidad</h4>
        Para usar Zentra debés tener al menos 18 años, proporcionar información veraz y mantenerla actualizada. Zentra se reserva el derecho de rechazar registros o cancelar cuentas que incumplan estas condiciones.<br><br>

        <h4>4. Cuenta y seguridad</h4>
        Sos responsable de mantener la confidencialidad de tus credenciales y de toda actividad realizada desde tu cuenta. Debés notificar a <a href="mailto:info@zatmeni.ar">info@zatmeni.ar</a> ante cualquier acceso no autorizado. Zatmeni no será responsable por pérdidas derivadas de uso no autorizado.<br><br>

        <h4>5. Privacidad y protección de datos personales</h4>
        Zentra cumple con la <strong>Ley 25.326 de Protección de Datos Personales (Argentina)</strong> y, en la medida aplicable, con el GDPR europeo. Los datos se utilizan exclusivamente para la prestación del servicio y no se comparten ni venden a terceros salvo obligación legal. Los titulares tienen derecho de acceso, rectificación y supresión de sus datos.<br><br>

        <h4>6. Pagos, facturación y gateways</h4>
        Las transacciones están sujetas a los términos de los gateways integrados (MercadoPago, Stripe). Zentra no almacena datos de tarjetas ni información financiera sensible. Los precios se expresan en la moneda configurada por el administrador (ARS o USD).<br><br>

        <h4>7. Monedas admitidas</h4>
        La plataforma opera con <strong>Peso Argentino (ARS)</strong> y <strong>Dólar estadounidense (USD)</strong>. Las tasas de cambio son referenciales y no constituyen asesoramiento financiero.<br><br>

        <h4>8. Propiedad intelectual</h4>
        Todo el contenido, marca, diseño y código fuente de Zentra son propiedad de Zatmeni, protegidos por las leyes de propiedad intelectual. Queda prohibida su reproducción sin autorización expresa.<br><br>

        <h4>9. Usos prohibidos</h4>
        Queda prohibido usar Zentra para actividades ilícitas o fraudulentas; intentar acceder a sistemas de otros usuarios; introducir código malicioso; realizar ataques de denegación de servicio o ingeniería inversa sobre la plataforma.<br><br>

        <h4>10. Limitación de responsabilidad</h4>
        Zatmeni no garantiza que el servicio sea ininterrumpido o libre de errores. No será responsable por daños indirectos, pérdida de datos o lucro cesante derivados del uso o imposibilidad de uso del servicio.<br><br>

        <h4>11. Disponibilidad y mantenimiento</h4>
        Nos comprometemos a una disponibilidad igual o superior al 99% mensual. Los mantenimientos programados se comunicarán con al menos 48 hs de anticipación. Las interrupciones por fuerza mayor o fallas de terceros proveedores no son responsabilidad de Zatmeni.<br><br>

        <h4>12. Suspensión y cancelación de cuenta</h4>
        Zatmeni puede suspender o cancelar cuentas por incumplimiento, uso fraudulento o requerimiento legal. El usuario puede solicitar cancelación enviando un email a <a href="mailto:info@zatmeni.ar">info@zatmeni.ar</a>. Los datos serán conservados según los plazos legales aplicables.<br><br>

        <h4>13. Modificaciones al servicio y a los términos</h4>
        Zatmeni puede modificar o discontinuar el servicio y actualizar estos Términos. Los cambios se notificarán con al menos <strong>15 días de anticipación</strong> por email. El uso continuado tras la notificación implica aceptación.<br><br>

        <h4>14. Ley aplicable y jurisdicción</h4>
        Estos Términos se rigen por las leyes de la <strong>República Argentina</strong>. Las disputas serán sometidas a los tribunales ordinarios de la Ciudad de Buenos Aires, renunciando a cualquier otro fuero.<br><br>

        <h4>15. Contacto</h4>
        Consultas, reclamos o ejercicio de derechos sobre datos: <a href="mailto:info@zatmeni.ar">info@zatmeni.ar</a> · Zatmeni, Buenos Aires, Argentina.
      </div>

      <label class="tos-check">
        <input type="checkbox" id="accept_tos">
        <span>Leí y acepto los <strong>Términos y Condiciones</strong> de uso de Zentra, incluyendo la política de privacidad.</span>
      </label>

      <div class="form-err" id="reg-err"></div>

      <div class="step-nav">
        <button class="btn-back" onclick="goStep(3)"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg> Volver</button>
        <button class="btn-next" id="btn-submit" onclick="submitRegistro()">
          Crear mi cuenta
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
        </button>
      </div>
    </div>

    <!-- ÉXITO -->
    <div class="step-panel" id="panel-success">
      <div class="success-panel">
        <div class="success-icon"><svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg></div>
        <h2>¡Ya sos parte de Zentra!</h2>
        <p>Tu cuenta y tu negocio están activos. Te enviamos un email de confirmación. Redirigiendo a tu panel…</p>
        <a href="panel-admin.php" class="btn-go">Ir a mi panel <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg></a>
      </div>
    </div>

  </div>
</div>

<script>
let currentStep = 1;
const totalSteps = 4;

function goStep(n) {
  document.getElementById('panel-' + currentStep).classList.remove('active');
  document.getElementById('sidebar-step-' + currentStep).classList.remove('active');
  if (n > currentStep) {
    document.getElementById('sidebar-step-' + currentStep).classList.add('done');
  } else {
    for (let i = n; i <= totalSteps; i++) {
      document.getElementById('sidebar-step-' + i)?.classList.remove('done');
    }
  }
  currentStep = n;
  document.getElementById('panel-' + n).classList.add('active');
  document.getElementById('sidebar-step-' + n).classList.add('active');
  document.getElementById('progress-fill').style.width = (n / totalSteps * 100) + '%';
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function goNext(step) {
  if (step === 1 && !validateStep1()) return;
  if (step === 2 && !validateStep2()) return;
  if (step === 3) buildSummary();
  goStep(step + 1);
}

function setErr(id, msg) {
  const el = document.getElementById('err-' + id);
  if (el) el.textContent = msg;
  const input = document.getElementById(id);
  if (input) { input.classList.toggle('invalid', !!msg); input.classList.toggle('valid', !msg && input.value); }
  return !msg;
}

function validateStep1() {
  let ok = true;
  if (!document.getElementById('biz_name').value.trim())  { setErr('biz_name','El nombre es requerido'); ok=false; } else setErr('biz_name','');
  if (!document.getElementById('biz_rubro').value)        { setErr('biz_rubro','Seleccioná un rubro'); ok=false; } else setErr('biz_rubro','');
  if (!document.getElementById('biz_city').value.trim())  { setErr('biz_city','La ciudad es requerida'); ok=false; } else setErr('biz_city','');
  return ok;
}

function validateStep2() {
  let ok = true;
  if (!document.getElementById('admin_name').value.trim())  { setErr('admin_name','Tu nombre es requerido'); ok=false; } else setErr('admin_name','');
  if (!document.getElementById('admin_phone').value.trim()) { setErr('admin_phone','Tu teléfono es requerido'); ok=false; } else setErr('admin_phone','');
  const email = document.getElementById('admin_email').value.trim();
  if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { setErr('admin_email','Email inválido'); ok=false; } else setErr('admin_email','');
  const pw = document.getElementById('admin_password').value;
  if (pw.length < 8) { setErr('admin_password','Mínimo 8 caracteres'); ok=false; } else setErr('admin_password','');
  if (pw !== document.getElementById('admin_password_confirm').value) { setErr('admin_password_confirm','Las contraseñas no coinciden'); ok=false; } else setErr('admin_password_confirm','');
  return ok;
}

function buildSummary() {
  const v = id => document.getElementById(id).value.trim();
  document.getElementById('s-biz-name').textContent   = v('biz_name')  || '—';
  document.getElementById('s-biz-rubro').textContent  = v('biz_rubro') || '—';
  document.getElementById('s-biz-city').textContent   = v('biz_city')  || '—';
  document.getElementById('s-admin-name').textContent  = v('admin_name')  || '—';
  document.getElementById('s-admin-email').textContent = v('admin_email') || '—';
  document.getElementById('s-admin-phone').textContent = v('admin_phone') || '—';

  const phone = v('biz_phone');
  const web   = v('biz_website');
  const phoneRow = document.getElementById('s-phone-row');
  const webRow   = document.getElementById('s-web-row');

  if (phone) { document.getElementById('s-biz-phone').textContent = phone; phoneRow.style.display = ''; }
  else { phoneRow.style.display = 'none'; }

  if (web) { document.getElementById('s-biz-web').textContent = web; webRow.style.display = ''; }
  else { webRow.style.display = 'none'; }
}

function togglePw(id) {
  const input = document.getElementById(id);
  input.type = input.type === 'password' ? 'text' : 'password';
}

function checkPw(val) {
  let score = 0;
  if (val.length >= 8)  score++;
  if (val.length >= 12) score++;
  if (/[A-Z]/.test(val)) score++;
  if (/[0-9]/.test(val)) score++;
  if (/[^A-Za-z0-9]/.test(val)) score++;
  const levels = [
    {pct:'20%',color:'#c0392b',lbl:'Muy débil'},
    {pct:'40%',color:'#e67e22',lbl:'Débil'},
    {pct:'60%',color:'#f1c40f',lbl:'Regular'},
    {pct:'80%',color:'#27ae60',lbl:'Fuerte'},
    {pct:'100%',color:'#1a6b4a',lbl:'Muy fuerte'},
  ];
  const l = levels[Math.max(0, Math.min(score-1, 4))];
  const fill = document.getElementById('pw-fill');
  const lbl  = document.getElementById('pw-lbl');
  if (!val.length) { fill.style.width = '0'; lbl.textContent = ''; return; }
  fill.style.width = l.pct; fill.style.background = l.color;
  lbl.textContent = l.lbl; lbl.style.color = l.color;
}

async function submitRegistro() {
  const tos   = document.getElementById('accept_tos');
  const errEl = document.getElementById('reg-err');
  errEl.classList.remove('show');

  if (!tos.checked) {
    errEl.textContent = 'Debés aceptar los términos y condiciones para continuar.';
    errEl.classList.add('show');
    return;
  }

  const btn = document.getElementById('btn-submit');
  btn.disabled = true;
  btn.innerHTML = 'Creando tu cuenta… <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation:spin .8s linear infinite;vertical-align:middle"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>';

  const payload = {
    biz_name:               document.getElementById('biz_name').value.trim(),
    biz_rubro:              document.getElementById('biz_rubro').value,
    biz_phone:              document.getElementById('biz_phone').value.trim(),
    biz_city:               document.getElementById('biz_city').value.trim(),
    biz_website:            document.getElementById('biz_website').value.trim(),
    admin_name:             document.getElementById('admin_name').value.trim(),
    admin_email:            document.getElementById('admin_email').value.trim(),
    admin_phone:            document.getElementById('admin_phone').value.trim(),
    admin_password:         document.getElementById('admin_password').value,
    admin_password_confirm: document.getElementById('admin_password_confirm').value,
    accept_tos:             true,
  };

  try {
    const res = await fetch('backend/register.php', {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body:    JSON.stringify(payload),
    });

    // ── Protección contra respuestas no-JSON (errores PHP 500) ──
    const contentType = res.headers.get('content-type') || '';
    if (!contentType.includes('application/json')) {
      const raw = await res.text();
      console.error('[Zentra] Respuesta no-JSON del servidor:', raw);
      throw new Error('Error interno del servidor (HTTP ' + res.status + '). Revisá los logs de PHP.');
    }

    const data = await res.json();
    if (!data.success) throw new Error(data.message || 'Error al crear la cuenta');

    document.getElementById('panel-4').classList.remove('active');
    document.getElementById('panel-success').classList.add('active');
    document.getElementById('progress-fill').style.width = '100%';
    setTimeout(() => { window.location.href = data.redirect || 'panel-admin.php'; }, 3000);

  } catch (err) {
    errEl.textContent = err.message;
    errEl.classList.add('show');
    btn.disabled = false;
    btn.innerHTML = 'Crear mi cuenta <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>';
  }
}

document.querySelectorAll('input, select').forEach(el => {
  el.addEventListener('input', () => {
    const errEl = document.getElementById('err-' + el.id);
    if (errEl) errEl.textContent = '';
    el.classList.remove('invalid');
    if (el.value) el.classList.add('valid');
  });
});
</script>
</body>
</html>