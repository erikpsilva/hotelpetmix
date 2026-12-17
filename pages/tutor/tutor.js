const booking=document.querySelector('#booking');
if(booking){
 const money=cents=>(cents/100).toLocaleString('pt-BR',{style:'currency',currency:'BRL'});
 const refresh=()=>{
  const pets=[...booking.querySelectorAll('[name="pets[]"]:checked')].map(input=>input.value);
  const count=pets.length;
  const excess=count>Number(booking.dataset.free);
  const subtotal=count*Number(booking.elements.preco.value);
  let pix=subtotal, card=count*Number(booking.dataset.card);
  const summary=document.querySelector('#extra-summary');
  summary.replaceChildren();
  booking.querySelectorAll('[data-extras-pet]').forEach(group=>{
   group.hidden=group.disabled=!pets.includes(group.dataset.extrasPet);
   if(group.disabled) return;
   group.querySelectorAll('input:checked').forEach(input=>{
    const price=Number(input.dataset.pix),credit=Number(input.dataset.card);
    pix+=price;
    card+=credit;
    const line=document.createElement('div');
    const title=document.createElement('span'),value=document.createElement('b');
    title.textContent=group.querySelector('legend').textContent+' · '+input.nextElementSibling.firstChild.textContent;
    value.textContent=price===credit?money(price):'Pix '+money(price)+' · Cartão '+money(credit);
    line.append(title,value);
    summary.append(line);
   });
  });
  const extras=booking.querySelector('.extras-block');
  if(extras) extras.hidden=!count;
  document.querySelector('#quantity').textContent=count+(count===1?' pet':' pets');
  document.querySelector('#subtotal').textContent=money(subtotal);
  document.querySelector('#total').textContent=(card!==pix?'Pix ':'')+money(pix);
  document.querySelector('.card-price').hidden=card===pix;
  document.querySelector('#card-total').textContent=money(card);
  const warning=document.querySelector('#cart-warning');
  warning.hidden=!!count&&!excess;
  warning.textContent=excess?'Vagas insuficientes para esses pets.':'Selecione um pet para continuar.';
  booking.querySelector('.review').disabled=!count||excess;
 };
 booking.addEventListener('change',refresh);
 window.addEventListener('pageshow',refresh);
 refresh();
}
document.querySelectorAll('[name="metodo"]').forEach(input=>input.onchange=()=>{document.querySelector('#pay-total').textContent=input.dataset.total});
