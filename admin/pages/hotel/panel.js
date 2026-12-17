const $ = (s) => document.querySelector(s);
const d = JSON.parse($("#state").textContent);
const html = (v) =>
  String(v ?? "")
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;");
const icon = (i) => `<i class="fa-solid fa-${i}" aria-hidden="true"></i>`;
const money = (v) =>
  Number(v).toLocaleString("pt-BR", { style: "currency", currency: "BRL" });
const date = (v) => new Date(v + "T12:00:00");
const fmt = (v, opts = { day: "2-digit", month: "2-digit" }) =>
  date(v).toLocaleDateString("pt-BR", opts);
const shift = (v, n) => {
  const t = date(v);
  t.setDate(t.getDate() + n);
  return [
    t.getFullYear(),
    String(t.getMonth() + 1).padStart(2, "0"),
    String(t.getDate()).padStart(2, "0"),
  ].join("-");
};
const pages = {
  inicio: ["house", "Visão geral"],
  agenda: ["calendar-days", "Agenda"],
  reservas: ["book-open", "Reservas"],
  tutores: ["user-group", "Tutores"],
  pets: ["paw", "Pets"],
  financeiro: ["chart-line", "Financeiro"],
  ...(d.write ? {carteira:["wallet","Carteira"],links:["link","Links de pagamento"]} : {}),
  promocoes:["percent","Promoções"],
  banners:["images","Banners"],
  site: ["globe", "Meu site"],
  servicos: ["bell-concierge", "Serviços"],
  especies: ["tags", "Preços e diárias"],
  horarios: ["clock", "Horários"],
  aparencia: ["circle-half-stroke", "Aparência"],
};
const states = {
  solicitada: "Solicitada",
  confirmada: "Confirmada",
  hospedado: "Hospedado",
  concluida: "Concluída",
  cancelada: "Cancelada",
};
const today = d.today;
let selected = today;
const capacity = d.especies
  .filter((e) => e.atende)
  .reduce((s, e) => s + e.vagas, 0);
const used = (day, id) =>
  d.noites
    .filter((n) => n.dia === day && (!id || n.especie_id === id))
    .reduce((s, n) => s + n.total, 0);
const find = (key, id) => d[key].find((x) => x.id == id);
const items = (r) => d.itens.filter((i) => i.reserva_id === r.id);
const pets = (r) =>
  items(r)
    .map((i) => html(i.nome))
    .join(", ");
const total = (r) => r.total_centavos != null ? r.total_centavos/100 :
  items(r).reduce((sum, i) => sum + Number(i.diaria), 0) *
  Math.round((date(r.saida) - date(r.entrada)) / 86400000);
const active = d.reservas.filter(
  (r) => !["cancelada", "concluida"].includes(r.estado),
);
const newBtn = (key, label) =>
  d.write
    ? `<button class="primary" data-new="${key}">+ ${label}</button>`
    : "";
const edit = (key, id, label = "Editar") =>
  `<button data-new="${key}" data-id="${id}">${label}</button>`;
const section = (title, body, action = "") =>
  `<section><div class="heading"><h2>${title}</h2>${action}</div>${body}</section>`;
const empty = '<p class="empty">Nenhum registro por aqui.</p>';
const movementRow = (debit, cells) => ({ cells, className: debit ? "movement-debit" : "movement-credit" });
const signedAmount = (entry) => (entry.tipo === "despesa" ? "− " : "+ ") + money(entry.valor);
function table(headers, rows) {
  return rows.length
    ? `<div class="scroll"><table><thead><tr>${headers.map((h) => `<th>${h}</th>`).join("")}</tr></thead><tbody>${rows.map((row) => `<tr class="${row.className || ""}">${(row.cells || row).map((v, i) => `<td data-label="${headers[i]}">${v}</td>`).join("")}</tr>`).join("")}</tbody></table></div>`
    : empty;
}
function bookings(list) {
  return table(
    ["Hóspedes", "Tutor", "Período", "Situação", "Total", ""],
    list.map((r) => [
      `<b>${pets(r)}</b>`,
      html(r.tutor),
      fmt(r.entrada) + " – " + fmt(r.saida),
      `<span class="tag ${r.estado}">${states[r.estado]}</span>`,
      money(total(r)) + (r.pagamento_demo_centavos != null ? "<small>Pagamento simulado</small>" : ""),
      edit("estado", r.id, "Detalhes"),
    ]),
  );
}
function cash(type, paid = true) {
  return d.financeiro
    .filter(
      (f) =>
        f.tipo === type &&
        (paid ? f.quitado_em?.startsWith(today.slice(0, 7)) : !f.quitado_em),
    )
    .reduce((sum, f) => sum + Number(f.valor), 0);
}
const stats = (cards) =>
  `<div class="stats">${cards.map(([i, title, value, link]) => `<a href="#${link}"><span>${icon(i)}</span><div>${title}<strong>${value}</strong></div></a>`).join("")}</div>`;
