<?php
/**
 * Vistas HTML del sistema de inventario.
 */

if (!defined('INVENTARIO_APP')) {
    http_response_code(403);
    exit('Acceso restringido.');
}

// ---------------------------------------------------------------------------
// Layout general
// ---------------------------------------------------------------------------

function layout(
    string $title,
    string $content,
    string $active = '',
    string $subtitle = '',
    string $actions = '',
    string $ok = '',
    string $error = ''
): string {
    $nav = [
        ['dashboard', 'Panel', '/', 'dashboard'],
        ['productos', 'Productos', '/productos', 'package'],
        ['movimientos', 'Movimientos', '/movimientos', 'swap'],
        ['categorias', 'Categorías', '/categorias', 'tags'],
        ['reportes', 'Reportes', '/reportes', 'chart'],
    ];

    ob_start();
    ?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · Inventario</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='6' fill='%230f9d76'/%3E%3Cpath d='M6 8.5 12 5l6 3.5v7L12 19l-6-3.5z' fill='none' stroke='white' stroke-width='1.7' stroke-linejoin='round'/%3E%3Cpath d='m6 8.5 6 3.5 6-3.5M12 12v7' fill='none' stroke='white' stroke-width='1.7' stroke-linejoin='round'/%3E%3C/svg%3E">
  <link rel="stylesheet" href="/static/style.css?v=3">
  <script src="/static/app.js?v=3" defer></script>
</head>
<body>
  <div class="app">
    <aside class="sidebar">
      <div class="brand">
        <div class="brand-logo"><?= icon('package', 21) ?></div>
        <div>
          <div class="brand-name">Inventario</div>
          <div class="brand-sub">Control de stock</div>
        </div>
      </div>
      <nav class="nav" aria-label="Principal">
        <div class="nav-label">Menú</div>
        <?php foreach ($nav as [$key, $label, $href, $iconName]): ?>
          <?php $isActive = $key === $active; ?>
          <a class="<?= $isActive ? 'active' : '' ?>" href="<?= e($href) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>><?= icon($iconName) ?><span><?= e($label) ?></span></a>
        <?php endforeach; ?>
      </nav>
      <div class="sidebar-foot">
        <div class="status-dot"></div>
        <div>
          <strong>MySQL</strong>
          <span>Datos en línea · v2.0</span>
        </div>
      </div>
      <div class="sidebar-user">
        <div class="sidebar-user-name">
          <?= icon('lock', 14) ?>
          <div>
            <strong><?= e(current_username()) ?></strong>
            <span>Sesión iniciada</span>
          </div>
        </div>
        <form method="post" action="/logout">
          <?= csrf_field() ?>
          <button class="btn-icon" type="submit" title="Cerrar sesión" aria-label="Cerrar sesión"><?= icon('logout', 15) ?></button>
        </form>
      </div>
    </aside>
    <main class="main">
      <header class="topbar">
        <div>
          <h1><?= e($title) ?></h1>
          <?php if ($subtitle !== ''): ?><p class="subtitle"><?= e($subtitle) ?></p><?php endif; ?>
        </div>
        <?php if ($actions !== ''): ?><div class="topbar-actions"><?= $actions ?></div><?php endif; ?>
      </header>
      <?php if ($ok !== ''): ?>
        <div class="flash ok" role="status"><?= icon('check') ?><span><?= e($ok) ?></span><button type="button" class="flash-close" aria-label="Cerrar"><?= icon('x', 15) ?></button></div>
      <?php endif; ?>
      <?php if ($error !== ''): ?>
        <div class="flash err" role="alert"><?= icon('alert') ?><span><?= e($error) ?></span><button type="button" class="flash-close" aria-label="Cerrar"><?= icon('x', 15) ?></button></div>
      <?php endif; ?>
      <?= $content ?>
      <footer class="page-foot">Sistema de inventario · PHP + MySQL · datos guardados en línea</footer>
    </main>
  </div>
</body>
</html>
    <?php
    return (string) ob_get_clean();
}

function auth_layout(string $title, string $content, string $extraClass = ''): string
{
    $wide = $extraClass === 'auth-card-wide' ? ' auth-wrap-wide' : '';
    ob_start();
    ?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · Inventario</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='6' fill='%230f9d76'/%3E%3Cpath d='M6 8.5 12 5l6 3.5v7L12 19l-6-3.5z' fill='none' stroke='white' stroke-width='1.7' stroke-linejoin='round'/%3E%3Cpath d='m6 8.5 6 3.5 6-3.5M12 12v7' fill='none' stroke='white' stroke-width='1.7' stroke-linejoin='round'/%3E%3C/svg%3E">
  <link rel="stylesheet" href="/static/style.css?v=3">
</head>
<body class="auth-body">
  <div class="auth-wrap<?= $wide ?>">
    <div class="auth-brand">
      <div class="brand-logo"><?= icon('package', 22) ?></div>
      <div>
        <div class="brand-name">Inventario</div>
        <div class="brand-sub">Control de stock</div>
      </div>
    </div>
    <div class="auth-card <?= e($extraClass) ?>">
      <?= $content ?>
    </div>
    <p class="auth-foot">Sistema de inventario · PHP + MySQL</p>
  </div>
</body>
</html>
    <?php
    return (string) ob_get_clean();
}

function page_error(int $status, string $title, string $message): string
{
    if (!is_logged_in()) {
        $content = '<div class="auth-icon err">' . icon('alert', 30) . '</div>'
            . '<h1>' . e($title) . '</h1>'
            . '<p class="muted">' . e($message) . '</p>'
            . '<a class="btn btn-primary btn-block" href="/login">Ir al inicio de sesión</a>';
        return auth_layout($title, $content);
    }

    $content = '
    <div class="card error-card">
      <div class="error-icon">' . icon('alert', 34) . '</div>
      <h2>' . e($title) . '</h2>
      <p>' . e($message) . '</p>
      <a class="btn btn-primary" href="/">Volver al panel</a>
    </div>';
    return layout($title, $content);
}

function empty_state(string $iconName, string $title, string $message, string $action = ''): string
{
    return '
    <div class="empty">
      <div class="empty-icon">' . icon($iconName, 30) . '</div>
      <h3>' . e($title) . '</h3>
      <p>' . e($message) . '</p>
      ' . $action . '
    </div>';
}

// ---------------------------------------------------------------------------
// Piezas reutilizables
// ---------------------------------------------------------------------------

function kind_badge(string $kind): string
{
    $data = [
        'entrada' => ['badge-green', 'arrow-down', 'Entrada'],
        'salida' => ['badge-red', 'arrow-up', 'Salida'],
        'ajuste' => ['badge-blue', 'sliders', 'Ajuste'],
    ];
    [$class, $iconName, $label] = $data[$kind] ?? ['badge-gray', 'swap', $kind !== '' ? $kind : '—'];
    return '<span class="badge ' . $class . '">' . icon($iconName, 13) . e($label) . '</span>';
}

