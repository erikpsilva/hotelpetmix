/* HotelPetMix · máscaras e validação de CPF, CNPJ, telefone, WhatsApp e CEP.
   Detecta os campos pelo name (cpf, documento, telefone, whatsapp, cep) ou por data-campo.
   O servidor continua validando; aqui é só a ajuda ao preencher. */
(() => {
  const digits = (v) => String(v || "").replace(/\D/g, "");

  const cpfValido = (v) => {
    const c = digits(v);
    if (c.length !== 11 || /^(\d)\1+$/.test(c)) return false;
    for (let t = 9; t < 11; t++) {
      let s = 0;
      for (let i = 0; i < t; i++) s += +c[i] * (t + 1 - i);
      if (((s * 10) % 11) % 10 !== +c[t]) return false;
    }
    return true;
  };

  const cnpjValido = (v) => {
    const c = digits(v);
    if (c.length !== 14 || /^(\d)\1+$/.test(c)) return false;
    for (const t of [12, 13]) {
      let s = 0,
        p = t - 7;
      for (let i = 0; i < t; i++) {
        s += +c[i] * p--;
        if (p < 2) p = 9;
      }
      const d = s % 11 < 2 ? 0 : 11 - (s % 11);
      if (d !== +c[t]) return false;
    }
    return true;
  };

  const aplicar = (d, padrao) => {
    let out = "",
      i = 0;
    for (const ch of padrao) {
      if (i >= d.length) break;
      out += ch === "0" ? d[i++] : ch;
    }
    return out;
  };

  const tipos = {
    cpf: {
      max: 11,
      formatar: (d) => aplicar(d, "000.000.000-00"),
      validar: (d) => (cpfValido(d) ? "" : "CPF inválido. Confira os números."),
    },
    documento: {
      max: 14,
      formatar: (d) =>
        d.length <= 11
          ? aplicar(d, "000.000.000-00")
          : aplicar(d, "00.000.000/0000-00"),
      validar: (d) =>
        d.length === 11
          ? cpfValido(d) ? "" : "CPF inválido. Confira os números."
          : d.length === 14
            ? cnpjValido(d) ? "" : "CNPJ inválido. Confira os números."
            : "Informe um CPF (11 dígitos) ou CNPJ (14 dígitos).",
    },
    telefone: {
      max: 11,
      formatar: (d) =>
        d.length <= 10 ? aplicar(d, "(00) 0000-0000") : aplicar(d, "(00) 00000-0000"),
      validar: (d) =>
        d.length < 10
          ? "Informe o telefone com DDD."
          : /^[1-9]{2}(?:[2-8]\d{7}|9\d{8})$/.test(d)
            ? ""
            : "Telefone inválido. Use DDD + número (celular começa com 9).",
    },
    whatsapp: {
      max: 13,
      formatar: (d) =>
        d.length <= 2
          ? "+" + d
          : "+" + d.slice(0, 2) + " " + tipos.telefone.formatar(d.slice(2)),
      validar: (d) =>
        d.length < 12
          ? "Informe DDI, DDD e número. Exemplo: +55 (11) 91234-5678."
          : "",
    },
    cartao: {
      max: 19,
      formatar: (d) => d.replace(/(\d{4})(?=\d)/g, "$1 "),
      validar: (d) => {
        let soma = 0;
        [...d].reverse().forEach((c, i) => {
          let n = +c * (i % 2 ? 2 : 1);
          soma += n > 9 ? n - 9 : n;
        });
        return d.length >= 13 && soma % 10 === 0 ? "" : "Número do cartão inválido.";
      },
    },
    validade: {
      max: 4,
      formatar: (d) => aplicar(d, "00/00"),
      validar: (d) => {
        const mes = +d.slice(0, 2), ano = 2000 + +d.slice(2);
        const hoje = new Date();
        if (d.length !== 4 || mes < 1 || mes > 12) return "Use o formato MM/AA.";
        return ano * 100 + mes < hoje.getFullYear() * 100 + hoje.getMonth() + 1 ? "Cartão vencido." : "";
      },
    },
    cvv: {
      max: 4,
      formatar: (d) => d,
      validar: (d) => (d.length >= 3 ? "" : "Código com 3 ou 4 dígitos."),
    },
    cep: {
      max: 8,
      formatar: (d) => aplicar(d, "00000-000"),
      validar: (d) => (d.length === 8 ? "" : "CEP com 8 dígitos."),
    },
  };

  const tipoDe = (el) =>
    el instanceof HTMLInputElement && tipos[el.dataset.campo || el.name]
      ? el.dataset.campo || el.name
      : null;

  const mensagem = (el) => {
    let m = el.parentElement.querySelector(":scope > .campo-erro");
    if (!m) {
      m = document.createElement("small");
      m.className = "campo-erro";
      m.setAttribute("aria-live", "polite");
      (el.closest(".domain") || el).after(m);
    }
    return m;
  };

  function verificar(el, mostrar) {
    const tipo = tipoDe(el);
    if (!tipo) return true;
    const d = digits(el.value).slice(0, tipos[tipo].max);
    el.value = d ? tipos[tipo].formatar(d) : "";
    const erro = d || el.required ? (d ? tipos[tipo].validar(d) : "") : "";
    el.setCustomValidity(erro);
    if (mostrar || !erro) {
      el.toggleAttribute("aria-invalid", !!erro);
      const m = el.parentElement.querySelector(":scope > .campo-erro");
      if (erro || m) mensagem(el).textContent = erro;
    }
    return !erro;
  }

  function preparar(raiz = document) {
    const lista = raiz instanceof HTMLInputElement ? [raiz] : raiz.querySelectorAll?.("input") || [];
    for (const el of lista) {
      const tipo = tipoDe(el);
      if (!tipo) continue;
      el.inputMode = "numeric";
      const t = tipos[tipo];
      el.maxLength = t.formatar("9".repeat(t.max)).length;
      if (el.value) verificar(el, false);
    }
  }

  const estilo = document.createElement("style");
  estilo.textContent =
    ".campo-erro{display:block;color:#b42318;font-size:.8rem;font-weight:600;margin-top:4px}" +
    "input[aria-invalid]{border-color:#b42318!important;box-shadow:0 0 0 3px rgba(180,35,24,.12)!important}";
  document.head.append(estilo);

  document.addEventListener("input", (e) => {
    const el = e.target;
    if (!tipoDe(el)) return;
    const antes = el.value.length - el.selectionStart;
    verificar(el, el.hasAttribute("aria-invalid"));
    const pos = Math.max(0, el.value.length - antes);
    try { el.setSelectionRange(pos, pos); } catch {}
  });
  document.addEventListener("focusout", (e) => verificar(e.target, true), true);
  document.addEventListener("invalid", (e) => verificar(e.target, true), true);

  new MutationObserver((mudancas) => {
    for (const m of mudancas) for (const n of m.addedNodes) if (n.nodeType === 1) preparar(n);
  }).observe(document.documentElement, { childList: true, subtree: true });

  if (document.readyState === "loading")
    document.addEventListener("DOMContentLoaded", () => preparar());
  else preparar();

  window.HotelPetMixCampos = { preparar, cpfValido, cnpjValido };
})();
