"""Capa de datos del sistema de inventario.

Usa SQLite de la biblioteca estándar. No requiere dependencias externas.
"""

from __future__ import annotations

import math
import os
import sqlite3
from contextlib import contextmanager

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
DB_PATH = os.environ.get("INVENTARIO_DB", os.path.join(BASE_DIR, "inventario.db"))

SCHEMA = """
CREATE TABLE IF NOT EXISTS categories (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT NOT NULL UNIQUE COLLATE NOCASE,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE IF NOT EXISTS products (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    sku         TEXT NOT NULL UNIQUE COLLATE NOCASE,
    name        TEXT NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    category_id INTEGER REFERENCES categories(id) ON DELETE SET NULL,
    unit        TEXT NOT NULL DEFAULT 'unidad',
    cost        REAL NOT NULL DEFAULT 0 CHECK (cost >= 0),
    price       REAL NOT NULL DEFAULT 0 CHECK (price >= 0),
    stock       REAL NOT NULL DEFAULT 0 CHECK (stock >= 0),
    min_stock   REAL NOT NULL DEFAULT 0 CHECK (min_stock >= 0),
    active      INTEGER NOT NULL DEFAULT 1,
    created_at  TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    updated_at  TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE IF NOT EXISTS movements (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id  INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    kind        TEXT NOT NULL CHECK (kind IN ('entrada', 'salida', 'ajuste')),
    quantity    REAL NOT NULL,
    stock_after REAL NOT NULL,
    unit_cost   REAL,
    note        TEXT NOT NULL DEFAULT '',
    created_at  TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE INDEX IF NOT EXISTS idx_movements_product ON movements(product_id);
CREATE INDEX IF NOT EXISTS idx_movements_date ON movements(created_at);
CREATE INDEX IF NOT EXISTS idx_products_category ON products(category_id);
"""


@contextmanager
def connect():
    """Abre una conexión con commit/rollback automático y cierre garantizado."""
    conn = sqlite3.connect(DB_PATH, timeout=10)
    conn.row_factory = sqlite3.Row
    conn.execute("PRAGMA foreign_keys = ON")
    conn.execute("PRAGMA busy_timeout = 5000")
    try:
        yield conn
        conn.commit()
    except Exception:
        conn.rollback()
        raise
    finally:
        conn.close()


def init_db():
    if DB_PATH != ":memory:":
        os.makedirs(os.path.dirname(os.path.abspath(DB_PATH)), exist_ok=True)
    with connect() as conn:
        conn.execute("PRAGMA journal_mode = WAL")
        conn.executescript(SCHEMA)


def _text(value, label, max_len=200, required=True):
    value = (value or "").strip()
    if required and not value:
        raise ValueError(f"{label} es obligatorio.")
    if len(value) > max_len:
        raise ValueError(f"{label} no puede superar los {max_len} caracteres.")
    return value


def _number(value, label, minimum=0.0):
    try:
        number = float(value)
    except (TypeError, ValueError):
        raise ValueError(f"«{label}» debe ser un número válido.") from None
    if math.isnan(number) or math.isinf(number):
        raise ValueError(f"«{label}» debe ser un número válido.")
    if number < minimum:
        raise ValueError(f"«{label}» no puede ser negativo.")
    return number


# ---------------------------------------------------------------------------
# Categorías
# ---------------------------------------------------------------------------

def list_categories():
    with connect() as conn:
        rows = conn.execute(
            """
            SELECT c.id, c.name, c.created_at,
                   COUNT(p.id) AS product_count
            FROM categories c
            LEFT JOIN products p ON p.category_id = c.id AND p.active = 1
            GROUP BY c.id
            ORDER BY c.name COLLATE NOCASE
            """
        ).fetchall()
    return [dict(row) for row in rows]


def create_category(name):
    name = _text(name, "El nombre de la categoría", max_len=60)
    with connect() as conn:
        try:
            cur = conn.execute("INSERT INTO categories (name) VALUES (?)", (name,))
        except sqlite3.IntegrityError:
            raise ValueError(f"Ya existe una categoría llamada «{name}».") from None
        return cur.lastrowid


def update_category(category_id, name):
    name = _text(name, "El nombre de la categoría", max_len=60)
    with connect() as conn:
        try:
            cur = conn.execute("UPDATE categories SET name = ? WHERE id = ?", (name, category_id))
        except sqlite3.IntegrityError:
            raise ValueError(f"Ya existe una categoría llamada «{name}».") from None
        if cur.rowcount == 0:
            raise ValueError("La categoría no existe.")
        return True


