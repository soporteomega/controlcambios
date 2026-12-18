# UI · Registro de cambios (Sistema de Diseño v2)

Rediseño de la capa visual según `README.md`. No cambia lógica, rutas, controladores, modelos, base de datos, `name`/`id`/`action` de formularios ni CSRF.

Estado: **Fases 0 a 5 terminadas.** Todas las pantallas de la plataforma usan el sistema nuevo. Lighthouse da 100 en accesibilidad en las 29 pantallas medidas.

---

## Fase 0 · Auditoría

### Pantallas

| Zona | Pantalla | Vista | Layout actual |
|---|---|---|---|
| /page y /administracion | Inicio | `page/Views/inicio/index.php` | compartida |
| ambas | Avisos | `page/Views/inicio/avisos.php` | compartida |
| ambas | Solicitudes (lista) | `page/Views/solicitud/index.php` | compartida |
| ambas | Nueva solicitud | `page/Views/solicitud/nueva.php` | compartida |
| ambas | Wizard de pasos | `page/Views/solicitud/paso.php` | compartida |
| ambas | Detalle | `page/Views/solicitud/ver.php` | compartida |
| /administracion | Sesiones, sesión, sala del comité | `page/Views/sesiones/*.php` | compartida |
| /page | Mi equipo, agregar persona | `page/Views/equipo/*.php` | `page/app.php` |
| /page | Login, olvido, clave | `page/Views/acceso/*.php` | `page/acceso.php` |
| /administracion | Tablero, calendario, empresas, usuarios, roles, cargos del comité, formatos, auditoría, log, información | `administracion/Views/*` | `administracion/panel.php` (Bootstrap) |

Las vistas del trámite son **las mismas** en las dos zonas: los controladores de `/administracion` heredan de `Page_appController` y solo cambian el layout. Eso permite migrar una vez y verlo en las dos.

### CSS y JS existentes

| Archivo | Líneas | Uso | Destino |
|---|---|---|---|
| `skins/page/css/app/{tokens,base,layout,componentes,utilidades}.css` | 243 | App del trámite | `componentes` y `utilidades` quedan como puente (`assets/css/legacy.css`) hasta migrar todas las vistas; `tokens`, `base`, `layout` ya no se cargan |
| `skins/page/js/app/{main,api,toast,wizard,sala}.js` | 294 | App del trámite | `main.js` reemplazado por `assets/js/main.js`; `wizard`, `sala`, `api`, `toast` se migran en fases 2-3 |
| `skins/campana.{css,js}` | 130 | Campana de avisos | `campana.js` se reutiliza; estilos nuevos en `assets/css/components/campana.css` |
| `skins/administracion/css/global.css` + `tramite.css` + `contenido.css` + `paleta.css` | 4190 | Panel admin (Bootstrap 5) | Se reemplaza en fase 3; `contenido`/`paleta` son del sitio web, no de la plataforma |
| `skins/administracion/js/main.js`, `form-validator.js` | 1306 | Panel admin (jQuery) | Revisar en fase 3 qué usa cada vista |
| `skins/tokens.css`, `transiciones.css`, `tema.js` | 555 | Sitio público y panel (modo oscuro) | Fuera de la app nueva |
| `skins/page/css/{global,disenios,navegacion,revelado}.css` y JS del sitio | ~6500 | Sitio web público (constructor de páginas) | No se toca: no es parte de la plataforma |

### Dependencias

- **Bootstrap 5 + jQuery 4 + Font Awesome**: solo en el panel admin (y sus plugins: datepicker, fileinput, colorpicker, toggle, CKEditor). La app del trámite no los usa.
- **htmx, slick**: solo sitio público.
- **Inter desde Google Fonts** en `page/app.php`: reemplazado por fuentes autoalojadas.
- No hay paso de build: CSS y JS se sirven tal cual.

### Capturas "antes"

`docs/ui-screens/antes/` a 1280 px (y 390 px las pantallas del admin que no cambian aún). Ver nota en *Pendientes y riesgos* sobre Avisos y Mi equipo.

---

## Fase 1 · Fundaciones e Inicio

### Archivos nuevos

```
public/assets/
  fonts/      Inter y Plus Jakarta Sans variables, latin + latin-ext (woff2) y licencias
  icons/      sprite.svg  (61 iconos Lucide, trazo 1.75)
  css/        tokens.css base.css layout.css motion.css utilities.css   (legacy.css existió en esta fase y se borró en la 4)
  css/components/  button card badge kpi list statusbar empty-state campana
  css/pages/       dashboard
  js/         main.js  modules/contar.js
app/layout/partials/ui/   head sidebar topbar page-header kpi empty-state badge
app/layout/administracion/app.php                 shell nuevo para /administracion
app/modules/administracion/Views/partials/menu.php  menú del admin como datos
```

