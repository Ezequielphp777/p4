<?php
/**
 * Instalador del sistema de inventario.
 *
 * Abrí este archivo una sola vez desde el navegador después de subir la app
 * y de configurar MySQL en config.php. Después de instalarlo, borralo.
 */

if (!defined('INVENTARIO_APP')) {
    define('INVENTARIO_APP', true);
}

set_time_limit(120);

require __DIR__ . '/lib/helpers.php';
require __DIR__ . '/lib/db.php';
require __DIR__ . '/lib/views.php';

start_app_session();
security_headers();

function install_schema(PDO $pdo): void
{
    $sql = file_get_contents(__DIR__ . '/schema.sql');
    if ($sql === false) {
        throw new RuntimeException('No se encontró el archivo schema.sql.');
    }
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        $pdo->exec($statement);
    }
}

function install_form(string $error = '', string $username = ''): string
{
    $config = app_config();
    $content = '
      <div class="auth-icon ok">' . icon('check', 30) . '</div>
      <h1>Instalar inventario</h1>
      <p class="muted">La conexión con MySQL funciona. Ahora creá el usuario administrador.</p>
      <div class="setup-ok">Base de datos: <strong>' . e($config['db_name']) . '</strong></div>
      ' . ($error !== '' ? '<div class="flash err" role="alert">' . icon('alert') . '<span>' . e($error) . '</span></div>' : '') . '
      <form method="post" action="/install.php" class="auth-form">
        ' . csrf_field() . '
        <div class="field">
          <label for="username">Usuario administrador</label>
          <input class="input" id="username" name="username" value="' . e($username) . '" maxlength="40" required autofocus autocomplete="username" placeholder="Ej.: admin">
          <span class="hint">Entre 3 y 40 caracteres: letras, números, punto, guion o guion bajo.</span>
        </div>
        <div class="field">
          <label for="password">Contraseña</label>
          <input class="input" id="password" name="password" type="password" minlength="8" required autocomplete="new-password">
          <span class="hint">Mínimo 8 caracteres. Guardala en un lugar seguro.</span>
        </div>
        <div class="field">
          <label for="password2">Repetir contraseña</label>
          <input class="input" id="password2" name="password2" type="password" minlength="8" required autocomplete="new-password">
        </div>
        <label class="check auth-check"><input type="checkbox" name="demo" value="1" checked><span>Cargar datos de ejemplo (5 categorías y 18 productos)</span></label>
        <button class="btn btn-primary btn-block" type="submit">' . icon('check') . 'Completar instalación</button>
      </form>
      <p class="auth-help">Al terminar, borrá <code>install.php</code> desde el administrador de archivos de InfinityFree.</p>';

    return auth_layout('Instalar inventario', $content, 'auth-card-wide');
}

try {
    $pdo = db();
    install_schema($pdo);
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
} catch (Throwable $e) {
    error_log('Instalador de inventario: ' . $e->getMessage());
    http_response_code(500);
    echo setup_error_page($e->getMessage());
    exit;
}

if ($userCount > 0) {
    $content = '
      <div class="auth-icon ok">' . icon('check', 30) . '</div>
      <h1>El sistema ya está instalado</h1>
      <p class="muted">Ya existe un usuario administrador. Podés entrar con las credenciales que creaste.</p>
      <div class="setup-ok">Por seguridad, eliminá <code>install.php</code> del servidor.</div>
      <a class="btn btn-primary btn-block" href="/login">Ir a iniciar sesión</a>';
    echo auth_layout('Instalación completa', $content, 'auth-card-wide');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    echo install_form();
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo install_form('Método no permitido.');
    exit;
}

try {
    verify_csrf();
} catch (HttpError $e) {
    http_response_code(403);
    echo install_form($e->getMessage());
    exit;
}

$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$password2 = (string) ($_POST['password2'] ?? '');
$demo = (string) ($_POST['demo'] ?? '') === '1';

if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $username)) {
    http_response_code(400);
    echo install_form('El usuario debe tener entre 3 y 40 caracteres y usar solo letras, números, punto, guion o guion bajo.', $username);
    exit;
}
if (text_length($password) < 8) {
    http_response_code(400);
    echo install_form('La contraseña debe tener al menos 8 caracteres.', $username);
    exit;
}
if ($password !== $password2) {
    http_response_code(400);
    echo install_form('Las contraseñas no coinciden.', $username);
    exit;
}

try {
    $stmt = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
    $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
} catch (PDOException $e) {
    if (is_duplicate_error($e)) {
        http_response_code(409);
        echo install_form('Ese usuario ya existe. Elegí otro nombre.', $username);
        exit;
    }
    error_log('Instalador de inventario: ' . $e->getMessage());
    http_response_code(500);
    echo install_form('No se pudo crear el usuario. Intentá de nuevo.');
    exit;
}

$demoMessage = '';
if ($demo) {
    require __DIR__ . '/lib/demo.php';
    try {
        $result = seed_demo();
        if (!empty($result['skipped'])) {
            $demoMessage = '<p class="muted">La base ya tenía productos, así que no se cargaron los datos de ejemplo.</p>';
        } else {
            $demoMessage = '<div class="setup-ok">Datos de ejemplo: <strong>' . (int) $result['products'] . '</strong> productos y <strong>'
                . (int) $result['movements'] . '</strong> movimientos.</div>';
        }
    } catch (Throwable $e) {
        error_log('Datos de ejemplo: ' . $e->getMessage());
        $demoMessage = '<div class="flash err" role="alert">' . icon('alert')
            . '<span>El usuario se creó, pero los datos de ejemplo no se pudieron cargar. Podés crear productos manualmente.</span></div>';
    }
}

$content = '
  <div class="auth-icon ok">' . icon('check', 30) . '</div>
  <h1>¡Instalación completa!</h1>
  <p class="muted">El sistema está listo para usarse. Entrá con el usuario <strong>' . e($username) . '</strong>.</p>
  ' . $demoMessage . '
  <div class="setup-ok">Importante: eliminá <code>install.php</code> desde InfinityFree para evitar accesos no deseados.</div>
  <a class="btn btn-primary btn-block" href="/login">Ir a iniciar sesión</a>';

echo auth_layout('Instalación completa', $content, 'auth-card-wide');
