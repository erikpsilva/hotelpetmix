(() => {
    const button = document.querySelector('#instalar');
    const help = document.querySelector('#ajuda-instalar');
    const ios = /iPad|iPhone|iPod/.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const mobile = matchMedia('(pointer: coarse)');
    const standalone = matchMedia('(display-mode: standalone), (display-mode: fullscreen)');
    const installedKey = 'hotelpetmix.installed';
    let pending;
    let installed = false;
    if (!window.isSecureContext) return;
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('./app-sw.js').catch(() => {});
    }
    function render() {
        button.hidden = !mobile.matches;
        button.disabled = installed;
        button.querySelector('i').className = installed ? 'fa-solid fa-circle-check' : 'fa-solid fa-download';
        button.lastChild.textContent = installed ? ' Aplicativo já instalado' : ' Instalar aplicativo';
        if (installed) {
            button.removeAttribute('aria-haspopup');
            help.close();
        } else button.setAttribute('aria-haspopup', 'dialog');
    }
    function setInstalled(value) {
        installed = value;
        if (value) pending = null;
        try {
            if (value) localStorage.setItem(installedKey, '1');
            else localStorage.removeItem(installedKey);
        } catch { /* Navegação privada pode bloquear o armazenamento. */ }
        render();
    }
    async function detect() {
        if (navigator.standalone || standalone.matches) return setInstalled(true);
        if (pending) return;
        try { installed = localStorage.getItem(installedKey) === '1'; } catch {}
        render();
        if (!mobile.matches || !navigator.getInstalledRelatedApps) return;
        try {
            const apps = await navigator.getInstalledRelatedApps();
            if (apps.some(a => a.platform === 'webapp' && a.url === document.querySelector('link[rel=manifest]').href)) setInstalled(true);
        } catch { /* A instalação também pode ser indicada pelos eventos abaixo. */ }
    }
    mobile.addEventListener('change', detect);
    standalone.addEventListener('change', detect);
    window.addEventListener('pageshow', detect);
    window.addEventListener('beforeinstallprompt', event => {
        if (!mobile.matches) return;
        event.preventDefault();
        pending = event;
        setInstalled(false);
    });
    window.addEventListener('appinstalled', () => setInstalled(true));
    detect();
    button.addEventListener('click', async () => {
        if (pending) {
            const prompt = pending;
            pending = null;
            try {
                await prompt.prompt();
                await prompt.userChoice;
                return;
            } catch { /* O navegador pode expirar a solicitação. */ }
        }
        document.querySelector('#passos-instalar').textContent = ios
            ? 'No Safari, toque em Compartilhar e em “Adicionar à Tela de Início”. Se aparecer “Abrir como App da Web”, ative essa opção. Depois toque em Adicionar.'
            : 'No menu do navegador, escolha “Instalar aplicativo” ou “Adicionar à tela inicial” e confirme. Se essas opções não aparecerem, abra o site no Chrome ou Edge.';
        help.showModal();
    });
})();
