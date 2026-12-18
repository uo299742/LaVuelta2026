"use strict";

class Etapa {

    #xml; // Atributo privado con el contenido de etapaEsquema.xml

    constructor() {

        this.entrada = document.querySelector("#archivoXML");

        this.entrada.addEventListener("change", (evento) => this.cargarArchivo(evento));

    }

    cargarArchivo(evento) {

        const archivo = evento.target.files[0];

        const lector = new FileReader();

        lector.onload = () => {
            // La propiedad "result" contiene el texto del archivo cuando termina la lectura
            this.#xml = $.parseXML(lector.result);

            this.procesarXML();
        };

        lector.readAsText(archivo);

    }

    procesarXML() {

        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();

        const cargadorKML = new CargadorKML("xml/etapa.kml");
        cargadorKML.leerArchivoKML();

        this.limpiarSelector();

    }

    actualizarTitulo() {

        const $xml = $(this.#xml);

        const numeroEtapa = $xml.find("numero").text();
        const salidaEtapa = $xml.find("ciudadInicio").text();
        const metaEtapa = $xml.find("ciudadFin").text();
        const fechaEtapa = $xml.find("fecha").text();

        document.querySelector("main h2").textContent =
            "Etapa " + numeroEtapa + ": " + salidaEtapa + " a " + metaEtapa + " (" + fechaEtapa + ")";

    }

    generarInformacionGeneral() {

        const $xml = $(this.#xml);

        const seccion = document.createElement("section");

        const titulo = document.createElement("h3");
        titulo.textContent = "Datos";
        seccion.appendChild(titulo);

        const longitud = $xml.find("longitudEtapa").text();
        const unidadLongitud = $xml.find("longitudEtapa").attr("unidad");
        const desnivel = $xml.find("desnivel").text();
        const unidadDesnivel = $xml.find("desnivel").attr("unidad");
        const tiempoGanador = $xml.find("tiempoGanador").text();

        const coordenadasSalida = $xml.find("coordenadasSalida");
        const latitudSalida = coordenadasSalida.find("latitud").text();
        const longitudSalida = coordenadasSalida.find("longitud").text();

        const coordenadasMeta = $xml.find("coordenadasMeta");
        const latitudMeta = coordenadasMeta.find("latitud").text();
        const longitudMeta = coordenadasMeta.find("longitud").text();

        const lista = document.createElement("ul");

        lista.insertAdjacentHTML(
            "beforeend",
            "<li>Longitud de la etapa: " + longitud + " " + unidadLongitud + "</li>" +
            "<li>Desnivel: " + desnivel + " " + unidadDesnivel + "</li>" +
            "<li>Tiempo del ganador: " + tiempoGanador + "</li>" +
            "<li>Coordenadas de la salida: " + latitudSalida + "°, " + longitudSalida + "°</li>" +
            "<li>Coordenadas de la meta: " + latitudMeta + "°, " + longitudMeta + "°</li>"
        );

        seccion.appendChild(lista);

        const tituloReferencias = document.createElement("h4");
        tituloReferencias.textContent = "Referencias";
        seccion.appendChild(tituloReferencias);

        const listaReferencias = document.createElement("ul");

        $xml.find("referencia").each((indice, referencia) => {

            const url = $(referencia).text();

            const item = document.createElement("li");
            const enlace = document.createElement("a");
            enlace.href = url;
            enlace.target = "_blank";
            enlace.textContent = url;

            item.appendChild(enlace);
            listaReferencias.appendChild(item);

        });

        seccion.appendChild(listaReferencias);

        document.querySelector("main").appendChild(seccion);

    }

    generarClasificaciones() {

        const $xml = $(this.#xml);

        const seccion = document.createElement("section");

        const titulo = document.createElement("h3");
        titulo.textContent = "Clasificaciones";
        seccion.appendChild(titulo);

        const clasificaciones = [
            { etiqueta: "Clasificación de la etapa", selector: "clasificacionEtapa" },
            { etiqueta: "Clasificación general", selector: "clasificacionGeneral" },
            { etiqueta: "Clasificación por equipos", selector: "clasificacionEquipos" }
        ];

        clasificaciones.forEach((clasificacion) => {

            const subtitulo = document.createElement("h4");
            subtitulo.textContent = clasificacion.etiqueta;
            seccion.appendChild(subtitulo);

            const lista = document.createElement("ol");

            $xml.find(clasificacion.selector).children().each((indice, elemento) => {

                const $elemento = $(elemento);
                const nombre = $elemento.find("nombreCorredor, nombreEquipo").text();
                const tiempo = $elemento.find("tiempo").text();

                const item = document.createElement("li");
                item.textContent = nombre + " — " + tiempo;
                lista.appendChild(item);

            });

            seccion.appendChild(lista);

        });

        document.querySelector("main").appendChild(seccion);

    }

    generarMultimedia() {

        const $xml = $(this.#xml);

        const seccion = document.createElement("section");

        const titulo = document.createElement("h3");
        titulo.textContent = "Multimedia";
        seccion.appendChild(titulo);

        $xml.find("fotos foto").each((indice, foto) => {

            const imagen = document.createElement("img");
            imagen.src = $(foto).text();
            imagen.alt = "Fotografía de la etapa";
            seccion.appendChild(imagen);

        });

        $xml.find("videos video").each((indice, video) => {

            const elementoVideo = document.createElement("video");
            elementoVideo.controls = true;
            elementoVideo.src = $(video).text();
            seccion.appendChild(elementoVideo);

        });

        $xml.find("podcasts podcast").each((indice, podcast) => {

            const audio = document.createElement("audio");
            audio.controls = true;
            audio.src = $(podcast).text();
            seccion.appendChild(audio);

        });

        document.querySelector("main").appendChild(seccion);

    }

    generarAltimetria() {

        const seccion = document.createElement("section");

        const titulo = document.createElement("h3");
        titulo.textContent = "Altimetría";
        seccion.appendChild(titulo);

        const imagen = document.createElement("img");
        imagen.src = "xml/altimetria.svg";
        imagen.alt = "Gráfico de altimetría de la etapa";
        seccion.appendChild(imagen);

        document.querySelector("main").appendChild(seccion);

    }

    limpiarSelector() {

        document.querySelector("label[for='archivoXML']").remove();
        document.querySelector("#archivoXML").remove();

    }

}

class CargadorKML {

    #ruta_kml; // Atributos privados
    #xml;
    #puntos_kml;
    #salida;

    constructor(ruta_kml) {
        this.#ruta_kml = ruta_kml;
    }

    leerArchivoKML() {

        return fetch(this.#ruta_kml)
            .then((respuesta) => respuesta.text())
            .then((texto) => {

                this.#xml = $.parseXML(texto);

                this.procesarArchivoKML();
                this.insertarCapaKML();

            });

    }

    procesarArchivoKML() {

        const $xml = $(this.#xml);

        const coordenadasLinea = $xml.find("LineString coordinates").text().trim();

        this.#puntos_kml = coordenadasLinea
            .split(/\s+/)
            .map((coordenada) => {
                const [longitud, latitud] = coordenada.split(",");
                return [parseFloat(latitud), parseFloat(longitud)];
            });

        const placemarkSalida = $xml.find("Placemark").filter((indice, placemark) => {
            return $(placemark).find("description").text() === "Salida";
        }).first();

        const coordenadasSalida = placemarkSalida.find("coordinates").text().trim();
        const [longitudSalida, latitudSalida] = coordenadasSalida.split(",");

        this.#salida = [parseFloat(latitudSalida), parseFloat(longitudSalida)];

    }

    insertarCapaKML() {

        const main = document.querySelector("main");
        const seccion = document.createElement("section");
        const titulo = document.createElement("h3");

        titulo.textContent ="Mapa dinámico";
        seccion.appendChild(titulo);

        const contenedorMapa =document.createElement("div");

        seccion.appendChild(contenedorMapa);

        main.appendChild(seccion);

        const mapa =L.map(contenedorMapa).setView(
                this.#salida,11
            );

        L.tileLayer(
            "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
            {
                attribution:
                    "&copy; OpenStreetMap contributors",

                maxZoom: 19
            }).addTo(mapa);

        L.marker(this.#salida).addTo(mapa);

        L.polyline(
            this.#puntos_kml,{ color: "red"}
        ).addTo(mapa);

    }

}

const etapa = new Etapa();
