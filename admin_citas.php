<?php
// admin_citas.php - Versión con ORDENAMIENTO Y FILTROS DE PAGO
session_start();
include("conectar.php");

$db = $conn ?? $conexion ?? $mysqli ?? $link ?? null;
if (!$db) {
    die("Error: no se encontró la conexión MySQL. Revisa conectar.php.");
}
$db->set_charset('utf8mb4');

// Verificar acceso: solo admins
$isAdmin = false;
if (isset($_SESSION['usuario']) && is_array($_SESSION['usuario'])) {
    if ((isset($_SESSION['usuario']['role']) && $_SESSION['usuario']['role'] === 'admin') ||
        (isset($_SESSION['usuario']['is_admin']) && $_SESSION['usuario']['is_admin']) ||
        (isset($_SESSION['usuario']['es_admin']) && $_SESSION['usuario']['es_admin']) ||
        (isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] === 'administrador')) {
        $isAdmin = true;
    }
}

if (!$isAdmin) {
    $_SESSION['mensaje'] = "Acceso restringido: necesitas permisos de administrador.";
    $_SESSION['exito'] = false;
    header("Location: principal.php");
    exit;
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(20));
}
$CSRF = $_SESSION['csrf_token'];

// Mensaje flash
$flash = $_SESSION['mensaje'] ?? '';
$flash_exito = $_SESSION['exito'] ?? null;
unset($_SESSION['mensaje'], $_SESSION['exito']);

