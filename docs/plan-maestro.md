# Plan maestro: Control de Cambios OPAIN (MVP)

## Contexto

OPAIN tramita cada cambio en un Excel manual (`GTE-FR-0029`) que pasa por OPAIN, por un proveedor y por un comité de ~36 personas. No hay trazabilidad ni visibilidad central. Se va a digitalizar el flujo completo en una aplicación web multiempresa sobre el framework PHP de Omega, con **cientos de proveedores** (Omega es uno más).

**Resultado del MVP:** OPAIN inicia una solicitud, un usuario del proveedor la toma y la completa, el comité la decide y se exporta en el formato oficial. Todo queda auditado.

**Forma de trabajo:** este plan se copia a `docs/plan-maestro.md` y cada historia tiene su archivo en `docs/stories/`. Cada conversación toma una historia y la cierra.

### Decisiones ya tomadas

| Tema | Decisión |
|---|---|
| Inicio | Inicia OPAIN o un proveedor (decidido el 18/12/2026, historia [3.9](stories/3.9-proveedor-inicia.md)). El proveedor la envía completa a la persona de OPAIN que elige. Cuando inicia OPAIN, asigna a la **empresa**; cualquier usuario de ella puede **tomar** la solicitud y continuarla |
| Proveedor | Uno responsable por solicitud. Las demás áreas o empresas se escriben como responsables de tareas |
| Altas | OPAIN invita a la empresa por correo; la cuenta principal de la empresa crea sus propios usuarios |
| Superadministradores | Varios. Incluye una cuenta de Omega como desarrollador, separada de sus usuarios como proveedor |
| Permisos | Roles como **plantillas** + permisos agregados o quitados **por usuario** |
| Comité | Basta con que decida **un** cargo: aprueba o devuelve para corregir, y el resultado es inmediato (decidido el 18/12/2026). No hay rechazo (decidido el 16/12/2026). Los demás ven y comentan |
| Observaciones | Se reabren solo las secciones señaladas. Vuelve como nueva revisión, con las aprobaciones en cero |
| Formatos | Constructor visual en el administrador, con versiones. Plantilla `.xlsx` con marcadores por versión |
| Exportación | Excel idéntico + PDF |
| Correos | A los involucrados según el estado. Quienes deciden reciben el aviso al firmarse |
| Calendario | Por ventana de ejecución, con selector a fecha de comité o de creación. Color por estado |
| Código | El README aplica solo a `page`. JavaScript propio sin `var`, solo `const` y `let` |

---

## 1. Lo entendido y análisis de los documentos

Los dos ejemplos son **Excel**, no Word/PDF. Ambos: código `GTE-FR-0029`, versión 3.0, hojas de formulario, instrucciones y `Hoja2` (una fila resumen para el calendario de cambios).

| Sección | Campos principales | Diligencia |
|---|---|---|
| Encabezado | Código, versión, fecha | Sistema |
| 1. Solicitante | Nombre, identificación, área/entidad, cargo, correo, móvil, oficina, jefatura TI que avala, nombre/cargo TI | OPAIN |
| 2. Información general | Proyecto/sistema, código del cambio*, fecha de requerimiento, elementos afectados, descripción, costo (servicio, cantidad, precios), fecha, hora y duración propuestas, indisponibilidad, sistemas afectados (21 + Otro), producto, urgencia, antecedentes, justificación, beneficios | Proveedor |
| 3. Planes | Ejecución, pruebas y reversión: tarea, inicio, fin, responsable, celular | Proveedor |
| 4. Riesgos | Suceso, mitigación, responsable, celular | Proveedor |
| 5. Entregables | Entregable, criterio de aceptación | Proveedor |
| 6. Anexos | Archivos | Proveedor y OPAIN |
| 7. Firma | Nombre del autorizado, rol, firma | OPAIN |
| 8. Tecnología OPAIN | Prioridad, tipo (normal estándar, normal no estándar, emergencia), número de comité, 4 cargos, usuario funcional, responsable de TI, aprobado sí/no, observaciones | OPAIN (secretario y aprobadores) |

