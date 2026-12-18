# OPAIN Control de Cambios · Sistema de Diseño v2
 
Documento de referencia visual. Reemplaza la versión anterior. Todo lo que está aquí es **una decisión concreta**, no una sugerencia: si algo no está definido, se resuelve con el criterio de la sección 1.
 
Stack: PHP (vistas) + HTML + CSS + JS vanilla (ES Modules). Sin frameworks de UI.
 
---
 
## 0. Diagnóstico de la interfaz actual
 
Lo que hoy hace que se vea "simple / hecha por IA" y qué se hace en su lugar:
 
| Problema actual | Solución |
|---|---|
| Tarjetas con radio muy grande (~28 px) y sombra difusa flotante. Es la firma típica de UI generada por IA | Radio 10–12 px, borde de 1 px, sombra corta y nítida. Menos "burbuja", más producto financiero |
| Todo es azul marino plano + blanco. El morado, el cian y el amarillo casi no existen | Distribuir el color con la regla 60/30/10 (sección 2) |
| Un solo peso y tamaño de letra; los títulos grandes no tienen contraste con el resto | Escala tipográfica con tracking negativo en títulos y números tabulares (sección 3) |
| Mucho espacio vacío sin propósito (dashboard con 2 tarjetas y media pantalla en blanco) | Dashboard con jerarquía: resumen, acciones pendientes, actividad y progreso. Estados vacíos diseñados |
| Pestañas del formulario cortadas ("Enti…") con scroll horizontal | Stepper vertical fijo en escritorio, compacto en móvil (sección 6.3) |
| Barra de acciones del formulario tapa el contenido | Barra inferior sticky con fondo propio, borde superior y `padding-bottom` en el contenido |
| El panel admin (cabecera negra, botones verdes, estilo Bootstrap) parece otro producto | Una sola piel para todo, con los mismos tokens (sección 8) |
| Badges de estado diminutos y oscuros; calendario con colores apagados | Badges suaves con punto + texto, mismos colores en tablas, tarjetas y calendario (sección 5) |
| Textos genéricos ("Esto es lo que espera por usted hoy") | Microcopy específico y corto (sección 10) |
| Tarjeta de aviso en un solo bloque azul claro | Lista agrupada por día con icono, punto de no leído y acciones al pasar el mouse |
 
---
 
## 1. Dirección visual
 
**Referencia de nivel:** Stripe Dashboard, Mercury, Ramp, Linear. Producto serio, denso en información pero respirable, con **un par de momentos de marca** y el resto sobrio.
 
Reglas de criterio (aplicar cuando haya duda):
 
1. **Jerarquía antes que decoración.** Cada pantalla tiene un elemento principal evidente.
2. **Bordes de 1 px en lugar de sombras grandes.** La profundidad viene de capas finas, no de resplandor.
3. **El color comunica.** Amarillo = acción principal o paso activo. Cian = interactivo. Morado = comité. Azul = estructura.
4. **Densidad media.** Más compacto que hoy (filas de 48–52 px, inputs de 40–44 px), sin llegar a hoja de cálculo.
5. **Consistencia estricta.** Mismo radio, misma altura de control, mismo espaciado en toda la app, admin incluido.
6. **Evitar lo que delata a una IA:** degradados en texto, emojis como iconos, blobs de color, radios de 24 px+, sombras de colores, tarjetas idénticas en rejilla sin jerarquía, bordes redondeados en todo, iconos sin contenedor ni criterio de tamaño.
 
---
 
## 2. Color
 
### Paleta de marca
 
| Token | Valor | Rol |
|---|---|---|
| `--blue` | `#1c3455` | Estructura, botón primario |
| `--blue-dark` | `#10263f` | Sidebar, texto principal, fondos oscuros |
| `--purple` | `#29235c` | Comité, momentos de marca, degradados |
| `--cian` | `#3470ae` | Enlaces, foco, elementos interactivos |
| `--low-cian` | `#4598d4` | Iconos, gráficos, acentos sobre oscuro |
| `--low-gray` | `#f4f5f5` | Fondo de la app |
| `--yellow` | `#fecd5c` | Acción principal (CTA), paso activo, indicador activo |
 
### Regla 60 / 30 / 10
 
