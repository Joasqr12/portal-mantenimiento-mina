<?php
// Contenido del <head> que comparten todas las paginas.
// Antes de incluirlo, la pagina define:  $tituloPagina = 'Equipos';
$tituloPagina = $tituloPagina ?? 'Portal';
?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portal web de mantenimiento mina">
    <title><?= htmlspecialchars($tituloPagina) ?> - Mantenimiento Mina</title>

    <!-- Google Fonts: Inter, Rajdhani y los iconos Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Rajdhani:wght@500;600;700&amp;family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&amp;display=swap">

    <link rel="stylesheet" href="css/estilos.css">
    <link rel="stylesheet" href="css/chatbot.css">
    <script src="js/tema.js"></script>