\* Las instrucciones dicen que el código es el número de ticket y lo asigna OPAIN, aunque esté en la sección 2.

**Lo que muestran los ejemplos**
- En `ejempli1.xlsx` las tareas saltan entre julio y junio de 2026, y las secciones 5 y 7 están vacías. Son errores que el wizard evita.
- La sección 8 está sin diligenciar en ambos: **no hay ejemplo de un cambio ya aprobado**.
- El formato no dice qué campos son obligatorios. La propuesta está en el punto 7.
- La urgencia aparece dos veces: la propone el proveedor (sección 2) y la asigna Tecnología (sección 8). Se guardan por separado.
- `JDE` está en el formulario pero no en las instrucciones.
- Las casillas de sistemas son **dibujos**, no celdas, y hay pocas filas fijas: 5 de ejecución, 2 de pruebas, 5 de reversión, 3 riesgos y 3 entregables. Esto condiciona la exportación (punto 6).

**El framework:** MVC propio en PHP 8.3 y MySQL 8, rutas `/modulo/controlador/accion`, módulos `page`, `administracion`, `core` y `generator`. Trae PHPMailer y Dompdf. No hay claves foráneas, transacciones ni pruebas automáticas. Existe la tabla `migraciones`, pero el script `db/migrar.php` que menciona la configuración no está en esta carpeta, que tampoco es un repositorio git.

---

## 2. Preguntas abiertas (para OPAIN, por prioridad)

1. ¿Confirman que basta con que decida uno de los 4 cargos? El formato dice «de la Dir. de Tecnología **o** de los Jefes». ¿Cada uno tiene suplente?
2. Resuelta el 16/12/2026: los proveedores no participan en el comité ni saben de él.
3. Resuelta el 18/12/2026: una emergencia se decide igual, sin esperar sesión.
4. ¿El código del cambio viene de una mesa de ayuda o lo genera la plataforma?
5. ¿La aceptación registrada (usuario, fecha, IP) reemplaza la firma en el MVP?
6. ¿La "Aprobación Usuario Funcional" bloquea la ejecución o es informativa?
7. ¿Qué campos son obligatorios? Validar la propuesta del punto 7.
8. ¿Dónde se aloja? ¿Hay tareas programadas (cron), SMTP propio y requisitos de seguridad?
9. ¿Cuánto tiempo se conservan solicitudes, adjuntos y auditoría?
10. ¿Nos comparten un formato ya aprobado, un acta y otro formato distinto al de Tecnología?

## 3. Supuestos mientras tanto

- Cada persona trabaja en una sola zona (decidido el 16/12/2026): OPAIN en `administracion`, los proveedores en `page`. El README aplica solo a `page`.
- El comité es interno de OPAIN (decidido el 16/12/2026). La empresa solo ve el estado: mientras la solicitud pasa por el comité le aparece «En revisión de OPAIN». No ve sesiones, cargos, votos, notas ni la sección 8, y su PDF o Excel lleva esa parte en blanco.
- La sesión solo es un número que se escribe al decidir, para la casilla del formato y el acta.
- El sistema genera un consecutivo (`CC-2026-0001`) y hay un campo aparte para el ticket de OPAIN.
- La firma es una aceptación registrada, no una firma electrónica certificada.
- El usuario funcional se registra, pero no bloquea.
- Antes del comité, el solicitante de OPAIN revisa lo del proveedor, elige prioridad y tipo de cambio, y firma la sección 7.
- Sin quórum ni asistencia por persona: si hace falta, va en las notas de la sesión.
- Los módulos de sitio web (contenidos, publicidad, paleta) se ocultan del menú; no se borran.

---

## 4. Modelo de dominio

