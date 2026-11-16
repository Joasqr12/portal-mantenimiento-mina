# Integrante 3: CRUD de equipos, imágenes y hosting

Rama: `crud-equipos`

## Archivos de esta parte

| Archivo | Qué hace |
|---|---|
| `equipos.php` | Lista los equipos desde MySQL con su miniatura, filtros, historial y el formulario del admin (agregar o editar con foto) |
| `js/equipos.js` | Filtros por nombre, ubicación y estado; modal de historial; confirmación antes de eliminar. Ya no usa `innerHTML` con datos (se corrigió el XSS) |
| `css/equipos.css` | Contadores del inicio, botones de la tabla e historial |
| `php/equipos_funciones.php` | Estados válidos, revisión del rol admin, token CSRF, subida y borrado de fotos |
| `php/guardar_equipo.php` | INSERT o UPDATE del equipo con la foto validada (solo admin) |
| `php/eliminar_equipo.php` | DELETE del equipo y `unlink()` de su foto (solo admin, solo por POST) |
| `php/historial_equipo.php` | Devuelve en JSON los datos y reportes de un equipo |
| `img/equipos/subidas/.htaccess` | Impide ejecutar PHP en la carpeta de fotos subidas |
| `php/conexion_hosting.ejemplo.php` | Plantilla de la conexión del hosting, con `display_errors` apagado |

También cambiaron: `inicio.php` (contadores), `php/conexion.php` (carga `conexion_hosting.php` si existe) y `.gitignore` (para que el `.htaccess` de `subidas/` sí se suba al repositorio).

## Instalación local (XAMPP)

1. Importar `bd/mantenimiento_mina.sql` en phpMyAdmin (ya trae la columna `ubicacion` y las fotos en `img/equipos/`).
2. Entrar con `admin` y la contraseña que el grupo compartió por privado.

## Prueba final (antes de subir al hosting)

Con XAMPP mostrando los errores de PHP y la consola del navegador abierta (F12):

- [ ] Login como admin: entra al inicio y se ven los 3 contadores.
- [ ] Clic en un contador: abre Equipos ya filtrado por ese estado.
- [ ] Usuarios: crear un técnico (contraseña de 6 o más caracteres).
- [ ] Equipos: agregar un equipo con foto JPG; aparece la miniatura y el archivo queda en `img/equipos/subidas/`.
- [ ] Editar ese equipo con otra foto: el archivo anterior se borra de `subidas/`.
- [ ] Intentar subir un .pdf o una imagen de más de 2 MB: sale el aviso de error.
- [ ] Agregar un equipo sin foto: muestra `sin-imagen.svg`.
- [ ] Código repetido (por ejemplo, EQ-001): sale "Ya existe un equipo con ese código".
- [ ] Filtros: buscar por nombre, por ubicación y por estado.
- [ ] Cerrar sesión y entrar como técnico: no ve el formulario ni los botones Editar y Eliminar.
- [ ] Como técnico: registrar un reporte; el estado del equipo cambia y los contadores también.
- [ ] Historial: el modal muestra la foto grande y el reporte nuevo.
- [ ] Como técnico: enviar un mensaje de contacto.
- [ ] Como admin: Mensajes muestra el contador, y el mensaje se puede marcar como leído.
- [ ] Eliminar un equipo subido: desaparece de la tabla y su foto se borra de `subidas/`.
- [ ] Sin Warnings ni Notices de PHP y sin errores en la consola.
- [ ] Revisar en phpMyAdmin que todo quedó guardado.

## Subir al hosting gratuito (ejemplo: InfinityFree)

1. Crear la cuenta y el sitio. En el panel, ir a **MySQL Databases**, crear la base y anotar host, nombre, usuario y contraseña.
2. En el **phpMyAdmin** del hosting, importar `mantenimiento_mina.sql`. Antes de importar, quitar las líneas `CREATE DATABASE` y `USE mantenimiento_mina;`, porque en el hosting la base ya existe y tiene otro nombre.
3. Copiar `php/conexion_hosting.ejemplo.php` como `php/conexion_hosting.php` y poner los datos del paso 1. Este archivo no va a GitHub.
4. Subir los archivos a `htdocs/` con el **File Manager** o por FTP (FileZilla). Incluir `img/equipos/subidas/.htaccess`, que es un archivo oculto. No subir las carpetas `bd/` ni `documentacion/`.
5. Si el panel tiene la opción **Alter PHP Config** o similar, dejar `display_errors` en Off. Igual, `conexion_hosting.php` lo apaga desde el código.
6. Activar el **SSL gratuito** en el panel y abrir el sitio con `https://`. Si quieren forzar HTTPS, agregar esto en un `.htaccess` en la raíz del hosting (no en XAMPP):

   ```apache
   RewriteEngine On
   RewriteCond %{HTTPS} off
   RewriteCond %{HTTP:X-Forwarded-Proto} !https
   RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   ```

7. Repetir la prueba final en el sitio publicado.
