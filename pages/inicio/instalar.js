(() => {
    const button = document.querySelector('#instalar');
    const help = document.querySelector('#ajuda-instalar');
    const ios = /iPad|iPhone|iPod/.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const mobile = matchMedia('(max-width: 900px), (pointer: coarse)');
    let pending;
    if (!window.isSecureContext) return;
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('./app-sw.js').catch(() => {});
    }
    if (navigator.standalone || matchMedia('(display-mode: standalone), (display-mode: fullscreen)').matches) return;
    button.hidden = false;
    window.addEventListener('beforeinstallprompt', event => {
        if (!mobile.matches) return;
        event.preventDefault();
        pending = event;
    });
    window.addEventListener('appinstalled', () => {
        pending = null;
        button.hidden = true;
        help.close();
    });
    button.addEventListener('click', async () => {
        if (pending) {
            const prompt = pending;
            pending = null;
            try {
                await prompt.prompt();
                if ((await prompt.userChoice).outcome === 'accepted') button.hidden = true;
                return;
            } catch { /* O navegador pode expirar a solicitação. */ }
        }
        document.querySelector('#passos-instalar').textContent = ios
            ? 'No Safari, toque em Compartilhar e em “Adicionar à Tela de Início”. Se aparecer “Abrir como App da Web”, ative essa opção. Depois toque em Adicionar.'
            : 'No menu do navegador, escolha “Instalar aplicativo” ou “Adicionar à tela inicial” e confirme. Se essas opções não aparecerem, abra o site no Chrome ou Edge.';
        help.showModal();
    });
})();
