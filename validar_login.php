<?php
// validar_login.php - Procesa el inicio de sesión
session_start();
include("conectar.php");

// Conexión flexible
$db = $conn ?? $conexion ?? $mysqli ?? $link ?? null;
if (!$db) {
    $_SESSION['mensaje'] = "Error interno: no se pudo conectar a la base de datos.";
    $_SESSION['exito'] = false;
    header("Location: login.php");
    exit;
}

$correo = trim($_POST['correo'] ?? '');
$clave  = trim($_POST['clave'] ?? '');

if ($correo === '' || $clave === '') {
    unset($_SESSION['usuario']);
    $_SESSION['mensaje'] = "Rellena correo y contraseña.";
    $_SESSION['exito'] = false;
    header("Location: login.php");
    exit;
}

// Traer también la columna es_admin y rol
$sql = "SELECT id_usuario, correo, clave, rol, intentos_fallidos, bloqueado_hasta, es_admin FROM usuarios WHERE correo = ?";
if (!$stmt = $db->prepare($sql)) {
    error_log("Prepare error en login: " . $db->error);
    unset($_SESSION['usuario']);
    $_SESSION['mensaje'] = "Error interno. Intenta más tarde.";
    $_SESSION['exito'] = false;
    header("Location: login.php");
    exit;
}

$stmt->bind_param("s", $correo);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();

    // Comprobar bloqueo
    $bloqueado_hasta = $row['bloqueado_hasta'];
    if (!empty($bloqueado_hasta) && strtotime($bloqueado_hasta) > time()) {
        unset($_SESSION['usuario']);
        $_SESSION['mensaje'] = "Usuario bloqueado hasta: " . $bloqueado_hasta;
        $_SESSION['exito'] = false;
        $stmt->close();
        header("Location: login.php");
        exit;
    }

    if (password_verify($clave, $row['clave'])) {
        // Login exitoso
        session_regenerate_id(true);

        // Guardar role según columna es_admin
        $esAdmin = (!empty($row['es_admin']) && intval($row['es_admin']) === 1) ? true : false;
        
        $_SESSION['usuario'] = [
            'id' => $row['id_usuario'],
            'correo' => $row['correo'],
            'rol' => $row['rol'],
            'role' => $esAdmin ? 'admin' : 'user',
            'is_admin' => $esAdmin,
            'es_admin' => $esAdmin
        ];

        // Reset intentos y desbloqueo
        $upd = $db->prepare("UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id_usuario = ?");
        if ($upd) {
            $upd->bind_param("i", $row['id_usuario']);
            $upd->execute();
            $upd->close();
        }

        $_SESSION['mensaje'] = "¡Inicio de sesión exitoso!";
        $_SESSION['exito'] = true;
        $stmt->close();

        header("Location: principal.php");
        exit;
    } else {
        // Contraseña incorrecta: incrementar intentos
        $intentos = (int)$row['intentos_fallidos'] + 1;
        $upd = $db->prepare("UPDATE usuarios SET intentos_fallidos = ? WHERE id_usuario = ?");
        if ($upd) {
            $upd->bind_param("ii", $intentos, $row['id_usuario']);
            $upd->execute();
            $upd->close();
        }

        if ($intentos >= 3) {
            $bloqueo = date("Y-m-d H:i:s", strtotime("+30 seconds"));
            $upd2 = $db->prepare("UPDATE usuarios SET bloqueado_hasta = ?, intentos_fallidos = 0 WHERE id_usuario = ?");
            if ($upd2) {
                $upd2->bind_param("si", $bloqueo, $row['id_usuario']);
                $upd2->execute();
                $upd2->close();
            }
            unset($_SESSION['usuario']);
            $_SESSION['mensaje'] = "Has superado los intentos. Usuario bloqueado hasta: $bloqueo";
            $_SESSION['exito'] = false;
            $stmt->close();
            header("Location: login.php");
            exit;
        } else {
            unset($_SESSION['usuario']);
            $_SESSION['mensaje'] = "Correo o clave incorrecta. Intento $intentos de 3.";
            $_SESSION['exito'] = false;
            $stmt->close();
            header("Location: login.php");
            exit;
        }
    }
} else {
    unset($_SESSION['usuario']);
    $_SESSION['mensaje'] = "Correo incorrecto.";
    $_SESSION['exito'] = false;
    if ($stmt) $stmt->close();
    header("Location: login.php");
    exit;
}