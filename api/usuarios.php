
<?php
require_once '../config/seguridad.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Acceso no autorizado.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido.']);
    exit;
}

echo json_encode([
    'mensaje' => 'Información del usuario obtenida correctamente.',
    'usuario' => [
        'id' => $_SESSION['usuario']['id'],
        'nombre' => $_SESSION['usuario']['nombre'],
        'correo' => $_SESSION['usuario']['correo']
    ]
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
