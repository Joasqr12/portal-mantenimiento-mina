<?php
// Guarda un reporte técnico y actualiza el estado del equipo
session_start();
require_once 'conexion.php';
require_once 'equipos_funciones.php';   // tokenValido()

// Solo usuarios con sesión iniciada pueden registrar reportes
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../reportes.php');
    exit;
}

// Código secreto de la sesión (protección CSRF): otra página no puede enviar el formulario
if (!tokenValido($_POST['token'] ?? null)) {
    header('Location: ../reportes.php?error=sin_permiso');
    exit;
}

// El técnico se toma de la sesión, nunca del formulario
$usuario_id     = $_SESSION['usuario_id'];
$equipo_id      = (int) ($_POST['equipo_id'] ?? 0);
$titulo         = trim($_POST['titulo'] ?? '');
$tipo           = trim($_POST['tipo'] ?? '');
$fecha          = trim($_POST['fecha'] ?? '');
$hora           = trim($_POST['hora'] ?? '');
$descripcion    = trim($_POST['descripcion'] ?? '');
$estado_reporte = trim($_POST['estado_reporte'] ?? '');
$estado_equipo  = trim($_POST['estado_equipo'] ?? '');

// Valores permitidos (los mismos del SQL)
$tipos_validos           = ['Preventivo', 'Correctivo'];
$estados_reporte_validos = ['pendiente', 'en_proceso', 'resuelto'];
$estados_equipo_validos  = ['operativo', 'mantenimiento', 'fuera_de_servicio'];

// Campos vacíos
if ($equipo_id <= 0 || $titulo === '' || $tipo === '' || $fecha === '' || $hora === ''
    || $descripcion === '' || $estado_reporte === '' || $estado_equipo === '') {
    header('Location: ../reportes.php?error=campos_vacios');
    exit;
}

// La columna titulo admite hasta 150 caracteres
if (mb_strlen($titulo) > 150) {
    header('Location: ../reportes.php?error=titulo');
    exit;
}

// Fecha (AAAA-MM-DD) y hora (HH:MM) deben existir de verdad, por ejemplo 2026-02-30 no pasa
$f = DateTime::createFromFormat('Y-m-d', $fecha);
$h = DateTime::createFromFormat('H:i', $hora);
if (!$f || $f->format('Y-m-d') !== $fecha || !$h || $h->format('H:i') !== $hora) {
    header('Location: ../reportes.php?error=fecha');
    exit;
}

// Solo se aceptan valores de la lista
if (!in_array($tipo, $tipos_validos, true)
    || !in_array($estado_reporte, $estados_reporte_validos, true)
    || !in_array($estado_equipo, $estados_equipo_validos, true)) {
    header('Location: ../reportes.php?error=valores');
    exit;
}

// Las dos consultas van en una transacción: se guardan las dos o ninguna
try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('INSERT INTO reportes (equipo_id, usuario_id, titulo, tipo, fecha, hora, descripcion, estado)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$equipo_id, $usuario_id, $titulo, $tipo, $fecha, $hora, $descripcion, $estado_reporte]);

    $stmt = $pdo->prepare('UPDATE equipos SET estado = ? WHERE id = ?');
    $stmt->execute([$estado_equipo, $equipo_id]);

    $pdo->commit();
} catch (PDOException $e) {
    // Si algo falla (por ejemplo, un equipo que no existe) se deshace todo
    $pdo->rollBack();
    header('Location: ../reportes.php?error=guardar');
    exit;
}

header('Location: ../reportes.php?ok=reporte_guardado');
exit;
