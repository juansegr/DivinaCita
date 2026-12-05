<?php
session_start();
$userCorreo = $_SESSION['usuario']['correo'] ?? null;

include("conectar.php");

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

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(20));
}
$CSRF = $_SESSION['csrf_token'];

// Flash messages
$flash = $_SESSION['mensaje'] ?? '';
$flash_exito = $_SESSION['exito'] ?? null;
unset($_SESSION['mensaje'], $_SESSION['exito']);

// Procesar acciones de admin (crear, editar, eliminar)
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $_SESSION['mensaje'] = "Token inválido.";
        $_SESSION['exito'] = false;
        header("Location: servicios.php");
        exit;
    }
    
    $action = $_POST['action'] ?? '';
    
    // CREAR SERVICIO
    if ($action === 'crear') {
        $nombre = trim($_POST['nombre'] ?? '');
        $precio = floatval($_POST['precio'] ?? 0);
        $descripcion = trim($_POST['descripcion'] ?? '');
        $foto = trim($_POST['foto'] ?? '');
        
        if ($nombre === '' || $precio <= 0) {
            $_SESSION['mensaje'] = "Nombre y precio son obligatorios.";
            $_SESSION['exito'] = false;
        } else {
            $stmt = $conn->prepare("INSERT INTO servicio (nombre_servicio, precio_servicio, descripcion_servicio, foto_servicio) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sdss", $nombre, $precio, $descripcion, $foto);
            
            if ($stmt->execute()) {
                $_SESSION['mensaje'] = "Servicio creado correctamente.";
                $_SESSION['exito'] = true;
            } else {
                $_SESSION['mensaje'] = "Error al crear el servicio.";
                $_SESSION['exito'] = false;
            }
            $stmt->close();
        }
        header("Location: servicios.php");
        exit;
    }
    
    // EDITAR SERVICIO
    if ($action === 'editar') {
        $id = intval($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $precio = floatval($_POST['precio'] ?? 0);
        $descripcion = trim($_POST['descripcion'] ?? '');
        $foto = trim($_POST['foto'] ?? '');
        
        if ($id <= 0 || $nombre === '' || $precio <= 0) {
            $_SESSION['mensaje'] = "Datos incompletos para editar.";
            $_SESSION['exito'] = false;
        } else {
            $stmt = $conn->prepare("UPDATE servicio SET nombre_servicio = ?, precio_servicio = ?, descripcion_servicio = ?, foto_servicio = ? WHERE id_servicio = ?");
            $stmt->bind_param("sdssi", $nombre, $precio, $descripcion, $foto, $id);
            
            if ($stmt->execute()) {
                $_SESSION['mensaje'] = "Servicio actualizado correctamente.";
                $_SESSION['exito'] = true;
            } else {
                $_SESSION['mensaje'] = "Error al actualizar el servicio.";
                $_SESSION['exito'] = false;
            }
            $stmt->close();
        }
        header("Location: servicios.php");
        exit;
    }
    
    // ELIMINAR SERVICIO
    if ($action === 'eliminar') {
        $id = intval($_POST['id'] ?? 0);
        
        if ($id <= 0) {
            $_SESSION['mensaje'] = "ID inválido.";
            $_SESSION['exito'] = false;
        } else {
            // Verificar si el servicio está en uso
            $check = $conn->prepare("SELECT COUNT(*) as total FROM detalle_cita WHERE id_servicio_detalle = ?");
            $check->bind_param("i", $id);
            $check->execute();
            $result = $check->get_result();
            $row = $result->fetch_assoc();
            $check->close();
            
            if ($row['total'] > 0) {
                $_SESSION['mensaje'] = "No se puede eliminar: el servicio está siendo usado en citas.";
                $_SESSION['exito'] = false;
            } else {
                $stmt = $conn->prepare("DELETE FROM servicio WHERE id_servicio = ?");
                $stmt->bind_param("i", $id);
                
                if ($stmt->execute()) {
                    $_SESSION['mensaje'] = "Servicio eliminado correctamente.";
                    $_SESSION['exito'] = true;
                } else {
                    $_SESSION['mensaje'] = "Error al eliminar el servicio.";
                    $_SESSION['exito'] = false;
                }
                $stmt->close();
            }
        }
        header("Location: servicios.php");
        exit;
    }
}

// Obtener servicios
$servicios = [];
$sql = "SELECT id_servicio, nombre_servicio, precio_servicio, descripcion_servicio, foto_servicio 
        FROM servicio 
        ORDER BY nombre_servicio";
if ($res = $conn->query($sql)) {
    $servicios = $res->fetch_all(MYSQLI_ASSOC);
    $res->free();
}

// Obtener servicio para editar
$editServicio = null;
if ($isAdmin && isset($_GET['editar'])) {
    $id_editar = intval($_GET['editar']);
    $stmt = $conn->prepare("SELECT * FROM servicio WHERE id_servicio = ?");
    $stmt->bind_param("i", $id_editar);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $editServicio = $result->fetch_assoc();
    }
    $stmt->close();
}

