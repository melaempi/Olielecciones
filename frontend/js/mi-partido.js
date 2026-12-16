let CATEGORIAS = [];

function añadirPropuesta(texto = '') {
  const lista = document.getElementById('lista-propuestas');
  if (lista.children.length >= 5) return;
  const fila = el('div', 'propuesta-fila');
  const input = el('input');
  input.type = 'text';
  input.maxLength = 200;
  input.placeholder = 'Escribe una propuesta';
  input.value = texto;
  const quitar = el('button', 'btn-quitar', '✕');
  quitar.type = 'button';
  quitar.addEventListener('click', () => { fila.remove(); actualizarBotonAdd(); });
  fila.append(input, quitar);
  lista.append(fila);
  actualizarBotonAdd();
}

function actualizarBotonAdd() {
  document.getElementById('btn-add-propuesta').disabled =
    document.getElementById('lista-propuestas').children.length >= 5;
}

function pintar(mio) {
  const p = mio.partido;
  document.getElementById('nombre').value = p ? p.nombre : '';
  document.getElementById('lema').value = p ? p.lema : '';
  document.getElementById('descripcion').value = p ? (p.descripcion || '') : '';

  // Desplegables de atributos
  const cont = document.getElementById('contenedor-atributos');
  cont.replaceChildren();
  CATEGORIAS.forEach(c => {
    const bloque = el('div', 'atributo');
    bloque.append(el('label', '', c.nombre));
    const sel = el('select');
    sel.dataset.categoria = c.id;
    sel.append(new Option('— Ninguno —', ''));
    c.opciones.forEach(o => sel.append(new Option(o.nombre, o.id)));
    const actual = p && p.atributos.find(a => a.categoria_id == c.id);
    if (actual) sel.value = actual.opcion_id;
    bloque.append(sel);
    cont.append(bloque);
  });

  // Propuestas
  document.getElementById('lista-propuestas').replaceChildren();
  if (p && p.propuestas.length) p.propuestas.forEach(t => añadirPropuesta(t));
  else if (mio.editable) añadirPropuesta();

  // Aviso de estado
  const aviso = document.getElementById('aviso-estado');
  if (!p) {
    aviso.textContent = 'Aún no has presentado ningún partido.';
    aviso.className = 'aviso sin-partido';
  } else if (p.estado === 'pendiente') {
    aviso.textContent = '⏳ Tu partido está pendiente de revisión por los admins.';
    aviso.className = 'aviso pendiente';
  } else if (p.estado === 'aprobado') {
    aviso.textContent = '✅ Tu partido está aprobado.';
    aviso.className = 'aviso aprobado';
  } else {
    aviso.textContent = '❌ Tu partido ha sido rechazado. Motivo: ' + (p.mensaje_admin || '(sin mensaje)') + ' — corrígelo y vuelve a guardar.';
    aviso.className = 'aviso rechazado';
  }
  if (!mio.editable) aviso.textContent += ' La fase de propuestas ha terminado: ya no se puede editar.';

  // Modo solo lectura
  if (!mio.editable) {
    document.getElementById('form-partido')
      .querySelectorAll('input, textarea, select, button')
      .forEach(x => { x.disabled = true; });
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  const yo = await iniciar();
  if (!yo) return;

  document.getElementById('btn-add-propuesta').addEventListener('click', () => añadirPropuesta());

  document.getElementById('form-partido').addEventListener('submit', async ev => {
    ev.preventDefault();
    mensaje('');
    const datos = {
      nombre: document.getElementById('nombre').value,
      lema: document.getElementById('lema').value,
      descripcion: document.getElementById('descripcion').value,
      atributos: [...document.querySelectorAll('#contenedor-atributos select')]
        .filter(s => s.value)
        .map(s => ({ categoria_id: +s.dataset.categoria, opcion_id: +s.value })),
      propuestas: [...document.querySelectorAll('#lista-propuestas input')].map(i => i.value),
    };
    try {
      await api('mi_partido', datos);
      pintar(await api('mi_partido'));
      mensaje('Partido guardado. Queda pendiente de revisión.', 'ok');
    } catch (e) {
      mensaje(e.message, 'error');
    }
  });

  try {
    const [attr, mio] = await Promise.all([api('atributos'), api('mi_partido')]);
    CATEGORIAS = attr.categorias;
    pintar(mio);
  } catch (e) {
    mensaje(e.message, 'error');
  }
});
