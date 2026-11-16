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

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Error de conexión con la base de datos.");
}
?>

