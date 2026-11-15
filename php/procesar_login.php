<?php
session_start();
require_once 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($usuario) || empty($password)) {
        header("Location: ../index.php?error=vacios");
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, nombre, usuario, password, rol, estado FROM usuarios WHERE usuario = ?");
    $stmt->execute([$usuario]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if ($user['estado'] !== 'activo') {
            header("Location: ../index.php?error=inactivo");
            exit;
        }

        session_regenerate_id(true);

        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['nombre']     = $user['nombre'];
        $_SESSION['rol']        = $user['rol'];

        header("Location: ../inicio.php");
        exit;
    } else {
        header("Location: ../index.php?error=incorrecto");
        exit;
    }
}
?>