function stock_display(array $product): string
{
    $low = array_key_exists('low', $product)
        ? (bool) $product['low']
        : ((float) $product['stock'] <= (float) $product['min_stock']);
    $class = $low ? 'stock low' : 'stock';
    $warn = $low ? ' <span class="badge badge-red">Bajo</span>' : '';
    return '<span class="' . $class . '">' . qty($product['stock']) . '</span> '
        . '<span class="unit">' . e($product['unit']) . '</span>' . $warn;
}

function product_actions(array $product): string
{
    $pid = (int) $product['id'];
    if (!(int) $product['active']) {
        return '
        <div class="row-actions">
          <a class="btn-icon" href="/productos/' . $pid . '" title="Ver detalle">' . icon('search', 16) . '</a>
          <form method="post" action="/productos/' . $pid . '/estado">
            ' . csrf_field() . '
            <input type="hidden" name="activo" value="1">
            <input type="hidden" name="next" value="/productos">
            <button class="btn-icon green" title="Reactivar producto" type="submit">' . icon('restore', 16) . '</button>
          </form>
        </div>';
    }
    return '
    <div class="row-actions">
      <a class="btn-icon green" href="/movimientos/nuevo?producto=' . $pid . '&amp;tipo=entrada" title="Registrar entrada">' . icon('arrow-down', 16) . '</a>
      <a class="btn-icon amber" href="/movimientos/nuevo?producto=' . $pid . '&amp;tipo=salida" title="Registrar salida">' . icon('arrow-up', 16) . '</a>
      <a class="btn-icon" href="/productos/' . $pid . '/editar" title="Editar">' . icon('pencil', 16) . '</a>
      <form method="post" action="/productos/' . $pid . '/estado" data-confirm="¿Desactivar «' . e($product['name']) . '»? El historial de movimientos se conservará.">
        ' . csrf_field() . '
        <input type="hidden" name="activo" value="0">
        <input type="hidden" name="next" value="/productos">
        <button class="btn-icon red" title="Desactivar producto" type="submit">' . icon('trash', 16) . '</button>
      </form>
    </div>';
}

// ---------------------------------------------------------------------------
// Panel
// ---------------------------------------------------------------------------

function dashboard_page(
    array $stats,
    array $low,
    array $recent,
    array $byCategory,
    string $ok = '',
    string $error = ''
): string {
    $actions = '<a class="btn btn-primary" href="/movimientos/nuevo">' . icon('plus') . 'Registrar movimiento</a>';

    $lowRows = '';
    foreach ($low as $p) {
        $lowRows .= '
        <tr>
          <td>
            <a class="cell-title" href="/productos/' . (int) $p['id'] . '">' . e($p['name']) . '</a>
            <div class="cell-sub">' . e($p['sku']) . ' · mín. ' . qty($p['min_stock']) . ' ' . e($p['unit']) . '</div>
          </td>
          <td class="num">' . stock_display($p) . '</td>
          <td class="right">
            <a class="btn-mini" href="/movimientos/nuevo?producto=' . (int) $p['id'] . '&amp;tipo=entrada">Reponer</a>
          </td>
        </tr>';
    }
    $lowTable = $low
        ? '
      <div class="table-wrap">
        <table class="table compact">
          <thead><tr><th>Producto</th><th class="num">Stock</th><th></th></tr></thead>
          <tbody>' . $lowRows . '</tbody>
        </table>
      </div>'
        : empty_state(
            'check',
            'Todo el stock está en orden',
            'Ningún producto activo está por debajo de su stock mínimo.'
        );

    $maxValue = 0.0;
    foreach ($byCategory as $c) {
        $maxValue = max($maxValue, (float) $c['value']);
    }

    $bars = '';
    $totalUnits = 0.0;
    $totalValue = 0.0;
    foreach ($byCategory as $c) {
        $pct = $maxValue > 0 ? ((float) $c['value'] / $maxValue * 100) : 0;
        $bars .= '
        <div class="bar-row">
          <div class="bar-label" title="' . e($c['name']) . '">' . e($c['name']) . '</div>
          <div class="bar-track"><div class="bar-fill" style="width:' . number_format($pct, 1, '.', '') . '%"></div></div>
          <div class="bar-value">' . money($c['value']) . '</div>
        </div>';
        $totalUnits += (float) $c['units'];
        $totalValue += (float) $c['value'];
    }
    if ($bars === '') {
        $chart = empty_state('chart', 'Sin datos todavía', 'Crea productos para ver la distribución del inventario.');
    } else {
        $chart = '<div class="bar-list">' . $bars . '</div>'
            . '<div class="chart-foot"><span>' . count($byCategory) . ' categorías · ' . qty($totalUnits) . ' unidades</span>'
            . '<strong>' . money($totalValue) . '</strong></div>';
    }

    $recentRows = '';
    foreach ($recent as $m) {
        $recentRows .= '
        <tr>
          <td class="nowrap muted">' . fecha($m['created_at']) . '</td>
          <td><a class="cell-title" href="/productos/' . (int) $m['product_id'] . '">' . e($m['product_name']) . '</a></td>
          <td>' . kind_badge($m['kind']) . '</td>
          <td class="num ' . ((float) $m['quantity'] > 0 ? 'pos' : 'neg') . '">' . signed_qty($m['quantity']) . '</td>
          <td class="num muted">' . qty($m['stock_after']) . '</td>
        </tr>';
    }
    $recentTable = $recent
        ? '
      <div class="table-wrap">
        <table class="table compact">
          <thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th class="num">Cant.</th><th class="num">Stock</th></tr></thead>
          <tbody>' . $recentRows . '</tbody>
        </table>
      </div>'
        : empty_state(
            'swap',
            'Sin movimientos todavía',
            'Las entradas y salidas de stock aparecerán aquí.',
            '<a class="btn btn-primary" href="/movimientos/nuevo">' . icon('plus') . 'Registrar el primero</a>'
        );

    $lowCount = (int) $stats['low_stock'];

    $content = '
    <div class="kpis">
      <div class="kpi">
        <div class="kpi-icon green">' . icon('package', 20) . '</div>
        <div><span>Productos activos</span><strong>' . qty($stats['products']) . '</strong>
        <small>' . $lowCount . ' con stock bajo</small></div>
      </div>
      <div class="kpi">
        <div class="kpi-icon blue">' . icon('swap', 20) . '</div>
        <div><span>Unidades en stock</span><strong>' . qty($stats['units']) . '</strong>
        <small>' . qty($stats['count'] ?? 0) . ' movimientos hoy</small></div>
      </div>
      <div class="kpi">
        <div class="kpi-icon violet">' . icon('wallet', 20) . '</div>
        <div><span>Valor a costo</span><strong>' . money($stats['cost_value']) . '</strong>
        <small>Venta potencial ' . money($stats['sale_value']) . '</small></div>
      </div>
      <div class="kpi ' . ($lowCount ? 'kpi-alert' : '') . '">
        <div class="kpi-icon red">' . icon('alert', 20) . '</div>
        <div><span>Stock bajo</span><strong>' . qty($lowCount) . '</strong>
        <small><a href="/productos?bajo=1">Ver productos a reponer</a></small></div>
      </div>
    </div>

    <div class="grid-2">
      <div class="card">
        <div class="card-head">
          <div><h2>Necesitan reposición</h2><p>Productos en o por debajo del mínimo</p></div>
          <a class="link-more" href="/productos?bajo=1">Ver todos ' . icon('right', 14) . '</a>
        </div>
        ' . $lowTable . '
      </div>
      <div class="card">
        <div class="card-head">
          <div><h2>Inventario por categoría</h2><p>Valorizado a costo</p></div>
        </div>
        <div class="card-body">' . $chart . '</div>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div><h2>Últimos movimientos</h2><p>Actividad reciente del inventario</p></div>
        <a class="link-more" href="/movimientos">Ver historial ' . icon('right', 14) . '</a>
      </div>
      ' . $recentTable . '
    </div>';

    return layout(
        'Panel',
        $content,
        'dashboard',
        'Resumen general del inventario',
        $actions,
        $ok,
        $error
    );
}

