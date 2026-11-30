<?php
// Filtros de reportes (estado, tipo, equipo y fechas) que llegan por GET.
// Lo incluyen reportes.php (tabla) y php/exportar_reportes.php (CSV),
// así los dos usan exactamente los mismos filtros.
//
// Deja listas estas variables:
//   $estadosReporte  estados de la BD => texto que ve el usuario
//   $fEstado, $fTipo, $fEquipo, $fDesde, $fHasta   lo que eligió el usuario
//   $where, $parametros   para la consulta preparada
//   $hayFiltros      true si hay al menos un filtro válido
//   $queryFiltros    los filtros válidos en formato URL (f_estado=pendiente&...)

// Estados del reporte tal como están en la BD => texto que ve el usuario
$estadosReporte = [
    'pendiente'  => 'Pendiente',
    'en_proceso' => 'En proceso',
    'resuelto'   => 'Resuelto',
];

$fEstado = $_GET['f_estado'] ?? '';
$fTipo   = $_GET['f_tipo'] ?? '';
$fEquipo = (int) ($_GET['f_equipo'] ?? 0);
$fDesde  = $_GET['f_desde'] ?? '';
$fHasta  = $_GET['f_hasta'] ?? '';

// ¿El texto es una fecha real con formato AAAA-MM-DD? (2026-02-30 no pasa)
function esFechaValida(string $texto): bool
{
    $fecha = DateTime::createFromFormat('Y-m-d', $texto);
    return $fecha && $fecha->format('Y-m-d') === $texto;
}

// WHERE dinámico: solo se agregan las condiciones de los filtros que tienen un valor válido.
// Los valores nunca se pegan al SQL: van en $parametros y los reemplazan los "?" (consulta preparada)
$condiciones = [];
$parametros  = [];
$validos     = [];   // filtros válidos, para armar $queryFiltros

if (isset($estadosReporte[$fEstado])) {
    $condiciones[] = 'r.estado = ?';
    $parametros[]  = $fEstado;
    $validos['f_estado'] = $fEstado;
}
if (in_array($fTipo, ['Preventivo', 'Correctivo'], true)) {
    $condiciones[] = 'r.tipo = ?';
    $parametros[]  = $fTipo;
    $validos['f_tipo'] = $fTipo;
}
if ($fEquipo > 0) {
    $condiciones[] = 'r.equipo_id = ?';
    $parametros[]  = $fEquipo;
    $validos['f_equipo'] = $fEquipo;
}
if (esFechaValida($fDesde)) {
    $condiciones[] = 'r.fecha >= ?';
    $parametros[]  = $fDesde;
    $validos['f_desde'] = $fDesde;
}
if (esFechaValida($fHasta)) {
    $condiciones[] = 'r.fecha <= ?';
    $parametros[]  = $fHasta;
    $validos['f_hasta'] = $fHasta;
}

$hayFiltros = count($condiciones) > 0;
$where = $hayFiltros ? 'WHERE ' . implode(' AND ', $condiciones) : '';

// http_build_query arma "f_estado=pendiente&f_tipo=Correctivo" y codifica los caracteres especiales
$queryFiltros = http_build_query($validos);
