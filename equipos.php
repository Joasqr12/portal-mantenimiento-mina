<?php
require_once 'php/verificar_sesion.php';

$tituloPagina = 'Equipos';
$paginaActual = 'equipos';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <?php include 'php/head.php'; ?>
</head>

<body>
    <?php include 'php/menu.php'; ?>

    <main id="contenido">
        <section>
            <h2>Consulta de equipos</h2>
            <div class="filtros">
                <input id="buscar" type="search" placeholder="Buscar por nombre o ubicación" aria-label="Buscar equipo">
                <select id="estadoFiltro" aria-label="Filtrar por estado">
                    <option value="">Todos los estados</option>
                    <option>Operativo</option>
                    <option>Mantenimiento</option>
                    <option>Fuera de servicio</option>
                </select>
            </div>
            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Foto</th>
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
            <form id="formEquipo" class="formulario" data-validar>
                <label>Código
                    <input id="codigo" type="text" required placeholder="EQ-005">
                </label>
                <label>Nombre del equipo
                    <input id="nombre" type="text" required>
                </label>
                <label>Ubicación
                    <input id="ubicacion" type="text" required>
                </label>
                <label>Estado
                    <select id="estado" required>
                        <option value="">Seleccione</option>
                        <option>Operativo</option>
                        <option>Mantenimiento</option>
                        <option>Fuera de servicio</option>
                    </select>
                </label>
                <button type="submit">AGREGAR EQUIPO</button>
            </form>
            <p id="mensajeEquipo" class="mensaje"></p>
        </section>
    </main>

    <?php include 'php/pie.php'; ?>
    <script src="js/equipos.js"></script>
</body>

</html>
