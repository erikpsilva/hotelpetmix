/* HotelPetMix · olhinho para ver a senha digitada.
   Detecta os campos type="password", inclusive os criados depois nos formulários dinâmicos.
   Ao enviar ou limpar o formulário, a senha volta a ficar escondida. */
(() => {
  const mostrar = (el, visivel) => {
    const botao = el.nextElementSibling;
    el.type = visivel ? "text" : "password";
    botao.title = visivel ? "Ocultar senha" : "Mostrar senha";
    botao.setAttribute("aria-label", botao.title);
    botao.firstElementChild.className = "fa-solid " + (visivel ? "fa-eye-slash" : "fa-eye");
  };

  function preparar() {
    for (const el of document.querySelectorAll(':not(.senha) > input[type="password"]')) {
      // O botão fica dentro do label; sem isto o leitor de tela leria "Senha Mostrar senha".
      const rotulo = el.labels[0]?.textContent.trim();
      if (rotulo) el.setAttribute("aria-label", rotulo);
      const caixa = document.createElement("span");
      const botao = document.createElement("button");
      caixa.className = "senha";
      botao.type = "button";
      botao.append(document.createElement("i"));
      botao.onclick = () => mostrar(el, el.type === "password");
      // A caixa assume a margem do campo para o botão ficar centralizado e o layout não mudar.
      const { display, margin } = getComputedStyle(el);
      Object.assign(caixa.style, { display, margin });
      el.style.margin = 0;
      el.before(caixa);
      caixa.append(el, botao);
      mostrar(el, false);
    }
  }

  const esconder = (e) => {
    for (const el of e.target.querySelectorAll(".senha > input")) mostrar(el, false);
  };

  const estilo = document.createElement("style");
  estilo.textContent =
    ".senha{position:relative;width:100%}" +
    ".senha input{display:block;padding-right:46px}" +
    ".senha input::-ms-reveal{display:none}" +
    ".senha button,.senha button:hover{position:absolute;inset:0 0 0 auto;width:46px;margin:0;padding:0;border:0;background:none;color:inherit;font-size:15px;cursor:pointer}";
  document.head.append(estilo);

  document.addEventListener("submit", esconder, true);
  document.addEventListener("reset", esconder, true);

  new MutationObserver(preparar).observe(document.documentElement, { childList: true, subtree: true });
  preparar();
})();
