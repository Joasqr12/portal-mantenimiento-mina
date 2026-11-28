<?php
// En el hosting existe php/conexion_hosting.php (está en .gitignore, no va a GitHub):
// trae los datos de la BD del hosting y apaga display_errors.
// En XAMPP ese archivo no existe y se usan los datos locales.
if (file_exists(__DIR__ . '/conexion_hosting.php')) {
    require __DIR__ . '/conexion_hosting.php';
} else {
    $host = 'localhost';
    $db   = 'mantenimiento_mina';
    $user = 'root';
    $pass = '';
}
$charset = 'utf8mb4';

// XAMPP viene con la zona horaria de Europa (Berlín); date() debe dar la hora de Perú
date_default_timezone_set('America/Lima');

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// Si una consulta falla y ninguna página atrapa el error, en vez del "Fatal error"
// (que muestra rutas y SQL) se ve un aviso simple. El detalle queda en el log de PHP.
set_exception_handler(function ($e) {
    error_log($e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    // Los archivos de la carpeta php/ necesitan subir un nivel para llegar a inicio.php
    $inicio = basename(dirname($_SERVER['SCRIPT_NAME'])) === 'php' ? '../inicio.php' : 'inicio.php';
    echo '<p>Ocurrió un problema inesperado. Inténtalo de nuevo en un momento. '
       . '<a href="' . $inicio . '">Volver al inicio</a></p>';
});

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Error de conexión con la base de datos.");
}
?>

