
<?php
require_once '../config/seguridad.php';

header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// Verificar sesión
if (empty($_SESSION['usuario'])) {
    responder(401, ['error' => 'No has iniciado sesión.']);
}

$usuario = $_SESSION['usuario'];
$metodo = $_SERVER['REQUEST_METHOD'];

$tareas = leerJSON('tareas.json');

// GET: consultar tareas del usuario
if ($metodo === 'GET') {
    $misTareas = array_values(array_filter($tareas, function ($tarea) use ($usuario) {
        return $tarea['usuario_id'] === $usuario['id']
            && empty($tarea['eliminada']);
    }));

    responder(200, [
        'mensaje' => 'Consulta realizada correctamente.',
        'csrf_token' => generarToken(),
        'total' => count($misTareas),
        'tareas' => $misTareas
    ]);
}

// Verificar CSRF para operaciones de modificación
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

if (!verificarToken($token)) {
    responder(403, ['error' => 'Token CSRF inválido.']);
}

// Leer información enviada
$entrada = json_decode(file_get_contents('php://input'), true);

if (!is_array($entrada)) {
    responder(400, ['error' => 'Formato JSON inválido.']);
}

// POST: crear tarea
if ($metodo === 'POST') {
    $titulo = trim($entrada['titulo'] ?? '');
    $descripcion = trim($entrada['descripcion'] ?? '');
    $prioridad = $entrada['prioridad'] ?? 'media';

    if ($titulo === '' || strlen($titulo) > 120) {
        responder(422, ['error' => 'Título obligatorio, máximo 120 caracteres.']);
    }

    if (strlen($descripcion) > 500 ||
        !in_array($prioridad, ['baja', 'media', 'alta'], true)) {
        responder(422, ['error' => 'Datos de tarea no válidos.']);
    }

    $nuevaTarea = [
        'id' => bin2hex(random_bytes(8)),
        'usuario_id' => $usuario['id'],
        'titulo' => $titulo,
        'descripcion' => $descripcion,
        'prioridad' => $prioridad,
        'estado' => 'pendiente',
        'fecha' => date('Y-m-d H:i:s')
    ];

    $tareas[] = $nuevaTarea;

    if (!guardarJSON('tareas.json', $tareas)) {
        responder(500, ['error' => 'No se pudo guardar la tarea.']);
    }

    responder(201, [
        'mensaje' => 'Tarea creada correctamente.',
        'tarea' => $nuevaTarea
    ]);
}

// PUT: actualizar tarea
if ($metodo === 'PUT') {
    $id = $entrada['id'] ?? '';
    $encontrada = false;

    foreach ($tareas as &$tarea) {
        if (
            $tarea['id'] === $id &&
            $tarea['usuario_id'] === $usuario['id'] &&
            empty($tarea['eliminada'])
        ) {
            $encontrada = true;

            $titulo = trim($entrada['titulo'] ?? '');
            $descripcion = trim($entrada['descripcion'] ?? '');
            $prioridad = $entrada['prioridad'] ?? '';

            if ($titulo === '' || strlen($titulo) > 120 ||
                strlen($descripcion) > 500 ||
                !in_array($prioridad, ['baja', 'media', 'alta'], true)) {
                unset($tarea);
                responder(422, ['error' => 'Datos de actualización no válidos.']);
            }

            $tarea['titulo'] = $titulo;
            $tarea['descripcion'] = $descripcion;
            $tarea['prioridad'] = $prioridad;
            break;
        }
    }

    unset($tarea);

    if (!$encontrada) {
        responder(404, ['error' => 'Tarea no encontrada.']);
    }

    if (!guardarJSON('tareas.json', $tareas)) {
        responder(500, ['error' => 'No se pudo actualizar la tarea.']);
    }

    responder(200, ['mensaje' => 'Tarea actualizada correctamente.']);
}

// DELETE: eliminar tarea
if ($metodo === 'DELETE') {
    $id = $entrada['id'] ?? '';
    $encontrada = false;

    foreach ($tareas as &$tarea) {
        if (
            $tarea['id'] === $id &&
            $tarea['usuario_id'] === $usuario['id'] &&
            empty($tarea['eliminada'])
        ) {
            $tarea['eliminada'] = true;
            $encontrada = true;
            break;
        }
    }

    unset($tarea);

    if (!$encontrada) {
        responder(404, ['error' => 'Tarea no encontrada.']);
    }

    if (!guardarJSON('tareas.json', $tareas)) {
        responder(500, ['error' => 'No se pudo eliminar la tarea.']);
    }

    responder(200, ['mensaje' => 'Tarea eliminada correctamente.']);
}

header('Allow: GET, POST, PUT, DELETE');
responder(405, ['error' => 'Método HTTP no permitido.']);
