<?php
/**
 * Datos de ejemplo para probar el sistema.
 * Se ejecuta desde install.php (opción "cargar datos de demostración").
 */

if (!defined('INVENTARIO_APP')) {
    http_response_code(403);
    exit('Acceso restringido.');
}

function demo_rand_float(float $min, float $max): float
{
    return $min + (mt_rand() / mt_getrandmax()) * ($max - $min);
}

function demo_split_sales(int $total): array
{
    if ($total <= 1) {
        return [$total];
    }
    $count = min(mt_rand(2, 4), $total);
    $cuts = [];
    while (count($cuts) < $count - 1) {
        $cut = mt_rand(1, $total - 1);
        $cuts[$cut] = true;
    }
    $cuts = array_keys($cuts);
    sort($cuts);

    $chunks = [];
    $previous = 0;
    foreach ($cuts as $cut) {
        $chunks[] = $cut - $previous;
        $previous = $cut;
    }
    $chunks[] = $total - $previous;
    return $chunks;
}

function seed_demo(): array
{
    if (count_products() > 0) {
        return ['skipped' => true, 'categories' => 0, 'products' => 0, 'movements' => 0];
    }

    $categories = ['Electrónica', 'Papelería', 'Limpieza', 'Alimentos', 'Herramientas'];
    $products = [
        [
            'sku' => 'ELE-001', 'name' => 'Teclado mecánico RGB', 'category' => 'Electrónica',
            'unit' => 'unidad', 'cost' => 32.00, 'price' => 49.90, 'min_stock' => 5, 'target' => 12,
            'description' => 'Teclado con switches azules, retroiluminación RGB y conexión USB.',
        ],
        [
            'sku' => 'ELE-002', 'name' => 'Mouse inalámbrico', 'category' => 'Electrónica',
            'unit' => 'unidad', 'cost' => 12.50, 'price' => 21.90, 'min_stock' => 8, 'target' => 3,
            'description' => 'Mouse ergonómico 2.4 GHz con receptor USB y batería recargable.',
        ],
        [
            'sku' => 'ELE-003', 'name' => 'Monitor LED 24"', 'category' => 'Electrónica',
            'unit' => 'unidad', 'cost' => 120.00, 'price' => 179.00, 'min_stock' => 2, 'target' => 4,
            'description' => 'Monitor Full HD de 24 pulgadas con entrada HDMI y VGA.',
        ],
        [
            'sku' => 'ELE-004', 'name' => 'Cable HDMI 2 m', 'category' => 'Electrónica',
            'unit' => 'unidad', 'cost' => 3.20, 'price' => 7.50, 'min_stock' => 10, 'target' => 40, 'restock' => 5,
            'description' => 'Cable HDMI 2.0 de 2 metros, compatible con 4K.',
        ],
        [
            'sku' => 'ELE-005', 'name' => 'Auriculares Bluetooth', 'category' => 'Electrónica',
            'unit' => 'unidad', 'cost' => 18.00, 'price' => 34.90, 'min_stock' => 5, 'target' => 0,
            'description' => 'Auriculares inalámbricos con estuche de carga y micrófono.',
        ],
        [
            'sku' => 'PAP-001', 'name' => 'Resma de papel A4', 'category' => 'Papelería',
            'unit' => 'paquete', 'cost' => 4.10, 'price' => 6.90, 'min_stock' => 10, 'target' => 25, 'restock' => 4,
            'description' => 'Resma de 500 hojas A4 de 80 g/m².',
        ],
        [
            'sku' => 'PAP-002', 'name' => 'Bolígrafos azules (caja x50)', 'category' => 'Papelería',
            'unit' => 'caja', 'cost' => 6.00, 'price' => 9.90, 'min_stock' => 12, 'target' => 6,
            'description' => 'Caja con 50 bolígrafos de tinta azul, punta media.',
        ],
        [
            'sku' => 'PAP-003', 'name' => 'Cuaderno A4 100 hojas', 'category' => 'Papelería',
            'unit' => 'unidad', 'cost' => 1.80, 'price' => 3.50, 'min_stock' => 5, 'target' => 18,
            'description' => 'Cuaderno rayado de 100 hojas con tapa flexible.',
        ],
        [
            'sku' => 'PAP-004', 'name' => 'Marcadores permanentes (set x4)', 'category' => 'Papelería',
            'unit' => 'paquete', 'cost' => 2.40, 'price' => 4.90, 'min_stock' => 10, 'target' => 30,
            'description' => 'Set de 4 marcadores permanentes en colores surtidos.',
        ],
        [
            'sku' => 'LIM-001', 'name' => 'Alcohol etílico 500 ml', 'category' => 'Limpieza',
            'unit' => 'unidad', 'cost' => 1.90, 'price' => 3.80, 'min_stock' => 6, 'target' => 14,
            'description' => 'Alcohol etílico de 70° para limpieza y desinfección.',
        ],
        [
            'sku' => 'LIM-002', 'name' => 'Detergente multiuso 1 L', 'category' => 'Limpieza',
            'unit' => 'unidad', 'cost' => 2.60, 'price' => 4.70, 'min_stock' => 4, 'target' => 9,
            'description' => 'Detergente concentrado con aroma a limón.',
        ],
        [
            'sku' => 'LIM-003', 'name' => 'Paños de microfibra (pack x3)', 'category' => 'Limpieza',
            'unit' => 'paquete', 'cost' => 1.50, 'price' => 3.20, 'min_stock' => 6, 'target' => 2,
            'description' => 'Pack de 3 paños reutilizables de microfibra.',
        ],
        [
            'sku' => 'ALI-001', 'name' => 'Café molido 500 g', 'category' => 'Alimentos',
            'unit' => 'unidad', 'cost' => 5.80, 'price' => 9.50, 'min_stock' => 4, 'target' => 8,
            'description' => 'Café molido tostado, tueste medio, paquete de 500 gramos.',
        ],
        [
            'sku' => 'ALI-002', 'name' => 'Azúcar 1 kg', 'category' => 'Alimentos',
            'unit' => 'unidad', 'cost' => 1.20, 'price' => 2.10, 'min_stock' => 8, 'target' => 20, 'restock' => 3,
            'description' => 'Azúcar refinada en paquete de 1 kilogramo.',
        ],
        [
            'sku' => 'ALI-003', 'name' => 'Agua mineral (pack x6)', 'category' => 'Alimentos',
            'unit' => 'paquete', 'cost' => 2.80, 'price' => 4.90, 'min_stock' => 10, 'target' => 5,
            'description' => 'Pack de 6 botellas de agua mineral sin gas de 500 ml.',
        ],
        [
            'sku' => 'HER-001', 'name' => 'Set de destornilladores', 'category' => 'Herramientas',
            'unit' => 'unidad', 'cost' => 9.00, 'price' => 15.90, 'min_stock' => 3, 'target' => 7, 'restock' => 2,
            'description' => 'Set de 6 destornilladores planos y Phillips con mangos ergonómicos.',
        ],
        [
            'sku' => 'HER-002', 'name' => 'Cinta métrica 5 m', 'category' => 'Herramientas',
            'unit' => 'unidad', 'cost' => 3.00, 'price' => 5.90, 'min_stock' => 2, 'target' => 4,
            'description' => 'Cinta métrica retráctil de 5 metros con freno.',
        ],
        [
            'sku' => 'HER-003', 'name' => 'Taladro percutor 650 W', 'category' => 'Herramientas',
            'unit' => 'unidad', 'cost' => 45.00, 'price' => 72.00, 'min_stock' => 1, 'target' => 1,
            'description' => 'Taladro percutor con mandril de 13 mm y velocidad variable.',
            'adjust' => 1,
        ],
    ];

    $saleNotes = [
        'Venta mostrador',
        'Pedido en línea',
        'Entrega a cliente',
        'Salida por venta',
    ];

    mt_srand(20261206);

    $existing = [];
    foreach (list_categories() as $category) {
        $existing[text_lower($category['name'])] = (int) $category['id'];
    }
    $categoryIds = [];
    foreach ($categories as $name) {
        $key = text_lower($name);
        if (isset($existing[$key])) {
            $categoryIds[$name] = $existing[$key];
        } else {
            $categoryIds[$name] = create_category($name);
        }
    }

    $now = (new DateTimeImmutable('now'))->setTime((int) date('H'), (int) date('i'), 0);
    $productCount = 0;

    foreach ($products as $spec) {
        $productId = create_product(
            $spec['sku'],
            $spec['name'],
            $spec['description'],
            $categoryIds[$spec['category']],
            $spec['unit'],
            $spec['cost'],
            $spec['price'],
            $spec['min_stock'],
            0
        );
        $productCount++;

        $target = (float) $spec['target'];
        $adjustment = (float) ($spec['adjust'] ?? 0);
        if ($target > 0) {
            $baseSales = max(1, (int) round($target * demo_rand_float(0.25, 0.5)));
        } else {
            $baseSales = mt_rand(6, 10);
        }

        $restock = (int) ($spec['restock'] ?? 0);
        if ($restock > $target - $adjustment) {
            $restock = 0;
        }
        $salesTotal = $baseSales + $restock;
        $initial = $target + $baseSales - $adjustment;
        if ($initial < $salesTotal) {
            $initial = $salesTotal;
        }

        $events = [];
        $start = $now->modify('-27 days')->modify('-' . mt_rand(0, 3) . ' hours');
        $events[] = [$start, 'entrada', $initial, $spec['cost'], 'Carga inicial de inventario'];

        $windowStart = $now->modify('-25 days');
        $windowEnd = $now->modify('-2 days');
        $span = max(1, intdiv($windowEnd->getTimestamp() - $windowStart->getTimestamp(), 60));
        $chunks = demo_split_sales($salesTotal);
        $offsets = [];
        while (count($offsets) < count($chunks)) {
            $offsets[mt_rand(0, $span - 1)] = true;
        }
        $offsets = array_keys($offsets);
        sort($offsets);
        foreach ($chunks as $index => $chunk) {
            $when = $windowStart->modify('+' . $offsets[$index] . ' minutes');
            $note = $saleNotes[mt_rand(0, count($saleNotes) - 1)] . ' · Ticket #' . mt_rand(1000, 9999);
            $events[] = [$when, 'salida', $chunk, null, $note];
        }

        if ($restock) {
            $when = $now->modify('-' . mt_rand(3, 8) . ' days')->modify('-' . mt_rand(0, 5) . ' hours');
            $events[] = [$when, 'entrada', $restock, $spec['cost'], 'Reposición de stock · Compra a proveedor'];
        }

        if ($adjustment) {
            $when = $now->modify('-1 day')->modify('-' . mt_rand(0, 4) . ' hours');
            $events[] = [$when, 'ajuste', $adjustment, null, 'Ajuste por conteo físico'];
        }

        usort($events, function (array $a, array $b): int {
            return $a[0] <=> $b[0];
        });

        $stock = 0.0;
        foreach ($events as [$when, $eventKind, $amount, $unitCost, $note]) {
            $stamp = $when->format('Y-m-d H:i:s');
            if ($eventKind === 'entrada') {
                register_movement($productId, 'entrada', $amount, $unitCost, $note, $stamp);
                $stock += (float) $amount;
            } elseif ($eventKind === 'salida') {
                register_movement($productId, 'salida', $amount, null, $note, $stamp);
                $stock -= (float) $amount;
            } else {
                $newStock = $stock + (float) $amount;
                register_movement($productId, 'ajuste', $newStock, null, $note, $stamp);
                $stock = $newStock;
            }
        }

        if (abs($stock - $target) > 1e-6) {
            throw new RuntimeException('Los datos de ejemplo quedaron inconsistentes para ' . $spec['sku'] . '.');
        }
    }

    $movementCount = (int) db()->query('SELECT COUNT(*) FROM movements')->fetchColumn();

    return [
        'skipped' => false,
        'categories' => count($categories),
        'products' => $productCount,
        'movements' => $movementCount,
    ];
}
