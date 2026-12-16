const calendar=document.querySelector('#calendar');
if(calendar){
 const form=document.querySelector('.booking form');
 const {especie,entrada,saida}=form.elements;
 const days=calendar.querySelector('.days');
 const message=calendar.querySelector('p');
 const [prev,next]=calendar.querySelectorAll('button');
 const closed=calendar.dataset.closed.split(',').map(Number);
 let month=entrada.min.slice(0,7), leaving=false, version=0;
 function offset(n){
  const dt=new Date(month+'-01T00:00:00Z');
  dt.setUTCMonth(dt.getUTCMonth()+n);
  return dt.toISOString().slice(0,7);
 }
 function reset(){
  document.querySelector('.answer')?.remove();
  if(entrada.value){
   saida.min=new Date(entrada.valueAsNumber+86400000).toISOString().slice(0,10);
   if(saida.value<saida.min)saida.value=saida.min;
  }
 }
 async function render(){
  const request=++version;
  calendar.hidden=!especie.value;
  if(calendar.hidden)return;
  const first=new Date(month+'-01T12:00:00Z');
  prev.disabled=month<=entrada.min.slice(0,7);
  calendar.querySelector('b').textContent=first.toLocaleDateString('pt-BR',{month:'long',year:'numeric',timeZone:'UTC'});
  days.replaceChildren();
  message.textContent='Consultando…';
  try{
   const response=await fetch(form.action.split('#')[0]+'?especie='+especie.value+'&mes='+month);
   const counts=await response.json();
   if(request!==version)return;
   message.textContent=leaving?'Escolha a saída':'Escolha a entrada';
   for(const name of ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb']){
    const b=document.createElement('b');b.textContent=name;days.append(b);
   }
   const length=new Date(Date.parse(offset(1)+'-01')-86400000).getUTCDate();
   for(let i=1;i<=length;i++){
    const date=month+'-'+String(i).padStart(2,'0');
    const weekday=(first.getUTCDay()+i-1)%7;
    const free=Math.max(0,Number(especie.selectedOptions[0].dataset.vagas)-(counts[date]||0));
    const button=document.createElement('button');
    if(i===1)button.style.gridColumnStart=weekday+1;
    button.type='button';
    button.innerHTML=i+'<span>'+(free?free+(free===1?' vaga':' vagas'):'Lotado')+'</span>';
    button.disabled=date<entrada.min||closed.includes(weekday||7)||(!leaving&&!free)||(leaving&&date<=entrada.value);
    if(date===entrada.value||date===saida.value)button.className='picked';
    else if(date>entrada.value&&date<saida.value)button.className='stay';
    button.onclick=()=>{
     reset();
     if(leaving){
      saida.value=date;
      if(form.reportValidity())form.requestSubmit();
     }else{
      entrada.value=date;saida.value='';saida.min=new Date(entrada.valueAsNumber+86400000).toISOString().slice(0,10);
      leaving=true;render();
     }
    };
    days.append(button);
   }
  }catch{message.textContent='Use os campos acima para consultar as datas.'}
 }
 prev.onclick=()=>{month=offset(-1);render()};
 next.onclick=()=>{month=offset(1);render()};
 form.onchange=()=>{reset();leaving=false;month=(entrada.value||entrada.min).slice(0,7);render()};
 if(entrada.value)month=entrada.value.slice(0,7);
 render();
}
