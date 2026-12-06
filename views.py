"""Vistas HTML del sistema de inventario (sin plantillas externas)."""

from __future__ import annotations

import html
from datetime import datetime
from urllib.parse import urlencode

# ---------------------------------------------------------------------------
# Utilidades de formato
# ---------------------------------------------------------------------------

def esc(value):
    return html.escape(str(value if value is not None else ""))


def money(value):
    try:
        number = float(value or 0)
    except (TypeError, ValueError):
        number = 0.0
    text = f"{abs(number):,.2f}".replace(",", "X").replace(".", ",").replace("X", ".")
    return ("-$ " if number < 0 else "$ ") + text


def qty(value):
    try:
        number = float(value or 0)
    except (TypeError, ValueError):
        number = 0.0
    text = f"{number:,.3f}".rstrip("0").rstrip(".")
    if text in ("", "-0"):
        text = "0"
    return text.replace(",", "X").replace(".", ",").replace("X", ".")


def signed_qty(value):
    number = float(value or 0)
    sign = "+" if number > 0 else ("-" if number < 0 else "")
    return sign + qty(abs(number))


def fecha(value, with_time=True):
    if not value:
        return "—"
    raw = str(value)[:19]
    moment = None
    for fmt in ("%Y-%m-%d %H:%M:%S", "%Y-%m-%d"):
        try:
            moment = datetime.strptime(raw, fmt)
            break
        except ValueError:
            continue
    if moment is None:
        return str(value)
    return moment.strftime("%d/%m/%Y %H:%M" if with_time else "%d/%m/%Y")


def link(path, **params):
    clean = {k: v for k, v in params.items() if v not in (None, "", False)}
    return path + ("?" + urlencode(clean) if clean else "")


# ---------------------------------------------------------------------------
# Iconos (SVG en línea, estilo trazo)
# ---------------------------------------------------------------------------

_ICONS = {
    "dashboard": '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
    "package": '<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
    "swap": '<path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/>',
    "tags": '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
    "chart": '<line x1="12" x2="12" y1="20" y2="10"/><line x1="18" x2="18" y1="20" y2="4"/><line x1="6" x2="6" y1="20" y2="16"/>',
    "plus": '<path d="M5 12h14"/><path d="M12 5v14"/>',
    "search": '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
    "pencil": '<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/>',
    "trash": '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
    "download": '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
    "alert": '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/>',
    "check": '<path d="M21.801 10A10 10 0 1 1 17 3.335"/><path d="m9 11 3 3L22 4"/>',
    "arrow-down": '<circle cx="12" cy="12" r="10"/><path d="M12 8v8"/><path d="m8 12 4 4 4-4"/>',
    "arrow-up": '<circle cx="12" cy="12" r="10"/><path d="M12 16V8"/><path d="m8 12 4-4 4 4"/>',
    "sliders": '<line x1="4" x2="4" y1="21" y2="14"/><line x1="4" x2="4" y1="10" y2="3"/><line x1="12" x2="12" y1="21" y2="12"/><line x1="12" x2="12" y1="8" y2="3"/><line x1="20" x2="20" y1="21" y2="16"/><line x1="20" x2="20" y1="12" y2="3"/><line x1="2" x2="6" y1="14" y2="14"/><line x1="10" x2="14" y1="8" y2="8"/><line x1="18" x2="22" y1="16" y2="16"/>',
    "left": '<path d="m15 18-6-6 6-6"/>',
    "right": '<path d="m9 18 6-6-6-6"/>',
    "x": '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
    "restore": '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
    "filter": '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
    "printer": '<path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3h12v6"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
    "wallet": '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
}


def icon(name, size=18, cls=""):
    body = _ICONS.get(name, "")
    extra = f' class="{cls}"' if cls else ""
    return (
        f'<svg{extra} xmlns="http://www.w3.org/2000/svg" width="{size}" height="{size}" '
        f'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
        f'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{body}</svg>'
    )


# ---------------------------------------------------------------------------
# Layout general
# ---------------------------------------------------------------------------

NAV = [
    ("dashboard", "Panel", "/", "dashboard"),
    ("productos", "Productos", "/productos", "package"),
    ("movimientos", "Movimientos", "/movimientos", "swap"),
    ("categorias", "Categorías", "/categorias", "tags"),
    ("reportes", "Reportes", "/reportes", "chart"),
]


def layout(title, content, active="", subtitle="", actions="", ok="", error=""):
    nav_html = ""
    for key, label, href, icon_name in NAV:
        cls = "active" if key == active else ""
        aria = ' aria-current="page"' if key == active else ""
        nav_html += (
            f'<a class="{cls}" href="{href}"{aria}>{icon(icon_name)}<span>{label}</span></a>'
        )

    flash = ""
    if ok:
        flash += (
            f'<div class="flash ok" role="status">{icon("check")}'
            f'<span>{esc(ok)}</span>'
            f'<button type="button" class="flash-close" aria-label="Cerrar">{icon("x", 15)}</button></div>'
        )
    if error:
        flash += (
            f'<div class="flash err" role="alert">{icon("alert")}'
            f'<span>{esc(error)}</span>'
            f'<button type="button" class="flash-close" aria-label="Cerrar">{icon("x", 15)}</button></div>'
        )

    return f"""<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{esc(title)} · Inventario</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='6' fill='%230f9d76'/%3E%3Cpath d='M6 8.5 12 5l6 3.5v7L12 19l-6-3.5z' fill='none' stroke='white' stroke-width='1.7' stroke-linejoin='round'/%3E%3Cpath d='m6 8.5 6 3.5 6-3.5M12 12v7' fill='none' stroke='white' stroke-width='1.7' stroke-linejoin='round'/%3E%3C/svg%3E">
  <link rel="stylesheet" href="/static/style.css?v=2">
  <script src="/static/app.js?v=2" defer></script>
</head>
<body>
  <div class="app">
    <aside class="sidebar">
      <div class="brand">
        <div class="brand-logo">{icon("package", 21)}</div>
        <div>
          <div class="brand-name">Inventario</div>
          <div class="brand-sub">Control de stock</div>
        </div>
      </div>
      <nav class="nav" aria-label="Principal">
        <div class="nav-label">Menú</div>
        {nav_html}
      </nav>
      <div class="sidebar-foot">
        <div class="status-dot"></div>
        <div>
          <strong>Base local</strong>
          <span>SQLite · v1.0</span>
        </div>
      </div>
    </aside>
    <main class="main">
      <header class="topbar">
        <div>
          <h1>{esc(title)}</h1>
          {f'<p class="subtitle">{esc(subtitle)}</p>' if subtitle else ''}
        </div>
        {f'<div class="topbar-actions">{actions}</div>' if actions else ''}
      </header>
      {flash}
      {content}
      <footer class="page-foot">Sistema de inventario · datos guardados localmente en SQLite</footer>
    </main>
  </div>
</body>
</html>"""


