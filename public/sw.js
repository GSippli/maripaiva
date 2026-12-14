/*
 * Service worker do aplicativo (PWA).
 *
 * Simples e seguro: guarda apenas arquivos estáticos (CSS, JS, fontes, ícones) e uma
 * página "sem conexão". Páginas com dados (agenda, consultas, painel) NUNCA são guardadas.
 */
const VERSAO = 'v1';
const CACHE = 'agenda-' + VERSAO;
const OFFLINE = '/offline';

self.addEventListener('install', (evento) => {
    evento.waitUntil(
        caches.open(CACHE)
            .then((cache) => cache.add(new Request(OFFLINE, { cache: 'reload' })))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (evento) => {
    evento.waitUntil(
        caches.keys()
            .then((chaves) => Promise.all(chaves.filter((c) => c !== CACHE).map((c) => caches.delete(c))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (evento) => {
    const req = evento.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Páginas: sempre da internet; sem conexão, mostra a página "sem conexão".
    if (req.mode === 'navigate') {
        evento.respondWith(fetch(req).catch(() => caches.match(OFFLINE)));
        return;
    }

    // Arquivos estáticos versionados: do cache, ou da internet (e guarda).
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/marca/')) {
        evento.respondWith(
            caches.match(req).then((guardado) => guardado || fetch(req).then((resposta) => {
                if (resposta.ok) {
                    const copia = resposta.clone();
                    caches.open(CACHE).then((cache) => cache.put(req, copia));
                }
                return resposta;
            })),
        );
    }
});
