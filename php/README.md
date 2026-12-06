# Inventario en InfinityFree (PHP + MySQL)

Esta carpeta es la **versión para InfinityFree** del sistema de inventario. Usa **PHP 8.4 + MySQL/MariaDB**, que es lo único que ofrece el hosting gratuito de InfinityFree. La versión original en Python + SQLite queda en la carpeta principal del repositorio como referencia.

La base de datos es MySQL, así que **los datos se mantienen** aunque cierres el navegador, reinicies el sitio o subas una nueva versión de los archivos.

## Qué necesitás

- Una cuenta gratis en <https://infinityfree.com> con un sitio creado.
- La URL del sitio, por ejemplo `https://tu-sitio.infinityfreeapp.com`.
- Una base de datos MySQL creada desde el panel de InfinityFree.
- Los 4 datos de conexión que muestra el panel:
  - **Host** (por ejemplo `sql123.infinityfree.com`).
  - **Nombre de la base** (por ejemplo `if0_12345678_inventario`).
  - **Usuario** (por ejemplo `if0_12345678`).
  - **Contraseña** (la que elegiste al crear la base).
- Una forma de subir archivos: el **Administrador de archivos** del panel o un cliente **FTP** (FileZilla).

## Paso 1 — Crear la base de datos MySQL

1. Entrá al panel de InfinityFree: **Control Panel**.
2. Buscá **MySQL Databases**.
3. Escribí un nombre, por ejemplo `inventario`, y creá la base.
4. Anotá el **host**, el **nombre completo de la base**, el **usuario** y la **contraseña**. El nombre y el usuario suelen llevar un prefijo tipo `if0_12345678_`.
5. Si el panel te permite crear un usuario aparte, acordate de **asignarlo a la base** con todos los permisos.

No hace falta crear las tablas a mano: el instalador las crea solas.

## Paso 2 — Subir los archivos

Subí **el contenido de esta carpeta `php/`** dentro de `htdocs`, no la carpeta `php` completa.

La estructura debe quedar así:

```
htdocs/
├── index.php
├── install.php
├── config.php
├── schema.sql
├── .htaccess
├── lib/
│   ├── db.php
│   ├── demo.php
│   ├── helpers.php
│   ├── views.php
│   └── .htaccess
└── static/
    ├── style.css
    └── app.js
```

### Opción A: Administrador de archivos

1. En el panel, abrí **File Manager** y entrá a `htdocs`.
2. Borrá el archivo de ejemplo que trae InfinityFree (por ejemplo `index2.html`), si existe.
3. Comprimí el contenido de `php/` en un ZIP y subilo a `htdocs`.
4. Extraé el ZIP dentro de `htdocs`.
5. Verificá que `htdocs/index.php` exista directamente.

### Opción B: FTP con FileZilla

1. En el panel, abrí la cuenta FTP y anotá **host**, **usuario** y **contraseña**.
2. Conectate con FileZilla por el puerto 21.
3. Entrá a la carpeta `htdocs`.
4. Arrastrá **todo el contenido** de `php/` (incluido el archivo oculto `.htaccess`).
5. Activá en FileZilla *Servidor → Forzar la visualización de archivos ocultos* para no olvidarte de `.htaccess`.

> El archivo `.htaccess` es importante: hace que funcionen direcciones como `/productos` y `/reportes`.

## Paso 3 — Configurar `config.php`

1. En el administrador de archivos, editá `htdocs/config.php`.
2. Reemplazá los valores de ejemplo:

```php
return [
    'db_host' => 'sql123.infinityfree.com',
    'db_port' => 3306,
    'db_name' => 'if0_12345678_inventario',
    'db_user' => 'if0_12345678',
    'db_pass' => 'TU_CONTRASEÑA_REAL',
    'timezone' => 'America/Argentina/Buenos_Aires',
];
```

3. Guardá los cambios.

> `config.php` queda bloqueado por `.htaccess` para que no se pueda descargar desde el navegador. No lo subas a GitHub con la contraseña real.

## Paso 4 — Instalar

1. Abrí en el navegador:

   ```
   https://TU-SITIO.infinityfreeapp.com/install.php
   ```

2. El instalador revisa la conexión, crea las tablas y te pide:
   - Usuario administrador.
   - Contraseña (mínimo 8 caracteres).
   - Opción para cargar **datos de ejemplo** (5 categorías, 18 productos y movimientos de prueba).
3. Completá y esperá el mensaje de instalación correcta.

## Paso 5 — Borrar el instalador

