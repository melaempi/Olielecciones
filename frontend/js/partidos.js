async function cargar() {
  const d = await api('partidos');
  const aviso = document.getElementById('aviso-fase');
  aviso.textContent = d.ha_votado && d.fase === 'votacion' ? 'Ya has votado. ¡Gracias!' : (FASES[d.fase] || '');

  // El botón de voto en blanco solo se ve mientras se puede votar
  const blanco = document.getElementById('btn-voto-blanco');
  if (blanco) blanco.hidden = !(d.fase === 'votacion' && !d.ha_votado);

  const lista = document.getElementById('lista-partidos');
  lista.replaceChildren();
  if (!d.partidos.length) { mensaje('Todavía no hay partidos aprobados.', 'info'); return; }

  d.partidos.forEach(p => {
    const card = el('article', 'partido-card');
    card.append(el('h2', 'partido-nombre', p.nombre), contenidoPartido(p));
    if (d.fase === 'votacion' && !d.ha_votado) {
      const b = el('button', 'btn-votar', 'Votar a ' + p.nombre);
      b.type = 'button';
      b.addEventListener('click', () => votar(p));
      card.append(b);
    }
    lista.append(card);
  });
}

// p = partido, o null para voto en blanco
async function votar(p) {
  const pregunta = p ? '¿Votar a "' + p.nombre + '"?' : '¿Votar en blanco?';
  if (!confirm(pregunta + ' No podrás cambiarlo.')) return;
  try {
    await api('votar', p ? { partido_id: p.id } : { en_blanco: true });
    mensaje('¡Voto registrado!', 'ok');
    await cargar();
  } catch (e) {
    mensaje(e.message, 'error');
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  if (!await iniciar()) return;
  const blanco = document.getElementById('btn-voto-blanco');
  if (blanco) blanco.addEventListener('click', () => votar(null));
  try { await cargar(); } catch (e) { mensaje(e.message, 'error'); }
});