// Variable para mostrar formulario de crear
$mostrarFormularioCrear = $isAdmin && isset($_GET['nuevo']);
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<link rel="icon" href="imagenes/home.ico" type="image/x-icon">
<title>Servicios - DivinaCita</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
    * { box-sizing: border-box; }
    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: #f7f7f7;
    }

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
        max-width: 1100px;
        margin: 40px auto;
        background: rgba(255,255,255,0.98);
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 8px 28px rgba(0,0,0,0.15);
    }

    h2 { 
        margin-bottom: 20px; 
        text-align: center;
        color: #d472d4;
    }

    .flash {
        padding: 12px;
        border-radius: 6px;
        margin-bottom: 20px;
        font-weight: 600;
    }
    .flash.success { background: #e8f7ed; color: #155724; }
    .flash.error { background: #fdecea; color: #721c24; }

    /* Formulario Admin */
    .admin-form {
        background: #f9f9f9;
        padding: 24px;
        border-radius: 10px;
        margin-bottom: 30px;
        border: 2px solid #d472d4;
    }
    .admin-form h3 {
        margin: 0 0 16px;
        color: #d472d4;
    }
    .form-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin-bottom: 16px;
    }
    .form-group {
        display: flex;
        flex-direction: column;
    }
    .form-group label {
        font-weight: 700;
        margin-bottom: 6px;
        color: #333;
    }
    .form-group input,
    .form-group textarea {
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 14px;
        font-family: Arial;
    }
    .form-group textarea {
        resize: vertical;
        min-height: 80px;
    }
    .btn-submit {
        background: #28a745;
        color: white;
        padding: 12px 24px;
        border: none;
        border-radius: 6px;
        font-weight: 700;
        cursor: pointer;
        font-size: 14px;
    }
    .btn-submit:hover { background: #218838; }
    .btn-cancel {
        background: #6b7280;
        color: white;
        padding: 12px 24px;
        border: none;
        border-radius: 6px;
        font-weight: 700;
        cursor: pointer;
        font-size: 14px;
        text-decoration: none;
        display: inline-block;
        margin-left: 10px;
    }
    .btn-cancel:hover { background: #4b5563; }

    .top-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 12px;
    }
    .btn-new {
        background: #d472d4;
        color: white;
        padding: 10px 16px;
        border-radius: 6px;
        text-decoration: none;
        font-weight: 700;
    }
    .btn-new:hover { background: #b45fb4; }

    .grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 24px;
    }

    .card {
        background: #fff;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        transition: transform 0.2s, box-shadow 0.2s;
        position: relative;
    }
    .card:hover { 
        transform: translateY(-4px); 
        box-shadow: 0 6px 20px rgba(0,0,0,0.15);
    }

    .card img {
        width: 100%;
        height: 180px;
        object-fit: cover;
    }

    .card-body {
        padding: 18px;
    }
    .card-body h3 {
        margin: 0 0 10px;
        font-size: 20px;
        color: #d472d4;
    }
    .card-body p {
        font-size: 14px;
        margin: 0 0 10px;
        color: #555;
        line-height: 1.5;
    }
    .price {
        font-weight: bold;
        color: #333;
        font-size: 18px;
    }

    .card-actions {
        padding: 12px 18px;
        background: #f9f9f9;
        display: flex;
        gap: 8px;
        border-top: 1px solid #eee;
    }
    .btn-edit {
        background: #3b82f6;
        color: white;
        padding: 6px 12px;
        border: none;
        border-radius: 6px;
        font-weight: 700;
        font-size: 12px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
    }
    .btn-edit:hover { background: #2563eb; }
    .btn-delete {
        background: #ef4444;
        color: white;
        padding: 6px 12px;
        border: none;
        border-radius: 6px;
        font-weight: 700;
        font-size: 12px;
        cursor: pointer;
    }
    .btn-delete:hover { background: #dc2626; }

    @media (max-width: 768px) {
        .header-main { padding:10px 12px; }
        .site-nav { flex-wrap: wrap; gap: 12px; }
        .wrap { margin: 20px 12px; padding: 20px; }
        .form-row { grid-template-columns: 1fr; }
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
            <?php if ($userCorreo): ?>
                <span style="font-size:14px;color:#111;">Sesión: <?= htmlspecialchars($userCorreo) ?></span>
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

<!-- Contenido -->
<div class="wrap">
    <?php if (!empty($flash)): ?>
        <div class="flash <?= $flash_exito ? 'success' : 'error' ?>">
            <?= htmlspecialchars($flash) ?>
        </div>
    <?php endif; ?>

    <div class="top-bar">
        <h2 style="margin: 0;">Nuestros Servicios</h2>
        <?php if ($isAdmin && !$editServicio && !$mostrarFormularioCrear): ?>
            <a href="servicios.php?nuevo=1#form-crear" class="btn-new">➕ Nuevo Servicio</a>
        <?php endif; ?>
    </div>

    <!-- Formulario para crear/editar (solo admin) -->
    <?php if ($isAdmin && ($mostrarFormularioCrear || $editServicio)): ?>
        <div class="admin-form" id="form-crear">
            <h3><?= $editServicio ? '✏️ Editar Servicio' : '➕ Crear Nuevo Servicio' ?></h3>
            <form method="post" action="servicios.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($CSRF) ?>">
                <input type="hidden" name="action" value="<?= $editServicio ? 'editar' : 'crear' ?>">
                <?php if ($editServicio): ?>
                    <input type="hidden" name="id" value="<?= $editServicio['id_servicio'] ?>">
                <?php endif; ?>

                <div class="form-row">
                    <div class="form-group">
                        <label for="nombre">Nombre del Servicio *</label>
                        <input type="text" id="nombre" name="nombre" required 
                               value="<?= $editServicio ? htmlspecialchars($editServicio['nombre_servicio']) : '' ?>"
                               placeholder="Ej: Manicure Semipermanente">
                    </div>

                    <div class="form-group">
                        <label for="precio">Precio *</label>
                        <input type="number" id="precio" name="precio" required step="0.01" min="0"
                               value="<?= $editServicio ? $editServicio['precio_servicio'] : '' ?>"
                               placeholder="50000">
                    </div>
                </div>

                <div class="form-group">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" 
                              placeholder="Descripción del servicio..."><?= $editServicio ? htmlspecialchars($editServicio['descripcion_servicio']) : '' ?></textarea>
                </div>

                <div class="form-group">
                    <label for="foto">Ruta de la Foto</label>
                    <input type="text" id="foto" name="foto" 
                           value="<?= $editServicio ? htmlspecialchars($editServicio['foto_servicio']) : '' ?>"
                           placeholder="imagenes/servicio.jpg">
                    <small style="color: #666; font-size: 12px;">Opcional. Ej: imagenes/manicure.jpg</small>
                </div>

                <div style="margin-top: 16px;">
                    <button type="submit" class="btn-submit">
                        <?= $editServicio ? '💾 Guardar Cambios' : '➕ Crear Servicio' ?>
                    </button>
                    <a href="servicios.php" class="btn-cancel">✖ Cancelar</a>
                </div>
            </form>
        </div>
    <?php endif; ?>
    
    <?php if (empty($servicios)): ?>
        <p style="text-align:center; color:#666;">No hay servicios disponibles en este momento.</p>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($servicios as $s): ?>
                <?php
                // Determinar imagen basada en el nombre del servicio
                $img = 'imagenes/unas.jpg'; // imagen por defecto
                
                if (!empty($s['foto_servicio'])) {
                    $img = $s['foto_servicio'];
                } else {
                    $nombre_lower = strtolower($s['nombre_servicio']);
                    
                    if (strpos($nombre_lower, 'pedicure') !== false) {
                        $img = 'imagenes/pies.jpg';
                    } elseif (strpos($nombre_lower, 'acrílic') !== false || strpos($nombre_lower, 'acrilic') !== false) {
                        $img = 'imagenes/acrilicas.jpg';
                    } elseif (strpos($nombre_lower, 'gel') !== false) {
                        $img = 'imagenes/poly.jpg';
                    } elseif (strpos($nombre_lower, 'dipping') !== false) {
                        $img = 'imagenes/dip.jpg';
                    } elseif (strpos($nombre_lower, 'press') !== false) {
                        $img = 'imagenes/press.webp';
                    } elseif (strpos($nombre_lower, 'tradicional') !== false) {
                        $img = 'imagenes/tradicional.jpg';
                    } elseif (strpos($nombre_lower, 'forrado') !== false) {
                        $img = 'imagenes/forrado.jpg';
                    }
                }
                ?>
                <div class="card">
                    <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($s['nombre_servicio']) ?>">
                    <div class="card-body">
                        <h3><?= htmlspecialchars($s['nombre_servicio']) ?></h3>
                        <p class="price">$<?= number_format($s['precio_servicio'], 0, ',', '.') ?></p>
                        <?php if (!empty($s['descripcion_servicio'])): ?>
                            <p><?= htmlspecialchars($s['descripcion_servicio']) ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($isAdmin): ?>
                        <div class="card-actions">
                            <a href="servicios.php?editar=<?= $s['id_servicio'] ?>#form-crear" class="btn-edit">
                                ✏️ Editar
                            </a>
                            <form method="post" style="display: inline-block;" 
                                  onsubmit="return confirm('¿Eliminar este servicio?');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($CSRF) ?>">
                                <input type="hidden" name="action" value="eliminar">
                                <input type="hidden" name="id" value="<?= $s['id_servicio'] ?>">
                                <button type="submit" class="btn-delete">🗑️ Eliminar</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

</body>
</html>