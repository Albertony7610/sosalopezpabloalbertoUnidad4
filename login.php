
<?php
require_once 'config/seguridad.php';

if (!empty($_SESSION['usuario'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarToken($_POST['csrf_token'] ?? '')) {
        $error = 'Solicitud no válida. Recarga la página.';
    } else {
        $correo = strtolower(trim($_POST['correo'] ?? ''));
        $password = $_POST['password'] ?? '';

        $usuarios = leerJSON('usuarios.json');
        $usuarioEncontrado = null;

        foreach ($usuarios as $usuario) {
            if ($usuario['correo'] === $correo) {
                $usuarioEncontrado = $usuario;
                break;
            }
        }

        if (
            $usuarioEncontrado &&
            password_verify($password, $usuarioEncontrado['password'])
        ) {
            session_regenerate_id(true);

            $_SESSION['usuario'] = [
                'id' => $usuarioEncontrado['id'],
                'nombre' => $usuarioEncontrado['nombre'],
                'correo' => $usuarioEncontrado['correo']
            ];

            unset($_SESSION['csrf_token']);

            header('Location: dashboard.php');
            exit;
        }

        $error = 'Correo electrónico o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | TaskFlow</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="auth-container">
    <form method="POST" class="auth-card">
        <h1>Bienvenido</h1>
        <p>Ingresa a tu cuenta de TaskFlow.</p>

        <?php if (isset($_GET['registro'])): ?>
            <div class="message success">
                ¡Registro exitoso! Ya puedes iniciar sesión.
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="message error"><?= limpiar($error) ?></div>
        <?php endif; ?>

        <input type="hidden" name="csrf_token" value="<?= limpiar(generarToken()) ?>">

        <label>Correo electrónico</label>
        <input type="email" name="correo" required
               value="<?= limpiar($_POST['correo'] ?? '') ?>">

        <label>Contraseña</label>
        <input type="password" name="password" required>

        <button type="submit" class="btn-primary full">
            Iniciar sesión
        </button>

        <div class="auth-link">
            ¿No tienes cuenta? <a href="registro.php">Regístrate</a>
        </div>
    </form>
</div>

</body>
</html>