### Archivos modificados

- `app/layout/page/app.php`: shell nuevo (sidebar, topbar, contenido).
- `app/layout/administracion/panel.php`: las pantallas del trámite (`tramite = true`) usan `app.php`; el resto sigue en el panel viejo hasta la fase 3.
- `app/layout/partials/campana.php` y `public/skins/campana.js`: punto rojo de 8 px en el botón y contador dentro del panel (README §4). El panel viejo sigue con su número.
- `app/modules/core/Models/Ui.php` (helper de presentación): sprite nuevo, `estado()` con punto + texto y clase por estado, `badge()` genérico, `claseEstado()`, `iniciales()`, `asset()` y `parcial()`.
- `app/modules/page/Views/inicio/index.php`: Inicio según §6.1.

### Inicio

- Hero de marca con fecha, saludo, una línea con datos reales y **una** acción principal amarilla (decidir en comité > continuar la primera pendiente > nueva solicitud).
- 4 KPI por rol con proporción del total; clic filtra la lista.
- "Para completar" / "Esperan por usted" con filas de 64 px; grupos con encabezado cuando hay más de uno.
- Actividad reciente: últimos 5 avisos de la persona, como línea de tiempo.
- "Por estado": barra apilada + leyenda con conteos que filtran.
- "Próximo comité" solo para OPAIN, con acento morado.

### Decisiones tomadas fuera del README

1. **Rutas**: assets en `public/assets/` (como sugiere §9); los parciales en `app/layout/partials/ui/` porque el framework no tiene `app/Views/`.
2. **Puente `legacy`**: mientras duró la migración, las hojas anteriores de `/page` se cargaron en una capa baja con alias de tokens viejos. **Ya se borró** (fase 4) junto con esas hojas.
3. **Rechazada**: el código tiene 11 estados (el rechazo se quitó en la migración `comite_sin_rechazo`). El badge de "Rechazada" existe en CSS por si vuelve, pero no se agrega a la lógica. Por lo mismo, la pantalla de comité no tendrá botón "Rechazar" (§6.5) salvo que se decida lo contrario.
4. **Proveedores no ven el comité**: KPI "Para comité" y "Próximo comité" solo en OPAIN. Para el proveedor, `lista_comite`/`en_comite` siguen viéndose como "En revisión de OPAIN".
5. **Modo oscuro del admin**: se quita el botón en las pantallas del shell nuevo (§8 lo deja para fase 2 del producto). "Vaciar caché del sitio" pasa al menú de la persona.
6. **Mini sparkline del KPI**: no hay serie histórica sin una consulta nueva, así que se muestra la proporción sobre el total en una barra fina.
7. **Actividad reciente**: sale de los avisos de la persona (`Notificacion::ultimas`), que ya están filtrados por zona; no hay consulta nueva.
8. **Indicador del menú**: se desliza entre ítems con View Transitions (`view-transition-name`), sin JS.
9. **Responsive del sidebar**: completo ≥ 1100 px, solo iconos de 768 a 1099 px, drawer < 768 px.
10. **Amarillo**: los tonos de KPI usan naranja de advertencia, no amarillo, para que el amarillo quede solo en la acción principal y el indicador del menú.

---

## Fase 2 · Componentes

### Archivos nuevos

```
public/assets/css/components/  field table feedback stepper detail calendar
public/assets/css/pages/       wizard
public/assets/js/modules/      api toast tabs wizard sala
app/layout/partials/ui/        pager field modal
```

- **field**: etiqueta arriba, ayuda y error debajo, foco con anillo; `.choices`/`.choice` (tarjetas de opción para radios y checkboxes), `.fgrid` con columnas `s-N` y container queries.
- **table**: encabezado con buscador y filtros (`.table-head`, `.filters`), filas de 56 px, acciones por fila que aparecen al pasar el mouse (siempre visibles en táctil) y en móvil cada fila pasa a tarjeta con `data-t` como etiqueta.
- **feedback**: `aviso` (ok, info, warn, error), toasts abajo a la derecha, `<dialog>` modal y popover de menú (`.menu-pop`, con anclaje nativo donde el navegador lo soporta).
- **stepper / detail / calendar**: pasos del asistente, acordeones `details.acc`, `facts` y calendario mes/semana.
- **JS**: `api.js` centraliza CSRF y errores; `toast.js` reemplaza al anterior; `tabs.js` funciona sin JS como lista de anclas; `wizard.js` y `sala.js` son los mismos comportamientos de antes, en módulos ES y sin `var`.

