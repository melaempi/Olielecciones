document.addEventListener('DOMContentLoaded', async () => {
  if (!await iniciar()) return;
  try {
    const r = await api('resultados');
    const datos = [...r.partidos, { nombre: 'Voto en blanco', votos: r.en_blanco, blanco: true }];
    dibujarGrafica('grafica-barras', 'bar', datos);
    dibujarGrafica('grafica-circular', 'doughnut', datos);
    mensaje(r.total_votos + ' votos (' + r.en_blanco + ' en blanco) de ' + r.censo + ' personas censadas.', 'info');
  } catch (e) {
    mensaje(e.message, 'error');
  }
});