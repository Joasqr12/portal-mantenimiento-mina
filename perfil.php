<?php
// Mi perfil: muestra los datos del usuario y permite cambiar su propia contraseña.
// El formulario se procesa en php/cambiar_password.php
require_once 'php/verificar_sesion.php';
require_once 'php/conexion.php';
require_once 'php/equipos_funciones.php';   // tokenCsrf()

$tituloPagina = 'Mi perfil';
$paginaActual = 'perfil';

// Token del formulario (protección CSRF)
$token = tokenCsrf();

// Datos del usuario que inició sesión (el id sale de la sesión, nunca de la URL)
$consulta = $pdo->prepare('SELECT nombre, usuario, rol, fecha_creacion FROM usuarios WHERE id = ?');
$consulta->execute([$_SESSION['usuario_id']]);
$perfil = $consulta->fetch();

// Errores que devuelve php/cambiar_password.php (el éxito lo muestra comun.js con un toast)
$errores = [
    'campos_vacios' => 'Completa todos los campos.',
    'actual'        => 'La contraseña actual no es correcta.',
    'corta'         => 'La nueva contraseña debe tener mínimo 6 caracteres.',
    'no_coinciden'  => 'La nueva contraseña y su confirmación no coinciden.',
    'igual'         => 'La nueva contraseña debe ser distinta de la actual.',
];
$aviso = '';
if (isset($_GET['ok'])) {
    $aviso = 'Contraseña actualizada correctamente.';
} elseif (isset($_GET['error'], $errores[$_GET['error']])) {
    $aviso = $errores[$_GET['error']];
}
$esError = isset($_GET['error']) && $aviso !== '';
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
            <h2>Mi perfil</h2>
            <p>Nombre: <strong><?= htmlspecialchars($perfil['nombre']) ?></strong></p>
            <p>Usuario: <strong><?= htmlspecialchars($perfil['usuario']) ?></strong></p>
            <p>Rol: <strong><?= $perfil['rol'] === 'admin' ? 'Administrador' : 'Técnico' ?></strong></p>
            <p>Registrado desde: <strong><?= htmlspecialchars(substr($perfil['fecha_creacion'], 0, 10)) ?></strong></p>
        </section>

        <section>
            <h2>Cambiar contraseña</h2>
            <form class="formulario" method="POST" action="php/cambiar_password.php" data-validar>
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <label>Contraseña actual
                    <input type="password" name="password_actual" required autocomplete="current-password">
                </label>
                <label>Nueva contraseña
                    <input type="password" name="password_nueva" minlength="6" required
                        placeholder="Mínimo 6 caracteres" autocomplete="new-password">
                </label>
                <label>Confirmar nueva contraseña
                    <input type="password" name="password_confirmar" minlength="6" required autocomplete="new-password">
                </label>
                <button type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">key</span>
                    CAMBIAR CONTRASEÑA
                </button>
            </form>
            <!-- Con data-toast, comun.js también muestra el error como notificación -->
            <p class="mensaje"<?= $esError ? ' data-toast="' . htmlspecialchars($aviso) . '" data-toast-tipo="error"' : '' ?>><?= htmlspecialchars($aviso) ?></p>
        </section>
    </main>

    <?php include 'php/pie.php'; ?>
</body>

</html>
