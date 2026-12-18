// Panel de avisos de la campana. Sin este script el panel igual abre, con su
// enlace a la lista completa.
const boton = document.querySelector('[data-campana]');
const panel = document.getElementById('campana-panel');
const lista = panel.querySelector('[data-campana-lista]');
const leer = panel.querySelector('[data-campana-leer]');
const base = boton.dataset.campana;
let csrf = '';

const pedir = async (ruta, opciones = {}) => {
  const r = await fetch(`${base}/${ruta}`, { ...opciones, headers: { 'X-Requested-With': 'fetch' } });
  if (r.status === 401) { location.reload(); }
  if (!r.ok) { throw new Error(r.status); }
  return r.json();
};

const contar = (n) => {
  const numero = boton.querySelector('[data-campana-numero]');
  numero.hidden = !n;
  numero.textContent = n > 99 ? '99+' : n;
  const total = panel.querySelector('[data-campana-total]');
  if (total) { total.hidden = !n; total.textContent = n > 99 ? '99+' : n; }
  boton.setAttribute('aria-label', n ? `Avisos, ${n} sin leer` : 'Avisos');
  leer.hidden = !n;
};

const mensaje = (titulo, texto) => {
  const caja = document.createElement('div');
  const fuerte = document.createElement('strong');
  caja.className = 'campana-vacio';
  fuerte.textContent = titulo;
  caja.append(fuerte, texto);
  lista.replaceChildren(caja);
};

const ubicar = () => {
  const r = boton.getBoundingClientRect();
  panel.style.setProperty('--campana-y', `${Math.round(r.bottom + 10)}px`);
  // En una pantalla angosta manda el ancho completo, que define la hoja de estilos.
  panel.style.setProperty('--campana-x', `${Math.max(12, Math.min(Math.round(document.documentElement.clientWidth - r.right), document.documentElement.clientWidth - 412))}px`);
};

const cargar = async () => {
  if (!lista.childElementCount) { lista.innerHTML = '<div class="campana-carga"></div>'.repeat(3); }
  try {
    const datos = await pedir('campana');
    csrf = datos.csrf;
    contar(datos.sinLeer);
    if (datos.html) { lista.innerHTML = datos.html; } else { mensaje('Todavía no tiene avisos', 'Aquí verá lo que pase con sus solicitudes.'); }
  } catch {
    mensaje('No se pudieron cargar los avisos', 'Revise su conexión e intente de nuevo.');
  }
};

panel.addEventListener('beforetoggle', (e) => {
  boton.setAttribute('aria-expanded', String(e.newState === 'open'));
  if (e.newState === 'open') { ubicar(); cargar(); }
});
window.addEventListener('resize', () => { if (panel.matches(':popover-open')) { ubicar(); } });

leer.addEventListener('click', async () => {
  leer.disabled = true;
  try {
    const cuerpo = new FormData();
    cuerpo.set('csrf', csrf);
    await pedir('leidos', { method: 'POST', body: cuerpo });
    lista.querySelectorAll('.campana-aviso--nuevo').forEach((a) => { a.classList.remove('campana-aviso--nuevo'); a.querySelector('.solo-lector')?.remove(); });
    contar(0);
    panel.querySelector('.campana-panel__todos').focus();
  } catch {
    mensaje('No se pudieron marcar', 'Recargue la página e intente de nuevo.');
  }
  leer.disabled = false;
});
