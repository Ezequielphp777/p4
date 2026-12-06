<?php
/**
 * Sistema de inventario — PHP 8 + MySQL.
 * Punto de entrada único de la aplicación.
 */

// Servidor integrado de PHP: dejar que sirva los archivos estáticos existentes.
// (Debe ejecutarse antes de definir constantes para no interferir con install.php).
if (PHP_SAPI === 'cli-server') {
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($requestPath !== '/' && is_file(__DIR__ . $requestPath)) {
        return false;
    }
}

define('INVENTARIO_APP', true);

require __DIR__ . '/lib/helpers.php';
require __DIR__ . '/lib/db.php';
require __DIR__ . '/lib/views.php';

start_app_session();
security_headers();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'HEAD') {
    $method = 'GET';
}
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($path !== '/' && str_ends_with($path, '/')) {
    $path = rtrim($path, '/');
}
if ($path === '/index.php') {
    $path = '/';
}

function fail(int $status, string $title, string $message): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    echo page_error($status, $title, $message);
    exit;
}

function dispatch(string $method, string $path, array $routes): void
{
    $pathMatched = false;
    foreach ($routes as [$routeMethod, $pattern, $handler]) {
        if (!preg_match($pattern, $path, $matches)) {
            continue;
        }
        $pathMatched = true;
        if ($routeMethod === $method) {
            $handler(...array_slice($matches, 1));
            return;
        }
    }
    if ($pathMatched) {
        fail(405, 'Método no permitido', 'La acción solicitada no está disponible por esta vía.');
    }
    fail(404, 'Página no encontrada', 'La dirección que buscás no existe o el recurso fue eliminado.');
}

// ---------------------------------------------------------------------------
// Acceso
// ---------------------------------------------------------------------------

function handle_login_get(): void
{
    if (is_logged_in()) {
        redirect('/');
    }
    echo login_page(
        (string) ($_GET['error'] ?? ''),
        '',
        safe_next($_GET['next'] ?? '', '/'),
        (string) ($_GET['ok'] ?? '')
    );
}

