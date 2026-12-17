let FASE = '';
const ETIQUETAS = { pendiente: 'Pendiente', aprobado: 'Aprobado', rechazado: 'Rechazado' };
const VACIO = {
  pendiente: 'Aún no hay ningún partido pendiente.',
  aprobado:  'Aún no hay ningún partido aprobado.',
  rechazado: 'Aún no hay ningún partido rechazado.',
};

function tarjetaAdmin(p) {
  const a = el('article', 'admin-partido estado-' + p.estado);
  // "Nombre - [Pendiente]": la etiqueta es un span con clase badge-estado + badge-<estado>
  const cab = el('h3', '', p.nombre + ' - ');
  cab.append(el('span', 'badge-estado badge-' + p.estado, ETIQUETAS[p.estado]));
  a.append(cab, contenidoPartido(p));

  if (FASE === 'propuestas') {
    const motivo = el('textarea', 'motivo-rechazo');
    motivo.placeholder = 'Mensaje para el creador (obligatorio al rechazar)';
    motivo.maxLength = 500;
    motivo.value = p.mensaje_admin || '';
    const ok = el('button', 'btn-aprobar', 'Aprobar');
    const no = el('button', 'btn-rechazar', 'Rechazar');
    ok.type = no.type = 'button';
    ok.addEventListener('click', () => revisar(p.id, 'aprobar', ''));
    no.addEventListener('click', () => revisar(p.id, 'rechazar', motivo.value));
    a.append(motivo, ok, no);
  } else if (p.mensaje_admin) {
    a.append(el('p', 'partido-rechazo', 'Motivo del rechazo: ' + p.mensaje_admin));
  }
  return a;
}

async function revisar(id, accion, texto) {
  try {
    await api('admin_revisar', { partido_id: id, accion, mensaje: texto });
    await cargar();
  } catch (e) {
    mensaje(e.message, 'error');
  }
}

// Quién ha votado y quién no (nunca a quién)
async function cargarParticipacion() {
  const d = await api('admin_votantes');
  const pintar = (listaId, contadorId, nombres, vacio) => {
    const lista = document.getElementById(listaId);
    lista.replaceChildren(...nombres.map(n => el('li', '', n)));
    if (!nombres.length) lista.append(el('li', 'vacio', vacio));
    document.getElementById(contadorId).textContent = nombres.length;
  };
  pintar('lista-han-votado', 'contador-han-votado', d.han_votado, 'Nadie ha votado todavía.');
  pintar('lista-no-han-votado', 'contador-no-han-votado', d.no_han_votado, 'Todos han votado.');
}

async function cargar() {
  const d = await api('admin_partidos');
  FASE = d.fase;
  document.getElementById('select-fase').value = FASE;

  const grupos = { pendiente: 'pendientes', aprobado: 'aprobados', rechazado: 'rechazados' };
  Object.entries(grupos).forEach(([estado, nombre]) => {
    const del_grupo = d.partidos.filter(p => p.estado === estado);
    const lista = document.getElementById('lista-' + nombre);
    lista.replaceChildren(...del_grupo.map(tarjetaAdmin));
    if (!del_grupo.length) lista.append(el('p', 'vacio', VACIO[estado]));
    const contador = document.getElementById('contador-' + nombre);
    if (contador) contador.textContent = del_grupo.length;
  });
  mensaje(FASE === 'propuestas' && d.pendientes > 0 ? d.pendientes + ' partido(s) pendientes de revisar.' : '', 'info');

  await cargarParticipacion();
}

document.addEventListener('DOMContentLoaded', async () => {
  if (!await iniciar({ admin: true })) return;

  document.getElementById('btn-cambiar-fase').addEventListener('click', async () => {
    const nueva = document.getElementById('select-fase').value;
    if (!confirm('¿Cambiar la fase a "' + nueva + '"?')) return;
    try {
      await api('admin_fase', { fase: nueva });
      await cargar();
      mensaje('Fase cambiada a ' + nueva + '.', 'ok');
    } catch (e) {
      await cargar().catch(() => {});
      mensaje(e.message, 'error');
    }
  });

  try { await cargar(); } catch (e) { mensaje(e.message, 'error'); }
});