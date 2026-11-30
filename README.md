# MindNotes

Aplicación personal para capturar y organizar notas, construida con **Laravel 12**, **Inertia 2** y **Vue 3**.

## Estado del proyecto

**Funciona:**
- Registro, inicio de sesión, recuperación y verificación de correo (Laravel Breeze).
- Perfil de usuario (editar datos, cambiar contraseña y eliminar cuenta).
- CRUD completo de notas: crear, listar, buscar, ver, editar y borrar, con autorización por usuario.
- Notas con carpeta, etiquetas, color, favorito y coordenadas de geolocalización.
- Carpetas y etiquetas como entidades propias: crear, renombrar, colorear y eliminar, con recuento de notas y filtros en el listado.
- Favoritos con filtro rápido desde el menú y botón de estrella en cada nota.
- Papelera con borrado suave, restauración y eliminación definitiva.
- Mapa con Leaflet y OpenStreetMap: marcadores por nota, lista lateral y filtros por carpeta, etiqueta y favorito.
- Paginación en notas, papelera, carpetas y etiquetas (5, 10, 25 o 50 por página) que conserva los filtros activos.
- Dashboard con el total de notas, las notas de la semana y acceso rápido a las recientes.
- 91 tests automatizados (Breeze + notas + carpetas + etiquetas + favoritos + papelera + mapa + paginación + perfil).

**Pendiente (próximas fases):**
- Tests de frontend.
- Traducción completa al español e i18n.

## Requisitos

- PHP 8.2 o superior (con extensiones SQLite o MySQL, según la base de datos).
- Composer 2.
- Node.js 20 o superior y npm.
- Opcional: Docker para usar Laravel Sail con MySQL.

## Instalación con SQLite (recomendado para empezar)

```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
```

Crea el archivo de base de datos vacío:

```bash
# macOS / Linux
touch database/database.sqlite

# Windows (PowerShell)
New-Item -ItemType File database/database.sqlite
```

Después:

```bash
php artisan migrate
npm run build
php artisan serve
```

Para desarrollo con recarga automática, usa dos terminales:

```bash
npm run dev
php artisan serve
```

También puedes usar `composer dev`, que arranca el servidor, la cola, los logs y Vite a la vez.

## Instalación con Docker (Laravel Sail + MySQL)

```bash
composer install
cp .env.example .env
```

Descomenta en `.env` las variables `DB_*` y `WWWUSER`/`WWWGROUP` del bloque de Sail, y después:

```bash
# macOS / Linux
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate

# Windows (PowerShell)
.\vendor\bin\sail.bat up -d
.\vendor\bin\sail.bat artisan key:generate
.\vendor\bin\sail.bat artisan migrate
```

Instala los assets y compila el frontend con `npm install` y `npm run dev`.

## Comandos útiles

| Comando | Descripción |
|---|---|
| `npm run dev` | Servidor de Vite para desarrollo |
| `npm run build` | Compila CSS/JS en `public/build` |
| `php artisan test` | Ejecuta la batería de tests |
| `php artisan migrate` | Aplica las migraciones |
| `php artisan db:seed` | Crea el usuario de prueba `test@example.com` |
| `vendor/bin/pint` | Formatea el código PHP |

Si añades una vista Inertia nueva, ejecuta `npm run build` antes de `php artisan test`: los tests renderizan el Blade y necesitan el manifest de Vite actualizado.

## Estructura relevante

- `app/Models/Note.php`, `Folder.php` y `Tag.php` — modelos.
- `app/Policies/NotePolicy.php`, `FolderPolicy.php` y `TagPolicy.php` — autorización por usuario.
- `app/Http/Controllers/NotesController.php`, `FolderController.php` y `TagController.php` — controladores.
- `app/Http/Requests/` — validación de formularios de carpetas y etiquetas.
- `resources/js/Pages/Dashboard.vue` — pantalla principal.
- `resources/js/Pages/Notes/` — vistas del CRUD (Index, Create, Show, Edit, Trash, Map).
- `resources/js/Pages/Folders/` y `resources/js/Pages/Tags/` — vistas de carpetas y etiquetas.
- `routes/web.php` — rutas de la aplicación.
- `database/migrations/` — esquema de la base de datos.
- `tests/Feature/` — tests de notas, carpetas, etiquetas, favoritos, papelera, mapa y paginación.

## Notas de configuración

- La verificación de correo está desactivada de facto: `User` no implementa `MustVerifyEmail`. Si la activas, el middleware `verified` empezará a aplicarse al dashboard.
- `MAIL_MAILER=log` por defecto: los correos de reset/verificación se escriben en `storage/logs`, no se envían.
- El mapa usa teselas de OpenStreetMap, así que necesita conexión a internet para cargar los tiles; los marcadores salen de `latitude` y `longitude` de cada nota.
- El frontend usa el paquete npm `ziggy-js` para las rutas; el paquete Composer `tightenco/ziggy` genera la definición global con `@routes` en `resources/views/app.blade.php`.