def page_error(status, title, message):
    content = f"""
    <div class="card error-card">
      <div class="error-icon">{icon("alert", 34)}</div>
      <h2>{esc(title)}</h2>
      <p>{esc(message)}</p>
      <a class="btn btn-primary" href="/">Volver al panel</a>
    </div>"""
    return layout(title, content, active="")


def empty_state(icon_name, title, message, action=""):
    return f"""
    <div class="empty">
      <div class="empty-icon">{icon(icon_name, 30)}</div>
      <h3>{esc(title)}</h3>
      <p>{esc(message)}</p>
      {action}
    </div>"""


# ---------------------------------------------------------------------------
# Piezas reutilizables
# ---------------------------------------------------------------------------

def kind_badge(kind):
    data = {
        "entrada": ("badge-green", "arrow-down", "Entrada"),
        "salida": ("badge-red", "arrow-up", "Salida"),
        "ajuste": ("badge-blue", "sliders", "Ajuste"),
    }
    cls, icon_name, label = data.get(kind, ("badge-gray", "swap", kind or "—"))
    return f'<span class="badge {cls}">{icon(icon_name, 13)}{label}</span>'


def stock_display(product):
    low = bool(product.get("low")) if "low" in product else float(product["stock"]) <= float(product["min_stock"])
    cls = "stock low" if low else "stock"
    warn = ' <span class="badge badge-red">Bajo</span>' if low else ""
    return (
        f'<span class="{cls}">{qty(product["stock"])}</span> '
        f'<span class="unit">{esc(product["unit"])}</span>{warn}'
    )


def product_actions(product):
    pid = product["id"]
    if not product["active"]:
        return f"""
        <div class="row-actions">
          <a class="btn-icon" href="/productos/{pid}" title="Ver detalle">{icon("search", 16)}</a>
          <form method="post" action="/productos/{pid}/estado">
            <input type="hidden" name="activo" value="1">
            <input type="hidden" name="next" value="/productos">
            <button class="btn-icon green" title="Reactivar producto" type="submit">{icon("restore", 16)}</button>
          </form>
        </div>"""
    return f"""
    <div class="row-actions">
      <a class="btn-icon green" href="/movimientos/nuevo?producto={pid}&amp;tipo=entrada" title="Registrar entrada">{icon("arrow-down", 16)}</a>
      <a class="btn-icon amber" href="/movimientos/nuevo?producto={pid}&amp;tipo=salida" title="Registrar salida">{icon("arrow-up", 16)}</a>
      <a class="btn-icon" href="/productos/{pid}/editar" title="Editar">{icon("pencil", 16)}</a>
      <form method="post" action="/productos/{pid}/estado" data-confirm="¿Desactivar «{esc(product['name'])}»? El historial de movimientos se conservará.">
        <input type="hidden" name="activo" value="0">
        <input type="hidden" name="next" value="/productos">
        <button class="btn-icon red" title="Desactivar producto" type="submit">{icon("trash", 16)}</button>
      </form>
    </div>"""


# ---------------------------------------------------------------------------
# Panel
# ---------------------------------------------------------------------------

