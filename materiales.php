<?php
// Solicitud de materiales: el técnico pide un material del catálogo, el admin aprueba (descuenta stock),
// rechaza o marca como entregado, y administra el catálogo.
// Formularios: php/guardar_solicitud_material.php, php/gestionar_solicitud_material.php, php/gestionar_material.php
require_once 'php/verificar_sesion.php';
require_once 'php/conexion.php';
require_once 'php/equipos_funciones.php';     // esAdmin(), tokenCsrf()
require_once 'php/materiales_funciones.php';  // ESTADOS_SOLICITUD, UNIDADES_MATERIAL

$tituloPagina = 'Materiales';
$paginaActual = 'materiales';
$admin = esAdmin();
$token = tokenCsrf();

// Catálogo con el stock actual
$materiales = $pdo->query('SELECT id, nombre, unidad, stock FROM materiales ORDER BY nombre')->fetchAll();

// Equipos para el campo opcional "¿Para qué equipo?"
$equipos = $pdo->query('SELECT id, codigo, nombre FROM equipos ORDER BY nombre')->fetchAll();

// Solicitudes: el admin ve todas (con filtro por estado); el técnico solo las suyas
$fEstado = $_GET['f_estado'] ?? '';
$condiciones = [];
$parametros  = [];
if (!$admin) {
    $condiciones[] = 's.usuario_id = ?';
    $parametros[]  = $_SESSION['usuario_id'];
}
if (isset(ESTADOS_SOLICITUD[$fEstado])) {
    $condiciones[] = 's.estado = ?';
    $parametros[]  = $fEstado;
}
$where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';

