<?php
// Pie de pagina y scripts comunes. Va al final del <body>.
// Los scripts de cada pagina (js/equipos.js, etc.) se cargan despues de este include.
?>
<footer>
    <p>Proyecto académico · Taller de Programación Web · 2026</p>
    <p>Fotos de Wikimedia Commons con licencia libre · <a href="multimedia.php#creditos">Ver créditos</a></p>
</footer>

<script src="js/toast.js"></script>
<script src="js/modal.js"></script>
<script src="js/validacion.js"></script>
<script src="js/comun.js"></script>
<?php if (isset($_SESSION['usuario_id'])): ?>
<!-- data-sesion cambia en cada inicio de sesión: así el chat no muestra la conversación de otro usuario -->
<script src="js/chatbot.js" data-sesion="<?= substr(hash('sha256', session_id()), 0, 16) ?>"></script>
<?php endif; ?>
