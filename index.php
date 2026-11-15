<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portal web de mantenimiento mina">
    <title>Login - Mantenimiento Mina</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body class="login-page">
    <main class="login-box">
        <p class="etiqueta">GESTIÓN DE MANTENIMIENTO MINA</p>
        <h1>Inicio de sesión</h1>
        <p>Acceso para personal técnico.</p>
        <form action="php/procesar_login.php" method="POST">

            <input id="usuario" type="text"
                required><label>Contraseña</label>
                <input id="clave" type="password" required>
                <button type="submit">INGRESAR</button>
            </form>
        <p id="mensajeLogin" class="mensaje"></p>
        <small>Usuario de prueba: admin · Contraseña: admin</small>
    </main>
    <script src="js/login.js"></script>
</body>

</html>