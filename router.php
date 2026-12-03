
<?php
// Enrutador y protección de archivos privados

$ruta = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$ruta = rawurldecode($ruta);

// Bloquear acceso directo a carpetas privadas
if (
    preg_match('#^/(data|config)(/|$)#i', $ruta) ||
    str_contains($ruta, '..')
) {
    http_response_code(403);
    echo '403 - Acceso denegado.';
    exit;
}

// Permitir archivos públicos existentes
$archivo = __DIR__ . $ruta;

if ($ruta !== '/' && is_file($archivo)) {
    return false;
}

// Página principal
if ($ruta === '/') {
    require __DIR__ . '/index.php';
    exit;
}

// Si no existe el recurso, devolver 404
http_response_code(404);
echo '404 - Página no encontrada.';
