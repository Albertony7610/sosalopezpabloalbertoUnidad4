TASKFLOW - UNIDAD 4 (DOCKER)

Arquitectura:
- Nginx: balanceador de carga (puerto local 8080).
- app1 y app2: dos instancias PHP 8.2 con Apache.
- MariaDB 11.4: servidor de base de datos.
- Redis 7: almacenamiento compartido de sesiones PHP entre ambas instancias.
- Docker Compose: orquestación de los contenedores.

INSTALACIÓN EN WINDOWS:
1. Extraer el contenido de este ZIP dentro de C:\\xampp\\htdocs\\SistemaTareas, reemplazando los archivos cuando Windows lo solicite.
2. Abrir CMD y ejecutar:
   cd /d C:\\xampp\\htdocs\\SistemaTareas
   docker compose up -d --build
3. Revisar:
   docker compose ps
4. Abrir:
   http://localhost:8080
5. Crear una cuenta nueva y probar registro, inicio de sesión, creación/edición/completado/eliminación de tareas y Web Services.

COMANDOS DE DIAGNÓSTICO:
   docker compose logs --tail=80
   docker compose logs --tail=80 app1 app2 db redis nginx

PARA DETENER:
   docker compose down

IMPORTANTE:
- La base de datos se inicializa automáticamente la primera vez mediante database/init.sql.
- Los datos de MariaDB persisten en el volumen db_data.
- Las sesiones se comparten mediante Redis, permitiendo balancear solicitudes entre app1 y app2.
- Este ZIP no incluye datos JSON anteriores ni usuarios existentes. Registra una cuenta nueva en la versión Docker.
- Las contraseñas de MariaDB incluidas son únicamente para desarrollo local. Antes de publicar en Internet, deben cambiarse por secretos fuertes.
- El puerto 8080 se utiliza para pruebas locales. El dominio y HTTPS se configuran en la etapa de despliegue.