---

## Fase 3 · Pantallas

Orden seguido: Inicio → Solicitudes → Asistente → Detalle → Avisos → Mi equipo → Comité → Calendario → Admin → Login.

### Trámite (vistas compartidas por `/page` y `/administracion`)

| Pantalla | Vista | Qué cambió |
|---|---|---|
| Solicitudes | `page/Views/solicitud/index.php` | Encabezado con acción principal, filtros en la cabecera de la tabla, estado con punto + texto, celdas vacías en gris ("Sin tomar", "Sin definir"), paginador común y estado vacío con acción. |
| Nueva solicitud | `page/Views/solicitud/nueva.php` | Dos secciones (*El encargo* / *Quién y con qué formato*) y un lateral "Qué pasa después". Los errores solo aparecen cuando existen. |
| Asistente | `page/Views/solicitud/paso.php` | Stepper con progreso por secciones, encabezado del paso con número, observaciones de OPAIN arriba del campo, barra de acciones fija al pie de la tarjeta con estado de guardado. En móvil, Anterior arriba y los dos botones de guardar abajo. |
| Vista previa del formato | `page/Views/previa/index.php` | Misma cabecera de paso, número en gris (no hay paso activo que marcar en amarillo). |
| Detalle | `page/Views/solicitud/ver.php` | Cabecera con código, estado y una acción principal; datos en `detail-meta`; pestañas; votos del comité solo para OPAIN; acciones secundarias en el menú "Más" (popover). |
| Avisos | `page/Views/inicio/avisos.php` | Agrupados por día (Hoy, Ayer, fecha), ícono por tipo, punto de no leído, "Marcar todos como leídos" solo si hay pendientes, estado vacío. |
| Mi equipo | `page/Views/equipo/index.php` | Tabla con persona (avatar, nombre, correo), cargo, roles, estado y acciones por fila. |
| Agregar / editar persona | `page/Views/equipo/editar.php` | Formulario en secciones, roles como tarjetas de opción, permisos puntuales en un acordeón cerrado. |
| Sesiones del comité | `page/Views/sesiones/index.php` | "Próximas y en curso" e "Historial"; crear sesión en modal. |
| Sesión | `page/Views/sesiones/sesion.php` | Una acción amarilla según el momento (enviar convocatoria, iniciar, entrar); agenda ordenable; solicitudes listas para agregar; participantes. |
| Sala | `page/Views/sesiones/sala.php` | Indicador "Sesión en curso" con pulso, decisión como dos tarjetas (Aprobar / Con observaciones), observaciones por sección, agenda compacta al costado, tipografía +2 px para proyectar. |

### Panel de OPAIN (`/administracion`)

Todas las pantallas del panel entran ya al shell nuevo (`app/layout/administracion/app.php`). Las reescritas dejan de usar Bootstrap:

| Pantalla | Vista |
|---|---|
| Tablero | `administracion/Views/tablero/index.php`: 4 KPI, barra "Por estado" con leyenda que filtra, filtros, tabla, Exportar a Excel con el mismo formulario. |
| Calendario | `administracion/Views/calendario/index.php`: mes / semana, chips con el color del estado, "+N más" en popover, leyenda que filtra. |
| Empresas | `empresa/index.php`, `empresa/manage.php` (áreas como lista editable). |
| Usuarios y permisos | `usuario/index.php`, `usuario/manage.php`, `usuario/permisos.php` (permisos agrupados, barra de guardar fija). |
| Roles | `rol/index.php`: un acordeón por rol con conteo de permisos. |
| Cargos del comité | `comite/index.php`, `comite/manage.php`. |
| Formatos | `formato/index.php`, `formato/manage.php` (constructor; "Publicar" es la acción amarilla). |
| Auditoría | `auditoria/index.php`: filtros y cambios como diferencia (antes tachado / después). |

### Acceso

- `app/layout/page/acceso.php` y `page/Views/acceso/{index,olvido,clave}.php`: formulario a la izquierda y panel de marca a la derecha (se oculta en móvil), botón para ver la contraseña, una acción amarilla.

### Archivos nuevos