// Manejo de POST (delete / update / marcar_pagado)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $_SESSION['mensaje'] = "Token inválido. Intenta de nuevo.";
        $_SESSION['exito'] = false;
        header("Location: admin_citas.php");
        exit;
    }

    $action = $_POST['action'] ?? '';

    // Acción: Marcar como pagado en efectivo
    if ($action === 'marcar_pagado') {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($id <= 0) {
            $_SESSION['mensaje'] = "ID inválido.";
            $_SESSION['exito'] = false;
            header("Location: admin_citas.php");
            exit;
        }
        
        try {
            $check = $db->prepare("SELECT estado_pago FROM pago WHERE id_cita_pago = ?");
            $check->bind_param("i", $id);
            $check->execute();
            $result = $check->get_result();
            
            if ($result->num_rows > 0) {
                $upd = $db->prepare("UPDATE pago SET estado_pago = 'pagado', fecha_pago = NOW() WHERE id_cita_pago = ?");
                $upd->bind_param("i", $id);
                $upd->execute();
                $upd->close();
            } else {
                $ins = $db->prepare("INSERT INTO pago (id_cita_pago, estado_pago, medio_pago, fecha_pago, monto_pago) VALUES (?, 'pagado', 'Efectivo', NOW(), 0)");
                $ins->bind_param("i", $id);
                $ins->execute();
                $ins->close();
            }
            $check->close();
            
            $_SESSION['mensaje'] = "Pago confirmado correctamente.";
            $_SESSION['exito'] = true;
            
            // Mantener filtros al redireccionar
            $redirect_params = [];
            if (!empty($_GET['buscar'])) $redirect_params['buscar'] = $_GET['buscar'];
            if (!empty($_GET['estado'])) $redirect_params['estado'] = $_GET['estado'];
            if (!empty($_GET['pago'])) $redirect_params['pago'] = $_GET['pago'];
            if (!empty($_GET['orden'])) $redirect_params['orden'] = $_GET['orden'];
            
            $redirect_url = "admin_citas.php" . (!empty($redirect_params) ? "?" . http_build_query($redirect_params) : "");
            header("Location: $redirect_url");
            exit;
        } catch (Exception $e) {
            error_log("Error marcando pago: " . $e->getMessage());
            $_SESSION['mensaje'] = "Error al confirmar pago.";
            $_SESSION['exito'] = false;
            header("Location: admin_citas.php");
            exit;
        }
    }

    if ($action === 'delete') {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($id <= 0) {
            $_SESSION['mensaje'] = "ID inválido para eliminar.";
            $_SESSION['exito'] = false;
            header("Location: admin_citas.php");
            exit;
        }
        try {
            $db->begin_transaction();
            
            $del1 = $db->prepare("DELETE FROM detalle_cita WHERE id_cita_detalle = ?");
            if (!$del1) throw new Exception($db->error);
            $del1->bind_param("i", $id);
            $del1->execute();
            $del1->close();

            $del2 = $db->prepare("DELETE FROM pago WHERE id_cita_pago = ?");
            if (!$del2) throw new Exception($db->error);
            $del2->bind_param("i", $id);
            $del2->execute();
            $del2->close();

            $del3 = $db->prepare("DELETE FROM cita WHERE id_cita = ?");
            if (!$del3) throw new Exception($db->error);
            $del3->bind_param("i", $id);
            $del3->execute();
            $del3->close();

            $db->commit();
            $_SESSION['mensaje'] = "Cita eliminada correctamente.";
            $_SESSION['exito'] = true;
            
            $redirect_params = [];
            if (!empty($_GET['buscar'])) $redirect_params['buscar'] = $_GET['buscar'];
            if (!empty($_GET['estado'])) $redirect_params['estado'] = $_GET['estado'];
            if (!empty($_GET['pago'])) $redirect_params['pago'] = $_GET['pago'];
            if (!empty($_GET['orden'])) $redirect_params['orden'] = $_GET['orden'];
            
            $redirect_url = "admin_citas.php" . (!empty($redirect_params) ? "?" . http_build_query($redirect_params) : "");
            header("Location: $redirect_url");
            exit;
        } catch (Exception $e) {
            $db->rollback();
            error_log("Error eliminar cita: " . $e->getMessage());
            $_SESSION['mensaje'] = "Error al eliminar la cita.";
            $_SESSION['exito'] = false;
            header("Location: admin_citas.php");
            exit;
        }
    }

    if ($action === 'update') {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $manicurista = isset($_POST['manicurista']) ? intval($_POST['manicurista']) : 0;
        $servicio = isset($_POST['servicio']) ? intval($_POST['servicio']) : 0;
        $diseno = (isset($_POST['diseno']) && $_POST['diseno'] !== '') ? intval($_POST['diseno']) : null;
        $fecha_hora = trim($_POST['fecha_hora'] ?? '');
        $estado = trim($_POST['estado'] ?? '');

        if ($id <= 0 || $manicurista <= 0 || $servicio <= 0 || $fecha_hora === '' || $estado === '') {
            $_SESSION['mensaje'] = "Datos incompletos para actualizar la cita.";
            $_SESSION['exito'] = false;
            header("Location: admin_citas.php");
            exit;
        }

        try {
            $db->begin_transaction();

            $upd = $db->prepare("UPDATE cita SET id_manicurista_cita = ?, fechayhora_cita = ?, estado_cita = ? WHERE id_cita = ?");
            if (!$upd) throw new Exception($db->error);
            $upd->bind_param("issi", $manicurista, $fecha_hora, $estado, $id);
            if (!$upd->execute()) throw new Exception($upd->error);
            $upd->close();

            if ($diseno === null) {
                $upd2 = $db->prepare("UPDATE detalle_cita SET id_servicio_detalle = ?, id_diseno_detalle = NULL WHERE id_cita_detalle = ?");
                if (!$upd2) throw new Exception($db->error);
                $upd2->bind_param("ii", $servicio, $id);
            } else {
                $upd2 = $db->prepare("UPDATE detalle_cita SET id_servicio_detalle = ?, id_diseno_detalle = ? WHERE id_cita_detalle = ?");
                if (!$upd2) throw new Exception($db->error);
                $upd2->bind_param("iii", $servicio, $diseno, $id);
            }
            
            if (!$upd2->execute()) {
                if ($db->affected_rows === 0) {
                    $upd2->close();
                    if ($diseno === null) {
                        $ins = $db->prepare("INSERT INTO detalle_cita (id_cita_detalle, id_servicio_detalle, id_diseno_detalle, subtotal_detalle) VALUES (?, ?, NULL, 0)");
                        if (!$ins) throw new Exception($db->error);
                        $ins->bind_param("ii", $id, $servicio);
                        $ins->execute();
                        $ins->close();
                    } else {
                        $ins = $db->prepare("INSERT INTO detalle_cita (id_cita_detalle, id_servicio_detalle, id_diseno_detalle, subtotal_detalle) VALUES (?, ?, ?, 0)");
                        if (!$ins) throw new Exception($db->error);
                        $ins->bind_param("iii", $id, $servicio, $diseno);
                        $ins->execute();
                        $ins->close();
                    }
                } else {
                    throw new Exception($upd2->error);
                }
            } else {
                $upd2->close();
            }

            $db->commit();
            $_SESSION['mensaje'] = "Cita actualizada correctamente.";
            $_SESSION['exito'] = true;
            
            $redirect_params = [];
            if (!empty($_GET['buscar'])) $redirect_params['buscar'] = $_GET['buscar'];
            if (!empty($_GET['estado'])) $redirect_params['estado'] = $_GET['estado'];
            if (!empty($_GET['pago'])) $redirect_params['pago'] = $_GET['pago'];
            if (!empty($_GET['orden'])) $redirect_params['orden'] = $_GET['orden'];
            
            $redirect_url = "admin_citas.php" . (!empty($redirect_params) ? "?" . http_build_query($redirect_params) : "");
            header("Location: $redirect_url");
            exit;
        } catch (Exception $e) {
            $db->rollback();
            error_log("Error actualizar cita: " . $e->getMessage());
            $_SESSION['mensaje'] = "Error al actualizar la cita.";
            $_SESSION['exito'] = false;
            header("Location: admin_citas.php");
            exit;
        }
    }
}

