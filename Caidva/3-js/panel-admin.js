document.addEventListener("DOMContentLoaded", () => {

    // Elementos donde se mostrarán las estadísticas
    const totalLibros = document.getElementById("total-libros");
    const totalDocentes = document.getElementById("total-docentes");
    const totalCategorias = document.getElementById("total-categorias");

    // Comprobar que existan los elementos
    if (!totalLibros || !totalDocentes || !totalCategorias) {
        console.error("No se encontraron los elementos de las estadísticas.");
        return;
    }

    // Dirección del archivo PHP
    const API = "../4-backend/estadisticas.php";

    // Consultar las estadísticas
    async function cargarEstadisticas() {

        try {

            const respuesta = await fetch(API);

            if (!respuesta.ok) {
                throw new Error("No se pudieron consultar las estadísticas.");
            }

            const datos = await respuesta.json();

            if (!datos.ok) {
                throw new Error(datos.mensaje || "Error al cargar las estadísticas.");
            }

            // Mostrar los valores recibidos desde PHP
            totalLibros.textContent = datos.libros;
            totalDocentes.textContent = datos.docentes;
            totalCategorias.textContent = datos.categorias;

        } catch (error) {

            console.error("Error:", error);

            totalLibros.textContent = "—";
            totalDocentes.textContent = "—";
            totalCategorias.textContent = "—";

        }

    }

    // Ejecutar la consulta
    cargarEstadisticas();

});