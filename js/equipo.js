"use strict";

class Ciclista {

    constructor(dorsal, nombre, apellidos, fechaNacimiento, nacionalidad) {
        this.dorsal = dorsal;
        this.nombre = nombre;
        this.apellidos = apellidos;
        this.fechaNacimiento = fechaNacimiento;
        this.nacionalidad = nacionalidad;
    }

    getNombreCompleto() {
        return this.nombre + " - " + this.apellidos;
    }

    getDorsal() {
        return this.dorsal;
    }

    getInformacionAdicional() {
        return this.fechaNacimiento + ", " + this.nacionalidad;
    }
}

class Equipo{
    
    constructor(nombre, codigoUCI, pais){
        this.nombre = nombre;
        this.codigoUCI = codigoUCI;
        this.pais = pais;
    }

    rellenarAtributos(){
        this.director = "Ralph Denk";
        this.categoria = "UCI WorldTeam";
        this.paginaWeb = "https://www.lavuelta.es/es/equipo/RBH/red-bull-bora-hansgrohe";
    }

    datosBasicos(){
        return this.nombre +" (" +this.codigoUCI +")";
    }

    getPais(){
        return this.pais;
    }

    getInformacionSecundaria(){
        return "<ul>" +"<li>Director: "+ this.director +"</li>" +"<li>Categoría: "+ this.categoria +"</li>" +"</ul>";
    }

    getPaginaWeb(){
        const seccion = document.querySelector("section:first-of-type");
        const parrafo = document.createElement("p");

        parrafo.innerHTML ='<a href="' +this.paginaWeb +'" target="_blank">' + this.paginaWeb +'</a>';

        seccion.appendChild(parrafo);
    }

    async leerEquipo() {
        try {
            const respuesta = await fetch("js/lavuelta.json");
            if (!respuesta.ok) throw new Error("No se encuentra el archivo lavuelta.json");
            const datos = await respuesta.json();

            const equipoEncontrado = datos.equipos.find(equipo => equipo.codigo_uci === this.codigoUCI);

            this.alinearCiclistas(equipoEncontrado.corredores);
            this.mostrarAlineacion();
        } catch (error) {
            const parrafo = document.createElement("p");
            parrafo.textContent = "Error al leer el equipo: " + error.message;
            document.querySelector("section:last-of-type").appendChild(parrafo);
        }
    }

    mostrarAlineacion() {
        const seccion = document.querySelector("section:last-of-type");

        const alineacionOrdenada = [...this.alineacion].sort((a, b) => a.getDorsal() - b.getDorsal());

        alineacionOrdenada.forEach(ciclista => {
            const articulo = document.createElement("article");

            const titulo = document.createElement("h4");
            titulo.textContent = ciclista.getNombreCompleto();

            const imagen = document.createElement("img");
            imagen.src = "multimedia/ciclista-icono.png";
            imagen.alt = "Icono genérico de ciclista";
            imagen.width = 128;
            imagen.height = 128;

            const parrafoDorsal = document.createElement("p");
            parrafoDorsal.textContent = ciclista.getDorsal();

            const parrafoInfo = document.createElement("p");
            parrafoInfo.textContent = ciclista.getInformacionAdicional();

            articulo.appendChild(titulo);
            articulo.appendChild(imagen);
            articulo.appendChild(parrafoDorsal);
            articulo.appendChild(parrafoInfo);

            seccion.appendChild(articulo);
        });
    }

    alinearCiclistas(corredores) {
        this.alineacion = [];

        corredores.forEach(corredor => {
            const ciclista = new Ciclista(
                corredor.dorsal,
                corredor.nombre,
                corredor.apellidos,
                corredor.fecha_nacimiento,
                corredor.nacionalidad
            );

            this.alineacion.push(ciclista);
        });
    }
}

const equipo = new Equipo("Red Bull-BORA-hansgrohe", "RBH", "Alemania");
equipo.rellenarAtributos();

const seccion = document.createElement("section");
const titulo = document.createElement("h3");

titulo.textContent = equipo.datosBasicos()+ " - "+ equipo.getPais();
seccion.appendChild(titulo);
seccion.insertAdjacentHTML("beforeend",equipo.getInformacionSecundaria());

document.querySelector("main h2").insertAdjacentElement("afterend",seccion);
equipo.getPaginaWeb();
equipo.leerEquipo();