def delete_category(category_id):
    with connect() as conn:
        cur = conn.execute("DELETE FROM categories WHERE id = ?", (category_id,))
        return cur.rowcount > 0


# ---------------------------------------------------------------------------
# Productos
# ---------------------------------------------------------------------------

def _product_select(where="1=1", order="p.name COLLATE NOCASE"):
    return f"""
        SELECT p.*, c.name AS category_name,
               (p.stock <= p.min_stock) AS low
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE {where}
        ORDER BY {order}
    """


def list_products(q="", category_id=None, low_only=False, status="activos"):
    clauses, params = [], []
    if status == "activos":
        clauses.append("p.active = 1")
    elif status == "inactivos":
        clauses.append("p.active = 0")

    q = (q or "").strip()
    if q:
        clauses.append("(p.name LIKE ? OR p.sku LIKE ?)")
        params.extend([f"%{q}%", f"%{q}%"])
    if category_id is not None:
        clauses.append("p.category_id = ?")
        params.append(category_id)
    if low_only:
        clauses.append("p.stock <= p.min_stock")

    where = " AND ".join(clauses) if clauses else "1=1"
    with connect() as conn:
        rows = conn.execute(_product_select(where), params).fetchall()
    return [dict(row) for row in rows]


def get_product(product_id):
    with connect() as conn:
        row = conn.execute(_product_select("p.id = ?"), (product_id,)).fetchone()
    return dict(row) if row else None


def count_products():
    with connect() as conn:
        return conn.execute("SELECT COUNT(*) FROM products").fetchone()[0]


def _validate_category(conn, category_id):
    if category_id is None:
        return None
    row = conn.execute("SELECT 1 FROM categories WHERE id = ?", (category_id,)).fetchone()
    return category_id if row else None


def create_product(
    *,
    sku,
    name,
    description="",
    category_id=None,
    unit="unidad",
    cost=0.0,
    price=0.0,
    min_stock=0.0,
    initial_stock=0.0,
):
    sku = _text(sku, "El código (SKU)", max_len=40)
    name = _text(name, "El nombre", max_len=120)
    description = _text(description, "La descripción", max_len=500, required=False)
    unit = _text(unit, "La unidad", max_len=20) or "unidad"
    cost = round(_number(cost, "El costo"), 2)
    price = round(_number(price, "El precio"), 2)
    min_stock = round(_number(min_stock, "El stock mínimo"), 3)
    initial_stock = round(_number(initial_stock, "El stock inicial"), 3)

    with connect() as conn:
        category_id = _validate_category(conn, category_id)
        try:
            cur = conn.execute(
                """
                INSERT INTO products
                    (sku, name, description, category_id, unit, cost, price, stock, min_stock, active)
                VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, 1)
                """,
                (sku, name, description, category_id, unit, cost, price, min_stock),
            )
        except sqlite3.IntegrityError:
            raise ValueError(f"Ya existe un producto con el código «{sku}».") from None

        product_id = cur.lastrowid
        if initial_stock > 0:
            conn.execute("UPDATE products SET stock = ? WHERE id = ?", (initial_stock, product_id))
            conn.execute(
                """
                INSERT INTO movements
                    (product_id, kind, quantity, stock_after, unit_cost, note)
                VALUES (?, 'entrada', ?, ?, ?, 'Stock inicial')
                """,
                (product_id, initial_stock, initial_stock, cost),
            )
        return product_id


def update_product(
    product_id,
    *,
    sku,
    name,
    description="",
    category_id=None,
    unit="unidad",
    cost=0.0,
    price=0.0,
    min_stock=0.0,
):
    sku = _text(sku, "El código (SKU)", max_len=40)
    name = _text(name, "El nombre", max_len=120)
    description = _text(description, "La descripción", max_len=500, required=False)
    unit = _text(unit, "La unidad", max_len=20) or "unidad"
    cost = round(_number(cost, "El costo"), 2)
    price = round(_number(price, "El precio"), 2)
    min_stock = round(_number(min_stock, "El stock mínimo"), 3)

    with connect() as conn:
        exists = conn.execute("SELECT 1 FROM products WHERE id = ?", (product_id,)).fetchone()
        if not exists:
            raise ValueError("El producto no existe.")
        category_id = _validate_category(conn, category_id)
        try:
            conn.execute(
                """
                UPDATE products
                   SET sku = ?, name = ?, description = ?, category_id = ?,
                       unit = ?, cost = ?, price = ?, min_stock = ?,
                       updated_at = datetime('now', 'localtime')
                 WHERE id = ?
                """,
                (sku, name, description, category_id, unit, cost, price, min_stock, product_id),
            )
        except sqlite3.IntegrityError:
            raise ValueError(f"Ya existe un producto con el código «{sku}».") from None
        return True


