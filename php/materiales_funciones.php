<?php
// Datos de la solicitud de materiales.
// Lo usan materiales.php y los php/ que guardan o cambian solicitudes y materiales

// Estados de la solicitud tal como están en la BD => [texto, clase CSS del color]
const ESTADOS_SOLICITUD = [
    'pendiente' => ['Pendiente', 'estado-pendiente'],   // amarillo
    'aprobada'  => ['Aprobada',  'estado-activo'],      // verde
    'rechazada' => ['Rechazada', 'estado-inactivo'],    // rojo
    'entregada' => ['Entregada', 'estado-resuelto'],    // verde
];

// Unidades que se pueden elegir al crear un material
const UNIDADES_MATERIAL = ['unidades', 'litros', 'kg', 'metros', 'pares'];

// Convierte un texto a número entero entre 1 y $maximo; si no lo es, devuelve null.
// filter_var es más estricto que (int): "3abc" o "2.5" no pasan
function cantidadValida($texto, int $maximo = 100000): ?int
{
    $numero = filter_var($texto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $maximo]]);
    return $numero === false ? null : $numero;
}
