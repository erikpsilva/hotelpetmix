const calendar = document.querySelector('#calendar');
if (calendar) {
  const form = document.querySelector('.booking form');
  const { especie, entrada, saida } = form.elements;
  const days = calendar.querySelector('.days');
  const message = calendar.querySelector('p');
  const [prev, next, clear] = calendar.querySelectorAll('button');
  const closed = calendar.dataset.closed.split(',').map(Number);
  let packageDays = 0;
  document.querySelectorAll('[data-package]').forEach(link=>link.onclick=()=>{
    especie.value=link.dataset.species;
    entrada.value=saida.value='';
    packageDays=Number(link.dataset.package);
    limits();render();quote();
  });
  const dayMs = 86400000;
  const iso = date => date.toISOString().slice(0, 10);
  const short = date => date.slice(8) + '/' + date.slice(5, 7);
  const endpoint = form.action.split('#')[0];
  let minimum = saida.min;
  let today = calendar.dataset.today;
  let timer;
  function scheduleRefresh(seconds) {
    clearTimeout(timer);
    timer = setTimeout(updateLimits, seconds * 1000);
  }
  async function updateLimits() {
    try {
      const response = await fetch(endpoint + '?limites=1', {cache:'no-store'});
      if (!response.ok) throw new Error();
      const data = await response.json();
      scheduleRefresh(data.atualizarEm);
      if (today === data.today && entrada.min === data.minEntrada) return;
      today = data.today;
      entrada.min = data.minEntrada;
      minimum = data.minSaida;
      document.querySelector('#closed-today').hidden = entrada.min === today;
      if (entrada.value && entrada.value < entrada.min) entrada.value = saida.value = '';
      if (month < entrada.min.slice(0,7)) month = entrada.min.slice(0,7);
      limits();
      render();
      quote();
    } catch {
      scheduleRefresh(30);
    }
  }
  scheduleRefresh(Number(calendar.dataset.refresh));
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) updateLimits();
  });
  let month = (entrada.value || entrada.min).slice(0, 7);
  let version = 0, quoteId = 0;

  function offset(n) {
    const dt = new Date(month + '-01T00:00:00Z');
    dt.setUTCMonth(dt.getUTCMonth() + n);
    return iso(dt).slice(0, 7);
  }

  function limits() {
    saida.min = minimum;
    saida.removeAttribute('max');
    if (!entrada.value || entrada.value < entrada.min) return;
    saida.min = iso(new Date(entrada.valueAsNumber + dayMs));
    const max = entrada.valueAsDate;
    max.setUTCFullYear(max.getUTCFullYear() + 1);
    saida.max = iso(max);
    if (saida.value < saida.min || saida.value > saida.max) saida.value = '';
  }

  function paint(hover = '') {
    const start = entrada.value;
    const end = saida.value || hover;
    const leaving = start && !saida.value;
    clear.hidden = !start && !saida.value;
    message.textContent = !start ? (packageDays?'Escolha a entrada para o pacote de '+packageDays+' diária(s)':'Escolha a data de entrada') :
      !saida.value ? 'Entrada em ' + short(start) + ' · Escolha a saída' :
      short(start) + ' → ' + short(end) + ' · ' + nights(start, end);
    for (const button of days.querySelectorAll('button')) {
      const {date, free, blocked} = button.dataset;
      const isStart = date === start, isEnd = date === end;
      const picked = isStart || isEnd;
      button.disabled = blocked === '1' || (leaving && date > saida.max) ||
        (!Number(free) && !(leaving && date > start) && !isEnd);
      button.classList.toggle('picked', picked);
      button.classList.toggle('stay', !!start && date > start && date < end);
      button.setAttribute('aria-pressed', String(isStart || date === saida.value));
      const label = isStart ? 'Entrada' : isEnd ? 'Saída' : button.dataset.label;
      button.querySelector('span').textContent = label;
      button.setAttribute('aria-label', short(date) + ' · ' + label);
    }
  }

  function nights(start, end) {
    const n = (Date.parse(end) - Date.parse(start)) / dayMs;
    return n + (n === 1 ? ' diária' : ' diárias');
  }

  async function quote() {
    const id = ++quoteId;
    document.querySelector('.booking .answer')?.remove();
    if (!especie.value || !entrada.value || !saida.value || !form.checkValidity()) return;
    const answer = document.createElement('div');
    answer.className = 'answer';
    answer.setAttribute('role', 'status');
    answer.textContent = 'Consultando vagas e valor total…';
    calendar.after(answer);
    const query = new URLSearchParams(new FormData(form));
    query.set('cotacao', '1');
    try {
      const response = await fetch(endpoint + '?' + query, {cache:'no-store'});
      if (!response.ok) throw new Error();
      const data = await response.json();
      if (id !== quoteId) return;
      const summary = document.createElement('div');
      summary.textContent = data.result;
      if (data.detail) {
        const detail = document.createElement('div');
        detail.className = 'calculation';
        detail.textContent = data.detail;
        summary.append(detail);
      }
      answer.replaceChildren(summary);
      if (data.request) {
        const link = document.createElement('a');
        link.href = data.request;
        link.className = 'btn';
        link.textContent = 'Ir para o checkout →';
        answer.append(link);
      }
    } catch {
      if (id === quoteId) answer.textContent = 'Use “Ver disponibilidade” para consultar o período novamente.';
    }
  }

  async function render() {
    const request = ++version;
    calendar.hidden = !especie.value;
    if (calendar.hidden) return;
    const first = new Date(month + '-01T12:00:00Z');
    prev.disabled = month <= entrada.min.slice(0, 7);
    calendar.querySelector('b').textContent = first.toLocaleDateString('pt-BR', {month:'long', year:'numeric', timeZone:'UTC'});
    days.replaceChildren();
    message.textContent = 'Consultando…';
    try {
      const response = await fetch(endpoint + '?especie=' + especie.value + '&mes=' + month, {cache:'no-store'});
      if (!response.ok) throw new Error();
      const counts = await response.json();
      if (request !== version) return;
      for (const name of ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb']) {
        const b = document.createElement('b');
        b.textContent = name;
        days.append(b);
      }
      const length = new Date(Date.parse(offset(1) + '-01') - dayMs).getUTCDate();
      for (let i = 1; i <= length; i++) {
        const date = month + '-' + String(i).padStart(2,'0');
        const weekday = (first.getUTCDay() + i - 1) % 7;
        const free = Math.max(0, Number(especie.selectedOptions[0].dataset.vagas) - (counts[date] || 0));
        const button = document.createElement('button');
        if (i === 1) button.style.gridColumnStart = weekday + 1;
        button.type = 'button';
        button.append(String(i), document.createElement('span'));
        const shut = closed.includes(weekday || 7);
        Object.assign(button.dataset, {date, free, blocked: Number(date < entrada.min || shut),
          label: date < today ? '—' : shut ? 'Fechado' : date < entrada.min ? 'Encerrado' : free ? free + (free === 1 ? ' vaga' : ' vagas') : 'Lotado'});
        button.onclick = () => {
          if (entrada.value && !saida.value && date > entrada.value) {
            saida.value = date;
          } else {
            entrada.value = date;
            saida.value = packageDays ? iso(new Date(entrada.valueAsNumber+packageDays*dayMs)) : '';
            packageDays=0;
          }
          limits();
          paint();
          quote();
        };
        button.onmouseenter = () => {
          if (!button.disabled && entrada.value && !saida.value && date > entrada.value) paint(date);
          else paint();
        };
        days.append(button);
      }
      paint();
    } catch {
      if (request === version) message.textContent = 'Use os campos acima para consultar as datas.';
    }
  }
  days.onmouseleave = () => paint();
  prev.onclick = () => { month = offset(-1); render(); };
  next.onclick = () => { month = offset(1); render(); };
  clear.onclick = () => {
    packageDays=0;
    entrada.value = saida.value = '';
    limits();
    paint();
    quote();
  };
  form.onchange = event => {
    packageDays=0;
    limits();
    month = (event.target === saida && saida.value || entrada.value || entrada.min).slice(0,7);
    render();
    quote();
  };
  limits();
  render();
}

const slides=document.querySelectorAll('.sale-slide');
let slideIndex=0;
document.querySelectorAll('.slide-controls button').forEach((button,index)=>{
  button.onclick=()=>{
    slides[slideIndex].hidden=true;
    slideIndex=(slideIndex+(index?1:-1)+slides.length)%slides.length;
    slides[slideIndex].hidden=false;
    document.querySelector('.slide-controls span').textContent=(slideIndex+1)+' / '+slides.length;
  };
});
