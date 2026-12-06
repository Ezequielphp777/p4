"""Pruebas del sistema de inventario.

Ejecutar con:
    python3 -m unittest -v
"""

from __future__ import annotations

import os
import tempfile
import threading
import unittest
import urllib.error
import urllib.parse
import urllib.request
from datetime import date

import app
import db


class DatabaseTests(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        db.DB_PATH = os.path.join(self.tmp.name, "test.db")
        db.init_db()

    def tearDown(self):
        self.tmp.cleanup()

    def make_product(self, **overrides):
        data = {
            "sku": "TST-001",
            "name": "Producto de prueba",
            "description": "",
            "category_id": None,
            "unit": "unidad",
            "cost": 10.0,
            "price": 15.0,
            "min_stock": 2.0,
            "initial_stock": 5.0,
        }
        data.update(overrides)
        return db.create_product(**data)

    def test_categorias_y_productos(self):
        category_id = db.create_category("Prueba")
        self.assertEqual(len(db.list_categories()), 1)

        with self.assertRaises(ValueError):
            db.create_category("prueba")  # duplicada sin distinguir mayúsculas

        db.update_category(category_id, "Renombrada")
        self.assertEqual(db.list_categories()[0]["name"], "Renombrada")

        product_id = self.make_product(category_id=category_id)
        product = db.get_product(product_id)
        self.assertEqual(product["stock"], 5.0)
        self.assertEqual(product["category_name"], "Renombrada")

        with self.assertRaises(ValueError):
            self.make_product(name="Otro")

        db.delete_category(category_id)
        self.assertIsNone(db.get_product(product_id)["category_id"])

    def test_movimientos_y_stock(self):
        product_id = self.make_product(initial_stock=5)

        db.register_movement(product_id, "entrada", 3, unit_cost=9.5, note="Compra")
        self.assertEqual(db.get_product(product_id)["stock"], 8.0)

        db.register_movement(product_id, "salida", 2, note="Venta")
        self.assertEqual(db.get_product(product_id)["stock"], 6.0)

        db.register_movement(product_id, "ajuste", 10, note="Conteo físico")
        self.assertEqual(db.get_product(product_id)["stock"], 10.0)

        with self.assertRaises(ValueError):
            db.register_movement(product_id, "salida", 11)
        with self.assertRaises(ValueError):
            db.register_movement(product_id, "entrada", 0)
        with self.assertRaises(ValueError):
            db.register_movement(product_id, "ajuste", 10)

        movements = db.list_movements(product_id=product_id)
        self.assertEqual(movements["total"], 4)
        kinds = [m["kind"] for m in movements["items"]]
        self.assertEqual(kinds, ["ajuste", "salida", "entrada", "entrada"])

    def test_stock_bajo_y_estadisticas(self):
        self.make_product(sku="A", initial_stock=1, min_stock=5, cost=2, price=4)
        self.make_product(sku="B", initial_stock=20, min_stock=5, cost=3, price=6)

        low = db.low_stock_products()
        self.assertEqual([p["sku"] for p in low], ["A"])

        stats = db.dashboard_stats()
        self.assertEqual(stats["products"], 2)
        self.assertEqual(stats["units"], 21)
        self.assertEqual(stats["low_stock"], 1)
        self.assertAlmostEqual(stats["cost_value"], 1 * 2 + 20 * 3)
        self.assertAlmostEqual(stats["sale_value"], 1 * 4 + 20 * 6)

        report = db.report_data(date.today().isoformat(), date.today().isoformat())
        self.assertEqual(report["by_kind"]["entrada"]["count"], 2)
        self.assertEqual(report["by_kind"]["entrada"]["units"], 21)

    def test_desactivar_producto(self):
        product_id = self.make_product()
        db.set_product_active(product_id, False)
        with self.assertRaises(ValueError):
            db.register_movement(product_id, "entrada", 1)
        self.assertEqual(db.list_products(status="activos"), [])
        self.assertEqual(len(db.list_products(status="inactivos")), 1)
        self.assertEqual(len(db.list_products(status="todos")), 1)


class HttpTests(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.db_path = os.path.join(self.tmp.name, "web.db")
        app.App.log_message = lambda *args, **kwargs: None
        self.server = app.create_server("127.0.0.1", 0, self.db_path)
        self.thread = threading.Thread(target=self.server.serve_forever, daemon=True)
        self.thread.start()
        self.base = f"http://127.0.0.1:{self.server.server_address[1]}"

    def tearDown(self):
        self.server.shutdown()
        self.server.server_close()
        self.thread.join(timeout=5)
        self.tmp.cleanup()

    def get(self, path):
        with urllib.request.urlopen(self.base + path, timeout=5) as response:
            return response.status, response.read().decode("utf-8")

    def post(self, path, data):
        encoded = urllib.parse.urlencode(data).encode("utf-8")
        request = urllib.request.Request(
            self.base + path,
            data=encoded,
            headers={"Content-Type": "application/x-www-form-urlencoded"},
        )
        with urllib.request.urlopen(request, timeout=5) as response:
            return response.status, response.read().decode("utf-8"), response.geturl()

    def test_flujo_completo(self):
        status, body = self.get("/")
        self.assertEqual(status, 200)
        self.assertIn("Panel", body)

        status, body, final_url = self.post(
            "/productos/nuevo",
            {
                "sku": "WEB-001",
                "name": "Producto web",
                "description": "Creado desde una prueba",
                "category_id": "",
                "unit": "unidad",
                "cost": "10",
                "price": "18",
                "min_stock": "4",
                "initial_stock": "5",
            },
        )
        self.assertEqual(status, 200)
        self.assertIn("Producto creado correctamente", body)
        self.assertIn("Producto web", body)
        self.assertIn("/productos/1", final_url)

        self.assertEqual(db.get_product(1)["stock"], 5.0)

        status, body, _ = self.post(
            "/movimientos/nuevo",
            {
                "product_id": "1",
                "kind": "salida",
                "quantity": "2",
                "unit_cost": "",
                "note": "Venta de prueba",
            },
        )
        self.assertEqual(status, 200)
        self.assertIn("Movimiento registrado correctamente", body)
        self.assertEqual(db.get_product(1)["stock"], 3.0)

        status, body = self.get("/productos?bajo=1")
        self.assertIn("Producto web", body)

        status, body = self.get("/movimientos")
        self.assertIn("Venta de prueba", body)

        status, body = self.get("/export/productos.csv")
        self.assertIn("SKU;Nombre", body)
        self.assertIn("WEB-001", body)

    def test_errores(self):
        with self.assertRaises(urllib.error.HTTPError) as context:
            self.get("/no-existe")
        self.assertEqual(context.exception.code, 404)
        context.exception.close()

        with self.assertRaises(urllib.error.HTTPError) as context:
            self.post(
                "/productos/nuevo",
                {
                    "sku": "",
                    "name": "",
                    "unit": "unidad",
                    "cost": "",
                    "price": "",
                    "min_stock": "",
                    "initial_stock": "",
                },
            )
        self.assertEqual(context.exception.code, 400)
        body = context.exception.read().decode("utf-8")
        context.exception.close()
        self.assertIn("obligatorio", body)

        request = urllib.request.Request(
            self.base + "/categorias/nueva",
            data=urllib.parse.urlencode({"name": "Intruso"}).encode("utf-8"),
            headers={
                "Content-Type": "application/x-www-form-urlencoded",
                "Origin": "http://sitio-malicioso.example",
            },
        )
        with self.assertRaises(urllib.error.HTTPError) as context:
            urllib.request.urlopen(request, timeout=5)
        self.assertEqual(context.exception.code, 403)
        context.exception.close()


if __name__ == "__main__":
    unittest.main()
