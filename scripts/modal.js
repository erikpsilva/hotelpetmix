/* HotelPetMix · comportamento das modais e avisos no padrão do projeto.
   1. Fecha qualquer <dialog> ao clicar fora ou apertar Esc. Se algo foi preenchido, pergunta antes
      de descartar. O botão Voltar continua fechando direto.
   2. Substitui alert, confirm e prompt do navegador, que não devem ser usados:
      HotelPetMixModal.avisar("Título", "Texto")
      if (await HotelPetMixModal.confirmar("Título", "Texto", "Excluir")) ...
   3. Em formulário comum, basta marcar o botão de enviar ou o <form>:
      data-confirmar="Título" data-texto="Texto" data-acao="Excluir" */
(() => {
  const criar = (tag, texto, classe = "") =>
    Object.assign(document.createElement(tag), { textContent: texto, className: classe });

  // Abre a modal de aviso e devolve true só quando a pessoa toca no botão principal.
  const abrir = (titulo, texto, acao, voltar) =>
    new Promise((resolve) => {
      const modal = criar("dialog", "", "aviso");
      const botoes = criar("div", "");
      const sim = criar("button", acao, "sim");
      sim.onclick = () => modal.close("sim");
      if (voltar) {
        const nao = criar("button", voltar);
        nao.onclick = () => modal.close();
        botoes.append(nao);
      }
      botoes.append(sim);
      modal.setAttribute("aria-label", titulo);
      modal.append(criar("h2", titulo));
      if (texto) modal.append(criar("p", texto));
      modal.append(botoes);
      modal.onclose = () => {
        modal.remove();
        resolve(modal.returnValue === "sim");
      };
      document.body.append(modal);
      modal.showModal();
    });
  const avisar = (titulo, texto = "") => abrir(titulo, texto, "Entendi");
  const confirmar = (titulo, texto = "", acao = "Confirmar", voltar = "Voltar") =>
    abrir(titulo, texto, acao, voltar);
  window.HotelPetMixModal = { avisar, confirmar };

  // O respiro interno da modal também conta como <dialog>, por isso compara a posição do clique.
  const fora = (e) => {
    if (!(e.target instanceof HTMLDialogElement)) return false;
    const r = e.target.getBoundingClientRect();
    return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
  };

  const fechar = async (modal) => {
    if (
      !modal.querySelector("[data-alterado]") ||
      (await confirmar(
        "Descartar o que você preencheu?",
        "O que foi digitado aqui ainda não foi salvo e será perdido.",
        "Descartar",
        "Continuar preenchendo",
      ))
    )
      modal.close();
  };

  document.addEventListener("input", (e) => {
    if (e.target.closest("dialog")) e.target.setAttribute("data-alterado", "");
  });
  document.addEventListener("close", (e) => {
    for (const el of e.target.querySelectorAll("[data-alterado]")) el.removeAttribute("data-alterado");
  }, true);

  // Só fecha se o clique começou e terminou fora: selecionar um texto e soltar o mouse fora não conta.
  let comecouFora = false;
  document.addEventListener("pointerdown", (e) => (comecouFora = fora(e)));
  document.addEventListener("click", (e) => {
    if (comecouFora && fora(e)) fechar(e.target);
  });

  document.addEventListener("keydown", (e) => {
    // O aviso entra no fim da página, então a última modal aberta é a que está por cima.
    const modal = [...document.querySelectorAll("dialog[open]")].pop();
    if (e.key !== "Escape" || !modal) return;
    e.preventDefault();
    if (!e.repeat) fechar(modal);
  });

  // Segura o envio até a resposta e depois reenvia com o mesmo botão, para manter o valor dele.
  let confirmado = null;
  document.addEventListener("submit", async (e) => {
    const form = e.target, botao = e.submitter;
    const { confirmar: titulo, texto, acao } = (botao?.dataset.confirmar ? botao : form).dataset;
    if (!titulo || e.defaultPrevented || confirmado === form) return;
    e.preventDefault();
    if (!(await confirmar(titulo, texto, acao))) return;
    confirmado = form;
    form.requestSubmit(botao);
    confirmado = null;
  });

  const estilo = document.createElement("style");
  estilo.textContent =
    ".aviso{box-sizing:border-box;width:min(440px,92vw);margin:auto;padding:24px;border:1px solid #e1eae7;border-radius:18px;background:white;color:#103f40;text-align:left}" +
    ".aviso::backdrop{background:#062f3480;backdrop-filter:blur(4px)}" +
    ".aviso h2{margin:0;font-family:inherit;font-size:19px;font-weight:700;line-height:1.35;letter-spacing:-.5px;color:inherit;overflow-wrap:anywhere}" +
    ".aviso p{margin:10px 0 0;font-size:15px;line-height:1.5;color:#607976;overflow-wrap:anywhere}" +
    ".aviso div{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:12px;margin-top:22px}" +
    ".aviso button{width:auto;min-height:44px;margin:0;padding:10px 16px;border:1px solid #e1eae7;border-radius:12px;background:white;color:inherit;font:inherit;font-size:14px;font-weight:700;text-decoration:none;cursor:pointer}" +
    ".aviso button:hover{background:#e1f6ed;text-decoration:none}" +
    ".aviso .sim{border-color:transparent;background:#dc4909;color:white}" +
    ".aviso .sim:hover{background:#bf3900}" +
    "@media(max-width:480px){.aviso button{flex:1 1 auto}}";
  document.head.append(estilo);
})();