// ---------------------------------------------------------------------------
// Productos
// ---------------------------------------------------------------------------

function products_page(
    array $products,
    array $categories,
    array $filters,
    string $ok = '',
    string $error = ''
): string {
    $exportUrl = app_link('/export/productos.csv', [
        'q' => $filters['q'] ?? '',
        'categoria' => $filters['category'] ?? '',
        'estado' => $filters['status'] ?? 'activos',
        'bajo' => !empty($filters['low']) ? '1' : null,
    ]);

    $actions = '<a class="btn btn-ghost" href="' . e($exportUrl) . '">' . icon('download') . 'Exportar CSV</a>'
        . '<a class="btn btn-primary" href="/productos/nuevo">' . icon('plus') . 'Nuevo producto</a>';

    $catOptions = '<option value="">Todas las categorías</option>';
    foreach ($categories as $c) {
        $selected = (string) ($filters['category'] ?? '') === (string) $c['id'] ? ' selected' : '';
        $catOptions .= '<option value="' . (int) $c['id'] . '"' . $selected . '>' . e($c['name']) . '</option>';
    }

    $status = $filters['status'] ?? 'activos';
    $statusOptions = '';
    foreach ([['activos', 'Activos'], ['inactivos', 'Inactivos'], ['todos', 'Todos']] as [$value, $label]) {
        $selected = $status === $value ? ' selected' : '';
        $statusOptions .= '<option value="' . $value . '"' . $selected . '>' . $label . '</option>';
    }

    $checked = !empty($filters['low']) ? ' checked' : '';
    $qValue = e($filters['q'] ?? '');

    $rows = '';
    foreach ($products as $p) {
        $isActive = (bool) (int) $p['active'];
        $inactive = $isActive ? '' : ' <span class="badge badge-gray">Inactivo</span>';
        $rows .= '
        <tr class="' . ($isActive ? '' : 'row-inactive') . '">
          <td>
            <a class="cell-title" href="/productos/' . (int) $p['id'] . '">' . e($p['name']) . '</a>' . $inactive . '
            <div class="cell-sub">' . e($p['sku']) . ' · ' . e($p['category_name'] ?: 'Sin categoría') . '</div>
          </td>
          <td class="num">' . stock_display($p) . '</td>
          <td class="num muted">' . qty($p['min_stock']) . '</td>
          <td class="num">' . money($p['cost']) . '</td>
          <td class="num">' . money($p['price']) . '</td>
          <td class="num strong">' . money((float) $p['stock'] * (float) $p['cost']) . '</td>
          <td>' . product_actions($p) . '</td>
        </tr>';
    }

    if ($products) {
        $table = '
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Producto</th><th class="num">Stock</th><th class="num">Mín.</th>
                <th class="num">Costo</th><th class="num">Precio</th><th class="num">Valor</th><th></th>
              </tr>
            </thead>
            <tbody>' . $rows . '</tbody>
          </table>
        </div>';
    } else {
        $table = empty_state(
            'package',
            'No se encontraron productos',
            'Probá cambiando los filtros o creá tu primer producto.',
            '<a class="btn btn-primary" href="/productos/nuevo">' . icon('plus') . 'Nuevo producto</a>'
        );
    }

    $count = count($products);
    $showClear = ($filters['q'] ?? '') !== ''
        || ($filters['category'] ?? '') !== ''
        || !empty($filters['low'])
        || $status !== 'activos';

    $content = '
    <form class="filters" method="get" action="/productos">
      <div class="search-box">
        ' . icon('search', 17) . '
        <input class="input" type="search" name="q" value="' . $qValue . '" placeholder="Buscar por nombre o SKU…" autocomplete="off">
      </div>
      <select class="input" name="categoria">' . $catOptions . '</select>
      <select class="input" name="estado">' . $statusOptions . '</select>
      <label class="check"><input type="checkbox" name="bajo" value="1"' . $checked . '><span>Solo stock bajo</span></label>
      <button class="btn btn-ghost" type="submit">' . icon('filter', 16) . 'Filtrar</button>
      ' . ($showClear ? '<a class="link-clear" href="/productos">Limpiar</a>' : '') . '
    </form>

    <div class="list-meta">' . $count . ' producto' . ($count !== 1 ? 's' : '') . ' encontrado' . ($count !== 1 ? 's' : '') . '</div>

    <div class="card">' . $table . '</div>';

    return layout(
        'Productos',
        $content,
        'productos',
        'Catálogo, existencias y precios',
        $actions,
        $ok,
        $error
    );
}

