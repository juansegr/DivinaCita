<?php
include("conectar.php");

$id_cliente = $_POST['id_cliente_comentario'];
$id_cita = $_POST['id_cita_comentario'];
$comentario = $_POST['comentario_texto'];
$calificacion = $_POST['calificacion'];
$fecha = date('Y-m-d');

$sql = "INSERT INTO comentario (id_cliente_comentario, id_cita_comentario, comentario_texto, calificacion, fecha_comentario)
        VALUES ('$id_cliente', '$id_cita', '$comentario', '$calificacion', '$fecha')";

if (mysqli_query($conexion, $sql)) {
    echo "✅ Comentario guardado correctamente.";
} else {
    echo "❌ Error al guardar: " . mysqli_error($conexion);
}

mysqli_close($conexion);
?>