// 🔍 FILTROS Y ORDENAMIENTO
$busqueda = trim($_GET['buscar'] ?? '');
$filtro_estado = $_GET['estado'] ?? 'todas';
$filtro_pago = $_GET['pago'] ?? 'todos'; // ✨ NUEVO FILTRO DE PAGO
$orden = $_GET['orden'] ?? 'fecha_desc'; // ✨ NUEVO ORDENAMIENTO

// Construir consulta SQL con búsqueda, filtros y orden
$sql = "
SELECT 
  c.id_cita,
  c.fechayhora_cita,
  c.estado_cita,
  cli.id_cliente, 
  cli.correo_cliente,
  CONCAT(cli.nombre_cliente, ' ', cli.apellido_cliente) AS cliente_nombre,
  man.id_manicurista, 
  CONCAT(man.nombre_manicurista, ' ', man.apellido_manicurista) AS manicurista_nombre,
  det.id_servicio_detalle, 
  serv.nombre_servicio,
  det.id_diseno_detalle, 
  dis.nombre_diseno,
  p.medio_pago,
  p.estado_pago,
  p.fecha_pago,
  COALESCE(p.estado_pago, 'pendiente') as estado_pago_final,
  COALESCE(p.medio_pago, 'Efectivo') as metodo_pago_final
FROM cita c
LEFT JOIN cliente cli ON cli.id_cliente = c.id_cliente_cita
LEFT JOIN manicurista man ON man.id_manicurista = c.id_manicurista_cita
LEFT JOIN detalle_cita det ON det.id_cita_detalle = c.id_cita
LEFT JOIN servicio serv ON serv.id_servicio = det.id_servicio_detalle
LEFT JOIN diseno dis ON dis.id_diseno = det.id_diseno_detalle
LEFT JOIN pago p ON p.id_cita_pago = c.id_cita
WHERE 1=1
";

// Filtro de búsqueda por correo
if (!empty($busqueda)) {
    $sql .= " AND cli.correo_cliente LIKE ?";
}

// ✨ Filtro de estado de cita
if ($filtro_estado !== 'todas') {
    $sql .= " AND c.estado_cita = ?";
}

// ✨ NUEVO: Filtro de estado de pago
if ($filtro_pago === 'pagado') {
    $sql .= " AND p.estado_pago = 'pagado'";
} elseif ($filtro_pago === 'pendiente') {
    $sql .= " AND (p.estado_pago = 'pendiente' OR p.estado_pago IS NULL)";
}

// ✨ NUEVO: Ordenamiento
switch ($orden) {
    case 'fecha_asc':
        $sql .= " ORDER BY c.fechayhora_cita ASC";
        break;
    case 'fecha_desc':
        $sql .= " ORDER BY c.fechayhora_cita DESC";
        break;
    case 'cliente':
        $sql .= " ORDER BY cli.nombre_cliente ASC, cli.apellido_cliente ASC";
        break;
    case 'estado':
        $sql .= " ORDER BY c.estado_cita ASC, c.fechayhora_cita DESC";
        break;
    case 'pago':
        $sql .= " ORDER BY p.estado_pago DESC, c.fechayhora_cita DESC";
        break;
    default:
        $sql .= " ORDER BY c.fechayhora_cita DESC";
}

// Preparar y ejecutar consulta
$stmt = $db->prepare($sql);

$params = [];
$types = '';

if (!empty($busqueda)) {
    $search_param = "%$busqueda%";
    $params[] = &$search_param;
    $types .= 's';
}

