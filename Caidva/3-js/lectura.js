(() => {
  const synth = "speechSynthesis" in window ? window.speechSynthesis : null;

  const btnLeer = document.getElementById("btn-leer");
  const btnPausar = document.getElementById("btn-pausar");
  const btnDetener = document.getElementById("btn-detener");
  const btnAnterior = document.getElementById("btn-anterior");
  const btnSiguiente = document.getElementById("btn-siguiente");
  const cuerpoLectura = document.getElementById("cuerpo-lectura");
  const estadoEl = document.getElementById("estado-accesibilidad");

  let parrafos = [];
  let indiceActual = 0;
  let leyendoTodo = false;

  function notificarEstado(mensaje) {
    if (estadoEl) {
      estadoEl.textContent = mensaje;
    }
  }

  function actualizarParrafos() {
    if (!cuerpoLectura) {
      parrafos = [];
      return;
    }
    parrafos = Array.from(cuerpoLectura.querySelectorAll("p")).filter(
      (p) => p.textContent.trim().length > 0
    );
    if (indiceActual >= parrafos.length) {
      indiceActual = 0;
    }
  }

  function limpiarResaltado() {
    parrafos.forEach((p) => {
      p.classList.remove("parrafo-activo");
      p.removeAttribute("aria-current");
    });
  }

  function resaltarParrafo(indice) {
    limpiarResaltado();
    const p = parrafos[indice];
    if (!p) return;
    p.classList.add("parrafo-activo");
    p.setAttribute("aria-current", "step");
    p.scrollIntoView({ behavior: "smooth", block: "center" });
  }

  function leerParrafo(indice, continuarSiguiente = false) {
    actualizarParrafos();

    if (!synth) {
      notificarEstado("La síntesis de voz no está disponible en este navegador.");
      return;
    }

    if (parrafos.length === 0) {
      notificarEstado("No hay párrafos disponibles para leer.");
      return;
    }

    if (indice < 0 || indice >= parrafos.length) {
      detener();
      notificarEstado("Fin de la lectura.");
      return;
    }

    indiceActual = indice;
    leyendoTodo = continuarSiguiente;
    resaltarParrafo(indiceActual);

    synth.cancel();

    const texto = parrafos[indiceActual].textContent.trim();
    const enunciado = new SpeechSynthesisUtterance(texto);
    enunciado.lang = "es-ES";
    enunciado.rate = 1;
    enunciado.pitch = 1;

    enunciado.onend = () => {
      if (leyendoTodo && indiceActual + 1 < parrafos.length) {
        leerParrafo(indiceActual + 1, true);
      } else {
        leyendoTodo = false;
        notificarEstado(`Párrafo ${indiceActual + 1} de ${parrafos.length} completado.`);
      }
    };

    enunciado.onerror = (evento) => {
      if (evento.error !== "interrupted" && evento.error !== "canceled") {
        notificarEstado("Ocurrió un error al reproducir el audio.");
      }
    };

    notificarEstado(`Leyendo párrafo ${indiceActual + 1} de ${parrafos.length}.`);
    synth.speak(enunciado);
  }

  function leerTodo() {
    actualizarParrafos();
    leerParrafo(indiceActual, true);
  }

  function pausarReanudar() {
    if (!synth) return;
    if (synth.speaking && !synth.paused) {
      synth.pause();
      notificarEstado("Lectura pausada.");
    } else if (synth.paused) {
      synth.resume();
      notificarEstado("Lectura reanudada.");
    } else {
      leerTodo();
    }
  }

  function detener() {
    leyendoTodo = false;
    if (synth) {
      synth.cancel();
    }
    limpiarResaltado();
    notificarEstado("Lectura detenida.");
  }

  function siguienteParrafo() {
    actualizarParrafos();
    if (parrafos.length === 0) return;
    const siguiente = Math.min(indiceActual + 1, parrafos.length - 1);
    leerParrafo(siguiente, leyendoTodo);
  }

  function parrafoAnterior() {
    actualizarParrafos();
    if (parrafos.length === 0) return;
    const anterior = Math.max(indiceActual - 1, 0);
    leerParrafo(anterior, leyendoTodo);
  }

  if (btnLeer) btnLeer.addEventListener("click", leerTodo);
  if (btnPausar) btnPausar.addEventListener("click", pausarReanudar);
  if (btnDetener) btnDetener.addEventListener("click", detener);
  if (btnSiguiente) btnSiguiente.addEventListener("click", siguienteParrafo);
  if (btnAnterior) btnAnterior.addEventListener("click", parrafoAnterior);

  window.addEventListener("beforeunload", () => {
    if (synth) synth.cancel();
  });

  actualizarParrafos();

  window.KNOVA_LECTURA = {
    leerTodo,
    leerParrafo,
    pausarReanudar,
    detener,
    siguienteParrafo,
    parrafoAnterior,
    refrescarParrafos: actualizarParrafos
  };
})();