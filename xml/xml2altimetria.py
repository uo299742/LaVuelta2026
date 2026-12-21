# xml2altimetria.py
# -*- coding: utf-8 -*-

import math
import xml.etree.ElementTree as ET


class Svg(object):
    """
    Genera archivos SVG
    """

    def __init__(self):

        self.raiz = ET.Element(
            'svg',
            xmlns="http://www.w3.org/2000/svg",
            version="1.1",
            width="1200",
            height="700"
        )

    def addLine(
            self,
            x1,
            y1,
            x2,
            y2,
            stroke,
            strokeWidth,
            discontinua=False):

        atributos = {
            'x1': str(x1),
            'y1': str(y1),
            'x2': str(x2),
            'y2': str(y2),
            'stroke': stroke,
            'stroke-width': str(strokeWidth)
        }

        if discontinua:
            atributos['stroke-dasharray'] = "4,3"

        ET.SubElement(
            self.raiz,
            'line',
            atributos
        )

    def addPolyline(
            self,
            points,
            stroke,
            strokeWidth,
            fill):

        ET.SubElement(
            self.raiz,
            'polyline',
            {
                'points': points,
                'stroke': stroke,
                'stroke-width': str(strokeWidth),
                'fill': fill
            }
        )

    def addCircle(
            self,
            cx,
            cy,
            radio,
            fill):

        ET.SubElement(
            self.raiz,
            'circle',
            {
                'cx': str(cx),
                'cy': str(cy),
                'r': str(radio),
                'fill': fill
            }
        )

    def addText(
            self,
            texto,
            x,
            y,
            tamanoFuente=16,
            alineacion="start",
            color="black",
            anguloRotacion=None):

        atributos = {
            'x': str(x),
            'y': str(y),
            'font-size': str(tamanoFuente),
            'text-anchor': alineacion,
            'fill': color
        }

        if anguloRotacion is not None:
            atributos['transform'] = (
                "rotate(" + str(anguloRotacion)
                + " " + str(x) + " " + str(y) + ")"
            )

        ET.SubElement(
            self.raiz,
            'text',
            atributos
        ).text = texto

    def escribir(self, nombreArchivoSVG):

        arbol = ET.ElementTree(
            self.raiz
        )

        ET.indent(arbol)

        arbol.write(
            nombreArchivoSVG,
            encoding='utf-8',
            xml_declaration=True
        )


