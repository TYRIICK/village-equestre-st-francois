import { createHash } from 'node:crypto';
import { mkdir, writeFile } from 'node:fs/promises';
import { join, resolve } from 'node:path';

const production = process.argv.includes('--production');
const googleReservation = process.argv.includes('--reservation-google');
const source = new URL(googleReservation ? 'http://127.0.0.1:8099' : 'http://127.0.0.1:8098');
const productionOrigin = 'https://leharasadventures.com';
const outputName = process.argv[2];
if (!outputName) throw new Error('Indiquez un nouveau dossier de destination.');
const output = resolve(outputName);
await mkdir(output);

const pagePaths = new Set([
    '/', '/index.html', '/activites', '/la-rencontre', '/plan-et-acces',
    '/mentions-legales', '/evenements', '/groupes', '/client-vitrine.html',
    '/client-reservation.html', '/client-groupes.html',
    '/visite-village', '/visite-aurum', '/visite-integree',
]);
if (googleReservation) pagePaths.add('/demande-reservation');
const assetPath = /^\/(?:assets\/(?:fonts\/)?[a-z0-9.-]+\.(?:css|svg|webp|png|woff2?|txt)|js\/[a-z-]+\.js|styles\.css)$/i;
const pending = new Map();
const pages = [];
const redirects = [];

function enqueue(raw, current = source) {
    const url = new URL(raw.replaceAll('&amp;', '&'), current);
    if (url.origin !== source.origin) return;
    if (url.pathname === '/index.html') url.pathname = '/';
    const isPage = pagePaths.has(url.pathname);
    if (!isPage && !assetPath.test(url.pathname)) return;
    url.hash = '';
    if (!isPage) url.search = '';
    if (url.pathname === '/client-groupes.html') url.searchParams.set('simulation', '1');
    url.searchParams.sort();
    pending.set(url.href, url);
}

function netlifyQuery(url) {
    const query = new URLSearchParams(url.search);
    for (const [key, value] of query) {
        if (!/^[\w-]+$/.test(value)) {
            const hash = createHash('sha256').update(value).digest('hex').slice(0, 16);
            query.set(key, `ref-${hash}`);
        }
    }
    return query;
}

async function save(relative, bytes) {
    const file = join(output, relative);
    await mkdir(resolve(file, '..'), { recursive: true });
    await writeFile(file, bytes);
}

for (const path of pagePaths) {
    if (path !== '/index.html') enqueue(path);
}
enqueue('/visite-integree?depuis=pratique');
enqueue('/visite-aurum?depuis=pratique');
enqueue('/client-reservation.html?produit=balad');
enqueue('/client-reservation.html?produit=balad&depuis=activites');

