-- Control de Cambios: base inicial completa (estructura, triggers y datos semilla).
-- Datos semilla: empresa OPAIN, permisos, roles, formato GTE-FR-0029, comite y cargos.
-- No incluye usuarios, solicitudes ni configuracion de correo.
-- Se carga en una base VACIA: db/aplicar-local.sh [base]. No borra tablas existentes.


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `acceso_intento` (
  `intento_id` bigint NOT NULL AUTO_INCREMENT,
  `intento_tipo` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'login | recuperacion',
  `intento_usuario` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `intento_ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `intento_fecha` datetime NOT NULL,
  PRIMARY KEY (`intento_id`),
  KEY `intento_por_usuario` (`intento_tipo`,`intento_usuario`(100),`intento_fecha`),
  KEY `intento_por_ip` (`intento_tipo`,`intento_ip`,`intento_fecha`),
  KEY `intento_fecha` (`intento_fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `adjunto` (
  `adjunto_id` bigint NOT NULL AUTO_INCREMENT,
  `adjunto_solicitud` bigint NOT NULL,
  `adjunto_campo` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `adjunto_nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `adjunto_archivo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nombre aleatorio dentro de public/files/adjuntos',
  `adjunto_tipo` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `adjunto_tamano` bigint NOT NULL,
  `adjunto_user` bigint NOT NULL,
  `adjunto_fecha` datetime NOT NULL,
  `adjunto_quitado` datetime DEFAULT NULL,
  PRIMARY KEY (`adjunto_id`),
  KEY `adjunto_solicitud` (`adjunto_solicitud`),
  CONSTRAINT `fk_adjunto_solicitud` FOREIGN KEY (`adjunto_solicitud`) REFERENCES `solicitud` (`solicitud_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `aprobacion` (
  `aprobacion_id` bigint NOT NULL AUTO_INCREMENT,
  `aprobacion_item` bigint NOT NULL,
  `aprobacion_cargo` bigint NOT NULL,
  `aprobacion_cargo_nombre` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `aprobacion_user` bigint NOT NULL,
  `aprobacion_nombre` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `aprobacion_decision` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'aprobar | observar | rechazar',
  `aprobacion_comentario` text COLLATE utf8mb4_unicode_ci,
  `aprobacion_secciones` json DEFAULT NULL,
  `aprobacion_ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `aprobacion_fecha` datetime NOT NULL,
  PRIMARY KEY (`aprobacion_id`),
  UNIQUE KEY `aprobacion_unica` (`aprobacion_item`,`aprobacion_cargo`),
  KEY `fk_aprobacion_cargo` (`aprobacion_cargo`),
  KEY `fk_aprobacion_user` (`aprobacion_user`),
  CONSTRAINT `fk_aprobacion_cargo` FOREIGN KEY (`aprobacion_cargo`) REFERENCES `comite_cargo` (`cargo_id`),
  CONSTRAINT `fk_aprobacion_item` FOREIGN KEY (`aprobacion_item`) REFERENCES `sesion_item` (`item_id`),
  CONSTRAINT `fk_aprobacion_user` FOREIGN KEY (`aprobacion_user`) REFERENCES `user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `area` (
  `area_id` bigint NOT NULL AUTO_INCREMENT,
  `area_empresa` bigint NOT NULL,
  `area_nombre` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `area_estado` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`area_id`),
  UNIQUE KEY `area_unica` (`area_empresa`,`area_nombre`),
  CONSTRAINT `fk_area_empresa` FOREIGN KEY (`area_empresa`) REFERENCES `empresa` (`empresa_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `auditoria` (
  `auditoria_id` bigint NOT NULL AUTO_INCREMENT,
  `auditoria_fecha` datetime NOT NULL,
  `auditoria_user` bigint DEFAULT NULL,
  `auditoria_usuario` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `auditoria_empresa` bigint DEFAULT NULL,
  `auditoria_accion` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `auditoria_entidad` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `auditoria_entidad_id` bigint DEFAULT NULL,
  `auditoria_solicitud` bigint DEFAULT NULL,
  `auditoria_antes` json DEFAULT NULL,
  `auditoria_despues` json DEFAULT NULL,
  `auditoria_ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `auditoria_navegador` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`auditoria_id`),
  KEY `auditoria_fecha` (`auditoria_fecha`),
  KEY `auditoria_user` (`auditoria_user`),
  KEY `auditoria_solicitud` (`auditoria_solicitud`),
  KEY `auditoria_accion` (`auditoria_accion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comentario` (
  `comentario_id` bigint NOT NULL AUTO_INCREMENT,
  `comentario_solicitud` bigint NOT NULL,
  `comentario_user` bigint NOT NULL,
  `comentario_texto` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `comentario_interno` int NOT NULL DEFAULT '0' COMMENT '1: solo lo ve OPAIN',
  `comentario_fecha` datetime NOT NULL,
  PRIMARY KEY (`comentario_id`),
  KEY `comentario_solicitud` (`comentario_solicitud`),
  KEY `fk_comentario_user` (`comentario_user`),
  CONSTRAINT `fk_comentario_solicitud` FOREIGN KEY (`comentario_solicitud`) REFERENCES `solicitud` (`solicitud_id`),
  CONSTRAINT `fk_comentario_user` FOREIGN KEY (`comentario_user`) REFERENCES `user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comite` (
  `comite_id` bigint NOT NULL AUTO_INCREMENT,
  `comite_nombre` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `comite_estado` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`comite_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comite_cargo` (
  `cargo_id` bigint NOT NULL AUTO_INCREMENT,
  `cargo_comite` bigint NOT NULL,
  `cargo_nombre` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cargo_orden` int NOT NULL DEFAULT '0',
  `cargo_requerido` int NOT NULL DEFAULT '1' COMMENT 'valor por defecto al agregar una solicitud a la agenda',
  `cargo_titular` bigint DEFAULT NULL,
  `cargo_suplente` bigint DEFAULT NULL,
  `cargo_estado` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`cargo_id`),
  KEY `fk_cargo_comite` (`cargo_comite`),
  KEY `fk_cargo_titular` (`cargo_titular`),
  KEY `fk_cargo_suplente` (`cargo_suplente`),
  CONSTRAINT `fk_cargo_comite` FOREIGN KEY (`cargo_comite`) REFERENCES `comite` (`comite_id`),
  CONSTRAINT `fk_cargo_suplente` FOREIGN KEY (`cargo_suplente`) REFERENCES `user` (`user_id`),
  CONSTRAINT `fk_cargo_titular` FOREIGN KEY (`cargo_titular`) REFERENCES `user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comite_miembro` (
  `miembro_comite` bigint NOT NULL,
  `miembro_user` bigint NOT NULL,
  PRIMARY KEY (`miembro_comite`,`miembro_user`),
  KEY `fk_miembro_user` (`miembro_user`),
  CONSTRAINT `fk_miembro_comite` FOREIGN KEY (`miembro_comite`) REFERENCES `comite` (`comite_id`),
  CONSTRAINT `fk_miembro_user` FOREIGN KEY (`miembro_user`) REFERENCES `user` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `consecutivo` (
  `consecutivo_anio` int NOT NULL,
  `consecutivo_numero` bigint NOT NULL,
  PRIMARY KEY (`consecutivo_anio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contenido` (
  `contenido_id` int NOT NULL AUTO_INCREMENT,
  `contenido_seccion` int DEFAULT NULL,
  `contenido_tipo` int DEFAULT NULL,
  `contenido_padre` int DEFAULT NULL,
  `contenido_columna_alineacion` int DEFAULT NULL,
  `contenido_columna` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contenido_columna_espacios` int DEFAULT NULL,
  `contenido_disenio` int DEFAULT NULL,
  `contenido_borde` int DEFAULT NULL,
  `contenido_estado` int DEFAULT NULL,
  `contenido_menu` tinyint(1) NOT NULL DEFAULT '0',
  `contenido_menu_titulo` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `contenido_ancla` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `contenido_fecha` date DEFAULT NULL,
  `contenido_titulo` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contenido_titulo_ver` int DEFAULT NULL,
  `contenido_imagen` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contenido_imagen_responsive` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contenido_archivo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contenido_fondo_imagen` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contenido_fondo_imagen_tipo` int DEFAULT NULL,
  `contenido_fondo_color` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contenido_introduccion` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `contenido_descripcion` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `contenido_enlace` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contenido_enlace_abrir` int DEFAULT NULL,
  `contenido_vermas` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `orden` int DEFAULT NULL,
  PRIMARY KEY (`contenido_id`),
  KEY `idx_contenido_ancla` (`contenido_ancla`),
  KEY `idx_contenido_menu` (`contenido_menu`,`contenido_padre`,`contenido_seccion`,`orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `correo_cola` (
  `correo_id` bigint NOT NULL AUTO_INCREMENT,
  `correo_para` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `correo_asunto` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `correo_titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `correo_texto` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `correo_ruta` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'ruta interna a la que lleva el boton',
  `correo_estado` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente' COMMENT 'pendiente | enviado | fallido',
  `correo_intentos` int NOT NULL DEFAULT '0',
  `correo_error` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `correo_proximo` datetime NOT NULL,
  `correo_fecha` datetime NOT NULL,
  `correo_enviado` datetime DEFAULT NULL,
  PRIMARY KEY (`correo_id`),
  KEY `correo_pendiente` (`correo_estado`,`correo_proximo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `empresa` (
  `empresa_id` bigint NOT NULL AUTO_INCREMENT,
  `empresa_nombre` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `empresa_nit` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `empresa_tipo` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'opain | proveedor',
  `empresa_correo` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `empresa_telefono` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `empresa_estado` int NOT NULL DEFAULT '1' COMMENT '1 activa, 2 inactiva',
  `empresa_fecha` datetime NOT NULL,
  PRIMARY KEY (`empresa_id`),
  UNIQUE KEY `empresa_nit` (`empresa_nit`),
  KEY `empresa_nombre` (`empresa_nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `enlaces` (
  `enlaces_id` int NOT NULL AUTO_INCREMENT,
  `enlaces_titulo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `enlaces_link` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `orden` int DEFAULT NULL,
  PRIMARY KEY (`enlaces_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `formato` (
  `formato_id` bigint NOT NULL AUTO_INCREMENT,
  `formato_codigo` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `formato_nombre` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `formato_fecha` datetime NOT NULL,
  PRIMARY KEY (`formato_id`),
  UNIQUE KEY `formato_codigo` (`formato_codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `formato_version` (
  `version_id` bigint NOT NULL AUTO_INCREMENT,
  `version_formato` bigint NOT NULL,
  `version_numero` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `version_estado` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'borrador' COMMENT 'borrador | publicada | retirada',
  `version_definicion` json NOT NULL,
  `version_plantilla` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'xlsx con marcadores, en public/files/plantillas o app/formatos',
  `version_publicada` datetime DEFAULT NULL,
  `version_fecha` datetime NOT NULL,
  PRIMARY KEY (`version_id`),
  UNIQUE KEY `version_unica` (`version_formato`,`version_numero`),
  CONSTRAINT `fk_version_formato` FOREIGN KEY (`version_formato`) REFERENCES `formato` (`formato_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `info_pagina` (
  `info_pagina_id` bigint NOT NULL AUTO_INCREMENT,
  `info_pagina_facebook` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `info_pagina_instagram` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `info_pagina_x` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `info_pagina_pinterest` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `info_pagina_youtube` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `info_pagina_tiktok` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `info_pagina_linkedin` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `info_pagina_telefono` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `info_pagina_whatsapp` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `info_pagina_correos_contacto` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `info_pagina_direccion_contacto` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `info_pagina_informacion_contacto` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `info_pagina_informacion_contacto_footer` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `info_pagina_descripcion` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `info_pagina_tags` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `info_pagina_robot` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `info_pagina_sitemap` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `info_pagina_scripts` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `orden` bigint DEFAULT NULL,
  `info_pagina_host` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `info_pagina_port` int NOT NULL,
  `info_pagina_username` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `info_pagina_password` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `info_pagina_correo_remitente` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `info_pagina_nombre_remitente` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `info_pagina_correo_oculto` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `info_pagina_titulo_legal` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `info_pagina_descripcion_legal` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `info_pagina_favicon` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`info_pagina_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `item_cargo` (
  `itemcar_item` bigint NOT NULL,
  `itemcar_cargo` bigint NOT NULL,
  PRIMARY KEY (`itemcar_item`,`itemcar_cargo`),
  KEY `fk_itemcar_cargo` (`itemcar_cargo`),
  CONSTRAINT `fk_itemcar_cargo` FOREIGN KEY (`itemcar_cargo`) REFERENCES `comite_cargo` (`cargo_id`),
  CONSTRAINT `fk_itemcar_item` FOREIGN KEY (`itemcar_item`) REFERENCES `sesion_item` (`item_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `log` (
  `log_id` int NOT NULL AUTO_INCREMENT,
  `log_usuario` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `log_tipo` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `log_fecha` datetime DEFAULT NULL,
  `log_log` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`log_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migraciones` (
  `migracion_id` int NOT NULL AUTO_INCREMENT,
  `migracion_version` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'AAAAMMDD_HHMMSS del archivo: ordena las migraciones',
  `migracion_archivo` varchar(190) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Archivo en db/migraciones/',
  `migracion_descripcion` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'Primera linea de comentario del archivo',
  `migracion_tipo` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'sql | php | inicio',
  `migracion_estado` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'aplicada | marcada (registrada sin ejecutar) | fallida | inicio',
  `migracion_error` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'Mensaje de MySQL o de PHP si fallo',
  `migracion_checksum` char(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'sha1 del archivo al ejecutarse: detecta ediciones posteriores',
  `migracion_lote` int NOT NULL DEFAULT '0' COMMENT 'Ejecucion de aplicar en la que corrio',
  `migracion_duracion_ms` int NOT NULL DEFAULT '0',
  `migracion_entorno` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `migracion_origen` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'deploy | manual',
  `migracion_ejecutada_por` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'usuario@servidor',
  `migracion_commit` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Commit de git desplegado al ejecutarse',
  `migracion_respaldo` varchar(190) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Respaldo tomado justo antes, en backups_db/',
  `migracion_fecha` datetime NOT NULL,
  PRIMARY KEY (`migracion_id`),
  KEY `migracion_archivo` (`migracion_archivo`),
  KEY `migracion_estado` (`migracion_estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Historial de migraciones de db/migraciones/ (db/migrar.php). No editar a mano.';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `noticias` (
  `noticias_id` int unsigned NOT NULL AUTO_INCREMENT,
  `noticias_fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`noticias_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notificacion` (
  `notificacion_id` bigint NOT NULL AUTO_INCREMENT,
  `notificacion_user` bigint NOT NULL,
  `notificacion_titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notificacion_texto` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `notificacion_ruta` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `notificacion_leida` datetime DEFAULT NULL,
  `notificacion_fecha` datetime NOT NULL,
  PRIMARY KEY (`notificacion_id`),
  KEY `notificacion_user` (`notificacion_user`,`notificacion_leida`),
  CONSTRAINT `fk_notificacion_user` FOREIGN KEY (`notificacion_user`) REFERENCES `user` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `observacion` (
  `observacion_id` bigint NOT NULL AUTO_INCREMENT,
  `observacion_solicitud` bigint NOT NULL,
  `observacion_seccion` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `observacion_texto` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `observacion_origen` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'quien o que cargo la hizo',
  `observacion_user` bigint DEFAULT NULL,
  `observacion_fecha` datetime NOT NULL,
  `observacion_resuelta` datetime DEFAULT NULL,
  PRIMARY KEY (`observacion_id`),
  KEY `observacion_solicitud` (`observacion_solicitud`,`observacion_resuelta`),
  CONSTRAINT `fk_observacion_solicitud` FOREIGN KEY (`observacion_solicitud`) REFERENCES `solicitud` (`solicitud_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `paginas` (
  `pagina_id` int NOT NULL AUTO_INCREMENT,
  `pagina_padre` int NOT NULL DEFAULT '0',
  `pagina_slug` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `pagina_titulo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `pagina_descripcion` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pagina_banner_tipo` int NOT NULL DEFAULT '2',
  `pagina_menu` int NOT NULL DEFAULT '1',
  `pagina_estado` int NOT NULL DEFAULT '1',
  `orden` int DEFAULT NULL,
  PRIMARY KEY (`pagina_id`),
  UNIQUE KEY `ruta` (`pagina_padre`,`pagina_slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `paleta` (
  `paleta_clave` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `paleta_valor` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`paleta_clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permiso` (
  `permiso_codigo` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `permiso_nombre` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `permiso_grupo` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `permiso_ambito` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'opain: nunca lo tiene un proveedor | todos',
  `permiso_orden` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`permiso_codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `publicidad` (
  `publicidad_id` int NOT NULL AUTO_INCREMENT,
  `publicidad_seccion` int DEFAULT NULL,
  `publicidad_nombre` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `publicidad_fecha` date DEFAULT NULL,
  `publicidad_imagen` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `publicidad_imagenresponsive` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `publicidad_color_fondo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `publicidad_video` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `publicidad_posicion` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `publicidad_descripcion` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `publicidad_estado` int DEFAULT NULL,
  `publicidad_click` int DEFAULT NULL,
  `publicidad_enlace` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `publicidad_tipo_enlace` int DEFAULT NULL,
  `publicidad_texto_enlace` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `orden` int DEFAULT NULL,
  PRIMARY KEY (`publicidad_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rol` (
  `rol_id` bigint NOT NULL AUTO_INCREMENT,
  `rol_codigo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rol_nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rol_descripcion` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `rol_ambito` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'opain | todos',
  `rol_orden` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`rol_id`),
  UNIQUE KEY `rol_codigo` (`rol_codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rol_permiso` (
  `rolper_rol` bigint NOT NULL,
  `rolper_permiso` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`rolper_rol`,`rolper_permiso`),
  KEY `fk_rolper_permiso` (`rolper_permiso`),
  CONSTRAINT `fk_rolper_permiso` FOREIGN KEY (`rolper_permiso`) REFERENCES `permiso` (`permiso_codigo`) ON DELETE CASCADE,
  CONSTRAINT `fk_rolper_rol` FOREIGN KEY (`rolper_rol`) REFERENCES `rol` (`rol_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sesion` (
  `sesion_id` bigint NOT NULL AUTO_INCREMENT,
  `sesion_comite` bigint NOT NULL,
  `sesion_numero` int NOT NULL,
  `sesion_tipo` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ordinaria' COMMENT 'ordinaria | extraordinaria',
  `sesion_fecha` datetime NOT NULL,
  `sesion_lugar` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `sesion_estado` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'programada' COMMENT 'programada | convocada | en_curso | cerrada | cancelada',
  `sesion_notas` text COLLATE utf8mb4_unicode_ci,
  `sesion_user` bigint DEFAULT NULL,
  `sesion_abierta` datetime DEFAULT NULL,
  `sesion_cerrada` datetime DEFAULT NULL,
  PRIMARY KEY (`sesion_id`),
  UNIQUE KEY `sesion_unica` (`sesion_comite`,`sesion_numero`),
  KEY `sesion_fecha` (`sesion_fecha`),
  CONSTRAINT `fk_sesion_comite` FOREIGN KEY (`sesion_comite`) REFERENCES `comite` (`comite_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sesion_asistencia` (
  `asistencia_sesion` bigint NOT NULL,
  `asistencia_user` bigint NOT NULL,
  `asistencia_presente` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`asistencia_sesion`,`asistencia_user`),
  KEY `fk_asistencia_user` (`asistencia_user`),
  CONSTRAINT `fk_asistencia_sesion` FOREIGN KEY (`asistencia_sesion`) REFERENCES `sesion` (`sesion_id`),
  CONSTRAINT `fk_asistencia_user` FOREIGN KEY (`asistencia_user`) REFERENCES `user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sesion_item` (
  `item_id` bigint NOT NULL AUTO_INCREMENT,
  `item_sesion` bigint NOT NULL,
  `item_solicitud` bigint NOT NULL,
  `item_revision` bigint NOT NULL,
  `item_orden` int NOT NULL DEFAULT '0',
  `item_presentador` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `item_estado` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente' COMMENT 'pendiente | presentando | cerrado',
  `item_resultado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'aprobada | rechazada | con_observaciones | aplazada',
  `item_nota` text COLLATE utf8mb4_unicode_ci,
  `item_cerrado` datetime DEFAULT NULL,
  PRIMARY KEY (`item_id`),
  UNIQUE KEY `item_unico` (`item_sesion`,`item_solicitud`),
  KEY `item_solicitud` (`item_solicitud`),
  KEY `fk_item_revision` (`item_revision`),
  CONSTRAINT `fk_item_revision` FOREIGN KEY (`item_revision`) REFERENCES `solicitud_revision` (`revision_id`),
  CONSTRAINT `fk_item_sesion` FOREIGN KEY (`item_sesion`) REFERENCES `sesion` (`sesion_id`),
  CONSTRAINT `fk_item_solicitud` FOREIGN KEY (`item_solicitud`) REFERENCES `solicitud` (`solicitud_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `solicitud` (
  `solicitud_id` bigint NOT NULL AUTO_INCREMENT,
  `solicitud_codigo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `solicitud_ticket` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'numero de la mesa de ayuda de OPAIN, si existe',
  `solicitud_version` bigint NOT NULL,
  `solicitud_titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `solicitud_encargo` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'lo que OPAIN le pide al proveedor',
  `solicitud_estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'borrador',
  `solicitud_urgencia` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `solicitud_inicio` datetime DEFAULT NULL,
  `solicitud_fin` datetime DEFAULT NULL,
  `solicitud_empresa` bigint DEFAULT NULL COMMENT 'proveedor asignado',
  `solicitud_area` bigint DEFAULT NULL,
  `solicitud_solicitante` bigint NOT NULL,
  `solicitud_responsable` bigint DEFAULT NULL COMMENT 'usuario del proveedor que la tomo',
  `solicitud_revision` int NOT NULL DEFAULT '0',
  `solicitud_motivo` text COLLATE utf8mb4_unicode_ci,
  `solicitud_resultado` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'exitosa | revertida',
  `solicitud_resultado_nota` text COLLATE utf8mb4_unicode_ci,
  `solicitud_ejecutada_inicio` datetime DEFAULT NULL,
  `solicitud_ejecutada_fin` datetime DEFAULT NULL,
  `solicitud_cierre_nota` text COLLATE utf8mb4_unicode_ci,
  `solicitud_fecha` datetime NOT NULL,
  `solicitud_asignada` datetime DEFAULT NULL,
  `solicitud_decidida` datetime DEFAULT NULL,
  PRIMARY KEY (`solicitud_id`),
  UNIQUE KEY `solicitud_codigo` (`solicitud_codigo`),
  KEY `solicitud_estado` (`solicitud_estado`),
  KEY `solicitud_inicio` (`solicitud_inicio`),
  KEY `solicitud_empresa` (`solicitud_empresa`,`solicitud_estado`),
  KEY `fk_solicitud_version` (`solicitud_version`),
  KEY `fk_solicitud_area` (`solicitud_area`),
  KEY `fk_solicitud_solicitante` (`solicitud_solicitante`),
  KEY `fk_solicitud_responsable` (`solicitud_responsable`),
  CONSTRAINT `fk_solicitud_area` FOREIGN KEY (`solicitud_area`) REFERENCES `area` (`area_id`),
  CONSTRAINT `fk_solicitud_empresa` FOREIGN KEY (`solicitud_empresa`) REFERENCES `empresa` (`empresa_id`),
  CONSTRAINT `fk_solicitud_responsable` FOREIGN KEY (`solicitud_responsable`) REFERENCES `user` (`user_id`),
  CONSTRAINT `fk_solicitud_solicitante` FOREIGN KEY (`solicitud_solicitante`) REFERENCES `user` (`user_id`),
  CONSTRAINT `fk_solicitud_version` FOREIGN KEY (`solicitud_version`) REFERENCES `formato_version` (`version_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `solicitud_revision` (
  `revision_id` bigint NOT NULL AUTO_INCREMENT,
  `revision_solicitud` bigint NOT NULL,
  `revision_numero` int NOT NULL,
  `revision_contenido` json NOT NULL COMMENT 'copia de lo que vio el comite',
  `revision_firma_user` bigint NOT NULL,
  `revision_firma_nombre` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `revision_firma_rol` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `revision_firma_ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `revision_fecha` datetime NOT NULL,
  PRIMARY KEY (`revision_id`),
  UNIQUE KEY `revision_unica` (`revision_solicitud`,`revision_numero`),
  CONSTRAINT `fk_revision_solicitud` FOREIGN KEY (`revision_solicitud`) REFERENCES `solicitud` (`solicitud_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `solicitud_seccion` (
  `solsec_solicitud` bigint NOT NULL,
  `solsec_clave` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `solsec_respuestas` json NOT NULL,
  `solsec_auditada` json NOT NULL COMMENT 'ultimo valor que ya quedo en la auditoria',
  `solsec_version` int NOT NULL DEFAULT '0',
  `solsec_abierta` int NOT NULL DEFAULT '0',
  `solsec_user` bigint DEFAULT NULL,
  `solsec_fecha` datetime DEFAULT NULL,
  PRIMARY KEY (`solsec_solicitud`,`solsec_clave`),
  CONSTRAINT `fk_solsec_solicitud` FOREIGN KEY (`solsec_solicitud`) REFERENCES `solicitud` (`solicitud_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user` (
  `user_id` bigint NOT NULL AUTO_INCREMENT,
  `user_date` date DEFAULT NULL,
  `user_names` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_cedula` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_telefono` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_level` int DEFAULT NULL,
  `user_state` int DEFAULT NULL,
  `user_user` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_delete` int DEFAULT NULL,
  `user_current_user` bigint DEFAULT NULL,
  `user_code` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_empresa` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_empresa_id` bigint DEFAULT NULL,
  `user_area_id` bigint DEFAULT NULL,
  `user_cargo` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_telefono_oficina` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `user_user` (`user_user`),
  KEY `user_empresa_id` (`user_empresa_id`),
  KEY `fk_user_area` (`user_area_id`),
  CONSTRAINT `fk_user_area` FOREIGN KEY (`user_area_id`) REFERENCES `area` (`area_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_user_empresa` FOREIGN KEY (`user_empresa_id`) REFERENCES `empresa` (`empresa_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_permiso` (
  `userper_user` bigint NOT NULL,
  `userper_permiso` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `userper_efecto` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'agregado | quitado',
  `userper_por` bigint DEFAULT NULL,
  `userper_fecha` datetime NOT NULL,
  PRIMARY KEY (`userper_user`,`userper_permiso`),
  KEY `fk_userper_permiso` (`userper_permiso`),
  CONSTRAINT `fk_userper_permiso` FOREIGN KEY (`userper_permiso`) REFERENCES `permiso` (`permiso_codigo`) ON DELETE CASCADE,
  CONSTRAINT `fk_userper_user` FOREIGN KEY (`userper_user`) REFERENCES `user` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_recuperacion` (
  `recuperacion_id` bigint NOT NULL AUTO_INCREMENT,
  `recuperacion_user` bigint NOT NULL,
  `recuperacion_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL COMMENT 'sha256 del codigo: el codigo en claro solo viaja en el correo',
  `recuperacion_vence` datetime NOT NULL,
  `recuperacion_usada` datetime DEFAULT NULL,
  `recuperacion_ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `recuperacion_fecha` datetime NOT NULL,
  PRIMARY KEY (`recuperacion_id`),
  UNIQUE KEY `recuperacion_hash` (`recuperacion_hash`),
  KEY `recuperacion_user` (`recuperacion_user`),
  CONSTRAINT `fk_recuperacion_user` FOREIGN KEY (`recuperacion_user`) REFERENCES `user` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_rol` (
  `userrol_user` bigint NOT NULL,
  `userrol_rol` bigint NOT NULL,
  PRIMARY KEY (`userrol_user`,`userrol_rol`),
  KEY `fk_userrol_rol` (`userrol_rol`),
  CONSTRAINT `fk_userrol_rol` FOREIGN KEY (`userrol_rol`) REFERENCES `rol` (`rol_id`),
  CONSTRAINT `fk_userrol_user` FOREIGN KEY (`userrol_user`) REFERENCES `user` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- Datos semilla

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

/*!40000 ALTER TABLE `empresa` DISABLE KEYS */;
INSERT INTO `empresa` (`empresa_id`, `empresa_nombre`, `empresa_nit`, `empresa_tipo`, `empresa_correo`, `empresa_telefono`, `empresa_estado`, `empresa_fecha`) VALUES (1,'OPAIN S.A.',NULL,'opain',NULL,NULL,1,'2026-12-18 07:08:34');
/*!40000 ALTER TABLE `empresa` ENABLE KEYS */;

/*!40000 ALTER TABLE `permiso` DISABLE KEYS */;
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('auditoria.ver','Consultar la auditoría','Administración','opain',35);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('comite.administrar','Configurar comités, cargos y asistentes','Comité','opain',23);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('comite.asistir','Ver las sesiones a las que asiste y comentar','Comité','opain',22);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('comite.decidir','Aprobar o devolver para corregir, según su cargo','Comité','opain',21);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('comite.sesiones','Crear sesiones, armar la agenda y generar actas','Comité','opain',20);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('empresas.administrar','Crear e invitar empresas y administrar áreas','Administración','opain',32);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('formatos.administrar','Crear y publicar formatos','Administración','opain',34);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('roles.administrar','Modificar las plantillas de permisos','Administración','opain',33);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('sitio.administrar','Administrar el sitio web y la configuración general','Administración','opain',36);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('solicitud.cancelar','Cancelar solicitudes','Solicitudes','opain',12);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('solicitud.cerrar','Registrar la ejecución y cerrar solicitudes','Solicitudes','opain',13);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('solicitud.completar','Tomar y completar solicitudes asignadas a su empresa','Solicitudes','todos',15);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('solicitud.crear','Crear solicitudes, llenar la sección 1 y asignar proveedor','Solicitudes','opain',10);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('solicitud.reasignar','Reasignar solicitudes entre usuarios de su empresa','Solicitudes','todos',16);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('solicitud.revisar','Revisar lo diligenciado por el proveedor y firmar','Solicitudes','opain',11);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('solicitud.ver','Ver las solicitudes de su empresa','Solicitudes','todos',17);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('solicitud.ver_todas','Ver las solicitudes de todas las empresas','Solicitudes','opain',14);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('usuarios.administrar','Crear y administrar usuarios de su empresa','Administración','todos',30);
INSERT INTO `permiso` (`permiso_codigo`, `permiso_nombre`, `permiso_grupo`, `permiso_ambito`, `permiso_orden`) VALUES ('usuarios.administrar_todos','Administrar usuarios de todas las empresas','Administración','opain',31);
/*!40000 ALTER TABLE `permiso` ENABLE KEYS */;

/*!40000 ALTER TABLE `rol` DISABLE KEYS */;
INSERT INTO `rol` (`rol_id`, `rol_codigo`, `rol_nombre`, `rol_descripcion`, `rol_ambito`, `rol_orden`) VALUES (1,'superadmin','Superadministrador','Acceso completo a la plataforma','opain',1);
INSERT INTO `rol` (`rol_id`, `rol_codigo`, `rol_nombre`, `rol_descripcion`, `rol_ambito`, `rol_orden`) VALUES (2,'admin_empresa','Administrador de empresa','Usuarios y solicitudes de su empresa','todos',2);
INSERT INTO `rol` (`rol_id`, `rol_codigo`, `rol_nombre`, `rol_descripcion`, `rol_ambito`, `rol_orden`) VALUES (3,'solicitante','Solicitante OPAIN','Inicia, revisa y firma solicitudes','opain',3);
INSERT INTO `rol` (`rol_id`, `rol_codigo`, `rol_nombre`, `rol_descripcion`, `rol_ambito`, `rol_orden`) VALUES (4,'proveedor','Proveedor','Toma y completa lo asignado a su empresa','todos',4);
INSERT INTO `rol` (`rol_id`, `rol_codigo`, `rol_nombre`, `rol_descripcion`, `rol_ambito`, `rol_orden`) VALUES (5,'secretario','Secretario del comité','Sesiones, agenda y actas','opain',5);
INSERT INTO `rol` (`rol_id`, `rol_codigo`, `rol_nombre`, `rol_descripcion`, `rol_ambito`, `rol_orden`) VALUES (6,'aprobador','Aprobador','Decide según su cargo en el comité','opain',6);
INSERT INTO `rol` (`rol_id`, `rol_codigo`, `rol_nombre`, `rol_descripcion`, `rol_ambito`, `rol_orden`) VALUES (7,'asistente','Asistente del comité','Ve y comenta','opain',7);
INSERT INTO `rol` (`rol_id`, `rol_codigo`, `rol_nombre`, `rol_descripcion`, `rol_ambito`, `rol_orden`) VALUES (8,'auditor','Auditor','Solo lectura','opain',8);
/*!40000 ALTER TABLE `rol` ENABLE KEYS */;

/*!40000 ALTER TABLE `rol_permiso` DISABLE KEYS */;
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'auditoria.ver');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (8,'auditoria.ver');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'comite.administrar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'comite.asistir');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (5,'comite.asistir');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (6,'comite.asistir');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (7,'comite.asistir');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (6,'comite.decidir');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'comite.sesiones');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (5,'comite.sesiones');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'empresas.administrar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'formatos.administrar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'roles.administrar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'sitio.administrar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'solicitud.cancelar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (3,'solicitud.cancelar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'solicitud.cerrar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (3,'solicitud.cerrar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'solicitud.completar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (2,'solicitud.completar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (4,'solicitud.completar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'solicitud.crear');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (3,'solicitud.crear');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'solicitud.reasignar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (2,'solicitud.reasignar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'solicitud.revisar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (3,'solicitud.revisar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'solicitud.ver');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (2,'solicitud.ver');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (3,'solicitud.ver');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (4,'solicitud.ver');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (5,'solicitud.ver');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (6,'solicitud.ver');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (8,'solicitud.ver');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'solicitud.ver_todas');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (5,'solicitud.ver_todas');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (6,'solicitud.ver_todas');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (8,'solicitud.ver_todas');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'usuarios.administrar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (2,'usuarios.administrar');
INSERT INTO `rol_permiso` (`rolper_rol`, `rolper_permiso`) VALUES (1,'usuarios.administrar_todos');
/*!40000 ALTER TABLE `rol_permiso` ENABLE KEYS */;

/*!40000 ALTER TABLE `formato` DISABLE KEYS */;
INSERT INTO `formato` (`formato_id`, `formato_codigo`, `formato_nombre`, `formato_fecha`) VALUES (1,'GTE-FR-0029','Control de cambios Tecnología','2026-12-18 07:08:34');
/*!40000 ALTER TABLE `formato` ENABLE KEYS */;

/*!40000 ALTER TABLE `formato_version` DISABLE KEYS */;
INSERT INTO `formato_version` (`version_id`, `version_formato`, `version_numero`, `version_estado`, `version_definicion`, `version_plantilla`, `version_publicada`, `version_fecha`) VALUES (1,1,'3.0','retirada','{\"secciones\": [{\"ayuda\": \"Datos de quien pide el cambio. Se precargan de su perfil.\", \"clave\": \"solicitante\", \"campos\": [{\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"sol_nombre\", \"perfil\": \"user_names\", \"etiqueta\": \"Nombre\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"sol_identificacion\", \"perfil\": \"user_cedula\", \"etiqueta\": \"Identificación\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"sol_area\", \"perfil\": \"area_nombre\", \"etiqueta\": \"Área o entidad\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"sol_cargo\", \"perfil\": \"user_cargo\", \"etiqueta\": \"Cargo\", \"obligatorio\": true}, {\"tipo\": \"correo\", \"ancho\": 6, \"clave\": \"sol_correo\", \"perfil\": \"user_email\", \"etiqueta\": \"Correo electrónico\", \"obligatorio\": true}, {\"tipo\": \"telefono\", \"ancho\": 3, \"clave\": \"sol_movil\", \"perfil\": \"user_telefono\", \"etiqueta\": \"Teléfono móvil\", \"obligatorio\": true}, {\"tipo\": \"telefono\", \"ancho\": 3, \"clave\": \"sol_oficina\", \"perfil\": \"user_telefono_oficina\", \"etiqueta\": \"Teléfono de oficina\", \"obligatorio\": false}, {\"tipo\": \"texto\", \"ancho\": 6, \"ayuda\": \"La de mayor impacto o dueña del servicio.\", \"clave\": \"sol_jefatura\", \"etiqueta\": \"Jefatura de TI que avala el cambio\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"sol_jefe\", \"etiqueta\": \"Nombre y cargo del jefe de TI\", \"obligatorio\": true}], \"numero\": \"1\", \"titulo\": \"Información del solicitante\", \"responsable\": \"opain\"}, {\"ayuda\": \"Información general del cambio.\", \"clave\": \"general\", \"campos\": [{\"tipo\": \"texto\", \"ayuda\": \"Nombre del proyecto o sistema al que corresponde el cambio.\", \"clave\": \"proyecto\", \"papel\": \"titulo\", \"etiqueta\": \"Proyecto o sistema\", \"obligatorio\": true}, {\"tipo\": \"area\", \"ayuda\": \"Servidor, campaña, enlace o equipo afectado.\", \"clave\": \"elementos\", \"etiqueta\": \"Elementos de configuración afectados\", \"obligatorio\": true}, {\"tipo\": \"area\", \"ayuda\": \"Incluya el alcance.\", \"clave\": \"descripcion\", \"etiqueta\": \"Descripción del cambio\", \"obligatorio\": true}, {\"tipo\": \"multiple\", \"clave\": \"sistemas\", \"etiqueta\": \"Sistemas afectados\", \"opciones\": [{\"texto\": \"BDs\", \"valor\": \"BDS\"}, {\"texto\": \"FDs\", \"valor\": \"FDS\"}, {\"texto\": \"BMS: gestión del edificio\", \"valor\": \"BMS\"}, {\"texto\": \"AODB_RMS: base de datos de operaciones\", \"valor\": \"AODB_RMS\"}, {\"texto\": \"CCTV: circuito cerrado de televisión\", \"valor\": \"CCTV\"}, {\"texto\": \"CUPPS: procesamiento de pasajeros\", \"valor\": \"CUPPS\"}, {\"texto\": \"DNE: equipos de red de datos\", \"valor\": \"DNE\"}, {\"texto\": \"EVIDS: pantallas de información\", \"valor\": \"EVIDS\"}, {\"texto\": \"FADS: detección de incendios\", \"valor\": \"FADS\"}, {\"texto\": \"MCS: relojes maestros\", \"valor\": \"MCS\"}, {\"texto\": \"PAS: sonido y perifoneo\", \"valor\": \"PAS\"}, {\"texto\": \"SACS: control de acceso y seguridad\", \"valor\": \"SACS\"}, {\"texto\": \"SCS: cableado estructurado\", \"valor\": \"SCS\"}, {\"texto\": \"ToIP: telefonía IP\", \"valor\": \"TOIP\"}, {\"texto\": \"WIFI: redes inalámbricas\", \"valor\": \"WIFI\"}, {\"texto\": \"IASS: puentes de abordaje\", \"valor\": \"IASS\"}, {\"texto\": \"P2000: control de acceso y asistencia\", \"valor\": \"P2000\"}, {\"texto\": \"UNOee: ERP\", \"valor\": \"UNOEE\"}, {\"texto\": \"MAXIMO: gestión de mantenimiento\", \"valor\": \"MAXIMO\"}, {\"texto\": \"ORFEO: gestión documental\", \"valor\": \"ORFEO\"}, {\"texto\": \"JDE\", \"valor\": \"JDE\"}, {\"texto\": \"Otro\", \"valor\": \"OTRO\"}], \"obligatorio\": true}, {\"tipo\": \"texto\", \"clave\": \"sistema_otro\", \"etiqueta\": \"¿Cuál otro sistema?\", \"condicion\": {\"campo\": \"sistemas\", \"valor\": \"OTRO\"}, \"obligatorio\": true}, {\"tipo\": \"texto\", \"ayuda\": \"Nombre del elemento específico afectado con el cambio.\", \"clave\": \"producto\", \"etiqueta\": \"Producto afectado\", \"obligatorio\": true}], \"numero\": \"2\", \"titulo\": \"Qué cambia\", \"responsable\": \"proveedor\"}, {\"ayuda\": \"Ventana propuesta para ejecutar el cambio.\", \"clave\": \"ventana\", \"campos\": [{\"tipo\": \"fecha_hora\", \"ancho\": 6, \"ayuda\": \"Puede ser pasada solo si la urgencia es crítica.\", \"clave\": \"ventana_inicio\", \"papel\": \"inicio\", \"futura\": true, \"etiqueta\": \"Inicio propuesto\", \"obligatorio\": true}, {\"tipo\": \"numero\", \"ancho\": 6, \"ayuda\": \"Sume ejecución, pruebas y reversión.\", \"clave\": \"ventana_horas\", \"papel\": \"duracion\", \"minimo\": 0.25, \"etiqueta\": \"Duración estimada en horas\", \"obligatorio\": true}, {\"tipo\": \"si_no\", \"clave\": \"indisponibilidad\", \"etiqueta\": \"¿Genera indisponibilidad del servicio?\", \"obligatorio\": true}, {\"tipo\": \"si_no\", \"clave\": \"genera_costo\", \"etiqueta\": \"¿Genera costo?\", \"obligatorio\": true}, {\"fila\": \"Costo\", \"tipo\": \"tabla\", \"clave\": \"costos\", \"minimo\": 1, \"columnas\": [{\"tipo\": \"lista\", \"clave\": \"servicio\", \"etiqueta\": \"Servicio\", \"opciones\": [{\"texto\": \"Instalación\", \"valor\": \"instalacion\"}, {\"texto\": \"Modificación\", \"valor\": \"modificacion\"}, {\"texto\": \"Verificación\", \"valor\": \"verificacion\"}], \"obligatorio\": true}, {\"tipo\": \"numero\", \"clave\": \"cantidad\", \"minimo\": 0.01, \"etiqueta\": \"Cantidad\", \"obligatorio\": true}, {\"tipo\": \"moneda\", \"clave\": \"precio\", \"minimo\": 0, \"etiqueta\": \"Precio unitario\", \"obligatorio\": true}, {\"tipo\": \"calculado\", \"clave\": \"total\", \"etiqueta\": \"Precio total\", \"producto\": [\"cantidad\", \"precio\"], \"obligatorio\": true}, {\"tipo\": \"texto\", \"clave\": \"observaciones\", \"etiqueta\": \"Observaciones\", \"obligatorio\": false}], \"etiqueta\": \"Detalle de costos\", \"condicion\": {\"campo\": \"genera_costo\", \"valor\": \"si\"}, \"obligatorio\": true}], \"numero\": \"2\", \"titulo\": \"Cuándo e impacto\", \"responsable\": \"proveedor\"}, {\"ayuda\": \"Razones del cambio y su urgencia.\", \"clave\": \"justificacion\", \"campos\": [{\"tipo\": \"lista\", \"clave\": \"urgencia\", \"papel\": \"urgencia\", \"etiqueta\": \"Urgencia del cambio\", \"opciones\": [{\"texto\": \"Baja: mejoras o nuevas versiones planeadas\", \"valor\": \"baja\"}, {\"texto\": \"Media: ajustes funcionales en los servicios\", \"valor\": \"media\"}, {\"texto\": \"Alta: corrige un error con indisponibilidad parcial\", \"valor\": \"alta\"}, {\"texto\": \"Crítica: habilita o restaura los servicios\", \"valor\": \"critica\"}], \"obligatorio\": true}, {\"tipo\": \"area\", \"ayuda\": \"¿Por qué se requiere el cambio?\", \"clave\": \"antecedentes\", \"etiqueta\": \"Antecedentes\", \"obligatorio\": true}, {\"tipo\": \"area\", \"ayuda\": \"Si es un cambio de emergencia, explique la causa.\", \"clave\": \"justificacion\", \"etiqueta\": \"Justificación\", \"obligatorio\": true}, {\"tipo\": \"area\", \"clave\": \"beneficios\", \"etiqueta\": \"Beneficios, o consecuencias de no hacerlo\", \"obligatorio\": true}], \"numero\": \"2\", \"titulo\": \"Por qué\", \"responsable\": \"proveedor\"}, {\"ayuda\": \"Cada tarea empieza cuando termina la anterior o después.\", \"clave\": \"planes\", \"campos\": [{\"fila\": \"Tarea\", \"tipo\": \"tabla\", \"clave\": \"plan_ejecucion\", \"minimo\": 1, \"columnas\": [{\"tipo\": \"area\", \"clave\": \"tarea\", \"etiqueta\": \"Tarea\", \"obligatorio\": true}, {\"tipo\": \"fecha_hora\", \"clave\": \"inicio\", \"orden\": true, \"etiqueta\": \"Inicio\", \"obligatorio\": true}, {\"tipo\": \"fecha_hora\", \"clave\": \"fin\", \"etiqueta\": \"Fin\", \"despues_de\": \"inicio\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"clave\": \"responsable\", \"etiqueta\": \"Responsable\", \"obligatorio\": true}, {\"tipo\": \"telefono\", \"clave\": \"celular\", \"etiqueta\": \"Celular\", \"obligatorio\": true}], \"etiqueta\": \"Plan de ejecución\", \"obligatorio\": true}, {\"fila\": \"Tarea\", \"tipo\": \"tabla\", \"clave\": \"plan_pruebas\", \"minimo\": 1, \"columnas\": [{\"tipo\": \"area\", \"clave\": \"tarea\", \"etiqueta\": \"Tarea\", \"obligatorio\": true}, {\"tipo\": \"fecha_hora\", \"clave\": \"inicio\", \"orden\": true, \"etiqueta\": \"Inicio\", \"obligatorio\": true}, {\"tipo\": \"fecha_hora\", \"clave\": \"fin\", \"etiqueta\": \"Fin\", \"despues_de\": \"inicio\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"clave\": \"responsable\", \"etiqueta\": \"Responsable\", \"obligatorio\": true}, {\"tipo\": \"telefono\", \"clave\": \"celular\", \"etiqueta\": \"Celular\", \"obligatorio\": true}], \"etiqueta\": \"Plan de pruebas\", \"obligatorio\": true}, {\"fila\": \"Tarea\", \"tipo\": \"tabla\", \"ayuda\": \"Qué se hace si el cambio no resulta exitoso.\", \"clave\": \"plan_reversion\", \"minimo\": 1, \"columnas\": [{\"tipo\": \"area\", \"clave\": \"tarea\", \"etiqueta\": \"Tarea\", \"obligatorio\": true}, {\"tipo\": \"fecha_hora\", \"clave\": \"inicio\", \"orden\": true, \"etiqueta\": \"Inicio\", \"obligatorio\": true}, {\"tipo\": \"fecha_hora\", \"clave\": \"fin\", \"etiqueta\": \"Fin\", \"despues_de\": \"inicio\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"clave\": \"responsable\", \"etiqueta\": \"Responsable\", \"obligatorio\": true}, {\"tipo\": \"telefono\", \"clave\": \"celular\", \"etiqueta\": \"Celular\", \"obligatorio\": true}], \"etiqueta\": \"Plan de reversión\", \"obligatorio\": true}], \"numero\": \"3\", \"titulo\": \"Planes asociados\", \"responsable\": \"proveedor\"}, {\"ayuda\": \"Qué podría salir mal y cómo se reduce.\", \"clave\": \"riesgos_sec\", \"campos\": [{\"fila\": \"Riesgo\", \"tipo\": \"tabla\", \"clave\": \"riesgos\", \"minimo\": 1, \"columnas\": [{\"tipo\": \"area\", \"clave\": \"suceso\", \"etiqueta\": \"Suceso\", \"obligatorio\": true}, {\"tipo\": \"area\", \"clave\": \"mitigacion\", \"etiqueta\": \"Acción de mitigación\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"clave\": \"responsable\", \"etiqueta\": \"Responsable\", \"obligatorio\": true}, {\"tipo\": \"telefono\", \"clave\": \"celular\", \"etiqueta\": \"Número celular\", \"obligatorio\": true}], \"etiqueta\": \"Riesgos\", \"obligatorio\": true}], \"numero\": \"4\", \"titulo\": \"Gestión del riesgo\", \"responsable\": \"proveedor\"}, {\"ayuda\": \"Con estos criterios se acepta el cambio al cerrarlo.\", \"clave\": \"entregables_sec\", \"campos\": [{\"fila\": \"Entregable\", \"tipo\": \"tabla\", \"clave\": \"entregables\", \"minimo\": 1, \"columnas\": [{\"tipo\": \"area\", \"clave\": \"entregable\", \"etiqueta\": \"Entregable\", \"obligatorio\": true}, {\"tipo\": \"area\", \"clave\": \"criterio\", \"etiqueta\": \"Criterio de aceptación\", \"obligatorio\": true}], \"etiqueta\": \"Entregables y criterios de aceptación\", \"obligatorio\": true}], \"numero\": \"5\", \"titulo\": \"Entregables\", \"responsable\": \"proveedor\"}, {\"ayuda\": \"Documentos que ayudan a evaluar el cambio.\", \"clave\": \"anexos_sec\", \"campos\": [{\"tipo\": \"archivo\", \"ayuda\": \"PDF, Office, imágenes, texto, CSV o ZIP. Hasta 15 MB cada uno.\", \"clave\": \"anexos\", \"etiqueta\": \"Archivos\", \"obligatorio\": false}], \"numero\": \"6\", \"titulo\": \"Anexos\", \"responsable\": \"ambos\"}, {\"ayuda\": \"La diligencia OPAIN para el comité.\", \"clave\": \"tecnologia\", \"campos\": [{\"tipo\": \"lista\", \"ancho\": 6, \"clave\": \"prioridad\", \"etiqueta\": \"Prioridad asignada\", \"opciones\": [{\"texto\": \"Baja\", \"valor\": \"baja\"}, {\"texto\": \"Media\", \"valor\": \"media\"}, {\"texto\": \"Alta\", \"valor\": \"alta\"}, {\"texto\": \"Crítica\", \"valor\": \"critica\"}], \"obligatorio\": true}, {\"tipo\": \"lista\", \"ancho\": 6, \"clave\": \"tipo_cambio\", \"etiqueta\": \"Tipo de cambio\", \"opciones\": [{\"texto\": \"Normal estándar\", \"valor\": \"estandar\"}, {\"texto\": \"Normal no estándar\", \"valor\": \"no_estandar\"}, {\"texto\": \"Emergencia\", \"valor\": \"emergencia\"}], \"obligatorio\": true}, {\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"uf_nombre\", \"etiqueta\": \"Usuario funcional: nombre\", \"obligatorio\": false}, {\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"uf_cargo\", \"etiqueta\": \"Usuario funcional: cargo\", \"obligatorio\": false}, {\"tipo\": \"correo\", \"ancho\": 6, \"clave\": \"uf_correo\", \"etiqueta\": \"Usuario funcional: correo\", \"obligatorio\": false}, {\"tipo\": \"fecha\", \"ancho\": 3, \"clave\": \"uf_fecha\", \"etiqueta\": \"Usuario funcional: fecha\", \"obligatorio\": false}, {\"tipo\": \"si_no\", \"ancho\": 3, \"clave\": \"uf_aprueba\", \"etiqueta\": \"¿El usuario funcional aprueba?\", \"obligatorio\": false}, {\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"resp_nombre\", \"etiqueta\": \"Responsable de TI que ejecuta o acompaña: nombre\", \"obligatorio\": false}, {\"tipo\": \"texto\", \"ancho\": 3, \"clave\": \"resp_cargo\", \"etiqueta\": \"Responsable de TI: cargo\", \"obligatorio\": false}, {\"tipo\": \"fecha\", \"ancho\": 3, \"clave\": \"resp_fecha\", \"etiqueta\": \"Responsable de TI: fecha\", \"obligatorio\": false}], \"numero\": \"8\", \"titulo\": \"Tecnología OPAIN\", \"responsable\": \"secretario\"}]}','GTE-FR-0029-v3.0.xlsx','2026-12-18 07:08:34','2026-12-18 07:08:34');
INSERT INTO `formato_version` (`version_id`, `version_formato`, `version_numero`, `version_estado`, `version_definicion`, `version_plantilla`, `version_publicada`, `version_fecha`) VALUES (2,1,'3.0.1','publicada','{\"secciones\": [{\"ayuda\": \"Datos de quien pide el cambio. Se precargan de su perfil.\", \"clave\": \"solicitante\", \"campos\": [{\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"sol_nombre\", \"perfil\": \"user_names\", \"etiqueta\": \"Nombre\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"sol_identificacion\", \"perfil\": \"user_cedula\", \"etiqueta\": \"Identificación\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"sol_area\", \"perfil\": \"area_nombre\", \"etiqueta\": \"Área o entidad\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"sol_cargo\", \"perfil\": \"user_cargo\", \"etiqueta\": \"Cargo\", \"obligatorio\": true}, {\"tipo\": \"correo\", \"ancho\": 6, \"clave\": \"sol_correo\", \"perfil\": \"user_email\", \"etiqueta\": \"Correo electrónico\", \"obligatorio\": true}, {\"tipo\": \"telefono\", \"ancho\": 3, \"clave\": \"sol_movil\", \"perfil\": \"user_telefono\", \"etiqueta\": \"Teléfono móvil\", \"obligatorio\": true}, {\"tipo\": \"telefono\", \"ancho\": 3, \"clave\": \"sol_oficina\", \"perfil\": \"user_telefono_oficina\", \"etiqueta\": \"Teléfono de oficina\", \"obligatorio\": false}, {\"tipo\": \"texto\", \"ancho\": 6, \"ayuda\": \"La de mayor impacto o dueña del servicio.\", \"clave\": \"sol_jefatura\", \"etiqueta\": \"Jefatura de TI que avala el cambio\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"sol_jefe\", \"etiqueta\": \"Nombre y cargo del jefe de TI\", \"obligatorio\": true}], \"numero\": \"1\", \"titulo\": \"Información del solicitante\", \"responsable\": \"opain\"}, {\"ayuda\": \"Información general del cambio.\", \"clave\": \"general\", \"campos\": [{\"tipo\": \"texto\", \"ayuda\": \"Nombre del proyecto o sistema al que corresponde el cambio.\", \"clave\": \"proyecto\", \"papel\": \"titulo\", \"etiqueta\": \"Proyecto o sistema\", \"obligatorio\": true}, {\"tipo\": \"area\", \"ayuda\": \"Servidor, campaña, enlace o equipo afectado.\", \"clave\": \"elementos\", \"etiqueta\": \"Elementos de configuración afectados\", \"obligatorio\": true}, {\"tipo\": \"area\", \"ayuda\": \"Incluya el alcance.\", \"clave\": \"descripcion\", \"etiqueta\": \"Descripción del cambio\", \"obligatorio\": true}, {\"tipo\": \"multiple\", \"clave\": \"sistemas\", \"etiqueta\": \"Sistemas afectados\", \"opciones\": [{\"texto\": \"BDs\", \"valor\": \"BDS\"}, {\"texto\": \"FDs\", \"valor\": \"FDS\"}, {\"texto\": \"BMS: gestión del edificio\", \"valor\": \"BMS\"}, {\"texto\": \"AODB_RMS: base de datos de operaciones\", \"valor\": \"AODB_RMS\"}, {\"texto\": \"CCTV: circuito cerrado de televisión\", \"valor\": \"CCTV\"}, {\"texto\": \"CUPPS: procesamiento de pasajeros\", \"valor\": \"CUPPS\"}, {\"texto\": \"DNE: equipos de red de datos\", \"valor\": \"DNE\"}, {\"texto\": \"EVIDS: pantallas de información\", \"valor\": \"EVIDS\"}, {\"texto\": \"FADS: detección de incendios\", \"valor\": \"FADS\"}, {\"texto\": \"MCS: relojes maestros\", \"valor\": \"MCS\"}, {\"texto\": \"PAS: sonido y perifoneo\", \"valor\": \"PAS\"}, {\"texto\": \"SACS: control de acceso y seguridad\", \"valor\": \"SACS\"}, {\"texto\": \"SCS: cableado estructurado\", \"valor\": \"SCS\"}, {\"texto\": \"ToIP: telefonía IP\", \"valor\": \"TOIP\"}, {\"texto\": \"WIFI: redes inalámbricas\", \"valor\": \"WIFI\"}, {\"texto\": \"IASS: puentes de abordaje\", \"valor\": \"IASS\"}, {\"texto\": \"P2000: control de acceso y asistencia\", \"valor\": \"P2000\"}, {\"texto\": \"UNOee: ERP\", \"valor\": \"UNOEE\"}, {\"texto\": \"MAXIMO: gestión de mantenimiento\", \"valor\": \"MAXIMO\"}, {\"texto\": \"ORFEO: gestión documental\", \"valor\": \"ORFEO\"}, {\"texto\": \"JDE\", \"valor\": \"JDE\"}, {\"texto\": \"Otro\", \"valor\": \"OTRO\"}], \"obligatorio\": true}, {\"tipo\": \"texto\", \"clave\": \"sistema_otro\", \"etiqueta\": \"¿Cuál otro sistema?\", \"condicion\": {\"campo\": \"sistemas\", \"valor\": \"OTRO\"}, \"obligatorio\": true}, {\"tipo\": \"texto\", \"ayuda\": \"Nombre del elemento específico afectado con el cambio.\", \"clave\": \"producto\", \"etiqueta\": \"Producto afectado\", \"obligatorio\": true}], \"numero\": \"2\", \"titulo\": \"Qué cambia\", \"responsable\": \"proveedor\"}, {\"ayuda\": \"Ventana propuesta para ejecutar el cambio.\", \"clave\": \"ventana\", \"campos\": [{\"tipo\": \"fecha_hora\", \"ancho\": 6, \"ayuda\": \"Puede ser pasada solo si la urgencia es crítica. La duración se calcula con los planes del paso siguiente.\", \"clave\": \"ventana_inicio\", \"papel\": \"inicio\", \"futura\": true, \"etiqueta\": \"Inicio propuesto\", \"obligatorio\": true}, {\"tipo\": \"si_no\", \"clave\": \"indisponibilidad\", \"etiqueta\": \"¿Genera indisponibilidad del servicio?\", \"obligatorio\": true}, {\"tipo\": \"si_no\", \"clave\": \"genera_costo\", \"etiqueta\": \"¿Genera costo?\", \"obligatorio\": true}, {\"fila\": \"Costo\", \"tipo\": \"tabla\", \"clave\": \"costos\", \"minimo\": 1, \"columnas\": [{\"tipo\": \"lista\", \"clave\": \"servicio\", \"etiqueta\": \"Servicio\", \"opciones\": [{\"texto\": \"Instalación\", \"valor\": \"instalacion\"}, {\"texto\": \"Modificación\", \"valor\": \"modificacion\"}, {\"texto\": \"Verificación\", \"valor\": \"verificacion\"}], \"obligatorio\": true}, {\"tipo\": \"numero\", \"clave\": \"cantidad\", \"minimo\": 0.01, \"etiqueta\": \"Cantidad\", \"obligatorio\": true}, {\"tipo\": \"moneda\", \"clave\": \"precio\", \"minimo\": 0, \"etiqueta\": \"Precio unitario\", \"obligatorio\": true}, {\"tipo\": \"calculado\", \"clave\": \"total\", \"etiqueta\": \"Precio total\", \"producto\": [\"cantidad\", \"precio\"], \"obligatorio\": true}, {\"tipo\": \"texto\", \"clave\": \"observaciones\", \"etiqueta\": \"Observaciones\", \"obligatorio\": false}], \"etiqueta\": \"Detalle de costos\", \"condicion\": {\"campo\": \"genera_costo\", \"valor\": \"si\"}, \"obligatorio\": true}], \"numero\": \"2\", \"titulo\": \"Cuándo e impacto\", \"responsable\": \"proveedor\"}, {\"ayuda\": \"Razones del cambio y su urgencia.\", \"clave\": \"justificacion\", \"campos\": [{\"tipo\": \"lista\", \"clave\": \"urgencia\", \"papel\": \"urgencia\", \"etiqueta\": \"Urgencia del cambio\", \"opciones\": [{\"texto\": \"Baja: mejoras o nuevas versiones planeadas\", \"valor\": \"baja\"}, {\"texto\": \"Media: ajustes funcionales en los servicios\", \"valor\": \"media\"}, {\"texto\": \"Alta: corrige un error con indisponibilidad parcial\", \"valor\": \"alta\"}, {\"texto\": \"Crítica: habilita o restaura los servicios\", \"valor\": \"critica\"}], \"obligatorio\": true}, {\"tipo\": \"area\", \"ayuda\": \"¿Por qué se requiere el cambio?\", \"clave\": \"antecedentes\", \"etiqueta\": \"Antecedentes\", \"obligatorio\": true}, {\"tipo\": \"area\", \"ayuda\": \"Si es un cambio de emergencia, explique la causa.\", \"clave\": \"justificacion\", \"etiqueta\": \"Justificación\", \"obligatorio\": true}, {\"tipo\": \"area\", \"clave\": \"beneficios\", \"etiqueta\": \"Beneficios, o consecuencias de no hacerlo\", \"obligatorio\": true}], \"numero\": \"2\", \"titulo\": \"Por qué\", \"responsable\": \"proveedor\"}, {\"ayuda\": \"Cada tarea empieza cuando termina la anterior. Las horas salen del inicio de la ventana.\", \"clave\": \"planes\", \"campos\": [{\"tipo\": \"numero\", \"clave\": \"ventana_horas\", \"papel\": \"duracion\", \"etiqueta\": \"Duración del cambio en horas\", \"plan_total\": true, \"obligatorio\": false}, {\"fila\": \"Responsable\", \"tipo\": \"tabla\", \"ayuda\": \"Quienes ejecutan las tareas. Se escriben una vez y se eligen en cada tarea.\", \"clave\": \"responsables\", \"minimo\": 1, \"columnas\": [{\"tipo\": \"texto\", \"clave\": \"nombre\", \"etiqueta\": \"Nombre o equipo\", \"obligatorio\": true}, {\"tipo\": \"telefono\", \"clave\": \"celular\", \"etiqueta\": \"Celular\", \"obligatorio\": true}], \"compacta\": true, \"etiqueta\": \"Responsables\", \"obligatorio\": true}, {\"fila\": \"Tarea\", \"plan\": {\"desde\": \"ventana_inicio\", \"contactos\": \"responsables\"}, \"tipo\": \"tabla\", \"clave\": \"plan_ejecucion\", \"minimo\": 1, \"columnas\": [{\"tipo\": \"texto\", \"clave\": \"tarea\", \"etiqueta\": \"Tarea\", \"obligatorio\": true}, {\"tipo\": \"duracion\", \"clave\": \"duracion\", \"etiqueta\": \"Duración\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"clave\": \"responsable\", \"etiqueta\": \"Responsable\", \"obligatorio\": true}, {\"tipo\": \"telefono\", \"clave\": \"celular\", \"etiqueta\": \"Celular\", \"obligatorio\": false}, {\"tipo\": \"fecha_hora\", \"clave\": \"inicio\", \"etiqueta\": \"Inicio\", \"obligatorio\": false}, {\"tipo\": \"fecha_hora\", \"clave\": \"fin\", \"etiqueta\": \"Fin\", \"obligatorio\": false}], \"etiqueta\": \"Plan de ejecución\", \"obligatorio\": true}, {\"fila\": \"Tarea\", \"plan\": {\"sigue\": \"plan_ejecucion\", \"contactos\": \"responsables\"}, \"tipo\": \"tabla\", \"clave\": \"plan_pruebas\", \"minimo\": 1, \"columnas\": [{\"tipo\": \"texto\", \"clave\": \"tarea\", \"etiqueta\": \"Tarea\", \"obligatorio\": true}, {\"tipo\": \"duracion\", \"clave\": \"duracion\", \"etiqueta\": \"Duración\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"clave\": \"responsable\", \"etiqueta\": \"Responsable\", \"obligatorio\": true}, {\"tipo\": \"telefono\", \"clave\": \"celular\", \"etiqueta\": \"Celular\", \"obligatorio\": false}, {\"tipo\": \"fecha_hora\", \"clave\": \"inicio\", \"etiqueta\": \"Inicio\", \"obligatorio\": false}, {\"tipo\": \"fecha_hora\", \"clave\": \"fin\", \"etiqueta\": \"Fin\", \"obligatorio\": false}], \"etiqueta\": \"Plan de pruebas\", \"obligatorio\": true}, {\"fila\": \"Tarea\", \"plan\": {\"sigue\": \"plan_pruebas\", \"contactos\": \"responsables\", \"contingencia\": true}, \"tipo\": \"tabla\", \"ayuda\": \"Solo se ejecuta si el cambio falla. No suma a la duración del cambio.\", \"clave\": \"plan_reversion\", \"minimo\": 1, \"columnas\": [{\"tipo\": \"texto\", \"clave\": \"tarea\", \"etiqueta\": \"Tarea\", \"obligatorio\": true}, {\"tipo\": \"duracion\", \"clave\": \"duracion\", \"etiqueta\": \"Duración\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"clave\": \"responsable\", \"etiqueta\": \"Responsable\", \"obligatorio\": true}, {\"tipo\": \"telefono\", \"clave\": \"celular\", \"etiqueta\": \"Celular\", \"obligatorio\": false}, {\"tipo\": \"fecha_hora\", \"clave\": \"inicio\", \"etiqueta\": \"Inicio\", \"obligatorio\": false}, {\"tipo\": \"fecha_hora\", \"clave\": \"fin\", \"etiqueta\": \"Fin\", \"obligatorio\": false}], \"etiqueta\": \"Plan de reversión\", \"obligatorio\": true}], \"numero\": \"3\", \"titulo\": \"Planes asociados\", \"responsable\": \"proveedor\"}, {\"ayuda\": \"Qué podría salir mal y cómo se reduce.\", \"clave\": \"riesgos_sec\", \"campos\": [{\"fila\": \"Riesgo\", \"tipo\": \"tabla\", \"clave\": \"riesgos\", \"minimo\": 1, \"columnas\": [{\"tipo\": \"area\", \"clave\": \"suceso\", \"etiqueta\": \"Suceso\", \"obligatorio\": true}, {\"tipo\": \"area\", \"clave\": \"mitigacion\", \"etiqueta\": \"Acción de mitigación\", \"obligatorio\": true}, {\"tipo\": \"texto\", \"clave\": \"responsable\", \"etiqueta\": \"Responsable\", \"obligatorio\": true}, {\"tipo\": \"telefono\", \"clave\": \"celular\", \"etiqueta\": \"Número celular\", \"obligatorio\": true}], \"etiqueta\": \"Riesgos\", \"obligatorio\": true}], \"numero\": \"4\", \"titulo\": \"Gestión del riesgo\", \"responsable\": \"proveedor\"}, {\"ayuda\": \"Con estos criterios se acepta el cambio al cerrarlo.\", \"clave\": \"entregables_sec\", \"campos\": [{\"fila\": \"Entregable\", \"tipo\": \"tabla\", \"clave\": \"entregables\", \"minimo\": 1, \"columnas\": [{\"tipo\": \"area\", \"clave\": \"entregable\", \"etiqueta\": \"Entregable\", \"obligatorio\": true}, {\"tipo\": \"area\", \"clave\": \"criterio\", \"etiqueta\": \"Criterio de aceptación\", \"obligatorio\": true}], \"etiqueta\": \"Entregables y criterios de aceptación\", \"obligatorio\": true}], \"numero\": \"5\", \"titulo\": \"Entregables\", \"responsable\": \"proveedor\"}, {\"ayuda\": \"Documentos que ayudan a evaluar el cambio.\", \"clave\": \"anexos_sec\", \"campos\": [{\"tipo\": \"archivo\", \"ayuda\": \"PDF, Office, imágenes, texto, CSV o ZIP. Hasta 15 MB cada uno.\", \"clave\": \"anexos\", \"etiqueta\": \"Archivos\", \"obligatorio\": false}], \"numero\": \"6\", \"titulo\": \"Anexos\", \"responsable\": \"ambos\"}, {\"ayuda\": \"La diligencia OPAIN para el comité.\", \"clave\": \"tecnologia\", \"campos\": [{\"tipo\": \"lista\", \"ancho\": 6, \"clave\": \"prioridad\", \"etiqueta\": \"Prioridad asignada\", \"opciones\": [{\"texto\": \"Baja\", \"valor\": \"baja\"}, {\"texto\": \"Media\", \"valor\": \"media\"}, {\"texto\": \"Alta\", \"valor\": \"alta\"}, {\"texto\": \"Crítica\", \"valor\": \"critica\"}], \"obligatorio\": true}, {\"tipo\": \"lista\", \"ancho\": 6, \"clave\": \"tipo_cambio\", \"etiqueta\": \"Tipo de cambio\", \"opciones\": [{\"texto\": \"Normal estándar\", \"valor\": \"estandar\"}, {\"texto\": \"Normal no estándar\", \"valor\": \"no_estandar\"}, {\"texto\": \"Emergencia\", \"valor\": \"emergencia\"}], \"obligatorio\": true}, {\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"uf_nombre\", \"etiqueta\": \"Usuario funcional: nombre\", \"obligatorio\": false}, {\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"uf_cargo\", \"etiqueta\": \"Usuario funcional: cargo\", \"obligatorio\": false}, {\"tipo\": \"correo\", \"ancho\": 6, \"clave\": \"uf_correo\", \"etiqueta\": \"Usuario funcional: correo\", \"obligatorio\": false}, {\"tipo\": \"fecha\", \"ancho\": 3, \"clave\": \"uf_fecha\", \"etiqueta\": \"Usuario funcional: fecha\", \"obligatorio\": false}, {\"tipo\": \"si_no\", \"ancho\": 3, \"clave\": \"uf_aprueba\", \"etiqueta\": \"¿El usuario funcional aprueba?\", \"obligatorio\": false}, {\"tipo\": \"texto\", \"ancho\": 6, \"clave\": \"resp_nombre\", \"etiqueta\": \"Responsable de TI que ejecuta o acompaña: nombre\", \"obligatorio\": false}, {\"tipo\": \"texto\", \"ancho\": 3, \"clave\": \"resp_cargo\", \"etiqueta\": \"Responsable de TI: cargo\", \"obligatorio\": false}, {\"tipo\": \"fecha\", \"ancho\": 3, \"clave\": \"resp_fecha\", \"etiqueta\": \"Responsable de TI: fecha\", \"obligatorio\": false}], \"numero\": \"8\", \"titulo\": \"Tecnología OPAIN\", \"responsable\": \"secretario\"}]}','GTE-FR-0029-v3.0.xlsx','2026-12-18 07:08:34','2026-12-18 07:08:34');
/*!40000 ALTER TABLE `formato_version` ENABLE KEYS */;

/*!40000 ALTER TABLE `comite` DISABLE KEYS */;
INSERT INTO `comite` (`comite_id`, `comite_nombre`, `comite_estado`) VALUES (1,'Comité de Control de Cambios',1);
/*!40000 ALTER TABLE `comite` ENABLE KEYS */;

/*!40000 ALTER TABLE `comite_cargo` DISABLE KEYS */;
INSERT INTO `comite_cargo` (`cargo_id`, `cargo_comite`, `cargo_nombre`, `cargo_orden`, `cargo_requerido`, `cargo_titular`, `cargo_suplente`, `cargo_estado`) VALUES (1,1,'Dir. Tecnología',1,1,NULL,NULL,1);
INSERT INTO `comite_cargo` (`cargo_id`, `cargo_comite`, `cargo_nombre`, `cargo_orden`, `cargo_requerido`, `cargo_titular`, `cargo_suplente`, `cargo_estado`) VALUES (2,1,'Jefe Infraestructura',2,1,NULL,NULL,1);
INSERT INTO `comite_cargo` (`cargo_id`, `cargo_comite`, `cargo_nombre`, `cargo_orden`, `cargo_requerido`, `cargo_titular`, `cargo_suplente`, `cargo_estado`) VALUES (3,1,'Jefe Red de Ampliación',3,1,NULL,NULL,1);
INSERT INTO `comite_cargo` (`cargo_id`, `cargo_comite`, `cargo_nombre`, `cargo_orden`, `cargo_requerido`, `cargo_titular`, `cargo_suplente`, `cargo_estado`) VALUES (4,1,'Jefe de Sistemas de Información',4,1,NULL,NULL,1);
/*!40000 ALTER TABLE `comite_cargo` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- Triggers

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `auditoria_sin_cambios` BEFORE UPDATE ON `auditoria` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La auditoria no se puede modificar' */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `auditoria_sin_borrado` BEFORE DELETE ON `auditoria` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La auditoria no se puede borrar' */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `formato_version_publicada` BEFORE UPDATE ON `formato_version` FOR EACH ROW SET NEW.version_definicion = IF(OLD.version_estado = 'borrador', NEW.version_definicion, OLD.version_definicion),
      NEW.version_plantilla = IF(OLD.version_estado = 'borrador', NEW.version_plantilla, OLD.version_plantilla),
      NEW.version_numero = IF(OLD.version_estado = 'borrador', NEW.version_numero, OLD.version_numero),
      NEW.version_estado = IF(OLD.version_estado <> 'borrador' AND NEW.version_estado = 'borrador', OLD.version_estado, NEW.version_estado) */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