def dashboard_page(stats, low, recent, by_category, ok="", error=""):
    actions = f'<a class="btn btn-primary" href="/movimientos/nuevo">{icon("plus")}Registrar movimiento</a>'

    low_rows = ""
    for p in low:
        low_rows += f"""
        <tr>
          <td>
            <a class="cell-title" href="/productos/{p['id']}">{esc(p['name'])}</a>
            <div class="cell-sub">{esc(p['sku'])} · mín. {qty(p['min_stock'])} {esc(p['unit'])}</div>
          </td>
          <td class="num">{stock_display(p)}</td>
          <td class="right">
            <a class="btn-mini" href="/movimientos/nuevo?producto={p['id']}&amp;tipo=entrada">Reponer</a>
          </td>
        </tr>"""
    low_table = f"""
      <div class="table-wrap">
        <table class="table compact">
          <thead><tr><th>Producto</th><th class="num">Stock</th><th></th></tr></thead>
          <tbody>{low_rows}</tbody>
        </table>
      </div>""" if low else empty_state(
        "check", "Todo el stock está en orden",
        "Ningún producto activo está por debajo de su stock mínimo."
    )

    max_value = max((c["value"] for c in by_category), default=0)
    bars = ""
    for c in by_category:
        pct = (c["value"] / max_value * 100) if max_value > 0 else 0
        bars += f"""
        <div class="bar-row">
          <div class="bar-label" title="{esc(c['name'])}">{esc(c['name'])}</div>
          <div class="bar-track"><div class="bar-fill" style="width:{pct:.1f}%"></div></div>
          <div class="bar-value">{money(c['value'])}</div>
        </div>"""
    if not bars:
        chart = empty_state("chart", "Sin datos todavía", "Crea productos para ver la distribución del inventario.")
    else:
        total_units = sum(c["units"] for c in by_category)
        total_value = sum(c["value"] for c in by_category)
        chart = (
            f'<div class="bar-list">{bars}</div>'
            f'<div class="chart-foot"><span>{len(by_category)} categorías · {qty(total_units)} unidades</span>'
            f'<strong>{money(total_value)}</strong></div>'
        )

    recent_rows = ""
    for m in recent:
        recent_rows += f"""
        <tr>
          <td class="nowrap muted">{fecha(m['created_at'])}</td>
          <td><a class="cell-title" href="/productos/{m['product_id']}">{esc(m['product_name'])}</a></td>
          <td>{kind_badge(m['kind'])}</td>
          <td class="num {'pos' if m['quantity'] > 0 else 'neg'}">{signed_qty(m['quantity'])}</td>
          <td class="num muted">{qty(m['stock_after'])}</td>
        </tr>"""
    recent_table = f"""
      <div class="table-wrap">
        <table class="table compact">
          <thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th class="num">Cant.</th><th class="num">Stock</th></tr></thead>
          <tbody>{recent_rows}</tbody>
        </table>
      </div>""" if recent else empty_state(
        "swap", "Sin movimientos todavía",
        "Las entradas y salidas de stock aparecerán aquí.",
        f'<a class="btn btn-primary" href="/movimientos/nuevo">{icon("plus")}Registrar el primero</a>'
    )

    low_count = stats["low_stock"]
    content = f"""
    <div class="kpis">
      <div class="kpi">
        <div class="kpi-icon green">{icon("package", 20)}</div>
        <div><span>Productos activos</span><strong>{qty(stats['products'])}</strong>
        <small>{low_count} con stock bajo</small></div>
      </div>
      <div class="kpi">
        <div class="kpi-icon blue">{icon("swap", 20)}</div>
        <div><span>Unidades en stock</span><strong>{qty(stats['units'])}</strong>
        <small>{qty(stats['count'])} movimientos hoy</small></div>
      </div>
      <div class="kpi">
        <div class="kpi-icon violet">{icon("wallet", 20)}</div>
        <div><span>Valor a costo</span><strong>{money(stats['cost_value'])}</strong>
        <small>Venta potencial {money(stats['sale_value'])}</small></div>
      </div>
      <div class="kpi {'kpi-alert' if low_count else ''}">
        <div class="kpi-icon red">{icon("alert", 20)}</div>
        <div><span>Stock bajo</span><strong>{qty(low_count)}</strong>
        <small><a href="/productos?bajo=1">Ver productos a reponer</a></small></div>
      </div>
    </div>

    <div class="grid-2">
      <div class="card">
        <div class="card-head">
          <div><h2>Necesitan reposición</h2><p>Productos en o por debajo del mínimo</p></div>
          <a class="link-more" href="/productos?bajo=1">Ver todos {icon("right", 14)}</a>
        </div>
        {low_table}
      </div>
      <div class="card">
        <div class="card-head">
          <div><h2>Inventario por categoría</h2><p>Valorizado a costo</p></div>
        </div>
        <div class="card-body">{chart}</div>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div><h2>Últimos movimientos</h2><p>Actividad reciente del inventario</p></div>
        <a class="link-more" href="/movimientos">Ver historial {icon("right", 14)}</a>
      </div>
      {recent_table}
    </div>"""
    return layout(
        "Panel", content, active="dashboard",
        subtitle="Resumen general del inventario", actions=actions, ok=ok, error=error,
    )


# ---------------------------------------------------------------------------
# Productos
# ---------------------------------------------------------------------------

def _value(source, key, default=""):
    if source is None:
        return default
    try:
        value = source.get(key, default)
    except AttributeError:
        value = default
    return default if value is None else value


def products_page(products, categories, filters, ok="", error=""):
    actions = (
        f'<a class="btn btn-ghost" href="{link("/export/productos.csv", q=filters.get("q"), categoria=filters.get("categoria"), estado=filters.get("estado"), bajo="1" if filters.get("low") else None)}">'
        f'{icon("download")}Exportar CSV</a>'
        f'<a class="btn btn-primary" href="/productos/nuevo">{icon("plus")}Nuevo producto</a>'
    )

    cat_options = '<option value="">Todas las categorías</option>'
    for c in categories:
        selected = " selected" if str(filters.get("category", "")) == str(c["id"]) else ""
        cat_options += f'<option value="{c["id"]}"{selected}>{esc(c["name"])}</option>'

    status = filters.get("status", "activos")
    status_options = ""
    for value, label in (("activos", "Activos"), ("inactivos", "Inactivos"), ("todos", "Todos")):
        selected = " selected" if status == value else ""
        status_options += f'<option value="{value}"{selected}>{label}</option>'

    checked = " checked" if filters.get("low") else ""
    q_value = esc(filters.get("q", ""))

    rows = ""
    for p in products:
        inactive = "" if p["active"] else ' <span class="badge badge-gray">Inactivo</span>'
        rows += f"""
        <tr class="{'row-inactive' if not p['active'] else ''}">
          <td>
            <a class="cell-title" href="/productos/{p['id']}">{esc(p['name'])}</a>{inactive}
            <div class="cell-sub">{esc(p['sku'])} · {esc(p['category_name'] or 'Sin categoría')}</div>
          </td>
          <td class="num">{stock_display(p)}</td>
          <td class="num muted">{qty(p['min_stock'])}</td>
          <td class="num">{money(p['cost'])}</td>
          <td class="num">{money(p['price'])}</td>
          <td class="num strong">{money(float(p['stock']) * float(p['cost']))}</td>
          <td>{product_actions(p)}</td>
        </tr>"""

    if products:
        table = f"""
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Producto</th><th class="num">Stock</th><th class="num">Mín.</th>
                <th class="num">Costo</th><th class="num">Precio</th><th class="num">Valor</th><th></th>
              </tr>
            </thead>
            <tbody>{rows}</tbody>
          </table>
        </div>"""
    else:
        table = empty_state(
            "package", "No se encontraron productos",
            "Probá cambiando los filtros o creá tu primer producto.",
            f'<a class="btn btn-primary" href="/productos/nuevo">{icon("plus")}Nuevo producto</a>',
        )

    content = f"""
    <form class="filters" method="get" action="/productos">
      <div class="search-box">
        {icon("search", 17)}
        <input class="input" type="search" name="q" value="{q_value}" placeholder="Buscar por nombre o SKU…" autocomplete="off">
      </div>
      <select class="input" name="categoria">{cat_options}</select>
      <select class="input" name="estado">{status_options}</select>
      <label class="check"><input type="checkbox" name="bajo" value="1"{checked}><span>Solo stock bajo</span></label>
      <button class="btn btn-ghost" type="submit">{icon("filter", 16)}Filtrar</button>
      {f'<a class="link-clear" href="/productos">Limpiar</a>' if filters.get('q') or filters.get('category') or filters.get('low') or status != 'activos' else ''}
    </form>

    <div class="list-meta">{len(products)} producto{'s' if len(products) != 1 else ''} encontrado{'s' if len(products) != 1 else ''}</div>

    <div class="card">{table}</div>"""
    return layout(
        "Productos", content, active="productos",
        subtitle="Catálogo, existencias y precios", actions=actions, ok=ok, error=error,
    )


