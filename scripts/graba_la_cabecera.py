"""Convierte la ilustración de la cabecera en un grabado para fondo claro.

Genera `public/img/cabecera-grabado.png` a partir de
`public/img/revista/fondo-cabecera.jpg`, que es la misma ilustración que la
dirección de la revista mandó para sus cabeceras.

POR QUÉ HACE FALTA OTRO ARCHIVO. En la revista la banda es granate oscuro y la
ilustración va MULTIPLICADA por ella: multiplicar oscurece, y sobre un fondo
oscuro los medios tonos del dibujo se leen como relieve. Las cabeceras de la
facultad son papel claro (#f2ece1) con titular marino, y ahí la misma técnica
no sirve: multiplicar los medios tonos sobre papel no dibuja nada, solo baja el
papel entero a un gris sucio. Está probado y descartado.

Lo que sí se lee sobre papel son LÍNEAS. Este script se queda con la estructura
y tira el tono plano, que era justo lo que ensuciaba:

    detalle = imagen - desenfoque(imagen)

La resta mata todo lo que cambia despacio —cielos, paredes, el fondo del
patio— y deja los bordes. De esa resta se toma solo la mitad que OSCURECE, que
es la tinta del grabado, y se guarda como canal alfa de un PNG de color marino.
Así la hoja de estilos solo tiene que ponerlo de fondo: donde no hay línea el
alfa es cero y el papel se ve tal cual, caliente.

Uso:  python3 scripts/graba_la_cabecera.py [--escribir]
"""

from __future__ import annotations

import argparse
import pathlib
import sys

from PIL import Image, ImageFilter

RAIZ = pathlib.Path(__file__).resolve().parent.parent
ORIGEN = RAIZ / "public/img/revista/fondo-cabecera.jpg"
DESTINO_WEBP = RAIZ / "public/img/cabecera-grabado.webp"
DESTINO_PNG = RAIZ / "public/img/cabecera-grabado.png"

# Radio del desenfoque, en píxeles sobre el original de 1600 px. Con 3 el trazo
# sale de lápiz y se vuelve ruido al reducir; con 12 queda de grabado y aguanta
# el reescalado a cualquier ancho de cabecera.
RADIO = 12
# Cuánto se amplifica la resta antes de recortarla. Por debajo de 3 el dibujo no
# llega a verse al 14 % de tinta que tolera el texto encima.
GANANCIA = 3.0
# Marino de la facultad (navy-900), el mismo token que usa el titular.
TINTA = (0x17, 0x33, 0x5C)
# El grabado se pinta entre el 14 % y el 55 % de tinta, así que no necesita los
# 1600 px del original: a 1200 pesa la mitad y nadie distingue la diferencia.
ANCHO = 1200
# Escalones del canal alfa. El PNG comprime por filas iguales, y redondear el
# alfa a 12 niveles lo baja de 420 a 147 KB. El salto entre escalones es de
# 21/255, que al 55 % de opacidad son 4 niveles de los 255 del compuesto: por
# debajo de lo que distingue el ojo, y eso en la zona de más tinta.
ESCALONES = 12


def graba(origen: pathlib.Path) -> Image.Image:
    gris = Image.open(origen).convert("L")
    borroso = gris.filter(ImageFilter.GaussianBlur(RADIO))

    plano, desenfocado = gris.load(), borroso.load()
    alfa = Image.new("L", gris.size)
    canal = alfa.load()

    for y in range(gris.height):
        for x in range(gris.width):
            # Solo la parte que oscurece: lo que aclara no es tinta.
            oscurece = max(0, desenfocado[x, y] - plano[x, y])
            canal[x, y] = min(255, round(oscurece * GANANCIA))

    if alfa.width != ANCHO:
        alfa = alfa.resize((ANCHO, round(alfa.height * ANCHO / alfa.width)), Image.LANCZOS)

    salto = 255 // ESCALONES
    alfa = alfa.point([min(255, round(v / 255 * ESCALONES) * salto) for v in range(256)])

    # El color va plano en los tres canales —la tinta es siempre el mismo
    # marino— y eso es justo lo que deja al PNG comprimirlos a nada.
    grabado = Image.new("RGBA", alfa.size, (*TINTA, 0))
    grabado.putalpha(alfa)

    return grabado


def main() -> int:
    opciones = argparse.ArgumentParser(description=__doc__)
    opciones.add_argument("--escribir", action="store_true", help="guarda el PNG")
    args = opciones.parse_args()

    if not ORIGEN.is_file():
        print(f"No está la ilustración de origen: {ORIGEN}", file=sys.stderr)
        return 1

    grabado = graba(ORIGEN)
    alfa = list(grabado.getchannel("A").tobytes())
    print(f"{grabado.width}x{grabado.height}, {sum(1 for v in alfa if v > 8) * 100 // len(alfa)} % de la superficie lleva tinta.")

    if not args.escribir:
        print("En seco. Repite con --escribir para guardarlo.")
        return 0

    grabado.save(DESTINO_WEBP, quality=78, method=6)
    grabado.save(DESTINO_PNG, optimize=True)
    for destino in (DESTINO_WEBP, DESTINO_PNG):
        print(f"{destino.relative_to(RAIZ)}  {destino.stat().st_size // 1024} KB")

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
