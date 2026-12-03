<?php
require_once 'config/seguridad.php'; verificarSesion();
$usuario = $_SESSION['usuario']; $error=''; $mensaje='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 if (!verificarToken($_POST['csrf_token']??'')) $error='Solicitud no válida. Recarga la página.';
 else {
  $accion=$_POST['accion']??''; $id=(int)($_POST['id']??0);
  if ($accion==='crear' || $accion==='editar') {
   $titulo=trim($_POST['titulo']??''); $descripcion=trim($_POST['descripcion']??''); $prioridad=$_POST['prioridad']??'media';
   if ($titulo==='' || strlen($titulo)>120 || strlen($descripcion)>500 || !in_array($prioridad,['baja','media','alta'],true)) $error='Revisa los datos de la tarea.';
   elseif ($accion==='crear') {
    $q=db()->prepare("INSERT INTO tareas (usuario_id,titulo,descripcion,prioridad) VALUES (?,?,?,?)");
    $q->execute([$usuario['id'],$titulo,$descripcion,$prioridad]); header('Location: tareas.php?mensaje=creada'); exit;
   } else {
    $q=db()->prepare("UPDATE tareas SET titulo=?,descripcion=?,prioridad=? WHERE id=? AND usuario_id=? AND eliminada=0");
    $q->execute([$titulo,$descripcion,$prioridad,$id,$usuario['id']]);
    if ($q->rowCount()===0) $error='No se encontró la tarea o no hubo cambios.';
    else { header('Location: tareas.php?mensaje=actualizada'); exit; }
   }
  } elseif ($accion==='completar') {
   $q=db()->prepare("UPDATE tareas SET estado=IF(estado='completada','pendiente','completada') WHERE id=? AND usuario_id=? AND eliminada=0");
   $q->execute([$id,$usuario['id']]); header('Location: tareas.php?mensaje=actualizada'); exit;
  } elseif ($accion==='eliminar') {
   $q=db()->prepare("UPDATE tareas SET eliminada=1 WHERE id=? AND usuario_id=? AND eliminada=0");
   $q->execute([$id,$usuario['id']]); header('Location: tareas.php?mensaje=actualizada'); exit;
  } else $error='Operación no reconocida.';
 }
}
if (isset($_GET['mensaje'])) $mensaje=$_GET['mensaje']==='creada'?'Tarea creada correctamente.':'Operación realizada correctamente.';
$q=db()->prepare("SELECT * FROM tareas WHERE usuario_id=? AND eliminada=0 ORDER BY fecha DESC"); $q->execute([$usuario['id']]); $misTareas=$q->fetchAll();
$editarId=(int)($_GET['editar']??0); $tareaEditar=null;
foreach($misTareas as $t){if((int)$t['id']===$editarId){$tareaEditar=$t;break;}}
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Mis tareas | TaskFlow</title><link rel="stylesheet" href="assets/style.css"></head><body>
<header class="navbar"><div class="logo">TaskFlow</div><nav><a href="dashboard.php">Inicio</a><a href="tareas.php">Mis tareas</a><a href="servicios.php">Web Services</a><a href="logout.php" class="btn-nav">Cerrar sesión</a></nav></header>
<main class="dashboard"><div class="welcome"><div><span class="tag">ADMINISTRACIÓN</span><h1>Mis tareas</h1><p>Organiza y administra tus actividades.</p></div></div>
<?php if($error): ?><div class="message error"><?= limpiar($error) ?></div><?php endif; ?><?php if($mensaje): ?><div class="message success"><?= limpiar($mensaje) ?></div><?php endif; ?>
<section class="dashboard-section"><h2><?= $tareaEditar?'Editar tarea':'Crear nueva tarea' ?></h2><form method="POST" class="task-form"><input type="hidden" name="csrf_token" value="<?= limpiar(generarToken()) ?>"><input type="hidden" name="accion" value="<?= $tareaEditar?'editar':'crear' ?>"><?php if($tareaEditar): ?><input type="hidden" name="id" value="<?= (int)$tareaEditar['id'] ?>"><?php endif; ?>
<label>Título</label><input name="titulo" maxlength="120" required value="<?= limpiar($tareaEditar['titulo']??'') ?>"><label>Descripción</label><textarea name="descripcion" maxlength="500" rows="3"><?= limpiar($tareaEditar['descripcion']??'') ?></textarea><label>Prioridad</label><select name="prioridad"><option value="baja" <?= ($tareaEditar['prioridad']??'')==='baja'?'selected':'' ?>>Baja</option><option value="media" <?= ($tareaEditar['prioridad']??'media')==='media'?'selected':'' ?>>Media</option><option value="alta" <?= ($tareaEditar['prioridad']??'')==='alta'?'selected':'' ?>>Alta</option></select><button class="btn-primary" type="submit"><?= $tareaEditar?'Guardar cambios':'Agregar tarea' ?></button><?php if($tareaEditar): ?><a href="tareas.php" class="btn-secondary">Cancelar</a><?php endif; ?></form></section>
<section class="dashboard-section"><div class="section-header"><h2>Listado de tareas</h2><span><?= count($misTareas) ?> actividades</span></div>
<?php if(!$misTareas): ?><div class="empty-state"><h3>No tienes tareas registradas.</h3><p>Agrega una actividad utilizando el formulario anterior.</p></div><?php else: foreach($misTareas as $t): ?><article class="task-row"><div class="task-info"><h3><?= limpiar($t['titulo']) ?></h3><p><?= limpiar($t['descripcion']) ?></p><small>Prioridad: <?= limpiar(ucfirst($t['prioridad'])) ?> | <?= limpiar($t['fecha']) ?></small></div><div class="task-actions"><span class="status <?= limpiar($t['estado']) ?>"><?= limpiar(ucfirst($t['estado'])) ?></span><a href="tareas.php?editar=<?= (int)$t['id'] ?>">Editar</a>
<form method="POST"><input type="hidden" name="csrf_token" value="<?= limpiar(generarToken()) ?>"><input type="hidden" name="accion" value="completar"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="action-button"><?= $t['estado']==='completada'?'Reabrir':'Completar' ?></button></form>
<form method="POST" onsubmit="return confirm('¿Eliminar esta tarea?')"><input type="hidden" name="csrf_token" value="<?= limpiar(generarToken()) ?>"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="delete-button">Eliminar</button></form></div></article><?php endforeach; endif; ?></section></main><footer>© 2026 TaskFlow | Sistema de gestión de tareas</footer></body></html>
