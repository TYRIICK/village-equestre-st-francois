import { createHash, createHmac, timingSafeEqual } from 'node:crypto';
import { GoogleAuth } from 'google-auth-library';
import { getStore } from '@netlify/blobs';

const offers = new Map([
    ['balad', 'Balade à cheval'], ['chimen', 'Tour en main'],
    ['ti', 'Anniversaire'], ['lekol', 'Sortie scolaire'], ['seminaire', 'Séminaire'],
]);
const timeZone = 'America/Guadeloupe';
const maxBodyBytes = 4096;
const uuid = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
const localDateFormat = new Intl.DateTimeFormat('sv-SE', {
    year: 'numeric', month: '2-digit', day: '2-digit', timeZone,
});

const hash = input => createHash('sha256').update(input).digest('hex');
const periods = { matin: 'Matin', 'apres-midi': 'Après-midi', indifferent: 'Sans préférence' };
const approvalLifetimeMs = 30 * 24 * 60 * 60 * 1000;
const json = (body, status = 200) => Response.json(body, {
    status,
    headers: { 'cache-control': 'no-store', 'x-content-type-options': 'nosniff' },
});

function requestedDate(date, now) {
    if (typeof date !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(date)) return false;
    const parsed = new Date(date + 'T12:00:00Z');
    return Number.isFinite(parsed.valueOf()) && parsed.toISOString().slice(0, 10) === date
        && date >= localDateFormat.format(now);
}

function isText(value, minimum, maximum) {
    return typeof value === 'string' && value.trim().length >= minimum
        && value.length <= maximum && !/[\x00-\x1f\x7f]/.test(value);
}

function requestDetails(value, now) {
    if (!value || !offers.has(value.offerId) || !requestedDate(value.date, now)
        || !['matin', 'apres-midi', 'indifferent'].includes(value.period)
        || !isText(value.name, 2, 100)
        || !isText(value.email, 5, 254) || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value.email)
        || !Number.isSafeInteger(value.participants) || value.participants < 1
        || (value.phone != null && (!isText(value.phone, 6, 32) || !/^\+?[0-9 .()\-]+$/.test(value.phone)))) {
        return null;
    }
    return {
        offerId: value.offerId, date: value.date, period: value.period, name: value.name.trim(),
        email: value.email.trim(), phone: value.phone?.trim() || null, participants: value.participants,
    };
}

async function smallText(request, contentType) {
    if (request.headers.get('content-type')?.split(';')[0].trim().toLowerCase() !== contentType
        || !request.body) return null;
    const reader = request.body.getReader();
    const decoder = new TextDecoder('utf-8', { fatal: true });
    let bytes = 0;
    let value = '';
    try {
        for (;;) {
            const chunk = await reader.read();
            if (chunk.done) return value + decoder.decode();
            bytes += chunk.value.byteLength;
            if (bytes > maxBodyBytes) return null;
            value += decoder.decode(chunk.value, { stream: true });
        }
    } catch {
        return null;
    } finally {
        await reader.cancel().catch(() => {});
    }
}

async function smallJson(request) {
    try {
        return JSON.parse(await smallText(request, 'application/json'));
    } catch {
        return null;
    }
}

function escapeCalendar(value) {
    return value.replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);
}

function confirmedEvent(id, record, slot) {
    const { details, fingerprint } = record;
    return {
        id,
        summary: 'Réservation confirmée · ' + offers.get(details.offerId),
        start: { dateTime: slot.start, timeZone },
        end: { dateTime: slot.end, timeZone },
        description: [
            'Réservation confirmée par le Haras. Référence : ' + id.slice(5, 21),
            'Moment souhaité : ' + periods[details.period],
            'Participants : ' + details.participants,
            'Contact : ' + escapeCalendar(details.name),
            'Courriel : ' + escapeCalendar(details.email),
            ...(details.phone ? ['Téléphone : ' + escapeCalendar(details.phone)] : []),
        ].join('\n'),
        transparency: 'opaque',
        visibility: 'default',
        reminders: { useDefault: false },
        extendedProperties: { private: { harasRequest: fingerprint, harasSlot: hash(slot.start + slot.end) } },
    };
}