```mermaid
erDiagram
  EMPRESA ||--o{ AREA : tiene
  EMPRESA ||--o{ USER : agrupa
  USER ||--o{ USER_ROL : recibe
  ROL ||--o{ USER_ROL : plantilla
  ROL ||--o{ ROL_PERMISO : incluye
  PERMISO ||--o{ ROL_PERMISO : define
  USER ||--o{ USER_PERMISO : ajusta
  PERMISO ||--o{ USER_PERMISO : define
  FORMATO ||--o{ FORMATO_VERSION : versiona
  FORMATO_VERSION ||--o{ SOLICITUD : origina
  EMPRESA ||--o{ SOLICITUD : "proveedor asignado"
  SOLICITUD ||--o{ SOLICITUD_SECCION : contiene
  SOLICITUD ||--o{ SOLICITUD_REVISION : congela
  SOLICITUD ||--o{ ADJUNTO : anexa
  SOLICITUD ||--o{ COMENTARIO : recibe
  SOLICITUD_REVISION ||--o{ APROBACION : decide
  SOLICITUD_REVISION ||--o{ OBSERVACION : recibe
  COMITE ||--o{ COMITE_CARGO : "cargos que deciden"
  COMITE ||--o{ COMITE_MIEMBRO : "asistentes"
  COMITE ||--o{ SESION : numera
  SESION ||--o{ SESION_ITEM : agrupa
  SOLICITUD_REVISION ||--o{ SESION_ITEM : "se decide en"
  COMITE_CARGO ||--o{ APROBACION : emite
  USER ||--o{ NOTIFICACION : recibe
  USER ||--o{ AUDITORIA : genera
```

- **`formato_version`**: la definición (secciones, campos, reglas) va en una columna JSON, más la plantilla `.xlsx`. Estados: borrador, publicada, retirada. **Una versión publicada no se edita**: se clona.
- **`solicitud`**: guarda `formato_version_id` para siempre, además de columnas para filtrar y para el calendario (título, estado, urgencia, inicio y fin de ventana, empresa, área).
- **`solicitud_seccion`**: respuestas en JSON, quién la diligencia, estado y número de versión para evitar que dos personas se pisen.
- **`solicitud_revision`**: copia congelada de lo que vio el comité. Las aprobaciones apuntan a la revisión, no a la solicitud.
- Otras tablas: `invitacion`, `correo_cola`, `sistema_afectado`, `auditoria`.
- Todo en InnoDB con claves foráneas y la convención de prefijos existente (`empresa_id`, `empresa_nombre`).

## 5. Estados y aprobación

```mermaid
stateDiagram-v2
  [*] --> Borrador
  Borrador --> PendienteProveedor: OPAIN asigna empresa
  Borrador --> RevisionOPAIN: la inicio un proveedor y la envia
  PendienteProveedor --> EnProveedor: un usuario la toma
  EnProveedor --> PendienteProveedor: la libera
  EnProveedor --> RevisionOPAIN: envia secciones 2 a 5
  RevisionOPAIN --> ConObservaciones: OPAIN devuelve
  RevisionOPAIN --> EnComite: OPAIN firma
  EnComite --> Aprobada: un cargo aprueba
  EnComite --> ConObservaciones: un cargo la devuelve
  ConObservaciones --> RevisionOPAIN: secciones corregidas
  Aprobada --> Ejecutada: exitosa o revertida
  Ejecutada --> Cerrada: entregables aceptados
  Cerrada --> [*]
```

- **Cancelada** es posible desde cualquier estado anterior a Aprobada, con motivo obligatorio.
- Las transiciones viven en **una sola clase**. Cada una valida permiso, estado y datos, y en la misma transacción guarda estado, auditoría y correos por enviar.
- El primer cargo que decide define el resultado y queda fijo. Si un cambio no se va a hacer, OPAIN lo cancela con su motivo.

### Comité en el MVP

1. **Firmar:** OPAIN firma, elige prioridad y tipo de cambio, y la solicitud les llega a los cargos que deciden.
2. **Decidir:** uno de ellos la abre, desde su equipo o celular, y la aprueba o la devuelve. Escribe el número de la sesión, que viene con el último usado.
3. **Acta:** sale en PDF por número de sesión, con las decisiones y notas opcionales.

Detalle en la historia [5.6](stories/5.6-comite-simple.md).

**Fase 2:** aprobación de varios cargos según el tipo de cambio, delegaciones temporales, vía rápida para cambios estándar.

---

## 6. Arquitectura

### Ubicación

