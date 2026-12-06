#!/usr/bin/env python3
"""Servidor del sistema de inventario.

Solo usa la biblioteca estándar de Python. Ejecutar con:
    python3 app.py
"""

from __future__ import annotations

import argparse
import csv
import io
import os
import re
import sys
import traceback
from datetime import date, datetime, timedelta
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import parse_qs, urlencode, urlparse

import db
import views

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
STATIC_DIR = os.path.join(BASE_DIR, "static")

MIME_TYPES = {
    ".css": "text/css; charset=utf-8",
    ".js": "text/javascript; charset=utf-8",
    ".svg": "image/svg+xml",
    ".png": "image/png",
    ".ico": "image/x-icon",
    ".json": "application/json; charset=utf-8",
}

ROUTES = []


def route(method, pattern):
    def decorator(fn):
        ROUTES.append((method, re.compile("^" + pattern + "$"), fn))
        return fn

    return decorator


def parse_number(value, label, default=0.0):
    text = str(value if value is not None else "").strip().replace(",", ".")
    if not text:
        return default
    try:
        number = float(text)
    except ValueError:
        raise ValueError(f"«{label}» debe ser un número válido.") from None
    if number != number or number in (float("inf"), float("-inf")):
        raise ValueError(f"«{label}» debe ser un número válido.")
    return number


def valid_date(value):
    value = (value or "").strip()
    if not re.fullmatch(r"\d{4}-\d{2}-\d{2}", value):
        return ""
    try:
        datetime.strptime(value, "%Y-%m-%d")
    except ValueError:
        return ""
    return value


def csv_number(value, decimals=3):
    text = f"{float(value or 0):.{decimals}f}".rstrip("0").rstrip(".")
    return (text or "0").replace(".", ",")


def make_csv(headers, rows):
    buffer = io.StringIO()
    writer = csv.writer(buffer, delimiter=";", lineterminator="\r\n")
    writer.writerow(headers)
    writer.writerows(rows)
    return ("\ufeff" + buffer.getvalue()).encode("utf-8")


