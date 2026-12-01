<?php
// Crea las tablas y los datos iniciales en MySQL. El Dockerfile lo ejecuta cada
// vez que arranca el portal en Railway; si ya existe la tabla usuarios, no toca los datos.
// conexion.php termina con die() (código 0) si no conecta: sin esto el portal arrancaría
$listo = false;
register_shutdown_function(function () {
    global $listo;
    if (!$listo) {
        exit(1);
    }
});
require __DIR__ . '/../php/conexion.php';

// Railway usa hora UTC; así CURRENT_TIMESTAMP se guarda y se lee con la hora de Perú
$pdo->exec("SET PERSIST time_zone = '-05:00'");

if ($pdo->query("SHOW TABLES LIKE 'usuarios'")->fetchColumn()) {
    $listo = true;
    echo "La base de datos ya existe, no se cambia nada.\n";
    exit;
}

// Railway ya crea la base de datos: se quitan CREATE DATABASE y USE del script.
// Las tablas toman el juego de caracteres que traía ese CREATE DATABASE.
$pdo->exec('ALTER DATABASE CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$sql = file_get_contents(__DIR__ . '/mantenimiento_mina.sql');
$sql = preg_replace('/^(CREATE DATABASE|USE)\b[^;]*;/mi', '', $sql);

// Se ejecuta instrucción por instrucción para que cualquier error detenga el arranque
foreach (preg_split('/;\s*$/m', $sql) as $instruccion) {
    $instruccion = trim(preg_replace('/^\s*--.*$/m', '', $instruccion));
    if ($instruccion !== '') {
        $pdo->exec($instruccion);
    }
}
$listo = true;
echo "Base de datos creada.\n";
