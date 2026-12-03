
<?php
require_once 'config/seguridad.php';
verificarSesion();

$usuario = $_SESSION['usuario'];
$tareas = leerJSON('tareas.json');

$misTareas = array_filter($tareas, function ($tarea) use ($usuario) {
    return $tarea['usuario_id'] === $usuario['id']
    && empty($tarea['eliminada']);
});

$total = count($misTareas);
$completadas = count(array_filter($misTareas, fn($t) => $t['estado'] === 'completada'));
$pendientes = $total - $completadas;

$ultimasTareas = array_slice(array_reverse(array_values($misTareas)), 0, 5);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | TaskFlow</title>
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
            <span class="tag">PANEL PRINCIPAL</span>
            <h1>¡Hola, <?= limpiar($usuario['nombre']) ?>!</h1>
            <p>Este es el resumen de tus actividades.</p>
        </div>

        <a href="tareas.php" class="btn-primary">
            + Nueva tarea
        </a>
    </div>

    <section class="stats">

        <div class="stat-card">
            <span>Total de tareas</span>
            <strong><?= $total ?></strong>
        </div>

        <div class="stat-card">
            <span>Pendientes</span>
            <strong><?= $pendientes ?></strong>
        </div>

        <div class="stat-card">
            <span>Completadas</span>
            <strong><?= $completadas ?></strong>
        </div>

    </section>

    <section class="dashboard-section">
        <div class="section-header">
            <h2>Actividad reciente</h2>
            <a href="tareas.php">Ver todas →</a>
        </div>

        <?php if (empty($ultimasTareas)): ?>
            <div class="empty-state">
                <h3>¡Todavía no tienes tareas!</h3>
                <p>Comienza agregando tu primera actividad.</p>
                <a href="tareas.php" class="btn-primary">
                    Crear primera tarea
                </a>
            </div>
        <?php else: ?>

            <?php foreach ($ultimasTareas as $tarea): ?>
                <div class="task-row">
                    <div>
                        <strong><?= limpiar($tarea['titulo']) ?></strong>
                        <p><?= limpiar($tarea['descripcion']) ?></p>
                    </div>

                    <span class="status <?= $tarea['estado'] ?>">
                        <?= ucfirst($tarea['estado']) ?>
                    </span>
                </div>
            <?php endforeach; ?>

        <?php endif; ?>
    </section>

</main>

<footer>
    © 2026 TaskFlow | Sistema de gestión de tareas
</footer>

</body>
</html>
