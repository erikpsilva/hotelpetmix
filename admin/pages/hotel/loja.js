const prazosCartao = [[32,"32 dias"],[15,"15 dias"],[2,"Até 2 dias úteis"]];
function resumoPrazos(valor) {
  const t=d.tarifas;
  return [[0,"Imediato"],...prazosCartao].map(([dias,label])=>{
    const taxa=dias?t.tar_fixo+Math.round(valor*t["tar_"+dias]/10000):t.tar_pix;
    const preco=dias?(t["tar_"+dias]/100).toFixed(2).replace(".",",")+"% + "+money(t.tar_fixo/100):money(t.tar_pix/100);
    const ativo=dias===d.prazoCartao;
    const disponivel=!dias||ativo||d.modo==="demo";
    return `<div class="${ativo?"chosen":""}"><small>${dias?"Cartão":"Pix"} · ${label}</small>
      <strong>${valor>taxa?money((valor-taxa)/100):"—"}</strong>
      <span>Tarifa de ${preco}</span>
      <b>${!dias?"Automático":ativo?"Prazo escolhido":disponivel?"Disponível":"Somente simulação"}</b></div>`;
  }).join("");
}
function recebimentos() {
  return section("Prazos e tarifas",
    '<label class="simulate-sale">Simular venda (R$)<input id="sale-preview" type="number" min="0" step="0.01" value="500"></label>'+
    '<p>Valor líquido por venda, já com a tarifa descontada.</p>'+
    '<div class="payment-terms" aria-live="polite">'+resumoPrazos(50000)+'</div>'+
    '<small>O prazo vale para novas reservas e links de pagamento. '+
    (d.modo==="demo"?"A simulação considera dias úteis de segunda a sexta.":"A liberação depende da confirmação do Asaas. Antecipações indisponíveis nesta conta.")+'</small>',
    d.modo==="demo"?'<button class="primary" data-new="recebimento">Escolher prazo</button>':"");
}
document.addEventListener("input",e=>{
  if(e.target.id==="sale-preview") $(".payment-terms").innerHTML=resumoPrazos(Math.round(Number(e.target.value)*100));
});

function lojaView(page) {
  const flag = v => v ? "Ativo" : "Inativo";
  if (page === "promocoes") {
    return section("Pacotes de hospedagem",
      "<p>Preço total por pet para a duração exata. Vale sempre o menor preço entre o pacote e a soma das diárias.</p>"+
      table(["Espécie","Diárias","Pix","Cartão","Status",""],d.promocoes.map(p=>[
        html(find("especies",p.especie_id)?.nome),p.noites,money(p.pix),money(p.cartao),flag(p.ativo),edit(page,p.id)
      ])),newBtn(page,"Novo pacote"));
  }
  if (page === "banners") {
    return section("Vitrine do site","<p>Use #agenda para levar o tutor ao calendário ou informe um endereço externo com HTTPS.</p>"+
      table(["Banner","Período","Destino","Ordem","Status",""],d.banners.map(b=>[
        (b.arquivo?'<img class="thumb-sale" alt="" src="?imagem='+html(b.arquivo)+'">':"")+html(b.titulo),
        html(b.inicio||"Hoje")+" → "+html(b.fim||"Sem fim"),html(b.destino||"Sem link"),b.ordem,flag(b.ativo),edit(page,b.id)
      ])),newBtn(page,"Novo banner"));
  }
  const wallet=d.wallet;
  const mode={demo:"Simulação local · Nenhum dinheiro real é movimentado.",offline:"Recebimentos indisponíveis. Consulte a central HotelPetMix.",interno_sandbox:"Carteira HotelPetMix · Sandbox. Saldo e saques simulados, sem dinheiro real.",homologacao:"Asaas · Homologação. Apenas testes.",producao:"Asaas · Produção"}[d.modo];
  const status=m=>m.tipo==="saque"&&m.estado==="disponivel"?"Enviado":({aberto:"Aguardando pagamento",pendente:"Pendente",processando:"Em análise",disponivel:"Disponível",cancelado:"Cancelado",bloqueado:"Bloqueado",estornado:"Estornado"})[m.estado];
  const currency=n=>money(n/100);
  const method=m=>m.metodo==="pix"?"Pix":"Cartão";
  const sync=m=>m.externo?edit("sincronizar",m.id,"Atualizar"):"";
  if(page==="links") {
    return section("Cobranças avulsas","<p>"+mode+"</p>"+
      table(["Descrição","Valor","Pagamento","Situação","Compartilhar",""],wallet.mov.filter(m=>m.tipo==="link").map(m=>{
        const url=html(d.publicUrl+"?pagar="+m.referencia);
        return [html(m.descricao),currency(m.bruto),method(m),status(m),
          m.estado==="aberto"?'<a href="'+url+'" target="_blank" rel="noopener">Abrir ↗</a> <button data-copy="'+url+'">Copiar link</button>':"—",
          m.estado==="aberto"&&!m.externo?edit("desativar_link",m.id,"Desativar"):sync(m)];
      })), d.modo==="offline"?"":newBtn(page,"Criar link"));
  }
  return section("Saldo da carteira","<p>"+mode+"</p>"+
    '<div class="wallet-grid">'+[["Disponível",wallet.saldo],["A receber",wallet.pendente],["Bloqueado",wallet.bloqueado]].map(([k,v])=>'<div>'+k+'<strong>'+currency(v)+'</strong></div>').join("")+
    '</div><small>Cada saque debita o valor enviado mais '+currency(d.tarifas.tar_saque)+'. Movimentos em análise precisam de conferência.</small>',
    d.saques?newBtn("saque","Sacar via Pix"):"")+
    recebimentos()+
    section("Extrato",table(["Data","Pagador / destino","Descrição","Método","Bruto","Taxa","Líquido / débito","Acumulado","Situação",""],
      wallet.mov.filter(m=>m.estado!=="aberto"||m.tipo==="reserva").map(m=>movementRow(m.tipo==="saque",[
        fmt(m.criado.slice(0,10),{dateStyle:"short"})+" "+m.criado.slice(11,16),html(m.pessoa||"—"),html(m.descricao)+"<small>#"+m.id+" · "+html(m.tipo)+"</small>",
        method(m)+(m.prazo_dias?"<small>"+(m.prazo_dias===2?"Até 2 dias úteis":m.prazo_dias+" dias")+"</small>":""),currency(m.bruto),currency(m.taxa),
        ["cancelado","estornado","aberto"].includes(m.estado)?"—":(m.tipo==="saque"?"":"+ ")+currency((m.tipo==="saque"?-m.bruto:m.bruto)-m.taxa),currency(m.acumulado),status(m)+(m.estado==="pendente"&&m.liberar_em?"<small>Previsão "+fmt(m.liberar_em)+"</small>":"")+(m.repasse?"<small>Tarifa · "+html(m.repasse)+"</small>":""),sync(m)
      ]))));
}
document.addEventListener("click",async event=>{
  const button=event.target.closest("[data-copy]");
  if(!button)return;
  try {await navigator.clipboard.writeText(button.dataset.copy);button.textContent="Copiado ✓";}
  catch {
    HotelPetMixModal.avisar("Copie o link",button.dataset.copy);
    getSelection().selectAllChildren($(".aviso p"));
  }
});
