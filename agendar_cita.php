<?php
session_start();
include("conectar.php");

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer-master/src/Exception.php';
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';

if (!isset($_SESSION['usuario']['id'])) {
    $_SESSION['mensaje'] = "Debes iniciar sesión para agendar una cita.";
    $_SESSION['exito'] = false;
    header("Location: login.php");
    exit;
}

$userCorreo = $_SESSION['usuario']['correo'] ?? null;
$user_id = $_SESSION['usuario']['id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(20));
}
$CSRF = $_SESSION['csrf_token'];

function enviar_factura_correo($cliente, $id_cita, $fecha, $metodo, $referencia, $total, $servicio_nombre) {
    // ✅ Asegurar que la hora usada sea la de Bogotá
    date_default_timezone_set('America/Bogota');

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'soporte.divinacita@gmail.com';
        $mail->Password = 'xqef bhzm nucm suoa';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->CharSet = 'UTF-8';

        $mail->setFrom('soporte.divinacita@gmail.com', 'DivinaCita');
        $mail->addAddress($cliente['correo_cliente']);

        $mail->isHTML(true);
        $mail->Subject = "Factura Cita #$id_cita - DivinaCita";
        
        // Formato de fechas con hora de Bogotá
        $fecha_cita_formateada = date('d/m/Y H:i', strtotime($fecha));
        $fecha_pago_formateada = date('d/m/Y H:i'); // Fecha actual (hora real de Bogotá)
        $total_formateado = number_format($total, 0, ',', '.');
        
        $icono_metodo = '💳';
        if ($metodo === 'Efectivo') $icono_metodo = '💵';
        elseif ($metodo === 'Transferencia') $icono_metodo = '🏦';
        elseif ($metodo === 'Nequi') $icono_metodo = '📱';
        elseif ($metodo === 'Llave Bre') $icono_metodo = '🔑';
        
        $mail->Body = "
        <div style='font-family: Arial; max-width: 600px; margin: 0 auto;'>
            <div style='background: #d472d4; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0;'>
                <h1 style='margin: 0;'>💅 DivinaCita</h1>
                <p style='margin: 5px 0;'>Factura de Pago</p>
            </div>
            <div style='background: #f9f9f9; padding: 30px; border: 1px solid #ddd; border-top: none; border-radius: 0 0 10px 10px;'>
                <h2 style='color: #333; border-bottom: 2px solid #d472d4; padding-bottom: 10px;'>Detalles de la Cita</h2>
                
                <table style='width: 100%; margin: 20px 0;'>
                    <tr>
                        <td style='padding: 8px 0;'><strong>Factura #:</strong></td>
                        <td style='text-align: right;'>$id_cita</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px 0;'><strong>Cliente:</strong></td>
                        <td style='text-align: right;'>{$cliente['nombre_cliente']} {$cliente['apellido_cliente']}</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px 0;'><strong>Fecha de Cita:</strong></td>
                        <td style='text-align: right;'>$fecha_cita_formateada</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px 0;'><strong>Servicio:</strong></td>
                        <td style='text-align: right;'>$servicio_nombre</td>
                    </tr>
                </table>

                <h2 style='color: #333; border-bottom: 2px solid #d472d4; padding-bottom: 10px; margin-top: 30px;'>Información de Pago</h2>
                
                <table style='width: 100%; margin: 20px 0;'>
                    <tr>
                        <td style='padding: 8px 0;'><strong>Método de Pago:</strong></td>
                        <td style='text-align: right;'>$icono_metodo $metodo</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px 0;'><strong>Referencia:</strong></td>
                        <td style='text-align: right;'>$referencia</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px 0;'><strong>Fecha de Pago:</strong></td>
                        <td style='text-align: right;'>$fecha_pago_formateada (hora Colombia)</td>
                    </tr>
                    <tr style='background: #e8f7ed;'>
                        <td style='padding: 12px; font-size: 18px;'><strong>Total Pagado:</strong></td>
                        <td style='text-align: right; padding: 12px; font-size: 20px; color: #2e7d32;'><strong>\$$total_formateado</strong></td>
                    </tr>
                </table>

                <div style='background: #fff3cd; padding: 15px; border-radius: 8px; margin-top: 20px; border-left: 4px solid #ffc107;'>
                    <p style='margin: 0; color: #856404;'><strong>✔ Pago Confirmado</strong></p>
                    <p style='margin: 5px 0 0 0; color: #856404; font-size: 14px;'>Tu cita ha sido agendada exitosamente.</p>
                </div>

                <div style='text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;'>
                    <p style='color: #666; font-size: 14px;'>¿Preguntas? Contáctanos:</p>
                    <p style='color: #d472d4; margin: 5px 0;'>📞 +57 302 413 3650</p>
                    <p style='color: #d472d4; margin: 5px 0;'>✉️ soporte.divinacita@gmail.com</p>
                </div>
            </div>
        </div>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Error enviando factura: " . $mail->ErrorInfo);
        return false;
    }
}