class App(BaseHTTPRequestHandler):
    server_version = "Inventario/1.0"
    protocol_version = "HTTP/1.1"

    # -- infraestructura ---------------------------------------------------
    def do_GET(self):
        self.dispatch("GET")

    def do_HEAD(self):
        self.dispatch("GET")

    def do_POST(self):
        self.dispatch("POST")

    def dispatch(self, method):
        self._sent = False
        self.params = ()
        self.form = {}
        parsed = urlparse(self.path)
        self.query = parse_qs(parsed.query)

        if method == "POST":
            origin = self.headers.get("Origin")
            if origin:
                host = self.headers.get("Host", "")
                if urlparse(origin).netloc != host:
                    self.error_page(
                        403,
                        "Solicitud bloqueada",
                        "El origen de la solicitud no coincide con este servidor.",
                    )
                    return
            try:
                self.form = self.read_form()
            except ValueError as exc:
                self.error_page(400, "Solicitud inválida", str(exc))
                return

        for allowed_method, regex, handler in ROUTES:
            match = regex.match(parsed.path)
            if match and allowed_method == method:
                self.params = match.groups()
                try:
                    handler(self)
                except BrokenPipeError:
                    pass
                except Exception:
                    traceback.print_exc()
                    if not self._sent:
                        self.error_page(
                            500,
                            "Error interno",
                            "Ocurrió un error inesperado. Revisá la consola del servidor.",
                        )
                    else:
                        self.close_connection = True
                return

        self.not_found()

    def read_form(self):
        try:
            length = int(self.headers.get("Content-Length", "0") or 0)
        except ValueError:
            raise ValueError("Longitud de contenido inválida.") from None
        if length > 1_000_000:
            raise ValueError("La solicitud es demasiado grande.")
        body = self.rfile.read(length).decode("utf-8", errors="replace")
        data = parse_qs(body, keep_blank_values=True)
        return {key: values[-1] for key, values in data.items()}

    def q(self, name, default=""):
        values = self.query.get(name)
        return values[0] if values else default

    def f(self, name, default=""):
        return self.form.get(name, default)

    @staticmethod
    def safe_next(value, default):
        if value and value.startswith("/") and not value.startswith("//"):
            return value
        return default

    # -- respuestas --------------------------------------------------------
    def send_html(self, text, status=200):
        data = text.encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "text/html; charset=utf-8")
        self.send_header("Content-Length", str(len(data)))
        self.send_header("Cache-Control", "no-store")
        self.send_header("X-Content-Type-Options", "nosniff")
        self.send_header("X-Frame-Options", "DENY")
        self.send_header("Referrer-Policy", "same-origin")
        self.send_header(
            "Content-Security-Policy",
            "default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; "
            "script-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'",
        )
        self.end_headers()
        if self.command != "HEAD":
            self.wfile.write(data)
        self._sent = True

    def send_bytes(self, data, content_type, cache="no-store"):
        self.send_response(200)
        self.send_header("Content-Type", content_type)
        self.send_header("Content-Length", str(len(data)))
        self.send_header("Cache-Control", cache)
        self.send_header("X-Content-Type-Options", "nosniff")
        self.end_headers()
        if self.command != "HEAD":
            self.wfile.write(data)
        self._sent = True

    def send_download(self, data, filename):
        self.send_response(200)
        self.send_header("Content-Type", "text/csv; charset=utf-8")
        self.send_header("Content-Disposition", f'attachment; filename="{filename}"')
        self.send_header("Content-Length", str(len(data)))
        self.send_header("Cache-Control", "no-store")
        self.end_headers()
        if self.command != "HEAD":
            self.wfile.write(data)
        self._sent = True

    def redirect(self, path, ok=None, error=None):
        params = {}
        if ok:
            params["ok"] = ok
        if error:
            params["error"] = error
        if params:
            path += ("&" if "?" in path else "?") + urlencode(params)
        self.send_response(303)
        self.send_header("Location", path)
        self.send_header("Content-Length", "0")
        self.end_headers()
        self._sent = True

    def not_found(self):
        self.error_page(404, "Página no encontrada", "La dirección que buscás no existe o el recurso fue eliminado.")

    def error_page(self, status, title, message):
        if self._sent:
            self.close_connection = True
            return
        self.send_html(views.page_error(status, title, message), status=status)

    def log_message(self, fmt, *args):
        if os.environ.get("INVENTARIO_QUIET") == "1":
            return
        sys.stderr.write("%s - %s\n" % (self.address_string(), fmt % args))


# ---------------------------------------------------------------------------
# Panel
# ---------------------------------------------------------------------------

@route("GET", r"/")
def dashboard(self):
    self.send_html(
        views.dashboard_page(
            db.dashboard_stats(),
            db.low_stock_products(limit=4),
            db.recent_movements(8),
            db.stock_by_category(),
            ok=self.q("ok"),
            error=self.q("error"),
        )
    )


# ---------------------------------------------------------------------------
# Productos
# ---------------------------------------------------------------------------

def product_filters(self):
    category = self.q("categoria").strip()
    status = self.q("estado", "activos")
    if status not in ("activos", "inactivos", "todos"):
        status = "activos"
    return {
        "q": self.q("q").strip(),
        "category": category,
        "category_id": int(category) if category.isdigit() else None,
        "status": status,
        "low": self.q("bajo") == "1",
    }


@route("GET", r"/productos")
def products_list(self):
    filters = product_filters(self)
    products = db.list_products(
        q=filters["q"],
        category_id=filters["category_id"],
        low_only=filters["low"],
        status=filters["status"],
    )
    self.send_html(
        views.products_page(
            products,
            db.list_categories(),
            filters,
            ok=self.q("ok"),
            error=self.q("error"),
        )
    )


@route("GET", r"/productos/nuevo")
def product_new(self):
    self.send_html(views.product_form_page(None, db.list_categories()))


def raw_product_form(self):
    category = self.f("category_id").strip()
    return {
        "sku": self.f("sku").strip(),
        "name": self.f("name").strip(),
        "description": self.f("description").strip(),
        "category_id": category,
        "unit": self.f("unit").strip() or "unidad",
        "cost": self.f("cost").strip(),
        "price": self.f("price").strip(),
        "min_stock": self.f("min_stock").strip(),
        "initial_stock": self.f("initial_stock").strip(),
    }