function product_form_page(
    ?array $product,
    array $categories,
    bool $isNew = true,
    string $error = '',
    string $ok = ''
): string {
    $pid = field_value($product, 'id');
    $title = $isNew ? 'Nuevo producto' : 'Editar producto';
    $cancelUrl = $isNew ? '/productos' : '/productos/' . $pid;
    $actions = '<a class="btn btn-ghost" href="' . e($cancelUrl) . '">' . icon('left') . 'Volver</a>';
    $actionUrl = $isNew ? '/productos/nuevo' : '/productos/' . $pid . '/editar';

    $catOptions = '<option value="">Sin categoría</option>';
    $currentCat = field_value($product, 'category_id');
    foreach ($categories as $c) {
        $selected = $currentCat === (string) $c['id'] ? ' selected' : '';
        $catOptions .= '<option value="' . (int) $c['id'] . '"' . $selected . '>' . e($c['name']) . '</option>';
    }

    $unitOptions = '';
    $currentUnit = field_value($product, 'unit', 'unidad');
    foreach (['unidad', 'caja', 'paquete', 'docena', 'kg', 'g', 'litro', 'ml', 'metro'] as $unit) {
        $selected = $currentUnit === $unit ? ' selected' : '';
        $unitOptions .= '<option value="' . $unit . '"' . $selected . '>' . e($unit) . '</option>';
    }

    if ($isNew) {
        $stockField = '
        <div class="field">
          <label for="initial_stock">Stock inicial</label>
          <input class="input" id="initial_stock" name="initial_stock" type="number" min="0" step="any"
                 value="' . e(field_value($product, 'initial_stock')) . '" placeholder="0">
          <span class="hint">Si es mayor que cero se registrará como movimiento de entrada.</span>
        </div>';
    } else {
        $stockField = '
        <div class="field">
          <label>Stock actual</label>
          <div class="readonly-box">' . qty(field_value($product, 'stock', '0')) . ' ' . e(field_value($product, 'unit', 'unidad')) . '</div>
          <span class="hint">El stock solo cambia registrando entradas, salidas o ajustes.</span>
        </div>';
    }

    $content = '
    <form method="post" action="' . e($actionUrl) . '">
      ' . csrf_field() . '
      <div class="card">
        <div class="card-head"><div><h2>Información general</h2><p>Identificación y clasificación del producto</p></div></div>
        <div class="card-body">
          <div class="form-grid">
            <div class="field">
              <label for="sku">Código / SKU <span class="req">*</span></label>
              <input class="input" id="sku" name="sku" value="' . e(field_value($product, 'sku')) . '" maxlength="40" required autofocus placeholder="Ej.: ELE-001">
              <span class="hint">Podés escanear un código de barras en este campo.</span>
            </div>
            <div class="field">
              <label for="name">Nombre <span class="req">*</span></label>
              <input class="input" id="name" name="name" value="' . e(field_value($product, 'name')) . '" maxlength="120" required placeholder="Ej.: Teclado mecánico">
            </div>
            <div class="field">
              <label for="category_id">Categoría</label>
              <select class="input" id="category_id" name="category_id">' . $catOptions . '</select>
            </div>
            <div class="field">
              <label for="unit">Unidad de medida</label>
              <select class="input" id="unit" name="unit">' . $unitOptions . '</select>
            </div>
            <div class="field span-2">
              <label for="description">Descripción</label>
              <textarea class="input" id="description" name="description" rows="3" maxlength="500" placeholder="Detalles opcionales del producto…">' . e(field_value($product, 'description')) . '</textarea>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><div><h2>Precios e inventario</h2><p>Valores monetarios y control de existencias</p></div></div>
        <div class="card-body">
          <div class="form-grid">
            <div class="field">
              <label for="cost">Costo unitario</label>
              <div class="input-prefix"><span>$</span><input class="input" id="cost" name="cost" type="number" min="0" step="0.01" value="' . e(field_value($product, 'cost')) . '" placeholder="0,00"></div>
            </div>
            <div class="field">
              <label for="price">Precio de venta</label>
              <div class="input-prefix"><span>$</span><input class="input" id="price" name="price" type="number" min="0" step="0.01" value="' . e(field_value($product, 'price')) . '" placeholder="0,00"></div>
            </div>
            <div class="field">
              <label for="min_stock">Stock mínimo</label>
              <input class="input" id="min_stock" name="min_stock" type="number" min="0" step="any" value="' . e(field_value($product, 'min_stock')) . '" placeholder="0">
              <span class="hint">Se avisará cuando el stock llegue a este valor o menos.</span>
            </div>
            ' . $stockField . '
          </div>
        </div>
        <div class="card-foot">
          <a class="btn btn-ghost" href="' . e($cancelUrl) . '">Cancelar</a>
          <button class="btn btn-primary" type="submit">' . icon('check') . ($isNew ? 'Crear producto' : 'Guardar cambios') . '</button>
        </div>
      </div>
    </form>';

    return layout($title, $content, 'productos', 'Completá los datos del producto', $actions, $ok, $error);
}

