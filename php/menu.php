<?php
/* =========================================================
   menu.php - Encabezado y menú de navegación de TODAS las páginas
   (así el menú se escribe una sola vez y siempre aparece igual).

   Antes de incluirlo, la página define:  $paginaActual = 'equipos';
   Valores: inicio, equipos, reportes, multimedia, contacto, mensajes, usuarios

   "Mensajes" y "Usuarios" solo se muestran al admin. Esto es solo la parte
   visual: cada página admin debe revisar el rol también en su propio PHP.
   ========================================================= */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$paginaActual  = $paginaActual ?? '';
$esAdmin       = (($_SESSION['rol'] ?? '') === 'admin');
$nombreUsuario = $_SESSION['nombre'] ?? 'Invitado';

// clave => [archivo, icono de Material Symbols, texto del menú]
$opcionesMenu = [
    'inicio'     => ['inicio.php',     'home',        'INICIO'],
    'equipos'    => ['equipos.php',    'precision_manufacturing', 'EQUIPOS'],
    'reportes'   => ['reportes.php',   'assignment',  'REPORTES'],
    'multimedia' => ['multimedia.php', 'perm_media',  'MULTIMEDIA'],
    'contacto'   => ['contacto.php',   'contact_support', 'CONTACTO'],
];
if ($esAdmin) {
    $opcionesMenu['mensajes'] = ['mensajes.php', 'mail',  'MENSAJES'];
    $opcionesMenu['usuarios'] = ['usuarios.php', 'group', 'USUARIOS'];
}
?>
<a class="saltar" href="#contenido">Saltar al contenido</a>

<header>
    <div class="marca">
        <span class="marca-logo"><span class="material-symbols-outlined" aria-hidden="true">engineering</span></span>
        <div>
            <p class="etiqueta">APF3 · GESTIÓN DE MANTENIMIENTO MINA</p>
            <h1>Portal de Mantenimiento</h1>
        </div>
    </div>

    <div class="encabezado-acciones">
        <span class="usuario-chip">
            <span class="material-symbols-outlined" aria-hidden="true">account_circle</span>
            <strong><?= htmlspecialchars($nombreUsuario) ?></strong>
        </span>
        <button type="button" id="btnTema" class="btn-icono" aria-label="Cambiar a tema claro">
            <span class="material-symbols-outlined" aria-hidden="true">light_mode</span>
        </button>
        <a href="php/logout.php" class="btn btn-logout">
            <span class="material-symbols-outlined" aria-hidden="true">logout</span>
            <span class="texto-boton">Cerrar sesión</span>
        </a>
        <button type="button" id="btnMenu" class="btn-icono btn-menu" aria-label="Abrir menú"
            aria-controls="menuPrincipal" aria-expanded="false">
            <span class="material-symbols-outlined" aria-hidden="true">menu</span>
        </button>
    </div>
</header>

<nav id="menuPrincipal" aria-label="Menú principal">
    <?php foreach ($opcionesMenu as $clave => [$archivo, $icono, $texto]): ?>
        <a href="<?= $archivo ?>"<?= $clave === $paginaActual ? ' class="activo" aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined" aria-hidden="true"><?= $icono ?></span>
            <?= $texto ?>
            <?php if ($clave === 'mensajes'): ?>
                <span class="contador" data-contador-mensajes hidden>0</span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>
