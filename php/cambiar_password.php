<?php
// Cambia la contraseña del usuario que inició sesión (formulario de perfil.php)
session_start();
require_once 'conexion.php';
require_once 'equipos_funciones.php';   // tokenValido()

// Solo usuarios con sesión iniciada
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}

// Solo por POST (las contraseñas nunca van en la URL)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../perfil.php');
    exit;
}

// Código secreto de la sesión (protección CSRF): otra página no puede enviar el formulario
if (!tokenValido($_POST['token'] ?? null)) {
    header('Location: ../perfil.php?error=sin_permiso');
    exit;
}

// Las contraseñas no se recortan con trim: un espacio también es un carácter válido
$actual     = $_POST['password_actual'] ?? '';
$nueva      = $_POST['password_nueva'] ?? '';
$confirmar  = $_POST['password_confirmar'] ?? '';

// Validaciones en el servidor (el navegador ya validó, pero se puede saltar)
if ($actual === '' || $nueva === '' || $confirmar === '') {
    header('Location: ../perfil.php?error=campos_vacios');
    exit;
}
if (strlen($nueva) < 6) {
    header('Location: ../perfil.php?error=corta');
    exit;
}
if ($nueva !== $confirmar) {
    header('Location: ../perfil.php?error=no_coinciden');
    exit;
}
if ($nueva === $actual) {
    header('Location: ../perfil.php?error=igual');
    exit;
}

// Se trae el hash guardado y se compara con la contraseña actual escrita.
// password_verify sabe comparar texto plano contra el hash de password_hash.
$consulta = $pdo->prepare('SELECT password FROM usuarios WHERE id = ?');
$consulta->execute([$_SESSION['usuario_id']]);
$hashGuardado = $consulta->fetchColumn();

if ($hashGuardado === false || !password_verify($actual, $hashGuardado)) {
    header('Location: ../perfil.php?error=actual');
    exit;
}

// Se guarda el hash de la nueva contraseña (nunca el texto plano)
$nuevoHash = password_hash($nueva, PASSWORD_DEFAULT);
$actualizar = $pdo->prepare('UPDATE usuarios SET password = ? WHERE id = ?');
$actualizar->execute([$nuevoHash, $_SESSION['usuario_id']]);

header('Location: ../perfil.php?ok=password_cambiada');
exit;
