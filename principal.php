<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start(); 

include("conectar.php");

// Verificar que la conexión existe
if (!isset($conn)) {
    die("ERROR: No se pudo establecer la conexión a la base de datos");
}

$flash = $_SESSION['mensaje'] ?? '';
$flash_exito = $_SESSION['exito'] ?? null;
unset($_SESSION['mensaje'], $_SESSION['exito']);

// Usuario puede estar logueado o no
$userCorreo = $_SESSION['usuario']['correo'] ?? null;
$user_rol = $_SESSION['usuario']['rol'] ?? '';
$isLoggedIn = isset($_SESSION['usuario']['id']);

// Verificar si es admin
$isAdmin = false;
if (isset($_SESSION['usuario']) && is_array($_SESSION['usuario'])) {
    if ((isset($_SESSION['usuario']['role']) && $_SESSION['usuario']['role'] === 'admin') ||
        (isset($_SESSION['usuario']['is_admin']) && $_SESSION['usuario']['is_admin']) ||
        (isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] === 'administrador') ||
        (isset($_SESSION['usuario']['es_admin']) && $_SESSION['usuario']['es_admin'])) {
        $isAdmin = true;
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <link rel="icon" href="imagenes/home.ico" type="image/x-icon">
    <title>Principal - DivinaCita</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">

<style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Arial, sans-serif; color: #222; background: #f7f7f7; }

    /* Header */
    .header-wrap { background:#fff; border-bottom:1px solid rgba(0,0,0,0.06); }
    .header-top {
        background:#d472d4; 
        color:#000;
        padding:6px 20px;
        display:flex;
        justify-content:space-between;
        align-items:center;
        gap:12px;
        font-size:14px;
    }
    .header-top .left { display:flex; gap:14px; align-items:center; }
    .header-top .right { display:flex; gap:12px; align-items:center; }
    .header-top a { color:#000; text-decoration:none; font-weight:600; }

    .header-main {
        display:flex;
        align-items:center;
        justify-content:space-between;
        padding:12px 28px;
    }
    .logo img { height:44px; }
    .site-nav { display:flex; gap:18px; align-items:center; }
    .site-nav a { color:#222; text-decoration:none; font-size:15px; }

    .admin-btn { 
        background:#d472d4; 
        color:#fff; 
        padding:8px 12px; 
        border-radius:8px; 
        font-weight:700; 
        text-decoration:none; 
    }

    /* Botón flotante de informes */
    .btn-informes {
        position: fixed;
        bottom: 30px;
        left: 30px;
        background: #d472d4;
        color: #fff;
        padding: 15px 25px;
        border-radius: 50px;
        text-decoration: none;
        font-weight: 700;
        font-size: 16px;
        box-shadow: 0 4px 15px rgba(212, 114, 212, 0.4);
        z-index: 1000;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .btn-informes:hover {
        background: #b45fb4;
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(212, 114, 212, 0.6);
    }
    
    .btn-informes::before {
        content: "📊";
        font-size: 20px;
    }

    /* Hero - Versión para usuarios logueados (más grande) */
    .hero {
        background-image: url('imagenes/fondo.jpg');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        min-height: 75vh;
        width: 100%;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    
    /* Hero más grande para visitantes */
    .hero.hero-full {
        min-height: 100vh;
    }
    
    .hero::before {
        content: "";
        position: absolute;
        inset: 0;
        background: rgba(0,0,0,0.18);
        z-index: 1;
    }
    .hero .hero-inner { 
        position: relative; 
        color: #fff; 
        text-align:center; 
        z-index:2; 
    }
    .hero h1 { 
        font-size: 42px; 
        margin: 0 0 10px; 
        text-shadow: 0 2px 8px rgba(0,0,0,0.45); 
    }
    .hero p { 
        font-size: 18px; 
        margin: 0; 
        opacity: .95; 
    }

    /* Contenedor */
    .wrap {
        max-width: 900px;
        margin: -70px auto 40px;
        background: rgba(255,255,255,0.98);
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 8px 28px rgba(0,0,0,0.15);
    }

    .top { 
        display:flex; 
        justify-content:space-between; 
        align-items:center; 
        margin-bottom:20px; 
        gap:12px; 
        flex-wrap:wrap;
    }
    
    .flash { 
        padding:12px; 
        border-radius:6px; 
        margin-bottom:16px; 
    }
    .flash.success { 
        background:#e8f7ed; 
        color:#155724; 
        border:1px solid #c7e9d1; 
    }
    .flash.error { 
        background:#fdecea; 
        color:#721c24; 
        border:1px solid #f5c6c6; 
    }

    .btn-success {
        background:#28a745;
        color:#fff;
        padding:10px 16px;
        border-radius:6px;
        border:none;
        cursor:pointer;
        text-decoration:none;
        display:inline-block;
        font-weight:600;
        transition:background 0.2s;
    }
    .btn-success:hover {
        background:#218838;
    }

    .welcome-section {
        text-align:center;
        margin-top:30px;
        padding:30px;
        background:#f9f9f9;
        border-radius:10px;
    }
    .welcome-section h3 {
        color:#d472d4;
        margin:0 0 10px;
        font-size:24px;
    }
    .welcome-section p {
        color:#666;
        margin:10px 0 20px;
        font-size:16px;
    }
    .btn-group {
        display:flex;
        gap:12px;
        justify-content:center;
        flex-wrap:wrap;
        margin-top:20px;
    }

    @media (max-width: 720px) {
        .hero { min-height: 40vh; }
        .hero.hero-full { min-height: 60vh; }
        .hero h1 { font-size: 28px; }
        .wrap { margin: -50px 12px 20px; padding: 20px; }
        .header-top { font-size:13px; padding:6px 12px; }
        .header-main { padding:10px 12px; }
        .site-nav { flex-wrap: wrap; }
        .top { flex-direction:column; align-items:flex-start; }
        
        .btn-informes {
            bottom: 20px;
            left: 20px;
            padding: 12px 20px;
            font-size: 14px;
        }
    }
</style>
</head>
<body>

<!-- Header -->
<div class="header-wrap">
    <div class="header-top">
        <div class="left">
            <strong style="color:#111;">DivinaCita</strong>
        </div>
        <div class="right">
            <?php if ($isLoggedIn): ?>
                <span style="font-size:14px;color:#111;">Sesión: <?= htmlspecialchars($userCorreo) ?></span>
                <a href="logout.php">Cerrar sesión</a>
            <?php else: ?>
                <a href="login.php">Iniciar sesión</a>
                <a href="registrar.php">Regístrate</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="header-main">
        <div class="logo">
            <!-- <img src="imagenes/logo.png" alt="logo"> -->
        </div>
        <nav class="site-nav" aria-label="Menú principal">
            <a href="principal.php">Inicio</a>
            <a href="<?= $isLoggedIn ? 'agendar_cita.php' : 'login.php' ?>">Agenda tu cita</a>
            
            <?php if ($isLoggedIn && $user_rol === 'cliente'): ?>
                <a href="mis_citas.php"> Mis Citas</a>
            <?php endif; ?>
            
            <a href="servicios.php">Servicios</a>
            <a href="somos.php">¿Quiénes somos?</a>
            <a href="contacto.php">Contacto</a>

            <?php if ($isAdmin): ?>
                <a class="admin-btn" href="admin_citas.php" style="margin-left:12px">Panel Admin</a>
            <?php elseif ($user_rol === 'manicurista'): ?>
                <a class="admin-btn" href="panel_manicurista.php" style="margin-left:12px">Panel Manicurista</a>
            <?php endif; ?>
        </nav>
    </div>
</div>

<!-- Botón flotante de Informes (solo para usuarios logueados) -->
<?php if ($isLoggedIn): ?>
    <a href="generar_informes.php" class="btn-informes">
        <?= ($user_rol === 'cliente') ? 'Mis Informes' : 'Informes' ?>
    </a>
<?php endif; ?>

<!-- Hero -->
<section class="hero <?= !$isLoggedIn ? 'hero-full' : '' ?>" role="img" aria-label="Imagen principal">
    <div class="hero-inner">
        <h1>Bienvenido a DivinaCita</h1>
        <p>Agenda tu cita rápido y fácil</p>
    </div>
</section>

<!-- Contenedor central -->
<div class="wrap">
    <?php if ($isLoggedIn): ?>
        <!-- Usuario logueado -->
        <?php if (!empty($flash)): ?>
            <div class="flash <?= ($flash_exito === true) ? 'success' : 'error' ?>">
                <?= htmlspecialchars($flash) ?>
            </div>
        <?php endif; ?>

        <div class="welcome-section">
            <h3>¡Bienvenido, <?= htmlspecialchars(explode('@', $userCorreo)[0]) ?>! 👋</h3>
            <p style="font-size:16px; color:#666; margin-top:10px;">
                <?php if ($user_rol === 'cliente'): ?>
                    Agenda tu próxima cita de manicure y pedicure
                <?php elseif ($user_rol === 'manicurista'): ?>
                    Gestiona tus citas y atiende a tus clientes
                <?php elseif ($isAdmin): ?>
                    Panel completo de administración del sistema
                <?php endif; ?>
            </p>
        </div>

    <?php else: ?>
        <!-- Usuario NO logueado (visitante) -->
        <div class="welcome-section">
            <h3>Bienvenido a DivinaCita 💅</h3>
            <p>El mejor lugar para el cuidado de tus uñas y belleza personal</p>
            <p style="font-size:14px; color:#888;">Explora nuestros servicios o inicia sesión para agendar tu cita</p>
            
            <div class="btn-group">
                <a href="servicios.php" class="btn-success">Ver Servicios</a>
                <a href="login.php" class="btn-success">Iniciar Sesión</a>
                <a href="registrar.php" class="btn-success">Registrarse</a>
            </div>
        </div>

        <!-- Sección de servicios destacados -->
        <div style="margin-top:30px;">
            <h3 style="text-align:center; color:#d472d4;">Nuestros Servicios</h3>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(250px, 1fr)); gap:20px; margin-top:20px;">
                <div style="background:#fff; padding:20px; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.1); text-align:center;">
                    <h4 style="color:#d472d4;">💅 Manicure</h4>
                    <p>Cuidado completo de tus uñas con productos de alta calidad</p>
                </div>
                <div style="background:#fff; padding:20px; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.1); text-align:center;">
                    <h4 style="color:#d472d4;">🦶 Pedicure</h4>
                    <p>Relajación y belleza para tus pies</p>
                </div>
                <div style="background:#fff; padding:20px; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.1); text-align:center;">
                    <h4 style="color:#d472d4;">✨ Diseños</h4>
                    <p>Nail art personalizado y tendencias</p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

</body>
</html>