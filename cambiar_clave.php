<?php
include("conectar.php");
session_start();

if (!isset($_GET['token'])) {
    die("Token inválido");
}

$token = $_GET['token'];

// Buscar el usuario con ese token y validar que no esté vencido
$stmt = $conn->prepare("SELECT correo, token_expira FROM usuarios WHERE token_recuperacion = ?");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Token inválido");
}

$user = $result->fetch_assoc();
$userCorreo = $user['correo'];
$expira = $user['token_expira'];

// Verificar si ya expiró
if (strtotime($expira) < time()) {
    die("El enlace de recuperación ya expiró, solicita uno nuevo.");
}

$error = "";

// Si envían el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clave1 = $_POST['clave1'];
    $clave2 = $_POST['clave2'];

    // Validar que ambas coincidan
    if ($clave1 !== $clave2) {
        $error = "Las contraseñas no coinciden";
    } elseif (!preg_match('/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d).{8,}$/', $clave1)) {
        $error = "La contraseña debe tener al menos 8 caracteres, una mayúscula, una minúscula y un número.";
    } else {
        // Encriptar la nueva clave
        $hash = password_hash($clave1, PASSWORD_DEFAULT);

        // Guardar en la BD y limpiar el token
        $update = $conn->prepare("UPDATE usuarios SET clave = ?, token_recuperacion = NULL, token_expira = NULL WHERE correo = ?");
        $update->bind_param("ss", $hash, $userCorreo);
        $update->execute();

        echo "<script>alert('Contraseña cambiada con éxito'); window.location='login.php';</script>";
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <link rel="icon" href="imagenes/contra.ico" type="image/x-icon">
  <title>Cambiar contraseña</title>

  <style>
    body {
      font-family: Arial, sans-serif;
      background: url('imagenes/salon.jpg') no-repeat center center fixed;
      background-size: cover;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }
    .form-box {
      background: rgba(255,255,255,0.9);
      padding: 20px;
      border-radius: 10px;
      text-align: center;
      width: 300px;
    }
    input {
      width: 90%;
      padding: 10px;
      margin: 10px 0;
    }
    button {
      padding: 10px 20px;
      background: #d472d4;
      color: white;
      border: none;
      border-radius: 5px;
      cursor: pointer;
    }
    button:hover {
      background: #c060c0;
    }
    .error {
      color: red;
      font-size: 14px;
    }
  </style>
</head>
<body>
  <div class="form-box">
    <h2>Cambiar contraseña</h2>
    <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
    <form method="POST">
      <input type="password" name="clave1" placeholder="Nueva contraseña" required>
      <input type="password" name="clave2" placeholder="Confirmar contraseña" required>
      <button type="submit">Guardar</button>
    </form>
    <br>
    <a href="login.php" style="color:black; text-decoration:underline;">← Ir al login</a>
  </div>
</body>
</html>