const booking=document.querySelector('#booking');
if(booking){
 const refresh=()=>{
  const count=booking.querySelectorAll('input:checked').length;
  document.querySelector('#total').textContent='Total: '+(count*Number(booking.elements.preco.value)/100).toLocaleString('pt-BR',{style:'currency',currency:'BRL'});
  booking.querySelector('button').disabled=!count;
 };
 booking.addEventListener('change',refresh);
 refresh();
}
document.querySelectorAll('.cancel').forEach(form=>{
 form.onsubmit=()=>confirm('Cancelar a solicitação e liberar as vagas?');
});