def parsed_product_form(self):
    raw = raw_product_form(self)
    return {
        "sku": raw["sku"],
        "name": raw["name"],
        "description": raw["description"],
        "category_id": int(raw["category_id"]) if raw["category_id"].isdigit() else None,
        "unit": raw["unit"],
        "cost": parse_number(raw["cost"], "Costo"),
        "price": parse_number(raw["price"], "Precio"),
        "min_stock": parse_number(raw["min_stock"], "Stock mínimo"),
        "initial_stock": parse_number(raw["initial_stock"], "Stock inicial"),
    }


@route("POST", r"/productos/nuevo")
def product_create(self):
    raw = raw_product_form(self)
    try:
        payload = parsed_product_form(self)
        product_id = db.create_product(**payload)
    except ValueError as exc:
        self.send_html(
            views.product_form_page(raw, db.list_categories(), is_new=True, error=str(exc)),
            status=400,
        )
        return
    self.redirect(f"/productos/{product_id}", ok="Producto creado correctamente.")


@route("GET", r"/productos/(\d+)")
def product_detail(self):
    product = db.get_product(int(self.params[0]))
    if not product:
        return self.not_found()
    movements = db.list_movements(product_id=product["id"], per_page=50)["items"]
    self.send_html(
        views.product_detail_page(
            product, movements, ok=self.q("ok"), error=self.q("error")
        )
    )


@route("GET", r"/productos/(\d+)/editar")
def product_edit(self):
    product = db.get_product(int(self.params[0]))
    if not product:
        return self.not_found()
    self.send_html(
        views.product_form_page(product, db.list_categories(), is_new=False)
    )


@route("POST", r"/productos/(\d+)/editar")
def product_update(self):
    product_id = int(self.params[0])
    existing = db.get_product(product_id)
    if not existing:
        return self.not_found()
    raw = raw_product_form(self)
    try:
        payload = parsed_product_form(self)
        payload.pop("initial_stock", None)
        db.update_product(product_id, **payload)
    except ValueError as exc:
        raw["id"] = product_id
        raw["stock"] = existing["stock"]
        raw["active"] = existing["active"]
        self.send_html(
            views.product_form_page(raw, db.list_categories(), is_new=False, error=str(exc)),
            status=400,
        )
        return
    self.redirect(f"/productos/{product_id}", ok="Cambios guardados correctamente.")


@route("POST", r"/productos/(\d+)/estado")
def product_state(self):
    product_id = int(self.params[0])
    active = self.f("activo") == "1"
    if not db.set_product_active(product_id, active):
        return self.not_found()
    target = self.safe_next(self.f("next"), "/productos")
    self.redirect(target, ok="Producto reactivado." if active else "Producto desactivado.")


# ---------------------------------------------------------------------------
# Movimientos
# ---------------------------------------------------------------------------

@route("GET", r"/movimientos")
def movements_list(self):
    query = self.q("q").strip()
    product = self.q("producto").strip()
    kind = self.q("tipo").strip()
    if kind not in ("entrada", "salida", "ajuste"):
        kind = ""
    date_from = valid_date(self.q("desde"))
    date_to = valid_date(self.q("hasta"))
    page = int(self.q("page", "1")) if self.q("page", "1").isdigit() else 1

    result = db.list_movements(
        q=query,
        product_id=int(product) if product.isdigit() else None,
        kind=kind,
        date_from=date_from,
        date_to=date_to,
        page=page,
        per_page=20,
    )
    filters = {
        "q": query,
        "product_id": product,
        "kind": kind,
        "date_from": date_from,
        "date_to": date_to,
    }
    self.send_html(
        views.movements_page(
            result,
            db.list_products(status="todos"),
            filters,
            ok=self.q("ok"),
            error=self.q("error"),
        )
    )


