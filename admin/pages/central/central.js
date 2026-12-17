const menu = document.querySelector("#menu");
menu.onclick = () => document.body.classList.toggle("expanded");
document.querySelector("main").addEventListener("click", (event) => {
  if (!event.target.closest("#menu"))
    document.body.classList.remove("expanded");
});
const contract = document.querySelector("#pagamento select");
contract.onchange = () => {
  contract.form.elements.competencia.value =
    contract.selectedOptions[0]?.dataset.due || "";
};
const statusField = document.querySelector("#baixar select");
statusField.onchange = () => {
  const status = statusField.value;
  document.querySelector("#datePaid").hidden = status !== "confirmado";
  document.querySelector("#impact").textContent = {
    confirmado:
      "Confirme somente após receber o valor. A assinatura ficará ativa e o vencimento avançará um mês.",
    estornado:
      "Registre apenas valores já devolvidos. Se for a última mensalidade, o vencimento será reaberto e a próxima cobrança pendente será cancelada. O acesso do hotel não muda automaticamente.",
    recusado: "O contrato continuará com o mesmo vencimento.",
    cancelado: "A cobrança será encerrada sem alterar o contrato.",
  }[status];
};
document.querySelectorAll("[data-open]").forEach((button) => {
  button.onclick = () => {
    const dialog = document.getElementById(button.dataset.open);
    const form = dialog.querySelector("form");
    form.reset();
    const values = JSON.parse(button.dataset.values || "{}");
    for (const [key, value] of Object.entries(values)) {
      const input = form.elements.namedItem(key);
      if (input) input.value = value ?? "";
    }
    window.HotelPetMixCampos?.preparar(form);
    dialog.querySelector(".target").textContent = values.alvo || "";
    if (dialog.id === "hotel") form.elements.subdominio.readOnly = !!values.id;
    if (dialog.id === "pagamento") contract.onchange();
    if (dialog.id === "baixar") {
      for (const option of statusField.options)
        option.disabled =
          (option.value === "estornado") !== (values.estado === "estornado");
      statusField.onchange();
    }
    if (dialog.id === "acesso")
      document.querySelector("#accessMessage").textContent =
        values.estado === "ativo"
          ? "Reativar o acesso ao site e ao painel?"
          : "Suspender o site e o painel? A assinatura permanece em vigor.";
    dialog.showModal();
  };
});
document
  .querySelectorAll("[data-close]")
  .forEach((b) => (b.onclick = () => b.closest("dialog").close()));
document.querySelectorAll(".scroll table").forEach((table) => {
  const titles = [...table.querySelectorAll("th")].map((th) => th.textContent);
  for (const row of table.querySelectorAll("tbody tr"))
    [...row.cells].forEach((cell, i) => {
      cell.dataset.label = titles[i] === "Ações" ? "" : titles[i];
    });
});
document.querySelectorAll(".tools").forEach((tools) => {
  const search = tools.querySelector("input"),
    select = tools.querySelector("select");
  const rows = [...tools.parentNode.querySelectorAll("tbody tr")];
  const status = (row) => row.querySelector(".tag")?.textContent || "";
  for (const name of new Set(rows.map(status).filter(Boolean)))
    select.add(new Option(name, name));
  select.hidden = select.length < 2;
  function filter() {
    const term = search.value.trim().toLocaleLowerCase("pt-BR");
    rows.forEach(
      (row) =>
        (row.hidden =
          !row.textContent.toLocaleLowerCase("pt-BR").includes(term) ||
          (!!select.value && status(row) !== select.value)),
    );
    tools.parentNode.querySelector(".empty").hidden = rows.some(
      (row) => !row.hidden,
    );
  }
  search.oninput = select.onchange = filter;
  filter();
});

// Ao voltar a página, a lista de Configurações mostra de novo a seção aberta
window.addEventListener("pageshow", () =>
  document.querySelector(".pref-select")?.reset(),
);
