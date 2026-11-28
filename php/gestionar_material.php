<?php
// Catálogo de materiales (solo admin, formularios de materiales.php):
//   - crear: agrega un material nuevo con su stock inicial
//   - sumar: suma unidades al stock de un material (cuando llega un pedido)
session_start();
require_once 'conexion.php';
require_once 'equipos_funciones.php';     // esAdmin(), tokenValido()
require_once 'materiales_funciones.php';  // UNIDADES_MATERIAL, cantidadValida()

if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !esAdmin() || !tokenValido($_POST['token'] ?? null)) {
    header('Location: ../materiales.php?error=sin_permiso');
    exit;
}

$accion = $_POST['accion'] ?? '';

if ($accion === 'crear') {
    $nombre = trim($_POST['nombre'] ?? '');
    $unidad = $_POST['unidad'] ?? '';
    // El stock inicial puede ser 0, por eso no se usa cantidadValida (que pide mínimo 1)
    $stock  = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);

    if ($nombre === '' || mb_strlen($nombre) > 100 || !in_array($unidad, UNIDADES_MATERIAL, true) || $stock === false) {
        header('Location: ../materiales.php?error=material');
        exit;
    }

    // El nombre es UNIQUE en la BD: se revisa antes para dar un aviso claro
    $consulta = $pdo->prepare('SELECT COUNT(*) FROM materiales WHERE nombre = ?');
    $consulta->execute([$nombre]);
    if ((int) $consulta->fetchColumn() > 0) {
        header('Location: ../materiales.php?error=material_repetido');
        exit;
    }

    $insertar = $pdo->prepare('INSERT INTO materiales (nombre, unidad, stock) VALUES (?, ?, ?)');
    $insertar->execute([$nombre, $unidad, $stock]);
    header('Location: ../materiales.php?ok=material_guardado');
    exit;
}

if ($accion === 'sumar') {
    $id       = (int) ($_POST['id'] ?? 0);
    $cantidad = cantidadValida($_POST['cantidad'] ?? '');

    if ($cantidad === null) {
        header('Location: ../materiales.php?error=cantidad');
        exit;
    }

    $sumar = $pdo->prepare('UPDATE materiales SET stock = stock + ? WHERE id = ?');
    $sumar->execute([$cantidad, $id]);
    if ($sumar->rowCount() === 0) {
        header('Location: ../materiales.php?error=datos_invalidos');
        exit;
    }
    header('Location: ../materiales.php?ok=stock_actualizado');
    exit;
}

header('Location: ../materiales.php?error=datos_invalidos');
exit;
