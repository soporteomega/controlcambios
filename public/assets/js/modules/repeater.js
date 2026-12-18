/* Componente "repeater" (Core_Model_Formato_Repetidor): agregar, eliminar con deshacer,
   reordenar (arrastrando o con Alt + flechas), pestañas de los planes y ayudas de cada fila.
   Los campos conservan sus nombres c[tabla][n][columna]; al mover filas se renumeran. */
import { avisar } from './toast.js';

const OTRO = '__otro';
const escapar = (t) => t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
const quieto = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
const visible = (x) => !x.hidden && !x.closest('[hidden]') && x.offsetParent !== null;
const femenino = (n) => n.toLowerCase().endsWith('a');

export function iniciarRepeater(form, { cambio, refrescar }) {
  const reps = [...form.querySelectorAll('[data-rep]')];
  if (!reps.length) { return () => {}; }

  /* ---------- Renumerar: nombres, ids, errores y etiquetas siguen el orden ---------- */
  const reindexar = (caja) => {
    const k = escapar(caja.dataset.filas);
    const nombre = new RegExp(`^(c\\[${k}\\]\\[)(\\d+|__i__)(\\])`);
    const id = new RegExp(`(^|\\s)(f_${k}_)(\\d+|__i__)(_)`, 'g');
    const ruta = new RegExp(`^(${k}\\.)(\\d+|__i__)(\\.)`);
    const fila = caja.closest('[data-rep]').dataset.nombreFila || 'fila';
    [...caja.children].forEach((f, i) => {
      f.querySelectorAll('[name]').forEach((x) => { x.name = x.name.replace(nombre, `$1${i}$3`); });
      f.querySelectorAll('[id], [for], [aria-describedby]').forEach((x) => {
        ['id', 'for', 'aria-describedby'].forEach((a) => { if (x.hasAttribute(a)) { x.setAttribute(a, x.getAttribute(a).replace(id, `$1$2${i}$4`)); } });
      });
      f.querySelectorAll('[data-error]').forEach((x) => { x.dataset.error = x.dataset.error.replace(ruta, `$1${i}$3`); });
      f.querySelectorAll('[data-numero]').forEach((x) => { x.textContent = i + 1; });
      f.querySelectorAll('[data-titulo]').forEach((x) => { x.textContent = `${x.dataset.titulo} ${i + 1}`; });
      f.querySelector('[data-arrastrar]')?.setAttribute('aria-label', `Mover ${fila} ${i + 1}. También con Alt y las flechas`);
      f.querySelector('[data-quitar]')?.setAttribute('aria-label', `Eliminar ${fila} ${i + 1}`);
    });
  };

  /* ---------- Responsable: lista (OPAIN, la empresa, contactos) u "Otro…" con texto libre ---------- */
  const sincronizar = (celda) => {
    const lista = celda.querySelector('[data-elegir-responsable]');
    const texto = celda.querySelector('[data-responsable]');
    if (!lista || !texto) { return; }
    lista.hidden = false;
    const opciones = [...lista.options].map((o) => o.value).filter((v) => v && v !== OTRO);
    if (lista.value === OTRO && !opciones.includes(texto.value)) { texto.hidden = false; return; }
    if (!texto.value) { lista.value = ''; texto.hidden = true; } else if (opciones.includes(texto.value)) { lista.value = texto.value; texto.hidden = true; } else { lista.value = OTRO; texto.hidden = false; }
  };

  const autoajustar = CSS.supports('field-sizing', 'content') ? () => {} : (t) => { t.style.height = 'auto'; t.style.height = `${t.scrollHeight + 2}px`; };

  const preparar = (raiz) => {
    raiz.querySelectorAll('[data-pin]').forEach((p) => {
      p.hidden = false;
      p.setAttribute('aria-pressed', String(p.closest('[data-fila]').querySelector('[data-fijo]').checked));
    });
    raiz.querySelectorAll('.tarea__responsable').forEach(sincronizar);
    raiz.querySelectorAll('textarea').forEach(autoajustar);
  };

  reps.forEach((r) => { r.dataset.js = ''; });
  preparar(form);

  const animar = (fila) => {
    if (quieto()) { return; }
    const alto = fila.offsetHeight;
    fila.animate([{ height: '0px', opacity: 0, overflow: 'hidden' }, { height: `${alto}px`, opacity: 1, overflow: 'hidden' }], { duration: 200, easing: 'cubic-bezier(.2,.8,.2,1)' });
  };
  const primerControl = (fila) => [...fila.querySelectorAll('textarea, input, select')].find((x) => x.type !== 'checkbox' && visible(x));

  const agregar = (rep) => {
    const caja = rep.querySelector('[data-filas]');
    caja.insertAdjacentHTML('beforeend', rep.querySelector(':scope > template').innerHTML.replaceAll('__i__', caja.children.length));
    const fila = caja.lastElementChild;
    reindexar(caja);
    preparar(fila);
    refrescar();
    animar(fila);
    primerControl(fila)?.focus();
    cambio();
  };

  const quitar = (fila) => {
    const caja = fila.parentElement;
    const rep = caja.closest('[data-rep]');
    const antes = fila.nextElementSibling;
    const n = [...caja.children].indexOf(fila) + 1;
    const nombre = rep.dataset.nombreFila || 'fila';
    fila.remove();
    reindexar(caja);
    refrescar();
    cambio();
    (caja.children[n - 1] ?? caja.lastElementChild)?.querySelector('[data-quitar]')?.focus() ?? [...rep.querySelectorAll('[data-agregar]')].find(visible)?.focus();
    avisar(`${nombre[0].toUpperCase()}${nombre.slice(1)} ${n} ${femenino(nombre) ? 'eliminada' : 'eliminado'}`, 'info', {
      duracion: 6000,
      accion: {
        texto: 'Deshacer',
        alHacer: () => {
          caja.insertBefore(fila, antes?.isConnected && antes.parentElement === caja ? antes : null);
          reindexar(caja);
          refrescar();
          cambio();
          primerControl(fila)?.focus();
        },
      },
    });
  };

  const mover = (fila, paso) => {
    const otra = paso < 0 ? fila.previousElementSibling : fila.nextElementSibling;
    if (!otra) { return false; }
    if (paso < 0) { otra.before(fila); } else { otra.after(fila); }
    reindexar(fila.parentElement);
    refrescar();
    cambio();
    return true;
  };

  /* ---------- Clics ---------- */
  form.addEventListener('click', (e) => {
    const agrega = e.target.closest('[data-agregar]');
    if (agrega) {
      e.preventDefault(); // sin JavaScript es un botón que guarda y vuelve con una fila más
      agregar(agrega.closest('[data-rep]'));
      return;
    }
    const quita = e.target.closest('[data-quitar]');
    if (quita) { quitar(quita.closest('[data-fila]')); return; }
    const atajo = e.target.closest('[data-atajo]');
    if (atajo) {
      const campo = atajo.closest('.rep__celda').querySelector('[data-minutos]');
      campo.value = atajo.dataset.atajo;
      campo.dispatchEvent(new Event('input', { bubbles: true }));
      campo.focus();
      return;
    }
    const pin = e.target.closest('[data-pin]');
    if (pin) {
      const fila = pin.closest('[data-fila]');
      const casilla = fila.querySelector('[data-fijo]');
      const hora = fila.querySelector('[data-inicio-fijo]');
      casilla.checked = !casilla.checked;
      pin.setAttribute('aria-pressed', String(casilla.checked));
      // Al fijar, se parte de la hora que tenía calculada.
      if (casilla.checked && !hora.value && fila.dataset.inicio) { hora.value = fila.dataset.inicio; }
      casilla.dispatchEvent(new Event('input', { bubbles: true }));
      if (casilla.checked) { hora.focus(); }
    }
  });
  form.addEventListener('mousedown', (e) => { if (e.target.closest('[data-atajo]')) { e.preventDefault(); } });

  form.addEventListener('change', (e) => {
    const lista = e.target.closest('[data-elegir-responsable]');
    if (lista) {
      const texto = lista.parentElement.querySelector('[data-responsable]');
      if (lista.value === OTRO) {
        if ([...lista.options].some((o) => o.value === texto.value)) { texto.value = ''; }
        texto.hidden = false;
        texto.focus();
      } else {
        texto.value = lista.value;
        texto.hidden = true;
      }
      texto.dispatchEvent(new Event('input', { bubbles: true }));
    }
    // Riesgos: al elegir un contacto conocido, se completa su celular si está vacío.
    const sugerido = e.target.closest('[data-sugerir-celular]');
    if (sugerido) {
      const op = [...(sugerido.list?.options ?? [])].find((o) => o.value === sugerido.value);
      const celular = sugerido.closest('[data-fila]').querySelector('[name$="[celular]"]');
      if (op?.dataset.celular && celular && !celular.value) {
        celular.value = op.dataset.celular;
        celular.dispatchEvent(new Event('input', { bubbles: true }));
      }
    }
  });

  /* ---------- Teclado: Alt + flechas mueve; Enter avanza o agrega ---------- */
  form.addEventListener('keydown', (e) => {
    const fila = e.target.closest('[data-fila]');
    if (!fila) { return; }
    if (e.altKey && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) {
      e.preventDefault();
      const foco = e.target;
      if (mover(fila, e.key === 'ArrowUp' ? -1 : 1)) { foco.focus(); }
      return;
    }
    if (e.key !== 'Enter' || e.shiftKey || e.altKey) { return; }
    const t = e.target;
    const multilinea = t.tagName === 'TEXTAREA' && !t.hasAttribute('data-una-linea');
    // En un texto de varias líneas, Enter es salto de línea; Ctrl/⌘ + Enter agrega fila al final.
    if (multilinea && (e.ctrlKey || e.metaKey) && !fila.nextElementSibling) {
      e.preventDefault();
      agregar(fila.closest('[data-rep]'));
      return;
    }
    if (multilinea || e.ctrlKey || e.metaKey) { return; }
    if (t.tagName === 'BUTTON' || !t.matches('.control')) { return; }
    e.preventDefault(); // en una fila, Enter no envía el formulario
    const controles = [...fila.querySelectorAll('.control')].filter((x) => visible(x) && !x.matches('[data-inicio-fijo]'));
    const i = controles.indexOf(t);
    if (i >= 0 && i < controles.length - 1) { controles[i + 1].focus(); return; }
    if (!fila.nextElementSibling) { agregar(fila.closest('[data-rep]')); }
  });

  /* ---------- Arrastrar desde el asa ---------- */
  let arrastre = null;
  const moverPuntero = (e) => {
    const { fila, caja } = arrastre;
    const antes = fila.previousElementSibling;
    const despues = fila.nextElementSibling;
    if (antes && e.clientY < antes.getBoundingClientRect().top + antes.offsetHeight / 2) { caja.insertBefore(fila, antes); arrastre.movio = true; }
    if (despues && e.clientY > despues.getBoundingClientRect().top + despues.offsetHeight / 2) { caja.insertBefore(fila, despues.nextElementSibling); arrastre.movio = true; }
  };
  const soltar = () => {
    window.removeEventListener('pointermove', moverPuntero);
    const { fila, caja, movio } = arrastre;
    delete fila.dataset.arrastrando;
    arrastre = null;
    if (movio) { reindexar(caja); refrescar(); cambio(); }
  };
  form.addEventListener('pointerdown', (e) => {
    const asa = e.target.closest('[data-arrastrar]');
    if (!asa || e.button !== 0) { return; }
    e.preventDefault();
    const fila = asa.closest('[data-fila]');
    arrastre = { fila, caja: fila.parentElement, movio: false };
    fila.dataset.arrastrando = '';
    window.addEventListener('pointermove', moverPuntero);
    window.addEventListener('pointerup', soltar, { once: true });
    window.addEventListener('pointercancel', soltar, { once: true });
  });

  /* ---------- Duración: atajos al enfocar ---------- */
  form.addEventListener('focusin', (e) => {
    if (e.target.matches('[data-minutos]')) { e.target.closest('.rep__celda').querySelector('[data-atajos]').hidden = false; }
  });

  /* ---------- Validación al salir del campo ---------- */
  const mensaje = (x) => document.getElementById(x.getAttribute('aria-describedby')?.split(' ').pop() ?? '');
  form.addEventListener('focusout', (e) => {
    const x = e.target;
    if (x.matches('[data-minutos]')) { x.closest('.rep__celda').querySelector('[data-atajos]').hidden = true; }
    const fila = x.closest('[data-fila]');
    if (!fila || !x.matches('.control[aria-required="true"]') || !visible(x)) { return; }
    // Solo en filas que ya se empezaron: recorrer una fila nueva con Tab no llena todo de errores.
    const empezada = [...fila.querySelectorAll('.control')].some((c) => c !== x && c.value?.trim());
    if (x.value.trim() || !(empezada || x.dataset.tocado)) { return; }
    x.setAttribute('aria-invalid', 'true');
    const m = mensaje(x);
    if (m) { m.textContent = x.matches('[data-minutos]') ? 'Escriba los minutos.' : 'Este campo es obligatorio.'; }
  });
  form.addEventListener('input', (e) => {
    const x = e.target;
    if (!x.closest?.('[data-fila]')) { return; }
    x.dataset.tocado = '';
    if (x.tagName === 'TEXTAREA') { autoajustar(x); }
    const m = x.matches('.control') ? mensaje(x) : null;
    if (m?.matches('.campo__error')) { m.textContent = ''; }
  });

  /* ---------- Pestañas de los planes ---------- */
  const grupo = form.querySelector('[data-pestanas]');
  const tabs = grupo ? [...grupo.querySelectorAll('[role="tab"]')] : [];
  const panel = (t) => document.getElementById(t.getAttribute('aria-controls'));
  const mostrar = (tab, foco = false) => {
    tabs.forEach((t) => {
      const si = t === tab;
      t.setAttribute('aria-selected', String(si));
      t.tabIndex = si ? 0 : -1;
      panel(t).hidden = !si;
    });
    if (foco) { tab.focus(); }
  };
  if (grupo) {
    grupo.querySelector('[role="tablist"]').hidden = false;
    grupo.addEventListener('click', (e) => { const t = e.target.closest('[role="tab"]'); if (t) { mostrar(t); } });
    grupo.addEventListener('keydown', (e) => {
      const i = tabs.indexOf(e.target);
      if (i < 0) { return; }
      const ir = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
      if (ir === undefined) { return; }
      e.preventDefault();
      mostrar(tabs[(ir + tabs.length) % tabs.length], true);
    });
    // Al volver con errores, se abre la primera pestaña que los tiene.
    mostrar(tabs.find((t) => !t.querySelector('[data-punto]').hidden) ?? tabs[0]);
  }

  /** Conteos y avisos de error de las pestañas; lo llama refrescar(). */
  return () => {
    tabs.forEach((t) => {
      const p = panel(t);
      t.querySelector('[data-conteo]').textContent = p.querySelectorAll('[data-filas] > [data-fila]').length;
      t.querySelector('[data-punto]').hidden = !p.querySelector('[aria-invalid="true"]') && ![...p.querySelectorAll('.campo__error')].some((m) => m.textContent);
    });
  };
}
