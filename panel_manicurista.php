<?php
/**
 * PANEL_MANICURISTA.PHP - Con Información de Pago y Filtros
 */
session_start();
include("conectar.php");

if (!isset($_SESSION['usuario']) || !isset($_SESSION['usuario']['id'])) {
    $_SESSION['mensaje'] = "Debes iniciar sesión.";
    $_SESSION['exito'] = false;
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['usuario']['id'];
$user_correo = $_SESSION['usuario']['correo'];

// Verificar que el usuario es manicurista
$stmt = $conn->prepare("SELECT rol FROM usuarios WHERE id_usuario = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();
$stmt->close();

if ($user_data['rol'] !== 'manicurista') {
    $_SESSION['mensaje'] = "Acceso denegado. Solo para manicuristas.";
    $_SESSION['exito'] = false;
    header("Location: principal.php");
    exit;
}

// Obtener id_manicurista
$stmt = $conn->prepare("
    SELECT m.id_manicurista, CONCAT(m.nombre_manicurista, ' ', m.apellido_manicurista) AS nombre_completo
    FROM manicurista m
    INNER JOIN usuarios u ON m.tel_manicurista = u.celular
    WHERE u.id_usuario = ?
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Error: No se encontró información de manicurista para este usuario.");
}

$manicurista_data = $result->fetch_assoc();
$id_manicurista = $manicurista_data['id_manicurista'];
$nombre_completo = $manicurista_data['nombre_completo'];
$stmt->close();

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(20));
}
$CSRF = $_SESSION['csrf_token'];

// Flash
$flash = $_SESSION['mensaje'] ?? '';
$flash_exito = $_SESSION['exito'] ?? null;
unset($_SESSION['mensaje'], $_SESSION['exito']);

// Actualizar estado de cita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $_SESSION['mensaje'] = "Token inválido.";
        $_SESSION['exito'] = false;
        header("Location: panel_manicurista.php");
        exit;
    }
    
    $id_cita = intval($_POST['id_cita'] ?? 0);
    $action = $_POST['action'];
    
    if ($id_cita > 0) {
        $nuevo_estado = '';
        
        switch ($action) {
            case 'confirmar':
                $nuevo_estado = 'Confirmada';
                break;
            case 'iniciar':
                $nuevo_estado = 'En proceso';
                break;
            case 'completar':
                $nuevo_estado = 'Completada';
                break;
            case 'marcar_pagado':
                // Marcar como pagado en efectivo
                try {
                    $check = $conn->prepare("SELECT estado_pago FROM pago WHERE id_cita_pago = ?");
                    $check->bind_param("i", $id_cita);
                    $check->execute();
                    $result = $check->get_result();
                    
                    if ($result->num_rows > 0) {
                        $upd = $conn->prepare("UPDATE pago SET estado_pago = 'pagado', fecha_pago = NOW() WHERE id_cita_pago = ?");
                        $upd->bind_param("i", $id_cita);
                        $upd->execute();
                        $upd->close();
                    } else {
                        $ins = $conn->prepare("INSERT INTO pago (id_cita_pago, estado_pago, medio_pago, fecha_pago, monto_pago) VALUES (?, 'pagado', 'Efectivo', NOW(), 0)");
                        $ins->bind_param("i", $id_cita);
                        $ins->execute();
                        $ins->close();
                    }
                    $check->close();
                    
                    $_SESSION['mensaje'] = "Pago confirmado correctamente.";
                    $_SESSION['exito'] = true;
                } catch (Exception $e) {
                    error_log("Error confirmando pago: " . $e->getMessage());
                    $_SESSION['mensaje'] = "Error al confirmar pago.";
                    $_SESSION['exito'] = false;
                }
                header("Location: panel_manicurista.php");
                exit;
        }
        
        if ($nuevo_estado !== '') {
            $stmt = $conn->prepare("UPDATE cita SET estado_cita = ? WHERE id_cita = ? AND id_manicurista_cita = ?");
            $stmt->bind_param("sii", $nuevo_estado, $id_cita, $id_manicurista);
            
            if ($stmt->execute()) {
                $_SESSION['mensaje'] = "Estado actualizado correctamente.";
                $_SESSION['exito'] = true;
            } else {
                $_SESSION['mensaje'] = "Error al actualizar estado.";
                $_SESSION['exito'] = false;
            }
            $stmt->close();
            
            header("Location: panel_manicurista.php");
            exit;
        }
    }
}

// Búsqueda y Filtros
$busqueda = trim($_GET['buscar'] ?? '');
$filtro_estado = $_GET['filtro'] ?? 'todas';
$hoy = date('Y-m-d');
$citas = [];

