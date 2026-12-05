<?php
include("conectar.php");

$db = $conn ?? $conexion ?? $mysqli ?? $link ?? null;
if (!$db) die("Error de conexión.");
$db->set_charset('utf8mb4');

$correo = $_GET['email'] ?? "";
$token  = $_GET['token'] ?? "";
$valido = false;

if ($correo && $token) {
    $sql = "SELECT * FROM recuperar WHERE correo=? AND token=? AND expira > NOW()";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("ss", $correo, $token);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $valido = true;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Verificar token</title>
<link rel="icon" href="imagenes/icon.ico">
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
<?php if ($valido): ?>
    <h2>Restablecer contraseña</h2>
    <form method="post" action="cambiar_clave.php">
        <input type="hidden" name="correo" value="<?= htmlspecialchars($correo) ?>">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <input type="password" name="nueva_clave" placeholder="Nueva contraseña" required style="width:100%;padding:10px;margin:10px 0;">
        <input type="password" name="confirmar_clave" placeholder="Confirmar contraseña" required style="width:100%;padding:10px;margin:10px 0;">
        <button type="submit" style="width:100%;padding:10px;background:#d472d4;color:#fff;border:none;border-radius:6px;">Cambiar contraseña</button>
    </form>
<?php else: ?>
    <h2>Enlace inválido o expirado</h2>
    <a href="enviar_token.php">Solicitar nuevo enlace</a>
<?php endif; ?>
</div>
</body>
</html>