def set_product_active(product_id, active):
    with connect() as conn:
        cur = conn.execute(
            "UPDATE products SET active = ?, updated_at = datetime('now', 'localtime') WHERE id = ?",
            (1 if active else 0, product_id),
        )
        return cur.rowcount > 0


# ---------------------------------------------------------------------------
# Movimientos de stock
# ---------------------------------------------------------------------------

def register_movement(product_id, kind, quantity, unit_cost=None, note="", created_at=None):
    """Registra una entrada, salida o ajuste y actualiza el stock del producto.

    - entrada: suma la cantidad indicada.
    - salida: resta la cantidad indicada (no permite stock negativo).
    - ajuste: fija el stock al valor indicado; se guarda la diferencia.
    """
    kind = (kind or "").strip().lower()
    if kind not in ("entrada", "salida", "ajuste"):
        raise ValueError("El tipo de movimiento no es válido.")
    quantity = _number(quantity, "La cantidad")
    note = (note or "").strip()[:300]
    unit_cost = None if unit_cost in (None, "") else round(_number(unit_cost, "El costo unitario"), 2)

    if kind in ("entrada", "salida") and quantity <= 0:
        raise ValueError("La cantidad debe ser mayor que cero.")

    with connect() as conn:
        row = conn.execute("SELECT * FROM products WHERE id = ?", (product_id,)).fetchone()
        if not row:
            raise ValueError("El producto no existe.")
        if not row["active"]:
            raise ValueError("El producto está inactivo. Reactivalo antes de registrar movimientos.")
        current = float(row["stock"])

        if kind == "entrada":
            delta = quantity
            new_stock = current + quantity
        elif kind == "salida":
            if quantity > current + 1e-9:
                raise ValueError(
                    f"Stock insuficiente: solo hay {current:g} {row['unit']} de «{row['name']}»."
                )
            delta = -quantity
            new_stock = current - quantity
        else:
            new_stock = quantity
            delta = new_stock - current
            if abs(delta) < 1e-9:
                raise ValueError("El ajuste no modifica el stock actual.")

        new_stock = round(new_stock, 3)
        delta = round(delta, 3)

        conn.execute(
            "UPDATE products SET stock = ?, updated_at = datetime('now', 'localtime') WHERE id = ?",
            (new_stock, product_id),
        )
        cur = conn.execute(
            """
            INSERT INTO movements
                (product_id, kind, quantity, stock_after, unit_cost, note, created_at)
            VALUES (?, ?, ?, ?, ?, ?, COALESCE(?, datetime('now', 'localtime')))
            """,
            (product_id, kind, delta, new_stock, unit_cost, note, created_at),
        )
        return cur.lastrowid


def list_movements(
    q="",
    product_id=None,
    kind=None,
    date_from=None,
    date_to=None,
    page=1,
    per_page=25,
):
    clauses, params = [], []
    q = (q or "").strip()
    if q:
        clauses.append("(p.name LIKE ? OR p.sku LIKE ?)")
        params.extend([f"%{q}%", f"%{q}%"])
    if product_id is not None:
        clauses.append("m.product_id = ?")
        params.append(product_id)
    if kind in ("entrada", "salida", "ajuste"):
        clauses.append("m.kind = ?")
        params.append(kind)
    if date_from:
        clauses.append("date(m.created_at) >= date(?)")
        params.append(date_from)
    if date_to:
        clauses.append("date(m.created_at) <= date(?)")
        params.append(date_to)

    where = " AND ".join(clauses) if clauses else "1=1"
    per_page = max(1, min(int(per_page), 100000))
    page = max(1, int(page))

    with connect() as conn:
        total = conn.execute(
            f"""
            SELECT COUNT(*)
            FROM movements m
            JOIN products p ON p.id = m.product_id
            WHERE {where}
            """,
            params,
        ).fetchone()[0]
        pages = max(1, math.ceil(total / per_page))
        page = min(page, pages)
        rows = conn.execute(
            f"""
            SELECT m.*, p.name AS product_name, p.sku AS product_sku, p.unit AS unit
            FROM movements m
            JOIN products p ON p.id = m.product_id
            WHERE {where}
            ORDER BY m.created_at DESC, m.id DESC
            LIMIT ? OFFSET ?
            """,
            params + [per_page, (page - 1) * per_page],
        ).fetchall()

    return {
        "items": [dict(row) for row in rows],
        "total": total,
        "page": page,
        "pages": pages,
        "per_page": per_page,
    }


