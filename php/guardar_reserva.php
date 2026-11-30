<?php
// Guarda una solicitud de reserva de maquinaria (formulario de reservas.php).
// Queda "pendiente" hasta que el admin la apruebe o la rechace.
session_start();
require_once 'conexion.php';
require_once 'equipos_funciones.php';    // tokenValido()
require_once 'reservas_funciones.php';   // hayCruceReserva()

// Solo usuarios con sesión iniciada
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}

// Solo por POST y con el token de la sesión (protección CSRF)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !tokenValido($_POST['token'] ?? null)) {
    header('Location: ../reservas.php?error=sin_permiso');
    exit;
}

$equipoId = (int) ($_POST['equipo_id'] ?? 0);
$inicio   = trim($_POST['fecha_inicio'] ?? '');   // llega como 2026-11-30T08:00 (input datetime-local)
$fin      = trim($_POST['fecha_fin'] ?? '');
$motivo   = trim($_POST['motivo'] ?? '');

// Campos vacíos
if ($equipoId <= 0 || $inicio === '' || $fin === '' || $motivo === '') {
    header('Location: ../reservas.php?error=campos_vacios');
    exit;
}

// La columna motivo admite hasta 255 caracteres
if (mb_strlen($motivo) > 255) {
    header('Location: ../reservas.php?error=motivo');
    exit;
}

// Las fechas deben existir de verdad y tener el formato del input datetime-local
$fInicio = DateTime::createFromFormat('Y-m-d\TH:i', $inicio);
$fFin    = DateTime::createFromFormat('Y-m-d\TH:i', $fin);
if (!$fInicio || $fInicio->format('Y-m-d\TH:i') !== $inicio || !$fFin || $fFin->format('Y-m-d\TH:i') !== $fin) {
    header('Location: ../reservas.php?error=fechas');
    exit;
}

// El fin debe ser después del inicio, y no se puede reservar en el pasado
if ($fFin <= $fInicio) {
    header('Location: ../reservas.php?error=orden');
    exit;
}
if ($fInicio < new DateTime()) {
    header('Location: ../reservas.php?error=pasado');
    exit;
}

// Solo se reservan equipos que existen y están operativos
$consulta = $pdo->prepare('SELECT estado FROM equipos WHERE id = ?');
$consulta->execute([$equipoId]);
if ($consulta->fetchColumn() !== 'operativo') {
    header('Location: ../reservas.php?error=equipo');
    exit;
}

// Formato que entiende MySQL para DATETIME
$inicioBd = $fInicio->format('Y-m-d H:i:s');
$finBd    = $fFin->format('Y-m-d H:i:s');

// No se acepta si choca con una reserva ya aprobada de ese equipo
if (hayCruceReserva($pdo, $equipoId, $inicioBd, $finBd)) {
    header('Location: ../reservas.php?error=cruce');
    exit;
}

// El usuario se toma de la sesión, nunca del formulario
$insertar = $pdo->prepare('INSERT INTO reservas (equipo_id, usuario_id, fecha_inicio, fecha_fin, motivo) VALUES (?, ?, ?, ?, ?)');
$insertar->execute([$equipoId, $_SESSION['usuario_id'], $inicioBd, $finBd, $motivo]);

header('Location: ../reservas.php?ok=reserva_guardada');
exit;