```
public/assets/css/pages/requests.css   detalle, avisos, Mi equipo
public/assets/css/pages/committee.css  sesiones, sesión, sala
public/assets/css/pages/admin.css      panel de OPAIN
public/assets/css/pages/auth.css       acceso
public/assets/css/pages/heredado.css   puente para los módulos viejos del admin (ver abajo)
```

### Archivos modificados que no son vistas

- `app/layout/administracion/panel.php`: reemplazado; decide si la pantalla es nueva o heredada por el controlador y siempre usa `app.php`. Copia del original en el scratchpad de la sesión.
- `app/layout/partials/ui/head.php`: lista de hojas y parámetro `$vendor` (Bootstrap en capa propia, solo para módulos heredados).
- `app/modules/administracion/Views/partials/paginas.php`: usa el paginador común.
- `public/skins/administracion/js/constructor.js`: solo nombres de clase del HTML que genera (`col-md-N` → `campo s-N`, `form-control` → `control`, botones, acordeones). Mismos `name`, `id` y comportamiento.
- `app/layout/page/app.php` y `administracion/app.php`: los mensajes de éxito salen como toast; sin JS se ven como aviso en la página.

---

## Fase 4 · Movimiento y pulido

- Motion según §7, con los tokens `--t-fast` (120 ms), `--t` (200 ms) y `--t-slow` (420 ms) y la curva `--ease`: entrada de página con fade + 8 px y escalonado de 50 ms (máximo 6 elementos), modales y popovers, pulso de la sala, conteo de los KPI. Solo `transform` y `opacity`. Todo se apaga con `prefers-reduced-motion`.
- Microcopy §10 aplicado en botones ("Guardar y continuar", "Registrar decisión", "Agregar y enviar invitación"), estados vacíos con una acción y errores que dicen qué corregir.
- Capas finales: `@layer vendor, reset, base, layout, components, pages, utilities;`. Sin `!important` salvo en reduced-motion.

### Archivos borrados

Movidos fuera del proyecto (scratchpad de la sesión), ya sin referencias:

- `public/assets/css/legacy.css`
- `public/skins/page/css/app/` (`base`, `componentes`, `layout`, `tokens`, `utilidades`)
- `public/skins/page/js/app/` (`api`, `main`, `sala`, `toast`, `wizard`)
- `public/skins/administracion/css/tramite.css`
- `public/skins/page/images/iconos.svg`

Se conservan: `icono-app.svg` (favicon), `skins/campana.css` (lo usa `botonerasuperior`), `skins/administracion/css/global.css` (lo usan los layouts `login.php` y `generator.php`) y todo lo del sitio público.

---

## Fase 5 · Verificación

### Capturas

- **Antes**: `docs/ui-screens/antes/` (1280 y 390) y `docs/ui-screens/intermedio/` (Avisos y Mi equipo, ver pendientes).
- **Después**: `docs/ui-screens/despues/`: 31 pantallas × 390, 768, 1280 y 1920 = 124 capturas.

### Lighthouse (accesibilidad)

29 pantallas medidas con sesión real (proveedor y superadmin), escritorio. **100 en todas.** En la primera pasada hubo dos hallazgos, ya corregidos:

| Pantalla | Hallazgo | Corrección |
|---|---|---|
| Todas | El botón de la persona tenía `aria-label` distinto del texto visible | Texto oculto "Menú de …" dentro del botón |
| Calendario | Números de días de otro mes con contraste bajo | Color `--muted` con peso 500 |

### Revisión contra §12

- Un solo botón amarillo por vista; el amarillo también marca el paso activo y el ítem del menú.
- Bordes de 1 px, radios de 10–12 px, sombras cortas; sin gradientes en texto, sin emoji, sin manchas decorativas (el panel de marca del acceso usa un degradado navy de fondo, no en texto).
- Formularios funcionan sin JS; los `name`, `id`, `action`, `method` y CSRF no cambiaron.
- `php -l` sin errores en todas las vistas y layouts tocados.

### Decisiones tomadas fuera del README (fases 2–5)

