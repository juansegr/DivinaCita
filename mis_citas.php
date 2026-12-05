<?php
/**
 * MIS_CITAS.PHP - Panel del Cliente
 * Corregido para usar la estructura real de la BD
 */
session_start();
include("conectar.php");

if (!isset($_SESSION['usuario']) || !isset($_SESSION['usuario']['id'])) {
    $_SESSION['mensaje'] = "Debes iniciar sesión para ver tus citas.";
    $_SESSION['exito'] = false;
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['usuario']['id'];
$user_correo = $_SESSION['usuario']['correo'];

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(20));
}
$CSRF = $_SESSION['csrf_token'];

// Flash messages
$flash = $_SESSION['mensaje'] ?? '';
$flash_exito = $_SESSION['exito'] ?? null;
unset($_SESSION['mensaje'], $_SESSION['exito']);

// Obtener correo del usuario para buscar cliente
$stmt = $conn->prepare("SELECT id_cliente FROM cliente WHERE correo_cliente = ? LIMIT 1");
$stmt->bind_param("s", $user_correo);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Error: No se encontró información de cliente para este usuario.");
}

$cliente_data = $result->fetch_assoc();
$id_cliente = $cliente_data['id_cliente'];
$stmt->close();

// Procesar cancelación de cita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancelar') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $_SESSION['mensaje'] = "Token inválido.";
        $_SESSION['exito'] = false;
        header("Location: mis_citas.php");
        exit;
    }
    
    $id_cita = intval($_POST['id_cita'] ?? 0);
    $motivo = trim($_POST['motivo'] ?? 'Sin motivo especificado');
    
    if ($id_cita > 0) {
        try {
            $conn->begin_transaction();
            
            // Verificar que la cita pertenece al cliente
            $check = $conn->prepare("SELECT id_cita FROM cita WHERE id_cita = ? AND id_cliente_cita = ?");
            $check->bind_param("ii", $id_cita, $id_cliente);
            $check->execute();
            $check_result = $check->get_result();
            
            if ($check_result->num_rows > 0) {
                // Actualizar estado a "Cancelada"
                $upd = $conn->prepare("UPDATE cita SET estado_cita = 'Cancelada' WHERE id_cita = ?");
                $upd->bind_param("i", $id_cita);
                $upd->execute();
                $upd->close();
                
                // Registrar cancelación
                $ins = $conn->prepare("INSERT INTO cancelacion (id_cita_cancelada, motivo_cancelacion, fecha_cancelacion) VALUES (?, ?, NOW())");
                $ins->bind_param("is", $id_cita, $motivo);
                $ins->execute();
                $ins->close();
                
                $conn->commit();
                $_SESSION['mensaje'] = "Cita cancelada correctamente.";
                $_SESSION['exito'] = true;
            } else {
                $conn->rollback();
                $_SESSION['mensaje'] = "No tienes permiso para cancelar esta cita.";
                $_SESSION['exito'] = false;
            }
            
            $check->close();
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Error cancelando cita: " . $e->getMessage());
            $_SESSION['mensaje'] = "Error al cancelar la cita.";
            $_SESSION['exito'] = false;
        }
        
        header("Location: mis_citas.php");
        exit;
    }
}

// Obtener todas las citas del cliente
$citas = [];
$sql = "
    SELECT 
        c.id_cita,
        c.fechayhora_cita,
        c.estado_cita,
        CONCAT(m.nombre_manicurista, ' ', m.apellido_manicurista) AS manicurista,
        GROUP_CONCAT(DISTINCT s.nombre_servicio SEPARATOR ', ') AS servicios,
        GROUP_CONCAT(DISTINCT d.nombre_diseno SEPARATOR ', ') AS disenos,
        SUM(COALESCE(s.precio_servicio, 0) + COALESCE(d.preciadic_diseno, 0)) AS total
    FROM cita c
    INNER JOIN manicurista m ON c.id_manicurista_cita = m.id_manicurista
    LEFT JOIN detalle_cita dc ON c.id_cita = dc.id_cita_detalle
    LEFT JOIN servicio s ON dc.id_servicio_detalle = s.id_servicio
    LEFT JOIN diseno d ON dc.id_diseno_detalle = d.id_diseno
    WHERE c.id_cliente_cita = ?
    GROUP BY c.id_cita
    ORDER BY c.fechayhora_cita DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_cliente);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $citas[] = $row;
}
$stmt->close();

// Estadísticas
$stats = [
    'total' => count($citas),
    'pendientes' => 0,
    'completadas' => 0,
    'canceladas' => 0
];

foreach ($citas as $c) {
    if ($c['estado_cita'] === 'Pendiente' || $c['estado_cita'] === 'Confirmada') {
        $stats['pendientes']++;
    } elseif ($c['estado_cita'] === 'Completada') {
        $stats['completadas']++;
    } elseif ($c['estado_cita'] === 'Cancelada') {
        $stats['canceladas']++;
    }
}

