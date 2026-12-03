
<?php
ini_set('session.use_strict_mode', '1');

session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']),
    'samesite' => 'Lax'
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DATA_PATH', __DIR__ . '/../data/');

function leerJSON($archivo) {
    $ruta = DATA_PATH . $archivo;

    if (!file_exists($ruta)) {
        return [];
    }

    $contenido = file_get_contents($ruta);
    return json_decode($contenido, true) ?? [];
}

function guardarJSON($archivo, $datos) {
    $ruta = DATA_PATH . $archivo;

    $contenido = json_encode(
        $datos,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );

    return file_put_contents($ruta, $contenido, LOCK_EX) !== false;
}

function generarToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verificarToken($token) {
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

function verificarSesion() {
    if (empty($_SESSION['usuario'])) {
        header('Location: login.php');
        exit;
    }
}

function limpiar($texto) {
    return htmlspecialchars(
        (string)$texto,
        ENT_QUOTES,
        'UTF-8'
    );
}