- **60 % neutros:** fondo `--low-gray`, superficies blancas, bordes `#e3e7ec`.
- **30 % azules:** sidebar, títulos, botón primario, iconos.
- **10 % acento:** amarillo y morado, **solo** en: CTA principal, paso activo del wizard, indicador del menú activo, bloque hero y todo lo relacionado con el comité.
 
### Tokens completos
 
```css
:root {
  /* Marca */
  --blue:#1c3455; --blue-dark:#10263f; --purple:#29235c;
  --cian:#3470ae; --low-cian:#4598d4; --low-gray:#f4f5f5; --yellow:#fecd5c;
 
  /* Tintes derivados de la marca (superficies suaves) */
  --blue-50:#eef3f9;   /* hover, filas seleccionadas */
  --blue-100:#dde8f4;
  --purple-50:#efedfa;
  --yellow-50:#fff6dc;
 
  /* Neutros */
  --bg:var(--low-gray);
  --surface:#ffffff;
  --surface-2:#fafbfc;      /* encabezados de tabla, zonas secundarias */
  --line:#e3e7ec;           /* bordes por defecto */
  --line-strong:#cfd6de;    /* inputs, bordes en hover */
  --ink:#10263f;            /* texto principal */
  --ink-2:#3b4b61;          /* texto secundario */
  --muted:#5b6b80;          /* ayudas, metadatos (4.98:1 sobre --bg) */
 
  /* Semánticos */
  --ok:#11694a; --warn:#8a4b0b; --danger:#a02632;
 
  /* Forma */
  --r-sm:6px; --r-md:10px; --r-lg:12px; --r-pill:999px;
 
  /* Sombras (cortas y nítidas) */
  --sh-1:0 1px 2px rgb(16 38 63/.06);
  --sh-2:0 1px 2px rgb(16 38 63/.05), 0 4px 12px rgb(16 38 63/.06);
  --sh-3:0 2px 4px rgb(16 38 63/.06), 0 12px 32px rgb(16 38 63/.12);
  --ring:0 0 0 3px rgb(69 152 212/.35);    /* foco */
 
  /* Espaciado (base 4) */
  --s-1:4px; --s-2:8px; --s-3:12px; --s-4:16px; --s-5:20px;
  --s-6:24px; --s-8:32px; --s-10:40px; --s-12:48px;
 
  /* Movimiento */
  --ease:cubic-bezier(.2,.8,.2,1);
  --t-fast:120ms; --t:200ms; --t-slow:420ms;
}
```
 
### Contrastes verificados (WCAG)
 
| Combinación | Ratio | Uso |
|---|---|---|
| Blanco sobre `--blue` | 12.56 | Botón primario |
| `--blue-dark` sobre `--yellow` | 10.28 | Botón de acción principal |
| `--cian` sobre blanco | 5.15 | Enlaces (AA) |
| `--muted` sobre `--low-gray` | 4.98 | Texto secundario (AA) |
| `--low-cian` sobre `--blue-dark` | 4.88 | Iconos/texto sobre sidebar |
| `--low-cian` sobre blanco | **3.14** | **No usar como texto.** Solo iconos grandes y gráficos |
 
---
 
## 3. Tipografía
 
- **Títulos y números:** *Plus Jakarta Sans* 600/700. **Cuerpo y UI:** *Inter* 400/500/600. Ambas autoalojadas, variables, `font-display: swap`.
- Números en tablas y métricas: `font-variant-numeric: tabular-nums`. Códigos (`CC-2026-0010`) en fuente monoespaciada pequeña.
- Los títulos llevan `letter-spacing: -0.02em`; las etiquetas en mayúsculas, `+0.04em`.
 
| Rol | Tamaño / interlineado | Peso |
|---|---|---|
| Título de página | 28 / 34 | 700 |
| Título de tarjeta | 16 / 24 | 600 |
| Métrica (KPI) | 32 / 36 | 700, tabulares |
| Cuerpo | 14.5 / 22 | 400 |
| Label de campo | 13 / 18 | 500 |
| Ayuda / metadato | 12.5 / 18 | 400, `--muted` |
| Etiqueta de sección (mayúsculas) | 11.5 / 16 | 600, `+0.04em` |
| Código de solicitud | 12.5 mono | 500 |
 
