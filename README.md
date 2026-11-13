# Portal de Mantenimiento Mina

Proyecto final del curso **Taller de Programación Web**: portal web para registrar y consultar equipos y reportes de mantenimiento en interior mina.

- **APF2** (etiqueta `apf2`): HTML, CSS y JavaScript.
- **APF3** (en desarrollo): PHP + MySQL.

## Cómo correrlo

1. Instalar [XAMPP](https://www.apachefriends.org/) y encender **Apache** y **MySQL**.
2. Clonar el repositorio dentro de `C:\xampp\htdocs\`.
3. Importar `bd/mantenimiento_mina.sql` en phpMyAdmin (cuando exista).
4. Abrir `http://localhost/portal-mantenimiento-mina/`.

## Ramas de trabajo (APF3)

| Rama | Responsable de |
|---|---|
| `bd-login` | Base de datos MySQL, conexión PDO y login con PHP |
| `formularios-php` | Formularios de contacto y reportes procesados con PHP |
| `crud-equipos` | CRUD de equipos y subida al hosting |
| `diseno-js` | Google Fonts, Font Awesome, menú hamburguesa, modal, validación JS, imágenes |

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
