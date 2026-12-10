function initialiserMicroDictee() {
  const button = document.querySelector("#dictee-enregistreur button");
  const message = document.getElementById("statut-micro");
  const file = document.getElementById("dictee-audio");
  if (!button || !message || !file || button.dataset.initialise) return;
  button.dataset.initialise = '1';
  const cancel = document.querySelector('[data-annuler-audio]');
  const elapsed = document.querySelector('[data-duree-audio]');
  if (!navigator.mediaDevices?.getUserMedia || !window.AudioContext || !window.AudioWorkletNode || !window.DataTransfer) {
    message.textContent = "Ce navigateur ne permet pas l’enregistrement au microphone. Vous pouvez joindre un fichier audio ou saisir le texte.";
    return;
  }
  button.disabled = false;
  let recording = null;
  const stopTracks = (stream) => stream?.getTracks().forEach((track) => track.stop());

  function close(session) {
    stopTracks(session.stream);
    if (session.ctx && session.ctx.state !== "closed") session.ctx.close().catch(() => {});
    if (recording === session) recording = null;
    clearTimeout(session.deadline);
    clearInterval(session.clock);
    cancel.hidden = true;
    elapsed.hidden = true;
    button.textContent = "Dicter au microphone";
    button.disabled = false;
  }

  function wavFile(pcm, rate) {
    const header = new DataView(new ArrayBuffer(44 + pcm.length * 2));
    function label(index, text) {
      [...text].forEach((letter, i) => header.setUint8(index + i, letter.charCodeAt(0)));
    }
    label(0, "RIFF");
    header.setUint32(4, header.byteLength - 8, true);
    label(8, "WAVE");
    label(12, "fmt ");
    header.setUint32(16, 16, true);
    header.setUint16(20, 1, true);
    header.setUint16(22, 1, true);
    header.setUint32(24, rate, true);
    header.setUint32(28, rate * 2, true);
    header.setUint16(32, 2, true);
    header.setUint16(34, 16, true);
    label(36, "data");
    header.setUint32(40, pcm.length * 2, true);
    pcm.forEach((value, i) => header.setInt16(44 + i * 2, value, true));
    return new File([header.buffer], "dictee.wav", { type: "audio/wav" });
  }

  button.addEventListener("click", async () => {
    if (recording) {
      if (recording.node) {
        recording.node.port.postMessage("stop");
        button.disabled = true;
      } else {
        close(recording);
        message.textContent = "Dictée interrompue.";
      }
      return;
    }
    const session = {};
    recording = session;
    cancel.hidden = false;
    button.textContent = "Interrompre";
    message.textContent = "Ouverture du microphone…";
    try {
      session.ctx = new AudioContext({ sampleRate: 16000 });
      await session.ctx.resume();
      const stream = await navigator.mediaDevices.getUserMedia({ audio: { channelCount: 1 } });
      if (recording !== session) {
        stopTracks(stream);
        return;
      }
      session.stream = stream;
      await session.ctx.audioWorklet.addModule("/js/dictee-trames.js");
      if (recording !== session) return;
      session.node = new AudioWorkletNode(session.ctx, "trames-dictee", { channelCount: 1 });
      session.node.port.onmessage = ({ data }) => {
        if (recording !== session) return;
        close(session);
        if (!data.pcm.length) {
          message.textContent = "Aucun son capturé. Vous pouvez recommencer.";
          return;
        }
        try {
          const transfer = new DataTransfer();
          transfer.items.add(wavFile(data.pcm, data.rate));
          file.files = transfer.files;
          file.dispatchEvent(new Event("change", { bubbles: true }));
          message.textContent = "Dictée jointe. Choisissez « Transcrire cet audio », puis relisez le texte.";
        } catch {
          message.textContent = "Impossible de joindre la dictée. Choisissez un fichier audio ou saisissez le texte.";
        }
      };
      session.ctx.createMediaStreamSource(stream).connect(session.node);
      session.node.connect(session.ctx.destination); // Sortie silencieuse du worklet.
      button.textContent = "Arrêter la dictée";
      const start = performance.now();
      elapsed.hidden = false;
      elapsed.textContent = "0 s";
      session.clock = setInterval(() => { elapsed.textContent = Math.floor((performance.now() - start) / 1000) + " s"; }, 500);
      message.textContent = "Microphone actif. La dictée s’arrête après 30 secondes.";
      session.deadline = setTimeout(() => {
        if (recording !== session) return;
        stopTracks(stream);
        session.node.port.postMessage("stop");
      }, 30000);
    } catch (error) {
      if (recording !== session) return;
      close(session);
      message.textContent = error.name === "NotAllowedError"
        ? "L’accès au microphone a été refusé. Autorisez-le dans les réglages de ce site, puis réessayez, ou joignez un fichier audio."
        : "Microphone indisponible. Vous pouvez joindre un fichier audio ou saisir le texte.";
    }
  });
  file.form?.addEventListener("submit", (event) => {
    if (!recording) return;
    event.preventDefault();
    message.textContent = "Arrêtez la dictée avant l’envoi.";
    button.focus();
  });
  cancel.addEventListener("click", () => {
    if (recording) close(recording);
    message.textContent = "Enregistrement annulé.";
    button.focus();
  });
  const stop = () => { if (recording) close(recording); };
  document.addEventListener("dictee-affichee", stop, { once:true });
  window.addEventListener("pagehide", stop, { once:true });
}
initialiserMicroDictee();
document.addEventListener('dictee-affichee', initialiserMicroDictee);
