/** CFO Patagonia | Sitio. Los importes del dashboard son ilustrativos. */
(() => {
  'use strict';
  const doc = document;
  const menuBtn = doc.querySelector('.menu-toggle');
  const mobileNav = doc.querySelector('.mobile-nav');
  const menuIcon = menuBtn?.querySelector('use');

  function setMenu(open) {
    if (!menuBtn || !mobileNav) return;
    menuBtn.setAttribute('aria-expanded', String(open));
    menuBtn.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
    mobileNav.hidden = !open;
    menuIcon?.setAttribute('href', open ? '#i-x' : '#i-menu');
    if (!open) menuBtn.focus();
  }

  menuBtn?.addEventListener('click', () => {
    const expanded = menuBtn.getAttribute('aria-expanded') === 'true';
    setMenu(!expanded);
    if (!expanded) {
      const firstLink = mobileNav?.querySelector('a');
      firstLink?.focus();
    }
  });
  mobileNav?.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
    if (!menuBtn || !mobileNav) return;
    menuBtn.setAttribute('aria-expanded', 'false');
    menuBtn.setAttribute('aria-label', 'Abrir menú');
    mobileNav.hidden = true;
    menuIcon?.setAttribute('href', '#i-menu');
  }));
  doc.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    if (menuBtn?.getAttribute('aria-expanded') === 'true') {
      event.preventDefault();
      setMenu(false);
    }
  });

  function isPlaceholderHref(href) {
    return typeof href === 'string' && href.includes('COMPLETAR');
  }

  function disablePlaceholderLinks() {
    doc.querySelectorAll('a[href]').forEach((link) => {
      if (!isPlaceholderHref(link.getAttribute('href'))) return;
      link.removeAttribute('href');
      link.classList.add('is-disabled');
      link.setAttribute('aria-disabled', 'true');
      link.removeAttribute('tabindex');
    });
    const wa = doc.querySelector('.whatsapp-float');
    if (wa && (!wa.getAttribute('href') || isPlaceholderHref(wa.getAttribute('href')))) {
      wa.hidden = true;
      wa.removeAttribute('href');
    }
  }
  disablePlaceholderLinks();

  function isHomeHash(href) {
    if (!href) return false;
    return href === '#inicio' || href.endsWith('#inicio') || href.endsWith('index.html') || href.endsWith('/');
  }

  function setActiveNav(id) {
    doc.querySelectorAll('.desktop-nav a').forEach((link) => {
      const href = link.getAttribute('href') || '';
      const match = id === 'inicio'
        ? (href === '#inicio' || href.endsWith('#inicio'))
        : href === '#' + id || href.endsWith('#' + id);
      link.classList.toggle('is-active', match);
    });
  }

  function goHome(event) {
    const link = event.currentTarget;
    const href = link.getAttribute('href') || '';
    if (!isHomeHash(href) && href !== '#inicio') return;
    if (href.includes('index.html') && !location.pathname.endsWith('index.html') && !location.pathname.endsWith('/')) {
      return;
    }
    event.preventDefault();
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    window.scrollTo({ top: 0, left: 0, behavior: reduce ? 'auto' : 'smooth' });
    if (history.replaceState) history.replaceState(null, '', '#inicio');
    setActiveNav('inicio');
  }

  doc.querySelectorAll('a[href="#inicio"], a[href$="#inicio"], .brand, .footer-brand-link').forEach((link) => {
    const href = link.getAttribute('href') || '';
    if (href === '#inicio' || href.endsWith('#inicio') || href.endsWith('index.html#inicio')) {
      link.addEventListener('click', goHome);
    }
  });

  // Illustrative dashboard data. Never connect this to a live client without authorization and security controls.
  const panels = {
    dashboard: { greeting:'Vista general', description:'Una visión de tu negocio en un solo lugar.', chart:'Cash Flow | 13 semanas', values:[42,49,54,68,75,62,85,72,94,109,97,124,139], revenue:'$ 4.820 M', ebitda:'$ 918 M', margin:'19,0%', liquidity:'3,8 meses' },
    cash: { greeting:'Gestión de liquidez', description:'Identificá necesidades de caja antes de que ocurran.', chart:'Proyección de tesorería | 13 semanas', values:[61,57,64,55,77,72,90,71,99,111,104,129,142], revenue:'$ 4.820 M', ebitda:'$ 918 M', margin:'19,0%', liquidity:'3,8 meses' },
    forecast: { greeting:'Planeamiento financiero', description:'Escenarios y proyecciones para decidir con anticipación.', chart:'Forecast | evolución proyectada', values:[46,58,63,72,69,83,94,108,103,121,135,129,150], revenue:'$ 5.130 M', ebitda:'$ 1.020 M', margin:'19,9%', liquidity:'4,1 meses' },
    resultados: { greeting:'Resultados de gestión', description:'Rentabilidad y márgenes por período.', chart:'Resultados | tendencia ilustrativa', values:[49,60,55,77,72,85,79,95,108,110,124,131,147], revenue:'$ 4.820 M', ebitda:'$ 918 M', margin:'19,0%', liquidity:'3,8 meses' },
    automatizaciones: { greeting:'Procesos inteligentes', description:'Datos confiables, conciliaciones y trazabilidad.', chart:'Eficiencia operativa | tendencia ilustrativa', values:[39,45,49,54,66,74,82,88,97,108,120,139,152], revenue:'$ 4.820 M', ebitda:'$ 918 M', margin:'19,0%', liquidity:'3,8 meses' },
    agentes: { greeting:'Agentes IA financieros', description:'Asistencia para detectar excepciones y desvíos.', chart:'Cobertura de controles | tendencia ilustrativa', values:[35,48,56,59,78,84,88,102,107,129,135,146,159], revenue:'$ 4.820 M', ebitda:'$ 918 M', margin:'19,0%', liquidity:'3,8 meses' }
  };
  const svgNS = 'http://www.w3.org/2000/svg';
  function drawChart(values) {
    const line = doc.querySelector('#chart-line');
    const area = doc.querySelector('#chart-area');
    const dots = doc.querySelector('#chart-dots');
    if (!line || !area || !dots) return;
    const left=24, right=405, top=13, bottom=153;
    const min=Math.min(...values)-15, max=Math.max(...values)+10;
    const pts=values.map((v,i)=>[left+(right-left)*i/(values.length-1),bottom-(v-min)/(max-min)*(bottom-top)]);
    line.setAttribute('points',pts.map(pt=>pt.join(',')).join(' '));
    area.setAttribute('d',`M${pts[0][0]},${bottom} L${pts.map(pt=>pt.join(',')).join(' L')} L${pts[pts.length-1][0]},${bottom} Z`);
    dots.replaceChildren(...pts.map(([cx,cy])=>{
      const el=doc.createElementNS(svgNS,'circle');
      el.setAttribute('cx',cx); el.setAttribute('cy',cy); el.setAttribute('r',3.7);
      el.setAttribute('fill','#fff'); el.setAttribute('stroke','#009b83');el.setAttribute('stroke-width','2.3');return el;
    }));
  }
  function setPanel(key) {
    const data=panels[key]; if (!data) return;
    const greeting = doc.querySelector('#dashboard-greeting');
    if (!greeting) return;
    greeting.textContent=data.greeting;
    doc.querySelector('#dashboard-description').textContent=data.description;
    doc.querySelector('#chart-title').textContent=data.chart;
    doc.querySelector('#kpi-revenue').textContent=data.revenue;
    doc.querySelector('#kpi-ebitda').textContent=data.ebitda;
    doc.querySelector('#kpi-margin').textContent=data.margin;
    doc.querySelector('#kpi-liquidity').textContent=data.liquidity;
    drawChart(data.values);
    doc.querySelectorAll('.dash-item').forEach(el=>{const active=el.dataset.panel===key;el.classList.toggle('active',active);el.setAttribute('aria-selected',String(active));el.tabIndex=active?0:-1;});
  }
  doc.querySelectorAll('.dash-item').forEach(button=>button.addEventListener('click',()=>setPanel(button.dataset.panel)));
  const tabs=[...doc.querySelectorAll('.dash-item')];
  tabs.forEach((tab,i)=>tab.addEventListener('keydown',e=>{
    if(!['ArrowUp','ArrowDown','Home','End'].includes(e.key))return;
    e.preventDefault();let next=e.key==='Home'?0:e.key==='End'?tabs.length-1:(i+(e.key==='ArrowDown'?1:-1)+tabs.length)%tabs.length;
    tabs[next].focus();setPanel(tabs[next].dataset.panel);
  }));
  if (doc.querySelector('#dashboard-greeting')) setPanel('dashboard');

  function syncNavFromScroll() {
    if (!doc.querySelector('.desktop-nav a[href="#inicio"], .desktop-nav a[href$="#inicio"]')) return;
    if (window.scrollY <= 8) {
      setActiveNav('inicio');
      return;
    }
    const sections = [...doc.querySelectorAll('main section[id]')];
    const marker = window.scrollY + 120;
    let current = 'inicio';
    for (const section of sections) {
      if (section.offsetTop <= marker) current = section.id;
    }
    setActiveNav(current);
  }
  if (doc.getElementById('inicio')) {
    syncNavFromScroll();
    window.addEventListener('scroll', syncNavFromScroll, { passive: true });
  }

  const yearEl=doc.getElementById('year');
  if (yearEl) yearEl.textContent=new Date().getFullYear();

  // Completar con la URL de Formspree (https://formspree.io/f/xxxxx) o del backend que reciba POST.
  // Mientras el valor sea el marcador o esté vacío, el formulario no se envía a ningún servidor.
  const FORM_ENDPOINT = '[COMPLETAR_FORM_ENDPOINT]';
  const form=doc.getElementById('contact-form');
  const feedback=doc.getElementById('form-feedback');
  const endpointReady = typeof FORM_ENDPOINT === 'string' && FORM_ENDPOINT.trim() !== '' && !FORM_ENDPOINT.includes('COMPLETAR');

  if (form && endpointReady) {
    form.setAttribute('action', FORM_ENDPOINT);
  } else if (form) {
    form.removeAttribute('action');
  }

  form?.addEventListener('submit', event=>{
    if(!form.reportValidity()){
      event.preventDefault();
      return;
    }
    if(!endpointReady){
      event.preventDefault();
      if (feedback) {
        feedback.textContent='Todavía no podemos recibir consultas por este formulario. Dejanos tus datos más adelante, cuando el canal de contacto esté habilitado.';
        feedback.hidden=false;
      }
      return;
    }
    // Envío por fetch para no forzar al visitante a salir de la página. Si falla, se usa el action nativo.
    event.preventDefault();
    const data=new FormData(form);
    data.append('_subject', `Diagnóstico CFO Patagonia | ${data.get('empresa')}`);
    feedback.hidden=false;
    feedback.textContent='Enviando la consulta…';
    fetch(FORM_ENDPOINT, {
      method: 'POST',
      body: data,
      headers: { 'Accept': 'application/json' }
    }).then(res=>{
      if(!res.ok) throw new Error('HTTP '+res.status);
      feedback.textContent='Recibimos tu consulta. Te vamos a contactar a la brevedad.';
      form.reset();
    }).catch(()=>{
      feedback.textContent='No pudimos enviarla desde el navegador. Reintentá o escribinos por correo o WhatsApp.';
    });
  });
})();
