/** Toasts: abajo a la derecha, con borde del color semántico. */
const iconos = { ok: 'check-circulo', error: 'alerta', warn: 'alerta', info: 'info' };
const sprite = document.querySelector('link[data-sprite]')?.href ?? '/assets/icons/sprite.svg';

const caja = () => {
  let c = document.querySelector('.toasts');
  if (!c) {
    c = document.createElement('div');
    c.className = 'toasts';
    c.setAttribute('role', 'status');
    c.setAttribute('aria-live', 'polite');
    document.body.append(c);
  }
  return c;
};

const quitar = (t) => {
  if (!t.isConnected || t.dataset.saliendo !== undefined) { return; }
  t.dataset.saliendo = '';
  t.addEventListener('animationend', () => t.remove(), { once: true });
  setTimeout(() => t.remove(), 400);
};

/**
 * @param {object} [opciones] accion: { texto, alHacer } agrega un botón (por ejemplo "Deshacer");
 *   duracion: milisegundos antes de cerrarse.
 */
export function avisar(texto, tipo = 'ok', opciones = {}) {
  const t = document.createElement('div');
  t.className = `toast toast--${tipo}`;
  if (tipo === 'error') { t.setAttribute('role', 'alert'); }
  t.innerHTML = `<svg class="icono" aria-hidden="true"><use href="${sprite}#${iconos[tipo] ?? 'info'}"></use></svg><span class="toast__text"></span><button class="toast__close" type="button" aria-label="Cerrar"><svg class="icono icono--16" aria-hidden="true"><use href="${sprite}#x"></use></svg></button>`;
  t.querySelector('.toast__text').textContent = texto;
  t.querySelector('.toast__close').addEventListener('click', () => quitar(t));
  if (opciones.accion) {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'toast__accion';
    b.textContent = opciones.accion.texto;
    b.addEventListener('click', () => { opciones.accion.alHacer(); quitar(t); });
    t.querySelector('.toast__close').before(b);
  }
  caja().append(t);
  setTimeout(() => quitar(t), opciones.duracion ?? (tipo === 'error' ? 8000 : 4500));
  return t;
}