// LEFT JOIN con equipos porque equipo_id puede ser NULL (solicitud que no es para un equipo)
$consulta = $pdo->prepare("SELECT s.id, s.cantidad, s.motivo, s.estado, s.comentario_admin, s.fecha_solicitud,
                                  m.nombre AS material, m.unidad, m.stock,
                                  e.codigo AS equipo_codigo, u.nombre AS usuario
                           FROM solicitudes_material s
                           JOIN materiales m ON m.id = s.material_id
                           JOIN usuarios u ON u.id = s.usuario_id
                           LEFT JOIN equipos e ON e.id = s.equipo_id
                           $where
                           ORDER BY s.fecha_solicitud DESC, s.id DESC");
$consulta->execute($parametros);
$solicitudes = $consulta->fetchAll();

// Errores propios de esta página (sin_permiso, datos_invalidos y error_servidor ya los muestra comun.js)
$errores = [
    'campos_vacios'     => 'Completa todos los campos.',
    'cantidad'          => 'La cantidad debe ser un número entero mayor que 0.',
    'motivo'            => 'El motivo admite hasta 255 caracteres.',
    'sin_stock'         => 'No hay stock suficiente de ese material.',
    'estado'            => 'Esa solicitud ya no se puede cambiar a ese estado.',
    'guardar'           => 'No se pudo guardar. Inténtalo otra vez.',
    'material'          => 'Revisa el nombre (hasta 100 caracteres), la unidad y el stock del material.',
    'material_repetido' => 'Ya existe un material con ese nombre.',
];
$aviso = $errores[$_GET['error'] ?? ''] ?? '';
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
            <h2>Solicitar material</h2>
            <p>La solicitud queda pendiente hasta que el administrador la apruebe. El stock se descuenta al aprobarla.</p>

            <form class="formulario" method="POST" action="php/guardar_solicitud_material.php" data-validar>
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <label>Material
                    <select name="material_id" required>
                        <option value="">Seleccione</option>
                        <?php foreach ($materiales as $mat): ?>
                            <!-- Sin stock no se puede elegir (disabled) -->
                            <option value="<?= $mat['id'] ?>"<?= $mat['stock'] <= 0 ? ' disabled' : '' ?>>
                                <?= htmlspecialchars($mat['nombre']) ?> (stock: <?= $mat['stock'] ?> <?= htmlspecialchars($mat['unidad']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Cantidad
                    <input type="number" name="cantidad" min="1" step="1" required>
                </label>
                <label>¿Para qué equipo? (opcional)
                    <select name="equipo_id">
                        <option value="">Ninguno en particular</option>
                        <?php foreach ($equipos as $eq): ?>
                            <option value="<?= $eq['id'] ?>"><?= htmlspecialchars($eq['codigo'] . ' - ' . $eq['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Motivo
                    <input type="text" name="motivo" maxlength="255" required placeholder="Ej.: cambio de aceite programado">
                </label>
                <button type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">inventory_2</span>
                    SOLICITAR MATERIAL
                </button>
            </form>
            <!-- Con data-toast, comun.js también muestra el error como notificación -->
            <p class="mensaje"<?= $aviso !== '' ? ' data-toast="' . htmlspecialchars($aviso) . '" data-toast-tipo="error"' : '' ?>><?= htmlspecialchars($aviso) ?></p>
        </section>

        <section>
            <h2>Catálogo de materiales</h2>
            <?php if (count($materiales) === 0): ?>
                <p>Todavía no hay materiales registrados.</p>
            <?php else: ?>
                <div class="tabla-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Material</th>
                                <th>Stock</th>
                                <th>Unidad</th>
                                <?php if ($admin): ?><th>Sumar stock</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($materiales as $mat): ?>
                                <tr>
                                    <td><?= htmlspecialchars($mat['nombre']) ?></td>
                                    <!-- Stock en 0 se marca en rojo -->
                                    <td><?= $mat['stock'] > 0 ? $mat['stock'] : '<span class="estado estado-inactivo">0</span>' ?></td>
                                    <td><?= htmlspecialchars($mat['unidad']) ?></td>
                                    <?php if ($admin): ?>
                                        <td>
                                            <form method="POST" action="php/gestionar_material.php" class="acciones-tabla">
                                                <input type="hidden" name="accion" value="sumar">
                                                <input type="hidden" name="id" value="<?= $mat['id'] ?>">
                                                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                                                <input type="number" name="cantidad" min="1" step="1" required class="campo-cantidad"
                                                    aria-label="Cantidad a sumar de <?= htmlspecialchars($mat['nombre']) ?>">
                                                <button type="submit" class="btn btn-chico btn-secundario">
                                                    <span class="material-symbols-outlined" aria-hidden="true">add</span>Sumar
                                                </button>
                                            </form>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if ($admin): ?>
                <h3>Agregar material al catálogo</h3>
                <form class="formulario" method="POST" action="php/gestionar_material.php" data-validar>
                    <input type="hidden" name="accion" value="crear">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                    <label>Nombre
                        <input type="text" name="nombre" maxlength="100" required>
                    </label>
                    <label>Unidad
                        <select name="unidad" required>
                            <option value="">Seleccione</option>
                            <?php foreach (UNIDADES_MATERIAL as $unidad): ?>
                                <option value="<?= $unidad ?>"><?= $unidad ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Stock inicial
                        <input type="number" name="stock" min="0" step="1" value="0" required>
                    </label>
                    <button type="submit">
                        <span class="material-symbols-outlined" aria-hidden="true">add_box</span>
                        AGREGAR MATERIAL
                    </button>
                </form>
            <?php endif; ?>
        </section>

        <section>
            <h2><?= $admin ? 'Todas las solicitudes' : 'Mis solicitudes' ?></h2>

            <form method="GET" action="materiales.php" class="filtros">
                <select name="f_estado" aria-label="Filtrar por estado">
                    <option value="">Todos los estados</option>
                    <?php foreach (ESTADOS_SOLICITUD as $valor => [$texto, $clase]): ?>
                        <option value="<?= $valor ?>"<?= $valor === $fEstado ? ' selected' : '' ?>><?= $texto ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">filter_alt</span>
                    FILTRAR
                </button>
            </form>

            <?php if (count($solicitudes) === 0): ?>
                <p>No hay solicitudes para mostrar.</p>
            <?php else: ?>
                <div class="tabla-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <?php if ($admin): ?><th>Solicitante</th><?php endif; ?>
                                <th>Material</th>
                                <th>Cantidad</th>
                                <th>Equipo</th>
                                <th>Motivo</th>
                                <th>Estado</th>
                                <?php if ($admin): ?><th>Acciones</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($solicitudes as $s): ?>
                                <?php [$textoEstado, $claseEstado] = ESTADOS_SOLICITUD[$s['estado']]; ?>
                                <tr>
                                    <td><?= substr($s['fecha_solicitud'], 0, 16) ?></td>
                                    <?php if ($admin): ?><td><?= htmlspecialchars($s['usuario']) ?></td><?php endif; ?>
                                    <td><?= htmlspecialchars($s['material']) ?></td>
                                    <td><?= $s['cantidad'] ?> <?= htmlspecialchars($s['unidad']) ?></td>
                                    <td><?= $s['equipo_codigo'] !== null ? htmlspecialchars($s['equipo_codigo']) : '—' ?></td>
                                    <td>
                                        <?= htmlspecialchars($s['motivo']) ?>
                                        <?php if ($s['comentario_admin'] !== null): ?>
                                            <div class="respuesta-admin">
                                                <small>Comentario del administrador</small>
                                                <p><?= htmlspecialchars($s['comentario_admin']) ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="estado <?= $claseEstado ?>"><?= $textoEstado ?></span></td>
                                    <?php if ($admin): ?>
                                        <td>
                                            <?php if ($s['estado'] === 'pendiente'): ?>
                                                <!-- Dos botones en un mismo formulario: el que se presiona manda su "accion" -->
                                                <form method="POST" action="php/gestionar_solicitud_material.php" class="acciones-tabla">
                                                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                                                    <input type="text" name="comentario" maxlength="255" placeholder="Comentario (opcional)" aria-label="Comentario para la solicitud">
                                                    <button type="submit" name="accion" value="aprobar" class="btn btn-chico"<?= $s['stock'] < $s['cantidad'] ? ' disabled title="No hay stock suficiente"' : '' ?>>
                                                        <span class="material-symbols-outlined" aria-hidden="true">check</span>Aprobar
                                                    </button>
                                                    <button type="submit" name="accion" value="rechazar" class="btn btn-chico btn-peligro">
                                                        <span class="material-symbols-outlined" aria-hidden="true">close</span>Rechazar
                                                    </button>
                                                </form>
                                            <?php elseif ($s['estado'] === 'aprobada'): ?>
                                                <form method="POST" action="php/gestionar_solicitud_material.php">
                                                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                                                    <button type="submit" name="accion" value="entregar" class="btn btn-chico btn-secundario">
                                                        <span class="material-symbols-outlined" aria-hidden="true">local_shipping</span>Marcar entregado
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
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