function approvalSignature(secret, id, expiresAt) {
    return createHmac('sha256', secret).update('haras-reservation:' + id + ':' + expiresAt).digest('hex');
}

function validApproval(secret, id, expiresAt, signature, now) {
    return typeof secret === 'string' && secret.length >= 32
        && /^haras[a-f0-9]{64}$/.test(id) && /^\d{13}$/.test(expiresAt)
        && Number(expiresAt) > now.getTime() && /^[a-f0-9]{64}$/.test(signature)
        && timingSafeEqual(Buffer.from(signature), Buffer.from(approvalSignature(secret, id, expiresAt)));
}

function approvalPage(title, body, status = 200) {
    return new Response(`<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport"
content="width=device-width, initial-scale=1"><title>${title} · Le Haras</title></head>
<body><main><h1>${title}</h1>${body}</main></body></html>`, {
        status,
        headers: {
            'content-type': 'text/html; charset=utf-8', 'cache-control': 'no-store',
            'referrer-policy': 'no-referrer', 'x-robots-tag': 'noindex, nofollow',
            'x-content-type-options': 'nosniff',
            'content-security-policy': "default-src 'none'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'",
        },
    });
}

function approvalForm(record, ticket) {
    const { details } = record;
    return approvalPage('Confirmer une réservation', `
<p>${escapeCalendar(offers.get(details.offerId))} · ${details.participants} participant(s)</p>
<p>Date souhaitée : ${escapeCalendar(details.date)} · ${periods[details.period]}</p>
<p>Vérifiez la disponibilité et choisissez le créneau exact. Toutes les heures sont locales, en Guadeloupe.</p>
<form action="/api/reservations/confirmer" method="post">
<input type="hidden" name="id" value="${ticket.id}">
<input type="hidden" name="expiration" value="${ticket.expiresAt}">
<input type="hidden" name="signature" value="${ticket.signature}">
<p><label>Date <input name="date" type="date" required value="${escapeCalendar(details.date)}"></label></p>
<p><label>Début <input name="start" type="time" required></label></p>
<p><label>Fin <input name="end" type="time" required></label></p>
<button type="submit">Confirmer et ajouter à Google Agenda</button>
</form>`);
}

function approvedSlot(form, now) {
    const date = form.get('date');
    const start = form.get('start');
    const end = form.get('end');
    const time = /^(?:[01]\d|2[0-3]):[0-5]\d$/;
    if (!requestedDate(date, now) || typeof start !== 'string' || typeof end !== 'string'
        || !time.test(start) || !time.test(end) || start >= end) return null;
    const first = `${date}T${start}:00-04:00`;
    if (Date.parse(first) <= now.getTime()) return null;
    return { start: first, end: `${date}T${end}:00-04:00` };
}

async function formSubmission(request) {
    if (request.headers.get('origin') !== new URL(request.url).origin) return null;
    const body = await smallText(request, 'application/x-www-form-urlencoded');
    return body === null ? null : new URLSearchParams(body);
}

