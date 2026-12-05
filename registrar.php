<?php
include("conectar.php");
ini_set('display_errors', 1);
error_reporting(E_ALL);

$db = $conn ?? $conexion ?? $mysqli ?? $link ?? null;
if (!$db) {
    die("Error: no se encontró la conexión MySQL. Revisa conectar.php.");
}
if ($db->connect_error) {
    die("Error de conexión MySQL: " . $db->connect_error);
}
$db->set_charset('utf8mb4');

function log_err($txt) {
    file_put_contents(__DIR__ . '/registro_error.log', date('Y-m-d H:i:s') . " - " . $txt . PHP_EOL, FILE_APPEND);
}

$mensaje = "";
$color = "#b00020";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $correo = trim($_POST["correo"] ?? "");
    $clave = $_POST["clave"] ?? "";
    $confirmar_clave = $_POST["confirmar_clave"] ?? "";
    $celular = trim($_POST["celular"] ?? "");
    $rol = $_POST["rol"] ?? "";
    $nombre = trim($_POST["nombre"] ?? "");
    $apellido = trim($_POST["apellido"] ?? "");
    $especialidad = trim($_POST["especialidad"] ?? "");
    $rol_key = $_POST["rol_key"] ?? "";

    function cumple_pw($pw) {
        $ok_len = mb_strlen($pw) >= 8;
        $ok_upper = preg_match('/[A-ZÑÁÉÍÓÚ]/u', $pw);
        $ok_lower = preg_match('/[a-zñáéíóú]/u', $pw);
        $ok_num = preg_match('/[0-9]/', $pw);
        $ok_special = preg_match('/[\W_]/u', $pw); // caracter especial
        return $ok_len && $ok_upper && $ok_num && $ok_special;
    }

    if ($clave !== $confirmar_clave) {
        $mensaje = "Las contraseñas no coinciden.";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $mensaje = "El correo no es válido.";
    } elseif (!cumple_pw($clave)) {
        $mensaje = "La contraseña no cumple los requisitos: mínimo 8 caracteres, al menos una mayúscula, una minúscula, al menos un número y un caracter especial.";
    } elseif ($rol === "") {
        $mensaje = "Debes seleccionar un rol.";
    } else {
        // si rol es restringido, pedimos clave maestra
        if (($rol === "manicurista" || $rol === "administrador")) {
            $sql_key = "SELECT clave FROM role_keys WHERE rol = ?";
            $stmtKey = $db->prepare($sql_key);
            $stmtKey->bind_param("s", $rol);
            $stmtKey->execute();
            $stmtKey->bind_result($clave_correcta);
            if ($stmtKey->fetch()) {
                if ($rol_key !== $clave_correcta) {
                    $mensaje = "Clave de acceso incorrecta para el rol seleccionado.";
                }
            }
            $stmtKey->close();
        }
    }

    if ($mensaje === "") {
        $sql_check = "SELECT id_usuario FROM usuarios WHERE correo = ?";
        $stmt = $db->prepare($sql_check);
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $mensaje = "El correo ya está registrado.";
            $stmt->close();
        } else {
            $stmt->close();
            $clave_segura = password_hash($clave, PASSWORD_DEFAULT);
            $ins = $db->prepare("INSERT INTO usuarios (correo, clave, celular, rol, intentos_fallidos, bloqueado_hasta) VALUES (?, ?, ?, ?, 0, NULL)");
            $ins->bind_param("ssss", $correo, $clave_segura, $celular, $rol);
            if ($ins->execute()) {
                $id_usuario = $ins->insert_id;
                $ins->close();

                if ($rol === "cliente") {
                    $sqlCliente = "INSERT INTO cliente (nombre_cliente, apellido_cliente, tel_cliente, correo_cliente) VALUES (?, ?, ?, ?)";
                    $stmt2 = $db->prepare($sqlCliente);
                    $stmt2->bind_param("ssss", $nombre, $apellido, $celular, $correo);
                    $stmt2->execute();
                    $stmt2->close();
                } elseif ($rol === "manicurista") {
                    $sqlMani = "INSERT INTO manicurista (nombre_manicurista, apellido_manicurista, tel_manicurista, especialidad_manicurista) VALUES (?, ?, ?, ?)";
                    $stmt3 = $db->prepare($sqlMani);
                    $stmt3->bind_param("ssss", $nombre, $apellido, $celular, $especialidad);
                    $stmt3->execute();
                    $stmt3->close();
                }

                $mensaje = "Registro exitoso como $rol. Ya puedes iniciar sesión.";
                $color = "#2e7d32";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro - DivinaCita</title>
    <link rel="icon" href="imagenes/icon.ico" type="image/x-icon">
    <style>
        body {
            margin: 0; 
            padding: 0;
            padding-top: 20px;
            background-image: url('imagenes/salon.jpg');
            background-size: cover;
            font-family: Arial, sans-serif;
            height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
        }
        .register-container {
            background-color: rgba(255, 255, 255, 0.95);
            padding: 24px 28px;
            border-radius: 10px;
            text-align: center;
            width: 350px;
            box-shadow: 0 0 10px rgba(0,0,0,0.3);
        }
        .register-container input, .register-container select, .register-container button {
            width: 100%; padding: 10px; margin: 8px 0;
            border-radius: 5px; border: 1px solid #ccc;
            box-sizing: border-box; font-size: 14px;
        }
        .register-container button {
            background-color: #d472d4; color: white; font-weight: bold;
            border: none; cursor: pointer;
            
        }
        .register-container button:hover { background-color: #b45fb4; }
        .mensaje { margin-top: 12px; font-weight: bold; }
        .pw-checker { border: 1px solid #e0e0e0; padding: 10px 12px; background: #fafafa; border-radius: 8px; margin: 8px 0 14px 0; font-size: 13px; }
        .pw-meter-outer { width: 100%; height: 7px; background: #eee; border-radius: 6px; overflow: hidden; margin: 6px 0; }
        .pw-meter-inner { height: 100%; width: 0%; background: #d32f2f; transition: width .20s ease, background-color .20s ease; }
        #pw-status { margin: 6px 0; font-weight: 700; text-align: center; font-size: 13px; }
        .pw-reqs { list-style: none; padding: 0; margin: 6px 0 0 0; }
        .pw-reqs li { padding: 4px 6px; border-radius: 4px; margin: 4px 0; font-size: 13px; text-align:center; }
        .pw-reqs li.no { color: #b00020; }
        .pw-reqs li.yes { color: #2e7d32; }
        .mensaje.error { background: #fdecea; color: #b00020; border: 1px solid #f5c6c6; }
        .mensaje.success { background: #e8f7ed; color: #2e7d32; border: 1px solid #c7e9d1; }
    </style>
</head>
<body>
<div class="register-container">
    <h2>Registro de Usuario</h2>
    <form method="POST" action="">
        <input id="nombre" name="nombre" placeholder="Nombre" required value="<?= htmlspecialchars($nombre ?? '') ?>">
        <input id="apellido" name="apellido" placeholder="Apellido" required value="<?= htmlspecialchars($apellido ?? '') ?>">

        <div class="pw-checker">
            <strong>Prueba tu contraseña:</strong>
            <div class="pw-meter-outer"><div id="pw-meter" class="pw-meter-inner"></div></div>
            <div id="pw-status">Muy débil</div>
            <ul class="pw-reqs">
                <li id="req-length" class="no">✖ Mínimo 8 caracteres</li>
                <li id="req-upper" class="no">✖ Al menos 1 letra mayúscula</li>
                <li id="req-lower" class="no">✖ Al menos 1 letra minúscula</li>
                <li id="req-number" class="no">✖ Al menos 1 número</li>
                <li id="req-special" class="no">✖ Al menos 1 caracter especial</li>
            </ul>
        </div>

        <input id="correo" name="correo" placeholder="Correo electrónico" required value="<?= htmlspecialchars($correo ?? '') ?>">
        <input id="clave" type="password" name="clave" placeholder="Contraseña" required>
        <input id="confirmar_clave" type="password" name="confirmar_clave" placeholder="Confirmar contraseña" required>
        <div id="match-msg" style="font-size:13px; font-weight:bold; margin-bottom:10px;"></div>

        <input id="celular" type="tel" name="celular" placeholder="Número celular" required value="<?= htmlspecialchars($celular ?? '') ?>">

        <select name="rol" id="rol" required onchange="toggleExtras()">
            <option value="">-- Selecciona tu rol --</option>
            <option value="cliente" <?= (isset($rol) && $rol==="cliente") ? "selected" : "" ?>>Cliente</option>
            <option value="manicurista" <?= (isset($rol) && $rol==="manicurista") ? "selected" : "" ?>>Manicurista</option>
            <option value="administrador" <?= (isset($rol) && $rol==="administrador") ? "selected" : "" ?>>Administrador</option>
        </select>

        <div id="esp-box" style="display:<?= (isset($rol) && $rol==="manicurista") ? "block" : "none" ?>;">
            <input id="especialidad" name="especialidad" placeholder="Especialidad (solo manicurista)" value="<?= htmlspecialchars($especialidad ?? '') ?>">
        </div>

        <div id="rolkey-box" style="display:<?= ($rol==="manicurista"||$rol==="administrador") ? "block" : "none" ?>;">
            <input id="rol_key" type="password" name="rol_key" placeholder="Clave de acceso para rol especial">
        </div>

        <button type="submit">Registrar</button>
    </form>

    <?php if ($mensaje): ?>
        <div class="mensaje <?= $color==='#2e7d32'?'success':'error' ?>"><?= $mensaje ?></div>
    <?php endif; ?>
    <br>
    <a href="index.php">⬅ Volver al inicio</a>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const inputPw = document.getElementById("clave");
    const confirmPw = document.getElementById("confirmar_clave");
    const matchMsg = document.getElementById("match-msg");

    const meter = document.getElementById("pw-meter");
    const status = document.getElementById("pw-status");
    const reqLength = document.getElementById("req-length");
    const reqUpper  = document.getElementById("req-upper");
    const reqLower  = document.getElementById("req-lower");
    const reqNumber = document.getElementById("req-number");
    const reqSpecial= document.getElementById("req-special");

    function checkStrength() {
        const val = inputPw.value;
        let strength = 0;
        if (val.length >= 8) { reqLength.className="yes"; reqLength.textContent="✔ Mínimo 8 caracteres"; strength++; } 
        else { reqLength.className="no"; reqLength.textContent="✖ Mínimo 8 caracteres"; }
        if (/[A-ZÑÁÉÍÓÚ]/.test(val)) { reqUpper.className="yes"; reqUpper.textContent="✔ Al menos 1 letra mayúscula"; strength++; }
        else { reqUpper.className="no"; reqUpper.textContent="✖ Al menos 1 letra mayúscula"; }
        if (/[a-zñáéíóú]/.test(val)) { reqLower.className="yes"; reqLower.textContent="✔ Al menos 1 letra minúscula"; strength++; }
        else { reqLower.className="no"; reqLower.textContent="✖ Al menos 1 letra minúscula"; }

        if (/[0-9]/.test(val)) { reqNumber.className="yes"; reqNumber.textContent="✔ Al menos 1 número"; strength++; }
        else { reqNumber.className="no"; reqNumber.textContent="✖ Al menos 1 número"; }
        if (/[\W_]/.test(val)) { reqSpecial.className="yes"; reqSpecial.textContent="✔ Al menos 1 caracter especial"; strength++; }
        else { reqSpecial.className="no"; reqSpecial.textContent="✖ Al menos 1 caracter especial"; }

        meter.style.width = (strength * 25) + "%";
        status.textContent = ["Muy débil","Débil","Aceptable","Fuerte","Muy fuerte"][strength];
        meter.style.backgroundColor = ["#d32f2f","#f57c00","#fbc02d","#388e3c","#2e7d32"][strength];
    }

    function checkMatch() {
        if (confirmPw.value.length>0) {
            if (inputPw.value === confirmPw.value) {
                matchMsg.style.color="#2e7d32"; matchMsg.textContent="✔ Las contraseñas coinciden";
            } else {
                matchMsg.style.color="#b00020"; matchMsg.textContent="✖ Las contraseñas no coinciden";
            }
        } else {
            matchMsg.textContent="";
        }
    }

    inputPw.addEventListener("input", () => { checkStrength(); checkMatch(); });
    confirmPw.addEventListener("input", checkMatch);

    toggleExtras();
});

function toggleExtras() {
    const rol = document.getElementById("rol").value;
    document.getElementById("esp-box").style.display = (rol==="manicurista") ? "block":"none";
    document.getElementById("rolkey-box").style.display = (rol==="manicurista"||rol==="administrador") ? "block":"none";
}
</script>
</body>
</html>