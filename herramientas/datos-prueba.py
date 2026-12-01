"""Genera datos de prueba o compara las cifras del reporte de ese escenario."""

import argparse
import os
import re
from http.cookiejar import CookieJar
from html.parser import HTMLParser
from pathlib import Path
from urllib.error import URLError
from urllib.parse import urlencode
from urllib.request import HTTPCookieProcessor, build_opener


def generar_sql(destino):
    esquema = Path(__file__).resolve().parents[1] / "base-de-datos" / "base.sql"
    tablas = esquema.read_text(encoding="utf-8").split("\n", 2)[2]
    datos = """
START TRANSACTION;
INSERT INTO usuarios (id, nombre, correo, clave_hash, rol) VALUES
    (1, 'Luis de prueba', 'luis@prueba.test', '*', 'empleado'),
    (2, 'Marta de prueba', 'marta@prueba.test', '*', 'empleado');
INSERT INTO empleados (id, usuario_id, especialidad) VALUES
    (1, 1, 'Soporte'), (2, 2, 'Redes');
INSERT INTO clientes (id, nombre, identificacion, telefono, activo) VALUES
    (1, 'Ana de prueba', 'PY-01', '2025550140', 1),
    (2, 'Leo de prueba', 'PY-02', '2025550141', 0);
INSERT INTO servicios (id, nombre, precio) VALUES (2, 'Diagnóstico de red', 15.00);
INSERT INTO solicitudes (id, cliente_id, servicio_id, empleado_id, estado, descripcion) VALUES
    (1, 1, 1, NULL, 'Pendiente', 'Computadora lenta'),
    (2, 1, 1, 1, 'En proceso', 'Revisión de pantalla'),
    (3, 2, 2, 2, 'En espera', 'Esperando respuesta sobre la red'),
    (4, 2, 1, 1, 'Finalizada', 'Diagnóstico completado');
COMMIT;
"""
    cabecera = (
        "CREATE DATABASE gestion_servicios_prueba CHARACTER SET utf8mb4;\n"
        "USE gestion_servicios_prueba;\n"
    )
    destino.write_text(cabecera + tablas + datos, encoding="utf-8", newline="\n")
    print(f"SQL generado en {destino}")


class TextoReporte(HTMLParser):
    def __init__(self):
        super().__init__()
        self.en_contenido = False
        self.textos = []

    def handle_starttag(self, tag, attrs):
        if tag == "main":
            self.en_contenido = True

    def handle_endtag(self, tag):
        if tag == "main":
            self.en_contenido = False

    def handle_data(self, data):
        if self.en_contenido and data.strip():
            self.textos.append(data.strip())


def verificar_reporte(html, tras_finalizar):
    reporte = TextoReporte()
    reporte.feed(html)
    en_proceso, finalizadas = ("0", "2") if tras_finalizar else ("1", "1")
    esperado = [
        "Reportes", "Clientes registrados", "2", "Total de solicitudes", "4",
        "Solicitudes por estado", "Pendiente", "1", "En proceso", en_proceso,
        "En espera", "1", "Finalizada", finalizadas,
        "Servicios más solicitados", "Revisión de computadora", "3", "Diagnóstico de red", "1",
        "Rendimiento por empleado", "Luis de prueba · Soporte", "Asignadas", "2",
        "Finalizadas", finalizadas, "Marta de prueba · Redes", "Asignadas", "1",
        "Finalizadas", "0",
    ]
    if reporte.textos != esperado:
        raise SystemExit(f"El reporte no coincide. Se leyó: {reporte.textos!r}")
    print("Reporte correcto: clientes, estados, servicios y rendimiento por empleado.")


def comprobar_en_linea(url, tras_finalizar):
    correo, clave = os.getenv("PRUEBA_CORREO"), os.getenv("PRUEBA_CLAVE")
    if not correo or not clave:
        raise SystemExit("Configura PRUEBA_CORREO y PRUEBA_CLAVE con la cuenta administradora de prueba.")
    navegador = build_opener(HTTPCookieProcessor(CookieJar()))
    base = url.rstrip("/") + "/"

    def abrir(ruta, datos=None):
        with navegador.open(base + ruta, datos, timeout=10) as respuesta:
            return respuesta.read().decode("utf-8")

    try:
        ingreso = abrir("entrar.php")
        token = re.search(r'name="token" value="([^"]+)"', ingreso)
        if not token:
            raise SystemExit("No se encontró el formulario de ingreso.")
        sesion = abrir("entrar.php", urlencode({"correo": correo, "clave": clave, "token": token[1]}).encode())
        if "Cerrar sesión" not in sesion:
            raise SystemExit("No se pudo entrar con la cuenta administradora de prueba.")
        verificar_reporte(abrir("reportes.php"), tras_finalizar)
    except URLError as fallo:
        raise SystemExit(f"No se pudo consultar la aplicación de prueba: {fallo.reason}") from None


if __name__ == "__main__":
    argumentos = argparse.ArgumentParser(description=__doc__)
    modo = argumentos.add_mutually_exclusive_group(required=True)
    modo.add_argument("--generar", type=Path, metavar="ARCHIVO_SQL")
    modo.add_argument("--verificar", type=Path, metavar="REPORTE_HTML")
    modo.add_argument("--comprobar", metavar="URL_PRUEBA")
    argumentos.add_argument("--tras-finalizar", action="store_true")
    opciones = argumentos.parse_args()
    if opciones.generar:
        generar_sql(opciones.generar)
    elif opciones.comprobar:
        comprobar_en_linea(opciones.comprobar, opciones.tras_finalizar)
    else:
        verificar_reporte(opciones.verificar.read_text(encoding="utf-8-sig"), opciones.tras_finalizar)