| Parte | Dónde | Cómo |
|---|---|---|
| Zona del proveedor: inicio, solicitudes, wizard, Mi equipo | `app/modules/page`, en `/page` | A mano, con el README |
| Zona de OPAIN: las mismas pantallas del trámite, más empresas, usuarios, permisos, formatos, calendario, auditoría | `app/modules/administracion`, en `/administracion` | Catálogos con el **generador**; lo demás a mano |
| Reglas compartidas: permisos, estados, auditoría, exportación, correos | `app/modules/core/Models` | A mano |

- El trámite se escribe **una vez**, en `page`. Los controladores `inicio`, `solicitud` y `sesiones` de `administracion` heredan de los de `page` y usan sus vistas con el diseño del panel. `Core_Model_Zona` decide la zona según el tipo de empresa; un enlace de la otra zona redirige a la propia.
- Nuevo `Page_appController` como base de la aplicación: exige sesión y permiso, usa un layout propio y no carga las consultas del sitio web que hace `Page_mainController`.
- Estilos y scripts en `public/skins/page/{css,js}/app/`, no en `/public/assets` como dice el README, para respetar la estructura real.
- **Generador:** sirve para `empresa`, `area`, `sistema_afectado` y `comite_cargo`. Lo generado se ajusta para validar permiso y empresa, porque el generador no lo hace.

### Multiempresa

**Base única con columna de empresa.** Con cientos de proveedores, una base o esquema por empresa multiplicaría migraciones y conexiones, y además una solicitud es compartida entre OPAIN y un proveedor.

- Un único punto (`Core_Model_Alcance`) agrega el filtro de empresa a toda consulta de solicitudes. Está prohibido usar `getById()` directo sobre datos de empresa.
- Los ids cifrados (`IdCrypt`) ocultan el número, pero **no son control de acceso**: siempre se valida en el servidor.
- Un acceso ajeno responde 404 y queda auditado.

### Permisos

`permisos del usuario = plantillas de sus roles + agregados − quitados`

| Plantilla | Por defecto |
|---|---|
| Superadministrador | Todo |
| Administrador de empresa | Usuarios y solicitudes de su empresa |
| Solicitante OPAIN | Crear, sección 1, asignar, revisar, firmar |
| Proveedor | Iniciar solicitudes, y tomar y completar lo asignado a su empresa |
| Secretario del comité | Notas y número de las sesiones, sección 8, acta |
| Aprobador | Decidir por su cargo |
| Asistente del comité | Ver y comentar |
| Auditor | Solo lectura y auditoría |

- Un usuario puede tener varios roles.
- El superadministrador edita plantillas y permisos de cualquiera. El administrador de empresa, solo los de su gente y **solo permisos que él tiene**.
- Los permisos globales nunca se pueden dar a usuarios de un proveedor. No se puede quitar el último superadministrador.
- Se niega por defecto. Hoy `Administracion_mainController` solo comprueba que haya sesión, así que cada controlador deberá declarar su permiso.

### Auditoría

- Tabla `auditoria`: quién, empresa, acción, entidad, valor anterior, valor nuevo, IP, navegador y fecha.
- Solo inserción: la aplicación no ofrece editar ni borrar, y disparadores en MySQL rechazan `UPDATE` y `DELETE`. El `log` actual no sirve para esto: es editable, MyISAM y sin IP.
- El autoguardado no genera un registro por tecla: se audita la diferencia por campo al cambiar de paso, liberar o enviar.

### Exportación

- **Excel:** se abre el `.xlsx` como ZIP y se reemplazan los marcadores en su XML, **sin PhpSpreadsheet**. Esa librería descarta los dibujos al guardar y se perderían las casillas de sistemas. La extensión `zip` ya está disponible.
- Marcadores: `{{solicitante_nombre}}`, `{{plan_ejecucion.1.tarea}}`, `{{sistemas.CCTV}}`.
- Si hay más filas que espacios, las sobrantes van a una hoja "Continuación" y el formato lo indica.
- Al publicar una versión se valida que cada marcador exista como campo y se avisa de los campos sin marcador.
- **PDF:** con Dompdf, mismo orden y apariencia, aunque no calcado celda a celda.

