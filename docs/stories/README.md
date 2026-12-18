# Stories

Contexto general en el [plan maestro](../plan-maestro.md).

## Cómo trabajar una historia

1. Elegir la siguiente pendiente cuyas dependencias estén hechas.
2. Si dice "por detallar", completar el alcance y resolver dudas **antes** de escribir código.
3. Implementar y comprobar cada criterio.
4. Anotar decisiones y pendientes en su archivo, y actualizar el estado allí y en esta tabla.

Estados: Pendiente, En curso, Bloqueada, Hecha, Reemplazada. Para una historia nueva, copiar [la plantilla](_plantilla.md).

| ID | Historia | Hito | Tamaño | Depende de | Estado |
|---|---|---|---|---|---|
| 0.1 | [Plan y stories](0.1-plan-y-stories.md) | H0 | S |  | Hecha |
| 0.2 | [Cerrar fallas existentes](0.2-cerrar-fallas-existentes.md) | H0 | M | 0.1 | En curso: falta cambiar las claves |
| 0.3 | [Transacciones y cambios de base](0.3-transacciones-y-cambios-de-base.md) | H0 | S | 0.1 | Hecha |
| 0.4 | [JavaScript sin `var`](0.4-javascript-sin-var.md) | H0 | M | 0.1 | Hecha |
| 0.5 | [Pruebas](0.5-pruebas.md) | H0 | S | 0.3 | Hecha |
| 1.1 | [Login único](1.1-login-unico.md) | H1 | M | 0.2, 1.5 | Hecha |
| 1.2 | [Empresas y áreas](1.2-empresas-y-areas.md) | H1 | M | 0.3 | Hecha |
| 1.3 | [Invitaciones](1.3-invitaciones.md) | H1 | M | 1.2 | Hecha |
| 1.4 | [Usuarios por empresa](1.4-usuarios-por-empresa.md) | H1 | M | 1.2, 1.5 | Hecha |
| 1.5 | [Permisos](1.5-permisos.md) | H1 | L | 0.3, 0.5 | Hecha |
| 1.6 | [Aislamiento](1.6-aislamiento.md) | H1 | M | 1.4 | Hecha |
| 2.1 | [Registro inmutable](2.1-registro-inmutable.md) | H1 | M | 0.3 | Hecha |
| 3.1 | [Motor de formatos](3.1-motor-de-formatos.md) | H2 | L | 0.5 | Hecha |
| 3.2 | [Base visual de `page`](3.2-base-visual-de-page.md) | H2 | L | 1.1 | Hecha: falta la revisión AA |
| 3.3 | [Crear y asignar](3.3-crear-y-asignar.md) | H2 | M | 3.1, 3.2, 4.1 | Hecha |
| 3.4 | [Tomar y completar](3.4-tomar-y-completar.md) | H2 | XL | 3.3 | Hecha |
| 3.5 | [Adjuntos privados](3.5-adjuntos-privados.md) | H2 | M | 3.4, 2.1 | Hecha |
| 4.1 | [Máquina de estados](4.1-maquina-de-estados.md) | H2 | M | 0.3, 2.1 | Hecha |
| 4.2 | [Revisión y firma OPAIN](4.2-revision-y-firma-opain.md) | H3 | M | 3.4 | Hecha |
| 4.3 | [Correos y avisos](4.3-correos-y-avisos.md) | H3 | M | 4.1 | Hecha |
| 4.4 | [Ejecución y cierre](4.4-ejecucion-y-cierre.md) | H3 | S | 5.3 | Hecha |
| 5.1 | [Comité y cargos](5.1-comite-y-cargos.md) | H3 | M | 1.5 | Hecha |
| 5.2 | [Sesión y agenda](5.2-sesion-y-agenda.md) | H3 | L | 5.1, 4.2 | Reemplazada por 5.6 |
| 5.3 | [Decisión](5.3-decision.md) | H3 | L | 5.2 | Reemplazada por 5.6 |
| 5.4 | [Pantalla de sesión](5.4-pantalla-de-sesion.md) | H3 | M | 5.3 | Reemplazada por 5.6 |
| 5.5 | [Acta](5.5-acta.md) | H3 | M | 5.3 | Reemplazada por 5.6 |
| 5.6 | [Comité simple](5.6-comite-simple.md) | H3 | L | 5.1, 4.2 | Hecha |
| 2.2 | [Visor](2.2-visor.md) | H4 | M | 2.1 | Hecha |
| 6.1 | [Excel oficial](6.1-excel-oficial.md) | H4 | L | 3.1, 4.2 | Hecha |
| 6.2 | [PDF](6.2-pdf.md) | H4 | M | 4.2 | Hecha |
| 6.3 | [Panel global](6.3-panel-global.md) | H4 | M | 4.1 | Hecha |
| 6.4 | [Calendario](6.4-calendario.md) | H4 | L | 6.3 | Hecha |
| 3.6 | [Constructor visual](3.6-constructor-visual.md) | H5 | XL | 3.1, 6.1 | Hecha |
| 3.7 | [Planes con horas calculadas](3.7-planes-con-horas.md) | H2 | M | 3.1, 3.4 | Hecha |
| 3.8 | [Componente repetidor para secciones de N filas](3.8-repeater.md) | H2 | M | 3.7 | Hecha |

## Antes del piloto

- Cambiar la clave SMTP y la de la base de staging (0.2).
- Programar `php bin/correos.php` cada minuto y probar con un SMTP real (4.3).
- Llevar a OPAIN las preguntas del punto 2 del plan maestro. Lo construido usa los supuestos del punto 3.
- Abrir el Excel exportado en Microsoft Excel (6.1).
- Actualizar dependencias: `composer audit` reporta avisos en `phpmailer/phpmailer` (se corrige en 7.4.0), `masterminds/html5` y `squizlabs/php_codesniffer` (solo desarrollo).
- Los Excel de `docs/` tienen datos de personas: decidir si entran al repositorio.

## Datos de prueba

En local, `php bin/demo.php [clave]` crea empresas, usuarios `*@demo.local` y solicitudes en cada estado. Solo funciona en desarrollo. Con `--limpiar` borra antes todas las solicitudes, sesiones, avisos y auditoría, y conserva las cuentas reales, los formatos, los roles y la configuración: `php bin/demo.php [clave] --limpiar`.
