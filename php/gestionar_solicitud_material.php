<?php
// El admin cambia el estado de una solicitud de material (botones de materiales.php):
//   - aprobar: solo si está pendiente y hay stock; descuenta el stock
//   - rechazar: solo si está pendiente
//   - entregar: solo si ya fue aprobada
session_start();
require_once 'conexion.php';
require_once 'equipos_funciones.php';   // esAdmin(), tokenValido()

if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}

// Solo el admin, por POST y con token válido
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !esAdmin() || !tokenValido($_POST['token'] ?? null)) {
    header('Location: ../materiales.php?error=sin_permiso');
    exit;
}

$id         = (int) ($_POST['id'] ?? 0);
$accion     = $_POST['accion'] ?? '';
$comentario = trim($_POST['comentario'] ?? '');

if (!in_array($accion, ['aprobar', 'rechazar', 'entregar'], true) || mb_strlen($comentario) > 255) {
    header('Location: ../materiales.php?error=datos_invalidos');
    exit;
}

$consulta = $pdo->prepare('SELECT material_id, cantidad, estado FROM solicitudes_material WHERE id = ?');
$consulta->execute([$id]);
$solicitud = $consulta->fetch();

if (!$solicitud) {
    header('Location: ../materiales.php?error=datos_invalidos');
    exit;
}

// Desde qué estado se puede hacer cada acción, y a qué estado pasa
$reglas = [
    'aprobar'  => ['pendiente', 'aprobada'],
    'rechazar' => ['pendiente', 'rechazada'],
    'entregar' => ['aprobada',  'entregada'],
];
[$estadoNecesario, $nuevoEstado] = $reglas[$accion];

if ($solicitud['estado'] !== $estadoNecesario) {
    header('Location: ../materiales.php?error=estado');
    exit;
}

// El comentario se cambia solo si el admin escribió uno (al entregar no se borra el anterior)
$sqlComentario = $comentario !== '' ? ', comentario_admin = ?' : '';
$parametros    = $comentario !== '' ? [$nuevoEstado, $comentario, $id] : [$nuevoEstado, $id];

try {
    // Descontar stock y cambiar el estado van juntos: se guardan los dos o ninguno
    $pdo->beginTransaction();

    if ($accion === 'aprobar') {
        // Se descuenta SOLO si alcanza (stock >= cantidad). Si no alcanza, no se cambia ninguna fila.
        // Hacerlo en un solo UPDATE evita que dos aprobaciones a la vez dejen el stock en negativo
        $descontar = $pdo->prepare('UPDATE materiales SET stock = stock - ? WHERE id = ? AND stock >= ?');
        $descontar->execute([$solicitud['cantidad'], $solicitud['material_id'], $solicitud['cantidad']]);

        if ($descontar->rowCount() === 0) {
            $pdo->rollBack();
            header('Location: ../materiales.php?error=sin_stock');
            exit;
        }
    }

    $actualizar = $pdo->prepare("UPDATE solicitudes_material SET estado = ? $sqlComentario WHERE id = ?");
    $actualizar->execute($parametros);

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    header('Location: ../materiales.php?error=guardar');
    exit;
}

header('Location: ../materiales.php?ok=solicitud_actualizada');
exit;
