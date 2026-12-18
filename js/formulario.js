"use strict";

class Formulario {

    constructor() {
        this.puntuacion = 0;

        const boton = document.querySelector('form button[type="submit"]');
        boton.addEventListener("click", this.analizar.bind(this));
    }

    analizar(event) {
        event.preventDefault(); // Evita que el formulario se envíe y recargue la página

        this.puntuacion = 0; // Se reinicia en cada envío para no acumular puntos

        const formulario = event.target.closest("form");

        this.dureza = formulario.querySelector('input[name="dureza"]').value;
        this.descripcion = formulario.querySelector('textarea[name="descripcion"]').value;
        this.usuario = formulario.querySelector('input[name="participante"]').value;

        if (formulario.querySelector('input[name="numeroEtapa"]').value === "10") {
            this.puntuacion++;
        }

        if (formulario.querySelector('input[name="fechaEtapa"]').value === "2026-09-01") {
            this.puntuacion++;
        }

        if (formulario.querySelector('select[name="salida"]').value === "Alcaraz") {
            this.puntuacion++;
        }

        if (formulario.querySelector('select[name="meta"]').value === "Elche de la Sierra") {
            this.puntuacion++;
        }

        const tipoEtapaMarcado = formulario.querySelector('input[name="tipoEtapa"]:checked');
        if (tipoEtapaMarcado && tipoEtapaMarcado.value === "Media montaña") {
            this.puntuacion++;
        }

        const hitoMarcado = formulario.querySelector('input[name="hitos"]:checked');
        if (hitoMarcado && hitoMarcado.value === "Puerto de montaña") {
            this.puntuacion++;
        }

        if (formulario.querySelector('input[name="longitud"]').value === "184.7") {
            this.puntuacion++;
        }

        if (formulario.querySelector('input[name="desnivel"]').value === "2991") {
            this.puntuacion++;
        }

        this.calificar();
    }

    calificar() {
        const formulario = document.querySelector("form");

        // Se reutiliza el párrafo del resultado anterior, si existe, para no repetirlo
        let parrafo = formulario.nextElementSibling;
        if (parrafo === null || parrafo.tagName !== "P") {
            parrafo = document.createElement("p");
            formulario.insertAdjacentElement("afterend", parrafo);
        }

        parrafo.textContent = this.usuario + " has obtenido " + this.puntuacion +
            " puntos, la dureza que has asignado a la etapa es " + this.dureza +
            " y tu descripción " + this.descripcion;
    }
}

const formulario = new Formulario();