function handle_login_post(): void
{
    if (is_logged_in()) {
        redirect('/');
    }

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $next = safe_next($_POST['next'] ?? '', '/');

    if ($username === '' || $password === '') {
        http_response_code(400);
        echo login_page('Ingresá tu usuario y contraseña.', $username, $next);
        return;
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $_SESSION['login_attempts'] = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
        usleep(min(1500000, 300000 * (int) $_SESSION['login_attempts']));
        http_response_code(401);
        echo login_page('Usuario o contraseña incorrectos.', $username, $next);
        return;
    }

    login_user($user);
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $rehash = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $rehash->execute([password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
    }
    redirect($next, 'Bienvenido/a de nuevo.');
}

function handle_logout(): void
{
    logout_user();
    redirect('/login', 'Sesión cerrada correctamente.');
}

// ---------------------------------------------------------------------------
// Panel
// ---------------------------------------------------------------------------

function handle_dashboard(): void
{
    echo dashboard_page(
        dashboard_stats(),
        low_stock_products(4),
        recent_movements(8),
        stock_by_category(),
        (string) ($_GET['ok'] ?? ''),
        (string) ($_GET['error'] ?? '')
    );
}

// ---------------------------------------------------------------------------
// Productos
// ---------------------------------------------------------------------------

function product_filters(): array
{
    $category = trim((string) ($_GET['categoria'] ?? ''));
    $status = (string) ($_GET['estado'] ?? 'activos');
    if (!in_array($status, ['activos', 'inactivos', 'todos'], true)) {
        $status = 'activos';
    }

    return [
        'q' => trim((string) ($_GET['q'] ?? '')),
        'category' => $category,
        'category_id' => ctype_digit($category) ? (int) $category : null,
        'status' => $status,
        'low' => (string) ($_GET['bajo'] ?? '') === '1',
    ];
}

function handle_products(): void
{
    $filters = product_filters();
    echo products_page(
        list_products(
            $filters['q'],
            $filters['category_id'],
            $filters['low'],
            $filters['status']
        ),
        list_categories(),
        $filters,
        (string) ($_GET['ok'] ?? ''),
        (string) ($_GET['error'] ?? '')
    );
}

function handle_product_new(): void
{
    echo product_form_page(null, list_categories());
}

function raw_product_form(): array
{
    return [
        'sku' => trim((string) ($_POST['sku'] ?? '')),
        'name' => trim((string) ($_POST['name'] ?? '')),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'category_id' => trim((string) ($_POST['category_id'] ?? '')),
        'unit' => trim((string) ($_POST['unit'] ?? '')) ?: 'unidad',
        'cost' => trim((string) ($_POST['cost'] ?? '')),
        'price' => trim((string) ($_POST['price'] ?? '')),
        'min_stock' => trim((string) ($_POST['min_stock'] ?? '')),
        'initial_stock' => trim((string) ($_POST['initial_stock'] ?? '')),
    ];
}

function parsed_product_form(array $raw): array
{
    return [
        'sku' => $raw['sku'],
        'name' => $raw['name'],
        'description' => $raw['description'],
        'category_id' => ctype_digit($raw['category_id']) ? (int) $raw['category_id'] : null,
        'unit' => $raw['unit'],
        'cost' => parse_number($raw['cost'], 'Costo'),
        'price' => parse_number($raw['price'], 'Precio'),
        'min_stock' => parse_number($raw['min_stock'], 'Stock mínimo'),
        'initial_stock' => parse_number($raw['initial_stock'], 'Stock inicial'),
    ];
}

function handle_product_create(): void
{
    $raw = raw_product_form();
    try {
        $payload = parsed_product_form($raw);
        $productId = create_product(...$payload);
    } catch (ValidationError $e) {
        http_response_code(400);
        echo product_form_page($raw, list_categories(), true, $e->getMessage());
        return;
    }
    redirect('/productos/' . $productId, 'Producto creado correctamente.');
}

function handle_product_detail(string $id): void
{
    $product = get_product((int) $id);
    if (!$product) {
        fail(404, 'Producto no encontrado', 'El producto que buscás no existe o fue eliminado.');
    }
    $movements = list_movements('', (int) $product['id'], null, null, null, 1, 50)['items'];
    echo product_detail_page(
        $product,
        $movements,
        (string) ($_GET['ok'] ?? ''),
        (string) ($_GET['error'] ?? '')
    );
}

function handle_product_edit(string $id): void
{
    $product = get_product((int) $id);
    if (!$product) {
        fail(404, 'Producto no encontrado', 'El producto que buscás no existe o fue eliminado.');
    }
    echo product_form_page($product, list_categories(), false);
}

function handle_product_update(string $id): void
{
    $productId = (int) $id;
    $existing = get_product($productId);
    if (!$existing) {
        fail(404, 'Producto no encontrado', 'El producto que buscás no existe o fue eliminado.');
    }

    $raw = raw_product_form();
    try {
        $payload = parsed_product_form($raw);
        unset($payload['initial_stock']);
        update_product($productId, ...$payload);
    } catch (ValidationError $e) {
        $raw['id'] = $productId;
        $raw['stock'] = $existing['stock'];
        $raw['active'] = $existing['active'];
        http_response_code(400);
        echo product_form_page($raw, list_categories(), false, $e->getMessage());
        return;
    }
    redirect('/productos/' . $productId, 'Cambios guardados correctamente.');
}

function handle_product_state(string $id): void
{
    $productId = (int) $id;
    $active = (string) ($_POST['activo'] ?? '') === '1';
    if (!set_product_active($productId, $active)) {
        fail(404, 'Producto no encontrado', 'El producto que buscás no existe o fue eliminado.');
    }
    $target = safe_next($_POST['next'] ?? '', '/productos');
    redirect($target, $active ? 'Producto reactivado.' : 'Producto desactivado.');
}

// ---------------------------------------------------------------------------
// Movimientos
// ---------------------------------------------------------------------------

function handle_movements(): void
{
    $query = trim((string) ($_GET['q'] ?? ''));
    $product = trim((string) ($_GET['producto'] ?? ''));
    $kind = trim((string) ($_GET['tipo'] ?? ''));
    if (!in_array($kind, ['entrada', 'salida', 'ajuste'], true)) {
        $kind = '';
    }
    $dateFrom = valid_date($_GET['desde'] ?? '');
    $dateTo = valid_date($_GET['hasta'] ?? '');
    $pageRaw = (string) ($_GET['page'] ?? '1');
    $page = ctype_digit($pageRaw) ? max(1, (int) $pageRaw) : 1;

    $result = list_movements(
        $query,
        ctype_digit($product) ? (int) $product : null,
        $kind,
        $dateFrom,
        $dateTo,
        $page,
        20
    );

    $filters = [
        'q' => $query,
        'product_id' => $product,
        'kind' => $kind,
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
    ];

    echo movements_page(
        $result,
        list_products('', null, false, 'todos'),
        $filters,
        (string) ($_GET['ok'] ?? ''),
        (string) ($_GET['error'] ?? '')
    );
}

function handle_movement_new(): void
{
    $selected = trim((string) ($_GET['producto'] ?? ''));
    $kind = trim((string) ($_GET['tipo'] ?? ''));
    if (!in_array($kind, ['entrada', 'salida', 'ajuste'], true)) {
        $kind = 'entrada';
    }
    echo movement_form_page(
        list_products('', null, false, 'activos'),
        $selected,
        $kind,
        null,
        '',
        (string) ($_GET['ok'] ?? '')
    );
}

function handle_movement_create(): void
{
    $raw = [
        'product_id' => trim((string) ($_POST['product_id'] ?? '')),
        'kind' => trim((string) ($_POST['kind'] ?? '')) ?: 'entrada',
        'quantity' => trim((string) ($_POST['quantity'] ?? '')),
        'unit_cost' => trim((string) ($_POST['unit_cost'] ?? '')),
        'note' => trim((string) ($_POST['note'] ?? '')),
    ];

    try {
        if (!ctype_digit($raw['product_id'])) {
            throw new ValidationError('Seleccioná un producto.');
        }
        if (!in_array($raw['kind'], ['entrada', 'salida', 'ajuste'], true)) {
            throw new ValidationError('El tipo de movimiento no es válido.');
        }
        $unitCost = ($raw['unit_cost'] !== '' && $raw['kind'] === 'entrada')
            ? parse_number($raw['unit_cost'], 'Costo unitario')
            : null;
        register_movement(
            (int) $raw['product_id'],
            $raw['kind'],
            parse_number($raw['quantity'], 'Cantidad'),
            $unitCost,
            $raw['note']
        );
    } catch (ValidationError $e) {
        http_response_code(400);
        echo movement_form_page(
            list_products('', null, false, 'activos'),
            $raw['product_id'],
            $raw['kind'],
            $raw,
            $e->getMessage()
        );
        return;
    }

    redirect('/movimientos', 'Movimiento registrado correctamente.');
}

// ---------------------------------------------------------------------------
// Categorías
// ---------------------------------------------------------------------------

function handle_categories(): void
{
    echo categories_page(
        list_categories(),
        (string) ($_GET['ok'] ?? ''),
        (string) ($_GET['error'] ?? '')
    );
}

function handle_category_create(): void
{
    try {
        create_category($_POST['name'] ?? '');
    } catch (ValidationError $e) {
        redirect('/categorias', null, $e->getMessage());
    }
    redirect('/categorias', 'Categoría creada correctamente.');
}

function handle_category_update(string $id): void
{
    try {
        update_category((int) $id, $_POST['name'] ?? '');
    } catch (ValidationError $e) {
        redirect('/categorias', null, $e->getMessage());
    }
    redirect('/categorias', 'Categoría actualizada.');
}

function handle_category_delete(string $id): void
{
    if (delete_category((int) $id)) {
        redirect('/categorias', 'Categoría eliminada.');
    }
    redirect('/categorias', null, 'La categoría no existe.');
}

// ---------------------------------------------------------------------------
// Reportes
// ---------------------------------------------------------------------------

function handle_reports(): void
{
    $today = new DateTimeImmutable('today');
    $firstDay = $today->modify('first day of this month');
    $dateFrom = valid_date($_GET['desde'] ?? '') ?: $firstDay->format('Y-m-d');
    $dateTo = valid_date($_GET['hasta'] ?? '') ?: $today->format('Y-m-d');
    if ($dateFrom > $dateTo) {
        [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
    }

    $previousEnd = $firstDay->modify('-1 day');
    $quickRanges = [
        ['Este mes', $firstDay->format('Y-m-d'), $today->format('Y-m-d')],
        ['Mes anterior', $previousEnd->modify('first day of this month')->format('Y-m-d'), $previousEnd->format('Y-m-d')],
        ['Este año', $today->setDate((int) $today->format('Y'), 1, 1)->format('Y-m-d'), $today->format('Y-m-d')],
    ];

    echo reports_page(
        report_data($dateFrom, $dateTo),
        ['date_from' => $dateFrom, 'date_to' => $dateTo],
        $quickRanges,
        (string) ($_GET['ok'] ?? ''),
        (string) ($_GET['error'] ?? '')
    );
}

// ---------------------------------------------------------------------------
// Exportaciones CSV
// ---------------------------------------------------------------------------

function send_csv(string $filename, array $headers, array $rows): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');

    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, $headers, ';', '"', '');
    foreach ($rows as $row) {
        fputcsv($out, $row, ';', '"', '');
    }
    fclose($out);
    exit;
}