function product_detail_page(array $product, array $movements, string $ok = '', string $error = ''): string
{
    $pid = (int) $product['id'];
    $active = (bool) (int) $product['active'];

    if ($active) {
        $stateAction = '
        <form method="post" action="/productos/' . $pid . '/estado" data-confirm="¿Desactivar este producto? El historial se conservará.">
          ' . csrf_field() . '
          <input type="hidden" name="activo" value="0">
          <input type="hidden" name="next" value="/productos/' . $pid . '">
          <button class="btn btn-ghost" type="submit">' . icon('trash') . 'Desactivar</button>
        </form>';
    } else {
        $stateAction = '
        <form method="post" action="/productos/' . $pid . '/estado">
          ' . csrf_field() . '
          <input type="hidden" name="activo" value="1">
          <input type="hidden" name="next" value="/productos/' . $pid . '">
          <button class="btn btn-ghost" type="submit">' . icon('restore') . 'Reactivar</button>
        </form>';
    }

    $movementAction = $active
        ? '<a class="btn btn-primary" href="/movimientos/nuevo?producto=' . $pid . '&amp;tipo=entrada">' . icon('plus') . 'Movimiento</a>'
        : '';

    $actions = '
      <a class="btn btn-ghost" href="/productos/' . $pid . '/editar">' . icon('pencil') . 'Editar</a>
      ' . $stateAction . '
      ' . $movementAction;

    $stateBadge = $active
        ? '<span class="badge badge-green">Activo</span>'
        : '<span class="badge badge-gray">Inactivo</span>';
    $low = (float) $product['stock'] <= (float) $product['min_stock'];

    $rows = '';
    foreach ($movements as $m) {
        $cost = $m['unit_cost'] !== null ? money($m['unit_cost']) : '—';
        $rows .= '
        <tr>
          <td class="nowrap muted">' . fecha($m['created_at']) . '</td>
          <td>' . kind_badge($m['kind']) . '</td>
          <td class="num ' . ((float) $m['quantity'] > 0 ? 'pos' : 'neg') . '">' . signed_qty($m['quantity']) . '</td>
          <td class="num">' . qty($m['stock_after']) . '</td>
          <td class="num muted">' . $cost . '</td>
          <td class="note-cell">' . (e($m['note']) ?: '—') . '</td>
        </tr>';
    }
    $history = $movements
        ? '
      <div class="table-wrap">
        <table class="table compact">
          <thead><tr><th>Fecha</th><th>Tipo</th><th class="num">Cant.</th><th class="num">Stock</th><th class="num">Costo unit.</th><th>Nota</th></tr></thead>
          <tbody>' . $rows . '</tbody>
        </table>
      </div>'
        : empty_state(
            'swap',
            'Sin movimientos',
            'Este producto todavía no tiene entradas ni salidas registradas.'
        );

    $description = $product['description'] !== ''
        ? '<div class="card-body detail-desc">' . e($product['description']) . '</div>'
        : '';

    $content = '
    <div class="detail-grid">
      <div class="card">
        <div class="card-body detail-head">
          <div class="product-avatar">' . icon('package', 30) . '</div>
          <div class="detail-title">
            <div class="detail-badges">' . $stateBadge . '
              ' . ($low ? '<span class="badge badge-red">Stock bajo</span>' : '<span class="badge badge-green">Stock saludable</span>') . '
            </div>
            <h2>' . e($product['name']) . '</h2>
            <p class="muted">' . e($product['sku']) . ' · ' . e($product['category_name'] ?: 'Sin categoría') . ' · ' . e($product['unit']) . '</p>
          </div>
          <div class="detail-stock">
            <span>Stock actual</span>
            <strong class="' . ($low ? 'neg' : 'pos') . '">' . qty($product['stock']) . '</strong>
            <small>Mínimo: ' . qty($product['min_stock']) . '</small>
          </div>
        </div>
        ' . $description . '
      </div>

      <div class="mini-stats">
        <div class="mini-stat"><span>Costo unitario</span><strong>' . money($product['cost']) . '</strong></div>
        <div class="mini-stat"><span>Precio de venta</span><strong>' . money($product['price']) . '</strong></div>
        <div class="mini-stat"><span>Margen</span><strong>' . money((float) $product['price'] - (float) $product['cost']) . '</strong></div>
        <div class="mini-stat"><span>Valor en stock</span><strong>' . money((float) $product['stock'] * (float) $product['cost']) . '</strong></div>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div><h2>Historial de movimientos</h2><p>Últimos 50 registros de este producto</p></div>
        <a class="link-more" href="/movimientos?producto=' . $pid . '">Ver en historial general ' . icon('right', 14) . '</a>
      </div>
      ' . $history . '
    </div>';

    return layout(
        $product['name'],
        $content,
        'productos',
        'Detalle del producto',
        $actions,
        $ok,
        $error
    );
}

// ---------------------------------------------------------------------------
// Movimientos
// ---------------------------------------------------------------------------

function movement_form_page(
    array $products,
    $selectedId = null,
    string $kind = 'entrada',
    ?array $form = null,
    string $error = '',
    string $ok = ''
): string {
    $form = $form ?? [];
    $kind = in_array($kind, ['entrada', 'salida', 'ajuste'], true) ? $kind : 'entrada';
    $actions = '<a class="btn btn-ghost" href="/movimientos">' . icon('left') . 'Volver al historial</a>';

    if (!$products) {
        $content = empty_state(
            'package',
            'No hay productos activos',
            'Para registrar un movimiento primero necesitás un producto activo.',
            '<a class="btn btn-primary" href="/productos/nuevo">' . icon('plus') . 'Crear producto</a>'
        );
        return layout(
            'Nuevo movimiento',
            $content,
            'movimientos',
            'Entradas, salidas y ajustes de stock',
            $actions,
            $ok,
            $error
        );
    }

    $selectedId = $selectedId !== null ? (string) $selectedId : field_value($form, 'product_id');

    $options = '<option value="">Seleccioná un producto…</option>';
    $selectedProduct = null;
    foreach ($products as $p) {
        $selected = (string) $p['id'] === $selectedId;
        if ($selected) {
            $selectedProduct = $p;
        }
        $options .= '<option value="' . (int) $p['id'] . '" data-stock="' . e((string) (float) $p['stock'])
            . '" data-unit="' . e($p['unit']) . '"' . ($selected ? ' selected' : '') . '>'
            . e($p['name']) . ' · ' . e($p['sku']) . ' (' . qty($p['stock']) . ' ' . e($p['unit']) . ')</option>';
    }

    $stockPreview = $selectedProduct ? qty($selectedProduct['stock']) : '—';
    $unitPreview = $selectedProduct ? e($selectedProduct['unit']) : '';
    $productName = $selectedProduct ? e($selectedProduct['name']) : 'Seleccioná un producto';

    $seg = function (string $value, string $label, string $iconName) use ($kind): string {
        $checked = $kind === $value ? ' checked' : '';
        return '
        <label class="seg-option">
          <input type="radio" name="kind" value="' . $value . '"' . $checked . '>
          <span>' . icon($iconName, 17) . $label . '</span>
        </label>';
    };

    $content = '
    <form method="post" action="/movimientos/nuevo" id="movement-form">
      ' . csrf_field() . '
      <div class="grid-2 movement-layout">
        <div class="card">
          <div class="card-head"><div><h2>Datos del movimiento</h2><p>Elegí el producto y el tipo de operación</p></div></div>
          <div class="card-body">
            <div class="field">
              <label for="product_id">Producto <span class="req">*</span></label>
              <select class="input" id="product_id" name="product_id" required>' . $options . '</select>
            </div>

            <div class="field">
              <label>Tipo de movimiento</label>
              <div class="segmented" role="radiogroup" aria-label="Tipo de movimiento">
                ' . $seg('entrada', 'Entrada', 'arrow-down') . '
                ' . $seg('salida', 'Salida', 'arrow-up') . '
                ' . $seg('ajuste', 'Ajuste', 'sliders') . '
              </div>
              <span class="hint" id="kind-hint">Suma unidades al stock actual.</span>
            </div>

            <div class="form-grid">
              <div class="field">
                <label for="quantity" id="qty-label">Cantidad <span class="req">*</span></label>
                <input class="input" id="quantity" name="quantity" type="number" min="0" step="any" required
                       value="' . e(field_value($form, 'quantity')) . '" placeholder="0" inputmode="decimal">
              </div>
              <div class="field" id="cost-field">
                <label for="unit_cost">Costo unitario <span class="muted">(opcional)</span></label>
                <div class="input-prefix"><span>$</span>
                  <input class="input" id="unit_cost" name="unit_cost" type="number" min="0" step="0.01"
                         value="' . e(field_value($form, 'unit_cost')) . '" placeholder="0,00">
                </div>
                <span class="hint">Sirve para valorizar las entradas.</span>
              </div>
            </div>

            <div class="field">
              <label for="note">Nota</label>
              <textarea class="input" id="note" name="note" rows="3" maxlength="300"
                        placeholder="Ej.: compra a proveedor, venta mostrador, corrección de inventario…">' . e(field_value($form, 'note')) . '</textarea>
            </div>
          </div>
          <div class="card-foot">
            <a class="btn btn-ghost" href="/movimientos">Cancelar</a>
            <button class="btn btn-primary" type="submit">' . icon('check') . 'Registrar movimiento</button>
          </div>
        </div>

        <div class="movement-side">
          <div class="card stock-card">
            <div class="stock-card-label">Stock actual</div>
            <div class="stock-card-value"><strong id="stock-preview">' . $stockPreview . '</strong><span id="stock-unit">' . $unitPreview . '</span></div>
            <div class="stock-card-product" id="stock-product">' . $productName . '</div>
          </div>
          <div class="card tip-card">
            <h3>' . icon('alert', 16) . 'Cómo funciona</h3>
            <ul>
              <li><strong>Entrada:</strong> suma unidades (compras, devoluciones, stock inicial).</li>
              <li><strong>Salida:</strong> resta unidades y no permite stock negativo.</li>
              <li><strong>Ajuste:</strong> fija el stock al valor real tras un conteo físico.</li>
            </ul>
            <p>Todos los movimientos quedan registrados con fecha y nota en el historial.</p>
          </div>
        </div>
      </div>
    </form>';

    return layout(
        'Nuevo movimiento',
        $content,
        'movimientos',
        'Registrá una entrada, salida o ajuste de stock',
        $actions,
        $ok,
        $error
    );
}

