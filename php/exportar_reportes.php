<?php
// Descarga los reportes como archivo CSV (se abre con Excel).
// Lo usa el botón "Exportar a CSV" de reportes.php, que manda los filtros en la URL.
session_start();
require_once 'conexion.php';
require_once 'filtros_reportes.php';   // los mismos filtros de la tabla: $where y $parametros

// Solo usuarios con sesión iniciada (los mismos que ven la tabla de reportes)
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}

// Misma consulta que la tabla de reportes.php (JOIN para traer nombres, no ids)
$consulta = $pdo->prepare("SELECT r.fecha, r.hora, e.codigo, e.nombre AS equipo, u.nombre AS tecnico,
                                  r.titulo, r.tipo, r.estado, r.descripcion
                           FROM reportes r
                           JOIN equipos e ON e.id = r.equipo_id
                           JOIN usuarios u ON u.id = r.usuario_id
                           $where
                           ORDER BY r.fecha DESC, r.hora DESC");
$consulta->execute($parametros);
$reportes = $consulta->fetchAll();

// conexion.php deja un salto de línea al cerrar su bloque PHP; se borra para que
// el archivo empiece limpio (si no, Excel no reconoce las tildes)
if (ob_get_length()) {
    ob_clean();
}

// Estas cabeceras le dicen al navegador "esto es un archivo para descargar"
$nombreArchivo = 'reportes_' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');

// php://output = lo que se escribe aquí va directo a la descarga
$salida = fopen('php://output', 'w');

// BOM: 3 bytes que avisan a Excel que el texto está en UTF-8 (tildes y ñ)
fwrite($salida, "\xEF\xBB\xBF");

// Excel en Windows es-PE separa columnas con punto y coma
$separador = ';';

// Primera fila: títulos de las columnas
fputcsv($salida, ['Fecha', 'Hora', 'Código', 'Equipo', 'Técnico', 'Título', 'Tipo', 'Estado', 'Descripción'], $separador);

// Una fila por reporte. fputcsv pone comillas solo si hace falta
// (por ejemplo, si la descripción tiene ; o saltos de línea)
foreach ($reportes as $r) {
    fputcsv($salida, [
        $r['fecha'],
        substr($r['hora'], 0, 5),                    // 14:30:00 -> 14:30
        $r['codigo'],
        $r['equipo'],
        $r['tecnico'],
        $r['titulo'],
        $r['tipo'],
        $estadosReporte[$r['estado']] ?? $r['estado'],   // en_proceso -> En proceso
        $r['descripcion'],
    ], $separador);
}

fclose($salida);
exit;
