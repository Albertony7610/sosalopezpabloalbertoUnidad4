<?php
require_once '../config/seguridad.php';
header('Content-Type: application/json; charset=utf-8');
function responder($codigo,$datos){http_response_code($codigo);echo json_encode($datos,JSON_UNESCAPED_UNICODE);exit;}
if(empty($_SESSION['usuario'])) responder(401,['error'=>'No has iniciado sesión.']);
$uid=(int)$_SESSION['usuario']['id']; $metodo=$_SERVER['REQUEST_METHOD'];
if($metodo==='GET'){
 $q=db()->prepare('SELECT id,usuario_id,titulo,descripcion,prioridad,estado,fecha FROM tareas WHERE usuario_id=? AND eliminada=0 ORDER BY fecha DESC');
 $q->execute([$uid]); $items=$q->fetchAll();
 responder(200,['mensaje'=>'Consulta realizada correctamente.','csrf_token'=>generarToken(),'total'=>count($items),'tareas'=>$items]);
}
if(!verificarToken($_SERVER['HTTP_X_CSRF_TOKEN']??'')) responder(403,['error'=>'Token CSRF inválido.']);
$in=json_decode(file_get_contents('php://input'),true); if(!is_array($in)) responder(400,['error'=>'Formato JSON inválido.']);
if($metodo==='POST'){
 $titulo=trim($in['titulo']??'');$desc=trim($in['descripcion']??'');$prio=$in['prioridad']??'media';
 if($titulo===''||strlen($titulo)>120||strlen($desc)>500||!in_array($prio,['baja','media','alta'],true)) responder(422,['error'=>'Datos de tarea no válidos.']);
 $q=db()->prepare('INSERT INTO tareas(usuario_id,titulo,descripcion,prioridad) VALUES(?,?,?,?)');$q->execute([$uid,$titulo,$desc,$prio]);
 responder(201,['mensaje'=>'Tarea creada correctamente.','id'=>(int)db()->lastInsertId()]);
}
if($metodo==='PUT'){
 $id=(int)($in['id']??0);$titulo=trim($in['titulo']??'');$desc=trim($in['descripcion']??'');$prio=$in['prioridad']??'';
 if(!$id||$titulo===''||strlen($titulo)>120||strlen($desc)>500||!in_array($prio,['baja','media','alta'],true)) responder(422,['error'=>'Datos de actualización no válidos.']);
 $q=db()->prepare('UPDATE tareas SET titulo=?,descripcion=?,prioridad=? WHERE id=? AND usuario_id=? AND eliminada=0');$q->execute([$titulo,$desc,$prio,$id,$uid]);
 if(!$q->rowCount()) responder(404,['error'=>'Tarea no encontrada o sin cambios.']); responder(200,['mensaje'=>'Tarea actualizada correctamente.']);
}
if($metodo==='DELETE'){
 $id=(int)($in['id']??0);$q=db()->prepare('UPDATE tareas SET eliminada=1 WHERE id=? AND usuario_id=? AND eliminada=0');$q->execute([$id,$uid]);
 if(!$q->rowCount()) responder(404,['error'=>'Tarea no encontrada.']); responder(200,['mensaje'=>'Tarea eliminada correctamente.']);
}
header('Allow: GET, POST, PUT, DELETE'); responder(405,['error'=>'Método HTTP no permitido.']);
