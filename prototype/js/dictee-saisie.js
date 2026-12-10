(() => {
  const main = document.querySelector('#dictee-cycle')?.closest('main');
  if (!main) return;
  let sending = false;
  const status = () => main.querySelector('#statut-envoi-dictee');
  const message = (value) => { if (status()) status().textContent = value; };
  const labels = {
    audio: 'Transcription de votre message…', comprendre: 'Préparation des modifications…',
    capturer: 'Traitement de votre instruction…', confirmer: 'Enregistrement en cours…', reviser: 'Actualisation de l’aperçu…',
  };
  const attenteCapture = 'karukera:recu:agenda';
  async function verifierCapture() {
    const commande = sessionStorage.getItem(attenteCapture);
    const csrf = main.querySelector('input[name=csrf]')?.value;
    if (!commande || !csrf) return;
    try {
      const rep = await fetch('/admin/dictee', {method:'POST',
        body:new URLSearchParams({operation:'recu_capture',commande,csrf})});
      if (!rep.ok || rep.redirected) throw new Error();
      const resultat = await rep.json();
      if (resultat.canonical_id && ['created','updated'].includes(resultat.execution_status)) {
        const lien = document.createElement('a');
        lien.href='/admin/demandes/fiche?id='+Number(resultat.canonical_id);
        lien.textContent='Ouvrir la demande n° '+resultat.canonical_id;
        message('Enregistrement retrouvé. ');
        status()?.append(lien);
        const suite = document.createElement('a');
        suite.href='/admin/demandes/dictee?dossier='+Number(resultat.canonical_id);
        suite.textContent='Continuer la dictée de ce dossier';
        status()?.append(' · ',suite);
        sessionStorage.removeItem(attenteCapture);
      } else if (resultat.execution_status==='not_requested') {
        sessionStorage.removeItem(attenteCapture);
        message(resultat.next_question || resultat.message || 'Aucune écriture effectuée.');
      } else {
        message('Aucun reçu pour le moment. Renvoyez la même instruction pour vérifier son résultat.');
      }
    } catch { message('Résultat encore inconnu. Rechargez la dictée pour vérifier le reçu.'); }
  }
  if (sessionStorage.getItem(attenteCapture)) void verifierCapture();
  main.addEventListener('change', (event) => {
    const field = event.target;
    if (field.id === 'dictee-audio') {
      field.setCustomValidity(field.files[0]?.size > Number(field.dataset.maxBytes) ? 'Le fichier dépasse 16 Mio.' : '');
      field.reportValidity();
    }
  });
  const dirty = event => {
    if (!event.target.closest('[data-revision-form]')) return;
    const button = main.querySelector('[data-confirmation]');
    if (button) button.disabled = true;
    message('Actualisez l’aperçu pour relire vos corrections avant de confirmer.');
  };
  main.addEventListener('input', dirty);
  main.addEventListener('change', dirty);

  main.addEventListener('submit', async event => {
    const form = event.target;
    if (!form.closest('#dictee-cycle') || form.closest('dialog') || event.defaultPrevented) return;
    const action = event.submitter?.name === 'action' ? event.submitter.value : form.querySelector('input[name=action]')?.value;
    if (!action) return;
    event.preventDefault();
    if (sending) return;
    const data = new FormData(form, event.submitter);
    data.set('action',action);
    if (action === 'capturer') {
      const precedente=sessionStorage.getItem(attenteCapture);
      if (precedente && precedente!==data.get('commande')) {
        await verifierCapture();
        if (sessionStorage.getItem(attenteCapture)) return;
        message('Résultat vérifié. Relisez le dossier avant la prochaine instruction.');
        return;
      }
      sessionStorage.setItem(attenteCapture,data.get('commande'));
      main.querySelector('#recu-capture')?.remove();
    }
    if (action === 'audio') {
      const draft = main.querySelector('#texte-dictee')?.value;
      if (draft) data.set('draft_text', draft);
    }
    sending = true;
    main.setAttribute('aria-busy', 'true');
    message(labels[action] || '');
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), action === 'audio' ? 95000 : 15000);
    try {
      const result = await fetch(form.getAttribute('action'), { method: 'POST', body: data, signal:controller.signal });
      const html = await result.text();
      const page = new DOMParser().parseFromString(html, 'text/html');
      const next = page.querySelector('main');
      if (!next?.querySelector('#dictee-cycle') || (!result.ok && [403, 413, 503].includes(result.status))) {
        message(page.querySelector('[role=alert]')?.textContent || (next ? 'Reconnectez-vous puis reprenez la préparation.' : html.slice(0, 350)) || 'Envoi interrompu. Votre saisie est conservée.');
        return;
      }
      if (!result.ok && action === 'reviser') {
        message(page.querySelector('[role=alert]')?.textContent || 'La correction reste à vérifier.');
        return;
      }
      if (action==='capturer' && result.ok) sessionStorage.removeItem(attenteCapture);
      main.replaceChildren(...next.childNodes);
      main.dispatchEvent(new CustomEvent('dictee-affichee', { bubbles: true }));
      const focus = main.querySelector('[role=alert]') || (action === 'audio' ? main.querySelector('#texte-dictee') : main.querySelector('#titre-proposition') || main.querySelector('#texte-dictee'));
      if (focus) { if (!focus.matches('textarea')) focus.tabIndex = -1; focus.focus(); }
    } catch (error) {
      message((error.name === 'AbortError' ? 'Délai de réponse dépassé.' : 'Réponse indisponible.') + ' Votre saisie est conservée. Réessayez le même envoi pour retrouver le résultat.');
      if (action==='capturer') await verifierCapture();
    } finally {
      clearTimeout(timer);
      sending = false;
      main.removeAttribute('aria-busy');
    }
  });

  // Le complément utilise l'écran et les formulaires canoniques, dans la même page.
  main.addEventListener('click', async event => {
    const link = event.target.closest('a[data-completer-manuel]');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    const modal = document.createElement('dialog');
    modal.setAttribute('aria-label', 'Compléter la fiche');
    modal.className = 'dictee-complement';
    const close = document.createElement('button');
    close.type = 'button'; close.className = 'btn outline'; close.textContent = 'Fermer et revenir au résultat';
    const content = document.createElement('div');
    const feedback = document.createElement('p');
    feedback.setAttribute('role','status');
    modal.append(close, feedback, content);
    main.append(modal);
    close.addEventListener('click', () => modal.close());
    modal.addEventListener('close', () => { modal.remove(); link.focus(); }, { once: true });
    modal.showModal();
    let pending = false;
    async function load(url, init) {
      if (pending) return;
      pending = true;
      feedback.textContent = init ? 'Enregistrement en cours…' : 'Ouverture de la fiche…';
      try {
        const response = await fetch(url, init);
        const html = await response.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const panel = doc.querySelector('main');
        if (!panel || response.status >= 500 || response.url.includes('/connexion')) {
          feedback.textContent = 'La fiche est indisponible. Vos valeurs restent dans le formulaire.';
          return;
        }
        panel.querySelectorAll('script').forEach(el => el.remove());
        panel.querySelectorAll('form').forEach(form => form.setAttribute('action', new URL(form.getAttribute('action') || response.url, response.url)));
        content.replaceChildren(...panel.childNodes);
        feedback.textContent = response.ok ? '' : 'Vérifiez les indications du formulaire.';
        const field = url.hash && content.querySelector('[id="completer"]');
        (field || close).focus();
      } catch {
        feedback.textContent = 'Réponse indisponible. Vérifiez la fiche avant de reprendre.';
      } finally { pending = false; }
    }
    modal.addEventListener('submit', event => {
      event.preventDefault();
      event.stopPropagation();
      const form = event.target;
      const target = new URL(form.getAttribute('action'), location.href);
      const fields = new FormData(form, event.submitter);
      if (form.method.toLowerCase() === 'get') {
        for (const [k,v] of fields) target.searchParams.set(k,v);
        load(target);
      } else load(target, { method:'POST', body:fields });
    });
    await load(new URL(link.href));
  });
})();
