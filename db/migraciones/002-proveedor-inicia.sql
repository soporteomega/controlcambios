-- Los proveedores pueden iniciar solicitudes (docs/stories/3.9-proveedor-inicia.md).
-- solicitud_solicitante sigue siendo siempre la persona de OPAIN que la lleva.
ALTER TABLE solicitud
  ADD COLUMN solicitud_iniciador bigint DEFAULT NULL COMMENT 'usuario del proveedor que la inicio; NULL si la inicio OPAIN' AFTER solicitud_solicitante,
  ADD KEY fk_solicitud_iniciador (solicitud_iniciador),
  ADD CONSTRAINT fk_solicitud_iniciador FOREIGN KEY (solicitud_iniciador) REFERENCES user (user_id);

INSERT INTO permiso (permiso_codigo, permiso_nombre, permiso_grupo, permiso_ambito, permiso_orden)
  VALUES ('solicitud.iniciar', 'Iniciar solicitudes para OPAIN', 'Solicitudes', 'todos', 15);
INSERT INTO rol_permiso (rolper_rol, rolper_permiso)
  SELECT rol_id, 'solicitud.iniciar' FROM rol WHERE rol_codigo IN ('superadmin', 'admin_empresa', 'proveedor');
UPDATE rol SET rol_descripcion = 'Inicia solicitudes, y toma y completa lo asignado a su empresa' WHERE rol_codigo = 'proveedor';