El tamaño base baja de ~16 a 14.5 px respecto a hoy: es un producto de trabajo, y hoy todo se ve sobredimensionado.
 
---
 
## 4. Estructura y layout
 
```
┌──────────┬───────────────────────────────────────────────┐
│ Sidebar  │ Topbar (64 px, sticky, blur)                  │
│ 248 px   ├───────────────────────────────────────────────┤
│          │ Contenido · máx. 1200 px · padding 32 px      │
│          │  Cabecera de página (breadcrumb, título, CTA) │
│          │  Grid de 12 columnas, gap 24 px               │
└──────────┴───────────────────────────────────────────────┘
```
 
### Sidebar
- Fondo: degradado vertical `--blue-dark → #0c1d31`, con un brillo radial muy tenue de `--purple` arriba a la derecha (opacidad ≤ 0.35). Es **el** momento de marca de la app.
- Logo: `logoopain.svg` (blanco, solo sobre fondo oscuro; se pinta con `Ui::logo()`) con "Control de Cambios" debajo. Con el menú cerrado, cuadro 36 px con radio 10 en `--yellow`, texto `CC` en `--blue-dark`.
- Ítems: altura 40 px, radio 8, icono 18 px (trazo 1.75), texto 14 px/500 en `#c9d4e2`.
  - **Hover:** fondo `rgb(255 255 255/.06)`.
  - **Activo:** fondo `rgb(255 255 255/.10)`, texto blanco, **barra amarilla de 3 px** a la izquierda, icono en `--yellow`.
- Etiquetas de sección ("Trabajo", "Gestión") en mayúsculas pequeñas, `#7f93ad`.
- Pie: avatar con iniciales (círculo 36 px, fondo `--purple`), nombre en 13.5/600, empresa en 12.5 `#9db0c7`, botón "Salir" como ítem discreto.
- Colapsable a 72 px (solo iconos) en < 1100 px; drawer en móvil.
 
### Topbar
- Fondo `rgb(244 245 245/.8)` con `backdrop-filter: blur(12px)`, borde inferior `--line`.
- Buscador: 40 px de alto, radio 10, icono de lupa a la izquierda, atajo `/` visible a la derecha como `kbd`. **Sin** borde grueso ni fondo blanco enorme.
- Campana con punto rojo de 8 px (no número grande); el contador va dentro del menú de avisos.
- Avatar a la derecha con menú.
 
### Cabecera de página
Breadcrumb en 12.5 `--muted` → título 28/700 → subtítulo opcional → acciones alineadas a la derecha (secundarias a la izquierda, primaria a la derecha).
 
---
 
## 5. Componentes
 
### Tarjeta
`background:var(--surface); border:1px solid var(--line); border-radius:var(--r-lg); box-shadow:var(--sh-1); padding:20px 24px`.
Cabecera de tarjeta: título 16/600 a la izquierda, acción o contador a la derecha, separador de 1 px solo si hay tabla o lista debajo.
**Variante hero:** degradado `--blue → --purple` a 135°, texto blanco, patrón de rejilla/puntos al 6 % de opacidad. Una sola por pantalla.
 
### Botones (altura 40 px, radio 10, 14/600)
| Variante | Estilo |
|---|---|
| Primario | fondo `--blue`, texto blanco; hover `--blue-dark` |
| **Acción principal** | fondo `--yellow`, texto `--blue-dark`; hover un 6 % más oscuro. **Máximo uno por vista** |
| Secundario | blanco, borde `--line-strong`, texto `--ink` |
| Ghost | sin fondo, texto `--cian`; hover `--blue-50` |
| Peligro | fondo `#fde3e5`, texto `#a02632`; solo se rellena en la confirmación |
 
Estados: foco con `--ring`; `:active` con `translateY(1px)`; cargando con spinner de 16 px y `aria-busy`; deshabilitado al 50 %.
 
