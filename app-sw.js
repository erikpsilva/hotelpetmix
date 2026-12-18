// Só a home tem resposta offline. Nenhuma página ou dado de usuário é armazenado.
self.addEventListener('fetch', event => {
    const request = event.request;
    if (request.mode !== 'navigate' || request.method !== 'GET' || request.url !== self.registration.scope) return;
    event.respondWith(fetch(request).catch(() => new Response(
        '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>HotelPetMix</title><body style="margin:15vh 8%;font:18px system-ui;color:#053f40;background:#fffcf6"><h1>Sem conexão</h1><p>Conecte-se à internet para abrir o HotelPetMix.</p><a href="./">Tentar novamente</a></body></html>',
        { headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control':'no-store' } }
    )));
});
