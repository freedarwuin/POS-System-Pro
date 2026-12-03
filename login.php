<?php
session_start();

require_once 'conexion.php';

// La licencia remota de Supabase es la fuente de verdad. No bloquear aquí con
// una fecha/estado local antiguo antes de que validar_licencia.php sincronice.
require_once __DIR__ . '/validar_licencia.php';

// Leer la versión actual desde el archivo de configuración del sistema
$versionSistema = '1.0.0';
$datosVersion = json_decode(@file_get_contents(__DIR__ . '/version.json'), true);
if (is_array($datosVersion) && !empty($datosVersion['version'])) {
    $versionSistema = $datosVersion['version'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SISTEMA DE FACTURACION | POS System Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    :root { --accent-red:#e11d48; --accent-red-hover:#be123c; --text-white:#fff; --text-muted:#cbd5e1; }
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter',sans-serif; }
    body { height:100vh; display:flex; align-items:center; justify-content:center; overflow:hidden; background:#09090b url('Imagenes/8.jpeg') no-repeat center center; background-size:cover; color:white; position:relative; }
    body::before { content:''; position:fixed; inset:0; background:linear-gradient(90deg,rgba(3,7,18,.72) 0%,rgba(3,7,18,.45) 48%,rgba(3,7,18,.76) 100%); z-index:0; pointer-events:none; }
    body > * { position:relative; z-index:1; }
    .pos-clock { position:absolute; top:20px; right:30px; background:rgba(0,0,0,.72); backdrop-filter:blur(10px); padding:10px 20px; border-radius:50px; border:1px solid rgba(255,255,255,.12); font-size:.8rem; z-index:100; }
    .main-container { display:flex; width:94%; max-width:1700px; height:80vh; align-items:center; justify-content:space-between; position:relative; gap:40px; }
    .welcome-side { flex:1; padding:38px 42px; max-width:550px; animation:fadeInLeft 1s ease; background:rgba(3,7,18,.48); border:1px solid rgba(255,255,255,.08); border-radius:28px; backdrop-filter:blur(8px); }
    .welcome-side h1 { font-size:4rem; font-weight:800; line-height:1; margin-bottom:10px; text-shadow:0 4px 18px rgba(0,0,0,.8); }
    .welcome-side h2 { color:var(--accent-red); font-size:1.5rem; letter-spacing:2px; margin-bottom:20px; text-transform:uppercase; }
    .welcome-side p { color:#e2e8f0; max-width:500px; line-height:1.6; text-shadow:0 2px 8px rgba(0,0,0,.9); }
    .login-side { flex:0 0 420px; position:relative; margin-left:auto; margin-right:20px; }
    .login-card { background:rgba(8,8,14,.94); backdrop-filter:blur(18px); -webkit-backdrop-filter:blur(18px); border:1px solid rgba(255,255,255,.18); border-radius:35px; padding:50px 40px; text-align:center; box-shadow:0 30px 70px rgba(0,0,0,.85),0 0 0 8px rgba(0,0,0,.12); animation:zoomIn .8s ease; }
    .bot-wrapper { position:absolute; bottom:-110px; right:20px; z-index:200; display:flex; flex-direction:column; align-items:center; }
    .bot-img { width:130px; filter:drop-shadow(0 0 20px rgba(225,29,72,.4)); animation:floatingBot 6s ease-in-out infinite; }
    .bot-bubble { background:white; color:#1a1a1a; padding:12px 20px; border-radius:20px; font-size:.85rem; font-weight:600; width:220px; box-shadow:0 10px 30px rgba(0,0,0,.4); position:relative; margin-bottom:-180px; opacity:0; transform:translateY(10px); transition:all .4s cubic-bezier(.175,.885,.32,1.275); }
    .bot-bubble.active { opacity:1; transform:translateY(0); }
    .bot-bubble.error { background:var(--accent-red)!important; color:white!important; }
    .bot-bubble.error::after { border-top:10px solid var(--accent-red)!important; }
    .bot-bubble::after { content:''; position:absolute; bottom:-80px; left:50%; border-left:10px solid transparent; border-right:10px solid transparent; border-top:10px solid white; transform:translateX(-50%); transition:all .4s ease; }
    @keyframes floatingBot { 0%,100% { transform:translateY(0) rotate(0deg); } 50% { transform:translateY(-15px) rotate(2deg); } }
    .input-group { margin-bottom:20px; text-align:left; }
    .input-group label { font-size:.7rem; text-transform:uppercase; letter-spacing:2px; color:var(--text-muted); margin-bottom:8px; display:block; }
    .password-wrapper { position:relative; display:flex; align-items:center; }
    .input-field { width:100%; padding:16px; padding-right:45px; background:rgba(255,255,255,.09); border:1px solid rgba(255,255,255,.18); border-radius:15px; color:white; font-size:1rem; outline:none; transition:.3s; }
    .input-field:focus { border-color:var(--accent-red); background:rgba(255,255,255,.14); box-shadow:0 0 20px rgba(225,29,72,.3); }
    .toggle-password { position:absolute; right:15px; color:var(--text-muted); cursor:pointer; transition:color .3s; z-index:10; }
    .toggle-password:hover { color:white; }
    .btn-submit { width:100%; padding:18px; background:var(--accent-red); color:white; border:none; border-radius:15px; font-weight:800; text-transform:uppercase; cursor:pointer; transition:all .3s; margin-top:10px; }
    .btn-submit:hover { background:var(--accent-red-hover); transform:scale(1.02); box-shadow:0 10px 30px rgba(225,29,72,.4); }
    .logo-text { font-size:1.8rem; font-weight:800; margin-bottom:30px; }
    .logo-text span { color:var(--accent-red); }
    .version-info { margin-top:8px; font-size:.68rem; color:var(--text-muted); letter-spacing:1px; }
    @media (max-width:1024px) { body::before { background:rgba(3,7,18,.78); } .bot-wrapper,.welcome-side { display:none; } .main-container { justify-content:center; width:100%; } .login-side { margin:0; } }
    @media (max-width:480px) { .login-side { width:calc(100% - 32px); flex-basis:auto; } .login-card { padding:38px 24px; border-radius:28px; } .pos-clock { top:10px; right:10px; font-size:.68rem; } }
    </style>
</head>
<body>
    <div class="pos-clock" id="posClock">Cargando hora...</div>
    <div class="main-container">
        <div class="welcome-side">
            <h1>BIENVENIDO</h1><h2>A tu Punto de Venta</h2>
            <p>Gestiona tus ventas, inventario y reportes con una plataforma diseñada para el crecimiento de tu negocio. Ingresa tus credenciales para acceder.</p>
        </div>
        <div class="login-side">
            <div class="bot-wrapper"><div class="bot-bubble" id="botBubble">¡Hola! Soy tu asistente. Ingrese su usuario.</div><img src="Imagenes/32.gif" class="bot-img" alt="AI Assistant"></div>
            <div class="login-card">
                <div class="logo-text">POS <span>SystemPro</span></div>
                <form action="validar.php" method="POST" id="loginForm" autocomplete="off">
                    <div class="input-group"><label for="user">Usuario</label><input type="text" id="user" name="user" class="input-field" placeholder="Ej. cajero01" required autofocus></div>
                    <div class="input-group"><label for="pass">Contraseña</label><div class="password-wrapper"><input type="password" id="pass" name="pass" class="input-field" placeholder="••••••••" required><i class="fa-solid fa-eye toggle-password" id="togglePass"></i></div></div>
                    <button type="submit" class="btn-submit">Iniciar Sesión</button>
                </form>
                <div style="margin-top:30px;font-size:.7rem;color:var(--text-muted);">SISTEMA PROTEGIDO POR POS PRO © 2026</div>
                <div class="version-info">Versión actualizada: <?php echo htmlspecialchars($versionSistema, ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
        </div>
    </div>
    <script>
    function updateClock() {
        document.getElementById('posClock').innerText = new Date().toLocaleString('es-VE', {weekday:'long',day:'numeric',month:'long',year:'numeric',hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:true});
    }
    updateClock(); setInterval(updateClock, 1000);
    const bubble = document.getElementById('botBubble');
    const userField = document.getElementById('user');
    const passField = document.getElementById('pass');
    let hasError = false;
    if (window.location.search.includes('error=1')) {
        hasError = true; bubble.innerText = '¡Usuario o contraseña incorrectos!'; bubble.classList.add('active','error');
        document.querySelector('.login-card').classList.add('animate__animated','animate__shakeX');
        window.history.replaceState({}, document.title, window.location.pathname);
    } else { setTimeout(() => bubble.classList.add('active'), 800); }
    userField.addEventListener('focus', () => { if (hasError) resetBubbleState(); bubble.innerText = 'Escriba su usuario registrado.'; });
    passField.addEventListener('focus', () => { if (hasError) resetBubbleState(); bubble.innerText = 'Asegúrese de que nadie mire su clave.'; });
    function resetBubbleState() { hasError = false; bubble.classList.remove('error'); }
    const togglePass = document.getElementById('togglePass');
    togglePass.addEventListener('click', () => { const type = passField.getAttribute('type') === 'password' ? 'text' : 'password'; passField.setAttribute('type', type); togglePass.classList.toggle('fa-eye'); togglePass.classList.toggle('fa-eye-slash'); });
    </script>
</body>
</html>
