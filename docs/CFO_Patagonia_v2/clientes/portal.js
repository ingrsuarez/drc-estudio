/** CFO Patagonia | Portal de clientes (prototipo local). Login simulado y datos ficticios. No conectar a clientes reales. */
(() => {
  'use strict';

  const STORAGE_KEY = 'cfoPatagoniaPortalDemo';
  const DEMO_EMAIL = 'demo@cfopatagonia.com.ar';
  const DEMO_PASSWORD = 'demo';
  const FX_EJEMPLO = 1250; // pesos por dólar, solo para la demo
  const INFLACION_SEMANAL = 0.005; // 0,5 % semanal de ejemplo, no es un índice oficial

  function isAuthed() {
    try {
      const data = JSON.parse(sessionStorage.getItem(STORAGE_KEY) || 'null');
      return Boolean(data && data.demo === true && data.email === DEMO_EMAIL);
    } catch (err) {
      return false;
    }
  }

  function login(email, password) {
    const mail = String(email || '').trim().toLowerCase();
    const pass = String(password || '');
    if (mail === DEMO_EMAIL && pass === DEMO_PASSWORD) {
      sessionStorage.setItem(STORAGE_KEY, JSON.stringify({
        demo: true,
        email: DEMO_EMAIL,
        at: Date.now()
      }));
      return true;
    }
    return false;
  }

  function logout() {
    sessionStorage.removeItem(STORAGE_KEY);
  }


  function formatNumber(value, decimals) {
    const dec = decimals == null ? 1 : decimals;
    return new Intl.NumberFormat('es-AR', {
      minimumFractionDigits: dec,
      maximumFractionDigits: dec
    }).format(value);
  }

  function money(ars, currency, opts) {
    const options = opts || {};
    if (currency === 'usd') {
      const usd = ars / FX_EJEMPLO;
      if (options.exact) {
        return `US$ ${formatNumber(usd, 0)}`;
      }
      const millions = usd / 1e6;
      if (Math.abs(millions) >= 0.1) return `US$ ${formatNumber(millions, 2)} M`;
      return `US$ ${formatNumber(usd / 1000, 1)} mil`;
    }
    const millions = ars / 1e6;
    const dec = Math.abs(millions) >= 100 ? 0 : 1;
    return `$ ${formatNumber(millions, dec)} M`;
  }

  function adjustSeries(values, currency) {
    return values.map((nominal, index) => {
      const weeksFromEnd = values.length - 1 - index;
      if (currency === 'constante') {
        return nominal * ((1 + INFLACION_SEMANAL) ** weeksFromEnd);
      }
      if (currency === 'usd') return nominal / FX_EJEMPLO;
      return nominal;
    });
  }

  // Empresa ficticia de Oil & Gas. Todos los importes están en pesos nominales de octubre 2026.
  const datos = {
    empresa: 'Sur Andino Servicios Petroleros S.A.',
    segmento: 'Oil & Gas (empresa ficticia)',
    corte: '31/10/2026',
    ventasMes: 412_000_000,
    ventas12mNominal: 4_280_000_000,
    ventas12mConstante: 4_860_000_000,
    caja: 186_000_000,
    semanasCaja: 6.2,
    diasCobro: 78,
    umbralCobro: 60,
    diasPago: 45,
    equilibrio: 298_000_000,
    presionFiscal: 0.34,
    impuestosMes: 28_000_000,
    saldoAFavor: 4_200_000,
    costoLaboral: 98_900_000,
    costoLaboralPct: 0.24,
    caja13: [210, 198, 205, 188, 176, 192, 201, 185, 179, 168, 174, 181, 186].map((m) => m * 1_000_000),
    contratos: [
      { nombre: 'Operadora Norte (ficticia)', rubro: 'Pulling', margen: 0.184, ventas: 156_000_000 },
      { nombre: 'Operadora Austral (ficticia)', rubro: 'Workover', margen: 0.132, ventas: 138_000_000 },
      { nombre: 'Consorcio Valle (ficticio)', rubro: 'Facilities', margen: 0.210, ventas: 118_000_000 }
    ],
    vencidas: [
      { cliente: 'Operadora Andina (ficticia)', factura: 'FC A-0001-000482', dias: 45, importe: 42_400_000 },
      { cliente: 'Operadora Patagónica (ficticia)', factura: 'FC A-0001-000511', dias: 22, importe: 18_100_000 },
      { cliente: 'Consorcio Valle (ficticio)', factura: 'FC A-0001-000437', dias: 67, importe: 9_600_000 }
    ]
  };

  let charts = [];

  function destroyCharts() {
    charts.forEach((chart) => chart.destroy());
    charts = [];
  }

  function palette() {
    return {
      teal: '#008d77',
      tealFill: 'rgba(0, 141, 119, 0.18)',
      navy: '#092b4d',
      orange: '#ea6417',
      muted: '#4e687c',
      grid: '#e0e8ef',
      amber: '#c47d0a',
      red: '#b42318'
    };
  }

  function renderTablero(currency) {
    const cur = currency || 'nominal';
    document.querySelectorAll('[data-currency]').forEach((btn) => {
      btn.setAttribute('aria-pressed', String(btn.getAttribute('data-currency') === cur));
    });
    const monedaLabel = cur === 'usd'
      ? 'dólares (tipo de cambio de ejemplo: $ 1.250)'
      : cur === 'constante'
        ? 'pesos de octubre 2026 (coeficiente de ejemplo)'
        : 'pesos nominales';
    const monedaCorta = cur === 'usd' ? 'USD' : cur === 'constante' ? 'moneda constante' : 'pesos nominales';

    const ventas12 = cur === 'constante' ? datos.ventas12mConstante : datos.ventas12mNominal;
    const vencidoTotal = datos.vencidas.reduce((sum, row) => sum + row.importe, 0);

    const kpis = [
      {
        label: 'Semanas de caja',
        value: `${formatNumber(datos.semanasCaja, 1)} sem.`,
        hint: `Saldo ${money(datos.caja, cur)} · el ratio no cambia con la moneda`,
        delta: 'Por debajo de un colchón cómodo',
        tone: 'is-warn'
      },
      {
        label: 'Días de cobro',
        value: `${datos.diasCobro} días`,
        hint: `Umbral de ejemplo: ${datos.umbralCobro} días · cobro a operadoras`,
        delta: `+${datos.diasCobro - datos.umbralCobro} días sobre el umbral`,
        tone: 'is-down'
      },
      {
        label: 'Días de pago',
        value: `${datos.diasPago} días`,
        hint: 'Ciclo de conversión de caja: 33 días (sin stock relevante)',
        delta: 'Estable',
        tone: 'is-up'
      },
      {
        label: 'Punto de equilibrio',
        value: money(datos.equilibrio, cur),
        hint: `Ventas del mes: ${money(datos.ventasMes, cur)} (por encima del umbral)`,
        delta: 'El mes cierra por encima',
        tone: 'is-up'
      },
      {
        label: 'Presión fiscal',
        value: `${formatNumber(datos.presionFiscal * 100, 0)}%`,
        hint: `Impuestos del mes ${money(datos.impuestosMes, cur)} sobre el resultado antes de impuestos`,
        delta: `Saldo a favor ${money(datos.saldoAFavor, cur)} (estable)`,
        tone: 'is-up'
      },
      {
        label: 'Costo laboral total',
        value: money(datos.costoLaboral, cur),
        hint: `${formatNumber(datos.costoLaboralPct * 100, 0)}% de las ventas · solo totales, sin datos individuales`,
        delta: 'Estable respecto del mes anterior',
        tone: 'is-up'
      },
      {
        label: 'Facturas vencidas',
        value: money(vencidoTotal, cur),
        hint: 'Tres clientes ficticios · ver detalle de aging',
        delta: 'Priorizar Consorcio Valle (67 días)',
        tone: 'is-down'
      },
      {
        label: 'Ventas últimos 12 meses',
        value: money(ventas12, cur),
        hint: cur === 'nominal'
          ? 'En moneda constante este acumulado sube porque los meses previos se reexpresan'
          : cur === 'constante'
            ? 'Pesos de octubre 2026 · el acumulado nominal es menor'
            : 'Convertido al tipo de cambio de ejemplo',
        delta: cur === 'constante' ? 'Reexpresado a pesos de octubre' : 'Dato de ejemplo',
        tone: 'is-up'
      }
    ];

    const kpiRoot = document.getElementById('kpi-grid');
    if (kpiRoot) {
      kpiRoot.replaceChildren(...kpis.map((kpi) => {
        const article = document.createElement('article');
        article.className = 'portal-kpi';
        article.innerHTML = `<span class="label"></span><span class="value"></span><span class="hint"></span><span class="delta"></span>`;
        article.querySelector('.label').textContent = kpi.label;
        article.querySelector('.value').textContent = kpi.value;
        article.querySelector('.hint').textContent = kpi.hint;
        const delta = article.querySelector('.delta');
        delta.textContent = kpi.delta;
        delta.classList.add(kpi.tone);
        return article;
      }));
    }

    const monedaMeta = document.getElementById('moneda-meta');
    if (monedaMeta) {
      monedaMeta.textContent = `Cifras en ${monedaLabel}. Fecha de corte: ${datos.corte}.`;
    }

    const agingBody = document.getElementById('aging-body');
    if (agingBody) {
      agingBody.replaceChildren(...datos.vencidas.map((row) => {
        const tr = document.createElement('tr');
        const tone = row.dias >= 60 ? 'badge-red' : row.dias >= 30 ? 'badge-amber' : 'badge-green';
        const label = row.dias >= 60 ? 'Crítico' : row.dias >= 30 ? 'Atención' : 'Reciente';
        tr.innerHTML = `<td></td><td></td><td class="num"></td><td class="num"></td><td class="num"><span class="badge"></span></td>`;
        const tds = tr.querySelectorAll('td');
        tds[0].textContent = row.cliente;
        tds[1].textContent = row.factura;
        tds[2].textContent = `${row.dias} días`;
        tds[3].textContent = money(row.importe, cur);
        tds[4].querySelector('.badge').textContent = label;
        tds[4].querySelector('.badge').classList.add(tone);
        return tr;
      }));
      const totalRow = document.createElement('tr');
      totalRow.innerHTML = `<td colspan="3"><strong>Total vencido</strong></td><td class="num"><strong></strong></td><td></td>`;
      totalRow.querySelector('td.num strong').textContent = money(vencidoTotal, cur);
      agingBody.append(totalRow);
    }

    const comment = document.getElementById('cfo-texto');
    if (comment) {
      comment.innerHTML = '';
      const p1 = document.createElement('p');
      p1.textContent = `Al ${datos.corte}, la caja de ${datos.empresa} cubre ${formatNumber(datos.semanasCaja, 1)} semanas de operación, por debajo de un colchón cómodo. El cuello de botella está en el cobro: ${datos.diasCobro} días y ${money(vencidoTotal, cur)} vencidos, con el atraso más largo en Consorcio Valle (67 días). Conviene priorizar esa gestión antes de comprometer gastos nuevos.`;
      const p2 = document.createElement('p');
      p2.textContent = `El punto de equilibrio está en ${money(datos.equilibrio, cur)} mensuales y el mes cierra por encima, con mejor margen en el contrato de Consorcio Valle y uno más justo en Operadora Austral. La presión fiscal (${formatNumber(datos.presionFiscal * 100, 0)}%) y el costo laboral (${formatNumber(datos.costoLaboralPct * 100, 0)}% de las ventas) se mantienen estables. Hay que atender el calendario de IVA y la actualización del beneficiario final.`;
      const p3 = document.createElement('p');
      p3.className = 'byline';
      p3.textContent = `Comentario de CFO de ejemplo, en ${monedaCorta}. Lo redacta el estudio; la IA, en producción, solo borronea sobre cifras ya conciliadas. No es un dictamen ni una auditoría.`;
      comment.append(p1, p2, p3);
    }

    renderCharts(cur);
  }

  function renderCharts(currency) {
    if (typeof window.Chart !== 'function') {
      const fallback = document.getElementById('charts-fallback');
      if (fallback) {
        fallback.hidden = false;
        fallback.textContent = 'Los gráficos necesitan Chart.js desde la red (CDN). El resto del tablero funciona sin conexión.';
      }
      return;
    }
    const fallback = document.getElementById('charts-fallback');
    if (fallback) fallback.hidden = true;

    destroyCharts();
    const colors = palette();
    const series = adjustSeries(datos.caja13, currency);
    const labels = datos.caja13.map((_, i) => `S${i + 1}`);
    const tick = (value) => (currency === 'usd' ? money(value * FX_EJEMPLO, 'usd') : money(value, 'nominal'));

    const common = {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: (ctx) => tick(ctx.parsed.y)
          }
        }
      }
    };

    const cajaCanvas = document.getElementById('chart-caja');
    if (cajaCanvas) {
      charts.push(new window.Chart(cajaCanvas, {
        type: 'line',
        data: {
          labels,
          datasets: [{
            data: series,
            borderColor: colors.teal,
            backgroundColor: colors.tealFill,
            fill: true,
            tension: 0.3,
            pointRadius: 3,
            pointBackgroundColor: '#fff',
            pointBorderColor: colors.teal,
            pointBorderWidth: 2,
            borderWidth: 2.5
          }]
        },
        options: {
          ...common,
          scales: {
            x: { grid: { display: false }, ticks: { color: colors.muted, font: { size: 11 } } },
            y: { grid: { color: colors.grid }, ticks: { color: colors.muted, font: { size: 11 }, callback: tick } }
          }
        }
      }));
    }

    const margenCanvas = document.getElementById('chart-margen');
    if (margenCanvas) {
      charts.push(new window.Chart(margenCanvas, {
        type: 'bar',
        data: {
          labels: datos.contratos.map((c) => c.nombre.replace(' (ficticia)', '').replace(' (ficticio)', '')),
          datasets: [{
            data: datos.contratos.map((c) => c.margen * 100),
            backgroundColor: [colors.teal, colors.navy, colors.orange],
            borderRadius: 6,
            maxBarThickness: 42
          }]
        },
        options: {
          ...common,
          plugins: {
            ...common.plugins,
            tooltip: { callbacks: { label: (ctx) => `${formatNumber(ctx.parsed.y, 1)}%` } }
          },
          scales: {
            x: { grid: { display: false }, ticks: { color: colors.muted, font: { size: 10 } } },
            y: { grid: { color: colors.grid }, suggestedMin: 0, suggestedMax: 30, ticks: { color: colors.muted, callback: (v) => `${v}%` } }
          }
        }
      }));
    }

    const agingCanvas = document.getElementById('chart-aging');
    if (agingCanvas) {
      const values = datos.vencidas.map((row) => (currency === 'usd' ? row.importe / FX_EJEMPLO : row.importe));
      charts.push(new window.Chart(agingCanvas, {
        type: 'bar',
        data: {
          labels: datos.vencidas.map((row) => row.cliente.replace(' (ficticia)', '').replace(' (ficticio)', '')),
          datasets: [{
            data: values,
            backgroundColor: [colors.amber, colors.teal, colors.red],
            borderRadius: 6,
            maxBarThickness: 36
          }]
        },
        options: {
          indexAxis: 'y',
          ...common,
          plugins: {
            ...common.plugins,
            tooltip: { callbacks: { label: (ctx) => tick(currency === 'usd' ? ctx.parsed.x * FX_EJEMPLO : ctx.parsed.x) } }
          },
          scales: {
            x: { grid: { color: colors.grid }, ticks: { color: colors.muted, font: { size: 11 }, callback: (v) => tick(currency === 'usd' ? v * FX_EJEMPLO : v) } },
            y: { grid: { display: false }, ticks: { color: colors.muted, font: { size: 11 } } }
          }
        }
      }));
    }
  }

  const page = document.body?.dataset.page;
  const yearEl = document.getElementById('year');
  if (yearEl) yearEl.textContent = String(new Date().getFullYear());

  if (page === 'login') {
    if (isAuthed()) {
      window.location.replace('tablero.html');
      return;
    }
    const form = document.getElementById('login-form');
    const errorBox = document.getElementById('login-error');
    form?.addEventListener('submit', (event) => {
      event.preventDefault();
      if (!form.reportValidity()) return;
      const data = new FormData(form);
      const ok = login(data.get('email'), data.get('password'));
      if (ok) {
        window.location.assign('tablero.html');
        return;
      }
      if (errorBox) {
        errorBox.hidden = false;
        errorBox.textContent = 'El correo o la contraseña no coinciden. En esta demostración usá la cuenta de ejemplo que figura arriba.';
      }
    });
    return;
  }

  if (page === 'tablero') {
    if (!isAuthed()) {
      window.location.replace('login.html');
      return;
    }
    document.getElementById('btn-salir')?.addEventListener('click', () => {
      logout();
      window.location.replace('login.html');
    });
    document.getElementById('btn-pdf')?.addEventListener('click', () => {
      window.print();
    });
    renderTablero('nominal');
    document.querySelectorAll('[data-currency]').forEach((btn) => {
      btn.addEventListener('click', () => renderTablero(btn.getAttribute('data-currency')));
    });
  }
})();