Cuando termine la instalación, **eliminá `install.php`** desde el administrador de archivos o por FTP. Así nadie puede volver a ejecutar la instalación.

## Paso 6 — Usar el sistema

Entrá a:

```
https://TU-SITIO.infinityfreeapp.com/
```

Iniciá sesión con el usuario y la contraseña que creaste. Desde ahí tenés el panel, productos, categorías, movimientos, reportes y exportación CSV.

## Seguridad

- Usá una contraseña larga y distinta a la de InfinityFree.
- Dejá `install.php` eliminado.
- No compartas `config.php`.
- El sitio debe abrirse con **HTTPS** (InfinityFree lo activa con su certificado gratuito; puede tardar unos minutos).
- Si cambiás la contraseña de MySQL, actualizá `config.php`.

## Actualizar el sistema sin perder datos

1. Subí los archivos nuevos sobrescribiendo los existentes.
2. **No sobrescribas `config.php`** con el de ejemplo.
3. No hace falta volver a ejecutar el instalador: las tablas y los datos quedan en MySQL.
4. Si la actualización agrega tablas o columnas nuevas, revisá el `schema.sql` e importá solo los cambios desde phpMyAdmin.

## Instalación manual de la base (alternativa)

Si preferís no usar `install.php` para las tablas:

1. En el panel, abrí **phpMyAdmin**.
2. Elegí la base `if0_..._inventario`.
3. Andá a **Importar**, seleccioná `schema.sql` y ejecutá.
4. Después abrí `install.php` para crear el usuario administrador (las tablas ya existirán).

Para hacer una copia de seguridad, en phpMyAdmin usá **Exportar**. Para restaurarla, usá **Importar**.

## Problemas frecuentes

### «Falta configurar la base de datos»

`config.php` todavía tiene los valores de ejemplo o los datos no coinciden. Revisá el host, el nombre completo de la base, el usuario y la contraseña.

### «No se pudo conectar con la base de datos»

- El host debe ser el que muestra InfinityFree, no `localhost`.
- El usuario y el nombre de la base suelen tener el prefijo `if0_`.
- Verificá que el usuario esté asignado a la base.
- Esperá unos minutos: a veces MySQL tarda en activarse después de crear la base.

### Error 404 al entrar a `/productos`

Falta el archivo `.htaccess` o el hosting no tiene `mod_rewrite`. Volvé a subir `.htaccess` a `htdocs`.

### Error 500

- Revisá que el sitio esté usando PHP 8.1 o superior (InfinityFree permite elegir la versión).
- Revisá que `.htaccess` no tenga líneas modificadas.
- Mirá el archivo de errores o el registro del panel si está disponible.

### La página se ve sin estilos

Faltó subir la carpeta `static/` o no está en `htdocs/static/`.

### «Faltan las tablas»

Abrí `install.php` otra vez o importá `schema.sql` desde phpMyAdmin.

### No puedo iniciar sesión

- Verificá mayúsculas y minúsculas del usuario.
- Si olvidaste la contraseña, creá otro usuario desde phpMyAdmin con un hash generado por PHP, o volvé a instalar en una base vacía.
- Borrá las cookies del sitio si el navegador quedó con una sesión vieja.

## Estructura técnica

- `index.php`: rutas, login, validaciones y exportaciones CSV.
- `lib/db.php`: conexión PDO y toda la lógica de productos, movimientos y reportes.
- `lib/views.php`: HTML de las pantallas.
- `lib/helpers.php`: sesión, CSRF, formato e iconos.
- `lib/demo.php`: datos de ejemplo.
- `schema.sql`: tablas MySQL.
- `install.php`: instalación asistida.
- `config.php`: credenciales (editar).
- `static/`: CSS y JavaScript.

## Probar en local (opcional)

Con PHP 8 y MySQL/MariaDB instalados:

```bash
cd php
php -S 127.0.0.1:8080 index.php
```

Configurá `config.php` con una base local y abrí `http://127.0.0.1:8080/install.php`.

También podés levantar MariaDB con Podman/Docker:

```bash
podman run -d --name inventario-db \
  -e MARIADB_ROOT_PASSWORD=root \
  -e MARIADB_DATABASE=inventario \
  -e MARIADB_USER=inventario \
  -e MARIADB_PASSWORD=inventario \
  -p 3307:3306 docker.io/library/mariadb:11.4
```

Y en `config.php` usar host `127.0.0.1`, puerto `3307`, base `inventario`, usuario `inventario`, contraseña `inventario`.
