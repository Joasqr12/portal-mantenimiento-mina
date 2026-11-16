<?php
/* =========================================================
   equipos_funciones.php - Funciones del CRUD de equipos (Integrante 3)

   Lo usan equipos.php, inicio.php, php/guardar_equipo.php,
   php/eliminar_equipo.php y php/historial_equipo.php.
   ========================================================= */

// Estados tal como están en la BD => texto que ve el usuario
const ESTADOS_EQUIPO = [
    'operativo'         => 'Operativo',
    'mantenimiento'     => 'Mantenimiento',
    'fuera_de_servicio' => 'Fuera de servicio',
];

// Imagen que se usa cuando un equipo no tiene foto
const IMAGEN_DEFECTO = 'img/equipos/sin-imagen.svg';

// Carpeta donde se guardan las fotos que sube el admin (ruta relativa a la raíz del proyecto)
const CARPETA_SUBIDAS = 'img/equipos/subidas/';

// Tipos de imagen permitidos (tipo real del archivo => extensión con la que se guarda)
const TIPOS_IMAGEN = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

// Tamaño máximo de la foto: 2 MB
const MAX_BYTES_IMAGEN = 2 * 1024 * 1024;

// ¿El usuario de la sesión es administrador?
function esAdmin(): bool
{
    return ($_SESSION['rol'] ?? '') === 'admin';
}

// Texto bonito del estado: 'fuera_de_servicio' -> 'Fuera de servicio'
function textoEstado(string $estado): string
{
    return ESTADOS_EQUIPO[$estado] ?? $estado;
}

/* ---------------------------------------------------------
   Token CSRF: cada formulario del admin lleva un código secreto
   guardado en la sesión. Así otra página no puede enviar el
   formulario "a nombre" del admin sin que él lo sepa.
   --------------------------------------------------------- */
function tokenCsrf(): string
{
    if (empty($_SESSION['token_csrf'])) {
        $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['token_csrf'];
}

function tokenValido($token): bool
{
    return is_string($token)
        && isset($_SESSION['token_csrf'])
        && hash_equals($_SESSION['token_csrf'], $token);
}

// Ruta absoluta en el disco a partir de una ruta relativa a la raíz del proyecto
function rutaEnDisco(string $rutaRelativa): string
{
    return dirname(__DIR__) . '/' . $rutaRelativa;
}

/* ---------------------------------------------------------
   Sube la foto que llega en $_FILES['foto'].
   - Devuelve null si no se eligió ningún archivo.
   - Devuelve la ruta guardada (ej. img/equipos/subidas/equipo_...jpg).
   - Lanza RuntimeException con la clave del error si algo no es válido.
   --------------------------------------------------------- */
function subirFotoEquipo(array $archivo): ?string
{
    $codigoError = $archivo['error'] ?? UPLOAD_ERR_NO_FILE;

    // No se eligió foto: no es un error, se deja la que había o la de por defecto
    if ($codigoError === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    // Error de PHP al recibir el archivo (por ejemplo, pasa el límite del servidor)
    if ($codigoError !== UPLOAD_ERR_OK) {
        throw new RuntimeException('archivo_invalido');
    }
    // Máximo 2 MB
    if ($archivo['size'] <= 0 || $archivo['size'] > MAX_BYTES_IMAGEN) {
        throw new RuntimeException('archivo_invalido');
    }
    // El archivo debe venir de un formulario real, no de una ruta inventada
    if (!is_uploaded_file($archivo['tmp_name'])) {
        throw new RuntimeException('archivo_invalido');
    }

    // Tipo REAL del archivo, leído de su contenido con finfo.
    // No se confía en la extensión ni en $archivo['type'], que los manda el navegador.
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $tipoReal = $finfo->file($archivo['tmp_name']);
    if (!isset(TIPOS_IMAGEN[$tipoReal])) {
        throw new RuntimeException('archivo_invalido');
    }

    // Crea la carpeta de subidas si todavía no existe (por ejemplo, en el hosting)
    $carpeta = rutaEnDisco(CARPETA_SUBIDAS);
    if (!is_dir($carpeta) && !mkdir($carpeta, 0755, true)) {
        throw new RuntimeException('error_servidor');
    }
    asegurarHtaccessSubidas($carpeta);

    // Nombre nuevo con uniqid(): se ignora el nombre original (puede traer "../" o ".php")
    $nombreNuevo = str_replace('.', '_', uniqid('equipo_', true)) . '.' . TIPOS_IMAGEN[$tipoReal];

    if (!move_uploaded_file($archivo['tmp_name'], $carpeta . $nombreNuevo)) {
        throw new RuntimeException('error_servidor');
    }

    // En la BD se guarda solo la ruta, no la imagen
    return CARPETA_SUBIDAS . $nombreNuevo;
}

/* ---------------------------------------------------------
   Borra del disco una foto subida por el admin.
   Solo borra archivos de img/equipos/subidas/: las fotos iniciales
   y sin-imagen.svg nunca se tocan.
   --------------------------------------------------------- */
function borrarFotoEquipo(?string $ruta): void
{
    if ($ruta === null || strpos($ruta, CARPETA_SUBIDAS) !== 0) {
        return;
    }
    // basename() quita cualquier "../" para no salir de la carpeta
    $archivo = rutaEnDisco(CARPETA_SUBIDAS . basename($ruta));
    if (is_file($archivo)) {
        unlink($archivo);
    }
}

/* ---------------------------------------------------------
   Si en el servidor falta el .htaccess de la carpeta de subidas
   (por ejemplo, porque no se copió al hosting), lo vuelve a crear.
   El archivo original está en img/equipos/subidas/.htaccess.
   --------------------------------------------------------- */
function asegurarHtaccessSubidas(string $carpeta): void
{
    $ruta = $carpeta . '.htaccess';
    if (is_file($ruta)) {
        return;
    }
    $contenido = "# Creado por php/equipos_funciones.php: aquí no se ejecuta PHP\n"
        . "Options -Indexes\n"
        . "<IfModule mod_authz_core.c>\n"
        . "    <FilesMatch \"\\.(?i:php[0-9]?|phtml|phar|phps|pht|cgi|pl|py|sh)$\">\n"
        . "        Require all denied\n"
        . "    </FilesMatch>\n"
        . "</IfModule>\n";
    file_put_contents($ruta, $contenido);
}