def product_form_page(product, categories, is_new=True, error="", ok=""):
    pid = _value(product, "id", "")
    title = "Nuevo producto" if is_new else "Editar producto"
    cancel_url = "/productos" if is_new else f"/productos/{pid}"
    actions = f'<a class="btn btn-ghost" href="{cancel_url}">{icon("left")}Volver</a>'
    action_url = "/productos/nuevo" if is_new else f"/productos/{pid}/editar"

    cat_options = '<option value="">Sin categoría</option>'
    current_cat = str(_value(product, "category_id", ""))
    for c in categories:
        selected = " selected" if current_cat == str(c["id"]) else ""
        cat_options += f'<option value="{c["id"]}"{selected}>{esc(c["name"])}</option>'

    unit_options = ""
    current_unit = _value(product, "unit", "unidad")
    for unit in ["unidad", "caja", "paquete", "docena", "kg", "g", "litro", "ml", "metro"]:
        selected = " selected" if current_unit == unit else ""
        unit_options += f'<option value="{unit}"{selected}>{esc(unit)}</option>'

    if is_new:
        stock_field = f"""
        <div class="field">
          <label for="initial_stock">Stock inicial</label>
          <input class="input" id="initial_stock" name="initial_stock" type="number" min="0" step="any"
                 value="{esc(_value(product, 'initial_stock', ''))}" placeholder="0">
          <span class="hint">Si es mayor que cero se registrará como movimiento de entrada.</span>
        </div>"""
    else:
        stock_field = f"""
        <div class="field">
          <label>Stock actual</label>
          <div class="readonly-box">{qty(_value(product, 'stock', 0))} {esc(_value(product, 'unit', 'unidad'))}</div>
          <span class="hint">El stock solo cambia registrando entradas, salidas o ajustes.</span>
        </div>"""

    content = f"""
    <form method="post" action="{action_url}">
      <div class="card">
        <div class="card-head"><div><h2>Información general</h2><p>Identificación y clasificación del producto</p></div></div>
        <div class="card-body">
          <div class="form-grid">
            <div class="field">
              <label for="sku">Código / SKU <span class="req">*</span></label>
              <input class="input" id="sku" name="sku" value="{esc(_value(product, 'sku'))}" maxlength="40" required autofocus placeholder="Ej.: ELE-001">
              <span class="hint">Podés escanear un código de barras en este campo.</span>
            </div>
            <div class="field">
              <label for="name">Nombre <span class="req">*</span></label>
              <input class="input" id="name" name="name" value="{esc(_value(product, 'name'))}" maxlength="120" required placeholder="Ej.: Teclado mecánico">
            </div>
            <div class="field">
              <label for="category_id">Categoría</label>
              <select class="input" id="category_id" name="category_id">{cat_options}</select>
            </div>
            <div class="field">
              <label for="unit">Unidad de medida</label>
              <select class="input" id="unit" name="unit">{unit_options}</select>
            </div>
            <div class="field span-2">
              <label for="description">Descripción</label>
              <textarea class="input" id="description" name="description" rows="3" maxlength="500" placeholder="Detalles opcionales del producto…">{esc(_value(product, 'description'))}</textarea>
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
              <div class="input-prefix"><span>$</span><input class="input" id="cost" name="cost" type="number" min="0" step="0.01" value="{esc(_value(product, 'cost', ''))}" placeholder="0,00"></div>
            </div>
            <div class="field">
              <label for="price">Precio de venta</label>
              <div class="input-prefix"><span>$</span><input class="input" id="price" name="price" type="number" min="0" step="0.01" value="{esc(_value(product, 'price', ''))}" placeholder="0,00"></div>
            </div>
            <div class="field">
              <label for="min_stock">Stock mínimo</label>
              <input class="input" id="min_stock" name="min_stock" type="number" min="0" step="any" value="{esc(_value(product, 'min_stock', ''))}" placeholder="0">
              <span class="hint">Se avisará cuando el stock llegue a este valor o menos.</span>
            </div>
            {stock_field}
          </div>
        </div>
        <div class="card-foot">
          <a class="btn btn-ghost" href="{cancel_url}">Cancelar</a>
          <button class="btn btn-primary" type="submit">{icon("check")}{"Crear producto" if is_new else "Guardar cambios"}</button>
        </div>
      </div>
    </form>"""
    return layout(title, content, active="productos", subtitle="Completá los datos del producto", actions=actions, error=error, ok=ok)


