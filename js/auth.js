/* ============================================================
   Zentra — auth.js
   Maneja: login manual, Google OAuth, recuperación y reset
   ============================================================ */

'use strict';

// ──────────────────────────────────────────────
// Detección de token en URL (vista reset)
// ──────────────────────────────────────────────
(function detectResetToken() {
  // Token inyectado desde PHP (login.php)
  if (typeof RESET_TOKEN !== 'undefined' && RESET_TOKEN) {
    document.getElementById('reset-token').value = RESET_TOKEN;
    showView('view-reset');
  }
  // Sesión expirada
  if (typeof SESSION_EXPIRED !== 'undefined' && SESSION_EXPIRED) {
    showFormError('login-error', 'Tu sesión expiró. Por favor ingresá de nuevo.');
    document.getElementById('login-error').classList.add('visible');
  }
  // Error OAuth
  if (typeof LOGIN_ERROR !== 'undefined' && LOGIN_ERROR) {
    const msgs = {
      csrf: 'Error de seguridad. Intentá de nuevo.',
      google_denied: 'Cancelaste el acceso con Google.',
      token_failed: 'No se pudo conectar con Google. Intentá de nuevo.',
      inactive: 'Tu cuenta está inactiva. Contactá al administrador.',
      role: 'Rol de usuario no válido.',
    };
    const msg = msgs[LOGIN_ERROR] || 'Error al iniciar sesión.';
    document.getElementById('login-error').textContent = msg;
    document.getElementById('login-error').classList.add('visible');
  }
})();

// ──────────────────────────────────────────────
// Navegación entre vistas
// ──────────────────────────────────────────────
function showView(id) {
  document.querySelectorAll('.auth-view').forEach(v => v.classList.remove('active'));
  const target = document.getElementById(id);
  if (target) {
    target.classList.add('active');
    // Foco en el primer input de la vista
    const first = target.querySelector('input:not([type=hidden])');
    if (first) setTimeout(() => first.focus(), 50);
  }
}

// ──────────────────────────────────────────────
// Toggle visibilidad de contraseña
// ──────────────────────────────────────────────
function togglePassword(inputId, btn) {
  const input = document.getElementById(inputId);
  const isPassword = input.type === 'password';
  input.type = isPassword ? 'text' : 'password';
  btn.classList.toggle('active', isPassword);

  // Cambiar icono (ojo abierto / tachado)
  const icon = btn.querySelector('.eye-icon');
  if (isPassword) {
    icon.innerHTML = `
      <path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94"/>
      <path d="M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19"/>
      <line x1="1" y1="1" x2="23" y2="23"/>`;
  } else {
    icon.innerHTML = `
      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
      <circle cx="12" cy="12" r="3"/>`;
  }
}

// ──────────────────────────────────────────────
// Medidor de fuerza de contraseña
// ──────────────────────────────────────────────
function checkPasswordStrength(pw) {
  let score = 0;
  if (pw.length >= 8)  score++;
  if (pw.length >= 12) score++;
  if (/[A-Z]/.test(pw)) score++;
  if (/[0-9]/.test(pw)) score++;
  if (/[^A-Za-z0-9]/.test(pw)) score++;
  return score; // 0-5
}

const resetPwInput = document.getElementById('reset-password');
if (resetPwInput) {
  resetPwInput.addEventListener('input', function() {
    const val    = this.value;
    const score  = checkPasswordStrength(val);
    const bar    = document.getElementById('pw-bar-fill');
    const label  = document.getElementById('pw-strength-label');
    const wrap   = document.getElementById('pw-strength');

    if (val.length === 0) {
      wrap.classList.remove('visible');
      return;
    }
    wrap.classList.add('visible');

    const levels = [
      { pct: '20%', color: '#c0392b', text: 'Muy débil' },
      { pct: '40%', color: '#e67e22', text: 'Débil'    },
      { pct: '60%', color: '#f1c40f', text: 'Regular'  },
      { pct: '80%', color: '#27ae60', text: 'Fuerte'   },
      { pct: '100%',color: '#1a6b4a', text: 'Muy fuerte'},
    ];
    const l = levels[Math.max(0, Math.min(score - 1, 4))];
    bar.style.width      = l.pct;
    bar.style.background = l.color;
    label.textContent    = l.text;
    label.style.color    = l.color;
  });
}

// ──────────────────────────────────────────────
// Utilidades de validación UI
// ──────────────────────────────────────────────
function setError(inputEl, errorId, msg) {
  const err = document.getElementById(errorId);
  if (err) err.textContent = msg;
  inputEl.classList.remove('valid');
  inputEl.classList.add('invalid');
}

function clearError(inputEl, errorId) {
  const err = document.getElementById(errorId);
  if (err) err.textContent = '';
  inputEl.classList.remove('invalid');
  inputEl.classList.add('valid');
}

function showFormError(id, msg) {
  const el = document.getElementById(id);
  if (!el) return;
  el.textContent = msg;
  el.classList.add('visible');
}

function hideFormError(id) {
  const el = document.getElementById(id);
  if (el) el.classList.remove('visible');
}

function showFormSuccess(id, msg) {
  const el = document.getElementById(id);
  if (!el) return;
  el.textContent = msg;
  el.classList.add('visible');
}

function setLoading(btnId, loading) {
  const btn    = document.getElementById(btnId);
  if (!btn) return;
  const text   = btn.querySelector('.btn-text');
  const loader = btn.querySelector('.btn-loader');
  btn.disabled = loading;
  if (text)   text.hidden   = loading;
  if (loader) loader.hidden = !loading;
}

