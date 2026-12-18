/**
 * Pestañas. Sin JS, la barra es una lista de enlaces a cada sección y todo se ve
 * seguido. Con JS se muestra una sección a la vez; el hash recuerda cuál.
 */
export function iniciar(raiz) {
  const enlaces = [...raiz.querySelectorAll('[data-tab]')];
  const paneles = enlaces.map((a) => document.getElementById(a.dataset.tab));
  raiz.setAttribute('role', 'tablist');
  document.body.classList.add('tabs-js');

  const elegir = (i, foco = false) => {
    enlaces.forEach((a, j) => {
      const activo = i === j;
      a.setAttribute('aria-selected', String(activo));
      a.tabIndex = activo ? 0 : -1;
      paneles[j].hidden = !activo;
    });
    if (foco) { enlaces[i].focus(); }
  };

  enlaces.forEach((a, i) => {
    a.setAttribute('role', 'tab');
    a.setAttribute('aria-controls', a.dataset.tab);
    paneles[i].setAttribute('role', 'tabpanel');
    paneles[i].setAttribute('aria-labelledby', a.id);
    a.addEventListener('click', (e) => {
      e.preventDefault();
      elegir(i);
      history.replaceState(null, '', `#${a.dataset.tab}`);
    });
    a.addEventListener('keydown', (e) => {
      const n = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
      if (n) { e.preventDefault(); elegir((i + n + enlaces.length) % enlaces.length, true); }
    });
  });

  const inicial = enlaces.findIndex((a) => `#${a.dataset.tab}` === location.hash);
  elegir(inicial >= 0 ? inicial : 0);
}
