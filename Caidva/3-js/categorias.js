document.addEventListener("DOMContentLoaded", () => {
    const formularioCategoria = document.getElementById("form-categoria");
    const inputCategoria = document.getElementById("nombre-categoria");
    const buscarCategoria = document.getElementById("buscar-categoria");
    const listaCategorias = document.getElementById("lista-categorias");
    const mensajeCategoria = document.getElementById("mensaje-categoria");
    const resultadoCategorias = document.getElementById("resultado-categorias");

    const API_OBTENER = "../4-backend/obtener_categorias.php";
    const API_GUARDAR = "../4-backend/guardar_categoria.php";
    const API_EDITAR = "../4-backend/editar_categoria.php";
    const API_ELIMINAR = "../4-backend/eliminar_categoria.php";

    let categorias = [];

    function escaparHTML(valor) {
        return String(valor ?? "").replace(/[&<>"']/g, caracter => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        })[caracter]);
    }

    function mostrarMensaje(texto, error = false) {
        mensajeCategoria.textContent = texto;
        mensajeCategoria.style.color = error ? "#B42318" : "#087443";
    }

    async function respuestaJSON(respuesta) {
        const datos = await respuesta.json();

        if (!respuesta.ok || !datos.success) {
            throw new Error(datos.error || "Ocurrió un error.");
        }

        return datos;
    }

    function mostrarCategorias() {
        const busqueda = buscarCategoria.value.toLowerCase().trim();

        const filtradas = categorias.filter(categoria =>
            String(categoria.nombre_categoria ?? "")
                .toLowerCase()
                .includes(busqueda)
        );

        resultadoCategorias.textContent =
            `Se encontraron ${filtradas.length} categorías.`;

        if (filtradas.length === 0) {
            listaCategorias.innerHTML =
                '<li class="empty">No hay categorías para mostrar.</li>';
            return;
        }

        listaCategorias.innerHTML = filtradas.map(categoria => `
            <li class="category-item">
                <div class="category-info">
                    <strong>${escaparHTML(categoria.nombre_categoria)}</strong>
                    <p>${escaparHTML(categoria.descripcion || "Sin descripción")}</p>
                </div>

                <div class="category-actions">
                    <button type="button"
                        class="btn-edit"
                        data-action="editar"
                        data-id="${Number(categoria.id_categoria)}">
                        Editar
                    </button>

                    <button type="button"
                        class="btn-delete"
                        data-action="eliminar"
                        data-id="${Number(categoria.id_categoria)}">
                        Eliminar
                    </button>
                </div>
            </li>
        `).join("");
    }

    async function cargarCategorias() {
        listaCategorias.innerHTML =
            '<li class="empty">Cargando categorías...</li>';

        try {
            const respuesta = await fetch(API_OBTENER, {
                method: "GET",
                credentials: "same-origin",
                headers: { "Accept": "application/json" }
            });

            const datos = await respuestaJSON(respuesta);

            categorias = Array.isArray(datos.categorias)
                ? datos.categorias
                : [];

            mostrarCategorias();

        } catch (error) {
            console.error("Error al cargar categorías:", error);

            listaCategorias.innerHTML =
                '<li class="empty">No se pudieron cargar las categorías.</li>';

            resultadoCategorias.textContent = "Error al consultar las categorías.";
        }
    }

    formularioCategoria.addEventListener("submit", async event => {
        event.preventDefault();

        const nombre = inputCategoria.value.trim();

        if (!nombre) {
            mostrarMensaje("Escribe el nombre de la categoría.", true);
            return;
        }

        try {
            const respuesta = await fetch(API_GUARDAR, {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json"
                },
                body: JSON.stringify({
                    nombre_categoria: nombre
                })
            });

            const datos = await respuestaJSON(respuesta);

            mostrarMensaje(datos.message || "Categoría registrada correctamente.");
            formularioCategoria.reset();

            await cargarCategorias();

        } catch (error) {
            mostrarMensaje(error.message, true);
        }
    });

    listaCategorias.addEventListener("click", async event => {
        const boton = event.target.closest("button[data-action]");

        if (!boton) return;

        const id = Number(boton.dataset.id);
        const accion = boton.dataset.action;

        const categoria = categorias.find(item =>
            Number(item.id_categoria) === id
        );

        if (!categoria) return;

        if (accion === "editar") {
            const nuevoNombre = prompt(
                "Escribe el nuevo nombre de la categoría:",
                categoria.nombre_categoria
            );

            if (nuevoNombre === null) return;

            const nombre = nuevoNombre.trim();

            if (!nombre) {
                mostrarMensaje("El nombre no puede estar vacío.", true);
                return;
            }

            const nuevaDescripcion = prompt(
                "Escribe la descripción de la categoría:",
                categoria.descripcion || ""
            );

            if (nuevaDescripcion === null) return;

            try {
                const respuesta = await fetch(API_EDITAR, {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json"
                    },
                    body: JSON.stringify({
                        id_categoria: id,
                        nombre_categoria: nombre,
                        descripcion: nuevaDescripcion.trim()
                    })
                });

                const datos = await respuestaJSON(respuesta);

                mostrarMensaje(datos.message || "Categoría actualizada.");
                await cargarCategorias();

            } catch (error) {
                mostrarMensaje(error.message, true);
            }
        }

        if (accion === "eliminar") {
            const confirmar = confirm(
               ` ¿Seguro que deseas eliminar la categoría "${categoria.nombre_categoria}"?`
            );

            if (!confirmar) return;

            try {
                const respuesta = await fetch(API_ELIMINAR, {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json"
                    },
                    body: JSON.stringify({
                        id_categoria: id
                    })
                });

                const datos = await respuestaJSON(respuesta);

                mostrarMensaje(datos.message || "Categoría eliminada.");
                await cargarCategorias();

            } catch (error) {
                mostrarMensaje(error.message, true);
            }
        }
    });

    buscarCategoria.addEventListener("input", mostrarCategorias);

    cargarCategorias();
});