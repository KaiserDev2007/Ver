document.addEventListener("DOMContentLoaded", () => {

    // ==================================
    // FUNCIONES PARA GUARDAR DATOS
    // ==================================

    function guardarDatos(clave, datos) {
        try {
            localStorage.setItem(clave, JSON.stringify(datos));
            return true;
        } catch (error) {
            console.error("No se pudieron guardar los datos:", error);
            return false;
        }
    }

    function cargarDatos(clave) {
        try {
            return JSON.parse(localStorage.getItem(clave)) || {};
        } catch (error) {
            return {};
        }
    }

    // ==================================
    // CAMBIO ENTRE PESTAÑAS
    // ==================================

    const botones = document.querySelectorAll('.leftbox nav a[href^="#"]');
    const secciones = document.querySelectorAll(".config-seccion");

    botones.forEach(boton => {
        boton.addEventListener("click", evento => {
            evento.preventDefault();

            const destino = boton.getAttribute("href");
            const seccion = document.querySelector(destino);

            if (!seccion) return;

            secciones.forEach(item => item.classList.remove("active"));
            botones.forEach(item => {
                item.classList.remove("active");
                item.removeAttribute("aria-current");
            });

            seccion.classList.add("active");
            boton.classList.add("active");
            boton.setAttribute("aria-current", "page");

            // Actualiza la dirección de la pestaña sin recargar la página.
            history.replaceState(null, "", destino);
        });
    });

    // Si la página se abre con un enlace a una sección específica.
    const seccionInicial = document.querySelector(location.hash);

    if (seccionInicial && seccionInicial.classList.contains("config-seccion")) {
        secciones.forEach(item => item.classList.remove("active"));
        botones.forEach(item => {
            item.classList.remove("active");
            item.removeAttribute("aria-current");
        });

        seccionInicial.classList.add("active");

        const botonInicial = document.querySelector(
            '.leftbox nav a[href="' + location.hash + '"]'
        );

        if (botonInicial) {
            botonInicial.classList.add("active");
            botonInicial.setAttribute("aria-current", "page");
        }
    }

    // ==================================
    // INFORMACIÓN PERSONAL Y PERFIL
    // ==================================

    const cedula = document.querySelector("#cedula");
    const nombres = document.querySelector("#nombres");
    const apellidos = document.querySelector("#apellidos");
    const usuario = document.querySelector("#usuario");
    const correo = document.querySelector("#correo");

    const foto = document.querySelector("#foto");
    const imagenPerfil = document.querySelector("#imagen-perfil");
    const iconoFoto = document.querySelector(".foto-placeholder i");

    const mensajePerfil = document.querySelector("#mensaje-perfil");

    const perfilGuardado = cargarDatos("caidva_perfil");

    // Los datos personales se presentan como texto fijo.
    cedula.textContent = perfilGuardado.cedula || "No disponible";
    nombres.textContent = perfilGuardado.nombres || "No disponible";
    apellidos.textContent = perfilGuardado.apellidos || "No disponible";

    // Los datos de acceso sí son editables.
    usuario.value = perfilGuardado.usuario || "";
    correo.value = perfilGuardado.correo || "";

    // Mostrar la fotografía guardada.
    if (perfilGuardado.foto) {
        imagenPerfil.src = perfilGuardado.foto;
        imagenPerfil.hidden = false;

        if (iconoFoto) {
            iconoFoto.hidden = true;
        }
    }

    // Seleccionar una nueva fotografía.
    foto.addEventListener("change", () => {
        const archivo = foto.files[0];

        if (!archivo) return;

        if (!archivo.type.startsWith("image/")) {
            alert("Selecciona una imagen válida.");
            foto.value = "";
            return;
        }

        if (archivo.size > 2 * 1024 * 1024) {
            alert("La imagen debe pesar menos de 2 MB.");
            foto.value = "";
            return;
        }

        const lector = new FileReader();

        lector.onload = () => {
            imagenPerfil.src = lector.result;
            imagenPerfil.hidden = false;

            if (iconoFoto) {
                iconoFoto.hidden = true;
            }

            const datosPerfil = cargarDatos("caidva_perfil");
            datosPerfil.foto = lector.result;

            if (guardarDatos("caidva_perfil", datosPerfil)) {
                mensajePerfil.textContent =
                    "Fotografía guardada en este navegador.";
            } else {
                mensajePerfil.textContent =
                    "No se pudo guardar la fotografía.";
            }
        };

        lector.readAsDataURL(archivo);
    });

    // Guardar nombre de usuario y correo.
    document.querySelector("#guardar-perfil").addEventListener("click", () => {

        if (!usuario.value.trim()) {
            mensajePerfil.textContent =
                "Escribe un nombre de usuario.";
            usuario.focus();
            return;
        }

        if (!correo.value.trim() || !correo.checkValidity()) {
            mensajePerfil.textContent =
                "Escribe un correo electrónico válido.";
            correo.focus();
            return;
        }

        const datosAnteriores = cargarDatos("caidva_perfil");

        const datosActualizados = {
            ...datosAnteriores,
            usuario: usuario.value.trim(),
            correo: correo.value.trim()
        };

        if (guardarDatos("caidva_perfil", datosActualizados)) {
            mensajePerfil.textContent =
                "Nombre de usuario y correo guardados en este navegador.";
        } else {
            mensajePerfil.textContent =
                "No se pudieron guardar los cambios.";
        }
    });

    // ==================================
    // CAMBIAR CONTRASEÑA
    // ==================================

    const botonCambiarPassword =
        document.querySelector("#cambiar-password");

    const formularioPassword =
        document.querySelector("#form-password");

    const mensajePassword =
        document.querySelector("#mensaje-password");

    botonCambiarPassword.addEventListener("click", () => {

        const mostrar = formularioPassword.hidden;

        formularioPassword.hidden = !mostrar;

        botonCambiarPassword.setAttribute(
            "aria-expanded",
            String(mostrar)
        );

        if (mostrar) {
            document.querySelector("#password-actual").focus();
        } else {
            mensajePassword.textContent = "";
        }
    });

    document.querySelector("#guardar-password").addEventListener("click", () => {

        const actual = document.querySelector("#password-actual");
        const nueva = document.querySelector("#password-nueva");
        const confirmar = document.querySelector("#password-confirmar");

        if (!actual.value || !nueva.value || !confirmar.value) {
            mensajePassword.textContent =
                "Completa los tres campos de contraseña.";
            return;
        }

        if (nueva.value.length < 8) {
            mensajePassword.textContent =
                "La nueva contraseña debe tener al menos 8 caracteres.";
            nueva.focus();
            return;
        }

        if (nueva.value !== confirmar.value) {
            mensajePassword.textContent =
                "La nueva contraseña y su confirmación no coinciden.";
            confirmar.focus();
            return;
        }

        mensajePassword.textContent =
            "Los datos fueron validados. Para cambiar la contraseña real de la cuenta, debes conectarlo al sistema de usuarios.";

        actual.value = "";
        nueva.value = "";
        confirmar.value = "";
    });

    // ==================================
    // ACCESIBILIDAD Y VISTA PREVIA
    // ==================================

    const fuente = document.querySelector("#tipo-fuente");
    const tamano = document.querySelector("#tamano-texto");
    const contraste = document.querySelector("#contraste");
    const fondoLectura = document.querySelector("#fondo-lectura");
    const vistaPrevia = document.querySelector("#vista-previa");

    const mensajeAccesibilidad =
        document.querySelector("#mensaje-accesibilidad");

    function aplicarVistaPrevia() {

        vistaPrevia.style.fontFamily = fuente.value;
        vistaPrevia.style.fontSize = tamano.value + "px";

        vistaPrevia.classList.remove(
            "contraste-alto",
            "contraste-oscuro",
            "contraste-amarillo"
        );

        vistaPrevia.style.background = "";

        if (contraste.value === "alto") {
            vistaPrevia.classList.add("contraste-alto");
        } else if (contraste.value === "oscuro") {
            vistaPrevia.classList.add("contraste-oscuro");
        } else if (contraste.value === "amarillo") {
            vistaPrevia.classList.add("contraste-amarillo");
        } else if (fondoLectura.value === "claro") {
            vistaPrevia.style.background = "#EAF8FB";
        } else if (fondoLectura.value === "crema") {
            vistaPrevia.style.background = "#FFF3DC";
        } else {
            vistaPrevia.style.background = "#FFFFFF";
        }

        vistaPrevia.style.color =
            contraste.value === "amarillo" ? "#000000" :
            contraste.value === "normal" ? "#20243A" :
            "#FFFFFF";
    }

    const accesibilidadGuardada =
        cargarDatos("caidva_accesibilidad");

    if (accesibilidadGuardada.fuente) {
        fuente.value = accesibilidadGuardada.fuente;
    }

    if (accesibilidadGuardada.tamano) {
        tamano.value = accesibilidadGuardada.tamano;
    }

    if (accesibilidadGuardada.contraste) {
        contraste.value = accesibilidadGuardada.contraste;
    }

    if (accesibilidadGuardada.fondo) {
        fondoLectura.value = accesibilidadGuardada.fondo;
    }

    [fuente, tamano, contraste, fondoLectura].forEach(control => {
        control.addEventListener("change", aplicarVistaPrevia);
    });

    aplicarVistaPrevia();

    document.querySelector("#guardar-accesibilidad").addEventListener("click", () => {

        const preferencias = {
            fuente: fuente.value,
            tamano: tamano.value,
            contraste: contraste.value,
            fondo: fondoLectura.value
        };

        if (guardarDatos("caidva_accesibilidad", preferencias)) {
            mensajeAccesibilidad.textContent =
                "Preferencias de accesibilidad guardadas en este navegador.";
        } else {
            mensajeAccesibilidad.textContent =
                "No se pudieron guardar las preferencias.";
        }
    });

    // ==================================
    // LECTURA POR VOZ
    // ==================================

    const idioma = document.querySelector("#idioma-voz");
    const tipoVoz = document.querySelector("#tipo-voz");
    const velocidad = document.querySelector("#velocidad-voz");
    const volumen = document.querySelector("#volumen-voz");
    const valorVolumen = document.querySelector("#valor-volumen");

    const mensajeVoz = document.querySelector("#mensaje-voz");
    const botonProbarVoz = document.querySelector("#probar-voz");
    const botonDetenerVoz = document.querySelector("#detener-voz");

    let vocesDisponibles = [];

    function cargarVoces() {

        if (!("speechSynthesis" in window)) return;

        vocesDisponibles = window.speechSynthesis.getVoices();

        const idiomaSeleccionado = idioma.value;
        const vozAnterior = tipoVoz.value;

        tipoVoz.innerHTML =
            '<option value="">Voz predeterminada</option>';

        const vocesEnIdioma = vocesDisponibles.filter(voz =>
            voz.lang.toLowerCase().startsWith(
                idiomaSeleccionado.toLowerCase()
            )
        );

        const vocesParaMostrar = vocesEnIdioma.length
            ? vocesEnIdioma
            : vocesDisponibles.filter(voz =>
                voz.lang.toLowerCase().startsWith("es")
            );

        vocesParaMostrar.forEach(voz => {
            const opcion = document.createElement("option");

            opcion.value = voz.name;
            opcion.textContent = voz.name + " (" + voz.lang + ")";

            tipoVoz.appendChild(opcion);
        });

        if ([...tipoVoz.options].some(opcion => opcion.value === vozAnterior)) {
            tipoVoz.value = vozAnterior;
        } else {
            const vozGuardada = cargarDatos("caidva_voz").tipo;

            if ([...tipoVoz.options].some(opcion => opcion.value === vozGuardada)) {
                tipoVoz.value = vozGuardada;
            }
        }
    }

    if ("speechSynthesis" in window) {
        cargarVoces();
        window.speechSynthesis.onvoiceschanged = cargarVoces;
    } else {
        botonProbarVoz.disabled = true;
        botonDetenerVoz.disabled = true;

        mensajeVoz.textContent =
            "Tu navegador no admite lectura por voz.";
    }

    idioma.addEventListener("change", cargarVoces);

    function actualizarVolumen() {
        valorVolumen.textContent = volumen.value + "%";

        volumen.setAttribute(
            "aria-valuetext",
            volumen.value + " por ciento"
        );
    }

    volumen.addEventListener("input", actualizarVolumen);

    const vozGuardada = cargarDatos("caidva_voz");

    if (vozGuardada.idioma) {
        idioma.value = vozGuardada.idioma;
    }

    if (vozGuardada.velocidad) {
        velocidad.value = vozGuardada.velocidad;
    }

    if (vozGuardada.volumen !== undefined) {
        volumen.value = vozGuardada.volumen;
    }

    actualizarVolumen();
    cargarVoces();

    // Probar lectura.
    botonProbarVoz.addEventListener("click", () => {

        if (!("speechSynthesis" in window)) {
            mensajeVoz.textContent =
                "Tu navegador no admite lectura por voz.";
            return;
        }

        window.speechSynthesis.cancel();

        const texto = new SpeechSynthesisUtterance(
            "Bienvenido a CAIDVA. Esta es una prueba de lectura por voz."
        );

        texto.lang = idioma.value;
        texto.rate = Number(velocidad.value);
        texto.volume = Number(volumen.value) / 100;

        const vozSeleccionada = vocesDisponibles.find(
            voz => voz.name === tipoVoz.value
        );

        if (vozSeleccionada) {
            texto.voice = vozSeleccionada;
        }

        texto.onerror = () => {
            mensajeVoz.textContent =
                "No se pudo reproducir la voz seleccionada.";
        };

        window.speechSynthesis.speak(texto);
        mensajeVoz.textContent = "Reproduciendo prueba de voz.";
    });

    // Detener lectura.
    botonDetenerVoz.addEventListener("click", () => {

        if ("speechSynthesis" in window) {
            window.speechSynthesis.cancel();
            mensajeVoz.textContent = "Lectura detenida.";
        }
    });

    // Guardar preferencias de voz.
    document.querySelector("#guardar-voz").addEventListener("click", () => {

        const preferencias = {
            idioma: idioma.value,
            tipo: tipoVoz.value,
            velocidad: velocidad.value,
            volumen: volumen.value
        };

        if (guardarDatos("caidva_voz", preferencias)) {
            mensajeVoz.textContent =
                "Preferencias de voz guardadas en este navegador.";
        } else {
            mensajeVoz.textContent =
                "No se pudieron guardar las preferencias.";
        }
    });

    // ==================================
    // PREFERENCIAS VISUALES
    // ==================================

    const tema = document.querySelector("#tema");
    const colorFondo = document.querySelector("#color-fondo");
    const colorTexto = document.querySelector("#color-texto");
    const animaciones = document.querySelector("#animaciones");

    const mensajeVisual = document.querySelector("#mensaje-visual");

    const visualGuardado = cargarDatos("caidva_visual");

    if (visualGuardado.tema) {
        tema.value = visualGuardado.tema;
    }

    if (visualGuardado.fondo) {
        colorFondo.value = visualGuardado.fondo;
    }

    if (visualGuardado.texto) {
        colorTexto.value = visualGuardado.texto;
    }

    if (visualGuardado.animaciones) {
        animaciones.value = visualGuardado.animaciones;
    }

    function aplicarVisual() {

        document.body.classList.remove(
            "tema-oscuro",
            "fondo-azul",
            "fondo-crema",
            "texto-blanco",
            "texto-azul"
        );

        if (tema.value === "oscuro") {
            document.body.classList.add("tema-oscuro");
        }

        if (colorFondo.value === "azul") {
            document.body.classList.add("fondo-azul");
        } else if (colorFondo.value === "crema") {
            document.body.classList.add("fondo-crema");
        }

        if (colorTexto.value === "blanco") {
            document.body.classList.add("texto-blanco");
        } else if (colorTexto.value === "azul") {
            document.body.classList.add("texto-azul");
        }

        document.documentElement.style.setProperty(
            "--animaciones",
            animaciones.value === "desactivadas" ? "none" : "auto"
        );

        if (animaciones.value === "desactivadas") {
            document.documentElement.classList.add("sin-animaciones");
        } else {
            document.documentElement.classList.remove("sin-animaciones");
        }
    }

    [tema, colorFondo, colorTexto, animaciones].forEach(control => {
        control.addEventListener("change", aplicarVisual);
    });

    aplicarVisual();

    document.querySelector("#guardar-visual").addEventListener("click", () => {

        const preferencias = {
            tema: tema.value,
            fondo: colorFondo.value,
            texto: colorTexto.value,
            animaciones: animaciones.value
        };

        if (guardarDatos("caidva_visual", preferencias)) {
            mensajeVisual.textContent =
                "Preferencias visuales guardadas en este navegador.";
        } else {
            mensajeVisual.textContent =
                "No se pudieron guardar las preferencias.";
        }
    });

});