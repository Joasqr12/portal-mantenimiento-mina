<?php
/* =========================================================
   head.php - Contenido común del <head> de todas las páginas.
   Antes de incluirlo, la página define:  $tituloPagina = 'Equipos';
   Uso:  <head><?php include 'php/head.php'; ?></head>
   ========================================================= */
$tituloPagina = $tituloPagina ?? 'Portal';
?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portal web de mantenimiento mina">
    <title><?= htmlspecialchars($tituloPagina) ?> - Mantenimiento Mina</title>

    <!-- Google Fonts: Inter (texto), Rajdhani (títulos) y Material Symbols (iconos) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Rajdhani:wght@500;600;700&amp;family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&amp;display=swap">

    <link rel="stylesheet" href="css/estilos.css">
    <script src="js/tema.js"></script>
