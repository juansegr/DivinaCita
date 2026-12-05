<?php
// login.php - Página de inicio de sesión
session_start();

// Tomar mensaje de sesión (si existe)
$mensaje = $_SESSION['mensaje'] ?? '';
$exito = $_SESSION['exito'] ?? null;

// Limpiar sesión para que el mensaje no vuelva a aparecer en recargas
unset($_SESSION['mensaje'], $_SESSION['exito']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>DivinaCita - Iniciar sesión</title>
    <link rel="icon" href="imagenes/icon.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            background-image: url('imagenes/salon.jpg');
            background-size: cover;
            background-position: center;
            font-family: Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-container {
            background-color: rgba(255, 255, 255, 0.97);
            padding: 35px 40px;
            border-radius: 12px;
            text-align: center;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.2);
        }
        .login-container h2 { 
            margin-bottom: 24px; 
            color: #333;
            font-size: 24px;
        }
        .login-container input {
            width: 100%;
            padding: 12px 15px;
            margin: 10px 0;
            border-radius: 8px;
            border: 1px solid #ddd;
            font-size: 15px;
            transition: border-color 0.3s;
        }
        .login-container input:focus {
            outline: none;
            border-color: #d472d4;
        }
        .login-container button {
            width: 100%;
            padding: 12px;
            margin: 15px 0 10px 0;
            border-radius: 8px;
            background-color: #d472d4;
            color: white;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            border: none;
            transition: background-color 0.3s;
        }
        .login-container button:hover {
            background-color: #b45fb4;
        }
        .btn-registrar {
            display: inline-block;
            margin: 12px auto 0;
            padding: 10px 20px;
            background-color: #28a745;
            color: white;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            transition: background-color 0.3s;
        }
        .btn-registrar:hover {
            background-color: #218838;
        }
        .links {
            margin-top: 15px;
            font-size: 14px;
        }
        .links a {
            color: #d472d4;
            text-decoration: none;
            font-weight: 600;
        }
        .links a:hover {
            text-decoration: underline;
        }
        .flash-inline {
            margin-bottom: 15px;
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
        }
        .flash-success { background:#e8f7ed; color:#155724; border:1px solid #c7e9d1; }
        .flash-error   { background:#fdecea; color:#721c24; border:1px solid #f5c6c6; }
        
        @media (max-width: 480px) {
            .login-container {
                padding: 25px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container" role="main">
        <h2>Inicio de sesión</h2>

        <!-- Mensaje en la misma página (inline) -->
        <?php if (!empty($mensaje)): ?>
            <div class="flash-inline <?php echo $exito ? 'flash-success' : 'flash-error'; ?>">
                <?php echo htmlspecialchars($mensaje, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="validar_login.php" autocomplete="off">
            <input type="text" name="correo" placeholder="Correo electrónico" required>
            <input type="password" name="clave" placeholder="Contraseña" required>
            <button type="submit">Ingresar</button>
        </form>

        <a href="enviar_token.php" style="display:block;margin-top:8px;color:#111;text-decoration:underline;">¿Olvidaste tu contraseña?</a>
        <a href="registrar.php" class="btn-registrar">Crea cuenta nueva</a>
        <br>
        <a href="principal.php" style="display:block;margin-top:8px;color:#666;text-decoration:none;">← Volver al inicio</a>
    </div>
</body>
</html>