1. **Botón principal del asistente en navy** (sigue así en la ronda 2): el amarillo ya marca el paso activo, y §2 pide un solo amarillo por vista. "Guardar y continuar" queda en navy.
2. **Éxitos como toast**: el mensaje de la sesión se pinta con `data-flash` y `main.js` lo convierte en toast; sin JS queda el aviso en la página. Los errores siguen siempre en la página.
3. **Bootstrap en capa `vendor`**: los módulos del admin que no forman parte de la plataforma (información del sitio, log, contenido, etc.) siguen con su HTML de Bootstrap dentro del shell nuevo. Bootstrap se importa en la capa más baja y `heredado.css` adapta lo visible. No se agregó ninguna dependencia.
4. **Mi equipo sin estado de invitación**: el modelo no guarda si la invitación fue aceptada; no se inventó ese dato. Se muestra activo / inactivo.
5. **Sin "Rechazar" en la sala**: igual que en la fase 1, el flujo no tiene rechazo.
6. **Títulos**: "Cargos del comité" (antes "Comité") y textos de Formatos en lenguaje de quien los usa.
7. **Lighthouse con contexto persistente**: la app ata la sesión al navegador y admite una sola sesión por usuario, así que no sirve pasar la cookie; se midió con un Chrome propio ya logueado.

---

## Ronda 2 · Menos decoración

Pedido: quitar lo que se ve "hecho por IA" (bordes de color, degradados, píldoras de color) y poder abrir y cerrar los paneles laterales.

### Qué cambió

- **Etiquetas de estado**: todas grises (`--gray-100`, texto `--ink-2`, radio 6 px). El color del estado queda solo en el punto de 7 px. Los tokens `--st-*-bg/-fg` se reemplazaron por un solo color por estado (`--st-*`). Las etiquetas que no son estados (roles, tipo de empresa) no llevan punto.
- **Sin bordes de color**: fuera la franja superior morada de las tarjetas del comité, el borde izquierdo de avisos, toasts y chips del calendario, y los bordes de color de las decisiones de la sala. Los chips del calendario son grises con el punto del estado.
- **Sin degradados**: el bloque azul-morado de Inicio se cambió por una cabecera normal (saludo, fecha y la frase con datos); el menú lateral es un azul plano; el panel del acceso, también; la barra fija del admin usa fondo sólido con línea; los cargadores ya no tienen brillo, se atenúan.
- **Cifras de resumen**: una franja con divisiones en lugar de cuatro tarjetas con icono de color y barrita; se quitó el conteo animado.
- **Iconos sin cuadro de color**: en pendientes, actividad, avisos y tarjetas de opción el icono va suelto en gris; se quitó la línea de tiempo vertical de la actividad.
- **Otros detalles**: sin rótulos en mayúsculas espaciadas (menú, tablas, días del calendario), sin sombra en tarjetas (solo en lo que flota), sin desenfoque en la barra superior, sin rebote en menús y modales, sin elevación al pasar el mouse, sin entrada escalonada de la página, sin pulso animado en la sala, sin flechas en botones, sin fuente monoespaciada en códigos y sin puntos medios como separador. El morado dejó de ser un acento.
- **Paneles**: dos botones en la barra superior. Uno deja el menú lateral solo con iconos; el otro cierra el panel derecho (resumen de Inicio, datos clave del Detalle, encargo del asistente, "Qué pasa después" y participantes de la sesión). La elección se guarda en el navegador y se aplica antes de pintar. Los botones solo aparecen con JS. El del menú lateral, desde 768 px (en tableta el menú arranca compacto y se puede abrir); el del panel derecho, desde 1100 px. En móvil el menú es el cajón de siempre. La sala del comité no se puede cerrar porque su panel tiene acciones.

### Archivos

- Nuevo: `public/assets/js/modules/paneles.js`.
- Borrado: `public/assets/js/modules/contar.js` (conteo animado), movido al scratchpad.
- Modificados: `tokens.css`, `layout.css`, `motion.css`, `components/{badge,card,kpi,statusbar,feedback,list,stepper,detail,calendar,table,field,empty-state,button,campana}.css`, `pages/{dashboard,committee,admin,wizard,auth,requests}.css`, parciales `kpi`, `topbar`, `head`, y las vistas de Inicio, Detalle, Asistente, Nueva solicitud, Avisos, Sesiones, Sesión, Sala, Tablero, Calendario, Usuarios, Roles, Auditoría, Mi equipo/Editar y Acceso. Solo HTML y clases: ningún `name`, `id`, `action` ni ruta cambió.

### Verificación

- Lighthouse accesibilidad: 100 en las 29 pantallas.
- Capturas de `docs/ui-screens/despues/` regeneradas (124).

---

## Logo de OPAIN (2026-12-17)

