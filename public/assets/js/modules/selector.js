/**
 * Listas con búsqueda (Select2) para <select data-selector>. jQuery y Select2 se
 * cargan solo en las pantallas que las usan. Sin JS queda la lista nativa.
 */
const guion = (src) => new Promise((ok, mal) => {
  const s = document.createElement('script');
  s.src = src;
  s.onload = ok;
  s.onerror = () => mal(new Error(`No se pudo cargar ${src}`));
  document.head.append(s);
});

const hoja = (href) => new Promise((ok, mal) => {
  const l = document.createElement('link');
  l.rel = 'stylesheet';
  l.href = href;
  l.onload = ok;
  l.onerror = () => mal(new Error(`No se pudo cargar ${href}`));
  document.head.append(l);
});

const libreria = async () => {
  if (!window.jQuery) { await guion('/components/jquery/jquery-4.0.0.min.js'); }
  await guion('/components/select2/js/select2.min.js');
  await guion('/components/select2/js/i18n/es.js');
};

export async function iniciar(listas) {
  await Promise.all([hoja('/assets/css/components/selector.css'), libreria()]);
  listas.forEach((lista) => {
    const $lista = window.jQuery(lista);
    $lista.select2({ language: 'es', width: '100%', placeholder: lista.dataset.selector });
    const caja = $lista.data('select2');
    // El mensaje de error del campo también se anuncia en la caja que recibe el foco
    const ayuda = lista.getAttribute('aria-describedby');
    const foco = caja.$selection[0];
    if (ayuda) { foco.setAttribute('aria-describedby', [foco.getAttribute('aria-describedby'), ayuda].filter(Boolean).join(' ')); }
    if (lista.getAttribute('aria-invalid') === 'true') { foco.setAttribute('aria-invalid', 'true'); }
    $lista.on('select2:open', () => {
      const buscar = caja.$dropdown[0].querySelector('.select2-search__field');
      buscar.placeholder = 'Escriba para buscar';
      buscar.focus();
    });
  });
}
