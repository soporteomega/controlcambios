/**
 * Abrir y cerrar el menú lateral (queda solo con iconos) y el panel derecho de
 * la pantalla (aside[data-panel]). La elección se guarda en el navegador y la
 * aplica head.php antes de pintar. Sin JS, los paneles quedan abiertos.
 */
const raiz = document.documentElement;
const cerrado = { lateral: 'mini', panel: 'cerrado' };
const titulos = {
  lateral: ['Cerrar el menú lateral', 'Abrir el menú lateral'],
  panel: ['Cerrar el panel derecho', 'Abrir el panel derecho'],
};

const pintar = (boton) => {
  const k = boton.dataset.alternar;
  const abierto = raiz.dataset[k] !== cerrado[k];
  boton.setAttribute('aria-expanded', String(abierto));
  boton.title = titulos[k][abierto ? 0 : 1];
};

export function iniciar() {
  const botones = [...document.querySelectorAll('[data-alternar]')];
  botones.forEach((boton) => {
    const k = boton.dataset.alternar;
    if (k === 'panel' && !document.querySelector('aside[data-panel]')) { return; }
    boton.hidden = false;
    pintar(boton);
    boton.addEventListener('click', () => {
      const cerrar = raiz.dataset[k] !== cerrado[k];
      const cambiar = () => {
        if (cerrar) { raiz.dataset[k] = cerrado[k]; } else { delete raiz.dataset[k]; }
        pintar(boton);
      };
      if (document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.startViewTransition(cambiar);
      } else {
        cambiar();
      }
      try { if (cerrar) { localStorage.setItem(`cc-${k}`, cerrado[k]); } else { localStorage.removeItem(`cc-${k}`); } } catch (e) { /* sin almacenamiento: dura hasta recargar */ }
    });
  });
}