### Correos y adjuntos

- Los correos salen al momento, después de guardar la acción, y quedan registrados en `correo_cola`. Un SMTP caído no bloquea el trámite: la pantalla dice a quién no le llegó. También hay avisos dentro de la aplicación.
- Los adjuntos se guardan **fuera de `public`**, con nombre aleatorio y descarga que valida permiso y audita.

| Evento | Reciben |
|---|---|
| Asignada | Cuenta principal y usuarios activos del proveedor |
| Tomada / enviada a revisión | Solicitante |
| Iniciada por un proveedor, al enviarla | Persona de OPAIN que eligió |
| Pasada a otra persona de OPAIN | La nueva persona a cargo |
| Con observaciones | Responsable de cada sección reabierta y solicitante |
| Firmada, en comité | Titulares y suplentes que deciden |
| Aprobada | Solicitante, con el detalle; proveedor, solo el resultado |
| Ejecutada / cerrada | Solicitante y proveedor |

---

## 7. Wizard y formatos

| Paso | Llena | Validaciones clave |
|---|---|---|
| 1. Solicitante | OPAIN | Se precarga del perfil. Obligatorio todo menos teléfono de oficina |
| 2a. Qué cambia | Proveedor | Proyecto, elementos, descripción, producto y al menos un sistema. "Otro" pide cuál |
| 2b. Cuándo e impacto | Proveedor | Fecha futura salvo emergencia. Si hay costo, pide el detalle y calcula el total |
| 2c. Por qué | Proveedor | Antecedentes, justificación y beneficios. Urgencia con la ayuda del formato |
| 3. Planes | Proveedor | Mínimo una tarea por plan. Cada tarea lleva duración y responsable; inicio y fin salen del inicio de la ventana (o de una hora fija). La duración total es ejecución + pruebas; la reversión no suma (historia 3.7) |
| 4. Riesgos | Proveedor | Mínimo uno, con mitigación y responsable |
| 5. Entregables | Proveedor | Mínimo uno, con criterio |
| 6. Anexos | Ambos | Tipo y tamaño permitidos |
| Vista previa | Ambos | Muestra lo que falta y el documento final antes de enviar |

- Las secciones ajenas se ven bloqueadas, con la etiqueta de quién las diligencia.
- **Tomar:** el primero que la toma la edita; sus compañeros la ven en lectura. Puede liberarla, y el administrador de su empresa puede reasignarla.
- Autoguardado con `fetch`. Sin JavaScript, el formulario se guarda por paso. El servidor siempre valida.
- El texto se guarda tal cual y se escapa al mostrar. No se usa `_getSanitizedParam()`, porque `strip_tags()` recortaría textos como "latencia < 5 ms".

**Constructor visual (alcance MVP):** crear secciones y campos, ordenar, marcar obligatorio, ayuda, quién diligencia, condición simple (mostrar si otro campo vale X), vista previa, clonar, publicar y retirar. Tipos: texto, área de texto, número, moneda, fecha, hora, sí/no, lista, selección múltiple, tabla repetible y archivo.

- Cada versión debe indicar qué campos son título, urgencia y ventana de ejecución; sin eso, el calendario y los filtros no funcionarían con formatos nuevos.
- Firma, comité y aprobaciones son bloques del sistema: se activan, no se diseñan.

---

## 8. Backlog

Tamaño relativo: S, M, L, XL. Todas son MVP salvo las de fase 2.

### E0. Base y seguridad
| ID | Historia | Criterios de aceptación | T |
|---|---|---|---|
| 0.1 | Plan y stories | Plan y stories en `docs/`. Sin git por ahora: se trabaja en local | S |
| 0.2 | Cerrar fallas existentes | Código de recuperación aleatorio, con vencimiento y un solo uso. Entorno desconocido = `production`. Sin rutas de prueba ni clave SMTP en el código, y clave cambiada. `?debug=1` solo en desarrollo. Límite de intentos en login | M |
| 0.3 | Transacciones y cambios de base | `Db_Connection` con transacciones. Cambios de base en archivos SQL aplicados a mano en local | S |
| 0.4 | JavaScript sin `var` | Ningún `var` en los JS y vistas propios (hoy ~210 líneas). Las librerías de terceros no se tocan | M |
| 0.5 | Pruebas | PHPUnit corriendo contra una base de pruebas | S |

