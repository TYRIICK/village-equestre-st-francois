const form = document.getElementById('demande-reservation');
const verify = document.getElementById('verifier-reservation');
const status = document.getElementById('statut-reservation');
const submit = form.querySelector('button[type="submit"]');
const storageKey = 'haras:demande-google:en-cours';
let key;

try { key = sessionStorage.getItem(storageKey); } catch { /* La demande reste vérifiable sur cet écran. */ }

function remember(value) {
    key = value;
    try {
        if (value) sessionStorage.setItem(storageKey, value);
        else sessionStorage.removeItem(storageKey);
    } catch { /* Les données de contact restent dans le formulaire. */ }
}

function lockFields(locked) {
    for (const field of form.querySelectorAll('input, select')) field.disabled = locked;
    submit.disabled = locked;
    verify.hidden = !locked;
}

async function ask(action, body) {
    submit.disabled = true;
    verify.disabled = true;
    status.textContent = action === 'demandes' ? 'Envoi en cours…' : 'Vérification en cours…';
    try {
        const response = await fetch('/api/reservations/' + action, {
            method: 'POST',
            headers: { 'content-type': 'application/json', 'idempotency-key': key },
            body: JSON.stringify(body),
            signal: AbortSignal.timeout(12000),
        });
        if (response.ok) {
            const result = await response.json();
            if (result.status !== 'PENDING_REVIEW' || typeof result.requestId !== 'string') throw new Error();
            remember(null);
            form.reset();
            form.hidden = true;
            status.textContent = 'Demande reçue, en attente de validation par le Haras. Référence ' + result.requestId + '.';
            return;
        }
        if (response.status === 400 || (action === 'verifier' && response.status === 404)) {
            if (response.status === 400) remember(null);
            lockFields(false);
            status.textContent = response.status === 400
                ? 'Vérifiez la date et les coordonnées avant de réessayer.'
                : 'Demande introuvable. Réessayez l’envoi ou contactez le Haras.';
            return;
        }
        throw new Error();
    } catch {
        lockFields(true);
        status.textContent = 'Réponse indisponible. Vérifiez la demande avant de la renvoyer.';
    } finally {
        verify.disabled = false;
    }
}

form.elements.date.min = new Intl.DateTimeFormat('sv-SE', {
    year: 'numeric', month: '2-digit', day: '2-digit', timeZone: 'America/Guadeloupe',
}).format();
if (key) lockFields(true);
form.hidden = false;

form.addEventListener('submit', event => {
    event.preventDefault();
    const data = Object.fromEntries(new FormData(form));
    data.participants = Number(data.participants);
    data.phone = data.phone.trim() || null;
    if (!key) remember(crypto.randomUUID());
    lockFields(true);
    void ask('demandes', data);
});

verify.addEventListener('click', () => void ask('verifier', {}));
