/* Planes con horas calculadas: el mismo cálculo que Core_Model_Formato_Plan::completar,
   para que la hora de cada tarea, el resumen y la línea de tiempo cambien mientras se escribe.
   El servidor vuelve a calcular todo al guardar. */

const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

const leer = (texto) => {
  const m = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})$/.exec(texto ?? '');
  return m ? new Date(+m[1], m[2] - 1, +m[3], +m[4], +m[5]) : null;
};
const dos = (n) => String(n).padStart(2, '0');
const hhmm = (d) => `${dos(d.getHours())}:${dos(d.getMinutes())}`;
const mismoDia = (a, b) => b && a.toDateString() === b.toDateString();
const hora = (d, base) => `${mismoDia(d, base) ? '' : `${d.getDate()} ${MESES[d.getMonth()]} `}${hhmm(d)}`;
const larga = (d) => `${d.getDate()} ${MESES[d.getMonth()]} ${hhmm(d)}`;
const paraCampo = (d) => `${d.getFullYear()}-${dos(d.getMonth() + 1)}-${dos(d.getDate())}T${hhmm(d)}`;
const diasDesde = (d, base) => (base ? Math.round((new Date(d.getFullYear(), d.getMonth(), d.getDate()) - new Date(base.getFullYear(), base.getMonth(), base.getDate())) / 86400000) : 0);
export const duracion = (min) => {
  if (!(min > 0)) { return ''; }
  const h = Math.floor(min / 60);
  const m = Math.round(min % 60);
  return [h ? `${h} h` : '', m ? `${m} min` : ''].filter(Boolean).join(' ');
};
const minutos = (a, b) => (a && b && b > a ? (b - a) / 60000 : 0);

/** "00:15" con "+1" si cae al día siguiente de la ventana (igual que Repetidor::_horaCorta). */
const pintarHora = (el, d, base) => {
  el.replaceChildren();
  el.title = d ? larga(d) : '';
  if (!d) { return; }
  el.append(hhmm(d));
  const dias = diasDesde(d, base);
  if (dias > 0) { const s = document.createElement('sup'); s.textContent = `+${dias}`; el.append(s); }
};

export function iniciarPlanes(form) {
  const crono = form.querySelector('[data-crono]');
  const planes = [...form.querySelectorAll('[data-plan]')];
  if (!crono || !planes.length) { return () => {}; }
  const desde = leer(crono.dataset.desde);

  const nombres = (clave) => [...form.querySelectorAll(`[name^="c[${clave}]"][name$="[nombre]"]`)]
    .map((x) => x.value.trim()).filter((v, i, a) => v && a.indexOf(v) === i);

  /* Al renombrar un contacto, las tareas que lo tenían escrito lo siguen. */
  form.addEventListener('focusin', (e) => {
    if (e.target.name?.endsWith('[nombre]')) { e.target.dataset.antes = e.target.value.trim(); }
  });
  form.addEventListener('input', (e) => {
    const x = e.target;
    if (!x.name?.endsWith('[nombre]') || x.dataset.antes === undefined) { return; }
    const nuevo = x.value.trim();
    if (x.dataset.antes) {
      form.querySelectorAll('[data-responsable]').forEach((r) => { if (r.value === x.dataset.antes) { r.value = nuevo; } });
    }
    x.dataset.antes = nuevo;
  }, true);

  /* Las opciones de contacto de cada lista de responsables siguen a la tabla de contactos. */
  const opciones = () => {
    planes.forEach((plan) => {
      if (!plan.dataset.contactos) { return; }
      const lista = nombres(plan.dataset.contactos);
      plan.querySelectorAll('[data-elegir-responsable]').forEach((s) => {
        const hoy = [...s.options].filter((o) => o.hasAttribute('data-contacto')).map((o) => o.value);
        const texto = s.parentElement.querySelector('[data-responsable]');
        if (hoy.join('\n') !== lista.join('\n')) {
          [...s.options].filter((o) => o.hasAttribute('data-contacto')).forEach((o) => o.remove());
          const fijas = new Set([...s.options].map((o) => o.value));
          lista.filter((n) => !fijas.has(n)).reverse().forEach((n) => {
            const o = new Option(n, n);
            o.dataset.contacto = '';
            s.add(o, 1);
          });
        }
        // La lista muestra lo que dice el campo de texto, que es el que se envía.
        if (texto.value && [...s.options].some((o) => o.value === texto.value)) { s.value = texto.value; texto.hidden = true; }
      });
    });
  };

  const calcular = () => {
    opciones();
    const fines = {};
    const tramos = [];
    let fin = null;
    let finTodo = null;
    planes.forEach((plan) => {
      let cursor = plan.dataset.sigue ? fines[plan.dataset.sigue] ?? null : desde;
      let primero = null;
      plan.querySelectorAll(':scope > [data-fila]').forEach((tarea) => {
        const fija = tarea.querySelector('[data-fijo]').checked ? leer(tarea.querySelector('[data-inicio-fijo]').value) : null;
        const inicio = fija ?? cursor;
        const min = parseInt(tarea.querySelector('[data-minutos]').value, 10) || 0;
        const termina = inicio && min ? new Date(inicio.getTime() + min * 60000) : null;
        tarea.dataset.inicio = inicio ? paraCampo(inicio) : '';
        pintarHora(tarea.querySelector('[data-hora-ini]'), inicio, desde);
        pintarHora(tarea.querySelector('[data-hora-fin]'), termina, desde);
        if (!inicio) { tarea.querySelector('[data-hora-ini]').textContent = '—'; }
        primero ??= inicio;
        cursor = termina ?? inicio;
      });
      fines[plan.dataset.plan] = cursor;
      const contingencia = plan.hasAttribute('data-contingencia');
      if (!contingencia && cursor && (!fin || cursor > fin)) { fin = cursor; }
      if (cursor && (!finTodo || cursor > finTodo)) { finTodo = cursor; }
      tramos.push({ clave: plan.dataset.plan, primero, cursor, contingencia });
      const resumen = plan.closest('[data-rep]').querySelector('[data-resumen]');
      if (resumen) {
        resumen.textContent = !plan.children.length ? '' : !primero ? 'Sin horas: falta el inicio de la ventana o una duración'
          : `Inicio ${hora(primero, desde)} · Duración ${duracion(minutos(primero, cursor)) || '—'} · Fin ${cursor && cursor > primero ? hora(cursor, desde) : '—'}`;
      }
    });
    // La barra va en tiempo real: las esperas entre tramos quedan a la vista.
    const escala = minutos(desde, finTodo);
    tramos.forEach(({ clave, primero, cursor, contingencia }) => {
      const min = minutos(primero, cursor);
      const tramo = crono.querySelector(`[data-tramo="${clave}"]`);
      if (tramo) {
        tramo.style.setProperty('--ini', escala ? (minutos(desde, primero) * 100) / escala : 0);
        tramo.style.setProperty('--ancho', escala ? (min * 100) / escala : 0);
      }
      const valor = crono.querySelector(`[data-leyenda="${clave}"] [data-leyenda-valor]`);
      if (valor) {
        valor.textContent = min ? `${contingencia ? '+' : ''}${duracion(min)}${contingencia && cursor ? ` · hasta ${hora(cursor, desde)}` : ''}` : 'Sin tareas';
      }
    });
    crono.querySelector('[data-crono-total]').textContent = duracion(minutos(desde, fin)) || '—';
    if (desde) {
      crono.querySelector('[data-crono-rango]').textContent = `${hora(desde, null)}${fin ? ` → ${hora(fin, desde)}` : ''}`;
    }
  };

  return calcular;
}
