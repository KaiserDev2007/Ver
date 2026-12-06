(() => {
  const SpeechRecognition =
    window.SpeechRecognition || window.webkitSpeechRecognition || null;

  const btnVoz = document.getElementById("btn-voz");
  const estadoEl = document.getElementById("estado-accesibilidad");

  let recognition = null;
  let escuchando = false;

  function notificarEstado(mensaje) {
    if (estadoEl) {
      estadoEl.textContent = mensaje;
    }
  }

  function actualizarBoton(activo) {
    escuchando = activo;

    if (btnVoz) {
      btnVoz.setAttribute("aria-pressed", String(activo));
      btnVoz.textContent = activo
        ? "Detener comandos de voz"
        : "Comandos de voz";
    }
  }

  function normalizarTexto(texto) {
    return texto
      .toLowerCase()
      .normalize("NFD")
      .replace(/[\u0300-\u036f]/g, "")
      .trim();
  }

  function procesarComando(transcripcion) {
    const texto = normalizarTexto(transcripcion);
    const lectura = window.CAIDVA_LECTURA;

    if (!lectura) {
      notificarEstado("El módulo de lectura no está disponible.");
      return;
    }

    notificarEstado(`Comando escuchado: ${texto}.`);

    if (
      texto.includes("leer") ||
      texto.includes("iniciar") ||
      texto.includes("continuar")
    ) {
      if (window.speechSynthesis && window.speechSynthesis.paused) {
        window.speechSynthesis.resume();
        notificarEstado("Lectura reanudada.");
      } else {
        lectura.leerTodo();
      }

    } else if (texto.includes("pausar") || texto.includes("pausa")) {

      if (window.speechSynthesis && window.speechSynthesis.speaking) {
        window.speechSynthesis.pause();
        notificarEstado("Lectura pausada.");
      } else {
        notificarEstado("No hay una lectura en curso para pausar.");
      }

    } else if (texto.includes("reanudar")) {

      if (window.speechSynthesis && window.speechSynthesis.paused) {
        window.speechSynthesis.resume();
        notificarEstado("Lectura reanudada.");
      } else {
        notificarEstado("No hay una lectura pausada.");
      }

    } else if (
      texto.includes("detener") ||
      texto.includes("parar") ||
      texto.includes("stop")
    ) {
      lectura.detener();

    } else if (
      texto.includes("siguiente") ||
      texto.includes("proximo")
    ) {
      lectura.siguienteParrafo();

    } else if (
      texto.includes("anterior") ||
      texto.includes("atras")
    ) {
      lectura.parrafoAnterior();

    } else if (texto.includes("contraste")) {

      document.body.classList.toggle("alto-contraste");

      const activo = document.body.classList.contains("alto-contraste");

      notificarEstado(
        activo
          ? "Alto contraste activado."
          : "Alto contraste desactivado."
      );

    } else {
      notificarEstado(
        "Comando no reconocido. Puedes decir: leer, pausar, reanudar, detener, siguiente, anterior o contraste."
      );
    }
  }

  function iniciarEscucha() {
    if (!SpeechRecognition) {
      notificarEstado(
        "El reconocimiento de voz no es compatible con este navegador."
      );
      return;
    }

    if (!recognition) {
      recognition = new SpeechRecognition();

      recognition.lang = "es-ES";
      recognition.interimResults = false;
      recognition.maxAlternatives = 1;
      recognition.continuous = false;

      recognition.onstart = () => {
        actualizarBoton(true);
        notificarEstado(
          "Micrófono activo. Di un comando de lectura."
        );
      };

      recognition.onresult = (event) => {
        const ultimo = event.results[event.results.length - 1];

        if (ultimo && ultimo[0]) {
          procesarComando(ultimo[0].transcript);
        }
      };

      recognition.onerror = (event) => {
        actualizarBoton(false);

        if (event.error === "not-allowed") {
          notificarEstado(
            "Permiso de micrófono denegado. Actívalo en el navegador."
          );
        } else if (event.error === "no-speech") {
          notificarEstado(
            "No se detectó voz. Pulsa nuevamente para intentarlo."
          );
        } else if (event.error !== "aborted") {
          notificarEstado(
           ` Error en el reconocimiento de voz: ${event.error}.`
          );
        }
      };

      recognition.onend = () => {
        actualizarBoton(false);
      };
    }

    try {
      recognition.start();
    } catch (error) {
      actualizarBoton(false);
      notificarEstado(
        "No se pudo iniciar el micrófono. Inténtalo nuevamente."
      );
    }
  }

  function detenerEscucha() {
    if (recognition && escuchando) {
      try {
        recognition.stop();
      } catch (error) {
        // El reconocimiento puede haberse detenido previamente.
      }
    }

    actualizarBoton(false);
    notificarEstado("Comandos de voz desactivados.");
  }

  function alternarEscucha() {
    if (escuchando) {
      detenerEscucha();
    } else {
      iniciarEscucha();
    }
  }

  if (btnVoz) {
    btnVoz.addEventListener("click", alternarEscucha);
  }

  window.addEventListener("beforeunload", () => {
    if (recognition && escuchando) {
      try {
        recognition.abort();
      } catch (error) {
        // Ignorar al salir de la página.
      }
    }
  });

})();