function dashboard() {
  const pending = active.filter((r) => r.estado === "solicitada").length;
  const arrivals = active.filter(
    (r) => r.entrada === today && r.estado !== "hospedado",
  );
  const exits = active.filter((r) => r.saida === today);
  const count = (rs) => rs.reduce((s, r) => s + items(r).length, 0);
  const percent = capacity ? Math.round((used(today) * 100) / capacity) : 0;
  const moves = [...arrivals, ...exits]
    .map((r) => {
      const out = r.saida === today;
      return `<div class="move"><span class="avatar ${out ? "out" : ""}">${icon(out ? "arrow-right-from-bracket" : "arrow-right-to-bracket")}</span><div><b>${pets(r)}</b><small>${html(r.tutor)}</small></div><span class="spacer"></span><span class="tag ${out ? "solicitada" : "confirmada"}">${out ? "Check-out" : "Check-in"}</span>${edit("estado", r.id, "Abrir")}</div>`;
    })
    .join("");
  return (
    `<div class="welcome"><div><small>${fmt(today, { weekday: "long", day: "numeric", month: "long", year: "numeric" })}</small><h1>Seu hotel hoje ${icon("paw")}</h1><p>${pending} ${pending === 1 ? "solicitação" : "solicitações"} aguardando confirmação</p></div><img src="/images/hospedes.png" alt=""></div>` +
    (d.write && (!capacity || !d.site.publicado || d.horarios.every(h=>h.modo==='fechado')) ?
     section('Primeiros passos',`<p>Prepare o hotel para receber reservas pelo site.</p>
      <div class="onboarding">
      <a href="#especies">${icon(capacity?'circle-check':'circle')} Preços e diárias</a>
      <a href="#horarios">${icon(d.horarios.some(h=>h.modo!=='fechado')?'circle-check':'circle')} Horários</a>
      <a href="#site">${icon(d.site.publicado?'circle-check':'circle')} Personalizar e publicar</a>
      </div>`) : '') +
    stats([
      [
        "paw",
        "Hospedados",
        count(active.filter((r) => r.estado === "hospedado")),
        "reservas",
      ],
      [
        "arrow-right-to-bracket",
        "Chegadas previstas",
        count(arrivals),
        "agenda",
      ],
      ["arrow-right-from-bracket", "Saídas previstas", count(exits), "agenda"],
      ["wallet", "Recebido no mês", money(cash("receita")), "financeiro"],
    ]) +
    `<div class="columns">${section("Movimento de hoje", moves || empty, '<a href="#agenda">Abrir agenda →</a>')}
 ${section(
   "Ocupação desta noite",
   `<div class="occupancy"><div class="ring" style="--p:${percent}%"><strong>${percent}%</strong></div><div><b>${used(today)} de ${capacity} vagas</b><small>${Math.max(0, capacity - used(today))} disponíveis</small></div></div>` +
     d.especies
       .filter((e) => e.atende)
       .map(
         (e) =>
           `<div class="meter">${html(e.nome)}<b>${used(today, e.id)} / ${e.vagas}</b></div><progress value="${used(today, e.id)}" max="${e.vagas}"></progress>`,
       )
       .join(""),
   '<a href="#especies">Configurar</a>',
 )}</div>` +
    section(
      "Próximas reservas",
      bookings(
        active
          .filter((r) => r.entrada > today)
          .reverse()
          .slice(0, 5),
      ),
      '<a href="#reservas">Ver todas →</a>',
    )
  );
}
function agenda() {
  const days = Array.from({ length: 7 }, (_, i) => shift(selected, i));
  return (
    section(
      "Agenda de hospedagem",
      `<div class="calendar">${days.map((day) => `<button data-date="${day}" class="${day === selected ? "chosen" : ""}">${fmt(day, { weekday: "short" })}<strong>${fmt(day)}</strong>${used(day)}/${capacity} vagas</button>`).join("")}</div>` +
        d.especies
          .filter((e) => e.atende)
          .map(
            (e) =>
              `<span class="tag">${html(e.nome)} · ${e.vagas - used(selected, e.id)} livres</span> `,
          )
          .join(""),
      `<input aria-label="Dia da agenda" type="date" id="day" value="${selected}">`,
    ) +
    section(
      "Estadias em " + fmt(selected),
      bookings(
        active.filter((r) => r.entrada <= selected && r.saida >= selected),
      ),
    )
  );
}
function render() {
  const page = Object.hasOwn(pages, location.hash.slice(1))
    ? location.hash.slice(1)
    : "inicio";
  $("nav").innerHTML = Object.entries(pages)
    .map(
      ([key, [i, label]]) =>
        `${key === "site" ? "<small>Configurações</small>" : ""}<a class="${page === key ? "active" : ""}" href="#${key}">${icon(i)}${label}</a>`,
    )
    .join("");
  $("#title").textContent = pages[page][1];
  document.body.classList.toggle("readonly", !d.write);
  let view = "";
  switch (page) {
    case "aparencia":
      view = section("Tema do painel",
        '<p>Escolha como visualizar o painel neste navegador.</p><div class="theme-options">'+
        [["light","sun","Claro"],["dark","moon","Escuro"]].map(([mode,symbol,name])=>
          '<button type="button" data-theme-choice="'+mode+'" aria-pressed="'+(document.documentElement.dataset.theme===mode)+'">'+icon(symbol)+name+'</button>'
        ).join("")+'</div><p id="theme-status" role="status"></p>');
      break;
    case "carteira": case "links": case "banners": case "promocoes":
      view = lojaView(page); break;
    case "inicio":
      view = dashboard();
      break;
    case "agenda":
      view = agenda();
      break;
    case "reservas":
      view = section(
        "Todas as reservas",
        bookings(d.reservas),
        '<input id="filter" placeholder="Buscar pet, tutor ou situação">',
      );
      break;
    case "financeiro":
      view =
        stats([
          ["arrow-down", "Receitas do mês", money(cash("receita")), page],
          ["arrow-up", "Despesas do mês", money(cash("despesa")), page],
          [
            "wallet",
            "Saldo do mês",
            money(cash("receita") - cash("despesa")),
            page,
          ],
          ["clock", "A receber", money(cash("receita", false)), page],
        ]) +
        (d.write ? `<div class="finance-wallet">
          <div>Disponível na carteira${d.modo === "demo" ? " · Simulação" : ""}
            <strong>${money(d.wallet.saldo / 100)}</strong>
          </div>
          <a href="#carteira">Ver extrato →</a>
        </div>` : "") +
        section(
          "Lançamentos",
          table(
            ["Descrição", "Tipo", "Vencimento", "Valor", "Situação"],
            d.financeiro.map((f) => movementRow(f.tipo === "despesa", [
              html(f.descricao),
              f.tipo === "despesa" ? "Débito" : "Crédito",
              fmt(f.vencimento, { dateStyle: "short" }),
              signedAmount(f),
              f.quitado_em ? "Quitado" : edit("quitar", f.id, "Dar baixa"),
            ])),
          ),
          newBtn(page, "Lançamento"),
        );
      break;
    case "site":
      view =
        section(
          html(d.site.titulo),
          `<p>${html(d.site.apresentacao)}</p><p>${d.site.publicado ? "Publicado" : "Rascunho"} · ${html(d.site.endereco)}</p>`,
          edit("site", 1, "Personalizar"),
        ) +
        section(
          "Galeria",
          `<div class="photos">${d.fotos.map((f) => `<div><img src="?imagem=${html(f.arquivo)}" alt=""><p>${html(f.legenda)}</p>${edit("remover", f.id, "Remover")}</div>`).join("") || "<p>A primeira foto será a capa do site.</p>"}</div>`,
          newBtn("foto", "Adicionar foto"),
        );
      break;
    case "horarios":
      view = section(
        "Atendimento semanal",
        table(
          ["Dia", "Funcionamento"],
          d.horarios.map((h, i) => [
            d.week[i],
            h.modo === "horario"
              ? h.abertura.slice(0, 5) + " – " + h.fechamento.slice(0, 5)
              : h.modo,
          ]),
        ),
        edit(page, 0, "Editar horários"),
      );
      break;
    default: {
      const [label, headers, cols] = {
        tutores: [
          "Tutor",
          ["Nome", "Telefone", "E-mail", "Pets"],
          (r) => [
            r.nome,
            r.telefone,
            r.email,
            d.pets
              .filter((p) => p.tutor_id === r.id)
              .map((p) => p.nome)
              .join(", "),
          ],
        ],
        pets: [
          "Pet",
          ["Nome", "Espécie", "Tutor", "Alergias"],
          (r) => [
            r.nome,
            find("especies", r.especie_id).nome,
            find("tutores", r.tutor_id).nome,
            r.alergias || "—",
          ],
        ],
        especies: [
          "Espécie",
          ["Espécie", "Atende", "Vagas", "Pix / diária", "Cartão / diária"],
          (r) => [
            r.nome,
            r.atende ? "Sim" : "Não",
            r.vagas,
            r.diaria === null ? "—" : money(r.diaria),
            r.diaria === null ? "—" : money(r.diaria_cartao ?? r.diaria),
          ],
        ],
        servicos: [
          "Serviço",
          ["Serviço", "Pix", "Cartão", "Visível", "Carrinho"],
          (r) => [
            r.nome,
            r.preco === null ? "Sob consulta" : money(r.preco),
            (r.preco_cartao ?? r.preco) == null ? "Sob consulta" : money(r.preco_cartao ?? r.preco),
            r.ativo ? "Sim" : "Não",
            r.ativo && r.preco != null && (r.no_carrinho ?? (r.nome.trim().toLowerCase()!=="hospedagem")) ? "Sim" : "Não",
          ],
        ],
      }[page];
      view = section(
        pages[page][1],
        '<input id="filter" placeholder="Pesquisar">' +
          table(
            [...headers, ""],
            d[page].map((r) => [
              ...cols(r).map(html),
              edit(page, r.id, "Ficha"),
            ]),
          ),
        newBtn(page, label),
      );
    }
  }
  $("#content").innerHTML = view;
  if (page === "aparencia") {
    const choices=document.querySelectorAll("[data-theme-choice]");
    choices.forEach(choice=>choice.onclick=()=>{
      const mode=choice.dataset.themeChoice;
      document.documentElement.dataset.theme=mode;
      choices.forEach(button=>button.setAttribute("aria-pressed",String(button===choice)));
      try {
        localStorage.setItem("hotelpetmix.panel.theme",mode);
        $("#theme-status").textContent="Preferência salva neste navegador.";
      } catch {
        $("#theme-status").textContent="Tema aplicado. O navegador bloqueou o salvamento.";
      }
    });
  }
  if ($("#filter"))
    $("#filter").oninput = (e) =>
      document
        .querySelectorAll("tbody tr")
        .forEach(
          (tr) =>
            (tr.hidden = !tr.textContent
              .toLowerCase()
              .includes(e.target.value.toLowerCase())),
        );
  if ($("#day"))
    $("#day").onchange = (e) => {
      if (e.target.value) {
        selected = e.target.value;
        render();
      }
    };
}

