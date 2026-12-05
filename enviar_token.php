<?php
include("conectar.php");

// Asegurar conexión
$db = $conn ?? $conexion ?? $mysqli ?? $link ?? null;
if (!$db) {
    die("Error: no se encontró la conexión MySQL. Revisa conectar.php.");
}
$db->set_charset('utf8mb4');

$mensaje = "";

// Cargar PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer-master/src/Exception.php';
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $correo = trim($_POST["correo"] ?? "");

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $mensaje = "El correo no es válido.";
    } else {
        // Verificar si existe el usuario
        $sql = "SELECT id_usuario FROM usuarios WHERE correo = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            // Generar token único
            $token = bin2hex(random_bytes(16));
            $expira = date("Y-m-d H:i:s", strtotime("+5 minutes"));

            // Guardar token y fecha de expiración en la tabla usuarios
            $upd = $db->prepare("UPDATE usuarios SET token_recuperacion = ?, token_expira = ? WHERE correo = ?");
            $upd->bind_param("sss", $token, $expira, $correo);
            $upd->execute();
            $upd->close();

            // Enlace de recuperación
            $reset_link = "http://localhost/divinacita/cambiar_clave.php?token=" . urlencode($token);

            // --- Configuración de PHPMailer ---
            $mail = new PHPMailer(true);

            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'soporte.divinacita@gmail.com'; 
                $mail->Password = 'xqef bhzm nucm suoa';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                // Remitente y destinatario
                $mail->setFrom('soporte.divinacita@gmail.com', 'DivinaCita');
                $mail->addAddress($correo);

                // Contenido
                $mail->isHTML(true);
                $mail->Subject = "Recuperar contraseña - DivinaCita";
                $mail->Body = "
                    <p>Hola,</p>
                    <p>Para restablecer tu contraseña da clic en el siguiente enlace:</p>
                    <p><a href='$reset_link'>$reset_link</a></p>
                    <p>Este enlace expira en 5 minutos.</p>
                ";
                $mail->AltBody = "Hola, para restablecer tu contraseña entra a este enlace: $reset_link (expira en 5 minutos).";

                $mail->send();
                $mensaje = "Se envió un enlace de recuperación a tu correo.";
            } catch (Exception $e) {
                $mensaje = "Error al enviar el correo: " . $mail->ErrorInfo;
            }
        } else {
            $mensaje = "El correo no está registrado.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Olvidé mi contraseña</title>
<link rel="icon" href="imagenes/recu.ico" type="image/x-icon">
<style>
body {
    font-family: Arial, sans-serif;
    background-image: url('imagenes/salon.jpg');
    background-size: cover;
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100vh;
}
.container {
    background: rgba(255,255,255,0.95);
    padding: 20px;
    border-radius: 10px;
    text-align: center;
    width: 350px;
}
</style>
</head>
<body>
<div class="container">
    <h2>Recuperar contraseña</h2>
    <form method="post" style="display:flex; flex-direction:column; align-items:center; justify-content:center;">
        <input type="email" name="correo" placeholder="Ingresa tu correo" 
            required 
            style="width:90%; max-width:300px; padding:10px; margin:10px 0; text-align:center;">
        <button type="submit" 
                style="width:90%; max-width:300px; padding:10px; background:#d472d4; color:#fff; border:none; border-radius:6px;">
            Enviar enlace
        </button>
    </form>

    <?php if ($mensaje): ?>
        <p style="margin-top:10px;"><?= htmlspecialchars($mensaje) ?></p>
    <?php endif; ?>
    <br>
    <a href="login.php">← Volver</a>
</div>
</body>
</html>