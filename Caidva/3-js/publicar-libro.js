document.addEventListener("DOMContentLoaded", () => {

    const formulario = document.getElementById("form-publicar-libro");
    const portada = document.getElementById("portada");
    const archivo = document.getElementById("archivo");
    const vistaPrevia = document.getElementById("preview-portada");
    const nombreArchivo = document.getElementById("nombre-archivo");
    const mensaje = document.getElementById("mensaje-publicar");

    const botonPublicar = formulario.querySelector(
        'button[type="submit"]'
    );

    const API = "../4-backend/publicar_libro.php";

    let urlVistaPrevia = null;

    // Mostrar mensajes
    function mostrarMensaje(texto, correcto = false) {
        mensaje.textContent = texto;
        mensaje.style.color = correcto ? "#16803C" : "#B42318";
    }

    // Liberar la vista previa anterior
    function limpiarVistaPrevia() {

        if (urlVistaPrevia) {
            URL.revokeObjectURL(urlVistaPrevia);
            urlVistaPrevia = null;
        }

        vistaPrevia.removeAttribute("src");
        vistaPrevia.style.display = "none";
    }

    // Validar y mostrar portada
    portada.addEventListener("change", () => {

        limpiarVistaPrevia();

        const file = portada.files[0];

        if (!file) return;

        const extensiones = ["jpg", "jpeg", "png", "webp"];
        const extension = file.name.split(".").pop().toLowerCase();

        if (!extensiones.includes(extension)) {
            portada.value = "";
            mostrarMensaje("Selecciona una portada JPG, PNG o WEBP.");
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            portada.value = "";
            mostrarMensaje("La portada no puede superar los 5 MB.");
            return;
        }

        const tipos = ["image/jpeg", "image/png", "image/webp"];

        if (!tipos.includes(file.type)) {
            portada.value = "";
            mostrarMensaje("El archivo seleccionado no es una imagen válida.");
            return;
        }

        urlVistaPrevia = URL.createObjectURL(file);

        vistaPrevia.src = urlVistaPrevia;
        vistaPrevia.style.display = "block";

        mostrarMensaje("Portada seleccionada correctamente.", true);
    });

    // Validar archivo del libro
    archivo.addEventListener("change", () => {

        const file = archivo.files[0];

        if (!file) {
            nombreArchivo.textContent = "Ningún archivo seleccionado.";
            return;
        }

        const extensiones = ["pdf", "txt", "docx", "epub"];
        const extension = file.name.split(".").pop().toLowerCase();

        if (!extensiones.includes(extension)) {
            archivo.value = "";
            nombreArchivo.textContent = "Ningún archivo seleccionado.";

            mostrarMensaje(
                "El libro debe estar en formato PDF, TXT, DOCX o EPUB."
            );

            return;
        }

        if (file.size > 30 * 1024 * 1024) {
            archivo.value = "";
            nombreArchivo.textContent = "Ningún archivo seleccionado.";

            mostrarMensaje("El libro no puede superar los 30 MB.");
            return;
        }

        nombreArchivo.textContent = file.name;

        mostrarMensaje("Archivo seleccionado correctamente.", true);
    });

    // Enviar el formulario a PHP
    formulario.addEventListener("submit", async (event) => {

        event.preventDefault();

        if (!formulario.reportValidity()) return;

        if (!portada.files[0] || !archivo.files[0]) {
            mostrarMensaje("Debes seleccionar una portada y un archivo.");
            return;
        }

        const datos = new FormData(formulario);

        botonPublicar.disabled = true;
        botonPublicar.textContent = "Publicando...";

        mostrarMensaje("Guardando el libro, espera un momento...", true);

        try {

            const respuesta = await fetch(API, {
                method: "POST",
                body: datos,
                credentials: "same-origin"
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok || !resultado.success) {
                throw new Error(
                    resultado.error || "No se pudo publicar el libro."
                );
            }

            mostrarMensaje(
                resultado.message || "Libro publicado correctamente.",
                true
            );

            formulario.reset();

            nombreArchivo.textContent = "Ningún archivo seleccionado.";

            limpiarVistaPrevia();

        } catch (error) {

            console.error("Error al publicar:", error);

            mostrarMensaje(
                error.message || "Error de comunicación con el servidor."
            );

        } finally {

            botonPublicar.disabled = false;
            botonPublicar.textContent = "Publicar libro";

        }

    });

    // Limpiar el formulario
    formulario.addEventListener("reset", () => {

        limpiarVistaPrevia();

        nombreArchivo.textContent = "Ningún archivo seleccionado.";

        mensaje.textContent = "";

    });

});