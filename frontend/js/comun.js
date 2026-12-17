// Funciones compartidas por todas las páginas. Cargar SIEMPRE antes que el JS de la página.
const API = 'api/';
const CHARTS = {};
const COLORES = ['#e07a2f', '#2f7fe0', '#3fb27f', '#d6455d', '#8e5bd6', '#e0b72f', '#2fb8c9', '#7a8795'];
const FASES = {
  propuestas: 'Fase de propuestas: se están presentando y revisando los partidos.',
  votacion:   'La votación está abierta.',
  cerrada:    'La votación ha terminado. Pronto se revelarán los resultados.',
  resultados: 'Resultados disponibles.',
};

// GET si no pasas datos, POST (JSON) si los pasas
async function api(nombre, datos) {
  const opciones = datos === undefined ? {} : {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(datos),
  };
  const r = await fetch(API + nombre + '.php', opciones);
  let json = {};
  try { json = await r.json(); } catch (e) {}
  if (!r.ok) {
    const err = new Error(json.error || 'Error del servidor');
    err.estado = r.status;
    throw err;
  }
  return json;
}

// Crea un elemento. Usa textContent, así el texto de los usuarios nunca se interpreta como HTML.
function el(etiqueta, clase, texto) {
  const e = document.createElement(etiqueta);
  if (clase) e.className = clase;
  if (texto !== undefined) e.textContent = texto;
  return e;
}

// Muestra un texto en #mensaje. tipo: 'info' | 'ok' | 'error' (clases CSS: mensaje info/ok/error)
function mensaje(texto, tipo = 'info') {
  const m = document.getElementById('mensaje');
  if (!m) return;
  m.textContent = texto || '';
  m.className = 'mensaje ' + tipo;
  m.hidden = !texto;
}

// Comprueba sesión, conecta #btn-salir y enseña los elementos .solo-admin a los admins.
async function iniciar({ admin = false } = {}) {
  try {
    const yo = await api('yo');
    if (admin && yo.rol !== 'admin') { location.href = 'index.html'; return null; }
    const saludo = document.getElementById('saludo');
    if (saludo) saludo.textContent = 'Hola, ' + yo.nombre;
    document.querySelectorAll('.solo-admin').forEach(e => { e.hidden = yo.rol !== 'admin'; });
    const salir = document.getElementById('btn-salir');
    if (salir) salir.addEventListener('click', async () => {
      try { await api('logout', {}); } catch (e) {}
      location.href = 'index.html';
    });
    return yo;
  } catch (e) {
    if (e.estado === 401) location.href = 'index.html';
    else mensaje(e.message, 'error');
    return null;
  }
}

// Cuerpo común de un partido (lema, representante, atributos, descripción, propuestas)
function contenidoPartido(p) {
  const f = document.createDocumentFragment();
  if (p.lema) f.append(el('p', 'partido-lema', p.lema));
  f.append(el('p', 'partido-representante', 'Representante: ' + p.representante));
  const ul = el('ul', 'partido-atributos');
  p.atributos.forEach(a => {
    const li = el('li');
    li.append(el('strong', '', a.categoria + ': '), a.opcion);
    ul.append(li);
  });
  f.append(ul);
  if (p.descripcion) f.append(el('p', 'partido-descripcion', p.descripcion));
  if (p.propuestas.length) {
    f.append(el('h3', 'partido-titulo-propuestas', 'Propuestas'));
    const ol = el('ol', 'partido-propuestas');
    p.propuestas.forEach(t => ol.append(el('li', '', t)));
    f.append(ol);
  }
  return f;
}

// tipo: 'bar' | 'doughnut'. datos: [{nombre, votos}]
function dibujarGrafica(canvasId, tipo, datos) {
  const canvas = document.getElementById(canvasId);
  if (!canvas || typeof Chart === 'undefined') return;
  if (CHARTS[canvasId]) CHARTS[canvasId].destroy();
  CHARTS[canvasId] = new Chart(canvas, {
    type: tipo,
    data: {
      labels: datos.map(d => d.nombre),
      datasets: [{ label: 'Votos', data: datos.map(d => d.votos), backgroundColor: datos.map((d, i) => d.blanco ? '#b0b7c0' : COLORES[i % COLORES.length]) }],
    },
    options: {
      plugins: { legend: { display: tipo !== 'bar' } },
      scales: tipo === 'bar' ? { y: { beginAtZero: true, ticks: { precision: 0 } } } : {},
    },
  });
}