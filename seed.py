#!/usr/bin/env python3
"""Carga datos de ejemplo para probar el sistema.

Uso:
    python3 seed.py            # solo si la base está vacía
    python3 seed.py --reset    # elimina la base actual y la recrea con ejemplos
"""

from __future__ import annotations

import argparse
import os
import random
from datetime import datetime, timedelta

import db

CATEGORIES = ["Electrónica", "Papelería", "Limpieza", "Alimentos", "Herramientas"]

PRODUCTS = [
    {
        "sku": "ELE-001", "name": "Teclado mecánico RGB", "category": "Electrónica",
        "unit": "unidad", "cost": 32.00, "price": 49.90, "min_stock": 5, "target": 12,
        "description": "Teclado con switches azules, retroiluminación RGB y conexión USB.",
    },
    {
        "sku": "ELE-002", "name": "Mouse inalámbrico", "category": "Electrónica",
        "unit": "unidad", "cost": 12.50, "price": 21.90, "min_stock": 8, "target": 3,
        "description": "Mouse ergonómico 2.4 GHz con receptor USB y batería recargable.",
    },
    {
        "sku": "ELE-003", "name": 'Monitor LED 24"', "category": "Electrónica",
        "unit": "unidad", "cost": 120.00, "price": 179.00, "min_stock": 2, "target": 4,
        "description": "Monitor Full HD de 24 pulgadas con entrada HDMI y VGA.",
    },
    {
        "sku": "ELE-004", "name": "Cable HDMI 2 m", "category": "Electrónica",
        "unit": "unidad", "cost": 3.20, "price": 7.50, "min_stock": 10, "target": 40, "restock": 5,
        "description": "Cable HDMI 2.0 de 2 metros, compatible con 4K.",
    },
    {
        "sku": "ELE-005", "name": "Auriculares Bluetooth", "category": "Electrónica",
        "unit": "unidad", "cost": 18.00, "price": 34.90, "min_stock": 5, "target": 0,
        "description": "Auriculares inalámbricos con estuche de carga y micrófono.",
    },
    {
        "sku": "PAP-001", "name": "Resma de papel A4", "category": "Papelería",
        "unit": "paquete", "cost": 4.10, "price": 6.90, "min_stock": 10, "target": 25, "restock": 4,
        "description": "Resma de 500 hojas A4 de 80 g/m².",
    },
    {
        "sku": "PAP-002", "name": "Bolígrafos azules (caja x50)", "category": "Papelería",
        "unit": "caja", "cost": 6.00, "price": 9.90, "min_stock": 12, "target": 6,
        "description": "Caja con 50 bolígrafos de tinta azul, punta media.",
    },
    {
        "sku": "PAP-003", "name": "Cuaderno A4 100 hojas", "category": "Papelería",
        "unit": "unidad", "cost": 1.80, "price": 3.50, "min_stock": 5, "target": 18,
        "description": "Cuaderno rayado de 100 hojas con tapa flexible.",
    },
    {
        "sku": "PAP-004", "name": "Marcadores permanentes (set x4)", "category": "Papelería",
        "unit": "paquete", "cost": 2.40, "price": 4.90, "min_stock": 10, "target": 30,
        "description": "Set de 4 marcadores permanentes en colores surtidos.",
    },
    {
        "sku": "LIM-001", "name": "Alcohol etílico 500 ml", "category": "Limpieza",
        "unit": "unidad", "cost": 1.90, "price": 3.80, "min_stock": 6, "target": 14,
        "description": "Alcohol etílico de 70° para limpieza y desinfección.",
    },
    {
        "sku": "LIM-002", "name": "Detergente multiuso 1 L", "category": "Limpieza",
        "unit": "unidad", "cost": 2.60, "price": 4.70, "min_stock": 4, "target": 9,
        "description": "Detergente concentrado con aroma a limón.",
    },
    {
        "sku": "LIM-003", "name": "Paños de microfibra (pack x3)", "category": "Limpieza",
        "unit": "paquete", "cost": 1.50, "price": 3.20, "min_stock": 6, "target": 2,
        "description": "Pack de 3 paños reutilizables de microfibra.",
    },
    {
        "sku": "ALI-001", "name": "Café molido 500 g", "category": "Alimentos",
        "unit": "unidad", "cost": 5.80, "price": 9.50, "min_stock": 4, "target": 8,
        "description": "Café molido tostado, tueste medio, paquete de 500 gramos.",
    },
    {
        "sku": "ALI-002", "name": "Azúcar 1 kg", "category": "Alimentos",
        "unit": "unidad", "cost": 1.20, "price": 2.10, "min_stock": 8, "target": 20, "restock": 3,
        "description": "Azúcar refinada en paquete de 1 kilogramo.",
    },
    {
        "sku": "ALI-003", "name": "Agua mineral (pack x6)", "category": "Alimentos",
        "unit": "paquete", "cost": 2.80, "price": 4.90, "min_stock": 10, "target": 5,
        "description": "Pack de 6 botellas de agua mineral sin gas de 500 ml.",
    },
    {
        "sku": "HER-001", "name": "Set de destornilladores", "category": "Herramientas",
        "unit": "unidad", "cost": 9.00, "price": 15.90, "min_stock": 3, "target": 7, "restock": 2,
        "description": "Set de 6 destornilladores planos y Phillips con mangos ergonómicos.",
    },
    {
        "sku": "HER-002", "name": "Cinta métrica 5 m", "category": "Herramientas",
        "unit": "unidad", "cost": 3.00, "price": 5.90, "min_stock": 2, "target": 4,
        "description": "Cinta métrica retráctil de 5 metros con freno.",
    },
    {
        "sku": "HER-003", "name": "Taladro percutor 650 W", "category": "Herramientas",
        "unit": "unidad", "cost": 45.00, "price": 72.00, "min_stock": 1, "target": 1,
        "description": "Taladro percutor con mandril de 13 mm y velocidad variable.",
        "adjust": 1,
    },
]

