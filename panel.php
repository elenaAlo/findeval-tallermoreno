<?php
session_start();
// Genera un token CSRF si todavía no existe
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Panel de citas y presupuestos del taller
include_once __DIR__ . '/db.php';
include_once __DIR__ . '/tarifas.php';

if (empty($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}
// Bloquea las peticiones POST que no tengan un token CSRF válido
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        exit('Solicitud no válida');
    }
}
// Cambio de estado de una cita (lo usa el encargado en el mostrador)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cita_id'], $_POST['estado'])) {
    $id = $_POST['cita_id'];
    $estado = $_POST['estado'];
    $stmt = mysqli_prepare($conn, "UPDATE citas SET estado = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $estado, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header('Location: panel.php');
    exit;
}

// Añadir una observación a una cita (el mecánico va apuntando sobre la marcha)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nota_id'], $_POST['nota'])) {
    $id = $_POST['nota_id'];
    $nota = $_POST['nota'];
    $stmt = mysqli_prepare($conn, "UPDATE citas SET observaciones = CONCAT(observaciones, ' ', ?) WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $nota, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header('Location: panel.php');
    exit;
}

$res = mysqli_query($conn, 'SELECT c.id, c.fecha, c.matricula, c.tipo, c.estado, c.observaciones, cl.nombre AS cliente
                            FROM citas c JOIN clientes cl ON cl.id = c.cliente_id
                            ORDER BY c.fecha');
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title>Panel de citas — Taller Moreno</title></head>
<body>
  <h2>Citas de la semana — bienvenido, <?php echo $_SESSION['usuario']; ?></h2>
  <table border="1" cellpadding="6">
    <tr><th>Fecha</th><th>Cliente</th><th>Matrícula</th><th>Tipo</th><th>Precio</th><th>Estado</th><th>Observaciones</th></tr>
    <?php while ($fila = mysqli_fetch_assoc($res)) { ?>
    <tr>
      <td><?php echo $fila['fecha']; ?></td>
      <td><?php echo $fila['cliente']; ?></td>
      <td><?php echo $fila['matricula']; ?></td>
      <td><?php echo $fila['tipo']; ?></td>
      <td><?php echo calcular_precio($fila['tipo'], 60, 2); ?> EUR</td>
      <td><?php echo $fila['estado']; ?></td>
      <td><?php echo $fila['observaciones']; ?></td>
    </tr>
    <?php } ?>
  </table>

  <h3>Cambiar estado de una cita</h3>
  <form method="post" action="panel.php">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
    Cita nº: <input name="cita_id" size="4">
    Estado: <select name="estado"><option>pendiente</option><option>en_taller</option><option>listo</option><option>entregado</option></select>
    <button type="submit">Actualizar</button>
  </form>

  <h3>Añadir nota a una cita</h3>
  <form method="post" action="panel.php">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
    Cita nº: <input name="nota_id" size="4">
    Nota: <input name="nota" size="40">
    <button type="submit">Añadir nota</button>
  </form>

  <p><a href="subir.php">Subir foto del coche</a> · <a href="presupuesto.php">Ver presupuesto</a> · <a href="info.php">Estado del servidor</a> · <a href="salir.php">Salir</a></p>
</body>
</html>
