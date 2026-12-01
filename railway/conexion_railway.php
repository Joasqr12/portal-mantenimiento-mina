<?php
// Solo para Railway: el Dockerfile copia este archivo como php/conexion_hosting.php.
// No lleva contraseñas: lee los datos de MySQL de las variables del servicio.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// El puerto va dentro de $host porque conexion.php arma "mysql:host=$host;dbname=$db"
$host = getenv('MYSQLHOST') . ';port=' . (getenv('MYSQLPORT') ?: '3306');
$db   = getenv('MYSQLDATABASE');
$user = getenv('MYSQLUSER');
$pass = getenv('MYSQLPASSWORD');