- `Ui::logo()` pinta `skins/page/images/logoopain.svg` (blanco: solo sobre fondo oscuro) en el menú lateral de las dos zonas y en el panel del acceso, que en móvil queda como franja superior. También está en `app/errors/{404,fatal}.php`.
- Correos (`Core_Model_Correo`): `logoopain-correo.png`, incrustado en el mensaje, porque los clientes de correo no pintan SVG. Si cambia el logo, hay que regenerar ese PNG.
- El cuadro `CC` queda en el favicon, el menú cerrado y junto al nombre en el acceso. El PDF conserva su logo para fondo blanco.

## Correo y datos generales (2026-12-17)

- `informacion/index.php` y `panel/{index,manage}.php` reescritas con los componentes v2, sin el CSS de Bootstrap. Siguen usando `main.js` y CKEditor: `panel.php` define `$panelScripts` para cargar los scripts sin `heredado.css`; los ajustes del editor están en `pages/editor.css`.
- Guardar vuelve a la misma pantalla con un aviso (antes llevaba a `/administracion/panel`). El resumen que repetía estos datos en `panel` se quitó; quedan los enlaces del pie y los últimos ingresos.
- Causa del descuadre: `.row` existe en Bootstrap y en `utilities.css`; la separación de la segunda hacía saltar las columnas. Corregido para todos los módulos heredados en `heredado.css`.

## Acceso con foto (2026-12-18)

- Pedido: que el ingreso se parezca a certificados.opain.co, sin copiarlo y conservando el sistema v2.
- Foto a la izquierda con velo azul plano; a la derecha, logo azul, «Bienvenidos» y formulario centrados. Aplica también a recuperar y definir contraseña. En móvil la foto es una franja superior.
- Nuevos: `skins/page/images/acceso.webp` (foto de certificados.opain.co, 700 × 700) y `logoopain-azul.svg` (para fondo blanco). `Ui::logo()` recibe el archivo como segundo parámetro.
- Se quitaron el cuadro `CC` y la lista de tres pasos del acceso.

---

## Pendientes y riesgos

- **Capturas "antes" perdidas**: Avisos y Mi equipo / Agregar persona se capturaron de nuevo después de cambiar el shell; quedaron en `docs/ui-screens/intermedio/` (shell nuevo, contenido viejo). El shell viejo de proveedor se ve en `antes/prov-inicio-1280.png`.
- **Capturas a página completa**: el sidebar es sticky de `100dvh`; en las capturas de página completa se corta en la altura de la ventana. En el navegador acompaña el scroll.
- **Módulos heredados del admin** (log, contenido y demás que no son del trámite) siguen con HTML de Bootstrap a través de `heredado.css`. Cuando se reescriban, se borran `heredado.css` y el parámetro `$vendor`.
- **Botoneras viejas**: `mainController` todavía arma `botoneralateral` y `botonerasuperior`, que ya no se muestran. Por eso `skins/campana.css` sigue en el proyecto. Quitarlas es un cambio de controlador.
- **Asistente desde OPAIN**: no hay captura `admin-wizard` porque en los datos de prueba OPAIN no tiene una solicitud con pasos para diligenciar. Es la misma vista del proveedor.
- **Copias de seguridad**: los originales de `panel.php`, `acceso.php`, `constructor.js` y los archivos borrados están en el scratchpad de la sesión, que se puede limpiar. Si se quieren conservar, hay que moverlos.
- **Navegadores**: el anclaje de popovers (`position-area`) y View Transitions son mejora progresiva; sin soporte, los popovers se centran y el menú cambia sin animación.

---

## Comité simple (18/12/2026)

Cambio de proceso, no solo visual: ver [5.6](stories/5.6-comite-simple.md).

- Menú: «Sesiones del comité» pasa a «Comité».
- Detalle de la solicitud: ventana «Decidir», y prioridad y tipo de cambio en la de firma.
- Comité: lo que espera decisión y la lista de sesiones. Sesión: decisiones, notas y acta.
- Se eliminan la sala (`sala.php`, `sala.js`) y sus estilos en `committee.css`.
- Inicio y tablero: un solo estado, «En comité».

## El proveedor inicia (18/12/2026)

Ver [3.9](stories/3.9-proveedor-inicia.md).

- «Nueva solicitud» para proveedores, en Inicio y Solicitudes, con su propia versión del formulario.
- Resumen y envío: el proveedor confirma la persona de OPAIN. En revisión, OPAIN ve «Ir a firmar».
- Detalle: «Iniciada por», «Completar datos de OPAIN», «Pasar a otra persona de OPAIN» y «Descartar borrador».
