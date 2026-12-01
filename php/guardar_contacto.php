<?php
// Procesa el formulario de contacto y lo guarda en la tabla contactos
session_start();
require_once 'conexion.php';
require_once 'equipos_funciones.php';   // tokenValido()

// Solo usuarios con sesión iniciada pueden enviar mensajes
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}

// Solo se acepta el envío por POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../contacto.php');
    exit;
}

// Código secreto de la sesión (protección CSRF): otra página no puede enviar el formulario
if (!tokenValido($_POST['token'] ?? null)) {
    header('Location: ../contacto.php?error=sin_permiso');
    exit;
}

// El nombre se toma de la sesión, no del formulario
$nombre  = $_SESSION['nombre'];
$correo  = trim($_POST['correo'] ?? '');
$asunto  = trim($_POST['asunto'] ?? '');
$mensaje = trim($_POST['mensaje'] ?? '');

$asuntos_validos = ['Consulta', 'Incidencia', 'Sugerencia'];

// Validaciones en el servidor
if ($correo === '' || $asunto === '' || $mensaje === '') {
    header('Location: ../contacto.php?error=campos_vacios');
    exit;
}
// La columna correo admite hasta 100 caracteres
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 100) {
    header('Location: ../contacto.php?error=correo');
    exit;
}
if (!in_array($asunto, $asuntos_validos, true)) {
    header('Location: ../contacto.php?error=asunto');
    exit;
}

// Inserción con consulta preparada (evita inyección SQL).
// usuario_id (de la sesión) sirve para que el usuario vea luego la respuesta del admin en contacto.php
$stmt = $pdo->prepare('INSERT INTO contactos (nombre, correo, asunto, mensaje, usuario_id) VALUES (?, ?, ?, ?, ?)');
$stmt->execute([$nombre, $correo, $asunto, $mensaje, $_SESSION['usuario_id']]);

header('Location: ../contacto.php?ok=mensaje_enviado');
exit;