// OBTENER DATOS DEL CLIENTE ACTUAL
$cliente_actual = null;
$stmt_cliente = $conn->prepare("SELECT id_cliente, nombre_cliente, apellido_cliente, correo_cliente FROM cliente WHERE correo_cliente = ? LIMIT 1");
$stmt_cliente->bind_param("s", $userCorreo);
$stmt_cliente->execute();
$result_cliente = $stmt_cliente->get_result();

if ($result_cliente->num_rows > 0) {
    $cliente_actual = $result_cliente->fetch_assoc();
}
$stmt_cliente->close();

if (!$cliente_actual) {
    $_SESSION['mensaje'] = "No se encontró información de cliente para tu cuenta. Contacta al administrador.";
    $_SESSION['exito'] = false;
    header("Location: principal.php");
    exit;
}

$manicuristas = [];
$sql = "SELECT id_manicurista, CONCAT(nombre_manicurista, ' ', apellido_manicurista) AS nombre_completo, especialidad_manicurista
        FROM manicurista ORDER BY nombre_manicurista";
if ($res = $conn->query($sql)) {
    $manicuristas = $res->fetch_all(MYSQLI_ASSOC);
    $res->free();
}

$servicios = [];
$sql = "SELECT id_servicio, nombre_servicio, precio_servicio FROM servicio ORDER BY nombre_servicio";
if ($res = $conn->query($sql)) {
    $servicios = $res->fetch_all(MYSQLI_ASSOC);
    $res->free();
}

