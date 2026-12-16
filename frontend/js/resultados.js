document.addEventListener('DOMContentLoaded', async () => {
  if (!await iniciar()) return;
  try {
    const r = await api('resultados');
    dibujarGrafica('grafica-barras', 'bar', r.partidos);
    dibujarGrafica('grafica-circular', 'doughnut', r.partidos);
    mensaje(r.total_votos + ' votos de ' + r.censo + ' personas censadas.', 'info');
  } catch (e) {
    mensaje(e.message, 'error');
  }
});
