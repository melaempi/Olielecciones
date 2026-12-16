let FASE = '';

function tarjetaAdmin(p) {
  const a = el('article', 'admin-partido estado-' + p.estado);
  const cab = el('h3', '', p.nombre);
  cab.append(' ', el('span', 'badge-estado', p.estado));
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

async function cargar() {
  const d = await api('admin_partidos');
  FASE = d.fase;
  document.getElementById('select-fase').value = FASE;
  const grupos = { pendiente: 'pendientes', aprobado: 'aprobados', rechazado: 'rechazados' };
  Object.entries(grupos).forEach(([estado, nombre]) => {
    const del_grupo = d.partidos.filter(p => p.estado === estado);
    const lista = document.getElementById('lista-' + nombre);
    lista.replaceChildren(...del_grupo.map(tarjetaAdmin));
    if (!del_grupo.length) lista.append(el('p', 'vacio', 'Ninguno.'));
    const contador = document.getElementById('contador-' + nombre);
    if (contador) contador.textContent = del_grupo.length;
  });
  mensaje(FASE === 'propuestas' && d.pendientes > 0 ? d.pendientes + ' partido(s) pendientes de revisar.' : '', 'info');

  try {
    const r = await api('resultados');
    dibujarGrafica('grafica-barras', 'bar', r.partidos);
  } catch (e) { /* sin resultados todavía */ }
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
