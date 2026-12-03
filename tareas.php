
<?php
require_once 'config/seguridad.php';
verificarSesion();

$usuario = $_SESSION['usuario'];
$error = '';
$mensaje = '';

$tareas = leerJSON('tareas.json');

// Procesar operaciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verificarToken($_POST['csrf_token'] ?? '')) {
        $error = 'Solicitud no válida. Recarga la página.';
    } else {

        $accion = $_POST['accion'] ?? '';
        $id = $_POST['id'] ?? '';

        if ($accion === 'crear') {

            $titulo = trim($_POST['titulo'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $prioridad = $_POST['prioridad'] ?? 'media';

            if ($titulo === '' || strlen($titulo) > 120) {
                $error = 'El título es obligatorio y debe tener máximo 120 caracteres.';
            } elseif (strlen($descripcion) > 500) {
                $error = 'La descripción no puede superar 500 caracteres.';
            } elseif (!in_array($prioridad, ['baja', 'media', 'alta'], true)) {
                $error = 'Prioridad no válida.';
            } else {

                $tareas[] = [
                    'id' => bin2hex(random_bytes(8)),
                    'usuario_id' => $usuario['id'],
                    'titulo' => $titulo,
                    'descripcion' => $descripcion,
                    'prioridad' => $prioridad,
                    'estado' => 'pendiente',
                    'fecha' => date('Y-m-d H:i:s')
                ];

                if (guardarJSON('tareas.json', $tareas)) {
                    header('Location: tareas.php?mensaje=creada');
                    exit;
                }

                $error = 'No se pudo guardar la tarea.';
            }

        } elseif (in_array($accion, ['editar', 'eliminar', 'completar'], true)) {

            $encontrada = false;

            foreach ($tareas as &$tarea) {

                if (
                    $tarea['id'] === $id &&
                    $tarea['usuario_id'] === $usuario['id']
                ) {
                    $encontrada = true;

                    if ($accion === 'eliminar') {
                        $tarea['eliminada'] = true;
                    }

                    if ($accion === 'completar') {
                        $tarea['estado'] =
                            $tarea['estado'] === 'completada'
                            ? 'pendiente'
                            : 'completada';
                    }

                    if ($accion === 'editar') {
                        $titulo = trim($_POST['titulo'] ?? '');
                        $descripcion = trim($_POST['descripcion'] ?? '');
                        $prioridad = $_POST['prioridad'] ?? '';

                        if (
                            $titulo === '' ||
                            strlen($titulo) > 120 ||
                            strlen($descripcion) > 500 ||
                            !in_array($prioridad, ['baja', 'media', 'alta'], true)
                        ) {
                            $error = 'Revisa los datos de la tarea.';
                        } else {
                            $tarea['titulo'] = $titulo;
                            $tarea['descripcion'] = $descripcion;
                            $tarea['prioridad'] = $prioridad;
                        }
                    }

                    break;
                }
            }

            unset($tarea);

            if (!$encontrada) {
                $error = 'No se encontró la tarea solicitada.';
            } elseif ($error === '') {
                // Eliminación lógica para conservar el registro.
                if ($accion === 'eliminar') {
                    // Se conserva en JSON, pero ya no se muestra.
                }

                if (guardarJSON('tareas.json', $tareas)) {
                    header('Location: tareas.php?mensaje=actualizada');
                    exit;
                }

                $error = 'No se pudieron guardar los cambios.';
            }

        } else {
            $error = 'Operación no reconocida.';
        }
    }
}

// Mensajes
if (isset($_GET['mensaje'])) {
    $mensaje = $_GET['mensaje'] === 'creada'
        ? 'Tarea creada correctamente.'
        : 'Operación realizada correctamente.';
}

// Filtrar tareas del usuario y ocultar eliminadas
$misTareas = array_filter($tareas, function ($tarea) use ($usuario) {
    return $tarea['usuario_id'] === $usuario['id']
        && empty($tarea['eliminada']);
});

$editarId = $_GET['editar'] ?? '';
$tareaEditar = null;

foreach ($misTareas as $tarea) {
    if ($tarea['id'] === $editarId) {
        $tareaEditar = $tarea;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis tareas | TaskFlow</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header class="navbar">
    <div class="logo">TaskFlow</div>
    <nav>
        <a href="dashboard.php">Inicio</a>
        <a href="tareas.php">Mis tareas</a>
        <a href="logout.php" class="btn-nav">Cerrar sesión</a>
    </nav>
</header>

<main class="dashboard">

    <div class="welcome">
        <div>
            <span class="tag">ADMINISTRACIÓN</span>
            <h1>Mis tareas</h1>
            <p>Organiza y administra tus actividades.</p>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="message error"><?= limpiar($error) ?></div>
    <?php endif; ?>

    <?php if ($mensaje): ?>
        <div class="message success"><?= limpiar($mensaje) ?></div>
    <?php endif; ?>

    <section class="dashboard-section">

        <h2><?= $tareaEditar ? 'Editar tarea' : 'Crear nueva tarea' ?></h2>

        <form method="POST" class="task-form">

            <input type="hidden" name="csrf_token"
                   value="<?= limpiar(generarToken()) ?>">

            <input type="hidden" name="accion"
                   value="<?= $tareaEditar ? 'editar' : 'crear' ?>">

            <?php if ($tareaEditar): ?>
                <input type="hidden" name="id"
                       value="<?= limpiar($tareaEditar['id']) ?>">
            <?php endif; ?>

            <label>Título</label>
            <input type="text" name="titulo" maxlength="120" required
                   value="<?= limpiar($tareaEditar['titulo'] ?? '') ?>">

            <label>Descripción</label>
            <textarea name="descripcion" maxlength="500" rows="3"><?= limpiar($tareaEditar['descripcion'] ?? '') ?></textarea>

            <label>Prioridad</label>
            <select name="prioridad">
                <option value="baja" <?= ($tareaEditar['prioridad'] ?? '') === 'baja' ? 'selected' : '' ?>>Baja</option>
                <option value="media" <?= ($tareaEditar['prioridad'] ?? 'media') === 'media' ? 'selected' : '' ?>>Media</option>
                <option value="alta" <?= ($tareaEditar['prioridad'] ?? '') === 'alta' ? 'selected' : '' ?>>Alta</option>
            </select>

            <button type="submit" class="btn-primary">
                <?= $tareaEditar ? 'Guardar cambios' : 'Agregar tarea' ?>
            </button>

            <?php if ($tareaEditar): ?>
                <a href="tareas.php" class="btn-secondary">Cancelar</a>
            <?php endif; ?>

        </form>
    </section>

    <section class="dashboard-section">

        <div class="section-header">
            <h2>Listado de tareas</h2>
            <span><?= count($misTareas) ?> actividades</span>
        </div>

        <?php if (empty($misTareas)): ?>
            <div class="empty-state">
                <h3>No tienes tareas registradas.</h3>
                <p>Agrega una actividad utilizando el formulario anterior.</p>
            </div>
        <?php else: ?>

            <?php foreach (array_reverse(array_values($misTareas)) as $tarea): ?>

                <article class="task-row">
                    <div class="task-info">
                        <h3><?= limpiar($tarea['titulo']) ?></h3>
                        <p><?= limpiar($tarea['descripcion']) ?></p>
                        <small>
                            Prioridad: <?= limpiar(ucfirst($tarea['prioridad'])) ?>
                            | <?= limpiar($tarea['fecha']) ?>
                        </small>
                    </div>

                    <div class="task-actions">

                        <span class="status <?= limpiar($tarea['estado']) ?>">
                            <?= limpiar(ucfirst($tarea['estado'])) ?>
                        </span>

                        <a href="tareas.php?editar=<?= urlencode($tarea['id']) ?>">
                            Editar
                        </a>

                        <form method="POST">
                            <input type="hidden" name="csrf_token"
                                   value="<?= limpiar(generarToken()) ?>">
                            <input type="hidden" name="accion" value="completar">
                            <input type="hidden" name="id"
                                   value="<?= limpiar($tarea['id']) ?>">

                            <button type="submit" class="action-button">
                                <?= $tarea['estado'] === 'completada'
                                    ? 'Reabrir'
                                    : 'Completar' ?>
                            </button>
                        </form>

                        <form method="POST"
                              onsubmit="return confirm('¿Eliminar esta tarea?')">
                            <input type="hidden" name="csrf_token"
                                   value="<?= limpiar(generarToken()) ?>">
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id"
                                   value="<?= limpiar($tarea['id']) ?>">

                            <button type="submit" class="delete-button">
                                Eliminar
                            </button>
                        </form>

                    </div>
                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>

<footer>
    © 2026 TaskFlow | Sistema de gestión de tareas
</footer>

</body>
</html>
