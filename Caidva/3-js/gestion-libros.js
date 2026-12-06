document.addEventListener("DOMContentLoaded", () => {

    const tablaLibros = document.getElementById("tabla-libros");
    const buscarLibro = document.getElementById("buscar-libro");
    const filtroEstado = document.getElementById("filtro-estado");
    const filtroFormato = document.getElementById("filtro-formato");
    const resultado = document.getElementById("resultado-libros");

    const API = "../4-backend/";

    let libros = [];

    // Evita que los datos de la base de datos se interpreten como HTML.
    function escaparHTML(valor) {
        return String(valor ?? "").replace(/[&<>"']/g, caracter => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        })[caracter]);
    }

    function normalizar(valor) {
        return String(valor ?? "").trim().toLowerCase();
    }

    // Consultar los libros guardados en la base de datos.
    async function cargarLibros() {
        tablaLibros.innerHTML = `
            <tr>
                <td colspan="5" class="empty">Cargando libros...</td>
            </tr>`;

        try {
            const respuesta = await fetch(API + "obtener_libros.php", {
                method: "GET",
                credentials: "same-origin"
            });

            const datos = await respuesta.json();

            if (!respuesta.ok || !datos.success) {
                throw new Error(datos.error || "No se pudieron cargar los libros.");
            }

            libros = Array.isArray(datos.libros) ? datos.libros : [];
            mostrarLibros();

        } catch (error) {
            console.error("Error al cargar libros:", error);

            tablaLibros.innerHTML = `
                <tr>
                    <td colspan="5" class="empty">
                        ${escaparHTML(error.message)}
                    </td>
                </tr>`;

            resultado.textContent = "No se pudieron cargar los libros.";
        }
    }

    // Mostrar los libros y aplicar los filtros.
    function mostrarLibros() {
        const busqueda = normalizar(buscarLibro.value);
        const estado = normalizar(filtroEstado.value);
        const formato = normalizar(filtroFormato.value);

        const filtrados = libros.filter(libro => {

            const coincideTexto =
                normalizar(libro.titulo).includes(busqueda) ||
                normalizar(libro.autor).includes(busqueda);

            const coincideEstado =
                !estado || normalizar(libro.estado) === estado;

            const coincideFormato =
                !formato || normalizar(libro.formato) === formato;

            return coincideTexto && coincideEstado && coincideFormato;
        });

        resultado.textContent = `Se encontraron ${filtrados.length} libros.`;

        if (filtrados.length === 0) {
            tablaLibros.innerHTML = `
                <tr>
                    <td colspan="5" class="empty">
                        No hay libros para mostrar.
                    </td>
                </tr>`;
            return;
        }

        tablaLibros.innerHTML = filtrados.map(libro => `
            <tr>
                <td>${escaparHTML(libro.titulo)}</td>
                <td>${escaparHTML(libro.autor)}</td>
                <td>${escaparHTML(libro.formato)}</td>
                <td>${escaparHTML(libro.estado)}</td>
                <td>
                    <button
                        type="button"
                        class="action-btn edit-btn"
                        data-action="edit"
                        data-id="${Number(libro.id_libro)}">
                        Editar
                    </button>

                    <button
                        type="button"
                        class="action-btn delete-btn"
                        data-action="delete"
                        data-id="${Number(libro.id_libro)}">
                        Eliminar
                    </button>
                </td>
            </tr>
        `).join("");
    }

    // Buscar y filtrar.
    buscarLibro.addEventListener("input", mostrarLibros);
    filtroEstado.addEventListener("change", mostrarLibros);
    filtroFormato.addEventListener("change", mostrarLibros);

    // Acciones de los botones de la tabla.
    tablaLibros.addEventListener("click", async event => {

        const boton = event.target.closest("button[data-action]");

        if (!boton) return;

        const id = Number(boton.dataset.id);

        if (!Number.isInteger(id) || id <= 0) {
            alert("El identificador del libro no es válido.");
            return;
        }

        const libro = libros.find(item => Number(item.id_libro) === id);

        if (!libro) {
            alert("No se encontró el libro seleccionado.");
            return;
        }

        // EDITAR LIBRO
        if (boton.dataset.action === "edit") {

            const titulo = prompt("Título del libro:", libro.titulo);
            if (titulo === null) return;

            const autor = prompt("Autor:", libro.autor);
            if (autor === null) return;

            const descripcion = prompt(
                "Descripción del libro:",
                libro.descripcion ?? ""
            );
            if (descripcion === null) return;

            const categoria = prompt(
                "ID de la categoría:",
                libro.id_categoria ?? ""
            );
            if (categoria === null) return;

            if (!titulo.trim() || !autor.trim() || !categoria.trim()) {
                alert("El título, el autor y la categoría son obligatorios.");
                return;
            }

            const idCategoria = Number(categoria);

            if (!Number.isInteger(idCategoria) || idCategoria <= 0) {
                alert("El ID de categoría debe ser un número válido.");
                return;
            }

            const confirmar = confirm("¿Deseas guardar los cambios de este libro?");
            if (!confirmar) return;

            boton.disabled = true;

            try {
                const respuesta = await fetch(API + "editar_libro.php", {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify({
                        id_libro: id,
                        titulo: titulo.trim(),
                        autor: autor.trim(),
                        descripcion: descripcion.trim(),
                        id_categoria: idCategoria
                    })
                });

                const datos = await respuesta.json();

                if (!respuesta.ok || !datos.success) {
                    throw new Error(datos.error || "No se pudo editar el libro.");
                }

                alert("Libro actualizado correctamente.");
                await cargarLibros();

            } catch (error) {
                console.error(error);
                alert(error.message);

            } finally {
                boton.disabled = false;
            }
        }

        // ELIMINAR LIBRO
        if (boton.dataset.action === "delete") {

            const confirmar = confirm(
                `¿Seguro que deseas eliminar "${libro.titulo}"?\n\nEsta acción no se puede deshacer.`
            );

            if (!confirmar) return;

            boton.disabled = true;

            try {
                const respuesta = await fetch(API + "eliminar_libro.php", {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify({
                        id_libro: id
                    })
                });

                const datos = await respuesta.json();

                if (!respuesta.ok || !datos.success) {
                    throw new Error(datos.error || "No se pudo eliminar el libro.");
                }

                alert("Libro eliminado correctamente.");
                await cargarLibros();

            } catch (error) {
                console.error(error);
                alert(error.message);

            } finally {
                boton.disabled = false;
            }
        }
    });

    // Cargar los libros al entrar en la página.
    cargarLibros();

});