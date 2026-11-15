<?php require_once 'php/verificar_sesion.php'; ?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portal web de mantenimiento mina">
    <title>Inicio - Mantenimiento Mina</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>
    <header>
        <div>
            <p class="etiqueta">APF2 · GESTIÓN DE MANTENIMIENTO MINA</p>
            <h1>Portal de Mantenimiento</h1>
        </div><button id="salir" class="secundario">Cerrar sesión</button>
    </header>
    <nav><a  href="inicio.html" class="activo">INICIO</a><a href="equipos.html" class="">EQUIPOS</a><a
            href="reportes.html" class="">REPORTES</a><a href="multimedia.html" class="">MULTIMEDIA</a><a
            href="contacto.html" class="">CONTACTO</a>
              <?php if ($_SESSION['rol'] === 'admin'): ?>
                     <li><a href="usuarios.php">Usuarios</a></li>
               <?php endif; ?>
               <li><a href="php/logout.php">Cerrar sesión</a></li>

            </nav>
    <main>
        <section>
            <h2>Inicio</h2>
            <p>Este portal permite consultar equipos, completar reportes técnicos y revisar material de apoyo
                relacionado con mantenimiento en mina.</p>
            <div class="inicio-grid">
                <article>
                    <h3>Equipos</h3>
                    <p>Consulta los equipos registrados y utiliza filtros básicos.</p>
                </article>
                <article>
                    <h3>Reportes</h3>
                    <p>Completa un formulario técnico con fecha y hora.</p>
                </article>
                <article>
                    <h3>Multimedia</h3>
                    <p>Revisa material visual de apoyo para mantenimiento.</p>
                </article>
            </div>
        </section>
    </main>
    <footer>
        <p>Proyecto académico · Taller de Programación Web · 2026</p>
    </footer>
    <script src="js/comun.js"></script>
</body>

</html>