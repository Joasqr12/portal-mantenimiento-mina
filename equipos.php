<?php
/* =========================================================
   equipos.php - Lista de equipos desde la BD + CRUD del admin
   (Integrante 3, rama crud-equipos)

   - Todos ven la tabla, los filtros y el historial de cada equipo.
   - Solo el admin ve el formulario y los botones Editar / Eliminar.
     Los PHP que guardan y eliminan revisan el rol otra vez.
   ========================================================= */
require_once 'php/verificar_sesion.php';
require_once 'php/conexion.php';
require_once 'php/equipos_funciones.php';

$tituloPagina = 'Equipos';
$paginaActual = 'equipos';
$admin = esAdmin();

// Equipos desde la base de datos (ya no del arreglo fijo de equipos.js)
$equipos = $pdo->query('SELECT id, codigo, nombre, tipo, ubicacion, estado, imagen
                        FROM equipos ORDER BY codigo')->fetchAll();

// Si el admin pulsó "Editar", se carga ese equipo en el formulario
$equipoEditar = null;
if ($admin && isset($_GET['editar'])) {
    $consulta = $pdo->prepare('SELECT id, codigo, nombre, tipo, ubicacion, estado, imagen FROM equipos WHERE id = ?');
    $consulta->execute([(int) $_GET['editar']]);
    $equipoEditar = $consulta->fetch() ?: null;
}

// Valores del formulario: vacíos para uno nuevo, o los del equipo a editar
$form = $equipoEditar ?? ['id' => 0, 'codigo' => '', 'nombre' => '', 'tipo' => '', 'ubicacion' => '', 'estado' => '', 'imagen' => ''];
$token = $admin ? tokenCsrf() : '';

// Aviso propio de esta página (los demás avisos ?ok= / ?error= los muestra js/comun.js)
$codigoRepetido = ($_GET['error'] ?? '') === 'codigo_repetido';

// Atajo para escapar texto antes de ponerlo en el HTML (evita XSS)
function e($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <?php include 'php/head.php'; ?>
    <link rel="stylesheet" href="css/equipos.css">
</head>

<body>
    <?php include 'php/menu.php'; ?>

    <main id="contenido">
        <section>
            <h2>Consulta de equipos</h2>
            <div class="filtros">
                <input id="buscar" type="search" placeholder="Buscar por nombre o ubicación" aria-label="Buscar equipo por nombre o ubicación">
                <select id="estadoFiltro" aria-label="Filtrar por estado">
                    <option value="">Todos los estados</option>
                    <?php foreach (ESTADOS_EQUIPO as $valor => $texto): ?>
                        <option value="<?= e($valor) ?>"><?= e($texto) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Código</th>
                            <th>Equipo</th>
                            <th>Tipo</th>
                            <th>Ubicación</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaEquipos">
                        <?php foreach ($equipos as $eq): ?>
                            <?php $imagen = $eq['imagen'] ?: IMAGEN_DEFECTO; ?>
                            <!-- data-* los usa js/equipos.js para filtrar sin volver a cargar la página -->
                            <tr data-nombre="<?= e($eq['nombre']) ?>" data-ubicacion="<?= e($eq['ubicacion']) ?>" data-estado="<?= e($eq['estado']) ?>">
                                <td>
                                    <button type="button" class="img-ampliar" data-modal-imagen="<?= e($imagen) ?>" data-modal-titulo="<?= e($eq['nombre']) ?>" aria-label="Ver foto de <?= e($eq['nombre']) ?>">
                                        <img class="miniatura" src="<?= e($imagen) ?>" alt="Foto de <?= e($eq['nombre']) ?>" loading="lazy">
                                    </button>
                                </td>
                                <td><?= e($eq['codigo']) ?></td>
                                <td><?= e($eq['nombre']) ?></td>
                                <td><?= e($eq['tipo']) ?></td>
                                <td><?= e($eq['ubicacion']) ?></td>
                                <td><span class="estado estado-<?= e(str_replace('_', '-', $eq['estado'])) ?>"><?= e(textoEstado($eq['estado'])) ?></span></td>
                                <td>
                                    <div class="acciones-tabla">
                                        <button type="button" class="btn btn-chico" data-historial="<?= (int) $eq['id'] ?>" data-nombre="<?= e($eq['nombre']) ?>">
                                            <span class="material-symbols-outlined" aria-hidden="true">history</span>Historial
                                        </button>
                                        <?php if ($admin): ?>
                                            <a class="btn btn-chico btn-secundario" href="equipos.php?editar=<?= (int) $eq['id'] ?>#formEquipo">
                                                <span class="material-symbols-outlined" aria-hidden="true">edit</span>Editar
                                            </a>
                                            <form method="POST" action="php/eliminar_equipo.php" data-confirmar="¿Eliminar el equipo <?= e($eq['codigo']) ?>? También se borrarán sus reportes.">
                                                <input type="hidden" name="id" value="<?= (int) $eq['id'] ?>">
                                                <input type="hidden" name="token" value="<?= e($token) ?>">
                                                <button type="submit" class="btn btn-chico btn-peligro">
                                                    <span class="material-symbols-outlined" aria-hidden="true">delete</span>Eliminar
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p id="sinResultados" class="mensaje" <?= count($equipos) ? 'hidden' : '' ?>>
                <?= count($equipos) ? 'Ningún equipo coincide con la búsqueda.' : 'Todavía no hay equipos registrados.' ?>
            </p>
        </section>

        <?php if ($admin): ?>
            <section class="seccion-formulario">
                <h2><?= $equipoEditar ? 'Editar equipo ' . e($equipoEditar['codigo']) : 'Agregar equipo' ?></h2>

                <?php if ($codigoRepetido): ?>
                    <p class="mensaje" data-toast="Ya existe un equipo con ese código." data-toast-tipo="error">Ya existe un equipo con ese código.</p>
                <?php endif; ?>

                <!-- enctype multipart/form-data es obligatorio para enviar archivos ($_FILES) -->
                <form id="formEquipo" class="formulario" method="POST" action="php/guardar_equipo.php" enctype="multipart/form-data" data-validar>
                    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                    <input type="hidden" name="token" value="<?= e($token) ?>">

                    <label>Código
                        <input name="codigo" type="text" required maxlength="30" pattern="[A-Za-z0-9\-]{3,30}"
                            data-mensaje-patron="Use de 3 a 30 letras, números o guiones (ej. EQ-005)."
                            placeholder="EQ-005" value="<?= e($form['codigo']) ?>">
                    </label>
                    <label>Nombre del equipo
                        <input name="nombre" type="text" required maxlength="100" value="<?= e($form['nombre']) ?>">
                    </label>
                    <label>Tipo
                        <input name="tipo" type="text" required maxlength="50" placeholder="Perforación, Acarreo..." value="<?= e($form['tipo']) ?>">
                    </label>
                    <label>Ubicación
                        <input name="ubicacion" type="text" required maxlength="100" placeholder="Nivel 420" value="<?= e($form['ubicacion']) ?>">
                    </label>
                    <label>Estado
                        <select name="estado" required>
                            <option value="">Seleccione</option>
                            <?php foreach (ESTADOS_EQUIPO as $valor => $texto): ?>
                                <option value="<?= e($valor) ?>" <?= $form['estado'] === $valor ? 'selected' : '' ?>><?= e($texto) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Foto del equipo (JPG, PNG o WEBP, máx. 2 MB)
                        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"
                            data-tipos="image/jpeg,image/png,image/webp" data-max-mb="2" data-vista-previa="#previaFoto">
                    </label>

                    <div class="ancho fotos-formulario">
                        <?php if ($equipoEditar): ?>
                            <figure>
                                <img class="vista-previa" src="<?= e($form['imagen'] ?: IMAGEN_DEFECTO) ?>" alt="Foto actual de <?= e($form['nombre']) ?>">
                                <figcaption>Foto actual (se reemplaza si eliges otra)</figcaption>
                            </figure>
                        <?php endif; ?>
                        <img id="previaFoto" class="vista-previa" alt="Vista previa de la foto nueva" hidden>
                    </div>

                    <div class="ancho acciones-formulario">
                        <button type="submit">
                            <span class="material-symbols-outlined" aria-hidden="true">save</span>
                            <?= $equipoEditar ? 'GUARDAR CAMBIOS' : 'AGREGAR EQUIPO' ?>
                        </button>
                        <?php if ($equipoEditar): ?>
                            <a class="btn btn-secundario" href="equipos.php">Cancelar edición</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    </main>

    <?php include 'php/pie.php'; ?>
    <script src="js/equipos.js"></script>
</body>

</html>