function movements_page(
    array $result,
    array $products,
    array $filters,
    string $ok = '',
    string $error = ''
): string {
    $exportUrl = app_link('/export/movimientos.csv', [
        'q' => $filters['q'] ?? '',
        'tipo' => $filters['kind'] ?? '',
        'desde' => $filters['date_from'] ?? '',
        'hasta' => $filters['date_to'] ?? '',
    ]);
    $actions = '<a class="btn btn-ghost" href="' . e($exportUrl) . '">' . icon('download') . 'Exportar CSV</a>'
        . '<a class="btn btn-primary" href="/movimientos/nuevo">' . icon('plus') . 'Registrar movimiento</a>';

    $kindOptions = '<option value="">Todos los tipos</option>';
    foreach ([['entrada', 'Entradas'], ['salida', 'Salidas'], ['ajuste', 'Ajustes']] as [$value, $label]) {
        $selected = ($filters['kind'] ?? '') === $value ? ' selected' : '';
        $kindOptions .= '<option value="' . $value . '"' . $selected . '>' . $label . '</option>';
    }

    $productOptions = '<option value="">Todos los productos</option>';
    foreach ($products as $p) {
        $selected = (string) ($filters['product_id'] ?? '') === (string) $p['id'] ? ' selected' : '';
        $productOptions .= '<option value="' . (int) $p['id'] . '"' . $selected . '>' . e($p['name']) . ' · ' . e($p['sku']) . '</option>';
    }

    $rows = '';
    foreach ($result['items'] as $m) {
        $rows .= '
        <tr>
          <td class="nowrap muted">' . fecha($m['created_at']) . '</td>
          <td>
            <a class="cell-title" href="/productos/' . (int) $m['product_id'] . '">' . e($m['product_name']) . '</a>
            <div class="cell-sub">' . e($m['product_sku']) . '</div>
          </td>
          <td>' . kind_badge($m['kind']) . '</td>
          <td class="num ' . ((float) $m['quantity'] > 0 ? 'pos' : 'neg') . '">' . signed_qty($m['quantity']) . ' <span class="unit">' . e($m['unit']) . '</span></td>
          <td class="num">' . qty($m['stock_after']) . '</td>
          <td class="num muted">' . ($m['unit_cost'] !== null ? money($m['unit_cost']) : '—') . '</td>
          <td class="note-cell">' . (e($m['note']) ?: '—') . '</td>
        </tr>';
    }

    if ($result['items']) {
        $table = '
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th class="num">Cantidad</th><th class="num">Stock result.</th><th class="num">Costo unit.</th><th>Nota</th></tr></thead>
            <tbody>' . $rows . '</tbody>
          </table>
        </div>';
    } else {
        $table = empty_state(
            'swap',
            'Sin movimientos',
            'No hay movimientos que coincidan con los filtros.',
            '<a class="btn btn-primary" href="/movimientos/nuevo">' . icon('plus') . 'Registrar movimiento</a>'
        );
    }

    $baseFilters = [
        'q' => $filters['q'] ?? '',
        'producto' => $filters['product_id'] ?? '',
        'tipo' => $filters['kind'] ?? '',
        'desde' => $filters['date_from'] ?? '',
        'hasta' => $filters['date_to'] ?? '',
    ];
    $prevLink = app_link('/movimientos', array_merge($baseFilters, ['page' => $result['page'] - 1]));
    $nextLink = app_link('/movimientos', array_merge($baseFilters, ['page' => $result['page'] + 1]));
    $start = $result['total'] ? (($result['page'] - 1) * $result['per_page'] + 1) : 0;
    $end = min($result['page'] * $result['per_page'], $result['total']);

    $pagination = '';
    if ($result['pages'] > 1) {
        $prevBtn = $result['page'] > 1
            ? '<a class="btn btn-ghost btn-sm" href="' . e($prevLink) . '">' . icon('left', 15) . 'Anterior</a>'
            : '<span class="btn btn-ghost btn-sm disabled">Anterior</span>';
        $nextBtn = $result['page'] < $result['pages']
            ? '<a class="btn btn-ghost btn-sm" href="' . e($nextLink) . '">Siguiente' . icon('right', 15) . '</a>'
            : '<span class="btn btn-ghost btn-sm disabled">Siguiente</span>';
        $pagination = '
        <div class="pagination">
          <span class="muted">Mostrando ' . $start . '–' . $end . ' de ' . $result['total'] . '</span>
          <div class="pagination-buttons">' . $prevBtn . '<span class="page-number">Página ' . $result['page'] . ' de ' . $result['pages'] . '</span>' . $nextBtn . '</div>
        </div>';
    }

    $content = '
    <form class="filters" method="get" action="/movimientos">
      <div class="search-box">
        ' . icon('search', 17) . '
        <input class="input" type="search" name="q" value="' . e($filters['q'] ?? '') . '" placeholder="Buscar producto o SKU…" autocomplete="off">
      </div>
      <select class="input" name="producto">' . $productOptions . '</select>
      <select class="input" name="tipo">' . $kindOptions . '</select>
      <input class="input input-date" type="date" name="desde" value="' . e($filters['date_from'] ?? '') . '" aria-label="Desde">
      <input class="input input-date" type="date" name="hasta" value="' . e($filters['date_to'] ?? '') . '" aria-label="Hasta">
      <button class="btn btn-ghost" type="submit">' . icon('filter', 16) . 'Filtrar</button>
      <a class="link-clear" href="/movimientos">Limpiar</a>
    </form>

    <div class="card">
      ' . $table . '
      ' . $pagination . '
    </div>';

    return layout(
        'Movimientos',
        $content,
        'movimientos',
        'Historial completo de entradas y salidas',
        $actions,
        $ok,
        $error
    );
}

