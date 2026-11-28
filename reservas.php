<?php
// Reserva de maquinaria: el técnico pide un equipo por fecha y hora, el admin aprueba o rechaza.
// Formularios: php/guardar_reserva.php (nueva) y php/gestionar_reserva.php (aprobar/rechazar/cancelar)
require_once 'php/verificar_sesion.php';
require_once 'php/conexion.php';
require_once 'php/equipos_funciones.php';    // esAdmin(), tokenCsrf()
require_once 'php/reservas_funciones.php';   // ESTADOS_RESERVA

$tituloPagina = 'Reservas';
$paginaActual = 'reservas';
$admin = esAdmin();
$token = tokenCsrf();
$ahora = date('Y-m-d H:i:s');   // hora de Perú (conexion.php fija America/Lima)

// Solo se pueden reservar equipos operativos
$equiposOperativos = $pdo->query("SELECT id, codigo, nombre FROM equipos WHERE estado = 'operativo' ORDER BY nombre")->fetchAll();

// Agenda: reservas aprobadas que todavía no terminan (todos la ven, así se evitan cruces)
$consulta = $pdo->prepare("SELECT r.fecha_inicio, r.fecha_fin, e.codigo, e.nombre AS equipo, u.nombre AS usuario
                           FROM reservas r
                           JOIN equipos e ON e.id = r.equipo_id
                           JOIN usuarios u ON u.id = r.usuario_id
                           WHERE r.estado = 'aprobada' AND r.fecha_fin > ?
                           ORDER BY r.fecha_inicio");
$consulta->execute([$ahora]);
$agenda = $consulta->fetchAll();

// Lista de reservas: el admin ve todas (con filtro por estado); el técnico solo las suyas
$fEstado = $_GET['f_estado'] ?? '';
$condiciones = [];
$parametros  = [];
if (!$admin) {
    $condiciones[] = 'r.usuario_id = ?';
    $parametros[]  = $_SESSION['usuario_id'];
}
if (isset(ESTADOS_RESERVA[$fEstado])) {
    $condiciones[] = 'r.estado = ?';
    $parametros[]  = $fEstado;
}
$where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';

$consulta = $pdo->prepare("SELECT r.id, r.usuario_id, r.fecha_inicio, r.fecha_fin, r.motivo, r.estado, r.comentario_admin,
                                  e.codigo, e.nombre AS equipo, u.nombre AS usuario
                           FROM reservas r
                           JOIN equipos e ON e.id = r.equipo_id
                           JOIN usuarios u ON u.id = r.usuario_id
                           $where
                           ORDER BY r.fecha_solicitud DESC, r.id DESC");
$consulta->execute($parametros);
$reservas = $consulta->fetchAll();

// Errores propios de esta página (sin_permiso y datos_invalidos ya los muestra comun.js)
$errores = [
    'campos_vacios' => 'Completa todos los campos.',
    'motivo'        => 'El motivo admite hasta 255 caracteres.',
    'fechas'        => 'La fecha u hora no es válida.',
    'orden'         => 'La fecha de fin debe ser posterior a la de inicio.',
    'pasado'        => 'No se puede reservar en una fecha que ya pasó.',
    'equipo'        => 'Ese equipo no está operativo, no se puede reservar.',
    'cruce'         => 'Ese equipo ya tiene una reserva aprobada en ese horario.',
    'no_cancelable' => 'Esa reserva ya no se puede cancelar.',
    'ya_revisada'   => 'Esa reserva ya fue revisada.',
];
$aviso = $errores[$_GET['error'] ?? ''] ?? '';

// Fecha y hora con formato corto: 2026-11-30 08:00
function fechaCorta(string $fecha): string
{
    return substr($fecha, 0, 16);
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <?php include 'php/head.php'; ?>
    <!-- Botones chicos de la tabla (btn-chico, btn-peligro), los mismos de equipos -->
    <link rel="stylesheet" href="css/equipos.css">
</head>

<body>
    <?php include 'php/menu.php'; ?>

    <main id="contenido">
        <section>
            <h2>Reservar maquinaria</h2>
            <p>Elige un equipo operativo y el horario. La reserva queda pendiente hasta que el administrador la apruebe.</p>

            <form class="formulario" method="POST" action="php/guardar_reserva.php" data-validar>
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <label>Equipo
                    <select name="equipo_id" required>
                        <option value="">Seleccione</option>
                        <?php foreach ($equiposOperativos as $eq): ?>
                            <option value="<?= $eq['id'] ?>"><?= htmlspecialchars($eq['codigo'] . ' - ' . $eq['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Motivo
                    <input type="text" name="motivo" maxlength="255" required placeholder="Ej.: perforación en el nivel 420">
                </label>
                <!-- datetime-local: fecha y hora en un solo campo; min evita elegir el pasado -->
                <label>Desde
                    <input type="datetime-local" name="fecha_inicio" min="<?= date('Y-m-d\TH:i') ?>" required>
                </label>
                <label>Hasta
                    <input type="datetime-local" name="fecha_fin" min="<?= date('Y-m-d\TH:i') ?>" required>
                </label>
                <button type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">event_available</span>
                    SOLICITAR RESERVA
                </button>
            </form>
            <!-- Con data-toast, comun.js también muestra el error como notificación -->
            <p class="mensaje"<?= $aviso !== '' ? ' data-toast="' . htmlspecialchars($aviso) . '" data-toast-tipo="error"' : '' ?>><?= htmlspecialchars($aviso) ?></p>
        </section>

        <section>
            <h2>Agenda de equipos</h2>
            <p>Reservas aprobadas que todavía no terminan. En esos horarios el equipo no está disponible.</p>
            <?php if (count($agenda) === 0): ?>
                <p>No hay reservas aprobadas próximas.</p>
            <?php else: ?>
                <div class="tabla-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Equipo</th>
                                <th>Desde</th>
                                <th>Hasta</th>
                                <th>Reservado por</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($agenda as $a): ?>
                                <tr>
                                    <td><?= htmlspecialchars($a['codigo'] . ' - ' . $a['equipo']) ?></td>
                                    <td><?= fechaCorta($a['fecha_inicio']) ?></td>
                                    <td><?= fechaCorta($a['fecha_fin']) ?></td>
                                    <td><?= htmlspecialchars($a['usuario']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section>
            <h2><?= $admin ? 'Todas las reservas' : 'Mis reservas' ?></h2>

            <!-- Filtro por estado (GET, queda en la URL) -->
            <form method="GET" action="reservas.php" class="filtros">
                <select name="f_estado" aria-label="Filtrar por estado">
                    <option value="">Todos los estados</option>
                    <?php foreach (ESTADOS_RESERVA as $valor => [$texto, $clase]): ?>
                        <option value="<?= $valor ?>"<?= $valor === $fEstado ? ' selected' : '' ?>><?= $texto ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">filter_alt</span>
                    FILTRAR
                </button>
            </form>

            <?php if (count($reservas) === 0): ?>
                <p>No hay reservas para mostrar.</p>
            <?php else: ?>
                <div class="tabla-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Equipo</th>
                                <?php if ($admin): ?><th>Solicitante</th><?php endif; ?>
                                <th>Desde</th>
                                <th>Hasta</th>
                                <th>Motivo</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservas as $r): ?>
                                <?php
                                [$textoEstado, $claseEstado] = ESTADOS_RESERVA[$r['estado']];
                                // Se puede cancelar si está pendiente o aprobada y todavía no empieza
                                $cancelable = in_array($r['estado'], ['pendiente', 'aprobada'], true) && $r['fecha_inicio'] > $ahora;
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['codigo'] . ' - ' . $r['equipo']) ?></td>
                                    <?php if ($admin): ?><td><?= htmlspecialchars($r['usuario']) ?></td><?php endif; ?>
                                    <td><?= fechaCorta($r['fecha_inicio']) ?></td>
                                    <td><?= fechaCorta($r['fecha_fin']) ?></td>
                                    <td>
                                        <?= htmlspecialchars($r['motivo']) ?>
                                        <?php if ($r['comentario_admin'] !== null): ?>
                                            <div class="respuesta-admin">
                                                <small>Comentario del administrador</small>
                                                <p><?= htmlspecialchars($r['comentario_admin']) ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="estado <?= $claseEstado ?>"><?= $textoEstado ?></span></td>
                                    <td>
                                        <?php if ($admin && $r['estado'] === 'pendiente'): ?>
                                            <!-- Dos botones en un mismo formulario: el que se presiona manda su "accion" -->
                                            <form method="POST" action="php/gestionar_reserva.php" class="acciones-tabla">
                                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                                                <input type="text" name="comentario" maxlength="255" placeholder="Comentario (opcional)" aria-label="Comentario para la reserva">
                                                <button type="submit" name="accion" value="aprobar" class="btn btn-chico">
                                                    <span class="material-symbols-outlined" aria-hidden="true">check</span>Aprobar
                                                </button>
                                                <button type="submit" name="accion" value="rechazar" class="btn btn-chico btn-peligro">
                                                    <span class="material-symbols-outlined" aria-hidden="true">close</span>Rechazar
                                                </button>
                                            </form>
                                        <?php elseif ($cancelable && ($admin || (int) $r['usuario_id'] === (int) $_SESSION['usuario_id'])): ?>
                                            <form method="POST" action="php/gestionar_reserva.php"
                                                onsubmit="return confirm('¿Cancelar esta reserva?');">
                                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                                                <button type="submit" name="accion" value="cancelar" class="btn btn-chico btn-secundario">
                                                    <span class="material-symbols-outlined" aria-hidden="true">event_busy</span>Cancelar
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php include 'php/pie.php'; ?>
</body>

</html>
