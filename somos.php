<?php
// ============================================
// SOMOS.PHP
// ============================================
?>
<?php
session_start();
$userCorreo = $_SESSION['usuario']['correo'] ?? null;

// Verificar si es admin
$isAdmin = false;
if (isset($_SESSION['usuario']) && is_array($_SESSION['usuario'])) {
    if ((isset($_SESSION['usuario']['role']) && $_SESSION['usuario']['role'] === 'admin') ||
        (isset($_SESSION['usuario']['is_admin']) && $_SESSION['usuario']['is_admin']) ||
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
<title>¿Quiénes Somos? - DivinaCita</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Arial, sans-serif; background: #f7f7f7; }

    .header-wrap { background:#fff; border-bottom:1px solid rgba(0,0,0,0.06); }
    .header-top {
        background:#d472d4; 
        color:#000;
        padding:6px 20px;
        display:flex;
        justify-content:space-between;
        align-items:center;
    }
    .header-top a { color:#000; text-decoration:none; font-weight:600; margin-left:12px; }

    .header-main {
        display:flex;
        align-items:center;
        justify-content:space-between;
        padding:12px 28px;
    }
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

    .wrap {
        max-width: 1000px;
        margin: 40px auto;
        background: rgba(255,255,255,0.98);
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 8px 28px rgba(0,0,0,0.15);
        text-align: justify;
    }

    h2 {
        text-align: center;
        margin-bottom: 20px;
        color: #d472d4;
    }

    p {
        font-size: 16px;
        line-height: 1.6;
        margin-bottom: 16px;
    }

    .equipo {
        margin-top: 30px;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
    }
    .card {
        background: #fff;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        text-align: center;
        padding: 16px;
    }
    .card img {
        width: 100%;
        max-height: 180px;
        object-fit: cover;
        border-radius: 6px;
        margin-bottom: 10px;
    }
    .card h3 {
        margin: 0;
        font-size: 18px;
        color: #d472d4;
    }
    .card p {
        font-size: 14px;
        color: #444;
    }
</style>
</head>
<body>

<div class="header-wrap">
    <div class="header-top">
        <div><strong>DivinaCita</strong></div>
        <div>
            <?php if ($userCorreo): ?>
                <span style="font-size:14px;">Sesión: <?= htmlspecialchars($userCorreo) ?></span>
                <a href="logout.php">Cerrar sesión</a>
            <?php else: ?>
                <a href="login.php">Iniciar sesión</a>
                <a href="registrar.php">Regístrate</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="header-main">
        <div class="logo"></div>
        <nav class="site-nav" aria-label="Menú principal">
            <a href="principal.php">Inicio</a>
            <a href="agendar_cita.php">Agenda tu cita</a>
            <a href="servicios.php">Servicios</a>
            <a href="somos.php">¿Quiénes somos?</a>
            <a href="contacto.php">Contacto</a>
            
            <?php if ($isAdmin): ?>
                <a class="admin-btn" href="admin_citas.php" style="margin-left:12px">Panel Admin</a>
            <?php endif; ?>
        </nav>
    </div>
</div>

<div class="wrap">
    <h2>¿Quiénes Somos?</h2>
    <p>
        En <strong>DivinaCita</strong> somos un equipo apasionado por la belleza y el cuidado personal. 
        Nuestro objetivo es brindar experiencias únicas a cada cliente, ofreciendo servicios de manicure, 
        pedicure y tratamientos estéticos con la mejor calidad y un ambiente cálido y acogedor.
    </p>
    <p>
        Creemos en resaltar la belleza natural de cada persona y en brindar un espacio donde puedan relajarse, 
        consentirse y salir con una sonrisa. Contamos con profesionales capacitados que trabajan con dedicación 
        para garantizar tu satisfacción.
    </p>

    <h2>Nuestro Equipo</h2>
    <div class="equipo">
        <div class="card">
            <img src="imagenes/uñas.jpg" alt="Manicurista">
            <h3>Nuestras Especialistas</h3>
            <p>Expertas en manicure y nail art</p>
        </div>
        <div class="card">
            <img src="imagenes/pies.jpg" alt="Pedicure">
            <h3>Cuidado Profesional</h3>
            <p>Especialistas en pedicure spa</p>
        </div>
        <div class="card">
            <img src="imagenes/salon.jpg" alt="Equipo">
            <h3>Equipo DivinaCita</h3>
            <p>Siempre listos para atenderte</p>
        </div>
    </div>
</div>

</body>
</html>

<?php
// ============================================
// CONTACTO.PHP
// ============================================
// Guarda este código en contacto.php (separado del anterior)
?>