<?php
// admin_usuarios.php
session_start();
include("conectar.php");

// conexión flexible
$db = $conn ?? $conexion ?? $mysqli ?? $link ?? null;
if (!$db) {
    die("Error: no se encontró la conexión MySQL. Revisa conectar.php.");
}
$db->set_charset('utf8mb4');

// solo admins - VERIFICACIÓN MEJORADA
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
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(20));
$CSRF = $_SESSION['csrf_token'];

// Flash
$flash = $_SESSION['mensaje'] ?? '';
$flash_exito = $_SESSION['exito'] ?? null;
unset($_SESSION['mensaje'], $_SESSION['exito']);

// manejar POST (promover/demover)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $_SESSION['mensaje'] = "Token inválido.";
        $_SESSION['exito'] = false;
        header("Location: admin_usuarios.php");
        exit;
    }

    $action = $_POST['action'] ?? '';
    $user_id = intval($_POST['user_id'] ?? 0);

    if ($user_id <= 0) {
        $_SESSION['mensaje'] = "Usuario inválido.";
        $_SESSION['exito'] = false;
        header("Location: admin_usuarios.php");
        exit;
    }

    try {
        if ($action === 'promote') {
            $upd = $db->prepare("UPDATE usuarios SET es_admin = 1 WHERE id_usuario = ?");
            $upd->bind_param("i", $user_id);
            $upd->execute();
            $upd->close();
            $_SESSION['mensaje'] = "Manicurista promovida a administrador.";
            $_SESSION['exito'] = true;
        } elseif ($action === 'demote') {
            $upd = $db->prepare("UPDATE usuarios SET es_admin = 0 WHERE id_usuario = ?");
            $upd->bind_param("i", $user_id);
            $upd->execute();
            $upd->close();
            $_SESSION['mensaje'] = "Manicurista removida de administradores.";
            $_SESSION['exito'] = true;
        }
    } catch (Exception $e) {
        error_log("Error cambiar rol: " . $e->getMessage());
        $_SESSION['mensaje'] = "Error al cambiar rol.";
        $_SESSION['exito'] = false;
    }
    header("Location: admin_usuarios.php");
    exit;
}

// obtener lista de usuarios - MANICURISTAS Y ADMINISTRADORES
$usuarios = [];
if ($res = $db->query("SELECT id_usuario, correo, rol, es_admin FROM usuarios WHERE rol IN ('manicurista', 'administrador') ORDER BY rol DESC, correo")) {
    while ($r = $res->fetch_assoc()) {
        // Si el rol es 'administrador', forzar es_admin a 1 para consistencia
        if ($r['rol'] === 'administrador' && intval($r['es_admin']) !== 1) {
            $r['es_admin'] = 1;
        }
        $usuarios[] = $r;
    }
    $res->free();
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Admin - Manicuristas</title>
<link rel="icon" href="imagenes/home.ico" type="image/x-icon">
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
/* mantén estilo similar a admin_citas */
body{font-family:Arial, sans-serif;margin:0;background:#f7f7f7}
.header-top{background:#d472d4;padding:6px 20px;display:flex;justify-content:flex-end;align-items:center}
.header-top a{color:#000;text-decoration:none;font-weight:600;margin-left:12px}
.container{max-width:1100px;margin:24px auto;padding:0 16px}
.card{background:#fff;padding:18px;border-radius:10px;box-shadow:0 6px 18px rgba(0,0,0,0.06)}
.table{width:100%;border-collapse:collapse;margin-top:12px}
.table th,.table td{padding:10px;border-bottom:1px solid #eee;text-align:left}
.table th{background:#fafafa;font-weight:700}
.btn{padding:8px 10px;border-radius:8px;color:#fff;text-decoration:none;border:none;font-weight:700;cursor:pointer}
.btn.promote{background:#10b981} /* verde */
.btn.demote{background:#f97316}  /* naranja */
.flash{padding:10px;border-radius:6px;margin-bottom:12px}
.flash.success{background:#e8f7ed;color:#155724;border:1px solid #c7e9d1}
.flash.error{background:#fdecea;color:#721c24;border:1px solid #f5c6c6}
</style>
</head>
<body>
<div class="header-top">
  <a href="principal.php">Volver a principal</a>
  <a href="admin_citas.php">Citas (Admin)</a>
  <a href="logout.php">Cerrar sesión</a>
</div>

<div class="container">
  <div class="card">
    <h2>Gestión de manicuristas y administradores</h2>
    <p style="color:#666;margin-bottom:16px">Aquí puedes promover manicuristas a administradores o remover permisos de administrador.</p>
    <?php if (!empty($flash)): ?>
      <div class="flash <?php echo $flash_exito ? 'success' : 'error'; ?>">
        <?php echo htmlspecialchars($flash); ?>
      </div>
    <?php endif; ?>

    <table class="table">
      <thead>
        <tr><th>ID</th><th>Correo</th><th>Rol</th><th>Es admin</th><th>Acción</th></tr>
      </thead>
      <tbody>
      <?php if (empty($usuarios)): ?>
        <tr><td colspan="5">No hay manicuristas ni administradores registrados</td></tr>
      <?php else: foreach ($usuarios as $u): ?>
        <tr>
          <td><?= (int)$u['id_usuario'] ?></td>
          <td><?= htmlspecialchars($u['correo']) ?></td>
          <td><?= htmlspecialchars(ucfirst($u['rol'])) ?></td>
          <td><?= (intval($u['es_admin']) === 1) ? 'Sí' : 'No' ?></td>
          <td>
            <?php if (intval($u['es_admin']) === 1): ?>
              <form method="post" style="display:inline-block" onsubmit="return confirm('Quitar rol de admin a <?= htmlspecialchars($u['correo']) ?>?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($CSRF) ?>">
                <input type="hidden" name="action" value="demote">
                <input type="hidden" name="user_id" value="<?= (int)$u['id_usuario'] ?>">
                <button class="btn demote" type="submit">Quitar admin</button>
              </form>
            <?php else: ?>
              <form method="post" style="display:inline-block" onsubmit="return confirm('Promover a admin a <?= htmlspecialchars($u['correo']) ?>?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($CSRF) ?>">
                <input type="hidden" name="action" value="promote">
                <input type="hidden" name="user_id" value="<?= (int)$u['id_usuario'] ?>">
                <button class="btn promote" type="submit">Promover a admin</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>