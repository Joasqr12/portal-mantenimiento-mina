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
    $nombre = trim($_POST['nombre']);
    $usuario = trim($_POST['usuario']);
    $password = $_POST['password'];

    if (strlen($password) < 6) {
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
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Usuarios</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <!-- Pega aquí tu menú de navegación de inicio.php -->

    <main>
        <h2>Administración de Usuarios</h2>
        <?php if ($mensaje) echo "<p style='color:green;'>$mensaje</p>"; ?>
        <?php if ($error) echo "<p style='color:red;'>$error</p>"; ?>

        <form method="POST" action="usuarios.php">
            <input type="text" name="nombre" placeholder="Nombre completo" required>
            <input type="text" name="usuario" placeholder="Usuario" required>
            <input type="password" name="password" placeholder="Contraseña (mín. 6 caracteres)" minlength="6" required>
            <button type="submit" name="crear">Registrar Técnico</button>
        </form>

        <table border="1" cellpadding="8">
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
                    <td><?= htmlspecialchars($u['estado']) ?></td>
                    <td>
                        <?php if ($u['id'] !== $_SESSION['usuario_id']): ?>
                            <?php if ($u['estado'] === 'activo'): ?>
                                <a href="usuarios.php?id=<?= $u['id'] ?>&accion=desactivar">Desactivar</a>
                            <?php else: ?>
                                <a href="usuarios.php?id=<?= $u['id'] ?>&accion=activar">Activar</a>
                            <?php endif; ?>
                        <?php else: ?>
                            <span>Usuario actual</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</body>
</html>