async function approve(request, dependencies, now) {
    const { getCalendar, getRequests, secret } = dependencies;
    if (!['GET', 'POST'].includes(request.method)) return approvalPage('Méthode non autorisée', '', 405);
    const fields = request.method === 'GET' ? new URL(request.url).searchParams : await formSubmission(request);
    const ticket = {
        id: fields?.get('id') ?? '', expiresAt: fields?.get('expiration') ?? '',
        signature: fields?.get('signature') ?? '',
    };
    if (!validApproval(secret, ticket.id, ticket.expiresAt, ticket.signature, now)) {
        return approvalPage('Lien indisponible', '<p>Ce lien est invalide ou a expiré.</p>', 403);
    }

    const store = getRequests();
    const record = await store.find(ticket.id);
    if (!record) return approvalPage('Demande introuvable', '', 404);
    if (request.method === 'GET') return approvalForm(record, ticket);
    const slot = approvedSlot(fields, now);
    if (!slot) return approvalPage('Créneau invalide', '<p>Revenez au formulaire et choisissez une date et des heures valides.</p>', 400);

    const calendar = await getCalendar();
    if (!calendar) return approvalPage('Agenda indisponible', '<p>Réessayez plus tard.</p>', 503);
    const event = confirmedEvent(ticket.id, record, slot);
    try {
        const existing = await calendar.find(ticket.id);
        if (!existing) await calendar.insert(event);
        else if (!existing.extendedProperties?.private?.harasSlot) {
            if (existing.extendedProperties?.private?.harasRequest !== record.fingerprint || !existing.etag) {
                return approvalPage('Conflit de réservation', '', 409);
            }
            await calendar.update(event, existing.etag);
        } else if (existing.extendedProperties.private.harasSlot !== event.extendedProperties.private.harasSlot) {
            return approvalPage('Réservation déjà confirmée', '<p>Le créneau enregistré est différent. Consultez Google Agenda.</p>', 409);
        }
    } catch (error) {
        if (![409, 412].includes(error?.response?.status)) throw error;
        const winner = await calendar.find(ticket.id);
        if (winner?.extendedProperties?.private?.harasSlot !== event.extendedProperties.private.harasSlot) {
            return approvalPage('Réservation déjà traitée', '<p>Consultez Google Agenda avant une nouvelle validation.</p>', 409);
        }
    }
    return approvalPage('Réservation confirmée', '<p>Le créneau confirmé est enregistré dans Google Agenda.</p>');
}

export function reservationHandler({ getCalendar, getRequests, notify, secret, now = () => new Date() }) {
    return async (request, context) => {
        const action = context.params.action;
        if (action === 'confirmer') {
            try {
                return await approve(request, { getCalendar, getRequests, secret }, now());
            } catch {
                return approvalPage('Enregistrement indisponible', '<p>Réessayez plus tard.</p>', 502);
            }
        }
        const submitting = action === 'demandes';
        if (!submitting && action !== 'verifier') return json({ error: 'NOT_FOUND' }, 404);
        if (request.method !== 'POST') return json({ error: 'METHOD_NOT_ALLOWED' }, 405);
        const key = request.headers.get('idempotency-key') ?? '';
        if (request.headers.get('origin') !== new URL(request.url).origin || !uuid.test(key)) {
            return json({ error: 'INVALID_REQUEST' }, 400);
        }

        const details = submitting ? requestDetails(await smallJson(request), now()) : null;
        if (submitting && !details) return json({ error: 'INVALID_REQUEST' }, 400);
        const id = 'haras' + hash(key.toLowerCase());
        const fingerprint = submitting ? hash(id + JSON.stringify(details)) : null;
        const receipt = { requestId: id.slice(5, 21), status: 'PENDING_REVIEW' };

        try {
            if (!getRequests || !notify || typeof secret !== 'string' || secret.length < 32) {
                return json({ error: 'RESERVATION_UNAVAILABLE' }, 503);
            }
            const store = getRequests();
            if (submitting) {
                await store.create(id, {
                    fingerprint, details, origin: new URL(request.url).origin,
                    expiresAt: String(now().getTime() + approvalLifetimeMs),
                });
            }
            const record = await store.find(id);
            if (!record) {
                if (submitting) return json({ error: 'RESERVATION_UNAVAILABLE' }, 502);
                const calendar = await getCalendar();
                if (!calendar) return json({ error: 'CALENDAR_UNAVAILABLE' }, 503);
                const legacy = await calendar.find(id);
                return legacy?.extendedProperties?.private?.harasRequest
                    ? json(receipt) : json({ error: 'NOT_FOUND' }, 404);
            }
            if (submitting && record.fingerprint !== fingerprint) return json({ error: 'REQUEST_CONFLICT' }, 409);
            if (!await store.wasNotified(id)) {
                if (Number(record.expiresAt) <= now().getTime()) return json({ error: 'NOT_FOUND' }, 404);
                const link = new URL('/api/reservations/confirmer', record.origin);
                link.search = new URLSearchParams({
                    id, expiration: record.expiresAt, signature: approvalSignature(secret, id, record.expiresAt),
                });
                await notify({ id, details: record.details, link });
                await store.markNotified(id);
            }
            return json(receipt, submitting ? 202 : 200);
        } catch {
            console.warn('Service de réservation indisponible');
            return json({ error: 'RESERVATION_UNAVAILABLE' }, 502);
        }
    };
}

