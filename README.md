# Portal de Mantenimiento Mina

Proyecto final del curso **Taller de Programación Web**: portal web para gestionar el mantenimiento en interior mina: equipos, reportes, reservas de maquinaria, materiales y mensajes.

- **APF2** (etiqueta `apf2`): HTML, CSS y JavaScript.
- **APF3**: PHP + MySQL, login con roles, equipos con foto, reportes, contacto y mensajes.
- **Avance final**: reservas, materiales con stock, seguimiento y exportación de reportes, respuestas a mensajes, panel de inicio, perfil, asistente (chatbot) y publicación en Railway.

Sitio publicado: https://portal-production-d4038c2c.up.railway.app

## Cómo correrlo

1. Instalar [XAMPP](https://www.apachefriends.org/) y encender **Apache** y **MySQL**.
2. Copiar la carpeta `portal-mantenimiento-mina` (o clonar el repositorio) dentro de `C:\xampp\htdocs\`.
3. En phpMyAdmin, importar `bd/mantenimiento_mina.sql`: crea la base `mantenimiento_mina`, sus 7 tablas y los datos iniciales.
4. Abrir `http://localhost/portal-mantenimiento-mina/` y entrar con el usuario `admin`. La contraseña se entrega aparte: en el código solo está su hash.

Si otro MySQL de Windows ocupa el puerto 3306, hay que detener ese servicio antes de encender el de XAMPP.

## Páginas

| Página | Para qué sirve |
|---|---|
| `inicio.php` | Panel: equipos y reportes por estado, y lo que el admin debe aprobar |
| `equipos.php` | Lista, filtros e historial; el admin agrega, edita y elimina |
| `reportes.php` | Registro, cambio de estado, filtros, CSV e impresión |
| `reservas.php` | Reserva de maquinaria por fecha y hora, sin cruces |
| `materiales.php` | Solicitudes de material y control de stock |
| `multimedia.php` | Fotos, video y audio de apoyo, con sus créditos |
| `contacto.php` | Enviar mensajes y leer la respuesta |
| `perfil.php` | Datos de la cuenta y cambio de contraseña |
| `mensajes.php` y `usuarios.php` | Solo admin: responder mensajes y gestionar técnicos |

## Publicación en Railway

El `Dockerfile` usa PHP 8.2 con Apache. `railway/conexion_railway.php` lee los datos de MySQL de las variables del servicio y `bd/inicializar.php` crea las tablas al arrancar, solo si no existen. Se publica con `railway up`, no desde GitHub.

## Ramas de trabajo (APF3)

| Rama | Responsable de |
|---|---|
| `bd-login` | Base de datos MySQL, conexión PDO y login con PHP |
| `formularios-php` | Formularios de contacto y reportes procesados con PHP |
| `crud-equipos` | CRUD de equipos y subida al hosting |
| `diseno-js` | Google Fonts, Material Symbols (sin Font Awesome), menú hamburguesa, modal, toast, validación JS, imágenes |

## Cómo usar las piezas de diseño (rama `diseno-js`)

**Estructura de cada página PHP.** El `<head>`, el encabezado con el menú y el pie están en `php/` y se incluyen, así el menú es igual en todas las páginas:

```php
<?php
require_once 'php/verificar_sesion.php';
$tituloPagina = 'Mensajes';      // título de la pestaña
$paginaActual = 'mensajes';      // marca el enlace activo del menú
?>
<!DOCTYPE html>
<html lang="es">
<head><?php include 'php/head.php'; ?></head>
<body>
    <?php include 'php/menu.php'; ?>
    <main id="contenido"> ... </main>
    <?php include 'php/pie.php'; ?>
    <script src="js/mi_pagina.js"></script>   <!-- scripts propios, después del pie -->
</body>
</html>
```

`php/menu.php` muestra **Mensajes** (con el contador de no leídos) y **Usuarios** solo si `$_SESSION['rol']` es `admin`. Eso es solo visual: cada página de admin debe revisar el rol también en su PHP.

**Avisos (toast) después de guardar.** PHP redirige con una clave y la página muestra el aviso sola:

```php
header('Location: reportes.php?ok=reporte_guardado');      // aviso verde
header('Location: contacto.php?error=datos_invalidos');    // aviso rojo
```

Las claves válidas están en `mensajesUrl` dentro de `js/comun.js` (si necesitas una nueva, agrégala ahí). Desde JavaScript: `Toast.exito('Texto')`, `Toast.error('Texto')`.

**Modal.** `Modal.abrir({ titulo: 'Bomba de agua', contenido: nodoOTexto })` y `Modal.abrirImagen(ruta, alt, titulo)`. Un botón con `data-modal-imagen="img/equipos/foto.jpg"` abre la foto grande sin escribir JS (ver `js/equipos.js`).

**Validación en el navegador.** Basta con poner `data-validar` en el `<form>` y usar `required`, `minlength`, `type="email"`, etc. Los formularios que guardan datos llevan además un token CSRF (`tokenCsrf()` y `tokenValido()` en `php/equipos_funciones.php`). Para subir imágenes:

```html
<input type="file" name="foto" accept="image/jpeg,image/png,image/webp"
       data-tipos="image/jpeg,image/png,image/webp" data-max-mb="2" data-vista-previa="#previa">
<img id="previa" class="vista-previa" alt="Vista previa" hidden>
```

Esto solo ayuda al usuario: **el servidor siempre debe validar de nuevo**.

**Colores por estado y miniaturas.** `<span class="estado estado-operativo">`, `estado-mantenimiento` o `estado-fuera-de-servicio`. En JS: `Portal.claseEstado('Fuera de servicio')` devuelve la clase. Miniatura en tabla: `<img class="miniatura" ...>`. Para meter texto del usuario en `innerHTML`, usar `Portal.escaparHtml(texto)`.

**Tema claro/oscuro** con el botón de la luna/sol del encabezado (se recuerda en el navegador).

## Asistente (chatbot) del portal

Burbuja amarilla abajo a la derecha en todas las páginas con sesión iniciada. Responde con **datos reales de la BD** buscando palabras clave (no usa IA ni API externas, funciona igual en XAMPP y en Railway).

| Archivo | Qué hace |
|---|---|
| `php/chatbot.php` | Recibe la pregunta por POST y responde en JSON (`texto`, `enlaces`, `sugerencias`) |
| `js/chatbot.js` | Dibuja el chat, envía las preguntas y guarda la conversación en `sessionStorage` (se borra al cerrar sesión) |
| `css/chatbot.css` | Estilos (sigue el tema claro/oscuro) |

Se activa solo: `php/head.php` carga el CSS y `php/pie.php` carga el JS si hay sesión.

Preguntas que entiende (ejemplos):

- **Equipos:** «estado de los equipos», «equipos en mantenimiento», «EQ-002», «camión»
- **Reportes:** «reportes pendientes», «mis reportes»
- **Materiales:** «stock de materiales», «materiales con poco stock», «aceite»
- **Reservas y solicitudes:** «mis reservas», «reservas pendientes», «mis solicitudes»
- **Solo admin:** «mensajes sin leer», «usuarios»

El técnico solo ve sus propios reportes, reservas y solicitudes; el admin ve todo. Para agregar un tema nuevo: crear una función en `php/chatbot.php` y sumar su palabra clave en el bloque final (el orden importa).

## Reglas del grupo

1. **Nadie hace push directo a `main`.**
2. Cada uno trabaja en **su rama**.
3. El código entra a `main` **solo por Pull Request**, revisado por otro compañero.
4. Antes de empezar cada día: **Pull** de `main` y actualizar tu rama con `main`.
5. Si algo se rompe en `main`: **Revert** del Pull Request. **Nunca** force push.

## Consejos

- Commits pequeños y seguidos, con mensajes claros (ej. `Agrega tabla equipos al SQL`).
- Cada uno toca solo sus archivos para evitar conflictos.
- No subir contraseñas del hosting: la conexión del servidor va en `php/conexion_hosting.php`, que está en `.gitignore`.
