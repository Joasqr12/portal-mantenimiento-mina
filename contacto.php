<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portal web de mantenimiento mina">
    <title>Contacto - Mantenimiento Mina</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>
    <header>
        <div>
            <p class="etiqueta">APF2 · GESTIÓN DE MANTENIMIENTO MINA</p>
            <h1>Portal de Mantenimiento</h1>
        </div> 
       <button type="button" onclick="window.location.href='php/logout.php'" class="btn-logout">Cerrar sesión</button>
    </header>
    <nav><a href="inicio.php" class="">INICIO</a><a href="equipos.php" class="">EQUIPOS</a><a href="reportes.php"
            class="">REPORTES</a><a href="multimedia.php" class="">MULTIMEDIA</a><a href="contacto.php"
            class="activo">CONTACTO</a></nav>
    <main>
        <section>
            <h2>Contacto</h2>
            <p>Formulario básico para enviar una consulta al área de mantenimiento.</p>
            <form id="contactoForm" class="formulario"><label>Nombre<input type="text"
                        required></label><label>Correo<input type="email" required></label><label
                    class="ancho">Mensaje<textarea rows="5" required></textarea></label><button
                    type="submit">ENVIAR</button></form>
            <p id="mensajeContacto" class="mensaje"></p>
        </section>
    </main>
    <footer>
        <p>Proyecto académico · Taller de Programación Web · 2026</p>
    </footer>
    <script src="js/comun.js"></script>
    <script src="js/contacto.js"></script>
</body>

</html>