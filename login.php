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

$resetToken = htmlspecialchars($_GET['token'] ?? '');
$expired    = !empty($_GET['expired']);
$error      = htmlspecialchars($_GET['error'] ?? '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Zentra — Acceder</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/auth.css">
</head>
<body>

  <!-- Panel izquierdo: decorativo -->
  <aside class="auth-brand">
    <div class="brand-inner">
      <div class="brand-logo">
        <a href="index.php" style="display:flex;align-items:center;gap:10px;text-decoration:none">
          <svg width="36" height="36" viewBox="0 0 36 36" fill="none">
            <rect width="36" height="36" rx="10" fill="white" fill-opacity="0.12"/>
            <path d="M10 26V14l8-4 8 4v12" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M14 26v-6h8v6" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="18" cy="14" r="1.5" fill="white"/>
          </svg>
          <span class="brand-name">Zentra</span>
        </a>
      </div>
      <div class="brand-tagline">
        <h2>Gestión de pagos<br><em>sin fricción.</em></h2>
        <p>Control total sobre tus ingresos, cuotas y clientes en un solo lugar.</p>
      </div>
      <div class="brand-stats">
        <div class="stat">
          <span class="stat-number">Multi</span>
          <span class="stat-label">moneda</span>
        </div>
        <div class="stat-divider"></div>
        <div class="stat">
          <span class="stat-number">2</span>
          <span class="stat-label">gateways</span>
        </div>
        <div class="stat-divider"></div>
        <div class="stat">
          <span class="stat-number">∞</span>
          <span class="stat-label">negocios</span>
        </div>
      </div>
    </div>
    <div class="brand-mesh"></div>
  </aside>

  <!-- Panel derecho: formularios -->
  <main class="auth-panel">
    <div class="auth-container">

      <!-- Vista: Login -->
      <div id="view-login" class="auth-view active">
        <div class="auth-header">
          <h1>Bienvenido</h1>
          <p>Ingresá a tu cuenta para continuar</p>
        </div>

        <!-- Google OAuth -->
        <button class="btn-google" onclick="loginWithGoogle()">
          <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
            <path d="M17.64 9.205c0-.639-.057-1.252-.164-1.841H9v3.481h4.844a4.14 4.14 0 01-1.796 2.716v2.259h2.908c1.702-1.567 2.684-3.875 2.684-6.615z" fill="#4285F4"/>
            <path d="M9 18c2.43 0 4.467-.806 5.956-2.18l-2.908-2.259c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332A8.997 8.997 0 009 18z" fill="#34A853"/>
            <path d="M3.964 10.71A5.41 5.41 0 013.682 9c0-.593.102-1.17.282-1.71V4.958H.957A8.996 8.996 0 000 9c0 1.452.348 2.827.957 4.042l3.007-2.332z" fill="#FBBC05"/>
            <path d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0A8.997 8.997 0 00.957 4.958L3.964 6.29C4.672 4.163 6.656 3.58 9 3.58z" fill="#EA4335"/>
          </svg>
          Continuar con Google
        </button>

        <div class="divider"><span>o con email</span></div>

        <form id="form-login" novalidate>
          <div class="field">
            <label for="login-email">Email</label>
            <input type="email" id="login-email" name="email"
                   placeholder="tu@email.com" autocomplete="email" required>
            <span class="field-error" id="err-email"></span>
          </div>

          <div class="field">
            <label for="login-password">
              Contraseña
              <a href="#" class="label-link" onclick="showView('view-forgot')">¿Olvidaste tu contraseña?</a>
            </label>
            <div class="input-wrap">
              <input type="password" id="login-password" name="password"
                     placeholder="••••••••" autocomplete="current-password" required>
              <button type="button" class="toggle-pw" aria-label="Mostrar contraseña" onclick="togglePassword('login-password', this)">
                <svg class="eye-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                  <circle cx="12" cy="12" r="3"/>
                </svg>
              </button>
            </div>
            <span class="field-error" id="err-password"></span>
          </div>

          <div class="field field-check">
            <label class="check-label">
              <input type="checkbox" name="remember"> Mantenerme conectado
            </label>
          </div>

          <div class="form-error" id="login-error"></div>

          <button type="submit" class="btn-primary" id="btn-login">
            <span class="btn-text">Ingresar</span>
            <span class="btn-loader" hidden>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="spin">
                <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/>
              </svg>
            </span>
          </button>
        </form>

        <p style="margin-top:20px;text-align:center;font-size:13px;color:var(--ink-3)">
          ¿No tenés cuenta?
          <a href="registro.php" style="color:var(--accent);text-decoration:none;font-weight:500">Registrá tu negocio →</a>
        </p>
      </div>

      <!-- Vista: Recuperar contraseña -->
      <div id="view-forgot" class="auth-view">
        <div class="auth-header">
          <button class="btn-back" onclick="showView('view-login')">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Volver
          </button>
          <h1>Recuperar contraseña</h1>
          <p>Te enviamos un enlace a tu email para restablecer tu contraseña.</p>
        </div>

        <form id="form-forgot" novalidate>
          <div class="field">
            <label for="forgot-email">Email de tu cuenta</label>
            <input type="email" id="forgot-email" name="email"
                   placeholder="tu@email.com" autocomplete="email" required>
            <span class="field-error" id="err-forgot-email"></span>
          </div>

          <div class="form-error"   id="forgot-error"></div>
          <div class="form-success" id="forgot-success"></div>

          <button type="submit" class="btn-primary" id="btn-forgot">
            <span class="btn-text">Enviar enlace</span>
            <span class="btn-loader" hidden>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="spin">
                <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/>
              </svg>
            </span>
          </button>
        </form>
      </div>

      <!-- Vista: Nueva contraseña -->
      <div id="view-reset" class="auth-view">
        <div class="auth-header">
          <h1>Nueva contraseña</h1>
          <p>Elegí una contraseña segura para tu cuenta.</p>
        </div>

        <form id="form-reset" novalidate>
          <input type="hidden" id="reset-token" name="token">

          <div class="field">
            <label for="reset-password">Nueva contraseña</label>
            <div class="input-wrap">
              <input type="password" id="reset-password" name="password"
                     placeholder="Mínimo 8 caracteres" required>
              <button type="button" class="toggle-pw" onclick="togglePassword('reset-password', this)">
                <svg class="eye-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                  <circle cx="12" cy="12" r="3"/>
                </svg>
              </button>
            </div>
            <div class="pw-strength" id="pw-strength">
              <div class="pw-bar"><span id="pw-bar-fill"></span></div>
              <span id="pw-strength-label"></span>
            </div>
            <span class="field-error" id="err-reset-password"></span>
          </div>

          <div class="field">
            <label for="reset-confirm">Confirmar contraseña</label>
            <div class="input-wrap">
              <input type="password" id="reset-confirm" name="confirm"
                     placeholder="Repetir contraseña" required>
              <button type="button" class="toggle-pw" onclick="togglePassword('reset-confirm', this)">
                <svg class="eye-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                  <circle cx="12" cy="12" r="3"/>
                </svg>
              </button>
            </div>
            <span class="field-error" id="err-reset-confirm"></span>
          </div>

          <div class="form-error"   id="reset-error"></div>
          <div class="form-success" id="reset-success"></div>

          <button type="submit" class="btn-primary" id="btn-reset">
            <span class="btn-text">Guardar contraseña</span>
            <span class="btn-loader" hidden>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="spin">
                <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/>
              </svg>
            </span>
          </button>
        </form>
      </div>

    </div><!-- /.auth-container -->
  </main>

  <script>
    var RESET_TOKEN = '<?= $resetToken ?>';
    var SESSION_EXPIRED = <?= $expired ? 'true' : 'false' ?>;
    var LOGIN_ERROR = '<?= $error ?>';
  </script>
  <script src="js/auth.js"></script>
</body>
</html>