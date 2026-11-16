<?php
/* =========================================================
   conexion_hosting.ejemplo.php - PLANTILLA para el hosting

   1. En el servidor, copia este archivo como php/conexion_hosting.php
   2. Escribe los datos de MySQL que te da el panel del hosting.
   3. NO subas conexion_hosting.php a GitHub (ya está en .gitignore).
   php/conexion.php lo carga solo si existe.
   ========================================================= */

// En producción los errores de PHP no se muestran al visitante
// (pueden revelar rutas, consultas o contraseñas); se guardan en el log.
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

$host = 'sqlXXX.hosting.com';        // "MySQL Host" del panel
$db   = 'usuario_mantenimiento_mina'; // nombre de la BD creada en el panel
$user = 'usuario_mysql';
$pass = 'contraseña_mysql';