// ---------------------------------------------------------------------------
// Categorías
// ---------------------------------------------------------------------------

function categories_page(array $categories, string $ok = '', string $error = ''): string
{
    $rows = '';
    foreach ($categories as $c) {
        $count = (int) $c['product_count'];
        $rows .= '
        <tr>
          <td>
            <form class="inline-form" method="post" action="/categorias/' . (int) $c['id'] . '/editar">
              ' . csrf_field() . '
              <input class="input input-sm" name="name" value="' . e($c['name']) . '" maxlength="60" aria-label="Nombre de la categoría" required>
              <button class="btn-icon" type="submit" title="Guardar nombre">' . icon('check', 16) . '</button>
            </form>
          </td>
          <td><span class="badge badge-gray">' . $count . ' producto' . ($count !== 1 ? 's' : '') . '</span></td>
          <td class="muted nowrap">' . fecha($c['created_at'], false) . '</td>
          <td class="right">
            <form method="post" action="/categorias/' . (int) $c['id'] . '/eliminar" data-confirm="¿Eliminar la categoría «' . e($c['name']) . '»? Los productos quedarán sin categoría.">
              ' . csrf_field() . '
              <button class="btn-icon red" type="submit" title="Eliminar categoría">' . icon('trash', 16) . '</button>
            </form>
          </td>
        </tr>';
    }

    $table = $categories
        ? '
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Categoría</th><th>Productos activos</th><th>Creada</th><th></th></tr></thead>
        <tbody>' . $rows . '</tbody>
      </table>
    </div>'
        : empty_state(
            'tags',
            'Todavía no hay categorías',
            'Creá la primera categoría para organizar tus productos.'
        );

    $content = '
    <div class="grid-2 categories-layout">
      <div class="card">
        <div class="card-head"><div><h2>Categorías</h2><p>Agrupá tus productos para encontrarlos más rápido</p></div></div>
        ' . $table . '
      </div>
      <div class="card">
        <div class="card-head"><div><h2>Nueva categoría</h2><p>El nombre debe ser único</p></div></div>
        <div class="card-body">
          <form method="post" action="/categorias/nueva">
            ' . csrf_field() . '
            <div class="field">
              <label for="name">Nombre <span class="req">*</span></label>
              <input class="input" id="name" name="name" maxlength="60" required placeholder="Ej.: Electrónica" autofocus>
            </div>
            <button class="btn btn-primary btn-block" type="submit">' . icon('plus') . 'Crear categoría</button>
          </form>
        </div>
        <div class="card-foot card-foot-note">
          <p>' . icon('alert', 15) . 'Al eliminar una categoría, sus productos no se borran: quedan como «Sin categoría».</p>
        </div>
      </div>
    </div>';

    return layout(
        'Categorías',
        $content,
        'categorias',
        'Organización del catálogo',
        '',
        $ok,
        $error
    );
}

// ---------------------------------------------------------------------------
// Reportes
// ---------------------------------------------------------------------------

