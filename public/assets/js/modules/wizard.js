import { enviar, zona } from './api.js';
import { avisar } from './toast.js';
import { iniciarPlanes } from './plan.js';
import { iniciarRepeater } from './repeater.js';

export function iniciar() {
  const form = document.querySelector('[data-wizard]');
  const estado = document.querySelector('[data-guardado]');
  const version = form.elements.version;
  let pendiente = false;
  let bloqueado = false;
  let temporizador = null;
  let enCurso = null;

  /* ---------- Autoguardado: uno a la vez, con la version que devolvio el anterior ---------- */
  const guardar = async () => {
    if (!pendiente || bloqueado) { return; }
    if (enCurso) { await enCurso; return guardar(); }
    pendiente = false;
    const datos = new FormData(form);
    [...datos.keys()].filter((k) => k.startsWith('archivos')).forEach((k) => datos.delete(k));
    estado.textContent = 'Guardando…';
    enCurso = enviar(form.action, datos).then((r) => {
      version.value = r.version;
      estado.textContent = pendiente ? 'Cambios sin guardar' : `Guardado a las ${r.hora}`;
    }).catch((error) => {
      pendiente = true;
      if (error.estado) {
        bloqueado = true;
        estado.textContent = 'Sin guardar';
        avisar(error.message, 'error');
      } else {
        estado.textContent = 'Sin conexión. Reintentando…';
        programar(8000);
      }
    }).finally(() => { enCurso = null; });
    return enCurso;
  };
  const programar = (espera = 1200) => {
    clearTimeout(temporizador);
    temporizador = setTimeout(guardar, espera);
  };
  const cambio = () => {
    pendiente = true;
    if (!bloqueado) { estado.textContent = 'Cambios sin guardar'; }
    programar();
  };

  /* ---------- Condiciones, calculos y filas ---------- */
  const calcularPlanes = iniciarPlanes(form);
  const valores = (campo) => [...form.querySelectorAll(`[name="c[${campo}]"], [name="c[${campo}][]"]`)]
    .filter((x) => !['radio', 'checkbox'].includes(x.type) || x.checked).map((x) => x.value);
  const refrescar = () => {
    form.querySelectorAll('[data-si]').forEach((x) => { x.hidden = !valores(x.dataset.si).includes(x.dataset.vale); });
    form.querySelectorAll('[data-producto]').forEach((salida) => {
      const fila = salida.closest('[data-fila]');
      if (!fila) { return; }
      const n = salida.dataset.producto.split(',').map((k) => parseFloat(fila.querySelector(`[name$="[${k}]"]`).value.replace(',', '.')));
      salida.textContent = n.every(Number.isFinite) ? new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP' }).format(n.reduce((a, b) => a * b)) : '—';
    });
    calcularPlanes();
    actualizarFilas();
  };
  // Filas repetibles (repeater.js); devuelve cómo actualizar los conteos de las pestañas.
  const actualizarFilas = iniciarRepeater(form, { cambio: () => cambio(), refrescar: () => refrescar() });
  form.addEventListener('click', async (e) => {
    const archivo = e.target.closest('[data-quitar-archivo]');
    if (archivo) {
      e.preventDefault();
      try {
        await enviar(`${zona}/solicitud/quitar`, { id: form.elements.id.value, archivo: archivo.dataset.quitarArchivo });
        archivo.closest('li').remove();
      } catch (error) { avisar(error.message, 'error'); }
    }
  });

  /* ---------- Archivos: suben al elegirlos, uno por uno ---------- */
  form.querySelectorAll('input[type="file"]').forEach((entrada) => {
    entrada.addEventListener('change', async () => {
      const lista = entrada.closest('fieldset').querySelector('[data-archivos]');
      const archivos = [...entrada.files];
      entrada.disabled = true;
      for (const [i, archivo] of archivos.entries()) {
        estado.textContent = `Subiendo ${i + 1} de ${archivos.length}…`;
        const datos = new FormData();
        datos.append('id', form.elements.id.value);
        datos.append('seccion', form.elements.seccion.value);
        datos.append(entrada.name, archivo);
        try {
          lista.insertAdjacentHTML('beforeend', (await enviar(`${zona}/solicitud/subir`, datos)).html);
        } catch (error) { avisar(error.message, 'error'); }
      }
      entrada.value = '';
      entrada.disabled = false;
      estado.textContent = '';
    });
  });

  form.addEventListener('input', (e) => {
    if (e.target.type === 'file') { return; }
    if (e.target.getAttribute('aria-invalid')) { e.target.removeAttribute('aria-invalid'); }
    refrescar();
    cambio();
  });
  // Al enviar, esperar el guardado en curso para no chocar con su version.
  form.addEventListener('submit', (e) => {
    clearTimeout(temporizador);
    if (enCurso) {
      e.preventDefault();
      const boton = e.submitter;
      enCurso.then(() => form.requestSubmit(boton));
      return;
    }
    pendiente = false;
  });
  // Al cambiar de paso por un enlace, guardar antes de salir.
  document.addEventListener('click', async (e) => {
    const enlace = e.target.closest('a[href]');
    if (!enlace || !pendiente || bloqueado || e.ctrlKey || e.metaKey || enlace.target) { return; }
    e.preventDefault();
    clearTimeout(temporizador);
    await guardar();
    if (!pendiente) { location.href = enlace.href; }
  });
  window.addEventListener('beforeunload', (e) => { if (pendiente) { e.preventDefault(); } });

  refrescar();
  const primero = form.querySelector('[aria-invalid="true"]') ?? [...form.querySelectorAll('[data-error]')].find((x) => x.textContent)?.closest('fieldset');
  primero?.focus();
}
