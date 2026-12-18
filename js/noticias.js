"use strict";

class Noticias {

    constructor() {
        this.busqueda = "Vuelta España RED BULL BORA HANSGROHE";
        this.url = "https://api.thenewsapi.com/v1/news/all";
        this.apiToken = "TiHenmyQYD1Nu2mYifsycUV0WvFglAQQrwRkKFF6";

        this.buscar()
            .then((datos) => this.procesarInformacion(datos))
            .catch((error) => {
                const parrafo = document.createElement("p");
                parrafo.textContent = "Error al obtener las noticias: " + error.message;
                document.querySelector("main").appendChild(parrafo);
            });
    }

    async buscar() {

        const url = `${this.url}?api_token=${this.apiToken}&search=${encodeURIComponent(this.busqueda)}&language=es&limit=3`;

        const respuesta = await fetch(url);
        if (!respuesta.ok) throw new Error("No se pudieron obtener las noticias");
        const datos = await respuesta.json();
        return datos;

    }

    procesarInformacion(datos) {

        this.noticias = datos.data.map((noticia) => ({
            titular: noticia.title,
            entradilla: noticia.description,
            fuente: noticia.url
        }));

        this.mostrarNoticias();

    }

    mostrarNoticias() {

        const $seccion = $("<section></section>").append(
            $("<h2></h2>").text("Noticias")
        );

        this.noticias.forEach((noticia) => {

            const $articulo = $("<article></article>").append(
                $("<h3></h3>").text(noticia.titular),
                $("<p></p>").text(noticia.entradilla),
                $("<a></a>")
                    .attr("href", noticia.fuente)
                    .attr("target", "_blank")
                    .attr("rel", "noopener")
                    .text("Leer la noticia completa")
            );

            $seccion.append($articulo);

        });

        $("main").append($seccion);

    }

}

const noticias = new Noticias();
