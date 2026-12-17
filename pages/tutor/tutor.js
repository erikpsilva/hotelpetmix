const booking=document.querySelector('#booking');
if(booking){
 const refresh=()=>{
  const count=booking.querySelectorAll('input:checked').length;
  const excess=count>Number(booking.dataset.free);
  document.querySelector('#total').textContent=excess?'Vagas insuficientes para esses pets':count+' '+(count===1?'pet':'pets')+' · Pix '+(count*Number(booking.elements.preco.value)/100).toLocaleString('pt-BR',{style:'currency',currency:'BRL'})+' · Cartão '+(count*Number(booking.dataset.card)/100).toLocaleString('pt-BR',{style:'currency',currency:'BRL'});
  booking.querySelector('button').disabled=!count||excess;
 };
 booking.addEventListener('change',refresh);
 refresh();
}
document.querySelectorAll('.cancel').forEach(form=>{
 form.onsubmit=()=>confirm('Cancelar a solicitação e liberar as vagas?');
});

document.querySelectorAll('[name="metodo"]').forEach(input=>input.onchange=()=>{document.querySelector('#pay-total').textContent=input.dataset.total});