function handle_export_products(): void
{
    $category = trim((string) ($_GET['categoria'] ?? ''));
    $status = (string) ($_GET['estado'] ?? 'todos');
    if (!in_array($status, ['activos', 'inactivos', 'todos'], true)) {
        $status = 'todos';
    }

    $products = export_products(
        trim((string) ($_GET['q'] ?? '')),
        ctype_digit($category) ? (int) $category : null,
        (string) ($_GET['bajo'] ?? '') === '1',
        $status
    );

    $rows = [];
    foreach ($products as $p) {
        $rows[] = [
            $p['sku'],
            $p['name'],
            $p['category_name'] ?: 'Sin categoría',
            $p['unit'],
            csv_number($p['stock']),
            csv_number($p['min_stock']),
            csv_number($p['cost'], 2),
            csv_number($p['price'], 2),
            csv_number((float) $p['stock'] * (float) $p['cost'], 2),
            (int) $p['active'] ? 'Activo' : 'Inactivo',
            fecha($p['updated_at']),
        ];
    }

    send_csv('productos_' . date('Y-m-d') . '.csv', [
        'SKU', 'Nombre', 'Categoría', 'Unidad', 'Stock', 'Stock mínimo',
        'Costo', 'Precio', 'Valor a costo', 'Estado', 'Actualizado',
    ], $rows);
}

