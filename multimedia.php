<?php
require_once 'php/verificar_sesion.php';

$tituloPagina = 'Multimedia';
$paginaActual = 'multimedia';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <?php include 'php/head.php'; ?>
</head>

<body>
    <?php include 'php/menu.php'; ?>

    <main id="contenido">
        <section>
            <h2>Multimedia técnica</h2>
            <p>Material básico de apoyo relacionado con seguridad y mantenimiento de equipos.</p>

            <div class="media-box">
                <img src="img/ventilacion.svg" alt="Ilustración de un equipo de ventilación">
                <div>
                    <h3>Equipo de ventilación</h3>
                    <p>Antes de realizar una intervención se debe revisar el estado del equipo y registrar las observaciones encontradas.</p>
                    <p>Este recurso complementa la información mostrada en el portal.<br>El contenido es demostrativo para el avance del proyecto.</p>
                </div>
            </div>

            <h3 class="subtitulo">Equipos de la mina</h3>
            <p>Haz clic en una foto para verla en grande.</p>
            <div class="galeria">
                <figure>
                    <button type="button" class="img-ampliar" data-modal-imagen="img/equipos/perforadora-jumbo.jpg"
                        data-modal-titulo="Perforadora jumbo" data-modal-alt="Perforadora jumbo de dos brazos trabajando dentro de un túnel">
                        <img src="img/equipos/perforadora-jumbo.jpg" alt="Perforadora jumbo de dos brazos trabajando dentro de un túnel" loading="lazy">
                    </button>
                    <figcaption>Perforadora jumbo</figcaption>
                </figure>
                <figure>
                    <button type="button" class="img-ampliar" data-modal-imagen="img/equipos/camion-cat-797.jpg"
                        data-modal-titulo="Camión minero CAT 797" data-modal-alt="Camión minero Caterpillar 797 circulando por un camino de la mina">
                        <img src="img/equipos/camion-cat-797.jpg" alt="Camión minero Caterpillar 797 circulando por un camino de la mina" loading="lazy">
                    </button>
                    <figcaption>Camión minero CAT 797</figcaption>
                </figure>
                <figure>
                    <button type="button" class="img-ampliar" data-modal-imagen="img/equipos/cargador-scooptram.jpg"
                        data-modal-titulo="Cargador de bajo perfil" data-modal-alt="Cargador subterráneo naranja con la cuchara llena de roca">
                        <img src="img/equipos/cargador-scooptram.jpg" alt="Cargador subterráneo naranja con la cuchara llena de roca" loading="lazy">
                    </button>
                    <figcaption>Cargador subterráneo (LHD)</figcaption>
                </figure>
                <figure>
                    <button type="button" class="img-ampliar" data-modal-imagen="img/equipos/excavadora-komatsu.jpg"
                        data-modal-titulo="Excavadora hidráulica Komatsu" data-modal-alt="Excavadora hidráulica amarilla Komatsu PC650 sobre orugas">
                        <img src="img/equipos/excavadora-komatsu.jpg" alt="Excavadora hidráulica amarilla Komatsu PC650 sobre orugas" loading="lazy">
                    </button>
                    <figcaption>Excavadora hidráulica Komatsu</figcaption>
                </figure>
            </div>

            <div class="video-box">
                <h3>Video de taller de mantenimiento</h3>
                <p>Un taller de reparación explica cómo se fabrican y reparan piezas de equipos.</p>
                <video controls preload="metadata">
                    <source src="media/mantenimiento_taller.webm" type="video/webm">
                    Tu navegador no admite la etiqueta video.
                </video>
            </div>

            <div class="audio-box">
                <h3>Audio de alerta</h3>
                <p>Ejemplo de una señal de aviso utilizada como recurso multimedia.</p>
                <audio controls preload="metadata">
                    <source src="media/alarma_mantenimiento.mp3" type="audio/mpeg">
                    <source src="media/alarma_mantenimiento.ogg" type="audio/ogg">
                    Tu navegador no admite la etiqueta audio.
                </audio>
            </div>

            <div class="creditos" id="creditos">
                <h3>Créditos de multimedia</h3>
                <ul>
                    <li>Ilustración de ventilación (<code>img/ventilacion.svg</code>) e imagen por defecto
                        (<code>img/equipos/sin-imagen.svg</code>): creadas por el equipo del proyecto.</li>
                    <li>Perforadora jumbo: «Ceneri Base Tunnel Drilling Jumbo», de Martin Chovanec,
                        <a href="https://creativecommons.org/licenses/by-sa/4.0" target="_blank" rel="noopener">CC BY-SA 4.0</a>,
                        <a href="https://commons.wikimedia.org/wiki/File:Ceneri_Base_Tunnel_Drilling_Jumbo.jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.
                        Redimensionada.</li>
                    <li>Camión minero CAT 797: «Caterpillar 797 Mining Truck», de Wilson Hui,
                        <a href="https://creativecommons.org/licenses/by/2.0" target="_blank" rel="noopener">CC BY 2.0</a>,
                        <a href="https://commons.wikimedia.org/wiki/File:Caterpillar_797_Mining_Truck_(14745198060).jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.
                        Recortada y redimensionada.</li>
                    <li>Cargador subterráneo: «Load haul dump machine», de ПАО «Гайский ГОК»,
                        <a href="https://creativecommons.org/licenses/by-sa/4.0" target="_blank" rel="noopener">CC BY-SA 4.0</a>,
                        <a href="https://commons.wikimedia.org/wiki/File:Load_haul_dump_machine.jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.
                        Redimensionada.</li>
                    <li>Excavadora Komatsu: «Komatsu PC650LC-11 crawler hydraulic excavator», de Jonathan Cutrer,
                        <a href="https://creativecommons.org/publicdomain/zero/1.0/" target="_blank" rel="noopener">CC0 (dominio público)</a>,
                        <a href="https://commons.wikimedia.org/wiki/File:Komatsu_PC650LC-11_crawler_hydraulic_excavator.jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.
                        Redimensionada.</li>
                    <li>Video: «3rd MLG Machine Shop Innovation», de Tech. Sgt. Lynette Rolen (Fuerza Aérea de EE. UU.),
                        dominio público,
                        <a href="https://commons.wikimedia.org/wiki/File:3rd_MLG_Machine_Shop_Innovation_(996715).webm" target="_blank" rel="noopener">Wikimedia Commons</a>.
                        Se usa la versión de 480p.</li>
                    <li>Audio: «Alarm or siren», de stephan, dominio público (PDSounds),
                        <a href="https://commons.wikimedia.org/wiki/File:Alarm_or_siren.ogg" target="_blank" rel="noopener">Wikimedia Commons</a>.</li>
                    <!-- Si se agrega otra imagen, video o audio: una línea más con autor, sitio y licencia -->
                </ul>
            </div>
        </section>
    </main>

    <?php include 'php/pie.php'; ?>
</body>

</html>