### Campos de formulario
- Altura 40 px (textarea mínimo 96 px), radio 10, borde `--line-strong`, fondo blanco, texto 14.5.
- Foco: borde `--cian` + `--ring`. Error: borde `--danger` + mensaje 12.5 con icono, **debajo** del campo.
- Label arriba (13/500). Obligatorio: asterisco `--danger` pequeño sin negrita. Ayuda debajo en `--muted`.
- Formularios en **rejilla de 2 columnas** (1 en móvil); el campo largo ocupa las dos. Nunca un input de 1100 px de ancho.
- Contador de caracteres, selector de fecha con calendario propio, adjuntos con zona de arrastre punteada.
 
### Tarjetas seleccionables (roles de "Agregar persona")
Radio/checkbox personalizado a la izquierda, icono en contenedor 36 px, título 14/600 y descripción 12.5. Seleccionada: borde `--cian`, fondo `--blue-50`, check blanco sobre círculo `--cian`. Rejilla de 3 columnas en escritorio, no una lista de franjas anchas.
 
### Badges de estado
Píldora de 24 px, 12.5/600, **punto de 6 px + texto**, fondo suave. Se usan idénticos en tablas, tarjetas, detalle y calendario. Todos pasan AA (5.4 a 10.5).
 
| Estado | Fondo | Texto |
|---|---|---|
| Borrador | `#eceff3` | `#475569` |
| Pendiente del proveedor | `#fff1cc` | `#6b4a00` |
| En el proveedor | `#e1effa` | `#1d5a8f` |
| En revisión de OPAIN | `#e4ebf5` | `#1c3455` |
| Lista para comité | `#ece9fb` | `#4338a0` |
| En comité | `#dcd8f5` | `#29235c` |
| Con observaciones | `#fdebd9` | `#8a4b0b` |
| Aprobada | `#dcf5e9` | `#11694a` |
| Rechazada | `#fde3e5` | `#a02632` |
| Ejecutada | `#d9f3f1` | `#0f6b66` |
| Cerrada | `#e8ebef` | `#3c4757` |
| Cancelada | `#f1e4e6` | `#6b3b43` |
 
### Tablas
Encabezado `--surface-2`, 12 px mayúsculas `--muted`, **sin** fondo negro. Filas de 52 px, hover `--blue-50`, borde inferior `--line`, sin cebra. Columna principal con título en 14/600 y código debajo en mono `--muted`. Acciones por fila visibles al hover. En móvil, cada fila es una tarjeta.
 
### Tarjeta de métrica (KPI)
Icono en contenedor 32 px con tinte del estado (fondo suave + icono de color), número 32/700, etiqueta 13 `--muted`, y debajo una variación o mini sparkline. Clic filtra el listado. Reemplaza las cajas con borde de color del tablero admin.
 
### Lista de acciones pendientes ("Para completar")
Fila de 64 px: icono de estado a la izquierda, título 14/600 + código mono, a la derecha badge y fecha límite en `--muted` y flecha. Toda la fila es el enlace.
 
### Avisos
Agrupados por día ("Hoy", "Ayer"). Cada aviso: avatar o icono 36 px, título 14/600, descripción en una línea, hora a la derecha, **punto cian** si no está leído. "Marcar todos como leídos" como botón ghost, no un botón grande con borde.
 
### Calendario
Chips de 22 px con **barra izquierda de 3 px** del color del estado y fondo en tinte suave (los de la tabla de badges), texto 12 px. Día actual con círculo `--cian` y número blanco. Fines de semana en `--surface-2`. Máximo 3 chips por día y "+N más" abre un popover. Leyenda como filtros clicables.
 
### Estados vacíos
Ilustración SVG de línea (80 px, trazo `--blue-100`, un detalle en `--yellow`), título 16/600, frase corta y botón de la acción lógica. Nunca un hueco en blanco.
 
### Toasts, modales, skeletons
Toast abajo a la derecha, 360 px, borde izquierdo de 3 px del color semántico. Modales con `<dialog>`, overlay `rgb(16 38 63/.5)` + blur 2 px. Skeletons con *shimmer* en lugar de spinners para listas.
 
---
 
## 6. Pantallas clave
 
### 6.1 Inicio (dashboard)
1. **Hero** (degradado marca): "Hola, Juan", una línea de contexto con datos reales ("1 solicitud espera su respuesta"), y el botón de acción principal en amarillo ("Continuar CC-2026-0010").
2. **Fila de 4 KPI** (solo los relevantes para el rol).
3. **Dos columnas (8/4):** "Para completar" (lista) a la izquierda; "Por estado" (barra apilada horizontal + leyenda con conteos) y "Próximo comité" a la derecha.
4. **Actividad reciente** (timeline) a ancho completo o en la columna derecha.
 
