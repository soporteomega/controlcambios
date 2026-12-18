/** Constructor visual de formatos. Trabaja sobre un objeto y lo vuelve a pintar; el servidor valida todo. */
(() => {
  const raiz = document.getElementById('constructor');
  const formato = JSON.parse(document.getElementById('definicion').textContent);
  const catalogo = JSON.parse(document.getElementById('catalogo').textContent);
  const edita = raiz.dataset.edita === '1';
  const estado = document.getElementById('estado');
  const errores = document.getElementById('errores');
  const abiertos = new Set();
  let sucio = false;

  const RESPONSABLES = { opain: 'OPAIN', proveedor: 'Proveedor', ambos: 'Proveedor (anexos)', secretario: 'Secretario del comité' };
  const PAPELES = { '': 'Ninguno', titulo: 'Título de la solicitud', urgencia: 'Urgencia', inicio: 'Inicio de la ventana', duracion: 'Duración en horas' };
  const ANCHOS = { '': 'Completo', 8: 'Dos tercios', 6: 'Mitad', 4: 'Un tercio', 3: 'Un cuarto' };

  const el = (etiqueta, props = {}, ...hijos) => {
    const x = document.createElement(etiqueta);
    Object.entries(props).forEach(([k, v]) => {
      if (k.startsWith('on')) { x.addEventListener(k.slice(2), v); } else if (k in x && k !== 'list') { x[k] = v; } else { x.setAttribute(k, v); }
    });
    x.append(...hijos.filter((h) => h !== null && h !== undefined));
    return x;
  };
  const slug = (t) => t.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^[^a-z]+|_+$/g, '').slice(0, 30) || 'campo';
  const claves = () => formato.secciones.flatMap((s) => [s.clave, ...s.campos.map((c) => c.clave)]);
  const libre = (base, usadas) => { let n = base; let i = 2; while (usadas.includes(n)) { n = `${base}_${i}`; i += 1; } return n; };
  const cambio = () => { sucio = true; estado.textContent = 'Cambios sin guardar'; };

  let id = 0;
  const campo = (texto, control, ancho = 4) => { id += 1; control.id = `k${id}`; control.disabled = !edita; return el('div', { className: `campo s-${ancho}` }, el('label', { className: 'campo__etiqueta', htmlFor: control.id }, texto), control); };
  const entrada = (obj, k, alCambiar) => el('input', { className: 'control', value: obj[k] ?? '', oninput: (e) => { obj[k] = e.target.value; cambio(); alCambiar?.(e.target.value); } });
  const lista = (obj, k, opciones, alCambiar) => {
    const s = el('select', { className: 'control', onchange: (e) => { if (e.target.value === '') { delete obj[k]; } else { obj[k] = e.target.value; } cambio(); alCambiar?.(); } },
      ...Object.entries(opciones).map(([v, t]) => el('option', { value: v }, t)));
    s.value = obj[k] ?? '';
    return s;
  };
  const marca = (obj, k, texto) => el('label', { className: 'check' }, el('input', { type: 'checkbox', checked: !!obj[k], disabled: !edita, onchange: (e) => { obj[k] = e.target.checked; cambio(); } }), texto);
  const boton = (texto, alPulsar, clase = 'btn--secondary', aria = null) => el('button', { type: 'button', className: `btn btn--sm ${clase}`, onclick: alPulsar, ...(aria ? { 'aria-label': aria } : {}) }, texto);
  const orden = (arreglo, i, nombre) => el('span', { className: 'row row--tight' },
    boton('↑', () => mover(arreglo, i, -1), 'btn--secondary', `Subir ${nombre}`), boton('↓', () => mover(arreglo, i, 1), 'btn--secondary', `Bajar ${nombre}`),
    boton('Quitar', () => { if (window.confirm(`¿Quitar ${nombre}?`)) { arreglo.splice(i, 1); cambio(); pintar(); } }, 'btn--danger', `Quitar ${nombre}`));
  const mover = (arreglo, i, paso) => {
    if (arreglo[i + paso] === undefined) { return; }
    [arreglo[i], arreglo[i + paso]] = [arreglo[i + paso], arreglo[i]];
    cambio();
    pintar();
  };

  const opciones = (c) => {
    // Una por linea. El valor guardado se conserva al corregir el texto de esa linea.
    const area = el('textarea', { className: 'control', rows: Math.min(10, (c.opciones?.length ?? 0) + 2), value: (c.opciones ?? []).map((o) => o.texto).join('\n'), onchange: (e) => {
      const antes = c.opciones ?? [];
      const textos = e.target.value.split('\n').map((t) => t.trim()).filter(Boolean);
      const usados = [];
      c.opciones = textos.map((t, i) => {
        const igual = antes.find((o) => o.texto === t) ?? (antes.length === textos.length ? antes[i] : null);
        const valor = libre(igual?.valor ?? slug(t), usados);
        usados.push(valor);
        return { valor, texto: t };
      });
      cambio();
    } });
    return campo('Opciones, una por línea', area, 12);
  };

  const alCambiarTipo = (c) => () => {
    if (['lista', 'multiple'].includes(c.tipo)) { c.opciones ??= []; } else { delete c.opciones; }
    if (c.tipo === 'tabla') { c.columnas ??= [{ clave: 'detalle', tipo: 'texto', etiqueta: 'Detalle', obligatorio: true }]; c.minimo ??= 1; } else { delete c.columnas; }
    if (c.tipo === 'calculado') { c.producto ??= []; } else { delete c.producto; }
    pintar();
  };

  const condicion = (c, seccion) => {
    const de = seccion.campos.filter((x) => x !== c && ['si_no', 'lista', 'multiple'].includes(x.tipo));
    const opcionesDe = (clave) => { const x = de.find((y) => y.clave === clave); return x ? (x.tipo === 'si_no' ? { si: 'Sí', no: 'No' } : Object.fromEntries((x.opciones ?? []).map((o) => [o.valor, o.texto]))) : {}; };
    const actual = c.condicion ?? {};
    const campoSel = el('select', { className: 'control', onchange: (e) => { if (e.target.value) { c.condicion = { campo: e.target.value, valor: Object.keys(opcionesDe(e.target.value))[0] ?? '' }; } else { delete c.condicion; } cambio(); pintar(); } },
      el('option', { value: '' }, 'Siempre'), ...de.map((x) => el('option', { value: x.clave }, x.etiqueta)));
    campoSel.value = actual.campo ?? '';
    const partes = [campo('Mostrar solo si', campoSel)];
    if (actual.campo) { partes.push(campo('vale', lista(c.condicion, 'valor', opcionesDe(actual.campo)))); }
    return partes;
  };

  const columna = (col, i, c) => el('div', { className: 'fgrid fgrid--rule' },
    campo('Columna', entrada(col, 'etiqueta'), 3), campo('Tipo', lista(col, 'tipo', catalogo.columnas, alCambiarTipo(col)), 2), campo('Identificador', entrada(col, 'clave'), 2),
    col.tipo === 'fecha_hora' ? campo('Posterior a', lista(col, 'despues_de', { '': 'Nada', ...Object.fromEntries(c.columnas.filter((x) => x !== col && x.tipo === col.tipo).map((x) => [x.clave, x.etiqueta])) }), 2) : null,
    col.tipo === 'calculado' ? campo('Multiplica (identificadores, con coma)', el('input', { className: 'control', value: (col.producto ?? []).join(', '), onchange: (e) => { col.producto = e.target.value.split(',').map((x) => x.trim()).filter(Boolean); cambio(); } }), 3) : null,
    el('div', { className: 's-auto row' }, marca(col, 'obligatorio', 'Obligatoria'), col.tipo === 'fecha_hora' ? marca(col, 'orden', 'Sin retroceder de una fila a otra') : null),
    edita ? el('div', { className: 's-auto' }, orden(c.columnas, i, `la columna ${col.etiqueta}`)) : null,
    col.tipo === 'lista' ? opciones(col) : null);

  const detalleCampo = (c, i, seccion) => {
    const titulo = el('span', {}, `${c.etiqueta || 'Campo nuevo'} · ${catalogo.tipos[c.tipo] ?? c.tipo}${c.obligatorio ? ' · Obligatorio' : ''}`);
    const d = el('details', { className: 'acc acc--campo', open: abiertos.has(c), ontoggle: (e) => { if (e.target === d) { abiertos[d.open ? 'add' : 'delete'](c); } } }, el('summary', {}, titulo));
    d.append(el('div', { className: 'fgrid' },
      campo('Etiqueta', entrada(c, 'etiqueta', (t) => { titulo.textContent = `${t} · ${catalogo.tipos[c.tipo]}`; }), 5), campo('Tipo', lista(c, 'tipo', catalogo.tipos, alCambiarTipo(c)), 3), campo('Identificador', entrada(c, 'clave'), 4),
      campo('Ayuda para quien lo llena', entrada(c, 'ayuda'), 8), campo('Ancho', lista(c, 'ancho', ANCHOS), 4),
      ...condicion(c, seccion), campo('Qué indica para la plataforma', lista(c, 'papel', PAPELES)),
      ['numero', 'moneda'].includes(c.tipo) ? campo('Valor mínimo', entrada(c, 'minimo'), 3) : null, c.tipo === 'tabla' ? campo('Filas mínimas', entrada(c, 'minimo'), 3) : null, c.tipo === 'tabla' ? campo('Nombre de cada fila', entrada(c, 'fila'), 3) : null,
      el('div', { className: 'row' }, marca(c, 'obligatorio', 'Obligatorio'), c.tipo === 'fecha_hora' ? marca(c, 'futura', 'Debe ser futura, salvo urgencia crítica') : null),
      ['lista', 'multiple'].includes(c.tipo) ? opciones(c) : null,
      c.tipo === 'tabla' ? el('div', { className: 'stack stack--tight' }, el('strong', {}, 'Columnas'), ...c.columnas.map((col, j) => columna(col, j, c)), edita ? boton('Agregar columna', () => { c.columnas.push({ clave: libre('columna', c.columnas.map((x) => x.clave)), tipo: 'texto', etiqueta: '', obligatorio: true }); cambio(); pintar(); }) : null) : null,
      edita ? el('div', {}, orden(seccion.campos, i, `el campo ${c.etiqueta}`)) : null));
    return d;
  };

  const pintar = () => {
    const alto = window.scrollY;
    id = 0;
    raiz.replaceChildren(...formato.secciones.map((s, i) => el('section', { className: 'card stack' },
      el('div', { className: 'fgrid' }, campo('Número', entrada(s, 'numero'), 2), campo('Sección', entrada(s, 'titulo'), 4), campo('La diligencia', lista(s, 'responsable', RESPONSABLES), 3), campo('Ayuda', entrada(s, 'ayuda'), 3), edita ? el('div', {}, orden(formato.secciones, i, `la sección ${s.titulo}`)) : null),
      ...s.campos.map((c, j) => detalleCampo(c, j, s)),
      edita ? boton('Agregar campo', () => { const c = { clave: libre('campo', claves()), tipo: 'texto', etiqueta: '', obligatorio: true }; s.campos.push(c); abiertos.add(c); cambio(); pintar(); }, 'btn--secondary') : null)),
    edita ? boton('Agregar sección', () => { formato.secciones.push({ clave: libre('seccion', claves()), numero: String(formato.secciones.length + 1), titulo: '', responsable: 'proveedor', campos: [] }); cambio(); pintar(); }, 'btn--secondary') : '');
    window.scrollTo(0, alto);
  };

  const guardar = async () => {
    errores.replaceChildren();
    estado.textContent = 'Guardando…';
    const datos = new FormData();
    datos.append('csrf', raiz.dataset.csrf);
    datos.append('id', raiz.dataset.id);
    datos.append('definicion', JSON.stringify(formato));
    const r = await fetch('/administracion/formato/save', { method: 'POST', body: datos }).catch(() => null);
    const json = await r?.json().catch(() => null);
    if (r?.ok && json?.ok) {
      sucio = false;
      estado.textContent = 'Guardado';
      return true;
    }
    estado.textContent = 'Sin guardar';
    errores.append(el('div', { className: 'aviso aviso--error', role: 'alert' }, json?.error ?? 'No se pudo guardar. Revise su conexión.', el('ul', {}, ...(json?.campos ?? []).map((t) => el('li', {}, t)))));
    errores.scrollIntoView({ block: 'center' });
    return false;
  };

  if (edita) {
    document.getElementById('guardar').addEventListener('click', guardar);
    document.getElementById('publicar').addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.currentTarget;
      if (window.confirm('Al publicarla, esta versión ya no se podrá modificar. ¿Publicar?') && await guardar()) { form.submit(); }
    });
    window.addEventListener('beforeunload', (e) => { if (sucio) { e.preventDefault(); } });
  }
  pintar();
})();
