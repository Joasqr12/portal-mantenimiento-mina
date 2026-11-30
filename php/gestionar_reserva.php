<?php
// Cambia el estado de una reserva (botones de reservas.php):
//   - aprobar / rechazar: solo el admin, y solo si la reserva está pendiente
//   - cancelar: quien la pidió (o el admin), si está pendiente o aprobada y todavía no empieza
session_start();
require_once 'conexion.php';
require_once 'equipos_funciones.php';    // esAdmin(), tokenValido()
require_once 'reservas_funciones.php';   // hayCruceReserva()

if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}

// Solo por POST y con el token de la sesión (protección CSRF)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !tokenValido($_POST['token'] ?? null)) {
    header('Location: ../reservas.php?error=sin_permiso');
    exit;
}

$id         = (int) ($_POST['id'] ?? 0);
$accion     = $_POST['accion'] ?? '';
$comentario = trim($_POST['comentario'] ?? '');

if (!in_array($accion, ['aprobar', 'rechazar', 'cancelar'], true) || mb_strlen($comentario) > 255) {
    header('Location: ../reservas.php?error=datos_invalidos');
    exit;
}

// Se busca la reserva para revisar quién la pidió y en qué estado está
$consulta = $pdo->prepare('SELECT equipo_id, usuario_id, fecha_inicio, fecha_fin, estado FROM reservas WHERE id = ?');
$consulta->execute([$id]);
$reserva = $consulta->fetch();

if (!$reserva) {
    header('Location: ../reservas.php?error=datos_invalidos');
    exit;
}

if ($accion === 'cancelar') {
    // Solo quien la pidió o el admin
    if (!esAdmin() && (int) $reserva['usuario_id'] !== (int) $_SESSION['usuario_id']) {
        header('Location: ../reservas.php?error=sin_permiso');
        exit;
    }
    // Solo si está pendiente o aprobada y todavía no empieza
    $yaEmpezo = new DateTime($reserva['fecha_inicio']) <= new DateTime();
    if (!in_array($reserva['estado'], ['pendiente', 'aprobada'], true) || $yaEmpezo) {
        header('Location: ../reservas.php?error=no_cancelable');
        exit;
    }
    $nuevoEstado = 'cancelada';
} else {
    // Aprobar y rechazar: solo el admin y solo reservas pendientes
    if (!esAdmin()) {
        header('Location: ../reservas.php?error=sin_permiso');
        exit;
    }
    if ($reserva['estado'] !== 'pendiente') {
        header('Location: ../reservas.php?error=ya_revisada');
        exit;
    }

    if ($accion === 'aprobar') {
        // Se revisa otra vez: el equipo pudo pasar a mantenimiento o aprobarse otra reserva en ese horario
        $estadoEquipo = $pdo->prepare('SELECT estado FROM equipos WHERE id = ?');
        $estadoEquipo->execute([$reserva['equipo_id']]);
        if ($estadoEquipo->fetchColumn() !== 'operativo') {
            header('Location: ../reservas.php?error=equipo');
            exit;
        }
        if (hayCruceReserva($pdo, (int) $reserva['equipo_id'], $reserva['fecha_inicio'], $reserva['fecha_fin'], $id)) {
            header('Location: ../reservas.php?error=cruce');
            exit;
        }
        $nuevoEstado = 'aprobada';
    } else {
        $nuevoEstado = 'rechazada';
    }
}

// El comentario solo lo escribe el admin; si cancela el técnico, se deja el que había
if (esAdmin()) {
    $actualizar = $pdo->prepare('UPDATE reservas SET estado = ?, comentario_admin = ? WHERE id = ?');
    $actualizar->execute([$nuevoEstado, $comentario !== '' ? $comentario : null, $id]);
} else {
    $actualizar = $pdo->prepare('UPDATE reservas SET estado = ? WHERE id = ?');
    $actualizar->execute([$nuevoEstado, $id]);
}

header('Location: ../reservas.php?ok=reserva_actualizada');
exit;
