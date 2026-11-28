<?php
// Datos y funciones de las reservas de maquinaria.
// Lo usan reservas.php, php/guardar_reserva.php y php/gestionar_reserva.php

// Estados de la reserva tal como están en la BD => [texto, clase CSS del color]
const ESTADOS_RESERVA = [
    'pendiente' => ['Pendiente', 'estado-pendiente'],   // amarillo
    'aprobada'  => ['Aprobada',  'estado-activo'],      // verde
    'rechazada' => ['Rechazada', 'estado-inactivo'],    // rojo
    'cancelada' => ['Cancelada', 'estado-inactivo'],    // rojo
];

// ¿Ya hay una reserva APROBADA de ese equipo que se cruce con el horario pedido?
// Dos horarios se cruzan si uno empieza antes de que el otro termine, y termina después de que el otro empiece:
//   inicio_existente < fin_nuevo  Y  fin_existente > inicio_nuevo
// $excluirId sirve para no compararse consigo misma al aprobar
function hayCruceReserva(PDO $pdo, int $equipoId, string $inicio, string $fin, int $excluirId = 0): bool
{
    $consulta = $pdo->prepare("SELECT COUNT(*) FROM reservas
                               WHERE equipo_id = ? AND estado = 'aprobada' AND id <> ?
                                 AND fecha_inicio < ? AND fecha_fin > ?");
    $consulta->execute([$equipoId, $excluirId, $fin, $inicio]);
    return (int) $consulta->fetchColumn() > 0;
}
