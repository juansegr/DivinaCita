<!DOCTYPE html>
<html>
<head>
  <title>Registrar Comentario</title>
</head>
<body>
  <h2>Registrar comentario</h2>
  <form action="guardar_comentario.php" method="POST">
    <label>ID Cliente:</label>
    <input type="number" name="id_cliente_comentario" required><br>

    <label>ID Cita:</label>
    <input type="number" name="id_cita_comentario" required><br>

    <label>Comentario:</label>
    <input type="text" name="comentario_texto" required><br>

    <label>Calificación:</label>
    <input type="number" name="calificacion" min="1" max="5" required><br>

    <button type="submit">Guardar</button>
  </form>
</body>
</html>
