# Sistema de Inventario

Sistema básico pero completo de control de inventario, hecho con **Python y SQLite**, sin dependencias externas. Corre como una aplicación web local y guarda todos los datos en un único archivo.

[![Abrir en GitHub Codespaces](https://github.com/codespaces/badge.svg)](https://codespaces.new/Ezequielphp777/p4)
[![Pruebas](https://github.com/Ezequielphp777/p4/actions/workflows/tests.yml/badge.svg)](https://github.com/Ezequielphp777/p4/actions/workflows/tests.yml)
[![Deploy to Render](https://render.com/images/deploy-to-render-button.svg)](https://render.com/deploy?repo=https://github.com/Ezequielphp777/p4)

## Características

- **Panel general** con productos activos, unidades en stock, valorización, alertas de stock bajo, distribución por categoría y últimos movimientos.
- **Productos**: alta, edición, búsqueda por nombre o SKU, filtros por categoría y estado, desactivación sin perder el historial, stock mínimo y precios.
- **Categorías**: creación, renombrado y eliminación (los productos quedan “Sin categoría”).
- **Movimientos de stock**:
  - **Entradas** (compras, reposiciones, devoluciones).
  - **Salidas** (ventas, consumo) con control de stock insuficiente.
  - **Ajustes** para corregir el stock después de un conteo físico.
  - Historial con fecha, tipo, cantidad, stock resultante y nota.
- **Reportes** por rango de fechas: movimientos por tipo, unidades ingresadas/retiradas, valor ingresado, productos con más movimiento y valorización del inventario.
- **Exportación CSV** de productos y movimientos (delimitador `;` y BOM UTF-8 para abrir directamente en Excel).
- **Interfaz responsive** con navegación lateral, avisos y confirmaciones.
- **Datos de ejemplo** opcionales para probar el sistema.

## Requisitos

- Python **3.9 o superior** (probado con Python 3.15).
- No hace falta instalar nada más: usa solo la biblioteca estándar.

## Inicio rápido

```bash
cd ~/Proyectos/inventario

# Opcional: cargar datos de ejemplo (5 categorías, 18 productos, 69 movimientos)
python3 seed.py

# Iniciar el servidor
python3 app.py

# Alternativa: script de arranque
./iniciar.sh
```

Abrí <http://localhost:8000> en el navegador.

### Empezar con una base vacía

Con el servidor detenido, eliminá el archivo de base de datos y volvé a iniciar:

```bash
rm -f inventario.db inventario.db-wal inventario.db-shm
python3 app.py
```

La base se crea vacía y podés empezar cargando categorías y productos. También podés usar otra ruta con `--db otra-base.db`.

## Ejecutarlo desde GitHub

GitHub ejecuta las **pruebas automáticas** en cada push, pero no puede hospedar una aplicación Python de forma permanente. Para usarlo directamente desde GitHub está **Codespaces**, que crea una máquina virtual accesible desde el navegador:

1. Entrá al repositorio → **Code** → **Codespaces** → **Create codespace on main**, o usá el botón de arriba.
2. Esperá a que se configure el entorno. El servidor arranca solo y el puerto **8000** se abre en una pestaña.
3. Si no se abre, andá a **Ports**, elegí el puerto 8000 y **Open in Browser**.

Los datos quedan guardados dentro del Codespace. Si lo eliminás, se pierde la base; descargá `inventario.db` si querés conservarlos.

### Abrir el sistema con una URL pública

La página del repositorio en GitHub muestra este README, no la aplicación. GitHub Pages tampoco sirve: solo ejecuta HTML, CSS y JavaScript, y este sistema necesita Python.

Para abrirlo online, desplegalo en **Render** (plan gratuito):

[![Deploy to Render](https://render.com/images/deploy-to-render-button.svg)](https://render.com/deploy?repo=https://github.com/Ezequielphp777/p4)

1. Creá una cuenta en Render usando GitHub.
2. El botón abre el despliegue del archivo `render.yaml`; confirmá y esperá unos minutos.
3. Render te da una URL como `https://inventario-xxxx.onrender.com`, que abre directamente el sistema.

El plan gratuito suspende el servicio por inactividad y la base SQLite se reinicia en cada despliegue. Para datos importantes, usá un disco persistente (plan pago) o una base externa.

Mientras el Codespace esté encendido también podés compartirlo: en **Ports**, hacé clic derecho en el puerto 8000 → **Port Visibility** → **Public**. GitHub te da una URL temporal `https://...app.github.dev`.

## Uso diario

1. **Crear categorías** en *Categorías*.
2. **Crear productos** en *Productos → Nuevo producto*. El stock inicial se registra como un movimiento de entrada.
3. **Registrar entradas y salidas** desde *Movimientos → Registrar movimiento*, o con los botones rápidos de cada producto.
4. **Corregir diferencias** con un *Ajuste*: se indica la cantidad real contada y el sistema guarda la diferencia.
5. **Revisar alertas** en el panel o filtrando *Productos → Solo stock bajo*.
6. **Exportar** productos o movimientos a CSV desde los botones de cada sección.

### Cómo se controla el stock

El stock **no se edita directamente**: solo cambia mediante movimientos. Esto deja una trazabilidad completa.

| Movimiento | Efecto |
|---|---|
| Entrada | Suma la cantidad indicada. |
| Salida | Resta la cantidad indicada; no permite dejar el stock en negativo. |
| Ajuste | Fija el stock al valor real contado y registra la diferencia. |

Los productos se **desactivan** en lugar de borrarse, para conservar su historial. Se pueden reactivar cuando haga falta.

## Opciones de línea de comandos

```bash
python3 app.py --port 8080
python3 app.py --host 0.0.0.0        # accesible desde la red local
python3 app.py --db /ruta/inventario.db
python3 app.py --demo                 # carga ejemplos si la base está vacía
```

También se pueden usar las variables de entorno `HOST`, `PORT` e `INVENTARIO_DB`.

### Datos de ejemplo

```bash
python3 seed.py            # solo carga si no hay productos
python3 seed.py --reset    # borra la base actual y la recrea con ejemplos
```

> `--reset` elimina todos los datos. Detené el servidor antes de ejecutarlo.

## Estructura del proyecto

```
inventario/
├── .devcontainer/       # Entorno para GitHub Codespaces
├── .github/workflows/   # Pruebas automáticas
├── app.py               # Servidor HTTP, rutas y validaciones
├── db.py                # Esquema SQLite y operaciones de datos
├── views.py             # Vistas HTML y formato
├── seed.py              # Datos de ejemplo
├── iniciar.sh           # Script de arranque local
├── Dockerfile           # Imagen para desplegar en Render/Railway
├── render.yaml          # Despliegue automático en Render
├── test_inventario.py   # Pruebas unitarias y de integración
├── static/
│   ├── style.css        # Estilos
│   └── app.js           # Interacciones del formulario de movimientos
├── inventario.db        # Base de datos local (no se sube a Git)
└── README.md
```

## Pruebas

```bash
cd ~/Proyectos/inventario
python3 -m unittest -v
```

Las pruebas cubren la lógica de stock, validaciones, estadísticas y un flujo HTTP completo (crear producto, registrar salida, exportar CSV).

## Copias de seguridad

Los datos están en `inventario.db`. Para una copia segura:

1. Detené el servidor con `Ctrl+C`.
2. Copiá `inventario.db` (y, si existen, `inventario.db-wal` e `inventario.db-shm`).
3. Para restaurar, reemplazá el archivo con el servidor detenido.

## Seguridad

- El servidor escucha por defecto en `127.0.0.1`, así que solo es accesible desde la misma computadora.
- **No incluye inicio de sesión**: está pensado para uso personal o en una red de confianza.
- Si necesitás exponerlo en una red, usá `--host 0.0.0.0` y agregá un proxy con autenticación (por ejemplo Nginx con Basic Auth) o implementá usuarios antes de publicarlo en internet.

## Consejos

- El campo de búsqueda de productos acepta lectores de código de barras: el lector escribe el SKU y envía Enter.
- El botón **Imprimir** de reportes genera una versión limpia para papel o PDF.
- Los CSV usan `;` como separador y coma decimal, listos para Excel en español.
