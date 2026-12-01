<?php
// Bandeja de mensajes de contacto (solo admin)
require_once 'php/verificar_sesion.php';
require_once 'php/conexion.php';
require_once 'php/equipos_funciones.php';   // tokenCsrf() y tokenValido() (Integrante 3)

// El rol se revisa también en el servidor, no solo ocultando el menú
if ($_SESSION['rol'] !== 'admin') {
    header('Location: inicio.php');
    exit;
}

$tituloPagina = 'Mensajes';
$paginaActual = 'mensajes';

// Código secreto que llevan todos los formularios de esta página (protección CSRF)
$token = tokenCsrf();

// Eliminar un mensaje: solo por POST y con token válido,
// así otra página no puede borrar mensajes a nombre del admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    if (!tokenValido($_POST['token'] ?? null)) {
        header('Location: mensajes.php?error=sin_permiso');
        exit;
    }
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM contactos WHERE id = ?');
    $stmt->execute([$id]);
    header('Location: mensajes.php?ok=mensaje_eliminado');
    exit;
}

// Responder un mensaje dentro del portal: la respuesta se guarda en la BD
// y quien lo envió la ve en contacto.php ("Mis mensajes")
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'responder') {
    if (!tokenValido($_POST['token'] ?? null)) {
        header('Location: mensajes.php?error=sin_permiso');
        exit;
    }
    $id = (int) ($_POST['id'] ?? 0);
    $respuesta = trim($_POST['respuesta'] ?? '');

    // La respuesta no puede ir vacía ni ser enorme
    if ($respuesta === '' || mb_strlen($respuesta) > 2000) {
        header('Location: mensajes.php?error=datos_invalidos');
        exit;
    }

    // Al responder, el mensaje también queda como leído
    $stmt = $pdo->prepare("UPDATE contactos SET respuesta = ?, fecha_respuesta = NOW(), leido = 'si' WHERE id = ?");
    $stmt->execute([$respuesta, $id]);
    header('Location: mensajes.php?ok=mensaje_respondido');
    exit;
}

// Marcar un mensaje como leído (llega por POST desde el botón de la tabla)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    if (!tokenValido($_POST['token'] ?? null)) {
        header('Location: mensajes.php?error=sin_permiso');
        exit;
    }
    $id = (int) $_POST['id'];
    $stmt = $pdo->prepare("UPDATE contactos SET leido = 'si' WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: mensajes.php?ok=mensaje_leido');
    exit;
}

// ---------- Paginación: 10 mensajes por página ----------
$porPagina = 10;
$totalMensajes = (int) $pdo->query('SELECT COUNT(*) FROM contactos')->fetchColumn();

// ceil redondea hacia arriba: 23 mensajes / 10 = 2.3 -> 3 páginas (mínimo 1)
$totalPaginas = max(1, (int) ceil($totalMensajes / $porPagina));

// La página pedida se fuerza a un número entre 1 y $totalPaginas
$pagina = min(max(1, (int) ($_GET['pagina'] ?? 1)), $totalPaginas);

// OFFSET = cuántos mensajes se saltan. Página 1 -> 0, página 2 -> 10, página 3 -> 20
$offset = ($pagina - 1) * $porPagina;
$urlPaginas = 'mensajes.php?';   // php/paginacion.php le agrega pagina=N

// Listar los mensajes del más reciente al más antiguo, solo los de esta página.
// LIMIT y OFFSET son enteros calculados aquí, por eso van directo en el SQL
$mensajes = $pdo->query("SELECT id, nombre, correo, asunto, mensaje, leido, fecha_envio, respuesta, fecha_respuesta
                         FROM contactos ORDER BY fecha_envio DESC, id DESC
                         LIMIT $porPagina OFFSET $offset")->fetchAll();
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
            <h2>Mensajes de contacto</h2>

            <?php if (count($mensajes) === 0): ?>
                <p class="mensaje">No hay mensajes todavía.</p>
            <?php else: ?>
                <div class="tabla-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Nombre</th>
                                <th>Correo</th>
                                <th>Asunto</th>
                                <th>Mensaje</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mensajes as $m): ?>
                                <tr>
                                    <!-- htmlspecialchars evita que un mensaje con HTML o JS se ejecute (XSS) -->
                                    <td><?= htmlspecialchars($m['fecha_envio']) ?></td>
                                    <td><?= htmlspecialchars($m['nombre']) ?></td>
                                    <td><?= htmlspecialchars($m['correo']) ?></td>
                                    <td><?= htmlspecialchars($m['asunto']) ?></td>
                                    <td>
                                        <?= nl2br(htmlspecialchars($m['mensaje'])) ?>

                                        <!-- Si ya se respondió, se muestra la respuesta debajo del mensaje -->
                                        <?php if ($m['respuesta'] !== null): ?>
                                            <div class="respuesta-admin">
                                                <small>Respuesta · <?= htmlspecialchars($m['fecha_respuesta']) ?></small>
                                                <p><?= nl2br(htmlspecialchars($m['respuesta'])) ?></p>
                                            </div>
                                        <?php endif; ?>

                                        <!-- <details> abre y cierra el formulario sin JavaScript -->
                                        <details class="responder">
                                            <summary class="btn btn-chico btn-secundario">
                                                <span class="material-symbols-outlined" aria-hidden="true">reply</span>
                                                <?= $m['respuesta'] === null ? 'Responder' : 'Editar respuesta' ?>
                                            </summary>
                                            <form method="POST" action="mensajes.php">
                                                <input type="hidden" name="accion" value="responder">
                                                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                                                <textarea name="respuesta" rows="3" maxlength="2000" required
                                                    aria-label="Respuesta para <?= htmlspecialchars($m['nombre']) ?>"
                                                    placeholder="Escribe la respuesta para <?= htmlspecialchars($m['nombre']) ?>"><?= htmlspecialchars($m['respuesta'] ?? '') ?></textarea>
                                                <button type="submit" class="btn btn-chico">
                                                    <span class="material-symbols-outlined" aria-hidden="true">send</span>Enviar respuesta
                                                </button>
                                            </form>
                                        </details>
                                    </td>
                                    <td>
                                        <?php if ($m['leido'] === 'no'): ?>
                                            <form method="POST" action="mensajes.php">
                                                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                                                <button type="submit">Marcar leído</button>
                                            </form>
                                        <?php else: ?>
                                            Leído
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="acciones-tabla">
                                            <!-- confirm() pregunta antes de enviar; si el admin cancela, no se borra -->
                                            <form method="POST" action="mensajes.php"
                                                onsubmit="return confirm('¿Eliminar este mensaje? No se puede deshacer.');">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                                                <button type="submit" class="btn btn-chico btn-peligro">
                                                    <span class="material-symbols-outlined" aria-hidden="true">delete</span>Eliminar
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php include 'php/paginacion.php'; ?>
            <?php endif; ?>
        </section>
    </main>

    <?php include 'php/pie.php'; ?>
</body>

</html>