# ---------------------------------------------------------------------------
# Detalle de producto
# ---------------------------------------------------------------------------

def product_detail_page(product, movements, ok="", error=""):
    pid = product["id"]
    active = bool(product["active"])
    if active:
        state_action = f"""
        <form method="post" action="/productos/{pid}/estado" data-confirm="¿Desactivar este producto? El historial se conservará.">
          <input type="hidden" name="activo" value="0">
          <input type="hidden" name="next" value="/productos/{pid}">
          <button class="btn btn-ghost" type="submit">{icon("trash")}Desactivar</button>
        </form>"""
    else:
        state_action = f"""
        <form method="post" action="/productos/{pid}/estado">
          <input type="hidden" name="activo" value="1">
          <input type="hidden" name="next" value="/productos/{pid}">
          <button class="btn btn-ghost" type="submit">{icon("restore")}Reactivar</button>
        </form>"""

    movement_action = ""
    if active:
        movement_action = f'<a class="btn btn-primary" href="/movimientos/nuevo?producto={pid}&amp;tipo=entrada">{icon("plus")}Movimiento</a>'

    actions = f"""
      <a class="btn btn-ghost" href="/productos/{pid}/editar">{icon("pencil")}Editar</a>
      {state_action}
      {movement_action}"""

    state_badge = '<span class="badge badge-green">Activo</span>' if active else '<span class="badge badge-gray">Inactivo</span>'
    low = float(product["stock"]) <= float(product["min_stock"])

    rows = ""
    for m in movements:
        cost = money(m["unit_cost"]) if m["unit_cost"] is not None else "—"
        rows += f"""
        <tr>
          <td class="nowrap muted">{fecha(m['created_at'])}</td>
          <td>{kind_badge(m['kind'])}</td>
          <td class="num {'pos' if m['quantity'] > 0 else 'neg'}">{signed_qty(m['quantity'])}</td>
          <td class="num">{qty(m['stock_after'])}</td>
          <td class="num muted">{cost}</td>
          <td class="note-cell">{esc(m['note']) or '—'}</td>
        </tr>"""
    history = f"""
      <div class="table-wrap">
        <table class="table compact">
          <thead><tr><th>Fecha</th><th>Tipo</th><th class="num">Cant.</th><th class="num">Stock</th><th class="num">Costo unit.</th><th>Nota</th></tr></thead>
          <tbody>{rows}</tbody>
        </table>
      </div>""" if movements else empty_state(
        "swap", "Sin movimientos", "Este producto todavía no tiene entradas ni salidas registradas."
    )

    content = f"""
    <div class="detail-grid">
      <div class="card">
        <div class="card-body detail-head">
          <div class="product-avatar">{icon("package", 30)}</div>
          <div class="detail-title">
            <div class="detail-badges">{state_badge}
              {'<span class="badge badge-red">Stock bajo</span>' if low else '<span class="badge badge-green">Stock saludable</span>'}
            </div>
            <h2>{esc(product['name'])}</h2>
            <p class="muted">{esc(product['sku'])} · {esc(product['category_name'] or 'Sin categoría')} · {esc(product['unit'])}</p>
          </div>
          <div class="detail-stock">
            <span>Stock actual</span>
            <strong class="{'neg' if low else 'pos'}">{qty(product['stock'])}</strong>
            <small>Mínimo: {qty(product['min_stock'])}</small>
          </div>
        </div>
        {f'<div class="card-body detail-desc">{esc(product["description"])}</div>' if product['description'] else ''}
      </div>

      <div class="mini-stats">
        <div class="mini-stat"><span>Costo unitario</span><strong>{money(product['cost'])}</strong></div>
        <div class="mini-stat"><span>Precio de venta</span><strong>{money(product['price'])}</strong></div>
        <div class="mini-stat"><span>Margen</span><strong>{money(float(product['price']) - float(product['cost']))}</strong></div>
        <div class="mini-stat"><span>Valor en stock</span><strong>{money(float(product['stock']) * float(product['cost']))}</strong></div>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div><h2>Historial de movimientos</h2><p>Últimos 50 registros de este producto</p></div>
        <a class="link-more" href="/movimientos?producto={pid}">Ver en historial general {icon("right", 14)}</a>
      </div>
      {history}
    </div>"""
    return layout(
        product["name"], content, active="productos",
        subtitle="Detalle del producto", actions=actions, ok=ok, error=error,
    )


# ---------------------------------------------------------------------------
# Movimientos
# ---------------------------------------------------------------------------

