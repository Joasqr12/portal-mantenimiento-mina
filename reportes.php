<?php
require_once 'php/verificar_sesion.php';

$tituloPagina = 'Reportes';
$paginaActual = 'reportes';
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
            <h2>Registro de reporte técnico</h2>
            <form id="reporteForm" class="formulario" data-validar>
                <label>Nombre del técnico
                    <input type="text" required>
                </label>
                <label>Equipo
                    <input list="listaEquipos" required placeholder="Seleccione o escriba">
                </label>
                <datalist id="listaEquipos">
                    <option value="Ventilador principal">
                    <option value="Tablero eléctrico">
                    <option value="Ventilador auxiliar">
                    <option value="Bomba de agua">
                </datalist>
                <label>Tipo de mantenimiento
                    <select required>
                        <option value="">Seleccione</option>
                        <option>Preventivo</option>
                        <option>Correctivo</option>
                    </select>
                </label>
                <label>Fecha
                    <input type="date" id="fecha" required>
                </label>
                <label>Hora
                    <input type="time" id="hora" required>
                </label>
                <label class="ancho">Descripción
                    <textarea rows="4" required minlength="10" placeholder="Describa el trabajo realizado"></textarea>
                </label>
                <button type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">send</span>
                    ENVIAR REPORTE
                </button>
            </form>
            <p id="mensajeReporte" class="mensaje"></p>
        </section>
    </main>

    <?php include 'php/pie.php'; ?>
    <script src="js/reportes.js"></script>
</body>

</html>