function reports_page(
    array $report,
    array $filters,
    array $quickRanges,
    string $ok = '',
    string $error = ''
): string {
    $byKind = $report['by_kind'];
    $entrada = $byKind['entrada'] ?? ['count' => 0, 'units' => 0, 'value' => 0];
    $salida = $byKind['salida'] ?? ['count' => 0, 'units' => 0, 'value' => 0];
    $ajuste = $byKind['ajuste'] ?? ['count' => 0, 'units' => 0, 'value' => 0];
    $totalMoves = (float) $entrada['count'] + (float) $salida['count'] + (float) $ajuste['count'];

    $dateFrom = $filters['date_from'];
    $dateTo = $filters['date_to'];

    $actions = '
      <a class="btn btn-ghost" href="' . e(app_link('/export/productos.csv', ['estado' => 'todos'])) . '">' . icon('download') . 'Productos CSV</a>
      <a class="btn btn-ghost" href="' . e(app_link('/export/movimientos.csv', ['desde' => $dateFrom, 'hasta' => $dateTo])) . '">' . icon('download') . 'Movimientos CSV</a>
      <button class="btn btn-primary" type="button" data-print>' . icon('printer') . 'Imprimir</button>';

    $quickLinks = '';
    foreach ($quickRanges as [$label, $start, $end]) {
        $active = $start === $dateFrom && $end === $dateTo ? ' active' : '';
        $quickLinks .= '<a class="quick-range' . $active . '" href="' . e(app_link('/reportes', ['desde' => $start, 'hasta' => $end])) . '">' . e($label) . '</a>';
    }

    $kindRows = '';
    foreach ([['entrada', 'Entradas'], ['salida', 'Salidas'], ['ajuste', 'Ajustes']] as [$kind, $label]) {
        $row = $byKind[$kind] ?? ['count' => 0, 'units' => 0, 'value' => 0];
        $kindRows .= '
        <tr>
          <td>' . kind_badge($kind) . '</td>
          <td class="num">' . qty($row['count']) . '</td>
          <td class="num">' . qty($row['units']) . '</td>
          <td class="num">' . ($kind === 'entrada' ? money($row['value']) : '—') . '</td>
        </tr>';
    }

    $topRows = '';
    $rank = 0;
    foreach ($report['top'] as $p) {
        $rank++;
        $topRows .= '
        <tr>
          <td class="rank">' . $rank . '</td>
          <td><a class="cell-title" href="/productos/' . (int) $p['id'] . '">' . e($p['name']) . '</a><div class="cell-sub">' . e($p['sku']) . '</div></td>
          <td class="num">' . qty($p['moves']) . '</td>
          <td class="num">' . qty($p['units']) . ' ' . e($p['unit']) . '</td>
        </tr>';
    }
    $topTable = $topRows
        ? '
      <div class="table-wrap">
        <table class="table compact">
          <thead><tr><th></th><th>Producto</th><th class="num">Movs.</th><th class="num">Unidades</th></tr></thead>
          <tbody>' . $topRows . '</tbody>
        </table>
      </div>'
        : empty_state(
            'chart',
            'Sin actividad en el período',
            'No se registraron movimientos entre las fechas elegidas.'
        );

    $catRows = '';
    $totalProducts = 0;
    $totalUnits = 0;
    $totalCost = 0.0;
    $totalSale = 0.0;
    foreach ($report['categories'] as $c) {
        $totalProducts += (int) $c['products'];
        $totalUnits += (float) $c['units'];
        $totalCost += (float) $c['cost_value'];
        $totalSale += (float) $c['sale_value'];
        $catRows .= '
        <tr>
          <td class="cell-title">' . e($c['name']) . '</td>
          <td class="num">' . qty($c['products']) . '</td>
          <td class="num">' . qty($c['units']) . '</td>
          <td class="num">' . money($c['cost_value']) . '</td>
          <td class="num strong">' . money($c['sale_value']) . '</td>
        </tr>';
    }
    $catTable = $catRows
        ? '
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Categoría</th><th class="num">Productos</th><th class="num">Unidades</th><th class="num">Valor a costo</th><th class="num">Valor de venta</th></tr></thead>
          <tbody>' . $catRows . '</tbody>
          <tfoot><tr><td>Total</td><td class="num">' . qty($totalProducts) . '</td><td class="num">' . qty($totalUnits) . '</td><td class="num">' . money($totalCost) . '</td><td class="num">' . money($totalSale) . '</td></tr></tfoot>
        </table>
      </div>'
        : empty_state(
            'package',
            'Sin productos activos',
            'Creá productos para ver la valorización del inventario.'
        );

    $content = '
    <form class="filters" method="get" action="/reportes">
      <div class="field field-inline">
        <label for="desde">Desde</label>
        <input class="input input-date" id="desde" type="date" name="desde" value="' . e($dateFrom) . '">
      </div>
      <div class="field field-inline">
        <label for="hasta">Hasta</label>
        <input class="input input-date" id="hasta" type="date" name="hasta" value="' . e($dateTo) . '">
      </div>
      <button class="btn btn-ghost" type="submit">' . icon('filter', 16) . 'Actualizar</button>
      <div class="quick-ranges">' . $quickLinks . '</div>
    </form>

    <div class="kpis">
      <div class="kpi">
        <div class="kpi-icon blue">' . icon('swap', 20) . '</div>
        <div><span>Movimientos</span><strong>' . qty($totalMoves) . '</strong><small>En el período elegido</small></div>
      </div>
      <div class="kpi">
        <div class="kpi-icon green">' . icon('arrow-down', 20) . '</div>
        <div><span>Unidades ingresadas</span><strong>' . qty($entrada['units']) . '</strong><small>' . qty($entrada['count']) . ' entradas</small></div>
      </div>
      <div class="kpi">
        <div class="kpi-icon red">' . icon('arrow-up', 20) . '</div>
        <div><span>Unidades retiradas</span><strong>' . qty($salida['units']) . '</strong><small>' . qty($salida['count']) . ' salidas</small></div>
      </div>
      <div class="kpi">
        <div class="kpi-icon violet">' . icon('wallet', 20) . '</div>
        <div><span>Valor ingresado</span><strong>' . money($entrada['value']) . '</strong><small>Según costo de entrada</small></div>
      </div>
    </div>

    <div class="grid-2">
      <div class="card">
        <div class="card-head"><div><h2>Resumen por tipo</h2><p>Movimientos del ' . fecha($dateFrom, false) . ' al ' . fecha($dateTo, false) . '</p></div></div>
        <div class="table-wrap">
          <table class="table compact">
            <thead><tr><th>Tipo</th><th class="num">Movimientos</th><th class="num">Unidades</th><th class="num">Valor</th></tr></thead>
            <tbody>' . $kindRows . '</tbody>
          </table>
        </div>
        <div class="card-note">' . icon('alert', 14) . '<span>El valor de las entradas se calcula con el costo unitario informado. Las salidas y los ajustes no se valorizan.</span></div>
      </div>
      <div class="card">
        <div class="card-head"><div><h2>Productos con más movimiento</h2><p>Top 5 del período</p></div></div>
        ' . $topTable . '
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div><h2>Valorización del inventario</h2><p>Existencias actuales de productos activos</p></div></div>
      ' . $catTable . '
    </div>';

    return layout(
        'Reportes',
        $content,
        'reportes',
        'Análisis de movimientos y valorización',
        $actions,
        $ok,
        $error
    );
}

// ---------------------------------------------------------------------------
// Acceso e instalación
// ---------------------------------------------------------------------------

function login_page(string $error = '', string $username = '', string $next = '/', string $ok = ''): string
{
    $content = '
      <div class="auth-icon">' . icon('lock', 28) . '</div>
      <h1>Iniciar sesión</h1>
      <p class="muted">Ingresá con el usuario que creaste durante la instalación.</p>
      ' . ($ok !== '' ? '<div class="flash ok" role="status">' . icon('check') . '<span>' . e($ok) . '</span></div>' : '')
        . ($error !== '' ? '<div class="flash err" role="alert">' . icon('alert') . '<span>' . e($error) . '</span></div>' : '') . '
      <form method="post" action="/login" class="auth-form">
        ' . csrf_field() . '
        <input type="hidden" name="next" value="' . e($next) . '">
        <div class="field">
          <label for="username">Usuario</label>
          <input class="input" id="username" name="username" value="' . e($username) . '" maxlength="60" required autofocus autocomplete="username">
        </div>
        <div class="field">
          <label for="password">Contraseña</label>
          <input class="input" id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-primary btn-block" type="submit">' . icon('logout') . 'Entrar al sistema</button>
      </form>
      <p class="auth-help">¿Todavía no instalaste? Abrí <a href="/install.php">install.php</a> para crear el usuario administrador.</p>';

    return auth_layout('Iniciar sesión', $content, 'auth-card-login');
}

function setup_error_page(string $detail): string
{
    $content = '
      <div class="auth-icon err">' . icon('alert', 30) . '</div>
      <h1>Falta configurar la base de datos</h1>
      <p class="muted">El sistema no pudo conectarse con MySQL. Seguí estos pasos:</p>
      <ol class="setup-steps">
        <li>En InfinityFree, abrí <strong>MySQL Databases</strong> y creá una base de datos.</li>
        <li>Copiá el <strong>host</strong>, el <strong>nombre</strong>, el <strong>usuario</strong> y la <strong>contraseña</strong>.</li>
        <li>Editá el archivo <code>config.php</code> y reemplazá los datos de ejemplo.</li>
        <li>Volvé a abrir <a href="/install.php">install.php</a> para crear las tablas y el usuario.</li>
      </ol>
      <details class="setup-detail">
        <summary>Detalle técnico</summary>
        <p>' . e($detail) . '</p>
      </details>
      <a class="btn btn-primary btn-block" href="/install.php">Ir a la instalación</a>';

    return auth_layout('Configuración pendiente', $content, 'auth-card-wide');
}