def movement_form_page(products, selected_id=None, kind="entrada", form=None, error="", ok=""):
    form = form or {}
    kind = kind if kind in ("entrada", "salida", "ajuste") else "entrada"
    actions = f'<a class="btn btn-ghost" href="/movimientos">{icon("left")}Volver al historial</a>'

    if not products:
        content = empty_state(
            "package", "No hay productos activos",
            "Para registrar un movimiento primero necesitás un producto activo.",
            f'<a class="btn btn-primary" href="/productos/nuevo">{icon("plus")}Crear producto</a>',
        )
        return layout("Nuevo movimiento", content, active="movimientos", subtitle="Entradas, salidas y ajustes de stock", actions=actions, error=error, ok=ok)

    selected_id = str(selected_id if selected_id is not None else _value(form, "product_id", ""))
    options = '<option value="">Seleccioná un producto…</option>'
    selected_product = None
    for p in products:
        selected = " selected" if str(p["id"]) == selected_id else ""
        if selected:
            selected_product = p
        options += (
            f'<option value="{p["id"]}" data-stock="{p["stock"]}" data-unit="{esc(p["unit"])}"{selected}>'
            f'{esc(p["name"])} · {esc(p["sku"])} ({qty(p["stock"])} {esc(p["unit"])})</option>'
        )

    stock_preview = qty(selected_product["stock"]) if selected_product else "—"
    unit_preview = esc(selected_product["unit"]) if selected_product else ""

    def seg(value, label, icon_name):
        checked = " checked" if kind == value else ""
        return f"""
        <label class="seg-option">
          <input type="radio" name="kind" value="{value}"{checked}>
          <span>{icon(icon_name, 17)}{label}</span>
        </label>"""

    content = f"""
    <form method="post" action="/movimientos/nuevo" id="movement-form">
      <div class="grid-2 movement-layout">
        <div class="card">
          <div class="card-head"><div><h2>Datos del movimiento</h2><p>Elegí el producto y el tipo de operación</p></div></div>
          <div class="card-body">
            <div class="field">
              <label for="product_id">Producto <span class="req">*</span></label>
              <select class="input" id="product_id" name="product_id" required>{options}</select>
            </div>

            <div class="field">
              <label>Tipo de movimiento</label>
              <div class="segmented" role="radiogroup" aria-label="Tipo de movimiento">
                {seg("entrada", "Entrada", "arrow-down")}
                {seg("salida", "Salida", "arrow-up")}
                {seg("ajuste", "Ajuste", "sliders")}
              </div>
              <span class="hint" id="kind-hint">Suma unidades al stock actual.</span>
            </div>

            <div class="form-grid">
              <div class="field">
                <label for="quantity" id="qty-label">Cantidad <span class="req">*</span></label>
                <input class="input" id="quantity" name="quantity" type="number" min="0" step="any" required
                       value="{esc(_value(form, 'quantity', ''))}" placeholder="0" inputmode="decimal">
              </div>
              <div class="field" id="cost-field">
                <label for="unit_cost">Costo unitario <span class="muted">(opcional)</span></label>
                <div class="input-prefix"><span>$</span>
                  <input class="input" id="unit_cost" name="unit_cost" type="number" min="0" step="0.01"
                         value="{esc(_value(form, 'unit_cost', ''))}" placeholder="0,00">
                </div>
                <span class="hint">Sirve para valorizar las entradas.</span>
              </div>
            </div>

            <div class="field">
              <label for="note">Nota</label>
              <textarea class="input" id="note" name="note" rows="3" maxlength="300"
                        placeholder="Ej.: compra a proveedor, venta mostrador, corrección de inventario…">{esc(_value(form, 'note', ''))}</textarea>
            </div>
          </div>
          <div class="card-foot">
            <a class="btn btn-ghost" href="/movimientos">Cancelar</a>
            <button class="btn btn-primary" type="submit">{icon("check")}Registrar movimiento</button>
          </div>
        </div>

        <div class="movement-side">
          <div class="card stock-card">
            <div class="stock-card-label">Stock actual</div>
            <div class="stock-card-value"><strong id="stock-preview">{stock_preview}</strong><span id="stock-unit">{unit_preview}</span></div>
            <div class="stock-card-product" id="stock-product">{esc(selected_product['name']) if selected_product else 'Seleccioná un producto'}</div>
          </div>
          <div class="card tip-card">
            <h3>{icon("alert", 16)}Cómo funciona</h3>
            <ul>
              <li><strong>Entrada:</strong> suma unidades (compras, devoluciones, stock inicial).</li>
              <li><strong>Salida:</strong> resta unidades y no permite stock negativo.</li>
              <li><strong>Ajuste:</strong> fija el stock al valor real tras un conteo físico.</li>
            </ul>
            <p>Todos los movimientos quedan registrados con fecha y nota en el historial.</p>
          </div>
        </div>
      </div>
    </form>"""
    return layout(
        "Nuevo movimiento", content, active="movimientos",
        subtitle="Registrá una entrada, salida o ajuste de stock", actions=actions, error=error, ok=ok,
    )