if ($filtro_estado !== 'todas') {
    $params[] = &$filtro_estado;
    $types .= 's';
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$citas = [];
while ($r = $result->fetch_assoc()) {
    $citas[] = $r;
}
$stmt->close();

// Listas para selects
$allManicuristas = [];
if ($res = $db->query("SELECT id_manicurista, nombre_manicurista, apellido_manicurista FROM manicurista ORDER BY nombre_manicurista")) {
    $allManicuristas = $res->fetch_all(MYSQLI_ASSOC);
    $res->free();
}
$allServicios = [];
if ($res = $db->query("SELECT id_servicio, nombre_servicio FROM servicio ORDER BY nombre_servicio")) {
    $allServicios = $res->fetch_all(MYSQLI_ASSOC);
    $res->free();
}
$allDisenos = [];
if ($res = $db->query("SELECT id_diseno AS id, nombre_diseno AS nombre FROM diseno ORDER BY nombre_diseno")) {
    $allDisenos = $res->fetch_all(MYSQLI_ASSOC);
    $res->free();
}

// Estadísticas
$total = count($citas);
$pendientes = count(array_filter($citas, fn($c) => $c['estado_cita'] === 'Pendiente'));
$confirmadas = count(array_filter($citas, fn($c) => $c['estado_cita'] === 'Confirmada'));
$completadas = count(array_filter($citas, fn($c) => $c['estado_cita'] === 'Completada'));
$canceladas = count(array_filter($citas, fn($c) => $c['estado_cita'] === 'Cancelada'));
$proceso = count(array_filter($citas, fn($c) => $c['estado_cita'] === 'En proceso'));
$pagadas = count(array_filter($citas, fn($c) => $c['estado_pago_final'] === 'pagado'));
$pendientes_pago = count(array_filter($citas, fn($c) => $c['estado_pago_final'] === 'pendiente'));
?>

<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Admin - Gestión de Citas</title>
<link rel="icon" href="imagenes/home.ico" type="image/x-icon">
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Arial, sans-serif;background:#f7f7f7}
.site-top{background:#d472d4;padding:8px 20px;display:flex;justify-content:space-between;align-items:center;font-size:14px}
.site-top a{color:#000;text-decoration:none;font-weight:600;margin-left:12px;}
.container{max-width:1600px;margin:28px auto;padding:0 18px}
.card{background:#fff;border-radius:10px;padding:24px;box-shadow:0 6px 18px rgba(20,20,30,0.06);margin-bottom:20px;}
.header-section{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;}
.search-box {margin-bottom: 20px;display: flex;gap: 10px;align-items: center;flex-wrap: wrap;}
.search-box input {flex: 1;min-width: 250px;padding: 12px 16px;border: 2px solid #e0e0e0;border-radius: 8px;font-size: 15px;transition: border-color 0.3s;}
.search-box input:focus {outline: none;border-color: #d472d4;}
.search-box button {padding: 12px 24px;background: #d472d4;color: white;border: none;border-radius: 8px;font-weight: 700;cursor: pointer;transition: background 0.3s;}
.search-box button:hover {background: #b45fb4;}
.btn-clear {padding: 12px 20px;background: #6b7280;color: white;border: none;border-radius: 8px;font-weight: 700;cursor: pointer;text-decoration: none;display: inline-block;}
.btn-clear:hover {background: #4b5563;}
.search-info {padding: 10px 16px;background: #e3f2fd;border-left: 4px solid #2196f3;border-radius: 4px;margin-bottom: 16px;font-size: 14px;color: #1565c0;}
.filter-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;}
.filter-tab{padding:8px 16px;border-radius:20px;text-decoration:none;font-size:14px;font-weight:600;border:2px solid #e0e0e0;color:#666;transition:all 0.2s;}
.filter-tab:hover{border-color:#d472d4;color:#d472d4;}
.filter-tab.active{background:#d472d4;color:#fff;border-color:#d472d4;}
.order-section{display:flex;gap:8px;align-items:center;margin-bottom:16px;flex-wrap:wrap;}
.order-section label{font-weight:700;color:#333;}
.order-section select{padding:8px 12px;border-radius:6px;border:2px solid #e0e0e0;font-size:14px;cursor:pointer;}
.table{width:100%;border-collapse:collapse;margin-top:12px;font-size:13px;}
.table th,.table td{padding:10px 6px;border-bottom:1px solid #eee;text-align:left;}
.table th{background:#f9f9f9;font-weight:700;position:sticky;top:0;}
.table tbody tr:hover{background:#f5f5f5;}
.badge{display:inline-block;padding:4px 10px;border-radius:12px;font-size:11px;font-weight:700;white-space:nowrap;}
.badge-pendiente{background:#fff3cd;color:#856404;}
.badge-confirmada{background:#cfe2ff;color:#084298;}
.badge-completada{background:#d1e7dd;color:#0f5132;}
.badge-cancelada{background:#f8d7da;color:#842029;}
.badge-proceso{background:#e7d5f7;color:#6b21a8;}
.badge-pagado{background:#d1e7dd;color:#0f5132;}
.badge-pendiente-pago{background:#fff3cd;color:#856404;}
.badge-efectivo{background:#e3f2fd;color:#1565c0;}
.btn{display:inline-block;padding:6px 10px;border-radius:6px;text-decoration:none;color:#fff;font-weight:600;border:none;cursor:pointer;font-size:12px;transition:all 0.2s;}
.btn-edit{background:#10b981;}
.btn-edit:hover{background:#059669;}
.btn-delete{background:#ef4444;}
.btn-delete:hover{background:#dc2626;}
.btn-primary{background:#d472d4;}
.btn-primary:hover{background:#b45fb4;}
.btn-secondary{background:#6b7280;}
.btn-secondary:hover{background:#4b5563;}
.btn-pago{background:#3b82f6;}
.btn-pago:hover{background:#2563eb;}
.form-group{margin-bottom:12px;}
.form-group label{display:block;font-weight:600;margin-bottom:4px;font-size:14px;}
input[type="datetime-local"], select{padding:8px 12px;border-radius:6px;border:1px solid #ddd;font-size:14px;width:100%;}
.flash{padding:12px 16px;border-radius:8px;margin-bottom:16px;font-weight:600;}
.flash.success{background:#d1e7dd;color:#0f5132;border:1px solid #badbcc;}
.flash.error{background:#f8d7da;color:#842029;border:1px solid #f5c2c7;}
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:16px;margin-bottom:24px;}
.stat-box{background:#fff;padding:16px;border-radius:8px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,0.08);}
.stat-box h3{font-size:28px;margin:0 0 8px;color:#d472d4;}
.stat-box p{margin:0;color:#666;font-size:12px;}
.stat-box.pago{border-left:4px solid #10b981;}
.stat-box.pendiente-pago{border-left:4px solid #f59e0b;}
.edit-form{background:#f9f9f9;padding:20px;border-radius:8px;margin-top:20px;border:2px solid #d472d4;}
.form-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:16px;}
.btn-group{display:flex;gap:10px;margin-top:16px;}
.no-results {text-align: center;padding: 40px 20px;color: #666;}
.no-results h3 { color: #999;margin-bottom: 10px;}
.pago-info{display:flex;flex-direction:column;gap:4px;}
.pago-metodo{font-size:11px;color:#666;}
@media(max-width:900px){
    .table{font-size:11px;}
    .table th,.table td{padding:6px 4px;}
    .form-row{grid-template-columns:1fr;}
    .search-box { flex-direction: column; }
    .search-box input, .search-box button, .btn-clear { width: 100%; }
    .stats-grid{grid-template-columns:repeat(2,1fr);}
}
</style>
</head>
<body>
<div class="site-top">
  <div><strong>Panel de Administración - DivinaCita</strong></div>
  <div>
    <a href="principal.php">Inicio</a>
    <a href="admin_usuarios.php">Usuarios</a>
    <a href="logout.php">Cerrar sesión</a>
  </div>
</div>

<div class="container">
  <!-- Estadísticas -->
  <div class="stats-grid">
    <div class="stat-box">
      <h3><?= $total ?></h3>
      <p>Total de citas</p>
    </div>
    <div class="stat-box">
      <h3><?= $pendientes ?></h3>
      <p>Pendientes</p>
    </div>
    <div class="stat-box">
      <h3><?= $confirmadas ?></h3>
      <p>Confirmadas</p>
    </div>
    <div class="stat-box">
      <h3><?= $proceso ?></h3>
      <p>En proceso</p>
    </div>
    <div class="stat-box">
      <h3><?= $completadas ?></h3>
      <p>Completadas</p>
    </div>
    <div class="stat-box">
      <h3><?= $canceladas ?></h3>
      <p>Canceladas</p>
    </div>
    <div class="stat-box pago">
      <h3><?= $pagadas ?></h3>
      <p>💰 Pagadas</p>
    </div>
    <div class="stat-box pendiente-pago">
      <h3><?= $pendientes_pago ?></h3>
      <p>⏳ Pend. Pago</p>
    </div>
  </div>

  <div class="card">
    <div class="header-section">
      <h2 style="margin:0;">Gestión de Citas</h2>
      <a href="agendar_cita.php" class="btn btn-primary">+ Nueva Cita</a>
    </div>

    <?php if (!empty($flash)): ?>
      <div class="flash <?= $flash_exito === true ? 'success' : 'error' ?>">
        <?= htmlspecialchars($flash) ?>
      </div>
    <?php endif; ?>

    <!-- 🔍 BUSCADOR -->
    <form method="get" class="search-box">
        <input 
            type="text" 
            name="buscar" 
            placeholder="🔎 Buscar por correo del cliente..." 
            value="<?= htmlspecialchars($busqueda) ?>"
        >
        <button type="submit">Buscar</button>
        <?php if (!empty($busqueda)): ?>
            <a href="admin_citas.php" class="btn-clear">Limpiar</a>
        <?php endif; ?>
    </form>

    <?php if (!empty($busqueda)): ?>
        <div class="search-info">
            📌 Mostrando resultados para: <strong><?= htmlspecialchars($busqueda) ?></strong> 
            (<?= count($citas) ?> cita<?= count($citas) !== 1 ? 's' : '' ?> encontrada<?= count($citas) !== 1 ? 's' : '' ?>)
        </div>
    <?php endif; ?>

    <!-- ✨ ORDENAMIENTO -->
    <div class="order-section">
        <label for="orden">Ordenar por:</label>
        <select id="orden" name="orden" onchange="aplicarOrden(this.value)">
            <option value="fecha_desc" <?= $orden === 'fecha_desc' ? 'selected' : '' ?>>📅 Más recientes primero</option>
            <option value="fecha_asc" <?= $orden === 'fecha_asc' ? 'selected' : '' ?>>📅 Más antiguas primero</option>
            <option value="cliente" <?= $orden === 'cliente' ? 'selected' : '' ?>>👤 Cliente (A-Z)</option>
            <option value="estado" <?= $orden === 'estado' ? 'selected' : '' ?>>📊 Estado de cita</option>
            <option value="pago" <?= $orden === 'pago' ? 'selected' : '' ?>>💰 Estado de pago</option>
        </select>
    </div>

    <!-- Filtros de estado de cita -->
    <div class="filter-tabs">
      <a href="?estado=todas&pago=<?= $filtro_pago ?>&orden=<?= $orden ?><?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
         class="filter-tab <?= $filtro_estado === 'todas' ? 'active' : '' ?>">
         Todas (<?= $total ?>)
      </a>
      <a href="?estado=Pendiente&pago=<?= $filtro_pago ?>&orden=<?= $orden ?><?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
         class="filter-tab <?= $filtro_estado === 'Pendiente' ? 'active' : '' ?>">
         Pendientes (<?= $pendientes ?>)
      </a>
      <a href="?estado=Confirmada&pago=<?= $filtro_pago ?>&orden=<?= $orden ?><?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
         class="filter-tab <?= $filtro_estado === 'Confirmada' ? 'active' : '' ?>">
         Confirmadas (<?= $confirmadas ?>)
      </a>
      <a href="?estado=En proceso&pago=<?= $filtro_pago ?>&orden=<?= $orden ?><?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
         class="filter-tab <?= $filtro_estado === 'En proceso' ? 'active' : '' ?>">
         En proceso (<?= $proceso ?>)
      </a>
      <a href="?estado=Completada&pago=<?= $filtro_pago ?>&orden=<?= $orden ?><?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
         class="filter-tab <?= $filtro_estado === 'Completada' ? 'active' : '' ?>">
         Completadas (<?= $completadas ?>)
      </a>
      <a href="?estado=Cancelada&pago=<?= $filtro_pago ?>&orden=<?= $orden ?><?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
         class="filter-tab <?= $filtro_estado === 'Cancelada' ? 'active' : '' ?>">
         Canceladas (<?= $canceladas ?>)
      </a>
    </div>

    <!-- ✨ NUEVO: Filtros de estado de pago -->
    <div class="filter-tabs">
      <a href="?estado=<?= $filtro_estado ?>&pago=todos&orden=<?= $orden ?><?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
         class="filter-tab <?= $filtro_pago === 'todos' ? 'active' : '' ?>">
         💳 Todos los pagos
      </a>
      <a href="?estado=<?= $filtro_estado ?>&pago=pagado&orden=<?= $orden ?><?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
         class="filter-tab <?= $filtro_pago === 'pagado' ? 'active' : '' ?>">
         ✅ Pagadas (<?= $pagadas ?>)
      </a>
      <a href="?estado=<?= $filtro_estado ?>&pago=pendiente&orden=<?= $orden ?><?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
         class="filter-tab <?= $filtro_pago === 'pendiente' ? 'active' : '' ?>">
         ⏳ Pendientes de pago (<?= $pendientes_pago ?>)
      </a>
    </div>

    <div style="overflow-x:auto;">
    <table class="table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Fecha / Hora</th>
          <th>Cliente</th>
          <th>Correo</th>
          <th>Manicurista</th>
          <th>Servicio</th>
          <th>Diseño</th>
          <th>Estado</th>
          <th>💰 Pago</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($citas)): ?>
          <tr>
            <td colspan="10">
              <div class="no-results">
                <h3>😕 No se encontraron citas</h3>
                <?php if (!empty($busqueda)): ?>
                    <p>No hay citas que coincidan con "<strong><?= htmlspecialchars($busqueda) ?></strong>"</p>
                    <a href="admin_citas.php" class="btn-clear" style="margin-top: 10px;">Ver todas las citas</a>
                <?php else: ?>
                    <p>No hay citas registradas en el sistema.</p>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($citas as $row): 
            $badge_class = 'badge-pendiente';
            if ($row['estado_cita'] === 'Confirmada') $badge_class = 'badge-confirmada';
            elseif ($row['estado_cita'] === 'Completada') $badge_class = 'badge-completada';
            elseif ($row['estado_cita'] === 'Cancelada') $badge_class = 'badge-cancelada';
            elseif ($row['estado_cita'] === 'En proceso') $badge_class = 'badge-proceso';
            
            $estado_pago = $row['estado_pago_final'];
            $metodo_pago = $row['metodo_pago_final'];
            
            $badge_pago_class = 'badge-pendiente-pago';
            $texto_pago = '⏳ Pendiente';
            $icono_metodo = '💵';
            
            if ($estado_pago === 'pagado') {
                $badge_pago_class = 'badge-pagado';
                $texto_pago = '✅ Pagado';
                
                if ($metodo_pago === 'Transferencia') $icono_metodo = '🏦';
                elseif ($metodo_pago === 'Tarjeta Crédito' || $metodo_pago === 'Tarjeta Débito') $icono_metodo = '💳';
                elseif ($metodo_pago === 'Nequi') $icono_metodo = '📱';
                elseif ($metodo_pago === 'Llave Bre') $icono_metodo = '🔑';
                elseif ($metodo_pago === 'Efectivo') $icono_metodo = '💵';
            } else {
                if ($metodo_pago === 'Efectivo') {
                    $badge_pago_class = 'badge-efectivo';
                    $texto_pago = '💵 Efectivo al recibir';
                }
            }
          ?>
            <tr>
              <td><strong>#<?= (int)$row['id_cita'] ?></strong></td>
              <td><?= date('d/m/Y H:i', strtotime($row['fechayhora_cita'])) ?></td>
              <td><?= htmlspecialchars($row['cliente_nombre'] ?? '—') ?></td>
              <td><?= htmlspecialchars($row['correo_cliente'] ?? '—') ?></td>
              <td><?= htmlspecialchars($row['manicurista_nombre'] ?? '—') ?></td>
              <td><?= htmlspecialchars($row['nombre_servicio'] ?? '—') ?></td>
              <td><?= htmlspecialchars($row['nombre_diseno'] ?? '—') ?></td>
              <td><span class="badge <?= $badge_class ?>"><?= htmlspecialchars($row['estado_cita']) ?></span></td>
              <td>
                <div class="pago-info">
                  <span class="badge <?= $badge_pago_class ?>"><?= $texto_pago ?></span>
                  <span class="pago-metodo"><?= $icono_metodo ?> <?= htmlspecialchars($metodo_pago) ?></span>
                </div>
              </td>
              <td style="white-space:nowrap;">
                <a class="btn btn-edit" href="admin_citas.php?edit=<?= (int)$row['id_cita'] ?>&estado=<?= urlencode($filtro_estado) ?>&pago=<?= urlencode($filtro_pago) ?>&orden=<?= urlencode($orden) ?><?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>">✏️</a>
                
                <?php if ($estado_pago === 'pendiente' && $metodo_pago === 'Efectivo'): ?>
                <form style="display:inline-block;margin-left:4px" method="post" onsubmit="return confirm('¿Confirmar pago en efectivo de la cita #<?= (int)$row['id_cita'] ?>?');">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($CSRF) ?>">
                  <input type="hidden" name="action" value="marcar_pagado">
                  <input type="hidden" name="id" value="<?= (int)$row['id_cita'] ?>">
                  <button type="submit" class="btn btn-pago" title="Confirmar pago">💰</button>
                </form>
                <?php endif; ?>
                
                <form style="display:inline-block;margin-left:4px" method="post" onsubmit="return confirm('¿Eliminar la cita #<?= (int)$row['id_cita'] ?>?');">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($CSRF) ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$row['id_cita'] ?>">
                  <button type="submit" class="btn btn-delete">🗑️</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
    </div>

    <?php
    if (isset($_GET['edit'])):
        $editId = intval($_GET['edit']);
        $q = $db->prepare("
            SELECT c.id_cita, c.fechayhora_cita, c.estado_cita, c.id_cliente_cita, c.id_manicurista_cita,
                   det.id_servicio_detalle, det.id_diseno_detalle
            FROM cita c
            LEFT JOIN detalle_cita det ON det.id_cita_detalle = c.id_cita
            WHERE c.id_cita = ?
            LIMIT 1
        ");
        if ($q) {
            $q->bind_param("i", $editId);
            $q->execute();
            $res = $q->get_result();
            $editRow = $res->fetch_assoc();
            $q->close();
        } else {
            $editRow = null;
        }
        if ($editRow):
    ?>
      <div class="edit-form">
        <h3>✏️ Editar cita #<?= (int)$editRow['id_cita'] ?></h3>
        <form method="post" action="admin_citas.php?estado=<?= urlencode($filtro_estado) ?>&pago=<?= urlencode($filtro_pago) ?>&orden=<?= urlencode($orden) ?><?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($CSRF) ?>">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id" value="<?= (int)$editRow['id_cita'] ?>">

          <div class="form-row">
            <div class="form-group">
              <label for="manicurista_sel">Manicurista *</label>
              <select id="manicurista_sel" name="manicurista" required>
                <?php foreach ($allManicuristas as $m): ?>
                  <option value="<?= (int)$m['id_manicurista'] ?>" <?= ((int)$m['id_manicurista'] === (int)$editRow['id_manicurista_cita']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($m['nombre_manicurista'].' '.$m['apellido_manicurista']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="servicio_sel">Servicio *</label>
              <select id="servicio_sel" name="servicio" required>
                <?php foreach ($allServicios as $s): ?>
                  <option value="<?= (int)$s['id_servicio'] ?>" <?= ((int)$s['id_servicio'] === (int)$editRow['id_servicio_detalle']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['nombre_servicio']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="diseno_sel">Diseño (opcional)</label>
              <select id="diseno_sel" name="diseno">
                <option value="">-- Sin diseño --</option>
                <?php foreach ($allDisenos as $d): ?>
                  <option value="<?= (int)$d['id'] ?>" <?= ((int)$d['id'] === (int)$editRow['id_diseno_detalle']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($d['nombre']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="fecha_ed">Fecha y hora *</label>
              <input id="fecha_ed" type="datetime-local" name="fecha_hora" required 
                     value="<?= htmlspecialchars(date('Y-m-d\TH:i', strtotime($editRow['fechayhora_cita']))) ?>">
            </div>

            <div class="form-group">
              <label for="estado_sel">Estado *</label>
              <select id="estado_sel" name="estado" required>
                <?php
                  $estados = ['Pendiente','Confirmada','En proceso','Completada','Cancelada'];
                  foreach ($estados as $e) {
                      $sel = ($editRow['estado_cita'] === $e) ? 'selected' : '';
                      echo "<option value=\"".htmlspecialchars($e)."\" $sel>".htmlspecialchars($e)."</option>";
                  }
                ?>
              </select>
            </div>
          </div>

          <div class="btn-group">
            <button type="submit" class="btn btn-primary">💾 Guardar cambios</button>
            <a href="admin_citas.php?estado=<?= urlencode($filtro_estado) ?>&pago=<?= urlencode($filtro_pago) ?>&orden=<?= urlencode($orden) ?><?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" class="btn btn-secondary">✖ Cancelar</a>
          </div>
        </form>
      </div>
    <?php
        endif;
    endif;
    ?>

  </div>
</div>

<script>
function aplicarOrden(valor) {
    const url = new URL(window.location.href);
    url.searchParams.set('orden', valor);
    window.location.href = url.toString();
}
</script>

</body>
</html>