### 6.2 Listado de solicitudes
Barra de filtros compacta en una fila (búsqueda, estado, proveedor, área, rango de fechas) con chips de filtros activos; tabla con paginación y exportar como botón secundario. Vistas "Lista / Calendario" como control segmentado.
 
### 6.3 Formulario por pasos (wizard)
- **Escritorio:** tres zonas. Izquierda (240 px, sticky): **stepper vertical** con los 7 pasos, línea conectora, paso activo con círculo `--yellow`, completados con check `--ok`, bloqueados con candado y etiqueta "Lo diligencia OPAIN", y barra de progreso "3 de 7 · 43 %". Centro (máx. 720 px): tarjeta del paso. Derecha (300 px, colapsable): panel **"Qué pidió OPAIN"** siempre a mano, en solo lectura.
- **Móvil:** stepper compacto arriba ("Paso 2 de 7 · Qué cambia" + barra) y panel de OPAIN en acordeón.
- **Cabecera del paso:** número en círculo, título 22/700, descripción en `--muted`.
- **Barra de acciones inferior (sticky):** altura 64 px, fondo blanco, borde superior `--line`, sombra hacia arriba; izquierda "← Anterior" (ghost) y estado "Guardado hace 3 s"; derecha "Guardar y salir" (secundario) y "Guardar y continuar →" (primario). El contenido lleva `padding-bottom: 96px` para que nunca quede tapado.
- Último paso: **resumen** con cada sección en acordeón y botón de acción principal "Enviar a revisión de OPAIN".
 
### 6.4 Detalle de solicitud
Cabecera con código, título, badge y acciones. Debajo, pestañas (Resumen · Formulario · Comentarios · Historial). Columna lateral con datos clave (proveedor, área, ejecución, comité) y la **línea de estados** horizontal mostrando en qué punto del ciclo va.
 
### 6.5 Comité
Pensada para proyectar: tipografía +2 px, una solicitud en foco a pantalla ancha, lista de la sesión a la izquierda, estado de aprobación por área con avatares y check, botones Aprobar / Observar / Rechazar con confirmación. Acento morado.
 
### 6.6 Mi equipo
Tabla de personas con avatar de iniciales, cargo, roles como badges pequeños y estado de invitación. "Agregar persona" como formulario en 2 columnas con las tarjetas seleccionables de rol.
 
### 6.7 Login
Pantalla dividida: izquierda foto de OPAIN con velo azul, el nombre de la plataforma y una frase corta; derecha logo azul, título y formulario centrados. En móvil la foto queda como franja superior. Sin tarjeta flotante.
 
---
 
## 7. Movimiento
 
Solo `transform` y `opacity`. Duraciones 120–420 ms con `--ease`. Cada animación tiene una razón.
 
| Dónde | Efecto |
|---|---|
| Entrada de página | Tarjetas con fade + `translateY(8px)`, *stagger* de 50 ms (máx. 6 elementos) |
| Hover de fila/tarjeta | Fondo `--blue-50` en 120 ms; las tarjetas clicables suben 1 px |
| Cambio de paso | Contenido sale/entra con fade + desplazamiento de 16 px; barra de progreso interpolada |
| Paso completado | El check se dibuja (`stroke-dashoffset`) |
| KPI | *Count-up* de 600 ms al entrar en pantalla |
| Barra de estados | Segmentos crecen de 0 al ancho final |
| Menú activo | La barra amarilla se desliza entre ítems |
| Toasts/modales | Entrada con ligero *spring*, salida con fade |
| Navegación | View Transitions API si el navegador la soporta |
 
Todo se desactiva con `prefers-reduced-motion: reduce`.
 
---
 
## 8. Una sola piel (incluye el panel admin)
 
El panel admin actual (cabecera negra, botones verdes, tablas con encabezado negro) debe **migrar al mismo sistema**: mismo sidebar, topbar, tarjetas, tablas, badges y botones. Las diferencias entre roles son de **navegación y permisos**, no de estilo. El logo de Omega puede aparecer discreto en el pie del sidebar ("Desarrollado por Omega Soluciones Web"). Modo oscuro opcional en fase 2 invirtiendo `--bg`/`--surface` con `--blue-dark` y `--blue`.
 