function handle_export_movements(): void
{
    $kind = trim((string) ($_GET['tipo'] ?? ''));
    if (!in_array($kind, ['entrada', 'salida', 'ajuste'], true)) {
        $kind = '';
    }

    $movements = export_movements(
        trim((string) ($_GET['q'] ?? '')),
        $kind,
        valid_date($_GET['desde'] ?? ''),
        valid_date($_GET['hasta'] ?? '')
    );

    $rows = [];
    foreach ($movements as $m) {
        $rows[] = [
            fecha($m['created_at']),
            $m['product_name'],
            $m['product_sku'],
            ucfirst($m['kind']),
            csv_number($m['quantity']),
            csv_number($m['stock_after']),
            $m['unit_cost'] !== null ? csv_number($m['unit_cost'], 2) : '',
            $m['note'],
        ];
    }

    send_csv('movimientos_' . date('Y-m-d') . '.csv', [
        'Fecha', 'Producto', 'SKU', 'Tipo', 'Cantidad', 'Stock resultante',
        'Costo unitario', 'Nota',
    ], $rows);
}

// ---------------------------------------------------------------------------
// Despacho
// ---------------------------------------------------------------------------

$routes = [
    ['GET', '#^/$#', 'handle_dashboard'],

    ['GET', '#^/productos$#', 'handle_products'],
    ['GET', '#^/productos/nuevo$#', 'handle_product_new'],
    ['POST', '#^/productos/nuevo$#', 'handle_product_create'],
    ['GET', '#^/productos/(\d+)$#', 'handle_product_detail'],
    ['GET', '#^/productos/(\d+)/editar$#', 'handle_product_edit'],
    ['POST', '#^/productos/(\d+)/editar$#', 'handle_product_update'],
    ['POST', '#^/productos/(\d+)/estado$#', 'handle_product_state'],

    ['GET', '#^/movimientos$#', 'handle_movements'],
    ['GET', '#^/movimientos/nuevo$#', 'handle_movement_new'],
    ['POST', '#^/movimientos/nuevo$#', 'handle_movement_create'],

    ['GET', '#^/categorias$#', 'handle_categories'],
    ['POST', '#^/categorias/nueva$#', 'handle_category_create'],
    ['POST', '#^/categorias/(\d+)/editar$#', 'handle_category_update'],
    ['POST', '#^/categorias/(\d+)/eliminar$#', 'handle_category_delete'],

    ['GET', '#^/reportes$#', 'handle_reports'],
    ['GET', '#^/export/productos\.csv$#', 'handle_export_products'],
    ['GET', '#^/export/movimientos\.csv$#', 'handle_export_movements'],
    ['POST', '#^/logout$#', 'handle_logout'],
];

try {
    if ($path === '/login') {
        if ($method === 'GET') {
            handle_login_get();
        } elseif ($method === 'POST') {
            verify_csrf();
            handle_login_post();
        } else {
            fail(405, 'Método no permitido', 'La acción solicitada no está disponible por esta vía.');
        }
        exit;
    }

    require_login();

    if ($method === 'POST') {
        verify_csrf();
    }

    dispatch($method, $path, $routes);
} catch (HttpError $e) {
    fail($e->status, $e->status === 403 ? 'Solicitud bloqueada' : 'Error', $e->getMessage());
} catch (ValidationError $e) {
    fail(400, 'Datos inválidos', $e->getMessage());
} catch (PDOException $e) {
    error_log('Inventario PDO: ' . $e->getMessage());
    $message = strtolower($e->getMessage());
    if ($e->getCode() === '42S02' || str_contains($message, "doesn't exist") || str_contains($message, 'no such table')) {
        fail(
            500,
            'Faltan las tablas',
            'La base de datos está conectada pero todavía no tiene las tablas. Abrí install.php para completar la instalación.'
        );
    }
    fail(500, 'Error de base de datos', 'Ocurrió un problema al consultar la base de datos. Revisá config.php e intentá de nuevo.');
} catch (RuntimeException $e) {
    error_log('Inventario: ' . $e->getMessage());
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(500);
    echo setup_error_page($e->getMessage());
} catch (Throwable $e) {
    error_log('Inventario: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
    fail(500, 'Error interno', 'Ocurrió un error inesperado. Intentá de nuevo en unos minutos.');
}
