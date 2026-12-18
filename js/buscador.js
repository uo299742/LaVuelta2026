"use strict";

class Buscador {

    constructor() {
        const lupa = document.querySelector("search label img");
        lupa.addEventListener("click", this.buscar.bind(this));

        const input = document.querySelector("search input");
        input.addEventListener("keypress", (event) => {
            if (event.key === "Enter") {
                this.buscar();
            }
        });
    }

    buscar() {
        this.limpiar_busqueda();

        const resultados = [];
        const input = document.querySelector("search input");
        const texto = input.value;

        if (texto !== "") {
            const regexp = new RegExp(texto, "gi");

            const nodos = document.createTreeWalker(document.querySelector("body"), NodeFilter.SHOW_TEXT);
            let nodo = nodos.nextNode();

            while (nodo !== null) {
                if (regexp.test(nodo.textContent)) {
                    resultados.push(nodo);
                }
                nodo = nodos.nextNode();
            }

            resultados.forEach(nodo => {

            const partes =nodo.textContent.split(new RegExp( `(${texto})`,"gi"));
            nodo.replaceWith(...partes.map((parte, indice) => {
                    if (indice % 2 === 0) {
                        return document.createTextNode(parte);
                    }

                    const marca =document.createElement("mark");
                    marca.textContent = parte;

                    return marca;
                })
            );

});
        }
    }

    limpiar_busqueda() {
        const marcas = document.querySelectorAll("mark");

        marcas.forEach(marca => {
            const texto = document.createTextNode(marca.textContent);
            marca.replaceWith(texto);
        });

        document.body.normalize();
    }
}

const buscador = new Buscador();
