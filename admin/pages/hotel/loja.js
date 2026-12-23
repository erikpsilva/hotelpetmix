function lojaView(page) {
  const flag = v => v ? "Ativo" : "Inativo";
  if (page === "promocoes") {
    return section("Pacotes de hospedagem",
      "<p>Preço total por pet para a duração exata. Vale sempre o menor preço entre o pacote e a soma das diárias.</p>"+
      table(["Espécie","Diárias","Preço","Status",""],d.promocoes.map(p=>[
        html(find("especies",p.especie_id)?.nome),p.noites,money(p.pix),flag(p.ativo),edit(page,p.id)
      ])),newBtn(page,"Novo pacote"));
  }
  if (page === "banners") {
    return section("Vitrine do site","<p>Use #agenda para levar o tutor ao calendário ou informe um endereço externo com HTTPS.</p>"+
      table(["Banner","Período","Destino","Ordem","Status",""],d.banners.map(b=>[
        (b.arquivo?'<img class="thumb-sale" alt="" src="?imagem='+html(b.arquivo)+'">':"")+html(b.titulo),
        html(b.inicio||"Hoje")+" → "+html(b.fim||"Sem fim"),html(b.destino||"Sem link"),b.ordem,flag(b.ativo),edit(page,b.id)
      ])),newBtn(page,"Novo banner"));
  }
}