### E1. Empresas, usuarios y permisos
| ID | Historia | Criterios | T |
|---|---|---|---|
| 1.1 | Login único | Un ingreso para todos que lleva a la zona de cada uno: OPAIN a `administracion`, proveedores a `page` | M |
| 1.2 | Empresas y áreas | CRUD con el generador, activar y desactivar. Una empresa inactiva no ingresa | M |
| 1.3 | Invitaciones | Enlace de un solo uso con vencimiento, reenviable. La empresa define su clave | M |
| 1.4 | Usuarios por empresa | La cuenta principal crea, desactiva y busca solo a su gente | M |
| 1.5 | Permisos | Plantillas editables y ajustes por usuario. Se ve el origen de cada permiso. Nadie da lo que no tiene | L |
| 1.6 | Aislamiento | Pruebas: la empresa A no lista, abre, edita ni descarga nada de la B | M |

### E2. Auditoría
| ID | Historia | Criterios | T |
|---|---|---|---|
| 2.1 | Registro inmutable | Cubre login, edición, estados, aprobaciones, descargas y permisos. MySQL rechaza modificar o borrar | M |
| 2.2 | Visor | Filtros por usuario, empresa, acción y fecha. Muestra antes y después | M |

### E3. Formatos y wizard
| ID | Historia | Criterios | T |
|---|---|---|---|
| 3.1 | Motor de formatos | `GTE-FR-0029` v3.0 cargado como datos. Pinta y valida cualquier definición | L |
| 3.2 | Base visual de `page` | Layout, tokens y componentes del README. AA, teclado y 360 px | L |
| 3.3 | Crear y asignar | OPAIN llena la sección 1 y asigna empresa con buscador | M |
| 3.4 | Tomar y completar | Dos usuarios a la vez: solo uno la obtiene. Autoguardado visible | XL |
| 3.5 | Adjuntos privados | Sin acceso por URL directa. Descarga auditada | M |
| 3.9 | El proveedor inicia | El proveedor la envía completa a una persona de OPAIN, que llena la sección 1 y firma | L |
| 3.6 | Constructor visual | Crear, clonar, publicar y retirar. Lo publicado no cambia | XL |

### E4. Flujo y correos
| ID | Historia | Criterios | T |
|---|---|---|---|
| 4.1 | Máquina de estados | Transición no permitida = rechazada, sin cambios a medias | M |
| 4.2 | Revisión y firma OPAIN | Devuelve por sección o firma | M |
| 4.3 | Correos y avisos | Uno por evento y destinatario, con reintentos. Enlace directo a la solicitud | M |
| 4.4 | Ejecución y cierre | Resultado exitoso o revertido. Entregables aceptados | S |

### E5. Comité
| ID | Historia | Criterios | T |
|---|---|---|---|
| 5.1 | Comité y cargos | 4 cargos configurables y asistentes | M |
| 5.2 | Sesión y agenda | Ordinaria y extraordinaria, orden, presentador, convocatoria | L |
| 5.3 | Decisión | Aplica la regla de todos los requeridos. Al devolver, indica qué corregir por sección | L |
| 5.4 | Pantalla de sesión | Legible en proyector, se actualiza sola | M |
| 5.5 | Acta | PDF con asistencia, decisiones y observaciones | M |
| 5.6 | Comité simple | Reemplaza 5.2 a 5.5: firmar, decidir con un cargo y acta por número de sesión | L |

### E6. Salidas y panel
| ID | Historia | Criterios | T |
|---|---|---|---|
| 6.1 | Excel oficial | Idéntico al original, con casillas, logo y filas de continuación | L |
| 6.2 | PDF | Una copia por revisión, descarga auditada | M |
| 6.3 | Panel global | Filtros por empresa, estado, fecha y proveedor. Exporta con las columnas de `Hoja2` | M |
| 6.4 | Calendario | Mes y semana, color y texto por estado, selector de fecha, filtros y enlace al detalle | L |

