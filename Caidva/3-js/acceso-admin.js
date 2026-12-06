document.addEventListener("DOMContentLoaded", () => {

    const formulario = document.querySelector("form");
    const campoPassword = document.getElementById("password");
    const botonIngresar = formulario ? formulario.querySelector("button[type='submit']") : null;

    if (!formulario || !campoPassword || !botonIngresar) {
        console.error("No se encontraron los elementos del acceso administrativo.");
        return;
    }

    const textoOriginalBoton = botonIngresar.textContent;

    formulario.addEventListener("submit", async (event) => {
        event.preventDefault();

        const password = campoPassword.value.trim();

        if (password === "") {
            campoPassword.focus();
            alert("Por favor, introduce la contraseña maestra.");
            return;
        }

        botonIngresar.disabled = true;
        botonIngresar.textContent = "Verificando acceso...";

        try {
            const actionUrl = formulario.getAttribute("action") || "../4-backend/acceso_administrador.php";
            const metodo = (formulario.getAttribute("method") || "POST").toUpperCase();
            const formData = new FormData(formulario);

            const respuesta = await fetch(actionUrl, {
                method: metodo,
                credentials: "same-origin",
                body: formData
            });

            let datos;
            try {
                datos = await respuesta.json();
            } catch {
                throw new Error("El servidor no devolvió una respuesta válida.");
            }

            if (!respuesta.ok || !datos.success) {
                throw new Error(datos.error || datos.mensaje || "Acceso denegado.");
            }

            window.location.href = "panel-admin.html";

        } catch (error) {
            console.error("Error de acceso administrativo:", error);
            alert(error.message || "No se pudo verificar el acceso.");
            botonIngresar.disabled = false;
            botonIngresar.textContent = textoOriginalBoton;
        }
    });

});