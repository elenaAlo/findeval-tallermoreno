<?php
// Acceso al panel del taller
include_once __DIR__ . '/db.php';

if (isset($_GET['sid'])) {
    session_id($_GET['sid']);          // el terminal del mostrador reutiliza la sesión del navegador interno
}
session_start();
// Genera un token CSRF para evitar la falsificación de peticiones
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
//Bloquea la peticion si no tiene el token correcto
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        exit('Solicitud no válida');
    }


    $error = '';
    $email    = $_POST['email'];
    $password = $_POST['password'];
    $sql = "SELECT id, nombre, email, password FROM personal WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res && ($fila = mysqli_fetch_assoc($res)) && password_verify($password, $fila['password'])) {
        $_SESSION['usuario'] = $fila['nombre'];
        $_SESSION['usuario_id'] = $fila['id'];
        header('Location: panel.php');
        exit;
    }
    $error = 'Credenciales incorrectas';
}

?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title>Acceso — Taller Moreno</title></head>
<body>
  <h2>Panel del taller — acceso</h2>
  <?php if ($error) { echo '<p style="color:red">' . $error . '</p>'; } ?>
  <form method="post" action="login.php">
    <!-- Envía el token CSRF con el formulario para comprobar que la petición es legítima. -->
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
    Email: <input type="text" name="email"><br><br>
    Clave: <input type="password" name="password"><br><br>
    <button type="submit">Entrar</button>
  </form>
  <p>Terminal del mostrador: <a href="/panel.php">entrar directo</a></p>
</body>
</html>
