
<?php
require_once 'config/seguridad.php';
verificarSesion();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Web Services | TaskFlow</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header class="navbar">
    <div class="logo">TaskFlow</div>
    <nav>
        <a href="dashboard.php">Inicio</a>
        <a href="tareas.php">Mis tareas</a>
        <a href="servicios.php">Web Services</a>
        <a href="logout.php" class="btn-nav">Salir</a>
    </nav>
</header>

<main class="dashboard">

    <div class="welcome">
        <div>
            <span class="tag">INTEGRACIONES</span>
            <h1>Web Services</h1>
            <p>Demostración de servicios propios y externos.</p>
        </div>
    </div>

    <section class="dashboard-section">
        <h2>API propia de TaskFlow</h2>
        <p>Consulta y administra tareas mediante nuestra API PHP.</p>

        <button class="btn-primary" onclick="consultarTareas()">
            Consultar mis tareas
        </button>

        <form id="formAPI" class="task-form" style="margin-top:20px">
            <label>Título de la tarea</label>
            <input type="text" id="tituloAPI" required maxlength="120">

            <label>Descripción</label>
            <textarea id="descripcionAPI" rows="2" maxlength="500"></textarea>

            <label>Prioridad</label>
            <select id="prioridadAPI">
                <option value="baja">Baja</option>
                <option value="media" selected>Media</option>
                <option value="alta">Alta</option>
            </select>

            <button type="submit" class="btn-primary">
                Crear mediante API
            </button>
        </form>

        <div id="resultadoAPI" style="margin-top:20px"></div>
    </section>

    <section class="dashboard-section">
        <h2>API externa: JSONPlaceholder</h2>
        <p>
            Servicio público utilizado para consultar publicaciones
            de prueba de una plataforma externa.
        </p>

        <button class="btn-primary" onclick="consultarExterno()">
            Consultar publicaciones externas
        </button>

        <div id="resultadoExterno" style="margin-top:20px"></div>
    </section>

</main>

<footer>© 2026 TaskFlow | Web Services</footer>

<script>
let csrfToken = '';

async function consultarTareas() {
    const contenedor = document.getElementById('resultadoAPI');

    contenedor.textContent = 'Consultando API...';

    try {
        const respuesta = await fetch('api/tareas.php');
        const datos = await respuesta.json();

        if (!respuesta.ok) {
            throw new Error(datos.error || 'Error de consulta');
        }

        csrfToken = datos.csrf_token;

        if (datos.tareas.length === 0) {
            contenedor.textContent = 'No tienes tareas registradas.';
            return;
        }

        contenedor.innerHTML = '<h3>Tareas obtenidas: ' + datos.total + '</h3>';

        datos.tareas.forEach(tarea => {
            const tarjeta = document.createElement('div');
            tarjeta.className = 'task-row';

            const info = document.createElement('div');
            const titulo = document.createElement('strong');
            titulo.textContent = tarea.titulo;

            const descripcion = document.createElement('p');
            descripcion.textContent = tarea.descripcion || 'Sin descripción';

            info.append(titulo, descripcion);

            const acciones = document.createElement('div');
            acciones.className = 'task-actions';

            const editar = document.createElement('button');
            editar.className = 'action-button';
            editar.textContent = 'Editar';
            editar.onclick = () => actualizarTarea(tarea);

            const eliminar = document.createElement('button');
            eliminar.className = 'delete-button';
            eliminar.textContent = 'Eliminar';
            eliminar.onclick = () => eliminarTarea(tarea.id);

            acciones.append(editar, eliminar);
            tarjeta.append(info, acciones);
            contenedor.append(tarjeta);
        });

    } catch (error) {
        contenedor.textContent = error.message;
    }
}

document.getElementById('formAPI').addEventListener('submit', async function(e) {
    e.preventDefault();

    if (!csrfToken) {
        await consultarTareas();
    }

    if (!csrfToken) return;

    const datos = {
        titulo: document.getElementById('tituloAPI').value,
        descripcion: document.getElementById('descripcionAPI').value,
        prioridad: document.getElementById('prioridadAPI').value
    };

    const respuesta = await fetch('api/tareas.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify(datos)
    });

    const resultado = await respuesta.json();

    alert(resultado.mensaje || resultado.error);

    if (respuesta.ok) {
        this.reset();
        await consultarTareas();
    }
});

async function actualizarTarea(tarea) {
    const titulo = prompt('Nuevo título:', tarea.titulo);

    if (titulo === null || !titulo.trim()) return;

    const respuesta = await fetch('api/tareas.php', {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify({
            id: tarea.id,
            titulo: titulo,
            descripcion: tarea.descripcion,
            prioridad: tarea.prioridad
        })
    });

    const resultado = await respuesta.json();
    alert(resultado.mensaje || resultado.error);

    if (respuesta.ok) await consultarTareas();
}

async function eliminarTarea(id) {
    if (!confirm('¿Deseas eliminar esta tarea mediante la API?')) return;

    const respuesta = await fetch('api/tareas.php', {
        method: 'DELETE',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify({id: id})
    });

    const resultado = await respuesta.json();
    alert(resultado.mensaje || resultado.error);

    if (respuesta.ok) await consultarTareas();
}

async function consultarExterno() {
    const contenedor = document.getElementById('resultadoExterno');

    contenedor.textContent = 'Consultando servicio externo...';

    try {
        const respuesta = await fetch(
            'https://jsonplaceholder.typicode.com/posts?_limit=5'
        );

        if (!respuesta.ok) {
            throw new Error('No se pudo consultar el servicio externo.');
        }

        const publicaciones = await respuesta.json();

        contenedor.innerHTML = '<h3>Publicaciones recibidas: ' +
            publicaciones.length + '</h3>';

        publicaciones.forEach(publicacion => {
            const tarjeta = document.createElement('div');
            tarjeta.className = 'task-row';

            const titulo = document.createElement('strong');
            titulo.textContent = publicacion.title;

            const descripcion = document.createElement('p');
            descripcion.textContent = publicacion.body;

            tarjeta.append(titulo, descripcion);
            contenedor.append(tarjeta);
        });

    } catch (error) {
        contenedor.textContent = error.message;
    }
}
</script>

</body>
</html>