class Xml2Altimetria(object):

    # Límites del área de dibujo (en el lienzo de 1200x700)
    MARGEN_IZQUIERDO = 50
    MARGEN_DERECHO = 1150
    EJE_Y_ARRIBA = 50
    EJE_X_ABAJO = 600
    MARGEN_SUPERIOR_CURVA = 100
    MARGEN_INFERIOR_CURVA = 550

    def __init__(self, archivoXML):

        self.archivoXML = archivoXML

        self.ns = {
            "u": "http://www.uniovi.es"
        }

    def leerXML(self):

        self.arbol = ET.parse(
            self.archivoXML
        )

        self.raiz = self.arbol.getroot()

    def calcularPasoEjes(self, valorMaximo, divisionesObjetivo):
        """
        Calcula un paso "redondo" (1, 2 o 5 por una potencia de 10)
        para que las marcas de los ejes no salgan con decimales raros
        """

        if valorMaximo <= 0:
            return 1

        pasoBruto = valorMaximo / divisionesObjetivo

        exponente = math.floor(
            math.log10(pasoBruto)
        )

        base = 10 ** exponente

        for multiplo in (1, 2, 5, 10):

            paso = multiplo * base

            if paso >= pasoBruto:
                return paso

        return pasoBruto

    def leerHitos(self):

        hitos = []

        for hito in self.raiz.findall(".//u:hito", self.ns):

            nombre = hito.find(
                "u:nombre",
                self.ns
            ).text

            tipo = hito.get(
                "tipo",
                ""
            )

            distancia = float(
                hito.find(
                    "u:distancia",
                    self.ns
                ).text
            )

            altitud = float(
                hito.find(
                    "u:coordenadas/u:altitud",
                    self.ns
                ).text
            )

            hitos.append(
                {
                    "nombre": nombre,
                    "tipo": tipo,
                    "distancia": distancia,
                    "altitud": altitud
                }
            )

        return hitos

    def generarSVG(self):

        self.leerXML()

        datos = []

        altitudSalida = float(
            self.raiz.find(
                ".//u:coordenadasSalida/u:altitud",
                self.ns
            ).text
        )

        datos.append(
            (0.0, altitudSalida)
        )

        puntos = self.raiz.findall(
            ".//u:puntosAnonimos/u:punto",
            self.ns
        )

        puntosConNombre = []

        for punto in puntos:

            distancia = float(
                punto.find(
                    "u:distancia",
                    self.ns
                ).text
            )

            altitud = float(
                punto.find(
                    "u:coordenadas/u:altitud",
                    self.ns
                ).text
            )

            datos.append(
                (distancia, altitud)
            )

            # Los puntos anónimos pueden tener nombre (localidades del libro de ruta)
            nombrePunto = punto.find(
                "u:nombre",
                self.ns
            )

            if nombrePunto is not None:

                puntosConNombre.append(
                    {
                        "nombre": nombrePunto.text,
                        "distancia": distancia,
                        "altitud": altitud
                    }
                )

        hitos = self.leerHitos()

        for hito in hitos:

            datos.append(
                (hito["distancia"], hito["altitud"])
            )

        longitudEtapa = float(
            self.raiz.find(
                ".//u:longitudEtapa",
                self.ns
            ).text
        )

        altitudMeta = float(
            self.raiz.find(
                ".//u:coordenadasMeta/u:altitud",
                self.ns
            ).text
        )

        datos.append(
            (
                longitudEtapa,
                altitudMeta
            )
        )

        datos.sort(
            key=lambda x: x[0]
        )

        distanciaMax = max(
            punto[0]
            for punto in datos
        )

        altitudMax = max(
            punto[1]
            for punto in datos
        )

        altitudMin = min(
            punto[1]
            for punto in datos
        )

        # Funciones de transformación de coordenadas reales a píxeles del SVG,
        # reutilizadas tanto para la curva como para los ejes y los hitos
        def x_a_pixel(distancia):
            return self.MARGEN_IZQUIERDO + (
                distancia * (self.MARGEN_DERECHO - self.MARGEN_IZQUIERDO)
                / distanciaMax
            )

        def altitud_a_pixel(altitud):
            return self.MARGEN_INFERIOR_CURVA - (
                (altitud - altitudMin)
                * (self.MARGEN_INFERIOR_CURVA - self.MARGEN_SUPERIOR_CURVA)
                / (altitudMax - altitudMin)
            )

        svg = Svg()

        # --- Rejilla y marcas del eje X (distancia en km) ---

        pasoX = self.calcularPasoEjes(
            distanciaMax,
            8
        )

        valorX = 0.0

        while valorX <= distanciaMax:

            x = x_a_pixel(valorX)

            svg.addLine(
                x,
                self.EJE_Y_ARRIBA,
                x,
                self.EJE_X_ABAJO,
                "lightgray",
                1,
                discontinua=True
            )

            svg.addLine(
                x,
                self.EJE_X_ABAJO,
                x,
                self.EJE_X_ABAJO + 6,
                "black",
                1
            )

            svg.addText(
                str(round(valorX)),
                x,
                self.EJE_X_ABAJO + 22,
                tamanoFuente=13,
                alineacion="middle"
            )

            valorX += pasoX

        svg.addText(
            "Distancia (km)",
            (self.MARGEN_IZQUIERDO + self.MARGEN_DERECHO) / 2,
            self.EJE_X_ABAJO + 50,
            tamanoFuente=15,
            alineacion="middle"
        )

        # --- Rejilla y marcas del eje Y (altitud en m) ---

        rangoAltitud = altitudMax - altitudMin

        pasoY = self.calcularPasoEjes(
            rangoAltitud,
            6
        )

        valorY = math.ceil(altitudMin / pasoY) * pasoY

        while valorY <= altitudMax:

            y = altitud_a_pixel(valorY)

            svg.addLine(
                self.MARGEN_IZQUIERDO,
                y,
                self.MARGEN_DERECHO,
                y,
                "lightgray",
                1,
                discontinua=True
            )

            svg.addLine(
                self.MARGEN_IZQUIERDO - 6,
                y,
                self.MARGEN_IZQUIERDO,
                y,
                "black",
                1
            )

            svg.addText(
                str(round(valorY)),
                self.MARGEN_IZQUIERDO - 10,
                y + 4,
                tamanoFuente=13,
                alineacion="end"
            )

            valorY += pasoY

        svg.addText(
            "Altitud (m)",
            20,
            (self.EJE_Y_ARRIBA + self.EJE_X_ABAJO) / 2,
            tamanoFuente=15,
            alineacion="middle",
            anguloRotacion=-90
        )

        # --- Ejes principales (encima de la rejilla) ---

        svg.addLine(
            self.MARGEN_IZQUIERDO,
            self.EJE_X_ABAJO,
            self.MARGEN_DERECHO,
            self.EJE_X_ABAJO,
            "black",
            2
        )

        svg.addLine(
            self.MARGEN_IZQUIERDO,
            self.EJE_Y_ARRIBA,
            self.MARGEN_IZQUIERDO,
            self.EJE_X_ABAJO,
            "black",
            2
        )

        # --- Curva de altimetría ---

        polyline = ""

        for distancia, altitud in datos:

            x = x_a_pixel(distancia)
            y = altitud_a_pixel(altitud)

            polyline += (
                str(x)
                + ","
                + str(y)
                + " "
            )

        svg.addPolyline(
            polyline,
            "red",
            3,
            "none"
        )

        # --- Hitos: puertos de montaña, sprints y otros puntos destacados ---

        for hito in hitos:

            x = x_a_pixel(hito["distancia"])
            y = altitud_a_pixel(hito["altitud"])

            esPuerto = "Puerto" in hito["tipo"]

            colorHito = "sienna" if esPuerto else "seagreen"
            marcador = "▲" if esPuerto else "●"

            svg.addLine(
                x,
                y,
                x,
                y - 18,
                colorHito,
                1,
                discontinua=True
            )

            svg.addCircle(
                x,
                y,
                4,
                colorHito
            )

            svg.addText(
                marcador + " " + hito["nombre"]
                + " (" + str(round(hito["altitud"])) + " m)",
                x,
                y - 23,
                tamanoFuente=12,
                alineacion="middle",
                color=colorHito,
                anguloRotacion=-30
            )

        # --- Puntos anónimos con nombre (localidades por las que pasa la etapa) ---

        for punto in puntosConNombre:

            x = x_a_pixel(punto["distancia"])
            y = altitud_a_pixel(punto["altitud"])

            svg.addLine(
                x,
                y,
                x,
                y - 18,
                "goldenrod",
                1,
                discontinua=True
            )

            svg.addCircle(
                x,
                y,
                4,
                "goldenrod"
            )

            svg.addText(
                punto["nombre"]
                + " (" + str(round(punto["altitud"])) + " m)",
                x,
                y - 23,
                tamanoFuente=12,
                alineacion="middle",
                color="goldenrod",
                anguloRotacion=-30
            )

        # --- Título de la etapa ---

        nombreEtapa = self.raiz.find(
            ".//u:nombre",
            self.ns
        ).text

        svg.addText(
            nombreEtapa,
            (self.MARGEN_IZQUIERDO + self.MARGEN_DERECHO) / 2,
            30,
            tamanoFuente=20,
            alineacion="middle"
        )

        svg.escribir(
            "altimetria.svg"
        )

        print(
            "Creado el archivo altimetria.svg"
        )


def main():

    programa = Xml2Altimetria(
        "etapaEsquema.xml"
    )

    programa.generarSVG()


if __name__ == "__main__":
    main()
