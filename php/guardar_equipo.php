<?php
/* =========================================================
   guardar_equipo.php - Crea o edita un equipo (solo admin)
   Si llega una foto, la valida y la guarda en img/equipos/subidas/.
   - id = 0  -> INSERT (equipo nuevo)
   - id > 0  -> UPDATE (editar equipo)
   ========================================================= */
session_start();
require_once 'conexion.php';
require_once 'equipos_funciones.php';

// Lleva de vuelta a equipos.php con un aviso (?ok=... o ?error=...)
function volver(string $parametro, int $idEditar = 0): void
{
    $extra = $idEditar > 0 ? 'editar=' . $idEditar . '&' : '';
    header('Location: ../equipos.php?' . $extra . $parametro);
    exit;
}

// 1. Sesión iniciada y rol admin (se revisa aquí, no solo ocultando el formulario)
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}
if (!esAdmin()) {
    volver('error=sin_permiso');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    volver('');
}

// 2. Si el archivo pasa el límite post_max_size de PHP, $_POST llega vacío
if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    volver('error=archivo_invalido');
}

// 3. Token CSRF: el formulario tiene que venir de nuestra propia página
if (!tokenValido($_POST['token'] ?? null)) {
    volver('error=sin_permiso');
}

// 4. Datos del formulario, sin espacios sobrantes
$id        = (int) ($_POST['id'] ?? 0);
$codigo    = strtoupper(trim($_POST['codigo'] ?? ''));
$nombre    = trim($_POST['nombre'] ?? '');
$tipo      = trim($_POST['tipo'] ?? '');
$ubicacion = trim($_POST['ubicacion'] ?? '');
$estado    = trim($_POST['estado'] ?? '');

// 5. Validación en el servidor
$datosValidos =
    preg_match('/^[A-Z0-9-]{3,30}$/', $codigo)                 // ej. EQ-005
    && $nombre !== '' && mb_strlen($nombre) <= 100
    && $tipo !== '' && mb_strlen($tipo) <= 50
    && $ubicacion !== '' && mb_strlen($ubicacion) <= 100
    && isset(ESTADOS_EQUIPO[$estado]);                         // solo valores de la lista

if (!$datosValidos) {
    volver('error=datos_invalidos', $id);
}

// 6. Si es edición, el equipo tiene que existir (y se recuerda su foto actual)
$imagenAnterior = null;
if ($id > 0) {
    $consulta = $pdo->prepare('SELECT imagen FROM equipos WHERE id = ?');
    $consulta->execute([$id]);
    $imagenAnterior = $consulta->fetchColumn();
    if ($imagenAnterior === false) {
        volver('error=datos_invalidos');
    }
}

// 7. Foto (opcional): se valida y se mueve a img/equipos/subidas/
try {
    $fotoNueva = subirFotoEquipo($_FILES['foto'] ?? []);
} catch (RuntimeException $error) {
    volver('error=' . $error->getMessage(), $id);
}

// 8. Guardar en la BD con consultas preparadas
try {
    if ($id > 0) {
        // Si no se subió foto nueva, se mantiene la anterior
        $imagen = $fotoNueva ?? $imagenAnterior;
        $consulta = $pdo->prepare('UPDATE equipos
                                   SET codigo = ?, nombre = ?, tipo = ?, ubicacion = ?, estado = ?, imagen = ?
                                   WHERE id = ?');
        $consulta->execute([$codigo, $nombre, $tipo, $ubicacion, $estado, $imagen, $id]);
    } else {
        // Equipo nuevo sin foto: se usa sin-imagen.svg
        $imagen = $fotoNueva ?? IMAGEN_DEFECTO;
        $consulta = $pdo->prepare('INSERT INTO equipos (codigo, nombre, tipo, ubicacion, estado, imagen)
                                   VALUES (?, ?, ?, ?, ?, ?)');
        $consulta->execute([$codigo, $nombre, $tipo, $ubicacion, $estado, $imagen]);
    }
} catch (PDOException $error) {
    // No se guardó: la foto recién subida ya no sirve, se borra
    borrarFotoEquipo($fotoNueva);
    // 23000 = dato repetido (el código del equipo es UNIQUE)
    volver($error->getCode() === '23000' ? 'error=codigo_repetido' : 'error=error_servidor', $id);
}

// 9. Si se cambió la foto, se borra el archivo anterior (solo si era una foto subida)
if ($fotoNueva !== null && $imagenAnterior !== null) {
    borrarFotoEquipo($imagenAnterior);
}

volver('ok=equipo_guardado');
