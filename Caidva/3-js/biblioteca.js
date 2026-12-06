document.addEventListener("DOMContentLoaded", () => {

    const API = "../4-backend/";

    const bookGrid = document.getElementById("book-grid");
    const buscador = document.getElementById("buscador");
    const filtroFormato = document.getElementById("filtro-formato");
    const filtroCategoria = document.getElementById("filtro-categoria");
    const ordenar = document.getElementById("ordenar");
    const contadorLibros = document.getElementById("contador-libros");

    const profileButton = document.getElementById("profile-button");
    const profileMenu = document.getElementById("profile-menu");
    const btnCerrarSesion = document.getElementById("btn-cerrar-sesion");
    const nombreUsuario = document.getElementById("nombre-usuario");

    const imagenPerfil = document.getElementById("imagen-perfil");
    const iconoPerfil = document.getElementById("icono-perfil");

    const btnLimpiarBusqueda =
        document.getElementById("limpiar-busqueda");

    const btnLimpiarFiltros =
        document.getElementById("limpiar-filtros");

    let librosCargados = [];
    let categoriasCargadas = [];

    async function solicitarJSON(url, opciones = {}) {

        const respuesta = await fetch(url, {
            credentials: "same-origin",
            ...opciones
        });

        let datos;

        try {
            datos = await respuesta.json();
        } catch {
            throw new Error("El servidor no devolvió una respuesta válida.");
        }

        if (!respuesta.ok || datos.success !== true) {
            throw new Error(
                datos.error ||
                datos.message ||
                "No se pudo completar la solicitud."
            );
        }

        return datos;
    }

    function mostrarMensaje(mensaje, clase = "loading-message") {

        bookGrid.innerHTML = "";

        const elemento = document.createElement("p");
        elemento.className = clase;
        elemento.textContent = mensaje;
        elemento.setAttribute("role", "status");

        bookGrid.appendChild(elemento);
        bookGrid.setAttribute("aria-busy", "false");
    }

    /* =====================================
       PERFIL Y SESIÓN
    ===================================== */

    function mostrarPerfil(usuario) {

        // Mostrar el nombre de usuario, no el nombre ni el apellido.
        nombreUsuario.textContent =
            usuario.usuario ||
            "Perfil";

        // Mostrar foto si el servidor devuelve su ruta.
        const foto = usuario.foto_perfil || "";

        if (foto && imagenPerfil) {

            imagenPerfil.src = obtenerRuta(foto);
            imagenPerfil.hidden = false;

            if (iconoPerfil) {
                iconoPerfil.hidden = true;
            }

            imagenPerfil.onerror = () => {
                imagenPerfil.hidden = true;

                if (iconoPerfil) {
                    iconoPerfil.hidden = false;
                }
            };

        } else {

            if (imagenPerfil) {
                imagenPerfil.hidden = true;
            }

            if (iconoPerfil) {
                iconoPerfil.hidden = false;
            }
        }
    }

    async function verificarUsuario() {

        try {

            const datos = await solicitarJSON(
                API + "verificar_sesion.php"
            );

            const usuario = datos.usuario;

            if (!usuario || !usuario.rol) {
                throw new Error("No se pudo identificar al usuario.");
            }

            const rol = String(usuario.rol).trim().toLowerCase();

            const autorizado =
                rol.includes("docente") ||
                rol.includes("profesor") ||
                rol.includes("administrador") ||
                rol.includes("admin");

            if (!autorizado) {
                throw new Error(
                    "Tu cuenta no tiene autorización para entrar."
                );
            }

            mostrarPerfil(usuario);

            await cargarBiblioteca();

        } catch (error) {

            console.error("Error de sesión:", error);

            alert(
                "Tu sesión no está activa o no tienes autorización para entrar."
            );

            window.location.href = "./1-login.html";
        }
    }

    /* =====================================
       CARGAR BIBLIOTECA
    ===================================== */

      async function cargarBiblioteca() {

        try {

            mostrarMensaje("Cargando biblioteca...");

            bookGrid.setAttribute("aria-busy", "true");

            const [datosLibros, datosCategorias] = await Promise.all([

                solicitarJSON(
                    API + "obtener-libro-biblioteca.php"
                ),

                solicitarJSON(
                    API + "obtener_categorias.php"
                )

            ]);

            librosCargados = Array.isArray(datosLibros.libros)
                ? datosLibros.libros
                : [];

            librosCargados = librosCargados.filter(libro =>
                String(libro.estado || "").toLowerCase() === "publicado"
            );

            categoriasCargadas =
                Array.isArray(datosCategorias.categorias)
                    ? datosCategorias.categorias
                    : [];

            cargarCategorias();
            aplicarFiltros();

        } catch (error) {

            console.error("Error al cargar biblioteca:", error);

            mostrarMensaje(
                "No se pudo cargar la biblioteca. " + error.message,
                "error-message"
            );

            contadorLibros.textContent = "Error al cargar";
        }
    }  

    /* =====================================
       CATEGORÍAS
    ===================================== */

    function cargarCategorias() {

        filtroCategoria.innerHTML =
            '<option value="">Todas las categorías</option>';

        categoriasCargadas.forEach(categoria => {

            const opcion = document.createElement("option");

            opcion.value = String(categoria.id_categoria);
            opcion.textContent = categoria.nombre_categoria;

            filtroCategoria.appendChild(opcion);
        });
    }

    /* =====================================
       FILTROS Y BÚSQUEDA
    ===================================== */

    function aplicarFiltros() {

        let resultado = [...librosCargados];

        const texto = buscador.value.toLowerCase().trim();

        if (texto) {

            resultado = resultado.filter(libro => {

                const titulo =
                    String(libro.titulo || "").toLowerCase();

                const autor =
                    String(libro.autor || libro.profesor || "").toLowerCase();

                const formato =
                    String(libro.formato || "").toLowerCase();

                const categoria =
                    String(libro.nombre_categoria || "").toLowerCase();

                const materia =
                    String(libro.nombre_materia || "").toLowerCase();

                return titulo.includes(texto) ||
                    autor.includes(texto) ||
                    formato.includes(texto) ||
                    categoria.includes(texto) ||
                    materia.includes(texto);
            });
        }

        if (filtroFormato.value) {

            resultado = resultado.filter(libro =>
                String(libro.formato || "").toLowerCase() ===
                filtroFormato.value.toLowerCase()
            );
        }

        if (filtroCategoria.value) {

            resultado = resultado.filter(libro =>
                String(libro.id_categoria) === filtroCategoria.value
            );
        }

        resultado.sort((a, b) => {

            const tituloA = String(a.titulo || "");
            const tituloB = String(b.titulo || "");

            return ordenar.value === "za"
                ? tituloB.localeCompare(tituloA, "es")
                : tituloA.localeCompare(tituloB, "es");
        });

        mostrarLibros(resultado);
    }

    /* =====================================
       RUTAS DE ARCHIVOS
    ===================================== */

    function obtenerRuta(ruta) {

        if (!ruta) return "";

        if (/^https?:\/\//i.test(ruta)) {
            return ruta;
        }

        const limpia = String(ruta)
            .replace(/\\/g, "/")
            .replace(/^\/+/, "");

        return "../" + limpia.replace(/^(\.\.\/)+/, "");
    }

    /* =====================================
       MOSTRAR LIBROS
    ===================================== */

    function mostrarLibros(libros) {

        bookGrid.innerHTML = "";

        contadorLibros.textContent =
            `${libros.length} ${
                libros.length === 1
                    ? "recurso encontrado"
                    : "recursos encontrados"
            }`;

        bookGrid.setAttribute("aria-busy", "false");

        if (libros.length === 0) {

            mostrarMensaje(
                "No se encontraron recursos. Prueba con otra búsqueda o filtro.",
                "empty-message"
            );

            return;
        }

        libros.forEach(crearTarjeta);
    }

    function crearTarjeta(libro) {

        const tarjeta = document.createElement("article");
        tarjeta.className = "book-card";

        const portada = document.createElement("img");

        portada.className = "book-cover";

        portada.alt = libro.titulo
            ? "Portada de " + libro.titulo
            : "Portada del recurso";

        const rutaPortada = obtenerRuta(libro.portada_ruta);

        if (rutaPortada) {

            portada.src = rutaPortada;

            portada.onerror = () => {
                portada.hidden = true;
            };

        } else {
            portada.hidden = true;
        }

        const informacion = document.createElement("div");
        informacion.className = "book-info";

        const titulo = document.createElement("h3");
        titulo.textContent = libro.titulo || "Sin título";

        const autor = document.createElement("p");

        autor.textContent =
            "Autor: " +
            (libro.autor || libro.profesor || "No especificado");

        const formato = document.createElement("span");
        formato.className = "book-format";

        formato.textContent =
            String(libro.formato || "Documento").toUpperCase();

        informacion.append(titulo, autor, formato);

        if (libro.nombre_categoria) {

            const categoria = document.createElement("p");

            categoria.className = "book-category";

            categoria.textContent =
                "Categoría: " + libro.nombre_categoria;

            informacion.appendChild(categoria);
        }

        if (libro.nombre_materia) {

            const materia = document.createElement("p");

            materia.className = "book-category";

            materia.textContent =
                "Materia: " + libro.nombre_materia;

            informacion.appendChild(materia);
        }

        const acciones = document.createElement("div");
        acciones.className = "book-actions";

        const botonLeer = document.createElement("button");

        botonLeer.type = "button";
        botonLeer.className = "btn-leer";

        const iconoLeer = document.createElement("i");

        iconoLeer.className = "fa fa-book-open";
        iconoLeer.setAttribute("aria-hidden", "true");

        botonLeer.append(
            iconoLeer,
            document.createTextNode(" Leer")
        );

        botonLeer.setAttribute(
            "aria-label",
            "Leer " + (libro.titulo || "recurso")
        );

        botonLeer.addEventListener("click", () => {

            const rutaArchivo = obtenerRuta(libro.archivo_ruta);

            if (!rutaArchivo) {

                alert("Este recurso no tiene un archivo disponible.");

                return;
            }

            window.open(
                rutaArchivo,
                "_blank",
                "noopener,noreferrer"
            );
        });

        acciones.appendChild(botonLeer);

        tarjeta.append(portada, informacion, acciones);

        bookGrid.appendChild(tarjeta);
    }

    /* =====================================
       LIMPIAR BÚSQUEDA Y FILTROS
    ===================================== */

    function limpiarBusqueda() {

        buscador.value = "";
        buscador.focus();

        aplicarFiltros();
    }

    function limpiarFiltros() {

        buscador.value = "";
        filtroFormato.value = "";
        filtroCategoria.value = "";
        ordenar.value = "az";

        aplicarFiltros();
    }

    buscador.addEventListener("input", aplicarFiltros);

    filtroFormato.addEventListener("change", aplicarFiltros);

    filtroCategoria.addEventListener("change", aplicarFiltros);

    ordenar.addEventListener("change", aplicarFiltros);

    btnLimpiarBusqueda.addEventListener(
        "click",
        limpiarBusqueda
    );

    btnLimpiarFiltros.addEventListener(
        "click",
        limpiarFiltros
    );

    /* =====================================
       MENÚ DE PERFIL
    ===================================== */

    function cerrarMenuPerfil() {

        profileMenu.classList.remove("active");

        profileButton.setAttribute("aria-expanded", "false");
    }

    function abrirMenuPerfil() {

        profileMenu.classList.add("active");

        profileButton.setAttribute("aria-expanded", "true");
    }

    profileButton.addEventListener("click", () => {

        const abierto =
            profileMenu.classList.contains("active");

        if (abierto) {
            cerrarMenuPerfil();
        } else {
            abrirMenuPerfil();
        }
    });

    // Cerrar menú al pulsar fuera.
    document.addEventListener("click", event => {

        if (
            !profileButton.contains(event.target) &&
            !profileMenu.contains(event.target)
        ) {
            cerrarMenuPerfil();
        }
    });

    // Navegación por teclado para NVDA y otros usuarios.
    profileButton.addEventListener("keydown", event => {

        if (
            event.key === "ArrowDown" ||
            event.key === "Enter" ||
            event.key === " "
        ) {

            event.preventDefault();

            abrirMenuPerfil();

            const primerElemento =
                profileMenu.querySelector(
                    'a[role="menuitem"], button[role="menuitem"]'
                );

            if (primerElemento) {
                primerElemento.focus();
            }
        }
    });

    profileMenu.addEventListener("keydown", event => {

        const elementos = Array.from(
            profileMenu.querySelectorAll(
                'a[role="menuitem"], button[role="menuitem"]'
            )
        );

        const indice = elementos.indexOf(document.activeElement);

        if (event.key === "Escape") {

            event.preventDefault();

            cerrarMenuPerfil();
            profileButton.focus();

            return;
        }

        if (event.key === "ArrowDown") {

            event.preventDefault();

            const siguiente =
                (indice + 1) % elementos.length;

            elementos[siguiente].focus();
        }

        if (event.key === "ArrowUp") {

            event.preventDefault();

            const anterior =
                (indice - 1 + elementos.length) % elementos.length;

            elementos[anterior].focus();
        }

        if (event.key === "Tab") {
            cerrarMenuPerfil();
        }
    });

    /* =====================================
       CERRAR SESIÓN
    ===================================== */

    btnCerrarSesion.addEventListener("click", async () => {

        try {

            await solicitarJSON(
                API + "cerrar_sesion.php",
                {
                    method: "POST"
                }
            );

            window.location.href = "./1-login.html";

        } catch (error) {

            console.error("Error al cerrar sesión:", error);

            alert(
                "No se pudo cerrar la sesión. Inténtalo nuevamente."
            );
        }
    });

    /* =====================================
       INICIAR
    ===================================== */

    verificarUsuario();

});