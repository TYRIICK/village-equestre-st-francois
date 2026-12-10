// Le service ASR existant accepte notamment les enregistrements Opus et MP4.
window.installerMicroDictee = function (dialog, transcrire, informer, daterCapture) {
  const bouton = dialog.querySelector("[data-micro]");
  const annuler = dialog.querySelector("[data-abandon-audio]");
  const duree = dialog.querySelector("[data-duree]");
  let session;

  function liberer() {
    const active = session;
    session = null;
    if (active) {
      clearInterval(active.horloge);
      clearTimeout(active.limite);
      if (active.piste?.state === "recording") active.piste.stop();
      active.stream?.getTracks().forEach(track => track.stop());
    }
    annuler.hidden = true;
    duree.textContent = "";
    bouton.textContent = "Dicter au microphone";
    bouton.setAttribute("aria-pressed", "false");
  }
  annuler.onclick = () => { liberer(); informer("Enregistrement annulé. Vous pouvez reprendre la saisie."); };
  bouton.onclick = async () => {
    if (session?.piste?.state === "recording") {
      session.piste.stop();
      return;
    }
    if (session) return;
    if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
      informer("Microphone indisponible. Joignez un audio ou saisissez votre demande.", true);
      return;
    }
    const active = {};
    session = active;
    annuler.hidden = false;
    informer("Ouverture du microphone…");
    try {
      active.stream = await navigator.mediaDevices.getUserMedia({ audio: true });
      if (session !== active) {
        active.stream.getTracks().forEach(track => track.stop());
        return;
      }
      const piste = active.piste = new MediaRecorder(active.stream);
      const blocs = [];
      piste.ondataavailable = event => { if (event.data.size) blocs.push(event.data); };
      piste.onstop = () => {
        if (session !== active) return;
        liberer();
        const audio = new Blob(blocs, { type: piste.mimeType });
        if (!audio.size) informer("Aucun son capturé. Joignez un audio ou saisissez votre demande.", true);
        else transcrire(audio);
      };
      piste.onerror = () => { liberer(); informer("Capture interrompue. Vous pouvez saisir votre demande.", true); };
      await daterCapture();
      if (session !== active) return;
      piste.start();
      bouton.textContent = "Arrêter la dictée";
      bouton.setAttribute("aria-pressed", "true");
      informer("Enregistrement en cours.");
      const depart = performance.now();
      duree.textContent = "0 s";
      active.horloge = setInterval(() => { duree.textContent = Math.floor((performance.now() - depart) / 1000) + " s"; }, 250);
      active.limite = setTimeout(() => { if (piste.state === "recording") piste.stop(); }, 29000);
    } catch (e) {
      if (session !== active) return;
      liberer();
      informer(e.name === "NotAllowedError" ? "Microphone refusé. Joignez un audio ou saisissez votre demande."
        : "Microphone indisponible. Joignez un audio ou saisissez votre demande.", true);
    }
  };
  window.addEventListener("pagehide", liberer);
  return liberer;
};
