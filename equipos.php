<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portal web de mantenimiento mina">
    <title>Equipos - Mantenimiento Mina</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>
    <header>
        <div>
            <p class="etiqueta">APF2 · GESTIÓN DE MANTENIMIENTO MINA</p>
            <h1>Portal de Mantenimiento</h1>
        </div><button type="button" onclick="window.location.href='php/logout.php'" class="btn-logout">Cerrar sesión</button>
    </header>
    <nav><a href="inicio.php" class="">INICIO</a><a href="equipos.php" class="activo">EQUIPOS</a><a
            href="reportes.php" class="">REPORTES</a><a href="multimedia.php" class="">MULTIMEDIA</a><a
            href="contacto.php" class="">CONTACTO</a></nav>
    <main>
        <section>
            <h2>Consulta de equipos</h2>
            <div class="filtros"><input id="buscar" type="search" placeholder="Buscar por nombre o ubicación"><select
                    id="estadoFiltro">
                    <option value="">Todos los estados</option>
                    <option>Operativo</option>
                    <option>Mantenimiento</option>
                    <option>Fuera de servicio</option>
                </select></div>
            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Equipo</th>
                            <th>Ubicación</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody id="tablaEquipos"></tbody>
                </table>
            </div>
        </section>
        <section>
            <h2>Agregar equipo</h2>
            <p>Formulario básico para añadir un equipo a la tabla durante la sesión.</p>
            <form id="formEquipo" class="formulario"><label>Código<input id="codigo" type="text" required
                        placeholder="EQ-005"></label><label>Nombre del equipo<input id="nombre" type="text"
                        required></label><label>Ubicación<input id="ubicacion" type="text"
                        required></label><label>Estado<select id="estado" required>
                        <option value="">Seleccione</option>
                        <option>Operativo</option>
                        <option>Mantenimiento</option>
                        <option>Fuera de servicio</option>
                    </select></label><button type="submit">AGREGAR EQUIPO</button></form>
            <p id="mensajeEquipo" class="mensaje"></p>
        </section>
    </main>
    <footer>
        <p>Proyecto académico · Taller de Programación Web · 2026</p>
    </footer>
    <script src="js/comun.js"></script>
    <script src="js/equipos.js"></script>
</body>

</html>