def recent_movements(limit=8):
    with connect() as conn:
        rows = conn.execute(
            """
            SELECT m.*, p.name AS product_name, p.sku AS product_sku, p.unit AS unit
            FROM movements m
            JOIN products p ON p.id = m.product_id
            ORDER BY m.created_at DESC, m.id DESC
            LIMIT ?
            """,
            (limit,),
        ).fetchall()
    return [dict(row) for row in rows]


# ---------------------------------------------------------------------------
# Estadísticas y reportes
# ---------------------------------------------------------------------------

def dashboard_stats():
    with connect() as conn:
        row = conn.execute(
            """
            SELECT COUNT(*) AS products,
                   COALESCE(SUM(stock), 0) AS units,
                   COALESCE(SUM(stock * cost), 0) AS cost_value,
                   COALESCE(SUM(stock * price), 0) AS sale_value,
                   COALESCE(SUM(CASE WHEN stock <= min_stock THEN 1 ELSE 0 END), 0) AS low_stock
            FROM products
            WHERE active = 1
            """
        ).fetchone()
        today = conn.execute(
            """
            SELECT COUNT(*) AS count,
                   COALESCE(SUM(CASE WHEN kind = 'entrada' THEN quantity ELSE 0 END), 0) AS entries,
                   COALESCE(SUM(CASE WHEN kind = 'salida' THEN -quantity ELSE 0 END), 0) AS exits
            FROM movements
            WHERE date(created_at) = date('now', 'localtime')
            """
        ).fetchone()
    result = dict(row)
    result.update(dict(today))
    return result


def low_stock_products(limit=None):
    sql = _product_select("p.active = 1 AND p.stock <= p.min_stock", "(p.stock - p.min_stock) ASC, p.name COLLATE NOCASE")
    params = []
    if limit:
        sql += " LIMIT ?"
        params.append(int(limit))
    with connect() as conn:
        rows = conn.execute(sql, params).fetchall()
    return [dict(row) for row in rows]


def stock_by_category():
    with connect() as conn:
        rows = conn.execute(
            """
            SELECT COALESCE(c.name, 'Sin categoría') AS name,
                   COUNT(*) AS products,
                   COALESCE(SUM(p.stock), 0) AS units,
                   COALESCE(SUM(p.stock * p.cost), 0) AS value
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE p.active = 1
            GROUP BY c.id
            ORDER BY value DESC, name COLLATE NOCASE
            """
        ).fetchall()
    return [dict(row) for row in rows]


def report_data(date_from, date_to):
    with connect() as conn:
        by_kind_rows = conn.execute(
            """
            SELECT kind,
                   COUNT(*) AS count,
                   COALESCE(SUM(ABS(quantity)), 0) AS units,
                   COALESCE(SUM(CASE WHEN kind = 'entrada'
                                     THEN quantity * COALESCE(unit_cost, 0)
                                     ELSE 0 END), 0) AS value
            FROM movements
            WHERE date(created_at) BETWEEN date(?) AND date(?)
            GROUP BY kind
            """,
            (date_from, date_to),
        ).fetchall()
        top = conn.execute(
            """
            SELECT p.id, p.name, p.sku, p.unit,
                   COUNT(*) AS moves,
                   COALESCE(SUM(ABS(m.quantity)), 0) AS units
            FROM movements m
            JOIN products p ON p.id = m.product_id
            WHERE date(m.created_at) BETWEEN date(?) AND date(?)
            GROUP BY p.id
            ORDER BY moves DESC, units DESC
            LIMIT 5
            """,
            (date_from, date_to),
        ).fetchall()
        categories = conn.execute(
            """
            SELECT COALESCE(c.name, 'Sin categoría') AS name,
                   COUNT(*) AS products,
                   COALESCE(SUM(p.stock), 0) AS units,
                   COALESCE(SUM(p.stock * p.cost), 0) AS cost_value,
                   COALESCE(SUM(p.stock * p.price), 0) AS sale_value
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE p.active = 1
            GROUP BY c.id
            ORDER BY cost_value DESC, name COLLATE NOCASE
            """
        ).fetchall()

    return {
        "by_kind": {row["kind"]: dict(row) for row in by_kind_rows},
        "top": [dict(row) for row in top],
        "categories": [dict(row) for row in categories],
    }


def export_products(q="", category_id=None, low_only=False, status="todos"):
    return list_products(q=q, category_id=category_id, low_only=low_only, status=status)


def export_movements(q="", kind=None, date_from=None, date_to=None):
    return list_movements(
        q=q,
        kind=kind,
        date_from=date_from,
        date_to=date_to,
        page=1,
        per_page=100000,
    )["items"]
