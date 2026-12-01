<?php
/* =========================================================
   chatbot.php - Asistente del portal (chatbot por reglas)

   Recibe la pregunta por POST (campo "mensaje") y responde en JSON:
     { "texto": "...", "enlaces": [{"texto": "...", "url": "..."}], "sugerencias": ["..."] }

   No usa inteligencia artificial: busca palabras clave en la pregunta
   y responde con datos reales de la base de datos. Respeta el rol:
   el técnico solo ve lo suyo, el admin ve todo.

   Lo usa js/chatbot.js (la burbuja de abajo a la derecha).
   ========================================================= */
session_start();
header('Content-Type: application/json; charset=utf-8');

function responder(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['usuario_id'])) {
    responder(['error' => 'Tu sesión terminó. Vuelve a iniciar sesión.'], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(['error' => 'Método no permitido.'], 405);
}

$usuarioId = (int) $_SESSION['usuario_id'];
$nombre    = $_SESSION['nombre'] ?? '';
$admin     = ($_SESSION['rol'] ?? '') === 'admin';
// El chatbot solo lee la sesión: se libera para no bloquear otras páginas abiertas
session_write_close();

require_once 'conexion.php';
require_once 'equipos_funciones.php';    // ESTADOS_EQUIPO, textoEstado()
require_once 'reservas_funciones.php';   // ESTADOS_RESERVA
require_once 'materiales_funciones.php'; // ESTADOS_SOLICITUD

$mensaje = trim((string) ($_POST['mensaje'] ?? ''));
if (mb_strlen($mensaje) > 300) {
    $mensaje = mb_substr($mensaje, 0, 300);
}

// "¿Cuánto STOCK hay?" -> "cuanto stock hay" (minúsculas, sin tildes ni signos)
function normalizar(string $texto): string
{
    $texto = mb_strtolower($texto, 'UTF-8');
    $texto = strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    $texto = preg_replace('/[^a-z0-9\- ]+/', ' ', $texto);
    return trim(preg_replace('/\s+/', ' ', $texto));
}

// ¿El texto contiene alguna de estas palabras (o el inicio de ellas)?  tiene($t, ['reserv']) acepta "reservas"
function tiene(string $texto, array $palabras): bool
{
    foreach ($palabras as $palabra) {
        if (preg_match('/\b' . preg_quote($palabra, '/') . '/', $texto)) {
            return true;
        }
    }
    return false;
}

// Filas de la BD cuyo nombre comparte más palabras de 4+ letras con la pregunta ("camion" -> "Camión Minero...").
// Si varias empatan con el mismo puntaje, devuelve todas. Guarda el mejor puntaje en $puntaje.
function coincidenPorNombre(array $filas, string $texto, int &$puntaje = 0): array
{
    $palabrasPregunta = array_unique(array_filter(explode(' ', $texto), fn($p) => strlen($p) >= 4));
    $puntaje = 0;
    $encontradas = [];
    foreach ($filas as $fila) {
        $comunes = count(array_intersect($palabrasPregunta, explode(' ', normalizar($fila['nombre']))));
        if ($comunes === 0 || $comunes < $puntaje) {
            continue;
        }
        if ($comunes > $puntaje) {
            $puntaje = $comunes;
            $encontradas = [];
        }
        $encontradas[] = $fila;
    }
    return $encontradas;
}

function fechaCorta(string $fecha): string
{
    return date('d/m/Y H:i', strtotime($fecha));
}

function respuesta(string $texto, array $enlaces = [], array $sugerencias = []): array
{
    return ['texto' => $texto, 'enlaces' => $enlaces, 'sugerencias' => $sugerencias];
}

function ayuda(string $nombre, bool $admin): array
{
    $texto = 'Hola' . ($nombre !== '' ? ", $nombre" : '') . ". Soy el asistente del portal. Puedo responderte sobre:\n"
        . "• Equipos: estado, ubicación y detalle (ej. «EQ-001» o «camión»)\n"
        . "• Reportes: pendientes, en proceso y resueltos\n"
        . "• Materiales: stock y materiales con poco stock\n"
        . "• Reservas de maquinaria y solicitudes de material\n"
        . ($admin ? "• Mensajes sin leer y usuarios del sistema\n" : "• Respuestas a tus mensajes de contacto\n")
        . 'Escribe tu pregunta o toca una sugerencia.';
    return respuesta($texto, [], sugerenciasBase($admin));
}

function sugerenciasBase(bool $admin): array
{
    return $admin
        ? ['Estado de los equipos', 'Reportes pendientes', 'Materiales con poco stock', 'Reservas pendientes', 'Mensajes sin leer']
        : ['Estado de los equipos', 'Mis reportes', 'Stock de materiales', 'Mis reservas', 'Mis solicitudes'];
}

/* ---------------------------------------------------------
   Cada tema tiene su función. Todas devuelven respuesta(...)
   --------------------------------------------------------- */

function detalleEquipo(PDO $pdo, array $equipo): array
{
    $consulta = $pdo->prepare("SELECT estado, COUNT(*) AS total FROM reportes WHERE equipo_id = ? GROUP BY estado");
    $consulta->execute([$equipo['id']]);
    $porEstado = array_column($consulta->fetchAll(), 'total', 'estado');

    $consulta = $pdo->prepare("SELECT titulo, fecha FROM reportes WHERE equipo_id = ? ORDER BY fecha DESC, hora DESC LIMIT 1");
    $consulta->execute([$equipo['id']]);
    $ultimo = $consulta->fetch();

    $consulta = $pdo->prepare("SELECT fecha_inicio, fecha_fin FROM reservas
                               WHERE equipo_id = ? AND estado = 'aprobada' AND fecha_fin > ?
                               ORDER BY fecha_inicio LIMIT 1");
    $consulta->execute([$equipo['id'], date('Y-m-d H:i:s')]);
    $reserva = $consulta->fetch();

    $texto = "{$equipo['codigo']} · {$equipo['nombre']}\n"
        . "• Tipo: {$equipo['tipo']}\n"
        . "• Ubicación: {$equipo['ubicacion']}\n"
        . '• Estado: ' . textoEstado($equipo['estado']) . "\n"
        . '• Reportes: ' . (int) ($porEstado['pendiente'] ?? 0) . ' pendientes, '
        . (int) ($porEstado['en_proceso'] ?? 0) . ' en proceso, '
        . (int) ($porEstado['resuelto'] ?? 0) . " resueltos\n"
        . '• Último reporte: ' . ($ultimo ? "{$ultimo['titulo']} (" . date('d/m/Y', strtotime($ultimo['fecha'])) . ')' : 'ninguno') . "\n"
        . '• Próxima reserva aprobada: ' . ($reserva ? fechaCorta($reserva['fecha_inicio']) . ' a ' . fechaCorta($reserva['fecha_fin']) : 'ninguna');

    return respuesta($texto, [['texto' => 'Ver equipos', 'url' => 'equipos.php']], ['Reportes pendientes', 'Estado de los equipos']);
}

function equipos(PDO $pdo, string $texto): array
{
    // ¿Pregunta por un estado concreto?
    $filtro = null;
    if (tiene($texto, ['fuera de servicio', 'malogr', 'averiad', 'inoperativ', 'parad'])) {
        $filtro = 'fuera_de_servicio';
    } elseif (tiene($texto, ['en mantenimiento', 'mantenimiento'])) {
        $filtro = 'mantenimiento';
    } elseif (tiene($texto, ['operativ', 'disponible', 'funcionan', 'libre'])) {
        $filtro = 'operativo';
    }

    if ($filtro !== null) {
        $consulta = $pdo->prepare("SELECT codigo, nombre, ubicacion FROM equipos WHERE estado = ? ORDER BY codigo");
        $consulta->execute([$filtro]);
        $lista = $consulta->fetchAll();
        if (!$lista) {
            return respuesta('No hay equipos en estado «' . textoEstado($filtro) . '».', [['texto' => 'Ver equipos', 'url' => 'equipos.php']]);
        }
        $lineas = array_map(fn($e) => "• {$e['codigo']} · {$e['nombre']} ({$e['ubicacion']})", $lista);
        $texto = count($lista) . ' equipo(s) en estado «' . textoEstado($filtro) . "»:\n" . implode("\n", $lineas);
        $enlaces = [['texto' => 'Ver equipos', 'url' => 'equipos.php']];
        if ($filtro === 'operativo') {
            $enlaces[] = ['texto' => 'Reservar un equipo', 'url' => 'reservas.php'];
        }
        return respuesta($texto, $enlaces, ['Estado de los equipos']);
    }

    // Resumen general
    $porEstado = array_column(
        $pdo->query("SELECT estado, COUNT(*) AS total FROM equipos GROUP BY estado")->fetchAll(),
        'total', 'estado'
    );
    $total = array_sum($porEstado);
    $texto = "Hay $total equipos registrados:\n";
    foreach (ESTADOS_EQUIPO as $clave => $nombreEstado) {
        $texto .= "• $nombreEstado: " . (int) ($porEstado[$clave] ?? 0) . "\n";
    }
    $texto .= 'Pregunta por un código (ej. «EQ-001») para ver su detalle.';
    return respuesta($texto, [['texto' => 'Ver equipos', 'url' => 'equipos.php']],
        ['Equipos en mantenimiento', 'Equipos fuera de servicio', 'Equipos operativos']);
}

function reportes(PDO $pdo, string $texto, int $usuarioId, bool $admin): array
{
    // El técnico ve sus reportes; el admin ve todos (o los suyos si dice "mis")
    $soloMios = !$admin || tiene($texto, ['mis ', 'mio']);
    $donde  = $soloMios ? 'WHERE r.usuario_id = ?' : '';
    $params = $soloMios ? [$usuarioId] : [];

    $consulta = $pdo->prepare("SELECT r.estado, COUNT(*) AS total FROM reportes r $donde GROUP BY r.estado");
    $consulta->execute($params);
    $porEstado = array_column($consulta->fetchAll(), 'total', 'estado');

    $consulta = $pdo->prepare("SELECT r.titulo, r.tipo, r.fecha, r.estado, e.codigo
                               FROM reportes r JOIN equipos e ON e.id = r.equipo_id
                               " . ($donde ? "$donde AND" : 'WHERE') . " r.estado <> 'resuelto'
                               ORDER BY r.fecha DESC, r.hora DESC LIMIT 5");
    $consulta->execute($params);
    $abiertos = $consulta->fetchAll();

    $texto = ($soloMios ? 'Tus reportes' : 'Reportes de todo el equipo') . ":\n"
        . '• Pendientes: ' . (int) ($porEstado['pendiente'] ?? 0) . "\n"
        . '• En proceso: ' . (int) ($porEstado['en_proceso'] ?? 0) . "\n"
        . '• Resueltos: ' . (int) ($porEstado['resuelto'] ?? 0);
    if ($abiertos) {
        $texto .= "\nÚltimos sin resolver:\n" . implode("\n", array_map(
            fn($r) => "• {$r['codigo']} · {$r['titulo']} ({$r['tipo']}, " . date('d/m/Y', strtotime($r['fecha'])) . ', '
                . ($r['estado'] === 'en_proceso' ? 'en proceso' : 'pendiente') . ')',
            $abiertos
        ));
    }
    return respuesta($texto, [['texto' => 'Ir a reportes', 'url' => 'reportes.php']], ['Estado de los equipos']);
}

function materiales(PDO $pdo, string $texto): array
{
    $todos = $pdo->query("SELECT nombre, unidad, stock FROM materiales ORDER BY nombre")->fetchAll();
    if (!$todos) {
        return respuesta('Todavía no hay materiales registrados.', [['texto' => 'Ir a materiales', 'url' => 'materiales.php']]);
    }
    $enlaces = [['texto' => 'Ir a materiales', 'url' => 'materiales.php']];
    $linea = fn($m) => "• {$m['nombre']}: {$m['stock']} {$m['unidad']}";

    // ¿Pregunta por un material concreto? ("aceite", "pernos", ...)
    $encontrados = coincidenPorNombre($todos, $texto);
    if ($encontrados) {
        return respuesta("Stock disponible:\n" . implode("\n", array_map($linea, $encontrados)), $enlaces, ['Materiales con poco stock']);
    }

    // ¿Pregunta por los que se están acabando?
    if (tiene($texto, ['poco', 'bajo', 'agot', 'falta', 'acab', 'minimo'])) {
        $bajos = array_filter($todos, fn($m) => (int) $m['stock'] <= 20);
        if (!$bajos) {
            return respuesta('Ningún material tiene 20 o menos en stock. 👍', $enlaces);
        }
        return respuesta("Materiales con 20 o menos en stock:\n" . implode("\n", array_map($linea, $bajos)), $enlaces, ['Stock de materiales']);
    }

    return respuesta("Stock de materiales:\n" . implode("\n", array_map($linea, $todos)), $enlaces,
        ['Materiales con poco stock', 'Mis solicitudes']);
}

function reservas(PDO $pdo, string $texto, int $usuarioId, bool $admin): array
{
    $enlaces = [['texto' => 'Ir a reservas', 'url' => 'reservas.php']];

    if ($admin && !tiene($texto, ['mis ', 'mia'])) {
        $pendientes = (int) $pdo->query("SELECT COUNT(*) FROM reservas WHERE estado = 'pendiente'")->fetchColumn();
        $consulta = $pdo->prepare("SELECT r.fecha_inicio, r.fecha_fin, e.codigo, u.nombre AS usuario
                                   FROM reservas r JOIN equipos e ON e.id = r.equipo_id JOIN usuarios u ON u.id = r.usuario_id
                                   WHERE r.estado = 'aprobada' AND r.fecha_fin > ? ORDER BY r.fecha_inicio LIMIT 5");
        $consulta->execute([date('Y-m-d H:i:s')]);
        $proximas = $consulta->fetchAll();

        $texto = "Reservas pendientes de aprobar: $pendientes";
        $texto .= $proximas
            ? "\nPróximas reservas aprobadas:\n" . implode("\n", array_map(
                fn($r) => "• {$r['codigo']} · {$r['usuario']}: " . fechaCorta($r['fecha_inicio']) . ' a ' . fechaCorta($r['fecha_fin']),
                $proximas))
            : "\nNo hay reservas aprobadas próximas.";
        return respuesta($texto, $enlaces, ['Equipos operativos']);
    }

    $consulta = $pdo->prepare("SELECT r.fecha_inicio, r.fecha_fin, r.estado, r.comentario_admin, e.codigo, e.nombre
                               FROM reservas r JOIN equipos e ON e.id = r.equipo_id
                               WHERE r.usuario_id = ? ORDER BY r.fecha_solicitud DESC LIMIT 5");
    $consulta->execute([$usuarioId]);
    $mias = $consulta->fetchAll();
    if (!$mias) {
        return respuesta('No tienes reservas. Puedes pedir un equipo operativo desde Reservas.', $enlaces, ['Equipos operativos']);
    }
    $lineas = array_map(function ($r) {
        $linea = "• {$r['codigo']} · {$r['nombre']}: " . fechaCorta($r['fecha_inicio']) . ' a ' . fechaCorta($r['fecha_fin'])
            . ' — ' . (ESTADOS_RESERVA[$r['estado']][0] ?? $r['estado']);
        return $r['comentario_admin'] ? $linea . " («{$r['comentario_admin']}»)" : $linea;
    }, $mias);
    return respuesta("Tus últimas reservas:\n" . implode("\n", $lineas), $enlaces, ['Equipos operativos']);
}

function solicitudes(PDO $pdo, string $texto, int $usuarioId, bool $admin): array
{
    $enlaces = [['texto' => 'Ir a materiales', 'url' => 'materiales.php']];

    if ($admin && !tiene($texto, ['mis ', 'mia'])) {
        $pendientes = (int) $pdo->query("SELECT COUNT(*) FROM solicitudes_material WHERE estado = 'pendiente'")->fetchColumn();
        $aprobadas  = (int) $pdo->query("SELECT COUNT(*) FROM solicitudes_material WHERE estado = 'aprobada'")->fetchColumn();
        return respuesta("Solicitudes de material:\n• Pendientes de revisar: $pendientes\n• Aprobadas por entregar: $aprobadas",
            $enlaces, ['Materiales con poco stock']);
    }

    $consulta = $pdo->prepare("SELECT s.cantidad, s.estado, s.comentario_admin, s.fecha_solicitud, m.nombre, m.unidad
                               FROM solicitudes_material s JOIN materiales m ON m.id = s.material_id
                               WHERE s.usuario_id = ? ORDER BY s.fecha_solicitud DESC LIMIT 5");
    $consulta->execute([$usuarioId]);
    $mias = $consulta->fetchAll();
    if (!$mias) {
        return respuesta('No tienes solicitudes de material.', $enlaces, ['Stock de materiales']);
    }
    $lineas = array_map(function ($s) {
        $linea = "• {$s['cantidad']} {$s['unidad']} de {$s['nombre']} (" . date('d/m/Y', strtotime($s['fecha_solicitud'])) . ') — '
            . (ESTADOS_SOLICITUD[$s['estado']][0] ?? $s['estado']);
        return $s['comentario_admin'] ? $linea . " («{$s['comentario_admin']}»)" : $linea;
    }, $mias);
    return respuesta("Tus últimas solicitudes de material:\n" . implode("\n", $lineas), $enlaces, ['Stock de materiales']);
}

function mensajes(PDO $pdo, int $usuarioId, bool $admin): array
{
    if ($admin) {
        $noLeidos = (int) $pdo->query("SELECT COUNT(*) FROM contactos WHERE leido = 'no'")->fetchColumn();
        $sinResponder = (int) $pdo->query("SELECT COUNT(*) FROM contactos WHERE respuesta IS NULL")->fetchColumn();
        return respuesta("Mensajes de contacto:\n• Sin leer: $noLeidos\n• Sin responder: $sinResponder",
            [['texto' => 'Ir a mensajes', 'url' => 'mensajes.php']]);
    }
    $consulta = $pdo->prepare("SELECT COUNT(*) AS total, SUM(respuesta IS NOT NULL) AS respondidos FROM contactos WHERE usuario_id = ?");
    $consulta->execute([$usuarioId]);
    $fila = $consulta->fetch();
    $total = (int) $fila['total'];
    $texto = $total === 0
        ? 'No has enviado mensajes. Si tienes una consulta o incidencia, escríbela en Contacto.'
        : "Has enviado $total mensaje(s); " . (int) $fila['respondidos'] . ' ya tienen respuesta del administrador.';
    return respuesta($texto, [['texto' => 'Ir a contacto', 'url' => 'contacto.php']]);
}

function usuarios(PDO $pdo, bool $admin): array
{
    if (!$admin) {
        return respuesta('La información de usuarios solo la ve el administrador. Tus datos están en tu perfil.',
            [['texto' => 'Mi perfil', 'url' => 'perfil.php']]);
    }
    $filas = $pdo->query("SELECT rol, estado, COUNT(*) AS total FROM usuarios GROUP BY rol, estado")->fetchAll();
    $cuenta = ['admin' => ['activo' => 0, 'inactivo' => 0], 'tecnico' => ['activo' => 0, 'inactivo' => 0]];
    foreach ($filas as $f) {
        $cuenta[$f['rol']][$f['estado']] = (int) $f['total'];
    }
    return respuesta("Usuarios del sistema:\n"
        . "• Técnicos: {$cuenta['tecnico']['activo']} activos, {$cuenta['tecnico']['inactivo']} inactivos\n"
        . "• Administradores: {$cuenta['admin']['activo']} activos, {$cuenta['admin']['inactivo']} inactivos",
        [['texto' => 'Ir a usuarios', 'url' => 'usuarios.php']]);
}

/* ---------------------------------------------------------
   Elige el tema según las palabras de la pregunta.
   El orden importa: "reportes de mantenimiento" debe ir a reportes, no a equipos.
   --------------------------------------------------------- */
try {
    $texto = normalizar($mensaje);

    if ($texto === '' || tiene($texto, ['ayuda', 'que puedes', 'que sabes', 'opciones', 'menu'])) {
        responder(ayuda($nombre, $admin));
    }

    // Código de equipo: "EQ-001", "eq 1", "eq001"
    if (preg_match('/\beq\s*-?\s*(\d{1,4})\b/', $texto, $m)) {
        $consulta = $pdo->prepare("SELECT id, codigo, nombre, tipo, ubicacion, estado FROM equipos WHERE codigo = ?");
        $consulta->execute(['EQ-' . str_pad($m[1], 3, '0', STR_PAD_LEFT)]);
        $equipo = $consulta->fetch();
        responder($equipo
            ? detalleEquipo($pdo, $equipo)
            : respuesta('No encontré un equipo con el código EQ-' . str_pad($m[1], 3, '0', STR_PAD_LEFT) . '.',
                [['texto' => 'Ver equipos', 'url' => 'equipos.php']], ['Estado de los equipos']));
    }

    if (tiene($texto, ['mensaje', 'contacto', 'respuesta', 'respondi'])) {
        responder(mensajes($pdo, $usuarioId, $admin));
    }
    if (tiene($texto, ['reserv', 'agenda'])) {
        responder(reservas($pdo, $texto, $usuarioId, $admin));
    }
    if (tiene($texto, ['solicitud', 'solicite', 'pedido', 'pedi '])) {
        responder(solicitudes($pdo, $texto, $usuarioId, $admin));
    }
    if (tiene($texto, ['reporte', 'falla', 'averia', 'incidencia', 'preventiv', 'correctiv'])) {
        responder(reportes($pdo, $texto, $usuarioId, $admin));
    }
    if (tiene($texto, ['stock', 'material', 'inventario', 'repuesto', 'insumo'])) {
        responder(materiales($pdo, $texto));
    }
    if (tiene($texto, ['usuario', 'tecnicos', 'personal'])) {
        responder(usuarios($pdo, $admin));
    }

    $puntajeEquipo = $puntajeMaterial = 0; // coincidenPorNombre() exige un int, no puede llegar sin valor
    // Nombre de un equipo ("camión", "jumbo", "komatsu") o de un material ("aceite", "pernos").
    // Gana el que comparte más palabras: "manguera hidráulica" es material aunque "hidráulica" esté en una excavadora.
    $equiposPorNombre = coincidenPorNombre(
        $pdo->query("SELECT id, codigo, nombre, tipo, ubicacion, estado FROM equipos")->fetchAll(), $texto, $puntajeEquipo);
    coincidenPorNombre($pdo->query("SELECT nombre FROM materiales")->fetchAll(), $texto, $puntajeMaterial);
    if ($puntajeMaterial > $puntajeEquipo) {
        responder(materiales($pdo, $texto));
    }
    if (count($equiposPorNombre) === 1) {
        responder(detalleEquipo($pdo, $equiposPorNombre[0]));
    }
    if (count($equiposPorNombre) > 1) {
        $lineas = array_map(fn($e) => "• {$e['codigo']} · {$e['nombre']} — " . textoEstado($e['estado']), $equiposPorNombre);
        responder(respuesta("Encontré varios equipos:\n" . implode("\n", $lineas) . "\nPregunta por su código para ver el detalle.",
            [['texto' => 'Ver equipos', 'url' => 'equipos.php']]));
    }

    if (tiene($texto, ['equipo', 'maquina', 'estado', 'operativ', 'mantenimiento', 'fuera de servicio', 'disponible', 'flota'])) {
        responder(equipos($pdo, $texto));
    }
    if (tiene($texto, ['gracias', 'genial', 'perfecto', 'ok'])) {
        responder(respuesta('¡De nada! Si necesitas algo más, aquí estoy.', [], sugerenciasBase($admin)));
    }
    if (tiene($texto, ['hola', 'buenas', 'buenos', 'hey', 'saludos'])) {
        responder(ayuda($nombre, $admin));
    }

    responder(respuesta("No entendí la pregunta. Prueba con palabras como «equipos», «reportes», «stock», «reservas» o un código como «EQ-001».",
        [], sugerenciasBase($admin)));
} catch (PDOException $error) {
    error_log($error);
    responder(['error' => 'No pude consultar la base de datos. Inténtalo de nuevo en un momento.'], 500);
}