SALE_NOTES = [
    "Venta mostrador",
    "Pedido en línea",
    "Entrega a cliente",
    "Salida por venta",
]


def split_sales(total, rng):
    if total <= 1:
        return [total]
    count = min(rng.randint(2, 4), total)
    cuts = sorted(rng.sample(range(1, total), count - 1))
    chunks, previous = [], 0
    for cut in cuts + [total]:
        chunks.append(cut - previous)
        previous = cut
    return chunks


def seed_demo(db_path=None, only_if_empty=True):
    if db_path:
        db.DB_PATH = db_path
    db.init_db()

    if db.count_products() > 0:
        if only_if_empty:
            print("La base ya contiene productos; no se cargaron datos de ejemplo.")
            return False
        raise SystemExit("La base ya contiene productos. Usá --reset para recrearla.")

    rng = random.Random(20261206)
    now = datetime.now().replace(second=0, microsecond=0)

    existing = {c["name"].lower(): c["id"] for c in db.list_categories()}
    category_ids = {}
    for name in CATEGORIES:
        if name.lower() in existing:
            category_ids[name] = existing[name.lower()]
        else:
            category_ids[name] = db.create_category(name)

    for spec in PRODUCTS:
        product_id = db.create_product(
            sku=spec["sku"],
            name=spec["name"],
            description=spec["description"],
            category_id=category_ids[spec["category"]],
            unit=spec["unit"],
            cost=spec["cost"],
            price=spec["price"],
            min_stock=spec["min_stock"],
            initial_stock=0,
        )

        target = spec["target"]
        adjustment = spec.get("adjust", 0)
        if target > 0:
            base_sales = max(1, int(round(target * rng.uniform(0.25, 0.5))))
        else:
            base_sales = rng.randint(6, 10)
        restock = spec.get("restock", 0)
        if restock > target - adjustment:
            restock = 0
        sales_total = base_sales + restock
        initial = target + base_sales - adjustment
        if initial < sales_total:
            initial = sales_total

        events = []
        start = now - timedelta(days=27, hours=rng.randint(0, 3))
        events.append((start, "entrada", initial, spec["cost"], "Carga inicial de inventario"))

        window_start = now - timedelta(days=25)
        window_end = now - timedelta(days=2)
        span = max(1, int((window_end - window_start).total_seconds() // 60))
        chunks = split_sales(sales_total, rng)
        offsets = sorted(rng.sample(range(span), len(chunks)))
        for chunk, offset in zip(chunks, offsets):
            when = window_start + timedelta(minutes=offset)
            note = f"{rng.choice(SALE_NOTES)} · Ticket #{rng.randint(1000, 9999)}"
            events.append((when, "salida", chunk, None, note))

        if restock:
            events.append(
                (
                    now - timedelta(days=rng.randint(3, 8), hours=rng.randint(0, 5)),
                    "entrada",
                    restock,
                    spec["cost"],
                    "Reposición de stock · Compra a proveedor",
                )
            )

        if adjustment:
            events.append(
                (now - timedelta(days=1, hours=rng.randint(0, 4)), "ajuste", None, None, "Ajuste por conteo físico")
            )

        events.sort(key=lambda event: event[0])
        stock = 0.0
        for when, kind, amount, unit_cost, note in events:
            stamp = when.strftime("%Y-%m-%d %H:%M:%S")
            if kind == "entrada":
                db.register_movement(
                    product_id, "entrada", amount, unit_cost=unit_cost, note=note, created_at=stamp
                )
                stock += amount
            elif kind == "salida":
                db.register_movement(product_id, "salida", amount, note=note, created_at=stamp)
                stock -= amount
            else:
                new_stock = stock + adjustment
                db.register_movement(product_id, "ajuste", new_stock, note=note, created_at=stamp)
                stock = new_stock

        assert abs(stock - target) < 1e-6, f"Stock inconsistente para {spec['sku']}"

    with db.connect() as conn:
        movement_count = conn.execute("SELECT COUNT(*) FROM movements").fetchone()[0]

    print("Datos de ejemplo cargados correctamente:")
    print(f"  {len(CATEGORIES)} categorías")
    print(f"  {len(PRODUCTS)} productos")
    print(f"  {movement_count} movimientos")
    print("")
    print("Iniciá la aplicación con:  python3 app.py")
    return True


def main():
    parser = argparse.ArgumentParser(description="Cargar datos de ejemplo en el inventario")
    parser.add_argument("--db", default=db.DB_PATH, help="Ruta del archivo SQLite")
    parser.add_argument("--reset", action="store_true", help="Eliminar la base actual y crearla de nuevo")
    args = parser.parse_args()

    if args.reset:
        for suffix in ("", "-wal", "-shm"):
            path = args.db + suffix
            if os.path.exists(path):
                os.remove(path)
        print(f"Base eliminada: {args.db}")

    seed_demo(args.db, only_if_empty=True)


if __name__ == "__main__":
    main()