def movements_page(result, products, filters, ok="", error=""):
    actions = (
        f'<a class="btn btn-ghost" href="{link("/export/movimientos.csv", q=filters.get("q"), tipo=filters.get("kind"), desde=filters.get("date_from"), hasta=filters.get("date_to"))}">'
        f'{icon("download")}Exportar CSV</a>'
        f'<a class="btn btn-primary" href="/movimientos/nuevo">{icon("plus")}Registrar movimiento</a>'
    )

    kind_options = '<option value="">Todos los tipos</option>'
    for value, label in (("entrada", "Entradas"), ("salida", "Salidas"), ("ajuste", "Ajustes")):
        selected = " selected" if filters.get("kind") == value else ""
        kind_options += f'<option value="{value}"{selected}>{label}</option>'

    product_options = '<option value="">Todos los productos</option>'
    for p in products:
        selected = " selected" if str(filters.get("product_id", "")) == str(p["id"]) else ""
        product_options += f'<option value="{p["id"]}"{selected}>{esc(p["name"])} · {esc(p["sku"])}</option>'

    rows = ""
    for m in result["items"]:
        rows += f"""
        <tr>
          <td class="nowrap muted">{fecha(m['created_at'])}</td>
          <td>
            <a class="cell-title" href="/productos/{m['product_id']}">{esc(m['product_name'])}</a>
            <div class="cell-sub">{esc(m['product_sku'])}</div>
          </td>
          <td>{kind_badge(m['kind'])}</td>
          <td class="num {'pos' if m['quantity'] > 0 else 'neg'}">{signed_qty(m['quantity'])} <span class="unit">{esc(m['unit'])}</span></td>
          <td class="num">{qty(m['stock_after'])}</td>
          <td class="num muted">{money(m['unit_cost']) if m['unit_cost'] is not None else '—'}</td>
          <td class="note-cell">{esc(m['note']) or '—'}</td>
        </tr>"""

    if result["items"]:
        table = f"""
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th class="num">Cantidad</th><th class="num">Stock result.</th><th class="num">Costo unit.</th><th>Nota</th></tr></thead>
            <tbody>{rows}</tbody>
          </table>
        </div>"""
    else:
        table = empty_state(
            "swap", "Sin movimientos",
            "No hay movimientos que coincidan con los filtros.",
            f'<a class="btn btn-primary" href="/movimientos/nuevo">{icon("plus")}Registrar movimiento</a>',
        )

    base_filters = {
        "q": filters.get("q"), "producto": filters.get("product_id"),
        "tipo": filters.get("kind"), "desde": filters.get("date_from"), "hasta": filters.get("date_to"),
    }
    prev_link = link("/movimientos", page=result["page"] - 1, **base_filters)
    next_link = link("/movimientos", page=result["page"] + 1, **base_filters)
    start = (result["page"] - 1) * result["per_page"] + 1 if result["total"] else 0
    end = min(result["page"] * result["per_page"], result["total"])

    pagination = ""
    if result["pages"] > 1:
        prev_btn = f'<a class="btn btn-ghost btn-sm" href="{prev_link}">{icon("left", 15)}Anterior</a>' if result["page"] > 1 else '<span class="btn btn-ghost btn-sm disabled">Anterior</span>'
        next_btn = f'<a class="btn btn-ghost btn-sm" href="{next_link}">Siguiente{icon("right", 15)}</a>' if result["page"] < result["pages"] else '<span class="btn btn-ghost btn-sm disabled">Siguiente</span>'
        pagination = f"""
        <div class="pagination">
          <span class="muted">Mostrando {start}–{end} de {result['total']}</span>
          <div class="pagination-buttons">{prev_btn}<span class="page-number">Página {result['page']} de {result['pages']}</span>{next_btn}</div>
        </div>"""

    content = f"""
    <form class="filters" method="get" action="/movimientos">
      <div class="search-box">
        {icon("search", 17)}
        <input class="input" type="search" name="q" value="{esc(filters.get('q', ''))}" placeholder="Buscar producto o SKU…" autocomplete="off">
      </div>
      <select class="input" name="producto">{product_options}</select>
      <select class="input" name="tipo">{kind_options}</select>
      <input class="input input-date" type="date" name="desde" value="{esc(filters.get('date_from', ''))}" aria-label="Desde">
      <input class="input input-date" type="date" name="hasta" value="{esc(filters.get('date_to', ''))}" aria-label="Hasta">
      <button class="btn btn-ghost" type="submit">{icon("filter", 16)}Filtrar</button>
      <a class="link-clear" href="/movimientos">Limpiar</a>
    </form>

    <div class="card">
      {table}
      {pagination}
    </div>"""
    return layout(
        "Movimientos", content, active="movimientos",
        subtitle="Historial completo de entradas y salidas", actions=actions, ok=ok, error=error,
    )


# ---------------------------------------------------------------------------
# Categorías
# ---------------------------------------------------------------------------

def categories_page(categories, ok="", error=""):
    rows = ""
    for c in categories:
        rows += f"""
        <tr>
          <td>
            <form class="inline-form" method="post" action="/categorias/{c['id']}/editar">
              <input class="input input-sm" name="name" value="{esc(c['name'])}" maxlength="60" aria-label="Nombre de la categoría" required>
              <button class="btn-icon" type="submit" title="Guardar nombre">{icon("check", 16)}</button>
            </form>
          </td>
          <td><span class="badge badge-gray">{c['product_count']} producto{'s' if c['product_count'] != 1 else ''}</span></td>
          <td class="muted nowrap">{fecha(c['created_at'], with_time=False)}</td>
          <td class="right">
            <form method="post" action="/categorias/{c['id']}/eliminar" data-confirm="¿Eliminar la categoría «{esc(c['name'])}»? Los productos quedarán sin categoría.">
              <button class="btn-icon red" type="submit" title="Eliminar categoría">{icon("trash", 16)}</button>
            </form>
          </td>
        </tr>"""

    table = f"""
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Categoría</th><th>Productos activos</th><th>Creada</th><th></th></tr></thead>
        <tbody>{rows}</tbody>
      </table>
    </div>""" if categories else empty_state(
        "tags", "Todavía no hay categorías",
        "Creá la primera categoría para organizar tus productos.",
    )

    content = f"""
    <div class="grid-2 categories-layout">
      <div class="card">
        <div class="card-head"><div><h2>Categorías</h2><p>Agrupá tus productos para encontrarlos más rápido</p></div></div>
        {table}
      </div>
      <div class="card">
        <div class="card-head"><div><h2>Nueva categoría</h2><p>El nombre debe ser único</p></div></div>
        <div class="card-body">
          <form method="post" action="/categorias/nueva">
            <div class="field">
              <label for="name">Nombre <span class="req">*</span></label>
              <input class="input" id="name" name="name" maxlength="60" required placeholder="Ej.: Electrónica" autofocus>
            </div>
            <button class="btn btn-primary btn-block" type="submit">{icon("plus")}Crear categoría</button>
          </form>
        </div>
        <div class="card-foot card-foot-note">
          <p>{icon("alert", 15)}Al eliminar una categoría, sus productos no se borran: quedan como «Sin categoría».</p>
        </div>
      </div>
    </div>"""
    return layout(
        "Categorías", content, active="categorias",
        subtitle="Organización del catálogo", ok=ok, error=error,
    )


# ---------------------------------------------------------------------------
# Reportes
# ---------------------------------------------------------------------------

