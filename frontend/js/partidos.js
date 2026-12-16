async function cargar() {
  const d = await api('partidos');
  const aviso = document.getElementById('aviso-fase');
  aviso.textContent = d.ha_votado && d.fase === 'votacion' ? 'Ya has votado. ¡Gracias!' : (FASES[d.fase] || '');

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

async function votar(p) {
  if (!confirm('¿Votar a "' + p.nombre + '"? No podrás cambiarlo.')) return;
  try {
    await api('votar', { partido_id: p.id });
    mensaje('¡Voto registrado!', 'ok');
    await cargar();
  } catch (e) {
    mensaje(e.message, 'error');
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  if (!await iniciar()) return;
  try { await cargar(); } catch (e) { mensaje(e.message, 'error'); }
});