---
 
## 9. Código
 
- **CSS:** tokens en un solo archivo; `@layer reset, base, components, pages, utilities`; Grid/Flex con `gap`; `clamp()` para tipografía fluida; container queries en tarjetas; nesting nativo; `:has()` y `color-mix()` donde simplifiquen. BEM ligero. Cero colores fuera de `tokens.css`. Sin `!important`.
- **JS:** ES Modules, `data-*` para enganchar comportamiento, delegación de eventos, `fetch` centralizado con CSRF, `<dialog>`, `IntersectionObserver`, `Intl` en `es-CO`. El formulario debe funcionar sin JS.
- **PHP:** vistas solo de presentación, parciales reutilizables (`badge`, `kpi`, `field`, `empty-state`, `page-header`), `htmlspecialchars` en toda salida.
- **Iconos:** un solo set (Lucide), trazo 1.75, 18–20 px, siempre alineados con texto, en sprite SVG.
 
Estructura sugerida:
 
```
/public/assets
  css/ tokens.css base.css layout.css
       components/ button card field badge table stepper kpi calendar toast modal
       pages/ dashboard requests wizard committee admin login
  js/  main.js modules/ stepper autosave toast modal table reveal calendar
/app/Views
  layouts/ app.php auth.php
  partials/ sidebar.php topbar.php page-header.php
  components/ badge.php kpi.php field.php empty-state.php
```
 
---
 
## 10. Microcopy
 
Corto, concreto, con dato. Ejemplos:
 
| Hoy | Mejor |
|---|---|
| "Esto es lo que espera por usted hoy." | "Tiene 1 solicitud por completar." |
| "La solicitud es suya. Su avance se guarda solo." | "Es suya · Guardado automático" |
| "Entre para tomarla y completarla." | "Abrir y completar" |
| Estado vacío en blanco | "No hay avisos nuevos. Cuando OPAIN le asigne algo, aparecerá aquí." |
 
---
 
## 11. Accesibilidad y rendimiento
 
- Contraste AA (ver tabla), foco visible con `--ring`, teclado completo en stepper, menús y modales, estado nunca solo por color, áreas táctiles ≥ 44 px en móvil.
- Fuentes variables con subconjunto, CSS crítico inline, sprite SVG, imágenes WebP con `loading="lazy"`. Objetivo: LCP < 2.5 s, CLS < 0.1.
 
---
 
## 12. Criterios de aceptación
 
- [ ] Ningún radio mayor a 12 px (excepto píldoras y avatares) ni sombras difusas grandes en tarjetas.
- [ ] Amarillo aparece solo como acción principal, paso activo e indicador de menú. Máximo un botón amarillo por vista.
- [ ] El admin usa los mismos componentes que el área de proveedor/OPAIN.
- [ ] Los 12 estados se ven idénticos en tablas, tarjetas, detalle y calendario.
- [ ] El wizard muestra los 7 pasos sin scroll horizontal y la barra inferior no tapa contenido.
- [ ] Ninguna pantalla queda con un hueco grande sin contenido o estado vacío diseñado.
- [ ] Revisado en 390, 768, 1280 y 1920 px, con capturas antes y después.
- [ ] Lighthouse accesibilidad ≥ 95.

---

## 13. Entorno del servidor

Se elige en **un solo lugar**: `$config['entorno']` en `app/config/config.local.php`. Ese archivo no va a git; cada servidor tiene el suyo (formato en `config.local.php.example`). Si falta la línea o el valor no es válido, la aplicación no arranca y lo avisa.

| Valor | Qué cambia |
|---|---|
| `development` | Generador habilitado y detalle de errores. Los correos no salen, salvo con `$config['development']['correo']['enviar'] = 1`, y van solo al correo de pruebas |
| `staging` | Los correos van solo al correo de pruebas |
| `production` | Los correos salen a las personas reales |

La base de datos, la dirección pública y el caché de cada entorno están en `app/config/config.php`; las claves, en `config.local.php`.
