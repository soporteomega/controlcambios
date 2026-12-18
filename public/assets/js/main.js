// Comportamiento común de la app. Todo se engancha por data-*: sin JS, los
// enlaces y formularios siguen funcionando.
import { iniciar as paneles } from './modules/paneles.js';

const cuerpo = document.body;

// Menú lateral en móvil (drawer)
const menu = (abrir) => {
  cuerpo.classList.toggle('menu-abierto', abrir);
  document.querySelector('[data-menu]')?.setAttribute('aria-expanded', String(abrir));
  if (abrir) { document.querySelector('#lateral .nav__item')?.focus(); }
};

document.addEventListener('click', (e) => {
  if (e.target.closest('[data-menu]')) {
    menu(!cuerpo.classList.contains('menu-abierto'));
  } else if (cuerpo.classList.contains('menu-abierto') && !e.target.closest('#lateral')) {
    menu(false);
  }
  const abre = e.target.closest('[data-dialogo]');
  if (abre) { document.getElementById(abre.dataset.dialogo)?.showModal(); }
  if (e.target.closest('[data-cerrar]')) { e.target.closest('dialog')?.close(); }
});

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && cuerpo.classList.contains('menu-abierto')) {
    menu(false);
    document.querySelector('[data-menu]')?.focus();
  }
  // "/" lleva al buscador, salvo que se esté escribiendo
  if (e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey && !e.target.closest('input, textarea, select, [contenteditable="true"]')) {
    const buscar = document.querySelector('[data-atajo="/"]');
    if (buscar) { e.preventDefault(); buscar.focus(); }
  }
});

// Un campo inválido dentro de una sección cerrada: se abre, para que el navegador pueda señalarlo
document.addEventListener('invalid', (e) => { const d = e.target.closest('details:not([open])'); if (d) { d.open = true; } }, true);

// Un formulario no se envía dos veces: el botón queda "cargando"
document.addEventListener('submit', (e) => {
  if (e.defaultPrevented) { return; }
  const boton = e.submitter;
  if (boton) { setTimeout(() => { boton.setAttribute('aria-busy', 'true'); boton.disabled = true; }); }
});
window.addEventListener('pageshow', () => document.querySelectorAll('[aria-busy="true"]').forEach((b) => { b.removeAttribute('aria-busy'); b.disabled = false; }));

document.addEventListener('click', (e) => {
  const boton = e.target.closest('[data-ver-clave]');
  if (!boton) { return; }
  const campo = document.getElementById(boton.dataset.verClave);
  const ver = campo.type === 'password';
  campo.type = ver ? 'text' : 'password';
  boton.setAttribute('aria-pressed', String(ver));
});

paneles();

// Paneles que en pantallas angostas arrancan cerrados (p. ej. "Qué pidió OPAIN")
if (matchMedia('(max-width: 1099px)').matches) {
  document.querySelectorAll('details[data-colapsa-movil]').forEach((d) => { d.open = false; });
}

// Módulos por pantalla: se cargan solo donde hacen falta
if (document.querySelector('[data-wizard]')) {
  import('./modules/wizard.js').then((m) => m.iniciar()).catch(() => import('./modules/toast.js').then((t) => t.avisar('No se pudo activar el guardado automático. Use "Guardar y continuar".', 'error')));
}
if (document.querySelector('[data-sala]')) { import('./modules/sala.js').then((m) => m.iniciar()); }
document.querySelectorAll('[data-tabs]').forEach((t) => import('./modules/tabs.js').then((m) => m.iniciar(t)));
const selectores = document.querySelectorAll('select[data-selector]');
if (selectores.length) { import('./modules/selector.js').then((m) => m.iniciar(selectores)).catch(() => {}); } // si falla, queda la lista nativa

// El aviso que deja el servidor tras una acción también sale como toast
const flash = document.querySelector('[data-flash]');
if (flash) {
  import('./modules/toast.js').then((m) => { m.avisar(flash.dataset.flash, flash.dataset.tipo || 'ok'); flash.remove(); });
}
