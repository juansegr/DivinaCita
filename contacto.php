?>
<?php
session_start();
$userCorreo = $_SESSION['usuario']['correo'] ?? null;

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
<title>Contacto - DivinaCita</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Arial, sans-serif; background: #f7f7f7; }

    .header-wrap { background:#fff; border-bottom:1px solid rgba(0,0,0,0.06); }
    .header-top {
        background:#d472d4; 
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
        max-width: 700px;
        margin: 40px auto;
        background: rgba(255,255,255,0.98);
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 8px 28px rgba(0,0,0,0.15);
    }

    h2 {
        text-align: center;
        margin-bottom: 20px;
        color: #d472d4;
    }

    form {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    label {
        font-weight: bold;
        color: #444;
    }

    input, textarea {
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 6px;
        font-size: 15px;
        width: 100%;
        font-family: Arial;
    }

    textarea {
        resize: vertical;
        min-height: 100px;
    }

    button {
        background: #d472d4;
        color: #fff;
        padding: 12px;
        border: none;
        border-radius: 6px;
        font-size: 16px;
        cursor: pointer;
        transition: background 0.2s;
        font-weight: 700;
    }
    button:hover {
        background: #b45fb4;
    }

    .info {
        margin-top: 20px;
        text-align: center;
        font-size: 15px;
        color: #333;
    }
    .info p {
        margin: 8px 0;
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
    <h2>Contáctanos</h2>
    <form method="post" action="enviar_contacto.php">
        <label for="nombre">Nombre</label>
        <input type="text" id="nombre" name="nombre" required>

        <label for="correo">Correo</label>
        <input type="email" id="correo" name="correo" required>

        <label for="mensaje">Mensaje</label>
        <textarea id="mensaje" name="mensaje" required placeholder="Escribe tu mensaje aquí..."></textarea>

        <button type="submit">Enviar mensaje</button>
    </form>

    <div class="info">
        <p><strong>📞 Teléfono:</strong> +57 304 420 3650</p>
        <p><strong>✉️ Correo:</strong> giraldoroldanj@gmail.com</p>
        <p><strong>📍 Dirección:</strong> Medellín / Rionegro - Colombia</p>
    </div>
</div>

</body>
</html>