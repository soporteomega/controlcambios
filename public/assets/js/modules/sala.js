import { zona } from './api.js';

/** La sala se actualiza sola: refresca las decisiones y recarga si cambia el punto. */
export function iniciar() {
  const sala = document.querySelector('[data-sala]');
  const cargos = document.querySelector('[data-cargos]');
  let ultimo = '';
  let escribiendo = false;
  sala.addEventListener('input', () => { escribiendo = true; });

  document.querySelectorAll('[data-decision]').forEach((form) => {
    const obs = form.querySelector('[data-obs]');
    const ver = () => { obs.hidden = form.elements.decision.value !== 'observar'; };
    form.addEventListener('change', ver);
    ver();
  });

  const consultar = async () => {
    try {
      const r = await fetch(`${zona}/sesiones/estado?id=${sala.dataset.sala}`, { headers: { 'X-Requested-With': 'fetch' } });
      if (r.status === 401 || r.status === 404) { location.reload(); return; }
      const datos = await r.json();
      if (datos.huella !== sala.dataset.huella) {
        // Si alguien esta escribiendo, se le avisa en vez de borrarle el texto.
        if (!escribiendo) { location.reload(); return; }
        if (!document.querySelector('[data-cambio]')) {
          sala.insertAdjacentHTML('afterbegin', '<div class="aviso aviso--warn" role="status" data-cambio><div>La sesión avanzó. <a href="">Actualizar la pantalla</a></div></div>');
        }
      }
      if (cargos && datos.cargos && datos.cargos !== ultimo) {
        cargos.innerHTML = datos.cargos;
        ultimo = datos.cargos;
      }
    } catch { /* sin conexion: se reintenta en la siguiente vuelta */ }
    setTimeout(consultar, document.hidden ? 15000 : 4000);
  };
  setTimeout(consultar, 4000);
}
