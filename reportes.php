<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portal web de mantenimiento mina">
    <title>Reportes - Mantenimiento Mina</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>
    <header>
        <div>
            <p class="etiqueta">APF2 · GESTIÓN DE MANTENIMIENTO MINA</p>
            <h1>Portal de Mantenimiento</h1>
        </div><button type="button" onclick="window.location.href='php/logout.php'" class="btn-logout">Cerrar sesión</button>
    </header>
    <nav><a href="inicio.php" class="">INICIO</a><a href="equipos.php" class="">EQUIPOS</a><a href="reportes.php"
            class="activo">REPORTES</a><a href="multimedia.php" class="">MULTIMEDIA</a><a href="contacto.php"
            class="">CONTACTO</a></nav>
    <main>
        <section>
            <h2>Registro de reporte técnico</h2>
            <form id="reporteForm" class="formulario"><label>Nombre del técnico<input type="text"
                        required></label><label>Equipo<input list="listaEquipos" required
                        placeholder="Seleccione o escriba"></label><datalist id="listaEquipos">
                    <option value="Ventilador principal">
                    <option value="Tablero eléctrico">
                    <option value="Ventilador auxiliar">
                    <option value="Bomba de agua">
                </datalist><label>Tipo de mantenimiento<select required>
                        <option value="">Seleccione</option>
                        <option>Preventivo</option>
                        <option>Correctivo</option>
                    </select></label><label>Fecha<input type="date" id="fecha" required></label><label>Hora<input
                        type="time" id="hora" required></label><label class="ancho">Descripción<textarea rows="4"
                        required placeholder="Describa el trabajo realizado"></textarea></label><button
                    type="submit">ENVIAR REPORTE</button></form>
            <p id="mensajeReporte" class="mensaje"></p>
        </section>
    </main>
    <footer>
        <p>Proyecto académico · Taller de Programación Web · 2026</p>
    </footer>
    <script src="js/comun.js"></script>
    <script src="js/reportes.js"></script>
</body>

</html>