let googleCalendar;
async function configuredCalendar() {
    const calendarId = process.env.HARAS_GOOGLE_CALENDAR_ID;
    const account = process.env.HARAS_GOOGLE_SERVICE_ACCOUNT;
    if (!calendarId || !account) return null;
    if (!googleCalendar) {
        const auth = new GoogleAuth({
            credentials: JSON.parse(account),
            scopes: ['https://www.googleapis.com/auth/calendar.events'],
        });
        const base = 'https://www.googleapis.com/calendar/v3/calendars/' + encodeURIComponent(calendarId) + '/events';
        googleCalendar = {
            async find(id) {
                try {
                    const { data } = await auth.request({ url: base + '/' + id, timeout: 5000 });
                    return data.status === 'cancelled' ? null : data;
                } catch (error) {
                    if ([404, 410].includes(error?.response?.status)) return null;
                    throw error;
                }
            },
            async insert(event) {
                await auth.request({
                    url: base + '?sendUpdates=none', method: 'POST', data: event, timeout: 5000,
                });
            },
            async update({ id, ...event }, etag) {
                await auth.request({
                    url: base + '/' + id + '?sendUpdates=none', method: 'PATCH',
                    headers: { 'If-Match': etag }, data: event, timeout: 5000,
                });
            },
        };
    }
    return googleCalendar;
}

function configuredRequests() {
    const store = getStore({ name: 'haras-reservations', consistency: 'strong' });
    return {
        find: id => store.get(id, { type: 'json' }),
        create: (id, value) => store.setJSON(id, value, { onlyIfNew: true }),
        wasNotified: id => store.get(id + '-notified'),
        markNotified: id => store.set(id + '-notified', 'sent', { onlyIfNew: true }),
    };
}

async function sendReservationEmail({ id, details, link }) {
    const apiKey = process.env.HARAS_RESEND_API_KEY;
    const from = process.env.HARAS_RESERVATION_FROM;
    if (!apiKey || !from) throw new Error('Messagerie non configurée');
    const response = await fetch('https://api.resend.com/emails', {
        method: 'POST',
        headers: {
            Authorization: 'Bearer ' + apiKey, 'Content-Type': 'application/json',
            'Idempotency-Key': 'haras-reservation/' + id,
        },
        body: JSON.stringify({
            from, to: ['contact.leharas@gmail.com'], reply_to: details.email,
            subject: 'Demande à valider · ' + offers.get(details.offerId) + ' · ' + id.slice(5, 21),
            text: [
                'Activité : ' + offers.get(details.offerId), 'Date souhaitée : ' + details.date,
                'Moment souhaité : ' + periods[details.period], 'Participants : ' + details.participants,
                'Nom : ' + details.name, 'Courriel : ' + details.email,
                ...(details.phone ? ['Téléphone : ' + details.phone] : []),
                '', 'Vérifier et confirmer dans Google Agenda :', link.href,
            ].join('\n'),
        }),
        signal: AbortSignal.timeout(6000),
    });
    if (!response.ok) throw new Error('Notification refusée');
}

export default reservationHandler({
    getCalendar: configuredCalendar, getRequests: configuredRequests, notify: sendReservationEmail,
    secret: process.env.HARAS_APPROVAL_SECRET,
});

export const config = {
    path: '/api/reservations/:action',
    rateLimit: { windowLimit: 20, windowSize: 60, aggregateBy: ['ip', 'domain'] },
};
