<?php
/**
 * Capa de datos del sistema de inventario (MySQL / MariaDB con PDO).
 */

if (!defined('INVENTARIO_APP')) {
    http_response_code(403);
    exit('Acceso restringido.');
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = app_config();

    if (str_contains((string) $config['db_host'], 'sqlXXX')
        || $config['db_pass'] === 'CAMBIAR_POR_TU_CONTRASENA'
        || str_contains((string) $config['db_name'], '00000000')) {
        throw new RuntimeException(
            'Todavía no configuraste la base de datos. Editá el archivo config.php ' .
            'con los datos de MySQL que muestra InfinityFree.'
        );
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['db_host'],
        (int) ($config['db_port'] ?? 3306),
        $config['db_name']
    );

    try {
        $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
        $offset = (new DateTime())->format('P');
        $pdo->exec('SET time_zone = ' . $pdo->quote($offset));
    } catch (PDOException $e) {
        throw new RuntimeException(
            'No se pudo conectar con la base de datos MySQL. Revisá db_host, db_name, ' .
            'db_user y db_pass en config.php. Detalle técnico: ' . $e->getMessage(),
            0,
            $e
        );
    }

    return $pdo;
}

function with_transaction(callable $callback)
{
    $pdo = db();
    if ($pdo->inTransaction()) {
        return $callback($pdo);
    }

    $pdo->beginTransaction();
    try {
        $result = $callback($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function text_field($value, string $label, int $maxLength = 200, bool $required = true): string
{
    $value = trim((string) ($value ?? ''));
    if ($required && $value === '') {
        throw new ValidationError($label . ' es obligatorio.');
    }
    if (text_length($value) > $maxLength) {
        throw new ValidationError($label . ' no puede superar los ' . $maxLength . ' caracteres.');
    }
    return $value;
}

function number_field($value, string $label, float $minimum = 0.0): float
{
    $text = trim(str_replace(',', '.', (string) ($value ?? '')));
    if ($text === '') {
        $text = '0';
    }
    if (!is_numeric($text)) {
        throw new ValidationError('«' . $label . '» debe ser un número válido.');
    }
    $number = (float) $text;
    if (!is_finite($number)) {
        throw new ValidationError('«' . $label . '» debe ser un número válido.');
    }
    if ($number < $minimum) {
        throw new ValidationError('«' . $label . '» no puede ser negativo.');
    }
    return $number;
}

function is_duplicate_error(PDOException $e): bool
{
    return $e->getCode() === '23000' || ($e->errorInfo[0] ?? '') === '23000';
}

// ---------------------------------------------------------------------------
// Categorías
// ---------------------------------------------------------------------------

function list_categories(): array
{
    $stmt = db()->query(
        'SELECT c.id, c.name, c.created_at, COUNT(p.id) AS product_count
           FROM categories c
           LEFT JOIN products p ON p.category_id = c.id AND p.active = 1
          GROUP BY c.id, c.name, c.created_at
          ORDER BY c.name ASC'
    );
    return $stmt->fetchAll();
}

function create_category($name): int
{
    $name = text_field($name, 'El nombre de la categoría', 60);
    try {
        $stmt = db()->prepare('INSERT INTO categories (name) VALUES (?)');
        $stmt->execute([$name]);
    } catch (PDOException $e) {
        if (is_duplicate_error($e)) {
            throw new ValidationError('Ya existe una categoría llamada «' . $name . '».');
        }
        throw $e;
    }
    return (int) db()->lastInsertId();
}

function update_category(int $categoryId, $name): bool
{
    $name = text_field($name, 'El nombre de la categoría', 60);
    try {
        $stmt = db()->prepare('UPDATE categories SET name = ? WHERE id = ?');
        $stmt->execute([$name, $categoryId]);
    } catch (PDOException $e) {
        if (is_duplicate_error($e)) {
            throw new ValidationError('Ya existe una categoría llamada «' . $name . '».');
        }
        throw $e;
    }
    if ($stmt->rowCount() === 0) {
        $check = db()->prepare('SELECT 1 FROM categories WHERE id = ?');
        $check->execute([$categoryId]);
        if (!$check->fetchColumn()) {
            throw new ValidationError('La categoría no existe.');
        }
    }
    return true;
}

function delete_category(int $categoryId): bool
{
    $stmt = db()->prepare('DELETE FROM categories WHERE id = ?');
    $stmt->execute([$categoryId]);
    return $stmt->rowCount() > 0;
}

// ---------------------------------------------------------------------------
// Productos
// ---------------------------------------------------------------------------

function product_select(string $where = '1=1', string $order = 'p.name ASC'): string
{
    return 'SELECT p.*, c.name AS category_name, (p.stock <= p.min_stock) AS low
              FROM products p
              LEFT JOIN categories c ON c.id = p.category_id
             WHERE ' . $where . '
             ORDER BY ' . $order;
}

function list_products(
    string $q = '',
    ?int $categoryId = null,
    bool $lowOnly = false,
    string $status = 'activos'
): array {
    $clauses = [];
    $params = [];

    if ($status === 'activos') {
        $clauses[] = 'p.active = 1';
    } elseif ($status === 'inactivos') {
        $clauses[] = 'p.active = 0';
    }

    $q = trim($q);
    if ($q !== '') {
        $clauses[] = '(p.name LIKE ? OR p.sku LIKE ?)';
        $params[] = '%' . $q . '%';
        $params[] = '%' . $q . '%';
    }
    if ($categoryId !== null) {
        $clauses[] = 'p.category_id = ?';
        $params[] = $categoryId;
    }
    if ($lowOnly) {
        $clauses[] = 'p.stock <= p.min_stock';
    }

    $where = $clauses ? implode(' AND ', $clauses) : '1=1';
    $stmt = db()->prepare(product_select($where));
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_product(int $productId): ?array
{
    $stmt = db()->prepare(product_select('p.id = ?'));
    $stmt->execute([$productId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function count_products(): int
{
    return (int) db()->query('SELECT COUNT(*) FROM products')->fetchColumn();
}

function validate_category(PDO $pdo, ?int $categoryId): ?int
{
    if ($categoryId === null) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT 1 FROM categories WHERE id = ?');
    $stmt->execute([$categoryId]);
    return $stmt->fetchColumn() ? $categoryId : null;
}

function create_product(
    $sku,
    $name,
    $description = '',
    ?int $category_id = null,
    $unit = 'unidad',
    $cost = 0.0,
    $price = 0.0,
    $min_stock = 0.0,
    $initial_stock = 0.0
): int {
    $sku = text_field($sku, 'El código (SKU)', 40);
    $name = text_field($name, 'El nombre', 120);
    $description = text_field($description, 'La descripción', 500, false);
    $unit = text_field($unit, 'La unidad', 20) ?: 'unidad';
    $cost = round(number_field($cost, 'El costo'), 2);
    $price = round(number_field($price, 'El precio'), 2);
    $min_stock = round(number_field($min_stock, 'El stock mínimo'), 3);
    $initial_stock = round(number_field($initial_stock, 'El stock inicial'), 3);

    return with_transaction(function (PDO $pdo) use (
        $sku, $name, $description, $category_id, $unit, $cost, $price, $min_stock, $initial_stock
    ): int {
        $category_id = validate_category($pdo, $category_id);

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO products
                    (sku, name, description, category_id, unit, cost, price, stock, min_stock, active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, 1)'
            );
            $stmt->execute([$sku, $name, $description, $category_id, $unit, $cost, $price, $min_stock]);
        } catch (PDOException $e) {
            if (is_duplicate_error($e)) {
                throw new ValidationError('Ya existe un producto con el código «' . $sku . '».');
            }
            throw $e;
        }

        $productId = (int) $pdo->lastInsertId();

        if ($initial_stock > 0) {
            $update = $pdo->prepare('UPDATE products SET stock = ? WHERE id = ?');
            $update->execute([$initial_stock, $productId]);

            $movement = $pdo->prepare(
                "INSERT INTO movements
                    (product_id, kind, quantity, stock_after, unit_cost, note, created_at)
                 VALUES (?, 'entrada', ?, ?, ?, 'Stock inicial', ?)"
            );
            $movement->execute([
                $productId,
                $initial_stock,
                $initial_stock,
                $cost,
                date('Y-m-d H:i:s'),
            ]);
        }

        return $productId;
    });
}

function update_product(
    int $productId,
    $sku,
    $name,
    $description = '',
    ?int $category_id = null,
    $unit = 'unidad',
    $cost = 0.0,
    $price = 0.0,
    $min_stock = 0.0
): bool {
    $sku = text_field($sku, 'El código (SKU)', 40);
    $name = text_field($name, 'El nombre', 120);
    $description = text_field($description, 'La descripción', 500, false);
    $unit = text_field($unit, 'La unidad', 20) ?: 'unidad';
    $cost = round(number_field($cost, 'El costo'), 2);
    $price = round(number_field($price, 'El precio'), 2);
    $min_stock = round(number_field($min_stock, 'El stock mínimo'), 3);

    return with_transaction(function (PDO $pdo) use (
        $productId, $sku, $name, $description, $category_id, $unit, $cost, $price, $min_stock
    ): bool {
        $check = $pdo->prepare('SELECT 1 FROM products WHERE id = ?');
        $check->execute([$productId]);
        if (!$check->fetchColumn()) {
            throw new ValidationError('El producto no existe.');
        }

        $category_id = validate_category($pdo, $category_id);

        try {
            $stmt = $pdo->prepare(
                'UPDATE products
                    SET sku = ?, name = ?, description = ?, category_id = ?,
                        unit = ?, cost = ?, price = ?, min_stock = ?, updated_at = NOW()
                  WHERE id = ?'
            );
            $stmt->execute([
                $sku, $name, $description, $category_id, $unit, $cost, $price, $min_stock, $productId,
            ]);
        } catch (PDOException $e) {
            if (is_duplicate_error($e)) {
                throw new ValidationError('Ya existe un producto con el código «' . $sku . '».');
            }
            throw $e;
        }
        return true;
    });
}

function set_product_active(int $productId, bool $active): bool
{
    $check = db()->prepare('SELECT 1 FROM products WHERE id = ?');
    $check->execute([$productId]);
    if (!$check->fetchColumn()) {
        return false;
    }

    $stmt = db()->prepare('UPDATE products SET active = ?, updated_at = NOW() WHERE id = ?');
    $stmt->execute([$active ? 1 : 0, $productId]);
    return true;
}

// ---------------------------------------------------------------------------
// Movimientos de stock
// ---------------------------------------------------------------------------

function register_movement(
    int $productId,
    $kind,
    $quantity,
    $unitCost = null,
    $note = '',
    ?string $createdAt = null
): int {
    $kind = strtolower(trim((string) $kind));
    if (!in_array($kind, ['entrada', 'salida', 'ajuste'], true)) {
        throw new ValidationError('El tipo de movimiento no es válido.');
    }

    $quantity = number_field($quantity, 'La cantidad');
    $note = text_cut(trim((string) $note), 300);
    $unitCost = ($unitCost === null || $unitCost === '')
        ? null
        : round(number_field($unitCost, 'El costo unitario'), 2);

    if (in_array($kind, ['entrada', 'salida'], true) && $quantity <= 0) {
        throw new ValidationError('La cantidad debe ser mayor que cero.');
    }

    return with_transaction(function (PDO $pdo) use (
        $productId, $kind, $quantity, $unitCost, $note, $createdAt
    ): int {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? FOR UPDATE');
        $stmt->execute([$productId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new ValidationError('El producto no existe.');
        }
        if (!(int) $row['active']) {
            throw new ValidationError('El producto está inactivo. Reactivalo antes de registrar movimientos.');
        }

        $current = (float) $row['stock'];

        if ($kind === 'entrada') {
            $delta = $quantity;
            $newStock = $current + $quantity;
        } elseif ($kind === 'salida') {
            if ($quantity > $current + 1e-9) {
                $currentText = rtrim(rtrim(number_format($current, 3, ',', ''), '0'), ',');
                throw new ValidationError(
                    'Stock insuficiente: solo hay ' . $currentText . ' ' . $row['unit'] .
                    ' de «' . $row['name'] . '».'
                );
            }
            $delta = -$quantity;
            $newStock = $current - $quantity;
        } else {
            $newStock = $quantity;
            $delta = $newStock - $current;
            if (abs($delta) < 1e-9) {
                throw new ValidationError('El ajuste no modifica el stock actual.');
            }
        }

        $newStock = round($newStock, 3);
        $delta = round($delta, 3);

        $update = $pdo->prepare('UPDATE products SET stock = ?, updated_at = NOW() WHERE id = ?');
        $update->execute([$newStock, $productId]);

        $insert = $pdo->prepare(
            'INSERT INTO movements
                (product_id, kind, quantity, stock_after, unit_cost, note, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([
            $productId,
            $kind,
            $delta,
            $newStock,
            $unitCost,
            $note,
            $createdAt ?: date('Y-m-d H:i:s'),
        ]);

        return (int) $pdo->lastInsertId();
    });
}

function list_movements(
    string $q = '',
    ?int $productId = null,
    ?string $kind = null,
    ?string $dateFrom = null,
    ?string $dateTo = null,
    int $page = 1,
    int $perPage = 25
): array {
    $clauses = [];
    $params = [];

    $q = trim($q);
    if ($q !== '') {
        $clauses[] = '(p.name LIKE ? OR p.sku LIKE ?)';
        $params[] = '%' . $q . '%';
        $params[] = '%' . $q . '%';
    }
    if ($productId !== null) {
        $clauses[] = 'm.product_id = ?';
        $params[] = $productId;
    }
    if (in_array($kind, ['entrada', 'salida', 'ajuste'], true)) {
        $clauses[] = 'm.kind = ?';
        $params[] = $kind;
    }
    if ($dateFrom) {
        $clauses[] = 'DATE(m.created_at) >= ?';
        $params[] = $dateFrom;
    }
    if ($dateTo) {
        $clauses[] = 'DATE(m.created_at) <= ?';
        $params[] = $dateTo;
    }

    $where = $clauses ? implode(' AND ', $clauses) : '1=1';
    $perPage = max(1, min($perPage, 100000));
    $page = max(1, $page);

    $count = db()->prepare(
        'SELECT COUNT(*)
           FROM movements m
           JOIN products p ON p.id = m.product_id
          WHERE ' . $where
    );
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;

    $stmt = db()->prepare(
        'SELECT m.*, p.name AS product_name, p.sku AS product_sku, p.unit AS unit
           FROM movements m
           JOIN products p ON p.id = m.product_id
          WHERE ' . $where . '
          ORDER BY m.created_at DESC, m.id DESC
          LIMIT ' . $perPage . ' OFFSET ' . $offset
    );
    $stmt->execute($params);

    return [
        'items' => $stmt->fetchAll(),
        'total' => $total,
        'page' => $page,
        'pages' => $pages,
        'per_page' => $perPage,
    ];
}

function recent_movements(int $limit = 8): array
{
    $limit = max(1, $limit);
    $stmt = db()->query(
        'SELECT m.*, p.name AS product_name, p.sku AS product_sku, p.unit AS unit
           FROM movements m
           JOIN products p ON p.id = m.product_id
          ORDER BY m.created_at DESC, m.id DESC
          LIMIT ' . $limit
    );
    return $stmt->fetchAll();
}

// ---------------------------------------------------------------------------
// Estadísticas y reportes
// ---------------------------------------------------------------------------

function dashboard_stats(): array
{
    $row = db()->query(
        'SELECT COUNT(*) AS products,
                COALESCE(SUM(stock), 0) AS units,
                COALESCE(SUM(stock * cost), 0) AS cost_value,
                COALESCE(SUM(stock * price), 0) AS sale_value,
                COALESCE(SUM(CASE WHEN stock <= min_stock THEN 1 ELSE 0 END), 0) AS low_stock
           FROM products
          WHERE active = 1'
    )->fetch();

    $today = db()->query(
        "SELECT COUNT(*) AS count,
                COALESCE(SUM(CASE WHEN kind = 'entrada' THEN quantity ELSE 0 END), 0) AS entries,
                COALESCE(SUM(CASE WHEN kind = 'salida' THEN -quantity ELSE 0 END), 0) AS exits
           FROM movements
          WHERE DATE(created_at) = CURDATE()"
    )->fetch();

    return array_merge($row ?: [], $today ?: []);
}

function low_stock_products(?int $limit = null): array
{
    $sql = product_select(
        'p.active = 1 AND p.stock <= p.min_stock',
        '(p.stock - p.min_stock) ASC, p.name ASC'
    );
    if ($limit !== null) {
        $sql .= ' LIMIT ' . max(1, $limit);
    }
    return db()->query($sql)->fetchAll();
}

function stock_by_category(): array
{
    $stmt = db()->query(
        "SELECT COALESCE(c.name, 'Sin categoría') AS name,
                COUNT(*) AS products,
                COALESCE(SUM(p.stock), 0) AS units,
                COALESCE(SUM(p.stock * p.cost), 0) AS `value`
           FROM products p
           LEFT JOIN categories c ON c.id = p.category_id
          WHERE p.active = 1
          GROUP BY c.id, c.name
          ORDER BY `value` DESC, name ASC"
    );
    return $stmt->fetchAll();
}

function report_data(string $dateFrom, string $dateTo): array
{
    $byKind = db()->prepare(
        "SELECT kind,
                COUNT(*) AS count,
                COALESCE(SUM(ABS(quantity)), 0) AS units,
                COALESCE(SUM(CASE WHEN kind = 'entrada'
                                  THEN quantity * COALESCE(unit_cost, 0)
                                  ELSE 0 END), 0) AS value
           FROM movements
          WHERE DATE(created_at) BETWEEN ? AND ?
          GROUP BY kind"
    );
    $byKind->execute([$dateFrom, $dateTo]);

    $top = db()->prepare(
        'SELECT p.id, p.name, p.sku, p.unit,
                COUNT(*) AS moves,
                COALESCE(SUM(ABS(m.quantity)), 0) AS units
           FROM movements m
           JOIN products p ON p.id = m.product_id
          WHERE DATE(m.created_at) BETWEEN ? AND ?
          GROUP BY p.id, p.name, p.sku, p.unit
          ORDER BY moves DESC, units DESC
          LIMIT 5'
    );
    $top->execute([$dateFrom, $dateTo]);

    $categories = db()->query(
        "SELECT COALESCE(c.name, 'Sin categoría') AS name,
                COUNT(*) AS products,
                COALESCE(SUM(p.stock), 0) AS units,
                COALESCE(SUM(p.stock * p.cost), 0) AS cost_value,
                COALESCE(SUM(p.stock * p.price), 0) AS sale_value
           FROM products p
           LEFT JOIN categories c ON c.id = p.category_id
          WHERE p.active = 1
          GROUP BY c.id, c.name
          ORDER BY cost_value DESC, name ASC"
    );

    $grouped = [];
    foreach ($byKind->fetchAll() as $row) {
        $grouped[$row['kind']] = $row;
    }

    return [
        'by_kind' => $grouped,
        'top' => $top->fetchAll(),
        'categories' => $categories->fetchAll(),
    ];
}

function export_products(
    string $q = '',
    ?int $categoryId = null,
    bool $lowOnly = false,
    string $status = 'todos'
): array {
    return list_products($q, $categoryId, $lowOnly, $status);
}

function export_movements(
    string $q = '',
    ?string $kind = null,
    ?string $dateFrom = null,
    ?string $dateTo = null
): array {
    return list_movements($q, null, $kind, $dateFrom, $dateTo, 1, 100000)['items'];
}