$disenos = [];
$sql = "SELECT id_diseno, nombre_diseno, preciadic_diseno FROM diseno ORDER BY nombre_diseno";
if ($res = $conn->query($sql)) {
    $disenos = $res->fetch_all(MYSQLI_ASSOC);
    $res->free();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $_SESSION['mensaje'] = "Token inválido.";
        $_SESSION['exito'] = false;
        header("Location: agendar_cita.php");
        exit;
    }

    $cliente = $cliente_actual['id_cliente'];
    $manicurista = intval($_POST['manicurista'] ?? 0);
    $servicio = intval($_POST['servicio'] ?? 0);
    $diseno = (isset($_POST['diseno']) && $_POST['diseno'] !== '') ? intval($_POST['diseno']) : null;
    $fecha_hora = trim($_POST['fecha_hora'] ?? '');
    $metodo_pago = trim($_POST['metodo_pago'] ?? '');
    
    if ($manicurista <= 0 || $servicio <= 0 || $fecha_hora === '' || $metodo_pago === '') {
        $_SESSION['mensaje'] = "Por favor completa todos los campos obligatorios.";
        $_SESSION['exito'] = false;
        header("Location: agendar_cita.php");
        exit;
    }

    try {
        $conn->begin_transaction();

        $sql = "INSERT INTO cita (id_cliente_cita, id_manicurista_cita, fechayhora_cita, estado_cita) 
                VALUES (?, ?, ?, 'Pendiente')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iis", $cliente, $manicurista, $fecha_hora);
        $stmt->execute();
        $id_cita = $conn->insert_id;
        $stmt->close();

        $sql2 = "INSERT INTO detalle_cita (id_cita_detalle, id_servicio_detalle, id_diseno_detalle, subtotal_detalle) 
                 VALUES (?, ?, ?, 0)";
        $stmt2 = $conn->prepare($sql2);
        $stmt2->bind_param("iii", $id_cita, $servicio, $diseno);
        $stmt2->execute();
        $stmt2->close();

        $stmt_total = $conn->prepare("
            SELECT (COALESCE(s.precio_servicio, 0) + COALESCE(d.preciadic_diseno, 0)) as total
            FROM servicio s
            LEFT JOIN diseno d ON d.id_diseno = ?
            WHERE s.id_servicio = ?
        ");
        $stmt_total->bind_param("ii", $diseno, $servicio);
        $stmt_total->execute();
        $result_total = $stmt_total->get_result();
        $row_total = $result_total->fetch_assoc();
        $monto_total = $row_total['total'];
        $stmt_total->close();

        $referencia_pago = '';
        $estado_pago = 'pendiente';
        $enviar_factura = false;

        if ($metodo_pago === 'Efectivo') {
            $estado_pago = 'pendiente';
            $referencia_pago = 'Pago presencial al recibir servicio';
        } else {
            $estado_pago = 'pagado';
            $enviar_factura = true;
            
            switch ($metodo_pago) {
                case 'Transferencia':
                    $referencia_pago = "Transferencia bancaria - " . ($_POST['banco_transferencia'] ?? 'No especificado');
                    break;
                case 'Tarjeta Crédito':
                case 'Tarjeta Débito':
                    $num_tarjeta = preg_replace('/\D/', '', $_POST['numero_tarjeta'] ?? '');
                    $referencia_pago = "Tarjeta ****" . substr($num_tarjeta, -4);
                    break;
                case 'Nequi':
                    $referencia_pago = "Nequi " . ($_POST['telefono_nequi'] ?? '');
                    break;
                case 'Llave Bre':
                    $referencia_pago = "Bre " . ($_POST['referencia'] ?? '');
                    break;
            }
        }

        $fecha_pago_db = ($estado_pago === 'pagado') ? date('Y-m-d H:i:s') : null;

        $stmt_pago = $conn->prepare("
            INSERT INTO pago (id_cita_pago, estado_pago, medio_pago, monto_pago, fecha_pago) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt_pago->bind_param("issds", $id_cita, $estado_pago, $metodo_pago, $monto_total, $fecha_pago_db);
        $stmt_pago->execute();
        $stmt_pago->close();

        if ($enviar_factura) {
            $stmt_datos = $conn->prepare("
                SELECT s.nombre_servicio
                FROM servicio s
                WHERE s.id_servicio = ?
            ");
            $stmt_datos->bind_param("i", $servicio);
            $stmt_datos->execute();
            $result_datos = $stmt_datos->get_result();
            
            if ($result_datos && $result_datos->num_rows > 0) {
                $datos = $result_datos->fetch_assoc();
                $stmt_datos->close();
                
                if (!empty($cliente_actual['correo_cliente'])) {
                    $factura_enviada = enviar_factura_correo(
                        $cliente_actual, 
                        $id_cita, 
                        $fecha_hora, 
                        $metodo_pago, 
                        $referencia_pago, 
                        $monto_total, 
                        $datos['nombre_servicio']
                    );
                    
                    if (!$factura_enviada) {
                        error_log("No se pudo enviar la factura para cita #$id_cita");
                    }
                }
            } else {
                if (isset($stmt_datos)) $stmt_datos->close();
            }
        }

        $conn->commit();

        $_SESSION['mensaje'] = "¡Cita agendada con éxito! " . 
            ($estado_pago === 'pendiente' ? "Realizarás el pago al momento del servicio." : "Pago confirmado. Revisa tu correo para la factura.") . " 🎉";
        $_SESSION['exito'] = true;
        header("Location: principal.php");
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Error al agendar cita: " . $e->getMessage());
        $_SESSION['mensaje'] = "Error al procesar la cita. Por favor intenta nuevamente.";
        $_SESSION['exito'] = false;
        header("Location: agendar_cita.php");
        exit;
    }
}

$flash = $_SESSION['mensaje'] ?? '';
$flash_exito = $_SESSION['exito'] ?? null;
unset($_SESSION['mensaje'], $_SESSION['exito']);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Agendar Cita - DivinaCita</title>
    <link rel="icon" href="imagenes/home.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f7f7f7; }
        
        .site-top {
            background: #d472d4;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #000;
        }
        .site-top a { color: #000; text-decoration: none; font-weight: 600; margin-left: 12px; }

        .container {
            max-width: 900px;
            margin: 40px auto;
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .flash {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .flash.success { background: #e8f7ed; color: #155724; border: 1px solid #c7e9d1; }
        .flash.error { background: #fdecea; color: #721c24; border: 1px solid #f5c6c6; }

        h2 { color: #d472d4; margin-bottom: 24px; }
        
        .form-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 10px;
            border-left: 4px solid #d472d4;
        }
        .form-section h3 {
            margin-bottom: 16px;
            color: #333;
            font-size: 18px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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
        .form-group select,
        .form-group input {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: #d472d4;
        }
        
        .info-box {
            background: #e3f2fd;
            padding: 12px;
            border-radius: 6px;
            border-left: 4px solid #2196f3;
            margin-bottom: 16px;
        }
        .info-box strong { color: #1565c0; }

        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 12px;
            margin: 16px 0;
        }
        .payment-method {
            position: relative;
        }
        .payment-method input[type="radio"] {
            position: absolute;
            opacity: 0;
        }
        .payment-method label {
            display: block;
            padding: 15px;
            background: #fff;
            border: 2px solid #ddd;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .payment-method input[type="radio"]:checked + label {
            background: #f3e5f5;
            border-color: #d472d4;
            font-weight: 700;
        }
        .payment-method label:hover {
            border-color: #d472d4;
        }

        .payment-details {
            display: none;
            margin-top: 20px;
            padding: 20px;
            background: #fff;
            border: 2px solid #d472d4;
            border-radius: 8px;
        }
        .payment-details.active {
            display: block;
            animation: fadeIn 0.3s;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .btn-submit {
            background: #d472d4;
            color: #fff;
            padding: 14px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 16px;
            cursor: pointer;
            width: 100%;
            margin-top: 20px;
            transition: background 0.3s;
        }
        .btn-submit:hover {
            background: #b45fb4;
        }

        .icon {
            font-size: 24px;
            margin-bottom: 8px;
        }

        @media (max-width: 768px) {
            .container {
                margin: 20px 10px;
                padding: 20px;
            }
            .payment-methods {
                grid-template-columns: 1fr 1fr;
            }
        }
    </style>
</head>
<body>

<div class="site-top">
    <div><strong>DivinaCita</strong></div>
    <div>
        <span>Sesión: <?= htmlspecialchars($userCorreo) ?></span>
        <a href="principal.php">Inicio</a>
        <a href="logout.php">Cerrar sesión</a>
    </div>
</div>

<div class="container">
    <h2>📅 Agendar Nueva Cita</h2>

    <?php if (!empty($flash)): ?>
        <div class="flash <?= $flash_exito ? 'success' : 'error' ?>">
            <?= htmlspecialchars($flash) ?>
        </div>
    <?php endif; ?>

<form method="post" id="citaForm">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($CSRF) ?>">

        <div class="form-section">
            <h3>📋 Información de la Cita</h3>
            
            <div class="info-box">
                <strong>👤 Cliente:</strong> <?= htmlspecialchars($cliente_actual['nombre_cliente'] . ' ' . $cliente_actual['apellido_cliente']) ?>
                <br>
                <strong>📧 Correo:</strong> <?= htmlspecialchars($cliente_actual['correo_cliente']) ?>
            </div>
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="manicurista">Manicurista *</label>
                    <select id="manicurista" name="manicurista" required>
                        <option value="">-- Selecciona --</option>
                        <?php foreach ($manicuristas as $m): ?>
                            <option value="<?= $m['id_manicurista'] ?>">
                                <?= htmlspecialchars($m['nombre_completo']) ?>
                                <?php if (!empty($m['especialidad_manicurista'])): ?>
                                    - <?= htmlspecialchars($m['especialidad_manicurista']) ?>
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="servicio">Servicio *</label>
                    <select id="servicio" name="servicio" required>
                        <option value="">-- Selecciona --</option>
                        <?php foreach ($servicios as $s): ?>
                            <option value="<?= $s['id_servicio'] ?>" data-precio="<?= $s['precio_servicio'] ?>">
                                <?= htmlspecialchars($s['nombre_servicio']) ?> 
                                - $<?= number_format($s['precio_servicio'], 0) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="diseno">Diseño (opcional)</label>
                    <select id="diseno" name="diseno">
                        <option value="">-- Sin diseño --</option>
                        <?php foreach ($disenos as $d): ?>
                            <option value="<?= $d['id_diseno'] ?>" data-precio="<?= $d['preciadic_diseno'] ?>">
                                <?= htmlspecialchars($d['nombre_diseno']) ?>
                                - +$<?= number_format($d['preciadic_diseno'], 0) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="fecha_hora">Fecha y Hora *</label>
                    <input id="fecha_hora" type="datetime-local" name="fecha_hora" required 
                           min="<?= date('Y-m-d\TH:i') ?>">
                </div>

                <div class="form-group">
                    <label>Total a Pagar:</label>
                    <input type="text" id="total_display" value="$0" readonly style="font-size: 20px; font-weight: 700; color: #d472d4; background: #f9f9f9;">
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3>💳 Método de Pago *</h3>
            <p style="font-size: 13px; color: #666; margin-bottom: 12px;">
                ℹ️ <strong>Efectivo:</strong> Pagas al recibir el servicio<br>
                💳 <strong>Otros métodos:</strong> Pago inmediato para confirmar tu cita
            </p>
            <div class="payment-methods">
                <div class="payment-method">
                    <input type="radio" id="pago_efectivo" name="metodo_pago" value="Efectivo" required>
                    <label for="pago_efectivo">
                        <div class="icon">💵</div>
                        <div>Efectivo</div>
                        <small style="font-size:11px;color:#666;">Presencial</small>
                    </label>
                </div>

                <div class="payment-method">
                    <input type="radio" id="pago_transferencia" name="metodo_pago" value="Transferencia">
                    <label for="pago_transferencia">
                        <div class="icon">🏦</div>
                        <div>Transferencia</div>
                        <small style="font-size:11px;color:#666;">Inmediato</small>
                    </label>
                </div>

                <div class="payment-method">
                    <input type="radio" id="pago_credito" name="metodo_pago" value="Tarjeta Crédito">
                    <label for="pago_credito">
                        <div class="icon">💳</div>
                        <div>T. Crédito</div>
                        <small style="font-size:11px;color:#666;">Inmediato</small>
                    </label>
                </div>

                <div class="payment-method">
                    <input type="radio" id="pago_debito" name="metodo_pago" value="Tarjeta Débito">
                    <label for="pago_debito">
                        <div class="icon">💳</div>
                        <div>T. Débito</div>
                        <small style="font-size:11px;color:#666;">Inmediato</small>
                    </label>
                </div>

                <div class="payment-method">
                    <input type="radio" id="pago_nequi" name="metodo_pago" value="Nequi">
                    <label for="pago_nequi">
                        <div class="icon">📱</div>
                        <div>Nequi</div>
                        <small style="font-size:11px;color:#666;">Inmediato</small>
                    </label>
                </div>

                <div class="payment-method">
                    <input type="radio" id="pago_bre" name="metodo_pago" value="Llave Bre">
                    <label for="pago_bre">
                        <div class="icon">🔑</div>
                        <div>Llave Bre</div>
                        <small style="font-size:11px;color:#666;">Inmediato</small>
                    </label>
                </div>
            </div>

            <div id="detalles_efectivo" class="payment-details">
                <p style="color: #666; text-align: center; font-size: 15px;">
                    <strong>✔ Pago Presencial en Efectivo</strong><br>
                    Realizarás el pago cuando llegues a tu cita.<br>
                    <small style="color: #999;">No es necesario pagar ahora para agendar</small>
                </p>
            </div>

            <div id="detalles_transferencia" class="payment-details">
                <h4 style="margin-bottom: 12px;">🏦 Transferencia Bancaria</h4>
                <div class="form-group">
                    <label for="banco_transferencia">Banco *</label>
                    <input type="text" id="banco_transferencia" name="banco_transferencia" 
                           placeholder="Nombre del banco">
                </div>
                <p style="color: #666; font-size: 13px; margin-top: 10px;">
                    Debes realizar la transferencia para confirmar tu cita.
                </p>
            </div>

            <div id="detalles_tarjeta" class="payment-details">
                <h4 style="margin-bottom: 12px;">💳 Datos de la Tarjeta</h4>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="numero_tarjeta">Número de Tarjeta *</label>
                        <input type="text" id="numero_tarjeta" name="numero_tarjeta" 
                               placeholder="1234 5678 9012 3456" maxlength="19">
                    </div>
                    <div class="form-group">
                        <label for="nombre_tarjeta">Nombre en la Tarjeta *</label>
                        <input type="text" id="nombre_tarjeta" name="nombre_tarjeta" 
                               placeholder="JUAN PEREZ">
                    </div>
                    <div class="form-group">
                        <label for="fecha_exp">Fecha Vencimiento *</label>
                        <input type="text" id="fecha_exp" name="fecha_exp" 
                               placeholder="MM/AA" maxlength="5">
                    </div>
                    <div class="form-group">
                        <label for="cvv">CVV *</label>
                        <input type="text" id="cvv" name="cvv" 
                               placeholder="123" maxlength="4">
                    </div>
                </div>
            </div>

            <div id="detalles_nequi" class="payment-details">
                <h4 style="margin-bottom: 12px;">📱 Pago por Nequi</h4>
                <div class="form-group">
                    <label for="telefono_nequi">Número de Celular Nequi *</label>
                    <input type="tel" id="telefono_nequi" name="telefono_nequi" 
                           placeholder="3001234567" maxlength="10">
                </div>
                <p style="color: #666; font-size: 13px; margin-top: 10px;">
                    📱 Recibirás una notificación en tu Nequi para aprobar el pago.
                </p>
            </div>

            <div id="detalles_bre" class="payment-details">
                <h4 style="margin-bottom: 12px;">🔑 Pago con Llave Bre</h4>
                <div class="form-group">
                    <label for="referencia">Llave registrada *</label>
                    <input type="text" id="referencia" name="referencia" 
                           placeholder="">
                </div>
                <p style="color: #666; font-size: 13px; margin-top: 10px;">
                    🔑 Se enviará una solicitud de pago a tu cuenta registrada en Bre.
                </p>
            </div>
        </div>

        <button type="submit" class="btn-submit">✅ Confirmar y Agendar Cita</button>
    </form>
</div>

<script>
(function() {
    'use strict';
    
    console.log('🚀 Script iniciando...');

    function calcularTotal() {
        console.log('💰 Calculando total...');
        
        const servicioSelect = document.getElementById('servicio');
        const disenoSelect = document.getElementById('diseno');
        const totalDisplay = document.getElementById('total_display');
        
        if (!servicioSelect || !disenoSelect || !totalDisplay) {
            console.error('❌ No se encontraron los elementos necesarios');
            return;
        }
        
        let total = 0;
        
        if (servicioSelect.value) {
            const servicioOption = servicioSelect.options[servicioSelect.selectedIndex];
            const precioServicio = parseFloat(servicioOption.getAttribute('data-precio')) || 0;
            console.log('Precio servicio:', precioServicio);
            total += precioServicio;
        }
        
        if (disenoSelect.value) {
            const disenoOption = disenoSelect.options[disenoSelect.selectedIndex];
            const precioDiseno = parseFloat(disenoOption.getAttribute('data-precio')) || 0;
            console.log('Precio diseño:', precioDiseno);
            total += precioDiseno;
        }
        
        console.log('Total calculado:', total);
        
        totalDisplay.value = '$' + total.toLocaleString('es-CO', { 
            minimumFractionDigits: 0, 
            maximumFractionDigits: 0 
        });
    }

    function mostrarDetallesPago(metodo) {
        console.log('💳 Mostrando detalles para:', metodo);
        
        // Ocultar todos los detalles
        document.querySelectorAll('.payment-details').forEach(div => {
            div.classList.remove('active');
        });
        
        // Remover required de todos los campos
        document.querySelectorAll('.payment-details input').forEach(input => {
            input.removeAttribute('required');
        });
        
        if (metodo === 'Efectivo') {
            document.getElementById('detalles_efectivo').classList.add('active');
            
        } else if (metodo === 'Transferencia') {
            document.getElementById('detalles_transferencia').classList.add('active');
            document.getElementById('banco_transferencia').setAttribute('required', 'required');
            
        } else if (metodo === 'Tarjeta Crédito' || metodo === 'Tarjeta Débito') {
            document.getElementById('detalles_tarjeta').classList.add('active');
            document.getElementById('numero_tarjeta').setAttribute('required', 'required');
            document.getElementById('nombre_tarjeta').setAttribute('required', 'required');
            document.getElementById('fecha_exp').setAttribute('required', 'required');
            document.getElementById('cvv').setAttribute('required', 'required');
            
        } else if (metodo === 'Nequi') {
            document.getElementById('detalles_nequi').classList.add('active');
            document.getElementById('telefono_nequi').setAttribute('required', 'required');
            
        } else if (metodo === 'Llave Bre') {
            document.getElementById('detalles_bre').classList.add('active');
            document.getElementById('referencia').setAttribute('required', 'required');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        console.log('✅ DOM cargado');
        
        const servicioSelect = document.getElementById('servicio');
        const disenoSelect = document.getElementById('diseno');
        
        if (servicioSelect) {
            servicioSelect.addEventListener('change', calcularTotal);
            if (servicioSelect.value) calcularTotal();
        }
        
        if (disenoSelect) {
            disenoSelect.addEventListener('change', calcularTotal);
        }
        
        document.querySelectorAll('input[name="metodo_pago"]').forEach(radio => {
            radio.addEventListener('change', function() {
                mostrarDetallesPago(this.value);
            });
        });

        // Formatear número de tarjeta con espacios cada 4 dígitos
        const numTarjeta = document.getElementById('numero_tarjeta');
        if (numTarjeta) {
            numTarjeta.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\s/g, '');
                let formattedValue = value.match(/.{1,4}/g)?.join(' ') || value;
                e.target.value = formattedValue;
            });
        }

        const fechaExp = document.getElementById('fecha_exp');
        if (fechaExp) {
            fechaExp.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length >= 2) {
                    value = value.substring(0, 2) + '/' + value.substring(2, 4);
                }
                e.target.value = value;
            });
        }

        const cvv = document.getElementById('cvv');
        if (cvv) {
            cvv.addEventListener('input', function(e) {
                e.target.value = e.target.value.replace(/\D/g, '');
            });
        }

        const telNequi = document.getElementById('telefono_nequi');
        if (telNequi) {
            telNequi.addEventListener('input', function(e) {
                e.target.value = e.target.value.replace(/\D/g, '');
            });
        }
        
        console.log('✅ Todos los listeners configurados');
    });

    const form = document.getElementById('citaForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const metodo = document.querySelector('input[name="metodo_pago"]:checked');
            
            if (!metodo) {
                e.preventDefault();
                alert('⚠️ Por favor selecciona un método de pago');
                return false;
            }
            
            const servicio = document.getElementById('servicio').value;
            if (!servicio) {
                e.preventDefault();
                alert('⚠️ Por favor selecciona un servicio');
                return false;
            }
            
            if (metodo.value === 'Tarjeta Crédito' || metodo.value === 'Tarjeta Débito') {
                const numTarjeta = document.getElementById('numero_tarjeta').value.replace(/\s/g, '');
                if (numTarjeta.length < 13 || numTarjeta.length > 19) {
                    e.preventDefault();
                    alert('⚠️ Número de tarjeta inválido (debe tener entre 13 y 19 dígitos)');
                    return false;
                }
                
                const cvv = document.getElementById('cvv').value;
                if (cvv.length < 3 || cvv.length > 4) {
                    e.preventDefault();
                    alert('⚠️ CVV inválido');
                    return false;
                }
            }
            
            if (metodo.value === 'Nequi') {
                const telefono = document.getElementById('telefono_nequi').value;
                if (telefono.length !== 10) {
                    e.preventDefault();
                    alert('⚠️ Número de celular Nequi debe tener 10 dígitos');
                    return false;
                }
            }
            
            console.log('✅ Formulario válido');
            return true;
        });
    }

    console.log('✅ Script completamente cargado');
})();
</script>

</body>
</html>