@route("GET", r"/movimientos/nuevo")
def movement_new(self):
    selected = self.q("producto").strip()
    kind = self.q("tipo").strip()
    if kind not in ("entrada", "salida", "ajuste"):
        kind = "entrada"
    self.send_html(
        views.movement_form_page(
            db.list_products(status="activos"),
            selected_id=selected,
            kind=kind,
            ok=self.q("ok"),
            error=self.q("error"),
        )
    )


@route("POST", r"/movimientos/nuevo")
def movement_create(self):
    raw = {
        "product_id": self.f("product_id").strip(),
        "kind": self.f("kind").strip() or "entrada",
        "quantity": self.f("quantity").strip(),
        "unit_cost": self.f("unit_cost").strip(),
        "note": self.f("note").strip(),
    }
    try:
        if not raw["product_id"].isdigit():
            raise ValueError("Seleccioná un producto.")
        if raw["kind"] not in ("entrada", "salida", "ajuste"):
            raise ValueError("El tipo de movimiento no es válido.")
        unit_cost = (
            parse_number(raw["unit_cost"], "Costo unitario")
            if raw["unit_cost"] and raw["kind"] == "entrada"
            else None
        )
        db.register_movement(
            int(raw["product_id"]),
            raw["kind"],
            parse_number(raw["quantity"], "Cantidad"),
            unit_cost=unit_cost,
            note=raw["note"],
        )
    except ValueError as exc:
        self.send_html(
            views.movement_form_page(
                db.list_products(status="activos"),
                selected_id=raw["product_id"],
                kind=raw["kind"],
                form=raw,
                error=str(exc),
            ),
            status=400,
        )
        return
    self.redirect("/movimientos", ok="Movimiento registrado correctamente.")


# ---------------------------------------------------------------------------
# Categorías
# ---------------------------------------------------------------------------

@route("GET", r"/categorias")
def categories_list(self):
    self.send_html(
        views.categories_page(
            db.list_categories(), ok=self.q("ok"), error=self.q("error")
        )
    )


@route("POST", r"/categorias/nueva")
def category_create(self):
    try:
        db.create_category(self.f("name"))
    except ValueError as exc:
        self.redirect("/categorias", error=str(exc))
        return
    self.redirect("/categorias", ok="Categoría creada correctamente.")


@route("POST", r"/categorias/(\d+)/editar")
def category_update(self):
    try:
        db.update_category(int(self.params[0]), self.f("name"))
    except ValueError as exc:
        self.redirect("/categorias", error=str(exc))
        return
    self.redirect("/categorias", ok="Categoría actualizada.")


@route("POST", r"/categorias/(\d+)/eliminar")
def category_delete(self):
    if db.delete_category(int(self.params[0])):
        self.redirect("/categorias", ok="Categoría eliminada.")
    else:
        self.redirect("/categorias", error="La categoría no existe.")


# ---------------------------------------------------------------------------
# Reportes
# ---------------------------------------------------------------------------

@route("GET", r"/reportes")
def reports(self):
    today = date.today()
    first_day = today.replace(day=1)
    date_from = valid_date(self.q("desde")) or first_day.isoformat()
    date_to = valid_date(self.q("hasta")) or today.isoformat()
    if date_from > date_to:
        date_from, date_to = date_to, date_from

    previous_end = first_day - timedelta(days=1)
    quick_ranges = [
        ("Este mes", first_day.isoformat(), today.isoformat()),
        ("Mes anterior", previous_end.replace(day=1).isoformat(), previous_end.isoformat()),
        ("Este año", date(today.year, 1, 1).isoformat(), today.isoformat()),
    ]
    self.send_html(
        views.reports_page(
            db.report_data(date_from, date_to),
            {"date_from": date_from, "date_to": date_to},
            quick_ranges,
            ok=self.q("ok"),
            error=self.q("error"),
        )
    )


# ---------------------------------------------------------------------------
# Exportaciones CSV
# ---------------------------------------------------------------------------