// Función para color de estado
function getEstadoColor($estado) {
    $colores = [
        'Pendiente' => '#f59e0b',
        'Confirmada' => '#3b82f6',
        'Completada' => '#10b981',
        'Cancelada' => '#ef4444'
    ];
    return $colores[$estado] ?? '#6b7280';
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Mis Citas - DivinaCita</title>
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
    color: #000;
}
.header-top a { color: #000; text-decoration: none; font-weight: 600; margin-left: 12px; }

.container { max-width: 1200px; margin: 24px auto; padding: 0 16px; }

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
.stat-card p { margin: 0; color: #666; }

.card {
    background: #fff;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.06);
    margin-bottom: 20px;
}

.cita-item {
    border: 2px solid #eee;
    border-radius: 10px;
    padding: 16px;
    margin-bottom: 16px;
    transition: transform 0.2s;
}
.cita-item:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }

.cita-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    flex-wrap: wrap;
    gap: 10px;
}
.cita-fecha { font-size: 18px; font-weight: 700; color: #333; }
.cita-estado {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 700;
    color: white;
}

.cita-info { margin-bottom: 8px; color: #555; font-size: 14px; }
.cita-info strong { color: #333; }

.cita-actions { margin-top: 12px; display: flex; gap: 10px; flex-wrap: wrap; }

.btn {
    padding: 8px 14px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 700;
    font-size: 13px;
    border: none;
    cursor: pointer;
    display: inline-block;
}
.btn-cancelar { background: #ef4444; color: white; }
.btn-primary { background: #d472d4; color: white; }

.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    align-items: center;
    justify-content: center;
}
.modal.active { display: flex; }
.modal-content {
    background: white;
    padding: 24px;
    border-radius: 10px;
    max-width: 500px;
    width: 90%;
}
.modal-close {
    float: right;
    font-size: 28px;
    font-weight: 700;
    cursor: pointer;
    color: #999;
}
.modal-close:hover { color: #333; }

.flash {
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 16px;
    font-weight: 600;
}
.flash.success { background: #e8f7ed; color: #155724; }
.flash.error { background: #fdecea; color: #721c24; }

textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-family: Arial; }

@media (max-width: 768px) {
    .cita-header { flex-direction: column; align-items: flex-start; }
}
</style>
</head>
<body>

<div class="header-top">
    <div>
        <strong>Mis Citas</strong> - <?= htmlspecialchars($user_correo) ?>
    </div>
    <div>
        <a href="principal.php">Inicio</a>
        <a href="agendar_cita.php">Nueva Cita</a>
        <a href="logout.php">Cerrar sesión</a>
    </div>
</div>

<div class="container">
    <!-- Estadísticas -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3><?= $stats['total'] ?></h3>
            <p>Total de citas</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['pendientes'] ?></h3>
            <p>Próximas</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['completadas'] ?></h3>
            <p>Completadas</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['canceladas'] ?></h3>
            <p>Canceladas</p>
        </div>
    </div>

    <div class="card">
        <h2>Mis Citas Agendadas</h2>

        <?php if (!empty($flash)): ?>
            <div class="flash <?= $flash_exito ? 'success' : 'error' ?>">
                <?= htmlspecialchars($flash) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($citas)): ?>
            <p>No tienes citas agendadas.</p>
            <a href="agendar_cita.php" class="btn btn-primary">Agendar mi primera cita</a>
        <?php else: ?>
            <?php foreach ($citas as $cita): ?>
                <div class="cita-item">
                    <div class="cita-header">
                        <div class="cita-fecha">
                            📅 <?= date('d/m/Y h:i A', strtotime($cita['fechayhora_cita'])) ?>
                        </div>
                        <span class="cita-estado" style="background-color: <?= getEstadoColor($cita['estado_cita']) ?>">
                            <?= htmlspecialchars($cita['estado_cita']) ?>
                        </span>
                    </div>

                    <div class="cita-info">
                        <strong>💅 Manicurista:</strong> <?= htmlspecialchars($cita['manicurista']) ?>
                    </div>
                    <div class="cita-info">
                        <strong>✨ Servicios:</strong> <?= htmlspecialchars($cita['servicios'] ?? 'No especificado') ?>
                    </div>
                    <?php if (!empty($cita['disenos'])): ?>
                        <div class="cita-info">
                            <strong>🎨 Diseños:</strong> <?= htmlspecialchars($cita['disenos']) ?>
                        </div>
                    <?php endif; ?>
                    <div class="cita-info">
                        <strong>💰 Total:</strong> $<?= number_format($cita['total'] ?? 0, 0, ',', '.') ?>
                    </div>

                    <?php if ($cita['estado_cita'] === 'Pendiente' || $cita['estado_cita'] === 'Confirmada'): ?>
                        <div class="cita-actions">
                            <button class="btn btn-cancelar" onclick="showCancelModal(<?= $cita['id_cita'] ?>)">
                                Cancelar cita
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal para cancelar -->
<div id="cancelModal" class="modal">
    <div class="modal-content">
        <span class="modal-close" onclick="closeCancelModal()">&times;</span>
        <h3>Cancelar Cita</h3>
        <form method="post" action="mis_citas.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($CSRF) ?>">
            <input type="hidden" name="action" value="cancelar">
            <input type="hidden" name="id_cita" id="cancel_cita_id" value="">
            
            <label for="motivo"><strong>Motivo de cancelación:</strong></label>
            <textarea name="motivo" id="motivo" rows="4" required placeholder="Por favor indica el motivo..."></textarea>
            
            <div style="margin-top: 16px; display: flex; gap: 10px;">
                <button type="submit" class="btn btn-cancelar">Confirmar cancelación</button>
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeCancelModal()">Cerrar</button>
            </div>
        </form>
    </div>
</div>

<script>
function showCancelModal(citaId) {
    document.getElementById('cancel_cita_id').value = citaId;
    document.getElementById('cancelModal').classList.add('active');
}

function closeCancelModal() {
    document.getElementById('cancelModal').classList.remove('active');
    document.getElementById('motivo').value = '';
}

window.onclick = function(event) {
    const modal = document.getElementById('cancelModal');
    if (event.target === modal) {
        closeCancelModal();
    }
}
</script>

</body>
</html>