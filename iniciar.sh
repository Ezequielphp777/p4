#!/usr/bin/env bash
# Inicia el sistema de inventario.
set -euo pipefail
cd "$(dirname "$0")"
exec python3 app.py "$@"
