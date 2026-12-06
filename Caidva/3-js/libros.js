(() => {
  const API_LIBROS = "../4-backend/obtener_libros_biblioteca.php";

  const tituloEl = document.getElementById("titulo-material");
  const cuerpoEl = document.getElementById("cuerpo-lectura");
  const estadoEl = document.getElementById("estado-accesibilidad");

  function notificarEstado(mensaje) {
    if (estadoEl) {
      estadoEl.textContent = mensaje;
    }
  }

  // Consultar libros publicados en el backend
  async function obtenerLibrosDesdeBackend() {
    const respuesta = await fetch(API_LIBROS, {
      method: "GET",
      credentials: "same-origin",
      headers: {
        "Accept": "application/json"
      }
    });

    if (!respuesta.ok) {
      throw new Error(`Error HTTP ${respuesta.status}`);
    }

    const datos = await respuesta.json();

    if (!datos.success || !Array.isArray(datos.libros)) {
      throw new Error(datos.error || "No se pudieron obtener los libros.");
    }

    return datos.libros;
  }

  // Preparar la ruta del documento almacenado
  function obtenerRutaArchivo(libro) {
    const ruta = String(libro.archivo_ruta || "").replace(/^\/+/, "");

    if (
      !ruta.startsWith("uploads/libros/") ||
      ruta.includes("..")
    ) {
      throw new Error("La ruta del documento no es válida.");
    }

    return "../4-backend/" +
      ruta.split("/").map(encodeURIComponent).join("/");
  }

  // Dividir texto en párrafos
  function textoAParrafos(texto) {
    return texto
      .split(/\r?\n\s*\r?\n|\r?\n/)
      .map((bloque) => bloque.trim())
      .filter((bloque) => bloque.length > 0);
  }

  // Mostrar los párrafos en el lector
  function mostrarParrafos(texto) {
    const parrafos = textoAParrafos(texto);

    cuerpoEl.replaceChildren();

    if (parrafos.length === 0) {
      notificarEstado("El documento no contiene texto para mostrar.");
      return;
    }

    parrafos.forEach((textoParrafo) => {
      const p = document.createElement("p");
      p.textContent = textoParrafo;
      cuerpoEl.appendChild(p);
    });

    if (
      window.CAIDVA_LECTURA &&
      typeof window.CAIDVA_LECTURA.refrescarParrafos === "function"
    ) {
      window.CAIDVA_LECTURA.refrescarParrafos();
    }

    notificarEstado(
      `Libro cargado. Contiene ${parrafos.length} párrafos.`
    );
  }

  // Crear un enlace al documento original
  function mostrarEnlaceDocumento(url, nombre) {
    cuerpoEl.replaceChildren();

    const mensaje = document.createElement("p");
    mensaje.textContent =
      "El documento está publicado, pero todavía falta implementar la extracción de su texto para mostrarlo en el lector accesible.";

    const enlace = document.createElement("a");
    enlace.href = url;
    enlace.target = "_blank";
    enlace.rel = "noopener noreferrer";
    enlace.textContent = `Abrir documento original: ${nombre}`;

    cuerpoEl.append(mensaje, enlace);

    notificarEstado(
      `El documento se encontró. La extracción de texto para lectura accesible está pendiente.`
    );
  }

  // Cargar el libro seleccionado
  async function renderizarLibroEnLectura() {
    if (!cuerpoEl) return;

    const parametros = new URLSearchParams(window.location.search);
    const idLibro = parametros.get("id");

    if (!idLibro) {
      notificarEstado("No se ha seleccionado ningún libro.");
      return;
    }

    try {
      notificarEstado("Cargando libro...");

      const libros = await obtenerLibrosDesdeBackend();

      const libro = libros.find(
        (item) => String(item.id_libro) === String(idLibro)
      );

      if (!libro) {
        throw new Error(
          "No se encontró el libro o no está publicado."
        );
      }

      if (tituloEl) {
        tituloEl.textContent = libro.titulo || "Libro sin título";
      }

      const urlArchivo = obtenerRutaArchivo(libro);
      const formato = String(libro.formato || "").toUpperCase();

      // TXT puede cargarse directamente como texto
      if (formato === "TXT") {
        const respuesta = await fetch(urlArchivo, {
          credentials: "same-origin"
        });

        if (!respuesta.ok) {
          throw new Error("No se pudo cargar el archivo de texto.");
        }

        const contenido = await respuesta.text();
        mostrarParrafos(contenido);
        return;
      }

      // Los demás formatos requieren extracción de texto
      mostrarEnlaceDocumento(
        urlArchivo,
        libro.archivo_nombre || libro.titulo || "Documento"
      );

    } catch (error) {
      console.error("Error al cargar el libro:", error);

      cuerpoEl.replaceChildren();
      notificarEstado(error.message || "Ocurrió un error al cargar el libro.");
    }
  }

  // Seleccionar un libro desde la biblioteca
  function seleccionarLibroParaLectura(libro, urlLectura = "lectura.html") {
    if (!libro || !libro.id_libro) {
      notificarEstado("No se pudo identificar el libro seleccionado.");
      return;
    }

    const destino = new URL(urlLectura, window.location.href);
    destino.searchParams.set("id", libro.id_libro);

    window.location.href = destino.href;
  }

  // Ejecutar la carga únicamente en la página de lectura
  if (cuerpoEl) {
    renderizarLibroEnLectura();
  }

  // Funciones disponibles para otros archivos JavaScript
  window.CAIDVA_LIBROS = {
    obtenerLibrosDesdeBackend,
    seleccionarLibroParaLectura,
    renderizarLibroEnLectura,
    textoAParrafos
  };

})();