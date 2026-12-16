function irA(yo) {
  if (yo.rol === 'admin') location.href = 'admin.html';
  else location.href = yo.fase === 'propuestas' ? 'mi-partido.html' : 'partidos.html';
}

document.addEventListener('DOMContentLoaded', async () => {
  try { irA(await api('yo')); return; } catch (e) { /* no hay sesión: mostramos el formulario */ }

  document.getElementById('form-login').addEventListener('submit', async ev => {
    ev.preventDefault();
    mensaje('');
    try {
      irA(await api('login', { codigo: document.getElementById('input-codigo').value }));
    } catch (e) {
      mensaje(e.message, 'error');
    }
  });
});
