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
  <title>Zentra — Gestioná tus cobros sin complicaciones</title>
  <meta name="description" content="Zentra es la plataforma para gestionar cobros, cuotas, contratos y clientes de tu negocio. Sin planillas, sin olvidos, sin estrés.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">
  <style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --g:#1a6b4a;--gl:#22896e;--gd:#134f37;--glow:rgba(26,107,74,.12);
  --ink:#111614;--ink2:#3a403d;--ink3:#6b7370;--ink4:#9ca3a0;
  --s:#fff;--s2:#f5f6f5;--s3:#edeeed;
  --b:rgba(0,0,0,.08);--b2:rgba(0,0,0,.13);
  --fd:'DM Serif Display',Georgia,serif;--fb:'DM Sans',system-ui,sans-serif;
  --ease:cubic-bezier(.22,1,.36,1);
}
html{scroll-behavior:smooth}
body{font-family:var(--fb);font-size:16px;color:var(--ink);background:var(--s);-webkit-font-smoothing:antialiased;overflow-x:hidden}

/* ── ANIMACIONES ── */
@keyframes fadeUp{from{opacity:0;transform:translateY(30px)}to{opacity:1;transform:none}}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}

.reveal{opacity:0;transform:translateY(30px);transition:opacity .7s var(--ease),transform .7s var(--ease)}
.reveal.visible{opacity:1;transform:none}
.reveal-l{opacity:0;transform:translateX(-30px);transition:opacity .7s var(--ease),transform .7s var(--ease)}
.reveal-l.visible{opacity:1;transform:none}
.reveal-r{opacity:0;transform:translateX(30px);transition:opacity .7s var(--ease),transform .7s var(--ease)}
.reveal-r.visible{opacity:1;transform:none}

/* Animación exclusiva para la tarjeta: Baja y escala a su tamaño original */
.reveal-card {
    /* margin-top: -120px; <-- Eliminar o comentar */
    transform: translateY(-120px) scale(0.92); /* Usar translateY en su lugar */
    transform-origin: top center;
    will-change: transform;
}

.reveal-card.visible {
    /* margin-top: -120px; <-- Eliminar o comentar */
    transform: translateY(-120px) scale(1);
    opacity: 1;
}

.delay-1{transition-delay:.15s}
.delay-2{transition-delay:.3s}
.delay-3{transition-delay:.45s}
.delay-4{transition-delay:.6s}