@route("GET", r"/export/productos\.csv")
def export_products(self):
    category = self.q("categoria").strip()
    status = self.q("estado", "todos")
    if status not in ("activos", "inactivos", "todos"):
        status = "todos"
    products = db.export_products(
        q=self.q("q").strip(),
        category_id=int(category) if category.isdigit() else None,
        low_only=self.q("bajo") == "1",
        status=status,
    )
    rows = []
    for p in products:
        rows.append(
            [
                p["sku"],
                p["name"],
                p["category_name"] or "Sin categoría",
                p["unit"],
                csv_number(p["stock"]),
                csv_number(p["min_stock"]),
                csv_number(p["cost"], 2),
                csv_number(p["price"], 2),
                csv_number(float(p["stock"]) * float(p["cost"]), 2),
                "Activo" if p["active"] else "Inactivo",
                views.fecha(p["updated_at"]),
            ]
        )
    headers = [
        "SKU", "Nombre", "Categoría", "Unidad", "Stock", "Stock mínimo",
        "Costo", "Precio", "Valor a costo", "Estado", "Actualizado",
    ]
    self.send_download(make_csv(headers, rows), f"productos_{date.today().isoformat()}.csv")


@route("GET", r"/export/movimientos\.csv")
def export_movements(self):
    kind = self.q("tipo").strip()
    if kind not in ("entrada", "salida", "ajuste"):
        kind = ""
    movements = db.export_movements(
        q=self.q("q").strip(),
        kind=kind,
        date_from=valid_date(self.q("desde")),
        date_to=valid_date(self.q("hasta")),
    )
    rows = []
    for m in movements:
        rows.append(
            [
                views.fecha(m["created_at"]),
                m["product_name"],
                m["product_sku"],
                m["kind"].capitalize(),
                csv_number(m["quantity"]),
                csv_number(m["stock_after"]),
                csv_number(m["unit_cost"], 2) if m["unit_cost"] is not None else "",
                m["note"],
            ]
        )
    headers = [
        "Fecha", "Producto", "SKU", "Tipo", "Cantidad", "Stock resultante",
        "Costo unitario", "Nota",
    ]
    self.send_download(make_csv(headers, rows), f"movimientos_{date.today().isoformat()}.csv")


# ---------------------------------------------------------------------------
# Archivos estáticos
# ---------------------------------------------------------------------------

@route("GET", r"/static/([A-Za-z0-9_.\-]+)")
def static_file(self):
    name = self.params[0]
    if name.startswith("."):
        return self.not_found()
    path = os.path.join(STATIC_DIR, name)
    if not os.path.isfile(path):
        return self.not_found()
    extension = os.path.splitext(name)[1].lower()
    content_type = MIME_TYPES.get(extension, "application/octet-stream")
    with open(path, "rb") as handle:
        data = handle.read()
    self.send_bytes(data, content_type, cache="no-cache")


# ---------------------------------------------------------------------------
# Arranque
# ---------------------------------------------------------------------------

def create_server(host="127.0.0.1", port=8000, db_path=None):
    if db_path:
        db.DB_PATH = db_path
    db.init_db()
    server = ThreadingHTTPServer((host, port), App)
    server.daemon_threads = True
    return server


def main(argv=None):
    parser = argparse.ArgumentParser(description="Sistema básico de control de inventario")
    parser.add_argument("--host", default=os.environ.get("HOST", "127.0.0.1"), help="Interfaz de escucha (por defecto 127.0.0.1)")
    parser.add_argument("--port", type=int, default=int(os.environ.get("PORT", "8000")), help="Puerto (por defecto 8000)")
    parser.add_argument("--db", default=os.environ.get("INVENTARIO_DB", db.DB_PATH), help="Ruta del archivo SQLite")
    parser.add_argument("--demo", action="store_true", help="Cargar datos de ejemplo si la base está vacía")
    args = parser.parse_args(argv)

    if args.demo:
        import seed
        seed.seed_demo(args.db, only_if_empty=True)

    server = create_server(args.host, args.port, args.db)
    display_host = "localhost" if args.host in ("0.0.0.0", "::") else args.host
    print("")
    print("  Sistema de inventario iniciado")
    print(f"  URL:            http://{display_host}:{args.port}")
    print(f"  Base de datos:  {db.DB_PATH}")
    print("  Detener:        Ctrl+C")
    print("")
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        print("\nServidor detenido.")
    finally:
        server.server_close()


if __name__ == "__main__":
    main()
