<?php
require_once 'php/verificar_sesion.php';
require_once 'php/conexion.php';

// Seguridad: Validar rol también en PHP
if ($_SESSION['rol'] !== 'admin') {
    header("Location: inicio.php");
    exit;
}

$mensaje = '';
$error = '';

// Crear técnico
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear'])) {
    $nombre = trim($_POST['nombre'] ?? '');
    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validación en el servidor: nombre y usuario no pueden quedar vacíos
    if ($nombre === '' || $usuario === '') {
        $error = "Completa el nombre y el usuario.";
    } elseif (mb_strlen($nombre) > 100 || mb_strlen($usuario) > 50) {
        // Tamaño de las columnas en la BD (con MySQL estricto, pasarse daría un error fatal)
        $error = "El nombre admite hasta 100 caracteres y el usuario hasta 50.";
    } elseif (strlen($password) < 6) {
        $error = "La contraseña debe tener mínimo 6 caracteres.";
    } else {
        $check = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = ?");
        $check->execute([$usuario]);
        if ($check->rowCount() > 0) {
            $error = "Ese nombre de usuario ya existe.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, usuario, password, rol, estado) VALUES (?, ?, ?, 'tecnico', 'activo')");
            $stmt->execute([$nombre, $usuario, $hash]);
            $mensaje = "Técnico creado con éxito.";
        }
    }
}

// Activar o desactivar
if (isset($_GET['accion']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($id !== $_SESSION['usuario_id']) {
        $nuevo_estado = ($_GET['accion'] === 'activar') ? 'activo' : 'inactivo';
        $stmt = $pdo->prepare("UPDATE usuarios SET estado = ? WHERE id = ?");
        $stmt->execute([$nuevo_estado, $id]);
        header("Location: usuarios.php");
        exit;
    }
}

// Listar usuarios
$usuarios = $pdo->query("SELECT id, nombre, usuario, rol, estado FROM usuarios ORDER BY id DESC")->fetchAll();

// Datos para el menú compartido (php/head.php y php/menu.php)
$tituloPagina = 'Usuarios';
$paginaActual = 'usuarios';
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
            <h2>Administración de usuarios</h2>

            <!-- Los avisos se muestran como toast (js/comun.js lee data-toast) -->
            <?php if ($mensaje): ?>
                <p class="mensaje" data-toast="<?= htmlspecialchars($mensaje) ?>" data-toast-tipo="exito"><?= htmlspecialchars($mensaje) ?></p>
            <?php endif; ?>
            <?php if ($error): ?>
                <p class="mensaje" data-toast="<?= htmlspecialchars($error) ?>" data-toast-tipo="error"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <form method="POST" action="usuarios.php" class="formulario" data-validar>
                <label>Nombre completo
                    <input type="text" name="nombre" placeholder="Nombre completo" maxlength="100" required>
                </label>
                <label>Usuario
                    <input type="text" name="usuario" placeholder="Usuario" maxlength="50" required>
                </label>
                <label>Contraseña
                    <input type="password" name="password" placeholder="Mínimo 6 caracteres" minlength="6" required>
                </label>
                <button type="submit" name="crear">Registrar técnico</button>
            </form>

            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Usuario</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): ?>
                            <tr>
                                <td><?= htmlspecialchars($u['nombre']) ?></td>
                                <td><?= htmlspecialchars($u['usuario']) ?></td>
                                <td><?= htmlspecialchars($u['rol']) ?></td>
                                <td><span class="estado estado-<?= $u['estado'] === 'activo' ? 'activo' : 'inactivo' ?>"><?= htmlspecialchars($u['estado']) ?></span></td>
                                <td>
                                    <?php if ($u['id'] !== $_SESSION['usuario_id']): ?>
                                        <?php if ($u['estado'] === 'activo'): ?>
                                            <a class="btn secundario" href="usuarios.php?id=<?= $u['id'] ?>&amp;accion=desactivar">Desactivar</a>
                                        <?php else: ?>
                                            <a class="btn secundario" href="usuarios.php?id=<?= $u['id'] ?>&amp;accion=activar">Activar</a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span>Usuario actual</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <?php include 'php/pie.php'; ?>
</body>

</html>
