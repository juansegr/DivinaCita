<?php
session_start();        // Iniciamos sesión para poder destruirla
session_unset();        // Eliminamos todas las variables de sesión
session_destroy();      // Destruimos la sesión

// Redirigir al principal.php
header("Location: principal.php");
exit();
?>
