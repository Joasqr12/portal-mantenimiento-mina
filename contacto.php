<?php
require_once 'php/verificar_sesion.php';

$tituloPagina = 'Contacto';
$paginaActual = 'contacto';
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
            <h2>Contacto</h2>
            <p>Formulario básico para enviar una consulta al área de mantenimiento.</p>
            <form id="contactoForm" class="formulario" data-validar>
                <label>Nombre
                    <input type="text" required>
                </label>
                <label>Correo
                    <input type="email" required>
                </label>
                <label class="ancho">Mensaje
                    <textarea rows="5" required minlength="10"></textarea>
                </label>
                <button type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">send</span>
                    ENVIAR
                </button>
            </form>
            <p id="mensajeContacto" class="mensaje"></p>
        </section>
    </main>

    <?php include 'php/pie.php'; ?>
    <script src="js/contacto.js"></script>
</body>

</html>