const modal = $("dialog");
function openForm(key, id) {
  const r =
    ["desativar_link","sincronizar"].includes(key) ? {} : key === "site"
      ? d.site
      : id
        ? find(
            key === "estado"
              ? "reservas"
              : key === "quitar"
                ? "financeiro"
                : key === "remover"
                  ? "fotos"
                  : key,
            id,
          )
        : {};
  const input = (
    k,
    label,
    type = "text",
    required = true,
    value = r[k] ?? "",
  ) =>
    `<label>${label}<input name="${k}" type="${type}" ${required ? "required" : ""} ${type === "number" ? (k === "noites" ? 'min="1" max="366" step="1" inputmode="numeric"' : k === "vagas" ? 'min="0" step="1"' : 'min="0" step="0.01"') : ""} ${type === "file" ? 'accept="image/png,image/jpeg,image/webp"' : ""} value="${html(value)}"></label>`;
  const text = (k, label) =>
    `<label>${label}<textarea name="${k}">${html(r[k])}</textarea></label>`;
  const select = (k, label, list, value = r[k]) =>
    `<label>${label}<select required name="${k}">${list.map(([v, l]) => `<option value="${html(v)}" ${value == v ? "selected" : ""}>${html(l)}</option>`).join("")}</select></label>`;
  const options = (list) => list.map((x) => [x.id, x.nome]);
  const yes = [
    [0, "Não"],
    [1, "Sim"],
  ];
  const tutor = () => select("tutor_id", "Tutor", options(d.tutores));
  let body = "",
    save = d.write;
  const names = {
    recebimento:"Recebimento no cartão", saque:"Saque via Pix", desativar_link:"Desativar link", sincronizar:"Consultar Asaas",
    reservar: "Nova reserva",
    estado: "Detalhes da reserva",
    foto: "Adicionar foto",
    remover: "Remover foto?",
    quitar: "Confirmar baixa?",
  };
  switch (key) {
    case "reservar":
      body =
        tutor() +
        select("metodo","Preço de referência · sem cobrança automática",[["pix","Pix"],["cartao","Cartão de crédito"]])+
        '<div id="choices"></div>' +
        input("entrada", "Entrada", "date", true, selected) +
        input("saida", "Saída", "date", true, shift(selected, 1)) +
        text("observacoes", "Observações");
      break;
    case "estado": {
      const next =
        {
          solicitada: [
            ["confirmada", "Confirmar"],
            ["cancelada", "Cancelar reserva"],
          ],
          confirmada: [
            ["hospedado", "Registrar check-in"],
            ["cancelada", "Cancelar reserva"],
          ],
          hospedado: [["concluida", "Registrar check-out"]],
        }[r.estado] || [];
      save = save && next.length > 0;
      body =
        `<p>${html(r.tutor)} · ${states[r.estado]}</p><h3>${pets(r)} · ${money(total(r))}</h3><p>${fmt(r.entrada, { dateStyle: "short" })} a ${fmt(r.saida, { dateStyle: "short" })}</p><p>${html(r.observacoes)}</p>` +
        Object.values(JSON.parse(r.extras || '{}') || {}).map(x=>'<p>'+html(find("pets",x.pet)?.nome)+' · '+html(x.nome)+' · '+money(x.valor/100)+'</p>').join("")+
        items(r)
          .map((i) => edit("pets", i.pet_id, "Ficha de " + html(i.nome)))
          .join(" ") +
        (save ? select("estado", "Próxima ação", next) : "");
      break;
    }
    case "tutores":
      body =
        input("nome", "Nome completo") +
        input("cpf", "CPF") +
        input("email", "E-mail", "email") +
        input("telefone", "Telefone com DDD", "tel") +
        input("nascimento", "Nascimento", "date");
      if (id && !r.tem_conta && d.write) body+='<button type="button" id="invite">Gerar código de primeiro acesso</button><p id="inviteResult"></p>';
      break;
    case "pets":
      body =
        (r.foto
          ? '<img class="petPhoto" alt="Foto do pet" src="?imagem=' +
            html(r.foto) +
            '">'
          : "") +
        input("foto", "Foto do pet", "file", false) +
        input("nome", "Nome do pet") +
        tutor() +
        select("especie_id", "Espécie", options(d.especies)) +
        select("sexo", "Sexo", [
          ["femea", "Fêmea"],
          ["macho", "Macho"],
          ["desconhecido", "Desconhecido"],
        ]) +
        input("raca", "Raça", "text", false) +
        input("nascimento", "Nascimento", "date", false) +
        input("racao", "Ração", "text", false) +
        select("tutor_fornece_racao", "Tutor fornece ração?", yes) +
        text("alergias", "Alergias") +
        text("doencas", "Doenças") +
        text("cuidados", "Cuidados especiais") +
        text("observacoes", "Observações");
      if (!d.tutores.length) {
        body =
          "<p>Cadastre um tutor primeiro.</p>" + newBtn("tutores", "Tutor");
        save = false;
      }
      break;
    case "financeiro":
      body =
        select("tipo", "Tipo", [
          ["", "Selecione o tipo"],
          ["receita", "Crédito (receita)"],
          ["despesa", "Débito (despesa)"],
        ]) +
        input("descricao", "Descrição") +
        input("valor", "Valor (R$)", "number") +
        input("vencimento", "Vencimento", "date", true, today) +
        select("pago", "Quitado?", yes) +
        `<label>Reserva (opcional)<select name="reserva_id"><option value="">Sem vínculo</option>${d.reservas.map((a) => `<option value="${a.id}">#${a.id} · ${pets(a)} · ${fmt(a.entrada)}</option>`).join("")}</select></label>`;
      break;
    case "quitar":
      body = html(r.descricao) + " · " + signedAmount(r);
      break;
    case "promocoes":
      body=select("especie_id","Espécie",options(d.especies.filter(x=>x.atende || x.id===r.especie_id)))+
        input("noites","Quantidade exata de diárias","number")+input("pix","Pacote por pet no Pix (R$)","number")+
        input("cartao","Pacote por pet no cartão (R$)","number")+select("ativo","Ativo",yes,r.ativo??1);
      break;
    case "banners":
      body=input("titulo","Título")+text("descricao","Descrição")+input("imagem","Imagem opcional · até 2 MB","file",false)+
        input("destino","Destino · #agenda, /tutor ou https://…","text",false)+input("botao","Texto do botão","text",false)+
        input("inicio","Exibir a partir de","date",false)+input("fim","Exibir até","date",false)+input("ordem","Ordem","number",true,r.ordem??0)+select("ativo","Visível",yes,r.ativo??1);
      break;
    case "links":
      body=input("descricao","Serviço ou descrição")+input("valor","Valor (R$)","number")+select("metodo","Forma de pagamento",[["pix","Pix"],["cartao","Cartão de crédito"]])+"<p>Link de uso único. Copie o endereço após salvar.</p>";
      break;
    case "recebimento":
      body=select("prazo_cartao","Prazo para novas vendas",prazosCartao.map(([dias,label])=>[dias,label+" · "+(d.tarifas["tar_"+dias]/100).toFixed(2).replace(".",",")+"% + "+money(d.tarifas.tar_fixo/100)]),d.prazoCartao)+
        "<p>O Pix continua imediato. Cobranças já criadas mantêm as condições originais.</p>";
      break;
    case "saque":
      body=input("valor","Valor a enviar (R$)","number")+select("tipo_chave","Tipo de chave",[["CPF","CPF"],["CNPJ","CNPJ"],["EMAIL","E-mail"],["PHONE","Telefone com +55"],["EVP","Chave aleatória"]])+input("chave","Chave Pix")+
        (d.modo==="demo"?"<p>Simulação local. Use dados fictícios.</p>":input("senha","Senha do administrador","password"))+
        '<input type="hidden" name="taxa_saque" value="'+d.tarifas.tar_saque+'"><input type="hidden" name="operacao" value="'+html(d.operacao)+'"><p id="debit"></p>';
      break;
    case "sincronizar": body="<p>Consultar a situação deste movimento no Asaas?</p>";break;
    case "desativar_link": body="<p>Desativar esta cobrança avulsa?</p>";break;
    case "especies":
      body =
        input("nome", "Espécie") +
        select("atende", "Atende?", yes) +
        input("vagas", "Vagas", "number") +
        input("diaria", "Diária no Pix (R$)", "number", false)+input("diaria_cartao","Cartão (R$) · em branco usa Pix","number",false);
      break;
    case "servicos":
      body =
        input("nome", "Serviço") +
        text("descricao", "Descrição") +
        input("preco", "Preço no Pix (R$)", "number", false) +
        input("preco_cartao", "Cartão (R$) · em branco usa Pix", "number", false) +
        select("no_carrinho","Oferecer no carrinho por pet?",yes,r.no_carrinho ?? Number(r.nome?.trim().toLowerCase()!=="hospedagem"))+
        "<p>Somente serviços visíveis e com preço no Pix aparecem como extras.</p>"+
        select("ativo", "Exibir no site?", yes, r.ativo ?? 1);
      break;
    case "site":
      body =
        input("titulo", "Nome do hotel") +
        text("apresentacao", "Apresentação") +
        input("logo", "Logomarca", "file", false) +
        input("endereco", "Endereço", "text", false) +
        input(
          "whatsapp",
          "WhatsApp com DDI e DDD",
          "tel",
          false,
        ) +
        input(
          "cor_primaria",
          "Cor principal",
          "color",
          true,
          r.cor_primaria || "#12483e",
        ) +
        input(
          "cor_secundaria",
          "Cor de destaque",
          "color",
          true,
          r.cor_secundaria || "#ffb755",
        ) +
        select("publicado", "Publicar site?", yes);
      break;
    case "foto":
      body =
        input("foto", "Foto", "file") +
        input("legenda", "Legenda", "text", false);
      break;
    case "horarios":
      body = d.horarios
        .map(
          (h, i) =>
            `<div class="hours">${select(
              "modo" + (i + 1),
              d.week[i],
              [
                ["fechado", "Fechado"],
                ["24h", "24 horas"],
                ["horario", "Por horário"],
              ],
              h.modo,
            )}${input("abre" + (i + 1), "Abertura", "time", false, h.abertura || "08:00")}${input("fecha" + (i + 1), "Fechamento", "time", false, h.fechamento || "18:00")}</div>`,
        )
        .join("");
      break;
  }
  $("#formBody").innerHTML =
    `<h2>${names[key] || pages[key][1]}</h2><input type="hidden" name="action" value="${key}"><input type="hidden" name="id" value="${id || 0}">${body}`;
  $("#save").textContent=key==="saque"?"Revisar saque":key==="sincronizar"?"Consultar":key==="desativar_link"?"Desativar":"Salvar";
  if(key==="saque"){
    const amount=$("input[name=valor]");
    amount.oninput=()=>$("#debit").textContent="Tarifa "+money(d.tarifas.tar_saque/100)+" · Débito total "+money(Number(amount.value)+d.tarifas.tar_saque/100);
    amount.oninput();
  }
  $("#save").hidden = !save;
  $("[role=alert]").textContent = "";
  if (key === "reservar") {
    const refresh = () => {
      const pets = d.pets.filter(
        (p) =>
          p.tutor_id == $("[name=tutor_id]").value &&
          find("especies", p.especie_id).atende,
      );
      $("#choices").innerHTML =
        pets
          .map(
            (p) =>
              `<label class="check"><input type="checkbox" name="pets[]" value="${p.id}"> ${html(p.nome)} · Pix ${money(find("especies",p.especie_id).diaria)} · Cartão ${money(find("especies",p.especie_id).diaria_cartao ?? find("especies",p.especie_id).diaria)}/noite</label>`,
          )
          .join("") ||
        "<p>Cadastre o tutor, o pet e ative a espécie em Preços e diárias.</p>" +
          newBtn("pets", "Pet");
      $("#save").hidden = !pets.length;
    };
    $("[name=tutor_id]").onchange = refresh;
    refresh();
  }
  if($("#invite")) $("#invite").onclick=async()=>{
    const output=$("#inviteResult");
    try {
      const response=await fetch(location.pathname,{method:"POST",body:new URLSearchParams({action:"convite",id,csrf:d.token})});
      const result=await response.json();
      output.textContent=result.error || "Entregue apenas ao titular. Válido por 24 horas, na Área do tutor → Primeiro acesso. Código: "+result.code;
      output.style.overflowWrap="anywhere";
    } catch {output.textContent="Falha ao gerar o convite."}
  };
  if (!modal.open) modal.showModal();
  modal.scrollTop = 0;
}
$("#close").onclick = () => modal.close();
$("#menu").onclick = () => document.body.classList.toggle("expanded");
document.onclick = (e) => {
  const b = e.target.closest("[data-new],[data-date]");
  if (e.target.closest("aside a") || !e.target.closest("aside,#menu"))
    document.body.classList.remove("expanded");
  if (!b) return;
  e.preventDefault();
  if (b.dataset.date) {
    selected = b.dataset.date;
    render();
  } else openForm(b.dataset.new, b.dataset.id);
};
$("form").onsubmit = async (e) => {
  e.preventDefault();
  if ($("#save").hidden || $("#save").disabled) return;
  const data = new FormData(e.target);
  if(data.get("action")==="saque" && !(await HotelPetMixModal.confirmar("Enviar "+money(data.get("valor"))+" para "+data.get("chave")+"?",
    "Tarifa de "+money(d.tarifas.tar_saque/100)+". Débito total "+money(Number(data.get("valor"))+d.tarifas.tar_saque/100)+" · "+d.modo,"Enviar"))) return;
  data.set("csrf", d.token);
  $("#save").disabled = true;
  try {
    const response = await fetch(location.pathname, {
      method: "POST",
      body: data,
    });
    const result = await response.json();
    if (result.error) throw Error(result.error);
    location.reload();
  } catch (error) {
    $("[role=alert]").textContent = error.message;
    $("#save").disabled = false;
  }
};
window.onhashchange = () => {
  render();
  window.scrollTo(0, 0);
};
render();
