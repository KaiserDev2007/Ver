document.addEventListener("DOMContentLoaded", () => {
    const tablaDocentes = document.getElementById("tabla-docentes");
    const buscarDocente = document.getElementById("buscar-docente");
    const resultadoDocentes = document.getElementById("resultado-docentes");

    const API = "../4-backend/obtener_docentes.php";

    let docentes = [];

    function escaparHTML(valor) {
        return String(valor ?? "").replace(/[&<>"']/g, caracter => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        })[caracter]);
    }

    function mostrarDocentes() {
        const busqueda = buscarDocente.value.toLowerCase().trim();

        const filtrados = docentes.filter(docente => {
            const nombre = `${docente.nombre ?? ""} ${docente.apellido ?? ""}`.toLowerCase();
            const correo = String(docente.correo ?? "").toLowerCase();
            const usuario = String(docente.usuario ?? "").toLowerCase();

            return nombre.includes(busqueda) ||
                correo.includes(busqueda) ||
                usuario.includes(busqueda);
        });

        resultadoDocentes.textContent =
`Se encontraron ${filtrados.length} docentes.`;

        if (filtrados.length === 0) {
            tablaDocentes.innerHTML = `
                <tr>
                    <td colspan="4" class="empty">
                        No hay docentes para mostrar.
                    </td>
                </tr>`;
            return;
        }

        tablaDocentes.innerHTML = filtrados.map(docente => `
            <tr>
                <td>${escaparHTML(`${docente.nombre ?? ""} ${docente.apellido ?? ""}`.trim())}</td>
                <td>${escaparHTML(docente.correo)}</td>
                <td>${escaparHTML(docente.usuario)}</td>
                <td>${escaparHTML(docente.estado)}</td>
            </tr>
        `).join("");
    }

    async function cargarDocentes() {
        tablaDocentes.innerHTML = `
            <tr><td colspan="4" class="empty">Cargando docentes...</td></tr>`;

        try {
            const respuesta = await fetch(API, {
                method: "GET",
                credentials: "same-origin",
                headers: {
                    "Accept": "application/json"
                }
            });

            const datos = await respuesta.json();

            if (!respuesta.ok || !datos.success) {
                throw new Error(datos.error || "No se pudieron cargar los docentes.");
            }

            docentes = Array.isArray(datos.docentes) ? datos.docentes : [];
            mostrarDocentes();

        } catch (error) {
            console.error("Error al cargar docentes:", error);

            resultadoDocentes.textContent = "No se pudo cargar la información.";

            tablaDocentes.innerHTML = `
                <tr>
                    <td colspan="4" class="empty">
                        Ocurrió un error al consultar los docentes.
                    </td>
                </tr>`;
        }
    }

    buscarDocente.addEventListener("input", mostrarDocentes);

    cargarDocentes();
});