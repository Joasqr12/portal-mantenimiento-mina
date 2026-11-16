<?php
require_once 'php/verificar_sesion.php';

$tituloPagina = 'Inicio';
$paginaActual = 'inicio';
$esAdmin = (($_SESSION['rol'] ?? '') === 'admin');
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
            <div class="bienvenida">
                <h2>Bienvenido, <?= htmlspecialchars($_SESSION['nombre'] ?? '') ?></h2>
                <p>Este portal permite consultar equipos, completar reportes técnicos y revisar material de apoyo
                    relacionado con mantenimiento en mina.</p>
            </div>

            <div class="inicio-grid">
                <article>
                    <span class="material-symbols-outlined" aria-hidden="true">precision_manufacturing</span>
                    <h3>Equipos</h3>
                    <p>Consulta los equipos registrados y utiliza filtros básicos.</p>
                    <a href="equipos.php">Ver equipos →</a>
                </article>
                <article>
                    <span class="material-symbols-outlined" aria-hidden="true">assignment</span>
                    <h3>Reportes</h3>
                    <p>Completa un formulario técnico con fecha y hora.</p>
                    <a href="reportes.php">Registrar reporte →</a>
                </article>
                <article>
                    <span class="material-symbols-outlined" aria-hidden="true">perm_media</span>
                    <h3>Multimedia</h3>
                    <p>Revisa material visual de apoyo para mantenimiento.</p>
                    <a href="multimedia.php">Ver material →</a>
                </article>
                <?php if ($esAdmin): ?>
                    <article>
                        <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                        <h3>Mensajes</h3>
                        <p>Revisa las consultas e incidencias enviadas por el personal.</p>
                        <a href="mensajes.php">Abrir bandeja →</a>
                    </article>
                    <article>
                        <span class="material-symbols-outlined" aria-hidden="true">group</span>
                        <h3>Usuarios</h3>
                        <p>Crea técnicos y activa o desactiva sus cuentas.</p>
                        <a href="usuarios.php">Gestionar usuarios →</a>
                    </article>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php include 'php/pie.php'; ?>
</body>

</html>
