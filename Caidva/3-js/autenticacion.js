document.addEventListener("DOMContentLoaded", () => {

    const formularioLogin = document.getElementById("sign-in");
    const formularioRegistro = document.getElementById("sign-up");

    const API = "../4-backend/";

    // FUNCIÓN PARA PROCESAR RESPUESTAS PHP
    async function procesarRespuesta(respuesta) {
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.success) {
            throw new Error(
                resultado.error || "Ocurrió un error."
            );
        }

        return resultado;
    }

    // ==========================
    // INICIAR SESIÓN
    // ==========================

    formularioLogin.addEventListener("submit", async (e) => {

        e.preventDefault();

        const boton = formularioLogin.querySelector(
            'button[type="submit"]'
        );

        const correo = document.getElementById(
            "email-login"
        ).value.trim();

        const password = document.getElementById(
            "password-login"
        ).value;

        boton.disabled = true;

        try {

            const respuesta = await fetch(API + "login.php", {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    correo: correo,
                    password: password
                })
            });

            const resultado = await procesarRespuesta(respuesta);

            // Guardar datos básicos para mostrarlos en la biblioteca.
            // La autenticación real se mantiene en PHP.
            sessionStorage.setItem(
                "usuarioKnova",
                JSON.stringify(resultado.usuario)
            );

            alert("¡Bienvenido a CAIDVA!");

            window.location.href = "biblioteca.html";

        } catch (error) {

            console.error("Error al iniciar sesión:", error);
            alert(error.message || "No se pudo conectar con el servidor.");

        } finally {

            boton.disabled = false;

        }

    });


    // ==========================
    // REGISTRAR USUARIO
    // ==========================

    formularioRegistro.addEventListener("submit", async (e) => {

        e.preventDefault();

        const boton = formularioRegistro.querySelector(
            'button[type="submit"]'
        );

        const datos = {

            cedula: document.getElementById(
                "cedula-registro"
            ).value.trim(),

            nombre: document.getElementById(
                "nombre-registro"
            ).value.trim(),

            apellido: document.getElementById(
                "apellido-registro"
            ).value.trim(),

            nombre_usuario: document.getElementById(
                "Nombre"
            ).value.trim(),

            correo: document.getElementById(
                "email-registro"
            ).value.trim(),

            password: document.getElementById(
                "password-registro"
            ).value

        };

        boton.disabled = true;

        try {

            const respuesta = await fetch(API + "registro.php", {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(datos)
            });

            const resultado = await procesarRespuesta(respuesta);

            alert(resultado.message);

            // Colocar automáticamente el correo en el login.
            document.getElementById("email-login").value =
                datos.correo;

            formularioRegistro.reset();

            // Volver al formulario de inicio de sesión.
            if (typeof changeSignIn === "function") {
                changeSignIn();
            }

        } catch (error) {

            console.error("Error al registrar:", error);
            alert(error.message || "No se pudo conectar con el servidor.");

        } finally {

            boton.disabled = false;

        }

    });

});