for (const url of pending.values()) {
    const response = await fetch(url, { headers: { Accept: 'text/html,*/*' } });
    if (!response.ok) throw new Error(`${url.pathname}${url.search} : HTTP ${response.status}`);
    if (assetPath.test(url.pathname)) {
        const content = Buffer.from(await response.arrayBuffer());
        await save(url.pathname.slice(1), content);
        if (url.pathname.endsWith('.css')) {
            for (const [, reference] of content.toString().matchAll(/url\(\s*['"]?([^'")\s]+)['"]?\s*\)/g)) enqueue(reference, url);
        }
        if (url.pathname.endsWith('.js')) {
            for (const [, reference] of content.toString().matchAll(/\bfrom\s+["']((?:\/|\.{1,2}\/)[^"']+)["']/g)) enqueue(reference, url);
        }
        continue;
    }

    let html = (await response.text()).replace(
        /<p id="sim-fallback">[^<]*<a href="[^"]+&amp;mode=classique">ouvrez le formulaire classique<\/a>\.<\/p>/g,
        '<p id="sim-fallback">Pour organiser une sortie, <a href="/plan-et-acces#contact">contactez directement le Haras</a>.</p>',
    );
    if (!html.includes('<!doctype html>') || html.includes('id="titre-noel"')) {
        throw new Error(`Page publique inattendue : ${url.pathname}${url.search}`);
    }
    if (/\bname="csrf"|\bdata-agenda-csrf=/.test(html)) throw new Error(`Données de session dans ${url.pathname}`);
    html = html.replace(/\b(href|src)="(\/[^"]*)"/g, (original, attribute, reference) => {
        enqueue(reference, url);
        const target = new URL(reference.replaceAll('&amp;', '&'), url);
        if (target.origin !== source.origin || !pagePaths.has(target.pathname) || !target.search) return original;
        const query = netlifyQuery(target);
        if (query.toString() === target.searchParams.toString()) return original;
        return `${attribute}="${target.pathname}?${query.toString().replaceAll('&', '&amp;')}${target.hash}"`;
    });
    for (const [, sources] of html.matchAll(/\bsrcset="([^"]+)"/g)) {
        for (const item of sources.split(',')) enqueue(item.trim().split(/\s+/)[0], url);
    }

    const path = url.pathname;
    const documentPath = path.endsWith('.html') ? path.slice(1) : `${path.slice(1)}${path === '/' ? '' : '/'}index.html`;
    const isDefaultGroup = path === '/client-groupes.html' && url.search === '?simulation=1';
    const variant = Boolean(url.search) && !isDefaultGroup;
    const file = variant
        ? `rendus/${createHash('sha256').update(path + url.search).digest('hex').slice(0, 20)}.html`
        : documentPath;
    if (variant) {
        redirects.push({ path, query: netlifyQuery(url).toString().replaceAll('&', ' '), file });
    }
    const csp = response.headers.get('content-security-policy')
        .replace("form-action 'self'", "form-action 'none'");
    let publicHtml = html.replace(/ nonce="[^"]+"/g, '');
    if (production && !variant && !path.startsWith('/visite-integree')) {
        publicHtml = publicHtml.replace('</head>', `<link rel="canonical" href="${productionOrigin}${path}">\n</head>`);
    }
    const inlineHashes = [...publicHtml.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi)]
        .map(([, script]) => script).filter(Boolean)
        .map(script => `'sha256-${createHash('sha256').update(script.replace(/\r\n?/g, '\n')).digest('base64')}'`);
    const visit = path === '/visite-aurum' || path === '/visite-integree';
    const policy = visit
        ? csp.replace(/script-src[^;]*;/, `script-src 'self' ${inlineHashes.join(' ')};`)
        : csp;
    pages.push({ path, query: url.search, file, policy });
    await save(file, publicHtml);
}

const notFound = await fetch(new URL('/page-inexistante', source), { headers: { Accept: 'text/html' } });
if (notFound.status !== 404) throw new Error('Le rendu de la page 404 est indisponible.');
await save('404.html', await notFound.text());
redirects.sort((a, b) => b.query.split(' ').length - a.query.split(' ').length);
const rules = redirects.map(({ path, query, file }) => `${path} ${query} /${file} 200!`);
if (production) rules.unshift(`https://leharasguadeloupe.netlify.app/* ${productionOrigin}/:splat 301!`);
await save('_redirects', rules.join('\n') + '\n');

const common = [
    '/*',
    '  X-Content-Type-Options: nosniff',
    '  Referrer-Policy: same-origin',
];
if (!production) common.push('  X-Robots-Tag: noindex, nofollow');
const policies = new Map();
for (const { path, file, policy } of pages) {
    policies.set(path, policy);
    policies.set('/' + file, policy);
    if (path !== '/' && !path.endsWith('.html')) policies.set(path + '/', policy);
}
const headerRules = [...policies].map(([path, policy]) => `${path}\n  Content-Security-Policy: ${policy}`);
await save('_headers', [...common, '', ...headerRules].join('\n') + '\n');

console.log(`${pages.length} pages et variantes, ${pending.size - pages.length} ressources, ${rules.length} règles Netlify.`);