$sql = "
    SELECT 
        c.id_cita,
        c.fechayhora_cita,
        c.estado_cita,
        CONCAT(cl.nombre_cliente, ' ', cl.apellido_cliente) AS cliente,
        cl.tel_cliente AS telefono,
        cl.correo_cliente,
        GROUP_CONCAT(DISTINCT s.nombre_servicio SEPARATOR ', ') AS servicios,
        GROUP_CONCAT(DISTINCT d.nombre_diseno SEPARATOR ', ') AS disenos,
        SUM(COALESCE(s.precio_servicio, 0) + COALESCE(d.preciadic_diseno, 0)) AS total,
        p.estado_pago,
        p.medio_pago,
        COALESCE(p.estado_pago, 'pendiente') as estado_pago_final,
        COALESCE(p.medio_pago, 'Efectivo') as metodo_pago_final
    FROM cita c
    INNER JOIN cliente cl ON c.id_cliente_cita = cl.id_cliente
    LEFT JOIN detalle_cita dc ON c.id_cita = dc.id_cita_detalle
    LEFT JOIN servicio s ON dc.id_servicio_detalle = s.id_servicio
    LEFT JOIN diseno d ON dc.id_diseno_detalle = d.id_diseno
    LEFT JOIN pago p ON p.id_cita_pago = c.id_cita
    WHERE c.id_manicurista_cita = ?
    AND c.estado_cita NOT IN ('Cancelada')
";

if (!empty($busqueda)) {
    $sql .= " AND cl.correo_cliente LIKE ?";
}

$sql .= " GROUP BY c.id_cita ORDER BY c.fechayhora_cita ASC";

$stmt = $conn->prepare($sql);
if (!empty($busqueda)) {
    $search_param = "%$busqueda%";
    $stmt->bind_param("is", $id_manicurista, $search_param);
} else {
    $stmt->bind_param("i", $id_manicurista);
}
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $citas[] = $row;
}
$stmt->close();

// Estadísticas
$stats = [
    'hoy' => 0,
    'proximas' => 0,
    'completadas_mes' => 0,
    'pagadas' => 0,
    'pendientes_pago' => 0,
    'pendientes' => 0,
    'confirmadas' => 0,
    'proceso' => 0,
    'completadas' => 0
];

foreach ($citas as $c) {
    $fecha_cita = date('Y-m-d', strtotime($c['fechayhora_cita']));
    if ($fecha_cita === $hoy) {
        $stats['hoy']++;
    }
    if ($fecha_cita >= $hoy && $c['estado_cita'] !== 'Completada') {
        $stats['proximas']++;
    }
    if ($c['estado_pago_final'] === 'pagado') {
        $stats['pagadas']++;
    } else {
        $stats['pendientes_pago']++;
    }
    
    // Contadores por estado
    if ($c['estado_cita'] === 'Pendiente') $stats['pendientes']++;
    if ($c['estado_cita'] === 'Confirmada') $stats['confirmadas']++;
    if ($c['estado_cita'] === 'En proceso') $stats['proceso']++;
    if ($c['estado_cita'] === 'Completada') $stats['completadas']++;
}

