# xml2kml.py
# -*- coding: utf-8 -*-

import xml.etree.ElementTree as ET


class Kml(object):

    def __init__(self):
        self.raiz = ET.Element(
            "kml",
            xmlns="http://www.opengis.net/kml/2.2"
        )

        self.doc = ET.SubElement(
            self.raiz,
            "Document"
        )
        self.crearEstilos()

    def crearEstilos(self):

        colores = {
            "rojo": "ff0000ff",
            "verde": "ff00ff00",
            "azul": "ffff0000",
            "amarillo": "ff00ffff"
        }

        for nombre, color in colores.items():
            estilo = ET.SubElement(
                self.doc,
                "Style",
                id=nombre
            )
            iconStyle = ET.SubElement(
                estilo,
                "IconStyle"
            )
            ET.SubElement(
                iconStyle,
                "color"
            ).text = color

    def addPlacemark(
            self,
            nombre,
            descripcion,
            longitud,
            latitud,
            altitud,
            modoAltitud,
            estilo):

        pm = ET.SubElement(
            self.doc,
            "Placemark"
        )

        ET.SubElement(
            pm,
            "name"
        ).text = nombre

        ET.SubElement(
            pm,
            "description"
        ).text = descripcion
        ET.SubElement(
            pm,
            "styleUrl"
        ).text = "#" + estilo
        punto = ET.SubElement(
            pm,
            "Point"
        )
        ET.SubElement(
            punto,
            "coordinates"
        ).text = (
            str(longitud)
            + ","
            + str(latitud)
            + ","
            + str(altitud)
        )
        ET.SubElement(
            punto,
            "altitudeMode"
        ).text = modoAltitud

    def addLineString(
            self,
            nombre,
            extrude,
            tesela,
            listaCoordenadas,
            modoAltitud,
            color,
            ancho):

        ET.SubElement(
            self.doc,
            "name"
        ).text = nombre

        pm = ET.SubElement(
            self.doc,
            "Placemark"
        )

        ls = ET.SubElement(
            pm,
            "LineString"
        )

        ET.SubElement(
            ls,
            "extrude"
        ).text = extrude

        ET.SubElement(
            ls,
            "tessellation"
        ).text = tesela

        ET.SubElement(
            ls,
            "coordinates"
        ).text = listaCoordenadas

        ET.SubElement(
            ls,
            "altitudeMode"
        ).text = modoAltitud

        estilo = ET.SubElement(
            pm,
            "Style"
        )

        linea = ET.SubElement(
            estilo,
            "LineStyle"
        )

        ET.SubElement(
            linea,
            "color"
        ).text = color

        ET.SubElement(
            linea,
            "width"
        ).text = ancho

    def escribir(self, nombreArchivoKML):

        arbol = ET.ElementTree(
            self.raiz
        )

        ET.indent(arbol)

        arbol.write(
            nombreArchivoKML,
            encoding="utf-8",
            xml_declaration=True
        )


class Xml2Kml(object):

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

    def generarKML(self):

        self.leerXML()

        nuevoKML = Kml()

        ciudadInicio = self.raiz.find(
            ".//u:ciudadInicio",
            self.ns
        ).text

        longitudSalida = self.raiz.find(
            ".//u:coordenadasSalida/u:longitud",
            self.ns
        ).text

        latitudSalida = self.raiz.find(
            ".//u:coordenadasSalida/u:latitud",
            self.ns
        ).text

        nuevoKML.addPlacemark(
            ciudadInicio,
            "Salida",
            longitudSalida,
            latitudSalida,
            0.0,
            "relativeToGround",
            "rojo"
        )

        ciudadFin = self.raiz.find(
            ".//u:ciudadFin",
            self.ns
        ).text

        longitudMeta = self.raiz.find(
            ".//u:coordenadasMeta/u:longitud",
            self.ns
        ).text

        latitudMeta = self.raiz.find(
            ".//u:coordenadasMeta/u:latitud",
            self.ns
        ).text

        nuevoKML.addPlacemark(
            ciudadFin,
            "Meta",
            longitudMeta,
            latitudMeta,
            0.0,
            "relativeToGround",
            "rojo"
        )

        hitos = self.raiz.findall(
            ".//u:hito",
            self.ns
        )

        for hito in hitos:

            nombre = hito.find(
                "u:nombre",
                self.ns
            ).text

            tipo = hito.attrib["tipo"]

            longitud = hito.find(
                "u:coordenadas/u:longitud",
                self.ns
            ).text

            latitud = hito.find(
                "u:coordenadas/u:latitud",
                self.ns
            ).text

            estilo = "verde"

            if "Sprint" in tipo:
                estilo = "azul"

            nuevoKML.addPlacemark(
                nombre,
                tipo,
                longitud,
                latitud,
                0.0,
                "relativeToGround",
                estilo
            )

        coordenadas = []

        coordenadas.append(
            (
                0,
                longitudSalida,
                latitudSalida
            )
        )

        puntos = self.raiz.findall(
            ".//u:puntosAnonimos/u:punto",
            self.ns
        )

        for punto in puntos:

            distancia = float(
                punto.find(
                    "u:distancia",
                    self.ns
                ).text
            )

            longitud = punto.find(
                "u:coordenadas/u:longitud",
                self.ns
            ).text

            latitud = punto.find(
                "u:coordenadas/u:latitud",
                self.ns
            ).text

            nuevoKML.addPlacemark(
                "Punto anonimo",
                str(distancia) + " km",
                longitud,
                latitud,
                0.0,
                "relativeToGround",
                "amarillo"
            )

            coordenadas.append(
                (
                    distancia,
                    longitud,
                    latitud
                )
            )

        for hito in hitos:

            distancia = float(
                hito.find(
                    "u:distancia",
                    self.ns
                ).text
            )

            longitud = hito.find(
                "u:coordenadas/u:longitud",
                self.ns
            ).text

            latitud = hito.find(
                "u:coordenadas/u:latitud",
                self.ns
            ).text

            coordenadas.append(
                (
                    distancia,
                    longitud,
                    latitud
                )
            )

        longitudEtapa = float(
            self.raiz.find(
                ".//u:longitudEtapa",
                self.ns
            ).text
        )

        coordenadas.append(
            (
                longitudEtapa,
                longitudMeta,
                latitudMeta
            )
        )

        coordenadas.sort(
            key=lambda x: x[0]
        )

        cadena = ""
        for punto in coordenadas:

            cadena += (
                punto[1]
                + ","
                + punto[2]
                + ",0\n"
            )

        nuevoKML.addLineString(
            "Ruta etapa 10",
            "1",
            "1",
            cadena,
            "relativeToGround",
            "#ff0000ff",
            "5"
        )
        nuevoKML.escribir(
            "etapa.kml"
        )

        print("Creado el archivo etapa.kml")


def main():

    programa = Xml2Kml(
        "etapaEsquema.xml"
    )

    programa.generarKML()


if __name__ == "__main__":
    main()