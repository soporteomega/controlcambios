/**
 * Abrir y cerrar el menú lateral (queda solo con iconos) y el panel derecho de
 * la pantalla (aside[data-panel]). La elección se guarda en el navegador y la
 * aplica head.php antes de pintar. Sin JS, los paneles quedan abiertos.
 * En tableta el menú arranca con solo iconos: ahí lo que se guarda es "abierto".
 */
const raiz = document.documentElement;
const cerrado = { lateral: 'mini', panel: 'cerrado' };
const tableta = matchMedia('(min-width: 768px) and (max-width: 1099px)');
const cerradoDeEntrada = (k) => k === 'lateral' && tableta.matches;
const estaAbierto = (k) => (cerradoDeEntrada(k) ? raiz.dataset[k] === 'abierto' : raiz.dataset[k] !== cerrado[k]);
const titulos = {
  lateral: ['Cerrar el menú lateral', 'Abrir el menú lateral'],
  panel: ['Cerrar el panel derecho', 'Abrir el panel derecho'],
};

const pintar = (boton) => {
  const k = boton.dataset.alternar;
  const abierto = estaAbierto(k);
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
    tableta.addEventListener('change', () => pintar(boton));
    boton.addEventListener('click', () => {
      const abrir = !estaAbierto(k);
      // Solo se guarda lo que se aparta del estado de entrada de ese ancho.
      const valor = abrir === !cerradoDeEntrada(k) ? '' : (abrir ? 'abierto' : cerrado[k]);
      const cambiar = () => {
        if (valor) { raiz.dataset[k] = valor; } else { delete raiz.dataset[k]; }
        pintar(boton);
      };
      if (document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.startViewTransition(cambiar);
      } else {
        cambiar();
      }
      try { if (valor) { localStorage.setItem(`cc-${k}`, valor); } else { localStorage.removeItem(`cc-${k}`); } } catch (e) { /* sin almacenamiento: dura hasta recargar */ }
    });
  });
}
