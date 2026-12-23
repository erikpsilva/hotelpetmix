const slug=document.querySelector('[name=subdominio]');
if(slug){
 const name=document.querySelector('[name=hotel]');
 const message=document.querySelector('#available');
 const sandbox=slug.hasAttribute('data-sandbox');
 let manual=!!slug.value, timer;
 const normalize=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9-]/g,'').slice(0,63);
 function check(){
  clearTimeout(timer);
  const value=slug.value;
  if(sandbox && value && !/^teste-[a-z0-9]/.test(value)){
   message.textContent='Comece com teste- e acrescente o nome do hotel.';
   return;
  }
  message.textContent=value?'Consultando endereço…':'Digite um endereço.';
  if(!value)return;
  timer=setTimeout(async()=>{
   try{
    const r=await fetch(location.pathname+'?verificar='+encodeURIComponent(value));
    const data=await r.json();
    if(value===slug.value)message.textContent=data.livre?'✓ Endereço disponível':'Endereço inválido ou ocupado. Experimente acrescentar sua cidade.';
   }catch{message.textContent='Vamos conferir o endereço ao continuar.'}
  },320);
 }
 name.oninput=()=>{if(!manual){const v=normalize(name.value);slug.value=sandbox && v && !v.startsWith('teste-')?('teste-'+v).slice(0,63):v;check()}};
 slug.oninput=()=>{slug.value=normalize(slug.value);manual=!!slug.value;check()};
 if(slug.value)check();
}
if(document.querySelector('#waiting')){
 async function poll(){
  try{
   const response=await fetch(location.pathname+'?status=1',{cache:'no-store'});
   if(!(await response.json()).pendente){location.replace(location.pathname);return}
  }catch{}
  setTimeout(poll,3000);
 }
 setTimeout(poll,1800);
}
document.querySelectorAll('[data-copy]').forEach(button=>{
 button.onclick=async()=>{
  const field=document.querySelector(button.dataset.copy);
  try{await navigator.clipboard.writeText(field.value)}catch{field.select();document.execCommand('copy')}
  button.textContent='✓ Código copiado';
 };
});
// Evita cobrança duplicada por clique repetido enquanto o servidor fala com o Asaas.
document.querySelectorAll('form').forEach(form=>{
 form.addEventListener('submit',event=>{
  if(form.dataset.enviando){event.preventDefault();return}
  form.dataset.enviando='1';
  const button=event.submitter;
  if(button&&button.classList.contains('primary')){button.setAttribute('aria-busy','true');button.textContent='Processando…'}
 });
});

document.querySelectorAll('.packages input').forEach(input=>input.addEventListener('change',()=>{
 const label=input.closest('label');
 document.querySelector('#plan-title').textContent=label.querySelector('b').textContent;
 document.querySelector('#plan-price').textContent=label.querySelector('small').textContent;
}));