### Fase 2
Firma electrónica, integraciones (directorio corporativo, mesa de ayuda), reportes avanzados, quórum y voto por área, vía rápida para cambios estándar, aviso de cruces de ventana por sistema, matriz de correos configurable, varios proveedores por solicitud, carga masiva de empresas, sincronizar el calendario con Outlook, modo oscuro.

---

## 9. Hitos

| Hito | Historias | Se puede demostrar | Esfuerzo |
|---|---|---|---|
| H0 Base segura | 0.1 a 0.5 | Fallas cerradas y pruebas corriendo | 10 % |
| H1 Accesos | 1.1 a 1.6, 2.1 | Se invita una empresa y crea su equipo | 18 % |
| H2 Wizard | 3.1 a 3.5, 4.1 | OPAIN inicia y un proveedor completa | 24 % |
| H3 Comité | 4.2 a 4.4, 5.1 a 5.5 | Una solicitud decidida, con acta y correos | 20 % |
| H4 Salidas y panel | 2.2, 6.1 a 6.4 | Excel oficial, calendario y auditoría. **Flujo completo: piloto** | 16 % |
| H5 Constructor visual | 3.6 | OPAIN publica un segundo formato | 12 % |

**Por qué el constructor va al final:** el motor lee definiciones versionadas desde H2, así que el piloto puede empezar sin él y el constructor se diseña con un formato ya probado. Sigue siendo parte del MVP.

### Primer paso al aprobar
Historia 0.1: crear `docs/plan-maestro.md` y `docs/stories/`. Plantilla de story: objetivo, alcance, criterios, archivos, decisiones, pendientes y estado. Luego 0.2.

### Archivos clave
- Seguridad: `app/bootstrap.php`, `administracion/Controllers/{loginuser,index,usuario,main}Controller.php`, `page/Controllers/indexController.php`
- Base: `framework/Db/{Connection,Table}.php`
- Se reutilizan: `Core_Model_{Csrf,IdCrypt,Crypt,Mail,Sendingemail}`, `Escaper`, `Controllers_Abstract::_isValidCsrf()`, el generador

### Verificación
- **Automática:** permisos, aislamiento entre empresas, transiciones, regla de aprobación, versiones de formato y marcadores del Excel.
- **De punta a punta en cada hito:** con OPAIN, dos proveedores, un secretario y 4 aprobadores, recorrer el flujo aprobado y el devuelto.
- **Exportación:** recrear los dos ejemplos de `docs/` y comparar el resultado con los originales en Excel.
- **Interfaz:** 360, 768, 1280 y 1920 px, teclado y sin JavaScript.

---

## 10. Riesgos y decisiones por confirmar

| Riesgo | Manejo |
|---|---|
| **Fallas actuales del framework.** En la base local los dos usuarios, incluido el 1, tienen el código de recuperación `1`, y el código acepta ese valor para cambiar la clave. Puede afectar otros proyectos con este framework | Historia 0.2 antes que nada. **Revisar los otros proyectos de Omega** |
| La clave SMTP escrita en el código pudo usarse en otros sitios | Cambiarla, no solo borrarla |
| El constructor visual crece sin control | Alcance cerrado del punto 7 y al final del MVP |
| El Excel oficial cambia y rompe marcadores | Validación al publicar. Prueba temprana del reemplazo en H2 |
| Los aprobadores no entran a la plataforma | Decidir desde el celular con enlace directo. El secretario ve quién falta |
| OPAIN no confirma quién decide | Cargos configurables, sin cambiar código |
| El servidor de correo es lento | Los correos salen al momento y la pantalla espera. Si molesta, volver a la cola con una tarea programada (pregunta 8) |
| Datos personales (cédulas, celulares) | Acceso por permiso y política de conservación (pregunta 9) |

**Bloquean hitos:** preguntas 1 a 3 antes de H3; 4 a 7 antes de H2; 8 antes de H1 (las invitaciones van por correo).
