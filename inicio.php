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
        </div><button type="button" onclick="window.location.href='php/logout.php'" class="btn-logout">Cerrar sesión</button>
    </header>
    <nav><a  href="inicio.php" class="activo">INICIO</a><a href="equipos.php" class="">EQUIPOS</a><a
            href="reportes.php" class="">REPORTES</a><a href="multimedia.php" class="">MULTIMEDIA</a><a
            href="contacto.php" class="">CONTACTO</a>
            </nav>
              <?php if ($_SESSION['rol'] === 'admin'): ?>
                
                     <li><a href="usuarios.php"class="btn-usuarios">Usuarios</a></li>
               <?php endif; ?>
             

            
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