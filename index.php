<?php
// Página de login: no usa el menú porque aún no hay sesión iniciada.
$tituloPagina = 'Login';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <?php include 'php/head.php'; ?>
</head>

<body class="login-page">
    <main class="login-box">
        <span class="marca-logo"><span class="material-symbols-outlined" aria-hidden="true">engineering</span></span>
        <p class="etiqueta">GESTIÓN DE MANTENIMIENTO MINA</p>
        <h1>Inicio de sesión</h1>
        <p>Acceso para personal técnico.</p>

        <form action="php/procesar_login.php" method="POST" data-validar>
            <div class="campo">
                <label for="usuario">Usuario</label>
                <input id="usuario" name="usuario" type="text" autocomplete="username" required>
            </div>

            <div class="campo">
                <label for="password">Contraseña</label>
                <div class="campo-clave">
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                    <button type="button" class="btn-icono ver-clave" data-campo="password" aria-label="Mostrar contraseña">
                        <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                    </button>
                </div>
            </div>

            <button type="submit">
                <span class="material-symbols-outlined" aria-hidden="true">login</span>
                INGRESAR
            </button>
        </form>

        <!-- Aquí js/comun.js escribe el error del login (?error=incorrecto, inactivo o vacios) -->
        <p id="mensajeLogin" class="mensaje" role="status"></p>
        <small>Usuario de prueba: admin · Contraseña: password</small>
    </main>

    <script src="js/toast.js"></script>
    <script src="js/validacion.js"></script>
    <script src="js/comun.js"></script>
</body>

</html>
