"use strict";

class Ciudad {

    constructor(nombre, pais, gentilicio) {
        this.nombre = nombre;
        this.pais = pais;
        this.gentilicio = gentilicio;

        this.apikey = "81ff523d44e334b51bc1164989a2b7d5";
        this.tipo = "&mode=xml";
        this.unidades = "&units=metric";
        this.idioma = "&lang=es";
        this.url = "https://api.openweathermap.org/data/2.5/weather?q=" + this.nombre + ",ES" + this.tipo + this.unidades + this.idioma + "&APPID=" + this.apikey;

        this.getMeteorologia();
    }

    getMeteorologia() {

        $.ajax({
            dataType: "xml",
            url: this.url,
            method: "GET",
            success: (datos) => {
                this.procesarXML(datos);
            },
            error: () => {
                const parrafo = document.createElement("p");
                parrafo.textContent = "¡Tenemos problemas! No se pueden obtener los datos de OpenWeatherMap";
                document.querySelector("main h2").insertAdjacentElement("afterend", parrafo);
            }
        });

    }

    procesarXML(datos) {

        this.temperatura = $("temperature", datos).attr("value");
        this.sensacionTermica = $("feels_like", datos).attr("value");
        this.humedad = $("humidity", datos).attr("value");
        this.presion = $("pressure", datos).attr("value");
        this.velocidadViento = $("speed", datos).attr("value");
        this.direccionViento = $("direction", datos).attr("name");
        this.icono = $("weather", datos).attr("icon");

        // OpenWeatherMap da las horas en UTC: se pasan a la hora local
        const minutosZonaHoraria = new Date().getTimezoneOffset();
        const amanecer = $("sun", datos).attr("rise");
        const amanecerMiliSeg1970 = Date.parse(amanecer) - minutosZonaHoraria * 60 * 1000;
        this.salidaSol = (new Date(amanecerMiliSeg1970)).toLocaleTimeString("es-ES");
        const oscurecer = $("sun", datos).attr("set");
        const oscurecerMiliSeg1970 = Date.parse(oscurecer) - minutosZonaHoraria * 60 * 1000;
        this.puestaSol = (new Date(oscurecerMiliSeg1970)).toLocaleTimeString("es-ES");

        this.mostrarMeteorologia();

    }

    mostrarMeteorologia() {

        const hoy = new Date();

        const fecha =
            String(hoy.getDate()).padStart(2, "0") + "/" +
            String(hoy.getMonth() + 1).padStart(2, "0") + "/" +
            hoy.getFullYear();

        const seccion = document.createElement("section");

        const titulo = document.createElement("h3");
        titulo.textContent = "El tiempo meteorológico hoy (" + fecha + ")";
        seccion.appendChild(titulo);

        const icono = document.createElement("img");
        icono.src = "https://openweathermap.org/img/wn/" + this.icono + "@2x.png";
        icono.alt = "Icono de las condiciones meteorológicas actuales en " + this.nombre;
        seccion.appendChild(icono);

        const lista = document.createElement("ul");

        lista.insertAdjacentHTML(
            "beforeend",
            "<li>Temperatura actual: " + this.temperatura + " °C</li>" +
            "<li>Sensación térmica: " + this.sensacionTermica + " °C</li>" +
            "<li>Humedad: " + this.humedad + " %</li>" +
            "<li>Presión atmosférica: " + this.presion + " hPa</li>" +
            "<li>Viento: " + this.velocidadViento + " m/s, dirección " + this.direccionViento + "</li>" +
            "<li>Salida del sol: " + this.salidaSol + "</li>" +
            "<li>Puesta del sol: " + this.puestaSol + "</li>"
        );

        seccion.appendChild(lista);

        document
            .querySelector("main h2")
            .insertAdjacentElement("afterend", seccion);

    }

}

const ciudad = new Ciudad("Alcaraz", "España", "alcaraceño");
