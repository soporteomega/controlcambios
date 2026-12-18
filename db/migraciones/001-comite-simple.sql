-- Comite simple (docs/stories/5.6-comite-simple.md): al firmar pasa a comite y un
-- cargo decide. La sesion solo agrupa lo decidido bajo un numero, para el acta.

-- Lo que estaba agendado sin cerrar vuelve a esperar decision, sin votos a medias.
DELETE a FROM aprobacion a INNER JOIN sesion_item i ON i.item_id = a.aprobacion_item WHERE i.item_estado <> 'cerrado';
DELETE FROM sesion_item WHERE item_estado <> 'cerrado';
UPDATE solicitud SET solicitud_estado = 'en_comite' WHERE solicitud_estado = 'lista_comite';

DROP TABLE sesion_asistencia;
DELETE FROM sesion WHERE sesion_id NOT IN (SELECT item_sesion FROM sesion_item);

ALTER TABLE sesion DROP COLUMN sesion_tipo, DROP COLUMN sesion_lugar, DROP COLUMN sesion_estado, DROP COLUMN sesion_abierta, DROP COLUMN sesion_cerrada;

-- Una solicitud devuelta puede volver, ya corregida, en la misma sesion.
ALTER TABLE sesion_item DROP COLUMN item_orden, DROP COLUMN item_presentador, DROP COLUMN item_estado,
  DROP INDEX item_unico, ADD UNIQUE KEY item_unico (item_sesion, item_solicitud, item_revision),
  MODIFY item_resultado varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'aprobada | con_observaciones; aplazada y cancelada solo en datos anteriores';

UPDATE permiso SET permiso_nombre = 'Revisar lo diligenciado por el proveedor, firmar y pasar a comité' WHERE permiso_codigo = 'solicitud.revisar';
UPDATE permiso SET permiso_nombre = 'Escribir notas de las sesiones, corregir su número y completar la sección de Tecnología' WHERE permiso_codigo = 'comite.sesiones';
UPDATE permiso SET permiso_nombre = 'Aprobar o devolver solicitudes, según su cargo' WHERE permiso_codigo = 'comite.decidir';
UPDATE permiso SET permiso_nombre = 'Ver lo que está en comité y comentar' WHERE permiso_codigo = 'comite.asistir';
UPDATE rol SET rol_descripcion = 'Notas y actas de las sesiones' WHERE rol_codigo = 'secretario';
UPDATE rol SET rol_descripcion = 'Aprueba o devuelve según su cargo en el comité' WHERE rol_codigo = 'aprobador';
UPDATE rol SET rol_descripcion = 'Ve lo que está en comité y comenta' WHERE rol_codigo = 'asistente';
