<?php
require_once 'config/seguridad.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarToken($_POST['csrf_token'] ?? '')) $error = 'Solicitud no válida. Recarga la página.';
    else {
        $nombre = trim($_POST['nombre'] ?? '');
        $correo = strtolower(trim($_POST['correo'] ?? ''));
        $password = $_POST['password'] ?? '';
        if ($nombre === '' || strlen($nombre) > 100 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) $error = 'Completa correctamente todos los campos.';
        elseif (strlen($password) < 8) $error = 'La contraseña debe tener al menos 8 caracteres.';
        else {
            try {
                $q = db()->prepare('INSERT INTO usuarios (nombre, correo, password) VALUES (?, ?, ?)');
                $q->execute([$nombre, $correo, password_hash($password, PASSWORD_DEFAULT)]);
                header('Location: login.php?registro=exitoso'); exit;
            } catch (PDOException $e) {
                $error = $e->getCode() === '23000' ? 'Este correo ya está registrado.' : 'No se pudo crear la cuenta. Intenta nuevamente.';
            }
        }
    }
}
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Registro | TaskFlow</title><link rel="stylesheet" href="assets/style.css"></head><body>
<div class="auth-container"><form method="POST" class="auth-card"><h1>Crear cuenta</h1><p>Únete a TaskFlow y organiza tus actividades.</p>
<?php if ($error): ?><div class="message error"><?= limpiar($error) ?></div><?php endif; ?>
<input type="hidden" name="csrf_token" value="<?= limpiar(generarToken()) ?>">
<label>Nombre completo</label><input type="text" name="nombre" maxlength="100" required value="<?= limpiar($_POST['nombre'] ?? '') ?>">
<label>Correo electrónico</label><input type="email" name="correo" maxlength="150" required value="<?= limpiar($_POST['correo'] ?? '') ?>">
<label>Contraseña</label><input type="password" name="password" minlength="8" required>
<button type="submit" class="btn-primary full">Registrarme</button><div class="auth-link">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></div></form></div></body></html>
