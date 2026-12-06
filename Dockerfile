FROM python:3.12-slim

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1 \
    INVENTARIO_DB=/app/inventario.db

WORKDIR /app

COPY . .

EXPOSE 8000

CMD ["python3", "app.py", "--host", "0.0.0.0", "--demo"]
