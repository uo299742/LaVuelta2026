"use strict";

class Carrusel {

    constructor() {

        this.busqueda ="Vuelta España";

        this.actual = 0;

        this.maximo = 4;

        this.fotos = [];

        this.getFotografias();
    }

    getFotografias() {

        const flickrAPI = "https://api.flickr.com/services/feeds/photos_public.gne?jsoncallback=?";

        $.getJSON(
            flickrAPI,
            {
                tags: this.busqueda,
                tagmode: "any",
                format: "json"
            }
        )
        .done((datos) => {

            this.procesarJSONFotografias(
                datos
            );

        });

    }

    procesarJSONFotografias(datos) {

        console.log(datos);
        console.log(datos.items.length);

        this.fotos = [];

        for (
            let i = 0;
            i < Math.min(datos.items.length,this.maximo + 1);
            i++
        ) {

            this.fotos.push(
                datos.items[i].media.m.replace("_m.jpg", "_z.jpg")
            );
        }

        this.mostrarFotografias();

    }

    mostrarFotografias() {

        this.$imagen = $("<img />")
            .attr("src", this.fotos[this.actual])
            .attr("alt", "Fotografía obtenida desde Flickr");

        const $articulo = $("<article></article>").append(
            $("<h2></h2>").text("Instantáneas de LaVuelta"),
            this.$imagen
        );

        $("main > h2").after($articulo);

        setInterval(this.cambiarFotografia.bind(this), 3000);
    }

    cambiarFotografia() {
        this.actual++;

        if (this.actual > this.maximo) {
            this.actual = 0;
        }
        this.$imagen.attr("src", this.fotos[this.actual]);
    }
}
const carrusel = new Carrusel();