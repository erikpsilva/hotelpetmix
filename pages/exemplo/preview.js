function montarPrevia(root, url, exemplo=false,savedLogo="") {
  const field = name => root.querySelector('[name="'+name+'"]');
  const viewer = root.querySelector('.viewer');
  const modal = root.closest('dialog');
  const primary = field('cor_primaria'), accent = field('cor_secundaria');
  const logo = field('logo'), title = field('titulo');
  const presets = [['Floresta','#12483e','#ffb755'],['Lavanda','#4d3577','#e2bcff'],['Oceano','#103e65','#63e1d2'],['Terracota','#79362b','#ffb391']];
  const palette = root.querySelector('.presets');
  viewer.innerHTML = '<div class="preview-bar"><strong>Prévia ao vivo</strong><button type="button" title="Computador" aria-label="Computador"><i class="fa-solid fa-desktop"></i></button><button type="button" title="Celular" aria-label="Celular"><i class="fa-solid fa-mobile-screen"></i></button></div><div class="screen"><iframe title="Prévia do site do hotel"></iframe></div>';
  const screen = viewer.querySelector('.screen'), frame = screen.querySelector('iframe');
  const modes = viewer.querySelectorAll('button');
  let mobile = matchMedia('(max-width: 680px)').matches;
  let photo = '', doc, originals;
  const resize = () => {
    const width = mobile ? 390 : 1280;
    const scale = Math.min(1, screen.clientWidth / width);
    if (!scale) return;
    frame.style.width = width+'px';
    frame.style.height = Math.ceil(screen.clientHeight / scale)+'px';
    frame.style.transform = 'translateX(-50%) scale('+scale+')';
    modes.forEach((b,i)=>b.setAttribute('aria-pressed',String(Boolean(i)===mobile)));
  };
  modes.forEach((b,i)=>b.onclick=()=>{ mobile=Boolean(i); resize(); });
  const observer = new ResizeObserver(resize);
  observer.observe(screen);
  const contrast=document.createElement('p');
  contrast.className='contrast';
  contrast.setAttribute('role','status');
  palette.before(contrast);
  function lightness(hex) {
    const rgb=hex.slice(1).match(/../g).map(n=>parseInt(n,16)/255)
      .map(n=>n<=0.04045?n/12.92:((n+0.055)/1.055)**2.4);
    return 0.2126*rgb[0]+0.7152*rgb[1]+0.0722*rgb[2];
  }
  function sync() {
    const advice=[];
    if (lightness(primary.value)>0.17) advice.push('Experimente uma cor principal mais escura para facilitar a leitura.');
    if (lightness(accent.value)<0.27) advice.push('Um destaque mais claro melhora a leitura dos botões.');
    contrast.hidden=!advice.length;
    contrast.textContent=advice.join(' ');
    if (!doc) return;
    doc.body.style.setProperty('--ink',primary.value);
    doc.body.style.setProperty('--sun',accent.value);
    doc.querySelectorAll('.brand').forEach((brand,i)=>{
      if (photo || savedLogo) {
        const img=doc.createElement('img');
        img.src=photo||savedLogo; img.alt=title.value;
        brand.replaceChildren(img);
      } else {
        brand.replaceChildren(...Array.from(originals[i].childNodes,n=>n.cloneNode(true)));
        if (!brand.querySelector('img')) brand.lastChild.textContent=' '+title.value;
      }
    });
    if (field('apresentacao')) {
      const about=doc.querySelector('[data-about]');
      about.style.whiteSpace='pre-line';
      about.textContent=field('apresentacao').value;
      const address=field('endereco').value;
      doc.querySelector('[data-address]').hidden=!address.trim();
      doc.querySelector('[data-address] span').textContent=address;
      doc.querySelector('[data-location]').textContent=address;
    }
  }
  function loadLogo(){
    if(photo) URL.revokeObjectURL(photo);
    photo='';
    const file=logo.files[0];
    logo.setCustomValidity('');
    if(file){
      if(file.size>5000000 || !['image/png','image/jpeg','image/webp'].includes(file.type)){
        logo.setCustomValidity('Escolha uma imagem JPG, PNG ou WebP de até 5 MB.');
        logo.reportValidity();
      } else photo=URL.createObjectURL(file);
    }
    sync();
  }
  for(const [name,a,b] of presets){
    const btn=document.createElement('button');
    btn.type='button'; btn.title=name; btn.setAttribute('aria-label','Usar cores '+name);
    btn.style.background='linear-gradient(120deg,'+a+' 54%,'+b+' 54%)';
    btn.onclick=()=>{ primary.value=a; accent.value=b; sync(); };
    palette.append(btn);
  }
  root.querySelector('.restore').onclick=()=>{
    primary.value=primary.defaultValue; accent.value=accent.defaultValue;
    logo.value=''; if(exemplo) title.value=title.defaultValue;
    loadLogo();
  };
  logo.onchange=loadLogo;
  root.addEventListener('input',sync);
  frame.onload=()=>{
    const page=frame.contentDocument;
    if (!page?.querySelector('[data-about]')) return;
    doc=page;
    if(!exemplo) doc.querySelector('.notice')?.remove();
    originals=Array.from(doc.querySelectorAll('.brand'),n=>n.cloneNode(true));
    doc.addEventListener('click',event=>{
      const link=event.target.closest('a');
      if(link && !link.getAttribute('href')?.startsWith('#')) event.preventDefault();
    },true);
    doc.addEventListener('submit',event=>event.preventDefault(),true);
    sync(); resize();
  };
  frame.src=url;
  sync();
  if(modal) modal.addEventListener('close',()=>{
    observer.disconnect();
    if(photo) URL.revokeObjectURL(photo);
    root.remove();
    modal.classList.remove('studio-dialog');
  },{once:true});
}