def reports_page(report, filters, quick_ranges, ok="", error=""):
    by_kind = report["by_kind"]
    entrada = by_kind.get("entrada", {"count": 0, "units": 0, "value": 0})
    salida = by_kind.get("salida", {"count": 0, "units": 0, "value": 0})
    ajuste = by_kind.get("ajuste", {"count": 0, "units": 0, "value": 0})
    total_moves = entrada["count"] + salida["count"] + ajuste["count"]

    date_from = filters["date_from"]
    date_to = filters["date_to"]
    actions = f"""
      <a class="btn btn-ghost" href="{link('/export/productos.csv', estado='todos')}">{icon("download")}Productos CSV</a>
      <a class="btn btn-ghost" href="{link('/export/movimientos.csv', desde=date_from, hasta=date_to)}">{icon("download")}Movimientos CSV</a>
      <button class="btn btn-primary" type="button" data-print>{icon("printer")}Imprimir</button>"""

    quick_links = ""
    for label, start, end in quick_ranges:
        active = " active" if start == date_from and end == date_to else ""
        quick_links += f'<a class="quick-range{active}" href="{link("/reportes", desde=start, hasta=end)}">{esc(label)}</a>'

    kind_rows = ""
    for kind, label in (("entrada", "Entradas"), ("salida", "Salidas"), ("ajuste", "Ajustes")):
        row = by_kind.get(kind, {"count": 0, "units": 0, "value": 0})
        kind_rows += f"""
        <tr>
          <td>{kind_badge(kind)}</td>
          <td class="num">{qty(row['count'])}</td>
          <td class="num">{qty(row['units'])}</td>
          <td class="num">{money(row['value']) if kind == 'entrada' else '—'}</td>
        </tr>"""

    top_rows = ""
    for i, p in enumerate(report["top"], start=1):
        top_rows += f"""
        <tr>
          <td class="rank">{i}</td>
          <td><a class="cell-title" href="/productos/{p['id']}">{esc(p['name'])}</a><div class="cell-sub">{esc(p['sku'])}</div></td>
          <td class="num">{qty(p['moves'])}</td>
          <td class="num">{qty(p['units'])} {esc(p['unit'])}</td>
        </tr>"""
    top_table = f"""
      <div class="table-wrap">
        <table class="table compact">
          <thead><tr><th></th><th>Producto</th><th class="num">Movs.</th><th class="num">Unidades</th></tr></thead>
          <tbody>{top_rows}</tbody>
        </table>
      </div>""" if top_rows else empty_state(
        "chart", "Sin actividad en el período", "No se registraron movimientos entre las fechas elegidas."
    )

    cat_rows = ""
    total_products = total_units = total_cost = total_sale = 0
    for c in report["categories"]:
        total_products += c["products"]
        total_units += c["units"]
        total_cost += c["cost_value"]
        total_sale += c["sale_value"]
        cat_rows += f"""
        <tr>
          <td class="cell-title">{esc(c['name'])}</td>
          <td class="num">{qty(c['products'])}</td>
          <td class="num">{qty(c['units'])}</td>
          <td class="num">{money(c['cost_value'])}</td>
          <td class="num strong">{money(c['sale_value'])}</td>
        </tr>"""
    cat_table = f"""
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Categoría</th><th class="num">Productos</th><th class="num">Unidades</th><th class="num">Valor a costo</th><th class="num">Valor de venta</th></tr></thead>
          <tbody>{cat_rows}</tbody>
          <tfoot><tr><td>Total</td><td class="num">{qty(total_products)}</td><td class="num">{qty(total_units)}</td><td class="num">{money(total_cost)}</td><td class="num">{money(total_sale)}</td></tr></tfoot>
        </table>
      </div>""" if cat_rows else empty_state(
        "package", "Sin productos activos", "Creá productos para ver la valorización del inventario."
    )

    content = f"""
    <form class="filters" method="get" action="/reportes">
      <div class="field field-inline">
        <label for="desde">Desde</label>
        <input class="input input-date" id="desde" type="date" name="desde" value="{esc(date_from)}">
      </div>
      <div class="field field-inline">
        <label for="hasta">Hasta</label>
        <input class="input input-date" id="hasta" type="date" name="hasta" value="{esc(date_to)}">
      </div>
      <button class="btn btn-ghost" type="submit">{icon("filter", 16)}Actualizar</button>
      <div class="quick-ranges">{quick_links}</div>
    </form>

    <div class="kpis">
      <div class="kpi">
        <div class="kpi-icon blue">{icon("swap", 20)}</div>
        <div><span>Movimientos</span><strong>{qty(total_moves)}</strong><small>En el período elegido</small></div>
      </div>
      <div class="kpi">
        <div class="kpi-icon green">{icon("arrow-down", 20)}</div>
        <div><span>Unidades ingresadas</span><strong>{qty(entrada['units'])}</strong><small>{qty(entrada['count'])} entradas</small></div>
      </div>
      <div class="kpi">
        <div class="kpi-icon red">{icon("arrow-up", 20)}</div>
        <div><span>Unidades retiradas</span><strong>{qty(salida['units'])}</strong><small>{qty(salida['count'])} salidas</small></div>
      </div>
      <div class="kpi">
        <div class="kpi-icon violet">{icon("wallet", 20)}</div>
        <div><span>Valor ingresado</span><strong>{money(entrada['value'])}</strong><small>Según costo de entrada</small></div>
      </div>
    </div>

    <div class="grid-2">
      <div class="card">
        <div class="card-head"><div><h2>Resumen por tipo</h2><p>Movimientos del {fecha(date_from, False)} al {fecha(date_to, False)}</p></div></div>
        <div class="table-wrap">
          <table class="table compact">
            <thead><tr><th>Tipo</th><th class="num">Movimientos</th><th class="num">Unidades</th><th class="num">Valor</th></tr></thead>
            <tbody>{kind_rows}</tbody>
          </table>
        </div>
        <div class="card-note">{icon("alert", 14)}<span>El valor de las entradas se calcula con el costo unitario informado. Las salidas y los ajustes no se valorizan.</span></div>
      </div>
      <div class="card">
        <div class="card-head"><div><h2>Productos con más movimiento</h2><p>Top 5 del período</p></div></div>
        {top_table}
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div><h2>Valorización del inventario</h2><p>Existencias actuales de productos activos</p></div></div>
      {cat_table}
    </div>"""
    return layout(
        "Reportes", content, active="reportes",
        subtitle="Análisis de movimientos y valorización", actions=actions, ok=ok, error=error,
    )