// ──────────────────────────────────────────────
// Petición AJAX genérica
// ──────────────────────────────────────────────
async function apiFetch(url, data) {
  const res = await fetch(url, {
    method:  'POST',
    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    body:    JSON.stringify(data),
  });
  const json = await res.json();
  if (!res.ok) throw new Error(json.message || 'Error del servidor');
  return json;
}

// ──────────────────────────────────────────────
// Formulario de LOGIN
// ──────────────────────────────────────────────
const formLogin = document.getElementById('form-login');
if (formLogin) {
  formLogin.addEventListener('submit', async function(e) {
    e.preventDefault();
    hideFormError('login-error');

    const emailEl = document.getElementById('login-email');
    const passEl  = document.getElementById('login-password');
    let valid = true;

    // Validar email
    if (!emailEl.value.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailEl.value)) {
      setError(emailEl, 'err-email', 'Ingresá un email válido.');
      valid = false;
    } else {
      clearError(emailEl, 'err-email');
    }

    // Validar contraseña
    if (!passEl.value) {
      setError(passEl, 'err-password', 'Ingresá tu contraseña.');
      valid = false;
    } else {
      clearError(passEl, 'err-password');
    }

    if (!valid) return;

    setLoading('btn-login', true);

    try {
      const res = await apiFetch('backend/auth/login.php', {
        email:    emailEl.value.trim(),
        password: passEl.value,
        remember: formLogin.querySelector('[name=remember]').checked,
      });
      // Redirigir según rol devuelto por el servidor
      window.location.href = res.redirect || 'index.php';
    } catch (err) {
      showFormError('login-error', err.message || 'Credenciales incorrectas. Intentá de nuevo.');
    } finally {
      setLoading('btn-login', false);
    }
  });

  // Limpiar errores mientras escribe
  document.getElementById('login-email').addEventListener('input', function() {
    clearError(this, 'err-email');
    hideFormError('login-error');
  });
  document.getElementById('login-password').addEventListener('input', function() {
    clearError(this, 'err-password');
    hideFormError('login-error');
  });
}

// ──────────────────────────────────────────────
// Formulario de RECUPERACIÓN
// ──────────────────────────────────────────────
const formForgot = document.getElementById('form-forgot');
if (formForgot) {
  formForgot.addEventListener('submit', async function(e) {
    e.preventDefault();
    hideFormError('forgot-error');

    const emailEl = document.getElementById('forgot-email');
    if (!emailEl.value.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailEl.value)) {
      setError(emailEl, 'err-forgot-email', 'Ingresá un email válido.');
      return;
    }
    clearError(emailEl, 'err-forgot-email');
    setLoading('btn-forgot', true);

    try {
      await apiFetch('backend/auth/forgot-password.php', {
        email: emailEl.value.trim(),
      });
      // Siempre mostrar éxito (seguridad: no revelar si el email existe)
      showFormSuccess('forgot-success',
        'Si el email existe en el sistema, recibirás un enlace en los próximos minutos.');
      document.getElementById('btn-forgot').disabled = true;
    } catch (err) {
      showFormError('forgot-error', err.message || 'Ocurrió un error. Intentá de nuevo.');
    } finally {
      setLoading('btn-forgot', false);
    }
  });
}

// ──────────────────────────────────────────────
// Formulario de RESET
// ──────────────────────────────────────────────
const formReset = document.getElementById('form-reset');
if (formReset) {
  formReset.addEventListener('submit', async function(e) {
    e.preventDefault();
    hideFormError('reset-error');

    const passEl    = document.getElementById('reset-password');
    const confirmEl = document.getElementById('reset-confirm');
    const token     = document.getElementById('reset-token').value;
    let valid = true;

    if (!passEl.value || checkPasswordStrength(passEl.value) < 2) {
      setError(passEl, 'err-reset-password', 'Usá al menos 8 caracteres con letras y números.');
      valid = false;
    } else {
      clearError(passEl, 'err-reset-password');
    }

    if (passEl.value !== confirmEl.value) {
      setError(confirmEl, 'err-reset-confirm', 'Las contraseñas no coinciden.');
      valid = false;
    } else {
      clearError(confirmEl, 'err-reset-confirm');
    }

    if (!valid) return;

    setLoading('btn-reset', true);

    try {
      await apiFetch('backend/auth/reset-password.php', {
        token,
        password: passEl.value,
      });
      showFormSuccess('reset-success', '¡Contraseña actualizada! Redirigiendo al login…');
      document.getElementById('btn-reset').disabled = true;
      setTimeout(() => {
        // Limpiar token de la URL y volver al login
        history.replaceState({}, '', window.location.pathname);
        showView('view-login');
      }, 2500);
    } catch (err) {
      showFormError('reset-error', err.message || 'El enlace expiró o no es válido.');
    } finally {
      setLoading('btn-reset', false);
    }
  });
}

// ──────────────────────────────────────────────
// Google OAuth — redirige al endpoint de inicio
// ──────────────────────────────────────────────
function loginWithGoogle() {
  window.location.href = 'backend/auth/google-redirect.php';
}

// ──────────────────────────────────────────────
// Exponer funciones globales
// ──────────────────────────────────────────────
window.showView        = showView;
window.togglePassword  = togglePassword;
window.loginWithGoogle = loginWithGoogle;