/* ── NAV ── */
nav{position:sticky;top:0;z-index:200;background:rgba(255,255,255,.92);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border-bottom:1px solid var(--b);animation:fadeIn .4s ease}
.nav-in{max-width:1100px;margin:0 auto;padding:0 28px;height:66px;display:flex;align-items:center;justify-content:space-between}
.logo{display:flex;align-items:center;gap:10px;text-decoration:none}
.logo-mark{width:36px;height:36px;background:var(--g);border-radius:10px;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 12px rgba(26,107,74,.35)}
.logo-txt{font-family:var(--fd);font-size:21px;color:var(--ink);letter-spacing:-.2px}
.nav-links{display:flex;align-items:center;gap:26px}
.nav-links a{font-size:14px;color:var(--ink3);text-decoration:none;transition:color .15s;font-weight:400}
.nav-links a:hover{color:var(--ink)}
.nav-cta{background:var(--g)!important;color:#fff!important;padding:9px 20px;border-radius:9px;font-weight:500;transition:background .2s,box-shadow .2s!important}
.nav-cta:hover{background:var(--gl)!important;box-shadow:0 4px 14px rgba(26,107,74,.3)!important}
.nav-mob{display:none}

.btn{padding:14px 28px;border-radius:10px;font-family:var(--fb);font-size:15px;font-weight:500;text-decoration:none;display:inline-flex;align-items:center;gap:8px;transition:all .2s;cursor:pointer;border:none}
.btn-primary{background:var(--g);color:#fff;box-shadow:0 4px 20px rgba(26,107,74,.32)}
.btn-primary:hover{background:var(--gl);box-shadow:0 6px 28px rgba(26,107,74,.42);transform:translateY(-2px)}
.btn-secondary{background:#fff;color:var(--ink);border:1.5px solid var(--b2)}
.btn-secondary:hover{border-color:var(--g);color:var(--g)}

/* ── HERO ── */
.hero { padding:80px 28px 160px; background:linear-gradient(160deg,#e8f3ed 0%,var(--s) 62%); position:relative; overflow:hidden; margin-bottom: 100px !important;}
.h-ring { position:absolute; border-radius:50%; pointer-events:none; }
.h-ring-1 { width:560px; height:560px; top:-180px; right:-140px; border:1px solid rgba(26,107,74,.09); animation:ringPulse 8s ease-in-out infinite; }
.h-ring-2 { width:840px; height:840px; top:-330px; right:-290px; border:1px solid rgba(26,107,74,.05); animation:ringPulse 8s ease-in-out infinite .6s; }
.h-dots { position:absolute; inset:0; pointer-events:none; background-image:radial-gradient(circle,rgba(26,107,74,.06) 1px,transparent 1px); background-size:30px 30px; mask-image:radial-gradient(ellipse 65% 90% at 85% 15%,black 20%,transparent 75%); -webkit-mask-image:radial-gradient(ellipse 65% 90% at 85% 15%,black 20%,transparent 75%); }
@keyframes ringPulse { 0%,100%{transform:scale(1);opacity:1}50%{transform:scale(1.05);opacity:.55} }

.hero-in { max-width:1100px; margin:0 auto; display:grid; grid-template-columns:1fr 1fr; gap:56px; align-items:center; position:relative; z-index:1; }
.h-badge { display:inline-flex; align-items:center; gap:7px; background:var(--glow); border:1px solid rgba(26,107,74,.18); color:var(--g); font-size:12.5px; font-weight:600; padding:5px 14px; border-radius:99px; margin-bottom:24px; animation:fadeUp .6s var(--ease) both; }
.bdot { width:6px; height:6px; border-radius:50%; background:var(--g); animation:pDot 2.2s infinite; }
@keyframes pDot { 0%,100%{opacity:1;transform:scale(1)}50%{opacity:.4;transform:scale(.65)} }
.hero-title { font-family:var(--fd); font-size:clamp(36px,5vw,60px); line-height:1.07; letter-spacing:-.5px; color:var(--ink); margin-bottom:20px; animation:fadeUp .7s .12s var(--ease) both; }
.hero-title em { font-style:italic; color:var(--g); }
.hero-sub { font-size:clamp(15px,1.8vw,17px); color:var(--ink3); line-height:1.72; margin-bottom:34px; max-width:460px; animation:fadeUp .7s .22s var(--ease) both; }
.hero-acts { display:flex; gap:10px; flex-wrap:wrap; animation:fadeUp .7s .32s var(--ease) both; }

.hero-vis { position:relative; animation:fadeRight .9s .18s var(--ease) both; }
@keyframes fadeRight { from{opacity:0;transform:translateX(28px) scale(.97)} }
.dash { background:#fff; border:1px solid var(--b); border-radius:18px; box-shadow:0 4px 6px rgba(0,0,0,.03),0 20px 60px rgba(0,0,0,.08); overflow:hidden; }
.dash-top { display:flex; align-items:center; gap:6px; padding:12px 16px; background:var(--s2); border-bottom:1px solid var(--b); }
.ddot { width:10px; height:10px; border-radius:50%; }
.dash-url { margin-left:8px; flex:1; background:#fff; border:1px solid var(--b); border-radius:6px; padding:4px 10px; font-size:11px; color:var(--ink4); font-family:monospace; }
.dash-body { padding:18px; }
.dash-hdr { display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; }
.dash-ttl { font-family:var(--fd); font-size:14px; font-weight:600; color:var(--ink); }
.badge-g { background:var(--glow); color:var(--g); font-size:10.5px; font-weight:600; padding:3px 9px; border-radius:99px; border:1px solid rgba(26,107,74,.2); }
.dash-sum { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin-bottom:14px; }
.ds-card { background:var(--s2); border-radius:9px; padding:10px 12px; border:1px solid var(--b); }
.ds-lbl { font-size:10px; color:var(--ink4); font-weight:500; margin-bottom:3px; }
.ds-val { font-family:var(--fd); font-size:17px; font-weight:600; color:var(--ink); letter-spacing:-.03em; }
.ds-val.g { color:var(--g); }
.ds-val.r { color:#c84b4b; }
.dc { display:flex; align-items:flex-end; gap:4px; height:54px; margin-bottom:14px; }
.db { flex:1; border-radius:3px 3px 0 0; background:var(--s3); cursor:pointer; transition:background .18s,transform .18s; transform-origin:bottom; position:relative; }
.db:hover { background:var(--glow); transform:scaleY(1.08); }
.db.act { background:var(--g); }
.db .tip { position:absolute; bottom:calc(100%+4px); left:50%; transform:translateX(-50%); background:var(--ink); color:#fff; font-size:9.5px; padding:2px 6px; border-radius:4px; white-space:nowrap; opacity:0; pointer-events:none; transition:opacity .15s; z-index:10; }
.db:hover .tip { opacity:1; }
.dr { display:flex; align-items:center; justify-content:space-between; padding:8px 9px; border-radius:7px; margin-bottom:5px; border:1px solid transparent; transition:background .2s,border-color .2s; cursor:default; }
.dr:hover { background:var(--s2); border-color:var(--b); }
.dr-l { display:flex; align-items:center; gap:8px; }
.av { width:27px; height:27px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:10.5px; font-weight:700; color:#fff; flex-shrink:0; }
.dr-n { font-size:11.5px; font-weight:600; color:var(--ink); }
.dr-s { font-size:10px; color:var(--ink4); }
.dr-r { display:flex; align-items:center; gap:7px; }
.dam { font-size:11.5px; font-weight:600; font-family:monospace; }
.pi { font-size:10px; font-weight:600; padding:2px 7px; border-radius:99px; }
.pi-ok   { background:var(--glow); color:var(--g); }
.pi-warn { background:#fef3cd; color:#9a6c00; }
.pi-late { background:#fdecea; color:#c84b4b; }

.fc { position:absolute; background:#fff; border:1px solid var(--b); border-radius:11px; padding:11px 14px; box-shadow:0 8px 28px rgba(0,0,0,.09); pointer-events:none; z-index:2; }
.fc-t { top:-50px; right:-50px; animation:flt1 5s ease-in-out infinite; }
.fc-b { bottom:-60px; left:-80px; animation:flt2 6.5s ease-in-out infinite .7s; }
@keyframes flt1 { 0%,100%{transform:translateY(0)}50%{transform:translateY(-7px)} }
@keyframes flt2 { 0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)} }
.fc-lbl { font-size:9.5px; font-weight:600; color:var(--ink4); text-transform:uppercase; letter-spacing:.07em; margin-bottom:2px;}
.fc-val { font-family:var(--fd); font-size:19px; font-weight:600; color:var(--ink); letter-spacing:-.04em; margin-top:2px; }
.fc-sub { font-size:10.5px; color:var(--ink3); display:flex; align-items:center; gap:3px; margin-top:2px; font-weight:500; }

@media(max-width:900px){
  .hero-in { grid-template-columns:1fr; gap:40px; }
  .hero-vis { order:-1; }
  .fc,.fc-t,.fc-b { display:none; }
}

/* ── SECCIÓN GENÉRICA ── */
.section{padding:96px 28px}
.s-in{max-width:1100px;margin:0 auto}
.s-tag{display:inline-block;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.9px;color:var(--g);margin-bottom:14px}
.s-title{font-family:var(--fd);font-size:clamp(28px,4vw,46px);line-height:1.12;color:var(--ink);letter-spacing:-.3px;margin-bottom:16px}
.s-sub{font-size:17px;color:var(--ink3);line-height:1.65;max-width:560px;margin-bottom:52px}
.bg2{background: var(--s2)}
.bg-dark{background:var(--ink)}

/* ── FUNCIONES COMO TARJETA ── */
.features-card {
  background: #fff;
  border-radius: 24px;
  padding: 30px 48px 48px 48px;
  box-shadow: 0 24px 80px rgba(0,0,0,.06), 0 2px 8px rgba(0,0,0,.03);
  border: 1px solid rgba(0,0,0,.05);
  margin-top: -225px; /* Superpone la tarjeta sobre el hero */
  position: relative;
  z-index: 10;
}
.feat-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px}
.feat{background:var(--s2);border:1px solid transparent;border-radius:16px;padding:28px;transition:box-shadow .25s,transform .25s,background .25s,border-color .25s}
.feat:hover{background:#fff;border-color:var(--b);box-shadow:0 12px 30px rgba(0,0,0,.05);transform:translateY(-3px)}
.feat-icon{width:50px;height:50px;border-radius:13px;background:var(--glow);display:flex;align-items:center;justify-content:center;margin-bottom:18px;color:var(--g);transition:background .2s}
.feat:hover .feat-icon{background:rgba(26,107,74,.18)}
.feat h3{font-size:17px;font-weight:500;color:var(--ink);margin-bottom:9px}
.feat p{font-size:14px;color:var(--ink3);line-height:1.65}

/* ── CÓMO FUNCIONA ── */
.how-wrap{position:relative}
.how-line{position:absolute;top:28px;left:calc(12.5% + 14px);right:calc(12.5% + 14px);height:2px;background:linear-gradient(90deg,var(--g),var(--gl));opacity:.2;pointer-events:none}
.how-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:24px;position:relative}
.how-step{text-align:center;padding:0 10px}
.how-num-wrap{position:relative;display:inline-flex;align-items:center;justify-content:center;margin-bottom:20px}
.how-circle{width:56px;height:56px;border-radius:50%;background:var(--g);display:flex;align-items:center;justify-content:center;position:relative;z-index:1;box-shadow:0 4px 16px rgba(26,107,74,.3)}
.how-n{font-family:var(--fd);font-size:22px;color:#fff}
.how-step h3{font-size:16px;font-weight:500;color:var(--ink);margin-bottom:8px}
.how-step p{font-size:14px;color:var(--ink3);line-height:1.65}

/* ── ROLES ── */
.roles-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
.role{border-radius:16px;padding:32px;border:1px solid var(--b);transition:box-shadow .2s,transform .2s}
.role:hover{box-shadow:0 8px 32px rgba(0,0,0,.09);transform:translateY(-2px)}
.role.admin{background:#f0faf5;border-color:rgba(26,107,74,.2)}
.role.client{background:#fff8f0;border-color:rgba(180,83,9,.15)}
.role-badge{display:inline-block;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;padding:3px 10px;border-radius:99px;margin-bottom:14px}
.role.admin .role-badge{background:rgba(26,107,74,.1);color:var(--g)}
.role.client .role-badge{background:rgba(180,83,9,.1);color:#b45309}
.role h3{font-family:var(--fd);font-size:22px;color:var(--ink);margin-bottom:16px}
.role-list{list-style:none;display:flex;flex-direction:column;gap:9px}
.role-list li{display:flex;align-items:flex-start;gap:9px;font-size:14px;color:var(--ink2);line-height:1.5}
.check-icon{width:18px;height:18px;border-radius:50%;flex-shrink:0;display:flex;align-items:center;justify-content:center;margin-top:1px}
.role.admin .check-icon{background:rgba(26,107,74,.15)}
.role.client .check-icon{background:rgba(180,83,9,.12)}

/* ── INTEGRACIONES ── */
.int-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px}
.int{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-radius:14px;padding:22px;display:flex;align-items:center;gap:14px;transition:background .2s,transform .2s}
.int:hover{background:rgba(255,255,255,.1);transform:translateY(-2px)}
.int-ico{width:46px;height:46px;border-radius:11px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:22px}
.int h4{font-size:14px;font-weight:500;color:#fff;margin-bottom:2px}
.int p{font-size:12px;color:rgba(255,255,255,.45)}
.bg-dark .s-title{color:#fff}
.bg-dark .s-sub{color:rgba(255,255,255,.55)}
.bg-dark .s-tag{color:rgba(255,255,255,.4)}

/* ── TESTIMONIO / SOCIAL PROOF ── */
.proof-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px}
.proof{background:#fff;border:1px solid var(--b);border-radius:14px;padding:26px;position:relative;transition:box-shadow .2s}
.proof:hover{box-shadow:0 6px 24px rgba(0,0,0,.08)}
.proof-quote{font-size:32px;color:var(--g);font-family:var(--fd);line-height:1;margin-bottom:12px;opacity:.4}
.proof-text{font-size:15px;color:var(--ink2);line-height:1.7;margin-bottom:18px;font-style:italic}
.proof-author{display:flex;align-items:center;gap:11px}
.proof-avatar{width:38px;height:38px;border-radius:50%;background:var(--glow);display:flex;align-items:center;justify-content:center;font-family:var(--fd);font-size:16px;color:var(--g);flex-shrink:0}
.proof-name{font-size:13.5px;font-weight:500;color:var(--ink)}
.proof-role{font-size:12px;color:var(--ink4)}
.proof-stars{color:#f59e0b;font-size:13px;margin-bottom:10px}

/* ── FAQ ── */
.faq-wrap{max-width:720px}
.faq{border-bottom:1px solid var(--b);padding:20px 0}
.faq-q{font-size:16px;font-weight:500;color:var(--ink);cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:16px;user-select:none}
.faq-arrow{width:28px;height:28px;border-radius:50%;background:var(--s2);display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:background .2s,transform .2s;color:var(--ink3)}
.faq.open .faq-arrow{background:var(--g);color:#fff;transform:rotate(180deg)}
.faq-a{font-size:15px;color:var(--ink3);line-height:1.7;padding-top:12px;display:none}
.faq.open .faq-a{display:block}

/* ── CONTACTO ── */
.contact-grid{display:grid;grid-template-columns:1fr 1.5fr;gap:60px;align-items:start}
.contact-info h3{font-family:var(--fd);font-size:26px;color:var(--ink);margin-bottom:14px}
.contact-info p{font-size:15px;color:var(--ink3);line-height:1.7;margin-bottom:28px}
.contact-detail{display:flex;align-items:center;gap:12px;font-size:14px;color:var(--ink2);margin-bottom:14px}
.contact-detail a{color:var(--g);text-decoration:none;font-weight:500}
.contact-detail a:hover{text-decoration:underline}
.contact-ico{width:36px;height:36px;border-radius:9px;background:var(--glow);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--g)}

.c-form{background:#fff;border:1px solid var(--b);border-radius:16px;padding:32px;box-shadow:0 4px 24px rgba(0,0,0,.06)}
.c-field{display:flex;flex-direction:column;gap:6px;margin-bottom:16px}
.c-field label{font-size:13px;font-weight:500;color:var(--ink2)}
.c-field input,.c-field select,.c-field textarea{padding:10px 13px;border:1px solid var(--b2);border-radius:9px;font-family:var(--fb);font-size:14px;color:var(--ink);outline:none;transition:border-color .2s,box-shadow .2s;width:100%;background:#fff}
.c-field input:focus,.c-field select:focus,.c-field textarea:focus{border-color:var(--g);box-shadow:0 0 0 3px var(--glow)}
.c-field textarea{resize:vertical;min-height:100px}
.c-2col{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.c-err{font-size:12.5px;color:#c0392b;background:rgba(192,57,43,.06);border:1px solid rgba(192,57,43,.18);border-radius:7px;padding:9px 12px;margin-top:8px;display:none}
.c-err.show{display:block}
.c-ok{font-size:14px;color:var(--g);background:rgba(26,107,74,.06);border:1px solid rgba(26,107,74,.2);border-radius:9px;padding:14px 16px;margin-top:10px;display:none;text-align:center}
.c-ok.show{display:block;animation:fadeUp .4s var(--ease)}

/* ── CTA ── */
.cta{background:linear-gradient(135deg,var(--gd) 0%,var(--g) 100%);text-align:center;padding:100px 28px;position:relative;overflow:hidden}
.cta::before{content:'';position:absolute;top:-100px;right:-100px;width:400px;height:400px;border-radius:50%;background:rgba(255,255,255,.05);pointer-events:none}
.cta::after{content:'';position:absolute;bottom:-60px;left:-60px;width:300px;height:300px;border-radius:50%;background:rgba(255,255,255,.04);pointer-events:none}
.cta h2{font-family:var(--fd);font-size:clamp(28px,4vw,50px);color:#fff;margin-bottom:16px}
.cta p{font-size:18px;color:rgba(255,255,255,.72);margin-bottom:36px;max-width:500px;margin-left:auto;margin-right:auto;line-height:1.6}
.btn-cta{background:#fff;color:var(--g);padding:15px 34px;border-radius:11px;font-family:var(--fb);font-size:16px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:8px;box-shadow:0 4px 20px rgba(0,0,0,.2);transition:transform .2s,box-shadow .2s}
.btn-cta:hover{transform:translateY(-2px);box-shadow:0 8px 32px rgba(0,0,0,.28)}

/* ── FOOTER ── */
footer{background:#0d1210;color:rgba(255,255,255,.4);padding:40px 28px;font-size:13px}
.foot-in{max-width:1100px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px}
.foot-logo{font-family:var(--fd);font-size:18px;color:rgba(255,255,255,.65)}
.foot-links{display:flex;gap:20px}
.foot-links a{color:rgba(255,255,255,.4);text-decoration:none;transition:color .15s}
.foot-links a:hover{color:rgba(255,255,255,.8)}

/* ── RESPONSIVE GENERAL ── */
@media(max-width:900px){
  .nav-links{display:none}.nav-mob{display:block}
  .how-grid{grid-template-columns:1fr 1fr}.how-line{display:none}
  .roles-grid{grid-template-columns:1fr}
  .contact-grid{grid-template-columns:1fr}
  .section{padding:68px 20px}
  .features-card { padding: 48px 32px; margin-top: -80px; }
}
@media(max-width:600px){
  .features-card { padding: 36px 20px; margin-top: -50px; border-radius: 18px; }
  .feat-grid{grid-template-columns:1fr}
  .how-grid{grid-template-columns:1fr}
  .proof-grid{grid-template-columns:1fr}
  .int-grid{grid-template-columns:1fr 1fr}
  .c-2col{grid-template-columns:1fr}
  .hero-btns{flex-direction:column;align-items:center}
}

/* ── ONBOARDING MOCKUP (Fiel a las Fotos) ── */
.onboarding-container {
  display: grid;
  grid-template-columns: 1fr 1.3fr;
  gap: 60px;
  align-items: center;
  padding: 48px 0;
  margin-top: 40px;
}

.onboarding-info h3 {
  font-family: var(--fd);
  font-size: clamp(24px, 3vw, 32px);
  color: var(--ink);
  margin-bottom: 16px;
  transition: opacity 0.3s ease;
}

.onboarding-info p {
  font-size: 16px;
  color: var(--ink-3, #6b7370);
  line-height: 1.65;
  transition: opacity 0.3s ease;
}

.mockup-window {
  background: var(--surface-2, #f5f6f5);
  border-radius: 16px;
  box-shadow: 0 12px 40px rgba(0,0,0,.05);
  border: 1px solid var(--border, rgba(0,0,0,.08));
  overflow: hidden;
}

.mockup-header-real {
  background: #fff;
  padding: 12px 24px;
  border-bottom: 1px solid var(--border, rgba(0,0,0,.08));
}

.mockup-inner {
  display: flex;
  gap: 24px;
  padding: 24px;
}

/* Sidebar del Mockup */
.m-sidebar {
  width: 140px;
  flex-shrink: 0;
  padding-top: 12px;
}
.m-step {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 8px 0;
  position: relative;
  opacity: 0.6;
  transition: all 0.3s;
}
.m-num {
  width: 24px; height: 24px; border-radius: 50%;
  border: 2px solid var(--border, rgba(0,0,0,.08));
  display: flex; align-items: center; justify-content: center;
  font-size: 10px; font-weight: 600; color: var(--ink-4, #9ca3a0);
  background: #fff; z-index: 1; transition: all 0.3s;
  flex-shrink: 0; /* <- ESTO EVITA QUE SE APLASTEN */
}
.m-step:not(:last-child)::after {
  content: ''; position: absolute; 
  left: 11px; /* <- CENTRADO EXACTO (24/2 - 1) */
  top: 32px;
  width: 2px; 
  height: calc(100% - 16px); /* <- EVITA QUE LA LÍNEA PASE AL SIGUIENTE PASO */
  background: var(--border, rgba(0,0,0,.08));
}

.m-label { font-size: 11px; font-weight: 500; color: var(--ink-4, #9ca3a0); padding-top: 4px; }

.m-step.active { opacity: 1; }
.m-step.active .m-num { border-color: var(--accent, #1a6b4a); background: var(--accent, #1a6b4a); color: #fff; }
.m-step.active .m-label { color: var(--ink, #111614); font-weight: 600; }

.m-step.done { opacity: 1; }
.m-step.done .m-num { border-color: var(--accent, #1a6b4a); background: var(--accent, #1a6b4a); color: #fff; }
.m-step.done .m-num span { display: none; }
.m-step.done .m-num::after { content: '✓'; }
.m-step.done .m-label { color: var(--accent, #1a6b4a); }

/* Formulario del Mockup */
.m-form-wrap {
  flex: 1;
  background: #fff;
  border: 1px solid var(--border, rgba(0,0,0,.08));
  border-radius: 12px;
  padding: 24px;
  box-shadow: 0 2px 16px rgba(0,0,0,.04);
  position: relative;
  min-height: 490px; /* <- AUMENTADO A 490px */
  overflow: hidden;
}

.m-panel {
  position: absolute; top: 24px; left: 24px; right: 24px;
  opacity: 0; transform: translateX(15px);
  pointer-events: none; transition: all 0.4s var(--ease, cubic-bezier(.22,1,.36,1));
}
.m-panel.active { opacity: 1; transform: translateX(0); }

.m-title { font-family: var(--fd); font-size: 20px; color: var(--ink); margin-bottom: 2px; }
.m-sub { font-size: 12px; color: var(--ink-3, #6b7370); margin-bottom: 14px; line-height: 1.5; }

.m-field { display: flex; flex-direction: column; gap: 4px; margin-bottom: 12px; }
.m-field label { font-size: 11px; font-weight: 600; color: var(--ink-2, #3a403d); }

.m-input {
  border: 1px solid var(--border-2, rgba(0,0,0,.13));
  border-radius: 8px; padding: 8px 12px;
  font-size: 13px; color: var(--ink); background: #fff;
  min-height: 36px; display: flex; align-items: center;
  overflow: hidden; /* <- AGREGA ESTO */
}
.m-input-row { justify-content: space-between; gap: 6px; }
.m-prefix { color: var(--ink-4, #9ca3a0); font-size: 13px; padding-right: 4px; border-right: 1px solid var(--border); }
.m-typewriter.placeholder { color: var(--ink-4, #9ca3a0); }
.m-typewriter {
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

/* Estilos de Revisión (Foto 3) */
.m-review { flex-direction: row; gap: 8px; align-items: baseline; margin-bottom: 10px; }
.m-review label { font-size: 12px; width: 60px; flex-shrink: 0; }
.m-val { font-size: 13px; color: var(--ink); font-weight: 500; }

/* Estilos de Términos (Foto 4) */
.m-scroll-terms {
  border: 1px solid var(--border-2, rgba(0,0,0,.13));
  border-radius: 8px; padding: 12px; height: 90px;
  overflow-y: auto; font-size: 11px; color: var(--ink-3);
  margin-bottom: 14px;
}
.m-scroll-terms p { margin-bottom: 8px; line-height: 1.4; }
.m-checkbox-group { display: flex; align-items: center; gap: 10px; cursor: pointer; }
.m-checkbox {
  width: 16px; height: 16px; border: 2px solid var(--border-2); border-radius: 4px;
  transition: all 0.3s; display: flex; align-items: center; justify-content: center;
}
.m-checkbox span { opacity: 0; transition: all 0.3s; color: #fff; font-size: 10px; font-weight: bold; }
.m-checkbox.checked { background: var(--accent); border-color: var(--accent); }
.m-checkbox.checked span { opacity: 1; }
.m-checkbox.checked span::after { content: '✓'; }

/* General */
.m-cursor { display: inline-block; width: 2px; height: 14px; background: var(--accent, #1a6b4a); margin-left: 2px; animation: blink 1s infinite; }
.m-cursor.hidden { display: none; }

.m-nav { display: flex; justify-content: flex-end; margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border, rgba(0,0,0,.08)); }
.m-btn { 
  display: flex; 
  align-items: center; 
  gap: 6px; 
  background: var(--surface-2, #eef0ef); /* Fondo gris claro sólido */
  color: var(--ink-4, #9ca3a0); /* Texto en gris oscuro */
  padding: 8px 16px; 
  border-radius: 8px; 
  font-weight: 600; 
  font-size: 12px; 
  transition: all 0.3s ease; 
}
.m-btn.active { 
  background: var(--accent, #1a6b4a); 
  color: #fff; 
  transform: translateY(-1px); 
  box-shadow: 0 4px 12px rgba(26,107,74,.25); 
}

.m-success-box { padding-top: 32px; display: flex; flex-direction: column; align-items: center; }
.m-success-icon { width: 56px; height: 56px; border-radius: 50%; background: rgba(26,107,74,.1); color: var(--accent, #1a6b4a); display: flex; align-items: center; justify-content: center; margin-bottom: 16px; }

@media(max-width: 850px) {
  .onboarding-container { grid-template-columns: 1fr; gap: 32px; }
  .m-sidebar { display: none; }
  .mockup-inner { flex-direction: column; gap: 0; padding: 16px; }
  .m-form-wrap { min-height: 520px; } /* <- MÁS ALTURA EN MÓVIL */
}

/* ── FONDO VERDE CON ONDAS PARA SECCIÓN DE FUNCIONES ── */

/* El contenedor de la onda */
.wave-divider-top {
  position: absolute;
  bottom: 100%; /* La apoya exactamente arriba de la sección verde */
  left: 0;
  width: 100%;
  overflow: hidden;
  line-height: 0;
  transform: rotate(180deg);
  z-index: 10;
  pointer-events: none;
  margin-bottom: -2px; /* Muerde la sección verde hacia abajo para sellar la unión */
}

.wave-divider-top svg {
  display: block;
  width: calc(100% + 2px);
}

/* PINTAMOS LA ONDA DE VERDE (Se fusionará con la sección de abajo) */
.wave-divider-top .shape-fill {
  fill: var(--accent, #1a6b4a); /* El mismo verde de tu sección */
}

/* 1. Ajustamos la sección verde para que no deje un hueco enorme */
.green-section {
  background-color: var(--accent, #1a6b4a);
  position: relative; 
  margin-top: 0 !important;
  height: auto !important; /* IMPORTANTE: Que la altura sea automática */
  padding-top: 60px; /* Ajustá a gusto */
  padding-bottom: 120px; /* Espacio para que el fondo cubra la base perfectamente */
}

/* 2. Hacemos que la tarjeta vuelva a flotar hacia arriba */
.green-section .features-card {
  position: relative;
  z-index: 20; /* Asegura que la tarjeta esté por encima de todo */
  margin-top: -160px; /* Sube la tarjeta pisando el final del Hero, pero sin llegar a los textos */
  box-shadow: 0 24px 80px rgba(0,0,0,.15);
}

/* ── ONDA INFERIOR DE LA SECCIÓN VERDE ── */
.wave-divider-bottom {
  position: absolute;
  bottom: -1px; /* El -1px es clave para que no aparezca una línea recta fantasma */
  left: 0;
  width: 100%;
  overflow: hidden;
  line-height: 0;
  transform: rotate(180deg); /* La invertimos para que la curva suba */
  z-index: 10;
  pointer-events: none;
}

.wave-divider-bottom svg {
  display: block;
  width: calc(100% + 2px);
}

/* El relleno debe ser IGUAL al color de fondo de la sección que sigue abajo */
.wave-divider-bottom .shape-fill {
  fill: #ffffff; /* Cambiá este valor si la sección de abajo no es blanca pira (ej: #f5f6f5) */
}

@media (max-width: 850px) {
  .hero {
    padding-bottom: 140px !important;
  }
  .green-section .features-card {
    margin-top: -100px;
  }
}

  </style>
</head>
<body>

<nav>
  <div class="nav-in">
    <a href="#" class="logo">
      <div class="logo-mark">
        <svg width="18" height="18" viewBox="0 0 36 36" fill="none">
          <path d="M10 26V14l8-4 8 4v12" stroke="white" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M14 26v-6h8v6" stroke="white" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
      </div>
      <span class="logo-txt">Zentra</span>
    </a>
    <div class="nav-links">
      <a href="#funciones">Funciones</a>
      <a href="#como-funciona">Cómo funciona</a>
      <a href="#para-quien">Para quién</a>
      <a href="#contacto">Contacto</a>
      <a href="login.php" class="nav-cta">Ingresar →</a>
    </div>
  </div>
</nav>

<section class="hero">
  <div class="h-ring h-ring-1"></div>
  <div class="h-ring h-ring-2"></div>
  <div class="h-dots"></div>
  <div class="hero-in">
    <div>
      <div class="h-badge"><span class="bdot"></span>Gestión de pagos para tu negocios</div>
      <h1 class="hero-title">Dejá de perseguir<br>pagos. <em>Zentra lo<br>hace por vos.</em></h1>
      <p class="hero-sub">Organizá cuotas, contratos y clientes en un solo lugar. Recuperá tu tranquilidad, sin planillas cruzadas ni el estrés de reclamar vencimientos.</p>
      <div class="hero-acts">
        <a href="registro.php" class="btn btn-primary">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 5v14M5 12l7-7 7 7"/></svg>
          Empezar gratis
        </a>
        <a href="#como-funciona" class="btn btn-secondary">Cómo funciona</a>
      </div>
    </div>

    <div class="hero-vis">
      <div class="fc fc-t">
        <div class="fc-lbl">✅ Pago recibido</div>
        <div class="fc-val">+$45.000</div>
        <div class="fc-sub">
          Ana R. — Cuota 3 de 6
        </div>
      </div>
      <div class="dash">
        <div class="dash-top">
          <div class="ddot" style="background:#ff6057"></div>
          <div class="ddot" style="background:#febc2e"></div>
          <div class="ddot" style="background:#28c840"></div>
          <div class="dash-url">zentra.ar / panel-admin</div>
        </div>
        <div class="dash-body">
          <div class="dash-hdr">
            <span class="dash-ttl">Resumen del mes</span>
            <span class="badge-g">Al día</span>
          </div>
          <div class="dash-sum">
            <div class="ds-card"><div class="ds-lbl">Cobrado</div><div class="ds-val g">$382k</div></div>
            <div class="ds-card"><div class="ds-lbl">Pendiente</div><div class="ds-val">$94k</div></div>
            <div class="ds-card"><div class="ds-lbl">Clientes</div><div class="ds-val">48</div></div>
          </div>
          <div class="dc">
            <div class="db" style="height:44%"><div class="tip">Ene $42k</div></div>
            <div class="db" style="height:60%"><div class="tip">Feb $58k</div></div>
            <div class="db" style="height:40%"><div class="tip">Mar $38k</div></div>
            <div class="db" style="height:75%"><div class="tip">Abr $72k</div></div>
            <div class="db act" style="height:88%"><div class="tip">May $84k</div></div>
            <div class="db" style="height:55%"><div class="tip">Jun $52k</div></div>
            <div class="db" style="height:30%"><div class="tip">Jul $28k</div></div>
          </div>
          <div class="dr">
            <div class="dr-l"><div class="av" style="background:#228970">AR</div><div><div class="dr-n">Ana Rodríguez</div><div class="dr-s">Cuota 3/6</div></div></div>
            <div class="dr-r"><span class="dam" style="color:var(--g)">$45.000</span><span class="pi pi-ok">Pagado</span></div>
          </div>
          <div class="dr">
            <div class="dr-l"><div class="av" style="background:#c84b4b">TG</div><div><div class="dr-n">Tomás Gómez</div><div class="dr-s">Pago único</div></div></div>
            <div class="dr-r"><span class="dam" style="color:#c84b4b">$12.000</span><span class="pi pi-late">Vencida</span></div>
          </div>
          <div class="dr">
            <div class="dr-l"><div class="av" style="background:#9a6c00">ES</div><div><div class="dr-n">Elena Silva</div><div class="dr-s">Cuota 1/3</div></div></div>
            <div class="dr-r"><span class="dam" style="color:var(--ink2)">$22.000</span><span class="pi pi-warn">Próxima</span></div>
          </div>
        </div>
      </div>
      <div class="fc fc-b">
        <div class="fc-lbl">🔔 Próximo vencimiento</div>
        <div class="fc-val">Mañana</div>
        <div class="fc-sub">
          Elena Silva — $22.000
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section green-section" id="funciones">
  <div class="wave-divider-top">
    <svg data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none">
      <path d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V0H0V27.35A600.21,600.21,0,0,0,321.39,56.44Z" class="shape-fill"></path>
    </svg>
  </div>

  <div class="s-in">
    
    <div class="features-card reveal-card">
      <div class="reveal delay-1" style="text-align:center; max-width:600px; margin:0 auto 52px;">
        <h2 class="s-title">Todo lo que necesitás<br>en un solo lugar</h2>
        <p class="s-sub" style="margin:0 auto">Sin complicaciones técnicas. Si sabés usar el celular, sabés usar Zentra.</p>
      </div>

      <div class="feat-grid">
        <div class="feat reveal delay-2">
          <div class="feat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg></div>
          <h3>Registrá pagos en segundos</h3>
          <p>Anotá cada cobro al instante. El sistema genera el comprobante y lo manda por email automáticamente. Sin papeles ni errores.</p>
        </div>
        <div class="feat reveal delay-3">
          <div class="feat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20V4M4 12l8-8 8 8"/></svg></div>
          <h3>Cobrá online sin moverte</h3>
          <p>Activá MercadoPago o Stripe y tus clientes pagan desde el link que les mandás. Vos ves el pago en el panel al instante.</p>
        </div>
        <div class="feat reveal delay-4">
          <div class="feat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div>
          <h3>Cuotas que se organizan solas</h3>
          <p>Creás el plan una vez y listo. Las cuotas se generan automaticamente con sus fechas. Zentra te avisa cuando algo vence.</p>
        </div>
        <div class="feat reveal delay-2">
          <div class="feat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
          <h3>Tus clientes, ordenados</h3>
          <p>Historial de cada cliente, saldo pendiente, contratos activos. En un clic sabés quién te debe y cuánto. Sin buscar en planillas.</p>
        </div>
        <div class="feat reveal delay-3">
          <div class="feat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></div>
          <h3>Números que te hablan</h3>
          <p>Dashboard con gráficos de ingresos, morosos y próximos vencimientos. Tomás mejores decisiones porque siempre sabés cómo vas.</p>
        </div>
        <div class="feat reveal delay-4">
          <div class="feat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg></div>
          <h3>Recordatorios automáticos</h3>
          <p>Olvidate de mandar mensajes pidiendo el pago. Zentra avisa a tus clientes cuando se acerca o pasa la fecha de vencimiento.</p>
        </div>
        <div class="feat reveal delay-2">
          <div class="feat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></div>
          <h3>Ajustá precios fácil</h3>
          <p>Aplicá aumentos, descuentos o cambiá fechas de vencimiento con un par de clics. Todo queda registrado para que sepas qué pasó.</p>
        </div>
        <div class="feat reveal delay-3">
          <div class="feat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg></div>
          <h3>Varios negocios, una cuenta</h3>
          <p>¿Tenés una peluquería, un estudio y un gym? Manejás todo desde el mismo lugar, cada uno con sus propios clientes y datos.</p>
        </div>
        <div class="feat reveal delay-4">
          <div class="feat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></div>
          <h3>Pesos, dólares o lo que uses</h3>
          <p>¿Cobrás en varias monedas? No hay problema. Configurás la moneda de cada negocio y Zentra las mantiene separadas.</p>
        </div>
      </div>
    </div>
  </div>

  <div class="wave-divider-bottom">
    <svg data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none">
      <path d="M0,0V46.29c47.79,22.2,103.59,32.17,158,28,70.36-5.37,136.33-33.31,206.8-37.5C438.64,32.43,512.34,53.67,583,72.05c69.27,18,138.3,24.88,209.4,13.08,36.15-6,69.85-17.84,104.45-29.34C989.49,25,1113-14.29,1200,52.47V0Z" class="shape-fill"></path>
    </svg>
  </div>

</section> <section class="section">

<section class="section" id="como-funciona" style="background:var(--s2); padding-top:40px;">
  <div class="s-in">
    <div class="reveal" style="text-align:center;max-width:600px;margin:0 auto 52px">
      <span class="s-tag">Cómo funciona</span>
      <h2 class="s-title">Empezás a cobrar<br>en 4 simples pasos</h2>
      <p class="s-sub" style="margin:0 auto">No hace falta saber de tecnología. Si podés manejar el teléfono, podés manejar Zentra.</p>
    </div>
    <div class="how-wrap">
      <div class="how-line"></div>
      <div class="how-grid">
        <div class="how-step reveal delay-1">
          <div class="how-num-wrap"><div class="how-circle"><span class="how-n">1</span></div></div>
          <h3>Creás tu negocio</h3>
          <p>En 2 minutos tenés tu cuenta. Ponés el nombre, el rubro y listo. Sin formularios kilométricos.</p>
        </div>
        <div class="how-step reveal delay-2">
          <div class="how-num-wrap"><div class="how-circle"><span class="how-n">2</span></div></div>
          <h3>Cargás tus clientes</h3>
          <p>Agregás a tus clientes con nombre y email. Podés darles acceso para que vean sus propios pagos.</p>
        </div>
        <div class="how-step reveal delay-3">
          <div class="how-num-wrap"><div class="how-circle"><span class="how-n">3</span></div></div>
          <h3>Armás un plan</h3>
          <p>Definís cuánto cobra y cada cuánto. Mensual, en cuotas, pago único — vos elegís. Las fechas se calculan solas.</p>
        </div>
        <div class="how-step reveal delay-4">
          <div class="how-num-wrap"><div class="how-circle"><span class="how-n">4</span></div></div>
          <h3>Empezás a cobrar</h3>
          <p>El cliente paga online o vos registrás el pago. El comprobante llega por email automáticamente. Listo.</p>
        </div>
      </div>
      
      <div class="onboarding-container reveal">
        <div class="onboarding-info">
          <span class="s-tag">Tu espacio en minutos</span>
          <h3 id="ob-title">Comenzá a usar Zentra</h3>
          <p id="ob-desc">Registrá tu negocio y creá tu cuenta de administrador de forma rápida y segura.</p>
        </div>
        
        <div class="mockup-window">
          <div class="mockup-inner">
            <aside class="m-sidebar">
              <div class="m-step active" id="m-step-1">
                <div class="m-num"><span>1</span></div>
                <div class="m-label">Tu negocio</div>
              </div>
              <div class="m-step" id="m-step-2">
                <div class="m-num"><span>2</span></div>
                <div class="m-label">Tu acceso</div>
              </div>
              <div class="m-step" id="m-step-3">
                <div class="m-num"><span>3</span></div>
                <div class="m-label">Revisión</div>
              </div>
              <div class="m-step" id="m-step-4">
                <div class="m-num"><span>4</span></div>
                <div class="m-label">Términos</div>
              </div>
            </aside>

            <div class="m-form-wrap">
              
              <div class="m-panel active" id="m-panel-1">
                <h4 class="m-title">Contanos sobre tu negocio</h4>
                <p class="m-sub">Esta información nos ayuda a configurar tu espacio en Zentra.</p>
                
                <div class="m-field">
                  <label>Nombre del negocio *</label>
                  <div class="m-input"><span class="m-typewriter" id="tw-biz"></span><span class="m-cursor" id="c-biz"></span></div>
                </div>
                <div class="m-field">
                  <label>Teléfono *</label>
                  <div class="m-input m-input-row">
                    <span class="m-prefix">+54</span>
                    <span class="m-typewriter" id="tw-tel"></span>
                    <span class="m-cursor hidden" id="c-tel"></span>
                  </div>
                </div>
                <div class="m-field">
                  <label>Correo electrónico *</label>
                  <div class="m-input"><span class="m-typewriter" id="tw-email1"></span><span class="m-cursor hidden" id="c-email1"></span></div>
                </div>
                <div class="m-field">
                  <label>Rubro *</label>
                  <div class="m-input m-input-row">
                    <span class="m-typewriter placeholder" id="tw-rubro">Seleccioná tu rubro...</span>
                    <span class="m-cursor hidden" id="c-rubro"></span>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="var(--ink-4)" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                  </div>
                </div>
                <div class="m-nav">
                  <div class="m-btn" id="m-btn-1">Siguiente <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg></div>
                </div>
              </div>

              <div class="m-panel" id="m-panel-2">
                <h4 class="m-title">Creá tu acceso</h4>
                <p class="m-sub">Estos datos son para ingresar a Zentra. Sos el administrador.</p>
                
                <div class="m-field">
                  <label>Nombre completo *</label>
                  <div class="m-input"><span class="m-typewriter" id="tw-name"></span><span class="m-cursor hidden" id="c-name"></span></div>
                </div>
                <div class="m-field">
                  <label>Correo electrónico *</label>
                  <div class="m-input"><span class="m-typewriter" id="tw-email2"></span><span class="m-cursor hidden" id="c-email2"></span></div>
                </div>
                <div class="m-nav" style="justify-content: flex-end;">
                  <div class="m-btn" id="m-btn-2">Crear cuenta <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg></div>
                </div>
              </div>

              <div class="m-panel" id="m-panel-3">
                <h4 class="m-title">Revisá tus datos</h4>
                <p class="m-sub">Verificá que la información de tu negocio sea correcta.</p>
                
                <div class="m-field m-review">
                  <label>Negocio:</label>
                  <div class="m-val" id="rev-biz"></div>
                </div>
                <div class="m-field m-review">
                  <label>Teléfono:</label>
                  <div class="m-val" id="rev-tel"></div>
                </div>
                <div class="m-field m-review">
                  <label>Rubro:</label>
                  <div class="m-val" id="rev-rub"></div>
                </div>
                <div class="m-nav">
                  <div class="m-btn active" id="m-btn-3">Confirmar datos <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg></div>
                </div>
              </div>

              <div class="m-panel" id="m-panel-4">
                <h4 class="m-title">Términos y condiciones</h4>
                <p class="m-sub">Para continuar, por favor aceptá nuestros términos de servicio.</p>
                
                <div class="m-field">
                  <div class="m-scroll-terms">
                    <p>Zentra es un software de gestión para cobros recurrentes y administración de clientes...</p>
                    <p>Al utilizar este servicio, aceptás que Zentra no es una entidad financiera...</p>
                    <p>El uso de la cuenta admin es personal e intransferible...</p>
                  </div>
                </div>
                <div class="m-field">
                  <div class="m-checkbox-group">
                    <div class="m-checkbox" id="m-check"><span></span></div>
                    <label style="margin:0; font-weight: 500;">Acepto los términos y condiciones *</label>
                  </div>
                </div>
                <div class="m-nav">
                  <div class="m-btn" id="m-btn-4">Finalizar <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg></div>
                </div>
              </div>

              <div class="m-panel" id="m-panel-5">
                <div class="m-success-box">
                  <div class="m-success-icon">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                  </div>
                  <h4 class="m-title" style="margin-bottom:8px; text-align:center;">¡Cuenta activa!</h4>
                  <p class="m-sub" style="margin-bottom:20px; text-align:center;">Tu negocio y tu acceso están listos. Redirigiendo...</p>
                  <div class="m-btn active" style="margin:0 auto; width:fit-content; padding:10px 24px;">Ir a mi panel</div>
                </div>
              </div>

            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="s-in">
    <div class="reveal" style="text-align:center;margin-bottom:44px">
      <span class="s-tag">Lo que dicen</span>
      <h2 class="s-title">Negocios que ya<br>usan Zentra</h2>
    </div>
    <div class="proof-grid">
      <div class="proof reveal delay-1">
        <div class="proof-stars">★★★★★</div>
        <div class="proof-text">"Antes perdía horas en planillas de Excel buscando quién me debía. Ahora lo veo en 2 segundos. Un cambio total."</div>
        <div class="proof-author">
          <div class="proof-avatar">S</div>
          <div><div class="proof-name">Sofía M.</div><div class="proof-role">Estudio de yoga · Buenos Aires</div></div>
        </div>
      </div>
      <div class="proof reveal delay-2">
        <div class="proof-stars">★★★★★</div>
        <div class="proof-text">"Mis clientes ahora pagan solos con MercadoPago. Yo no tengo que hacer nada. Los comprobantes les llegan automático."</div>
        <div class="proof-author">
          <div class="proof-avatar">R</div>
          <div><div class="proof-name">Roberto C.</div><div class="proof-role">Profesor particular · Córdoba</div></div>
        </div>
      </div>
      <div class="proof reveal delay-3">
        <div class="proof-stars">★★★★★</div>
        <div class="proof-text">"Manejo 3 locales distintos desde el mismo lugar. Antes necesitaba 3 sistemas diferentes. Zentra lo resuelve todo."</div>
        <div class="proof-author">
          <div class="proof-avatar">L</div>
          <div><div class="proof-name">Laura F.</div><div class="proof-role">Dueña de peluquerías · Rosario</div></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section bg2" id="para-quien">
  <div class="s-in">
    <div class="reveal">
      <span class="s-tag">Para quién es</span>
      <h2 class="s-title">Lo que cada uno<br>puede hacer</h2>
      <p class="s-sub">Zentra tiene dos tipos de usuarios. Cada uno ve exactamente lo que necesita.</p>
    </div>
    <div class="roles-grid">
      <div class="role admin reveal delay-1">
        <span class="role-badge">Dueño del negocio</span>
        <h3>Vos tenés el control</h3>
        <ul class="role-list">
          <li><span class="check-icon" style="background:rgba(26,107,74,.15)"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#1a6b4a" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>Ves todos tus cobros de un vistazo</li>
          <li><span class="check-icon" style="background:rgba(26,107,74,.15)"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#1a6b4a" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>Registrás o cobrás pagos online</li>
          <li><span class="check-icon" style="background:rgba(26,107,74,.15)"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#1a6b4a" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>Organizás clientes y contratos</li>
          <li><span class="check-icon" style="background:rgba(26,107,74,.15)"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#1a6b4a" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>Mandás facturas y presupuestos</li>
          <li><span class="check-icon" style="background:rgba(26,107,74,.15)"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#1a6b4a" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>Aplicás descuentos o aumentos</li>
          <li><span class="check-icon" style="background:rgba(26,107,74,.15)"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#1a6b4a" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>Manejás varios negocios juntos</li>
        </ul>
      </div>
      <div class="role client reveal delay-2">
        <span class="role-badge">Cliente del negocio</span>
        <h3>Tus clientes también ganan</h3>
        <ul class="role-list">
          <li><span class="check-icon" style="background:rgba(180,83,9,.12)"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#b45309" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>Ven sus pagos y deudas en cualquier momento</li>
          <li><span class="check-icon" style="background:rgba(180,83,9,.12)"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#b45309" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>Pagan online con MercadoPago o tarjeta</li>
          <li><span class="check-icon" style="background:rgba(180,83,9,.12)"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#b45309" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>Descargan sus comprobantes cuando quieren</li>
          <li><span class="check-icon" style="background:rgba(180,83,9,.12)"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#b45309" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>Reciben alertas antes de que venza una cuota</li>
          <li><span class="check-icon" style="background:rgba(180,83,9,.12)"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#b45309" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>Ven el historial completo de lo que pagaron</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<section class="section bg-dark">
  <div class="s-in">
    <div class="reveal" style="text-align:center;margin-bottom:44px">
      <span class="s-tag">Integraciones</span>
      <h2 class="s-title" style="color:#fff">Funciona con las cosas<br>que ya conocés</h2>
      <p style="font-size:17px;color:rgba(255,255,255,.55);max-width:500px;margin:0 auto">Sin configuraciones complicadas. En minutos está conectado.</p>
    </div>
    <div class="int-grid">
      <div class="int reveal delay-1">
        <div class="int-ico" style="background:rgba(0,158,227,.15)">💳</div>
        <div><h4>MercadoPago</h4><p>Los más usados de Latinoamérica</p></div>
      </div>
      <div class="int reveal delay-2">
        <div class="int-ico" style="background:rgba(99,91,255,.15)">💜</div>
        <div><h4>Stripe</h4><p>Tarjetas de crédito internacionales</p></div>
      </div>
      <div class="int reveal delay-3">
        <div class="int-ico" style="background:rgba(234,67,53,.15)">🔑</div>
        <div><h4>Google</h4><p>Entrás con tu cuenta de Google</p></div>
      </div>
      <div class="int reveal delay-4">
        <div class="int-ico" style="background:rgba(26,107,74,.2)">📧</div>
        <div><h4>Email automático</h4><p>Comprobantes y alertas sin hacer nada</p></div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="s-in" style="display:grid;grid-template-columns:1fr 1.5fr;gap:60px;align-items:start">
    <div class="reveal-l">
      <span class="s-tag">Preguntas frecuentes</span>
      <h2 class="s-title">Dudas que<br>todos tienen</h2>
      <p style="font-size:16px;color:var(--ink3);line-height:1.7">
        ¿Algo más? Escribinos a<br>
        <a href="mailto:info@zatmeni.ar" style="color:var(--g);font-weight:500">info@zatmeni.ar</a>
      </p>
    </div>
    <div class="reveal-r">
      <div class="faq">
        <div class="faq-q" onclick="toggleFaq(this)">¿Necesito saber de tecnología?<div class="faq-arrow"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="18 15 12 9 6 15"/></svg></div></div>
        <div class="faq-a">Para nada. Si usás WhatsApp o Instagram, podés usar Zentra. Está diseñado para que cualquier persona pueda manejarlo desde el primer día.</div>
      </div>
      <div class="faq">
        <div class="faq-q" onclick="toggleFaq(this)">¿Tengo que instalar algo?<div class="faq-arrow"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="18 15 12 9 6 15"/></svg></div></div>
        <div class="faq-a">No. Zentra funciona directo desde el navegador. Desde la compu, el celular o la tablet. Sin descargas ni actualizaciones.</div>
      </div>
      <div class="faq">
        <div class="faq-q" onclick="toggleFaq(this)">¿Mis clientes tienen que descargarse algo?<div class="faq-arrow"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="18 15 12 9 6 15"/></svg></div></div>
        <div class="faq-a">No. Tus clientes reciben sus comprobantes por email y pueden acceder al portal desde cualquier navegador. Nada que instalar.</div>
      </div>
      <div class="faq">
        <div class="faq-q" onclick="toggleFaq(this)">¿Puedo manejar más de un negocio?<div class="faq-arrow"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="18 15 12 9 6 15"/></svg></div></div>
        <div class="faq-a">Sí. Con una sola cuenta podés manejar todos los negocios que quieras. Cada uno tiene sus propios clientes, pagos y datos separados.</div>
      </div>
      <div class="faq">
        <div class="faq-q" onclick="toggleFaq(this)">¿Cómo reciben el comprobante mis clientes?<div class="faq-arrow"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="18 15 12 9 6 15"/></svg></div></div>
        <div class="faq-a">Automaticamente por email cada vez que registrás un pago. Tu cliente también puede entrar a su portal y descargar cualquier comprobante del historial cuando quiera.</div>
      </div>
      <div class="faq">
        <div class="faq-q" onclick="toggleFaq(this)">¿Está segura mi información?<div class="faq-arrow"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="18 15 12 9 6 15"/></svg></div></div>
        <div class="faq-a">Sí. Toda la información viaja cifrada por HTTPS. Las contraseñas se guardan de forma segura y nunca en texto plano. Nosotros no almacenamos datos de tarjetas de crédito.</div>
      </div>
    </div>
  </div>
</section>

<section class="section bg2" id="contacto">
  <div class="s-in">
    <div class="contact-grid">
      <div class="reveal-l">
        <span class="s-tag">Contacto</span>
        <h3 style="font-family:var(--fd);font-size:34px;color:var(--ink);margin-bottom:14px;line-height:1.15">¿Tenés alguna<br>pregunta?</h3>
        <p style="font-size:16px;color:var(--ink3);line-height:1.7;margin-bottom:28px">Escribinos y te respondemos en menos de 24 horas. Sin vueltas.</p>
        <div class="contact-detail">
          <div class="contact-ico"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
          <a href="mailto:info@zatmeni.ar">info@zatmeni.ar</a>
        </div>
        <div class="contact-detail">
          <div class="contact-ico"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></div>
          <a href="https://zatmeni.ar" target="_blank">zatmeni.ar</a>
        </div>
        <div style="margin-top:32px;padding:20px;background:rgba(26,107,74,.06);border:1px solid rgba(26,107,74,.15);border-radius:12px">
          <p style="font-size:14px;color:var(--ink2);margin-bottom:8px;font-weight:500">¿Querés verlo en acción?</p>
          <p style="font-size:13.5px;color:var(--ink3);line-height:1.6;margin-bottom:14px">Te armamos una demo personalizada para tu tipo de negocio.</p>
          <a href="#contacto" onclick="document.getElementById('c-subject').value='demo'" style="font-size:13.5px;color:var(--g);font-weight:500;text-decoration:none">Solicitar demo →</a>
        </div>
      </div>

      <div class="reveal-r">
        <div class="c-form">
          <div class="c-2col">
            <div class="c-field">
              <label>Nombre *</label>
              <input type="text" id="c-name" placeholder="Tu nombre">
            </div>
            <div class="c-field">
              <label>Email *</label>
              <input type="email" id="c-email" placeholder="vos@empresa.com">
            </div>
          </div>
          <div class="c-2col">
            <div class="c-field">
              <label>Empresa / negocio</label>
              <input type="text" id="c-company" placeholder="Opcional">
            </div>
            <div class="c-field">
              <label>Teléfono</label>
              <input type="tel" id="c-phone" placeholder="Opcional">
            </div>
          </div>
          <div class="c-field">
            <label>¿En qué te podemos ayudar? *</label>
            <select id="c-subject">
              <option value="">Seleccioná un tema…</option>
              <option value="demo">Quiero una demo</option>
              <option value="pricing">Consulta de precios</option>
              <option value="support">Necesito soporte</option>
              <option value="other">Otra consulta</option>
            </select>
          </div>
          <div class="c-field">
            <label>Mensaje *</label>
            <textarea id="c-message" placeholder="Contanos en qué podemos ayudarte…"></textarea>
          </div>
          <div class="c-err" id="c-err"></div>
          <div class="c-ok" id="c-ok">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="vertical-align:middle;margin-right:8px"><polyline points="20 6 9 17 4 12"/></svg>
            ¡Mensaje enviado! Te respondemos en menos de 24 horas hábiles.
          </div>
          <button class="btn btn-primary" style="width:100%;justify-content:center;margin-top:4px" id="c-submit" onclick="sendContact()">
            Enviar mensaje
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
          </button>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="cta">
  <div style="position:relative;z-index:1">
    <div class="h-badge reveal" style="margin-bottom:20px;border-color:rgba(255,255,255,.2);color:rgba(255,255,255,.8);background:rgba(255,255,255,.1)">
      <div class="bdot" style="background:#fff"></div>
      Sin tarjeta de crédito requerida
    </div>
    <h2 class="reveal delay-1">Empezá hoy.<br>Es gratis.</h2>
    <p class="reveal delay-2">Tu negocio ordenado, tus cobros al día. En 2 minutos tenés tu cuenta lista.</p>
    <a href="registro.php" class="btn-cta reveal delay-3">
      Crear mi cuenta gratis
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
    </a>
  </div>
</section>

<footer>
  <div class="foot-in">
    <span class="foot-logo">Zentra</span>
    <div class="foot-links">
      <a href="#funciones">Funciones</a>
      <a href="#contacto">Contacto</a>
      <a href="login.php">Ingresar</a>
      <a href="https://zatmeni.ar" target="_blank">Zatmeni</a>
    </div>
    <span>© <?= date('Y') ?> Zentra · Desarrollado por Zatmeni</span>
  </div>
</footer>

<script>
// ── Animaciones genéricas (texto, iconos) ──────────
const revealEls = document.querySelectorAll('.reveal,.reveal-l,.reveal-r');
const genericObserver = new IntersectionObserver((entries) => {
  entries.forEach(e => { 
    if (e.isIntersecting) { 
      e.target.classList.add('visible'); 
      genericObserver.unobserve(e.target); 
    } 
  });
}, { threshold: 0.12 });
revealEls.forEach(el => genericObserver.observe(el));

// ── Animación exclusiva para la tarjeta grande ─────
const cardObserver = new IntersectionObserver((entries) => {
  entries.forEach(e => { 
    if (e.isIntersecting) { 
      e.target.classList.add('visible'); 
      cardObserver.unobserve(e.target); 
    } 
  });
}, { 
  threshold: 0,
  // Esto obliga al navegador a esperar que bajes al menos 80px antes de dispararla
  rootMargin: "-80px 0px 0px 0px" 
});

const cardEl = document.querySelector('.reveal-card');
if (cardEl) { cardObserver.observe(cardEl); }

// ── Parallax Hero Rings ───────────────────────
addEventListener('scroll', () => {
  const y = scrollY;
  const r1 = document.querySelector('.h-ring-1');
  const r2 = document.querySelector('.h-ring-2');
  if (r1) r1.style.transform = `translateY(${y*.14}px)`;
  if (r2) r2.style.transform = `translateY(${y*.07}px)`;
}, {passive:true});

// ── FAQ ───────────────────────────────────────
function toggleFaq(q) {
  const item = q.closest('.faq');
  const open = item.classList.contains('open');
  document.querySelectorAll('.faq.open').forEach(f => f.classList.remove('open'));
  if (!open) item.classList.add('open');
}

// ── Smooth scroll ─────────────────────────────
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const href = a.getAttribute('href');
    if (href === '#') return;
    e.preventDefault();
    const t = document.querySelector(href);
    if (t) t.scrollIntoView({ behavior:'smooth', block:'start' });
  });
});

// ── Formulario de contacto ────────────────────
async function sendContact() {
  const btn   = document.getElementById('c-submit');
  const errEl = document.getElementById('c-err');
  const okEl  = document.getElementById('c-ok');
  errEl.classList.remove('show'); okEl.classList.remove('show');

  const name    = document.getElementById('c-name').value.trim();
  const email   = document.getElementById('c-email').value.trim();
  const subject = document.getElementById('c-subject').value;
  const message = document.getElementById('c-message').value.trim();

  if (!name)    { errEl.textContent='Tu nombre es requerido'; errEl.classList.add('show'); return; }
  if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { errEl.textContent='Email inválido'; errEl.classList.add('show'); return; }
  if (!subject) { errEl.textContent='Seleccioná un tema'; errEl.classList.add('show'); return; }
  if (!message) { errEl.textContent='El mensaje no puede estar vacío'; errEl.classList.add('show'); return; }

  btn.disabled = true; btn.textContent = 'Enviando…';

  try {
    const res  = await fetch('backend/contact.php', {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({
        name, email,
        company: document.getElementById('c-company').value.trim(),
        phone:   document.getElementById('c-phone').value.trim(),
        subject, message
      })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.message || 'Error');
    okEl.classList.add('show');
    ['c-name','c-email','c-company','c-phone','c-message'].forEach(id => document.getElementById(id).value='');
    document.getElementById('c-subject').value='';
  } catch(err) {
    errEl.textContent = err.message; errEl.classList.add('show');
  } finally {
    btn.disabled=false; btn.innerHTML='Enviar mensaje <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>';
  }
}

// ── Nav activo por scroll ─────────────────────
window.addEventListener('scroll', () => {
  const nav = document.querySelector('nav');
  if (window.scrollY > 40) nav.style.boxShadow = '0 2px 20px rgba(0,0,0,.08)';
  else nav.style.boxShadow = '';
});

const card = document.querySelector(".reveal-card");

function animateCard() {

  const rect = card.getBoundingClientRect();
  const windowHeight = window.innerHeight;

  // zona donde ocurre la animación
  const start = windowHeight * 0.8;
  const end = windowHeight * 0.2;

  let progress = (start - rect.top) / (start - end);
  progress = Math.max(0, Math.min(1, progress));

  // valores iniciales → finales
  const marginStart = -110;
  const marginEnd = 20;

  const scaleStart = 0.92;
  const scaleEnd = 1;

  const yOffset = marginStart + (marginEnd - marginStart) * progress;
  const scale = scaleStart + (scaleEnd - scaleStart) * progress;

  /* Anulamos el margin y usamos translateY para no romper la caja contenedora verde */
  card.style.marginTop = "0px"; 
  card.style.transform = `translateY(${yOffset}px) scale(${scale})`;
}

window.addEventListener("scroll", animateCard);
window.addEventListener("load", animateCard);


document.addEventListener("DOMContentLoaded", () => {
  const texts = {
    biz: "Estudio Creativo Rossi",
    tel: "11 5555-5555",
    email1: "hola@estudiorossi.com",
    rubro: "Consultoría / Servicios",
    name: "Martín Rossi",
    email2: "martin@estudiorossi.com"
  };
  
  const typeSpeed = 50; // Velocidad para que la animación no sea lenta
  const delay = 500;

  async function typeText(elId, curId, text, isSelect = false) {
    const el = document.getElementById(elId);
    const cur = document.getElementById(curId);
    
    if(isSelect) el.classList.remove("placeholder");
    el.textContent = "";
    cur.classList.remove("hidden");
    
    if (isSelect) {
      await new Promise(r => setTimeout(r, 400));
      el.textContent = text;
    } else {
      for (let i = 0; i < text.length; i++) {
        el.textContent += text.charAt(i);
        await new Promise(r => setTimeout(r, typeSpeed + Math.random() * 30));
      }
    }
    cur.classList.add("hidden");
  }

  function setStepSidebar(step) {
    document.querySelectorAll(".m-step").forEach(el => {
      el.classList.remove("active", "done");
    });
    for(let i=1; i<step; i++) {
      document.getElementById(`m-step-${i}`).classList.add("done");
    }
    if (step <= 4) document.getElementById(`m-step-${step}`).classList.add("active");
  }

  async function runMockupAnimation() {
    // Resetear todo
    document.querySelectorAll(".m-panel").forEach(el => el.classList.remove("active"));
    document.querySelectorAll(".m-typewriter").forEach(el => el.textContent = "");
    document.getElementById("tw-rubro").textContent = "Seleccioná tu rubro...";
    document.getElementById("tw-rubro").classList.add("placeholder");
    document.querySelectorAll(".m-btn").forEach(el => el.classList.remove("active"));
    document.getElementById("m-check").classList.remove("checked");
    setStepSidebar(1);
    
    const title = document.getElementById("ob-title");
    const desc = document.getElementById("ob-desc");
    
    // PASO 1: Contanos sobre tu negocio (Foto 1)
    document.getElementById("m-panel-1").classList.add("active");
    title.textContent = "1. Creá tu negocio";
    desc.textContent = "Primero, necesitamos algunos datos básicos de tu empresa para configurar tu espacio.";

    await new Promise(r => setTimeout(r, 800));
    await typeText("tw-biz", "c-biz", texts.biz);
    await new Promise(r => setTimeout(r, delay));
    await typeText("tw-tel", "c-tel", texts.tel);
    await new Promise(r => setTimeout(r, delay));
    await typeText("tw-email1", "c-email1", texts.email1);
    await new Promise(r => setTimeout(r, delay));
    await typeText("tw-rubro", "c-rubro", texts.rubro, true);
    
    document.getElementById("m-btn-1").classList.add("active");
    await new Promise(r => setTimeout(r, 1000));
    
    // PASO 2: Creá tu acceso (Foto 2)
    document.getElementById("m-panel-1").classList.remove("active");
    document.getElementById("m-panel-2").classList.add("active");
    setStepSidebar(2);
    title.textContent = "2. Creá tu usuario admin";
    desc.textContent = "Ingresá tus datos personales para proteger tu cuenta y ser el administrador.";

    await new Promise(r => setTimeout(r, 800));
    await typeText("tw-name", "c-name", texts.name);
    await new Promise(r => setTimeout(r, delay));
    await typeText("tw-email2", "c-email2", texts.email2);
    
    document.getElementById("m-btn-2").classList.add("active");
    await new Promise(r => setTimeout(r, 1000));

    // PASO 3: Revisá tus datos (Foto 3)
    document.getElementById("m-panel-2").classList.remove("active");
    document.getElementById("m-panel-3").classList.add("active");
    setStepSidebar(3);
    title.textContent = "3. Confirmá los datos";
    desc.textContent = "Verificá que la información del negocio ingresada sea la correcta.";
    
    // Llenar valores de revisión
    document.getElementById("rev-biz").textContent = texts.biz;
    document.getElementById("rev-tel").textContent = "+54 9 " + texts.tel;
    document.getElementById("rev-rub").textContent = texts.rubro;
    
    await new Promise(r => setTimeout(r, 1500)); // Simula tiempo de revisión
    await new Promise(r => setTimeout(r, 1000));

    // PASO 4: Términos y condiciones (Foto 4)
    document.getElementById("m-panel-3").classList.remove("active");
    document.getElementById("m-panel-4").classList.add("active");
    setStepSidebar(4);
    title.textContent = "4. Aceptá los términos";
    desc.textContent = "Por favor, leé y aceptá los términos de servicio para finalizar.";
    
    await new Promise(r => setTimeout(r, 1000));
    // Simular scroll y click en checkbox
    document.getElementById("m-check").classList.add("checked");
    await new Promise(r => setTimeout(r, 500));
    document.getElementById("m-btn-4").classList.add("active");
    await new Promise(r => setTimeout(r, 1000));

    // PASO 5: Éxito final
    document.getElementById("m-panel-4").classList.remove("active");
    document.getElementById("m-panel-5").classList.add("active");
    setStepSidebar(5); // El paso 4 queda como 'done'
    title.textContent = "5. ¡Listo para empezar!";
    desc.textContent = "El sistema configuró tu entorno. Ahora podés empezar a automatizar tus cobros.";

    // Reiniciar ciclo luego de unos segundos
    setTimeout(runMockupAnimation, 6000);
  }

  const mockupContainer = document.querySelector(".onboarding-container");
  let started = false;
  const observer = new IntersectionObserver((entries) => {
    if (entries[0].isIntersecting && !started) {
      started = true;
      runMockupAnimation();
    }
  }, { threshold: 0.3 });
  
  if (mockupContainer) observer.observe(mockupContainer);
});
</script>
</body>
</html>