// Citas completadas este mes
$primer_dia_mes = date('Y-m-01');
$stmt = $conn->prepare("
    SELECT COUNT(*) as total 
    FROM cita 
    WHERE id_manicurista_cita = ? 
    AND estado_cita = 'Completada' 
    AND fechayhora_cita >= ?
");
$stmt->bind_param("is", $id_manicurista, $primer_dia_mes);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stats['completadas_mes'] = $row['total'];
$stmt->close();

function getEstadoColor($estado) {
    $colores = [
        'Pendiente' => '#f59e0b',
        'Confirmada' => '#3b82f6',
        'En proceso' => '#8b5cf6',
        'Completada' => '#10b981'
    ];
    return $colores[$estado] ?? '#6b7280';
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Panel Manicurista - DivinaCita</title>
<link rel="icon" href="imagenes/home.ico" type="image/x-icon">
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; background: #f7f7f7; }

.header-top {
    background: #d472d4;
    padding: 8px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.header-top a { color: #000; text-decoration: none; font-weight: 600; margin-left: 12px; }

.container { max-width: 1200px; margin: 24px auto; padding: 0 16px; }

.welcome {
    background: linear-gradient(135deg, #d472d4 0%, #b45fb4 100%);
    color: white;
    padding: 24px;
    border-radius: 10px;
    margin-bottom: 24px;
}
.welcome h1 { margin: 0 0 8px; }

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.stat-card {
    background: #fff;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    text-align: center;
}
.stat-card h3 { margin: 0 0 8px; font-size: 36px; color: #d472d4; }
.stat-card p { margin: 0; color: #666; font-size: 13px; }
.stat-card.pago { border-left: 4px solid #10b981; }
.stat-card.pendiente-pago { border-left: 4px solid #f59e0b; }

.card {
    background: #fff;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.06);
    margin-bottom: 20px;
}

/* Buscador */
.search-box {
    margin-bottom: 20px;
    display: flex;
    gap: 10px;
    align-items: center;
}
.search-box input {
    flex: 1;
    padding: 12px 16px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 15px;
    transition: border-color 0.3s;
}
.search-box input:focus {
    outline: none;
    border-color: #d472d4;
}
.search-box button {
    padding: 12px 24px;
    background: #d472d4;
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.3s;
}
.search-box button:hover {
    background: #b45fb4;
}
.btn-clear {
    padding: 12px 20px;
    background: #6b7280;
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}
.btn-clear:hover {
    background: #4b5563;
}

.search-info {
    padding: 10px 16px;
    background: #e3f2fd;
    border-left: 4px solid #2196f3;
    border-radius: 4px;
    margin-bottom: 16px;
    font-size: 14px;
    color: #1565c0;
}

/* FILTROS */
.filter-tabs {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}
.filter-tab {
    padding: 10px 18px;
    border-radius: 20px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    border: 2px solid #e0e0e0;
    color: #666;
    transition: all 0.3s;
    background: white;
}
.filter-tab:hover {
    border-color: #d472d4;
    color: #d472d4;
    transform: translateY(-2px);
}
.filter-tab.active {
    background: #d472d4;
    color: #fff;
    border-color: #d472d4;
}
.filter-count {
    display: inline-block;
    background: rgba(255,255,255,0.3);
    padding: 2px 8px;
    border-radius: 10px;
    margin-left: 6px;
    font-size: 12px;
}
.filter-tab.active .filter-count {
    background: rgba(255,255,255,0.4);
}

.cita-card {
    border: 2px solid #eee;
    border-radius: 10px;
    padding: 16px;
    margin-bottom: 16px;
}
.cita-card.hoy { border-color: #d472d4; background: #fef5ff; }

.cita-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    flex-wrap: wrap;
    gap: 10px;
}
.cita-fecha { font-size: 18px; font-weight: 700; }
.badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 700;
    color: white;
}

/* Badges de pago */
.badge-pagado{background:#d1e7dd;color:#0f5132;}
.badge-pendiente-pago{background:#fff3cd;color:#856404;}
.badge-efectivo{background:#e3f2fd;color:#1565c0;}

.cita-info { margin-bottom: 8px; color: #555; font-size: 14px; }
.cita-info strong { color: #333; }

.pago-section {
    margin-top: 12px;
    padding: 12px;
    background: #f9f9f9;
    border-radius: 8px;
    border-left: 4px solid #3b82f6;
}
.pago-section strong {
    display: block;
    margin-bottom: 6px;
    color: #333;
}
.pago-status {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.btn-group { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 12px; }
.btn {
    padding: 8px 14px;
    border-radius: 6px;
    font-weight: 700;
    font-size: 13px;
    border: none;
    cursor: pointer;
    color: white;
}
.btn-confirmar { background: #10b981; }
.btn-iniciar { background: #3b82f6; }
.btn-completar { background: #8bc34a; }
.btn-pago { background: #f59e0b; }

.flash {
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 16px;
    font-weight: 600;
}
.flash.success { background: #e8f7ed; color: #155724; }
.flash.error { background: #fdecea; color: #721c24; }

.no-results {
    text-align: center;
    padding: 40px 20px;
    color: #666;
}
.no-results h3 { color: #999; margin-bottom: 10px; }

@media (max-width: 768px) {
    .cita-header { flex-direction: column; align-items: flex-start; }
    .search-box { flex-direction: column; }
    .search-box input, .search-box button, .btn-clear { width: 100%; }
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
}
</style>
</head>
<body>

<div class="header-top">
    <div><strong>Panel Manicurista</strong></div>
    <div>
        <a href="principal.php">Inicio</a>
        <a href="logout.php">Cerrar sesión</a>
    </div>
</div>

<div class="container">
    <div class="welcome">
        <h1>¡Hola, <?= htmlspecialchars($nombre_completo) ?>! 💅</h1>
        <p>Aquí puedes gestionar todas tus citas asignadas</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h3><?= $stats['hoy'] ?></h3>
            <p>Citas hoy</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['proximas'] ?></h3>
            <p>Próximas citas</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['completadas_mes'] ?></h3>
            <p>Completadas este mes</p>
        </div>
        <div class="stat-card pago">
            <h3><?= $stats['pagadas'] ?></h3>
            <p>💰 Pagadas</p>
        </div>
        <div class="stat-card pendiente-pago">
            <h3><?= $stats['pendientes_pago'] ?></h3>
            <p>⏳ Pend. Pago</p>
        </div>
    </div>

    <div class="card">
        <h2>Mis Citas Asignadas</h2>

        <?php if (!empty($flash)): ?>
            <div class="flash <?= $flash_exito ? 'success' : 'error' ?>">
                <?= htmlspecialchars($flash) ?>
            </div>
        <?php endif; ?>

        <!-- Buscador -->
        <form method="get" class="search-box">
            <input 
                type="text" 
                name="buscar" 
                placeholder="🔎 Buscar por correo del cliente..." 
                value="<?= htmlspecialchars($busqueda) ?>"
            >
            <button type="submit">Buscar</button>
            <?php if (!empty($busqueda)): ?>
                <a href="panel_manicurista.php" class="btn-clear">Limpiar</a>
            <?php endif; ?>
        </form>

        <?php if (!empty($busqueda)): ?>
            <div class="search-info">
                📌 Mostrando resultados para: <strong><?= htmlspecialchars($busqueda) ?></strong> 
                (<?= count($citas) ?> cita<?= count($citas) !== 1 ? 's' : '' ?> encontrada<?= count($citas) !== 1 ? 's' : '' ?>)
            </div>
        <?php endif; ?>

        <!-- FILTROS -->
        <div class="filter-tabs">
            <a href="?filtro=todas<?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
               class="filter-tab <?= $filtro_estado === 'todas' ? 'active' : '' ?>">
                🔍 Todas <span class="filter-count"><?= count($citas) ?></span>
            </a>
            <a href="?filtro=pendiente<?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
               class="filter-tab <?= $filtro_estado === 'pendiente' ? 'active' : '' ?>">
                ⏰ Pendientes <span class="filter-count"><?= $stats['pendientes'] ?></span>
            </a>
            <a href="?filtro=confirmada<?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
               class="filter-tab <?= $filtro_estado === 'confirmada' ? 'active' : '' ?>">
                ✅ Confirmadas <span class="filter-count"><?= $stats['confirmadas'] ?></span>
            </a>
            <a href="?filtro=proceso<?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
               class="filter-tab <?= $filtro_estado === 'proceso' ? 'active' : '' ?>">
                ▶ En proceso <span class="filter-count"><?= $stats['proceso'] ?></span>
            </a>
            <a href="?filtro=completada<?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
               class="filter-tab <?= $filtro_estado === 'completada' ? 'active' : '' ?>">
                ✔ Completadas <span class="filter-count"><?= $stats['completadas'] ?></span>
            </a>
            <a href="?filtro=pagadas<?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
               class="filter-tab <?= $filtro_estado === 'pagadas' ? 'active' : '' ?>">
                💰 Pagadas <span class="filter-count"><?= $stats['pagadas'] ?></span>
            </a>
            <a href="?filtro=pendiente_pago<?= !empty($busqueda) ? '&buscar='.urlencode($busqueda) : '' ?>" 
               class="filter-tab <?= $filtro_estado === 'pendiente_pago' ? 'active' : '' ?>">
                💳 Pend. Pago <span class="filter-count"><?= $stats['pendientes_pago'] ?></span>
            </a>
        </div>

        <?php 
        // Filtrar citas según el filtro seleccionado
        $citas_filtradas = array_filter($citas, function($cita) use ($filtro_estado) {
            switch ($filtro_estado) {
                case 'pendiente':
                    return $cita['estado_cita'] === 'Pendiente';
                case 'confirmada':
                    return $cita['estado_cita'] === 'Confirmada';
                case 'proceso':
                    return $cita['estado_cita'] === 'En proceso';
                case 'completada':
                    return $cita['estado_cita'] === 'Completada';
                case 'pagadas':
                    return $cita['estado_pago_final'] === 'pagado';
                case 'pendiente_pago':
                    return $cita['estado_pago_final'] === 'pendiente';
                default:
                    return true;
            }
        });
        ?>

        <?php if (empty($citas_filtradas)): ?>
            <div class="no-results">
                <h3>😕 No se encontraron citas</h3>
                <?php if (!empty($busqueda)): ?>
                    <p>No hay citas que coincidan con "<strong><?= htmlspecialchars($busqueda) ?></strong>"</p>
                    <a href="panel_manicurista.php" class="btn-clear" style="margin-top: 10px;">Ver todas las citas</a>
                <?php elseif ($filtro_estado !== 'todas'): ?>
                    <p>No hay citas con este filtro.</p>
                    <a href="panel_manicurista.php" class="btn-clear" style="margin-top: 10px;">Ver todas las citas</a>
                <?php else: ?>
                    <p>No tienes citas asignadas próximamente.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($citas_filtradas as $cita): 
                $fecha_cita = date('Y-m-d', strtotime($cita['fechayhora_cita']));
                $es_hoy = ($fecha_cita === $hoy);
                
                // Información de pago
                $estado_pago = $cita['estado_pago_final'];
                $metodo_pago = $cita['metodo_pago_final'];
                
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
                        $texto_pago = '💵 Pago al recibir servicio';
                    }
                }
            ?>
                <div class="cita-card <?= $es_hoy ? 'hoy' : '' ?>">
                    <div class="cita-header">
                        <div class="cita-fecha">
                            <?= $es_hoy ? '🔥 HOY - ' : '📅 ' ?>
                            <?= date('d/m/Y h:i A', strtotime($cita['fechayhora_cita'])) ?>
                        </div>
                        <span class="badge" style="background-color: <?= getEstadoColor($cita['estado_cita']) ?>">
                            <?= htmlspecialchars($cita['estado_cita']) ?>
                        </span>
                    </div>

                    <div class="cita-info">
                        <strong>👤 Cliente:</strong> <?= htmlspecialchars($cita['cliente']) ?>
                        <?php if (!empty($cita['telefono'])): ?>
                            - 📞 <?= htmlspecialchars($cita['telefono']) ?>
                        <?php endif; ?>
                    </div>
                    <div class="cita-info">
                        <strong>📧 Correo:</strong> <?= htmlspecialchars($cita['correo_cliente']) ?>
                    </div>
                    <div class="cita-info">
                        <strong>✨ Servicios:</strong> <?= htmlspecialchars($cita['servicios']) ?>
                    </div>
                    <?php if (!empty($cita['disenos'])): ?>
                        <div class="cita-info">
                            <strong>🎨 Diseños:</strong> <?= htmlspecialchars($cita['disenos']) ?>
                        </div>
                    <?php endif; ?>
                    <div class="cita-info">
                        <strong>💰 Total:</strong> $<?= number_format($cita['total'] ?? 0, 0, ',', '.') ?>
                    </div>

                    <!-- Sección de pago -->
                    <div class="pago-section">
                        <strong>💳 Estado de Pago:</strong>
                        <div class="pago-status">
                            <span class="badge <?= $badge_pago_class ?>"><?= $texto_pago ?></span>
                            <span style="font-size: 14px;"><?= $icono_metodo ?> <?= htmlspecialchars($metodo_pago) ?></span>
                        </div>
                    </div>

                    <!-- Botones según estado -->
                    <div class="btn-group">
                        <?php if ($cita['estado_cita'] === 'Pendiente'): ?>
                            <form method="post" style="display:inline-block">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($CSRF) ?>">
                                <input type="hidden" name="action" value="confirmar">
                                <input type="hidden" name="id_cita" value="<?= $cita['id_cita'] ?>">
                                <button type="submit" class="btn btn-confirmar">✓ Confirmar cita</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($cita['estado_cita'] === 'Confirmada'): ?>
                            <form method="post" style="display:inline-block">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($CSRF) ?>">
                                <input type="hidden" name="action" value="iniciar">
                                <input type="hidden" name="id_cita" value="<?= $cita['id_cita'] ?>">
                                <button type="submit" class="btn btn-iniciar">▶ Iniciar servicio</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($cita['estado_cita'] === 'En proceso'): ?>
                            <form method="post" style="display:inline-block">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($CSRF) ?>">
                                <input type="hidden" name="action" value="completar">
                                <input type="hidden" name="id_cita" value="<?= $cita['id_cita'] ?>">
                                <button type="submit" class="btn btn-completar">✓ Completar servicio</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($estado_pago === 'pendiente' && $metodo_pago === 'Efectivo'): ?>
                            <form method="post" style="display:inline-block" onsubmit="return confirm('¿Confirmar que el cliente pagó en efectivo?');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($CSRF) ?>">
                                <input type="hidden" name="action" value="marcar_pagado">
                                <input type="hidden" name="id_cita" value="<?= $cita['id_cita'] ?>">
                                <button type="submit" class="btn btn-pago">💰 Confirmar pago en efectivo</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html